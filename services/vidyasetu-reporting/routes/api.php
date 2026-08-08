<?php

use App\Http\Controllers\Api\AuthEventController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\SecurityLogController;
use App\Http\Controllers\Api\ViolationEvidenceController;
use App\Http\Controllers\HealthController;
use App\Http\Middleware\AuthenticateJwt;
use Illuminate\Support\Facades\Route;

Route::get('/health', HealthController::class);

Route::prefix('api/v1')
    ->middleware('internal.service')
    ->group(function () {
        // Identity / internal writers (no JWT required beyond internal key)
        Route::post('/events/auth', [AuthEventController::class, 'store'])
            ->middleware('throttle:reporting-write');
        Route::post('/security-logs', [SecurityLogController::class, 'store'])
            ->middleware('throttle:reporting-write');

        Route::middleware(AuthenticateJwt::class.':superadmin')->group(function () {
            Route::get('/security-logs', [SecurityLogController::class, 'index'])
                ->middleware('throttle:reporting-read');
            Route::get('/security-logs/export', [SecurityLogController::class, 'export'])
                ->middleware('throttle:reporting-read');

            Route::get('/reports/analytics', [ReportController::class, 'superAdminAnalytics'])
                ->middleware('throttle:reporting-read');
            Route::get('/reports/exams', [ReportController::class, 'superAdminExams'])
                ->middleware('throttle:reporting-read');
            Route::get('/reports/schools', [ReportController::class, 'superAdminSchools'])
                ->middleware('throttle:reporting-read');
            Route::get('/reports/violations', [ReportController::class, 'superAdminViolations'])
                ->middleware('throttle:reporting-read');
        });

        Route::middleware(AuthenticateJwt::class.':admin')->group(function () {
            Route::get('/admin/security-logs', [SecurityLogController::class, 'adminIndex'])
                ->middleware('throttle:reporting-read');
            Route::get('/admin/security-logs/export', [SecurityLogController::class, 'adminExport'])
                ->middleware('throttle:reporting-read');
            Route::get('/admin/security-logs/students', [SecurityLogController::class, 'studentIndex'])
                ->middleware('throttle:reporting-read');
            Route::get('/admin/security-logs/students/export', [SecurityLogController::class, 'studentExport'])
                ->middleware('throttle:reporting-read');

            Route::get('/admin/reports/analytics', [ReportController::class, 'adminAnalytics'])
                ->middleware('throttle:reporting-read');
            Route::get('/admin/reports/exams', [ReportController::class, 'adminExams'])
                ->middleware('throttle:reporting-read');
            Route::get('/admin/reports/exams/{id}', [ReportController::class, 'adminExamDetail'])
                ->middleware('throttle:reporting-read')
                ->whereNumber('id');
            Route::get('/admin/reports/exams/{id}/export', [ReportController::class, 'adminExamDetailExport'])
                ->middleware('throttle:reporting-read')
                ->whereNumber('id');
            Route::get('/admin/reports/exams/{id}/violations', [ReportController::class, 'adminExamViolations'])
                ->middleware('throttle:reporting-read')
                ->whereNumber('id');
            Route::get('/admin/reports/exams/{id}/violations/export', [ReportController::class, 'adminExamViolationsExport'])
                ->middleware('throttle:reporting-read')
                ->whereNumber('id');

            Route::get('/admin/reports/violations/{violationId}/snapshot/{kind}', [ViolationEvidenceController::class, 'snapshot'])
                ->middleware('throttle:reporting-read')
                ->whereNumber('violationId')
                ->whereIn('kind', ['face', 'screen']);
            Route::get('/admin/reports/violation-terminations', [ViolationEvidenceController::class, 'terminations'])
                ->middleware('throttle:reporting-read');
            Route::get('/admin/reports/violation-terminations/{attemptId}', [ViolationEvidenceController::class, 'terminationDetail'])
                ->middleware('throttle:reporting-read')
                ->whereNumber('attemptId');
            Route::get('/admin/reports/violation-terminations/{attemptId}/evidence', [ViolationEvidenceController::class, 'evidenceZip'])
                ->middleware('throttle:reporting-read')
                ->whereNumber('attemptId');
        });
    });
