<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\SuperAdmin\Concerns\CallsSuperAdminBff;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use RuntimeException;

class SettingsController extends Controller
{
    use CallsSuperAdminBff;

    /** @var array<string, array<string, mixed>> */
    private const BUCKET_DEFAULTS = [
        'proctoring' => [
            'enable_ai_proctoring' => true,
            'face_presence_required' => true,
            'detect_multiple_faces' => true,
            'auto_warn_student' => true,
            'auto_pause_exam' => false,
            'incident_review_required' => true,
            'warning_limit' => 3,
            'confidence_threshold' => 80,
        ],
        'camera-rules' => [
            'require_camera' => true,
            'allow_mobile_camera' => false,
            'capture_snapshots' => true,
            'capture_violation_snapshots' => true,
            'violation_snapshot_retention_days' => 30,
            'block_virtual_cameras' => true,
            'camera_permission_retry' => true,
            'minimum_resolution' => '720p',
            'snapshot_interval_seconds' => 30,
        ],
        'anti-cheat' => [
            'enforce_full_screen' => true,
            'disable_copy_paste' => true,
            'disable_right_click' => true,
            'detect_tab_switches' => true,
            'detect_multiple_displays' => false,
            'block_developer_tools' => true,
            'max_tab_switches' => 2,
        ],
        'notification-templates' => [
            'email_enabled' => true,
            'dashboard_enabled' => true,
            'exam_alert_subject' => 'Exam activity alert',
            'exam_alert_body' => 'An exam-related event requires your attention. Please review the latest activity in the dashboard.',
            'violation_alert_subject' => 'Violation detected during exam',
            'violation_alert_body' => 'A new exam violation has been detected. Review the incident details and take the required action.',
            'system_alert_subject' => 'System notification',
            'system_alert_body' => 'A platform-level update has been recorded. Please review the system configuration and logs.',
        ],
    ];

    public function system(Request $request): View
    {
        $settings = ['default_exam_rules' => []];

        try {
            $body = $this->bffGet($request, '/api/v1/settings');
            $raw = is_array($body['settings'] ?? null) ? $body['settings'] : (is_array($body['data'] ?? null) ? $body['data'] : []);
            if (is_array($raw)) {
                $settings = array_merge($settings, $this->flattenSettingMap($raw));
            }
            if (! is_array($settings['default_exam_rules'] ?? null)) {
                $settings['default_exam_rules'] = [];
            }
        } catch (RuntimeException $e) {
            $this->flashBffError($request, $e);
        }

        return view('superadmin.settings.system', compact('settings'));
    }

