<?php

namespace App\Services;

use App\Mail\InstitutionAdminCreated;
use App\Models\Admin;
use App\Models\School;
use App\Services\Notification\NotificationServiceClient;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class AdminWelcomeNotificationService
{
    public function send(Admin $admin, School $school, string $rawPassword): void
    {
        $email = trim((string) ($admin->email ?? ''));
        if ($email === '') {
            return;
        }

        try {
            $client = app(NotificationServiceClient::class);
            if ($client->isEnabled()) {
                $result = $client->emitEvent([
                    'event' => 'staff.approved',
                    'name' => (string) $admin->name,
                    'email' => $email,
                    'login_email' => $email,
                    'temporary_password' => $rawPassword,
                    'school_name' => (string) ($school->name ?? ''),
                    'school_code' => (string) ($school->code ?? ''),
                    'login_url' => route('admin.login'),
                ]);
                if (($result['status'] ?? 500) < 300 && ($result['body']['success'] ?? false)) {
                    return;
                }
            }
        } catch (\Throwable $e) {
            Log::warning('notification-service staff.approved failed, using local mail', [
                'admin_id' => $admin->id ?? null,
                'message' => $e->getMessage(),
            ]);
        }

        try {
            Mail::to($email)->send(new SchoolAdminCreated($admin, $school, $rawPassword));
        } catch (\Throwable $e) {
            Log::error('Institution admin welcome email failed', [
                'admin_id' => $admin->id ?? null,
                'email' => $email,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
