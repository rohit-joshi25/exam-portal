<?php

namespace App\Http\Middleware;

use App\Support\SingleSession;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * After another device logs in, the previous session id is flagged in cache.
 * Show a clear message instead of a silent login redirect.
 */
class NotifyKickedSession
{
    public function handle(Request $request, Closure $next): Response
    {
        $sessionId = $request->session()->getId();
        $guard = SingleSession::pullKickReason($sessionId);

        if ($guard === null) {
            return $next($request);
        }

        $loginRoute = match ($guard) {
            'admin' => 'admin.login',
            'superadmin' => 'superadmin.login',
            default => 'student.login',
        };

        if ($request->routeIs($loginRoute) || $request->routeIs('*.login*')) {
            return redirect()->route($loginRoute)
                ->with('error', SingleSession::messageForGuard($guard));
        }

        return redirect()->guest(route($loginRoute))
            ->with('error', SingleSession::messageForGuard($guard));
    }
}
