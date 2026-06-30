<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\Setting;
use Illuminate\Http\Request;

class WelcomePortalLinksController extends Controller
{
    public function edit()
    {
        $links = Setting::welcomePortalLinks();
        $sectionTitle = Setting::welcomePortalSectionTitle();

        $olympiadExams = Exam::query()
            ->where('exam_mode', 'olympiad')
            ->whereNotNull('registration_token')
            ->with('school')
            ->orderByDesc('id')
            ->get(['id', 'title', 'subject', 'class', 'registration_token', 'school_id', 'status']);

        $allLinks = Setting::query()
            ->where('key', Setting::WELCOME_PORTAL_LINKS_KEY)
            ->value('value');

        $allLinks = is_array($allLinks) ? $allLinks : [];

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

        Setting::saveWelcomePortalLinks($links, $validated['section_title']);

        return back()->with('success', 'Welcome page portal links updated successfully.');
    }
}
