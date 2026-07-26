<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\SettingsServiceException;
use App\Http\Controllers\Concerns\InteractsWithSettingsService;
use App\Http\Controllers\Controller;
use App\Models\School;
use App\Services\Settings\SettingsServiceClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class NotificationSettingsController extends Controller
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

        $settings = null;

        if ($school && $this->settingsClient->isEnabled()) {
            [$token, $refresh] = $this->settingsServiceTokens($request, 'admin');
            if ($token !== '') {
                try {
                    $result = $this->settingsClient->getSchoolNotificationSettings($token, $refresh, (int) $school->id);
                    $this->syncSettingsServiceTokens($request, $result, 'admin');
                    if (($result['status'] ?? 0) === 200 && ($result['body']['success'] ?? false)) {
                        $settings = $result['body']['notification_settings'] ?? [];
                        if (! is_array($settings)) {
                            $settings = [];
                        }
                    }
                } catch (SettingsServiceException $e) {
                    Log::warning('Settings service unavailable for notification settings', ['message' => $e->getMessage()]);
                }
            }
        }

        if ($settings === null) {
            $settings = $school->notification_settings ?? [];
            if (is_string($settings)) {
                $settings = json_decode($settings, true) ?? [];
            }
        }

        return view('admin.settings.notifications', compact('school', 'settings'));
    }

    public function update(Request $request)
    {
        $admin = auth('admin')->user();
        $school = $admin->school;

        if (! $school && $admin->school_id) {
            $school = School::find($admin->school_id);
        }

        $validated = $request->validate([
            'email_alerts' => 'nullable|in:on,1,true',
            'sms_alerts' => 'nullable|in:on,1,true',
            'exam_published' => 'nullable|in:on,1,true',
            'result_released' => 'nullable|in:on,1,true',
            'student_login_alert' => 'nullable|in:on,1,true',
        ]);

        $redirect = $this->trySettingsMutation(
            $request,
            'admin',
            fn (string $token, string $refresh) => $this->settingsClient->updateSchoolNotificationSettings(
                $token,
                $refresh,
                (int) $school->id,
                $validated,
            ),
            [200],
            'Notification settings updated successfully.',
        );
        if ($redirect !== null) {
            return $redirect;
        }

        $school->notification_settings = $validated;
        $school->save();

        return back()->with('success', 'Notification settings updated successfully.');
    }
}
