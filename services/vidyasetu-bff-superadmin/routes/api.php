<?php

use App\Http\Controllers\Api\SuperAdminPortalController;
use App\Http\Controllers\HealthController;
use App\Http\Middleware\AuthenticateJwt;
use Illuminate\Support\Facades\Route;

Route::get('/health', HealthController::class);

Route::prefix('api/v1')
    ->middleware(AuthenticateJwt::class.':superadmin')
    ->group(function () {
        Route::get('/dashboard', [SuperAdminPortalController::class, 'dashboard'])
            ->middleware('throttle:bff-read');

        Route::get('/schools', [SuperAdminPortalController::class, 'schools'])
            ->middleware('throttle:bff-read');
        Route::get('/schools/{id}', [SuperAdminPortalController::class, 'schoolShow'])
            ->middleware('throttle:bff-read')
            ->whereNumber('id');

        Route::get('/admins', [SuperAdminPortalController::class, 'admins'])
            ->middleware('throttle:bff-read');

        Route::get('/settings', [SuperAdminPortalController::class, 'settings'])
            ->middleware('throttle:bff-read');

        Route::get('/reports/exams', [SuperAdminPortalController::class, 'reportsExams'])
            ->middleware('throttle:bff-read');
        Route::get('/reports/schools', [SuperAdminPortalController::class, 'reportsSchools'])
            ->middleware('throttle:bff-read');

        Route::get('/security-logs', [SuperAdminPortalController::class, 'securityLogs'])
            ->middleware('throttle:bff-read');

        Route::get('/platform/status', [SuperAdminPortalController::class, 'platformStatus'])
            ->middleware('throttle:bff-read');
    });
