<?php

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
