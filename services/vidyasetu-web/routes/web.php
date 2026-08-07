<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\ElearningController as AdminElearningController;
use App\Http\Controllers\Admin\ExamController as AdminExamController;
use App\Http\Controllers\Admin\NotificationController as AdminNotificationController;
use App\Http\Controllers\Admin\ProfileController as AdminProfileController;
use App\Http\Controllers\Admin\QuestionController as AdminQuestionController;
use App\Http\Controllers\Admin\RegistrationController as AdminRegistrationController;
use App\Http\Controllers\Admin\ReportController as AdminReportController;
use App\Http\Controllers\Admin\SecurityLogController as AdminSecurityLogController;
use App\Http\Controllers\Admin\SettingsController as AdminSettingsController;
use App\Http\Controllers\Admin\StaffController as AdminStaffController;
use App\Http\Controllers\Admin\StudentController as AdminStudentController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DemoRequestController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\OlympiadRegistrationController;
use App\Http\Controllers\Student\DashboardController as StudentDashboardController;
use App\Http\Controllers\Student\ElearningController as StudentElearningController;
use App\Http\Controllers\Student\ExamController as StudentExamController;
use App\Http\Controllers\Student\InstructionsController as StudentInstructionsController;
use App\Http\Controllers\Student\NotificationController as StudentNotificationController;
use App\Http\Controllers\Student\ProfileController as StudentProfileController;
use App\Http\Controllers\Student\Auth\ForcePasswordChangeController as StudentForcePasswordChangeController;
use App\Http\Controllers\SuperAdmin\AdminController as SuperAdminAdminController;
use App\Http\Controllers\SuperAdmin\AdminRequestController as SuperAdminAdminRequestController;
use App\Http\Controllers\SuperAdmin\ContractController as SuperAdminContractController;
use App\Http\Controllers\SuperAdmin\DashboardController as SuperAdminDashboardController;
use App\Http\Controllers\SuperAdmin\ExamController as SuperAdminExamController;
use App\Http\Controllers\SuperAdmin\NotificationController as SuperAdminNotificationController;
use App\Http\Controllers\SuperAdmin\ProfileController as SuperAdminProfileController;
use App\Http\Controllers\SuperAdmin\ReportController as SuperAdminReportController;
use App\Http\Controllers\SuperAdmin\RolesPermissionController as SuperAdminRolesPermissionController;
use App\Http\Controllers\SuperAdmin\SchoolController as SuperAdminSchoolController;
use App\Http\Controllers\SuperAdmin\SecurityLogController as SuperAdminSecurityLogController;
use App\Http\Controllers\SuperAdmin\SettingsController as SuperAdminSettingsController;
use App\Http\Controllers\SuperAdmin\StaffRequestController as SuperAdminStaffRequestController;
use App\Http\Controllers\SuperAdmin\StudentController as SuperAdminStudentController;
use App\Http\Controllers\SuperAdmin\SubSuperAdminController as SuperAdminSubSuperAdminController;
use App\Http\Controllers\WelcomeController;
use App\Http\Middleware\EnsurePortalSession;
use App\Http\Middleware\EnsureStudentPasswordChanged;
use Illuminate\Support\Facades\Route;

Route::get('/health', HealthController::class);
Route::get('/', WelcomeController::class)->name('welcome');

Route::view('/e-leaning', 'e-leaning')->name('e-leaning');

Route::prefix('documentation')->name('documentation.')->group(function () {
    Route::view('/', 'document.index')->name('index');
    Route::view('/project', 'document.project-documentation')->name('project');
    Route::view('/user-docs', 'document.user-docs')->name('user');
});

Route::get('/request-demo', [DemoRequestController::class, 'create'])->name('request.demo');
Route::post('/request-demo', [DemoRequestController::class, 'store'])->name('request.demo.store');

Route::prefix('olympiad')->name('olympiad.')->middleware('throttle:60,1')->group(function () {
    Route::get('success/{resumeToken}', [OlympiadRegistrationController::class, 'success'])->name('success');
    Route::get('status/{resumeToken}', [OlympiadRegistrationController::class, 'status'])->name('status');
    Route::get('check-status', [OlympiadRegistrationController::class, 'checkStatusForm'])->name('status.check');
    Route::post('check-status', [OlympiadRegistrationController::class, 'checkStatusLookup'])->name('status.check.submit');
    Route::get('payment/cashfree/return/{resumeToken}', [OlympiadRegistrationController::class, 'cashfreeReturn'])->name('payment.cashfree.return');
    Route::get('payment/paypal/return/{resumeToken}', [OlympiadRegistrationController::class, 'paypalReturn'])->name('payment.paypal.return');
    Route::post('{token}/status/lookup', [OlympiadRegistrationController::class, 'lookupStatus'])->name('status.lookup');
    Route::get('{token}', [OlympiadRegistrationController::class, 'show'])->name('register');
    Route::post('{token}/check', [OlympiadRegistrationController::class, 'checkContact'])->name('check');
    Route::post('{token}/step1', [OlympiadRegistrationController::class, 'saveStep1'])->name('step1');
    Route::get('{token}/preview', [OlympiadRegistrationController::class, 'preview'])->name('preview');
    Route::post('{token}/preview', [OlympiadRegistrationController::class, 'confirmPreview'])->name('preview.confirm');
    Route::get('{token}/payment', [OlympiadRegistrationController::class, 'payment'])->name('payment');
    Route::post('{token}/payment/order', [OlympiadRegistrationController::class, 'createPaymentOrder'])->name('payment.order');
    Route::post('{token}/payment/verify', [OlympiadRegistrationController::class, 'verifyPayment'])->name('payment.verify');
    Route::post('{token}/payment/failed', [OlympiadRegistrationController::class, 'paymentFailed'])->name('payment.failed');
});

