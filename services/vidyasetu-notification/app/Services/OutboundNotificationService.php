<?php

namespace App\Services;

use App\Models\Notification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class OutboundNotificationService
{
    /**
     * @param  array<string, mixed>  $context
     */
    public function sendEmail(string $to, string $subject, string $body, array $context = []): bool
    {
        $to = trim($to);
        if ($to === '' || ! filter_var($to, FILTER_VALIDATE_EMAIL)) {
            Log::warning('notification.email.invalid_to', ['to' => $to, 'context' => $context]);

            return false;
        }

        try {
            Mail::raw($body, function ($message) use ($to, $subject) {
                $message->to($to)->subject($subject);
            });

            Log::info('notification.email.sent', [
                'to' => $this->maskEmail($to),
                'subject' => $subject,
                'context' => $context,
            ]);

            return true;
        } catch (\Throwable $e) {
            Log::warning('notification.email.failed', [
                'to' => $this->maskEmail($to),
                'message' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * SMS provider wiring is env-driven; OTP generation stays in identity-service.
     *
     * @param  array<string, mixed>  $context
     */
    public function sendSms(string $to, string $message, array $context = []): bool
    {
        $to = preg_replace('/\s+/', '', $to) ?? '';
        if ($to === '') {
            return false;
        }

        // Provider integration is intentional stub until ops supplies SMS credentials.
        Log::info('notification.sms.queued', [
            'to' => $this->maskPhone($to),
            'length' => strlen($message),
            'context' => $context,
        ]);

        return true;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createInApp(
        int $notifiableId,
        string $notifiableType,
        string $title,
        ?string $message = null,
        ?string $type = null,
        array $data = [],
    ): Notification {
        return Notification::query()->create([
            'notifiable_id' => $notifiableId,
            'notifiable_type' => $notifiableType,
            'title' => $title,
            'message' => $message,
            'type' => $type,
            'data' => $data === [] ? null : $data,
            'is_read' => false,
        ]);
    }

    private function maskEmail(string $email): string
    {
        $parts = explode('@', $email, 2);
        if (count($parts) !== 2) {
            return '***';
        }

        $local = $parts[0];
        $visible = substr($local, 0, 1);

        return $visible.'***@'.$parts[1];
    }

    private function maskPhone(string $phone): string
    {
        $len = strlen($phone);
        if ($len <= 4) {
            return '****';
        }

        return str_repeat('*', max(0, $len - 4)).substr($phone, -4);
    }
}
