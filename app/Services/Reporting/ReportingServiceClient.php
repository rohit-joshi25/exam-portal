<?php

namespace App\Services\Reporting;

use App\Exceptions\ReportingServiceException;
use App\Services\Auth\ConsulService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ReportingServiceClient
{
    public function __construct(
        private readonly ConsulService $consul,
    ) {}

    public function isEnabled(): bool
    {
        return filter_var(config('services.reporting.enabled', true), FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function listSecurityLogs(?string $token, ?string $refreshToken, array $query = []): array
    {
        return $this->withRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->get('/api/v1/security-logs', $query, $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array{status:int,body:string,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function exportSecurityLogs(?string $token, ?string $refreshToken, array $query = []): array
    {
        return $this->withRefreshRaw(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->get('/api/v1/security-logs/export', $query, $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function listAdminSecurityLogs(?string $token, ?string $refreshToken, array $query = []): array
    {
        return $this->withRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->get('/api/v1/admin/security-logs', $query, $accessToken)
        );
    }

    /**
     * @return array{status:int,body:string,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function exportAdminSecurityLogs(?string $token, ?string $refreshToken): array
    {
        return $this->withRefreshRaw(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->get('/api/v1/admin/security-logs/export', [], $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function listStudentSecurityLogs(?string $token, ?string $refreshToken, array $query = []): array
    {
        return $this->withRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->get('/api/v1/admin/security-logs/students', $query, $accessToken)
        );
    }

    /**
     * @return array{status:int,body:string,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function exportStudentSecurityLogs(?string $token, ?string $refreshToken): array
    {
        return $this->withRefreshRaw(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->get('/api/v1/admin/security-logs/students/export', [], $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function superAdminAnalytics(?string $token, ?string $refreshToken): array
    {
        return $this->withRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->get('/api/v1/reports/analytics', [], $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function superAdminExams(?string $token, ?string $refreshToken, array $query = []): array
    {
        return $this->withRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->get('/api/v1/reports/exams', $query, $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function superAdminSchools(?string $token, ?string $refreshToken, array $query = []): array
    {
        return $this->withRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->get('/api/v1/reports/schools', $query, $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminAnalytics(?string $token, ?string $refreshToken): array
    {
        return $this->withRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->get('/api/v1/admin/reports/analytics', [], $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminExams(?string $token, ?string $refreshToken, array $query = []): array
    {
        return $this->withRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->get('/api/v1/admin/reports/exams', $query, $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminExamDetail(?string $token, ?string $refreshToken, int $examId, array $query = []): array
    {
        return $this->withRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->get("/api/v1/admin/reports/exams/{$examId}", $query, $accessToken)
        );
    }

    /**
     * @return array{status:int,body:string,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminExamDetailExport(?string $token, ?string $refreshToken, int $examId): array
    {
        return $this->withRefreshRaw(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->get("/api/v1/admin/reports/exams/{$examId}/export", [], $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminExamViolations(?string $token, ?string $refreshToken, int $examId, array $query = []): array
    {
        return $this->withRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->get("/api/v1/admin/reports/exams/{$examId}/violations", $query, $accessToken)
        );
    }

    /**
     * @return array{status:int,body:string,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminExamViolationsExport(?string $token, ?string $refreshToken, int $examId): array
    {
        return $this->withRefreshRaw(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->get("/api/v1/admin/reports/exams/{$examId}/violations/export", [], $accessToken)
        );
    }

    /**
     * Fire-and-forget write path used by SecurityLogger.
     *
     * @param  array<string, mixed>  $data
     */
    public function createSecurityLog(array $data): void
    {
        if (! $this->isEnabled()) {
            throw new ReportingServiceException('Reporting service is disabled.');
        }

        try {
            $response = $this->request()->post("{$this->baseUrl()}/api/v1/security-logs", $data);
            if (! $response->successful()) {
                throw new ReportingServiceException('Reporting service rejected security log write.');
            }
        } catch (ConnectionException $e) {
            throw new ReportingServiceException('Reporting service is unavailable.');
        }
    }

    private function request(): PendingRequest
    {
        return Http::timeout((int) config('services.reporting.timeout', 15))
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
            Log::error('Reporting service unreachable', ['path' => $path, 'message' => $e->getMessage()]);
            throw new ReportingServiceException('Reporting service is unavailable.');
        }
    }

    /**
     * @return array<string, string>
     */
    private function internalHeaders(): array
    {
        $key = (string) config('services.reporting.internal_service_key', '');
        if ($key === '') {
            throw new ReportingServiceException('Reporting internal key is not configured.');
        }

        return ['X-OEMS-Internal-Key' => $key];
    }

    private function baseUrl(): string
    {
        $serviceName = (string) config('services.reporting.service_name', 'reporting-service');
        $baseUrl = $this->consul->resolveServiceBaseUrl($serviceName, 'reporting');

        if ($baseUrl === null || $baseUrl === '') {
            throw new ReportingServiceException('Reporting service could not be discovered.');
        }

        return rtrim($baseUrl, '/');
    }

    /**
     * @return array{status:int,body:array<string,mixed>}
     */
    private function jsonResult(Response $response): array
    {
        if (! $response->successful() && ! in_array($response->status(), [400, 401, 403, 404, 422, 429], true)) {
            Log::error('Reporting API error', ['status' => $response->status(), 'body' => $response->body()]);
            throw new ReportingServiceException('Reporting service is unavailable.');
        }

        return [
            'status' => $response->status(),
            'body' => $response->json() ?? [],
        ];
    }

    /**
     * @return array{status:int,body:string}
     */
    private function rawResult(Response $response): array
    {
        if (! $response->successful() && ! in_array($response->status(), [400, 401, 403, 404, 422, 429], true)) {
            Log::error('Reporting API error', ['status' => $response->status(), 'body' => $response->body()]);
            throw new ReportingServiceException('Reporting service is unavailable.');
        }

        return [
            'status' => $response->status(),
            'body' => (string) $response->body(),
        ];
    }

    /**
     * @param  callable(string):Response  $callback
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    private function withRefresh(?string $token, ?string $refreshToken, callable $callback): array
    {
        if ($token === null || $token === '') {
            throw new ReportingServiceException('Auth token missing.');
        }

        $result = $this->jsonResult($callback($token));
        if (($result['status'] ?? 0) !== 401 || ! $refreshToken) {
            return $result;
        }

        return $this->retryAfterRefresh($refreshToken, $callback, $result, false);
    }

    /**
     * @param  callable(string):Response  $callback
     * @return array{status:int,body:string,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    private function withRefreshRaw(?string $token, ?string $refreshToken, callable $callback): array
    {
        if ($token === null || $token === '') {
            throw new ReportingServiceException('Auth token missing.');
        }

        $result = $this->rawResult($callback($token));
        if (($result['status'] ?? 0) !== 401 || ! $refreshToken) {
            return $result;
        }

        return $this->retryAfterRefresh($refreshToken, $callback, $result, true);
    }

    /**
     * @param  callable(string):Response  $callback
     * @param  array{status:int,body:mixed}  $result
     * @return array{status:int,body:mixed,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    private function retryAfterRefresh(string $refreshToken, callable $callback, array $result, bool $raw): array
    {
        $refresh = app(\App\Services\Auth\IdentityAuthClient::class)->refreshAccessToken($refreshToken);
        if (($refresh['status'] ?? 0) !== 200 || ! ($refresh['body']['success'] ?? false)) {
            return $result;
        }

        $newAccessToken = (string) ($refresh['body']['token'] ?? '');
        if ($newAccessToken === '') {
            return $result;
        }

        $retry = $raw ? $this->rawResult($callback($newAccessToken)) : $this->jsonResult($callback($newAccessToken));
        $retry['refreshed_token'] = $newAccessToken;
        $retry['refreshed_refresh_token'] = (string) ($refresh['body']['refresh_token'] ?? '');

        return $retry;
    }
}
