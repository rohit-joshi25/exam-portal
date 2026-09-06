<?php

namespace App\Services;

use App\Models\ExamAttempt;
use App\Models\ExamViolation;
use App\Models\Setting;
use App\Services\Media\MediaServiceClient;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ExamViolationSnapshotService
{
    private const CAMERA_RULES_KEY = 'superadmin_camera_rules';

    public function __construct(
        private readonly MediaServiceClient $media,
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

        if (! preg_match('/^data:image\/(jpeg|jpg|png);base64,(.+)$/i', $dataUrl, $matches)) {
            return null;
        }

        $binary = base64_decode($matches[2], true);

        if ($binary === false || strlen($binary) > 1_500_000) {
            return null;
        }

        $viaMedia = $this->media->storeFromDataUrl([
            'data_url' => $dataUrl,
            'school_id' => $schoolId,
            'purpose' => 'violation_snapshot',
            'kind' => $kind,
            'owner_type' => 'ExamAttempt',
            'owner_id' => $attemptId,
            'created_by_service' => 'frontend',
        ]);

        if (is_array($viaMedia) && ($viaMedia['body']['success'] ?? false)) {
            $key = (string) ($viaMedia['body']['storage_key'] ?? '');
            if ($key !== '') {
                return $key;
            }
        }

        Log::info('Violation snapshot falling back to local disk', [
            'school_id' => $schoolId,
            'attempt_id' => $attemptId,
            'kind' => $kind,
        ]);

        $extension = strtolower($matches[1]) === 'png' ? 'png' : 'jpg';
        $filename = sprintf(
            '%s/%d/%s_%s_%s.%s',
            admin_storage_path($schoolId, 'violation-snapshots'),
            $attemptId,
            now()->format('YmdHis'),
            Str::uuid(),
            $kind,
            $extension
        );

        Storage::disk('local')->put($filename, $binary);

        return $filename;
    }

    public function pathAvailable(?string $path, mixed $expireAt = null): bool
    {
        if (! is_string($path) || trim($path) === '') {
            return false;
        }

        if ($expireAt && now()->greaterThan(\Carbon\Carbon::parse($expireAt))) {
            return false;
        }

        if (Storage::disk('local')->exists($path)) {
            return true;
        }

        return $this->mediaUuidForPath($path) !== null;
    }

    public function contentsForPath(?string $path): ?string
    {
        if (! is_string($path) || trim($path) === '') {
            return null;
        }

        if (Storage::disk('local')->exists($path)) {
            $bytes = Storage::disk('local')->get($path);

            return is_string($bytes) && $bytes !== '' ? $bytes : null;
        }

        $url = $this->signedUrlForPath($path);
        if (! $url) {
            return null;
        }

        try {
            $response = Http::timeout(20)->get($url);
            if ($response->successful() && $response->body() !== '') {
                return $response->body();
            }
        } catch (\Throwable $e) {
            Log::warning('Violation snapshot S3 fetch failed', [
                'path' => $path,
                'message' => $e->getMessage(),
            ]);
        }

        return null;
    }

    public function signedUrlForPath(?string $path): ?string
    {
        $uuid = $this->mediaUuidForPath($path);
        if (! $uuid) {
            return null;
        }

        try {
            $result = $this->media->internalDownloadUrl($uuid);
        } catch (\Throwable $e) {
            Log::warning('Violation snapshot signed URL failed', [
                'path' => $path,
                'message' => $e->getMessage(),
            ]);

            return null;
        }

        $url = is_array($result)
            ? ($result['body']['download_url'] ?? $result['body']['url'] ?? null)
            : null;

        return is_string($url) && $url !== '' ? $url : null;
    }

    private function mediaUuidForPath(?string $path): ?string
    {
        if (! is_string($path) || trim($path) === '') {
            return null;
        }

        if (! \Illuminate\Support\Facades\Schema::hasTable('media_assets')) {
            return null;
        }

        $uuid = DB::table('media_assets')
            ->where('storage_key', $path)
            ->where('status', 'stored')
            ->value('uuid');

        return is_string($uuid) && $uuid !== '' ? $uuid : null;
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

    public function pruneExpired(): int
    {
        $deleted = 0;

        ExamViolation::query()
            ->whereNotNull('snapshots_expire_at')
            ->where('snapshots_expire_at', '<=', now())
            ->where(function ($query) {
                $query->whereNotNull('face_snapshot_path')
                    ->orWhereNotNull('screen_snapshot_path');
            })
            ->orderBy('id')
            ->chunkById(100, function ($violations) use (&$deleted) {
                foreach ($violations as $violation) {
                    if (! $violation instanceof ExamViolation) {
                        continue;
                    }
                    /** @var ExamViolation $violation */
                    $this->deleteSnapshotFiles($violation);
                    $violation->update([
                        'face_snapshot_path' => null,
                        'screen_snapshot_path' => null,
                        'snapshots_expire_at' => null,
                    ]);
                    $deleted++;
                }
            });

        return $deleted;
    }

    public function deleteSnapshotFiles(ExamViolation $violation): void
    {
        foreach (['face_snapshot_path', 'screen_snapshot_path'] as $column) {
            $path = $violation->{$column};

            if ($path && Storage::disk('local')->exists($path)) {
                Storage::disk('local')->delete($path);
            }
        }
    }

    private function cameraRules(): array
    {
        try {
            /** @var SettingsServiceClient $settingsClient */
            $settingsClient = app(SettingsServiceClient::class);
            if ($settingsClient->isEnabled()) {
                $result = $settingsClient->getKey(self::CAMERA_RULES_KEY);
                if (($result['status'] ?? 0) === 200 && ($result['body']['success'] ?? false)) {
                    $raw = $result['body']['value'] ?? [];
                    if (is_array($raw)) {
                        return $raw;
                    }
                    if (is_string($raw)) {
                        $decoded = json_decode($raw, true);
                        return is_array($decoded) ? $decoded : [];
                    }
                }
            }
        } catch (\Throwable) {
            // fall through to empty settings
        }

        return [];
    }
}
