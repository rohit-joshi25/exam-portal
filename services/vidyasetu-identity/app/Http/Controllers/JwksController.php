<?php

namespace App\Http\Controllers;

use App\Services\JwtService;
use Illuminate\Http\JsonResponse;

class JwksController extends Controller
{
    public function __invoke(JwtService $jwt): JsonResponse
    {
        return response()->json($jwt->publicJwks())
            ->header('Cache-Control', 'public, max-age=300');
    }
}
