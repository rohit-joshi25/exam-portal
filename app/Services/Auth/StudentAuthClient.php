<?php

namespace App\Services\Auth;

use App\Exceptions\StudentAuthServiceException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class StudentAuthClient
{
    public function __construct(
        private readonly ConsulService $consul,
    ) {}

    /**
     * @return array{success:bool,token?:string,token_type?:string,expires_in?:int,user?:array<string,mixed>,message?:string}
     */
    public function login(string $email, string $password): array
    {
        $baseUrl = $this->baseUrl();

        try {
            $response = $this->request()
                ->post("{$baseUrl}/api/v1/student/login", [
                    'email' => $email,
                    'password' => $password,
                ]);
        } catch (StudentAuthServiceException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::error('Student auth microservice unreachable', ['message' => $e->getMessage()]);
            throw new StudentAuthServiceException('Student auth service is unavailable.');
        }

        if ($response->status() === 401) {
            return [
                'success' => false,
                'message' => $response->json('message', 'Invalid credentials or your account is inactive.'),
            ];
        }

        if ($response->status() === 422) {
            return [
                'success' => false,
                'message' => $response->json('message', 'Invalid login request.'),
            ];
        }

        if (! $response->successful()) {
            Log::error('Student auth microservice error', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
            throw new StudentAuthServiceException('Student auth service is unavailable.');
        }

        $payload = $response->json();

        if (! is_array($payload) || ! ($payload['success'] ?? false)) {
            return [
                'success' => false,
                'message' => is_array($payload) ? ($payload['message'] ?? 'Login failed.') : 'Login failed.',
            ];
        }

        return $payload;
    }

    /**
     * @return array{status:int,body:array<string,mixed>}
     */
    public function sendOtp(string $phone): array
    {
        $baseUrl = $this->baseUrl();

        try {
            $response = $this->request()
                ->post("{$baseUrl}/api/v1/student/otp/send", [
                    'phone' => $phone,
                ]);
        } catch (StudentAuthServiceException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::error('Student auth OTP send unreachable', ['message' => $e->getMessage()]);
            throw new StudentAuthServiceException('Student auth service is unavailable.');
        }

        if (! $response->successful()) {
            Log::error('Student auth OTP send error', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
            throw new StudentAuthServiceException('Student auth service is unavailable.');
        }

        return [
            'status' => $response->status(),
            'body' => $response->json() ?? [],
        ];
    }

    /**
     * @return array{success:bool,token?:string,token_type?:string,expires_in?:int,user?:array<string,mixed>,message?:string}
     */
    public function verifyOtp(string $phone, string $otp): array
    {
        $baseUrl = $this->baseUrl();

        try {
            $response = $this->request()
                ->post("{$baseUrl}/api/v1/student/otp/verify", [
                    'phone' => $phone,
                    'otp' => $otp,
                ]);
        } catch (StudentAuthServiceException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::error('Student auth OTP verify unreachable', ['message' => $e->getMessage()]);
            throw new StudentAuthServiceException('Student auth service is unavailable.');
        }

        if ($response->status() === 401) {
            return [
                'success' => false,
                'message' => $response->json('message', 'Invalid or expired OTP.'),
            ];
        }

        if ($response->status() === 429) {
            return [
                'success' => false,
                'message' => $response->json('message', 'Too many failed attempts. Please request a new OTP after some time.'),
            ];
        }

        if ($response->status() === 404) {
            return [
                'success' => false,
                'message' => $response->json('message', 'Student account not found.'),
            ];
        }

        if ($response->status() === 422) {
            return [
                'success' => false,
                'message' => $response->json('message', 'Invalid OTP request.'),
            ];
        }

        if (! $response->successful()) {
            Log::error('Student auth OTP verify error', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
            throw new StudentAuthServiceException('Student auth service is unavailable.');
        }

        $payload = $response->json();

        if (! is_array($payload) || ! ($payload['success'] ?? false)) {
            return [
                'success' => false,
                'message' => is_array($payload) ? ($payload['message'] ?? 'OTP verification failed.') : 'OTP verification failed.',
            ];
        }

        return $payload;
    }

    public function logout(?string $token): void
    {
        if ($token === null || $token === '') {
            return;
        }

        $baseUrl = $this->baseUrl();

        try {
            $this->request()
                ->withToken($token)
                ->post("{$baseUrl}/api/v1/student/logout");
        } catch (\Throwable $e) {
            Log::warning('Student auth logout call failed', ['message' => $e->getMessage()]);
        }
    }

    private function request(): PendingRequest
    {
        return Http::timeout((int) config('services.student_auth.timeout', 3))
            ->acceptJson()
            ->withHeaders($this->internalHeaders());
    }

    /**
     * @return array<string, string>
     */
    private function internalHeaders(): array
    {
        $key = (string) config('services.student_auth.internal_service_key', '');

        if ($key === '') {
            throw new StudentAuthServiceException('Student auth internal key is not configured.');
        }

        return [
            'X-OEMS-Internal-Key' => $key,
        ];
    }

    private function baseUrl(): string
    {
        $serviceName = (string) config('services.student_auth.service_name', 'student-auth');
        $baseUrl = $this->consul->resolveServiceBaseUrl($serviceName);

        if ($baseUrl === null || $baseUrl === '') {
            throw new StudentAuthServiceException('Student auth service could not be discovered.');
        }

        return rtrim($baseUrl, '/');
    }
}
