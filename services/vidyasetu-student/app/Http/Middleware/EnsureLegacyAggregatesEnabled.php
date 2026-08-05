<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureLegacyAggregatesEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! (bool) config('student.legacy_aggregates', true)) {
            return response()->json([
                'success' => false,
                'message' => 'This aggregate endpoint is disabled. Use BFF / exam-engine / notification-service.',
            ], 501);
        }

        return $next($request);
    }
}
