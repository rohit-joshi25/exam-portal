<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SlotAssignedMail extends Mailable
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
        $title = (string) ($this->payload['exam_title'] ?? 'Exam');

        return new Envelope(subject: "Exam slot assigned: {$title}");
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.slot_assigned',
            with: [
                'name' => (string) ($this->payload['name'] ?? 'Student'),
                'examTitle' => (string) ($this->payload['exam_title'] ?? 'Exam'),
                'registrationNo' => (string) ($this->payload['registration_no'] ?? ''),
                'slotName' => (string) ($this->payload['slot_name'] ?? ''),
                'slotTime' => (string) ($this->payload['slot_time'] ?? 'TBA'),
                'schoolName' => (string) ($this->payload['school_name'] ?? config('app.name')),
                'loginUrl' => (string) config('notification.student_login_url'),
            ],
        );
    }
}
