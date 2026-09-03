<?php

use App\Http\Controllers\Admin\AdminResultController;
use App\Http\Controllers\Admin\AttemptControlController;
use App\Http\Controllers\Admin\ElearningController;
use App\Http\Controllers\Admin\PassageController;
use App\Http\Controllers\Student\StudentElearningController;
use App\Models\Admin;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Redis;

// System, Utility, General
use App\Http\Controllers\DemoRequestController;

// Admin Controllers
use App\Http\Controllers\Admin\Auth\LoginController as AdminLoginController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\AdminSecurityLogController;
use App\Http\Controllers\Admin\ExamController as AdminExamController;
use App\Http\Controllers\Admin\ExamMonitorBlockController as AdminExamMonitorBlockController;
use App\Http\Controllers\Admin\ExamScheduleController as AdminExamScheduleController;
use App\Http\Controllers\Admin\QuestionController;
use App\Http\Controllers\Admin\RequestController as AdminRequestController;
use App\Http\Controllers\Admin\StaffRequestController;
use App\Http\Controllers\Admin\StudentController as AdminStudentController;
use App\Http\Controllers\Admin\LiveMonitorController as AdminLiveMonitorController;
use App\Http\Controllers\Admin\AttemptControlController as AdminAttemptControlController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\NotificationController as AdminNotificationController;
use App\Http\Controllers\Admin\ProfileController as AdminProfileController;
use App\Http\Controllers\Admin\SupportController as AdminSupportController;

// Student Controllers
use App\Http\Controllers\Student\Auth\LoginController as StudentLoginController;
use App\Http\Controllers\Student\DashboardController as StudentDashboardController;
use App\Http\Controllers\Student\ExamController as StudentExamController;
use App\Http\Controllers\Student\ProfileController as StudentProfileController;
use App\Http\Controllers\Student\SupportController as StudentSupportController;
use App\Http\Controllers\Student\NotificationController as StudentNotificationController;

// SuperAdmin Controllers
use App\Http\Controllers\SuperAdmin\AdminController;
use App\Http\Controllers\SuperAdmin\AdminRequestController as SuperAdminAdminRequestController;
use App\Http\Controllers\SuperAdmin\Auth\LoginController as SuperAdminLoginController;
use App\Http\Controllers\SuperAdmin\DashboardController as SuperAdminDashboardController;
use App\Http\Controllers\SuperAdmin\RolePermissionController as SuperAdminRolePermissionController;
use App\Http\Controllers\SuperAdmin\SchoolInsightsController;
use App\Http\Controllers\SuperAdmin\SchoolController;
use App\Http\Controllers\SuperAdmin\SecurityLogController;
use App\Http\Controllers\SuperAdmin\StaffRequestController as SuperAdminStaffRequestController;
use App\Http\Controllers\SuperAdmin\StudentController as SuperAdminStudentController;
use App\Http\Controllers\SuperAdmin\ExamController as SuperAdminExamController;
use App\Http\Controllers\SuperAdmin\ExamMonitorBlockController as SuperAdminExamMonitorBlockController;
use App\Http\Controllers\SuperAdmin\LiveMonitorController as SuperAdminLiveMonitorController;
use App\Http\Controllers\SuperAdmin\AttemptControlController as SuperAdminAttemptControlController;
use App\Http\Controllers\SuperAdmin\NotificationController as SuperAdminNotificationController;
use App\Http\Controllers\SuperAdmin\ExamRulesController as SuperAdminExamRulesController;
use App\Http\Controllers\SuperAdmin\ProfileController as SuperAdminProfileController;
use App\Http\Controllers\SuperAdmin\SupportController as SuperAdminSupportController;
use App\Http\Controllers\SuperAdmin\ReportController as SuperAdminReportController;
use App\Http\Controllers\SuperAdmin\SubSuperAdminController;
use App\Http\Controllers\SuperAdmin\SystemSettingsController;

Route::get('/health', function () {
    $redis = 'skipped';
    try {
        if (config('cache.default') === 'redis' || config('session.driver') === 'redis') {
            Redis::connection('default')->ping();
            $redis = 'ok';
        }
    } catch (\Throwable $e) {
        $redis = 'error';
    }

    return response()->json([
        'status' => 'ok',
        'service' => 'frontend',
        'version' => config('app.version', '1.0.0'),
        'cache' => config('cache.default'),
        'redis' => $redis,
    ]);
});

// =========================
// System Utility Routes
// =========================
Route::middleware(['auth:superadmin', 'superadmin.section:settings', 'throttle:2,1'])->group(function () {
Route::match(['get', 'post'], '/clear-cache', function () {
    Artisan::call('cache:clear');
    Artisan::call('config:clear');
    Artisan::call('route:clear');
    Artisan::call('view:clear');
    return "All caches cleared successfully!";
})->name('clear.cache');

Route::get('/redis-health', function () {
    abort_unless(app()->environment(['local', 'staging']), 403, 'Unauthorized.');

    $cacheKey = 'redis_health_check';
    $cacheValue = 'ok_' . now()->timestamp;

    Cache::put($cacheKey, $cacheValue, now()->addMinute());

    return response()->json([
        'status' => 'ok',
        'redis_ping' => Redis::connection('default')->ping(),
        'cache_store' => config('cache.default'),
        'session_driver' => config('session.driver'),
        'queue_connection' => config('queue.default'),
        'cache_connection' => config('cache.stores.redis.connection'),
        'session_connection' => config('session.connection'),
        'queue_redis_connection' => config('queue.connections.redis.connection'),
        'cache_roundtrip' => Cache::get($cacheKey),
        'timestamp' => now()->toDateTimeString(),
    ]);
})->name('redis.health');

// for storage link
Route::match(['get', 'post'], '/storage-link', function () {
    Artisan::call('storage:link');
    return 'storage:link executed successfully';
});
});

Route::get('/', [\App\Http\Controllers\WelcomeController::class, 'index'])->name('welcome');

// Landing page section routes
Route::redirect('/features', '/#features')->name('features');
Route::redirect('/workflow', '/#workflow')->name('workflow');
Route::redirect('/about', '/#about')->name('about');
Route::redirect('/faq', '/#faq')->name('faq');
Route::redirect('/contact', '/#contact')->name('contact');

Route::view('/e-leaning', 'e-leaning')->name('e-leaning');
Route::redirect('/e-learning', '/e-leaning')->name('e-learning');

Route::prefix('documentation')->name('documentation.')->group(function () {
    Route::view('/', 'document.index')->name('index');
    Route::view('/project', 'document.project-documentation')->name('project');
    Route::view('/user-docs', 'document.user-docs')->name('user');
});

Route::post('/request-demo', [DemoRequestController::class, 'store'])->name('request.demo');

