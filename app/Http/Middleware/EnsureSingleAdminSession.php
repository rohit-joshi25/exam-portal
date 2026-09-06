<?php

namespace App\Http\Middleware;

use App\Support\SingleSession;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keep only one active admin (school admin / invigilator / staff) session.
 */
class EnsureSingleAdminSession
{
    public function handle(Request $request, Closure $next): Response
    {
        $admin = Auth::guard('admin')->user();
        if (! $admin) {
            return $next($request);
        }

        if (! SingleSession::isCurrent('admin', (int) $admin->id, $request->session()->getId())) {
            Auth::guard('admin')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->guest(route('admin.login'))
                ->with('error', SingleSession::messageForGuard('admin'));
        }

        return $next($request);
    }
}
