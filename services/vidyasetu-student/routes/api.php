<?php

use App\Http\Controllers\Api\AdminElearningController;
use App\Http\Controllers\Api\AdminStudentController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\ElearningController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\ResultsController;
use App\Http\Controllers\Api\SuperAdminStudentController;
use App\Http\Controllers\HealthController;
use App\Http\Middleware\AuthenticateJwt;
use Illuminate\Support\Facades\Route;

Route::get('/health', HealthController::class);

Route::prefix('api/v1')
    ->middleware('internal.service')
    ->group(function () {
        Route::middleware(AuthenticateJwt::class.':admin')->group(function () {
            Route::get('/admin/students', [AdminStudentController::class, 'index'])
                ->middleware('throttle:student-read');
            Route::post('/admin/students', [AdminStudentController::class, 'store'])
                ->middleware('throttle:student-write');
            Route::get('/admin/students/next-admission-number', [AdminStudentController::class, 'nextAdmissionNumber'])
                ->middleware('throttle:student-read');
            Route::post('/admin/students/bulk-import', [AdminStudentController::class, 'bulkImport'])
                ->middleware('throttle:student-write');
            Route::post('/admin/students/bulk-profiles', [AdminStudentController::class, 'bulkApplyProfiles'])
                ->middleware('throttle:student-write');
            Route::post('/admin/students/batch-grade', [AdminStudentController::class, 'batchUpdateGrade'])
                ->middleware('throttle:student-write');
            Route::get('/admin/students/{id}', [AdminStudentController::class, 'show'])
                ->middleware('throttle:student-read')
                ->whereNumber('id');
            Route::put('/admin/students/{id}', [AdminStudentController::class, 'update'])
                ->middleware('throttle:student-write')
                ->whereNumber('id');
            Route::delete('/admin/students/{id}', [AdminStudentController::class, 'destroy'])
                ->middleware('throttle:student-write')
                ->whereNumber('id');
            Route::post('/admin/students/{id}/profile', [AdminStudentController::class, 'applyProfile'])
                ->middleware('throttle:student-write')
                ->whereNumber('id');
            Route::post('/admin/students/{id}/password/reset', [AdminStudentController::class, 'resetPassword'])
                ->middleware('throttle:student-write')
                ->whereNumber('id');

            Route::get('/admin/elearning', [AdminElearningController::class, 'index'])
                ->middleware('throttle:student-read');
            Route::post('/admin/elearning', [AdminElearningController::class, 'store'])
                ->middleware('throttle:student-write');
            Route::get('/admin/elearning/{id}', [AdminElearningController::class, 'show'])
                ->middleware('throttle:student-read')
                ->whereNumber('id');
            Route::put('/admin/elearning/{id}', [AdminElearningController::class, 'update'])
                ->middleware('throttle:student-write')
                ->whereNumber('id');
            Route::delete('/admin/elearning/{id}', [AdminElearningController::class, 'destroy'])
                ->middleware('throttle:student-write')
                ->whereNumber('id');
            Route::get('/admin/elearning/{id}/download-url', [AdminElearningController::class, 'downloadUrl'])
                ->middleware('throttle:student-read')
                ->whereNumber('id');
        });

        Route::middleware(AuthenticateJwt::class.':superadmin')->group(function () {
            Route::get('/superadmin/students', [SuperAdminStudentController::class, 'index'])
                ->middleware('throttle:student-read');
            Route::post('/superadmin/students/bulk-action', [SuperAdminStudentController::class, 'bulkAction'])
                ->middleware('throttle:student-write');
            Route::get('/superadmin/students/{id}', [SuperAdminStudentController::class, 'show'])
                ->middleware('throttle:student-read')
                ->whereNumber('id');
            Route::post('/superadmin/students/{id}/toggle-status', [SuperAdminStudentController::class, 'toggleStatus'])
                ->middleware('throttle:student-write')
                ->whereNumber('id');
            Route::post('/superadmin/students/{id}/transfer', [SuperAdminStudentController::class, 'transfer'])
                ->middleware('throttle:student-write')
                ->whereNumber('id');
            Route::delete('/superadmin/students/{id}', [SuperAdminStudentController::class, 'destroy'])
                ->middleware('throttle:student-write')
                ->whereNumber('id');
        });

        Route::middleware(AuthenticateJwt::class.':student')->group(function () {
            Route::get('/student/profile', [ProfileController::class, 'show'])
                ->middleware('throttle:student-read');
            Route::put('/student/profile', [ProfileController::class, 'update'])
                ->middleware('throttle:student-write');
            Route::post('/student/profile/photo', [ProfileController::class, 'updatePhoto'])
                ->middleware('throttle:student-write');
            Route::get('/student/instructions', [ProfileController::class, 'instructions'])
                ->middleware(['legacy.aggregates', 'throttle:student-read']);

            Route::get('/student/elearning', [ElearningController::class, 'index'])
                ->middleware('throttle:student-read');
            Route::get('/student/elearning/classes/{class}', [ElearningController::class, 'classLessons'])
                ->middleware('throttle:student-read');
            Route::get('/student/elearning/{id}/download-url', [ElearningController::class, 'downloadUrl'])
                ->middleware('throttle:student-read')
                ->whereNumber('id');

            Route::middleware('legacy.aggregates')->group(function () {
                Route::get('/student/dashboard', DashboardController::class)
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
    });
