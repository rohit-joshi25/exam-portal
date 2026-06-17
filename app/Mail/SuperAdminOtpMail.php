<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SuperAdminOtpMail extends Mailable
{
    use Queueable, SerializesModels;

    public $otp;

    public function __construct($otp)
    {
        $this->otp = $otp;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Your Super Admin Login OTP for ' . config('app.name', 'VidyaSetu'),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.superadmin-otp',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
