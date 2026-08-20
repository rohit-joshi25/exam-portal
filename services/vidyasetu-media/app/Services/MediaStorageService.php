<?php

namespace App\Services;

use App\Models\MediaAsset;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MediaStorageService
{
    public function __construct(
        private readonly MediaPathService $paths,
        private readonly CloudFrontUrlService $cloudFront,
        private readonly VirusScanHookService $virusScan,
    ) {}

    public function defaultDiskName(): string
    {
        return (string) config('media.default_disk', 'local');
    }

    public function disk(?string $disk = null): Filesystem
    {
        return Storage::disk($disk ?? $this->defaultDiskName());
    }

    /**
     * @return array{asset: MediaAsset, storage_key: string}
     */
    public function storeBinary(
        string $binary,
        string $mimeType,
        ?int $schoolId,
        string $purpose,
        ?string $kind = null,
        ?string $ownerType = null,
        ?int $ownerId = null,
        ?string $createdByService = null,
        ?int $createdByUserId = null,
        ?\DateTimeInterface $expiresAt = null,
    ): array {
        $this->assertAllowedMime($mimeType);
        $this->assertAllowedSize(strlen($binary), $mimeType, $purpose);

        $extension = $this->extensionForMime($mimeType, $kind);
        $filename = ($kind ?: 'file').'.'.$extension;
        $storageKey = $this->paths->buildKey($schoolId, $purpose, $filename, $kind, $ownerId);
        $diskName = $this->diskNameForPurpose($purpose);

        $this->disk($diskName)->put($storageKey, $binary);

        $asset = MediaAsset::query()->create([
            'school_id' => $schoolId,
            'purpose' => $purpose,
            'kind' => $kind,
            'owner_type' => $ownerType,
            'owner_id' => $ownerId,
            'storage_disk' => $diskName,
            'storage_key' => $storageKey,
            'mime_type' => $mimeType,
            'size_bytes' => strlen($binary),
            'status' => 'stored',
            'expires_at' => $expiresAt,
            'created_by_service' => $createdByService,
            'created_by_user_id' => $createdByUserId,
        ]);

        $this->virusScan->notifyStored($asset);

        return [
            'asset' => $asset,
            'storage_key' => $storageKey,
        ];
    }

    /**
     * @param  \Illuminate\Http\UploadedFile  $file
     * @return array{asset: MediaAsset, storage_key: string}
     */
    public function storeUploadedFile(
        \Illuminate\Http\UploadedFile $file,
        ?int $schoolId,
        string $purpose,
        ?string $kind = null,
        ?string $ownerType = null,
        ?int $ownerId = null,
        ?string $createdByService = null,
        ?int $createdByUserId = null,
        ?\DateTimeInterface $expiresAt = null,
    ): array {
        $mimeType = (string) ($file->getMimeType() ?: 'application/octet-stream');
        $binary = file_get_contents($file->getRealPath());
        if ($binary === false) {
            abort(422, 'Unable to read uploaded file.');
        }

        $extension = $file->getClientOriginalExtension() ?: $this->extensionForMime($mimeType, $kind);
        $filename = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        if ($filename === '') {
            $filename = $kind ?: 'file';
        }
        $filename .= '.'.$extension;

        $this->assertAllowedMime($mimeType);
        $this->assertAllowedSize(strlen($binary), $mimeType, $purpose);

        $storageKey = $this->paths->buildKey($schoolId, $purpose, $filename, $kind, $ownerId);
        $diskName = $this->diskNameForPurpose($purpose);
        $this->disk($diskName)->put($storageKey, $binary);

        $asset = MediaAsset::query()->create([
            'school_id' => $schoolId,
            'purpose' => $purpose,
            'kind' => $kind,
            'owner_type' => $ownerType,
            'owner_id' => $ownerId,
            'storage_disk' => $diskName,
            'storage_key' => $storageKey,
            'mime_type' => $mimeType,
            'size_bytes' => strlen($binary),
            'status' => 'stored',
            'expires_at' => $expiresAt,
            'created_by_service' => $createdByService,
            'created_by_user_id' => $createdByUserId,
        ]);

        $this->virusScan->notifyStored($asset);

        return [
            'asset' => $asset,
            'storage_key' => $storageKey,
        ];
    }

    /**
     * @return int Number of assets pruned
     */
    public function pruneExpired(?int $limit = 200): int
    {
        $query = MediaAsset::query()
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->orderBy('id')
            ->limit(max(1, $limit));

        $pruned = 0;
        foreach ($query->get() as $asset) {
            try {
                if ($asset->storage_key) {
                    $this->disk($asset->storage_disk)->delete($asset->storage_key);
                }
            } catch (\Throwable) {
                // continue deleting metadata even if object already gone
            }
            $asset->delete();
            $pruned++;
        }

        return $pruned;
    }

    private function diskNameForPurpose(string $purpose): string
    {
        return match ($purpose) {
            'violation_snapshot', 'bulk_import', 'support_attachment' => (string) config('media.private_disk', $this->defaultDiskName()),
            default => (string) config('media.public_disk', $this->defaultDiskName()),
        };
    }

    public function storeDataUrl(
        ?string $dataUrl,
        ?int $schoolId,
        string $purpose,
        ?string $kind = null,
        ?string $ownerType = null,
        ?int $ownerId = null,
        ?string $createdByService = null,
    ): ?MediaAsset {
        if ($dataUrl === null || $dataUrl === '') {
            return null;
        }

        if (! preg_match('/^data:(image\/(?:jpeg|jpg|png|webp)|application\/pdf);base64,(.+)$/i', $dataUrl, $matches)) {
            return null;
        }

        $binary = base64_decode($matches[2], true);
        if ($binary === false) {
            return null;
        }

        $mimeType = strtolower($matches[1]);
        if ($mimeType === 'image/jpg') {
            $mimeType = 'image/jpeg';
        }

        try {
            $this->assertAllowedMime($mimeType);
            $this->assertAllowedSize(strlen($binary), $mimeType, $purpose);
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException) {
            return null;
        }

        return $this->storeBinary(
            $binary,
            $mimeType,
            $schoolId,
            $purpose,
            $kind,
            $ownerType,
            $ownerId,
            $createdByService,
        )['asset'];
    }

    /**
     * @return array{asset: MediaAsset, upload_url: ?string, headers: array<string, string>, expires_at: string}
     */
    public function createPresignedUpload(
        ?int $schoolId,
        string $purpose,
        string $filename,
        string $mimeType,
        int $sizeBytes,
        ?string $kind = null,
        ?string $ownerType = null,
        ?int $ownerId = null,
        ?int $createdByUserId = null,
    ): array {
        $this->assertAllowedMime($mimeType);
        $this->assertAllowedSize($sizeBytes, $mimeType, $purpose);

        $storageKey = $this->paths->buildKey($schoolId, $purpose, $filename, $kind, $ownerId);
        $diskName = $this->diskNameForPurpose($purpose);
        $ttlMinutes = max(1, (int) config('media.presign_upload_ttl_minutes', 15));
        $expiresAt = now()->addMinutes($ttlMinutes);

        $asset = MediaAsset::query()->create([
            'school_id' => $schoolId,
            'purpose' => $purpose,
            'kind' => $kind,
            'owner_type' => $ownerType,
            'owner_id' => $ownerId,
            'storage_disk' => $diskName,
            'storage_key' => $storageKey,
            'mime_type' => $mimeType,
            'size_bytes' => $sizeBytes,
            'status' => 'pending',
            'created_by_user_id' => $createdByUserId,
        ]);

        $uploadUrl = null;
        $headers = ['Content-Type' => $mimeType];

        if ($this->supportsTemporaryUrls($diskName)) {
            $uploadUrl = $this->disk($diskName)->temporaryUploadUrl(
                $storageKey,
                $expiresAt,
                ['ContentType' => $mimeType],
            )['url'] ?? null;
        }

        return [
            'asset' => $asset,
            'upload_url' => $uploadUrl,
            'headers' => $headers,
            'expires_at' => $expiresAt->toIso8601String(),
        ];
    }

    /**
     * @return array{download_url: ?string, expires_at: string, storage_key?: string, delivery?: string}
     */
    public function createPresignedDownload(MediaAsset $asset): array
    {
        if ($asset->status !== 'stored') {
            abort(422, 'Asset is not ready for download.');
        }

        $ttlMinutes = max(1, (int) config('media.presign_download_ttl_minutes', 15));
        $expiresAt = now()->addMinutes($ttlMinutes);

        $cloudFrontUrl = $this->cloudFront->signDownloadUrl($asset->storage_key, $expiresAt);
        if ($cloudFrontUrl !== null) {
            return [
                'download_url' => $cloudFrontUrl,
                'expires_at' => $expiresAt->toIso8601String(),
                'delivery' => 'cloudfront',
            ];
        }

        if ($this->supportsTemporaryUrls($asset->storage_disk)) {
            return [
                'download_url' => $this->disk($asset->storage_disk)->temporaryUrl($asset->storage_key, $expiresAt),
                'expires_at' => $expiresAt->toIso8601String(),
                'delivery' => 's3',
            ];
        }

        return [
            'download_url' => null,
            'expires_at' => $expiresAt->toIso8601String(),
            'storage_key' => $asset->storage_key,
            'delivery' => 'key_only',
        ];
    }

    public function markStored(MediaAsset $asset, ?int $sizeBytes = null): MediaAsset
    {
        if (! $this->disk($asset->storage_disk)->exists($asset->storage_key)) {
            abort(422, 'Uploaded object not found in storage.');
        }

        $asset->update([
            'status' => 'stored',
            'size_bytes' => $sizeBytes ?? $asset->size_bytes,
        ]);

        $fresh = $asset->fresh();
        $this->virusScan->notifyStored($fresh);

        return $fresh;
    }

    public function readBinary(MediaAsset $asset): ?string
    {
        if ($asset->status !== 'stored') {
            return null;
        }

        return $this->disk($asset->storage_disk)->get($asset->storage_key);
    }

    public function maxBytesFor(string $mimeType, string $purpose = ''): int
    {
        $ceiling = (int) config('media.max_upload_bytes', 104_857_600);
        $limit = $ceiling;

        $byPurpose = config('media.max_bytes_by_purpose', []);
        if ($purpose !== '' && isset($byPurpose[$purpose])) {
            $limit = (int) $byPurpose[$purpose];
        } else {
            $byMime = config('media.max_bytes_by_mime', []);
            $mime = strtolower($mimeType);
            if (isset($byMime[$mime])) {
                $limit = (int) $byMime[$mime];
            } else {
                foreach ($byMime as $pattern => $bytes) {
                    if (is_string($pattern) && str_ends_with($pattern, '/') && str_starts_with($mime, $pattern)) {
                        $limit = (int) $bytes;
                        break;
                    }
                }
            }
        }

        return max(1, min($limit, $ceiling));
    }

    private function assertAllowedMime(string $mimeType): void
    {
        $allowed = config('media.allowed_mimes', []);
        if (! in_array(strtolower($mimeType), array_map('strtolower', $allowed), true)) {
            abort(422, 'Unsupported file type.');
        }
    }

    private function assertAllowedSize(int $sizeBytes, string $mimeType, string $purpose = ''): void
    {
        $max = $this->maxBytesFor($mimeType, $purpose);
        if ($sizeBytes <= 0 || $sizeBytes > $max) {
            abort(422, "File size exceeds allowed limit ({$max} bytes).");
        }
    }

    private function extensionForMime(string $mimeType, ?string $kind = null): string
    {
        return match (strtolower($mimeType)) {
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/x-icon', 'image/vnd.microsoft.icon' => 'ico',
            'application/pdf' => 'pdf',
            'video/mp4' => 'mp4',
            'video/webm' => 'webm',
            'audio/mpeg', 'audio/mp3' => 'mp3',
            'audio/wav', 'audio/x-wav' => 'wav',
            'audio/ogg' => 'ogg',
            'text/csv' => 'csv',
            'application/vnd.ms-excel' => 'xls',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
            default => $kind === 'favicon' ? 'ico' : 'jpg',
        };
    }

    private function supportsTemporaryUrls(string $diskName): bool
    {
        return in_array($diskName, ['s3', 'local'], true)
            && config("filesystems.disks.{$diskName}.driver") === 's3';
    }
}
