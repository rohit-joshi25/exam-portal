<?php

namespace App\Providers;

use App\Services\ConsulRegistrar;
use App\Support\ThrottleKey;
use RuntimeException;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->assertIdentitySecurityConfig();

        RateLimiter::for('student-login', function (Request $request) {
            return Limit::perMinute(5)->by(
                ThrottleKey::loginIdentifier($request, 'email', 'login:student')
            );
        });

        RateLimiter::for('student-otp-send', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip());
        });

        RateLimiter::for('student-otp-verify', function (Request $request) {
            return Limit::perMinute(10)->by($request->ip());
        });
        RateLimiter::for('token-refresh', function (Request $request) {
            return Limit::perMinute(20)->by($request->ip());
        });
        RateLimiter::for('token-introspect', function (Request $request) {
            return Limit::perMinute(120)->by($request->ip());
        });
        RateLimiter::for('password-hash', function (Request $request) {
            return Limit::perMinute(30)->by($request->ip());
        });

        RateLimiter::for('admin-login', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip());
        });

        RateLimiter::for('admin-otp-send', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip());
        });

        RateLimiter::for('admin-otp-verify', function (Request $request) {
            return Limit::perMinute(10)->by($request->ip());
        });

        RateLimiter::for('superadmin-login', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip());
        });

        RateLimiter::for('superadmin-otp-send', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip());
        });

        RateLimiter::for('superadmin-otp-verify', function (Request $request) {
            return Limit::perMinute(10)->by($request->ip());
        });

        RateLimiter::for('admin-password-change', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip());
        });

        RateLimiter::for('superadmin-password-change', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip());
        });

        RateLimiter::for('student-password-change', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip());
        });

        if (config('identity.consul_register')) {
            $this->app->booted(function () {
                defer(fn () => $this->app->make(ConsulRegistrar::class)->register());
            });
        }
    }

    private function assertIdentitySecurityConfig(): void
    {
        $internalKey = (string) config('identity.internal_service_key', '');
        if ($internalKey === '') {
            throw new RuntimeException('INTERNAL_SERVICE_KEY is required.');
        }

        $algorithm = strtoupper((string) config('identity.jwt_algorithm', 'HS256'));
        if ($algorithm === 'RS256') {
            $privateKey = trim((string) config('identity.jwt_private_key', ''));
            $publicKey = trim((string) config('identity.jwt_public_key', ''));
            if ($privateKey === '' || $publicKey === '') {
                throw new RuntimeException('JWT_PRIVATE_KEY and JWT_PUBLIC_KEY are required for RS256.');
            }

            return;
        }

        $secret = (string) config('identity.jwt_secret', '');
        if ($secret === '') {
            throw new RuntimeException('JWT_SECRET is required for HS256.');
        }
    }
}
