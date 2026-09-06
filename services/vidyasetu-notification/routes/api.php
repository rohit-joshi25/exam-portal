<?php

use App\Http\Controllers\Api\EventController;
use App\Http\Controllers\Api\InboundEmailController;
use App\Http\Controllers\Api\InboundSmsController;
use App\Http\Controllers\Api\StudentNotificationController;
use App\Http\Controllers\HealthController;
use App\Http\Middleware\AuthenticateJwt;
use Illuminate\Support\Facades\Route;

Route::get('/health', HealthController::class);

Route::prefix('api/v1')
    ->middleware('internal.service')
    ->group(function () {
        // Domain services → notification fan-out (registration, school, exam, …)
        Route::post('/events', [EventController::class, 'store'])
            ->middleware('throttle:notification-events');

        Route::post('/notifications/email', [InboundEmailController::class, 'store'])
            ->middleware('throttle:notification-mail');

        Route::post('/notifications/sms', [InboundSmsController::class, 'store'])
            ->middleware('throttle:notification-sms');

        // In-app inbox (JWT; still behind internal key like other micros)
        Route::middleware(AuthenticateJwt::class.':student')->group(function () {
            Route::get('/student/notifications', [StudentNotificationController::class, 'index'])
                ->middleware('throttle:notification-read');
            Route::get('/student/notifications/unread-count', [StudentNotificationController::class, 'unreadCount'])
                ->middleware('throttle:notification-read');
            Route::post('/student/notifications/mark-all-read', [StudentNotificationController::class, 'markAllRead'])
                ->middleware('throttle:notification-write');
            Route::post('/student/notifications/{id}/read', [StudentNotificationController::class, 'markRead'])
                ->middleware('throttle:notification-write');
            Route::post('/student/notifications/{id}/unread', [StudentNotificationController::class, 'markUnread'])
                ->middleware('throttle:notification-write');
            Route::get('/student/notifications/sound-preference', [StudentNotificationController::class, 'soundShow'])
                ->middleware('throttle:notification-read');
            Route::post('/student/notifications/sound-preference', [StudentNotificationController::class, 'soundUpdate'])
                ->middleware('throttle:notification-write');
        });
    });
