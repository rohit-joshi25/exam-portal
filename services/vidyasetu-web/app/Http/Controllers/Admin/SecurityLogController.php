<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\CallsAdminBff;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class SecurityLogController extends Controller
{
    use CallsAdminBff;

    public function index(Request $request): View
    {
        try {
            $body = $this->bffGet($request, '/api/v1/security-logs', array_filter([
                'search' => $request->query('search'),
                'page' => $request->query('page'),
                'per_page' => 20,
            ], fn ($v) => $v !== null && $v !== ''));

            return view('admin.security.logs', [
                'logs' => $this->paginateFromBody($request, [
                    'data' => $body['logs'] ?? $body['data'] ?? [],
                    'meta' => $body['meta'] ?? [],
                ]),
            ]);
        } catch (RuntimeException $e) {
            $this->flashBffError($request, $e);

            return view('admin.security.logs', [
                'logs' => $this->emptyPaginator($request, 20),
            ]);
        }
    }

    public function export(Request $request): RedirectResponse
    {
        return back()->with('error', 'Security log export is not wired as a download yet.');
    }

    public function studentIndex(Request $request): View
    {
        try {
            $body = $this->bffGet($request, '/api/v1/security-logs/students', array_filter([
                'search' => $request->query('search'),
                'page' => $request->query('page'),
                'per_page' => 20,
            ], fn ($v) => $v !== null && $v !== ''));

            return view('admin.security.student-logs', [
                'logs' => $this->paginateFromBody($request, [
                    'data' => $body['logs'] ?? $body['data'] ?? [],
                    'meta' => $body['meta'] ?? [],
                ]),
            ]);
        } catch (RuntimeException $e) {
            $this->flashBffError($request, $e);

            return view('admin.security.student-logs', [
                'logs' => $this->emptyPaginator($request, 20),
            ]);
        }
    }

    public function studentExport(Request $request): RedirectResponse
    {
        return back()->with('error', 'Student security log export is not wired as a download yet.');
    }
}
