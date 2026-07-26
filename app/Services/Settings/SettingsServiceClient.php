<?php

namespace App\Services\Settings;

use App\Exceptions\SettingsServiceException;
use App\Services\Auth\ConsulService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SettingsServiceClient
{
    public function __construct(
        private readonly ConsulService $consul,
    ) {}

    public function isEnabled(): bool
    {
        return filter_var(config('services.settings.enabled', true), FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * @return array{status:int,body:array<string,mixed>}
     */
    public function getKey(string $key): array
    {
        return $this->jsonResult($this->get("/api/v1/settings/keys/{$key}"));
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function listSettings(?string $token, ?string $refreshToken, array $query = []): array
    {
        return $this->withRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->get('/api/v1/settings', $query, $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function updateSystem(?string $token, ?string $refreshToken, array $data): array
    {
        return $this->withRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->put('/api/v1/settings/system', $data, $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function getDefaultExamRules(?string $token, ?string $refreshToken): array
    {
        return $this->withRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->get('/api/v1/settings/default-exam-rules', [], $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $rules
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function updateDefaultExamRules(?string $token, ?string $refreshToken, array $rules): array
    {
        return $this->withRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->put('/api/v1/settings/default-exam-rules', $rules, $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function getKeyed(?string $token, ?string $refreshToken, string $bucket): array
    {
        return $this->withRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->get("/api/v1/settings/{$bucket}", [], $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $value
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function updateKeyed(?string $token, ?string $refreshToken, string $bucket, array $value): array
    {
        return $this->withRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->put("/api/v1/settings/{$bucket}", ['value' => $value], $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function getWelcomePortal(?string $token, ?string $refreshToken): array
    {
        return $this->withRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->get('/api/v1/settings/welcome-portal-links', [], $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function updateWelcomePortal(?string $token, ?string $refreshToken, array $data): array
    {
        return $this->withRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->put('/api/v1/settings/welcome-portal-links', $data, $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function getSchoolExamRules(?string $token, ?string $refreshToken, int $schoolId): array
    {
        return $this->withRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->get("/api/v1/schools/{$schoolId}/exam-rules", [], $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $rules
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function updateSchoolExamRules(?string $token, ?string $refreshToken, int $schoolId, array $rules): array
    {
        return $this->withRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->put("/api/v1/schools/{$schoolId}/exam-rules", $rules, $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function getSchoolNotificationSettings(?string $token, ?string $refreshToken, int $schoolId): array
    {
        return $this->withRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->get("/api/v1/schools/{$schoolId}/notification-settings", [], $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $settings
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function updateSchoolNotificationSettings(?string $token, ?string $refreshToken, int $schoolId, array $settings): array
    {
        return $this->withRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->put(
                "/api/v1/schools/{$schoolId}/notification-settings",
                ['settings' => $settings],
                $accessToken
            )
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function getSchoolSettingKey(?string $token, ?string $refreshToken, int $schoolId, string $key): array
    {
        return $this->withRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->get("/api/v1/schools/{$schoolId}/settings/{$key}", [], $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function updateSchoolSettingKey(?string $token, ?string $refreshToken, int $schoolId, string $key, mixed $value): array
    {
        return $this->withRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->put(
                "/api/v1/schools/{$schoolId}/settings/{$key}",
                ['value' => $value],
                $accessToken
            )
        );
    }

    private function request(): PendingRequest
    {
        return Http::timeout((int) config('services.settings.timeout', 15))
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
            Log::error('Settings service unreachable', ['path' => $path, 'message' => $e->getMessage()]);
            throw new SettingsServiceException('Settings service is unavailable.');
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function put(string $path, array $data = [], ?string $token = null): Response
    {
        try {
            $client = $this->request();
            if ($token) {
                $client = $client->withToken($token);
            }

            return $client->put("{$this->baseUrl()}{$path}", $data);
        } catch (ConnectionException $e) {
            Log::error('Settings service unreachable', ['path' => $path, 'message' => $e->getMessage()]);
            throw new SettingsServiceException('Settings service is unavailable.');
        }
    }

    /**
     * @return array<string, string>
     */
    private function internalHeaders(): array
    {
        $key = (string) config('services.settings.internal_service_key', '');
        if ($key === '') {
            throw new SettingsServiceException('Settings internal key is not configured.');
        }

        return ['X-OEMS-Internal-Key' => $key];
    }

    private function baseUrl(): string
    {
        $serviceName = (string) config('services.settings.service_name', 'settings-service');
        $baseUrl = $this->consul->resolveServiceBaseUrl($serviceName, 'settings');

        if ($baseUrl === null || $baseUrl === '') {
            throw new SettingsServiceException('Settings service could not be discovered.');
        }

        return rtrim($baseUrl, '/');
    }

    /**
     * @return array{status:int,body:array<string,mixed>}
     */
    private function jsonResult(Response $response): array
    {
        if (! $response->successful() && ! in_array($response->status(), [400, 401, 403, 404, 422, 429], true)) {
            Log::error('Settings API error', ['status' => $response->status(), 'body' => $response->body()]);
            throw new SettingsServiceException('Settings service is unavailable.');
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
            throw new SettingsServiceException('Auth token missing.');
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