Route::prefix('student')->name('student.')->group(function () {
    Route::get('/login', [AuthController::class, 'showStudentLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'studentLogin'])->middleware('throttle:web-login')->name('login.submit');
    Route::post('/login/otp/send', [AuthController::class, 'studentSendOtp'])->middleware('throttle:web-otp')->name('login.otp.send');
    Route::post('/login/otp/verify', [AuthController::class, 'studentVerifyOtp'])->middleware('throttle:web-otp')->name('login.otp.verify');
    Route::post('/logout', [AuthController::class, 'studentLogout'])->name('logout');

    Route::middleware([EnsurePortalSession::class.':student', EnsureStudentPasswordChanged::class])->group(function () {
        Route::get('/password/change-required', [StudentForcePasswordChangeController::class, 'show'])->name('password.force');
        Route::put('/password/change-required', [StudentForcePasswordChangeController::class, 'update'])->name('password.force.update');

        Route::get('/dashboard', [StudentDashboardController::class, 'index'])->name('dashboard');
        Route::get('/system-check', [StudentDashboardController::class, 'systemCheck'])->name('system.check');
        Route::get('/instructions', StudentInstructionsController::class)->name('instructions');
        Route::get('/profile', [StudentProfileController::class, 'show'])->name('profile');
        Route::post('/profile/password-otp', [StudentProfileController::class, 'sendPasswordOtp'])->name('password.otp.send');
        Route::post('/profile/password-otp/resend', [StudentProfileController::class, 'resendPasswordOtp'])->name('password.otp.resend');
        Route::put('/profile/password', [StudentProfileController::class, 'updatePassword'])->name('password.update');

        Route::get('/notifications', [StudentNotificationController::class, 'index'])->name('notifications');
        Route::get('/notifications/unread-count', [StudentNotificationController::class, 'unreadCount'])->name('notifications.unreadCount');
        Route::get('/notifications/{notification}/read', [StudentNotificationController::class, 'readAndRedirect'])->name('notifications.readAndRedirect')->whereNumber('notification');
        Route::post('/notifications/mark-read', [StudentNotificationController::class, 'markAsRead'])->name('notifications.markRead');
        Route::post('/notifications/{notification}/read', [StudentNotificationController::class, 'markOneRead'])->name('notifications.read')->whereNumber('notification');
        Route::post('/notifications/{notification}/unread', [StudentNotificationController::class, 'markOneUnread'])->name('notifications.unread')->whereNumber('notification');
        Route::delete('/notifications/{notification}', [StudentNotificationController::class, 'destroy'])->name('notifications.destroy')->whereNumber('notification');
        Route::get('/notifications/sound-preference', [StudentNotificationController::class, 'soundPreference'])->name('notifications.soundPreference');
        Route::post('/notifications/sound-preference', [StudentNotificationController::class, 'updateSoundPreference'])->name('notifications.soundPreference.update');

        Route::get('/elearning', [StudentElearningController::class, 'index'])->name('elearning');
        Route::get('/elearning/class/{class}', [StudentElearningController::class, 'classLessons'])->name('elearning.class');

        Route::get('/exams', [StudentExamController::class, 'index'])->name('exams.index');
        Route::get('/exams/mock', [StudentExamController::class, 'mock'])->name('exams.mock');
        Route::get('/exams/history', [StudentExamController::class, 'history'])->name('exams.history');
        Route::get('/exams/{id}/live', [StudentExamController::class, 'live'])->name('exams.live')->whereNumber('id');
        Route::post('/exams/{id}/heartbeat', [StudentExamController::class, 'heartbeat'])->name('exams.heartbeat')->whereNumber('id');
        Route::post('/exams/{id}/answers', [StudentExamController::class, 'saveAnswers'])->name('exams.save_answers')->whereNumber('id');
        Route::post('/exams/{id}/submit', [StudentExamController::class, 'submit'])->name('exams.submit')->whereNumber('id');
        Route::post('/exams/{id}/violation', [StudentExamController::class, 'logViolation'])->name('exams.violation')->whereNumber('id');
        Route::get('/attempts/{attempt}/livekit-token', [StudentExamController::class, 'livekitToken'])->name('exams.livekit_token')->whereNumber('attempt');
        Route::get('/attempts/{attempt}/signals/poll', [StudentExamController::class, 'pollSignals'])->name('exams.pollSignals')->whereNumber('attempt');
        Route::post('/attempts/{attempt}/signal', [StudentExamController::class, 'signal'])->name('exams.signal')->whereNumber('attempt');

        Route::get('/results', [StudentExamController::class, 'results'])->name('results.index');
        Route::get('/result/{attempt}', [StudentExamController::class, 'result'])->name('result')->whereNumber('attempt');
        Route::get('/result/{attempt}/marksheet', [StudentExamController::class, 'marksheet'])->name('marksheet')->whereNumber('attempt');
        Route::get('/marksheet/{attempt}/download', [StudentExamController::class, 'marksheet'])->name('marksheet.download')->whereNumber('attempt');
    });
});

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [AuthController::class, 'showAdminLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'adminLogin'])->middleware('throttle:web-login')->name('login.submit');
    Route::post('/send-otp', [AuthController::class, 'adminSendOtp'])->middleware('throttle:web-otp')->name('send.otp');
    Route::get('/verify-otp', [AuthController::class, 'showAdminVerifyOtpForm'])->name('otp.verify.form');
    Route::post('/verify-otp', [AuthController::class, 'adminVerifyOtp'])->middleware('throttle:web-otp')->name('verify.otp');
    Route::post('/send-mobile-otp', [AuthController::class, 'adminSendMobileOtp'])->middleware('throttle:web-otp')->name('send.mobile.otp');
    Route::post('/verify-mobile-otp', [AuthController::class, 'adminVerifyMobileOtp'])->middleware('throttle:web-otp')->name('verify.mobile.otp');
    Route::post('/logout', [AuthController::class, 'adminLogout'])->name('logout');

    Route::middleware(EnsurePortalSession::class.':admin')->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

        Route::get('/security-logs', [AdminSecurityLogController::class, 'index'])->name('security.logs');
        Route::get('/security-logs/export', [AdminSecurityLogController::class, 'export'])->name('security.logs.export');
        Route::get('/security-logs/students', [AdminSecurityLogController::class, 'studentIndex'])->name('security.student-logs');
        Route::get('/security-logs/students/export', [AdminSecurityLogController::class, 'studentExport'])->name('security.student-logs.export');

        Route::get('/notifications', [AdminNotificationController::class, 'index'])->name('notifications');
        Route::get('/notifications/unread-count', [AdminNotificationController::class, 'unreadCount'])->name('notifications.unreadCount');
        Route::get('/notifications/{notification}/read', [AdminNotificationController::class, 'readAndRedirect'])->name('notifications.readAndRedirect')->whereNumber('notification');
        Route::post('/notifications/mark-read', [AdminNotificationController::class, 'markAsRead'])->name('notifications.markRead');
        Route::post('/notifications/{notification}/mark-single-read', [AdminNotificationController::class, 'markSingleAsRead'])->name('notifications.markSingleRead')->whereNumber('notification');
        Route::post('/notifications/{notification}/mark-single-unread', [AdminNotificationController::class, 'markSingleAsUnread'])->name('notifications.markSingleUnread')->whereNumber('notification');
        Route::delete('/notifications/{notification}', [AdminNotificationController::class, 'destroy'])->name('notifications.destroy')->whereNumber('notification');
        Route::post('/notifications/sound-preference', [AdminNotificationController::class, 'updateSoundPreference'])->name('notifications.soundPreference.update');

        Route::get('/profile', [AdminProfileController::class, 'show'])->name('profile');
        Route::post('/profile/password-otp', [AdminProfileController::class, 'sendPasswordOtp'])->name('password.otp.send');
        Route::post('/profile/password-otp/resend', [AdminProfileController::class, 'resendPasswordOtp'])->name('password.otp.resend');
        Route::put('/profile/password', [AdminProfileController::class, 'updatePassword'])->name('password.update');

        Route::prefix('staff/create')->name('staff.create.')->group(function () {
            Route::get('step-1', [AdminStaffController::class, 'step1'])->name('step1');
            Route::post('step-1', [AdminStaffController::class, 'postStep1'])->name('postStep1');
            Route::get('step-2', [AdminStaffController::class, 'step2'])->name('step2');
            Route::post('step-2', [AdminStaffController::class, 'postStep2'])->name('postStep2');
            Route::get('step-3', [AdminStaffController::class, 'step3'])->name('step3');
            Route::post('step-3', [AdminStaffController::class, 'postStep3'])->name('postStep3');
            Route::get('review', [AdminStaffController::class, 'review'])->name('review');
            Route::post('submit', [AdminStaffController::class, 'submit'])->name('submit');
        });
        Route::get('/requests/staff', [AdminStaffController::class, 'requestsIndex'])->name('requests.staff.index');
        Route::get('/requests/staff/create', [AdminStaffController::class, 'createStaffRequest'])->name('requests.staff.create');
        Route::post('/requests/staff', [AdminStaffController::class, 'storeStaffRequest'])->name('requests.staff.store');
        Route::get('/staff', [AdminStaffController::class, 'index'])->name('staff.index');

        Route::get('/settings/school', [AdminSettingsController::class, 'school'])->name('settings.school');
        Route::put('/settings/school', [AdminSettingsController::class, 'updateSchool'])->name('settings.school.update');
        Route::get('/settings/exam-rules', [AdminSettingsController::class, 'examRules'])->name('settings.exam_rules');
        Route::put('/settings/exam-rules', [AdminSettingsController::class, 'updateExamRules'])->name('settings.exam_rules.update');
        Route::get('/settings/notifications', [AdminSettingsController::class, 'notifications'])->name('settings.notifications');
        Route::put('/settings/notifications', [AdminSettingsController::class, 'updateNotifications'])->name('settings.notifications.update');

        Route::get('/students/bulk-sample', [AdminStudentController::class, 'downloadSample'])->name('students.bulk_sample');
        Route::get('/students/bulk-create', [AdminStudentController::class, 'bulkCreate'])->name('students.bulk_create');
        Route::post('/students/bulk-store', [AdminStudentController::class, 'bulkStore'])->name('students.bulk_store');
        Route::get('/students/batch-assignment', [AdminStudentController::class, 'batchAssign'])->name('students.batch.assign');
        Route::post('/students/batch-assignment', [AdminStudentController::class, 'batchUpdate'])->name('students.batch.update');
        Route::get('/students', [AdminStudentController::class, 'index'])->name('students.index');
        Route::get('/students/create', [AdminStudentController::class, 'create'])->name('students.create');
        Route::post('/students', [AdminStudentController::class, 'store'])->name('students.store');
        Route::get('/students/{student}', [AdminStudentController::class, 'show'])->name('students.show')->whereNumber('student');
        Route::get('/students/{student}/edit', [AdminStudentController::class, 'edit'])->name('students.edit')->whereNumber('student');
        Route::put('/students/{student}', [AdminStudentController::class, 'update'])->name('students.update')->whereNumber('student');
        Route::delete('/students/{student}', [AdminStudentController::class, 'destroy'])->name('students.destroy')->whereNumber('student');

        Route::get('/questions/bulk-upload', [AdminQuestionController::class, 'bulkForm'])->name('questions.bulk.form');
        Route::get('/questions/bulk-sample', [AdminQuestionController::class, 'downloadSample'])->name('questions.bulk.sample');
        Route::post('/questions/bulk-upload', [AdminQuestionController::class, 'bulkUpload'])->name('questions.bulk.upload');
        Route::get('/questions', [AdminQuestionController::class, 'index'])->name('questions.index');
        Route::get('/questions/create', [AdminQuestionController::class, 'create'])->name('questions.create');
        Route::post('/questions', [AdminQuestionController::class, 'store'])->name('questions.store');
        Route::get('/questions/{question}/edit', [AdminQuestionController::class, 'edit'])->name('questions.edit')->whereNumber('question');
        Route::put('/questions/{question}', [AdminQuestionController::class, 'update'])->name('questions.update')->whereNumber('question');
        Route::delete('/questions/{question}', [AdminQuestionController::class, 'destroy'])->name('questions.destroy')->whereNumber('question');
        Route::get('/passages', [AdminQuestionController::class, 'passagesIndex'])->name('passages.index');
        Route::get('/passages/create', [AdminQuestionController::class, 'passagesCreate'])->name('passages.create');
        Route::post('/passages', [AdminQuestionController::class, 'passagesStore'])->name('passages.store');

        Route::get('/exams', [AdminExamController::class, 'index'])->name('exams.index');
        Route::get('/exams/create', [AdminExamController::class, 'create'])->name('exams.create');
        Route::post('/exams', [AdminExamController::class, 'store'])->name('exams.store');
        Route::get('/exams/{id}/setup', [AdminExamController::class, 'setup'])->name('exams.setup')->whereNumber('id');
        Route::get('/exams/{id}/questions', [AdminExamController::class, 'questions'])->name('exams.questions')->whereNumber('id');
        Route::post('/exams/{id}/questions', [AdminExamController::class, 'attachQuestions'])->name('exams.attach')->whereNumber('id');
        Route::get('/exams/{id}/schedule', [AdminExamController::class, 'schedule'])->name('exams.schedule')->whereNumber('id');
        Route::post('/exams/{id}/schedule', [AdminExamController::class, 'storeSchedule'])->name('exams.schedule.store')->whereNumber('id');
        Route::post('/exams/{id}/publish', [AdminExamController::class, 'publish'])->name('exams.publish')->whereNumber('id');
        Route::post('/exams/{id}/close', [AdminExamController::class, 'close'])->name('exams.close')->whereNumber('id');
        Route::get('/exams/{id}/monitor-blocks', [AdminExamController::class, 'monitorBlocksIndex'])->name('exams.monitor-blocks.index')->whereNumber('id');
        Route::post('/exams/{id}/monitor-blocks', [AdminExamController::class, 'monitorBlocksStore'])->name('exams.monitor-blocks.store')->whereNumber('id');
        Route::post('/exams/{id}/monitor-blocks/auto-assign', [AdminExamController::class, 'monitorBlocksAutoAssign'])->name('exams.monitor-blocks.auto-assign')->whereNumber('id');
        Route::put('/exams/{id}/monitor-blocks/{block}', [AdminExamController::class, 'monitorBlocksUpdate'])->name('exams.monitor-blocks.update')->whereNumber('id')->whereNumber('block');
        Route::delete('/exams/{id}/monitor-blocks/{block}', [AdminExamController::class, 'monitorBlocksDestroy'])->name('exams.monitor-blocks.destroy')->whereNumber('id')->whereNumber('block');
        Route::put('/exams/{id}/monitor-students/{student}/block', [AdminExamController::class, 'monitorStudentsMove'])->name('exams.monitor-students.move')->whereNumber('id')->whereNumber('student');
        Route::post('/exams/{id}/monitor-students/bulk-move', [AdminExamController::class, 'monitorStudentsBulkMove'])->name('exams.monitor-students.bulk-move')->whereNumber('id');
        Route::get('/exams/{id}/monitor', [AdminExamController::class, 'monitor'])->name('exams.monitor')->whereNumber('id');
        Route::get('/exams/{id}/monitor/data', [AdminExamController::class, 'monitorData'])->name('exams.monitor.data')->whereNumber('id');
        Route::get('/exams/{id}/registrations', [AdminRegistrationController::class, 'index'])->name('exams.registrations.index')->whereNumber('id');
        Route::get('/exams/{id}/registrations/create', [AdminRegistrationController::class, 'create'])->name('exams.registrations.create')->whereNumber('id');
        Route::post('/exams/{id}/registrations', [AdminRegistrationController::class, 'store'])->name('exams.registrations.store')->whereNumber('id');
        Route::post('/exams/{id}/registrations/from-students', [AdminRegistrationController::class, 'fromStudents'])->name('exams.registrations.from-students')->whereNumber('id');
        Route::get('/exams/{id}/registrations/bulk', [AdminRegistrationController::class, 'bulkCreate'])->name('exams.registrations.bulk')->whereNumber('id');
        Route::post('/exams/{id}/registrations/bulk', [AdminRegistrationController::class, 'bulkStore'])->name('exams.registrations.bulk.store')->whereNumber('id');
        Route::post('/exams/{id}/registrations/{registration}/slot', [AdminRegistrationController::class, 'assignSlot'])->name('exams.registrations.assign-slot')->whereNumber('id')->whereNumber('registration');
        Route::post('/exams/{id}/registrations/bulk-slot', [AdminRegistrationController::class, 'bulkAssignSlot'])->name('exams.registrations.bulk-slot')->whereNumber('id');
        Route::get('/exams/{id}/registrations/export', [AdminRegistrationController::class, 'export'])->name('exams.registrations.export')->whereNumber('id');
        Route::put('/exams/{id}/registration-settings', [AdminRegistrationController::class, 'updateSettings'])->name('exams.registrations.settings')->whereNumber('id');
        Route::post('/exams/{id}/registrations/{registration}/refund', [AdminRegistrationController::class, 'refund'])->name('exams.registrations.refund')->whereNumber('id')->whereNumber('registration');
        Route::get('/exams/{id}/slots', [AdminRegistrationController::class, 'slotsIndex'])->name('exams.slots.index')->whereNumber('id');
        Route::post('/exams/{id}/slots', [AdminRegistrationController::class, 'slotsStore'])->name('exams.slots.store')->whereNumber('id');
        Route::put('/exams/{id}/slots/{slot}', [AdminRegistrationController::class, 'slotsUpdate'])->name('exams.slots.update')->whereNumber('id')->whereNumber('slot');
        Route::delete('/exams/{id}/slots/{slot}', [AdminRegistrationController::class, 'slotsDestroy'])->name('exams.slots.destroy')->whereNumber('id')->whereNumber('slot');
        Route::get('/exams/{id}/edit', [AdminExamController::class, 'edit'])->name('exams.edit')->whereNumber('id');
        Route::put('/exams/{id}', [AdminExamController::class, 'update'])->name('exams.update')->whereNumber('id');
        Route::delete('/exams/{id}', [AdminExamController::class, 'destroy'])->name('exams.destroy')->whereNumber('id');
        Route::get('/exams/{id}', [AdminExamController::class, 'show'])->name('exams.show')->whereNumber('id');

        Route::get('/practice-exams', [AdminExamController::class, 'practice'])->name('exams.practice');
        Route::get('/practice-exams/{exam}/solution', [AdminExamController::class, 'solution'])->name('exams.solution')->whereNumber('exam');
        Route::get('/practice-solutions', [AdminExamController::class, 'practiceSolutions'])->name('exams.practice.solutions');

        Route::get('/results/pending', [AdminExamController::class, 'resultsPending'])->name('results.pending');
        Route::post('/results/{attempt}/approve', [AdminExamController::class, 'approveResult'])->name('results.approve')->whereNumber('attempt');
        Route::post('/results/{attempt}/reject', [AdminExamController::class, 'rejectResult'])->name('results.reject')->whereNumber('attempt');
        Route::get('/results/list', [AdminExamController::class, 'resultsList'])->name('results.list');
        Route::get('/exam-attempts', [AdminExamController::class, 'resultsAttempts'])->name('results.attempts');
        Route::get('/exam-attempt/{id}', [AdminExamController::class, 'viewAttempt'])->name('results.viewAttempt')->whereNumber('id');
        Route::post('/answer/{id}/correct', [AdminExamController::class, 'markAnswerCorrect'])->name('answer.correct')->whereNumber('id');
        Route::post('/answer/{id}/wrong', [AdminExamController::class, 'markAnswerWrong'])->name('answer.wrong')->whereNumber('id');

        Route::get('/live-exams', [AdminExamController::class, 'liveIndex'])->name('live-exams.index');
        Route::post('/attempts/{attemptId}/request-stream', [AdminExamController::class, 'requestStream'])->name('attempts.request_stream')->whereNumber('attemptId');
        Route::get('/attempts/{attemptId}/livekit-token', [AdminExamController::class, 'liveKitToken'])->name('attempts.livekit_token')->whereNumber('attemptId');
        Route::post('/attempts/{attemptId}/terminate', [AdminExamController::class, 'terminateAttempt'])->name('attempts.terminate')->whereNumber('attemptId');
        Route::post('/attempts/{attemptId}/extend', [AdminExamController::class, 'extendAttempt'])->name('attempts.extend')->whereNumber('attemptId');
        Route::post('/attempts/{attemptId}/force-submit', [AdminExamController::class, 'forceSubmitAttempt'])->name('attempts.force_submit')->whereNumber('attemptId');
        Route::prefix('stream')->name('stream.')->group(function () {
            Route::get('{streamId}/poll', [AdminExamController::class, 'streamPoll'])->name('poll');
            Route::post('{streamId}/signal', [AdminExamController::class, 'streamSignal'])->name('signal');
        });

        Route::prefix('reports')->name('reports.')->group(function () {
            Route::get('/', [AdminReportController::class, 'index'])->name('index');
            Route::get('exams', [AdminReportController::class, 'exams'])->name('exams');
            Route::get('exams/{id}', [AdminReportController::class, 'examDetail'])->name('exams.detail')->whereNumber('id');
            Route::get('exams/{id}/export', [AdminReportController::class, 'exportExamDetail'])->name('exams.detail.export')->whereNumber('id');
            Route::get('exams/{id}/violations', [AdminReportController::class, 'examViolations'])->name('exams.violations')->whereNumber('id');
            Route::get('exams/{id}/violations/export', [AdminReportController::class, 'exportExamViolations'])->name('exams.violations.export')->whereNumber('id');
            Route::get('violations/{violation}/snapshot/{kind}', [AdminReportController::class, 'violationSnapshot'])->name('exams.violations.snapshot')->whereNumber('violation');
            Route::get('violation-terminations', [AdminReportController::class, 'violationTerminations'])->name('violation-terminations');
            Route::get('violation-terminations/export', [AdminReportController::class, 'exportViolationTerminations'])->name('violation-terminations.export');
            Route::get('violation-terminations/{attempt}/evidence', [AdminReportController::class, 'downloadViolationEvidence'])->name('violation-terminations.evidence')->whereNumber('attempt');
            Route::get('violation-terminations/{attempt}', [AdminReportController::class, 'violationTerminationDetail'])->name('violation-terminations.detail')->whereNumber('attempt');
            Route::get('analytics', [AdminReportController::class, 'analytics'])->name('analytics');
        });

        Route::get('/elearning', [AdminElearningController::class, 'index'])->name('elearning.index');
        Route::get('/elearning/create', [AdminElearningController::class, 'create'])->name('elearning.create');
        Route::post('/elearning/store', [AdminElearningController::class, 'store'])->name('elearning.store');
        Route::get('/elearning/{id}/edit', [AdminElearningController::class, 'edit'])->name('elearning.edit')->whereNumber('id');
        Route::put('/elearning/{id}', [AdminElearningController::class, 'update'])->name('elearning.update')->whereNumber('id');
        Route::delete('/elearning/{id}', [AdminElearningController::class, 'destroy'])->name('elearning.destroy')->whereNumber('id');
    });
});

