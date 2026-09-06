<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\HandlesProfilePasswordChange;
use App\Http\Controllers\Api\Concerns\RevokesJwtTokens;
use App\Http\Controllers\Controller;
use App\Mail\AdminOtpMail;
use App\Models\Admin;
use App\Models\User;
use App\Services\JwtBlacklistService;
use App\Services\JwtService;
use App\Services\LoginTokenService;
use App\Services\OtpChallengeService;
use App\Services\OtpEmailService;
use App\Services\PasswordChangeService;
use App\Services\PasswordProvisioner;
use App\Services\PasswordVerifier;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class AdminAuthController extends Controller
{
    use HandlesProfilePasswordChange;
    use RevokesJwtTokens;

    private const ACTOR = 'admin';

    public function __construct(
        private readonly OtpChallengeService $challenges,
        private readonly LoginTokenService $tokens,
        private readonly JwtService $jwt,
        private readonly JwtBlacklistService $blacklist,
        private readonly OtpEmailService $otpMail,
        private readonly PasswordVerifier $passwords,
        private readonly PasswordChangeService $passwordChanges,
        private readonly PasswordProvisioner $provisioner,
    ) {}

    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $admin = Admin::query()
            ->where('email', $validated['email'])
            ->where('status', 'active')
            ->first();

        if ($admin === null || ! $this->passwords->check($validated['password'], $admin->getAuthPassword())) {
            return response()->json([
                'success' => false,
                'message' => 'The provided credentials do not match our records.',
            ], 401);
        }

        return $this->sendEmailChallenge($admin);
    }

    public function sendOtp(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
        ]);

        $admin = Admin::query()
            ->where('email', $validated['email'])
            ->where('status', 'active')
            ->first();

        if ($admin === null) {
            return response()->json(['message' => $this->challenges->genericMessage()]);
        }

        return $this->sendEmailChallenge($admin);
    }

    public function verifyOtp(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'challenge_id' => ['required', 'string', 'uuid'],
            'otp' => ['required', 'string', 'regex:/^\d{6}$/'],
        ]);

        $verified = $this->challenges->verifyChallenge($validated['challenge_id'], $validated['otp']);

        if ($verified === null || $verified['actor_type'] !== self::ACTOR) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid or expired OTP.',
            ], 401);
        }

        $admin = Admin::query()
            ->whereKey($verified['actor_id'])
            ->where('status', 'active')
            ->first();

        if ($admin === null) {
            return response()->json([
                'success' => false,
                'message' => 'Account not found.',
            ], 404);
        }

        return $this->tokens->forAdmin($admin, 'email_otp');
    }

    public function sendMobileOtp(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'mobile' => ['required', 'string', 'regex:/^\d{10}$/'],
        ]);

        $phone = $this->challenges->normalizePhone($validated['mobile']);
        if ($phone === null) {
            return response()->json(['message' => 'Enter a valid 10-digit mobile number.'], 422);
        }

        $admin = Admin::query()
            ->where('mobile', $phone)
            ->where('status', 'active')
            ->first();

        if ($admin !== null) {
            $result = $this->challenges->createMobileChallenge(self::ACTOR, $admin->id, $phone);

            if (! $result['sent'] && ! $result['throttled']) {
                Log::warning('Admin mobile OTP SMS failed', ['mobile' => $phone]);
            }
        }

        return response()->json([
            'success' => true,
            'message' => $this->challenges->genericMessage(),
        ]);
    }

    public function verifyMobileOtp(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'mobile' => ['required', 'string', 'regex:/^\d{10}$/'],
            'otp' => ['required', 'string', 'regex:/^\d{6}$/'],
        ]);

        $phone = $this->challenges->normalizePhone($validated['mobile']);
        if ($phone === null) {
            return response()->json(['success' => false, 'message' => 'Invalid mobile number.'], 422);
        }

        $adminId = $this->challenges->verifyMobileChallenge(self::ACTOR, $phone, $validated['otp']);

        if ($adminId === null) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid or expired OTP.',
            ], 401);
        }

        $admin = Admin::query()->whereKey($adminId)->where('status', 'active')->first();

        if ($admin === null) {
            return response()->json(['success' => false, 'message' => 'Invalid or expired OTP.'], 401);
        }

        return $this->tokens->forAdmin($admin, 'mobile_otp');
    }

    public function createStudent(Request $request): JsonResponse
    {
        $admin = $request->attributes->get('auth_user');
        if (! $admin instanceof Admin) {
            return response()->json(['message' => 'Unauthorized.'], 401);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'must_change_password' => ['nullable', 'boolean'],
        ]);

        $student = $this->provisioner->createStudent($validated, (int) $admin->school_id);

        return response()->json([
            'success' => true,
            'message' => 'Student created successfully.',
            'id' => $student->id,
            'student' => [
                'id' => $student->id,
                'name' => $student->name,
                'email' => $student->email,
                'school_id' => $student->school_id,
                'status' => $student->status,
            ],
        ], 201);
    }

    /**
     * Institution admin creates staff/sub-admin/invigilator for their own school (no Super Admin approval).
     */
    public function createStaff(Request $request): JsonResponse
    {
        $admin = $request->attributes->get('auth_user');
        if (! $admin instanceof Admin || $admin->role !== Admin::ROLE_SCHOOL_ADMIN) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('admins', 'email')],
            'mobile' => ['nullable', 'string', 'max:15'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', 'in:staff,sub_admin,invigilator'],
            'staff_type' => ['nullable', 'string', 'max:50'],
            'photo' => ['nullable', 'string', 'max:500'],
            'professional_details' => ['nullable', 'array'],
            'login_method' => ['nullable', 'in:password,otp'],
            'two_factor' => ['nullable', 'boolean'],
            'aadhaar_name' => ['nullable', 'string', 'max:191'],
            'aadhaar_number' => ['nullable', 'string', 'max:20'],
            'aadhaar_dob' => ['nullable', 'date'],
            'aadhaar_gender' => ['nullable', 'in:male,female,other'],
        ]);

        $staff = $this->provisioner->createAdmin([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'mobile' => $validated['mobile'] ?? null,
            'password' => $validated['password'],
            'role' => $validated['role'],
            'school_id' => (int) $admin->school_id,
            'status' => 'active',
        ]);

        $staff->forceFill([
            'staff_type' => $validated['staff_type'] ?? null,
            'photo' => $validated['photo'] ?? null,
            'professional_details' => $validated['professional_details'] ?? null,
            'login_method' => $validated['login_method'] ?? 'password',
            'two_factor' => (bool) ($validated['two_factor'] ?? false),
            'aadhaar_name' => $validated['aadhaar_name'] ?? null,
            'aadhaar_number' => $validated['aadhaar_number'] ?? null,
            'aadhaar_dob' => $validated['aadhaar_dob'] ?? null,
            'aadhaar_gender' => $validated['aadhaar_gender'] ?? null,
        ])->save();

        return response()->json([
            'success' => true,
            'message' => 'Staff member created successfully.',
            'id' => $staff->id,
            'staff' => [
                'id' => $staff->id,
                'name' => $staff->name,
                'email' => $staff->email,
                'role' => $staff->role,
                'school_id' => $staff->school_id,
                'status' => $staff->status,
            ],
        ], 201);
    }

    public function bulkCreateStudents(Request $request): JsonResponse
    {
        $admin = $request->attributes->get('auth_user');
        if (! $admin instanceof Admin) {
            return response()->json(['message' => 'Unauthorized.'], 401);
        }

        $validated = $request->validate([
            'students' => ['required', 'array', 'min:1', 'max:500'],
            'students.*.name' => ['required', 'string', 'max:255'],
            'students.*.email' => ['required', 'email', 'max:255'],
            'students.*.password' => ['required', 'string', 'min:8'],
            'students.*.must_change_password' => ['nullable', 'boolean'],
        ]);

        $result = $this->provisioner->bulkCreateStudents(
            $validated['students'],
            (int) $admin->school_id,
        );

        return response()->json([
            'success' => true,
            'message' => 'Bulk student provisioning completed.',
            ...$result,
        ]);
    }

    public function resetStudentPassword(Request $request, User $student): JsonResponse
    {
        $admin = $request->attributes->get('auth_user');
        if (! $admin instanceof Admin) {
            return response()->json(['message' => 'Unauthorized.'], 401);
        }

        $validated = $request->validate([
            'password' => ['required', 'string', 'min:8'],
            'must_change_password' => ['nullable', 'boolean'],
        ]);

        if ($student->role !== 'student' || (int) $student->school_id !== (int) $admin->school_id) {
            return response()->json([
                'success' => false,
                'message' => 'Student not found for this school.',
            ], 404);
        }

        $student->forceFill([
            'password' => $this->provisioner->hash($validated['password']),
            'must_change_password' => (bool) ($validated['must_change_password'] ?? false),
        ])->save();

        return response()->json([
            'success' => true,
            'message' => 'Student password reset successfully.',
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $admin = $request->attributes->get('auth_user');
        if (! $admin instanceof Admin) {
            return response()->json(['message' => 'Unauthorized.'], 401);
        }

        return response()->json([
            'id' => $admin->id,
            'name' => $admin->name,
            'email' => $admin->email,
            'mobile' => $admin->mobile,
            'role' => $admin->role,
            'school_id' => $admin->school_id,
            'status' => $admin->status,
        ]);
    }

    public function logout(Request $request): Response
    {
        $this->revokeAccessAndRefreshTokens($request, $this->jwt, $this->blacklist, self::ACTOR);

        return response()->noContent();
    }

    public function sendPasswordChange(Request $request): JsonResponse
    {
        return $this->handleSendPasswordChangeOtp($request, $this->passwords, $this->passwordChanges);
    }

    public function resendPasswordChange(Request $request): JsonResponse
    {
        return $this->handleResendPasswordChangeOtp($request, $this->passwordChanges);
    }

    public function verifyPasswordChange(Request $request): JsonResponse
    {
        return $this->handleVerifyPasswordChangeOtp($request, $this->passwordChanges, Admin::class);
    }

    protected function passwordChangeActor(): string
    {
        return self::ACTOR;
    }

    protected function passwordChangeModel(Request $request): ?Model
    {
        $admin = $request->attributes->get('auth_user');

        return $admin instanceof Admin ? $admin : null;
    }

    protected function sendPasswordChangeEmail(string $email, string $otp): void
    {
        $this->otpMail->sendAfterResponse($email, new AdminOtpMail($otp));
    }

    private function sendEmailChallenge(Admin $admin): JsonResponse
    {
        $result = $this->challenges->createEmailChallenge(self::ACTOR, $admin->id);

        if ($result['throttled']) {
            return response()->json([
                'success' => true,
                'message' => $this->challenges->genericMessage(),
                'challenge_id' => null,
            ]);
        }

        try {
            $this->otpMail->sendAfterResponse($admin->email, new AdminOtpMail($result['otp']));
        } catch (\Throwable $e) {
            Log::error('Admin OTP email failed', ['message' => $e->getMessage()]);
        }

        return response()->json([
            'success' => true,
            'message' => $this->challenges->genericMessage(),
            'challenge_id' => $result['challenge_id'],
        ]);
    }
}
