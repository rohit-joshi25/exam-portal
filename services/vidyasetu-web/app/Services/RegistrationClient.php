<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Server-side registration-service client (internal key). Never expose key to Blade.
 */
class RegistrationClient
{
    /**
     * @param  array<string, mixed>  $query
     * @return array{status:int,body:array<string,mixed>}
     */
    public function get(string $path, array $query = []): array
    {
        return $this->request('get', $path, $query);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>}
     */
    public function post(string $path, array $data = []): array
    {
        return $this->request('post', $path, $data);
    }

    /**
     * @return array{status:int,body:array<string,mixed>}
     */
    public function show(string $token): array
    {
        return $this->get("/api/v1/olympiad/{$token}");
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>}
     */
    public function checkContact(string $token, array $data): array
    {
        return $this->post("/api/v1/olympiad/{$token}/check", $data);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>}
     */
    public function step1(string $token, array $data): array
    {
        return $this->post("/api/v1/olympiad/{$token}/step1", $data);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>}
     */
    public function confirmPreview(string $token, array $data): array
    {
        return $this->post("/api/v1/olympiad/{$token}/preview/confirm", $data);
    }

    /**
     * @return array{status:int,body:array<string,mixed>}
     */
    public function resume(string $resumeToken): array
    {
        return $this->get("/api/v1/olympiad/resume/{$resumeToken}");
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>}
     */
    public function lookupStatus(array $data): array
    {
        return $this->post('/api/v1/olympiad/status/lookup', $data);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>}
     */
    public function createPaymentOrder(string $token, array $data): array
    {
        return $this->post("/api/v1/olympiad/{$token}/payment/order", $data);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>}
     */
    public function verifyPayment(string $token, array $data): array
    {
        return $this->post("/api/v1/olympiad/{$token}/payment/verify", $data);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>}
     */
    public function markPaymentFailed(string $token, array $data): array
    {
        return $this->post("/api/v1/olympiad/{$token}/payment/failed", $data);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>}
     */
    public function verifyCashfree(string $resumeToken, array $data = []): array
    {
        return $this->post('/api/v1/olympiad/resume/'.$resumeToken.'/payment/verify-cashfree', $data);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>}
     */
    public function capturePaypal(string $resumeToken, array $data = []): array
    {
        return $this->post('/api/v1/olympiad/resume/'.$resumeToken.'/payment/capture-paypal', $data);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{status:int,body:array<string,mixed>}
     */
    private function request(string $method, string $path, array $payload = []): array
    {
        $key = (string) config('web.internal_service_key', '');
        if ($key === '') {
            throw new RuntimeException('INTERNAL_SERVICE_KEY is required for registration calls.');
        }

        $url = rtrim((string) config('web.registration_url'), '/').'/'.ltrim($path, '/');
        $client = Http::timeout((int) config('web.registration_timeout', 20))
            ->acceptJson()
            ->withHeaders(['X-OEMS-Internal-Key' => $key]);

        try {
            /** @var Response $response */
            $response = $method === 'get'
                ? $client->get($url, $payload)
                : $client->post($url, $payload);
        } catch (ConnectionException $e) {
            throw new RuntimeException('Registration service unreachable.', 503, $e);
        }

        return [
            'status' => $response->status(),
            'body' => $response->json() ?? [],
        ];
    }
}
