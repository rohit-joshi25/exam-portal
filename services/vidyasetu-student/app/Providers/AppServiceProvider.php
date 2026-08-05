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
        $this->assertStudentSecurityConfig();

        RateLimiter::for('student-read', function (Request $request) {
            return Limit::perMinute(120)->by($request->ip());
        });

        RateLimiter::for('student-write', function (Request $request) {
            return Limit::perMinute(60)->by($request->ip());
        });

        if (config('student.consul_register')) {
            $this->app->booted(function () {
                defer(fn () => $this->app->make(ConsulRegistrar::class)->register());
            });
        }
    }

    private function assertStudentSecurityConfig(): void
    {
        if ($this->app->environment('testing') || $this->app->runningInConsole()) {
            return;
        }

        $internalKey = (string) config('student.internal_service_key', '');
        if ($internalKey === '') {
            throw new RuntimeException('INTERNAL_SERVICE_KEY is required.');
        }

        $algorithm = strtoupper((string) config('student.jwt_algorithm', 'HS256'));
        if ($algorithm === 'RS256') {
            $publicKey = trim((string) config('student.jwt_public_key', ''));
            $jwksUrl = trim((string) config('student.jwt_jwks_url', ''));
            if ($publicKey === '' && $jwksUrl === '') {
                throw new RuntimeException('JWT_PUBLIC_KEY or JWT_JWKS_URL is required for RS256 verification.');
            }

            return;
        }

        $secret = (string) config('student.jwt_secret', '');
        if ($secret === '') {
            throw new RuntimeException('JWT_SECRET is required for HS256 verification.');
        }
    }
}
