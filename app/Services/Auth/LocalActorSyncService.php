<?php

namespace App\Services\Auth;

use App\Models\Admin;
use App\Models\SuperAdmin;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * When monolith UI uses Docker-hosted identity but a local MySQL database,
 * identity user ids may not exist locally. Sync minimal rows so session auth works.
 */
class LocalActorSyncService
{
    /**
     * @param  array<string, mixed>  $user
     */
    public function syncSuperAdmin(int $id, array $user): ?SuperAdmin
    {
        if ($id <= 0) {
            return null;
        }

        $existing = SuperAdmin::query()->find($id);
        if ($existing !== null) {
            $existing->forceFill([
                'name' => $user['name'] ?? $existing->name,
                'email' => $user['email'] ?? $existing->email,
                'mobile' => $user['mobile'] ?? $existing->mobile,
                'role' => $user['role'] ?? $existing->role ?? SuperAdmin::ROLE_SUPERADMIN,
                'permissions' => $user['permissions'] ?? $existing->permissions,
                'is_active' => true,
            ])->save();

            return $existing->fresh();
        }

        $email = (string) ($user['email'] ?? '');
        if ($email !== '') {
            $byEmail = SuperAdmin::query()->where('email', $email)->first();
            if ($byEmail !== null) {
                $byEmail->forceFill([
                    'name' => $user['name'] ?? $byEmail->name,
                    'mobile' => $user['mobile'] ?? $byEmail->mobile,
                    'role' => $user['role'] ?? $byEmail->role ?? SuperAdmin::ROLE_SUPERADMIN,
                    'permissions' => $user['permissions'] ?? $byEmail->permissions,
                    'is_active' => true,
                ])->save();

                return $byEmail->fresh();
            }
        }

        $row = new SuperAdmin;
        $row->forceFill([
            'id' => $id,
            'name' => $user['name'] ?? 'Super Admin',
            'email' => $email !== '' ? $email : ('superadmin-'.$id.'@local.sync'),
            'mobile' => $user['mobile'] ?? null,
            'role' => $user['role'] ?? SuperAdmin::ROLE_SUPERADMIN,
            'permissions' => $user['permissions'] ?? null,
            'is_active' => true,
            'password' => Hash::make(Str::random(40)),
        ]);
        $row->save();

        return $row->fresh();
    }

    /**
     * @param  array<string, mixed>  $user
     */
    public function syncAdmin(int $id, array $user): ?Admin
    {
        if ($id <= 0) {
            return null;
        }

        $schoolId = isset($user['school_id']) ? (int) $user['school_id'] : null;

        $existing = Admin::query()->find($id);
        if ($existing !== null) {
            $existing->forceFill([
                'name' => $user['name'] ?? $existing->name,
                'email' => $user['email'] ?? $existing->email,
                'mobile' => $user['mobile'] ?? $existing->mobile,
                'role' => $user['role'] ?? $existing->role,
                'school_id' => $schoolId ?: $existing->school_id,
                'status' => 'active',
            ])->save();

            return $existing->fresh();
        }

        $email = (string) ($user['email'] ?? '');
        if ($email !== '') {
            $byEmail = Admin::query()->where('email', $email)->first();
            if ($byEmail !== null) {
                $byEmail->forceFill([
                    'name' => $user['name'] ?? $byEmail->name,
                    'mobile' => $user['mobile'] ?? $byEmail->mobile,
                    'role' => $user['role'] ?? $byEmail->role,
                    'school_id' => $schoolId ?: $byEmail->school_id,
                    'status' => 'active',
                ])->save();

                return $byEmail->fresh();
            }
        }

        if ($schoolId && Schema::hasTable('schools') && ! \App\Models\School::query()->whereKey($schoolId)->exists()) {
            // Avoid FK failure: keep school_id only when local school exists.
            $schoolId = null;
        }

        $row = new Admin;
        $row->forceFill([
            'id' => $id,
            'school_id' => $schoolId,
            'name' => $user['name'] ?? 'Admin',
            'email' => $email !== '' ? $email : ('admin-'.$id.'@local.sync'),
            'mobile' => $user['mobile'] ?? null,
            'role' => $user['role'] ?? Admin::ROLE_SCHOOL_ADMIN,
            'status' => 'active',
            'password' => Hash::make(Str::random(40)),
        ]);
        $row->save();

        return $row->fresh();
    }

    /**
     * @param  array<string, mixed>  $user
     */
    public function syncStudent(int $id, array $user): ?User
    {
        if ($id <= 0) {
            return null;
        }

        $schoolId = isset($user['school_id']) ? (int) $user['school_id'] : null;

        $existing = User::query()->find($id);
        if ($existing !== null) {
            $existing->forceFill([
                'name' => $user['name'] ?? $existing->name,
                'email' => $user['email'] ?? $existing->email,
                'school_id' => $schoolId ?: $existing->school_id,
                'role' => 'student',
                'status' => 'active',
                'must_change_password' => (bool) ($user['must_change_password'] ?? $existing->must_change_password),
            ])->save();

            return $existing->fresh();
        }

        $email = (string) ($user['email'] ?? '');
        if ($email !== '') {
            $byEmail = User::query()->where('email', $email)->first();
            if ($byEmail !== null) {
                $byEmail->forceFill([
                    'name' => $user['name'] ?? $byEmail->name,
                    'school_id' => $schoolId ?: $byEmail->school_id,
                    'role' => 'student',
                    'status' => 'active',
                    'must_change_password' => (bool) ($user['must_change_password'] ?? $byEmail->must_change_password),
                ])->save();

                return $byEmail->fresh();
            }
        }

        if ($schoolId && Schema::hasTable('schools') && ! \App\Models\School::query()->whereKey($schoolId)->exists()) {
            $schoolId = null;
        }

        $row = new User;
        $row->forceFill([
            'id' => $id,
            'school_id' => $schoolId,
            'name' => $user['name'] ?? 'Student',
            'email' => $email !== '' ? $email : ('student-'.$id.'@local.sync'),
            'role' => 'student',
            'status' => 'active',
            'must_change_password' => (bool) ($user['must_change_password'] ?? false),
            'password' => Hash::make(Str::random(40)),
        ]);
        $row->save();

        return $row->fresh();
    }
}