// Public Olympiad Registration
Route::prefix('olympiad')->name('olympiad.')->middleware('throttle:60,1')->group(function () {
    Route::get('success/{resumeToken}', [\App\Http\Controllers\OlympiadRegistrationController::class, 'success'])->name('success');
    Route::get('status/{resumeToken}', [\App\Http\Controllers\OlympiadRegistrationController::class, 'status'])->name('status');
    Route::get('check-status', [\App\Http\Controllers\OlympiadRegistrationController::class, 'checkStatusForm'])->name('status.check');
    Route::post('check-status', [\App\Http\Controllers\OlympiadRegistrationController::class, 'checkStatusLookup'])->name('status.check.submit');
    Route::get('payment/cashfree/return/{resumeToken}', [\App\Http\Controllers\OlympiadRegistrationController::class, 'cashfreeReturn'])->name('payment.cashfree.return');
    Route::get('payment/paypal/return/{resumeToken}', [\App\Http\Controllers\OlympiadRegistrationController::class, 'paypalReturn'])->name('payment.paypal.return');
    Route::post('{token}/status/lookup', [\App\Http\Controllers\OlympiadRegistrationController::class, 'lookupStatus'])->name('status.lookup');
    Route::get('{token}', [\App\Http\Controllers\OlympiadRegistrationController::class, 'show'])->name('register');
    Route::post('{token}/check', [\App\Http\Controllers\OlympiadRegistrationController::class, 'checkContact'])->name('check');
    Route::post('{token}/step1', [\App\Http\Controllers\OlympiadRegistrationController::class, 'saveStep1'])->name('step1');
    Route::get('{token}/preview', [\App\Http\Controllers\OlympiadRegistrationController::class, 'preview'])->name('preview');
    Route::post('{token}/preview', [\App\Http\Controllers\OlympiadRegistrationController::class, 'confirmPreview'])->name('preview.confirm');
    Route::get('{token}/payment', [\App\Http\Controllers\OlympiadRegistrationController::class, 'payment'])->name('payment');
    Route::post('{token}/payment/order', [\App\Http\Controllers\OlympiadRegistrationController::class, 'createPaymentOrder'])->name('payment.order');
    Route::post('{token}/payment/verify', [\App\Http\Controllers\OlympiadRegistrationController::class, 'verifyPayment'])->name('payment.verify');
    Route::post('{token}/payment/failed', [\App\Http\Controllers\OlympiadRegistrationController::class, 'paymentFailed'])->name('payment.failed');
});


