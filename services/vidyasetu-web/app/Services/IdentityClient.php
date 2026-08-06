<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;

/**
 * Server-side identity calls for login/OTP. Holds internal key — never exposed to Blade.
 */
class IdentityClient
{
    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>}
     */
    public function post(string $path, array $data = [], ?string $bearer = null): array
    {
        $key = (string) config('web.internal_service_key', '');
        if ($key === '') {
            throw new RuntimeException('INTERNAL_SERVICE_KEY is required for identity login.');
        }

        $url = rtrim((string) config('web.identity_url'), '/').'/'.ltrim($path, '/');
        $client = Http::timeout((int) config('web.identity_timeout', 15))
            ->acceptJson()
            ->withHeaders(['X-OEMS-Internal-Key' => $key]);

        if ($bearer) {
            $client = $client->withToken($bearer);
        }

        try {
            /** @var Response $response */
            $response = $client->post($url, $data);
        } catch (ConnectionException $e) {
            throw new ServiceUnavailableHttpException(
                null,
                'Identity service unreachable. Please try again shortly.',
                $e
            );
        }

        return [
            'status' => $response->status(),
            'body' => $response->json() ?? [],
        ];
    }
}
