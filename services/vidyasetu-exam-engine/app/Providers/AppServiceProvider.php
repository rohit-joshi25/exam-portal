<?php

namespace App\Providers;

use App\Services\ConsulRegistrar;
use App\Support\ThrottleKey;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use RuntimeException;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->assertExamSecurityConfig();

        RateLimiter::for('exam-read', function (Request $request) {
            return Limit::perMinute(120)->by(ThrottleKey::authenticatedUserOrIp($request, 'exam-read'));
        });

        RateLimiter::for('exam-write', function (Request $request) {
            return Limit::perMinute(30)->by(ThrottleKey::authenticatedUserOrIp($request, 'exam-write'));
        });

        // Spec: ~1 heartbeat / 10s per attempt (not per IP).
        // Limit::perSeconds() does not exist in Laravel — use 6/min ≈ 1 per 10s.
        RateLimiter::for('exam-heartbeat', function (Request $request) {
            $exam = $request->route('exam');
            $examId = is_object($exam) ? (string) $exam->id : (string) ($exam ?? '0');
            $user = $request->attributes->get('auth_user');
            $key = $user
                ? 'hb:user:'.$user->id.':'.$examId
                : 'hb:ip:'.$request->ip().':'.$examId;

            return Limit::perMinute(6)->by($key);
        });

        if (config('exam.consul_register')) {
            $this->app->booted(function () {
                defer(fn () => $this->app->make(ConsulRegistrar::class)->register());
            });
        }
    }

    private function assertExamSecurityConfig(): void
    {
        $internalKey = (string) config('exam.internal_service_key', '');
        if ($internalKey === '') {
            throw new RuntimeException('INTERNAL_SERVICE_KEY is required.');
        }

        $algorithm = strtoupper((string) config('exam.jwt_algorithm', 'HS256'));
        if ($algorithm === 'RS256') {
            $publicKey = trim((string) config('exam.jwt_public_key', ''));
            $jwksUrl = trim((string) config('exam.jwt_jwks_url', ''));
            if ($publicKey === '' && $jwksUrl === '') {
                throw new RuntimeException('JWT_PUBLIC_KEY or JWT_JWKS_URL is required for RS256 verification.');
            }

            return;
        }

        $secret = (string) config('exam.jwt_secret', '');
        if ($secret === '') {
            throw new RuntimeException('JWT_SECRET is required for HS256 verification.');
        }
    }
}
