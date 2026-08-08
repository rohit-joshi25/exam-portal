<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;

class BffClient
{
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
        $base = (string) config("web.bffs.{$portal}", '');
        if ($base === '') {
            throw new RuntimeException("BFF URL not configured for [{$portal}].");
        }

        $url = $base.'/'.ltrim($path, '/');
        $client = Http::timeout((int) config('web.bff_timeout', 15))->acceptJson();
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
    public function getDownload(string $portal, string $path, ?string $bearer = null, array $query = []): array
    {
        $base = (string) config("web.bffs.{$portal}", '');
        if ($base === '') {
            throw new RuntimeException("BFF URL not configured for [{$portal}].");
        }

        $url = $base.'/'.ltrim($path, '/');
        $client = Http::timeout((int) config('web.bff_timeout', 15));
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
        $base = (string) config("web.bffs.{$portal}", '');
        if ($base === '') {
            throw new RuntimeException("BFF URL not configured for [{$portal}].");
        }

        $url = $base.'/'.ltrim($path, '/');
        $client = Http::timeout((int) config('web.bff_timeout', 15))->acceptJson();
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
}
