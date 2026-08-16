<?php

namespace App\Http\Controllers\Admin\Concerns;

use App\Services\BffClient;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use RuntimeException;

trait CallsAdminBff
{
    public function __construct(
        protected readonly BffClient $bffClient,
    ) {}

    protected function token(Request $request): string
    {
        return (string) $request->session()->get(
            'admin_auth_token',
            $request->attributes->get('bearer_token', '')
        );
    }

    /**
     * @param  array<string, mixed>  $query
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>|string}
     */
    protected function bff(Request $request, string $method, string $path, array $data = [], array $query = []): array
    {
        $token = $this->token($request);

        return match (strtolower($method)) {
            'get' => $this->bffClient->get('admin', $path, $token, $query),
            'post' => $this->bffClient->post('admin', $path, $token, $data),
            'put' => $this->bffClient->put('admin', $path, $token, $data),
            'delete' => $this->bffClient->delete('admin', $path, $token),
            default => throw new RuntimeException('Unsupported BFF method.'),
        };
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    protected function bffGet(Request $request, string $path, array $query = []): array
    {
        $result = $this->bff($request, 'get', $path, query: $query);

        return $this->unwrapBody($result, 'Admin BFF request failed.');
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function bffPost(Request $request, string $path, array $data = []): array
    {
        $result = $this->bff($request, 'post', $path, $data);

        return $this->unwrapBody($result, 'Admin BFF request failed.', allowRedirect: true);
    }

    /**
     * @param  array<string, mixed>  $fields
     * @param  array<string, \Illuminate\Http\UploadedFile>  $files
     * @return array<string, mixed>
     */
    protected function bffPostMultipart(Request $request, string $path, array $fields = [], array $files = []): array
    {
        $result = $this->bffClient->postMultipart('admin', $path, $this->token($request), $fields, $files);

        return $this->unwrapBody($result, 'Admin BFF request failed.', allowRedirect: true);
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array{status:int,body:array<string,mixed>|string,headers:array<string,list<string>>}
     */
    protected function bffDownload(Request $request, string $path, array $query = []): array
    {
        $result = $this->bffClient->getDownload('admin', $path, $this->token($request), $query);
        $status = (int) ($result['status'] ?? 500);
        if ($status >= 400) {
            $message = is_array($result['body'] ?? null)
                ? (string) ($result['body']['message'] ?? 'Admin BFF download failed.')
                : 'Admin BFF download failed.';
            throw new RuntimeException($message, $status);
        }

        return $result;
    }

    /**
     * @param  array<string, mixed>  $query
     */
    protected function bffDownloadResponse(
        Request $request,
        string $path,
        array $query = [],
        string $fallbackFilename = 'download.csv',
        string $fallbackContentType = 'text/csv',
    ): \Symfony\Component\HttpFoundation\Response {
        $result = $this->bffDownload($request, $path, $query);

        $headers = [];
        $upstream = $result['headers'] ?? [];
        foreach (['Content-Type', 'Content-Disposition'] as $header) {
            if (! empty($upstream[$header][0])) {
                $headers[$header] = $upstream[$header][0];
            }
        }
        if (! isset($headers['Content-Type'])) {
            $headers['Content-Type'] = $fallbackContentType;
        }
        if (! isset($headers['Content-Disposition'])) {
            $headers['Content-Disposition'] = 'attachment; filename="'.$fallbackFilename.'"';
        }

        return response((string) ($result['body'] ?? ''), (int) ($result['status'] ?? 200), $headers);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function bffPut(Request $request, string $path, array $data = []): array
    {
        $result = $this->bff($request, 'put', $path, $data);

        return $this->unwrapBody($result, 'Admin BFF request failed.', allowRedirect: true);
    }

    /**
     * @return array<string, mixed>
     */
    protected function bffDelete(Request $request, string $path): array
    {
        $result = $this->bff($request, 'delete', $path);

        return $this->unwrapBody($result, 'Admin BFF request failed.', allowRedirect: true);
    }

    /**
     * @param  array{status:int,body:array<string,mixed>|string}  $result
     * @return array<string, mixed>
     */
    protected function unwrapBody(array $result, string $fallback, bool $allowRedirect = false): array
    {
        $status = (int) ($result['status'] ?? 500);
        $ok = $allowRedirect ? $status < 400 : $status === 200;

        if (! $ok || ! is_array($result['body'] ?? null)) {
            throw new RuntimeException($this->bffErrorMessage($result, $fallback), $status >= 400 ? $status : 502);
        }

        $body = $result['body'];
        if (array_key_exists('success', $body) && $body['success'] === false) {
            throw new RuntimeException($this->bffErrorMessage($result, $fallback), $status >= 400 ? $status : 422);
        }

        return $body;
    }

    /**
     * @param  array{status?:int,body?:array<string,mixed>|string}  $result
     */
    protected function bffErrorMessage(array $result, string $fallback): string
    {
        $body = $result['body'] ?? null;
        if (! is_array($body)) {
            return $fallback;
        }

        $message = trim((string) ($body['message'] ?? $fallback));
        $errors = $body['errors'] ?? null;
        if (! is_array($errors) || $errors === []) {
            return $message !== '' ? $message : $fallback;
        }

        $parts = [];
        foreach ($errors as $fieldErrors) {
            if (is_array($fieldErrors)) {
                foreach ($fieldErrors as $error) {
                    if (is_string($error) && $error !== '') {
                        $parts[] = $error;
                    }
                }
            } elseif (is_string($fieldErrors) && $fieldErrors !== '') {
                $parts[] = $fieldErrors;
            }
        }

        if ($parts === []) {
            return $message !== '' ? $message : $fallback;
        }

        $detail = implode(' ', array_unique($parts));

        return $message !== '' && $message !== $fallback
            ? $message.' '.$detail
            : $detail;
    }

    /**
     * @param  array<string, mixed>  $body
     */
    protected function paginateFromBody(Request $request, array $body, string $pathKey = 'data'): LengthAwarePaginator
    {
        $rows = $body[$pathKey] ?? $body['data'] ?? [];
        if (! is_array($rows)) {
            $rows = [];
        }

        $meta = is_array($body['meta'] ?? null) ? $body['meta'] : [];
        $items = web_collect($rows);

        $total = (int) ($meta['total'] ?? $body['total'] ?? $items->count());
        $perPage = (int) ($meta['per_page'] ?? $body['per_page'] ?? max(1, $items->count() ?: 15));
        $page = (int) ($meta['current_page'] ?? $body['current_page'] ?? $request->integer('page') ?: 1);

        return new LengthAwarePaginator($items, $total, $perPage, $page, [
            'path' => $request->url(),
            'query' => $request->query(),
        ]);
    }

    protected function emptyPaginator(Request $request, int $perPage = 15): LengthAwarePaginator
    {
        return new LengthAwarePaginator([], 0, $perPage, 1, [
            'path' => $request->url(),
            'query' => $request->query(),
        ]);
    }

    protected function flashBffError(Request $request, RuntimeException $e): void
    {
        $request->session()->flash('error', $e->getMessage());
    }

    protected function comingSoon(string $feature, string $description = ''): \Illuminate\View\View
    {
        return view('admin.coming-soon', [
            'title' => $feature,
            'feature' => $feature,
            'description' => $description !== ''
                ? $description
                : $feature.' will be connected fully in a later pass.',
        ]);
    }
}
