<?php

namespace App\Http\Controllers\Api\Concerns;

use App\Services\PasswordChangeService;
use App\Services\PasswordVerifier;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

trait HandlesProfilePasswordChange
{
    abstract protected function passwordChangeActor(): string;

    abstract protected function passwordChangeModel(Request $request): ?Model;

    abstract protected function sendPasswordChangeEmail(string $email, string $otp): void;

    protected function handleSendPasswordChangeOtp(
        Request $request,
        PasswordVerifier $passwords,
        PasswordChangeService $passwordChanges,
    ): JsonResponse {
        $actor = $this->passwordChangeModel($request);
        if ($actor === null) {
            return response()->json(['message' => 'Unauthorized.'], 401);
        }

        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $currentHash = method_exists($actor, 'getAuthPassword')
            ? $actor->getAuthPassword()
            : (string) $actor->getAttribute('password');

        if (! $passwords->check($validated['current_password'], $currentHash)) {
            throw ValidationException::withMessages([
                'current_password' => ['The provided password does not match your current password.'],
            ]);
        }

        if ($passwords->check($validated['password'], $currentHash)) {
            throw ValidationException::withMessages([
                'password' => ['The new password must be different from your current password.'],
            ]);
        }

        $result = $passwordChanges->createChallenge(
            $this->passwordChangeActor(),
            (int) $actor->getKey(),
            $validated['password'],
        );

        if ($result['throttled']) {
            return response()->json([
                'success' => true,
                'message' => $passwordChanges->genericMessage(),
                'challenge_id' => null,
            ]);
        }

        $this->sendPasswordChangeEmail((string) $actor->getAttribute('email'), $result['otp']);

        return response()->json([
            'success' => true,
            'message' => $passwordChanges->genericMessage(),
            'challenge_id' => $result['challenge_id'],
        ]);
    }

    protected function handleResendPasswordChangeOtp(
        Request $request,
        PasswordChangeService $passwordChanges,
    ): JsonResponse {
        $actor = $this->passwordChangeModel($request);
        if ($actor === null) {
            return response()->json(['message' => 'Unauthorized.'], 401);
        }

        $result = $passwordChanges->resendChallenge(
            $this->passwordChangeActor(),
            (int) $actor->getKey(),
        );

        if ($result['missing']) {
            throw ValidationException::withMessages([
                'otp' => ['Please enter your new password before requesting an OTP.'],
            ]);
        }

        if ($result['throttled']) {
            return response()->json([
                'success' => true,
                'message' => $passwordChanges->genericMessage(),
                'challenge_id' => $result['challenge_id'],
            ]);
        }

        $this->sendPasswordChangeEmail((string) $actor->getAttribute('email'), $result['otp']);

        return response()->json([
            'success' => true,
            'message' => $passwordChanges->genericMessage(),
            'challenge_id' => $result['challenge_id'],
        ]);
    }

    protected function handleVerifyPasswordChangeOtp(
        Request $request,
        PasswordChangeService $passwordChanges,
        string $modelClass,
    ): JsonResponse {
        if ($this->passwordChangeModel($request) === null) {
            return response()->json(['message' => 'Unauthorized.'], 401);
        }

        $validated = $request->validate([
            'challenge_id' => ['required', 'string', 'uuid'],
            'otp' => ['required', 'string', 'regex:/^\d{6}$/'],
        ]);

        $verified = $passwordChanges->verifyChallenge($validated['challenge_id'], $validated['otp']);

        if ($verified === null || $verified['actor_type'] !== $this->passwordChangeActor()) {
            throw ValidationException::withMessages([
                'otp' => ['Invalid or expired OTP.'],
            ]);
        }

        /** @var Model|null $actor */
        $actor = $modelClass::query()->whereKey($verified['actor_id'])->first();
        if ($actor === null) {
            return response()->json([
                'success' => false,
                'message' => 'Account not found.',
            ], 404);
        }

        $actor->forceFill(['password' => $verified['new_password_hash']])->save();

        return response()->json([
            'success' => true,
            'message' => 'Password updated successfully.',
        ]);
    }
}
