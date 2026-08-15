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
        $this->assertMediaSecurityConfig();

        RateLimiter::for('media-read', function (Request $request) {
            return Limit::perMinute(120)->by($request->ip());
        });

        RateLimiter::for('media-write', function (Request $request) {
            return Limit::perMinute(60)->by($request->ip());
        });

        if (config('media.consul_register')) {
            $this->app->booted(function () {
                defer(fn () => $this->app->make(ConsulRegistrar::class)->register());
            });
        }
    }

    private function assertMediaSecurityConfig(): void
    {
        // Request middleware returns 403/503 when the internal key is missing.
        // Skip boot throws when config is incomplete so composer package:discover works
        // without a .env (Laravel would otherwise default APP_ENV=production).
        $internalKey = (string) config('media.internal_service_key', '');
        if ($internalKey === '') {
            return;
        }

        $algorithm = strtoupper((string) config('media.jwt_algorithm', 'HS256'));
        if ($algorithm === 'RS256') {
            $publicKey = trim((string) config('media.jwt_public_key', ''));
            $jwksUrl = trim((string) config('media.jwt_jwks_url', ''));
            if ($publicKey === '' && $jwksUrl === '' && $this->app->environment('production')) {
                throw new RuntimeException('JWT_PUBLIC_KEY or JWT_JWKS_URL is required for RS256 verification.');
            }

            return;
        }

        $secret = (string) config('media.jwt_secret', '');
        if ($secret === '' && $this->app->environment('production')) {
            throw new RuntimeException('JWT_SECRET is required for HS256 verification.');
        }
    }
}
