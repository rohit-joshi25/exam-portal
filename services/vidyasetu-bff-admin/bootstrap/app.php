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
<<<<<<< HEAD:services/vidyasetu-bff-admin/bootstrap/app.php
            \App\Http\Middleware\LogIdentityApiRequest::class,
=======
>>>>>>> d7dabc4208b3195e59ad8f62b05e78d985624c36:services/student-auth-laravel/bootstrap/app.php
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
