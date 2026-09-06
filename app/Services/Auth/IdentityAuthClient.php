<?php

namespace App\Services\Auth;

use App\Exceptions\IdentityServiceException;
use Illuminate\Http\Client\ConnectionException;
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
            $this->identityPost('/api/v1/student/login', compact('email', 'password'))
        );
    }

    /**
     * Mint JWTs for a student already authenticated in the BFF session.
     *
     * @return array{success:bool,token?:string,refresh_token?:string,user?:array<string,mixed>,message?:string}
     */
    public function issueStudentTokens(int $userId): array
    {
        return $this->authResult(
            $this->identityPost('/api/v1/internal/students/token', ['user_id' => $userId])
        );
    }

    public function studentSendOtp(string $phone): array
    {
        return $this->jsonResult(
            $this->identityPost('/api/v1/student/otp/send', ['phone' => $phone])
        );
    }

    public function studentVerifyOtp(string $phone, string $otp): array
    {
        return $this->authResult(
            $this->identityPost('/api/v1/student/otp/verify', compact('phone', 'otp'))
        );
    }

    public function studentForcePasswordChange(?string $token, string $password, string $passwordConfirmation): array
    {
        if ($token === null || $token === '') {
            throw new IdentityServiceException('Auth token missing.');
        }

        return $this->jsonResult(
            $this->identityPost('/api/v1/student/password/force-change', [
                'password' => $password,
                'password_confirmation' => $passwordConfirmation,
            ], $token)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>}
     */
    public function studentForcePasswordChangeWithRefresh(
        ?string $token,
        ?string $refreshToken,
        string $password,
        string $passwordConfirmation,
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->identityPost('/api/v1/student/password/force-change', [
                'password' => $password,
                'password_confirmation' => $passwordConfirmation,
            ], $accessToken)
        );
    }

    public function studentLogout(?string $token): void
    {
        $this->logoutWithToken($token, '/api/v1/student/logout');
    }

    /**
     * @return array{status:int,body:array<string,mixed>}
     */
    public function studentSendPasswordChange(
        ?string $token,
        ?string $refreshToken,
        string $currentPassword,
        string $password,
        string $passwordConfirmation,
    ): array {
        if ($token === null || $token === '') {
            throw new IdentityServiceException('Auth token missing.');
        }

        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->identityPost('/api/v1/student/password/change/send', [
                'current_password' => $currentPassword,
                'password' => $password,
                'password_confirmation' => $passwordConfirmation,
            ], $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>}
     */
    public function studentResendPasswordChange(?string $token, ?string $refreshToken): array
    {
        if ($token === null || $token === '') {
            throw new IdentityServiceException('Auth token missing.');
        }

        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->identityPost('/api/v1/student/password/change/resend', [], $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>}
     */
    public function studentVerifyPasswordChange(?string $token, ?string $refreshToken, string $challengeId, string $otp): array
    {
        if ($token === null || $token === '') {
            throw new IdentityServiceException('Auth token missing.');
        }

        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->identityPost('/api/v1/student/password/change/verify', [
                'challenge_id' => $challengeId,
                'otp' => $otp,
            ], $accessToken)
        );
    }

    // --- Admin ---

    public function adminLogin(string $email, string $password): array
    {
        return $this->jsonResult(
            $this->identityPost('/api/v1/admin/login', compact('email', 'password'))
        );
    }

    public function adminSendOtp(string $email): array
    {
        return $this->jsonResult(
            $this->identityPost('/api/v1/admin/otp/send', compact('email'))
        );
    }

    public function adminVerifyOtp(string $challengeId, string $otp): array
    {
        return $this->authResult(
            $this->identityPost('/api/v1/admin/otp/verify', [
                'challenge_id' => $challengeId,
                'otp' => $otp,
            ])
        );
    }

    public function adminSendMobileOtp(string $mobile): array
    {
        return $this->jsonResult(
            $this->identityPost('/api/v1/admin/otp/mobile/send', compact('mobile'))
        );
    }

    public function adminVerifyMobileOtp(string $mobile, string $otp): array
    {
        return $this->authResult(
            $this->identityPost('/api/v1/admin/otp/mobile/verify', compact('mobile', 'otp'))
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminResetStudentPassword(
        ?string $token,
        ?string $refreshToken,
        int $studentId,
        string $password,
        bool $mustChangePassword = false,
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->identityPost("/api/v1/admin/students/{$studentId}/password/reset", [
                'password' => $password,
                'must_change_password' => $mustChangePassword,
            ], $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminCreateStudent(
        ?string $token,
        ?string $refreshToken,
        array $data,
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->identityPost('/api/v1/admin/students', $data, $accessToken)
        );
    }

    /**
     * @param  list<array{name:string,email:string,password:string,must_change_password?:bool}>  $students
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminBulkCreateStudents(
        ?string $token,
        ?string $refreshToken,
        array $students,
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->identityPost('/api/v1/admin/students/bulk', [
                'students' => $students,
            ], $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>}
     */
    public function hashPassword(string $password): array
    {
        return $this->jsonResult(
            $this->identityPost('/api/v1/password/hash', [
                'password' => $password,
            ])
        );
    }

    public function adminLogout(?string $token): void
    {
        $this->logoutWithToken($token, '/api/v1/admin/logout');
    }

    /**
     * @return array{status:int,body:array<string,mixed>}
     */
    public function adminSendPasswordChange(
        ?string $token,
        ?string $refreshToken,
        string $currentPassword,
        string $password,
        string $passwordConfirmation,
    ): array {
        if ($token === null || $token === '') {
            throw new IdentityServiceException('Auth token missing.');
        }

        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->identityPost('/api/v1/admin/password/change/send', [
                'current_password' => $currentPassword,
                'password' => $password,
                'password_confirmation' => $passwordConfirmation,
            ], $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>}
     */
    public function adminResendPasswordChange(?string $token, ?string $refreshToken): array
    {
        if ($token === null || $token === '') {
            throw new IdentityServiceException('Auth token missing.');
        }

        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->identityPost('/api/v1/admin/password/change/resend', [], $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>}
     */
    public function adminVerifyPasswordChange(?string $token, ?string $refreshToken, string $challengeId, string $otp): array
    {
        if ($token === null || $token === '') {
            throw new IdentityServiceException('Auth token missing.');
        }

        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->identityPost('/api/v1/admin/password/change/verify', [
                'challenge_id' => $challengeId,
                'otp' => $otp,
            ], $accessToken)
        );
    }

    // --- SuperAdmin ---

    public function superAdminLogin(string $email, string $password): array
    {
        return $this->jsonResult(
            $this->identityPost('/api/v1/superadmin/login', compact('email', 'password'))
        );
    }

    public function superAdminSendOtp(string $email): array
    {
        return $this->jsonResult(
            $this->identityPost('/api/v1/superadmin/otp/send', compact('email'))
        );
    }

    public function superAdminVerifyOtp(string $challengeId, string $otp): array
    {
        return $this->authResult(
            $this->identityPost('/api/v1/superadmin/otp/verify', [
                'challenge_id' => $challengeId,
                'otp' => $otp,
            ])
        );
    }

    public function superAdminSendMobileOtp(string $mobile): array
    {
        return $this->jsonResult(
            $this->identityPost('/api/v1/superadmin/otp/mobile/send', compact('mobile'))
        );
    }

    public function superAdminVerifyMobileOtp(string $mobile, string $otp): array
    {
        return $this->authResult(
            $this->identityPost('/api/v1/superadmin/otp/mobile/verify', compact('mobile', 'otp'))
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function superAdminResetAdminPassword(
        ?string $token,
        ?string $refreshToken,
        int $adminId,
        string $password,
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->identityPost("/api/v1/superadmin/admins/{$adminId}/password/reset", [
                'password' => $password,
            ], $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function superAdminCreateAdmin(
        ?string $token,
        ?string $refreshToken,
        array $data,
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->identityPost('/api/v1/superadmin/admins', $data, $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function superAdminCreateSubSuperAdmin(
        ?string $token,
        ?string $refreshToken,
        array $data,
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->identityPost('/api/v1/superadmin/sub-superadmins', $data, $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function superAdminResetSubSuperAdminPassword(
        ?string $token,
        ?string $refreshToken,
        int $subSuperAdminId,
        string $password,
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->identityPost("/api/v1/superadmin/sub-superadmins/{$subSuperAdminId}/password/reset", [
                'password' => $password,
            ], $accessToken)
        );
    }

    public function superAdminLogout(?string $token): void
    {
        $this->logoutWithToken($token, '/api/v1/superadmin/logout');
    }

    /**
     * @return array{status:int,body:array<string,mixed>}
     */
    public function superAdminSendPasswordChange(
        ?string $token,
        ?string $refreshToken,
        string $currentPassword,
        string $password,
        string $passwordConfirmation,
    ): array {
        if ($token === null || $token === '') {
            throw new IdentityServiceException('Auth token missing.');
        }

        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->identityPost('/api/v1/superadmin/password/change/send', [
                'current_password' => $currentPassword,
                'password' => $password,
                'password_confirmation' => $passwordConfirmation,
            ], $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>}
     */
    public function superAdminResendPasswordChange(?string $token, ?string $refreshToken): array
    {
        if ($token === null || $token === '') {
            throw new IdentityServiceException('Auth token missing.');
        }

        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->identityPost('/api/v1/superadmin/password/change/resend', [], $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>}
     */
    public function superAdminVerifyPasswordChange(?string $token, ?string $refreshToken, string $challengeId, string $otp): array
    {
        if ($token === null || $token === '') {
            throw new IdentityServiceException('Auth token missing.');
        }

        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->identityPost('/api/v1/superadmin/password/change/verify', [
                'challenge_id' => $challengeId,
                'otp' => $otp,
            ], $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>}
     */
    public function refreshAccessToken(?string $refreshToken): array
    {
        if ($refreshToken === null || $refreshToken === '') {
            throw new IdentityServiceException('Refresh token missing.');
        }

        return $this->jsonResult(
            $this->identityPost('/api/v1/token/refresh', [
                'refresh_token' => $refreshToken,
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
     * @param  array<string, mixed>  $data
     */
    private function identityPost(string $path, array $data = [], ?string $token = null): Response
    {
        try {
            $client = $this->request();
            if ($token !== null && $token !== '') {
                $client = $client->withToken($token);
            }

            return $client->post("{$this->baseUrl()}{$path}", $data);
        } catch (ConnectionException $e) {
            Log::error('Identity service unreachable', ['path' => $path, 'message' => $e->getMessage()]);
            throw new IdentityServiceException('Identity service is unavailable.');
        }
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
     * @return array{success:bool,token?:string,token_type?:string,expires_in?:int,user?:array<string,mixed>,message?:string,refresh_token?:string}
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

    /**
     * @param  callable(string):Response  $callback
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    private function jsonResultWithTokenRefresh(?string $token, ?string $refreshToken, callable $callback): array
    {
        if ($token === null || $token === '') {
            throw new IdentityServiceException('Auth token missing.');
        }

        $response = $callback($token);
        $result = $this->jsonResult($response);

        if (($result['status'] ?? 0) !== 401 || $refreshToken === null || $refreshToken === '') {
            return $result;
        }

        $refresh = $this->refreshAccessToken($refreshToken);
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

    private function logoutWithToken(?string $token, string $path): void
    {
        if ($token === null || $token === '') {
            return;
        }

        try {
            $response = $this->identityPost($path, [], $token);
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
