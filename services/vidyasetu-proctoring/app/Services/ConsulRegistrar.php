<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ConsulRegistrar
{
    private static bool $attemptedThisProcess = false;

    private const LOCK_KEY = 'proctoring:consul:registered';

    private const LOCK_TTL_MINUTES = 10;

    public function register(): void
    {
        if (! config('proctoring.consul_register')) {
            return;
        }

        // Once per PHP-FPM worker process.
        if (self::$attemptedThisProcess) {
            return;
        }
        self::$attemptedThisProcess = true;

        // Across workers: only one registration attempt per TTL window.
        $lockStore = (string) config('cache.default', 'redis');
        try {
            if (! Cache::store($lockStore)->add(self::LOCK_KEY, 1, now()->addMinutes(self::LOCK_TTL_MINUTES))) {
                return;
            }
        } catch (\Throwable) {
            // If cache is unavailable, still attempt once per process (flag already set).
        }

        $serviceName = (string) config('proctoring.service_name', 'proctoring-service');
        $address = (string) config('proctoring.service_address', '127.0.0.1');
        $port = (int) config('proctoring.port', 3004);
        // Stable ID so container recreates replace the same registration instead of piling up.
        $serviceId = $serviceName;
        $healthUrl = "http://{$address}:{$port}/health";
        $consulUrl = sprintf(
            'http://%s:%d/v1/agent/service/register',
            config('proctoring.consul_host', '127.0.0.1'),
            (int) config('proctoring.consul_port', 8500),
        );

        try {
            $response = Http::connectTimeout(1)->timeout(3)->put($consulUrl, [
                'ID' => $serviceId,
                'Name' => $serviceName,
                'Address' => $address,
                'Port' => $port,
                'Check' => [
                    'HTTP' => $healthUrl,
                    'Interval' => '10s',
                    'Timeout' => '5s',
                ],
            ]);

            if (! $response->successful()) {
                Log::warning('Consul registration failed', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning('Consul registration error', ['message' => $e->getMessage()]);
        }
    }
}
