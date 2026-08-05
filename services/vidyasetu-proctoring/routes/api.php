<?php

use App\Http\Controllers\Api\LiveMonitorDataController;
use App\Http\Controllers\Api\MonitorBlockController;
use App\Http\Controllers\Api\StudentProctoringController;
use App\Http\Controllers\Api\ViewerStreamController;
use App\Http\Controllers\HealthController;
use App\Http\Middleware\AuthenticateJwt;
use Illuminate\Support\Facades\Route;

Route::get('/health', HealthController::class);

Route::prefix('api/v1')
    ->middleware('internal.service')
    ->group(function () {
        Route::get('/livekit/config', [\App\Http\Controllers\Api\LiveKitController::class, 'config']);

        Route::middleware(AuthenticateJwt::class.':admin')->group(function () {
            Route::post('/attempts/{attemptId}/streams/request', [ViewerStreamController::class, 'requestStream'])
                ->whereNumber('attemptId')
                ->middleware('throttle:proctoring-signal');
            Route::get('/attempts/{attemptId}/livekit-token', [\App\Http\Controllers\Api\LiveKitController::class, 'viewerToken'])
                ->whereNumber('attemptId')
                ->middleware('throttle:proctoring-signal');
            Route::post('/streams/{streamId}/signal', [ViewerStreamController::class, 'viewerSignal'])
                ->whereNumber('streamId')
                ->middleware('throttle:proctoring-signal');
            Route::get('/streams/{streamId}/poll', [ViewerStreamController::class, 'pollViewer'])
                ->whereNumber('streamId')
                ->middleware('throttle:proctoring-signal');

            Route::get('/exams/{examId}/live-monitor', [LiveMonitorDataController::class, 'show'])
                ->whereNumber('examId')
                ->middleware('throttle:proctoring-signal');
            Route::get('/exams/{examId}/monitor-blocks', [MonitorBlockController::class, 'index'])
                ->whereNumber('examId')
                ->middleware('throttle:proctoring-signal');
            Route::post('/exams/{examId}/monitor-blocks', [MonitorBlockController::class, 'store'])
                ->whereNumber('examId')
                ->middleware('throttle:proctoring-write');
            Route::put('/exams/{examId}/monitor-blocks/{blockId}', [MonitorBlockController::class, 'update'])
                ->whereNumber('examId')
                ->whereNumber('blockId')
                ->middleware('throttle:proctoring-write');
            Route::delete('/exams/{examId}/monitor-blocks/{blockId}', [MonitorBlockController::class, 'destroy'])
                ->whereNumber('examId')
                ->whereNumber('blockId')
                ->middleware('throttle:proctoring-write');
            Route::post('/exams/{examId}/monitor-blocks/auto-assign', [MonitorBlockController::class, 'autoAssign'])
                ->whereNumber('examId')
                ->middleware('throttle:proctoring-write');
            Route::post('/exams/{examId}/attempts/{attemptId}/monitor-block', [MonitorBlockController::class, 'moveAttempt'])
                ->whereNumber('examId')
                ->whereNumber('attemptId')
                ->middleware('throttle:proctoring-write');
            Route::post('/exams/{examId}/students/bulk-monitor-block', [MonitorBlockController::class, 'bulkMoveStudents'])
                ->whereNumber('examId')
                ->middleware('throttle:proctoring-write');
            Route::post('/exams/{examId}/students/{studentId}/monitor-block', [MonitorBlockController::class, 'moveStudent'])
                ->whereNumber('examId')
                ->whereNumber('studentId')
                ->middleware('throttle:proctoring-write');
        });

        Route::middleware(AuthenticateJwt::class.':superadmin')->group(function () {
            Route::post('/superadmin/attempts/{attemptId}/streams/request', [ViewerStreamController::class, 'requestStream'])
                ->whereNumber('attemptId')
                ->middleware('throttle:proctoring-signal');
            Route::get('/superadmin/attempts/{attemptId}/livekit-token', [\App\Http\Controllers\Api\LiveKitController::class, 'viewerToken'])
                ->whereNumber('attemptId')
                ->middleware('throttle:proctoring-signal');
            Route::post('/superadmin/streams/{streamId}/signal', [ViewerStreamController::class, 'viewerSignal'])
                ->whereNumber('streamId')
                ->middleware('throttle:proctoring-signal');
            Route::get('/superadmin/streams/{streamId}/poll', [ViewerStreamController::class, 'pollViewer'])
                ->whereNumber('streamId')
                ->middleware('throttle:proctoring-signal');

            Route::get('/superadmin/exams/{examId}/live-monitor', [LiveMonitorDataController::class, 'show'])
                ->whereNumber('examId')
                ->middleware('throttle:proctoring-signal');
            Route::get('/superadmin/exams/{examId}/monitor-blocks', [MonitorBlockController::class, 'index'])
                ->whereNumber('examId')
                ->middleware('throttle:proctoring-signal');
            Route::post('/superadmin/exams/{examId}/monitor-blocks', [MonitorBlockController::class, 'store'])
                ->whereNumber('examId')
                ->middleware('throttle:proctoring-write');
            Route::put('/superadmin/exams/{examId}/monitor-blocks/{blockId}', [MonitorBlockController::class, 'update'])
                ->whereNumber('examId')
                ->whereNumber('blockId')
                ->middleware('throttle:proctoring-write');
            Route::delete('/superadmin/exams/{examId}/monitor-blocks/{blockId}', [MonitorBlockController::class, 'destroy'])
                ->whereNumber('examId')
                ->whereNumber('blockId')
                ->middleware('throttle:proctoring-write');
            Route::post('/superadmin/exams/{examId}/monitor-blocks/auto-assign', [MonitorBlockController::class, 'autoAssign'])
                ->whereNumber('examId')
                ->middleware('throttle:proctoring-write');
            Route::post('/superadmin/exams/{examId}/attempts/{attemptId}/monitor-block', [MonitorBlockController::class, 'moveAttempt'])
                ->whereNumber('examId')
                ->whereNumber('attemptId')
                ->middleware('throttle:proctoring-write');
            Route::post('/superadmin/exams/{examId}/students/bulk-monitor-block', [MonitorBlockController::class, 'bulkMoveStudents'])
                ->whereNumber('examId')
                ->middleware('throttle:proctoring-write');
            Route::post('/superadmin/exams/{examId}/students/{studentId}/monitor-block', [MonitorBlockController::class, 'moveStudent'])
                ->whereNumber('examId')
                ->whereNumber('studentId')
                ->middleware('throttle:proctoring-write');
        });

        Route::middleware(AuthenticateJwt::class.':student')->group(function () {
            Route::post('/student/exams/{exam}/violations', [StudentProctoringController::class, 'logViolation'])
                ->whereNumber('exam')
                ->middleware('throttle:proctoring-write');
            Route::post('/student/attempts/{attemptId}/streams/signal', [StudentProctoringController::class, 'signal'])
                ->whereNumber('attemptId')
                ->middleware('throttle:proctoring-signal');
            Route::get('/student/attempts/{attemptId}/signals/poll', [StudentProctoringController::class, 'pollSignals'])
                ->whereNumber('attemptId')
                ->middleware('throttle:proctoring-signal');
            Route::get('/student/attempts/{attemptId}/livekit-token', [\App\Http\Controllers\Api\LiveKitController::class, 'studentToken'])
                ->whereNumber('attemptId')
                ->middleware('throttle:proctoring-signal');
        });
    });
