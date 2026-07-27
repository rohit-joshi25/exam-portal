<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ConsulRegistrar
{
    public function register(): void
    {
        if (! config('reporting.consul_register')) {
            return;
        }

        $serviceName = (string) config('reporting.service_name', 'reporting-service');
        $address = (string) config('reporting.service_address', '127.0.0.1');
        $port = (int) config('reporting.port', 3010);
        $serviceId = $serviceName.'-'.gethostname().'-'.$port;
        $healthUrl = "http://{$address}:{$port}/health";
        $consulUrl = sprintf(
            'http://%s:%d/v1/agent/service/register',
            config('reporting.consul_host', '127.0.0.1'),
            (int) config('reporting.consul_port', 8500),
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
