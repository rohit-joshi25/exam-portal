<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\SuperAdmin;
use App\Models\User;
use App\Services\JwtBlacklistService;
use App\Services\JwtService;
use App\Services\LoginTokenService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TokenController extends Controller
{
    public function __construct(
        private readonly JwtService $jwt,
        private readonly JwtBlacklistService $blacklist,
        private readonly LoginTokenService $tokens,
    ) {}

    public function refresh(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'refresh_token' => ['required', 'string'],
        ]);

        $payload = $this->jwt->decode($validated['refresh_token'], expectedTokenUse: 'refresh');
        if ($payload === null) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid refresh token.',
            ], 401);
        }

        $user = $this->resolveActiveActor($payload);
        if ($user === null) {
            return response()->json([
                'success' => false,
                'message' => 'Account is not active.',
            ], 401);
        }

        $oldJti = (string) ($payload['jti'] ?? '');
        if ($oldJti !== '') {
            $this->blacklist->revoke($oldJti, (int) ($payload['exp'] ?? 0));
        }

        $claims = [
            'sub' => (int) $payload['sub'],
            'actor' => (string) $payload['actor'],
            'role' => (string) ($payload['role'] ?? ''),
            'school_id' => $payload['school_id'] ?? null,
        ];

        if (($payload['actor'] ?? null) === 'student') {
            $claims['must_change_password'] = (bool) ($payload['must_change_password'] ?? false);
        }

        if (array_key_exists('permissions', $payload)) {
            $claims['permissions'] = $payload['permissions'];
        }

        return response()->json($this->tokens->refresh($claims));
    }

    public function introspect(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
        ]);

        $payload = $this->jwt->decode($validated['token'], expectedTokenUse: null);
        if ($payload === null) {
            return response()->json(['active' => false]);
        }

        if ($this->resolveActiveActor($payload) === null) {
            return response()->json(['active' => false]);
        }

        return response()->json([
            'active' => true,
            'sub' => $payload['sub'] ?? null,
            'role' => $payload['role'] ?? null,
            'school_id' => $payload['school_id'] ?? null,
            'actor' => $payload['actor'] ?? null,
            'token_use' => $payload['token_use'] ?? 'access',
            'exp' => $payload['exp'] ?? null,
            'iss' => $payload['iss'] ?? null,
            'jti' => $payload['jti'] ?? null,
        ]);
    }

    /**
     * @param array<string,mixed> $payload
     */
    private function resolveActiveActor(array $payload): User|Admin|SuperAdmin|null
    {
        $sub = (int) ($payload['sub'] ?? 0);
        $actor = (string) ($payload['actor'] ?? '');
        if ($sub <= 0 || $actor === '') {
            return null;
        }

        return match ($actor) {
            'admin' => Admin::query()->whereKey($sub)->where('status', 'active')->first(),
            'superadmin' => SuperAdmin::query()->whereKey($sub)->where('is_active', true)->first(),
            'student' => User::query()->whereKey($sub)->where('role', 'student')->where('status', 'active')->first(),
            default => null,
        };
    }
}

