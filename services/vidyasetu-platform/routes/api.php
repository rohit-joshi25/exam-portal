<?php

use App\Http\Controllers\Api\PlatformStatusController;
use App\Http\Controllers\HealthController;
use App\Http\Middleware\AuthenticateJwt;
use Illuminate\Support\Facades\Route;

Route::get('/health', HealthController::class);

Route::prefix('api/v1')
    ->middleware('internal.service')
    ->group(function () {
        Route::middleware(AuthenticateJwt::class.':superadmin')->group(function () {
            Route::get('/platform/status', [PlatformStatusController::class, 'status'])
                ->middleware('throttle:platform-read');
            Route::get('/platform/services', [PlatformStatusController::class, 'services'])
                ->middleware('throttle:platform-read');
        });
    });
