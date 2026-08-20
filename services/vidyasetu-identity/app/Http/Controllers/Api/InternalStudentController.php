<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\LoginTokenService;
use App\Services\PasswordProvisioner;
use App\Services\StudentProfileMirror;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Service-to-service student ensure for registration-service (internal key only).
 */
class InternalStudentController extends Controller
{
    public function __construct(
        private readonly PasswordProvisioner $provisioner,
        private readonly StudentProfileMirror $profiles,
        private readonly LoginTokenService $tokens,
    ) {}

    public function ensure(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'school_id' => ['required', 'integer', 'min:1'],
            'phone_number' => ['nullable', 'string', 'max:20'],
            'grade' => ['nullable', 'string', 'max:50'],
            'must_change_password' => ['nullable', 'boolean'],
        ]);

        $email = strtolower(trim($validated['email']));
        $schoolId = (int) $validated['school_id'];
        $grade = isset($validated['grade']) ? trim((string) $validated['grade']) : null;
        $grade = $grade !== '' ? $grade : null;
        $phone = isset($validated['phone_number'])
            ? preg_replace('/\s+/', '', trim((string) $validated['phone_number']))
            : null;
        $phone = $phone !== '' ? $phone : null;

        $user = User::query()->where('email', $email)->first();

        if (! $user && $phone) {
            $user = User::query()
                ->where('phone_number', $phone)
                ->where('school_id', $schoolId)
                ->where('role', 'student')
                ->first();
        }

        if ($user) {
            $patch = array_filter([
                'name' => $validated['name'],
                'phone_number' => $phone ?: $user->phone_number,
                'school_id' => $user->school_id ?: $schoolId,
                'status' => $user->status ?: 'active',
            ], fn ($v) => $v !== null && $v !== '');

            // Fill blank grade only (do not overwrite an existing class assignment).
            if ($grade && ($user->grade === null || $user->grade === '')) {
                $patch['grade'] = $grade;
            }

            $user->forceFill($patch)->save();
            $user = $user->fresh() ?? $user;
            $this->profiles->syncFromUser($user);

            return response()->json([
                'success' => true,
                'id' => (int) $user->id,
                'is_new_account' => false,
                'login_email' => $user->email,
                'temporary_password' => null,
                'student' => [
                    'id' => (int) $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'school_id' => $user->school_id,
                    'grade' => $user->grade,
                    'status' => $user->status,
                ],
            ]);
        }

        $temporaryPassword = Str::password(12);
        $student = $this->provisioner->createStudent([
            'name' => $validated['name'],
            'email' => $email,
            'password' => $temporaryPassword,
            'must_change_password' => (bool) ($validated['must_change_password'] ?? true),
            'phone_number' => $phone,
            'grade' => $grade,
        ], $schoolId);

        return response()->json([
            'success' => true,
            'id' => (int) $student->id,
            'is_new_account' => true,
            'login_email' => $student->email,
            'temporary_password' => $temporaryPassword,
            'student' => [
                'id' => (int) $student->id,
                'name' => $student->name,
                'email' => $student->email,
                'school_id' => $student->school_id,
                'grade' => $student->grade,
                'status' => $student->status,
            ],
        ], 201);
    }

    /**
     * Mint student access+refresh JWTs for a BFF session that already has
     * Laravel auth (remember-me / long-lived session) but no microservice token.
     */
    public function issueToken(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'min:1'],
        ]);

        $user = User::query()
            ->whereKey((int) $validated['user_id'])
            ->where('role', 'student')
            ->where('status', 'active')
            ->first();

        if ($user === null) {
            return response()->json([
                'success' => false,
                'message' => 'Student not found or inactive.',
            ], 404);
        }

        return $this->tokens->forStudent($user, 'internal');
    }
}
