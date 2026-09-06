<?php

namespace App\Services;

use App\Mail\DemoRequestMail;
use App\Mail\ExamPublishedMail;
use App\Mail\GenericTextMail;
use App\Mail\OtpMail;
use App\Mail\RegistrationPaidMail;
use App\Mail\RegistrationReceivedAdminMail;
use App\Mail\ResultApprovedMail;
use App\Mail\SlotAssignedMail;
use App\Mail\StaffApprovedMail;
use App\Mail\StudentWelcomeMail;
use App\Mail\TicketEventMail;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class NotificationDispatcher
{
    /**
     * @param  array<string, mixed>  $event
     * @return array{success:bool,handled:bool,channels:list<string>,message?:string}
     */
    public function handleEvent(array $event): array
    {
        $name = (string) ($event['event'] ?? '');
        if ($name === '') {
            return ['success' => false, 'handled' => false, 'channels' => [], 'message' => 'event is required'];
        }

        return match ($name) {
            'registration.paid' => $this->registrationPaid($event),
            'exam.published' => $this->examPublished($event),
            'result.approved' => $this->resultApproved($event),
            'slot.assigned' => $this->slotAssigned($event),
            'staff.approved' => $this->staffApproved($event),
            'registration.received_admin' => $this->registrationReceivedAdmin($event),
            'ticket.created', 'ticket.assigned', 'ticket.replied', 'ticket.status' => $this->ticketEvent($event),
            'auth.otp' => $this->authOtp($event),
            'student.welcome' => $this->studentWelcome($event),
            'demo.request' => $this->demoRequest($event),
            default => [
                'success' => true,
                'handled' => false,
                'channels' => [],
                'message' => "Unhandled event: {$name}",
            ],
        };
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{success:bool,message?:string}
     */
    public function sendEmail(string $to, string $subject, string $body, array $payload = []): array
    {
        if (! (bool) config('notification.mail_enabled', true)) {
            Log::info('notification.email.disabled', ['to' => $to, 'subject' => $subject]);

            return ['success' => true, 'message' => 'mail disabled'];
        }

        try {
            Mail::to($to)->send(new GenericTextMail($subject, $body));

            return ['success' => true];
        } catch (Throwable $e) {
            Log::warning('notification.email.failed', [
                'to' => $to,
                'subject' => $subject,
                'message' => $e->getMessage(),
                'context_keys' => array_keys($payload),
            ]);

            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * @param  array<string, mixed>  $context
     * @return array{success:bool,message?:string}
     */
    public function sendSms(string $to, string $message, array $context = []): array
    {
        if (! (bool) config('notification.sms_enabled', false)) {
            Log::info('notification.sms.disabled', [
                'to' => $to,
                'context_keys' => array_keys($context),
            ]);

            return ['success' => true, 'message' => 'sms disabled'];
        }

        $url = rtrim((string) config('notification.sms_api_url', ''), '/');
        $key = (string) config('notification.sms_api_key', '');
        $sender = (string) config('notification.sms_sender_id', '');
        if ($url === '' || $key === '') {
            return ['success' => false, 'message' => 'SMS_API_URL/SMS_API_KEY not configured'];
        }

        $mobile = preg_replace('/\D+/', '', $to) ?? '';
        if (strlen($mobile) === 12 && str_starts_with($mobile, '91')) {
            $mobile = substr($mobile, 2);
        }
        if ($mobile === '') {
            return ['success' => false, 'message' => 'invalid mobile'];
        }

        try {
            $response = Http::timeout(8)
                ->acceptJson()
                ->asJson()
                ->withHeaders([
                    'Content-Type' => 'application/json',
                    'authkey' => $key,
                ])
                ->post($url, [
                    'sender' => $sender !== '' ? $sender : 'VIDYST',
                    'route' => '4',
                    'country' => '91',
                    'sms' => [[
                        'message' => $message,
                        'to' => [$mobile],
                    ]],
                ]);

            $body = $response->json();
            $ok = $response->successful()
                && is_array($body)
                && (int) ($body['ErrorCode'] ?? 1) === 0;

            if (! $ok) {
                Log::warning('notification.sms.provider_failed', [
                    'to' => $mobile,
                    'status' => $response->status(),
                    'error_code' => is_array($body) ? ($body['ErrorCode'] ?? null) : null,
                ]);

                return ['success' => false, 'message' => 'SMS provider rejected'];
            }

            return ['success' => true];
        } catch (Throwable $e) {
            Log::warning('notification.sms.failed', [
                'to' => $to,
                'message' => $e->getMessage(),
            ]);

            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * @param  array<string, mixed>  $event
     * @return array{success:bool,handled:bool,channels:list<string>,message?:string}
     */
    private function registrationPaid(array $event): array
    {
        $channels = [];
        $email = trim((string) ($event['email'] ?? $event['login_email'] ?? ''));

        if ($email !== '' && (bool) config('notification.mail_enabled', true)) {
            try {
                Mail::to($email)->send(new RegistrationPaidMail($event));
                $channels[] = 'email';
            } catch (Throwable $e) {
                Log::warning('notification.registration.paid.email_failed', [
                    'registration_id' => $event['registration_id'] ?? null,
                    'message' => $e->getMessage(),
                ]);

                return [
                    'success' => false,
                    'handled' => true,
                    'channels' => $channels,
                    'message' => $e->getMessage(),
                ];
            }
        }

        $userId = (int) ($event['user_id'] ?? 0);
        if ($userId > 0) {
            $this->createInApp(
                $userId,
                'Registration confirmed',
                'Your olympiad registration '
                    .((string) ($event['registration_no'] ?? '') !== ''
                        ? '('.($event['registration_no']).') '
                        : '')
                    .'is confirmed.',
                'registration.paid',
                [
                    'registration_id' => $event['registration_id'] ?? null,
                    'exam_id' => $event['exam_id'] ?? null,
                    'registration_no' => $event['registration_no'] ?? null,
                ],
            );
            $channels[] = 'in_app';
        }

        $phone = trim((string) ($event['phone'] ?? ''));
        if ($phone !== '' && (bool) config('notification.sms_enabled', false)) {
            $sms = $this->sendSms(
                $phone,
                'VidyaSetu: registration '
                    .((string) ($event['registration_no'] ?? 'confirmed'))
                    .' is paid.',
                ['event' => 'registration.paid']
            );
            if ($sms['success']) {
                $channels[] = 'sms';
            }
        }

        return [
            'success' => true,
            'handled' => true,
            'channels' => array_values(array_unique($channels)),
        ];
    }

    /**
     * @param  array<string, mixed>  $event
     * @return array{success:bool,handled:bool,channels:list<string>,message?:string}
     */
    private function examPublished(array $event): array
    {
        $channels = [];
        $recipients = $event['recipients'] ?? [];
        if (! is_array($recipients) || $recipients === []) {
            return [
                'success' => true,
                'handled' => true,
                'channels' => [],
                'message' => 'No recipients',
            ];
        }

        $examId = (int) ($event['exam_id'] ?? 0);
        $title = (string) ($event['exam_title'] ?? $event['title'] ?? 'Exam');
        $isMock = (($event['exam_type'] ?? '') === 'mock');
        $inAppTitle = ($isMock ? 'New Mock Exam Available: ' : 'New Exam Published: ').$title;
        $inAppMessage = "A new exam '{$title}' for subject '".((string) ($event['subject'] ?? ''))."' has been published.";

        $mailOk = 0;
        $mailFail = 0;
        $inApp = 0;

        foreach ($recipients as $recipient) {
            if (! is_array($recipient)) {
                continue;
            }

            $userId = (int) ($recipient['user_id'] ?? 0);
            $email = trim((string) ($recipient['email'] ?? ''));
            $name = trim((string) ($recipient['name'] ?? 'Student'));

            if ($email !== '' && (bool) config('notification.mail_enabled', true)) {
                try {
                    Mail::to($email)->send(new ExamPublishedMail(array_merge($event, [
                        'student_name' => $name,
                        'exam_title' => $title,
                    ])));
                    $mailOk++;
                } catch (Throwable $e) {
                    $mailFail++;
                    Log::warning('notification.exam.published.email_failed', [
                        'exam_id' => $examId,
                        'email' => $email,
                        'message' => $e->getMessage(),
                    ]);
                }
            }

            if ($userId > 0) {
                $exists = Notification::query()
                    ->where('notifiable_type', User::class)
                    ->where('notifiable_id', $userId)
                    ->where('type', 'exam')
                    ->where('data->exam_id', $examId)
                    ->exists();

                if (! $exists) {
                    $this->createInApp($userId, $inAppTitle, $inAppMessage, 'exam', [
                        'exam_id' => $examId,
                    ]);
                    $inApp++;
                }
            }
        }

        if ($mailOk > 0) {
            $channels[] = 'email';
        }
        if ($inApp > 0) {
            $channels[] = 'in_app';
        }

        return [
            'success' => $mailFail === 0 || $mailOk > 0 || $inApp > 0,
            'handled' => true,
            'channels' => $channels,
            'message' => "emailed={$mailOk} failed={$mailFail} in_app={$inApp}",
        ];
    }

    /**
     * @param  array<string, mixed>  $event
     * @return array{success:bool,handled:bool,channels:list<string>,message?:string}
     */
    private function resultApproved(array $event): array
    {
        $channels = [];
        $recipients = $event['recipients'] ?? [];
        if (! is_array($recipients) || $recipients === []) {
            return [
                'success' => true,
                'handled' => true,
                'channels' => [],
                'message' => 'No recipients',
            ];
        }

        $examId = (int) ($event['exam_id'] ?? 0);
        $attemptId = (int) ($event['attempt_id'] ?? 0);
        $title = (string) ($event['exam_title'] ?? $event['title'] ?? 'Exam');
        $inAppTitle = 'Result declared: '.$title;
        $inAppMessage = "Your result for '{$title}' is now available.";

        $mailOk = 0;
        $mailFail = 0;
        $inApp = 0;

        foreach ($recipients as $recipient) {
            if (! is_array($recipient)) {
                continue;
            }

            $userId = (int) ($recipient['user_id'] ?? 0);
            $email = trim((string) ($recipient['email'] ?? ''));
            $name = trim((string) ($recipient['name'] ?? 'Student'));

            if ($email !== '' && (bool) config('notification.mail_enabled', true)) {
                try {
                    Mail::to($email)->send(new ResultApprovedMail(array_merge($event, [
                        'student_name' => $name,
                        'exam_title' => $title,
                    ])));
                    $mailOk++;
                } catch (Throwable $e) {
                    $mailFail++;
                    Log::warning('notification.result.approved.email_failed', [
                        'exam_id' => $examId,
                        'attempt_id' => $attemptId,
                        'email' => $email,
                        'message' => $e->getMessage(),
                    ]);
                }
            }

            if ($userId > 0) {
                $exists = Notification::query()
                    ->where('notifiable_type', User::class)
                    ->where('notifiable_id', $userId)
                    ->where('type', 'result')
                    ->where('data->attempt_id', $attemptId)
                    ->exists();

                if (! $exists) {
                    $this->createInApp($userId, $inAppTitle, $inAppMessage, 'result', [
                        'exam_id' => $examId,
                        'attempt_id' => $attemptId,
                    ]);
                    $inApp++;
                }
            }
        }

        if ($mailOk > 0) {
            $channels[] = 'email';
        }
        if ($inApp > 0) {
            $channels[] = 'in_app';
        }

        return [
            'success' => $mailFail === 0 || $mailOk > 0 || $inApp > 0,
            'handled' => true,
            'channels' => $channels,
            'message' => "emailed={$mailOk} failed={$mailFail} in_app={$inApp}",
        ];
    }

    /**
     * @param  array<string, mixed>  $event
     * @return array{success:bool,handled:bool,channels:list<string>,message?:string}
     */
    private function slotAssigned(array $event): array
    {
        $channels = [];
        $email = trim((string) ($event['email'] ?? ''));
        $name = (string) ($event['name'] ?? 'Student');
        $examTitle = (string) ($event['exam_title'] ?? 'Exam');
        $slotName = (string) ($event['slot_name'] ?? '');
        $slotTime = (string) ($event['slot_time'] ?? 'TBA');
        $regNo = (string) ($event['registration_no'] ?? '');

        if ($email !== '' && (bool) config('notification.mail_enabled', true)) {
            try {
                Mail::to($email)->send(new SlotAssignedMail($event));
                $channels[] = 'email';
            } catch (Throwable $e) {
                Log::warning('notification.slot.assigned.email_failed', [
                    'registration_id' => $event['registration_id'] ?? null,
                    'message' => $e->getMessage(),
                ]);

                return [
                    'success' => false,
                    'handled' => true,
                    'channels' => $channels,
                    'message' => $e->getMessage(),
                ];
            }
        }

        // Optional parent copy
        $parentEmail = trim((string) ($event['parent_email'] ?? ''));
        if ($parentEmail !== '' && $parentEmail !== $email && (bool) config('notification.mail_enabled', true)) {
            try {
                Mail::to($parentEmail)->send(new SlotAssignedMail($event));
                $channels[] = 'email';
            } catch (Throwable $e) {
                Log::warning('notification.slot.assigned.parent_email_failed', [
                    'registration_id' => $event['registration_id'] ?? null,
                    'message' => $e->getMessage(),
                ]);
            }
        }

        $userId = (int) ($event['user_id'] ?? 0);
        if ($userId > 0) {
            $this->createInApp(
                $userId,
                'Exam slot assigned',
                "Your slot for {$examTitle}"
                    .($slotName !== '' ? " ({$slotName})" : '')
                    ." is {$slotTime}.",
                'slot.assigned',
                [
                    'exam_id' => $event['exam_id'] ?? null,
                    'registration_id' => $event['registration_id'] ?? null,
                    'registration_no' => $regNo !== '' ? $regNo : null,
                ],
            );
            $channels[] = 'in_app';
        }

        $phone = trim((string) ($event['phone'] ?? ''));
        if ($phone !== '' && (bool) config('notification.sms_enabled', false)) {
            $sms = $this->sendSms(
                $phone,
                "VidyaSetu: slot for {$examTitle} is {$slotName} on {$slotTime}."
                    .($regNo !== '' ? " Reg {$regNo}." : ''),
                ['event' => 'slot.assigned']
            );
            if ($sms['success']) {
                $channels[] = 'sms';
            }
        }

        return [
            'success' => true,
            'handled' => true,
            'channels' => array_values(array_unique($channels)),
        ];
    }

    /**
     * @param  array<string, mixed>  $event
     * @return array{success:bool,handled:bool,channels:list<string>,message?:string}
     */
    private function staffApproved(array $event): array
    {
        $email = trim((string) ($event['email'] ?? $event['login_email'] ?? ''));
        if ($email === '') {
            return ['success' => true, 'handled' => true, 'channels' => [], 'message' => 'No email'];
        }

        if (! (bool) config('notification.mail_enabled', true)) {
            return ['success' => true, 'handled' => true, 'channels' => [], 'message' => 'mail disabled'];
        }

        try {
            Mail::to($email)->send(new StaffApprovedMail($event));

            return ['success' => true, 'handled' => true, 'channels' => ['email']];
        } catch (Throwable $e) {
            Log::warning('notification.staff.approved.email_failed', [
                'email' => $email,
                'message' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'handled' => true,
                'channels' => [],
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * @param  array<string, mixed>  $event
     * @return array{success:bool,handled:bool,channels:list<string>,message?:string}
     */
    private function registrationReceivedAdmin(array $event): array
    {
        $recipients = $event['recipients'] ?? [];
        if (! is_array($recipients) || $recipients === []) {
            return ['success' => true, 'handled' => true, 'channels' => [], 'message' => 'No recipients'];
        }

        if (! (bool) config('notification.mail_enabled', true)) {
            return ['success' => true, 'handled' => true, 'channels' => [], 'message' => 'mail disabled'];
        }

        $ok = 0;
        $fail = 0;
        foreach ($recipients as $recipient) {
            if (! is_array($recipient)) {
                continue;
            }
            $email = trim((string) ($recipient['email'] ?? ''));
            if ($email === '') {
                continue;
            }

            try {
                Mail::to($email)->send(new RegistrationReceivedAdminMail(array_merge($event, [
                    'admin_name' => (string) ($recipient['name'] ?? 'Admin'),
                ])));
                $ok++;
            } catch (Throwable $e) {
                $fail++;
                Log::warning('notification.registration.received_admin.email_failed', [
                    'registration_id' => $event['registration_id'] ?? null,
                    'email' => $email,
                    'message' => $e->getMessage(),
                ]);
            }
        }

        return [
            'success' => $fail === 0 || $ok > 0,
            'handled' => true,
            'channels' => $ok > 0 ? ['email'] : [],
            'message' => "emailed={$ok} failed={$fail}",
        ];
    }

    /**
     * @param  array<string, mixed>  $event
     * @return array{success:bool,handled:bool,channels:list<string>,message?:string}
     */
    private function ticketEvent(array $event): array
    {
        $recipients = $event['recipients'] ?? [];
        if (! is_array($recipients) || $recipients === []) {
            return ['success' => true, 'handled' => true, 'channels' => [], 'message' => 'No recipients'];
        }

        if (! (bool) config('notification.mail_enabled', true)) {
            return ['success' => true, 'handled' => true, 'channels' => [], 'message' => 'mail disabled'];
        }

        $ok = 0;
        $fail = 0;
        $seen = [];
        foreach ($recipients as $recipient) {
            if (! is_array($recipient)) {
                continue;
            }
            $email = strtolower(trim((string) ($recipient['email'] ?? '')));
            if ($email === '' || isset($seen[$email])) {
                continue;
            }
            $seen[$email] = true;

            try {
                Mail::to($email)->send(new TicketEventMail(array_merge($event, [
                    'recipient_name' => (string) ($recipient['name'] ?? ''),
                ])));
                $ok++;
            } catch (Throwable $e) {
                $fail++;
                Log::warning('notification.ticket.email_failed', [
                    'event' => $event['event'] ?? null,
                    'public_id' => $event['public_id'] ?? null,
                    'email' => $email,
                    'message' => $e->getMessage(),
                ]);
            }
        }

        return [
            'success' => $fail === 0 || $ok > 0,
            'handled' => true,
            'channels' => $ok > 0 ? ['email'] : [],
            'message' => "emailed={$ok} failed={$fail}",
        ];
    }

    /**
     * @param  array<string, mixed>  $event
     * @return array{success:bool,handled:bool,channels:list<string>,message?:string}
     */
    private function authOtp(array $event): array
    {
        $email = trim((string) ($event['email'] ?? ''));
        $otp = trim((string) ($event['otp'] ?? ''));
        if ($email === '' || $otp === '') {
            return ['success' => false, 'handled' => true, 'channels' => [], 'message' => 'email and otp required'];
        }

        if (! (bool) config('notification.mail_enabled', true)) {
            return ['success' => true, 'handled' => true, 'channels' => [], 'message' => 'mail disabled'];
        }

        try {
            Mail::to($email)->send(new OtpMail($event));

            return ['success' => true, 'handled' => true, 'channels' => ['email']];
        } catch (Throwable $e) {
            Log::warning('notification.auth.otp.email_failed', [
                'email' => $email,
                'role' => $event['role'] ?? null,
                'message' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'handled' => true,
                'channels' => [],
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * @param  array<string, mixed>  $event
     * @return array{success:bool,handled:bool,channels:list<string>,message?:string}
     */
    private function studentWelcome(array $event): array
    {
        $email = trim((string) ($event['email'] ?? $event['login_email'] ?? ''));
        if ($email === '') {
            return ['success' => true, 'handled' => true, 'channels' => [], 'message' => 'No email'];
        }

        if (! (bool) config('notification.mail_enabled', true)) {
            return ['success' => true, 'handled' => true, 'channels' => [], 'message' => 'mail disabled'];
        }

        try {
            Mail::to($email)->send(new StudentWelcomeMail($event));

            return ['success' => true, 'handled' => true, 'channels' => ['email']];
        } catch (Throwable $e) {
            Log::warning('notification.student.welcome.email_failed', [
                'email' => $email,
                'message' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'handled' => true,
                'channels' => [],
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * @param  array<string, mixed>  $event
     * @return array{success:bool,handled:bool,channels:list<string>,message?:string}
     */
    private function demoRequest(array $event): array
    {
        $to = trim((string) ($event['to'] ?? config('mail.from.address') ?? ''));
        if ($to === '' || ! filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'handled' => true, 'channels' => [], 'message' => 'Invalid notify to'];
        }

        if (! (bool) config('notification.mail_enabled', true)) {
            return ['success' => true, 'handled' => true, 'channels' => [], 'message' => 'mail disabled'];
        }

        try {
            Mail::to($to)->send(new DemoRequestMail($event));

            return ['success' => true, 'handled' => true, 'channels' => ['email']];
        } catch (Throwable $e) {
            Log::warning('notification.demo.request.email_failed', [
                'to' => $to,
                'message' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'handled' => true,
                'channels' => [],
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function createInApp(int $userId, string $title, string $message, string $type, array $data): void
    {
        Notification::query()->create([
            'notifiable_type' => User::class,
            'notifiable_id' => $userId,
            'title' => $title,
            'message' => $message,
            'type' => $type,
            'data' => $data,
            'is_read' => false,
        ]);
    }
}
