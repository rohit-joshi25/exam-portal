<?php

namespace App\Http\Middleware;

use App\Models\Admin;
use App\Models\SuperAdmin;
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

    public function handle(Request $request, Closure $next, string $actor = 'admin'): Response
    {
        $header = (string) $request->header('Authorization', '');
        if (! str_starts_with($header, 'Bearer ')) {
            return response()->json(['message' => 'Unauthorized.'], 401);
        }

        $token = trim(substr($header, 7));
        if ($token === '') {
            return response()->json(['message' => 'Unauthorized.'], 401);
        }

        $payload = $this->jwt->decode($token, $actor);
        if ($payload === null) {
            return response()->json(['message' => 'Unauthorized.'], 401);
        }

        $userId = (int) ($payload['sub'] ?? 0);
        if ($userId <= 0) {
            return response()->json(['message' => 'Unauthorized.'], 401);
        }

        $model = match ($actor) {
            'superadmin' => SuperAdmin::query()->whereKey($userId)->where('is_active', true)->first(),
            'student' => User::query()
                ->whereKey($userId)
                ->where('role', 'student')
                ->where('status', 'active')
                ->first(),
            default => Admin::query()->whereKey($userId)->where('status', 'active')->first(),
        };

        if ($model === null) {
            return response()->json(['message' => 'Unauthorized.'], 401);
        }

        $request->attributes->set('auth_actor', $actor);
        $request->attributes->set('auth_user', $model);
        $request->attributes->set('auth_payload', $payload);

        return $next($request);
    }
}