// SuperAdmin Routes
Route::prefix('superadmin')->name('superadmin.')->group(function () {

    // Incomplete section root → login (or dashboard if already signed in)
    Route::get('/', function () {
        return Auth::guard('superadmin')->check()
            ? redirect()->route('superadmin.dashboard')
            : redirect()->route('superadmin.login');
    })->name('home');

    // -- Guest SuperAdmin (Authentication) --
    Route::middleware('guest:superadmin')->group(function () {
        Route::get('login', [SuperAdminLoginController::class, 'showLoginForm'])->name('login');
        Route::post('login', [SuperAdminLoginController::class, 'login'])->middleware('throttle:5,1')->name('login.submit');
        Route::get('login-otp', [SuperAdminLoginController::class, 'showOtpForm'])->name('otp.form');
        Route::post('login-otp', [SuperAdminLoginController::class, 'sendOtp'])->middleware('throttle:3,1')->name('otp.send');
        Route::get('verify-otp', [SuperAdminLoginController::class, 'showVerifyOtpForm'])->name('otp.verify.form');
        Route::post('verify-otp', [SuperAdminLoginController::class, 'verifyOtp'])->middleware('throttle:5,1')->name('otp.verify');
        Route::post('send-mobile-otp', [SuperAdminLoginController::class, 'sendMobileOtp'])->middleware('throttle:3,1');
        Route::post('verify-mobile-otp', [SuperAdminLoginController::class, 'verifyMobileOtp'])->middleware('throttle:5,1');
    });

    // -- Authenticated SuperAdmin Area --
    Route::middleware('auth:superadmin')->group(function () {

        // ---- SuperAdmin Session & Dashboard ----
        Route::post('logout', [SuperAdminLoginController::class, 'logout'])->name('logout');
        Route::middleware('superadmin.section:dashboard')->group(function () {
            Route::get('dashboard', [SuperAdminDashboardController::class, 'index'])->name('dashboard');
        });

        // ---- Security Logs ----
        Route::middleware('superadmin.section:logs')->group(function () {
            Route::get('security-logs', [SecurityLogController::class, 'index'])->name('security.logs');
            Route::get('security-logs/export', [SecurityLogController::class, 'export'])->name('security.logs.export');
        });

        // ---- School Management ----
        Route::middleware('superadmin.section:schools')->prefix('schools')->name('schools.')->group(function () {
            Route::get('/', [SchoolController::class, 'index'])->name('index');
            Route::get('analytics', [SchoolController::class, 'analytics'])->name('analytics');
            // Incomplete / unknown insight paths → School Analytics hub (avoid bare 404)
            Route::redirect('insights', '/superadmin/schools/analytics')->name('insights');
            Route::get('insights/olympiad', [SchoolInsightsController::class, 'olympiad'])->name('insights.olympiad');
            Route::get('insights/health', [SchoolInsightsController::class, 'health'])->name('insights.health');
            Route::get('insights/integrity', [SchoolInsightsController::class, 'integrity'])->name('insights.integrity');
            Route::get('insights/exam-usage', [SchoolInsightsController::class, 'examUsage'])->name('insights.exam-usage');
            Route::get('insights/{any}', fn () => redirect()->route('superadmin.schools.analytics'))
                ->where('any', '.*')
                ->name('insights.fallback');
            Route::get('analytics/{school}', fn ($school) => redirect()->route('superadmin.schools.360', ['school' => $school]))->name('analytics.show');
            Route::get('suspension', [SchoolController::class, 'suspension'])->name('suspension');
            Route::post('{school}/toggle-suspension', [SchoolController::class, 'toggleSuspension'])->name('toggle-suspension');
            Route::get('create', [SchoolController::class, 'create'])->name('create');
            Route::post('store', [SchoolController::class, 'store'])->name('store');
            Route::get('{school}/360', [SchoolInsightsController::class, 'school360'])->name('360');
            Route::post('{school}/olympiad/bulk-assign-slots', [SchoolInsightsController::class, 'bulkAssignPaidNoSlot'])->name('olympiad.bulk-assign-slots');
            Route::get('{school}/create-admin', [SchoolController::class, 'createAdmin'])->name('create-admin');
            Route::post('{school}/admin-store', [AdminController::class, 'storeSchoolAdmin'])->name('admin-store');
            Route::get('{school}', [SchoolController::class, 'show'])->name('show');
            Route::get('{school}/edit', [SchoolController::class, 'edit'])->name('edit');
            Route::put('{school}', [SchoolController::class, 'update'])->name('update');
            Route::get('{school}/payment-credentials', [\App\Http\Controllers\SuperAdmin\SchoolPaymentCredentialController::class, 'edit'])->name('payment-credentials');
            Route::put('{school}/payment-credentials', [\App\Http\Controllers\SuperAdmin\SchoolPaymentCredentialController::class, 'update'])->name('payment-credentials.update');
            Route::get('{school}/edit-admin', [SchoolController::class, 'editAdmin'])->name('edit-admin');
            Route::put('{school}/admin-update/{admin}', [AdminController::class, 'updateSchoolAdmin'])->name('admin-update');
        });

        // ---- Admin Management ----
        Route::middleware('superadmin.section:admins')->prefix('admins')->name('admins.')->group(function () {
            Route::get('/', [AdminController::class, 'index'])->name('index');
            Route::get('create', [AdminController::class, 'create'])->name('create');
            Route::post('/', [AdminController::class, 'store'])->name('store');
            Route::get('{admin}', [AdminController::class, 'show'])->name('show')->whereNumber('admin');
            Route::get('{admin}/edit', [AdminController::class, 'edit'])->name('edit')->whereNumber('admin');
            Route::put('{admin}', [AdminController::class, 'update'])->name('update')->whereNumber('admin');
            Route::post('{admin}/toggle-status', [AdminController::class, 'toggleStatus'])->name('toggle-status')->whereNumber('admin');
        });

        // ---- Sub Super Admin Management ----
        Route::middleware('superadmin.section:sub_superadmins')->prefix('sub-superadmins')->name('sub-superadmins.')->group(function () {
            Route::get('/', [SubSuperAdminController::class, 'index'])->name('index');
            Route::get('create', [SubSuperAdminController::class, 'create'])->name('create');
            Route::post('/', [SubSuperAdminController::class, 'store'])->name('store');
            Route::get('{subSuperAdmin}', [SubSuperAdminController::class, 'show'])->name('show');
            Route::get('{subSuperAdmin}/edit', [SubSuperAdminController::class, 'edit'])->name('edit');
            Route::put('{subSuperAdmin}', [SubSuperAdminController::class, 'update'])->name('update');
            Route::post('{subSuperAdmin}/toggle-status', [SubSuperAdminController::class, 'toggleStatus'])->name('toggle-status');
        });

        // ---- Staff Requests Management ----
        Route::middleware('superadmin.section:admins')->prefix('staff-requests')->name('staff-requests.')->group(function () {
            Route::get('/', [SuperAdminStaffRequestController::class, 'index'])->name('index');
            Route::get('{staffRequest}', [SuperAdminStaffRequestController::class, 'show'])->name('show');
            Route::post('{staffRequest}/approve', [SuperAdminStaffRequestController::class, 'approve'])->name('approve');
            Route::post('{staffRequest}/reject', [SuperAdminStaffRequestController::class, 'reject'])->name('reject');
        });

        // ---- Admin Requests ----
        Route::middleware('superadmin.section:admins')->prefix('admin-requests')->name('admin-requests.')->group(function () {
            Route::get('/', [SuperAdminAdminRequestController::class, 'index'])->name('index');
            Route::post('{adminRequest}/action', [SuperAdminAdminRequestController::class, 'action'])->name('action');
        });

        // ---- Student Management ----
        Route::middleware('superadmin.section:students')->prefix('students')->name('students.')->group(function () {
            Route::get('/', [SuperAdminStudentController::class, 'index'])->name('index');
            Route::get('{id}', [SuperAdminStudentController::class, 'show'])->name('show');
            Route::post('{id}/status', [SuperAdminStudentController::class, 'toggleStatus'])->name('toggle-status');
            Route::post('{id}/transfer', [SuperAdminStudentController::class, 'transfer'])->name('transfer');
            Route::post('{id}/reset-exam', [SuperAdminStudentController::class, 'resetExam'])->name('reset-exam');
            Route::post('bulk-action', [SuperAdminStudentController::class, 'bulkAction'])->name('bulk-action');
        });

        // ---- Exam Management ----
        Route::prefix('exams')->name('exams.')->group(function () {
            Route::middleware('superadmin.section:exams,live_monitoring')->group(function () {
                Route::get('/', [SuperAdminExamController::class, 'index'])->name('index');
            });

            Route::middleware('superadmin.section:exams')->group(function () {
                Route::get('/violation-summary', [SuperAdminExamController::class, 'violationSummary'])->name('violation-summary');
                Route::get('/{id}', [SuperAdminExamController::class, 'show'])->name('show');
                Route::post('{id}/force-close', [SuperAdminExamController::class, 'forceClose'])->name('force-close');
                Route::get('{id}/monitor-blocks', [SuperAdminExamMonitorBlockController::class, 'index'])->name('monitor-blocks.index');
                Route::post('{id}/monitor-blocks', [SuperAdminExamMonitorBlockController::class, 'store'])->name('monitor-blocks.store');
                Route::post('{id}/monitor-blocks/auto-assign', [SuperAdminExamMonitorBlockController::class, 'autoAssign'])->name('monitor-blocks.auto-assign');
                Route::put('{id}/monitor-blocks/{block}', [SuperAdminExamMonitorBlockController::class, 'update'])->name('monitor-blocks.update');
                Route::delete('{id}/monitor-blocks/{block}', [SuperAdminExamMonitorBlockController::class, 'destroy'])->name('monitor-blocks.destroy');
                Route::put('{id}/monitor-attempts/{attempt}/block', [SuperAdminExamMonitorBlockController::class, 'moveAttempt'])->name('monitor-attempts.move');
                Route::put('{id}/monitor-students/{student}/block', [SuperAdminExamMonitorBlockController::class, 'moveStudent'])->name('monitor-students.move');
                Route::post('{id}/monitor-students/bulk-move', [SuperAdminExamMonitorBlockController::class, 'bulkMoveStudents'])->name('monitor-students.bulk-move');
            });

            Route::middleware('superadmin.section:live_monitoring')->group(function () {
                Route::get('/{id}/monitor', [SuperAdminLiveMonitorController::class, 'index'])->name('monitor');
                Route::get('/{id}/monitor/data', [SuperAdminLiveMonitorController::class, 'data'])->name('monitor.data');
            });
        });

        // ---- WebRTC & Controls (Attempts) ----
        Route::middleware('superadmin.section:live_monitoring')->prefix('attempts')->name('attempts.')->group(function () {
            Route::post('{attemptId}/request-stream', [SuperAdminLiveMonitorController::class, 'requestStream'])->name('request_stream');
            Route::get('{attemptId}/livekit-token', [SuperAdminLiveMonitorController::class, 'liveKitToken'])->name('livekit_token');
            Route::post('{attemptId}/terminate', [SuperAdminAttemptControlController::class, 'terminate'])->name('terminate');
            Route::post('{attemptId}/extend', [SuperAdminAttemptControlController::class, 'extendTime'])->name('extend');
            Route::post('{attemptId}/force-submit', [SuperAdminAttemptControlController::class, 'forceSubmit'])->name('force_submit');
        });

        // ---- WebRTC Signaling Streams ----
        Route::middleware('superadmin.section:live_monitoring')->prefix('stream')->name('stream.')->group(function () {
            Route::get('{streamId}/poll', [SuperAdminLiveMonitorController::class, 'pollViewer'])->name('poll');
            Route::post('{streamId}/signal', [SuperAdminLiveMonitorController::class, 'viewerSignal'])->name('signal');
        });

        // ---- Notifications ----
        Route::get('notifications', [SuperAdminNotificationController::class, 'index'])->name('notifications.index');
        Route::get('notifications/unread-count', [SuperAdminNotificationController::class, 'unreadCount'])->name('notifications.unreadCount');
        Route::get('notifications/{notification}/read', [SuperAdminNotificationController::class, 'readAndRedirect'])->name('notifications.readAndRedirect');
        Route::post('notifications/mark-read', [SuperAdminNotificationController::class, 'markAsRead'])->name('notifications.markRead');
        Route::post('notifications/{notification}/mark-single-read', [SuperAdminNotificationController::class, 'markSingleAsRead'])->name('notifications.markSingleRead');
        Route::post('notifications/{notification}/mark-single-unread', [SuperAdminNotificationController::class, 'markSingleAsUnread'])->name('notifications.markSingleUnread');
        Route::delete('notifications/{notification}', [SuperAdminNotificationController::class, 'destroy'])->name('notifications.destroy');
        Route::post('notifications/sound-preference', [SuperAdminNotificationController::class, 'updateSoundPreference'])->name('notifications.soundPreference.update');

        // ---- Profile & Access ----
        Route::get('profile', [SuperAdminProfileController::class, 'show'])->name('profile');
        Route::post('profile/password-otp', [SuperAdminProfileController::class, 'sendPasswordOtp'])->name('password.otp.send');
        Route::post('profile/password-otp/resend', [SuperAdminProfileController::class, 'resendPasswordOtp'])->name('password.otp.resend');
        Route::put('profile/password', [SuperAdminProfileController::class, 'updatePassword'])->name('password.update');

        Route::prefix('support')->name('support.')->group(function () {
            Route::get('/', [SuperAdminSupportController::class, 'index'])->name('index');
            Route::get('unread-count', [SuperAdminSupportController::class, 'unreadCount'])->name('unread-count');
            Route::get('{ticket}', [SuperAdminSupportController::class, 'show'])->name('show')->where('ticket', '(?:VS-\d{4}-\d+|\\d+)');
            Route::post('{ticket}/reply', [SuperAdminSupportController::class, 'reply'])->name('reply')->where('ticket', '(?:VS-\d{4}-\d+|\\d+)');
            Route::post('{ticket}/assign', [SuperAdminSupportController::class, 'assign'])->name('assign')->where('ticket', '(?:VS-\d{4}-\d+|\\d+)');
            Route::post('{ticket}/status', [SuperAdminSupportController::class, 'status'])->name('status')->where('ticket', '(?:VS-\d{4}-\d+|\\d+)');
        });

        // ---- Roles & Permissions ----
        Route::middleware('superadmin.section:roles_permissions')->group(function () {
            Route::get('roles-permissions', [SuperAdminRolePermissionController::class, 'edit'])->name('roles-permissions.index');
            Route::put('roles-permissions', [SuperAdminRolePermissionController::class, 'update'])->name('roles-permissions.update');
        });

        // ---- Reports ----
        Route::middleware('superadmin.section:reports')->prefix('reports')->name('reports.')->group(function () {
            Route::get('/', [SuperAdminReportController::class, 'index'])->name('index');
            Route::get('exams', [SuperAdminReportController::class, 'exams'])->name('exams');
            Route::get('exams/export', [SuperAdminReportController::class, 'exportExams'])->name('exams.export');
            Route::get('analytics', [SuperAdminReportController::class, 'analytics'])->name('analytics');
            Route::get('violations', [SuperAdminReportController::class, 'violations'])->name('violations');
            Route::get('violations/export', [SuperAdminReportController::class, 'exportViolations'])->name('violations.export');
            Route::get('schools', [SuperAdminReportController::class, 'schools'])->name('schools');
            Route::get('schools/export', [SuperAdminReportController::class, 'exportSchools'])->name('schools.export');
        });

        // ---- System Configuration ----
        Route::middleware('superadmin.section:settings')->prefix('settings')->name('settings.')->group(function () {
            Route::get('/', [SystemSettingsController::class, 'hub'])->name('hub');
            Route::get('exam-rules', [SuperAdminExamRulesController::class, 'edit'])->name('exam-rules');
            Route::put('exam-rules', [SuperAdminExamRulesController::class, 'update'])->name('exam-rules.update');
            Route::get('proctoring-settings', [SystemSettingsController::class, 'editProctoring'])->name('proctoring-settings');
            Route::put('proctoring-settings', [SystemSettingsController::class, 'updateProctoring'])->name('proctoring-settings.update');
            Route::get('camera-rules', [SystemSettingsController::class, 'editCameraRules'])->name('camera-rules');
            Route::put('camera-rules', [SystemSettingsController::class, 'updateCameraRules'])->name('camera-rules.update');
            Route::get('anti-cheat-settings', [SystemSettingsController::class, 'editAntiCheat'])->name('anti-cheat-settings');
            Route::put('anti-cheat-settings', [SystemSettingsController::class, 'updateAntiCheat'])->name('anti-cheat-settings.update');
            Route::get('notification-templates', [SystemSettingsController::class, 'editNotificationTemplates'])->name('notification-templates');
            Route::put('notification-templates', [SystemSettingsController::class, 'updateNotificationTemplates'])->name('notification-templates.update');
            Route::get('system', [SystemSettingsController::class, 'edit'])->name('system');
            Route::put('system', [SystemSettingsController::class, 'update'])->name('system.update');
            Route::post('system/test-mail', [SystemSettingsController::class, 'sendTestMail'])->name('system.test-mail');
            Route::get('welcome-portal-links', [\App\Http\Controllers\SuperAdmin\WelcomePortalLinksController::class, 'edit'])->name('welcome-portal-links');
            Route::put('welcome-portal-links', [\App\Http\Controllers\SuperAdmin\WelcomePortalLinksController::class, 'update'])->name('welcome-portal-links.update');
        });

        // ---- AI & Advanced ----
        Route::prefix('ai-advanced')->name('ai-advanced.')->group(function () {
            Route::view('proctoring-settings', 'superadmin.coming-soon', [
                'title' => 'AI Proctoring Settings',
                'feature' => 'AI Proctoring Settings',
                'description' => 'Configure automated invigilation rules, model thresholds, and escalation policies for monitored exams.',
            ])->name('proctoring-settings');

            Route::view('face-recognition-rules', 'superadmin.coming-soon', [
                'title' => 'Face Recognition Rules',
                'feature' => 'Face Recognition Rules',
                'description' => 'Manage identity checks, face-match tolerances, and re-verification rules for exam sessions.',
            ])->name('face-recognition-rules');

            Route::view('behavior-detection', 'superadmin.coming-soon', [
                'title' => 'Behavior Detection',
                'feature' => 'Behavior Detection',
                'description' => 'Review suspicious behavior detection settings such as gaze tracking, movement patterns, and anomaly alerts.',
            ])->name('behavior-detection');

            Route::view('analytics', 'superadmin.coming-soon', [
                'title' => 'AI Analytics',
                'feature' => 'AI Analytics',
                'description' => 'Explore upcoming AI-driven analytics for violations, risk scoring, and exam monitoring insights.',
            ])->name('analytics');

            Route::view('make-batch', 'superadmin.coming-soon', [
                'title' => 'Make Batch',
                'feature' => 'Make Batch',
                'description' => 'Batch creation and assignment tools for the superadmin area are planned and will be available soon.',
            ])->name('make-batch');
        });
    });
});

