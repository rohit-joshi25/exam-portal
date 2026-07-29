<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Structured http.request logging for docker logs (parity with identity/media/proctoring).
 */
class LogHttpRequest
{
    /** @var list<string> */
    private const SKIP_PATHS = [
        'health',
        'up',
        'redis-health',
    ];

    /** @var list<string> High-frequency poll/signal routes — skip to avoid log spam. */
    private const SKIP_ROUTE_NAMES = [
        'superadmin.notifications.unreadCount',
        'admin.notifications.unreadCount',
        'student.notifications.unreadCount',
        'superadmin.exams.monitor.data',
        'superadmin.stream.poll',
        'superadmin.stream.signal',
        'admin.exams.monitor.data',
        'admin.stream.poll',
        'admin.stream.signal',
    ];

    /** Always masked. */
    private const ALWAYS_REDACT_KEYS = [
        'password',
        'password_confirmation',
        'current_password',
        'new_password',
        'token',
        'access_token',
        'refresh_token',
        'authorization',
        'internal_service_key',
        'otp',
        'data_url',
        'face_snapshot',
        'screen_snapshot',
        'file',
        '_token',
    ];

    private const MAX_BODY_CHARS = 4000;

    public function handle(Request $request, Closure $next): Response
    {
        $start = microtime(true);
        $response = $next($request);

        if (! $this->shouldLog($request)) {
            return $response;
        }

        $ms = (int) round((microtime(true) - $start) * 1000);
        $status = $response->getStatusCode();
        $context = [
            'method' => $request->method(),
            'path' => '/'.ltrim($request->path(), '/'),
            'status' => $status,
            'duration_ms' => $ms,
            'ip' => $request->ip(),
            'request' => $this->requestPayload($request),
            'response' => $this->responsePayload($response),
        ];

        defer(function () use ($status, $context): void {
            if ($status >= 500) {
                Log::error('http.request', $context);
            } elseif ($status >= 400) {
                Log::warning('http.request', $context);
            } else {
                Log::info('http.request', $context);
            }
        });

        return $response;
    }

    private function shouldLog(Request $request): bool
    {
        if (! (bool) config('frontend.log_requests', true)) {
            return false;
        }

        if (in_array($request->path(), self::SKIP_PATHS, true)) {
            return false;
        }

        $routeName = $request->route()?->getName();
        if (is_string($routeName) && in_array($routeName, self::SKIP_ROUTE_NAMES, true)) {
            return false;
        }

        // Skip static / build asset noise.
        if (str_starts_with($request->path(), 'build/') || str_starts_with($request->path(), 'storage/')) {
            return false;
        }

        return true;
    }

    /**
     * @return array<string, mixed>|string|null
     */
    private function requestPayload(Request $request): array|string|null
    {
        $json = $request->json()?->all();
        if (is_array($json) && $json !== []) {
            return $this->redact($json);
        }

        $all = $request->except(['file', '_token']);
        if ($all !== []) {
            return $this->redact($all);
        }

        return null;
    }

    /**
     * @return array<string, mixed>|string|null
     */
    private function responsePayload(Response $response): array|string|null
    {
        $contentType = (string) $response->headers->get('Content-Type', '');
        // Blade HTML pages — do not dump HTML into docker logs.
        if (! str_contains($contentType, 'application/json') && ! str_contains($contentType, 'text/json')) {
            return null;
        }

        $content = $response->getContent();
        if ($content === false || $content === '' || $content === null) {
            return null;
        }

        $decoded = json_decode($content, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            return $this->redact($decoded);
        }

        return $this->truncate((string) $content);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function redact(array $data): array
    {
        $out = [];
        foreach ($data as $key => $value) {
            $keyStr = strtolower((string) $key);
            if ($this->shouldRedactKey($keyStr) || str_contains($keyStr, 'password')) {
                $out[$key] = '***REDACTED***';
                continue;
            }

            if (is_array($value)) {
                /** @var array<string, mixed> $value */
                $out[$key] = $this->redact($value);
                continue;
            }

            if (is_string($value) && strlen($value) > self::MAX_BODY_CHARS) {
                $out[$key] = $this->truncate($value);
                continue;
            }

            $out[$key] = $value;
        }

        return $out;
    }

    private function shouldRedactKey(string $key): bool
    {
        return in_array($key, self::ALWAYS_REDACT_KEYS, true);
    }

    private function truncate(string $value): string
    {
        if (strlen($value) <= self::MAX_BODY_CHARS) {
            return $value;
        }

        return substr($value, 0, self::MAX_BODY_CHARS).'...[truncated]';
    }
}
