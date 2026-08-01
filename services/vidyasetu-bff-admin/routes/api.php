<?php

use App\Http\Controllers\Api\AdminPortalController;
use App\Http\Controllers\HealthController;
use App\Http\Middleware\AuthenticateJwt;
use Illuminate\Support\Facades\Route;

Route::get('/health', HealthController::class);

Route::prefix('api/v1')
    ->middleware(AuthenticateJwt::class.':admin')
    ->group(function () {
        Route::get('/dashboard', [AdminPortalController::class, 'dashboard'])
            ->middleware('throttle:bff-read');

        Route::get('/students', [AdminPortalController::class, 'students'])
            ->middleware('throttle:bff-read');
        Route::get('/students/{id}', [AdminPortalController::class, 'studentShow'])
            ->middleware('throttle:bff-read')
            ->whereNumber('id');
        Route::put('/students/{id}', [AdminPortalController::class, 'studentUpdate'])
            ->middleware('throttle:bff-write')
            ->whereNumber('id');

        Route::get('/exams', [AdminPortalController::class, 'exams'])
            ->middleware('throttle:bff-read');
        Route::get('/questions', [AdminPortalController::class, 'questions'])
            ->middleware('throttle:bff-read');

        Route::get('/reports/exams', [AdminPortalController::class, 'reportsExams'])
            ->middleware('throttle:bff-read');
        Route::get('/reports/exams/{id}', [AdminPortalController::class, 'reportExamDetail'])
            ->middleware('throttle:bff-read')
            ->whereNumber('id');
        Route::get('/reports/exams/{id}/violations', [AdminPortalController::class, 'reportExamViolations'])
            ->middleware('throttle:bff-read')
            ->whereNumber('id');

        Route::get('/exams/{examId}/registrations', [AdminPortalController::class, 'registrations'])
            ->middleware('throttle:bff-read')
            ->whereNumber('examId');

        Route::get('/exams/{examId}/live', [AdminPortalController::class, 'liveMonitor'])
            ->middleware('throttle:bff-read')
            ->whereNumber('examId');
    });
