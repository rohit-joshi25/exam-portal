<?php

use App\Http\Controllers\Api\StudentAuthController;
use App\Http\Controllers\HealthController;
use App\Http\Middleware\AuthenticateJwt;
use Illuminate\Support\Facades\Route;

Route::get('/health', HealthController::class);

Route::prefix('api/v1')
    ->middleware('internal.service')
    ->group(function () {
    Route::post('/student/login', [StudentAuthController::class, 'login'])
        ->middleware('throttle:student-login');

    Route::post('/student/otp/send', [StudentAuthController::class, 'sendOtp'])
        ->middleware('throttle:student-otp-send');

    Route::post('/student/otp/verify', [StudentAuthController::class, 'verifyOtp'])
        ->middleware('throttle:student-otp-verify');

    Route::middleware(AuthenticateJwt::class)->group(function () {
        Route::get('/student/me', [StudentAuthController::class, 'me']);
        Route::post('/student/logout', [StudentAuthController::class, 'logout']);
    });
});
