<?php

namespace App\Console\Commands;

use App\Models\SuperAdmin;
use App\Services\Notification\NotificationServiceClient;
use App\Support\SuperAdmin\SchoolInsightsService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class AlertIntegritySpikes extends Command
{
    protected $signature = 'integrity:alert-spike
        {--threshold=15 : Violation rate percent that triggers an alert}
        {--min-attempts=10 : Minimum attempts before a institution is eligible}
        {--cooldown=360 : Minutes before re-alerting the same institution}';

    protected $description = 'Email/SMS Super Admins when a institution violation rate spikes';

    public function handle(SchoolInsightsService $insights, NotificationServiceClient $notifier): int
    {
        $threshold = (float) $this->option('threshold');
        $minAttempts = (int) $this->option('min-attempts');
        $cooldownMinutes = max(30, (int) $this->option('cooldown'));

        $data = $insights->platformIntegrity();
        $hot = collect($data['bySchool'] ?? [])
            ->filter(fn ($row) => (int) ($row->attempts_count ?? 0) >= $minAttempts
                && (float) ($row->rate ?? 0) >= $threshold)
            ->values();

        if ($hot->isEmpty()) {
            $this->info('No integrity spikes above threshold.');

            return self::SUCCESS;
        }

        $recipients = SuperAdmin::query()
            ->whereNotNull('email')
            ->get(['id', 'email', 'mobile', 'name']);

        if ($recipients->isEmpty()) {
            $this->warn('No Super Admin recipients found.');

            return self::SUCCESS;
        }

        $alerted = 0;
        foreach ($hot as $school) {
            $cacheKey = 'integrity_spike_alert:school:'.$school->school_id;
            if (Cache::has($cacheKey)) {
                $this->line("Skip school {$school->school_id} (cooldown).");
                continue;
            }

            $subject = sprintf(
                '[%s] Integrity spike — %s (%.1f%%)',
                config('app.name', 'VidyaSetu'),
                $school->school_name,
                (float) $school->rate
            );
            $body = sprintf(
                "Institution: %s (%s)\nViolation rate: %.1f%%\nViolations: %d\nAttempts: %d\nThreshold: %.1f%%\n\nOpen Integrity: %s\nInstitution 360: %s\n",
                $school->school_name,
                $school->school_code,
                (float) $school->rate,
                (int) $school->violations_count,
                (int) $school->attempts_count,
                $threshold,
                url('/superadmin/schools/insights/integrity'),
                url('/superadmin/schools/'.$school->school_id.'/360?tab=integrity')
            );
            $sms = sprintf(
                '%s alert: %s violation rate %.1f%% (%d/%d). Check Integrity dashboard.',
                config('app.name', 'VidyaSetu'),
                $school->school_name,
                (float) $school->rate,
                (int) $school->violations_count,
                (int) $school->attempts_count
            );

            foreach ($recipients as $sa) {
                try {
                    if ($notifier->isEnabled()) {
                        $notifier->sendEmail((string) $sa->email, $subject, nl2br(e($body)), [
                            'event' => 'integrity.spike',
                            'school_id' => $school->school_id,
                        ]);
                        if (! empty($sa->mobile)) {
                            $notifier->sendSms((string) $sa->mobile, $sms, [
                                'event' => 'integrity.spike',
                                'school_id' => $school->school_id,
                            ]);
                        }
                    } else {
                        Log::warning('Integrity spike alert skipped — notification service disabled', [
                            'school_id' => $school->school_id,
                            'to' => $sa->email,
                        ]);
                    }
                } catch (\Throwable $e) {
                    Log::error('Integrity spike alert failed', [
                        'school_id' => $school->school_id,
                        'to' => $sa->email,
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            Cache::put($cacheKey, true, now()->addMinutes($cooldownMinutes));
            $alerted++;
            $this->info("Alerted for {$school->school_name} ({$school->rate}%).");
        }

        $this->info("Done. Alerts sent for {$alerted} institution(s).");

        return self::SUCCESS;
    }
}
