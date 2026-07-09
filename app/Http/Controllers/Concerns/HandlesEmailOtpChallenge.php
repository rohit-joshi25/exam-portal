<?php

namespace App\Http\Controllers\Concerns;

trait HandlesEmailOtpChallenge
{
    /**
     * @param  array{status:int,body:array<string,mixed>}  $result
     */
    protected function storeEmailOtpChallenge(
        array $result,
        string $challengeSessionKey,
        string $emailSessionKey,
        string $email,
    ): void {
        if (! empty($result['body']['challenge_id'])) {
            session([
                $challengeSessionKey => $result['body']['challenge_id'],
                $emailSessionKey => $email,
            ]);
        }
    }

    /**
     * @param  array{status:int,body:array<string,mixed>}  $result
     */
    protected function emailOtpStartError(array $result): ?string
    {
        if (($result['status'] ?? 500) === 401) {
            return null;
        }

        if (! ($result['body']['success'] ?? false)) {
            return 'Unable to start login verification. Please try again.';
        }

        if (empty($result['body']['challenge_id'])) {
            return 'Please wait a moment before requesting another OTP, then try again.';
        }

        return null;
    }

    protected function identityUnavailableMessage(): string
    {
        return 'Login service is temporarily unavailable. Please try again later.';
    }
}
