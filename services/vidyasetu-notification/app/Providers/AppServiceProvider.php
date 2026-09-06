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
        $this->assertSecurityConfig();

        RateLimiter::for('notification-read', function (Request $request) {
            $user = $request->attributes->get('auth_user');
            $key = is_object($user) && isset($user->id)
                ? 'u:'.($request->attributes->get('auth_actor') ?? 'x').':'.$user->id
                : $request->ip();

            return Limit::perMinute(120)->by($key);
        });

        RateLimiter::for('notification-write', function (Request $request) {
            $user = $request->attributes->get('auth_user');
            $key = is_object($user) && isset($user->id)
                ? 'u:'.($request->attributes->get('auth_actor') ?? 'x').':'.$user->id
                : $request->ip();

            return Limit::perMinute(30)->by($key);
        });

        RateLimiter::for('notification-events', function (Request $request) {
            return Limit::perMinute(120)->by($request->ip());
        });

        RateLimiter::for('notification-mail', function (Request $request) {
            $to = (string) $request->input('to', '');

            return Limit::perMinute(60)->by($to !== '' ? 'mail:'.$to : $request->ip());
        });

        RateLimiter::for('notification-sms', function (Request $request) {
            $to = (string) $request->input('to', '');

            return Limit::perMinute(30)->by($to !== '' ? 'sms:'.$to : $request->ip());
        });

        if (config('notification.consul_register')) {
            $this->app->booted(function () {
                defer(fn () => $this->app->make(ConsulRegistrar::class)->register());
            });
        }
    }

    private function assertSecurityConfig(): void
    {
        if ($this->app->environment('testing') || $this->app->runningInConsole()) {
            return;
        }

        $internalKey = (string) config('notification.internal_service_key', '');
        if ($internalKey === '') {
            throw new RuntimeException('INTERNAL_SERVICE_KEY is required.');
        }

        $algorithm = strtoupper((string) config('notification.jwt_algorithm', 'HS256'));
        if ($algorithm === 'RS256') {
            $publicKey = trim((string) config('notification.jwt_public_key', ''));
            $jwksUrl = trim((string) config('notification.jwt_jwks_url', ''));
            if ($publicKey === '' && $jwksUrl === '') {
                throw new RuntimeException('JWT_PUBLIC_KEY or JWT_JWKS_URL is required for RS256 verification.');
            }

            return;
        }

        $secret = (string) config('notification.jwt_secret', '');
        if ($secret === '') {
            throw new RuntimeException('JWT_SECRET is required for HS256 verification.');
        }
    }
}
