<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

class HealthController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $payload = [
            'status' => 'ok',
            'service' => (string) config('question_bank.service_name', 'question-bank-service'),
            'version' => (string) config('question_bank.service_version', '1.0.0'),
            'cache' => (string) config('cache.default'),
        ];

        if (config('cache.default') === 'redis') {
            try {
                Cache::store('redis')->put('health_check', 'ok', 10);
                $payload['redis'] = 'ok';
            } catch (\Throwable) {
                $payload['redis'] = 'error';
                $payload['status'] = 'degraded';
            }
        }

        $statusCode = $payload['status'] === 'ok' ? 200 : 503;

        return response()->json($payload, $statusCode);
    }
}
