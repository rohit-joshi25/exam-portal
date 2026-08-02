<?php

use App\Http\Controllers\Api\DispatchController;
use App\Http\Controllers\Api\InboxController;
use App\Http\Controllers\HealthController;
use App\Http\Middleware\AuthenticateJwt;
use Illuminate\Support\Facades\Route;

Route::get('/health', HealthController::class);

Route::prefix('api/v1')
    ->middleware('internal.service')
    ->group(function () {
        // Domain services / BFFs write here (internal key only)
        Route::post('/notifications', [DispatchController::class, 'createInApp'])
            ->middleware('throttle:notification-write');
        Route::post('/notifications/email', [DispatchController::class, 'email'])
            ->middleware('throttle:notification-email');
        Route::post('/notifications/sms', [DispatchController::class, 'sms'])
            ->middleware('throttle:notification-write');

        // Actor inboxes (JWT + internal key)
        Route::middleware(AuthenticateJwt::class.':student')->prefix('student')->group(function () {
            Route::get('/notifications', [InboxController::class, 'index'])
                ->middleware('throttle:notification-read');
            Route::get('/notifications/unread-count', [InboxController::class, 'unreadCount'])
                ->middleware('throttle:notification-read');
            Route::post('/notifications/mark-all-read', [InboxController::class, 'markAllRead'])
                ->middleware('throttle:notification-write');
            Route::post('/notifications/{notification}/read', [InboxController::class, 'markRead'])
                ->middleware('throttle:notification-write')
                ->whereNumber('notification');
            Route::post('/notifications/{notification}/unread', [InboxController::class, 'markUnread'])
                ->middleware('throttle:notification-write')
                ->whereNumber('notification');
            Route::delete('/notifications/{notification}', [InboxController::class, 'destroy'])
                ->middleware('throttle:notification-write')
                ->whereNumber('notification');
            Route::get('/notifications/sound-preference', [InboxController::class, 'soundPreference'])
                ->middleware('throttle:notification-read');
            Route::post('/notifications/sound-preference', [InboxController::class, 'updateSoundPreference'])
                ->middleware('throttle:notification-write');
        });

        Route::middleware(AuthenticateJwt::class.':admin')->prefix('admin')->group(function () {
            Route::get('/notifications', [InboxController::class, 'index'])
                ->middleware('throttle:notification-read');
            Route::get('/notifications/unread-count', [InboxController::class, 'unreadCount'])
                ->middleware('throttle:notification-read');
            Route::post('/notifications/mark-all-read', [InboxController::class, 'markAllRead'])
                ->middleware('throttle:notification-write');
            Route::post('/notifications/{notification}/read', [InboxController::class, 'markRead'])
                ->middleware('throttle:notification-write')
                ->whereNumber('notification');
            Route::post('/notifications/{notification}/unread', [InboxController::class, 'markUnread'])
                ->middleware('throttle:notification-write')
                ->whereNumber('notification');
            Route::delete('/notifications/{notification}', [InboxController::class, 'destroy'])
                ->middleware('throttle:notification-write')
                ->whereNumber('notification');
        });

        Route::middleware(AuthenticateJwt::class.':superadmin')->prefix('superadmin')->group(function () {
            Route::get('/notifications', [InboxController::class, 'index'])
                ->middleware('throttle:notification-read');
            Route::get('/notifications/unread-count', [InboxController::class, 'unreadCount'])
                ->middleware('throttle:notification-read');
            Route::post('/notifications/mark-all-read', [InboxController::class, 'markAllRead'])
                ->middleware('throttle:notification-write');
            Route::post('/notifications/{notification}/read', [InboxController::class, 'markRead'])
                ->middleware('throttle:notification-write')
                ->whereNumber('notification');
            Route::post('/notifications/{notification}/unread', [InboxController::class, 'markUnread'])
                ->middleware('throttle:notification-write')
                ->whereNumber('notification');
            Route::delete('/notifications/{notification}', [InboxController::class, 'destroy'])
                ->middleware('throttle:notification-write')
                ->whereNumber('notification');
        });
    });
