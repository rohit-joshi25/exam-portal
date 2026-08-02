<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\School;
use App\Models\SchoolSetting;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RolePermissionController extends Controller
{
    public function show(Request $request, int $schoolId): JsonResponse
    {
        School::query()->findOrFail($schoolId);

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
        School::query()->findOrFail($schoolId);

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
}
