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
        Route::post('/notifications/{notification}/read', [StudentPortalController::class, 'markNotificationRead'])
            ->middleware('throttle:bff-write')
            ->whereNumber('notification');
        Route::post('/notifications/{notification}/unread', [StudentPortalController::class, 'markNotificationUnread'])
            ->middleware('throttle:bff-write')
            ->whereNumber('notification');
        Route::delete('/notifications/{notification}', [StudentPortalController::class, 'destroyNotification'])
            ->middleware('throttle:bff-write')
            ->whereNumber('notification');
        Route::get('/notifications/sound-preference', [StudentPortalController::class, 'soundPreference'])
            ->middleware('throttle:bff-read');
        Route::post('/notifications/sound-preference', [StudentPortalController::class, 'updateSoundPreference'])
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
        Route::get('/results/{attempt}/marksheet', [StudentPortalController::class, 'marksheet'])
            ->middleware('throttle:bff-read')
            ->whereNumber('attempt');
        Route::get('/exams/history', [StudentPortalController::class, 'examHistory'])
            ->middleware('throttle:bff-read');

        Route::get('/exams', [StudentPortalController::class, 'exams'])
            ->middleware('throttle:bff-read');
        Route::get('/exams/mock', [StudentPortalController::class, 'examsMock'])
            ->middleware('throttle:bff-read');
        Route::post('/exams/{exam}/start', [StudentPortalController::class, 'examStart'])
            ->middleware('throttle:bff-write')
            ->whereNumber('exam');
        Route::post('/exams/{exam}/heartbeat', [StudentPortalController::class, 'examHeartbeat'])
            ->middleware('throttle:bff-write')
            ->whereNumber('exam');
        Route::post('/exams/{exam}/answers', [StudentPortalController::class, 'examSaveAnswers'])
            ->middleware('throttle:bff-write')
            ->whereNumber('exam');
        Route::post('/exams/{exam}/submit', [StudentPortalController::class, 'examSubmit'])
            ->middleware('throttle:bff-write')
            ->whereNumber('exam');

        Route::post('/exams/{exam}/violations', [StudentPortalController::class, 'logViolation'])
            ->middleware('throttle:bff-write')
            ->whereNumber('exam');
        Route::get('/attempts/{attempt}/livekit-token', [StudentPortalController::class, 'livekitToken'])
            ->middleware('throttle:bff-read')
            ->whereNumber('attempt');
        Route::get('/attempts/{attempt}/signals/poll', [StudentPortalController::class, 'pollSignals'])
            ->middleware('throttle:bff-read')
            ->whereNumber('attempt');
        Route::post('/attempts/{attempt}/streams/signal', [StudentPortalController::class, 'streamSignal'])
            ->middleware('throttle:bff-write')
            ->whereNumber('attempt');

        Route::get('/live-exam/context', [StudentPortalController::class, 'liveExamContext'])
            ->middleware('throttle:bff-read');
    });
