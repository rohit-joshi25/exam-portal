<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\SuperAdmin\Concerns\CallsSuperAdminBff;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class SubSuperAdminController extends Controller
{
    use CallsSuperAdminBff;

    public function index(Request $request): View
    {
        try {
            $body = $this->bffGet($request, '/api/v1/sub-superadmins', array_filter([
                'page' => $request->query('page'),
                'per_page' => 10,
            ], fn ($v) => $v !== null && $v !== ''));

            $key = isset($body['sub_superadmins']) ? 'sub_superadmins' : 'data';

            return view('superadmin.sub-superadmins.index', [
                'subSuperAdmins' => $this->paginateFromBody($request, $body, $key),
            ]);
        } catch (RuntimeException $e) {
            $this->flashBffError($request, $e);

            return view('superadmin.sub-superadmins.index', [
                'subSuperAdmins' => $this->emptyPaginator($request, 10),
            ]);
        }
    }

    public function create(): View
    {
        $sections = $this->superAdminSidebarSections();
        $defaultPermissions = array_fill_keys(array_keys($sections), false);
        $defaultPermissions['dashboard'] = true;
        $defaultPermissions['live_monitoring'] = true;

        return view('superadmin.sub-superadmins.create', compact('sections', 'defaultPermissions'));
    }

    public function store(Request $request): RedirectResponse
    {
        try {
            $this->bffPost($request, '/api/v1/sub-superadmins', $request->except(['_token']));
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('superadmin.sub-superadmins.index')->with('success', 'Sub Super Admin created.');
    }

    public function edit(Request $request, int $subSuperAdmin): View|RedirectResponse
    {
        try {
            $body = $this->bffGet($request, '/api/v1/sub-superadmins/'.$subSuperAdmin);
            $row = $body['data'] ?? $body['sub_superadmin'] ?? $body;
            $sections = $this->superAdminSidebarSections();
            $permissions = is_array($row['permissions'] ?? null) ? $row['permissions'] : array_fill_keys(array_keys($sections), false);

            return view('superadmin.sub-superadmins.edit', [
                'subSuperAdmin' => web_object(is_array($row) ? $row : []),
                'sections' => $sections,
                'permissions' => $permissions,
            ]);
        } catch (RuntimeException $e) {
            return redirect()->route('superadmin.sub-superadmins.index')->with('error', $e->getMessage());
        }
    }

    public function update(Request $request, int $subSuperAdmin): RedirectResponse
    {
        try {
            $this->bffPut($request, '/api/v1/sub-superadmins/'.$subSuperAdmin, $request->except(['_token', '_method']));
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('superadmin.sub-superadmins.index')->with('success', 'Sub Super Admin updated.');
    }
}
