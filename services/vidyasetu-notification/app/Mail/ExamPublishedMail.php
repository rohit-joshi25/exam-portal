<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ExamPublishedMail extends Mailable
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
        $title = (string) ($this->payload['exam_title'] ?? $this->payload['title'] ?? 'Exam');
        $isMock = (($this->payload['exam_type'] ?? '') === 'mock');

        return new Envelope(
            subject: ($isMock ? 'New mock exam: ' : 'New exam published: ').$title,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.exam_published',
            with: [
                'studentName' => (string) ($this->payload['student_name'] ?? 'Student'),
                'examTitle' => (string) ($this->payload['exam_title'] ?? $this->payload['title'] ?? 'Exam'),
                'subject' => (string) ($this->payload['subject'] ?? ''),
                'className' => (string) ($this->payload['class'] ?? ''),
                'schoolName' => (string) ($this->payload['school_name'] ?? config('app.name')),
                'isMock' => (($this->payload['exam_type'] ?? '') === 'mock'),
                'loginUrl' => (string) config('notification.student_login_url'),
            ],
        );
    }
}
