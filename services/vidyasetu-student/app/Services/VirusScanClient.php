<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Optional pre-import virus scan hook (ops-provided URL).
 * When unset, import proceeds after size/mime validation only.
 */
class VirusScanClient
{
    public function scanOrFail(UploadedFile $file): void
    {
        $hook = trim((string) config('student.virus_scan_hook_url', ''));
        if ($hook === '') {
            return;
        }

        try {
            $response = Http::timeout(30)
                ->attach('file', file_get_contents($file->getRealPath()) ?: '', $file->getClientOriginalName())
                ->post($hook);
        } catch (\Throwable $e) {
            Log::error('virus scan hook failed', ['message' => $e->getMessage()]);
            abort(502, 'Virus scan service unavailable.');
        }

        if (! $response->successful()) {
            Log::warning('virus scan rejected file', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
            abort(422, 'Uploaded file failed virus scan.');
        }
    }
}
