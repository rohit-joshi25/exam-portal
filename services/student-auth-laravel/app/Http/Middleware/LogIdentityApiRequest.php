<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class LogIdentityApiRequest
{
    public function handle(Request $request, Closure $next): Response
    {
        $start = microtime(true);
        $response = $next($request);

        if (app()->environment('local')) {
            $ms = (int) round((microtime(true) - $start) * 1000);
            error_log(sprintf(
                '[identity] %s %s -> %d (%dms)',
                $request->method(),
                $request->path(),
                $response->getStatusCode(),
                $ms,
            ));
        }

        return $response;
    }
}
