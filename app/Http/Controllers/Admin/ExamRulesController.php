<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\School;
use App\Services\ExamViolationLimitService;

class ExamRulesController extends Controller
{
    public function edit()
    {
        $admin = auth('admin')->user();
        $school = $admin->school;
        
        if (!$school && $admin->school_id) {
             $school = School::find($admin->school_id);
        }

        $rules = $school->exam_rules ?? [];
        
        if (is_string($rules)) {
            $rules = json_decode($rules, true) ?? [];
        }

        $platformDefault = app(ExamViolationLimitService::class)->platformDefault();

        return view('admin.settings.exam_rules', compact('school', 'rules', 'platformDefault'));
    }

    public function update(Request $request)
    {
        $admin = auth('admin')->user();
        $school = $admin->school;

        if (!$school && $admin->school_id) {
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

        $school->exam_rules = $rules;
        $school->save();

        return back()->with('success', 'Exam rules updated successfully.');
    }
}
