<?php

namespace App\Services\Admin;

use App\Exceptions\AdminServiceException;
use App\Services\Auth\ConsulService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AdminServiceClient
{
    public function __construct(
        private readonly ConsulService $consul,
    ) {}

    public function isEnabled(): bool
    {
        return filter_var(config('services.admin.enabled', true), FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function listAdmins(?string $token, ?string $refreshToken, array $query = []): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->get('/api/v1/admins', $query, $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function showAdmin(?string $token, ?string $refreshToken, int $adminId): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->get("/api/v1/admins/{$adminId}", [], $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function createAdmin(?string $token, ?string $refreshToken, array $data): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->post('/api/v1/admins', $data, $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function updateAdmin(?string $token, ?string $refreshToken, int $adminId, array $data): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->put("/api/v1/admins/{$adminId}", $data, $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function createSchoolAdmin(?string $token, ?string $refreshToken, int $schoolId, array $data): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->post("/api/v1/schools/{$schoolId}/admins", $data, $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function updateSchoolAdmin(?string $token, ?string $refreshToken, int $schoolId, int $adminId, array $data): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->put("/api/v1/schools/{$schoolId}/admins/{$adminId}", $data, $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function listStaff(?string $token, ?string $refreshToken, array $query = []): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->get('/api/v1/staff', $query, $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function showStaff(?string $token, ?string $refreshToken, int $staffId): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->get("/api/v1/staff/{$staffId}", [], $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminMe(?string $token, ?string $refreshToken): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->get('/api/v1/admin/me', [], $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function superAdminMe(?string $token, ?string $refreshToken): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->get('/api/v1/superadmin/me', [], $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminRequestTargets(?string $token, ?string $refreshToken): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->get('/api/v1/admin-requests/targets', [], $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function listAdminRequests(?string $token, ?string $refreshToken, array $query = []): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->get('/api/v1/admin-requests', $query, $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function createAdminRequest(?string $token, ?string $refreshToken, array $data): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->post('/api/v1/admin-requests', $data, $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function actionAdminRequest(?string $token, ?string $refreshToken, int $requestId, array $data): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->post("/api/v1/admin-requests/{$requestId}/action", $data, $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function listSubSuperAdmins(?string $token, ?string $refreshToken): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->get('/api/v1/sub-superadmins', [], $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function showSubSuperAdmin(?string $token, ?string $refreshToken, int $id): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->get("/api/v1/sub-superadmins/{$id}", [], $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function createSubSuperAdmin(?string $token, ?string $refreshToken, array $data): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->post('/api/v1/sub-superadmins', $data, $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function updateSubSuperAdmin(?string $token, ?string $refreshToken, int $id, array $data): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->put("/api/v1/sub-superadmins/{$id}", $data, $accessToken)
        );
    }

    private function request(): PendingRequest
    {
        return Http::timeout((int) config('services.admin.timeout', 15))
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
            if ($token !== null && $token !== '') {
                $client = $client->withToken($token);
            }

            return $client->get("{$this->baseUrl()}{$path}", $query);
        } catch (ConnectionException $e) {
            Log::error('Admin service unreachable', ['path' => $path, 'message' => $e->getMessage()]);
            throw new AdminServiceException('Admin service is unavailable.');
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function post(string $path, array $data = [], ?string $token = null): Response
    {
        try {
            $client = $this->request();
            if ($token !== null && $token !== '') {
                $client = $client->withToken($token);
            }

            return $client->post("{$this->baseUrl()}{$path}", $data);
        } catch (ConnectionException $e) {
            Log::error('Admin service unreachable', ['path' => $path, 'message' => $e->getMessage()]);
            throw new AdminServiceException('Admin service is unavailable.');
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function put(string $path, array $data = [], ?string $token = null): Response
    {
        try {
            $client = $this->request();
            if ($token !== null && $token !== '') {
                $client = $client->withToken($token);
            }

            return $client->put("{$this->baseUrl()}{$path}", $data);
        } catch (ConnectionException $e) {
            Log::error('Admin service unreachable', ['path' => $path, 'message' => $e->getMessage()]);
            throw new AdminServiceException('Admin service is unavailable.');
        }
    }

    /**
     * @return array<string, string>
     */
    private function internalHeaders(): array
    {
        $key = (string) config('services.admin.internal_service_key', '');
        if ($key === '') {
            throw new AdminServiceException('Admin internal key is not configured.');
        }

        return ['X-OEMS-Internal-Key' => $key];
    }

    private function baseUrl(): string
    {
        $serviceName = (string) config('services.admin.service_name', 'admin-service');
        $baseUrl = $this->consul->resolveServiceBaseUrl($serviceName, 'admin');

        if ($baseUrl === null || $baseUrl === '') {
            throw new AdminServiceException('Admin service could not be discovered.');
        }

        return rtrim($baseUrl, '/');
    }

    /**
     * @return array{status:int,body:array<string,mixed>}
     */
    private function jsonResult(Response $response): array
    {
        if (! $response->successful() && ! in_array($response->status(), [400, 401, 403, 404, 422, 429], true)) {
            Log::error('Admin API error', ['status' => $response->status(), 'body' => $response->body()]);
            throw new AdminServiceException('Admin service is unavailable.');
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
    private function jsonResultWithTokenRefresh(?string $token, ?string $refreshToken, callable $callback): array
    {
        if ($token === null || $token === '') {
            throw new AdminServiceException('Auth token missing.');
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
