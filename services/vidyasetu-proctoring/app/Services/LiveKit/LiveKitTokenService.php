<?php

namespace App\Services\LiveKit;

class LiveKitTokenService
{
    public function isEnabled(): bool
    {
        return (bool) config('livekit.enabled')
            && filled(config('livekit.url'))
            && filled(config('livekit.api_key'))
            && filled(config('livekit.api_secret'));
    }

    public function url(): ?string
    {
        return config('livekit.url');
    }

    public function roomNameForAttempt(int $attemptId): string
    {
        return 'attempt-'.$attemptId;
    }

    public function createPublisherToken(string $identity, int $attemptId): string
    {
        return $this->createToken(
            $identity,
            $this->roomNameForAttempt($attemptId),
            canPublish: true,
            canSubscribe: false,
        );
    }

    public function createSubscriberToken(string $identity, int $attemptId): string
    {
        return $this->createToken(
            $identity,
            $this->roomNameForAttempt($attemptId),
            canPublish: false,
            canSubscribe: true,
        );
    }

    /**
     * @return array{enabled:bool,url:?string}
     */
    public function clientConfig(): array
    {
        return [
            'enabled' => $this->isEnabled(),
            'url' => $this->url(),
        ];
    }

    private function createToken(string $identity, string $room, bool $canPublish, bool $canSubscribe): string
    {
        $apiKey = (string) config('livekit.api_key');
        $apiSecret = (string) config('livekit.api_secret');
        $ttl = max(300, (int) config('livekit.token_ttl', 21600));

        $now = time();
        $payload = [
            'iss' => $apiKey,
            'sub' => $identity,
            'nbf' => $now,
            'exp' => $now + $ttl,
            'video' => [
                'roomJoin' => true,
                'room' => $room,
                'canPublish' => $canPublish,
                'canSubscribe' => $canSubscribe,
            ],
        ];

        return $this->encodeJwt($payload, $apiSecret);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function encodeJwt(array $payload, string $secret): string
    {
        $header = ['alg' => 'HS256', 'typ' => 'JWT'];
        $segments = [
            $this->base64UrlEncode(json_encode($header, JSON_THROW_ON_ERROR)),
            $this->base64UrlEncode(json_encode($payload, JSON_THROW_ON_ERROR)),
        ];

        $signingInput = implode('.', $segments);
        $signature = hash_hmac('sha256', $signingInput, $secret, true);
        $segments[] = $this->base64UrlEncode($signature);

        return implode('.', $segments);
    }

    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}
