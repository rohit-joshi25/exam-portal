<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class StaffApprovedMail extends Mailable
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
            subject: 'Welcome to '.config('app.name', 'VidyaSetu').' - Your School Admin Account',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.staff_approved',
            with: [
                'adminName' => (string) ($this->payload['name'] ?? 'Admin'),
                'email' => (string) ($this->payload['email'] ?? $this->payload['login_email'] ?? ''),
                'temporaryPassword' => (string) ($this->payload['temporary_password'] ?? ''),
                'schoolName' => (string) ($this->payload['school_name'] ?? ''),
                'schoolCode' => (string) ($this->payload['school_code'] ?? ''),
                'loginUrl' => (string) ($this->payload['login_url'] ?? config('notification.admin_login_url')),
            ],
        );
    }
}
