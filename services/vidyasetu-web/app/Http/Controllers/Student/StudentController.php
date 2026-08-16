<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Services\BffClient;
use Illuminate\Http\Request;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;

abstract class StudentController extends Controller
{
    public function __construct(
        protected readonly BffClient $bff,
    ) {}

    protected function token(Request $request): string
    {
        return (string) $request->session()->get('student_auth_token', $request->attributes->get('bearer_token', ''));
    }

    /**
     * @return array{status:int,body:array<string,mixed>|string}
     */
    protected function bffCall(Request $request, string $method, string $path, array $data = [], array $query = []): array
    {
        try {
            return match (strtolower($method)) {
                'get' => $this->bff->get('student', $path, $this->token($request), $query),
                'post' => $this->bff->post('student', $path, $this->token($request), $data),
                'put' => $this->bff->put('student', $path, $this->token($request), $data),
                'delete' => $this->bff->delete('student', $path, $this->token($request)),
                default => throw new RuntimeException('Unsupported BFF method.'),
            };
        } catch (ServiceUnavailableHttpException $e) {
            throw new RuntimeException($e->getMessage(), 503, $e);
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function bffGet(Request $request, string $path, array $query = []): array
    {
        $result = $this->bffCall($request, 'get', $path, query: $query);
        if (($result['status'] ?? 500) !== 200 || ! is_array($result['body'] ?? null) || ! ($result['body']['success'] ?? true)) {
            $message = is_array($result['body'] ?? null)
                ? ($result['body']['message'] ?? 'Student BFF request failed.')
                : 'Student BFF request failed.';
            throw new RuntimeException($message, (int) ($result['status'] ?? 502));
        }

        return $result['body'];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function bffPost(Request $request, string $path, array $data = []): array
    {
        $result = $this->bffCall($request, 'post', $path, $data);
        if (($result['status'] ?? 500) >= 400 || ! is_array($result['body'] ?? null)) {
            $message = is_array($result['body'] ?? null)
                ? ($result['body']['message'] ?? 'Student BFF request failed.')
                : 'Student BFF request failed.';
            throw new RuntimeException($message, (int) ($result['status'] ?? 502));
        }

        return $result['body'];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>|string}
     */
    protected function bffJson(Request $request, string $method, string $path, array $data = [], array $query = []): array
    {
        return $this->bffCall($request, $method, $path, $data, $query);
    }
}
