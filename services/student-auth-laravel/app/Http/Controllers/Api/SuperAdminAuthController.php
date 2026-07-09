<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\HandlesProfilePasswordChange;
use App\Http\Controllers\Controller;
use App\Mail\SuperAdminOtpMail;
use App\Models\Admin;
use App\Models\SuperAdmin;
use App\Services\JwtBlacklistService;
use App\Services\JwtService;
use App\Services\LoginTokenService;
use App\Services\OtpChallengeService;
use App\Services\OtpEmailService;
use App\Services\PasswordChangeService;
use App\Services\PasswordVerifier;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class SuperAdminAuthController extends Controller
{
    use HandlesProfilePasswordChange;

    private const ACTOR = 'superadmin';

    public function __construct(
        private readonly OtpChallengeService $challenges,
        private readonly LoginTokenService $tokens,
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

        $superAdmin = SuperAdmin::query()
            ->where('email', $validated['email'])
            ->where('is_active', true)
            ->first();

        if ($superAdmin === null || ! $this->passwords->check($validated['password'], $superAdmin->getAuthPassword())) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid login credentials.',
            ], 401);
        }

        return $this->sendEmailChallenge($superAdmin);
    }

    public function sendOtp(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
        ]);

        $superAdmin = SuperAdmin::query()
            ->where('email', $validated['email'])
            ->where('is_active', true)
            ->first();

        if ($superAdmin === null) {
            return response()->json(['message' => $this->challenges->genericMessage()]);
        }

        return $this->sendEmailChallenge($superAdmin);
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

        $superAdmin = SuperAdmin::query()
            ->whereKey($verified['actor_id'])
            ->where('is_active', true)
            ->first();

        if ($superAdmin === null) {
            return response()->json([
                'success' => false,
                'message' => 'Account not found.',
            ], 404);
        }

        return $this->tokens->forSuperAdmin($superAdmin);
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

        $superAdmin = SuperAdmin::query()
            ->where('mobile', $phone)
            ->where('is_active', true)
            ->first();

        if ($superAdmin === null) {
            return response()->json([
                'success' => false,
                'is_active' => false,
                'message' => $this->challenges->genericMessage(),
            ]);
        }

        $result = $this->challenges->createMobileChallenge(self::ACTOR, $superAdmin->id, $phone);

        if (! $result['sent'] && ! $result['throttled']) {
            Log::warning('SuperAdmin mobile OTP SMS failed', ['mobile' => $phone]);
        }

        return response()->json([
            'success' => true,
            'is_active' => true,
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

        $actorId = $this->challenges->verifyMobileChallenge(self::ACTOR, $phone, $validated['otp']);

        if ($actorId === null) {
            return response()->json([
                'success' => false,
                'is_active' => false,
                'message' => 'Invalid or expired OTP.',
            ], 401);
        }

        $superAdmin = SuperAdmin::query()->whereKey($actorId)->where('is_active', true)->first();

        if ($superAdmin === null) {
            return response()->json([
                'success' => false,
                'is_active' => false,
                'message' => 'Account not found.',
            ], 404);
        }

        return $this->tokens->forSuperAdmin($superAdmin);
    }

    public function resetAdminPassword(Request $request, Admin $admin): JsonResponse
    {
        $actor = $request->attributes->get('auth_user');
        if (! $actor instanceof SuperAdmin) {
            return response()->json(['message' => 'Unauthorized.'], 401);
        }

        $validated = $request->validate([
            'password' => ['required', 'string', 'min:8'],
        ]);

        $admin->forceFill([
            'password' => Hash::make($validated['password']),
        ])->save();

        return response()->json([
            'success' => true,
            'message' => 'Admin password reset successfully.',
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $superAdmin = $request->attributes->get('auth_user');
        if (! $superAdmin instanceof SuperAdmin) {
            return response()->json(['message' => 'Unauthorized.'], 401);
        }

        return response()->json([
            'id' => $superAdmin->id,
            'name' => $superAdmin->name,
            'email' => $superAdmin->email,
            'mobile' => $superAdmin->mobile,
            'role' => $superAdmin->role,
            'permissions' => $superAdmin->permissions,
            'is_active' => $superAdmin->is_active,
        ]);
    }

    public function logout(Request $request): Response
    {
        $this->revokeBearerToken($request);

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
        return $this->handleVerifyPasswordChangeOtp($request, $this->passwordChanges, SuperAdmin::class);
    }

    protected function passwordChangeActor(): string
    {
        return self::ACTOR;
    }

    protected function passwordChangeModel(Request $request): ?Model
    {
        $superAdmin = $request->attributes->get('auth_user');

        return $superAdmin instanceof SuperAdmin ? $superAdmin : null;
    }

    protected function sendPasswordChangeEmail(string $email, string $otp): void
    {
        $this->otpMail->sendAfterResponse($email, new SuperAdminOtpMail($otp));
    }

    private function sendEmailChallenge(SuperAdmin $superAdmin): JsonResponse
    {
        $result = $this->challenges->createEmailChallenge(self::ACTOR, $superAdmin->id);

        if ($result['throttled']) {
            return response()->json([
                'success' => true,
                'message' => $this->challenges->genericMessage(),
                'challenge_id' => null,
            ]);
        }

        try {
            $this->otpMail->sendAfterResponse($superAdmin->email, new SuperAdminOtpMail($result['otp']));
        } catch (\Throwable $e) {
            Log::error('SuperAdmin OTP email failed', ['message' => $e->getMessage()]);
        }

        return response()->json([
            'success' => true,
            'message' => $this->challenges->genericMessage(),
            'challenge_id' => $result['challenge_id'],
        ]);
    }

    private function revokeBearerToken(Request $request): void
    {
        $header = (string) $request->header('Authorization', '');
        if (! str_starts_with($header, 'Bearer ')) {
            return;
        }

        $token = trim(substr($header, 7));
        $payload = $this->jwt->decode($token, self::ACTOR);
        if ($payload === null) {
            return;
        }

        $this->blacklist->revoke((string) ($payload['jti'] ?? ''), (int) ($payload['exp'] ?? 0));
    }
}
