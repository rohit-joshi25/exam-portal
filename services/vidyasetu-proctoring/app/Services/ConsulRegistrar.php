<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ConsulRegistrar
{
    public function register(): void
    {
        if (!config('proctoring.consul_register')) {
            return;
        }

        $serviceName = (string) config('proctoring.service_name', 'proctoring-service');
        $address = (string) config('proctoring.service_address', '127.0.0.1');
        $port = (int) config('proctoring.port', 3004);
        $serviceId = $serviceName.'-'.gethostname().'-'.$port;
        $healthUrl = "http://{$address}:{$port}/health";
        $consulUrl = sprintf(
            'http://%s:%d/v1/agent/service/register',
            config('proctoring.consul_host', '127.0.0.1'),
            (int) config('proctoring.consul_port', 8500),
        );

        try {
            $response = Http::timeout(3)->put($consulUrl, [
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

            if (!$response->successful()) {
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
