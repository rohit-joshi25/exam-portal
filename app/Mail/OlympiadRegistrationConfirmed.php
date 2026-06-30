<?php

namespace App\Mail;

use App\Models\ExamRegistration;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OlympiadRegistrationConfirmed extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public ExamRegistration $registration,
        public ?array $loginCredentials = null,
    ) {}

    public function envelope(): Envelope
    {
        $examTitle = $this->registration->exam->title;

        return new Envelope(
            subject: "Registration Confirmed — {$examTitle}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.olympiad_registration_confirmed',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
