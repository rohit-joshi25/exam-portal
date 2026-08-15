<?php

namespace App\Services;

use App\Models\MediaAsset;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Optional HTTP notify after store. Prefer S3 ObjectCreated → Lambda for actual scanning.
 */
class VirusScanHookService
{
    public function notifyStored(MediaAsset $asset): void
    {
        $url = trim((string) config('media.virus_scan_hook_url', ''));
        if ($url === '') {
            return;
        }

        try {
            Http::timeout(3)
                ->acceptJson()
                ->post($url, [
                    'asset_id' => $asset->uuid,
                    'storage_disk' => $asset->storage_disk,
                    'storage_key' => $asset->storage_key,
                    'mime_type' => $asset->mime_type,
                    'size_bytes' => $asset->size_bytes,
                    'school_id' => $asset->school_id,
                    'purpose' => $asset->purpose,
                ]);
        } catch (\Throwable $e) {
            Log::warning('Virus scan hook notify failed', [
                'asset_id' => $asset->uuid,
                'message' => $e->getMessage(),
            ]);
        }
    }
}
