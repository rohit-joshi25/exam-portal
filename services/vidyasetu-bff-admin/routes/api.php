<?php

use App\Http\Controllers\Api\AdminPortalController;
use App\Http\Controllers\HealthController;
use App\Http\Middleware\AuthenticateJwt;
use Illuminate\Support\Facades\Route;

Route::get('/health', HealthController::class);

Route::prefix('api/v1')
    ->middleware(AuthenticateJwt::class.':admin')
    ->group(function () {
        Route::get('/dashboard', [AdminPortalController::class, 'dashboard'])
            ->middleware('throttle:bff-read');

        // Students
        Route::get('/students', [AdminPortalController::class, 'students'])->middleware('throttle:bff-read');
        Route::post('/students', [AdminPortalController::class, 'studentStore'])->middleware('throttle:bff-write');
        Route::get('/students/next-admission-number', [AdminPortalController::class, 'studentNextAdmissionNumber'])->middleware('throttle:bff-read');
        Route::post('/students/bulk-import', [AdminPortalController::class, 'studentBulkImport'])->middleware('throttle:bff-write');
        Route::post('/students/bulk-profiles', [AdminPortalController::class, 'studentBulkProfiles'])->middleware('throttle:bff-write');
        Route::post('/students/batch-grade', [AdminPortalController::class, 'studentBatchGrade'])->middleware('throttle:bff-write');
        Route::get('/students/{id}', [AdminPortalController::class, 'studentShow'])->middleware('throttle:bff-read')->whereNumber('id');
        Route::put('/students/{id}', [AdminPortalController::class, 'studentUpdate'])->middleware('throttle:bff-write')->whereNumber('id');
        Route::delete('/students/{id}', [AdminPortalController::class, 'studentDestroy'])->middleware('throttle:bff-write')->whereNumber('id');
        Route::post('/students/{id}/profile', [AdminPortalController::class, 'studentApplyProfile'])->middleware('throttle:bff-write')->whereNumber('id');
        Route::post('/students/{id}/password/reset', [AdminPortalController::class, 'studentPasswordReset'])->middleware('throttle:bff-write')->whereNumber('id');

        // Exams
        Route::get('/exams', [AdminPortalController::class, 'exams'])->middleware('throttle:bff-read');
        Route::post('/exams', [AdminPortalController::class, 'examStore'])->middleware('throttle:bff-write');
        Route::get('/exams/{id}', [AdminPortalController::class, 'examShow'])->middleware('throttle:bff-read')->whereNumber('id');
        Route::put('/exams/{id}', [AdminPortalController::class, 'examUpdate'])->middleware('throttle:bff-write')->whereNumber('id');
        Route::put('/exams/{id}/questions', [AdminPortalController::class, 'examAttachQuestions'])->middleware('throttle:bff-write')->whereNumber('id');
        Route::put('/exams/{id}/schedule', [AdminPortalController::class, 'examSchedule'])->middleware('throttle:bff-write')->whereNumber('id');
        Route::post('/exams/{id}/publish', [AdminPortalController::class, 'examPublish'])->middleware('throttle:bff-write')->whereNumber('id');
        Route::post('/exams/{id}/close', [AdminPortalController::class, 'examClose'])->middleware('throttle:bff-write')->whereNumber('id');

        Route::get('/exams/{examId}/slots', [AdminPortalController::class, 'examSlots'])->middleware('throttle:bff-read')->whereNumber('examId');
        Route::post('/exams/{examId}/slots', [AdminPortalController::class, 'examSlotStore'])->middleware('throttle:bff-write')->whereNumber('examId');
        Route::put('/exams/{examId}/slots/{slotId}', [AdminPortalController::class, 'examSlotUpdate'])->middleware('throttle:bff-write')->whereNumber('examId')->whereNumber('slotId');
        Route::delete('/exams/{examId}/slots/{slotId}', [AdminPortalController::class, 'examSlotDestroy'])->middleware('throttle:bff-write')->whereNumber('examId')->whereNumber('slotId');

        Route::get('/exams/{examId}/live', [AdminPortalController::class, 'liveMonitor'])->middleware('throttle:bff-read')->whereNumber('examId');

        Route::get('/exams/{examId}/monitor-blocks', [AdminPortalController::class, 'monitorBlocksIndex'])->middleware('throttle:bff-read')->whereNumber('examId');
        Route::post('/exams/{examId}/monitor-blocks', [AdminPortalController::class, 'monitorBlocksStore'])->middleware('throttle:bff-write')->whereNumber('examId');
        Route::put('/exams/{examId}/monitor-blocks/{blockId}', [AdminPortalController::class, 'monitorBlocksUpdate'])->middleware('throttle:bff-write')->whereNumber('examId')->whereNumber('blockId');
        Route::delete('/exams/{examId}/monitor-blocks/{blockId}', [AdminPortalController::class, 'monitorBlocksDestroy'])->middleware('throttle:bff-write')->whereNumber('examId')->whereNumber('blockId');
        Route::post('/exams/{examId}/monitor-blocks/auto-assign', [AdminPortalController::class, 'monitorBlocksAutoAssign'])->middleware('throttle:bff-write')->whereNumber('examId');
        Route::post('/exams/{examId}/students/{studentId}/monitor-block', [AdminPortalController::class, 'monitorStudentMove'])->middleware('throttle:bff-write')->whereNumber('examId')->whereNumber('studentId');
        Route::post('/exams/{examId}/students/bulk-monitor-block', [AdminPortalController::class, 'monitorStudentsBulkMove'])->middleware('throttle:bff-write')->whereNumber('examId');

        Route::post('/attempts/{attemptId}/streams/request', [AdminPortalController::class, 'attemptRequestStream'])->middleware('throttle:bff-write')->whereNumber('attemptId');
        Route::get('/attempts/{attemptId}/livekit-token', [AdminPortalController::class, 'attemptLivekitToken'])->middleware('throttle:bff-read')->whereNumber('attemptId');
        Route::get('/streams/{streamId}/poll', [AdminPortalController::class, 'streamPoll'])->middleware('throttle:bff-read')->whereNumber('streamId');
        Route::post('/streams/{streamId}/signal', [AdminPortalController::class, 'streamSignal'])->middleware('throttle:bff-write')->whereNumber('streamId');

        // Registrations
        Route::get('/exams/{examId}/registrations', [AdminPortalController::class, 'registrations'])->middleware('throttle:bff-read')->whereNumber('examId');
        Route::post('/exams/{examId}/registrations', [AdminPortalController::class, 'registrationStore'])->middleware('throttle:bff-write')->whereNumber('examId');
        Route::post('/exams/{examId}/registrations/from-students', [AdminPortalController::class, 'registrationFromStudents'])->middleware('throttle:bff-write')->whereNumber('examId');
        Route::post('/exams/{examId}/registrations/bulk-slot', [AdminPortalController::class, 'registrationBulkSlot'])->middleware('throttle:bff-write')->whereNumber('examId');
        Route::post('/exams/{examId}/registrations/{registrationId}/slot', [AdminPortalController::class, 'registrationAssignSlot'])->middleware('throttle:bff-write')->whereNumber('examId')->whereNumber('registrationId');
        Route::post('/exams/{examId}/registrations/{registrationId}/refund', [AdminPortalController::class, 'registrationRefund'])->middleware('throttle:bff-write')->whereNumber('examId')->whereNumber('registrationId');
        Route::put('/exams/{examId}/registration-settings', [AdminPortalController::class, 'registrationSettings'])->middleware('throttle:bff-write')->whereNumber('examId');

        Route::get('/exams/{examId}/registration-slots', [AdminPortalController::class, 'registrationSlots'])->middleware('throttle:bff-read')->whereNumber('examId');
        Route::post('/exams/{examId}/registration-slots', [AdminPortalController::class, 'registrationSlotStore'])->middleware('throttle:bff-write')->whereNumber('examId');
        Route::put('/exams/{examId}/registration-slots/{slotId}', [AdminPortalController::class, 'registrationSlotUpdate'])->middleware('throttle:bff-write')->whereNumber('examId')->whereNumber('slotId');
        Route::delete('/exams/{examId}/registration-slots/{slotId}', [AdminPortalController::class, 'registrationSlotDestroy'])->middleware('throttle:bff-write')->whereNumber('examId')->whereNumber('slotId');

        // Attempt controls
        Route::post('/attempts/{attemptId}/terminate', [AdminPortalController::class, 'attemptTerminate'])->middleware('throttle:bff-write')->whereNumber('attemptId');
        Route::post('/attempts/{attemptId}/force-submit', [AdminPortalController::class, 'attemptForceSubmit'])->middleware('throttle:bff-write')->whereNumber('attemptId');
        Route::post('/attempts/{attemptId}/extend', [AdminPortalController::class, 'attemptExtend'])->middleware('throttle:bff-write')->whereNumber('attemptId');

        // Results
        Route::get('/results/pending', [AdminPortalController::class, 'resultsPending'])->middleware('throttle:bff-read');
        Route::post('/attempts/{attemptId}/approve', [AdminPortalController::class, 'resultApprove'])->middleware('throttle:bff-write')->whereNumber('attemptId');
        Route::post('/attempts/{attemptId}/reject', [AdminPortalController::class, 'resultReject'])->middleware('throttle:bff-write')->whereNumber('attemptId');

        // Questions
        Route::get('/questions', [AdminPortalController::class, 'questions'])->middleware('throttle:bff-read');
        Route::post('/questions', [AdminPortalController::class, 'questionStore'])->middleware('throttle:bff-write');
        Route::get('/questions/meta', [AdminPortalController::class, 'questionMeta'])->middleware('throttle:bff-read');
        Route::get('/questions/import/sample', [AdminPortalController::class, 'questionImportSample'])->middleware('throttle:bff-read');
        Route::post('/questions/import', [AdminPortalController::class, 'questionImport'])->middleware('throttle:bff-write');
        Route::get('/questions/{id}', [AdminPortalController::class, 'questionShow'])->middleware('throttle:bff-read')->whereNumber('id');
        Route::put('/questions/{id}', [AdminPortalController::class, 'questionUpdate'])->middleware('throttle:bff-write')->whereNumber('id');
        Route::delete('/questions/{id}', [AdminPortalController::class, 'questionDestroy'])->middleware('throttle:bff-write')->whereNumber('id');

        Route::get('/passages', [AdminPortalController::class, 'passages'])->middleware('throttle:bff-read');
        Route::post('/passages', [AdminPortalController::class, 'passageStore'])->middleware('throttle:bff-write');

        // Staff
        Route::get('/staff', [AdminPortalController::class, 'staff'])->middleware('throttle:bff-read');
        Route::post('/staff', [AdminPortalController::class, 'staffStore'])->middleware('throttle:bff-write');
        Route::get('/staff/{id}', [AdminPortalController::class, 'staffShow'])->middleware('throttle:bff-read')->whereNumber('id');
        Route::put('/staff/{id}', [AdminPortalController::class, 'staffUpdate'])->middleware('throttle:bff-write')->whereNumber('id');
        Route::delete('/staff/{id}', [AdminPortalController::class, 'staffDestroy'])->middleware('throttle:bff-write')->whereNumber('id');

        // Reports
        Route::get('/reports/exams', [AdminPortalController::class, 'reportsExams'])->middleware('throttle:bff-read');
        Route::get('/reports/exams/{id}', [AdminPortalController::class, 'reportExamDetail'])->middleware('throttle:bff-read')->whereNumber('id');
        Route::get('/reports/exams/{id}/violations', [AdminPortalController::class, 'reportExamViolations'])->middleware('throttle:bff-read')->whereNumber('id');
        Route::get('/reports/analytics', [AdminPortalController::class, 'reportsAnalytics'])->middleware('throttle:bff-read');

        // Security logs
        Route::get('/security-logs', [AdminPortalController::class, 'securityLogs'])->middleware('throttle:bff-read');
        Route::get('/security-logs/export', [AdminPortalController::class, 'securityLogsExport'])->middleware('throttle:bff-read');
        Route::get('/security-logs/students', [AdminPortalController::class, 'studentSecurityLogs'])->middleware('throttle:bff-read');
        Route::get('/security-logs/students/export', [AdminPortalController::class, 'studentSecurityLogsExport'])->middleware('throttle:bff-read');

        // E-learning
        Route::get('/elearning', [AdminPortalController::class, 'elearning'])->middleware('throttle:bff-read');
        Route::post('/elearning', [AdminPortalController::class, 'elearningStore'])->middleware('throttle:bff-write');
        Route::get('/elearning/{id}', [AdminPortalController::class, 'elearningShow'])->middleware('throttle:bff-read')->whereNumber('id');
        Route::put('/elearning/{id}', [AdminPortalController::class, 'elearningUpdate'])->middleware('throttle:bff-write')->whereNumber('id');
        Route::delete('/elearning/{id}', [AdminPortalController::class, 'elearningDestroy'])->middleware('throttle:bff-write')->whereNumber('id');

        // School settings
        Route::get('/school', [AdminPortalController::class, 'schoolProfileShow'])->middleware('throttle:bff-read');
        Route::put('/school', [AdminPortalController::class, 'schoolProfileUpdate'])->middleware('throttle:bff-write');
        Route::get('/settings/exam-rules', [AdminPortalController::class, 'examRulesShow'])->middleware('throttle:bff-read');
        Route::put('/settings/exam-rules', [AdminPortalController::class, 'examRulesUpdate'])->middleware('throttle:bff-write');
        Route::get('/settings/notifications', [AdminPortalController::class, 'notificationSettingsShow'])->middleware('throttle:bff-read');
        Route::put('/settings/notifications', [AdminPortalController::class, 'notificationSettingsUpdate'])->middleware('throttle:bff-write');

        // In-app inbox (notification-service)
        Route::get('/notifications', [AdminPortalController::class, 'notifications'])->middleware('throttle:bff-read');
        Route::get('/notifications/unread-count', [AdminPortalController::class, 'unreadNotificationCount'])->middleware('throttle:bff-read');
        Route::post('/notifications/mark-all-read', [AdminPortalController::class, 'markAllNotificationsRead'])->middleware('throttle:bff-write');
        Route::post('/notifications/{notification}/read', [AdminPortalController::class, 'markNotificationRead'])->middleware('throttle:bff-write')->whereNumber('notification');
        Route::post('/notifications/{notification}/unread', [AdminPortalController::class, 'markNotificationUnread'])->middleware('throttle:bff-write')->whereNumber('notification');
        Route::delete('/notifications/{notification}', [AdminPortalController::class, 'destroyNotification'])->middleware('throttle:bff-write')->whereNumber('notification');
    });
