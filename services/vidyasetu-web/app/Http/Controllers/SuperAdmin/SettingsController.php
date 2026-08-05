<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\SuperAdmin\Concerns\CallsSuperAdminBff;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class SettingsController extends Controller
{
    use CallsSuperAdminBff;

    public function system(Request $request): View
    {
        try {
            $body = $this->bffGet($request, '/api/v1/settings');
            $settings = is_array($body['settings'] ?? null) ? $body['settings'] : (is_array($body['data'] ?? null) ? $body['data'] : $body);
            if (! is_array($settings)) {
                $settings = [];
            }
            $settings['default_exam_rules'] = $settings['default_exam_rules'] ?? [];
        } catch (RuntimeException $e) {
            $this->flashBffError($request, $e);
            $settings = ['default_exam_rules' => []];
        }

        return view('superadmin.settings.system', compact('settings'));
    }

    public function updateSystem(Request $request): RedirectResponse
    {
        try {
            $this->bffPut($request, '/api/v1/settings/system', $request->except(['_token', '_method']));
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with('success', 'System settings saved.');
    }

    public function testMail(Request $request): RedirectResponse
    {
        return back()->with('error', 'Test mail is not available via BFF yet.');
    }

    public function examRules(Request $request): View
    {
        try {
            $body = $this->bffGet($request, '/api/v1/settings/default-exam-rules');
            $rules = is_array($body['rules'] ?? null) ? $body['rules'] : (is_array($body['data'] ?? null) ? $body['data'] : []);
            $stats = is_array($body['stats'] ?? null) ? $body['stats'] : [
                'total_schools' => 0,
                'schools_using_defaults' => 0,
                'schools_with_custom_rules' => 0,
            ];
        } catch (RuntimeException $e) {
            $this->flashBffError($request, $e);
            $rules = [];
            $stats = [
                'total_schools' => 0,
                'schools_using_defaults' => 0,
                'schools_with_custom_rules' => 0,
            ];
        }

        return view('superadmin.settings.exam-rules', compact('rules', 'stats'));
    }

    public function updateExamRules(Request $request): RedirectResponse
    {
        try {
            $this->bffPut($request, '/api/v1/settings/default-exam-rules', $request->except(['_token', '_method']));
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Exam rules saved.');
    }

    public function proctoring(Request $request): View
    {
        return $this->bucketView($request, 'proctoring', 'superadmin.settings.proctoring-settings');
    }

    public function updateProctoring(Request $request): RedirectResponse
    {
        return $this->updateBucket($request, 'proctoring');
    }

    public function cameraRules(Request $request): View
    {
        return $this->bucketView($request, 'camera-rules', 'superadmin.settings.camera-rules');
    }

    public function updateCameraRules(Request $request): RedirectResponse
    {
        return $this->updateBucket($request, 'camera-rules');
    }

    public function antiCheat(Request $request): View
    {
        return $this->bucketView($request, 'anti-cheat', 'superadmin.settings.anti-cheat-settings');
    }

    public function updateAntiCheat(Request $request): RedirectResponse
    {
        return $this->updateBucket($request, 'anti-cheat');
    }

    public function notificationTemplates(Request $request): View
    {
        return $this->bucketView($request, 'notification-templates', 'superadmin.settings.notification-templates');
    }

    public function updateNotificationTemplates(Request $request): RedirectResponse
    {
        return $this->updateBucket($request, 'notification-templates');
    }

    public function welcomePortalLinks(Request $request): View
    {
        try {
            $body = $this->bffGet($request, '/api/v1/settings/welcome-portal-links');
            $links = $body['links'] ?? $body['data'] ?? [];
            if (! is_array($links)) {
                $links = [];
            }
        } catch (RuntimeException $e) {
            $this->flashBffError($request, $e);
            $links = [];
        }

        return view('superadmin.settings.welcome-portal-links', compact('links'));
    }

    public function updateWelcomePortalLinks(Request $request): RedirectResponse
    {
        try {
            $this->bffPut($request, '/api/v1/settings/welcome-portal-links', $request->except(['_token', '_method']));
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Welcome portal links saved.');
    }

    private function bucketView(Request $request, string $bucket, string $view): View
    {
        try {
            $body = $this->bffGet($request, '/api/v1/settings/'.$bucket);
            $settings = is_array($body['settings'] ?? null) ? $body['settings'] : (is_array($body['data'] ?? null) ? $body['data'] : []);
            if (! is_array($settings)) {
                $settings = [];
            }
        } catch (RuntimeException $e) {
            $this->flashBffError($request, $e);
            $settings = [];
        }

        return view($view, compact('settings'));
    }

    private function updateBucket(Request $request, string $bucket): RedirectResponse
    {
        try {
            $this->bffPut($request, '/api/v1/settings/'.$bucket, $request->except(['_token', '_method']));
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Settings saved.');
    }
}
