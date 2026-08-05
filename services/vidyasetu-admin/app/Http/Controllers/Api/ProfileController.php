<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\MasksAadhaar;
use App\Http\Controllers\Controller;
use App\Models\Admin;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    use MasksAadhaar;

    public function show(Request $request): JsonResponse
    {
        $actor = (string) $request->attributes->get('auth_actor');
        $user = $request->attributes->get('auth_user');

        $profile = $user instanceof Admin
            ? $this->serializeAdmin($user)
            : $user;

        return response()->json([
            'success' => true,
            'actor' => $actor,
            'profile' => $profile,
        ]);
    }
}
