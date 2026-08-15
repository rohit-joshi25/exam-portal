<?php

namespace App\Services;

use App\Models\Admin;
use App\Models\SuperAdmin;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class PasswordProvisioner
{
    public function __construct(
        private readonly StudentProfileMirror $profiles,
    ) {}

    public function hash(string $plain): string
    {
        return Hash::make($plain);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createAdmin(array $data): Admin
    {
        $password = (string) $data['password'];
        $passwordIsHash = (bool) ($data['password_is_hash'] ?? false);
        unset($data['password'], $data['password_is_hash']);

        return Admin::query()->create([
            ...$data,
            'password' => $passwordIsHash ? $password : $this->hash($password),
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createStudent(array $data, int $schoolId): User
    {
        $password = (string) $data['password'];
        unset($data['password']);

        $user = new User;
        $user->forceFill([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $this->hash($password),
            'phone_number' => $data['phone_number'] ?? null,
            'grade' => $data['grade'] ?? null,
            'role' => 'student',
            'school_id' => $schoolId,
            'status' => 'active',
            'must_change_password' => (bool) ($data['must_change_password'] ?? false),
        ])->save();

        $user = $user->fresh() ?? $user;
        $this->profiles->syncFromUser($user);

        return $user;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createSubSuperAdmin(array $data): SuperAdmin
    {
        $password = (string) $data['password'];
        unset($data['password']);

        return SuperAdmin::query()->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $this->hash($password),
            'role' => SuperAdmin::ROLE_SUB_SUPERADMIN,
            'is_active' => (bool) ($data['is_active'] ?? true),
            'permissions' => $data['permissions'] ?? [],
        ]);
    }

    /**
     * @param  list<array{name:string,email:string,password:string,must_change_password?:bool}>  $students
     * @return array{created:list<array{id:int,email:string}>,failed:list<array{email:string,reason:string}>,skipped:list<array{email:string,reason:string}>}
     */
    public function bulkCreateStudents(array $students, int $schoolId): array
    {
        $created = [];
        $failed = [];
        $skipped = [];

        foreach ($students as $student) {
            $email = trim((string) ($student['email'] ?? ''));

            if ($email === '') {
                $failed[] = ['email' => $email, 'reason' => 'Email is required.'];
                continue;
            }

            if (User::query()->where('email', $email)->exists()) {
                $skipped[] = ['email' => $email, 'reason' => 'Email already exists.'];
                continue;
            }

            try {
                $user = $this->createStudent([
                    'name' => trim((string) ($student['name'] ?? '')),
                    'email' => $email,
                    'password' => (string) ($student['password'] ?? ''),
                    'must_change_password' => (bool) ($student['must_change_password'] ?? false),
                ], $schoolId);

                $created[] = [
                    'id' => (int) $user->id,
                    'email' => $user->email,
                ];
            } catch (\Throwable $e) {
                $failed[] = ['email' => $email, 'reason' => 'Could not create student.'];
            }
        }

        return compact('created', 'failed', 'skipped');
    }
}
