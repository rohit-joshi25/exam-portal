<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;
use Throwable;

class BffClient
{
    public function __construct(
        private readonly IdentityClient $identity,
    ) {}

    /**
     * @param  array<string, mixed>  $query
     * @return array{status:int,body:array<string,mixed>|string}
     */
    public function get(string $portal, string $path, ?string $bearer = null, array $query = []): array
    {
        return $this->send('get', $portal, $path, $bearer, query: $query);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>|string}
     */
    public function post(string $portal, string $path, ?string $bearer = null, array $data = []): array
    {
        return $this->send('post', $portal, $path, $bearer, data: $data);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>|string}
     */
    public function put(string $portal, string $path, ?string $bearer = null, array $data = []): array
    {
        return $this->send('put', $portal, $path, $bearer, data: $data);
    }

    /**
     * @return array{status:int,body:array<string,mixed>|string}
     */
    public function delete(string $portal, string $path, ?string $bearer = null): array
    {
        return $this->send('delete', $portal, $path, $bearer);
    }

    /**
     * Multipart POST (file uploads).
     *
     * @param  array<string, mixed>  $fields
     * @param  array<string, \Illuminate\Http\UploadedFile>  $files
     * @return array{status:int,body:array<string,mixed>|string,headers:array<string,list<string>>}
     */
    public function postMultipart(
        string $portal,
        string $path,
        ?string $bearer = null,
        array $fields = [],
        array $files = [],
    ): array {
        return $this->withTokenRefresh(
            $portal,
            $bearer,
            fn (?string $token) => $this->dispatchMultipart($portal, $path, $token, $fields, $files)
        );
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array{status:int,body:array<string,mixed>|string,headers:array<string,list<string>>}
     */
    public function getDownload(string $portal, string $path, ?string $bearer = null, array $query = []): array
    {
        return $this->withTokenRefresh(
            $portal,
            $bearer,
            fn (?string $token) => $this->dispatchDownload($portal, $path, $token, $query)
        );
    }

    /**
     * @param  array<string, mixed>  $query
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>|string}
     */
    private function send(
        string $method,
        string $portal,
        string $path,
        ?string $bearer = null,
        array $query = [],
        array $data = [],
    ): array {
        return $this->withTokenRefresh(
            $portal,
            $bearer,
            fn (?string $token) => $this->dispatch($method, $portal, $path, $token, $query, $data)
        );
    }

    /**
     * @param  callable(?string):array{status:int,body:array<string,mixed>|string,headers?:array<string,list<string>>}  $call
     * @return array{status:int,body:array<string,mixed>|string,headers?:array<string,list<string>>}
     */
    private function withTokenRefresh(string $portal, ?string $bearer, callable $call): array
    {
        $result = $call($bearer);
        if ((int) ($result['status'] ?? 0) !== 401) {
            return $result;
        }

        $refreshed = $this->refreshAccessToken($portal);
        if ($refreshed === null || $refreshed === $bearer) {
            return $result;
        }

        return $call($refreshed);
    }

    private function refreshAccessToken(string $portal): ?string
    {
        if (! in_array($portal, ['student', 'admin', 'superadmin'], true)) {
            return null;
        }

        try {
            $refreshToken = (string) session($portal.'_refresh_token', '');
        } catch (Throwable) {
            return null;
        }

        if ($refreshToken === '') {
            return null;
        }

        try {
            $result = $this->identity->post('/api/v1/token/refresh', [
                'refresh_token' => $refreshToken,
            ]);
        } catch (Throwable) {
            return null;
        }

        $body = is_array($result['body'] ?? null) ? $result['body'] : [];
        if ((int) ($result['status'] ?? 0) !== 200 || ! ($body['success'] ?? false)) {
            return null;
        }

        $token = (string) ($body['token'] ?? '');
        if ($token === '') {
            return null;
        }

        session([
            $portal.'_auth_token' => $token,
            $portal.'_refresh_token' => (string) ($body['refresh_token'] ?? $refreshToken),
        ]);

        return $token;
    }

    /**
     * @param  array<string, mixed>  $query
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>|string}
     */
    private function dispatch(
        string $method,
        string $portal,
        string $path,
        ?string $bearer,
        array $query,
        array $data,
    ): array {
        $base = (string) config("web.bffs.{$portal}", '');
        if ($base === '') {
            throw new RuntimeException("BFF URL not configured for [{$portal}].");
        }

        $url = $base.'/'.ltrim($path, '/');
        $client = Http::connectTimeout(3)->timeout((int) config('web.bff_timeout', 30))->acceptJson()->asJson();
        if ($bearer) {
            $client = $client->withToken($bearer);
        }

        try {
            /** @var Response $response */
            $response = match (strtolower($method)) {
                'get' => $client->get($url, $query),
                'post' => $client->post($url, $data),
                'put' => $client->put($url, $data),
                'delete' => $client->delete($url),
                default => throw new RuntimeException("Unsupported method [{$method}]."),
            };
        } catch (ConnectionException $e) {
            throw new ServiceUnavailableHttpException(
                null,
                "BFF [{$portal}] unreachable. Please try again shortly.",
                $e
            );
        }

        $json = $response->json();

        return [
            'status' => $response->status(),
            'body' => is_array($json) ? $json : (string) $response->body(),
        ];
    }

    /**
     * @param  array<string, mixed>  $fields
     * @param  array<string, \Illuminate\Http\UploadedFile>  $files
     * @return array{status:int,body:array<string,mixed>|string,headers:array<string,list<string>>}
     */
    private function dispatchMultipart(
        string $portal,
        string $path,
        ?string $bearer,
        array $fields,
        array $files,
    ): array {
        $base = (string) config("web.bffs.{$portal}", '');
        if ($base === '') {
            throw new RuntimeException("BFF URL not configured for [{$portal}].");
        }

        $url = $base.'/'.ltrim($path, '/');
        $client = Http::connectTimeout(3)->timeout((int) config('web.bff_timeout', 30))->acceptJson();
        if ($bearer) {
            $client = $client->withToken($bearer);
        }

        foreach ($files as $name => $file) {
            if (! $file instanceof \Illuminate\Http\UploadedFile) {
                continue;
            }
            $client = $client->attach(
                $name,
                fopen($file->getRealPath(), 'r'),
                $file->getClientOriginalName()
            );
        }

        try {
            /** @var Response $response */
            $response = $client->post($url, $fields);
        } catch (ConnectionException $e) {
            throw new ServiceUnavailableHttpException(
                null,
                "BFF [{$portal}] unreachable. Please try again shortly.",
                $e
            );
        }

        $json = $response->json();

        return [
            'status' => $response->status(),
            'body' => is_array($json) ? $json : (string) $response->body(),
            'headers' => $response->headers(),
        ];
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array{status:int,body:array<string,mixed>|string,headers:array<string,list<string>>}
     */
    private function dispatchDownload(
        string $portal,
        string $path,
        ?string $bearer,
        array $query,
    ): array {
        $base = (string) config("web.bffs.{$portal}", '');
        if ($base === '') {
            throw new RuntimeException("BFF URL not configured for [{$portal}].");
        }

        $url = $base.'/'.ltrim($path, '/');
        $client = Http::connectTimeout(3)->timeout((int) config('web.bff_timeout', 30));
        if ($bearer) {
            $client = $client->withToken($bearer);
        }

        try {
            /** @var Response $response */
            $response = $client->get($url, $query);
        } catch (ConnectionException $e) {
            throw new ServiceUnavailableHttpException(
                null,
                "BFF [{$portal}] unreachable. Please try again shortly.",
                $e
            );
        }

        $json = $response->json();

        return [
            'status' => $response->status(),
            'body' => is_array($json) ? $json : (string) $response->body(),
            'headers' => $response->headers(),
        ];
    }
}
