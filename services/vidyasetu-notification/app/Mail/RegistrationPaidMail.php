<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class RegistrationPaidMail extends Mailable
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
        $no = (string) ($this->payload['registration_no'] ?? '');

        return new Envelope(
            subject: $no !== ''
                ? "Olympiad registration confirmed ({$no})"
                : 'Olympiad registration confirmed',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.registration_paid',
            with: [
                'name' => (string) ($this->payload['name'] ?? 'Student'),
                'registrationNo' => (string) ($this->payload['registration_no'] ?? ''),
                'loginEmail' => (string) ($this->payload['login_email'] ?? $this->payload['email'] ?? ''),
                'temporaryPassword' => (string) ($this->payload['temporary_password'] ?? ''),
                'isNewAccount' => (bool) ($this->payload['is_new_account'] ?? false),
                'loginUrl' => (string) config('notification.student_login_url'),
            ],
        );
    }
}
