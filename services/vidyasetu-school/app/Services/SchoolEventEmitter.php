<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Emit school lifecycle events for reporting / dependent services.
 * School-service owns the state change; consumers own their reactions.
 */
class SchoolEventEmitter
{
    /**
     * @param  array<string, mixed>  $context
     */
    public function schoolSuspended(int $schoolId, array $context = []): void
    {
        $this->emit('school.suspended', $schoolId, $context);
    }

    /**
     * @param  array<string, mixed>  $context
     */
    public function schoolReactivated(int $schoolId, array $context = []): void
    {
        $this->emit('school.reactivated', $schoolId, $context);
    }

    /**
     * @param  array<string, mixed>  $context
     */
    private function emit(string $event, int $schoolId, array $context): void
    {
        $payload = [
            'event' => $event,
            'school_id' => $schoolId,
            'occurred_at' => now()->toIso8601String(),
            'context' => $context,
        ];

        Log::info($event, $payload);

        $url = rtrim((string) config('school.reporting_service_url', ''), '/');
        if ($url === '') {
            return;
        }

        $endpoint = $url.'/api/v1/events/school';
        $key = (string) config('school.internal_service_key', '');

        dispatch(function () use ($endpoint, $key, $payload) {
            try {
                $request = Http::timeout(2)->acceptJson()->asJson();
                if ($key !== '') {
                    $request = $request->withHeaders(['X-OEMS-Internal-Key' => $key]);
                }
                $request->post($endpoint, $payload);
            } catch (\Throwable $e) {
                Log::warning('School event emit failed', [
                    'event' => $payload['event'] ?? null,
                    'message' => $e->getMessage(),
                ]);
            }
        })->afterResponse();
    }
}
