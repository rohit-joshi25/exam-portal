<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ResultApprovedMail extends Mailable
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

        return new Envelope(
            subject: 'Result declared: '.$title,
        );
    }

    public function content(): Content
    {
        $hasPdf = is_string($this->payload['pdf_base64'] ?? null)
            && ($this->payload['pdf_base64'] ?? '') !== '';

        return new Content(
            view: 'emails.result_approved',
            with: [
                'studentName' => (string) ($this->payload['student_name'] ?? 'Student'),
                'examTitle' => (string) ($this->payload['exam_title'] ?? $this->payload['title'] ?? 'Exam'),
                'subject' => (string) ($this->payload['subject'] ?? ''),
                'className' => (string) ($this->payload['class'] ?? ''),
                'score' => $this->payload['score'] ?? null,
                'totalMarks' => $this->payload['total_marks'] ?? null,
                'passMarks' => $this->payload['pass_marks'] ?? null,
                'schoolName' => (string) ($this->payload['school_name'] ?? config('app.name')),
                'loginUrl' => (string) config('notification.student_login_url'),
                'hasPdf' => $hasPdf,
            ],
        );
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        $b64 = $this->payload['pdf_base64'] ?? null;
        if (! is_string($b64) || $b64 === '') {
            return [];
        }

        $binary = base64_decode($b64, true);
        if ($binary === false || $binary === '') {
            return [];
        }

        $filename = (string) ($this->payload['pdf_filename'] ?? 'result_answer_sheet.pdf');
        $filename = preg_replace('/[^A-Za-z0-9._-]+/', '_', $filename) ?: 'result_answer_sheet.pdf';
        if (! str_ends_with(strtolower($filename), '.pdf')) {
            $filename .= '.pdf';
        }

        return [
            Attachment::fromData(fn () => $binary, $filename)
                ->withMime('application/pdf'),
        ];
    }
}
