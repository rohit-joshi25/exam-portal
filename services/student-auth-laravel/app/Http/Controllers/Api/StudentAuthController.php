<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\JwtService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;

class StudentAuthController extends Controller
{
    public function __construct(
        private readonly JwtService $jwt,
    ) {}

    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::query()
            ->where('email', $validated['email'])
            ->where('role', 'student')
            ->where('status', 'active')
            ->first();

        if ($user === null || !Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid credentials or your account is inactive.',
            ], 401);
        }

        $tokenData = $this->jwt->issue(
            $user->id,
            'student',
            $user->school_id !== null ? (int) $user->school_id : null,
        );

        return response()->json([
            'success' => true,
            'token' => $tokenData['token'],
            'token_type' => 'Bearer',
            'expires_in' => $tokenData['expires_in'],
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'school_id' => $user->school_id,
                'must_change_password' => (bool) $user->must_change_password,
            ],
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->attributes->get('auth_user');
        if (!$user instanceof User) {
            return response()->json(['message' => 'Unauthorized.'], 401);
        }

        return response()->json([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'school_id' => $user->school_id,
            'status' => $user->status,
            'must_change_password' => (bool) $user->must_change_password,
        ]);
    }

    public function logout(): Response
    {
        return response()->noContent();
    }
}
