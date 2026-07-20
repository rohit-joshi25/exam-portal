<?php

namespace App\Services\School;

use App\Exceptions\SchoolServiceException;
use App\Services\Auth\ConsulService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SchoolServiceClient
{
    public function __construct(
        private readonly ConsulService $consul,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function superAdminCreateSchool(
        ?string $token,
        ?string $refreshToken,
        array $data,
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->schoolPost('/api/v1/schools', $data, $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function superAdminUpdateSchool(
        ?string $token,
        ?string $refreshToken,
        int $schoolId,
        array $data,
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->schoolPut("/api/v1/schools/{$schoolId}", $data, $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function superAdminToggleSchoolSuspension(
        ?string $token,
        ?string $refreshToken,
        int $schoolId,
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->schoolPost("/api/v1/schools/{$schoolId}/toggle-suspension", [], $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminUpdateSchoolProfile(
        ?string $token,
        ?string $refreshToken,
        array $data,
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->schoolPut('/api/v1/schools/me', $data, $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminGetSchoolProfile(
        ?string $token,
        ?string $refreshToken,
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->schoolGet('/api/v1/schools/me', [], $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>}
     */
    public function internalGetSchoolProfile(int $schoolId): array
    {
        // Uses existing internal route (no JWT). After school redeploy, response includes name/code.
        $result = $this->jsonResult(
            $this->schoolGet("/api/v1/schools/{$schoolId}/is-active")
        );

        if (($result['status'] ?? 500) !== 200 || ! ($result['body']['success'] ?? false)) {
            return $result;
        }

        $body = $result['body'];
        $result['body'] = [
            'success' => true,
            'school' => [
                'id' => (int) ($body['school_id'] ?? $schoolId),
                'name' => $body['name'] ?? null,
                'code' => $body['code'] ?? null,
                'status' => $body['status'] ?? null,
                'is_active' => $body['is_active'] ?? null,
                'logo' => $body['logo'] ?? null,
                'city' => $body['city'] ?? null,
                'state' => $body['state'] ?? null,
                'address' => $body['address'] ?? null,
                'email' => $body['email'] ?? null,
                'contact_number' => $body['contact_number'] ?? null,
            ],
        ];

        return $result;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminCreateStaffRequest(
        ?string $token,
        ?string $refreshToken,
        array $data,
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->schoolPost('/api/v1/staff-requests', $data, $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function superAdminApproveStaffRequest(
        ?string $token,
        ?string $refreshToken,
        int $staffRequestId,
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->schoolPost("/api/v1/superadmin/staff-requests/{$staffRequestId}/approve", [], $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function superAdminRejectStaffRequest(
        ?string $token,
        ?string $refreshToken,
        int $staffRequestId,
        string $rejectionReason,
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->schoolPost("/api/v1/superadmin/staff-requests/{$staffRequestId}/reject", [
                'rejection_reason' => $rejectionReason,
            ], $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function superAdminUpdateSchoolPermissions(
        ?string $token,
        ?string $refreshToken,
        int $schoolId,
        array $data,
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->schoolPut("/api/v1/schools/{$schoolId}/settings/admin-sidebar-permissions", $data, $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function superAdminListSchools(
        ?string $token,
        ?string $refreshToken,
        array $query = [],
    ): array {
        // Prefer internal catalog — live school JWT currently rejects identity tokens (401).
        try {
            $internal = $this->jsonResult(
                $this->schoolGet('/api/v1/internal/schools', $query)
            );
            if (($internal['status'] ?? 500) === 200 && ($internal['body']['success'] ?? false)) {
                return $internal;
            }
        } catch (SchoolServiceException $e) {
            // Fall through to JWT route (older school deploys without /internal/schools).
        }

        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->schoolGet('/api/v1/schools', $query, $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function superAdminSchoolAnalytics(
        ?string $token,
        ?string $refreshToken,
    ): array {
        try {
            $internal = $this->jsonResult(
                $this->schoolGet('/api/v1/internal/schools/analytics')
            );
            if (($internal['status'] ?? 500) === 200 && ($internal['body']['success'] ?? false)) {
                return $internal;
            }
        } catch (SchoolServiceException $e) {
            // Fall through to JWT route.
        }

        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->schoolGet('/api/v1/schools/analytics', [], $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function superAdminShowSchool(
        ?string $token,
        ?string $refreshToken,
        int $schoolId,
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->schoolGet("/api/v1/schools/{$schoolId}", [], $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminGetSchoolProfile(
        ?string $token,
        ?string $refreshToken,
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->schoolGet('/api/v1/schools/me', [], $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminListStaffRequests(
        ?string $token,
        ?string $refreshToken,
        array $query = [],
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->schoolGet('/api/v1/staff-requests', $query, $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminShowStaffRequest(
        ?string $token,
        ?string $refreshToken,
        int $staffRequestId,
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->schoolGet("/api/v1/staff-requests/{$staffRequestId}", [], $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function superAdminListStaffRequests(
        ?string $token,
        ?string $refreshToken,
        array $query = [],
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->schoolGet('/api/v1/superadmin/staff-requests', $query, $accessToken)
        );
    }

    /**
     * Internal key only — used for sync / health-style school lookups.
     *
     * @return array{status:int,body:array<string,mixed>}
     */
    public function internalSchoolIsActive(int $schoolId): array
    {
        return $this->jsonResult($this->schoolGet("/api/v1/schools/{$schoolId}/is-active"));
    }

    /**
     * Internal key only.
     *
     * @return array{status:int,body:array<string,mixed>}
     */
    public function internalSchoolProfile(int $schoolId): array
    {
        return $this->jsonResult($this->schoolGet("/api/v1/schools/{$schoolId}/profile"));
    }

    private function request(): PendingRequest
    {
        return Http::timeout((int) config('services.school.timeout', 3))
            ->acceptJson()
            ->withHeaders($this->internalHeaders());
    }

    /**
     * @param  array<string, mixed>  $query
     */
    private function schoolGet(string $path, array $query = [], ?string $token = null): Response
    {
        try {
            $client = $this->request();
            if ($token !== null && $token !== '') {
                $client = $client->withToken($token);
            }

            return $client->get("{$this->baseUrl()}{$path}", $query);
        } catch (ConnectionException $e) {
            Log::error('School service unreachable', ['path' => $path, 'message' => $e->getMessage()]);
            throw new SchoolServiceException('School service is unavailable.');
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function schoolPost(string $path, array $data = [], ?string $token = null): Response
    {
        try {
            $client = $this->request();
            if ($token !== null && $token !== '') {
                $client = $client->withToken($token);
            }

            return $client->post("{$this->baseUrl()}{$path}", $data);
        } catch (ConnectionException $e) {
            Log::error('School service unreachable', ['path' => $path, 'message' => $e->getMessage()]);
            throw new SchoolServiceException('School service is unavailable.');
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function schoolPut(string $path, array $data = [], ?string $token = null): Response
    {
        try {
            $client = $this->request();
            if ($token !== null && $token !== '') {
                $client = $client->withToken($token);
            }

            return $client->put("{$this->baseUrl()}{$path}", $data);
        } catch (ConnectionException $e) {
            Log::error('School service unreachable', ['path' => $path, 'message' => $e->getMessage()]);
            throw new SchoolServiceException('School service is unavailable.');
        }
    }

    /**
     * @return array<string, string>
     */
    private function internalHeaders(): array
    {
        $key = (string) config('services.school.internal_service_key', '');

        if ($key === '') {
            throw new SchoolServiceException('School internal key is not configured.');
        }

        return ['X-OEMS-Internal-Key' => $key];
    }

    private function baseUrl(): string
    {
        $serviceName = (string) config('services.school.service_name', 'school-service');
        $baseUrl = $this->consul->resolveServiceBaseUrl($serviceName, 'school');

        if ($baseUrl === null || $baseUrl === '') {
            throw new SchoolServiceException('School service could not be discovered.');
        }

        return rtrim($baseUrl, '/');
    }

    /**
     * @return array{status:int,body:array<string,mixed>}
     */
    private function jsonResult(Response $response): array
    {
        $this->logSchoolCall($response);

        // 404: route/resource missing (e.g. older school deploy). Callers handle empty body.
        if (! $response->successful() && ! in_array($response->status(), [401, 404, 422, 429], true)) {
            Log::error('School API error', ['status' => $response->status(), 'body' => $response->body()]);
            throw new SchoolServiceException('School service is unavailable.');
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
            throw new SchoolServiceException('Auth token missing.');
        }

        $response = $callback($token);
        $result = $this->jsonResult($response);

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

    private function logSchoolCall(Response $response): void
    {
        if (! app()->environment('local')) {
            return;
        }

        $path = parse_url((string) $response->effectiveUri(), PHP_URL_PATH) ?: 'unknown';
        error_log(sprintf('[school-client] %s -> %d', $path, $response->status()));
    }
}
