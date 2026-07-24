<?php

namespace App\Services;

use App\Models\ExamAttempt;
use App\Models\ExamViolation;
use App\Models\School;
use App\Models\Setting;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ExamViolationSnapshotService
{
    private const CAMERA_RULES_KEY = 'superadmin_camera_rules';

    public function __construct(
        private readonly \App\Services\Media\MediaServiceClient $media,
    ) {}

    public function isEnabled(): bool
    {
        $settings = $this->cameraRules();

        return (bool) ($settings['capture_violation_snapshots'] ?? true);
    }

    public function retentionDays(): int
    {
        $settings = $this->cameraRules();

        return max(0, (int) ($settings['violation_snapshot_retention_days'] ?? 30));
    }

    public function storeDataUrl(?string $dataUrl, int $schoolId, int $attemptId, string $kind): ?string
    {
        if (! $dataUrl || ! $this->isEnabled()) {
            return null;
        }

        $mediaResult = $this->media->storeFromDataUrl([
            'data_url' => $dataUrl,
            'school_id' => $schoolId,
            'purpose' => 'violation_snapshot',
            'kind' => $kind,
            'owner_type' => 'ExamAttempt',
            'owner_id' => $attemptId,
            'created_by_service' => (string) config('proctoring.service_name', 'proctoring-service'),
        ]);

        if (is_array($mediaResult) && (int) ($mediaResult['status'] ?? 0) === 201) {
            $key = (string) ($mediaResult['body']['storage_key'] ?? '');

            return $key !== '' ? $key : null;
        }

        $allowLocal = filter_var(config('proctoring.media_allow_local_snapshot_fallback', true), FILTER_VALIDATE_BOOLEAN);
        $mediaEnabled = filter_var(config('proctoring.media_service_enabled', true), FILTER_VALIDATE_BOOLEAN);

        if ($mediaEnabled && ! $allowLocal) {
            \Illuminate\Support\Facades\Log::warning('Violation snapshot media upload failed and local fallback disabled', [
                'school_id' => $schoolId,
                'attempt_id' => $attemptId,
                'kind' => $kind,
            ]);

            return null;
        }

        if ($mediaEnabled) {
            \Illuminate\Support\Facades\Log::warning('Violation snapshot falling back to local shared storage', [
                'school_id' => $schoolId,
                'attempt_id' => $attemptId,
                'kind' => $kind,
            ]);
        }

        return $this->storeDataUrlLocally($dataUrl, $schoolId, $attemptId, $kind);
    }

    private function storeDataUrlLocally(?string $dataUrl, int $schoolId, int $attemptId, string $kind): ?string
    {
        if (! preg_match('/^data:image\/(jpeg|jpg|png);base64,(.+)$/i', (string) $dataUrl, $matches)) {
            return null;
        }

        $binary = base64_decode($matches[2], true);

        if ($binary === false || strlen($binary) > 1_500_000) {
            return null;
        }

        $extension = strtolower($matches[1]) === 'png' ? 'png' : 'jpg';
        $filename = sprintf(
            '%s/%d/%s_%s_%s.%s',
            $this->adminStoragePath($schoolId, 'violation-snapshots'),
            $attemptId,
            now()->format('YmdHis'),
            Str::uuid(),
            $kind,
            $extension
        );

        Storage::disk('local')->put($filename, $binary);

        return $filename;
    }

    public function resolveExpireAt(ExamAttempt $attempt): ?\Illuminate\Support\Carbon
    {
        $days = $this->retentionDays();

        if ($days <= 0 || ! $attempt->submitted_at) {
            return null;
        }

        return $attempt->submitted_at->copy()->addDays($days);
    }

    public function markAttemptSnapshotsExpiry(ExamAttempt $attempt): void
    {
        $expireAt = $this->resolveExpireAt($attempt);

        if (! $expireAt) {
            return;
        }

        ExamViolation::query()
            ->where('attempt_id', $attempt->id)
            ->where(function ($query) {
                $query->whereNotNull('face_snapshot_path')
                    ->orWhereNotNull('screen_snapshot_path');
            })
            ->update(['snapshots_expire_at' => $expireAt]);
    }

    private function adminStoragePath(int $schoolId, string $folder): string
    {
        return 'admin/'.$this->schoolStorageSlug($schoolId).'/'.trim($folder, '/');
    }

    private function schoolStorageSlug(int $schoolId): string
    {
        $school = School::query()->find($schoolId);
        if ($school === null) {
            return (string) $schoolId;
        }

        $slug = Str::slug((string) $school->name);

        return $slug !== '' ? $slug : (string) $schoolId;
    }

    /**
     * @return array<string, mixed>
     */
    private function cameraRules(): array
    {
        $raw = Setting::query()->where('key', self::CAMERA_RULES_KEY)->value('value');

        if (is_array($raw)) {
            return $raw;
        }

        if (is_string($raw)) {
            $decoded = json_decode($raw, true);

            return is_array($decoded) ? $decoded : [];
        }

        return [];
    }
}
