<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use App\Http\Middleware\EnsureAdminRole;
use App\Http\Middleware\EnsureAdminSectionAccess;
use App\Http\Middleware\LogAuthenticatedActivity;
use App\Http\Middleware\LogHttpRequest;
use App\Http\Middleware\EnsureSuperAdminSectionAccess;
use Illuminate\Auth\Middleware\RedirectIfAuthenticated;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        api: __DIR__.'/../routes/api.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // TLS terminates at host nginx; container sees plain HTTP. Trust
        // X-Forwarded-Proto so route()/url() and form actions stay https.
        $middleware->trustProxies(
            at: '*',
            headers: Request::HEADER_X_FORWARDED_FOR
                | Request::HEADER_X_FORWARDED_HOST
                | Request::HEADER_X_FORWARDED_PORT
                | Request::HEADER_X_FORWARDED_PROTO
                | Request::HEADER_X_FORWARDED_AWS_ELB
        );

        $middleware->redirectGuestsTo(function (Request $request) {
            if ($request->is('admin', 'admin/*') || $request->routeIs('admin.*')) {
                return route('admin.login');
            }

            if ($request->is('superadmin', 'superadmin/*') || $request->routeIs('superadmin.*')) {
                return route('superadmin.login');
            }

            if ($request->is('student', 'student/*') || $request->routeIs('student.*')) {
                return route('student.login');
            }

            return route('welcome');
        });

        RedirectIfAuthenticated::redirectUsing(function (Request $request) {
            if (Auth::guard('superadmin')->check()) {
                return route('superadmin.dashboard');
            }

            if (Auth::guard('admin')->check()) {
                return route('admin.dashboard');
            }

            if (Auth::guard('web')->check()) {
                return route('student.dashboard');
            }

            return route('welcome');
        });

        $middleware->append(LogHttpRequest::class);
        // Browser security headers are set at the nginx edge for oems.*
        // (see devops/nginx/sites-available/oems.savantxtechnologies.com).
        // App\Http\Middleware\SecurityHeaders remains available for direct :3000 access if needed.

        $middleware->web(append: [
            LogAuthenticatedActivity::class,
            \App\Http\Middleware\NotifyKickedSession::class,
        ]);

        $middleware->alias([
            'admin.role' => EnsureAdminRole::class,
            'admin.section' => EnsureAdminSectionAccess::class,
            'superadmin.section' => EnsureSuperAdminSectionAccess::class,
            'student.password.changed' => \App\Http\Middleware\EnsureStudentPasswordChanged::class,
            'student.microservice.token' => \App\Http\Middleware\EnsureStudentMicroserviceToken::class,
            'internal.service' => \App\Http\Middleware\AuthenticateInternalService::class,
            'admin.single.session' => \App\Http\Middleware\EnsureSingleAdminSession::class,
            'student.single.session' => \App\Http\Middleware\EnsureSingleStudentSession::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->renderable(function (\Illuminate\Auth\AuthenticationException $e, Request $request) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Unauthenticated.'], 401);
            }

            $redirect = match (true) {
                $request->is('admin', 'admin/*') || $request->routeIs('admin.*') => route('admin.login'),
                $request->is('superadmin', 'superadmin/*') || $request->routeIs('superadmin.*') => route('superadmin.login'),
                $request->is('student', 'student/*') || $request->routeIs('student.*') => route('student.login'),
                default => route('welcome'),
            };

            return redirect()->guest($redirect)->with('warning', 'Your session has expired. Please log in again.');
        });
    })->withSchedule(function (\Illuminate\Console\Scheduling\Schedule $schedule): void {
        $schedule->command('violations:prune-snapshots')->dailyAt('02:30');
        $schedule->command('integrity:alert-spike')->hourly();
    })->create();
