<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SettingsClient
{
    /**
     * Read a platform settings key via internal service key (server-side only).
     */
    public function getKey(string $key, mixed $default = null): mixed
    {
        $base = rtrim((string) config('web.settings_url', ''), '/');
        $internal = (string) config('web.internal_service_key', '');

        if ($base === '' || $internal === '') {
            return $default;
        }

        try {
            $response = Http::timeout((int) config('web.settings_timeout', 10))
                ->acceptJson()
                ->withHeaders(['X-OEMS-Internal-Key' => $internal])
                ->get("{$base}/api/v1/settings/keys/{$key}");

            if (! $response->successful()) {
                Log::warning('settings key read failed', [
                    'key' => $key,
                    'status' => $response->status(),
                ]);

                return $default;
            }

            $body = $response->json();

            return array_key_exists('value', $body ?? []) ? $body['value'] : $default;
        } catch (\Throwable $e) {
            Log::warning('settings service unreachable', [
                'key' => $key,
                'message' => $e->getMessage(),
            ]);

            return $default;
        }
    }

    /**
     * @return array{section_title:string,links:array<int,array<string,mixed>>}
     */
    public function welcomePortal(): array
    {
        $title = $this->getKey('welcome_portal_section_title', 'Olympiad & Student Portal');
        if (! is_string($title) || trim($title) === '') {
            $title = 'Olympiad & Student Portal';
        }

        $links = $this->getKey('welcome_portal_links', []);
        if (! is_array($links)) {
            $links = [];
        }

        $normalized = collect($links)
            ->filter(fn ($link) => is_array($link)
                && ($link['is_active'] ?? true)
                && trim((string) ($link['label'] ?? '')) !== ''
                && trim((string) ($link['url'] ?? '')) !== '')
            ->sortBy(fn ($link) => (int) ($link['sort_order'] ?? 0))
            ->values()
            ->all();

        return [
            'section_title' => trim($title),
            'links' => $normalized,
        ];
    }
}
