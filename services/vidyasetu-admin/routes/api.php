<?php

use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\AdminRequestController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\RolePermissionController;
use App\Http\Controllers\Api\StaffController;
use App\Http\Controllers\Api\SubSuperAdminController;
use App\Http\Controllers\HealthController;
use App\Http\Middleware\AuthenticateJwt;
use Illuminate\Support\Facades\Route;

Route::get('/health', HealthController::class);

Route::prefix('api/v1')
    ->middleware('internal.service')
    ->group(function () {
        Route::middleware(AuthenticateJwt::class.':admin')->group(function () {
            Route::get('/admin/me', [ProfileController::class, 'show'])
                ->middleware('throttle:admin-read');

            Route::middleware('admin.role:school_admin')->group(function () {
                Route::get('/staff', [StaffController::class, 'index'])
                    ->middleware('throttle:admin-read');
                Route::post('/staff', [StaffController::class, 'store'])
                    ->middleware('throttle:admin-write');
                Route::get('/staff/{staff}', [StaffController::class, 'show'])
                    ->middleware('throttle:admin-read')
                    ->whereNumber('staff');
                Route::put('/staff/{staff}', [StaffController::class, 'update'])
                    ->middleware('throttle:admin-write')
                    ->whereNumber('staff');
                Route::delete('/staff/{staff}', [StaffController::class, 'destroy'])
                    ->middleware('throttle:admin-write')
                    ->whereNumber('staff');

                Route::get('/admin-requests/targets', [AdminRequestController::class, 'targets'])
                    ->middleware('throttle:admin-read');
                Route::post('/admin-requests', [AdminRequestController::class, 'store'])
                    ->middleware('throttle:admin-write');
            });
        });

        Route::middleware(AuthenticateJwt::class.':superadmin')->group(function () {
            Route::get('/superadmin/me', [ProfileController::class, 'show'])
                ->middleware('throttle:admin-read');

            Route::get('/admins', [AdminController::class, 'index'])
                ->middleware('throttle:admin-read');
            Route::post('/admins', [AdminController::class, 'store'])
                ->middleware('throttle:admin-write');
            Route::get('/admins/{admin}', [AdminController::class, 'show'])
                ->middleware('throttle:admin-read')
                ->whereNumber('admin');
            Route::put('/admins/{admin}', [AdminController::class, 'update'])
                ->middleware('throttle:admin-write')
                ->whereNumber('admin');
            Route::post('/schools/{schoolId}/admins', [AdminController::class, 'storeSchoolAdmin'])
                ->middleware('throttle:admin-write')
                ->whereNumber('schoolId');
            Route::put('/schools/{schoolId}/admins/{admin}', [AdminController::class, 'updateSchoolAdmin'])
                ->middleware('throttle:admin-write')
                ->whereNumber(['schoolId', 'admin']);

            Route::get('/admin-requests', [AdminRequestController::class, 'index'])
                ->middleware('throttle:admin-read');
            Route::post('/admin-requests/{adminRequest}/action', [AdminRequestController::class, 'action'])
                ->middleware('throttle:admin-write')
                ->whereNumber('adminRequest');

            Route::get('/sub-superadmins', [SubSuperAdminController::class, 'index'])
                ->middleware('throttle:admin-read');
            Route::post('/sub-superadmins', [SubSuperAdminController::class, 'store'])
                ->middleware('throttle:admin-write');
            Route::get('/sub-superadmins/{subSuperAdmin}', [SubSuperAdminController::class, 'show'])
                ->middleware('throttle:admin-read')
                ->whereNumber('subSuperAdmin');
            Route::put('/sub-superadmins/{subSuperAdmin}', [SubSuperAdminController::class, 'update'])
                ->middleware('throttle:admin-write')
                ->whereNumber('subSuperAdmin');

            Route::get('/schools/{schoolId}/roles-permissions', [RolePermissionController::class, 'show'])
                ->middleware('throttle:admin-read')
                ->whereNumber('schoolId');
            Route::put('/schools/{schoolId}/roles-permissions', [RolePermissionController::class, 'update'])
                ->middleware('throttle:admin-write')
                ->whereNumber('schoolId');
        });
    });
