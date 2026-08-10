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

    public function isEnabled(): bool
    {
        return filter_var(config('services.registration.enabled', true), FILTER_VALIDATE_BOOLEAN);
    }

    // --- Public olympiad (internal key only) ---

    /**
     * @return array{status:int,body:array<string,mixed>}
     */
    public function showOlympiad(string $token): array
    {
        return $this->jsonResult($this->regGet("/api/v1/olympiad/{$token}"));
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>}
     */
    public function checkContact(string $token, array $data): array
    {
        return $this->jsonResult($this->regPost("/api/v1/olympiad/{$token}/check", $data));
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>}
     */
    public function saveStep1(string $token, array $data): array
    {
        return $this->jsonResult($this->regPost("/api/v1/olympiad/{$token}/step1", $data));
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>}
     */
    public function confirmPreview(string $token, array $data): array
    {
        return $this->jsonResult($this->regPost("/api/v1/olympiad/{$token}/preview/confirm", $data));
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>}
     */
    public function createPaymentOrder(string $token, array $data): array
    {
        return $this->jsonResult($this->regPost("/api/v1/olympiad/{$token}/payment/order", $data));
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>}
     */
    public function verifyPayment(string $token, array $data): array
    {
        return $this->jsonResult($this->regPost("/api/v1/olympiad/{$token}/payment/verify", $data));
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>}
     */
    public function markPaymentFailed(string $token, array $data): array
    {
        return $this->jsonResult($this->regPost("/api/v1/olympiad/{$token}/payment/failed", $data));
    }

    /**
     * @return array{status:int,body:array<string,mixed>}
     */
    public function resume(string $resumeToken): array
    {
        return $this->jsonResult($this->regGet("/api/v1/olympiad/resume/{$resumeToken}"));
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>}
     */
    public function verifyCashfreeByResume(string $resumeToken, array $data = []): array
    {
        return $this->jsonResult($this->regPost("/api/v1/olympiad/resume/{$resumeToken}/payment/verify-cashfree", $data));
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>}
     */
    public function capturePaypalByResume(string $resumeToken, array $data = []): array
    {
        return $this->jsonResult($this->regPost("/api/v1/olympiad/resume/{$resumeToken}/payment/capture-paypal", $data));
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>}
     */
    public function lookupStatus(array $data): array
    {
        return $this->jsonResult($this->regPost('/api/v1/olympiad/status/lookup', $data));
    }

    // --- Admin registrations ---

    /**
     * @param  array<string, mixed>  $query
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminListRegistrations(?string $token, ?string $refreshToken, int $examId, array $query = []): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->regGet("/api/v1/admin/exams/{$examId}/registrations", $query, $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminCreateRegistration(?string $token, ?string $refreshToken, int $examId, array $data): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->regPost("/api/v1/admin/exams/{$examId}/registrations", $data, $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminFromStudents(?string $token, ?string $refreshToken, int $examId, array $data): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->regPost("/api/v1/admin/exams/{$examId}/registrations/from-students", $data, $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminAssignSlot(?string $token, ?string $refreshToken, int $examId, int $registrationId, array $data): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->regPost("/api/v1/admin/exams/{$examId}/registrations/{$registrationId}/slot", $data, $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminBulkAssignSlot(?string $token, ?string $refreshToken, int $examId, array $data): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->regPost("/api/v1/admin/exams/{$examId}/registrations/bulk-slot", $data, $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminRefund(?string $token, ?string $refreshToken, int $examId, int $registrationId, array $data = []): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->regPost("/api/v1/admin/exams/{$examId}/registrations/{$registrationId}/refund", $data, $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminUpdateSettings(?string $token, ?string $refreshToken, int $examId, array $data): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->regPut("/api/v1/admin/exams/{$examId}/registration-settings", $data, $accessToken)
        );
    }

    // --- Admin registration slots ---

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminListSlots(?string $token, ?string $refreshToken, int $examId): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->regGet("/api/v1/admin/exams/{$examId}/slots", [], $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminCreateSlot(?string $token, ?string $refreshToken, int $examId, array $data): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->regPost("/api/v1/admin/exams/{$examId}/slots", $data, $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminUpdateSlot(?string $token, ?string $refreshToken, int $examId, int $slotId, array $data): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->regPut("/api/v1/admin/exams/{$examId}/slots/{$slotId}", $data, $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminDeleteSlot(?string $token, ?string $refreshToken, int $examId, int $slotId): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->regDelete("/api/v1/admin/exams/{$examId}/slots/{$slotId}", $accessToken)
        );
    }

    // --- SuperAdmin payment credentials ---

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function saShowPaymentCredentials(?string $token, ?string $refreshToken, int $schoolId): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->regGet("/api/v1/superadmin/schools/{$schoolId}/payment-credentials", [], $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function saUpdatePaymentCredentials(?string $token, ?string $refreshToken, int $schoolId, array $data): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->regPut("/api/v1/superadmin/schools/{$schoolId}/payment-credentials", $data, $accessToken)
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
    private function regGet(string $path, array $query = [], ?string $token = null): Response
    {
        try {
            $client = $this->request();
            if ($token !== null && $token !== '') {
                $client = $client->withToken($token);
            }

            return $client->get("{$this->baseUrl()}{$path}", $query);
        } catch (ConnectionException $e) {
            Log::error('Registration service unreachable', ['path' => $path, 'message' => $e->getMessage()]);
            throw new RegistrationServiceException('Registration service is unavailable.');
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function regPost(string $path, array $data = [], ?string $token = null): Response
    {
        try {
            $client = $this->request();
            if ($token !== null && $token !== '') {
                $client = $client->withToken($token);
            }

            return $client->post("{$this->baseUrl()}{$path}", $data);
        } catch (ConnectionException $e) {
            Log::error('Registration service unreachable', ['path' => $path, 'message' => $e->getMessage()]);
            throw new RegistrationServiceException('Registration service is unavailable.');
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function regPut(string $path, array $data = [], ?string $token = null): Response
    {
        try {
            $client = $this->request();
            if ($token !== null && $token !== '') {
                $client = $client->withToken($token);
            }

            return $client->put("{$this->baseUrl()}{$path}", $data);
        } catch (ConnectionException $e) {
            Log::error('Registration service unreachable', ['path' => $path, 'message' => $e->getMessage()]);
            throw new RegistrationServiceException('Registration service is unavailable.');
        }
    }

    private function regDelete(string $path, ?string $token = null): Response
    {
        try {
            $client = $this->request();
            if ($token !== null && $token !== '') {
                $client = $client->withToken($token);
            }

            return $client->delete("{$this->baseUrl()}{$path}");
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
        if (filter_var(config('services.registration.prefer_fallback', true), FILTER_VALIDATE_BOOLEAN)) {
            $fallback = rtrim((string) config('services.registration.fallback_url', ''), '/');
            if ($fallback !== '') {
                return $fallback;
            }
        }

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
    private function jsonResultWithTokenRefresh(?string $token, ?string $refreshToken, callable $callback): array
    {
        if ($token === null || $token === '') {
            throw new RegistrationServiceException('Auth token missing.');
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
}
