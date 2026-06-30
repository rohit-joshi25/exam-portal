<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureStudentPasswordChanged
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user || $user->role !== 'student' || !$user->must_change_password) {
            return $next($request);
        }

        if ($request->routeIs(
            'student.password.force',
            'student.password.force.update',
            'student.logout',
        )) {
            return $next($request);
        }

        return redirect()->route('student.password.force');
    }
}
