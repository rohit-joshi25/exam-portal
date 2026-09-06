<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TicketEventMail extends Mailable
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
        $headline = (string) ($this->payload['headline'] ?? 'Support ticket update');
        $publicId = (string) ($this->payload['public_id'] ?? '');

        return new Envelope(
            subject: $publicId !== '' ? "{$headline} — {$publicId}" : $headline,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.ticket_event',
            with: [
                'headline' => (string) ($this->payload['headline'] ?? 'Support update'),
                'intro' => (string) ($this->payload['intro'] ?? ''),
                'publicId' => (string) ($this->payload['public_id'] ?? ''),
                'ticketSubject' => (string) ($this->payload['ticket_subject'] ?? ''),
                'actionUrl' => (string) ($this->payload['action_url'] ?? '#'),
                'recipientName' => (string) ($this->payload['recipient_name'] ?? ''),
            ],
        );
    }
}
