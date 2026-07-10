<?php

namespace App\Services;

class PasswordVerifier
{
    public function check(string $plain, ?string $hash): bool
    {
        if ($hash === null || $hash === '') {
            return false;
        }

        if (password_verify($plain, $hash)) {
            return true;
        }

        // Recover from legacy double-hashed passwords (bcrypt + bcrypt concatenated).
        if (strlen($hash) === 120 && str_starts_with($hash, '$2y$')) {
            $inner = substr($hash, 60);

            if (password_verify($plain, $inner)) {
                return true;
            }
        }

        return false;
    }
}
