<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SchoolClient
{
    private function baseUrl(): string
    {
        return rtrim((string) config('admin.school_service_url', 'http://127.0.0.1:3002'), '/');
    }

    /**
     * Soft-fail closed: unreachable or non-success → false (caller should abort 422).
     */
    public function isActive(int $schoolId): bool
    {
        try {
            $response = Http::timeout((int) config('admin.school_timeout', 10))
                ->acceptJson()
                ->withHeaders([
                    'X-OEMS-Internal-Key' => (string) config('admin.internal_service_key'),
                ])
                ->get($this->baseUrl().'/api/v1/schools/'.$schoolId.'/is-active');

            if (! $response->successful()) {
                Log::warning('School is-active check failed', [
                    'school_id' => $schoolId,
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return false;
            }

            return (bool) ($response->json('is_active') ?? false);
        } catch (\Throwable $e) {
            Log::warning('School service unreachable for is-active', [
                'school_id' => $schoolId,
                'message' => $e->getMessage(),
            ]);

            return false;
        }
    }
}
