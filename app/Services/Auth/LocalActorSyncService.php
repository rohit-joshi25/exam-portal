<?php

namespace App\Services\Auth;

use App\Models\Admin;
use App\Models\School;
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

        $schoolPayload = is_array($user['school'] ?? null) ? $user['school'] : [];
        $schoolId = $this->resolveLocalSchoolId(
            isset($user['school_id']) ? (int) $user['school_id'] : (isset($schoolPayload['id']) ? (int) $schoolPayload['id'] : null),
            $schoolPayload,
        );

        $existing = Admin::query()->find($id);
        if ($existing !== null) {
            $existing->forceFill([
                'name' => $user['name'] ?? $existing->name,
                'email' => $user['email'] ?? $existing->email,
                'mobile' => $user['mobile'] ?? $existing->mobile,
                'role' => $user['role'] ?? $existing->role,
                'school_id' => $schoolId ?? $existing->school_id,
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
                    'school_id' => $schoolId ?? $byEmail->school_id,
                    'status' => 'active',
                ])->save();

                return $byEmail->fresh();
            }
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

        $schoolPayload = is_array($user['school'] ?? null) ? $user['school'] : [];
        $schoolId = $this->resolveLocalSchoolId(
            isset($user['school_id']) ? (int) $user['school_id'] : (isset($schoolPayload['id']) ? (int) $schoolPayload['id'] : null),
            $schoolPayload,
        );

        $existing = User::query()->find($id);
        if ($existing !== null) {
            $existing->forceFill([
                'name' => $user['name'] ?? $existing->name,
                'email' => $user['email'] ?? $existing->email,
                'school_id' => $schoolId ?? $existing->school_id,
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
                    'school_id' => $schoolId ?? $byEmail->school_id,
                    'role' => 'student',
                    'status' => 'active',
                    'must_change_password' => (bool) ($user['must_change_password'] ?? $byEmail->must_change_password),
                ])->save();

                return $byEmail->fresh();
            }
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

    /**
     * Ensure a local school row exists for identity's school_id so FK updates succeed.
     * Prefers real fields from school-service when provided; otherwise creates/keeps a stub.
     *
     * @param  array<string, mixed>  $schoolPayload
     */
    private function resolveLocalSchoolId(?int $schoolId, array $schoolPayload = []): ?int
    {
        if ($schoolId === null || $schoolId <= 0 || ! Schema::hasTable('schools')) {
            return null;
        }

        $name = trim((string) ($schoolPayload['name'] ?? ''));
        $code = trim((string) ($schoolPayload['code'] ?? ''));
        $status = trim((string) ($schoolPayload['status'] ?? 'active'));
        if ($status === '') {
            $status = 'active';
        }

        $existing = School::query()->find($schoolId);
        if ($existing !== null) {
            $shouldRefreshName = $name !== '' && (
                $existing->name === '' 
                || str_starts_with((string) $existing->name, 'Synced School #')
                || $existing->name !== $name
            );

            if ($shouldRefreshName || ($code !== '' && $existing->code !== $code)) {
                $existing->forceFill(array_filter([
                    'name' => $name !== '' ? $name : null,
                    'code' => $code !== '' ? $code : null,
                    'status' => $status,
                    'is_active' => ($status === 'active'),
                    'city' => $schoolPayload['city'] ?? null,
                    'state' => $schoolPayload['state'] ?? null,
                    'address' => $schoolPayload['address'] ?? null,
                    'email' => $schoolPayload['email'] ?? null,
                    'contact_number' => $schoolPayload['contact_number'] ?? null,
                    'logo' => $schoolPayload['logo'] ?? null,
                ], fn ($value) => $value !== null))->save();
            }

            return $schoolId;
        }

        $school = new School;
        $school->forceFill([
            'id' => $schoolId,
            'name' => $name !== '' ? $name : ('Synced School #'.$schoolId),
            'code' => $code !== '' ? $code : ('SYNC'.$schoolId),
            'status' => $status,
            'is_active' => ($status === 'active'),
            'city' => $schoolPayload['city'] ?? null,
            'state' => $schoolPayload['state'] ?? null,
            'address' => $schoolPayload['address'] ?? null,
            'email' => $schoolPayload['email'] ?? null,
            'contact_number' => $schoolPayload['contact_number'] ?? null,
            'logo' => $schoolPayload['logo'] ?? null,
        ]);
        $school->save();

        return $schoolId;
    }
}