// Admin Routes
Route::prefix('admin')->name('admin.')->group(function () {

    // Incomplete section root → login (or dashboard if already signed in)
    Route::get('/', function () {
        return Auth::guard('admin')->check()
            ? redirect()->route('admin.dashboard')
            : redirect()->route('admin.login');
    })->name('home');

    // -- Authentication & Security Logs --
    Route::middleware('guest:admin')->group(function () {
        Route::get('login', [AdminLoginController::class, 'showLoginForm'])->name('login');
        Route::post('login', [AdminLoginController::class, 'login'])->middleware('throttle:5,1')->name('login.submit');
        Route::post('send-otp', [AdminLoginController::class, 'sendOtp'])->middleware('throttle:3,1')->name('send.otp');
        Route::get('verify-otp', [AdminLoginController::class, 'otpForm'])->name('otp.verify.form');
        Route::post('verify-otp', [AdminLoginController::class, 'verifyOtp'])->middleware('throttle:5,1')->name('verify.otp');
        Route::post('send-mobile-otp', [AdminLoginController::class, 'sendMobileOtp'])->middleware('throttle:3,1')->name('send.mobile.otp');
        Route::post('verify-mobile-otp', [AdminLoginController::class, 'verifyMobileOtp'])->middleware('throttle:5,1')->name('verify.mobile.otp');
    });

    // -- Authenticated Admin Area --
    Route::middleware(['auth:admin', \App\Http\Middleware\CheckSchoolActive::class . ':admin', 'admin.single.session'])->group(function () {

        Route::middleware('admin.section:logs')->group(function () {
            Route::get('security-logs', [AdminSecurityLogController::class, 'index'])->name('security.logs');
            Route::get('security-logs/export', [AdminSecurityLogController::class, 'export'])->name('security.logs.export');
            Route::get('activity-logs', [AdminSecurityLogController::class, 'studentIndex'])->name('activity.logs');
            Route::get('activity-logs/export', [AdminSecurityLogController::class, 'studentExport'])->name('activity.logs.export');
            Route::get('violation-logs', [ReportController::class, 'violationTerminations'])->name('violation.logs');
        });

        // --- Admin Dashboard & Session ---
        Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::post('logout', [AdminLoginController::class, 'logout'])->name('logout');

        // --- Notifications ---
        Route::get('notifications', [AdminNotificationController::class, 'index'])->name('notifications');
        Route::get('notifications/unread-count', [AdminNotificationController::class, 'unreadCount'])->name('notifications.unreadCount');
        Route::get('notifications/{notification}/read', [AdminNotificationController::class, 'readAndRedirect'])->name('notifications.readAndRedirect');
        Route::post('notifications/mark-read', [AdminNotificationController::class, 'markAsRead'])->name('notifications.markRead');
        Route::post('notifications/{notification}/mark-single-read', [AdminNotificationController::class, 'markSingleAsRead'])->name('notifications.markSingleRead');
        Route::post('notifications/{notification}/mark-single-unread', [AdminNotificationController::class, 'markSingleAsUnread'])->name('notifications.markSingleUnread');
        Route::delete('notifications/{notification}', [AdminNotificationController::class, 'destroy'])->name('notifications.destroy');
        Route::post('notifications/sound-preference', [AdminNotificationController::class, 'updateSoundPreference'])->name('notifications.soundPreference.update');

        // --- Profile & Security ---
        Route::get('profile', [AdminProfileController::class, 'show'])->name('profile');
        Route::post('profile/password-otp', [AdminProfileController::class, 'sendPasswordOtp'])->name('password.otp.send');
        Route::post('profile/password-otp/resend', [AdminProfileController::class, 'resendPasswordOtp'])->name('password.otp.resend');
        Route::put('profile/password', [AdminProfileController::class, 'updatePassword'])->name('password.update');

        Route::prefix('support')->name('support.')->group(function () {
            Route::get('/', [AdminSupportController::class, 'index'])->name('index');
            Route::get('unread-count', [AdminSupportController::class, 'unreadCount'])->name('unread-count');
            // Legacy URL → Settings
            Route::get('assign-settings', fn () => redirect()->route('admin.settings.ticket_assign'))->name('assign-settings');
            Route::get('create', [AdminSupportController::class, 'create'])->name('create');
            Route::post('/', [AdminSupportController::class, 'store'])->name('store');
            Route::get('{ticket}', [AdminSupportController::class, 'show'])->name('show')->where('ticket', '(?:VS-\d{4}-\d+|\\d+)');
            Route::post('{ticket}/reply', [AdminSupportController::class, 'reply'])->name('reply')->where('ticket', '(?:VS-\d{4}-\d+|\\d+)');
            Route::post('{ticket}/assign', [AdminSupportController::class, 'assign'])->name('assign')->where('ticket', '(?:VS-\d{4}-\d+|\\d+)');
            Route::post('{ticket}/status', [AdminSupportController::class, 'status'])->name('status')->where('ticket', '(?:VS-\d{4}-\d+|\\d+)');
        });

        Route::middleware('admin.section:users')->group(function () {
            // --- Staff Creation Wizard ---
            Route::prefix('staff/create')->name('staff.create.')->group(function () {
                Route::get('step-1', [StaffRequestController::class, 'step1'])->name('step1');
                Route::post('step-1', [StaffRequestController::class, 'postStep1'])->name('postStep1');
                Route::get('step-2', [StaffRequestController::class, 'step2'])->name('step2');
                Route::post('step-2', [StaffRequestController::class, 'postStep2'])->name('postStep2');
                Route::get('step-3', [StaffRequestController::class, 'step3'])->name('step3');
                Route::post('step-3', [StaffRequestController::class, 'postStep3'])->name('postStep3');
                Route::get('review', [StaffRequestController::class, 'review'])->name('review');
                Route::post('submit', [StaffRequestController::class, 'submit'])->name('submit');
            });

            // --- Staff Requests (legacy URLs → direct management) ---
            Route::get('requests/staff', fn () => redirect()->route('admin.staff.index', ['tab' => 'requests']))->name('requests.staff.index');
            Route::get('requests/staff/create', fn () => redirect()->route('admin.staff.index'))->name('requests.staff.create');
            Route::post('requests/staff', [AdminRequestController::class, 'storeStaffRequest'])->name('requests.staff.store');

            // --- Staff Management ---
            Route::get('staff', [\App\Http\Controllers\Admin\StaffController::class, 'index'])->name('staff.index');
            Route::post('staff/{id}/toggle-status', [\App\Http\Controllers\Admin\StaffController::class, 'toggleStatus'])->name('staff.toggle-status')->whereNumber('id');
            Route::get('staff/workload', [\App\Http\Controllers\Admin\StaffWorkloadController::class, 'index'])->name('staff.workload');
            Route::get('staff/workload/{staffId}', [\App\Http\Controllers\Admin\StaffWorkloadController::class, 'show'])->name('staff.workload.show')->whereNumber('staffId');
        });

        Route::middleware('admin.section:settings')->group(function () {
            // --- School Settings ---
            Route::get('settings/school', [\App\Http\Controllers\Admin\SchoolSettingsController::class, 'edit'])->name('settings.school');
            Route::put('settings/school', [\App\Http\Controllers\Admin\SchoolSettingsController::class, 'update'])->name('settings.school.update');
            Route::get('settings/exam-rules', [\App\Http\Controllers\Admin\ExamRulesController::class, 'edit'])->name('settings.exam_rules');
            Route::put('settings/exam-rules', [\App\Http\Controllers\Admin\ExamRulesController::class, 'update'])->name('settings.exam_rules.update');
            Route::get('settings/notifications', [\App\Http\Controllers\Admin\NotificationSettingsController::class, 'edit'])->name('settings.notifications');
            Route::put('settings/notifications', [\App\Http\Controllers\Admin\NotificationSettingsController::class, 'update'])->name('settings.notifications.update');
            Route::get('settings/ticket-assign', [\App\Http\Controllers\Admin\TicketAssignSettingsController::class, 'edit'])->name('settings.ticket_assign');
            Route::put('settings/ticket-assign', [\App\Http\Controllers\Admin\TicketAssignSettingsController::class, 'update'])->name('settings.ticket_assign.update');
        });

        Route::middleware('admin.section:admissions')->group(function () {
            // --- Student Management ---
            Route::get('students/bulk-sample', [AdminStudentController::class, 'downloadSample'])->name('students.bulk_sample');
            Route::get('students/bulk-create', [AdminStudentController::class, 'bulkCreate'])->name('students.bulk_create');
            Route::post('students/bulk-store', [AdminStudentController::class, 'bulkStore'])->name('students.bulk_store');
            Route::get('students/batch-assignment', [AdminStudentController::class, 'batchAssign'])->name('students.batch.assign');
            Route::post('students/batch-assignment', [AdminStudentController::class, 'batchUpdate'])->name('students.batch.update');
            Route::get('students/reset-attempt', [AdminStudentController::class, 'resetAttemptForm'])->name('students.reset-attempt');
            Route::post('students/reset-attempt', [AdminStudentController::class, 'resetAttempt'])->name('students.reset-attempt.store');
            Route::get('students/request-block', fn () => redirect()->route('admin.students.index'))->name('students.request-block');
            Route::post('students/request-block', [AdminRequestController::class, 'storeStudentBlockRequest'])->name('students.request-block.store');
            Route::post('students/{id}/toggle-status', [AdminStudentController::class, 'toggleStatus'])->name('students.toggle-status')->whereNumber('id');
            Route::resource('students', AdminStudentController::class);
            Route::get('olympiad-registrants', [\App\Http\Controllers\Admin\OlympiadRegistrantsController::class, 'index'])->name('olympiad-registrants.index');
            Route::get('olympiad-registrants/export', [\App\Http\Controllers\Admin\OlympiadRegistrantsController::class, 'export'])->name('olympiad-registrants.export');
        });

    });

    Route::middleware(['auth:admin', \App\Http\Middleware\CheckSchoolActive::class . ':admin'])->group(function () {
        Route::middleware('admin.section:question_bank')->group(function () {
            // -- Questions Management --
            Route::get('questions/bulk-upload', [QuestionController::class, 'bulkForm'])->name('questions.bulk.form');
            Route::get('questions/bulk-sample', [QuestionController::class, 'downloadSample'])->name('questions.bulk.sample');
            Route::post('questions/bulk-upload', [QuestionController::class, 'bulkUpload'])->name('questions.bulk.upload');
            Route::post('questions/classes', [QuestionController::class, 'storeClass'])->name('questions.classes.store');
            Route::post('questions/subjects', [QuestionController::class, 'storeSubject'])->name('questions.subjects.store');
            Route::resource('questions', QuestionController::class)->except(['show']);

            // -- Passages Management --
            Route::get('passages', [PassageController::class, 'index'])->name('passages.index');
            Route::get('passages/create', [PassageController::class, 'create'])->name('passages.create');
            Route::post('passages', [PassageController::class, 'store'])->name('passages.store');
            Route::get('passages/{passage}/edit', [PassageController::class, 'edit'])->name('passages.edit');
            Route::put('passages/{passage}', [PassageController::class, 'update'])->name('passages.update');
            Route::delete('passages/{passage}', [PassageController::class, 'destroy'])->name('passages.destroy');
        });

        Route::middleware('admin.section:exams')->group(function () {
            // -- Exams Management --
            Route::get('exams', [AdminExamController::class, 'index'])->name('exams.index');
            Route::get('exams/create', [AdminExamController::class, 'create'])->name('exams.create');
            Route::post('exams', [AdminExamController::class, 'store'])->name('exams.store');
            Route::get('exams/{id}/setup', [AdminExamController::class, 'setup'])->name('exams.setup');
            Route::get('exams/{id}/questions', [AdminExamController::class, 'questions'])->name('exams.questions');
            Route::post('exams/{id}/questions', [AdminExamController::class, 'attachQuestions'])->name('exams.attach');
            Route::get('exams/{id}/schedule', [AdminExamScheduleController::class, 'create'])->name('exams.schedule');
            Route::get('exams/{id}/reschedule', [AdminExamScheduleController::class, 'reschedule'])->name('exams.reschedule');
            Route::post('exams/{id}/schedule', [AdminExamScheduleController::class, 'store'])->name('exams.schedule.store');
            Route::post('exams/{id}/publish', [AdminExamController::class, 'publish'])->name('exams.publish');
            Route::post('exams/{id}/close', [AdminExamController::class, 'close'])->name('exams.close');
            Route::get('exams/{id}/monitor-blocks', [AdminExamMonitorBlockController::class, 'index'])->name('exams.monitor-blocks.index');
            Route::put('exams/{id}/monitor-blocks/pool', [AdminExamMonitorBlockController::class, 'updatePool'])->name('exams.monitor-blocks.pool');
            Route::post('exams/{id}/monitor-blocks', [AdminExamMonitorBlockController::class, 'store'])->name('exams.monitor-blocks.store');
            Route::post('exams/{id}/monitor-blocks/auto-assign', [AdminExamMonitorBlockController::class, 'autoAssign'])->name('exams.monitor-blocks.auto-assign');
            Route::put('exams/{id}/monitor-blocks/{block}', [AdminExamMonitorBlockController::class, 'update'])->name('exams.monitor-blocks.update');
            Route::delete('exams/{id}/monitor-blocks/{block}', [AdminExamMonitorBlockController::class, 'destroy'])->name('exams.monitor-blocks.destroy');
            Route::put('exams/{id}/monitor-attempts/{attempt}/block', [AdminExamMonitorBlockController::class, 'moveAttempt'])->name('exams.monitor-attempts.move');
            Route::put('exams/{id}/monitor-students/{student}/block', [AdminExamMonitorBlockController::class, 'moveStudent'])->name('exams.monitor-students.move');
            Route::post('exams/{id}/monitor-students/bulk-move', [AdminExamMonitorBlockController::class, 'bulkMoveStudents'])->name('exams.monitor-students.bulk-move');
            Route::get('exams/{id}', [AdminExamController::class, 'show'])->name('exams.show');
            Route::get('exams/{id}/registrations', [\App\Http\Controllers\Admin\ExamRegistrationController::class, 'index'])->name('exams.registrations.index');
            Route::get('exams/{id}/registrations/create', [\App\Http\Controllers\Admin\ExamRegistrationController::class, 'create'])->name('exams.registrations.create');
            Route::post('exams/{id}/registrations', [\App\Http\Controllers\Admin\ExamRegistrationController::class, 'store'])->name('exams.registrations.store');
            Route::post('exams/{id}/registrations/from-students', [\App\Http\Controllers\Admin\ExamRegistrationController::class, 'registerFromStudents'])->name('exams.registrations.from-students');
            Route::get('exams/{id}/registrations/bulk', [\App\Http\Controllers\Admin\ExamRegistrationController::class, 'bulkCreate'])->name('exams.registrations.bulk');
            Route::post('exams/{id}/registrations/bulk', [\App\Http\Controllers\Admin\ExamRegistrationController::class, 'bulkStore'])->name('exams.registrations.bulk.store');
            Route::post('exams/{id}/registrations/{registration}/slot', [\App\Http\Controllers\Admin\ExamRegistrationController::class, 'assignSlot'])->name('exams.registrations.assign-slot');
            Route::post('exams/{id}/registrations/bulk-slot', [\App\Http\Controllers\Admin\ExamRegistrationController::class, 'bulkAssignSlot'])->name('exams.registrations.bulk-slot');
            Route::get('exams/{id}/registrations/export', [\App\Http\Controllers\Admin\ExamRegistrationController::class, 'export'])->name('exams.registrations.export');
            Route::put('exams/{id}/registration-settings', [\App\Http\Controllers\Admin\ExamRegistrationController::class, 'updateSettings'])->name('exams.registrations.settings');
            Route::post('exams/{id}/registrations/{registration}/refund', [\App\Http\Controllers\Admin\ExamRegistrationController::class, 'markRefunded'])->name('exams.registrations.refund');
            Route::get('exams/{id}/slots', [\App\Http\Controllers\Admin\ExamSlotController::class, 'index'])->name('exams.slots.index');
            Route::post('exams/{id}/slots', [\App\Http\Controllers\Admin\ExamSlotController::class, 'store'])->name('exams.slots.store');
            Route::post('exams/{id}/slots/auto-assign', [\App\Http\Controllers\Admin\ExamSlotController::class, 'autoAssign'])->name('exams.slots.auto-assign');
            Route::put('exams/{id}/slots/auto-assign-settings', [\App\Http\Controllers\Admin\ExamSlotController::class, 'updateAutoAssignSettings'])->name('exams.slots.auto-assign-settings');
            Route::post('exams/{id}/slots/assign-student', [\App\Http\Controllers\Admin\ExamSlotController::class, 'assignStudent'])->name('exams.slots.assign-student');
            Route::post('exams/{id}/slots/unassign-student', [\App\Http\Controllers\Admin\ExamSlotController::class, 'unassignStudent'])->name('exams.slots.unassign-student');
            Route::put('exams/{id}/slots/{slot}', [\App\Http\Controllers\Admin\ExamSlotController::class, 'update'])->name('exams.slots.update');
            Route::delete('exams/{id}/slots/{slot}', [\App\Http\Controllers\Admin\ExamSlotController::class, 'destroy'])->name('exams.slots.destroy');
            Route::get('exams/{id}/edit', [AdminExamController::class, 'edit'])->name('exams.edit');
            Route::put('exams/{id}', [AdminExamController::class, 'update'])->name('exams.update');
            Route::delete('exams/{id}', [AdminExamController::class, 'destroy'])->name('exams.destroy');
            Route::get('practice-exams', [AdminExamController::class, 'practice'])->name('exams.practice');
            Route::get('practice-exams/{exam}/solution', [AdminExamController::class, 'solution'])->name('exams.solution');
            Route::get('practice-solutions', [AdminExamController::class, 'practiceSolutions'])->name('exams.practice.solutions');

            Route::get('results/pending', [AdminResultController::class, 'pending'])->name('results.pending');
            Route::get('results/answer-key', [AdminResultController::class, 'answerKey'])->name('results.answer-key');
            Route::post('results/answer-key/{exam}', [AdminResultController::class, 'saveAnswerKey'])->name('results.answer-key.save');
            Route::post('results/answer-key/{exam}/re-evaluate', [AdminResultController::class, 'reEvaluate'])->name('results.answer-key.reevaluate');
            Route::post('results/bulk-approve', [AdminResultController::class, 'bulkApprove'])->name('results.bulk-approve');
            Route::get('results/{attempt}/approve', [AdminResultController::class, 'viewAttempt']);
            Route::post('results/{attempt}/approve', [AdminResultController::class, 'approve'])->name('results.approve');
            Route::post('results/{attempt}/reject', [AdminResultController::class, 'reject'])->name('results.reject');
            Route::get('results/list', [AdminResultController::class, 'list'])->name('results.list');
            Route::get('results/marksheets-zip', [AdminResultController::class, 'bulkDownloadMarksheets'])->name('results.marksheets.zip');
        });

        Route::middleware('admin.section:reports')->group(function () {
            // -- Reports --
            Route::prefix('reports')->name('reports.')->group(function () {
                Route::get('/', [ReportController::class, 'index'])->name('index');
                Route::get('exams', [ReportController::class, 'exams'])->name('exams');
                Route::get('exams/{id}', [ReportController::class, 'examDetail'])->name('exams.detail');
                Route::get('exams/{id}/export', [ReportController::class, 'exportExamDetail'])->name('exams.detail.export');
                Route::get('exams/{id}/violations', [ReportController::class, 'examViolations'])->name('exams.violations');
                Route::get('exams/{id}/violations/export', [ReportController::class, 'exportExamViolations'])->name('exams.violations.export');
                Route::get('violations/{violation}/snapshot/{kind}', [ReportController::class, 'violationSnapshot'])->name('exams.violations.snapshot');
                Route::get('violation-terminations', [ReportController::class, 'violationTerminations'])->name('violation-terminations');
                Route::get('violation-terminations/export', [ReportController::class, 'exportViolationTerminations'])->name('violation-terminations.export');
                Route::get('violation-terminations/{attempt}/evidence', [ReportController::class, 'downloadViolationEvidence'])->name('violation-terminations.evidence');
                Route::get('violation-terminations/{attempt}', [ReportController::class, 'violationTerminationDetail'])->name('violation-terminations.detail');
                Route::get('analytics', [ReportController::class, 'analytics'])->name('analytics');
            });
        });

        Route::middleware('admin.section:live_exams')->group(function () {
            // -- Live Monitoring & Control Room --
            Route::get('live-exams', [AdminExamController::class, 'index'])->name('live-exams.index');
            Route::get('exams/{id}/monitor', [AdminLiveMonitorController::class, 'index'])->name('exams.monitor');
            Route::get('exams/{id}/monitor/data', [AdminLiveMonitorController::class, 'data'])->name('exams.monitor.data');
            Route::get('exams/{id}/monitor/attempts/{attemptId}/violations', [AdminLiveMonitorController::class, 'attemptViolations'])->name('exams.monitor.violations');

            // -- WebRTC / LiveKit Signaling (Admin Side) --
            Route::post('attempts/{attemptId}/request-stream', [AdminLiveMonitorController::class, 'requestStream'])->name('attempts.request_stream');
            Route::get('attempts/{attemptId}/livekit-token', [AdminLiveMonitorController::class, 'liveKitToken'])->name('attempts.livekit_token');
            Route::post('monitor-sessions/heartbeat', [AdminLiveMonitorController::class, 'monitorHeartbeat'])->name('monitor.heartbeat');
            Route::post('monitor-sessions/end', [AdminLiveMonitorController::class, 'monitorEnd'])->name('monitor.end');
            Route::prefix('stream')->name('stream.')->group(function () {
                Route::get('{streamId}/poll', [AdminLiveMonitorController::class, 'pollViewer'])->name('poll');
                Route::post('{streamId}/signal', [AdminLiveMonitorController::class, 'viewerSignal'])->name('signal');
            });

            Route::post('results/{attempt}/approve', [AdminResultController::class, 'approve'])
                ->name('results.approve');

            Route::post('results/{attempt}/reject', [AdminResultController::class, 'reject'])
                ->name('results.reject');
            Route::get('results/list', [AdminResultController::class, 'list'])
                ->name('results.list');

            // -- Attempt Controls --
            Route::post('attempts/{attemptId}/terminate', [AdminAttemptControlController::class, 'terminate'])->name('attempts.terminate');
            Route::post('attempts/{attemptId}/extend', [AdminAttemptControlController::class, 'extendTime'])->name('attempts.extend');
            Route::post('attempts/{attemptId}/force-submit', [AdminAttemptControlController::class, 'forceSubmit'])->name('attempts.force_submit');

            // -- Reports --
            Route::prefix('reports')->name('reports.')->group(function () {
                Route::get('/', [ReportController::class, 'index'])->name('index');
                Route::get('exams', [ReportController::class, 'exams'])->name('exams');
                Route::get('exams/{id}', [ReportController::class, 'examDetail'])->name('exams.detail');
                Route::get('exams/{id}/export', [ReportController::class, 'exportExamDetail'])->name('exams.detail.export');
                Route::get('exams/{id}/violations', [ReportController::class, 'examViolations'])->name('exams.violations');
                Route::get('exams/{id}/violations/export', [ReportController::class, 'exportExamViolations'])->name('exams.violations.export');
                Route::get('violations/{violation}/snapshot/{kind}', [ReportController::class, 'violationSnapshot'])->name('exams.violations.snapshot');
                Route::get('violation-terminations', [ReportController::class, 'violationTerminations'])->name('violation-terminations');
                Route::get('violation-terminations/export', [ReportController::class, 'exportViolationTerminations'])->name('violation-terminations.export');
                Route::get('violation-terminations/{attempt}/evidence', [ReportController::class, 'downloadViolationEvidence'])->name('violation-terminations.evidence');
                Route::get('violation-terminations/{attempt}', [ReportController::class, 'violationTerminationDetail'])->name('violation-terminations.detail');
                Route::get('analytics', [ReportController::class, 'analytics'])->name('analytics');
                // -- Attempt Controls --
                Route::post('attempts/{attemptId}/terminate', [AdminAttemptControlController::class, 'terminate'])->name('attempts.terminate');
                Route::post('attempts/{attemptId}/extend', [AdminAttemptControlController::class, 'extendTime'])->name('attempts.extend');
            });
        });

        Route::get('exam-attempts', [AdminResultController::class, 'attempts'])
            ->name('results.attempts');

        // Friendly alias — older bookmarks / checklists used /admin/results/attempts
        Route::redirect('results/attempts', '/admin/exam-attempts')->name('results.attempts.redirect');

        Route::get('exam-attempt/{id}', [AdminResultController::class, 'viewAttempt'])
            ->name('results.viewAttempt');

        Route::post('answer/{id}/correct', [AdminResultController::class, 'markCorrect'])->name('answer.correct');
        Route::post('answer/{id}/wrong', [AdminResultController::class, 'markWrong'])->name('answer.wrong');

        Route::middleware('admin.section:elearning')->group(function () {
            Route::get('elearning', [ElearningController::class, 'index'])->name('elearning.index');
            Route::get('elearning/create', [ElearningController::class, 'create'])->name('elearning.create');
            Route::post('elearning/store', [ElearningController::class, 'store'])->name('elearning.store');
            Route::get('/elearning/{id}/edit', [ElearningController::class, 'edit'])->name('elearning.edit');
            Route::put('/elearning/{id}', [ElearningController::class, 'update'])->name('elearning.update');
            Route::delete('/elearning/{id}', [ElearningController::class, 'destroy'])->name('elearning.destroy');
        });

    });
});
// Student Routes
Route::prefix('student')->name('student.')->group(function () {

    // Incomplete section root → login (or dashboard if already signed in)
    Route::get('/', function () {
        return Auth::guard('web')->check()
            ? redirect()->route('student.dashboard')
            : redirect()->route('student.login');
    })->name('home');

    // -- Guest (Login) --
    Route::middleware('guest:web')->group(function () {
        Route::get('login', [StudentLoginController::class, 'showLoginForm'])->name('login');
        Route::post('login', [StudentLoginController::class, 'login'])->middleware('throttle:5,1')->name('login.submit');
        Route::post('login/otp/send', [\App\Http\Controllers\Student\Auth\OtpLoginController::class, 'sendOtp'])->middleware('throttle:5,1')->name('login.otp.send');
        Route::post('login/otp/verify', [\App\Http\Controllers\Student\Auth\OtpLoginController::class, 'verifyOtp'])->middleware('throttle:10,1')->name('login.otp.verify');
    });

    // -- Authenticated Student Area --
    Route::middleware([
        'auth',
        \App\Http\Middleware\CheckSchoolActive::class . ':web',
        'student.microservice.token',
        'student.single.session',
    ])->group(function () {
        Route::get('password/change-required', [\App\Http\Controllers\Student\Auth\ForcePasswordChangeController::class, 'show'])->name('password.force');
        Route::put('password/change-required', [\App\Http\Controllers\Student\Auth\ForcePasswordChangeController::class, 'update'])->name('password.force.update');

        Route::middleware('student.password.changed')->group(function () {
        Route::get('dashboard', [StudentDashboardController::class, 'index'])->name('dashboard');
        Route::view('elearning', 'student.elearning')->name('elearning');
        Route::get('instructions', function () {
            // 1. General Instructions: Try 'student_instructions' first, then fallback to 'default_exam_rules' JSON
            $generalInstructions = \Illuminate\Support\Facades\DB::table('settings')->where('key', 'student_instructions')->value('value');
            if (empty($generalInstructions)) {
                $defaultRulesJson = \Illuminate\Support\Facades\DB::table('settings')->where('key', 'default_exam_rules')->value('value');
                if ($defaultRulesJson) {
                    $decoded = json_decode($defaultRulesJson, true);
                    $generalInstructions = $decoded['default_instructions'] ?? null;
                }
            }

            $school = auth()->user()->school;
            $schoolInstructions = null;

            if ($school && $school->exam_rules) {
                // Decode if string (likely), otherwise use as array
                $rules = is_string($school->exam_rules) ? json_decode($school->exam_rules, true) : $school->exam_rules;
                $schoolInstructions = $rules['default_instructions'] ?? null;
            }

            // Format newlines if content appears to be plain text
            if ($generalInstructions && $generalInstructions === strip_tags($generalInstructions)) {
                $generalInstructions = nl2br(e($generalInstructions));
            }
            if ($schoolInstructions && $schoolInstructions === strip_tags($schoolInstructions)) {
                $schoolInstructions = nl2br(e($schoolInstructions));
            }

            return view('student.instructions', [
                'generalInstructions' => $generalInstructions,
                'schoolInstructions' => $schoolInstructions,
                'school' => $school
            ]);
        })->name('instructions');
        Route::get('result/{attempt}', [StudentExamController::class, 'result'])
            ->name('result');
        Route::get('results', [StudentExamController::class, 'results'])
            ->name('results.index');
        Route::get('system-check', [StudentDashboardController::class, 'systemCheck'])->name('system.check');
        Route::get('exams', [StudentExamController::class, 'index'])->name('exams.index');
        Route::get('exams/mock', [StudentExamController::class, 'mock'])->name('exams.mock');
        Route::get('exams/history', [StudentExamController::class, 'history'])->name('exams.history');
        Route::get('exams/{id}/live', [StudentExamController::class, 'live'])->name('exams.live');

        // --- Dashboard & Info ---
        Route::get('dashboard', [StudentDashboardController::class, 'index'])->name('dashboard');
        Route::get('system-check', [StudentDashboardController::class, 'systemCheck'])->name('system.check');

        // --- Exam Listing & Attempting ---
        Route::get('exams', [StudentExamController::class, 'index'])->name('exams.index');
        Route::get('exams/mock', [StudentExamController::class, 'mock'])->name('exams.mock');
        Route::get('exams/history', [StudentExamController::class, 'history'])->name('exams.history');
        Route::get('exams/{id}/live', [StudentExamController::class, 'live'])->name('exams.live');
        Route::post('exams/{id}/submit', [StudentExamController::class, 'submit'])->name('exams.submit');
        Route::post('exams/{id}/answers', [StudentExamController::class, 'saveAnswers'])->name('exams.save_answers');
        Route::post('exams/{id}/violation', [StudentExamController::class, 'logViolation'])->name('exams.violation');

        // --- Heartbeat & Signaling ---
        Route::post('exams/{id}/heartbeat', [StudentExamController::class, 'heartbeat'])->name('exams.heartbeat');
        Route::post('exams/{id}/signal', [StudentExamController::class, 'signal'])->name('exams.signal');
        Route::get('exams/{id}/poll-signals', [StudentExamController::class, 'pollSignals'])->name('exams.pollSignals');
        Route::get('attempts/{attemptId}/livekit-token', [StudentExamController::class, 'liveKitToken'])->name('attempts.livekit_token');

        // --- Notifications ---
        Route::get('notifications', [StudentNotificationController::class, 'index'])->name('notifications');
        Route::get('notifications/unread-count', [StudentNotificationController::class, 'unreadCount'])->name('notifications.unreadCount');
        Route::get('notifications/{notification}/read', [StudentNotificationController::class, 'readAndRedirect'])->name('notifications.readAndRedirect');
        Route::post('notifications/mark-read', [StudentNotificationController::class, 'markAsRead'])->name('notifications.markRead');
        Route::post('notifications/{notification}/mark-single-read', [StudentNotificationController::class, 'markSingleAsRead'])->name('notifications.markSingleRead');
        Route::post('notifications/{notification}/mark-single-unread', [StudentNotificationController::class, 'markSingleAsUnread'])->name('notifications.markSingleUnread');
        Route::delete('notifications/{notification}', [StudentNotificationController::class, 'destroy'])->name('notifications.destroy');
        Route::post('notifications/sound-preference', [StudentNotificationController::class, 'updateSoundPreference'])->name('notifications.soundPreference.update');

        // --- Session/Logout/Profile ---
        Route::post('logout', [StudentLoginController::class, 'logout'])->name('logout');
        Route::get('profile', [StudentProfileController::class, 'show'])->name('profile');
        Route::post('profile/photo', [StudentProfileController::class, 'updatePhoto'])->name('profile.photo');
        Route::put('profile/details', [StudentProfileController::class, 'updateDetails'])->name('profile.details');
        Route::post('profile/password-otp', [StudentProfileController::class, 'sendPasswordOtp'])->name('password.otp.send');
        Route::post('profile/password-otp/resend', [StudentProfileController::class, 'resendPasswordOtp'])->name('password.otp.resend');
        Route::put('profile/password', [StudentProfileController::class, 'updatePassword'])->name('password.update');
        Route::get('marksheet/download/{attemptId}', [StudentExamController::class, 'downloadMarksheet'])->name('marksheet.download');

        Route::prefix('support')->name('support.')->group(function () {
            Route::get('/', [StudentSupportController::class, 'index'])->name('index');
            Route::get('unread-count', [StudentSupportController::class, 'unreadCount'])->name('unread-count');
            Route::get('create', [StudentSupportController::class, 'create'])->name('create');
            Route::post('/', [StudentSupportController::class, 'store'])->name('store');
            Route::get('{ticket}', [StudentSupportController::class, 'show'])->name('show')->where('ticket', '(?:VS-\d{4}-\d+|\\d+)');
            Route::post('{ticket}/reply', [StudentSupportController::class, 'reply'])->name('reply')->where('ticket', '(?:VS-\d{4}-\d+|\\d+)');
            Route::post('{ticket}/close', [StudentSupportController::class, 'close'])->name('close')->where('ticket', '(?:VS-\d{4}-\d+|\\d+)');
            Route::post('{ticket}/reopen', [StudentSupportController::class, 'reopen'])->name('reopen')->where('ticket', '(?:VS-\d{4}-\d+|\\d+)');
        });
        });
    });

    Route::get('elearning', [StudentElearningController::class, 'index'])->name('elearning');
    Route::get('elearning/class/{class}', [StudentElearningController::class, 'classLessons'])->name('elearning.class');
    Route::get('elearning/{id}/file/{kind}', [StudentElearningController::class, 'file'])
        ->whereNumber('id')
        ->whereIn('kind', ['pdf', 'video'])
        ->name('elearning.file');
});
