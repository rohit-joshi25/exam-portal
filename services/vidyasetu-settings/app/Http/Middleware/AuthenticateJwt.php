<?php

namespace App\Http\Middleware;

use App\Models\Admin;
use App\Models\SuperAdmin;
use App\Models\User;
use App\Services\JwtService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * JWT auth for settings-service.
 * Prefer Eloquent actor when present; for superadmin, trust verified claims
 * (BFFs already validated the same token; shared DB may lag local logins).
 */
class AuthenticateJwt
{
    public function __construct(
        private readonly JwtService $jwt,
    ) {}

    public function handle(Request $request, Closure $next, string $actors = 'admin'): Response
    {
        $header = (string) $request->header('Authorization', '');
        if (! str_starts_with($header, 'Bearer ')) {
            return response()->json(['message' => 'Unauthorized.'], 401);
        }

        $token = trim(substr($header, 7));
        if ($token === '') {
            return response()->json(['message' => 'Unauthorized.'], 401);
        }

        foreach ($this->parseActors($actors) as $actor) {
            $payload = $this->jwt->decode($token, $actor);
            if ($payload === null) {
                continue;
            }

            $userId = (int) ($payload['sub'] ?? 0);
            if ($userId <= 0) {
                continue;
            }

            $model = $this->resolveActorModel($actor, $userId);

            // Superadmin platform settings: JWT signature + actor claim is enough.
            // Admin/student school-scoped routes still require a live Eloquent row.
            if ($model === null && $actor !== 'superadmin') {
                continue;
            }

            $request->attributes->set('auth_actor', $actor);
            $request->attributes->set('auth_user', $model);
            $request->attributes->set('auth_user_id', $userId);
            $request->attributes->set('auth_payload', $payload);

            return $next($request);
        }

        return response()->json(['message' => 'Unauthorized.'], 401);
    }

    /**
     * @return list<string>
     */
    private function parseActors(string $actors): array
    {
        return array_values(array_filter(array_map('trim', explode(',', $actors))));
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
