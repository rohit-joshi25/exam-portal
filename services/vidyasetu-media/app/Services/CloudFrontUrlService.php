<?php

namespace App\Services;

use Aws\CloudFront\UrlSigner;
use Illuminate\Support\Facades\Log;

class CloudFrontUrlService
{
    public function isEnabled(): bool
    {
        if (! filter_var(config('media.cloudfront.enabled', false), FILTER_VALIDATE_BOOLEAN)) {
            return false;
        }

        $domain = trim((string) config('media.cloudfront.domain', ''));
        $keyPairId = trim((string) config('media.cloudfront.key_pair_id', ''));

        return $domain !== '' && $keyPairId !== '' && $this->resolvePrivateKey() !== null;
    }

    /**
     * Sign a short-TTL GET URL for an object key under the CloudFront distribution.
     */
    public function signDownloadUrl(string $storageKey, \DateTimeInterface $expiresAt): ?string
    {
        if (! $this->isEnabled()) {
            return null;
        }

        $domain = rtrim((string) config('media.cloudfront.domain'), '/');
        $keyPairId = (string) config('media.cloudfront.key_pair_id');
        $privateKey = $this->resolvePrivateKey();

        if ($privateKey === null) {
            return null;
        }

        $resource = $domain.'/'.ltrim($storageKey, '/');
        if (! str_starts_with($resource, 'http://') && ! str_starts_with($resource, 'https://')) {
            $resource = 'https://'.$resource;
        }

        try {
            $signer = new UrlSigner($keyPairId, $privateKey);

            return $signer->getSignedUrl($resource, $expiresAt->getTimestamp());
        } catch (\Throwable $e) {
            Log::warning('CloudFront URL signing failed', ['message' => $e->getMessage()]);

            return null;
        }
    }

    private function resolvePrivateKey(): ?string
    {
        $inline = trim((string) config('media.cloudfront.private_key', ''));
        if ($inline !== '') {
            return str_replace('\\n', "\n", $inline);
        }

        $path = trim((string) config('media.cloudfront.private_key_path', ''));
        if ($path === '') {
            return null;
        }

        if (! str_starts_with($path, DIRECTORY_SEPARATOR)) {
            $path = base_path($path);
        }

        if (! is_readable($path)) {
            return null;
        }

        $contents = file_get_contents($path);

        return $contents === false || $contents === '' ? null : $contents;
    }
}
