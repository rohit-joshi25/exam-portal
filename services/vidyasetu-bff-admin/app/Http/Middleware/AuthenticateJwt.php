<?php

namespace App\Http\Middleware;

use App\Services\JwtService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * JWT-only auth for BFF (no domain DB / Eloquent actor lookup).
 * Trusts verified claims; downstream micros re-validate the same token.
 */
class AuthenticateJwt
{
    public function __construct(
        private readonly JwtService $jwt,
    ) {}

    public function handle(Request $request, Closure $next, string $actors = 'student'): Response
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

            $request->attributes->set('auth_actor', $actor);
            $request->attributes->set('auth_payload', $payload);
            $request->attributes->set('auth_user_id', $userId);
            $request->attributes->set('auth_school_id', isset($payload['school_id']) ? (int) $payload['school_id'] : null);
            $request->attributes->set('bearer_token', $token);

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
}
