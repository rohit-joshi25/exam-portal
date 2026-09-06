<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class StudentWelcomeMail extends Mailable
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
        return new Envelope(
            // Prefer brand name; container APP_NAME is often "Vidyasetu Notification".
            subject: 'Welcome to VidyaSetu — your login details',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.student_welcome',
            with: [
                'studentName' => (string) ($this->payload['name'] ?? 'Student'),
                'email' => (string) ($this->payload['email'] ?? $this->payload['login_email'] ?? ''),
                'temporaryPassword' => (string) ($this->payload['temporary_password'] ?? ''),
                'schoolName' => (string) ($this->payload['school_name'] ?? ''),
                'schoolCode' => (string) ($this->payload['school_code'] ?? ''),
                'loginUrl' => (string) ($this->payload['login_url'] ?? config('notification.student_login_url')),
            ],
        );
    }
}
