<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SchoolSetting;
use App\Models\Setting;
use App\Services\SchoolClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Role × section permission matrix for school admins.
 *
 * Transitional: matrix is still stored in `school_settings` (same key school-service uses).
 * Settings-service owns global platform settings; coordinate before moving this matrix there.
 * BFF still needs this API — do not remove. School existence/active is validated via SchoolClient.
 */
class RolePermissionController extends Controller
{
    public function __construct(private readonly SchoolClient $schools) {}

    public function show(Request $request, int $schoolId): JsonResponse
    {
        $this->assertSchoolActive($schoolId);

        $defaults = Setting::defaultAdminSidebarPermissions();
        $saved = SchoolSetting::query()
            ->where('school_id', $schoolId)
            ->where('key', SchoolSetting::ADMIN_SIDEBAR_PERMISSIONS_KEY)
            ->value('value');

        if (! is_array($saved)) {
            $saved = [];
        }

        foreach ($defaults as $role => $sections) {
            $saved[$role] = array_merge($sections, $saved[$role] ?? []);
        }

        return response()->json([
            'success' => true,
            'school_id' => $schoolId,
            'permissions' => $saved,
            'sections' => Setting::adminSidebarSections(),
            'roles' => array_keys($defaults),
        ]);
    }

    public function update(Request $request, int $schoolId): JsonResponse
    {
        $this->assertSchoolActive($schoolId);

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

        SchoolSetting::query()->updateOrCreate(
            [
                'school_id' => $schoolId,
                'key' => SchoolSetting::ADMIN_SIDEBAR_PERMISSIONS_KEY,
            ],
            ['value' => $permissions],
        );

        return response()->json([
            'success' => true,
            'message' => 'Role permissions updated successfully.',
            'permissions' => $permissions,
        ]);
    }

    private function assertSchoolActive(int $schoolId): void
    {
        if (! $this->schools->isActive($schoolId)) {
            abort(422, 'School inactive or unavailable');
        }
    }
}
