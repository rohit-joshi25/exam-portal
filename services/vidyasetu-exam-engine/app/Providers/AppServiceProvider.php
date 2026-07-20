<?php

namespace App\Providers;

use App\Services\ConsulRegistrar;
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
            return Limit::perMinute(120)->by($request->ip());
        });

        RateLimiter::for('exam-write', function (Request $request) {
            return Limit::perMinute(30)->by($request->ip());
        });

        // Spec: ~1 heartbeat / 10s per attempt (not per IP).
        RateLimiter::for('exam-heartbeat', function (Request $request) {
            $exam = $request->route('exam');
            $examId = is_object($exam) ? (string) $exam->id : (string) ($exam ?? '0');
            $user = $request->attributes->get('auth_user');
            $key = $user ? 'hb:'.$user->id.':'.$examId : 'hb:ip:'.$request->ip();

            return Limit::perSeconds(10, 1)->by($key);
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
