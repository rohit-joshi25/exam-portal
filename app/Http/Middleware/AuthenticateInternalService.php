<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateInternalService
{
    public function handle(Request $request, Closure $next): Response
    {
        $expected = (string) (config('services.internal_service_key')
            ?: config('services.notification.internal_service_key')
            ?: env('AUTH_INTERNAL_SERVICE_KEY')
            ?: env('INTERNAL_SERVICE_KEY')
            ?: '');
        $provided = (string) $request->header('X-OEMS-Internal-Key', '');

        if ($expected === '' || ! hash_equals($expected, $provided)) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        return $next($request);
    }
}
