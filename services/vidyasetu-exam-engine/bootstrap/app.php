<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        apiPrefix: '',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->api(prepend: [
            \Illuminate\Http\Middleware\HandleCors::class,
            \App\Http\Middleware\LogIdentityApiRequest::class,
        ]);

        $middleware->alias([
            'internal.service' => \App\Http\Middleware\AuthenticateInternalService::class,
            'exam.session' => \App\Http\Middleware\EnsureExamSessionIsValid::class,
        ]);

        // BUG-017: ThrottleRequests must run after JWT auth so rate limiters see auth_user.
        $middleware->priority([
            \App\Http\Middleware\AuthenticateJwt::class,
            \Illuminate\Routing\Middleware\ThrottleRequests::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
