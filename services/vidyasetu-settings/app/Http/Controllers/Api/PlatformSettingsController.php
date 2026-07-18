<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PlatformSettingsController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Setting::query();
        if ($request->filled('keys')) {
            $keys = array_filter(array_map('trim', explode(',', (string) $request->input('keys'))));
            if ($keys !== []) {
                $query->whereIn('key', $keys);
            }
        }

        $settings = $query->get()->mapWithKeys(fn (Setting $s) => [$s->key => $s->value]);

        return response()->json([
            'success' => true,
            'settings' => $settings,
        ]);
    }

    public function show(string $key): JsonResponse
    {
        return response()->json([
            'success' => true,
            'key' => $key,
            'value' => Setting::getValue($key),
        ]);
    }

    public function updateSystem(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'app_name' => 'nullable|string|max:255',
            'app_logo' => 'nullable|string|max:500',
            'app_favicon' => 'nullable|string|max:500',
            'mail_mailer' => 'nullable|string|max:50',
            'mail_host' => 'nullable|string|max:255',
            'mail_port' => 'nullable|numeric',
            'mail_username' => 'nullable|string|max:255',
            'mail_password' => 'nullable|string|max:255',
            'mail_encryption' => 'nullable|string|max:50',
            'mail_from_address' => 'nullable|email|max:255',
            'mail_from_name' => 'nullable|string|max:255',
        ]);

        foreach ($validated as $key => $value) {
            if ($key === 'mail_password' && ($value === null || $value === '')) {
                continue;
            }
            Setting::putValue($key, $value);
        }

        return response()->json([
            'success' => true,
            'message' => 'System settings updated.',
        ]);
    }

    public function showDefaultExamRules(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'rules' => Setting::getValue(Setting::DEFAULT_EXAM_RULES_KEY, []),
        ]);
    }

    public function updateDefaultExamRules(Request $request): JsonResponse
    {
        $rules = $request->validate([
            'passing_percentage' => 'required|integer|min:0|max:100',
            'default_duration' => 'required|integer|min:1',
            'result_release_mode' => 'required|in:immediate,manual',
            'shuffle_questions' => 'nullable|boolean',
            'disable_copy_paste' => 'nullable|boolean',
            'full_screen_mode' => 'nullable|boolean',
            'default_instructions' => 'nullable|string',
        ]);

        Setting::putValue(Setting::DEFAULT_EXAM_RULES_KEY, $rules);

        return response()->json([
            'success' => true,
            'rules' => $rules,
        ]);
    }

    public function showKeyed(string $bucket): JsonResponse
    {
        $key = $this->bucketKey($bucket);

        return response()->json([
            'success' => true,
            'key' => $key,
            'value' => Setting::getValue($key, []),
        ]);
    }

    public function updateKeyed(Request $request, string $bucket): JsonResponse
    {
        $key = $this->bucketKey($bucket);
        $validated = $request->validate([
            'value' => 'required|array',
        ]);

        Setting::putValue($key, $validated['value']);

        return response()->json([
            'success' => true,
            'key' => $key,
            'value' => $validated['value'],
        ]);
    }

    public function showWelcomePortal(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'section_title' => Setting::getValue(
                Setting::WELCOME_PORTAL_SECTION_TITLE_KEY,
                'Olympiad & Student Portal'
            ),
            'links' => Setting::getValue(Setting::WELCOME_PORTAL_LINKS_KEY, []),
        ]);
    }

    public function updateWelcomePortal(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'section_title' => 'nullable|string|max:255',
            'links' => 'required|array',
            'links.*.label' => 'nullable|string|max:255',
            'links.*.url' => 'nullable|string|max:1000',
            'links.*.type' => 'nullable|in:olympiad,status,custom',
            'links.*.is_active' => 'nullable|boolean',
            'links.*.sort_order' => 'nullable|integer',
        ]);

        Setting::saveWelcomePortalLinks(
            $validated['links'],
            $validated['section_title'] ?? null
        );

        return response()->json([
            'success' => true,
            'section_title' => Setting::getValue(Setting::WELCOME_PORTAL_SECTION_TITLE_KEY),
            'links' => Setting::getValue(Setting::WELCOME_PORTAL_LINKS_KEY, []),
        ]);
    }

    public function sidebarMeta(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'admin_sections' => Setting::adminSidebarSections(),
            'superadmin_sections' => Setting::superAdminSidebarSections(),
            'default_admin_permissions' => Setting::defaultAdminSidebarPermissions(),
        ]);
    }

    private function bucketKey(string $bucket): string
    {
        return match ($bucket) {
            'proctoring' => Setting::PROCTORING_SETTINGS_KEY,
            'camera-rules' => Setting::CAMERA_RULES_KEY,
            'anti-cheat' => Setting::ANTI_CHEAT_SETTINGS_KEY,
            'notification-templates' => Setting::NOTIFICATION_TEMPLATES_KEY,
            default => abort(404, 'Unknown settings bucket.'),
        };
    }
}
