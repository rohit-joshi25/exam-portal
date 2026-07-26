<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Exceptions\SettingsServiceException;
use App\Http\Controllers\Concerns\InteractsWithSettingsService;
use App\Http\Controllers\Controller;
use App\Models\School;
use App\Models\Setting;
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
        $rules = null;

        if ($this->settingsClient->isEnabled()) {
            [$token, $refresh] = $this->settingsServiceTokens($request, 'superadmin');
            if ($token !== '') {
                try {
                    $result = $this->settingsClient->getDefaultExamRules($token, $refresh);
                    $this->syncSettingsServiceTokens($request, $result, 'superadmin');
                    if (($result['status'] ?? 0) === 200 && ($result['body']['success'] ?? false)) {
                        $rules = $result['body']['rules'] ?? [];
                        if (! is_array($rules)) {
                            $rules = [];
                        }
                    }
                } catch (SettingsServiceException $e) {
                    Log::warning('Settings service unavailable for default exam rules', ['message' => $e->getMessage()]);
                }
            }
        }

        if ($rules === null) {
            $rules = Setting::where('key', 'default_exam_rules')->value('value') ?? [];
            if (is_string($rules)) {
                $rules = json_decode($rules, true) ?? [];
            }
        }

        $stats = [
            'total_schools' => School::count(),
            'schools_with_custom_rules' => School::whereNotNull('exam_rules')->count(),
            'schools_using_defaults' => School::whereNull('exam_rules')->count(),
        ];

        return view('superadmin.settings.exam-rules', compact('rules', 'stats'));
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'passing_percentage' => 'required|integer|min:0|max:100',
            'default_duration' => 'required|integer|min:1|max:1440',
            'result_release_mode' => 'required|in:immediate,manual',
            'shuffle_questions' => 'nullable|in:on,1,true',
            'disable_copy_paste' => 'nullable|in:on,1,true',
            'full_screen_mode' => 'nullable|in:on,1,true',
            'default_instructions' => 'nullable|string',
        ]);

        $rules = [
            'passing_percentage' => (int) $validated['passing_percentage'],
            'default_duration' => (int) $validated['default_duration'],
            'result_release_mode' => $validated['result_release_mode'],
            'shuffle_questions' => $request->boolean('shuffle_questions'),
            'disable_copy_paste' => $request->boolean('disable_copy_paste'),
            'full_screen_mode' => $request->boolean('full_screen_mode'),
            'default_instructions' => $validated['default_instructions'] ?? null,
        ];

        $redirect = $this->trySettingsMutation(
            $request,
            'superadmin',
            fn (string $token, string $refresh) => $this->settingsClient->updateDefaultExamRules($token, $refresh, $rules),
            [200],
            'Exam rules engine updated successfully.',
        );
        if ($redirect !== null) {
            return $redirect;
        }

        Setting::updateOrCreate(
            ['key' => 'default_exam_rules'],
            ['value' => $rules]
        );

        return back()->with('success', 'Exam rules engine updated successfully.');
    }
}
