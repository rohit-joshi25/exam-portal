<?php

namespace App\Services;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class IdentityClient
{
    private function baseUrl(): string
    {
        return rtrim((string) config('admin.identity_service_url', 'http://127.0.0.1:3001'), '/');
    }

    private function headers(string $accessToken): array
    {
        return [
            'Authorization' => 'Bearer '.$accessToken,
            'X-OEMS-Internal-Key' => (string) config('admin.internal_service_key'),
            'Accept' => 'application/json',
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>}
     */
    public function createAdmin(string $accessToken, array $data): array
    {
        return $this->json($this->post('/api/v1/superadmin/admins', $data, $accessToken));
    }

    /**
     * @return array{status:int,body:array<string,mixed>}
     */
    public function resetAdminPassword(string $accessToken, int $adminId, string $password): array
    {
        return $this->json($this->post("/api/v1/superadmin/admins/{$adminId}/password/reset", [
            'password' => $password,
        ], $accessToken));
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>}
     */
    public function createSubSuperAdmin(string $accessToken, array $data): array
    {
        return $this->json($this->post('/api/v1/superadmin/sub-superadmins', $data, $accessToken));
    }

    /**
     * @return array{status:int,body:array<string,mixed>}
     */
    public function resetSubSuperAdminPassword(string $accessToken, int $id, string $password): array
    {
        return $this->json($this->post("/api/v1/superadmin/sub-superadmins/{$id}/password/reset", [
            'password' => $password,
        ], $accessToken));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function post(string $path, array $data, string $accessToken): Response
    {
        $timeout = (int) config('admin.identity_timeout', 15);

        return Http::timeout($timeout)
            ->withHeaders($this->headers($accessToken))
            ->post($this->baseUrl().$path, $data);
    }

    /**
     * @return array{status:int,body:array<string,mixed>}
     */
    private function json(Response $response): array
    {
        $body = $response->json();
        if (! is_array($body)) {
            $body = [
                'success' => false,
                'message' => $response->body() ?: 'Identity service error',
            ];
        }

        if ($response->serverError()) {
            throw new RuntimeException(
                'Identity service error ('.$response->status().'): '.($body['message'] ?? 'unavailable')
            );
        }

        if ($response->failed() && ! isset($body['success'])) {
            $body['success'] = false;
            $body['message'] ??= 'Identity request failed with status '.$response->status();
        }

        return [
            'status' => $response->status(),
            'body' => $body,
        ];
    }
}
