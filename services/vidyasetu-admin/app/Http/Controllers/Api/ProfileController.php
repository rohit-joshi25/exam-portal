<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $actor = (string) $request->attributes->get('auth_actor');
        $user = $request->attributes->get('auth_user');

        return response()->json([
            'success' => true,
            'actor' => $actor,
            'profile' => $user,
        ]);
    }
}
