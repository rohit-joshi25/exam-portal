<?php

use App\Http\Controllers\Api\AdminExamController;
use App\Http\Controllers\Api\StudentExamController;
use App\Http\Controllers\HealthController;
use App\Http\Middleware\AuthenticateJwt;
use Illuminate\Support\Facades\Route;

Route::get('/health', HealthController::class);

Route::prefix('api/v1')
    ->middleware('internal.service')
    ->group(function () {
        Route::middleware(AuthenticateJwt::class.':admin')->group(function () {
            Route::get('/exams', [AdminExamController::class, 'index']);
            Route::get('/exams/{exam}', [AdminExamController::class, 'show'])->whereNumber('exam');
        });

        Route::middleware(AuthenticateJwt::class.':student')->group(function () {
            Route::get('/student/exams', [StudentExamController::class, 'index']);
            Route::get('/student/exams/mock', [StudentExamController::class, 'mock']);
        });
    });
