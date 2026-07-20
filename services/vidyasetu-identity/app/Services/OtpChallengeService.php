<?php

namespace App\Services;

use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class OtpChallengeService
{
    private const CHALLENGE_PREFIX = 'identity_challenge:';

    private const MOBILE_PREFIX = 'identity_mobile_otp:';

    private const FAIL_PREFIX = 'identity_otp_fail:';

    private const LOCK_PREFIX = 'identity_otp_locked:';

    private const SEND_LOCK_PREFIX = 'identity_otp_send_lock:';

    public function __construct(private readonly OtpHasher $otpHasher)
    {
    }

    public function genericMessage(): string
    {
        return 'If this account is registered, an OTP has been sent.';
    }

    /**
     * @return array{challenge_id: string, otp: string, throttled: bool}
     */
    public function createEmailChallenge(string $actorType, int $actorId): array
    {
        $sendKey = self::SEND_LOCK_PREFIX.$actorType.':'.$actorId;
        // Local / static OTP: always mint a fresh challenge so re-login keeps working.
        if ($this->cache()->has($sendKey) && ! $this->usesStaticOtp()) {
            return ['challenge_id' => '', 'otp' => '', 'throttled' => true];
        }

        $otp = $this->generateOtp();
        $challengeId = (string) Str::uuid();
        $ttl = (int) config('identity.otp_challenge_ttl_minutes', 10);

        $this->cache()->put(self::CHALLENGE_PREFIX.$challengeId, [
            'actor_type' => $actorType,
            'actor_id' => $actorId,
            'otp_hash' => $this->otpHasher->hash($otp),
        ], now()->addMinutes($ttl));

        $this->cache()->put($sendKey, true, now()->addSeconds((int) config('identity.otp_send_cooldown_seconds', 60)));
        $this->clearFailedAttempts($actorType, $actorId);

        return ['challenge_id' => $challengeId, 'otp' => $otp, 'throttled' => false];
    }

    /**
     * @return array{actor_type: string, actor_id: int}|null
     */
    public function verifyChallenge(string $challengeId, string $otp): ?array
    {
        $key = self::CHALLENGE_PREFIX.$challengeId;
        $data = $this->cache()->get($key);

        if (! is_array($data)) {
            return null;
        }

        $actorType = (string) ($data['actor_type'] ?? '');
        $actorId = (int) ($data['actor_id'] ?? 0);
        $otpHash = $data['otp_hash'] ?? null;

        if ($actorType === '' || $actorId <= 0 || ! is_string($otpHash)) {
            return null;
        }

        if ($this->isVerifyLocked($actorType, $actorId)) {
            return null;
        }

        if (! $this->otpHasher->check($otp, $otpHash)) {
            $this->recordFailedAttempt($actorType, $actorId);

            return null;
        }

        $this->cache()->forget($key);
        $this->clearFailedAttempts($actorType, $actorId);

        return ['actor_type' => $actorType, 'actor_id' => $actorId];
    }

    /**
     * @return array{otp: string, sent: bool, throttled: bool}
     */
    public function createMobileChallenge(string $actorType, int $actorId, string $phone): array
    {
        $phone = $this->normalizePhone($phone);
        if ($phone === null) {
            return ['otp' => '', 'sent' => false, 'throttled' => false];
        }

        $sendKey = self::SEND_LOCK_PREFIX.'mobile:'.$actorType.':'.$phone;
        if ($this->cache()->has($sendKey)) {
            return ['otp' => '', 'sent' => true, 'throttled' => true];
        }

        $otp = $this->generateOtp();
        $ttl = (int) config('identity.otp_ttl_minutes', 10);

        // Store first; SMS is best-effort after the HTTP response.
        $this->cache()->put(self::MOBILE_PREFIX.$actorType.':'.$phone, [
            'actor_id' => $actorId,
            'otp_hash' => $this->otpHasher->hash($otp),
        ], now()->addMinutes($ttl));

        $this->cache()->put($sendKey, true, now()->addSeconds((int) config('identity.otp_send_cooldown_seconds', 60)));
        $this->clearFailedAttempts($actorType, $actorId);

        SmsService::sendOtpAfterResponse($phone, $otp);

        return ['otp' => $otp, 'sent' => true, 'throttled' => false];
    }

    public function verifyMobileChallenge(string $actorType, string $phone, string $otp): ?int
    {
        $phone = $this->normalizePhone($phone);
        if ($phone === null) {
            return null;
        }

        $key = self::MOBILE_PREFIX.$actorType.':'.$phone;
        $data = $this->cache()->get($key);

        if (! is_array($data)) {
            return null;
        }

        $actorId = (int) ($data['actor_id'] ?? 0);
        $otpHash = $data['otp_hash'] ?? null;

        if ($actorId <= 0 || ! is_string($otpHash)) {
            return null;
        }

        if ($this->isVerifyLocked($actorType, $actorId)) {
            return null;
        }

        if (! $this->otpHasher->check($otp, $otpHash)) {
            $this->recordFailedAttempt($actorType, $actorId);

            return null;
        }

        $this->cache()->forget($key);
        $this->clearFailedAttempts($actorType, $actorId);

        return $actorId;
    }

    public function normalizePhone(string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        return strlen($digits) === 10 ? $digits : null;
    }

    public function isVerifyLocked(string $actorType, int $actorId): bool
    {
        return $this->cache()->has(self::LOCK_PREFIX.$actorType.':'.$actorId);
    }

    private function generateOtp(): string
    {
        if ($this->usesStaticOtp()) {
            return (string) config('identity.otp_static_value', '123456');
        }

        return (string) random_int(100000, 999999);
    }

    private function usesStaticOtp(): bool
    {
        return (bool) config('identity.otp_static') || app()->environment('local');
    }

    private function recordFailedAttempt(string $actorType, int $actorId): void
    {
        // Local / static OTP: never lock the account after verify failures.
        if ($this->usesStaticOtp()) {
            return;
        }

        $key = self::FAIL_PREFIX.$actorType.':'.$actorId;
        $attempts = (int) $this->cache()->get($key, 0) + 1;
        $ttl = (int) config('identity.otp_ttl_minutes', 10);

        $this->cache()->put($key, $attempts, now()->addMinutes($ttl));

        if ($attempts >= (int) config('identity.otp_max_verify_attempts', 5)) {
            $lockMinutes = (int) config('identity.otp_verify_lock_minutes', 15);
            $this->cache()->put(self::LOCK_PREFIX.$actorType.':'.$actorId, true, now()->addMinutes($lockMinutes));
            $this->cache()->forget($key);
        }
    }

    private function clearFailedAttempts(string $actorType, int $actorId): void
    {
        $this->cache()->forget(self::FAIL_PREFIX.$actorType.':'.$actorId);
        $this->cache()->forget(self::LOCK_PREFIX.$actorType.':'.$actorId);
    }

    private function cache(): CacheRepository
    {
        return Cache::store((string) config('identity.otp_cache_store', 'redis'));
    }
}
