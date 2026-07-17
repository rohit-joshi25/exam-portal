<?php

namespace App\Services\Media;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MediaServiceClient
{
    /**
     * @param  array<string, mixed>  $payload
     * @return array{status:int,body:array<string,mixed>}|null
     */
    public function storeFromDataUrl(array $payload): ?array
    {
        if (! $this->isEnabled()) {
            return null;
        }

        $url = rtrim((string) config('proctoring.media_service_url', ''), '/');
        $key = (string) config('proctoring.internal_service_key', '');

        if ($url === '' || $key === '') {
            return null;
        }

        try {
            $response = Http::timeout(10)
                ->acceptJson()
                ->withHeaders([
                    'X-OEMS-Internal-Key' => $key,
                    'X-OEMS-Caller-Service' => (string) config('proctoring.service_name', 'proctoring-service'),
                ])
                ->post("{$url}/api/v1/internal/assets/from-data-url", $payload);

            if (! $response->successful()) {
                Log::warning('Media service store-from-data-url failed', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return null;
            }

            return [
                'status' => $response->status(),
                'body' => $response->json() ?? [],
            ];
        } catch (ConnectionException $e) {
            Log::warning('Media service unreachable', ['message' => $e->getMessage()]);

            return null;
        }
    }

    private function isEnabled(): bool
    {
        return filter_var(config('proctoring.media_service_enabled', true), FILTER_VALIDATE_BOOLEAN);
    }
}
