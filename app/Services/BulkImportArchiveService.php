<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class BulkImportArchiveService
{
    /**
     * Archive an uploaded bulk import file to private storage (S3 when FILESYSTEM_DISK=s3).
     */
    public function archiveUploadedFile(
        int $schoolId,
        string $type,
        UploadedFile $file,
        ?int $actorId = null,
    ): ?string {
        try {
            $media = app(\App\Services\Media\MediaServiceClient::class);
            if ($media->isEnabled()) {
                $result = $media->storeUpload($file, [
                    'school_id' => $schoolId,
                    'purpose' => 'bulk_import',
                    'kind' => $type,
                    'owner_type' => 'Admin',
                    'owner_id' => $actorId,
                ], 'oems-main');

                if (($result['status'] ?? 0) === 201 && ! empty($result['body']['storage_key'])) {
                    Log::info('Bulk import file archived via media-service.', [
                        'school_id' => $schoolId,
                        'type' => $type,
                        'path' => $result['body']['storage_key'],
                        'actor_id' => $actorId,
                    ]);

                    return (string) $result['body']['storage_key'];
                }

                throw new \App\Exceptions\MediaServiceException(
                    (string) ($result['body']['message'] ?? 'Media service rejected bulk archive upload.')
                );
            }
        } catch (\App\Exceptions\MediaServiceException $e) {
            throw $e;
        } catch (\Throwable $e) {
            if (app(\App\Services\Media\MediaServiceClient::class)->isEnabled()) {
                throw new \App\Exceptions\MediaServiceException('Media service is unavailable.');
            }
            Log::warning('Media bulk archive failed; using local fallback.', [
                'school_id' => $schoolId,
                'type' => $type,
                'message' => $e->getMessage(),
            ]);
        }

        try {
            $path = $this->buildSchoolPath($schoolId, $type, $file->getClientOriginalName(), $actorId);
            $stored = Storage::disk('local')->put($path, file_get_contents($file->getRealPath()));

            if (! $stored) {
                Log::warning('Bulk import archive failed to store file.', [
                    'school_id' => $schoolId,
                    'type' => $type,
                    'path' => $path,
                ]);

                return null;
            }

            Log::info('Bulk import file archived.', [
                'school_id' => $schoolId,
                'type' => $type,
                'path' => $path,
                'actor_id' => $actorId,
            ]);

            return $path;
        } catch (\Throwable $e) {
            Log::warning('Bulk import archive error.', [
                'school_id' => $schoolId,
                'type' => $type,
                'message' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Archive pasted/raw bulk data (e.g. olympiad registration rows).
     */
    public function archiveRawContent(
        int $schoolId,
        string $type,
        string $content,
        string $filename,
        ?int $actorId = null,
    ): ?string {
        try {
            $path = $this->buildSchoolPath($schoolId, $type, $filename, $actorId);
            $stored = Storage::disk('local')->put($path, $content);

            if (! $stored) {
                return null;
            }

            Log::info('Bulk import content archived.', [
                'school_id' => $schoolId,
                'type' => $type,
                'path' => $path,
                'actor_id' => $actorId,
            ]);

            return $path;
        } catch (\Throwable $e) {
            Log::warning('Bulk import content archive error.', [
                'school_id' => $schoolId,
                'type' => $type,
                'message' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Archive school-scoped bulk form payload (checkbox bulk actions, assignments, etc.).
     *
     * @param  array<string, mixed>  $payload
     */
    public function archiveSchoolPayload(
        int $schoolId,
        string $type,
        array $payload,
        ?int $actorId = null,
    ): ?string {
        $filename = Str::slug($type, '-').'-'.now()->format('Ymd-His').'.json';

        return $this->archiveRawContent(
            $schoolId,
            $type,
            $this->encodePayload($payload, $actorId, 'admin'),
            $filename,
            $actorId,
        );
    }

    /**
     * Archive platform-level superadmin bulk payload.
     *
     * @param  array<string, mixed>  $payload
     */
    public function archiveSuperadminPayload(
        string $type,
        array $payload,
        ?int $actorId = null,
    ): ?string {
        try {
            $path = $this->buildSuperadminPath($type, Str::slug($type, '-').'-'.now()->format('Ymd-His').'.json', $actorId);
            $stored = Storage::disk('local')->put(
                $path,
                $this->encodePayload($payload, $actorId, 'superadmin'),
            );

            if (! $stored) {
                return null;
            }

            Log::info('Superadmin bulk payload archived.', [
                'type' => $type,
                'path' => $path,
                'actor_id' => $actorId,
            ]);

            return $path;
        } catch (\Throwable $e) {
            Log::warning('Superadmin bulk payload archive error.', [
                'type' => $type,
                'message' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function encodePayload(array $payload, ?int $actorId, string $actorGuard): string
    {
        return json_encode([
            'archived_at' => now()->toIso8601String(),
            'actor_guard' => $actorGuard,
            'actor_id' => $actorId,
            'payload' => $payload,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) ?: '{}';
    }

    private function buildSchoolPath(int $schoolId, string $type, string $originalFilename, ?int $actorId): string
    {
        return admin_storage_path($schoolId, $this->relativeImportPath($type, $originalFilename, $actorId, 'admin'));
    }

    private function buildSuperadminPath(string $type, string $originalFilename, ?int $actorId): string
    {
        return superadmin_storage_path($this->relativeImportPath($type, $originalFilename, $actorId, 'superadmin'));
    }

    private function relativeImportPath(string $type, string $originalFilename, ?int $actorId, string $actorPrefix): string
    {
        $safeType = Str::slug($type, '-');
        $baseName = pathinfo($originalFilename, PATHINFO_FILENAME);
        $extension = pathinfo($originalFilename, PATHINFO_EXTENSION);
        $safeName = Str::slug($baseName, '-');
        if ($safeName === '') {
            $safeName = 'upload';
        }

        $suffix = $extension !== '' ? '.'.strtolower($extension) : '';
        $actorPart = $actorId ? "{$actorPrefix}-{$actorId}_" : '';
        $fileName = sprintf(
            '%s%s_%s%s',
            $actorPart,
            now()->format('His'),
            Str::uuid()->toString(),
            $suffix !== '' ? "_{$safeName}{$suffix}" : "_{$safeName}.dat"
        );

        return sprintf(
            'bulk-imports/%s/%s/%s',
            $safeType,
            now()->format('Y/m/d'),
            $fileName
        );
    }
}
