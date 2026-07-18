<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateInternalService
{
    public function handle(Request $request, Closure $next): Response
    {
        $expected = (string) config('question_bank.internal_service_key', '');

        if ($expected === '') {
            return response()->json(['message' => 'Service misconfigured.'], 503);
        }

        $provided = (string) $request->header('X-OEMS-Internal-Key', '');

        if ($provided === '' || ! hash_equals($expected, $provided)) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $request->attributes->set('internal_service_authenticated', true);

        return $next($request);
    }
}
