<?php

use App\Http\Controllers\Api\ContractController;
use App\Http\Controllers\HealthController;
use App\Http\Middleware\AuthenticateJwt;
use Illuminate\Support\Facades\Route;

Route::get('/health', HealthController::class);

Route::prefix('api/v1')
    ->middleware('internal.service')
    ->group(function () {
        Route::middleware(AuthenticateJwt::class.':superadmin')->group(function () {
            Route::get('/contracts', [ContractController::class, 'index'])
                ->middleware('throttle:contracts-read');
            Route::post('/contracts', [ContractController::class, 'store'])
                ->middleware('throttle:contracts-write');
            Route::get('/contracts/{contract}', [ContractController::class, 'show'])
                ->middleware('throttle:contracts-read')
                ->whereNumber('contract');
            Route::put('/contracts/{contract}', [ContractController::class, 'update'])
                ->middleware('throttle:contracts-write')
                ->whereNumber('contract');
            Route::post('/contracts/{contract}/activate', [ContractController::class, 'activate'])
                ->middleware('throttle:contracts-write')
                ->whereNumber('contract');
            Route::post('/contracts/{contract}/suspend', [ContractController::class, 'suspend'])
                ->middleware('throttle:contracts-write')
                ->whereNumber('contract');
            Route::post('/contracts/{contract}/renew', [ContractController::class, 'renew'])
                ->middleware('throttle:contracts-write')
                ->whereNumber('contract');

            Route::get('/schools/{school}/contracts', [ContractController::class, 'schoolContracts'])
                ->middleware('throttle:contracts-read')
                ->whereNumber('school');
            Route::get('/schools/{school}/subscription', [ContractController::class, 'schoolSubscription'])
                ->middleware('throttle:contracts-read')
                ->whereNumber('school');
        });
    });
