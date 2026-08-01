<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;

class HealthController extends Controller
{
    public function __invoke(): JsonResponse
    {
        return response()->json([
            'status' => 'ok',
            'service' => (string) config('web.service_name', 'vidyasetu-web'),
            'version' => (string) config('web.service_version', '1.0.0'),
            'port' => (int) config('web.port', 3013),
        ]);
    }
}
