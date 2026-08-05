<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\SuperAdmin\Concerns\CallsSuperAdminBff;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class AdminController extends Controller
{
    use CallsSuperAdminBff;

    public function index(Request $request): View
    {
        $schools = $this->schoolsOptions($request);

        try {
            $body = $this->bffGet($request, '/api/v1/admins', array_filter([
                'search' => $request->query('search'),
                'school_id' => $request->query('school_id'),
                'role' => $request->query('role'),
                'status' => $request->query('status'),
                'page' => $request->query('page'),
                'per_page' => 15,
            ], fn ($v) => $v !== null && $v !== ''));

            return view('superadmin.admin.index', [
                'admins' => $this->paginateFromBody($request, $body, isset($body['admins']) ? 'admins' : 'data'),
                'schools' => $schools,
            ]);
        } catch (RuntimeException $e) {
            $this->flashBffError($request, $e);

            return view('superadmin.admin.index', [
                'admins' => $this->emptyPaginator($request),
                'schools' => $schools,
            ]);
        }
    }

    public function create(Request $request): View
    {
        return view('superadmin.admin.create', [
            'schools' => $this->schoolsOptions($request),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        try {
            $this->bffPost($request, '/api/v1/admins', $request->except(['_token']));
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('superadmin.admins.index')->with('success', 'Admin created.');
    }

    public function edit(Request $request, int $admin): View|RedirectResponse
    {
        try {
            $body = $this->bffGet($request, '/api/v1/admins/'.$admin);
            $row = $body['data'] ?? $body['admin'] ?? $body;

            return view('superadmin.admin.edit', [
                'admin' => web_object(is_array($row) ? $row : []),
                'schools' => $this->schoolsOptions($request),
            ]);
        } catch (RuntimeException $e) {
            return redirect()->route('superadmin.admins.index')->with('error', $e->getMessage());
        }
    }

    public function update(Request $request, int $admin): RedirectResponse
    {
        try {
            $this->bffPut($request, '/api/v1/admins/'.$admin, $request->except(['_token', '_method']));
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('superadmin.admins.index')->with('success', 'Admin updated.');
    }
}
