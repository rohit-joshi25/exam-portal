<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class LogIdentityApiRequest
{
    /** @var list<string> */
    private const SKIP_PATHS = [
        'health',
        'up',
    ];

    /** Always masked in every environment. */
    private const ALWAYS_REDACT_KEYS = [
        'password',
        'password_confirmation',
        'current_password',
        'new_password',
        'plain_password',
        'token',
        'access_token',
        'refresh_token',
        'authorization',
        'internal_service_key',
        'aadhar_number',
        'aadhaar_number',
        // Payment gateway secrets / signatures (PCI — never log)
        'key_secret',
        'secret_key',
        'client_secret',
        'razorpay_key_secret',
        'cashfree_secret_key',
        'paypal_client_secret',
        'razorpay_signature',
        'temporary_password',
        'webhook_secret',
    ];

    /** Masked in production; visible in local/dev when LOG_REDACT_OTP=false. */
    private const OTP_REDACT_KEYS = [
        'otp',
        'challenge_id',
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
        $authUser = $request->attributes->get('auth_user');
        $schoolId = is_object($authUser) && isset($authUser->school_id)
            ? $authUser->school_id
            : null;

        $context = [
            'method' => $request->method(),
            'path' => '/'.$request->path(),
            'status' => $status,
            'duration_ms' => $ms,
            'ip' => $request->ip(),
            'service' => (string) config('registration.service_name', 'registration-service'),
            'actor' => $request->attributes->get('auth_actor'),
            'school_id' => $schoolId,
        ];

        if ((bool) config('registration.log_request_body', false)) {
            $context['request'] = $this->requestPayload($request);
            $context['response'] = $this->responsePayload($response);
        }

        // Log synchronously. Laravel defer() often never reaches Docker/FPM stderr
        // before the worker finishes, so Portainer only shows startup lines.
        if ($status >= 500) {
            Log::error('http.request', $context);
        } elseif ($status >= 400) {
            Log::warning('http.request', $context);
        } else {
            Log::info('http.request', $context);
        }

        return $response;
    }

    private function shouldLog(Request $request): bool
    {
        if (! (bool) config('registration.log_requests', true)) {
            return false;
        }

        return ! in_array($request->path(), self::SKIP_PATHS, true);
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

        $all = $request->all();
        if ($all !== []) {
            return $this->redact($all);
        }

        $raw = $request->getContent();
        if ($raw === '' || $raw === false) {
            return null;
        }

        return $this->truncate((string) $raw);
    }

    /**
     * @return array<string, mixed>|string|null
     */
    private function responsePayload(Response $response): array|string|null
    {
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
        if (in_array($key, self::ALWAYS_REDACT_KEYS, true)) {
            return true;
        }

        if (! in_array($key, self::OTP_REDACT_KEYS, true)) {
            return false;
        }

        return (bool) config('registration.log_redact_otp', true);
    }

    private function truncate(string $value): string
    {
        if (strlen($value) <= self::MAX_BODY_CHARS) {
            return $value;
        }

        return substr($value, 0, self::MAX_BODY_CHARS).'...[truncated]';
    }
}
