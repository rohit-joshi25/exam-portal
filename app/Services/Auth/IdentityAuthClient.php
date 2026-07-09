<?php

namespace App\Services\Auth;

use App\Exceptions\IdentityServiceException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class IdentityAuthClient
{
    public function __construct(
        private readonly ConsulService $consul,
    ) {}

    // --- Student ---

    public function studentLogin(string $email, string $password): array
    {
        return $this->authResult(
            $this->request()->post("{$this->baseUrl()}/api/v1/student/login", compact('email', 'password'))
        );
    }

    public function studentSendOtp(string $phone): array
    {
        return $this->jsonResult(
            $this->request()->post("{$this->baseUrl()}/api/v1/student/otp/send", ['phone' => $phone])
        );
    }

    public function studentVerifyOtp(string $phone, string $otp): array
    {
        return $this->authResult(
            $this->request()->post("{$this->baseUrl()}/api/v1/student/otp/verify", compact('phone', 'otp'))
        );
    }

    public function studentForcePasswordChange(?string $token, string $password, string $passwordConfirmation): array
    {
        if ($token === null || $token === '') {
            throw new IdentityServiceException('Auth token missing.');
        }

        return $this->jsonResult(
            $this->request()
                ->withToken($token)
                ->post("{$this->baseUrl()}/api/v1/student/password/force-change", [
                    'password' => $password,
                    'password_confirmation' => $passwordConfirmation,
                ])
        );
    }

    public function studentLogout(?string $token): void
    {
        $this->logoutWithToken($token, "{$this->baseUrl()}/api/v1/student/logout");
    }

    /**
     * @return array{status:int,body:array<string,mixed>}
     */
    public function studentSendPasswordChange(
        ?string $token,
        string $currentPassword,
        string $password,
        string $passwordConfirmation,
    ): array {
        if ($token === null || $token === '') {
            throw new IdentityServiceException('Auth token missing.');
        }

        return $this->jsonResult(
            $this->request()
                ->withToken($token)
                ->post("{$this->baseUrl()}/api/v1/student/password/change/send", [
                    'current_password' => $currentPassword,
                    'password' => $password,
                    'password_confirmation' => $passwordConfirmation,
                ])
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>}
     */
    public function studentResendPasswordChange(?string $token): array
    {
        if ($token === null || $token === '') {
            throw new IdentityServiceException('Auth token missing.');
        }

        return $this->jsonResult(
            $this->request()
                ->withToken($token)
                ->post("{$this->baseUrl()}/api/v1/student/password/change/resend")
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>}
     */
    public function studentVerifyPasswordChange(?string $token, string $challengeId, string $otp): array
    {
        if ($token === null || $token === '') {
            throw new IdentityServiceException('Auth token missing.');
        }

        return $this->jsonResult(
            $this->request()
                ->withToken($token)
                ->post("{$this->baseUrl()}/api/v1/student/password/change/verify", [
                    'challenge_id' => $challengeId,
                    'otp' => $otp,
                ])
        );
    }

    // --- Admin ---

    public function adminLogin(string $email, string $password): array
    {
        return $this->jsonResult(
            $this->request()->post("{$this->baseUrl()}/api/v1/admin/login", compact('email', 'password'))
        );
    }

    public function adminSendOtp(string $email): array
    {
        return $this->jsonResult(
            $this->request()->post("{$this->baseUrl()}/api/v1/admin/otp/send", compact('email'))
        );
    }

    public function adminVerifyOtp(string $challengeId, string $otp): array
    {
        return $this->authResult(
            $this->request()->post("{$this->baseUrl()}/api/v1/admin/otp/verify", [
                'challenge_id' => $challengeId,
                'otp' => $otp,
            ])
        );
    }

    public function adminSendMobileOtp(string $mobile): array
    {
        return $this->jsonResult(
            $this->request()->post("{$this->baseUrl()}/api/v1/admin/otp/mobile/send", compact('mobile'))
        );
    }

    public function adminVerifyMobileOtp(string $mobile, string $otp): array
    {
        return $this->authResult(
            $this->request()->post("{$this->baseUrl()}/api/v1/admin/otp/mobile/verify", compact('mobile', 'otp'))
        );
    }

    public function adminLogout(?string $token): void
    {
        $this->logoutWithToken($token, "{$this->baseUrl()}/api/v1/admin/logout");
    }

    /**
     * @return array{status:int,body:array<string,mixed>}
     */
    public function adminSendPasswordChange(
        ?string $token,
        string $currentPassword,
        string $password,
        string $passwordConfirmation,
    ): array {
        if ($token === null || $token === '') {
            throw new IdentityServiceException('Auth token missing.');
        }

        return $this->jsonResult(
            $this->request()
                ->withToken($token)
                ->post("{$this->baseUrl()}/api/v1/admin/password/change/send", [
                    'current_password' => $currentPassword,
                    'password' => $password,
                    'password_confirmation' => $passwordConfirmation,
                ])
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>}
     */
    public function adminResendPasswordChange(?string $token): array
    {
        if ($token === null || $token === '') {
            throw new IdentityServiceException('Auth token missing.');
        }

        return $this->jsonResult(
            $this->request()
                ->withToken($token)
                ->post("{$this->baseUrl()}/api/v1/admin/password/change/resend")
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>}
     */
    public function adminVerifyPasswordChange(?string $token, string $challengeId, string $otp): array
    {
        if ($token === null || $token === '') {
            throw new IdentityServiceException('Auth token missing.');
        }

        return $this->jsonResult(
            $this->request()
                ->withToken($token)
                ->post("{$this->baseUrl()}/api/v1/admin/password/change/verify", [
                    'challenge_id' => $challengeId,
                    'otp' => $otp,
                ])
        );
    }

    // --- SuperAdmin ---

    public function superAdminLogin(string $email, string $password): array
    {
        return $this->jsonResult(
            $this->request()->post("{$this->baseUrl()}/api/v1/superadmin/login", compact('email', 'password'))
        );
    }

    public function superAdminSendOtp(string $email): array
    {
        return $this->jsonResult(
            $this->request()->post("{$this->baseUrl()}/api/v1/superadmin/otp/send", compact('email'))
        );
    }

    public function superAdminVerifyOtp(string $challengeId, string $otp): array
    {
        return $this->authResult(
            $this->request()->post("{$this->baseUrl()}/api/v1/superadmin/otp/verify", [
                'challenge_id' => $challengeId,
                'otp' => $otp,
            ])
        );
    }

    public function superAdminSendMobileOtp(string $mobile): array
    {
        return $this->jsonResult(
            $this->request()->post("{$this->baseUrl()}/api/v1/superadmin/otp/mobile/send", compact('mobile'))
        );
    }

    public function superAdminVerifyMobileOtp(string $mobile, string $otp): array
    {
        return $this->authResult(
            $this->request()->post("{$this->baseUrl()}/api/v1/superadmin/otp/mobile/verify", compact('mobile', 'otp'))
        );
    }

    public function superAdminLogout(?string $token): void
    {
        $this->logoutWithToken($token, "{$this->baseUrl()}/api/v1/superadmin/logout");
    }

    /**
     * @return array{status:int,body:array<string,mixed>}
     */
    public function superAdminSendPasswordChange(
        ?string $token,
        string $currentPassword,
        string $password,
        string $passwordConfirmation,
    ): array {
        if ($token === null || $token === '') {
            throw new IdentityServiceException('Auth token missing.');
        }

        return $this->jsonResult(
            $this->request()
                ->withToken($token)
                ->post("{$this->baseUrl()}/api/v1/superadmin/password/change/send", [
                    'current_password' => $currentPassword,
                    'password' => $password,
                    'password_confirmation' => $passwordConfirmation,
                ])
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>}
     */
    public function superAdminResendPasswordChange(?string $token): array
    {
        if ($token === null || $token === '') {
            throw new IdentityServiceException('Auth token missing.');
        }

        return $this->jsonResult(
            $this->request()
                ->withToken($token)
                ->post("{$this->baseUrl()}/api/v1/superadmin/password/change/resend")
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>}
     */
    public function superAdminVerifyPasswordChange(?string $token, string $challengeId, string $otp): array
    {
        if ($token === null || $token === '') {
            throw new IdentityServiceException('Auth token missing.');
        }

        return $this->jsonResult(
            $this->request()
                ->withToken($token)
                ->post("{$this->baseUrl()}/api/v1/superadmin/password/change/verify", [
                    'challenge_id' => $challengeId,
                    'otp' => $otp,
                ])
        );
    }

    private function request(): PendingRequest
    {
        return Http::timeout((int) config('services.identity.timeout', 3))
            ->acceptJson()
            ->withHeaders($this->internalHeaders());
    }

    /**
     * @return array<string, string>
     */
    private function internalHeaders(): array
    {
        $key = (string) config('services.identity.internal_service_key', '');

        if ($key === '') {
            throw new IdentityServiceException('Identity internal key is not configured.');
        }

        return ['X-OEMS-Internal-Key' => $key];
    }

    private function baseUrl(): string
    {
        $serviceName = (string) config('services.identity.service_name', 'identity-service');
        $baseUrl = $this->consul->resolveServiceBaseUrl($serviceName);

        if ($baseUrl === null || $baseUrl === '') {
            throw new IdentityServiceException('Identity service could not be discovered.');
        }

        return rtrim($baseUrl, '/');
    }

    /**
     * @return array{success:bool,token?:string,token_type?:string,expires_in?:int,user?:array<string,mixed>,message?:string}
     */
    private function authResult(Response $response): array
    {
        $this->logIdentityCall($response);

        if ($response->status() === 401) {
            return [
                'success' => false,
                'message' => $response->json('message', 'Authentication failed.'),
            ];
        }

        if ($response->status() === 422 || $response->status() === 429) {
            return [
                'success' => false,
                'message' => $response->json('message', 'Invalid request.'),
            ];
        }

        if (! $response->successful()) {
            Log::error('Identity auth error', ['status' => $response->status(), 'body' => $response->body()]);
            throw new IdentityServiceException('Identity service is unavailable.');
        }

        $payload = $response->json();
        if (! is_array($payload) || ! ($payload['success'] ?? false)) {
            return [
                'success' => false,
                'message' => is_array($payload) ? ($payload['message'] ?? 'Authentication failed.') : 'Authentication failed.',
            ];
        }

        return $payload;
    }

    /**
     * @return array{status:int,body:array<string,mixed>}
     */
    private function jsonResult(Response $response): array
    {
        $this->logIdentityCall($response);

        if (! $response->successful() && ! in_array($response->status(), [401, 422, 429], true)) {
            Log::error('Identity API error', ['status' => $response->status(), 'body' => $response->body()]);
            throw new IdentityServiceException('Identity service is unavailable.');
        }

        return [
            'status' => $response->status(),
            'body' => $response->json() ?? [],
        ];
    }

    private function logoutWithToken(?string $token, string $url): void
    {
        if ($token === null || $token === '') {
            return;
        }

        try {
            $response = $this->request()->withToken($token)->post($url);
            $this->logIdentityCall($response);
        } catch (\Throwable $e) {
            Log::warning('Identity logout call failed', ['message' => $e->getMessage()]);
        }
    }

    private function logIdentityCall(Response $response): void
    {
        if (! app()->environment('local')) {
            return;
        }

        $path = parse_url((string) $response->effectiveUri(), PHP_URL_PATH) ?: 'unknown';
        error_log(sprintf('[identity-client] %s -> %d', $path, $response->status()));
    }
}
