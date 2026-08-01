<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePortalSession
{
    public function handle(Request $request, Closure $next, string $portal): Response
    {
        $tokenKey = $portal.'_auth_token';
        if (! $request->session()->get($tokenKey)) {
            return redirect()->route($portal.'.login')
                ->with('error', 'Please log in to continue.');
        }

        $request->attributes->set('portal', $portal);
        $request->attributes->set('bearer_token', (string) $request->session()->get($tokenKey));

        return $next($request);
    }
}
