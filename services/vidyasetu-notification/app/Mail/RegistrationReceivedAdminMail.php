<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class RegistrationReceivedAdminMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        public readonly array $payload,
    ) {}

    public function envelope(): Envelope
    {
        $exam = (string) ($this->payload['exam_title'] ?? 'Olympiad');

        return new Envelope(subject: "New olympiad registration — {$exam}");
    }

    public function content(): Content
    {
        $amount = (float) ($this->payload['amount'] ?? 0);
        $payment = (string) ($this->payload['payment_status'] ?? '');
        $source = (string) ($this->payload['source'] ?? '');

        return new Content(
            view: 'emails.registration_received_admin',
            with: [
                'adminName' => (string) ($this->payload['admin_name'] ?? 'Admin'),
                'examTitle' => (string) ($this->payload['exam_title'] ?? 'Exam'),
                'schoolName' => (string) ($this->payload['school_name'] ?? ''),
                'registrationNo' => (string) ($this->payload['registration_no'] ?? ''),
                'studentName' => (string) ($this->payload['name'] ?? ''),
                'phone' => (string) ($this->payload['phone'] ?? ''),
                'email' => (string) ($this->payload['email'] ?? ''),
                'grade' => (string) ($this->payload['grade'] ?? $this->payload['class'] ?? ''),
                'feeLabel' => $amount <= 0 ? 'Free' : ('₹'.number_format($amount, 2)),
                'paymentLabel' => match ($payment) {
                    'admin_paid' => 'Marked paid by admin',
                    'paid' => 'Paid online',
                    default => $payment !== '' ? ucfirst(str_replace('_', ' ', $payment)) : '—',
                },
                'sourceLabel' => $source === 'admin' ? 'Admin manual' : ($source !== '' ? 'Online self-registration' : '—'),
                'slotName' => (string) ($this->payload['slot_name'] ?? ''),
                'actionUrl' => (string) ($this->payload['action_url'] ?? config('notification.admin_login_url')),
            ],
        );
    }
}
