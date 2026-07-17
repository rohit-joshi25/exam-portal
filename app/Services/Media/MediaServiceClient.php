<?php

namespace App\Services\Media;

use App\Exceptions\MediaServiceException;
use App\Services\Auth\ConsulService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MediaServiceClient
{
    public function __construct(
        private readonly ConsulService $consul,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>}
     */
    public function storeFromDataUrl(array $data, ?string $callerService = null): array
    {
        $headers = $this->internalHeaders();
        if ($callerService !== null && $callerService !== '') {
            $headers['X-OEMS-Caller-Service'] = $callerService;
        }

        return $this->jsonResult(
            $this->mediaPost('/api/v1/internal/assets/from-data-url', $data, $headers),
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function presignUpload(
        ?string $token,
        ?string $refreshToken,
        array $data,
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->mediaPost('/api/v1/assets/presign-upload', $data, $this->internalHeaders(), $accessToken),
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function downloadUrl(
        ?string $token,
        ?string $refreshToken,
        string $assetUuid,
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->mediaGet("/api/v1/assets/{$assetUuid}/download-url", [], $this->internalHeaders(), $accessToken),
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, string>  $headers
     */
    private function mediaPost(string $path, array $data = [], array $headers = [], ?string $token = null): Response
    {
        try {
            $client = $this->request()->withHeaders($headers);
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
     * @param  array<string, mixed>  $query
     * @param  array<string, string>  $headers
     */
    private function mediaGet(string $path, array $query = [], array $headers = [], ?string $token = null): Response
    {
        try {
            $client = $this->request()->withHeaders($headers);
            if ($token !== null && $token !== '') {
                $client = $client->withToken($token);
            }

            return $client->get("{$this->baseUrl()}{$path}", $query);
        } catch (ConnectionException $e) {
            Log::error('Media service unreachable', ['path' => $path, 'message' => $e->getMessage()]);
            throw new MediaServiceException('Media service is unavailable.');
        }
    }

    private function request(): PendingRequest
    {
        return Http::timeout((int) config('services.media.timeout', 15))->acceptJson();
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
        if (! $response->successful() && ! in_array($response->status(), [400, 401, 403, 404, 422, 429], true)) {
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
