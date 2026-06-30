<?php

namespace App\Services;

use App\Mail\OlympiadRegistrationConfirmed;
use App\Mail\OlympiadSlotAssigned;
use App\Models\ExamRegistration;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class OlympiadNotificationService
{
    public function sendRegistrationConfirmed(ExamRegistration $registration, ?array $account = null): void
    {
        $registration->loadMissing(['exam.school', 'slot']);
        $loginCredentials = $this->loginCredentialsFromAccount($account);

        $this->sendRegistrationSms($registration, $loginCredentials);
        $this->sendRegistrationEmails($registration, $loginCredentials);
    }

    public function sendSlotAssigned(ExamRegistration $registration): void
    {
        $registration->loadMissing(['exam.school', 'slot']);

        if (!$registration->slot) {
            return;
        }

        $this->sendSlotSms($registration);
        $this->sendSlotEmails($registration);
    }

    protected function sendRegistrationSms(ExamRegistration $registration, ?array $loginCredentials): void
    {
        $exam = $registration->exam;
        $school = $exam->school?->name ?? config('app.name');
        $message = "Dear {$registration->name}, registration confirmed for {$exam->title}. "
            . "Reg No: {$registration->registration_no}. Slot details will follow by SMS/email. - {$school}";

        if ($loginCredentials) {
            $message .= " Login: {$loginCredentials['email']} / {$loginCredentials['password']} at "
                . route('student.login') . ". Change password on first login.";
        }

        $this->sendSmsToPhone($registration->phone, $message);

        $parentPhone = $registration->formValue('parent_phone');
        if ($parentPhone && $parentPhone !== $registration->phone) {
            $parentMessage = "Dear Parent, {$registration->name}'s registration for {$exam->title} is confirmed. "
                . "Reg No: {$registration->registration_no}. - {$school}";
            $this->sendSmsToPhone($parentPhone, $parentMessage);
        }
    }

    protected function sendSlotSms(ExamRegistration $registration): void
    {
        $exam = $registration->exam;
        $slot = $registration->slot;
        $school = $exam->school?->name ?? config('app.name');
        $slotTime = $slot->start_at?->format('d M Y, h:i A') ?? 'TBA';
        $slotLabel = $slot->name;

        $message = "Dear {$registration->name}, your exam slot for {$exam->title} is {$slotLabel} on {$slotTime}. "
            . "Reg No: {$registration->registration_no}. - {$school}";

        $this->sendSmsToPhone($registration->phone, $message);

        $parentPhone = $registration->formValue('parent_phone');
        if ($parentPhone && $parentPhone !== $registration->phone) {
            $parentMessage = "Dear Parent, {$registration->name}'s slot for {$exam->title}: {$slotLabel} on {$slotTime}. "
                . "Reg No: {$registration->registration_no}. - {$school}";
            $this->sendSmsToPhone($parentPhone, $parentMessage);
        }
    }

    protected function sendRegistrationEmails(ExamRegistration $registration, ?array $loginCredentials): void
    {
        $recipients = $this->emailRecipients($registration);

        foreach ($recipients as $email) {
            try {
                Mail::to($email)->send(new OlympiadRegistrationConfirmed($registration, $loginCredentials));
            } catch (\Throwable $e) {
                Log::error('Olympiad registration email failed', [
                    'registration_id' => $registration->id,
                    'email' => $email,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }

    protected function sendSlotEmails(ExamRegistration $registration): void
    {
        $recipients = $this->emailRecipients($registration);

        foreach ($recipients as $email) {
            try {
                Mail::to($email)->send(new OlympiadSlotAssigned($registration));
            } catch (\Throwable $e) {
                Log::error('Olympiad slot email failed', [
                    'registration_id' => $registration->id,
                    'email' => $email,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }

    protected function emailRecipients(ExamRegistration $registration): array
    {
        $emails = [];

        if ($registration->email) {
            $emails[] = $registration->email;
        }

        $parentEmail = $registration->formValue('parent_email');
        if ($parentEmail && !in_array($parentEmail, $emails, true)) {
            $emails[] = $parentEmail;
        }

        return $emails;
    }

    protected function loginCredentialsFromAccount(?array $account): ?array
    {
        if (!$account || empty($account['is_new_account']) || empty($account['plain_password'])) {
            return null;
        }

        return [
            'email' => $account['login_email'],
            'password' => $account['plain_password'],
            'login_url' => route('student.login'),
        ];
    }

    protected function sendSmsToPhone(?string $phone, string $message): void
    {
        if (!$phone) {
            return;
        }

        SmsService::sendMessage($phone, $message);
    }
}
