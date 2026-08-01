<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Services\BffClient;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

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
     * @return array<string, mixed>
     */
    protected function bffGet(Request $request, string $path, array $query = []): array
    {
        $result = $this->bff->get('student', $path, $this->token($request), $query);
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
        $result = $this->bff->post('student', $path, $this->token($request), $data);
        if (($result['status'] ?? 500) >= 400 || ! is_array($result['body'] ?? null)) {
            $message = is_array($result['body'] ?? null)
                ? ($result['body']['message'] ?? 'Student BFF request failed.')
                : 'Student BFF request failed.';
            throw new RuntimeException($message, (int) ($result['status'] ?? 502));
        }

        return $result['body'];
    }
}
