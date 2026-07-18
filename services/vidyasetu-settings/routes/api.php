<?php

use App\Http\Controllers\Api\PlatformSettingsController;
use App\Http\Controllers\Api\SchoolSettingsController;
use App\Http\Controllers\HealthController;
use App\Http\Middleware\AuthenticateJwt;
use Illuminate\Support\Facades\Route;

Route::get('/health', HealthController::class);

Route::prefix('api/v1')
    ->middleware('internal.service')
    ->group(function () {
        // Internal / any authenticated service reads
        Route::get('/settings/keys/{key}', [PlatformSettingsController::class, 'show'])
            ->middleware('throttle:settings-read');

        Route::middleware(AuthenticateJwt::class.':admin,superadmin')->group(function () {
            Route::get('/sidebar/meta', [PlatformSettingsController::class, 'sidebarMeta'])
                ->middleware('throttle:settings-read');

            Route::get('/schools/{school}/exam-rules', [SchoolSettingsController::class, 'showExamRules'])
                ->whereNumber('school')
                ->middleware('throttle:settings-read');
            Route::put('/schools/{school}/exam-rules', [SchoolSettingsController::class, 'updateExamRules'])
                ->whereNumber('school')
                ->middleware('throttle:settings-write');
            Route::get('/schools/{school}/notification-settings', [SchoolSettingsController::class, 'showNotificationSettings'])
                ->whereNumber('school')
                ->middleware('throttle:settings-read');
            Route::put('/schools/{school}/notification-settings', [SchoolSettingsController::class, 'updateNotificationSettings'])
                ->whereNumber('school')
                ->middleware('throttle:settings-write');
            Route::get('/schools/{school}/settings/{key}', [SchoolSettingsController::class, 'showKey'])
                ->whereNumber('school')
                ->middleware('throttle:settings-read');
            Route::put('/schools/{school}/settings/{key}', [SchoolSettingsController::class, 'updateKey'])
                ->whereNumber('school')
                ->middleware('throttle:settings-write');
        });

        Route::middleware(AuthenticateJwt::class.':superadmin')->group(function () {
            Route::get('/settings', [PlatformSettingsController::class, 'index'])
                ->middleware('throttle:settings-read');
            Route::put('/settings/system', [PlatformSettingsController::class, 'updateSystem'])
                ->middleware('throttle:settings-write');

            Route::get('/settings/default-exam-rules', [PlatformSettingsController::class, 'showDefaultExamRules'])
                ->middleware('throttle:settings-read');
            Route::put('/settings/default-exam-rules', [PlatformSettingsController::class, 'updateDefaultExamRules'])
                ->middleware('throttle:settings-write');

            Route::get('/settings/welcome-portal-links', [PlatformSettingsController::class, 'showWelcomePortal'])
                ->middleware('throttle:settings-read');
            Route::put('/settings/welcome-portal-links', [PlatformSettingsController::class, 'updateWelcomePortal'])
                ->middleware('throttle:settings-write');

            Route::get('/settings/{bucket}', [PlatformSettingsController::class, 'showKeyed'])
                ->whereIn('bucket', ['proctoring', 'camera-rules', 'anti-cheat', 'notification-templates'])
                ->middleware('throttle:settings-read');
            Route::put('/settings/{bucket}', [PlatformSettingsController::class, 'updateKeyed'])
                ->whereIn('bucket', ['proctoring', 'camera-rules', 'anti-cheat', 'notification-templates'])
                ->middleware('throttle:settings-write');
        });
    });
