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
        $this->assertBffSecurityConfig();

        RateLimiter::for('bff-read', function (Request $request) {
            return Limit::perMinute(180)->by($request->ip());
        });
        RateLimiter::for('bff-write', function (Request $request) {
            return Limit::perMinute(60)->by($request->ip());
        });

        if (config('bff.consul_register')) {
            $this->app->booted(function () {
                defer(fn () => $this->app->make(ConsulRegistrar::class)->register());
            });
        }
    }

    private function assertBffSecurityConfig(): void
    {
        $internalKey = (string) config('bff.internal_service_key', '');
        if ($internalKey === '') {
            throw new RuntimeException('INTERNAL_SERVICE_KEY is required.');
        }

        $algorithm = strtoupper((string) config('bff.jwt_algorithm', 'HS256'));
        if ($algorithm === 'RS256') {
            $publicKey = trim((string) config('bff.jwt_public_key', ''));
            $jwksUrl = trim((string) config('bff.jwt_jwks_url', ''));
            if ($publicKey === '' && $jwksUrl === '') {
                throw new RuntimeException('JWT_PUBLIC_KEY or JWT_JWKS_URL is required for RS256 verification.');
            }

            return;
        }

        $secret = (string) config('bff.jwt_secret', '');
        if ($secret === '') {
            throw new RuntimeException('JWT_SECRET is required for HS256 verification.');
        }
    }
}
