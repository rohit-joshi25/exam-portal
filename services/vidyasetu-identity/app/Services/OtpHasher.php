<?php

namespace App\Services;

use Illuminate\Support\Facades\Hash;

/**
 * Fast OTP hashing (HMAC-SHA256). Passwords must continue to use bcrypt via Hash facade.
 */
class OtpHasher
{
    public function hash(string $otp): string
    {
        return hash_hmac('sha256', $otp, $this->secret());
    }

    public function check(string $otp, string $stored): bool
    {
        // Transition: accept legacy bcrypt OTP hashes still in Redis during rollout.
        if (str_starts_with($stored, '$2y$') || str_starts_with($stored, '$2a$') || str_starts_with($stored, '$2b$')) {
            return Hash::check($otp, $stored);
        }

        return hash_equals($stored, $this->hash($otp));
    }

    private function secret(): string
    {
        $key = (string) config('app.key', '');
        if ($key === '') {
            return 'identity-otp-fallback-secret';
        }

        return $key;
    }
}
