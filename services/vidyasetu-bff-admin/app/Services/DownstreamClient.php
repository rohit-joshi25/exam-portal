<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Proxies calls to domain microservices. Adds internal key; forwards user JWT.
 * BFFs hold no domain database.
 */
class DownstreamClient
{
    /**
     * @param  array<string, mixed>  $query
     * @return array{status:int,body:array<string,mixed>|string,headers:array<string,list<string>>}
     */
    public function get(string $service, string $path, ?string $bearer = null, array $query = []): array
    {
        return $this->send('get', $service, $path, $bearer, query: $query);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>|string,headers:array<string,list<string>>}
     */
    public function post(string $service, string $path, ?string $bearer = null, array $data = []): array
    {
        return $this->send('post', $service, $path, $bearer, data: $data);
    }

    /**
     * Multipart POST (file uploads). Pass Laravel UploadedFile under $files keys.
     *
     * @param  array<string, mixed>  $fields
     * @param  array<string, \Illuminate\Http\UploadedFile>  $files
     * @return array{status:int,body:array<string,mixed>|string,headers:array<string,list<string>>}
     */
    public function postMultipart(string $service, string $path, ?string $bearer, array $fields = [], array $files = []): array
    {
        $base = (string) config("bff.services.{$service}", '');
        if ($base === '') {
            throw new RuntimeException("Unknown or unconfigured downstream service [{$service}].");
        }

        $key = (string) config('bff.internal_service_key', '');
        if ($key === '') {
            throw new RuntimeException('INTERNAL_SERVICE_KEY is required for downstream calls.');
        }

        $url = $base.'/'.ltrim($path, '/');
        $client = Http::connectTimeout(2)->timeout((int) config('bff.timeout', 15))
            ->acceptJson()
            ->withHeaders(['X-OEMS-Internal-Key' => $key]);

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
            throw new RuntimeException("Downstream [{$service}] unreachable: ".$e->getMessage(), 503, $e);
        }

        $json = $response->json();

        return [
            'status' => $response->status(),
            'body' => is_array($json) ? $json : (string) $response->body(),
            'headers' => $response->headers(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>|string,headers:array<string,list<string>>}
     */
    public function put(string $service, string $path, ?string $bearer = null, array $data = []): array
    {
        return $this->send('put', $service, $path, $bearer, data: $data);
    }

    /**
     * @return array{status:int,body:array<string,mixed>|string,headers:array<string,list<string>>}
     */
    public function delete(string $service, string $path, ?string $bearer = null): array
    {
        return $this->send('delete', $service, $path, $bearer);
    }

    /**
     * @param  array<string, mixed>  $query
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>|string,headers:array<string,list<string>>}
     */
    private function send(
        string $method,
        string $service,
        string $path,
        ?string $bearer = null,
        array $query = [],
        array $data = [],
    ): array {
        $base = (string) config("bff.services.{$service}", '');
        if ($base === '') {
            throw new RuntimeException("Unknown or unconfigured downstream service [{$service}].");
        }

        $key = (string) config('bff.internal_service_key', '');
        if ($key === '') {
            throw new RuntimeException('INTERNAL_SERVICE_KEY is required for downstream calls.');
        }

        $url = $base.'/'.ltrim($path, '/');
        $client = Http::connectTimeout(2)->timeout((int) config('bff.timeout', 15))
            ->acceptJson()
            ->asJson()
            ->withHeaders(['X-OEMS-Internal-Key' => $key]);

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
            throw new RuntimeException("Downstream [{$service}] unreachable: ".$e->getMessage(), 503, $e);
        }

        $json = $response->json();

        return [
            'status' => $response->status(),
            'body' => is_array($json) ? $json : (string) $response->body(),
            'headers' => $response->headers(),
        ];
    }
}
