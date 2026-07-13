<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;

class StudentOtpService
{
    private const CACHE_PREFIX = 'student_otp:';

    private const SEND_LOCK_PREFIX = 'student_otp_send_lock:';

    private const FAIL_PREFIX = 'student_otp_fail:';

    private const LOCK_PREFIX = 'student_otp_locked:';

    private const TTL_MINUTES = 10;

    private const SEND_COOLDOWN_SECONDS = 60;

    private const MAX_VERIFY_ATTEMPTS = 5;

    private const VERIFY_LOCK_MINUTES = 15;

    public function normalizePhone(string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        return strlen($digits) === 10 ? $digits : null;
    }

    public function findActiveStudentByPhone(string $phone): ?User
    {
        $phone = $this->normalizePhone($phone);
        if ($phone === null) {
            return null;
        }

        return User::query()
            ->where('phone_number', $phone)
            ->where('role', 'student')
            ->where('status', 'active')
            ->first();
    }

    public function isVerifyLocked(string $phone): bool
    {
        $phone = $this->normalizePhone($phone);
        if ($phone === null) {
            return false;
        }

        return $this->otpCache()->has(self::LOCK_PREFIX.$phone);
    }

    /**
     * @return array{otp: string, sent: bool, throttled: bool}
     */
    public function generateAndStore(string $phone): array
    {
        $phone = $this->normalizePhone($phone);
        if ($phone === null) {
            return ['otp' => '', 'sent' => false, 'throttled' => false];
        }

        if ($this->otpCache()->has(self::SEND_LOCK_PREFIX.$phone)) {
            return ['otp' => '', 'sent' => true, 'throttled' => true];
        }

        $useStatic = (bool) config('identity.otp_static') || app()->environment('local');
        $otp = $useStatic
            ? (string) config('identity.otp_static_value', '123456')
            : (string) random_int(100000, 999999);

        $sent = SmsService::sendOtp($phone, $otp);

        // In static/local dev, accept OTP even when SMS provider is down.
        if ($sent || $useStatic) {
            $this->otpCache()->put(self::CACHE_PREFIX.$phone, Hash::make($otp), now()->addMinutes(self::TTL_MINUTES));
            $this->otpCache()->put(self::SEND_LOCK_PREFIX.$phone, true, now()->addSeconds(self::SEND_COOLDOWN_SECONDS));
            $this->clearFailedAttempts($phone);
            $sent = true;
        }

        return ['otp' => $otp, 'sent' => $sent, 'throttled' => false];
    }

    public function verify(string $phone, string $otp): bool
    {
        $phone = $this->normalizePhone($phone);
        if ($phone === null || $this->isVerifyLocked($phone)) {
            return false;
        }

        $cached = $this->otpCache()->get(self::CACHE_PREFIX.$phone);

        if (! is_string($cached) || ! Hash::check($otp, $cached)) {
            $this->recordFailedAttempt($phone);

            return false;
        }

        $this->otpCache()->forget(self::CACHE_PREFIX.$phone);
        $this->clearFailedAttempts($phone);

        return true;
    }

    public function genericSendMessage(): string
    {
        return 'If this number is registered, an OTP has been sent to your phone.';
    }

    public function loginResponse(User $user, LoginTokenService $tokens): JsonResponse
    {
        return $tokens->forStudent($user);
    }

    private function recordFailedAttempt(string $phone): void
    {
        $key = self::FAIL_PREFIX.$phone;
        $attempts = (int) $this->otpCache()->get($key, 0) + 1;

        $this->otpCache()->put($key, $attempts, now()->addMinutes(self::TTL_MINUTES));

        if ($attempts >= self::MAX_VERIFY_ATTEMPTS) {
            $this->otpCache()->put(self::LOCK_PREFIX.$phone, true, now()->addMinutes(self::VERIFY_LOCK_MINUTES));
            $this->otpCache()->forget(self::CACHE_PREFIX.$phone);
            $this->otpCache()->forget($key);
        }
    }

    private function clearFailedAttempts(string $phone): void
    {
        $this->otpCache()->forget(self::FAIL_PREFIX.$phone);
        $this->otpCache()->forget(self::LOCK_PREFIX.$phone);
    }

    private function otpCache(): CacheRepository
    {
        return Cache::store((string) config('identity.otp_cache_store', 'redis'));
    }
}
