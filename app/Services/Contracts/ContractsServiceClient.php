<?php

namespace App\Services\Contracts;

use App\Exceptions\ContractsServiceException;
use App\Services\Auth\ConsulService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ContractsServiceClient
{
    public function __construct(
        private readonly ConsulService $consul,
    ) {}

    /**
     * @param  array<string, mixed>  $query
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function listContracts(?string $token, ?string $refreshToken, array $query = []): array
    {
        return $this->withRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->get('/api/v1/contracts', $query, $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function createContract(?string $token, ?string $refreshToken, array $data): array
    {
        return $this->withRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->post('/api/v1/contracts', $data, $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function getContract(?string $token, ?string $refreshToken, int $contractId): array
    {
        return $this->withRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->get("/api/v1/contracts/{$contractId}", [], $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function updateContract(?string $token, ?string $refreshToken, int $contractId, array $data): array
    {
        return $this->withRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->put("/api/v1/contracts/{$contractId}", $data, $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function activate(?string $token, ?string $refreshToken, int $contractId): array
    {
        return $this->withRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->post("/api/v1/contracts/{$contractId}/activate", [], $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function suspend(?string $token, ?string $refreshToken, int $contractId): array
    {
        return $this->withRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->post("/api/v1/contracts/{$contractId}/suspend", [], $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function renew(?string $token, ?string $refreshToken, int $contractId, array $data): array
    {
        return $this->withRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->post("/api/v1/contracts/{$contractId}/renew", $data, $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function schoolContracts(?string $token, ?string $refreshToken, int $schoolId, array $query = []): array
    {
        return $this->withRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->get("/api/v1/schools/{$schoolId}/contracts", $query, $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function schoolSubscription(?string $token, ?string $refreshToken, int $schoolId): array
    {
        return $this->withRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->get("/api/v1/schools/{$schoolId}/subscription", [], $accessToken)
        );
    }

    private function request(): PendingRequest
    {
        return Http::timeout((int) config('services.contracts.timeout', 15))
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

            $response = $client->get("{$this->baseUrl()}{$path}", $query);
            error_log(sprintf('[contracts-client] %s -> %d', $path, $response->status()));

            return $response;
        } catch (ConnectionException $e) {
            Log::error('Contracts service unreachable', ['path' => $path, 'message' => $e->getMessage()]);
            throw new ContractsServiceException('Contracts service is unavailable.');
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

            $response = $client->post("{$this->baseUrl()}{$path}", $data);
            error_log(sprintf('[contracts-client] %s -> %d', $path, $response->status()));

            return $response;
        } catch (ConnectionException $e) {
            Log::error('Contracts service unreachable', ['path' => $path, 'message' => $e->getMessage()]);
            throw new ContractsServiceException('Contracts service is unavailable.');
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

            $response = $client->put("{$this->baseUrl()}{$path}", $data);
            error_log(sprintf('[contracts-client] %s -> %d', $path, $response->status()));

            return $response;
        } catch (ConnectionException $e) {
            Log::error('Contracts service unreachable', ['path' => $path, 'message' => $e->getMessage()]);
            throw new ContractsServiceException('Contracts service is unavailable.');
        }
    }

    /**
     * @return array<string, string>
     */
    private function internalHeaders(): array
    {
        $key = (string) config('services.contracts.internal_service_key', '');
        if ($key === '') {
            throw new ContractsServiceException('Contracts internal key is not configured.');
        }

        return ['X-OEMS-Internal-Key' => $key];
    }

    private function baseUrl(): string
    {
        $serviceName = (string) config('services.contracts.service_name', 'contracts-service');
        $baseUrl = $this->consul->resolveServiceBaseUrl($serviceName, 'contracts');

        if ($baseUrl === null || $baseUrl === '') {
            throw new ContractsServiceException('Contracts service could not be discovered.');
        }

        return rtrim($baseUrl, '/');
    }

    /**
     * @return array{status:int,body:array<string,mixed>}
     */
    private function jsonResult(Response $response): array
    {
        if (! $response->successful() && ! in_array($response->status(), [401, 403, 404, 422, 429], true)) {
            Log::error('Contracts API error', ['status' => $response->status(), 'body' => $response->body()]);
            throw new ContractsServiceException('Contracts service is unavailable.');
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
            throw new ContractsServiceException('Auth token missing.');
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
