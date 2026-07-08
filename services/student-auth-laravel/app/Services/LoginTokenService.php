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
    ) {}

    public function forStudent(User $user): JsonResponse
    {
        $tokenData = $this->jwt->issue([
            'sub' => $user->id,
            'actor' => 'student',
            'role' => 'student',
            'school_id' => $user->school_id !== null ? (int) $user->school_id : null,
            'must_change_password' => (bool) $user->must_change_password,
        ]);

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

    public function forAdmin(Admin $admin): JsonResponse
    {
        $tokenData = $this->jwt->issue([
            'sub' => $admin->id,
            'actor' => 'admin',
            'role' => (string) $admin->role,
            'school_id' => $admin->school_id !== null ? (int) $admin->school_id : null,
        ]);

        return response()->json([
            'success' => true,
            'token' => $tokenData['token'],
            'token_type' => 'Bearer',
            'expires_in' => $tokenData['expires_in'],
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

    public function forSuperAdmin(SuperAdmin $superAdmin): JsonResponse
    {
        $tokenData = $this->jwt->issue([
            'sub' => $superAdmin->id,
            'actor' => 'superadmin',
            'role' => (string) ($superAdmin->role ?: SuperAdmin::ROLE_SUPERADMIN),
            'school_id' => null,
            'permissions' => $superAdmin->permissions,
        ]);

        return response()->json([
            'success' => true,
            'token' => $tokenData['token'],
            'token_type' => 'Bearer',
            'expires_in' => $tokenData['expires_in'],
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
}
