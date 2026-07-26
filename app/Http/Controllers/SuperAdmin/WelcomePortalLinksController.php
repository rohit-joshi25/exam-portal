<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Exceptions\SettingsServiceException;
use App\Http\Controllers\Concerns\InteractsWithSettingsService;
use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\Setting;
use App\Services\Settings\SettingsServiceClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class WelcomePortalLinksController extends Controller
{
    use InteractsWithSettingsService;

    public function __construct(
        private readonly SettingsServiceClient $settingsClient,
    ) {}

    public function edit(Request $request)
    {
        $links = null;
        $sectionTitle = null;
        $allLinks = [];

        if ($this->settingsClient->isEnabled()) {
            [$token, $refresh] = $this->settingsServiceTokens($request, 'superadmin');
            if ($token !== '') {
                try {
                    $result = $this->settingsClient->getWelcomePortal($token, $refresh);
                    $this->syncSettingsServiceTokens($request, $result, 'superadmin');
                    if (($result['status'] ?? 0) === 200 && ($result['body']['success'] ?? false)) {
                        $allLinks = is_array($result['body']['links'] ?? null) ? $result['body']['links'] : [];
                        $sectionTitle = (string) ($result['body']['section_title'] ?? 'Olympiad & Student Portal');
                        $links = collect($allLinks)
                            ->filter(fn ($link) => is_array($link) && ($link['is_active'] ?? true))
                            ->sortBy(fn ($link) => $link['sort_order'] ?? 0)
                            ->values()
                            ->all();
                    }
                } catch (SettingsServiceException $e) {
                    Log::warning('Settings service unavailable for welcome portal', ['message' => $e->getMessage()]);
                }
            }
        }

        if ($links === null) {
            $links = Setting::welcomePortalLinks();
            $sectionTitle = Setting::welcomePortalSectionTitle();
            $allLinks = Setting::query()
                ->where('key', Setting::WELCOME_PORTAL_LINKS_KEY)
                ->value('value');
            $allLinks = is_array($allLinks) ? $allLinks : [];
        }

        $olympiadExams = Exam::query()
            ->where('exam_mode', 'olympiad')
            ->whereNotNull('registration_token')
            ->with('school')
            ->orderByDesc('id')
            ->get(['id', 'title', 'subject', 'class', 'registration_token', 'school_id', 'status']);

        $stats = [
            'active_links' => count($links),
            'total_saved' => count($allLinks),
            'olympiad_exams' => $olympiadExams->count(),
            'olympiad_links' => collect($links)->where('type', 'olympiad')->count(),
        ];

        return view('superadmin.settings.welcome-portal-links', compact('links', 'sectionTitle', 'olympiadExams', 'stats'));
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'section_title' => 'required|string|max:120',
            'links' => 'nullable|array',
            'links.*.label' => 'required_with:links|string|max:120',
            'links.*.url' => 'required_with:links|string|max:500',
            'links.*.type' => 'nullable|in:olympiad,status,custom',
            'links.*.is_active' => 'nullable|boolean',
            'links.*.sort_order' => 'nullable|integer|min:0',
        ]);

        $links = collect($validated['links'] ?? [])
            ->map(function (array $link, int $index) {
                $link['is_active'] = filter_var($link['is_active'] ?? false, FILTER_VALIDATE_BOOLEAN);
                $link['sort_order'] = $link['sort_order'] ?? $index;

                return $link;
            })
            ->all();

        $redirect = $this->trySettingsMutation(
            $request,
            'superadmin',
            fn (string $token, string $refresh) => $this->settingsClient->updateWelcomePortal($token, $refresh, [
                'section_title' => $validated['section_title'],
                'links' => $links,
            ]),
            [200],
            'Welcome page portal links updated successfully.',
        );
        if ($redirect !== null) {
            return $redirect;
        }

        Setting::saveWelcomePortalLinks($links, $validated['section_title']);

        return back()->with('success', 'Welcome page portal links updated successfully.');
    }
}
