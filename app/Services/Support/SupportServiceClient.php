<?php

namespace App\Services\Support;

use App\Exceptions\SupportServiceException;
use App\Services\Auth\ConsulService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SupportServiceClient
{
    public function __construct(
        private readonly ConsulService $consul,
    ) {}

    public function isEnabled(): bool
    {
        return filter_var(config('services.support.enabled', true), FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function studentList(?string $token, ?string $refreshToken, array $query = []): array
    {
        return $this->call($token, $refreshToken, fn (string $t) => $this->http('GET', '/api/v1/student/tickets', $query, $t));
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function studentUnreadCount(?string $token, ?string $refreshToken): array
    {
        return $this->call($token, $refreshToken, fn (string $t) => $this->http('GET', '/api/v1/student/tickets/unread-count', [], $t));
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function studentCreate(?string $token, ?string $refreshToken, array $data): array
    {
        return $this->call($token, $refreshToken, fn (string $t) => $this->http('POST', '/api/v1/student/tickets', $data, $t));
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function studentShow(?string $token, ?string $refreshToken, int|string $ticket): array
    {
        $ref = $this->ticketSegment($ticket);

        return $this->call($token, $refreshToken, fn (string $t) => $this->http('GET', "/api/v1/student/tickets/{$ref}", [], $t));
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function studentReply(?string $token, ?string $refreshToken, int|string $ticket, array $data): array
    {
        $ref = $this->ticketSegment($ticket);

        return $this->call($token, $refreshToken, fn (string $t) => $this->http('POST', "/api/v1/student/tickets/{$ref}/messages", $data, $t));
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function studentClose(?string $token, ?string $refreshToken, int|string $ticket): array
    {
        $ref = $this->ticketSegment($ticket);

        return $this->call($token, $refreshToken, fn (string $t) => $this->http('POST', "/api/v1/student/tickets/{$ref}/close", [], $t));
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function studentReopen(?string $token, ?string $refreshToken, int|string $ticket): array
    {
        $ref = $this->ticketSegment($ticket);

        return $this->call($token, $refreshToken, fn (string $t) => $this->http('POST', "/api/v1/student/tickets/{$ref}/reopen", [], $t));
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminList(?string $token, ?string $refreshToken, array $query = []): array
    {
        return $this->call($token, $refreshToken, fn (string $t) => $this->http('GET', '/api/v1/admin/tickets', $query, $t));
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminUnreadCount(?string $token, ?string $refreshToken): array
    {
        return $this->call($token, $refreshToken, fn (string $t) => $this->http('GET', '/api/v1/admin/tickets/unread-count', [], $t));
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminCreate(?string $token, ?string $refreshToken, array $data): array
    {
        return $this->call($token, $refreshToken, fn (string $t) => $this->http('POST', '/api/v1/admin/tickets', $data, $t));
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminShow(?string $token, ?string $refreshToken, int|string $ticket): array
    {
        $ref = $this->ticketSegment($ticket);

        return $this->call($token, $refreshToken, fn (string $t) => $this->http('GET', "/api/v1/admin/tickets/{$ref}", [], $t));
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminReply(?string $token, ?string $refreshToken, int|string $ticket, array $data): array
    {
        $ref = $this->ticketSegment($ticket);

        return $this->call($token, $refreshToken, fn (string $t) => $this->http('POST', "/api/v1/admin/tickets/{$ref}/messages", $data, $t));
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminAssign(?string $token, ?string $refreshToken, int|string $ticket, array $data): array
    {
        $ref = $this->ticketSegment($ticket);

        return $this->call($token, $refreshToken, fn (string $t) => $this->http('POST', "/api/v1/admin/tickets/{$ref}/assign", $data, $t));
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminStatus(?string $token, ?string $refreshToken, int|string $ticket, array $data): array
    {
        $ref = $this->ticketSegment($ticket);

        return $this->call($token, $refreshToken, fn (string $t) => $this->http('POST', "/api/v1/admin/tickets/{$ref}/status", $data, $t));
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminAssignees(?string $token, ?string $refreshToken): array
    {
        return $this->call($token, $refreshToken, fn (string $t) => $this->http('GET', '/api/v1/admin/tickets/assignees', [], $t));
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminAssignSettings(?string $token, ?string $refreshToken): array
    {
        return $this->call($token, $refreshToken, fn (string $t) => $this->http('GET', '/api/v1/admin/tickets/assign-settings', [], $t));
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminUpdateAssignSettings(?string $token, ?string $refreshToken, array $data): array
    {
        return $this->call($token, $refreshToken, fn (string $t) => $this->http('PUT', '/api/v1/admin/tickets/assign-settings', $data, $t));
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function superadminList(?string $token, ?string $refreshToken, array $query = []): array
    {
        return $this->call($token, $refreshToken, fn (string $t) => $this->http('GET', '/api/v1/superadmin/tickets', $query, $t));
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function superadminUnreadCount(?string $token, ?string $refreshToken): array
    {
        return $this->call($token, $refreshToken, fn (string $t) => $this->http('GET', '/api/v1/superadmin/tickets/unread-count', [], $t));
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function superadminShow(?string $token, ?string $refreshToken, int|string $ticket): array
    {
        $ref = $this->ticketSegment($ticket);

        return $this->call($token, $refreshToken, fn (string $t) => $this->http('GET', "/api/v1/superadmin/tickets/{$ref}", [], $t));
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function superadminReply(?string $token, ?string $refreshToken, int|string $ticket, array $data): array
    {
        $ref = $this->ticketSegment($ticket);

        return $this->call($token, $refreshToken, fn (string $t) => $this->http('POST', "/api/v1/superadmin/tickets/{$ref}/messages", $data, $t));
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function superadminAssign(?string $token, ?string $refreshToken, int|string $ticket, array $data): array
    {
        $ref = $this->ticketSegment($ticket);

        return $this->call($token, $refreshToken, fn (string $t) => $this->http('POST', "/api/v1/superadmin/tickets/{$ref}/assign", $data, $t));
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function superadminStatus(?string $token, ?string $refreshToken, int|string $ticket, array $data): array
    {
        $ref = $this->ticketSegment($ticket);

        return $this->call($token, $refreshToken, fn (string $t) => $this->http('POST', "/api/v1/superadmin/tickets/{$ref}/status", $data, $t));
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function superadminAssignees(?string $token, ?string $refreshToken): array
    {
        return $this->call($token, $refreshToken, fn (string $t) => $this->http('GET', '/api/v1/superadmin/tickets/assignees', [], $t));
    }

    private function ticketSegment(int|string $ticket): string
    {
        return rawurlencode((string) $ticket);
    }

    /**
     * Prefer public_id in redirects so the browser URL matches the email/list slug.
     *
     * @param  array<string, mixed>  $result
     */
    public static function ticketSlug(string $fallback, array $result = []): string
    {
        $public = $result['body']['ticket']['public_id'] ?? null;

        return is_string($public) && $public !== '' ? $public : $fallback;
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
                default => throw new SupportServiceException('Unsupported method.'),
            };
        } catch (ConnectionException $e) {
            Log::error('Support service unreachable', ['path' => $path, 'message' => $e->getMessage()]);
            throw new SupportServiceException('Support service is unavailable.');
        }
    }

    private function request(): PendingRequest
    {
        return Http::timeout((int) config('services.support.timeout', 15))
            ->acceptJson()
            ->withHeaders($this->internalHeaders());
    }

    /**
     * @return array<string, string>
     */
    private function internalHeaders(): array
    {
        $key = (string) config('services.support.internal_service_key', '');
        if ($key === '') {
            throw new SupportServiceException('Support internal key is not configured.');
        }

        return ['X-OEMS-Internal-Key' => $key];
    }

    private function baseUrl(): string
    {
        if (filter_var(config('services.support.prefer_fallback', true), FILTER_VALIDATE_BOOLEAN)) {
            $fallback = rtrim((string) config('services.support.fallback_url', ''), '/');
            if ($fallback !== '') {
                return $fallback;
            }
        }

        $serviceName = (string) config('services.support.service_name', 'support-service');
        $baseUrl = $this->consul->resolveServiceBaseUrl($serviceName, 'support');
        if ($baseUrl === null || $baseUrl === '') {
            throw new SupportServiceException('Support service could not be discovered.');
        }

        return rtrim($baseUrl, '/');
    }

    /**
     * @return array{status:int,body:array<string,mixed>}
     */
    private function jsonResult(Response $response): array
    {
        if (! $response->successful() && ! in_array($response->status(), [401, 403, 404, 422, 429], true)) {
            Log::error('Support API error', ['status' => $response->status(), 'body' => $response->body()]);
            throw new SupportServiceException('Support service is unavailable.');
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
            throw new SupportServiceException('Auth token missing.');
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
