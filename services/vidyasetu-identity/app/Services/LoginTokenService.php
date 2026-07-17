<?php

namespace App\Services;

use App\Models\Admin;
use App\Models\SuperAdmin;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class LoginTokenService
{
    public function __construct(
        private readonly JwtService $jwt,
        private readonly AuthEventEmitter $events,
    ) {}

    public function forStudent(User $user, string $method = 'password'): JsonResponse
    {
        $claims = [
            'sub' => $user->id,
            'actor' => 'student',
            'role' => 'student',
            'school_id' => $user->school_id !== null ? (int) $user->school_id : null,
            'must_change_password' => (bool) $user->must_change_password,
        ];
        $tokenData = $this->jwt->issue($claims);
        $refreshData = $this->jwt->issueRefresh($claims);

        $this->events->loginSucceeded(
            'student',
            (int) $user->id,
            $user->school_id !== null ? (int) $user->school_id : null,
            $method,
        );

        return response()->json([
            'success' => true,
            'token' => $tokenData['token'],
            'token_type' => 'Bearer',
            'expires_in' => $tokenData['expires_in'],
            'refresh_token' => $refreshData['token'],
            'refresh_expires_in' => $refreshData['expires_in'],
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'school_id' => $user->school_id,
                'must_change_password' => (bool) $user->must_change_password,
            ],
        ]);
    }

    public function forAdmin(Admin $admin, string $method = 'otp'): JsonResponse
    {
        $claims = [
            'sub' => $admin->id,
            'actor' => 'admin',
            'role' => (string) $admin->role,
            'school_id' => $admin->school_id !== null ? (int) $admin->school_id : null,
        ];
        $tokenData = $this->jwt->issue($claims);
        $refreshData = $this->jwt->issueRefresh($claims);

        $this->events->loginSucceeded(
            'admin',
            (int) $admin->id,
            $admin->school_id !== null ? (int) $admin->school_id : null,
            $method,
        );

        return response()->json([
            'success' => true,
            'token' => $tokenData['token'],
            'token_type' => 'Bearer',
            'expires_in' => $tokenData['expires_in'],
            'refresh_token' => $refreshData['token'],
            'refresh_expires_in' => $refreshData['expires_in'],
            'user' => [
                'id' => $admin->id,
                'name' => $admin->name,
                'email' => $admin->email,
                'mobile' => $admin->mobile,
                'role' => $admin->role,
                'school_id' => $admin->school_id,
            ],
        ]);
    }

    public function forSuperAdmin(SuperAdmin $superAdmin, string $method = 'otp'): JsonResponse
    {
        $claims = [
            'sub' => $superAdmin->id,
            'actor' => 'superadmin',
            'role' => (string) ($superAdmin->role ?: SuperAdmin::ROLE_SUPERADMIN),
            'school_id' => null,
            'permissions' => $superAdmin->permissions,
        ];
        $tokenData = $this->jwt->issue($claims);
        $refreshData = $this->jwt->issueRefresh($claims);

        $this->events->loginSucceeded(
            'superadmin',
            (int) $superAdmin->id,
            null,
            $method,
        );

        return response()->json([
            'success' => true,
            'token' => $tokenData['token'],
            'token_type' => 'Bearer',
            'expires_in' => $tokenData['expires_in'],
            'refresh_token' => $refreshData['token'],
            'refresh_expires_in' => $refreshData['expires_in'],
            'user' => [
                'id' => $superAdmin->id,
                'name' => $superAdmin->name,
                'email' => $superAdmin->email,
                'mobile' => $superAdmin->mobile,
                'role' => $superAdmin->role,
                'permissions' => $superAdmin->permissions,
            ],
        ]);
    }

    /**
     * @param array<string,mixed> $claims
     */
    public function refresh(array $claims): array
    {
        $access = $this->jwt->issue($claims);
        $refresh = $this->jwt->issueRefresh($claims);

        return [
            'success' => true,
            'token' => $access['token'],
            'token_type' => 'Bearer',
            'expires_in' => $access['expires_in'],
            'refresh_token' => $refresh['token'],
            'refresh_expires_in' => $refresh['expires_in'],
        ];
    }
}
