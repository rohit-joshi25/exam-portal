<?php

namespace App\Services\Auth;

/** @deprecated Use IdentityAuthClient */
class StudentAuthClient extends IdentityAuthClient
{
    public function login(string $email, string $password): array
    {
        return $this->studentLogin($email, $password);
    }

    public function sendOtp(string $phone): array
    {
        return $this->studentSendOtp($phone);
    }

    public function verifyOtp(string $phone, string $otp): array
    {
        return $this->studentVerifyOtp($phone, $otp);
    }

    public function logout(?string $token): void
    {
        $this->studentLogout($token);
    }
}
