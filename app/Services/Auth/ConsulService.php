<?php

namespace App\Services\Auth;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ConsulService
{
    public function resolveServiceBaseUrl(string $serviceName): ?string
    {
        $consulAddr = rtrim((string) config('services.identity.consul_addr', config('services.student_auth.consul_addr')), '/');
        $fallbackUrl = rtrim((string) config('services.identity.fallback_url', config('services.student_auth.fallback_url')), '/');

        if ($consulAddr === '') {
            return $fallbackUrl !== '' ? $fallbackUrl : null;
        }

        try {
            $response = Http::timeout((int) config('services.identity.timeout', config('services.student_auth.timeout', 3)))
                ->get("{$consulAddr}/v1/health/service/{$serviceName}", [
                    'passing' => 'true',
                ]);

            if (!$response->successful()) {
                Log::warning('Consul health lookup failed', [
                    'service' => $serviceName,
                    'status' => $response->status(),
                ]);

                return $fallbackUrl !== '' ? $fallbackUrl : null;
            }

            $instances = $response->json();
            if (!is_array($instances) || $instances === []) {
                return $fallbackUrl !== '' ? $fallbackUrl : null;
            }

            $service = $instances[0]['Service'] ?? null;
            if (!is_array($service)) {
                return $fallbackUrl !== '' ? $fallbackUrl : null;
            }

            $address = $service['Address'] ?: ($instances[0]['Node']['Address'] ?? null);
            $port = $service['Port'] ?? null;

            if (!$address || !$port) {
                return $fallbackUrl !== '' ? $fallbackUrl : null;
            }

            return "http://{$address}:{$port}";
        } catch (\Throwable $e) {
            Log::warning('Consul discovery error', [
                'service' => $serviceName,
                'message' => $e->getMessage(),
            ]);

            return $fallbackUrl !== '' ? $fallbackUrl : null;
        }
    }
}
