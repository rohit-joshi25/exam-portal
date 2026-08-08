<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\CallsAdminBff;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class SettingsController extends Controller
{
    use CallsAdminBff;

    public function school(Request $request): View
    {
        try {
            $body = $this->bffGet($request, '/api/v1/school');
            $school = is_array($body['school'] ?? null) ? $body['school'] : ($body['data'] ?? $body);
        } catch (RuntimeException $e) {
            $this->flashBffError($request, $e);
            $raw = $request->session()->get('admin_user', []);
            $school = is_array($raw['school'] ?? null) ? $raw['school'] : [
                'name' => $raw['school_name'] ?? '',
                'id' => $raw['school_id'] ?? null,
            ];
        }

        return view('admin.settings.school', [
            'school' => web_object(is_array($school) ? $school : []),
        ]);
    }

    public function updateSchool(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string'],
            'city' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'pincode' => ['nullable', 'string', 'max:20'],
            'contact_number' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'logo' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,svg', 'max:2048'],
        ]);

        unset($data['logo']);

        if ($request->hasFile('logo')) {
            try {
                $upload = $this->bffPostMultipart(
                    $request,
                    '/api/v1/school/logo',
                    [],
                    ['logo' => $request->file('logo')]
                );
                $logoPath = (string) ($upload['storage_key'] ?? $upload['asset']['storage_key'] ?? '');
                if ($logoPath === '') {
                    return back()->withInput()->with('error', 'Logo upload succeeded but no storage key was returned.');
                }
                $data['logo'] = $logoPath;
            } catch (RuntimeException $e) {
                return back()->withInput()->with('error', $e->getMessage());
            }
        }

        try {
            $this->bffPut($request, '/api/v1/school', $data);
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with('success', 'School profile updated successfully.');
    }

    public function examRules(Request $request): View
    {
        try {
            $body = $this->bffGet($request, '/api/v1/settings/exam-rules');
            $rules = is_array($body['exam_rules'] ?? null) ? $body['exam_rules'] : [];
        } catch (RuntimeException $e) {
            $this->flashBffError($request, $e);
            $rules = [];
        }

        return view('admin.settings.exam_rules', [
            'rules' => $rules,
            'platformDefault' => (int) ($rules['max_violations'] ?? 3),
        ]);
    }

    public function updateExamRules(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'passing_percentage' => ['required', 'integer', 'min:0', 'max:100'],
            'default_duration' => ['required', 'integer', 'min:1'],
            'result_release_mode' => ['required', 'in:immediate,manual'],
            'max_violations' => ['nullable', 'integer', 'min:0', 'max:20'],
            'default_instructions' => ['nullable', 'string'],
        ]);

        $rules = [
            'passing_percentage' => (int) $validated['passing_percentage'],
            'default_duration' => (int) $validated['default_duration'],
            'result_release_mode' => $validated['result_release_mode'],
            'default_instructions' => $validated['default_instructions'] ?? null,
            'shuffle_questions' => $request->boolean('shuffle_questions'),
            'disable_copy_paste' => $request->boolean('disable_copy_paste'),
            'full_screen_mode' => $request->boolean('full_screen_mode'),
        ];

        if ($request->filled('max_violations')) {
            $rules['max_violations'] = (int) $validated['max_violations'];
        }

        try {
            $this->bffPut($request, '/api/v1/settings/exam-rules', $rules);
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Exam rules updated successfully.');
    }

    public function notifications(Request $request): View
    {
        try {
            $body = $this->bffGet($request, '/api/v1/settings/notifications');
            $settings = is_array($body['notification_settings'] ?? null) ? $body['notification_settings'] : [];
        } catch (RuntimeException $e) {
            $this->flashBffError($request, $e);
            $settings = [];
        }

        return view('admin.settings.notifications', [
            'settings' => $settings,
        ]);
    }

    public function updateNotifications(Request $request): RedirectResponse
    {
        $settings = [
            'email_alerts' => $request->boolean('email_alerts'),
            'sms_alerts' => $request->boolean('sms_alerts'),
            'exam_published' => $request->boolean('exam_published'),
            'result_released' => $request->boolean('result_released'),
            'student_login_alert' => $request->boolean('student_login_alert'),
        ];

        try {
            $this->bffPut($request, '/api/v1/settings/notifications', ['settings' => $settings]);
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Notification settings updated successfully.');
    }
}
