<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OtpMail extends Mailable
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
        $role = (string) ($this->payload['role'] ?? 'user');
        $label = match ($role) {
            'admin' => 'Admin',
            'superadmin' => 'Super Admin',
            default => 'Student',
        };

        return new Envelope(
            subject: "Your {$label} Login OTP for ".config('app.name', 'VidyaSetu'),
        );
    }

    public function content(): Content
    {
        $role = (string) ($this->payload['role'] ?? 'student');

        return new Content(
            view: 'emails.otp',
            with: [
                'otp' => (string) ($this->payload['otp'] ?? ''),
                'roleLabel' => match ($role) {
                    'admin' => 'Admin',
                    'superadmin' => 'Super Admin',
                    default => 'Student',
                },
            ],
        );
    }
}
