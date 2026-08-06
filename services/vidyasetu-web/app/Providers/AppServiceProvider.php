<?php

namespace App\Providers;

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
        RateLimiter::for('web-login', function (Request $request) {
            return Limit::perMinute(10)->by($request->ip().'|login|'.$request->path());
        });

        RateLimiter::for('web-otp', function (Request $request) {
            $identity = (string) ($request->input('email')
                ?? $request->input('phone')
                ?? $request->input('mobile')
                ?? '');

            return Limit::perMinute(5)->by($request->ip().'|otp|'.$identity);
        });
    }
}
