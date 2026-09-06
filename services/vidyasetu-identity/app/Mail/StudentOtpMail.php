<?php

namespace App\Mail;

use App\Support\MailBrand;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class StudentOtpMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public string $otp) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address((string) config('mail.from.address'), MailBrand::name()),
            subject: 'Your Student Password Change OTP for '.MailBrand::name(),
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.student_otp');
    }
}
