<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class MediaAssetClient
{
    /**
     * @return array{status:int,body:string,content_type:?string}
     */
    public function fetchByKey(string $storageKey, ?int $schoolId = null): array
    {
        $base = rtrim((string) config('reporting.media_service_url', ''), '/');
        $key = (string) config('reporting.internal_service_key', '');
        if ($base === '' || $key === '') {
            throw new RuntimeException('Media service is not configured for reporting.');
        }

        try {
            $response = Http::timeout(20)
                ->withHeaders(['X-OEMS-Internal-Key' => $key])
                ->get($base.'/api/v1/internal/assets/by-key', array_filter([
                    'storage_key' => $storageKey,
                    'school_id' => $schoolId,
                ], fn ($v) => $v !== null && $v !== ''));
        } catch (ConnectionException $e) {
            throw new RuntimeException('Media service unreachable: '.$e->getMessage(), 503, $e);
        }

        return [
            'status' => $response->status(),
            'body' => (string) $response->body(),
            'content_type' => $response->header('Content-Type'),
        ];
    }
}
