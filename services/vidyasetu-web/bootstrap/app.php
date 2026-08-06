<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'portal' => \App\Http\Middleware\EnsurePortalSession::class,
        ]);

        // Behind Kong/nginx TLS termination — trust X-Forwarded-* so secure cookies work.
        $middleware->trustProxies(at: '*');

        $middleware->appendToGroup('web', [
            \App\Http\Middleware\SecurityHeaders::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (HttpExceptionInterface $e, Request $request) {
            if ($request->expectsJson()) {
                return null;
            }

            $status = $e->getStatusCode();
            if (! in_array($status, [401, 403, 503], true)) {
                return null;
            }

            return response()->view('errors.'.$status, [
                'title' => match ($status) {
                    401 => 'Sign in required',
                    403 => 'Access denied',
                    503 => 'Portal temporarily unavailable',
                },
                'message' => $e->getMessage() !== '' ? $e->getMessage() : null,
            ], $status);
        });
    })->create();
