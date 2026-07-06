<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\JwtService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateJwt
{
    public function __construct(
        private readonly JwtService $jwt,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $header = (string) $request->header('Authorization', '');
        if (!str_starts_with($header, 'Bearer ')) {
            return response()->json(['message' => 'Unauthorized.'], 401);
        }

        $token = trim(substr($header, 7));
        if ($token === '') {
            return response()->json(['message' => 'Unauthorized.'], 401);
        }

        $payload = $this->jwt->decode($token);
        if ($payload === null) {
            return response()->json(['message' => 'Unauthorized.'], 401);
        }

        $userId = (int) ($payload['sub'] ?? 0);
        if ($userId <= 0) {
            return response()->json(['message' => 'Unauthorized.'], 401);
        }

        $user = User::query()
            ->whereKey($userId)
            ->where('role', 'student')
            ->where('status', 'active')
            ->first();

        if ($user === null) {
            return response()->json(['message' => 'Unauthorized.'], 401);
        }

        $request->attributes->set('auth_user', $user);

        return $next($request);
    }
}
