<?php

namespace App\Http\Middleware;

use App\Exceptions\IdentityServiceException;
use App\Services\Auth\IdentityAuthClient;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class EnsureStudentMicroserviceToken
{
    public function __construct(
        private readonly IdentityAuthClient $identity,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || $user->role !== 'student') {
            return $next($request);
        }

        if ($request->routeIs('student.logout')) {
            return $next($request);
        }

        $token = $request->session()->get('student_auth_token');
        if (is_string($token) && $token !== '') {
            return $next($request);
        }

        try {
            $result = $this->identity->issueStudentTokens((int) $user->id);
        } catch (IdentityServiceException $e) {
            Log::warning('Could not reissue student JWT', [
                'user_id' => $user->id,
                'message' => $e->getMessage(),
            ]);

            return $next($request);
        }

        if (! ($result['success'] ?? false) || empty($result['token'])) {
            Log::warning('Student JWT reissue returned no token', [
                'user_id' => $user->id,
                'message' => $result['message'] ?? null,
            ]);

            return $next($request);
        }

        $request->session()->put('student_auth_token', $result['token']);
        $request->session()->put('student_refresh_token', $result['refresh_token'] ?? null);

        return $next($request);
    }
}
