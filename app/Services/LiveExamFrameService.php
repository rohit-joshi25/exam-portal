<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

class LiveExamFrameService
{
    private const TTL_SECONDS = 20;

    public function put(int $attemptId, ?string $faceDataUrl, ?string $screenDataUrl): void
    {
        $ttl = now()->addSeconds(self::TTL_SECONDS);
        $face = $this->normalize($faceDataUrl);
        $screen = $this->normalize($screenDataUrl);

        if ($face) {
            Cache::put($this->key($attemptId, 'face'), $face, $ttl);
        }
        if ($screen) {
            Cache::put($this->key($attemptId, 'screen'), $screen, $ttl);
        }
        if ($face || $screen) {
            Cache::put($this->key($attemptId, 'at'), now()->toIso8601String(), $ttl);
        }
    }

    public function get(int $attemptId): array
    {
        return [
            'face' => Cache::get($this->key($attemptId, 'face')),
            'screen' => Cache::get($this->key($attemptId, 'screen')),
            'updated_at' => Cache::get($this->key($attemptId, 'at')),
        ];
    }

    private function key(int $attemptId, string $part): string
    {
        return "exam_live_frame:{$attemptId}:{$part}";
    }

    private function normalize(?string $dataUrl): ?string
    {
        if (! is_string($dataUrl) || $dataUrl === '') {
            return null;
        }

        if (! preg_match('/^data:image\/(jpeg|jpg|png);base64,(.+)$/i', $dataUrl, $matches)) {
            return null;
        }

        $binary = base64_decode($matches[2], true);
        if ($binary === false || strlen($binary) < 32 || strlen($binary) > 900_000) {
            return null;
        }

        $mime = strtolower($matches[1]) === 'png' ? 'png' : 'jpeg';

        return 'data:image/'.$mime.';base64,'.base64_encode($binary);
    }
}
