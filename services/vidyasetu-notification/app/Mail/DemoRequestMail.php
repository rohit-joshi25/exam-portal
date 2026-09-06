<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class DemoRequestMail extends Mailable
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
        $replyEmail = trim((string) ($this->payload['email'] ?? ''));
        $replyName = (string) ($this->payload['name'] ?? 'Demo requester');
        $replyTo = [];
        if ($replyEmail !== '' && filter_var($replyEmail, FILTER_VALIDATE_EMAIL)) {
            $replyTo[] = new Address($replyEmail, $replyName);
        }

        return new Envelope(
            subject: 'New Demo Request for VidyaSetu',
            replyTo: $replyTo,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.demo_request',
            with: [
                'name' => (string) ($this->payload['name'] ?? ''),
                'email' => (string) ($this->payload['email'] ?? ''),
                'institution' => (string) ($this->payload['institution'] ?? ''),
                'phone' => (string) ($this->payload['phone'] ?? ''),
                'role' => (string) ($this->payload['role'] ?? ''),
                'messageText' => (string) ($this->payload['message'] ?? ''),
            ],
        );
    }
}
