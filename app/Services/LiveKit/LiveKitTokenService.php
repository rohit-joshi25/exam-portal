<?php

namespace App\Services\LiveKit;

use App\Exceptions\ProctoringServiceException;
use App\Services\Proctoring\ProctoringServiceClient;

/**
 * Monolith facade — LiveKit credentials and JWT signing live in proctoring-service.
 */
class LiveKitTokenService
{
    public function __construct(
        private readonly ProctoringServiceClient $proctoring,
    ) {}

    public function isEnabled(): bool
    {
        return (bool) ($this->clientConfig()['enabled'] ?? false);
    }

    public function url(): ?string
    {
        $url = $this->clientConfig()['url'] ?? null;

        return is_string($url) && $url !== '' ? $url : null;
    }

    /**
     * @return array{enabled:bool,url:?string}
     */
    public function clientConfig(): array
    {
        try {
            $result = $this->proctoring->livekitConfig();
        } catch (ProctoringServiceException) {
            return ['enabled' => false, 'url' => null];
        }

        $body = $result['body'] ?? [];

        return [
            'enabled' => (bool) ($body['enabled'] ?? false),
            'url' => isset($body['url']) && is_string($body['url']) ? $body['url'] : null,
        ];
    }
}
