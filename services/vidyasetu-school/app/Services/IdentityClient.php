<?php

namespace App\Services;

use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Call identity-service for admin provisioning. School does not own the admins table.
 */
class IdentityClient
{
    /**
     * @param  array{
     *     name: string,
     *     email: string,
     *     password: string,
     *     password_is_hash?: bool,
     *     role: string,
     *     school_id: int|null,
     *     status: string,
     *     mobile?: string|null
     * }  $payload
     * @return array{id: int, admin: array<string, mixed>}
     */
    public function createAdmin(string $bearerToken, array $payload): array
    {
        $base = rtrim((string) config('school.identity_service_url', ''), '/');
        if ($base === '') {
            throw new RuntimeException('IDENTITY_SERVICE_URL is not configured.');
        }

        $key = (string) config('school.internal_service_key', '');
        $endpoint = $base.'/api/v1/superadmin/admins';

        try {
            $response = Http::timeout(10)
                ->acceptJson()
                ->asJson()
                ->withToken($bearerToken)
                ->withHeaders($key !== '' ? ['X-OEMS-Internal-Key' => $key] : [])
                ->post($endpoint, $payload)
                ->throw();
        } catch (RequestException $e) {
            $body = $e->response?->json();
            Log::error('identity createAdmin failed', [
                'status' => $e->response?->status(),
                'body' => $body,
            ]);
            throw new RuntimeException(
                is_array($body) && isset($body['message'])
                    ? (string) $body['message']
                    : 'Failed to create admin via identity-service.',
                (int) ($e->response?->status() ?? 502),
                $e
            );
        }

        $json = $response->json();

        return [
            'id' => (int) ($json['id'] ?? 0),
            'admin' => is_array($json['admin'] ?? null) ? $json['admin'] : [],
        ];
    }
}
