<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function school(Request $request): View
    {
        $raw = $request->session()->get('admin_user', []);
        $school = is_array($raw['school'] ?? null) ? $raw['school'] : [
            'name' => $raw['school_name'] ?? '',
            'id' => $raw['school_id'] ?? null,
        ];

        return view('admin.settings.school', [
            'school' => web_object($school),
        ]);
    }

    public function updateSchool(Request $request): RedirectResponse
    {
        return back()->with('error', 'School settings update is not wired via Admin BFF yet.');
    }

    public function examRules(Request $request): View
    {
        return view('admin.settings.exam_rules', [
            'rules' => web_object([]),
        ]);
    }

    public function updateExamRules(Request $request): RedirectResponse
    {
        return back()->with('error', 'Exam rules update is not wired via Admin BFF yet.');
    }

    public function notifications(Request $request): View
    {
        return view('admin.settings.notifications', [
            'settings' => web_object([]),
        ]);
    }

    public function updateNotifications(Request $request): RedirectResponse
    {
        return back()->with('error', 'Notification settings update is not wired via Admin BFF yet.');
    }
}
