<?php

use App\Http\Controllers\Api\AdminAuthController;
use App\Http\Controllers\Api\InternalStudentController;
use App\Http\Controllers\Api\PasswordController;
use App\Http\Controllers\Api\StudentAuthController;
use App\Http\Controllers\Api\SuperAdminAuthController;
use App\Http\Controllers\Api\TokenController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\JwksController;
use App\Http\Middleware\AuthenticateJwt;
use Illuminate\Support\Facades\Route;

Route::get('/health', HealthController::class);
Route::get('/.well-known/jwks.json', JwksController::class);

Route::prefix('api/v1')
    ->middleware('internal.service')
    ->group(function () {
        Route::post('/student/login', [StudentAuthController::class, 'login'])
            ->middleware('throttle:student-login');
        Route::post('/student/otp/send', [StudentAuthController::class, 'sendOtp'])
            ->middleware('throttle:student-otp-send');
        Route::post('/student/otp/verify', [StudentAuthController::class, 'verifyOtp'])
            ->middleware('throttle:student-otp-verify');
        Route::post('/token/refresh', [TokenController::class, 'refresh'])
            ->middleware('throttle:token-refresh');
        Route::post('/token/introspect', [TokenController::class, 'introspect'])
            ->middleware('throttle:token-introspect');
        Route::post('/password/hash', [PasswordController::class, 'hash'])
            ->middleware('throttle:password-hash');

        // Service-to-service (registration-service): internal key only, no user JWT
        Route::post('/internal/students/ensure', [InternalStudentController::class, 'ensure'])
            ->middleware('throttle:admin-password-change');
        Route::post('/internal/students/token', [InternalStudentController::class, 'issueToken'])
            ->middleware('throttle:token-refresh');

        Route::middleware(AuthenticateJwt::class.':student')->group(function () {
            Route::get('/student/me', [StudentAuthController::class, 'me']);
            Route::post('/student/password/force-change', [StudentAuthController::class, 'forcePasswordChange']);
            Route::post('/student/password/change/send', [StudentAuthController::class, 'sendPasswordChange'])
                ->middleware('throttle:student-password-change');
            Route::post('/student/password/change/resend', [StudentAuthController::class, 'resendPasswordChange'])
                ->middleware('throttle:student-password-change');
            Route::post('/student/password/change/verify', [StudentAuthController::class, 'verifyPasswordChange'])
                ->middleware('throttle:student-password-change');
            Route::post('/student/logout', [StudentAuthController::class, 'logout']);
        });

        Route::post('/admin/login', [AdminAuthController::class, 'login'])
            ->middleware('throttle:admin-login');
        Route::post('/admin/otp/send', [AdminAuthController::class, 'sendOtp'])
            ->middleware('throttle:admin-otp-send');
        Route::post('/admin/otp/verify', [AdminAuthController::class, 'verifyOtp'])
            ->middleware('throttle:admin-otp-verify');
        Route::post('/admin/otp/mobile/send', [AdminAuthController::class, 'sendMobileOtp'])
            ->middleware('throttle:admin-otp-send');
        Route::post('/admin/otp/mobile/verify', [AdminAuthController::class, 'verifyMobileOtp'])
            ->middleware('throttle:admin-otp-verify');

        Route::middleware(AuthenticateJwt::class.':admin')->group(function () {
            Route::get('/admin/me', [AdminAuthController::class, 'me']);
            Route::post('/admin/students', [AdminAuthController::class, 'createStudent'])
                ->middleware('throttle:admin-password-change');
            Route::post('/admin/staff', [AdminAuthController::class, 'createStaff'])
                ->middleware('throttle:admin-password-change');
            Route::post('/admin/students/bulk', [AdminAuthController::class, 'bulkCreateStudents'])
                ->middleware('throttle:admin-password-change');
            Route::post('/admin/students/{student}/password/reset', [AdminAuthController::class, 'resetStudentPassword'])
                ->middleware('throttle:admin-password-change');
            Route::post('/admin/password/change/send', [AdminAuthController::class, 'sendPasswordChange'])
                ->middleware('throttle:admin-password-change');
            Route::post('/admin/password/change/resend', [AdminAuthController::class, 'resendPasswordChange'])
                ->middleware('throttle:admin-password-change');
            Route::post('/admin/password/change/verify', [AdminAuthController::class, 'verifyPasswordChange'])
                ->middleware('throttle:admin-password-change');
            Route::post('/admin/logout', [AdminAuthController::class, 'logout']);
        });

        Route::post('/superadmin/login', [SuperAdminAuthController::class, 'login'])
            ->middleware('throttle:superadmin-login');
        Route::post('/superadmin/otp/send', [SuperAdminAuthController::class, 'sendOtp'])
            ->middleware('throttle:superadmin-otp-send');
        Route::post('/superadmin/otp/verify', [SuperAdminAuthController::class, 'verifyOtp'])
            ->middleware('throttle:superadmin-otp-verify');
        Route::post('/superadmin/otp/mobile/send', [SuperAdminAuthController::class, 'sendMobileOtp'])
            ->middleware('throttle:superadmin-otp-send');
        Route::post('/superadmin/otp/mobile/verify', [SuperAdminAuthController::class, 'verifyMobileOtp'])
            ->middleware('throttle:superadmin-otp-verify');

        Route::middleware(AuthenticateJwt::class.':superadmin')->group(function () {
            Route::get('/superadmin/me', [SuperAdminAuthController::class, 'me']);
            Route::post('/superadmin/admins', [SuperAdminAuthController::class, 'createAdmin'])
                ->middleware('throttle:superadmin-password-change');
            Route::post('/superadmin/sub-superadmins', [SuperAdminAuthController::class, 'createSubSuperAdmin'])
                ->middleware('throttle:superadmin-password-change');
            Route::post('/superadmin/admins/{admin}/password/reset', [SuperAdminAuthController::class, 'resetAdminPassword'])
                ->middleware('throttle:superadmin-password-change');
            Route::post('/superadmin/sub-superadmins/{subSuperAdmin}/password/reset', [SuperAdminAuthController::class, 'resetSubSuperAdminPassword'])
                ->middleware('throttle:superadmin-password-change');
            Route::post('/superadmin/password/change/send', [SuperAdminAuthController::class, 'sendPasswordChange'])
                ->middleware('throttle:superadmin-password-change');
            Route::post('/superadmin/password/change/resend', [SuperAdminAuthController::class, 'resendPasswordChange'])
                ->middleware('throttle:superadmin-password-change');
            Route::post('/superadmin/password/change/verify', [SuperAdminAuthController::class, 'verifyPasswordChange'])
                ->middleware('throttle:superadmin-password-change');
            Route::post('/superadmin/logout', [SuperAdminAuthController::class, 'logout']);
        });
    });
