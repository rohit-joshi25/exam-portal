<?php

namespace App\Services;

use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * OTP email delivery: prefer notification-service when configured, else local SMTP.
 */
class OtpEmailService
{
    public function sendAfterResponse(string $email, Mailable $mailable): void
    {
        dispatch(function () use ($email, $mailable) {
            try {
                if ($this->sendViaNotificationService($email, $mailable)) {
                    return;
                }

                Mail::to($email)->send($mailable);
            } catch (\Throwable $e) {
                Log::error('OTP email failed', [
                    'email' => $email,
                    'message' => $e->getMessage(),
                ]);
            }
        })->afterResponse();
    }

    private function sendViaNotificationService(string $email, Mailable $mailable): bool
    {
        $base = rtrim((string) config('identity.notification_service_url', ''), '/');
        if ($base === '') {
            return false;
        }

        $subject = method_exists($mailable, 'envelope')
            ? (string) ($mailable->envelope()->subject ?? 'OTP')
            : 'OTP';

        $html = $mailable->render();
        $key = (string) config('identity.internal_service_key', '');

        $response = Http::timeout(5)
            ->acceptJson()
            ->asJson()
            ->withHeaders($key !== '' ? ['X-OEMS-Internal-Key' => $key] : [])
            ->post($base.'/api/v1/notifications/email', [
                'to' => $email,
                'subject' => $subject,
                'html' => $html,
                'template' => 'otp',
            ]);

        if (! $response->successful()) {
            Log::warning('notification-service OTP email failed; falling back to SMTP', [
                'status' => $response->status(),
            ]);

            return false;
        }

        return true;
    }
}
