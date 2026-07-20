<?php

namespace App\Services\Registration;

use App\Exceptions\RegistrationServiceException;
use App\Services\Auth\ConsulService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class RegistrationServiceClient
{
    public function __construct(
        private readonly ConsulService $consul,
    ) {}

    /**
     * @param  array<string, mixed>  $query
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function listRegistrations(?string $token, ?string $refreshToken, int $examId, array $query = []): array
    {
        return $this->withRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->get("/api/v1/admin/exams/{$examId}/registrations", $query, $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function createRegistration(?string $token, ?string $refreshToken, int $examId, array $data): array
    {
        return $this->withRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->post("/api/v1/admin/exams/{$examId}/registrations", $data, $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function registerFromStudents(?string $token, ?string $refreshToken, int $examId, array $data): array
    {
        return $this->withRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->post("/api/v1/admin/exams/{$examId}/registrations/from-students", $data, $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function assignSlot(?string $token, ?string $refreshToken, int $examId, int $registrationId, array $data): array
    {
        return $this->withRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->post("/api/v1/admin/exams/{$examId}/registrations/{$registrationId}/slot", $data, $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function updateSettings(?string $token, ?string $refreshToken, int $examId, array $data): array
    {
        return $this->withRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->put("/api/v1/admin/exams/{$examId}/registration-settings", $data, $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function listSlots(?string $token, ?string $refreshToken, int $examId): array
    {
        return $this->withRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->get("/api/v1/admin/exams/{$examId}/slots", [], $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>}
     */
    public function olympiadShow(string $token): array
    {
        return $this->jsonResult($this->get("/api/v1/olympiad/{$token}"));
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>}
     */
    public function olympiadStep1(string $token, array $data): array
    {
        return $this->jsonResult($this->post("/api/v1/olympiad/{$token}/step1", $data));
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>}
     */
    public function checkContact(string $token, array $data): array
    {
        return $this->jsonResult($this->post("/api/v1/olympiad/{$token}/check", $data));
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>}
     */
    public function confirmPreview(string $token, array $data): array
    {
        return $this->jsonResult($this->post("/api/v1/olympiad/{$token}/preview/confirm", $data));
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>}
     */
    public function markPaymentFailed(string $token, array $data): array
    {
        return $this->jsonResult($this->post("/api/v1/olympiad/{$token}/payment/failed", $data));
    }

    /**
     * @return array{status:int,body:array<string,mixed>}
     */
    public function resume(string $resumeToken): array
    {
        return $this->jsonResult($this->get("/api/v1/olympiad/resume/{$resumeToken}"));
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>}
     */
    public function lookupStatus(array $data): array
    {
        return $this->jsonResult($this->post('/api/v1/olympiad/status/lookup', $data));
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function bulkAssignSlot(?string $token, ?string $refreshToken, int $examId, array $data): array
    {
        return $this->withRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->post("/api/v1/admin/exams/{$examId}/registrations/bulk-slot", $data, $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function refund(?string $token, ?string $refreshToken, int $examId, int $registrationId, array $data = []): array
    {
        return $this->withRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->post("/api/v1/admin/exams/{$examId}/registrations/{$registrationId}/refund", $data, $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function storeSlot(?string $token, ?string $refreshToken, int $examId, array $data): array
    {
        return $this->withRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->post("/api/v1/admin/exams/{$examId}/slots", $data, $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function updateSlot(?string $token, ?string $refreshToken, int $examId, int $slotId, array $data): array
    {
        return $this->withRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->put("/api/v1/admin/exams/{$examId}/slots/{$slotId}", $data, $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function deleteSlot(?string $token, ?string $refreshToken, int $examId, int $slotId): array
    {
        return $this->withRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->delete("/api/v1/admin/exams/{$examId}/slots/{$slotId}", $accessToken)
        );
    }

    private function request(): PendingRequest
    {
        return Http::timeout((int) config('services.registration.timeout', 15))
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
            error_log(sprintf('[registration-client] %s -> %d', $path, $response->status()));

            return $response;
        } catch (ConnectionException $e) {
            Log::error('Registration service unreachable', ['path' => $path, 'message' => $e->getMessage()]);
            throw new RegistrationServiceException('Registration service is unavailable.');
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
            error_log(sprintf('[registration-client] %s -> %d', $path, $response->status()));

            return $response;
        } catch (ConnectionException $e) {
            Log::error('Registration service unreachable', ['path' => $path, 'message' => $e->getMessage()]);
            throw new RegistrationServiceException('Registration service is unavailable.');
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
            error_log(sprintf('[registration-client] %s -> %d', $path, $response->status()));

            return $response;
        } catch (ConnectionException $e) {
            Log::error('Registration service unreachable', ['path' => $path, 'message' => $e->getMessage()]);
            throw new RegistrationServiceException('Registration service is unavailable.');
        }
    }

    private function delete(string $path, ?string $token = null): Response
    {
        try {
            $client = $this->request();
            if ($token) {
                $client = $client->withToken($token);
            }
            $response = $client->delete("{$this->baseUrl()}{$path}");
            error_log(sprintf('[registration-client] %s -> %d', $path, $response->status()));

            return $response;
        } catch (ConnectionException $e) {
            Log::error('Registration service unreachable', ['path' => $path, 'message' => $e->getMessage()]);
            throw new RegistrationServiceException('Registration service is unavailable.');
        }
    }

    /**
     * @return array<string, string>
     */
    private function internalHeaders(): array
    {
        $key = (string) config('services.registration.internal_service_key', '');
        if ($key === '') {
            throw new RegistrationServiceException('Registration internal key is not configured.');
        }

        return ['X-OEMS-Internal-Key' => $key];
    }

    private function baseUrl(): string
    {
        $serviceName = (string) config('services.registration.service_name', 'registration-service');
        $baseUrl = $this->consul->resolveServiceBaseUrl($serviceName, 'registration');
        if ($baseUrl === null || $baseUrl === '') {
            throw new RegistrationServiceException('Registration service could not be discovered.');
        }

        return rtrim($baseUrl, '/');
    }

    /**
     * @return array{status:int,body:array<string,mixed>}
     */
    private function jsonResult(Response $response): array
    {
        if (! $response->successful() && ! in_array($response->status(), [401, 403, 404, 422, 429], true)) {
            Log::error('Registration API error', ['status' => $response->status(), 'body' => $response->body()]);
            throw new RegistrationServiceException('Registration service is unavailable.');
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
            throw new RegistrationServiceException('Auth token missing.');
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
