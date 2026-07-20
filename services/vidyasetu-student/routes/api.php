<?php

use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\ElearningController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\ResultsController;
use App\Http\Controllers\HealthController;
use App\Http\Middleware\AuthenticateJwt;
use Illuminate\Support\Facades\Route;

Route::get('/health', HealthController::class);

Route::prefix('api/v1')
    ->middleware('internal.service')
    ->group(function () {
        Route::middleware(AuthenticateJwt::class.':student')->group(function () {
            Route::get('/student/dashboard', DashboardController::class)
                ->middleware('throttle:student-read');
            Route::get('/student/profile', [ProfileController::class, 'show'])
                ->middleware('throttle:student-read');
            Route::get('/student/instructions', [ProfileController::class, 'instructions'])
                ->middleware('throttle:student-read');

            Route::get('/student/notifications', [NotificationController::class, 'index'])
                ->middleware('throttle:student-read');
            Route::get('/student/notifications/unread-count', [NotificationController::class, 'unreadCount'])
                ->middleware('throttle:student-read');
            Route::post('/student/notifications/mark-all-read', [NotificationController::class, 'markAllRead'])
                ->middleware('throttle:student-write');
            Route::post('/student/notifications/{notification}/read', [NotificationController::class, 'markRead'])
                ->middleware('throttle:student-write')
                ->whereNumber('notification');
            Route::post('/student/notifications/{notification}/unread', [NotificationController::class, 'markUnread'])
                ->middleware('throttle:student-write')
                ->whereNumber('notification');
            Route::delete('/student/notifications/{notification}', [NotificationController::class, 'destroy'])
                ->middleware('throttle:student-write')
                ->whereNumber('notification');
            Route::get('/student/notifications/sound-preference', [NotificationController::class, 'soundPreference'])
                ->middleware('throttle:student-read');
            Route::post('/student/notifications/sound-preference', [NotificationController::class, 'updateSoundPreference'])
                ->middleware('throttle:student-write');

            Route::get('/student/elearning', [ElearningController::class, 'index'])
                ->middleware('throttle:student-read');
            Route::get('/student/elearning/classes/{class}', [ElearningController::class, 'classLessons'])
                ->middleware('throttle:student-read');

            Route::get('/student/exams/history', [ResultsController::class, 'history'])
                ->middleware('throttle:student-read');
            Route::get('/student/results', [ResultsController::class, 'index'])
                ->middleware('throttle:student-read');
            Route::get('/student/results/{attempt}', [ResultsController::class, 'show'])
                ->middleware('throttle:student-read')
                ->whereNumber('attempt');
            Route::get('/student/results/{attempt}/marksheet', [ResultsController::class, 'marksheet'])
                ->middleware('throttle:student-read')
                ->whereNumber('attempt');
        });
    });