    public function updateSystem(Request $request): RedirectResponse
    {
        try {
            $payload = $request->except(['_token', '_method', 'test_email', 'app_logo', 'app_favicon', 'exam_rules']);
            $this->bffPut($request, '/api/v1/settings/system', $payload);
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
        return $this->updateBucket($request, 'proctoring', [
            'enable_ai_proctoring',
            'face_presence_required',
            'detect_multiple_faces',
            'auto_warn_student',
            'auto_pause_exam',
            'incident_review_required',
        ], ['warning_limit', 'confidence_threshold']);
    }

    public function cameraRules(Request $request): View
    {
        return $this->bucketView($request, 'camera-rules', 'superadmin.settings.camera-rules');
    }

    public function updateCameraRules(Request $request): RedirectResponse
    {
        return $this->updateBucket($request, 'camera-rules', [
            'require_camera',
            'allow_mobile_camera',
            'capture_snapshots',
            'capture_violation_snapshots',
            'block_virtual_cameras',
            'camera_permission_retry',
        ], ['minimum_resolution', 'snapshot_interval_seconds', 'violation_snapshot_retention_days']);
    }

    public function antiCheat(Request $request): View
    {
        return $this->bucketView($request, 'anti-cheat', 'superadmin.settings.anti-cheat-settings');
    }

    public function updateAntiCheat(Request $request): RedirectResponse
    {
        return $this->updateBucket($request, 'anti-cheat', [
            'enforce_full_screen',
            'disable_copy_paste',
            'disable_right_click',
            'detect_tab_switches',
            'detect_multiple_displays',
            'block_developer_tools',
        ], ['max_tab_switches']);
    }

    public function notificationTemplates(Request $request): View
    {
        return $this->bucketView($request, 'notification-templates', 'superadmin.settings.notification-templates');
    }

    public function updateNotificationTemplates(Request $request): RedirectResponse
    {
        return $this->updateBucket($request, 'notification-templates', [
            'email_enabled',
            'dashboard_enabled',
        ], [
            'exam_alert_subject',
            'exam_alert_body',
            'violation_alert_subject',
            'violation_alert_body',
            'system_alert_subject',
            'system_alert_body',
        ]);
    }

    public function welcomePortalLinks(Request $request): View
    {
        $allLinks = [];
        $sectionTitle = 'Olympiad & Student Portal';

        try {
            $body = $this->bffGet($request, '/api/v1/settings/welcome-portal-links');
            $allLinks = is_array($body['links'] ?? null) ? $body['links'] : (is_array($body['data'] ?? null) ? $body['data'] : []);
            $sectionTitle = (string) ($body['section_title'] ?? $sectionTitle);
        } catch (RuntimeException $e) {
            $this->flashBffError($request, $e);
        }

        $links = collect($allLinks)
            ->filter(fn ($link) => is_array($link) && ($link['is_active'] ?? true))
            ->sortBy(fn ($link) => $link['sort_order'] ?? 0)
            ->values()
            ->all();

        $olympiadExams = $this->fetchOlympiadExams($request);

        $stats = [
            'active_links' => count($links),
            'total_saved' => count($allLinks),
            'olympiad_exams' => $olympiadExams->count(),
            'olympiad_links' => collect($links)->where('type', 'olympiad')->count(),
        ];

        return view('superadmin.settings.welcome-portal-links', compact('links', 'sectionTitle', 'olympiadExams', 'stats'));
    }

    public function updateWelcomePortalLinks(Request $request): RedirectResponse
    {
        try {
            $links = collect($request->input('links', []))
                ->filter(fn ($link) => is_array($link))
                ->map(function (array $link, int $index) {
                    $link['is_active'] = filter_var($link['is_active'] ?? false, FILTER_VALIDATE_BOOLEAN);
                    $link['sort_order'] = $link['sort_order'] ?? $index;

                    return $link;
                })
                ->values()
                ->all();

            $this->bffPut($request, '/api/v1/settings/welcome-portal-links', [
                'section_title' => $request->input('section_title', 'Olympiad & Student Portal'),
                'links' => $links,
            ]);
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Welcome portal links saved.');
    }

    private function bucketView(Request $request, string $bucket, string $view): View
    {
        $defaults = self::BUCKET_DEFAULTS[$bucket] ?? [];
        $settings = [];

        try {
            $body = $this->bffGet($request, '/api/v1/settings/'.$bucket);
            $settings = $body['value'] ?? $body['settings'] ?? $body['data'] ?? [];
            if (! is_array($settings)) {
                $settings = [];
            }
        } catch (RuntimeException $e) {
            $this->flashBffError($request, $e);
        }

        $settings = array_merge($defaults, $settings);

        return view($view, compact('settings'));
    }

    /**
     * @param  list<string>  $boolKeys
     * @param  list<string>  $scalarKeys
     */
    private function updateBucket(Request $request, string $bucket, array $boolKeys = [], array $scalarKeys = []): RedirectResponse
    {
        try {
            $value = [];
            foreach ($scalarKeys as $key) {
                if ($request->has($key)) {
                    $value[$key] = $request->input($key);
                }
            }
            foreach ($boolKeys as $key) {
                $value[$key] = $request->boolean($key);
            }

            if ($value === []) {
                $value = $request->except(['_token', '_method']);
            }

            $this->bffPut($request, '/api/v1/settings/'.$bucket, ['value' => $value]);
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Settings saved.');
    }

    /**
     * @param  array<string, mixed>  $raw
     * @return array<string, mixed>
     */
    private function flattenSettingMap(array $raw): array
    {
        $out = [];
        foreach ($raw as $key => $value) {
            if (! is_string($key)) {
                continue;
            }
            // JSON-cast scalars sometimes arrive wrapped; unwrap single-value arrays.
            if (is_array($value) && array_is_list($value) === false && isset($value['value'])) {
                $out[$key] = $value['value'];
                continue;
            }
            $out[$key] = $value;
        }

        return $out;
    }

    /**
     * @return Collection<int, object>
     */
    private function fetchOlympiadExams(Request $request): Collection
    {
        try {
            $body = $this->bffGet($request, '/api/v1/exams', [
                'exam_mode' => 'olympiad',
                'per_page' => 100,
            ]);
            $rows = $body['data'] ?? [];
            if (! is_array($rows)) {
                return collect();
            }

            return collect($rows)
                ->filter(fn ($row) => is_array($row) && ! empty($row['registration_token']))
                ->map(fn (array $row) => web_object($row))
                ->values();
        } catch (RuntimeException) {
            return collect();
        }
    }
}
