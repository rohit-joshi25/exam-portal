<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\School;
use App\Models\SchoolSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SchoolSettingsController extends Controller
{
    public function showExamRules(Request $request, School $school): JsonResponse
    {
        $this->assertSchoolAccess($request, $school);

        return response()->json([
            'success' => true,
            'school_id' => $school->id,
            'exam_rules' => $school->exam_rules ?? [],
        ]);
    }

    public function updateExamRules(Request $request, School $school): JsonResponse
    {
        $this->assertSchoolAccess($request, $school);

        $rules = $request->validate([
            'passing_percentage' => 'nullable|integer|min:0|max:100',
            'default_duration' => 'nullable|integer|min:1',
            'result_release_mode' => 'nullable|in:immediate,manual',
            'shuffle_questions' => 'nullable|boolean',
            'disable_copy_paste' => 'nullable|boolean',
            'full_screen_mode' => 'nullable|boolean',
            'default_instructions' => 'nullable|string',
            'max_violations' => 'nullable|integer|min:0|max:20',
        ]);

        $school->exam_rules = array_merge($school->exam_rules ?? [], $rules);
        $school->save();

        return response()->json([
            'success' => true,
            'school_id' => $school->id,
            'exam_rules' => $school->exam_rules,
        ]);
    }

    public function showNotificationSettings(Request $request, School $school): JsonResponse
    {
        $this->assertSchoolAccess($request, $school);

        return response()->json([
            'success' => true,
            'school_id' => $school->id,
            'notification_settings' => $school->notification_settings ?? [],
        ]);
    }

    public function updateNotificationSettings(Request $request, School $school): JsonResponse
    {
        $this->assertSchoolAccess($request, $school);

        $validated = $request->validate([
            'settings' => 'required|array',
        ]);

        $school->notification_settings = $validated['settings'];
        $school->save();

        return response()->json([
            'success' => true,
            'school_id' => $school->id,
            'notification_settings' => $school->notification_settings,
        ]);
    }

    public function showKey(Request $request, School $school, string $key): JsonResponse
    {
        $this->assertSchoolAccess($request, $school);

        return response()->json([
            'success' => true,
            'school_id' => $school->id,
            'key' => $key,
            'value' => SchoolSetting::getValue($school->id, $key),
        ]);
    }

    public function updateKey(Request $request, School $school, string $key): JsonResponse
    {
        $this->assertSchoolAccess($request, $school);

        $validated = $request->validate([
            'value' => 'present',
        ]);

        SchoolSetting::putValue($school->id, $key, $validated['value']);

        return response()->json([
            'success' => true,
            'school_id' => $school->id,
            'key' => $key,
            'value' => $validated['value'],
        ]);
    }

    private function assertSchoolAccess(Request $request, School $school): void
    {
        $actor = (string) $request->attributes->get('auth_actor');
        if ($actor === 'superadmin') {
            return;
        }

        /** @var Admin|null $admin */
        $admin = $request->attributes->get('auth_user');
        abort_unless($admin instanceof Admin, 403);
        abort_unless((int) $admin->school_id === (int) $school->id, 403);
    }
}
