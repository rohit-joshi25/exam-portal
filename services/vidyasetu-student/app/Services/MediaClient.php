<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class MediaClient
{
    /**
     * Upload a file via media-service internal multipart API.
     *
     * @return array{asset_id:string,storage_key:?string}|null null when media disabled
     */
    public function uploadFile(
        UploadedFile $file,
        string $purpose,
        ?int $schoolId = null,
        ?string $kind = null,
        ?string $ownerType = null,
        ?int $ownerId = null,
    ): ?array {
        if (! $this->isEnabled()) {
            return null;
        }

        $base = rtrim((string) config('student.media_service_url', ''), '/');
        $key = (string) config('student.internal_service_key', '');
        if ($base === '' || $key === '') {
            throw new RuntimeException('MEDIA_SERVICE_URL and INTERNAL_SERVICE_KEY are required for uploads.');
        }

        try {
            $response = Http::timeout(60)
                ->acceptJson()
                ->withHeaders([
                    'X-OEMS-Internal-Key' => $key,
                    'X-OEMS-Caller-Service' => (string) config('student.service_name', 'student-service'),
                ])
                ->attach('file', file_get_contents($file->getRealPath()) ?: '', $file->getClientOriginalName())
                ->post("{$base}/api/v1/internal/assets/upload", array_filter([
                    'purpose' => $purpose,
                    'school_id' => $schoolId,
                    'kind' => $kind,
                    'owner_type' => $ownerType,
                    'owner_id' => $ownerId,
                    'created_by_service' => (string) config('student.service_name', 'student-service'),
                ], fn ($v) => $v !== null && $v !== ''));
        } catch (ConnectionException $e) {
            Log::warning('Media service unreachable', ['message' => $e->getMessage()]);
            throw new RuntimeException('Media-service unreachable.', 502, $e);
        }

        if (! $response->successful()) {
            Log::warning('Media upload failed', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
            throw new RuntimeException('Media-service upload failed.', (int) $response->status());
        }

        $json = $response->json() ?? [];

        return [
            'asset_id' => (string) ($json['asset_id'] ?? ''),
            'storage_key' => $json['storage_key'] ?? null,
        ];
    }

    /**
     * @return array{download_url:?string,expires_at:?string}|null
     */
    public function downloadUrl(string $assetUuid, string $bearerToken): ?array
    {
        if (! $this->isEnabled() || $assetUuid === '') {
            return null;
        }

        $base = rtrim((string) config('student.media_service_url', ''), '/');
        $key = (string) config('student.internal_service_key', '');
        if ($base === '' || $key === '') {
            return null;
        }

        try {
            $response = Http::timeout(10)
                ->acceptJson()
                ->withToken($bearerToken)
                ->withHeaders(['X-OEMS-Internal-Key' => $key])
                ->get("{$base}/api/v1/assets/{$assetUuid}/download-url");
        } catch (ConnectionException $e) {
            Log::warning('Media download-url unreachable', ['message' => $e->getMessage()]);

            return null;
        }

        if (! $response->successful()) {
            return null;
        }

        $json = $response->json() ?? [];

        return [
            'download_url' => $json['download_url'] ?? null,
            'expires_at' => $json['expires_at'] ?? null,
        ];
    }

    public function isEnabled(): bool
    {
        return filter_var(config('student.media_service_enabled', true), FILTER_VALIDATE_BOOLEAN);
    }
}
