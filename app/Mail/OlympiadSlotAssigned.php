<?php

namespace App\Mail;

use App\Models\ExamRegistration;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OlympiadSlotAssigned extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public ExamRegistration $registration) {}

    public function envelope(): Envelope
    {
        $examTitle = $this->registration->exam->title;

        return new Envelope(
            subject: "Exam Slot Assigned — {$examTitle}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.olympiad_slot_assigned',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
