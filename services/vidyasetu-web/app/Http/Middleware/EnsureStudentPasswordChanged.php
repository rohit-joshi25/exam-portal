<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Force students with must_change_password to set a new password before portal use.
 */
class EnsureStudentPasswordChanged
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->session()->get('student_auth_token')) {
            return $next($request);
        }

        $mustChange = (bool) $request->session()->get('student_must_change_password', false);
        if (! $mustChange) {
            $user = $request->session()->get('student_user', []);
            $mustChange = is_array($user) && ! empty($user['must_change_password']);
        }

        if (! $mustChange) {
            return $next($request);
        }

        if ($request->routeIs('student.password.force', 'student.password.force.update', 'student.logout')) {
            return $next($request);
        }

        return redirect()->route('student.password.force');
    }
}
