<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\DownstreamClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

class ProxyController extends Controller
{
    public function __construct(
        protected readonly DownstreamClient $downstream,
    ) {}

    protected function bearer(Request $request): string
    {
        return (string) $request->attributes->get('bearer_token', '');
    }

    protected function schoolId(Request $request): ?int
    {
        $id = $request->attributes->get('auth_school_id');

        return $id !== null ? (int) $id : null;
    }

    /**
     * @param  array<string, mixed>  $query
     */
    protected function proxyGet(Request $request, string $service, string $path, array $query = []): Response
    {
        return $this->toResponse($this->safeCall(
            fn () => $this->downstream->get($service, $path, $this->bearer($request), $query)
        ));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function proxyPost(Request $request, string $service, string $path, array $data = []): Response
    {
        return $this->toResponse($this->safeCall(
            fn () => $this->downstream->post($service, $path, $this->bearer($request), $data)
        ));
    }

    /**
     * @param  array<string, mixed>  $fields
     * @param  array<string, \Illuminate\Http\UploadedFile>  $files
     */
    protected function proxyPostMultipart(Request $request, string $service, string $path, array $fields = [], array $files = []): Response
    {
        return $this->toResponse($this->safeCall(
            fn () => $this->downstream->postMultipart($service, $path, $this->bearer($request), $fields, $files)
        ));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function proxyPut(Request $request, string $service, string $path, array $data = []): Response
    {
        return $this->toResponse($this->safeCall(
            fn () => $this->downstream->put($service, $path, $this->bearer($request), $data)
        ));
    }

    protected function proxyDelete(Request $request, string $service, string $path): Response
    {
        return $this->toResponse($this->safeCall(
            fn () => $this->downstream->delete($service, $path, $this->bearer($request))
        ));
    }

    /**
     * @return array{status:int,body:array<string,mixed>|string,headers:array<string,list<string>>}
     */
    protected function safeCall(callable $call): array
    {
        try {
            return $call();
        } catch (RuntimeException $e) {
            $status = $e->getCode() >= 400 && $e->getCode() < 600 ? (int) $e->getCode() : 503;

            return [
                'status' => $status,
                'body' => ['success' => false, 'message' => $e->getMessage()],
                'headers' => [],
            ];
        }
    }

    /**
     * @param  array{status:int,body:array<string,mixed>|string,headers?:array<string,list<string>>}  $result
     */
    protected function toResponse(array $result): Response
    {
        $body = $result['body'];
        if (is_array($body)) {
            return response()->json($body, $result['status']);
        }

        $headers = [];
        $upstream = $result['headers'] ?? [];
        foreach (['Content-Type', 'Content-Disposition'] as $header) {
            if (! empty($upstream[$header][0])) {
                $headers[$header] = $upstream[$header][0];
            }
        }
        if (! isset($headers['Content-Type'])) {
            $headers['Content-Type'] = 'application/octet-stream';
        }

        return response($body, $result['status'], $headers);
    }

    protected function jsonAggregate(array $parts, int $status = 200): JsonResponse
    {
        return response()->json(array_merge(['success' => true], $parts), $status);
    }
}
