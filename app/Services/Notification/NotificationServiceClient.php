<?php

namespace App\Services\Notification;

use App\Exceptions\NotificationServiceException;
use App\Services\Auth\ConsulService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class NotificationServiceClient
{
    public function __construct(
        private readonly ConsulService $consul,
    ) {}

    public function isEnabled(): bool
    {
        return filter_var(config('services.notification.enabled', true), FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * @param  array<string, mixed>  $event
     * @return array{status:int,body:array<string,mixed>}
     */
    public function emitEvent(array $event): array
    {
        $timeout = ! empty($event['pdf_base64'])
            ? (int) config('services.notification.timeout_with_pdf', 60)
            : null;

        return $this->internalJson('POST', '/api/v1/events', $event, $timeout);
    }

    /**
     * @param  array<string, mixed>  $context
     * @return array{status:int,body:array<string,mixed>}
     */
    public function sendEmail(string $to, string $subject, string $body, array $context = []): array
    {
        return $this->internalJson('POST', '/api/v1/notifications/email', [
            'to' => $to,
            'subject' => $subject,
            'body' => $body,
            'context' => $context,
        ]);
    }

    /**
     * @param  array<string, mixed>  $context
     * @return array{status:int,body:array<string,mixed>}
     */
    public function sendSms(string $to, string $message, array $context = []): array
    {
        return $this->internalJson('POST', '/api/v1/notifications/sms', [
            'to' => $to,
            'message' => $message,
            'context' => $context,
        ]);
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function studentList(?string $token, ?string $refreshToken, array $query = []): array
    {
        return $this->call($token, $refreshToken, fn (string $t) => $this->http('GET', '/api/v1/student/notifications', $query, $t));
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function studentUnreadCount(?string $token, ?string $refreshToken): array
    {
        return $this->call($token, $refreshToken, fn (string $t) => $this->http('GET', '/api/v1/student/notifications/unread-count', [], $t));
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function studentMarkAllRead(?string $token, ?string $refreshToken): array
    {
        return $this->call($token, $refreshToken, fn (string $t) => $this->http('POST', '/api/v1/student/notifications/mark-all-read', [], $t));
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function studentMarkRead(?string $token, ?string $refreshToken, int $id): array
    {
        return $this->call($token, $refreshToken, fn (string $t) => $this->http('POST', "/api/v1/student/notifications/{$id}/read", [], $t));
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function studentMarkUnread(?string $token, ?string $refreshToken, int $id): array
    {
        return $this->call($token, $refreshToken, fn (string $t) => $this->http('POST', "/api/v1/student/notifications/{$id}/unread", [], $t));
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function studentSoundShow(?string $token, ?string $refreshToken): array
    {
        return $this->call($token, $refreshToken, fn (string $t) => $this->http('GET', '/api/v1/student/notifications/sound-preference', [], $t));
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function studentSoundUpdate(?string $token, ?string $refreshToken, array $data): array
    {
        return $this->call($token, $refreshToken, fn (string $t) => $this->http('POST', '/api/v1/student/notifications/sound-preference', $data, $t));
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{status:int,body:array<string,mixed>}
     */
    private function internalJson(string $method, string $path, array $payload = [], ?int $timeout = null): array
    {
        try {
            $client = $this->request($timeout);
            $url = $this->baseUrl().$path;
            $response = match (strtoupper($method)) {
                'GET' => $client->get($url, $payload),
                'POST' => $client->post($url, $payload),
                default => throw new NotificationServiceException('Unsupported method.'),
            };

            return $this->jsonResult($response);
        } catch (ConnectionException $e) {
            Log::error('Notification service unreachable', ['path' => $path, 'message' => $e->getMessage()]);
            throw new NotificationServiceException('Notification service is unavailable.');
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function http(string $method, string $path, array $payload, string $token): Response
    {
        try {
            $client = $this->request()->withToken($token);
            $url = $this->baseUrl().$path;

            return match (strtoupper($method)) {
                'GET' => $client->get($url, $payload),
                'POST' => $client->post($url, $payload),
                'PUT' => $client->put($url, $payload),
                default => throw new NotificationServiceException('Unsupported method.'),
            };
        } catch (ConnectionException $e) {
            Log::error('Notification service unreachable', ['path' => $path, 'message' => $e->getMessage()]);
            throw new NotificationServiceException('Notification service is unavailable.');
        }
    }

    private function request(?int $timeout = null): PendingRequest
    {
        return Http::timeout($timeout ?? (int) config('services.notification.timeout', 15))
            ->acceptJson()
            ->withHeaders($this->internalHeaders());
    }

    /**
     * @return array<string, string>
     */
    private function internalHeaders(): array
    {
        $key = (string) config('services.notification.internal_service_key', '');
        if ($key === '') {
            throw new NotificationServiceException('Notification internal key is not configured.');
        }

        return ['X-OEMS-Internal-Key' => $key];
    }

    private function baseUrl(): string
    {
        if (filter_var(config('services.notification.prefer_fallback', true), FILTER_VALIDATE_BOOLEAN)) {
            $fallback = rtrim((string) config('services.notification.fallback_url', ''), '/');
            if ($fallback !== '') {
                return $fallback;
            }
        }

        $serviceName = (string) config('services.notification.service_name', 'notification-service');
        $baseUrl = $this->consul->resolveServiceBaseUrl($serviceName, 'notification');
        if ($baseUrl === null || $baseUrl === '') {
            throw new NotificationServiceException('Notification service could not be discovered.');
        }

        return rtrim($baseUrl, '/');
    }

    /**
     * @return array{status:int,body:array<string,mixed>}
     */
    private function jsonResult(Response $response): array
    {
        if (! $response->successful() && ! in_array($response->status(), [202, 401, 403, 404, 422, 429], true)) {
            Log::error('Notification API error', ['status' => $response->status(), 'body' => $response->body()]);
            throw new NotificationServiceException('Notification service is unavailable.');
        }

        return [
            'status' => $response->status(),
            'body' => $response->json() ?? [],
        ];
    }

    /**
     * @param  callable(string):Response  $callback
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    private function call(?string $token, ?string $refreshToken, callable $callback): array
    {
        if ($token === null || $token === '') {
            throw new NotificationServiceException('Auth token missing.');
        }

        $result = $this->jsonResult($callback($token));
        if (($result['status'] ?? 0) !== 401 || $refreshToken === null || $refreshToken === '') {
            return $result;
        }

        $refresh = app(\App\Services\Auth\IdentityAuthClient::class)->refreshAccessToken($refreshToken);
        if (($refresh['status'] ?? 0) !== 200 || ! ($refresh['body']['success'] ?? false)) {
            return $result;
        }

        $newAccessToken = (string) ($refresh['body']['token'] ?? '');
        if ($newAccessToken === '') {
            return $result;
        }

        $retryResult = $this->jsonResult($callback($newAccessToken));
        $retryResult['refreshed_token'] = $newAccessToken;
        $retryResult['refreshed_refresh_token'] = (string) ($refresh['body']['refresh_token'] ?? '');

        return $retryResult;
    }
}
