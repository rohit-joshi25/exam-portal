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

    public function handle(Request $request, Closure $next, string ...$actors): Response
    {
        $header = (string) $request->header('Authorization', '');
        if (! str_starts_with($header, 'Bearer ')) {
            return response()->json(['message' => 'Unauthorized.'], 401);
        }

        $token = trim(substr($header, 7));
        if ($token === '') {
            return response()->json(['message' => 'Unauthorized.'], 401);
        }

        $actorList = $actors === [] ? ['admin'] : $actors;
        $normalized = [];
        foreach ($actorList as $a) {
            foreach (preg_split('/[|,]/', $a) ?: [] as $part) {
                $part = trim((string) $part);
                if ($part !== '') {
                    $normalized[] = $part;
                }
            }
        }
        $normalized = array_values(array_unique($normalized));

        foreach ($normalized as $actor) {
            $payload = $this->jwt->decode($token, $actor);
            if ($payload === null) {
                continue;
            }

            $userId = (int) ($payload['sub'] ?? 0);
            if ($userId <= 0) {
                continue;
            }

            $model = $this->resolveActorModel($actor, $userId);
            if ($model === null) {
                continue;
            }

            $request->attributes->set('auth_actor', $actor);
            $request->attributes->set('auth_user', $model);
            $request->attributes->set('auth_payload', $payload);

            return $next($request);
        }

        return response()->json(['message' => 'Unauthorized.'], 401);
    }

    private function resolveActorModel(string $actor, int $userId): Admin|SuperAdmin|User|null
    {
        return match ($actor) {
            'superadmin' => SuperAdmin::query()->whereKey($userId)->where('is_active', true)->first(),
            'student' => User::query()
                ->whereKey($userId)
                ->where('role', 'student')
                ->where('status', 'active')
                ->first(),
            default => Admin::query()->whereKey($userId)->where('status', 'active')->first(),
        };
    }
}
