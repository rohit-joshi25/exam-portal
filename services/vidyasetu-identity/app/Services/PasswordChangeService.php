<?php

namespace App\Services;

use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class PasswordChangeService
{
    private const CHALLENGE_PREFIX = 'identity_pw_change:';

    private const ACTOR_PREFIX = 'identity_pw_change_actor:';

    private const SEND_LOCK_PREFIX = 'identity_pw_change_send:';

    public function __construct(private readonly OtpHasher $otpHasher)
    {
    }

    public function genericMessage(): string
    {
        return 'If this account is registered, an OTP has been sent to your email.';
    }

    /**
     * @return array{challenge_id: string, otp: string, throttled: bool}
     */
    public function createChallenge(string $actorType, int $actorId, string $newPasswordPlain): array
    {
        $sendKey = self::SEND_LOCK_PREFIX.$actorType.':'.$actorId;
        if ($this->cache()->has($sendKey)) {
            return ['challenge_id' => '', 'otp' => '', 'throttled' => true];
        }

        $this->clearActorChallenge($actorType, $actorId);

        $otp = $this->generateOtp();
        $challengeId = (string) Str::uuid();
        $ttl = (int) config('identity.otp_challenge_ttl_minutes', 10);

        $this->cache()->put(self::CHALLENGE_PREFIX.$challengeId, [
            'actor_type' => $actorType,
            'actor_id' => $actorId,
            'otp_hash' => $this->otpHasher->hash($otp),
            'new_password_hash' => Hash::make($newPasswordPlain),
        ], now()->addMinutes($ttl));

        $this->cache()->put(self::actorKey($actorType, $actorId), $challengeId, now()->addMinutes($ttl));
        $this->cache()->put($sendKey, true, now()->addSeconds((int) config('identity.otp_send_cooldown_seconds', 60)));

        return ['challenge_id' => $challengeId, 'otp' => $otp, 'throttled' => false];
    }

    /**
     * @return array{challenge_id: string, otp: string, throttled: bool, missing: bool}
     */
    public function resendChallenge(string $actorType, int $actorId): array
    {
        $challengeId = $this->cache()->get(self::actorKey($actorType, $actorId));
        if (! is_string($challengeId) || $challengeId === '') {
            return ['challenge_id' => '', 'otp' => '', 'throttled' => false, 'missing' => true];
        }

        $existing = $this->cache()->get(self::CHALLENGE_PREFIX.$challengeId);
        if (! is_array($existing) || ($existing['new_password_hash'] ?? null) === null) {
            $this->clearActorChallenge($actorType, $actorId);

            return ['challenge_id' => '', 'otp' => '', 'throttled' => false, 'missing' => true];
        }

        $sendKey = self::SEND_LOCK_PREFIX.$actorType.':'.$actorId;
        if ($this->cache()->has($sendKey)) {
            return ['challenge_id' => $challengeId, 'otp' => '', 'throttled' => true, 'missing' => false];
        }

        $otp = $this->generateOtp();
        $ttl = (int) config('identity.otp_challenge_ttl_minutes', 10);

        $existing['otp_hash'] = $this->otpHasher->hash($otp);
        $this->cache()->put(self::CHALLENGE_PREFIX.$challengeId, $existing, now()->addMinutes($ttl));
        $this->cache()->put(self::actorKey($actorType, $actorId), $challengeId, now()->addMinutes($ttl));
        $this->cache()->put($sendKey, true, now()->addSeconds((int) config('identity.otp_send_cooldown_seconds', 60)));

        return ['challenge_id' => $challengeId, 'otp' => $otp, 'throttled' => false, 'missing' => false];
    }

    /**
     * @return array{actor_type: string, actor_id: int, new_password_hash: string}|null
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
        $newPasswordHash = $data['new_password_hash'] ?? null;

        if ($actorType === '' || $actorId <= 0 || ! is_string($otpHash) || ! is_string($newPasswordHash)) {
            return null;
        }

        if (! $this->otpHasher->check($otp, $otpHash)) {
            return null;
        }

        $this->cache()->forget($key);
        $this->clearActorChallenge($actorType, $actorId);

        return [
            'actor_type' => $actorType,
            'actor_id' => $actorId,
            'new_password_hash' => $newPasswordHash,
        ];
    }

    private function clearActorChallenge(string $actorType, int $actorId): void
    {
        $actorKey = self::actorKey($actorType, $actorId);
        $challengeId = $this->cache()->get($actorKey);
        if (is_string($challengeId) && $challengeId !== '') {
            $this->cache()->forget(self::CHALLENGE_PREFIX.$challengeId);
        }
        $this->cache()->forget($actorKey);
    }

    private function actorKey(string $actorType, int $actorId): string
    {
        return self::ACTOR_PREFIX.$actorType.':'.$actorId;
    }

    private function generateOtp(): string
    {
        if (config('identity.otp_static') || app()->environment('local')) {
            return (string) config('identity.otp_static_value', '123456');
        }

        return (string) random_int(100000, 999999);
    }

    private function cache(): CacheRepository
    {
        return Cache::store((string) config('identity.otp_cache_store', 'redis'));
    }
}
