<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\HandlesProfilePasswordChange;
use App\Http\Controllers\Controller;
use App\Mail\StudentOtpMail;
use App\Models\User;
use App\Services\JwtBlacklistService;
use App\Services\JwtService;
use App\Services\LoginTokenService;
use App\Services\OtpEmailService;
use App\Services\PasswordChangeService;
use App\Services\PasswordVerifier;
use App\Services\StudentOtpService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class StudentAuthController extends Controller
{
    use HandlesProfilePasswordChange;

    private const ACTOR = 'student';

    public function __construct(
        private readonly LoginTokenService $tokens,
        private readonly StudentOtpService $otpService,
        private readonly JwtService $jwt,
        private readonly JwtBlacklistService $blacklist,
        private readonly OtpEmailService $otpMail,
        private readonly PasswordVerifier $passwords,
        private readonly PasswordChangeService $passwordChanges,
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

        if ($user === null || ! Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid credentials or your account is inactive.',
            ], 401);
        }

        return $this->tokens->forStudent($user);
    }

    public function sendOtp(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'phone' => ['required', 'string', 'max:20'],
        ]);

        $phone = $this->otpService->normalizePhone($validated['phone']);
        if ($phone === null) {
            return response()->json([
                'message' => 'Enter a valid 10-digit phone number.',
            ], 422);
        }

        $user = $this->otpService->findActiveStudentByPhone($phone);

        if ($user === null) {
            return response()->json([
                'message' => $this->otpService->genericSendMessage(),
            ]);
        }

        $result = $this->otpService->generateAndStore($phone);

        if (! $result['sent'] && ! $result['throttled']) {
            Log::warning('Student OTP SMS failed', ['phone' => $phone]);
        }

        return response()->json([
            'message' => $this->otpService->genericSendMessage(),
        ]);
    }

    public function verifyOtp(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'phone' => ['required', 'string', 'max:20'],
            'otp' => ['required', 'string', 'regex:/^\d{6}$/'],
        ]);

        $phone = $this->otpService->normalizePhone($validated['phone']);
        if ($phone === null) {
            return response()->json([
                'success' => false,
                'message' => 'Enter a valid 10-digit phone number.',
            ], 422);
        }

        if ($this->otpService->isVerifyLocked($phone)) {
            return response()->json([
                'success' => false,
                'message' => 'Too many failed attempts. Please request a new OTP after some time.',
            ], 429);
        }

        if (! $this->otpService->verify($phone, $validated['otp'])) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid or expired OTP.',
            ], 401);
        }

        $user = $this->otpService->findActiveStudentByPhone($phone);

        if ($user === null) {
            return response()->json([
                'success' => false,
                'message' => 'Student account not found.',
            ], 404);
        }

        return $this->tokens->forStudent($user);
    }

    public function forcePasswordChange(Request $request): JsonResponse
    {
        $user = $request->attributes->get('auth_user');
        if (! $user instanceof User) {
            return response()->json(['message' => 'Unauthorized.'], 401);
        }

        $validated = $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        if (Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'message' => 'Choose a password different from your temporary one.',
            ], 422);
        }

        $user->update([
            'password' => $validated['password'],
            'must_change_password' => false,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Password updated successfully.',
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->attributes->get('auth_user');
        if (! $user instanceof User) {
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

    public function logout(Request $request): Response
    {
        $header = (string) $request->header('Authorization', '');
        if (str_starts_with($header, 'Bearer ')) {
            $payload = $this->jwt->decode(trim(substr($header, 7)), 'student');
            if (is_array($payload)) {
                $this->blacklist->revoke((string) ($payload['jti'] ?? ''), (int) ($payload['exp'] ?? 0));
            }
        }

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
        return $this->handleVerifyPasswordChangeOtp($request, $this->passwordChanges, User::class);
    }

    protected function passwordChangeActor(): string
    {
        return self::ACTOR;
    }

    protected function passwordChangeModel(Request $request): ?Model
    {
        $user = $request->attributes->get('auth_user');

        return $user instanceof User ? $user : null;
    }

    protected function sendPasswordChangeEmail(string $email, string $otp): void
    {
        $this->otpMail->sendAfterResponse($email, new StudentOtpMail($otp));
    }
}
