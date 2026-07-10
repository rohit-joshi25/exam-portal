<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Exceptions\SchoolServiceException;
use App\Http\Controllers\Controller;
use App\Models\School;
use App\Models\SchoolSetting;
use App\Models\Setting;
use App\Services\School\SchoolServiceClient;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class RolePermissionController extends Controller
{
    public function __construct(
        private readonly SchoolServiceClient $schools,
    ) {}
    public function edit(Request $request)
    {
        $roles = Setting::defaultAdminSidebarPermissions();
        $sections = Setting::adminSidebarSections();
        $schools = School::orderBy('name')->get(['id', 'name']);
        $selectedSchoolId = $request->integer('school_id');

        if (!$selectedSchoolId && $schools->isNotEmpty()) {
            $selectedSchoolId = $schools->first()->id;
        }

        $permissions = SchoolSetting::getAdminSidebarPermissionsForSchool($selectedSchoolId);

        return view('superadmin.roles-permissions.index', compact(
            'roles',
            'sections',
            'permissions',
            'schools',
            'selectedSchoolId'
        ));
    }
    
    public function update(Request $request)
    {
        $request->validate([
            'school_id' => 'required|exists:schools,id',
        ]);

        $roles = array_keys(Setting::defaultAdminSidebarPermissions());
        $sections = array_keys(Setting::adminSidebarSections());
        $defaults = Setting::defaultAdminSidebarPermissions();

        $permissions = [];

        foreach ($roles as $role) {
            foreach ($sections as $section) {
                $permissions[$role][$section] = $request->boolean("permissions.$role.$section", false);
            }
        }

        $permissions[ 'school_admin']['dashboard'] = true;
        $permissions['school_admin']['logs'] = true;

        foreach ($defaults as $role => $defaultSections) {
            foreach (array_keys($defaultSections) as $section) {
                $permissions[$role][$section] = (bool) ($permissions[$role][$section] ?? false);
            }
        }

        try {
            $result = $this->schools->superAdminUpdateSchoolPermissions(
                $request->session()->get('superadmin_auth_token'),
                $request->session()->get('superadmin_refresh_token'),
                $request->integer('school_id'),
                ['permissions' => $permissions],
            );
        } catch (SchoolServiceException $e) {
            throw ValidationException::withMessages([
                'school_id' => 'School service is temporarily unavailable. Please try again later.',
            ]);
        }

        if (! empty($result['refreshed_token'])) {
            $request->session()->put('superadmin_auth_token', $result['refreshed_token']);
        }
        if (! empty($result['refreshed_refresh_token'])) {
            $request->session()->put('superadmin_refresh_token', $result['refreshed_refresh_token']);
        }

        if (($result['status'] ?? 500) !== 200 || ! ($result['body']['success'] ?? false)) {
            throw ValidationException::withMessages([
                'school_id' => $result['body']['message'] ?? 'Unable to update role permissions.',
            ]);
        }

        return back()
            ->with('success', 'Role permissions updated successfully.')
            ->withInput();
    }
}
