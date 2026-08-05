<?php

namespace App\Services\Media;

use App\Exceptions\MediaServiceException;
use App\Services\Auth\ConsulService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MediaServiceClient
{
    public function __construct(
        private readonly ConsulService $consul,
    ) {}

    public function isEnabled(): bool
    {
        return filter_var(config('services.media.enabled', true), FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * Soft-fail internal ingest (proctoring / BFF snapshot path).
     *
     * @param  array<string, mixed>  $payload
     * @return array{status:int,body:array<string,mixed>}|null
     */
    public function storeFromDataUrl(array $payload): ?array
    {
        if (! $this->isEnabled()) {
            return null;
        }

        try {
            $response = $this->request()
                ->withHeaders(['X-OEMS-Caller-Service' => 'frontend'])
                ->post("{$this->baseUrl()}/api/v1/internal/assets/from-data-url", $payload);

            if (! $response->successful()) {
                Log::warning('Media storeFromDataUrl failed', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return null;
            }

            return [
                'status' => $response->status(),
                'body' => $response->json() ?? [],
            ];
        } catch (ConnectionException|MediaServiceException $e) {
            Log::warning('Media service unreachable (from-data-url)', ['message' => $e->getMessage()]);

            return null;
        }
    }

    /**
     * Soft-fail multipart upload for BFF helpers (photos, logos, PDFs, …).
     *
     * @param  array<string, mixed>  $meta  school_id, purpose, kind, owner_type, owner_id, …
     * @return array{status:int,body:array<string,mixed>}|null
     */
    public function upload(UploadedFile $file, array $meta): ?array
    {
        if (! $this->isEnabled()) {
            return null;
        }

        try {
            $response = $this->request()
                ->withHeaders(['X-OEMS-Caller-Service' => 'frontend'])
                ->attach(
                    'file',
                    file_get_contents($file->getRealPath()),
                    $file->getClientOriginalName()
                )
                ->post("{$this->baseUrl()}/api/v1/internal/assets/upload", $meta);

            if (! $response->successful()) {
                Log::warning('Media upload failed', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                    'purpose' => $meta['purpose'] ?? null,
                ]);

                return null;
            }

            return [
                'status' => $response->status(),
                'body' => $response->json() ?? [],
            ];
        } catch (ConnectionException|MediaServiceException $e) {
            Log::warning('Media service unreachable (upload)', ['message' => $e->getMessage()]);

            return null;
        }
    }

    /**
     * Hard-fail multipart upload (logos / bulk archive). Prefer upload() for soft-fail BFF paths.
     *
     * @param  array<string, mixed>  $meta
     * @return array{status:int,body:array<string,mixed>}
     */
    public function storeUpload(UploadedFile $file, array $meta = [], ?string $callerService = null): array
    {
        $headers = [];
        if ($callerService !== null && $callerService !== '') {
            $headers['X-OEMS-Caller-Service'] = $callerService;
        }

        try {
            $fields = [];
            foreach ($meta as $key => $value) {
                if ($value === null || $value === '') {
                    continue;
                }
                $fields[$key] = is_bool($value) ? ($value ? '1' : '0') : (string) $value;
            }

            $response = $this->request()
                ->withHeaders($headers)
                ->attach(
                    'file',
                    file_get_contents($file->getRealPath()),
                    $file->getClientOriginalName() ?: 'upload.bin',
                )
                ->post("{$this->baseUrl()}/api/v1/internal/assets/upload", $fields);

            return $this->jsonResult($response);
        } catch (ConnectionException $e) {
            Log::error('Media service unreachable', [
                'path' => '/api/v1/internal/assets/upload',
                'message' => $e->getMessage(),
            ]);
            throw new MediaServiceException('Media service is unavailable.');
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function presignUpload(?string $token, ?string $refreshToken, array $data): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->mediaPost('/api/v1/assets/presign-upload', $data, $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function confirmUpload(?string $token, ?string $refreshToken, string $assetUuid, array $data = []): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->mediaPost("/api/v1/assets/{$assetUuid}/confirm-upload", $data, $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function downloadUrl(?string $token, ?string $refreshToken, string $assetUuid): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->mediaGet("/api/v1/assets/{$assetUuid}/download-url", [], $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function show(?string $token, ?string $refreshToken, string $assetUuid): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->mediaGet("/api/v1/assets/{$assetUuid}", [], $accessToken)
        );
    }

    private function request(): PendingRequest
    {
        return Http::timeout((int) config('services.media.timeout', 15))
            ->acceptJson()
            ->withHeaders($this->internalHeaders());
    }

    /**
     * @param  array<string, mixed>  $query
     */
    private function mediaGet(string $path, array $query = [], ?string $token = null): Response
    {
        try {
            $client = $this->request();
            if ($token !== null && $token !== '') {
                $client = $client->withToken($token);
            }

            return $client->get("{$this->baseUrl()}{$path}", $query);
        } catch (ConnectionException $e) {
            Log::error('Media service unreachable', ['path' => $path, 'message' => $e->getMessage()]);
            throw new MediaServiceException('Media service is unavailable.');
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function mediaPost(string $path, array $data = [], ?string $token = null): Response
    {
        try {
            $client = $this->request();
            if ($token !== null && $token !== '') {
                $client = $client->withToken($token);
            }

            return $client->post("{$this->baseUrl()}{$path}", $data);
        } catch (ConnectionException $e) {
            Log::error('Media service unreachable', ['path' => $path, 'message' => $e->getMessage()]);
            throw new MediaServiceException('Media service is unavailable.');
        }
    }

    /**
     * @return array<string, string>
     */
    private function internalHeaders(): array
    {
        $key = (string) config('services.media.internal_service_key', '');

        if ($key === '') {
            throw new MediaServiceException('Media internal key is not configured.');
        }

        return ['X-OEMS-Internal-Key' => $key];
    }

    private function baseUrl(): string
    {
        if (filter_var(config('services.media.prefer_fallback', true), FILTER_VALIDATE_BOOLEAN)) {
            $fallback = rtrim((string) config('services.media.fallback_url', ''), '/');
            if ($fallback !== '') {
                return $fallback;
            }
        }

        $serviceName = (string) config('services.media.service_name', 'media-service');
        $baseUrl = $this->consul->resolveServiceBaseUrl($serviceName, 'media');

        if ($baseUrl === null || $baseUrl === '') {
            throw new MediaServiceException('Media service could not be discovered.');
        }

        return rtrim($baseUrl, '/');
    }

    /**
     * @return array{status:int,body:array<string,mixed>}
     */
    private function jsonResult(Response $response): array
    {
        if (! $response->successful() && ! in_array($response->status(), [400, 401, 403, 404, 409, 422, 429], true)) {
            Log::error('Media API error', ['status' => $response->status(), 'body' => $response->body()]);
            throw new MediaServiceException('Media service is unavailable.');
        }

        return [
            'status' => $response->status(),
            'body' => $response->json() ?? [],
        ];
    }

    /**
     * @param  callable(string):Response  $callback
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    private function jsonResultWithTokenRefresh(?string $token, ?string $refreshToken, callable $callback): array
    {
        if ($token === null || $token === '') {
            throw new MediaServiceException('Auth token missing.');
        }

        $response = $callback($token);
        $result = $this->jsonResult($response);

        if (($result['status'] ?? 0) !== 401 || $refreshToken === null || $refreshToken === '') {
            return $result;
        }

        $refresh = app(\App\Services\Auth\IdentityAuthClient::class)->refreshAccessToken($refreshToken);
        if (($refresh['status'] ?? 0) !== 200 || ! ($refresh['body']['success'] ?? false)) {
            return $result;
        }

        $newAccessToken = (string) ($refresh['body']['token'] ?? '');
        if ($newAccessToken === '') {
            return $result;
        }

        $retryResult = $this->jsonResult($callback($newAccessToken));
        $retryResult['refreshed_token'] = $newAccessToken;
        $retryResult['refreshed_refresh_token'] = (string) ($refresh['body']['refresh_token'] ?? '');

        return $retryResult;
    }
}
