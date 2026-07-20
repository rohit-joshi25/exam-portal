<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Optional notification-service client for staff-request lifecycle emails.
 * Falls back to structured logs when NOTIFICATION_SERVICE_URL is unset.
 */
class NotificationClient
{
    /**
     * @param  array<string, mixed>  $context
     */
    public function sendEmail(string $to, string $subject, string $body, array $context = []): void
    {
        $payload = [
            'to' => $to,
            'subject' => $subject,
            'body' => $body,
            'context' => $context,
        ];

        $base = rtrim((string) config('school.notification_service_url', ''), '/');
        if ($base === '') {
            Log::info('notification.email.skipped', $payload);

            return;
        }

        $endpoint = $base.'/api/v1/notifications/email';
        $key = (string) config('school.internal_service_key', '');

        dispatch(function () use ($endpoint, $key, $payload) {
            try {
                $request = Http::timeout(5)->acceptJson()->asJson();
                if ($key !== '') {
                    $request = $request->withHeaders(['X-OEMS-Internal-Key' => $key]);
                }
                $response = $request->post($endpoint, [
                    'to' => $payload['to'],
                    'subject' => $payload['subject'],
                    'body' => $payload['body'],
                    'context' => $payload['context'],
                ]);
                if (! $response->successful()) {
                    Log::warning('notification-service email failed', [
                        'status' => $response->status(),
                        'body' => $response->json(),
                    ]);
                }
            } catch (\Throwable $e) {
                Log::warning('notification-service email error', [
                    'message' => $e->getMessage(),
                ]);
            }
        })->afterResponse();
    }
}
