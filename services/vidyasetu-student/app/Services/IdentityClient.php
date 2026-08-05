<?php

namespace App\Services;

use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Call identity-service for student credential provisioning.
 * Student-service must never hash or store passwords itself.
 */
class IdentityClient
{
    /**
     * @param  array{name:string,email:string,password:string,must_change_password?:bool}  $payload
     * @return array{id:int,student:array<string,mixed>}
     */
    public function createStudent(string $bearerToken, array $payload): array
    {
        $json = $this->request('POST', '/api/v1/admin/students', $bearerToken, $payload);

        return [
            'id' => (int) ($json['id'] ?? 0),
            'student' => is_array($json['student'] ?? null) ? $json['student'] : [],
        ];
    }

    /**
     * @param  list<array{name:string,email:string,password:string,must_change_password?:bool}>  $students
     * @return array{created:list<array{id:int,email:string}>,failed:list<array<string,mixed>>,skipped:list<array<string,mixed>>}
     */
    public function bulkCreateStudents(string $bearerToken, array $students): array
    {
        $json = $this->request('POST', '/api/v1/admin/students/bulk', $bearerToken, [
            'students' => $students,
        ]);

        return [
            'created' => is_array($json['created'] ?? null) ? $json['created'] : [],
            'failed' => is_array($json['failed'] ?? null) ? $json['failed'] : [],
            'skipped' => is_array($json['skipped'] ?? null) ? $json['skipped'] : [],
        ];
    }

    /**
     * @param  array{password:string,must_change_password?:bool}  $payload
     */
    public function resetStudentPassword(string $bearerToken, int $studentId, array $payload): void
    {
        $this->request('POST', "/api/v1/admin/students/{$studentId}/password/reset", $bearerToken, $payload);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function request(string $method, string $path, string $bearerToken, array $payload = []): array
    {
        $base = rtrim((string) config('student.identity_service_url', ''), '/');
        if ($base === '') {
            throw new RuntimeException('IDENTITY_SERVICE_URL is not configured.');
        }

        $key = (string) config('student.internal_service_key', '');
        $endpoint = $base.$path;

        try {
            $pending = Http::timeout(15)
                ->acceptJson()
                ->asJson()
                ->withToken($bearerToken)
                ->withHeaders($key !== '' ? ['X-OEMS-Internal-Key' => $key] : []);

            $response = match (strtoupper($method)) {
                'POST' => $pending->post($endpoint, $payload),
                default => $pending->send($method, $endpoint, ['json' => $payload]),
            };

            $response->throw();
        } catch (RequestException $e) {
            $body = $e->response?->json();
            Log::error('identity student call failed', [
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
