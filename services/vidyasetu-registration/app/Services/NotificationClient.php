<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Emit registration lifecycle events to notification-service (best-effort).
 * Never logs temporary passwords.
 */
class NotificationClient
{
    /**
     * @param  array{
     *     registration_id:int,
     *     exam_id:int,
     *     user_id:?int,
     *     registration_no:?string,
     *     name:string,
     *     email:?string,
     *     phone:?string,
     *     is_new_account:bool,
     *     login_email:?string,
     *     temporary_password?:?string
     * }  $payload
     */
    public function emitRegistrationPaid(array $payload): void
    {
        $event = [
            'event' => 'registration.paid',
            'registration_id' => $payload['registration_id'],
            'exam_id' => $payload['exam_id'],
            'user_id' => $payload['user_id'] ?? null,
            'registration_no' => $payload['registration_no'] ?? null,
            'name' => $payload['name'],
            'email' => $payload['email'] ?? null,
            'phone' => $payload['phone'] ?? null,
            'is_new_account' => (bool) ($payload['is_new_account'] ?? false),
            'login_email' => $payload['login_email'] ?? null,
        ];

        // Credentials travel only in the outbound notification payload, never in app logs.
        if (! empty($payload['temporary_password'])) {
            $event['temporary_password'] = $payload['temporary_password'];
        }

        $base = rtrim((string) config('registration.notification_service_url', ''), '/');
        if ($base === '' || ! (bool) config('registration.notification_enabled', false)) {
            Log::info('registration.paid (notification deferred)', [
                'registration_id' => $event['registration_id'],
                'exam_id' => $event['exam_id'],
                'is_new_account' => $event['is_new_account'],
            ]);

            return;
        }

        $key = (string) config('registration.internal_service_key', '');
        $timeout = (int) config('registration.notification_timeout', 10);

        try {
            $response = Http::timeout($timeout)
                ->acceptJson()
                ->asJson()
                ->withHeaders($key !== '' ? ['X-OEMS-Internal-Key' => $key] : [])
                ->post($base.'/api/v1/events', $event);

            if (! $response->successful()) {
                Log::warning('notification registration.paid failed', [
                    'registration_id' => $event['registration_id'],
                    'status' => $response->status(),
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning('notification registration.paid error', [
                'registration_id' => $event['registration_id'],
                'message' => $e->getMessage(),
            ]);
        }
    }
}
