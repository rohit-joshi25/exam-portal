<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Fire-and-forget login events for vidyasetu-reporting (security audit).
 * Identity does not own security log writes — it only emits the event.
 */
class AuthEventEmitter
{
    /**
     * @param  array<string, mixed>  $context
     */
    public function loginSucceeded(string $actor, int $subjectId, ?int $schoolId, string $method, array $context = []): void
    {
        $payload = [
            'event' => 'identity.login.succeeded',
            'actor' => $actor,
            'subject_id' => $subjectId,
            'school_id' => $schoolId,
            'method' => $method,
            'occurred_at' => now()->toIso8601String(),
            'context' => $context,
        ];

        Log::info('identity.login.succeeded', $payload);

        $url = rtrim((string) config('identity.reporting_service_url', ''), '/');
        if ($url === '') {
            return;
        }

        $endpoint = $url.'/api/v1/events/auth';
        $key = (string) config('identity.internal_service_key', '');

        dispatch(function () use ($endpoint, $key, $payload) {
            try {
                $request = Http::timeout(2)->acceptJson()->asJson();
                if ($key !== '') {
                    $request = $request->withHeaders(['X-OEMS-Internal-Key' => $key]);
                }
                $request->post($endpoint, $payload);
            } catch (\Throwable $e) {
                Log::warning('Auth event emit failed', ['message' => $e->getMessage()]);
            }
        })->afterResponse();
    }
}
