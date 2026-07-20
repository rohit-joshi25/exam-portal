<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ConsulRegistrar
{
    public function register(): void
    {
        if (!config('registration.consul_register')) {
            return;
        }

        $serviceName = (string) config('registration.service_name', 'registration-service');
        $address = (string) config('registration.service_address', '127.0.0.1');
        $port = (int) config('registration.port', 3009);
        $serviceId = $serviceName.'-'.gethostname().'-'.$port;
        $healthUrl = "http://{$address}:{$port}/health";
        $consulUrl = sprintf(
            'http://%s:%d/v1/agent/service/register',
            config('registration.consul_host', '127.0.0.1'),
            (int) config('registration.consul_port', 8500),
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
