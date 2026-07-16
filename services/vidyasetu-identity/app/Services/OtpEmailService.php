<?php

namespace App\Services;

use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class OtpEmailService
{
    public function sendAfterResponse(string $email, Mailable $mailable): void
    {
        dispatch(function () use ($email, $mailable) {
            try {
                Mail::to($email)->send($mailable);
            } catch (\Throwable $e) {
                Log::error('OTP email failed', [
                    'email' => $email,
                    'message' => $e->getMessage(),
                ]);
            }
        })->afterResponse();
    }

    public function sendOtpEmailUnlessStatic(OtpChallengeService $challenges, string $email, Mailable $mailable): void
    {
        if ($challenges->usesStaticOtp()) {
            return;
        }

        $this->sendAfterResponse($email, $mailable);
    }
}
