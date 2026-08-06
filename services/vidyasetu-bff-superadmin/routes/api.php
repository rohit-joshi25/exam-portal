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

        Route::get('/schools', [SuperAdminPortalController::class, 'schools'])->middleware('throttle:bff-read');
        Route::post('/schools', [SuperAdminPortalController::class, 'schoolStore'])->middleware('throttle:bff-write');
        Route::get('/schools/analytics', [SuperAdminPortalController::class, 'schoolAnalytics'])->middleware('throttle:bff-read');
        Route::get('/schools/{id}', [SuperAdminPortalController::class, 'schoolShow'])->middleware('throttle:bff-read')->whereNumber('id');
        Route::put('/schools/{id}', [SuperAdminPortalController::class, 'schoolUpdate'])->middleware('throttle:bff-write')->whereNumber('id');
        Route::post('/schools/{id}/toggle-suspension', [SuperAdminPortalController::class, 'schoolToggleSuspension'])->middleware('throttle:bff-write')->whereNumber('id');
        Route::get('/schools/{id}/payment-credentials', [SuperAdminPortalController::class, 'schoolPaymentCredentials'])->middleware('throttle:bff-read')->whereNumber('id');
        Route::put('/schools/{id}/payment-credentials', [SuperAdminPortalController::class, 'schoolPaymentCredentialsUpdate'])->middleware('throttle:bff-write')->whereNumber('id');

        Route::get('/admins', [SuperAdminPortalController::class, 'admins'])->middleware('throttle:bff-read');
        Route::post('/admins', [SuperAdminPortalController::class, 'adminStore'])->middleware('throttle:bff-write');
        Route::get('/admins/{id}', [SuperAdminPortalController::class, 'adminShow'])->middleware('throttle:bff-read')->whereNumber('id');
        Route::put('/admins/{id}', [SuperAdminPortalController::class, 'adminUpdate'])->middleware('throttle:bff-write')->whereNumber('id');
        Route::post('/schools/{schoolId}/admins', [SuperAdminPortalController::class, 'schoolAdminStore'])->middleware('throttle:bff-write')->whereNumber('schoolId');
        Route::put('/schools/{schoolId}/admins/{adminId}', [SuperAdminPortalController::class, 'schoolAdminUpdate'])->middleware('throttle:bff-write')->whereNumber('schoolId')->whereNumber('adminId');

        Route::get('/sub-superadmins', [SuperAdminPortalController::class, 'subSuperAdmins'])->middleware('throttle:bff-read');
        Route::post('/sub-superadmins', [SuperAdminPortalController::class, 'subSuperAdminStore'])->middleware('throttle:bff-write');
        Route::get('/sub-superadmins/{id}', [SuperAdminPortalController::class, 'subSuperAdminShow'])->middleware('throttle:bff-read')->whereNumber('id');
        Route::put('/sub-superadmins/{id}', [SuperAdminPortalController::class, 'subSuperAdminUpdate'])->middleware('throttle:bff-write')->whereNumber('id');

        Route::get('/admin-requests', [SuperAdminPortalController::class, 'adminRequests'])->middleware('throttle:bff-read');
        Route::post('/admin-requests/{id}/action', [SuperAdminPortalController::class, 'adminRequestAction'])->middleware('throttle:bff-write')->whereNumber('id');

        Route::get('/staff-requests', [SuperAdminPortalController::class, 'staffRequests'])->middleware('throttle:bff-read');
        Route::get('/staff-requests/{id}', [SuperAdminPortalController::class, 'staffRequestShow'])->middleware('throttle:bff-read')->whereNumber('id');
        Route::post('/staff-requests/{id}/approve', [SuperAdminPortalController::class, 'staffRequestApprove'])->middleware('throttle:bff-write')->whereNumber('id');
        Route::post('/staff-requests/{id}/reject', [SuperAdminPortalController::class, 'staffRequestReject'])->middleware('throttle:bff-write')->whereNumber('id');

        Route::get('/schools/{schoolId}/roles-permissions', [SuperAdminPortalController::class, 'rolesPermissionsShow'])->middleware('throttle:bff-read')->whereNumber('schoolId');
        Route::put('/schools/{schoolId}/roles-permissions', [SuperAdminPortalController::class, 'rolesPermissionsUpdate'])->middleware('throttle:bff-write')->whereNumber('schoolId');

        Route::get('/settings', [SuperAdminPortalController::class, 'settings'])->middleware('throttle:bff-read');
        Route::put('/settings/system', [SuperAdminPortalController::class, 'settingsSystemUpdate'])->middleware('throttle:bff-write');
        Route::get('/settings/default-exam-rules', [SuperAdminPortalController::class, 'settingsDefaultExamRules'])->middleware('throttle:bff-read');
        Route::put('/settings/default-exam-rules', [SuperAdminPortalController::class, 'settingsDefaultExamRulesUpdate'])->middleware('throttle:bff-write');
        Route::get('/settings/welcome-portal-links', [SuperAdminPortalController::class, 'settingsWelcomePortal'])->middleware('throttle:bff-read');
        Route::put('/settings/welcome-portal-links', [SuperAdminPortalController::class, 'settingsWelcomePortalUpdate'])->middleware('throttle:bff-write');
        Route::get('/settings/{bucket}', [SuperAdminPortalController::class, 'settingsBucket'])
            ->whereIn('bucket', ['proctoring', 'camera-rules', 'anti-cheat', 'notification-templates'])
            ->middleware('throttle:bff-read');
        Route::put('/settings/{bucket}', [SuperAdminPortalController::class, 'settingsBucketUpdate'])
            ->whereIn('bucket', ['proctoring', 'camera-rules', 'anti-cheat', 'notification-templates'])
            ->middleware('throttle:bff-write');

        Route::get('/contracts', [SuperAdminPortalController::class, 'contracts'])->middleware('throttle:bff-read');
        Route::post('/contracts', [SuperAdminPortalController::class, 'contractStore'])->middleware('throttle:bff-write');
        Route::get('/contracts/{id}', [SuperAdminPortalController::class, 'contractShow'])->middleware('throttle:bff-read')->whereNumber('id');
        Route::put('/contracts/{id}', [SuperAdminPortalController::class, 'contractUpdate'])->middleware('throttle:bff-write')->whereNumber('id');
        Route::post('/contracts/{id}/activate', [SuperAdminPortalController::class, 'contractActivate'])->middleware('throttle:bff-write')->whereNumber('id');
        Route::post('/contracts/{id}/suspend', [SuperAdminPortalController::class, 'contractSuspend'])->middleware('throttle:bff-write')->whereNumber('id');
        Route::post('/contracts/{id}/renew', [SuperAdminPortalController::class, 'contractRenew'])->middleware('throttle:bff-write')->whereNumber('id');

        Route::get('/students', [SuperAdminPortalController::class, 'students'])->middleware('throttle:bff-read');
        Route::post('/students/bulk-action', [SuperAdminPortalController::class, 'studentBulk'])->middleware('throttle:bff-write');
        Route::get('/students/{id}', [SuperAdminPortalController::class, 'studentShow'])->middleware('throttle:bff-read')->whereNumber('id');
        Route::post('/students/{id}/toggle-status', [SuperAdminPortalController::class, 'studentToggleStatus'])->middleware('throttle:bff-write')->whereNumber('id');
        Route::post('/students/{id}/transfer', [SuperAdminPortalController::class, 'studentTransfer'])->middleware('throttle:bff-write')->whereNumber('id');

        Route::get('/reports/exams', [SuperAdminPortalController::class, 'reportsExams'])->middleware('throttle:bff-read');
        Route::get('/reports/schools', [SuperAdminPortalController::class, 'reportsSchools'])->middleware('throttle:bff-read');
        Route::get('/reports/violations', [SuperAdminPortalController::class, 'reportsViolations'])->middleware('throttle:bff-read');

        Route::get('/security-logs', [SuperAdminPortalController::class, 'securityLogs'])->middleware('throttle:bff-read');
        Route::get('/security-logs/export', [SuperAdminPortalController::class, 'securityLogsExport'])->middleware('throttle:bff-read');

        Route::get('/platform/status', [SuperAdminPortalController::class, 'platformStatus'])->middleware('throttle:bff-read');

        Route::get('/exams', [SuperAdminPortalController::class, 'exams'])->middleware('throttle:bff-read');
        Route::get('/exams/{id}', [SuperAdminPortalController::class, 'examShow'])->middleware('throttle:bff-read')->whereNumber('id');

        Route::get('/exams/{examId}/live', [SuperAdminPortalController::class, 'liveMonitor'])->middleware('throttle:bff-read')->whereNumber('examId');
        Route::get('/exams/{examId}/monitor-blocks', [SuperAdminPortalController::class, 'monitorBlocksIndex'])->middleware('throttle:bff-read')->whereNumber('examId');
        Route::post('/exams/{examId}/monitor-blocks', [SuperAdminPortalController::class, 'monitorBlocksStore'])->middleware('throttle:bff-write')->whereNumber('examId');
        Route::put('/exams/{examId}/monitor-blocks/{blockId}', [SuperAdminPortalController::class, 'monitorBlocksUpdate'])->middleware('throttle:bff-write')->whereNumber('examId')->whereNumber('blockId');
        Route::delete('/exams/{examId}/monitor-blocks/{blockId}', [SuperAdminPortalController::class, 'monitorBlocksDestroy'])->middleware('throttle:bff-write')->whereNumber('examId')->whereNumber('blockId');
        Route::post('/exams/{examId}/monitor-blocks/auto-assign', [SuperAdminPortalController::class, 'monitorBlocksAutoAssign'])->middleware('throttle:bff-write')->whereNumber('examId');
        Route::post('/exams/{examId}/students/{studentId}/monitor-block', [SuperAdminPortalController::class, 'monitorStudentMove'])->middleware('throttle:bff-write')->whereNumber('examId')->whereNumber('studentId');
        Route::post('/exams/{examId}/students/bulk-monitor-block', [SuperAdminPortalController::class, 'monitorStudentsBulkMove'])->middleware('throttle:bff-write')->whereNumber('examId');

        // In-app inbox (notification-service)
        Route::get('/notifications', [SuperAdminPortalController::class, 'notifications'])->middleware('throttle:bff-read');
        Route::get('/notifications/unread-count', [SuperAdminPortalController::class, 'unreadNotificationCount'])->middleware('throttle:bff-read');
        Route::post('/notifications/mark-all-read', [SuperAdminPortalController::class, 'markAllNotificationsRead'])->middleware('throttle:bff-write');
        Route::post('/notifications/{notification}/read', [SuperAdminPortalController::class, 'markNotificationRead'])->middleware('throttle:bff-write')->whereNumber('notification');
        Route::post('/notifications/{notification}/unread', [SuperAdminPortalController::class, 'markNotificationUnread'])->middleware('throttle:bff-write')->whereNumber('notification');
        Route::delete('/notifications/{notification}', [SuperAdminPortalController::class, 'destroyNotification'])->middleware('throttle:bff-write')->whereNumber('notification');
    });
