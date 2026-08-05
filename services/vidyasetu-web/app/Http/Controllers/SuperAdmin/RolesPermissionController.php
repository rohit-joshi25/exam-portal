<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\SuperAdmin\Concerns\CallsSuperAdminBff;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class RolesPermissionController extends Controller
{
    use CallsSuperAdminBff;

    public function edit(Request $request): View
    {
        $roles = $this->defaultAdminSidebarPermissions();
        $sections = $this->adminSidebarSections();
        $schools = $this->schoolsOptions($request);
        $selectedSchoolId = $request->integer('school_id');

        if (! $selectedSchoolId && $schools->isNotEmpty()) {
            $selectedSchoolId = (int) ($schools->first()->id ?? 0);
        }

        $permissions = $roles;

        if ($selectedSchoolId > 0) {
            try {
                $body = $this->bffGet($request, '/api/v1/schools/'.$selectedSchoolId.'/roles-permissions');
                $loaded = $body['permissions'] ?? $body['data'] ?? null;
                if (is_array($loaded)) {
                    foreach ($roles as $role => $defaults) {
                        $permissions[$role] = array_merge($defaults, is_array($loaded[$role] ?? null) ? $loaded[$role] : []);
                    }
                }
            } catch (RuntimeException $e) {
                $this->flashBffError($request, $e);
            }
        }

        return view('superadmin.roles-permissions.index', compact(
            'roles',
            'sections',
            'permissions',
            'schools',
            'selectedSchoolId'
        ));
    }

    public function update(Request $request): RedirectResponse
    {
        $schoolId = $request->integer('school_id');
        if ($schoolId <= 0) {
            return back()->with('error', 'Select a school before saving permissions.');
        }

        try {
            $this->bffPut(
                $request,
                '/api/v1/schools/'.$schoolId.'/roles-permissions',
                $request->except(['_token', '_method'])
            );
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('superadmin.roles-permissions.index', ['school_id' => $schoolId])
            ->with('success', 'Roles & permissions saved.');
    }
}
