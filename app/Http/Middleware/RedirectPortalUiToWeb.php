<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * When a portal UI flag is on, send browser traffic to vidyasetu-web (:3013).
 */
class RedirectPortalUiToWeb
{
    public function handle(Request $request, Closure $next, string $portal): Response
    {
        $flag = match ($portal) {
            'student' => (bool) config('ui.student_use_web', false),
            'admin' => (bool) config('ui.admin_use_web', false),
            'superadmin' => (bool) config('ui.superadmin_use_web', false),
            default => false,
        };

        if (! $flag) {
            return $next($request);
        }

        $base = rtrim((string) config('ui.web_url', 'http://127.0.0.1:3013'), '/');
        $target = $base.$request->getRequestUri();

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => false,
                'message' => 'This portal UI has moved to vidyasetu-web. Use '.$base,
                'redirect' => $target,
            ], 410);
        }

        return redirect()->away($target);
    }
}
