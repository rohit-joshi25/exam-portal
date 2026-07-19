<?php

use App\Http\Controllers\Api\SchoolController;
use App\Http\Controllers\Api\SchoolProfileController;
use App\Http\Controllers\Api\SchoolSettingController;
use App\Http\Controllers\Api\StaffRequestController;
use App\Http\Controllers\HealthController;
use App\Http\Middleware\AuthenticateJwt;
use Illuminate\Support\Facades\Route;

Route::get('/health', HealthController::class);

Route::prefix('api/v1')
    ->middleware('internal.service')
    ->group(function () {
        Route::get('/schools/{school}/is-active', function (\App\Models\School $school) {
            return response()->json([
                'success' => true,
                'school_id' => $school->id,
                'is_active' => $school->status === 'active' && (bool) $school->is_active,
                'status' => $school->status,
                'name' => $school->name,
                'code' => $school->code,
                'logo' => $school->logo,
                'city' => $school->city,
                'state' => $school->state,
                'address' => $school->address,
                'email' => $school->email,
                'contact_number' => $school->contact_number,
            ]);
        })->whereNumber('school');

        // Internal profile (no JWT) — used by monolith local sync when only school_id is known.
        Route::get('/schools/{school}/profile', function (\App\Models\School $school) {
            return response()->json([
                'success' => true,
                'school' => $school->only([
                    'id', 'name', 'code', 'status', 'is_active', 'logo',
                    'city', 'state', 'address', 'email', 'contact_number',
                ]),
            ]);
        })->whereNumber('school');

        // Service-to-service catalog (internal key only). Avoids school JWT mismatch with identity.
        Route::get('/internal/schools/analytics', [SchoolController::class, 'analytics']);
        Route::get('/internal/schools', [SchoolController::class, 'index']);

        Route::middleware(AuthenticateJwt::class.':admin')->group(function () {
            Route::get('/schools/me', [SchoolProfileController::class, 'show']);
            Route::put('/schools/me', [SchoolProfileController::class, 'update']);
            Route::get('/staff-requests', [StaffRequestController::class, 'index']);
            Route::post('/staff-requests', [StaffRequestController::class, 'store']);
            Route::get('/staff-requests/{staffRequest}', [StaffRequestController::class, 'show']);
        });

        Route::middleware(AuthenticateJwt::class.':superadmin')->group(function () {
            Route::get('/schools/analytics', [SchoolController::class, 'analytics']);
            Route::get('/schools', [SchoolController::class, 'index']);
            Route::post('/schools', [SchoolController::class, 'store']);
            Route::get('/schools/{school}', [SchoolController::class, 'show'])->whereNumber('school');
            Route::put('/schools/{school}', [SchoolController::class, 'update'])->whereNumber('school');
            Route::post('/schools/{school}/toggle-suspension', [SchoolController::class, 'toggleSuspension'])->whereNumber('school');
            Route::get('/schools/{school}/settings/admin-sidebar-permissions', [SchoolSettingController::class, 'showAdminSidebarPermissions'])->whereNumber('school');
            Route::put('/schools/{school}/settings/admin-sidebar-permissions', [SchoolSettingController::class, 'updateAdminSidebarPermissions'])->whereNumber('school');
            Route::get('/superadmin/staff-requests', [StaffRequestController::class, 'superAdminIndex']);
            Route::get('/superadmin/staff-requests/{staffRequest}', [StaffRequestController::class, 'show']);
            Route::post('/superadmin/staff-requests/{staffRequest}/approve', [StaffRequestController::class, 'approve']);
            Route::post('/superadmin/staff-requests/{staffRequest}/reject', [StaffRequestController::class, 'reject']);
        });
    });
