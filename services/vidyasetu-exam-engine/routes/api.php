<?php

use App\Http\Controllers\Api\AdminAttemptController;
use App\Http\Controllers\Api\AdminExamController;
use App\Http\Controllers\Api\AdminExamSlotController;
use App\Http\Controllers\Api\AdminResultController;
use App\Http\Controllers\Api\StudentExamController;
use App\Http\Controllers\Api\SuperAdminExamController;
use App\Http\Controllers\HealthController;
use App\Http\Middleware\AuthenticateJwt;
use Illuminate\Support\Facades\Route;

Route::get('/health', HealthController::class);

Route::prefix('api/v1')
    ->middleware('internal.service')
    ->group(function () {
        Route::middleware(AuthenticateJwt::class.':admin')->group(function () {
            Route::get('/exams', [AdminExamController::class, 'index'])
                ->middleware('throttle:exam-read');
            Route::post('/exams', [AdminExamController::class, 'store'])
                ->middleware('throttle:exam-write');
            Route::get('/exams/{exam}', [AdminExamController::class, 'show'])
                ->whereNumber('exam')
                ->middleware('throttle:exam-read');
            Route::put('/exams/{exam}', [AdminExamController::class, 'update'])
                ->whereNumber('exam')
                ->middleware('throttle:exam-write');
            Route::put('/exams/{exam}/questions', [AdminExamController::class, 'attachQuestions'])
                ->whereNumber('exam')
                ->middleware('throttle:exam-write');
            Route::put('/exams/{exam}/schedule', [AdminExamController::class, 'updateSchedule'])
                ->whereNumber('exam')
                ->middleware('throttle:exam-write');
            Route::post('/exams/{exam}/publish', [AdminExamController::class, 'publish'])
                ->whereNumber('exam')
                ->middleware('throttle:exam-write');
            Route::post('/exams/{exam}/close', [AdminExamController::class, 'close'])
                ->whereNumber('exam')
                ->middleware('throttle:exam-write');

            Route::get('/exams/{exam}/slots', [AdminExamSlotController::class, 'index'])
                ->whereNumber('exam')
                ->middleware('throttle:exam-read');
            Route::post('/exams/{exam}/slots', [AdminExamSlotController::class, 'store'])
                ->whereNumber('exam')
                ->middleware('throttle:exam-write');
            Route::put('/exams/{exam}/slots/{slot}', [AdminExamSlotController::class, 'update'])
                ->whereNumber('exam')
                ->whereNumber('slot')
                ->middleware('throttle:exam-write');
            Route::delete('/exams/{exam}/slots/{slot}', [AdminExamSlotController::class, 'destroy'])
                ->whereNumber('exam')
                ->whereNumber('slot')
                ->middleware('throttle:exam-write');

            Route::post('/attempts/{attemptId}/terminate', [AdminAttemptController::class, 'terminate'])
                ->whereNumber('attemptId')
                ->middleware('throttle:exam-write');
            Route::post('/attempts/{attemptId}/force-submit', [AdminAttemptController::class, 'forceSubmit'])
                ->whereNumber('attemptId')
                ->middleware('throttle:exam-write');
            Route::post('/attempts/{attemptId}/extend', [AdminAttemptController::class, 'extend'])
                ->whereNumber('attemptId')
                ->middleware('throttle:exam-write');
            Route::post('/students/{userId}/exams/{examId}/reset', [AdminAttemptController::class, 'reset'])
                ->whereNumber('userId')
                ->whereNumber('examId')
                ->middleware('throttle:exam-write');

            Route::get('/results/pending', [AdminResultController::class, 'pending'])
                ->middleware('throttle:exam-read');
            Route::get('/results/attempts', [AdminResultController::class, 'attempts'])
                ->middleware('throttle:exam-read');
            Route::get('/attempts/{attemptId}', [AdminResultController::class, 'showAttempt'])
                ->whereNumber('attemptId')
                ->middleware('throttle:exam-read');
            Route::post('/answers/{answerId}/correct', [AdminResultController::class, 'markAnswerCorrect'])
                ->whereNumber('answerId')
                ->middleware('throttle:exam-write');
            Route::post('/answers/{answerId}/wrong', [AdminResultController::class, 'markAnswerWrong'])
                ->whereNumber('answerId')
                ->middleware('throttle:exam-write');
            Route::post('/attempts/{attemptId}/approve', [AdminResultController::class, 'approve'])
                ->whereNumber('attemptId')
                ->middleware('throttle:exam-write');
            Route::post('/attempts/{attemptId}/reject', [AdminResultController::class, 'reject'])
                ->whereNumber('attemptId')
                ->middleware('throttle:exam-write');

            Route::get('/exams/{exam}/solution', [AdminExamController::class, 'solution'])
                ->whereNumber('exam')
                ->middleware('throttle:exam-read');
        });

        Route::middleware(AuthenticateJwt::class.':superadmin')->group(function () {
            Route::get('/superadmin/exams', [SuperAdminExamController::class, 'index'])
                ->middleware('throttle:exam-read');
            Route::get('/superadmin/exams/{exam}', [SuperAdminExamController::class, 'show'])
                ->whereNumber('exam')
                ->middleware('throttle:exam-read');
            Route::post('/superadmin/exams/{exam}/force-close', [SuperAdminExamController::class, 'forceClose'])
                ->whereNumber('exam')
                ->middleware('throttle:exam-write');

            Route::post('/superadmin/attempts/{attemptId}/terminate', [AdminAttemptController::class, 'terminate'])
                ->whereNumber('attemptId')
                ->middleware('throttle:exam-write');
            Route::post('/superadmin/attempts/{attemptId}/force-submit', [AdminAttemptController::class, 'forceSubmit'])
                ->whereNumber('attemptId')
                ->middleware('throttle:exam-write');
            Route::post('/superadmin/attempts/{attemptId}/extend', [AdminAttemptController::class, 'extend'])
                ->whereNumber('attemptId')
                ->middleware('throttle:exam-write');
            Route::post('/superadmin/students/{userId}/exams/{examId}/reset', [AdminAttemptController::class, 'reset'])
                ->whereNumber('userId')
                ->whereNumber('examId')
                ->middleware('throttle:exam-write');
        });

        Route::middleware(AuthenticateJwt::class.':student')->group(function () {
            Route::get('/student/exams', [StudentExamController::class, 'index'])
                ->middleware('throttle:exam-read');
            Route::get('/student/exams/mock', [StudentExamController::class, 'mock'])
                ->middleware('throttle:exam-read');
            Route::post('/student/exams/{exam}/start', [StudentExamController::class, 'start'])
                ->whereNumber('exam')
                ->middleware('throttle:exam-write');
            Route::post('/student/exams/{exam}/heartbeat', [StudentExamController::class, 'heartbeat'])
                ->whereNumber('exam')
                ->middleware(['exam.session', 'throttle:exam-heartbeat']);
            Route::post('/student/exams/{exam}/answers', [StudentExamController::class, 'saveAnswers'])
                ->whereNumber('exam')
                ->middleware(['exam.session', 'throttle:exam-write']);
            Route::post('/student/exams/{exam}/submit', [StudentExamController::class, 'submit'])
                ->whereNumber('exam')
                ->middleware(['exam.session', 'throttle:exam-write']);
        });
    });
