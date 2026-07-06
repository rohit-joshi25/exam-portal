<?php

namespace App\Services\Auth;

use App\Exceptions\StudentAuthServiceException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class StudentAuthClient
{
    public function __construct(
        private readonly ConsulService $consul,
    ) {}

    public function isEnabled(): bool
    {
        return (bool) config('services.student_auth.enabled');
    }

    /**
     * @return array{success:bool,token?:string,token_type?:string,expires_in?:int,user?:array<string,mixed>,message?:string}
     */
    public function login(string $email, string $password): array
    {
        $baseUrl = $this->baseUrl();

        try {
            $response = Http::timeout((int) config('services.student_auth.timeout', 3))
                ->acceptJson()
                ->post("{$baseUrl}/api/v1/student/login", [
                    'email' => $email,
                    'password' => $password,
                ]);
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

        if (!$response->successful()) {
            Log::error('Student auth microservice error', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
            throw new StudentAuthServiceException('Student auth service is unavailable.');
        }

        $payload = $response->json();

        if (!is_array($payload) || !($payload['success'] ?? false)) {
            return [
                'success' => false,
                'message' => is_array($payload) ? ($payload['message'] ?? 'Login failed.') : 'Login failed.',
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
            Http::timeout((int) config('services.student_auth.timeout', 3))
                ->withToken($token)
                ->post("{$baseUrl}/api/v1/student/logout");
        } catch (\Throwable $e) {
            Log::warning('Student auth logout call failed', ['message' => $e->getMessage()]);
        }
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
