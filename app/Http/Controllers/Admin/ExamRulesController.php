<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\SettingsServiceException;
use App\Http\Controllers\Concerns\InteractsWithSettingsService;
use App\Http\Controllers\Controller;
use App\Models\School;
use App\Services\ExamViolationLimitService;
use App\Services\Settings\SettingsServiceClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ExamRulesController extends Controller
{
    use InteractsWithSettingsService;

    public function __construct(
        private readonly SettingsServiceClient $settingsClient,
    ) {}

    public function edit(Request $request)
    {
        $admin = auth('admin')->user();
        $school = $admin->school;

        if (! $school && $admin->school_id) {
            $school = School::find($admin->school_id);
        }

        $rules = null;

        if ($school && $this->settingsClient->isEnabled()) {
            [$token, $refresh] = $this->settingsServiceTokens($request, 'admin');
            if ($token !== '') {
                try {
                    $result = $this->settingsClient->getSchoolExamRules($token, $refresh, (int) $school->id);
                    $this->syncSettingsServiceTokens($request, $result, 'admin');
                    if (($result['status'] ?? 0) === 200 && ($result['body']['success'] ?? false)) {
                        $rules = $result['body']['exam_rules'] ?? [];
                        if (! is_array($rules)) {
                            $rules = [];
                        }
                    }
                } catch (SettingsServiceException $e) {
                    Log::warning('Settings service unavailable for school exam rules', ['message' => $e->getMessage()]);
                }
            }
        }

        if ($rules === null) {
            $rules = $school->exam_rules ?? [];
            if (is_string($rules)) {
                $rules = json_decode($rules, true) ?? [];
            }
        }

        $platformDefault = app(ExamViolationLimitService::class)->platformDefault();

        return view('admin.settings.exam_rules', compact('school', 'rules', 'platformDefault'));
    }

    public function update(Request $request)
    {
        $admin = auth('admin')->user();
        $school = $admin->school;

        if (! $school && $admin->school_id) {
            $school = School::find($admin->school_id);
        }

        $validated = $request->validate([
            'passing_percentage' => 'required|integer|min:0|max:100',
            'default_duration' => 'required|integer|min:1',
            'result_release_mode' => 'required|in:immediate,manual',
            'max_violations' => 'nullable|integer|min:0|max:20',
            'shuffle_questions' => 'nullable|in:on,1,true',
            'disable_copy_paste' => 'nullable|in:on,1,true',
            'full_screen_mode' => 'nullable|in:on,1,true',
            'default_instructions' => 'nullable|string',
        ]);

        $rules = $school->exam_rules ?? [];
        if (is_string($rules)) {
            $rules = json_decode($rules, true) ?? [];
        }

        $rules['passing_percentage'] = $validated['passing_percentage'];
        $rules['default_duration'] = $validated['default_duration'];
        $rules['result_release_mode'] = $validated['result_release_mode'];
        $rules['default_instructions'] = $validated['default_instructions'] ?? null;
        $rules['shuffle_questions'] = $request->has('shuffle_questions');
        $rules['disable_copy_paste'] = $request->has('disable_copy_paste');
        $rules['full_screen_mode'] = $request->has('full_screen_mode');

        if ($request->filled('max_violations')) {
            $rules['max_violations'] = (int) $validated['max_violations'];
        } else {
            unset($rules['max_violations']);
        }

        $redirect = $this->trySettingsMutation(
            $request,
            'admin',
            fn (string $token, string $refresh) => $this->settingsClient->updateSchoolExamRules(
                $token,
                $refresh,
                (int) $school->id,
                $rules,
            ),
            [200],
            'Exam rules updated successfully.',
        );
        if ($redirect !== null) {
            return $redirect;
        }

        $school->exam_rules = $rules;
        $school->save();

        return back()->with('success', 'Exam rules updated successfully.');
    }
}
