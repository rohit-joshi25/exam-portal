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
        $this->assertRegistrationSecurityConfig();

        RateLimiter::for('registration-read', function (Request $request) {
            return Limit::perMinute(120)->by($request->ip());
        });

        RateLimiter::for('registration-write', function (Request $request) {
            return Limit::perMinute(60)->by($request->ip());
        });

        if (config('registration.consul_register')) {
            $this->app->booted(function () {
                defer(fn () => $this->app->make(ConsulRegistrar::class)->register());
            });
        }
    }

    private function assertRegistrationSecurityConfig(): void
    {
        $internalKey = (string) config('registration.internal_service_key', '');
        if ($internalKey === '') {
            throw new RuntimeException('INTERNAL_SERVICE_KEY is required.');
        }

        $algorithm = strtoupper((string) config('registration.jwt_algorithm', 'HS256'));
        if ($algorithm === 'RS256') {
            $publicKey = trim((string) config('registration.jwt_public_key', ''));
            $jwksUrl = trim((string) config('registration.jwt_jwks_url', ''));
            if ($publicKey === '' && $jwksUrl === '') {
                throw new RuntimeException('JWT_PUBLIC_KEY or JWT_JWKS_URL is required for RS256 verification.');
            }

            return;
        }

        $secret = (string) config('registration.jwt_secret', '');
        if ($secret === '') {
            throw new RuntimeException('JWT_SECRET is required for HS256 verification.');
        }
    }
}
