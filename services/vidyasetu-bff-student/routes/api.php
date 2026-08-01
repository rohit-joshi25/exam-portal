<?php

use App\Http\Controllers\Api\StudentPortalController;
use App\Http\Controllers\HealthController;
use App\Http\Middleware\AuthenticateJwt;
use Illuminate\Support\Facades\Route;

Route::get('/health', HealthController::class);

Route::prefix('api/v1')
    ->middleware(AuthenticateJwt::class.':student')
    ->group(function () {
        Route::get('/dashboard', [StudentPortalController::class, 'dashboard'])
            ->middleware('throttle:bff-read');
        Route::get('/profile', [StudentPortalController::class, 'profile'])
            ->middleware('throttle:bff-read');
        Route::get('/instructions', [StudentPortalController::class, 'instructions'])
            ->middleware('throttle:bff-read');

        Route::get('/notifications', [StudentPortalController::class, 'notifications'])
            ->middleware('throttle:bff-read');
        Route::get('/notifications/unread-count', [StudentPortalController::class, 'unreadNotificationCount'])
            ->middleware('throttle:bff-read');
        Route::post('/notifications/mark-all-read', [StudentPortalController::class, 'markAllNotificationsRead'])
            ->middleware('throttle:bff-write');

        Route::get('/elearning', [StudentPortalController::class, 'elearning'])
            ->middleware('throttle:bff-read');
        Route::get('/elearning/classes/{class}', [StudentPortalController::class, 'elearningClass'])
            ->middleware('throttle:bff-read');

        Route::get('/results', [StudentPortalController::class, 'results'])
            ->middleware('throttle:bff-read');
        Route::get('/results/{attempt}', [StudentPortalController::class, 'resultShow'])
            ->middleware('throttle:bff-read')
            ->whereNumber('attempt');
        Route::get('/exams/history', [StudentPortalController::class, 'examHistory'])
            ->middleware('throttle:bff-read');

        Route::get('/live-exam/context', [StudentPortalController::class, 'liveExamContext'])
            ->middleware('throttle:bff-read');
    });
