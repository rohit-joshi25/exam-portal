<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * One active browser session per actor (student / admin).
 */
class SingleSession
{
    public static function claim(string $guard, int $actorId, string $sessionId, int $ttlSeconds = 604800): void
    {
        $previous = Cache::get(self::activeKey($guard, $actorId));
        if (is_string($previous) && $previous !== '' && $previous !== $sessionId) {
            Cache::put(self::kickedKey($previous), $guard, min($ttlSeconds, 7200));
        }

        Cache::put(self::activeKey($guard, $actorId), $sessionId, $ttlSeconds);
    }

    /**
     * Mark other DB sessions as kicked, then delete them (student / web guard).
     */
    public static function purgeOtherDatabaseSessions(int $userId, string $currentSessionId, string $guard = 'web'): void
    {
        if (config('session.driver') !== 'database') {
            return;
        }

        $table = config('session.table', 'sessions');
        $others = DB::table($table)
            ->where('user_id', $userId)
            ->where('id', '!=', $currentSessionId)
            ->pluck('id');

        foreach ($others as $sessionId) {
            Cache::put(self::kickedKey((string) $sessionId), $guard, 7200);
        }

        if ($others->isNotEmpty()) {
            DB::table($table)
                ->where('user_id', $userId)
                ->where('id', '!=', $currentSessionId)
                ->delete();
        }
    }

    public static function pullKickReason(string $sessionId): ?string
    {
        $reason = Cache::pull(self::kickedKey($sessionId));

        return is_string($reason) && $reason !== '' ? $reason : null;
    }

    public static function isCurrent(string $guard, int $actorId, string $sessionId): bool
    {
        $expected = Cache::get(self::activeKey($guard, $actorId));
        if (! is_string($expected) || $expected === '') {
            return true; // no claim yet (legacy sessions)
        }

        return hash_equals($expected, $sessionId);
    }

    public static function activeKey(string $guard, int $actorId): string
    {
        return "single_session:active:{$guard}:{$actorId}";
    }

    public static function kickedKey(string $sessionId): string
    {
        return "single_session:kicked:{$sessionId}";
    }

    public static function messageForGuard(string $guard): string
    {
        return match ($guard) {
            'admin' => 'You were signed out because this account logged in on another device.',
            'superadmin' => 'You were signed out because this account logged in on another device.',
            default => 'You were signed out because this account logged in on another device.',
        };
    }
}
