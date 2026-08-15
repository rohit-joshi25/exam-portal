<?php

namespace App\Services;

use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Call identity-service to provision student logins.
 * Registration must never hash passwords or User::create locally.
 */
class IdentityClient
{
    /**
     * @param  array{
     *     name:string,
     *     email:string,
     *     school_id:int,
     *     phone_number?:?string,
     *     must_change_password?:bool
     * }  $payload
     * @return array{
     *     id:int,
     *     is_new_account:bool,
     *     login_email:string,
     *     temporary_password:?string,
     *     student:array<string,mixed>
     * }
     */
    public function ensureStudent(array $payload): array
    {
        $json = $this->request('POST', '/api/v1/internal/students/ensure', $payload);

        return [
            'id' => (int) ($json['id'] ?? 0),
            'is_new_account' => (bool) ($json['is_new_account'] ?? false),
            'login_email' => (string) ($json['login_email'] ?? $payload['email']),
            'temporary_password' => isset($json['temporary_password']) && $json['temporary_password'] !== null
                ? (string) $json['temporary_password']
                : null,
            'student' => is_array($json['student'] ?? null) ? $json['student'] : [],
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function request(string $method, string $path, array $payload = []): array
    {
        $base = rtrim((string) config('registration.identity_service_url', ''), '/');
        if ($base === '') {
            throw new RuntimeException('IDENTITY_SERVICE_URL is not configured.');
        }

        $key = (string) config('registration.internal_service_key', '');
        $endpoint = $base.$path;
        $timeout = (int) config('registration.identity_timeout', 15);

        try {
            $pending = Http::timeout($timeout)
                ->acceptJson()
                ->asJson()
                ->withHeaders($key !== '' ? ['X-OEMS-Internal-Key' => $key] : []);

            $response = match (strtoupper($method)) {
                'POST' => $pending->post($endpoint, $payload),
                default => $pending->send($method, $endpoint, ['json' => $payload]),
            };

            $response->throw();
        } catch (RequestException $e) {
            $body = $e->response?->json();
            Log::error('identity ensureStudent failed', [
                'path' => $path,
                'status' => $e->response?->status(),
                'body' => $body,
            ]);

            throw new RuntimeException(
                is_array($body) && isset($body['message'])
                    ? (string) $body['message']
                    : 'Identity-service request failed.',
                (int) ($e->response?->status() ?? 502),
                $e
            );
        }

        $json = $response->json();

        return is_array($json) ? $json : [];
    }
}
