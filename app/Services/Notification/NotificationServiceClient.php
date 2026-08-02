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
     * @param  array<string, mixed>  $payload
     * @return array{status:int,body:array<string,mixed>}
     */
    public function createInApp(array $payload): array
    {
        return $this->jsonResult($this->post('/api/v1/notifications', $payload));
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{status:int,body:array<string,mixed>}
     */
    public function sendEmail(array $payload): array
    {
        return $this->jsonResult($this->post('/api/v1/notifications/email', $payload));
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{status:int,body:array<string,mixed>}
     */
    public function sendSms(array $payload): array
    {
        return $this->jsonResult($this->post('/api/v1/notifications/sms', $payload));
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function listStudentNotifications(?string $token, ?string $refreshToken, array $query = []): array
    {
        return $this->withRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->get('/api/v1/student/notifications', $query, $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function studentUnreadCount(?string $token, ?string $refreshToken): array
    {
        return $this->withRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->get('/api/v1/student/notifications/unread-count', [], $accessToken)
        );
    }

    private function request(): PendingRequest
    {
        return Http::timeout((int) config('services.notification.timeout', 15))
            ->acceptJson()
            ->withHeaders($this->internalHeaders());
    }

    /**
     * @param  array<string, mixed>  $query
     */
    private function get(string $path, array $query = [], ?string $token = null): Response
    {
        try {
            $client = $this->request();
            if ($token) {
                $client = $client->withToken($token);
            }

            return $client->get("{$this->baseUrl()}{$path}", $query);
        } catch (ConnectionException $e) {
            Log::error('Notification service unreachable', ['path' => $path, 'message' => $e->getMessage()]);
            throw new NotificationServiceException('Notification service is unavailable.');
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function post(string $path, array $data = [], ?string $token = null): Response
    {
        try {
            $client = $this->request();
            if ($token) {
                $client = $client->withToken($token);
            }

            return $client->post("{$this->baseUrl()}{$path}", $data);
        } catch (ConnectionException $e) {
            Log::error('Notification service unreachable', ['path' => $path, 'message' => $e->getMessage()]);
            throw new NotificationServiceException('Notification service is unavailable.');
        }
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
        if (! $response->successful() && ! in_array($response->status(), [400, 401, 403, 404, 422, 429], true)) {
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
    private function withRefresh(?string $token, ?string $refreshToken, callable $callback): array
    {
        if ($token === null || $token === '') {
            throw new NotificationServiceException('Auth token missing.');
        }

        $result = $this->jsonResult($callback($token));
        if (($result['status'] ?? 0) !== 401 || ! $refreshToken) {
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

        $retry = $this->jsonResult($callback($newAccessToken));
        $retry['refreshed_token'] = $newAccessToken;
        $retry['refreshed_refresh_token'] = (string) ($refresh['body']['refresh_token'] ?? '');

        return $retry;
    }
}
