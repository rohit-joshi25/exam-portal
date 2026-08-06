<?php

namespace App\Http\Controllers\SuperAdmin\Concerns;

use App\Services\BffClient;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use RuntimeException;

trait CallsSuperAdminBff
{
    public function __construct(
        protected readonly BffClient $bffClient,
    ) {}

    protected function token(Request $request): string
    {
        return (string) $request->session()->get(
            'superadmin_auth_token',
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
            'get' => $this->bffClient->get('superadmin', $path, $token, $query),
            'post' => $this->bffClient->post('superadmin', $path, $token, $data),
            'put' => $this->bffClient->put('superadmin', $path, $token, $data),
            'delete' => $this->bffClient->delete('superadmin', $path, $token),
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

        return $this->unwrapBody($result, 'SuperAdmin BFF request failed.');
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function bffPost(Request $request, string $path, array $data = []): array
    {
        $result = $this->bff($request, 'post', $path, $data);

        return $this->unwrapBody($result, 'SuperAdmin BFF request failed.', allowRedirect: true);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function bffPut(Request $request, string $path, array $data = []): array
    {
        $result = $this->bff($request, 'put', $path, $data);

        return $this->unwrapBody($result, 'SuperAdmin BFF request failed.', allowRedirect: true);
    }

    /**
     * @return array<string, mixed>
     */
    protected function bffDelete(Request $request, string $path): array
    {
        $result = $this->bff($request, 'delete', $path);

        return $this->unwrapBody($result, 'SuperAdmin BFF request failed.', allowRedirect: true);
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
            $message = is_array($result['body'] ?? null)
                ? (string) ($result['body']['message'] ?? $fallback)
                : $fallback;
            throw new RuntimeException($message, $status >= 400 ? $status : 502);
        }

        $body = $result['body'];
        if (array_key_exists('success', $body) && $body['success'] === false) {
            throw new RuntimeException((string) ($body['message'] ?? $fallback), $status >= 400 ? $status : 422);
        }

        return $body;
    }

    /**
     * Hydrate a LengthAwarePaginator from BFF `data`+`meta` or Laravel-style keys.
     *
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

    /**
     * @return Collection<int, object>
     */
    protected function schoolsOptions(Request $request): Collection
    {
        try {
            $body = $this->bffGet($request, '/api/v1/schools', ['per_page' => 200]);
            $rows = $body['data'] ?? $body['schools'] ?? [];

            return web_collect(is_array($rows) ? $rows : []);
        } catch (RuntimeException) {
            return collect();
        }
    }

    protected function flashBffError(Request $request, RuntimeException $e): void
    {
        $request->session()->flash('error', $e->getMessage());
    }

    /**
     * @return array<string, string>
     */
    protected function superAdminSidebarSections(): array
    {
        return [
            'dashboard' => 'Dashboard',
            'schools' => 'School Management',
            'admins' => 'Admin & Staff',
            'sub_superadmins' => 'Sub Super Admins',
            'roles_permissions' => 'Roles & Permissions',
            'students' => 'Student Control',
            'exams' => 'Exam Control',
            'live_monitoring' => 'Live Monitoring',
            'reports' => 'Reports & Analytics',
            'logs' => 'Logs & Security',
            'settings' => 'System Configuration',
        ];
    }

    /**
     * @return array<string, array<string, bool>>
     */
    protected function defaultAdminSidebarPermissions(): array
    {
        $sections = [
            'dashboard', 'admissions', 'users', 'question_bank', 'exams', 'live_exams',
            'practice_demo', 'elearning', 'evaluation', 'reports', 'settings', 'logs',
        ];

        $allTrue = array_fill_keys($sections, true);
        $staff = array_fill_keys($sections, false);
        $staff['dashboard'] = true;
        $staff['exams'] = true;
        $staff['live_exams'] = true;

        return [
            'school_admin' => $allTrue,
            'sub_admin' => $allTrue,
            'invigilator' => array_merge($staff, ['evaluation' => true]),
            'staff' => $staff,
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function adminSidebarSections(): array
    {
        return [
            'dashboard' => 'Dashboard',
            'admissions' => 'Admissions',
            'users' => 'Users',
            'question_bank' => 'Question Bank',
            'exams' => 'Exams',
            'live_exams' => 'Live Exams',
            'practice_demo' => 'Practice / Demo',
            'elearning' => 'E-Learning',
            'evaluation' => 'Evaluation & Results',
            'reports' => 'Reports',
            'settings' => 'Settings',
            'logs' => 'Logs',
        ];
    }
}
