<?php

namespace App\Services\Auth;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ConsulService
{
    public function resolveServiceBaseUrl(string $serviceName, string $configKey = 'identity'): ?string
    {
        $config = config("services.{$configKey}", []);
        $consulAddr = rtrim((string) ($config['consul_addr'] ?? ''), '/');
        $fallbackUrl = rtrim((string) ($config['fallback_url'] ?? ''), '/');
        $timeout = (int) ($config['timeout'] ?? 3);

        // Live services (identity/school): always use configured URL — never Consul docker IPs or local artisan.
        if (! empty($config['prefer_fallback']) && $fallbackUrl !== '') {
            return $fallbackUrl;
        }

        if ($consulAddr === '') {
            return $fallbackUrl !== '' ? $fallbackUrl : null;
        }

        try {
            $response = Http::timeout($timeout)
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
