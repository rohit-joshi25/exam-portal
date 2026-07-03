<?php

namespace App\Mail;

use App\Models\ExamRegistration;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OlympiadRegistrationReceivedAdmin extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public ExamRegistration $registration,
    ) {}

    public function envelope(): Envelope
    {
        $examTitle = $this->registration->exam->title;
        $studentName = $this->registration->name;

        return new Envelope(
            subject: "New Registration — {$studentName} for {$examTitle}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.olympiad_registration_received_admin',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
