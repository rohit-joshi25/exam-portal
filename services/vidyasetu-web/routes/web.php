<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DemoRequestController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\PortalDashboardController;
use App\Http\Controllers\Student\DashboardController as StudentDashboardController;
use App\Http\Controllers\Student\ElearningController as StudentElearningController;
use App\Http\Controllers\Student\ExamController as StudentExamController;
use App\Http\Controllers\Student\InstructionsController as StudentInstructionsController;
use App\Http\Controllers\Student\NotificationController as StudentNotificationController;
use App\Http\Controllers\Student\ProfileController as StudentProfileController;
use App\Http\Controllers\WelcomeController;
use App\Http\Middleware\EnsurePortalSession;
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

Route::prefix('student')->name('student.')->group(function () {
    Route::get('/login', [AuthController::class, 'showStudentLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'studentLogin'])->name('login.submit');
    Route::post('/login/otp/send', [AuthController::class, 'studentSendOtp'])->name('login.otp.send');
    Route::post('/login/otp/verify', [AuthController::class, 'studentVerifyOtp'])->name('login.otp.verify');
    Route::post('/logout', [AuthController::class, 'studentLogout'])->name('logout');

    Route::middleware(EnsurePortalSession::class.':student')->group(function () {
        Route::get('/dashboard', [StudentDashboardController::class, 'index'])->name('dashboard');
        Route::get('/system-check', [StudentDashboardController::class, 'systemCheck'])->name('system.check');
        Route::get('/instructions', StudentInstructionsController::class)->name('instructions');
        Route::get('/profile', [StudentProfileController::class, 'show'])->name('profile');

        Route::get('/notifications', [StudentNotificationController::class, 'index'])->name('notifications');
        Route::get('/notifications/unread-count', [StudentNotificationController::class, 'unreadCount'])->name('notifications.unreadCount');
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
    Route::post('/login', [AuthController::class, 'adminLogin'])->name('login.submit');
    Route::post('/logout', [AuthController::class, 'adminLogout'])->name('logout');

    Route::middleware(EnsurePortalSession::class.':admin')->group(function () {
        Route::get('/dashboard', [PortalDashboardController::class, 'admin'])->name('dashboard');
    });
});

Route::prefix('superadmin')->name('superadmin.')->group(function () {
    Route::get('/login', [AuthController::class, 'showSuperAdminLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'superAdminLogin'])->name('login.submit');
    Route::post('/logout', [AuthController::class, 'superAdminLogout'])->name('logout');

    Route::middleware(EnsurePortalSession::class.':superadmin')->group(function () {
        Route::get('/dashboard', [PortalDashboardController::class, 'superadmin'])->name('dashboard');
    });
});
