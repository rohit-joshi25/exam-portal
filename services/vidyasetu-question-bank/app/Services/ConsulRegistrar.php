<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ConsulRegistrar
{
    public function register(): void
    {
        if (!config('question_bank.consul_register')) {
            return;
        }

        $serviceName = (string) config('question_bank.service_name', 'question-bank-service');
        $address = (string) config('question_bank.service_address', '127.0.0.1');
        $port = (int) config('question_bank.port', 3014);
        // Stable Consul ID = service name (matches sibling micros)
        $serviceId = $serviceName;
        $healthUrl = "http://{$address}:{$port}/health";
        $consulUrl = sprintf(
            'http://%s:%d/v1/agent/service/register',
            config('question_bank.consul_host', '127.0.0.1'),
            (int) config('question_bank.consul_port', 8500),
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
