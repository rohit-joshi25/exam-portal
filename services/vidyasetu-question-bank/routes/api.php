<?php

use App\Http\Controllers\Api\PassageController;
use App\Http\Controllers\Api\QuestionController;
use App\Http\Controllers\Api\QuestionImportController;
use App\Http\Controllers\Api\CatalogController;
use App\Http\Controllers\HealthController;
use App\Http\Middleware\AuthenticateJwt;
use Illuminate\Support\Facades\Route;

Route::get('/health', HealthController::class);

Route::prefix('api/v1')
    ->middleware('internal.service')
    ->group(function () {
        Route::post('/internal/questions/by-ids', [QuestionController::class, 'batchByIds'])
            ->middleware('throttle:question-bank-read');
        Route::post('/internal/questions/validate', [QuestionController::class, 'validateIds'])
            ->middleware('throttle:question-bank-read');

        Route::middleware(AuthenticateJwt::class.':admin')->group(function () {
            Route::get('/questions/meta', [QuestionController::class, 'meta'])
                ->middleware('throttle:question-bank-read');
            Route::post('/catalog/classes', [CatalogController::class, 'storeClass'])
                ->middleware('throttle:question-bank-write');
            Route::post('/catalog/subjects', [CatalogController::class, 'storeSubject'])
                ->middleware('throttle:question-bank-write');
            Route::get('/questions/import/sample', [QuestionImportController::class, 'sample'])
                ->middleware('throttle:question-bank-read');
            Route::post('/questions/import', [QuestionImportController::class, 'import'])
                ->middleware('throttle:question-bank-write');
            Route::post('/questions/bulk-delete', [QuestionController::class, 'bulkDestroy'])
                ->middleware('throttle:question-bank-write');

            Route::get('/questions', [QuestionController::class, 'index'])
                ->middleware('throttle:question-bank-read');
            Route::post('/questions', [QuestionController::class, 'store'])
                ->middleware('throttle:question-bank-write');
            Route::get('/questions/{question}/preview', [QuestionController::class, 'preview'])
                ->middleware('throttle:question-bank-read')
                ->whereNumber('question');
            Route::get('/questions/{question}', [QuestionController::class, 'show'])
                ->middleware('throttle:question-bank-read')
                ->whereNumber('question');
            Route::put('/questions/{question}', [QuestionController::class, 'update'])
                ->middleware('throttle:question-bank-write')
                ->whereNumber('question');
            Route::delete('/questions/{question}', [QuestionController::class, 'destroy'])
                ->middleware('throttle:question-bank-write')
                ->whereNumber('question');

            Route::get('/passages', [PassageController::class, 'index'])
                ->middleware('throttle:question-bank-read');
            Route::post('/passages', [PassageController::class, 'store'])
                ->middleware('throttle:question-bank-write');
            Route::get('/passages/{passage}', [PassageController::class, 'show'])
                ->middleware('throttle:question-bank-read')
                ->whereNumber('passage');
            Route::put('/passages/{passage}', [PassageController::class, 'update'])
                ->middleware('throttle:question-bank-write')
                ->whereNumber('passage');
            Route::delete('/passages/{passage}', [PassageController::class, 'destroy'])
                ->middleware('throttle:question-bank-write')
                ->whereNumber('passage');
        });
    });