Route::prefix('superadmin')->name('superadmin.')->group(function () {
    Route::get('/login', [AuthController::class, 'showSuperAdminLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'superAdminLogin'])->middleware('throttle:web-login')->name('login.submit');
    Route::get('/login-otp', [AuthController::class, 'showSuperAdminOtpForm'])->name('otp.form');
    Route::post('/login-otp', [AuthController::class, 'superAdminSendOtp'])->middleware('throttle:web-otp')->name('otp.send');
    Route::get('/verify-otp', [AuthController::class, 'showSuperAdminVerifyOtpForm'])->name('otp.verify.form');
    Route::post('/verify-otp', [AuthController::class, 'superAdminVerifyOtp'])->middleware('throttle:web-otp')->name('otp.verify');
    Route::post('/send-mobile-otp', [AuthController::class, 'superAdminSendMobileOtp'])->middleware('throttle:web-otp')->name('send-mobile-otp');
    Route::post('/verify-mobile-otp', [AuthController::class, 'superAdminVerifyMobileOtp'])->middleware('throttle:web-otp')->name('verify-mobile-otp');
    Route::post('/logout', [AuthController::class, 'superAdminLogout'])->name('logout');

    Route::middleware(EnsurePortalSession::class.':superadmin')->group(function () {
        Route::get('/dashboard', [SuperAdminDashboardController::class, 'index'])->name('dashboard');

        Route::get('/security-logs', [SuperAdminSecurityLogController::class, 'index'])->name('security.logs');
        Route::get('/security-logs/export', [SuperAdminSecurityLogController::class, 'export'])->name('security.logs.export');

        Route::prefix('schools')->name('schools.')->group(function () {
            Route::get('/', [SuperAdminSchoolController::class, 'index'])->name('index');
            Route::get('/analytics', [SuperAdminSchoolController::class, 'analytics'])->name('analytics');
            Route::get('/suspension', [SuperAdminSchoolController::class, 'suspension'])->name('suspension');
            Route::post('/{school}/toggle-suspension', [SuperAdminSchoolController::class, 'toggleSuspension'])->name('toggle-suspension')->whereNumber('school');
            Route::get('/create', [SuperAdminSchoolController::class, 'create'])->name('create');
            Route::post('/store', [SuperAdminSchoolController::class, 'store'])->name('store');
            Route::get('/{school}/create-admin', [SuperAdminSchoolController::class, 'createAdmin'])->name('create-admin')->whereNumber('school');
            Route::post('/{school}/admin-store', [SuperAdminSchoolController::class, 'storeAdmin'])->name('admin-store')->whereNumber('school');
            Route::get('/{school}/edit', [SuperAdminSchoolController::class, 'edit'])->name('edit')->whereNumber('school');
            Route::put('/{school}', [SuperAdminSchoolController::class, 'update'])->name('update')->whereNumber('school');
            Route::get('/{school}/payment-credentials', [SuperAdminSchoolController::class, 'paymentCredentials'])->name('payment-credentials')->whereNumber('school');
            Route::put('/{school}/payment-credentials', [SuperAdminSchoolController::class, 'updatePaymentCredentials'])->name('payment-credentials.update')->whereNumber('school');
            Route::get('/{school}/edit-admin', [SuperAdminSchoolController::class, 'editAdmin'])->name('edit-admin')->whereNumber('school');
            Route::put('/{school}/admin-update/{admin}', [SuperAdminSchoolController::class, 'updateAdmin'])->name('admin-update')->whereNumber('school')->whereNumber('admin');
        });

        Route::prefix('contracts')->name('contracts.')->group(function () {
            Route::get('/', [SuperAdminContractController::class, 'index'])->name('index');
            Route::get('/create', [SuperAdminContractController::class, 'create'])->name('create');
            Route::post('/', [SuperAdminContractController::class, 'store'])->name('store');
            Route::get('/{contract}', [SuperAdminContractController::class, 'show'])->name('show')->whereNumber('contract');
            Route::put('/{contract}', [SuperAdminContractController::class, 'update'])->name('update')->whereNumber('contract');
            Route::post('/{contract}/activate', [SuperAdminContractController::class, 'activate'])->name('activate')->whereNumber('contract');
            Route::post('/{contract}/suspend', [SuperAdminContractController::class, 'suspend'])->name('suspend')->whereNumber('contract');
            Route::post('/{contract}/renew', [SuperAdminContractController::class, 'renew'])->name('renew')->whereNumber('contract');
        });

        Route::prefix('admins')->name('admins.')->group(function () {
            Route::get('/', [SuperAdminAdminController::class, 'index'])->name('index');
            Route::get('/create', [SuperAdminAdminController::class, 'create'])->name('create');
            Route::post('/', [SuperAdminAdminController::class, 'store'])->name('store');
            Route::get('/{admin}/edit', [SuperAdminAdminController::class, 'edit'])->name('edit')->whereNumber('admin');
            Route::put('/{admin}', [SuperAdminAdminController::class, 'update'])->name('update')->whereNumber('admin');
        });

        Route::prefix('sub-superadmins')->name('sub-superadmins.')->group(function () {
            Route::get('/', [SuperAdminSubSuperAdminController::class, 'index'])->name('index');
            Route::get('/create', [SuperAdminSubSuperAdminController::class, 'create'])->name('create');
            Route::post('/', [SuperAdminSubSuperAdminController::class, 'store'])->name('store');
            Route::get('/{subSuperAdmin}/edit', [SuperAdminSubSuperAdminController::class, 'edit'])->name('edit')->whereNumber('subSuperAdmin');
            Route::put('/{subSuperAdmin}', [SuperAdminSubSuperAdminController::class, 'update'])->name('update')->whereNumber('subSuperAdmin');
        });

        Route::prefix('staff-requests')->name('staff-requests.')->group(function () {
            Route::get('/', [SuperAdminStaffRequestController::class, 'index'])->name('index');
            Route::get('/{staffRequest}', [SuperAdminStaffRequestController::class, 'show'])->name('show')->whereNumber('staffRequest');
            Route::post('/{staffRequest}/approve', [SuperAdminStaffRequestController::class, 'approve'])->name('approve')->whereNumber('staffRequest');
            Route::post('/{staffRequest}/reject', [SuperAdminStaffRequestController::class, 'reject'])->name('reject')->whereNumber('staffRequest');
        });

        Route::prefix('admin-requests')->name('admin-requests.')->group(function () {
            Route::get('/', [SuperAdminAdminRequestController::class, 'index'])->name('index');
            Route::post('/{adminRequest}/action', [SuperAdminAdminRequestController::class, 'action'])->name('action')->whereNumber('adminRequest');
        });

        Route::prefix('students')->name('students.')->group(function () {
            Route::get('/', [SuperAdminStudentController::class, 'index'])->name('index');
            Route::post('/bulk-action', [SuperAdminStudentController::class, 'bulkAction'])->name('bulk-action');
            Route::get('/{id}', [SuperAdminStudentController::class, 'show'])->name('show')->whereNumber('id');
            Route::post('/{id}/status', [SuperAdminStudentController::class, 'toggleStatus'])->name('toggle-status')->whereNumber('id');
            Route::post('/{id}/transfer', [SuperAdminStudentController::class, 'transfer'])->name('transfer')->whereNumber('id');
            Route::post('/{id}/reset-exam', [SuperAdminStudentController::class, 'resetExam'])->name('reset-exam')->whereNumber('id');
        });

        Route::prefix('exams')->name('exams.')->group(function () {
            Route::get('/', [SuperAdminExamController::class, 'index'])->name('index');
            Route::get('/violation-summary', [SuperAdminExamController::class, 'violationSummary'])->name('violation-summary');
            Route::get('/{id}/monitor', [SuperAdminExamController::class, 'monitor'])->name('monitor')->whereNumber('id');
            Route::get('/{id}/monitor/data', [SuperAdminExamController::class, 'monitorData'])->name('monitor.data')->whereNumber('id');
            Route::get('/{id}/monitor-blocks', [SuperAdminExamController::class, 'monitorBlocksIndex'])->name('monitor-blocks.index')->whereNumber('id');
            Route::post('/{id}/monitor-blocks', [SuperAdminExamController::class, 'monitorBlocksStore'])->name('monitor-blocks.store')->whereNumber('id');
            Route::post('/{id}/monitor-blocks/auto-assign', [SuperAdminExamController::class, 'monitorBlocksAutoAssign'])->name('monitor-blocks.auto-assign')->whereNumber('id');
            Route::put('/{id}/monitor-blocks/{block}', [SuperAdminExamController::class, 'monitorBlocksUpdate'])->name('monitor-blocks.update')->whereNumber('id')->whereNumber('block');
            Route::delete('/{id}/monitor-blocks/{block}', [SuperAdminExamController::class, 'monitorBlocksDestroy'])->name('monitor-blocks.destroy')->whereNumber('id')->whereNumber('block');
            Route::put('/{id}/monitor-students/{student}/block', [SuperAdminExamController::class, 'monitorStudentsMove'])->name('monitor-students.move')->whereNumber('id')->whereNumber('student');
            Route::post('/{id}/monitor-students/bulk-move', [SuperAdminExamController::class, 'monitorStudentsBulkMove'])->name('monitor-students.bulk-move')->whereNumber('id');
            Route::get('/{id}', [SuperAdminExamController::class, 'show'])->name('show')->whereNumber('id');
        });

        Route::get('/notifications', [SuperAdminNotificationController::class, 'index'])->name('notifications.index');
        Route::get('/notifications/unread-count', [SuperAdminNotificationController::class, 'unreadCount'])->name('notifications.unreadCount');
        Route::get('/notifications/{notification}/read', [SuperAdminNotificationController::class, 'readAndRedirect'])->name('notifications.readAndRedirect')->whereNumber('notification');
        Route::post('/notifications/mark-read', [SuperAdminNotificationController::class, 'markAsRead'])->name('notifications.markRead');
        Route::post('/notifications/{notification}/mark-single-read', [SuperAdminNotificationController::class, 'markSingleAsRead'])->name('notifications.markSingleRead')->whereNumber('notification');
        Route::post('/notifications/{notification}/mark-single-unread', [SuperAdminNotificationController::class, 'markSingleAsUnread'])->name('notifications.markSingleUnread')->whereNumber('notification');
        Route::delete('/notifications/{notification}', [SuperAdminNotificationController::class, 'destroy'])->name('notifications.destroy')->whereNumber('notification');
        Route::post('/notifications/sound-preference', [SuperAdminNotificationController::class, 'updateSoundPreference'])->name('notifications.soundPreference.update');

        Route::get('/profile', [SuperAdminProfileController::class, 'show'])->name('profile');
        Route::post('/profile/password-otp', [SuperAdminProfileController::class, 'sendPasswordOtp'])->name('password.otp.send');
        Route::post('/profile/password-otp/resend', [SuperAdminProfileController::class, 'resendPasswordOtp'])->name('password.otp.resend');
        Route::put('/profile/password', [SuperAdminProfileController::class, 'updatePassword'])->name('password.update');

        Route::get('/roles-permissions', [SuperAdminRolesPermissionController::class, 'edit'])->name('roles-permissions.index');
        Route::put('/roles-permissions', [SuperAdminRolesPermissionController::class, 'update'])->name('roles-permissions.update');

        Route::prefix('reports')->name('reports.')->group(function () {
            Route::get('/exams', [SuperAdminReportController::class, 'exams'])->name('exams');
            Route::get('/analytics', [SuperAdminReportController::class, 'analytics'])->name('analytics');
            Route::get('/violations', [SuperAdminReportController::class, 'violations'])->name('violations');
            Route::get('/schools', [SuperAdminReportController::class, 'schools'])->name('schools');
        });

        Route::prefix('settings')->name('settings.')->group(function () {
            Route::get('/exam-rules', [SuperAdminSettingsController::class, 'examRules'])->name('exam-rules');
            Route::put('/exam-rules', [SuperAdminSettingsController::class, 'updateExamRules'])->name('exam-rules.update');
            Route::get('/proctoring-settings', [SuperAdminSettingsController::class, 'proctoring'])->name('proctoring-settings');
            Route::put('/proctoring-settings', [SuperAdminSettingsController::class, 'updateProctoring'])->name('proctoring-settings.update');
            Route::get('/camera-rules', [SuperAdminSettingsController::class, 'cameraRules'])->name('camera-rules');
            Route::put('/camera-rules', [SuperAdminSettingsController::class, 'updateCameraRules'])->name('camera-rules.update');
            Route::get('/anti-cheat-settings', [SuperAdminSettingsController::class, 'antiCheat'])->name('anti-cheat-settings');
            Route::put('/anti-cheat-settings', [SuperAdminSettingsController::class, 'updateAntiCheat'])->name('anti-cheat-settings.update');
            Route::get('/notification-templates', [SuperAdminSettingsController::class, 'notificationTemplates'])->name('notification-templates');
            Route::put('/notification-templates', [SuperAdminSettingsController::class, 'updateNotificationTemplates'])->name('notification-templates.update');
            Route::get('/system', [SuperAdminSettingsController::class, 'system'])->name('system');
            Route::put('/system', [SuperAdminSettingsController::class, 'updateSystem'])->name('system.update');
            Route::post('/system/test-mail', [SuperAdminSettingsController::class, 'testMail'])->name('system.test-mail');
            Route::get('/welcome-portal-links', [SuperAdminSettingsController::class, 'welcomePortalLinks'])->name('welcome-portal-links');
            Route::put('/welcome-portal-links', [SuperAdminSettingsController::class, 'updateWelcomePortalLinks'])->name('welcome-portal-links.update');
        });
    });
});
