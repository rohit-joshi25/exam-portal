<?php

use App\Http\Controllers\Api\AdminRegistrationController;
use App\Http\Controllers\Api\AdminSlotController;
use App\Http\Controllers\Api\PaymentWebhookController;
use App\Http\Controllers\Api\PublicOlympiadController;
use App\Http\Controllers\Api\SchoolPaymentCredentialController;
use App\Http\Controllers\HealthController;
use App\Http\Middleware\AuthenticateJwt;
use Illuminate\Support\Facades\Route;

Route::get('/health', HealthController::class);

// Gateway webhooks: gateway secret validation only (no JWT / internal key).
Route::prefix('api/v1/webhooks')->group(function () {
    Route::post('/razorpay', [PaymentWebhookController::class, 'razorpay'])
        ->middleware('throttle:registration-write');
    Route::post('/cashfree', [PaymentWebhookController::class, 'cashfree'])
        ->middleware('throttle:registration-write');
});

Route::prefix('api/v1')
    ->middleware('internal.service')
    ->group(function () {
        // Public olympiad wizard (token-scoped, no JWT)
        Route::get('/olympiad/{token}', [PublicOlympiadController::class, 'show'])
            ->middleware('throttle:registration-read');
        Route::post('/olympiad/{token}/check', [PublicOlympiadController::class, 'checkContact'])
            ->middleware('throttle:registration-write');
        Route::post('/olympiad/{token}/step1', [PublicOlympiadController::class, 'saveStep1'])
            ->middleware('throttle:registration-write');
        Route::post('/olympiad/{token}/preview/confirm', [PublicOlympiadController::class, 'confirmPreview'])
            ->middleware('throttle:registration-write');
        Route::post('/olympiad/{token}/payment/failed', [PublicOlympiadController::class, 'markPaymentFailed'])
            ->middleware('throttle:registration-write');
        Route::post('/olympiad/{token}/payment/order', [PublicOlympiadController::class, 'createPaymentOrder'])
            ->middleware('throttle:registration-write');
        Route::post('/olympiad/{token}/payment/verify', [PublicOlympiadController::class, 'verifyPayment'])
            ->middleware('throttle:registration-write');
        Route::get('/olympiad/resume/{resumeToken}', [PublicOlympiadController::class, 'resume'])
            ->middleware('throttle:registration-read');
        Route::post('/olympiad/resume/{resumeToken}/payment/verify-cashfree', [PublicOlympiadController::class, 'verifyCashfreeByResume'])
            ->middleware('throttle:registration-write');
        Route::post('/olympiad/resume/{resumeToken}/payment/capture-paypal', [PublicOlympiadController::class, 'capturePaypalByResume'])
            ->middleware('throttle:registration-write');
        Route::post('/olympiad/status/lookup', [PublicOlympiadController::class, 'lookupStatus'])
            ->middleware('throttle:registration-write');

        Route::middleware(AuthenticateJwt::class.':superadmin')->group(function () {
            Route::get('/superadmin/schools/{schoolId}/payment-credentials', [SchoolPaymentCredentialController::class, 'show'])
                ->middleware('throttle:registration-read')
                ->whereNumber('schoolId');
            Route::put('/superadmin/schools/{schoolId}/payment-credentials', [SchoolPaymentCredentialController::class, 'update'])
                ->middleware('throttle:registration-write')
                ->whereNumber('schoolId');
        });

        Route::middleware(AuthenticateJwt::class.':admin')->group(function () {
            Route::get('/admin/exams/{examId}/registrations', [AdminRegistrationController::class, 'index'])
                ->middleware('throttle:registration-read')
                ->whereNumber('examId');
            Route::post('/admin/exams/{examId}/registrations', [AdminRegistrationController::class, 'store'])
                ->middleware('throttle:registration-write')
                ->whereNumber('examId');
            Route::post('/admin/exams/{examId}/registrations/from-students', [AdminRegistrationController::class, 'fromStudents'])
                ->middleware('throttle:registration-write')
                ->whereNumber('examId');
            Route::post('/admin/exams/{examId}/registrations/bulk-slot', [AdminRegistrationController::class, 'bulkAssignSlot'])
                ->middleware('throttle:registration-write')
                ->whereNumber('examId');
            Route::post('/admin/exams/{examId}/registrations/{registrationId}/slot', [AdminRegistrationController::class, 'assignSlot'])
                ->middleware('throttle:registration-write')
                ->whereNumber('examId')
                ->whereNumber('registrationId');
            Route::post('/admin/exams/{examId}/registrations/{registrationId}/refund', [AdminRegistrationController::class, 'refund'])
                ->middleware('throttle:registration-write')
                ->whereNumber('examId')
                ->whereNumber('registrationId');
            Route::put('/admin/exams/{examId}/registration-settings', [AdminRegistrationController::class, 'updateSettings'])
                ->middleware('throttle:registration-write')
                ->whereNumber('examId');

            Route::get('/admin/exams/{examId}/slots', [AdminSlotController::class, 'index'])
                ->middleware('throttle:registration-read')
                ->whereNumber('examId');
            Route::post('/admin/exams/{examId}/slots', [AdminSlotController::class, 'store'])
                ->middleware('throttle:registration-write')
                ->whereNumber('examId');
            Route::put('/admin/exams/{examId}/slots/{slotId}', [AdminSlotController::class, 'update'])
                ->middleware('throttle:registration-write')
                ->whereNumber('examId')
                ->whereNumber('slotId');
            Route::delete('/admin/exams/{examId}/slots/{slotId}', [AdminSlotController::class, 'destroy'])
                ->middleware('throttle:registration-write')
                ->whereNumber('examId')
                ->whereNumber('slotId');
        });
    });
