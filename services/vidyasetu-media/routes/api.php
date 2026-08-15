<?php

use App\Http\Controllers\Api\MediaAssetController;
use App\Http\Controllers\HealthController;
use App\Http\Middleware\AuthenticateJwt;
use Illuminate\Support\Facades\Route;

Route::get('/health', HealthController::class);

Route::prefix('api/v1')
    ->middleware('internal.service')
    ->group(function () {
        Route::post('/internal/assets/from-data-url', [MediaAssetController::class, 'storeFromDataUrl'])
            ->middleware('throttle:media-write');
        Route::post('/internal/assets/upload', [MediaAssetController::class, 'storeUpload'])
            ->middleware('throttle:media-write');
        Route::get('/internal/assets/by-key', [MediaAssetController::class, 'streamByKey'])
            ->middleware('throttle:media-read');
        Route::get('/internal/assets/{assetUuid}/download-url', [MediaAssetController::class, 'internalDownloadUrl'])
            ->middleware('throttle:media-read');

        Route::middleware(AuthenticateJwt::class.':admin,student,superadmin')->group(function () {
            Route::post('/assets/presign-upload', [MediaAssetController::class, 'presignUpload'])
                ->middleware('throttle:media-write');
            Route::post('/assets/{assetUuid}/confirm-upload', [MediaAssetController::class, 'confirmUpload'])
                ->middleware('throttle:media-write');
            Route::get('/assets/{assetUuid}/download-url', [MediaAssetController::class, 'downloadUrl'])
                ->middleware('throttle:media-read');
            Route::get('/assets/{assetUuid}', [MediaAssetController::class, 'show'])
                ->middleware('throttle:media-read');
        });
    });
