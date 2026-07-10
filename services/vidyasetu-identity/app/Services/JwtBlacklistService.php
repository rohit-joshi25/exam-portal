<?php

namespace App\Services;

use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Support\Facades\Cache;

class JwtBlacklistService
{
    private const PREFIX = 'jwt_blacklist:';

    public function revoke(string $jti, int $expiresAt): void
    {
        if ($jti === '' || $expiresAt <= time()) {
            return;
        }

        $ttlSeconds = max(1, $expiresAt - time());
        $this->cache()->put(self::PREFIX.$jti, true, now()->addSeconds($ttlSeconds));
    }

    public function isRevoked(string $jti): bool
    {
        if ($jti === '') {
            return false;
        }

        return $this->cache()->has(self::PREFIX.$jti);
    }

    private function cache(): CacheRepository
    {
        return Cache::store((string) config('identity.otp_cache_store', 'redis'));
    }
}
