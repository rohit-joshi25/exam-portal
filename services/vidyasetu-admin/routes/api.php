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
            Route::get('/admin/me', [ProfileController::class, 'show']);
            Route::get('/staff', [StaffController::class, 'index']);
            Route::post('/staff', [StaffController::class, 'store']);
            Route::get('/staff/{staff}', [StaffController::class, 'show'])->whereNumber('staff');
            Route::put('/staff/{staff}', [StaffController::class, 'update'])->whereNumber('staff');
            Route::delete('/staff/{staff}', [StaffController::class, 'destroy'])->whereNumber('staff');
            Route::get('/admin-requests/targets', [AdminRequestController::class, 'targets']);
            Route::post('/admin-requests', [AdminRequestController::class, 'store']);
        });

        Route::middleware(AuthenticateJwt::class.':superadmin')->group(function () {
            Route::get('/superadmin/me', [ProfileController::class, 'show']);

            Route::get('/admins', [AdminController::class, 'index']);
            Route::post('/admins', [AdminController::class, 'store']);
            Route::get('/admins/{admin}', [AdminController::class, 'show'])->whereNumber('admin');
            Route::put('/admins/{admin}', [AdminController::class, 'update'])->whereNumber('admin');
            Route::post('/schools/{schoolId}/admins', [AdminController::class, 'storeSchoolAdmin'])->whereNumber('schoolId');
            Route::put('/schools/{schoolId}/admins/{admin}', [AdminController::class, 'updateSchoolAdmin'])
                ->whereNumber(['schoolId', 'admin']);

            Route::get('/admin-requests', [AdminRequestController::class, 'index']);
            Route::post('/admin-requests/{adminRequest}/action', [AdminRequestController::class, 'action'])
                ->whereNumber('adminRequest');

            Route::get('/sub-superadmins', [SubSuperAdminController::class, 'index']);
            Route::post('/sub-superadmins', [SubSuperAdminController::class, 'store']);
            Route::get('/sub-superadmins/{subSuperAdmin}', [SubSuperAdminController::class, 'show'])
                ->whereNumber('subSuperAdmin');
            Route::put('/sub-superadmins/{subSuperAdmin}', [SubSuperAdminController::class, 'update'])
                ->whereNumber('subSuperAdmin');

            Route::get('/schools/{schoolId}/roles-permissions', [RolePermissionController::class, 'show'])
                ->whereNumber('schoolId');
            Route::put('/schools/{schoolId}/roles-permissions', [RolePermissionController::class, 'update'])
                ->whereNumber('schoolId');
        });
    });
