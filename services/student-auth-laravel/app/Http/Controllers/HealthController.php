<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;

class HealthController extends Controller
{
    public function __invoke(): JsonResponse
    {
        return response()->json([
            'status' => 'ok',
            'service' => (string) config('student_auth.service_name', 'student-auth'),
            'version' => (string) config('student_auth.service_version', '1.0.0'),
        ]);
    }
}
