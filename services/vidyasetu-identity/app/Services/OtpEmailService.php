<?php

namespace App\Services;

use App\Mail\AdminOtpMail;
use App\Mail\StudentOtpMail;
use App\Mail\SuperAdminOtpMail;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * OTP email delivery: prefer notification-service auth.otp, else local SMTP.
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
        if ($base === '' || ! (bool) config('identity.notification_enabled', true)) {
            return false;
        }

        $otp = property_exists($mailable, 'otp') ? trim((string) $mailable->otp) : '';
        if ($otp === '') {
            return false;
        }

        $role = match (true) {
            $mailable instanceof AdminOtpMail => 'admin',
            $mailable instanceof SuperAdminOtpMail => 'superadmin',
            $mailable instanceof StudentOtpMail => 'student',
            default => 'student',
        };

        $key = (string) config('identity.internal_service_key', '');

        try {
            $response = Http::timeout(8)
                ->acceptJson()
                ->asJson()
                ->withHeaders($key !== '' ? ['X-OEMS-Internal-Key' => $key] : [])
                ->post($base.'/api/v1/events', [
                    'event' => 'auth.otp',
                    'email' => $email,
                    'otp' => $otp,
                    'role' => $role,
                ]);

            $body = $response->json() ?? [];
            if ($response->successful() && ($body['success'] ?? false)) {
                return true;
            }

            Log::warning('notification-service auth.otp failed; falling back to SMTP', [
                'status' => $response->status(),
                'role' => $role,
            ]);
        } catch (\Throwable $e) {
            Log::warning('notification-service auth.otp error; falling back to SMTP', [
                'message' => $e->getMessage(),
                'role' => $role,
            ]);
        }

        return false;
    }
}
