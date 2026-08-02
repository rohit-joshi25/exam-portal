<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Exceptions\AdminServiceException;
use App\Exceptions\SchoolServiceException;
use App\Http\Controllers\Controller;
use App\Models\School;
use App\Models\SchoolSetting;
use App\Models\Setting;
use App\Services\Admin\AdminServiceClient;
use App\Services\School\SchoolServiceClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class RolePermissionController extends Controller
{
    public function __construct(
        private readonly SchoolServiceClient $schools,
        private readonly AdminServiceClient $admins,
    ) {}

    public function edit(Request $request)
    {
        $roles = Setting::defaultAdminSidebarPermissions();
        $sections = Setting::adminSidebarSections();
        $schools = School::orderBy('name')->get(['id', 'name']);
        $selectedSchoolId = $request->integer('school_id');

        if (! $selectedSchoolId && $schools->isNotEmpty()) {
            $selectedSchoolId = $schools->first()->id;
        }

        $permissions = SchoolSetting::getAdminSidebarPermissionsForSchool($selectedSchoolId);

        if ($this->admins->isEnabled() && $selectedSchoolId) {
            try {
                $result = $this->admins->superAdminGetRolesPermissions(
                    $request->session()->get('superadmin_auth_token'),
                    $request->session()->get('superadmin_refresh_token'),
                    (int) $selectedSchoolId,
                );
                $this->syncSuperAdminRefreshedTokens($request, $result);

                if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                    $permissions = $result['body']['permissions'] ?? $permissions;
                    if (! empty($result['body']['sections']) && is_array($result['body']['sections'])) {
                        // Prefer local section labels; API may return keys only.
                    }
                }
            } catch (AdminServiceException $e) {
                Log::warning('SuperAdmin roles-permissions get micro unavailable, using local settings', [
                    'message' => $e->getMessage(),
                ]);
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

        $permissions['school_admin']['dashboard'] = true;
        $permissions['school_admin']['logs'] = true;

        foreach ($defaults as $role => $defaultSections) {
            foreach (array_keys($defaultSections) as $section) {
                $permissions[$role][$section] = (bool) ($permissions[$role][$section] ?? false);
            }
        }

        if ($this->admins->isEnabled()) {
            try {
                $result = $this->admins->superAdminUpdateRolesPermissions(
                    $request->session()->get('superadmin_auth_token'),
                    $request->session()->get('superadmin_refresh_token'),
                    $request->integer('school_id'),
                    ['permissions' => $permissions],
                );
                $this->syncSuperAdminRefreshedTokens($request, $result);

                if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                    return back()
                        ->with('success', 'Role permissions updated successfully.')
                        ->withInput();
                }

                throw ValidationException::withMessages([
                    'school_id' => $result['body']['message'] ?? 'Unable to update role permissions.',
                ]);
            } catch (AdminServiceException $e) {
                Log::warning('SuperAdmin roles-permissions update micro unavailable, falling back to school-service', [
                    'message' => $e->getMessage(),
                ]);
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

        $this->syncSuperAdminRefreshedTokens($request, $result);

        if (($result['status'] ?? 500) !== 200 || ! ($result['body']['success'] ?? false)) {
            throw ValidationException::withMessages([
                'school_id' => $result['body']['message'] ?? 'Unable to update role permissions.',
            ]);
        }

        return back()
            ->with('success', 'Role permissions updated successfully.')
            ->withInput();
    }

    /**
     * @param  array{refreshed_token?:string,refreshed_refresh_token?:string}  $result
     */
    private function syncSuperAdminRefreshedTokens(Request $request, array $result): void
    {
        if (! empty($result['refreshed_token'])) {
            $request->session()->put('superadmin_auth_token', $result['refreshed_token']);
        }
        if (! empty($result['refreshed_refresh_token'])) {
            $request->session()->put('superadmin_refresh_token', $result['refreshed_refresh_token']);
        }
    }
}
