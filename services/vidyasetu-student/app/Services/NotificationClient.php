<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Best-effort emit to notification-service (student.welcome, etc.).
 */
class NotificationClient
{
    /**
     * @param  array<string, mixed>  $event
     * @return array{ok:bool,status:?int,body:array<string,mixed>}
     */
    public function emitEvent(array $event): array
    {
        $base = rtrim((string) config('student.notification_service_url', ''), '/');
        if ($base === '' || ! (bool) config('student.notification_enabled', false)) {
            return ['ok' => false, 'status' => null, 'body' => []];
        }

        $key = (string) config('student.internal_service_key', '');
        $timeout = (int) config('student.notification_timeout', 10);

        try {
            $response = Http::timeout($timeout)
                ->acceptJson()
                ->asJson()
                ->withHeaders($key !== '' ? ['X-OEMS-Internal-Key' => $key] : [])
                ->post($base.'/api/v1/events', $event);

            $body = $response->json() ?? [];
            $ok = $response->successful() && ($body['success'] ?? false);

            if (! $ok) {
                Log::warning('student.notification.emit_failed', [
                    'event' => $event['event'] ?? null,
                    'status' => $response->status(),
                ]);
            }

            return ['ok' => $ok, 'status' => $response->status(), 'body' => is_array($body) ? $body : []];
        } catch (\Throwable $e) {
            Log::warning('student.notification.emit_error', [
                'event' => $event['event'] ?? null,
                'message' => $e->getMessage(),
            ]);

            return ['ok' => false, 'status' => null, 'body' => []];
        }
    }
}
