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
        $this->assertAllowedSize(strlen($binary));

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
        $this->assertAllowedSize(strlen($binary));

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
            'violation_snapshot', 'bulk_import' => (string) config('media.private_disk', $this->defaultDiskName()),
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
        $maxBytes = (int) config('media.max_upload_bytes', 15_728_640);

        if ($binary === false || strlen($binary) > $maxBytes) {
            return null;
        }

        $mimeType = strtolower($matches[1]);
        if ($mimeType === 'image/jpg') {
            $mimeType = 'image/jpeg';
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
        $this->assertAllowedSize($sizeBytes);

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
     * @return array{download_url: ?string, expires_at: string}
     */
    public function createPresignedDownload(MediaAsset $asset): array
    {
        if ($asset->status !== 'stored') {
            abort(422, 'Asset is not ready for download.');
        }

        $ttlMinutes = max(1, (int) config('media.presign_download_ttl_minutes', 15));
        $expiresAt = now()->addMinutes($ttlMinutes);

        if ($this->supportsTemporaryUrls($asset->storage_disk)) {
            return [
                'download_url' => $this->disk($asset->storage_disk)->temporaryUrl($asset->storage_key, $expiresAt),
                'expires_at' => $expiresAt->toIso8601String(),
            ];
        }

        return [
            'download_url' => null,
            'expires_at' => $expiresAt->toIso8601String(),
            'storage_key' => $asset->storage_key,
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

        return $asset->fresh();
    }

    public function readBinary(MediaAsset $asset): ?string
    {
        if ($asset->status !== 'stored') {
            return null;
        }

        return $this->disk($asset->storage_disk)->get($asset->storage_key);
    }

    private function assertAllowedMime(string $mimeType): void
    {
        $allowed = config('media.allowed_mimes', []);
        if (! in_array(strtolower($mimeType), array_map('strtolower', $allowed), true)) {
            abort(422, 'Unsupported file type.');
        }
    }

    private function assertAllowedSize(int $sizeBytes): void
    {
        if ($sizeBytes <= 0 || $sizeBytes > (int) config('media.max_upload_bytes', 15_728_640)) {
            abort(422, 'File size exceeds allowed limit.');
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
