<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Setting extends Model
{
    use HasFactory;

    public const ADMIN_SIDEBAR_PERMISSIONS_KEY = 'admin_sidebar_permissions';
    public const SUPERADMIN_SIDEBAR_PERMISSIONS_KEY = 'superadmin_sidebar_permissions';
    public const WELCOME_PORTAL_LINKS_KEY = 'welcome_portal_links';
    public const WELCOME_PORTAL_SECTION_TITLE_KEY = 'welcome_portal_section_title';

    protected $primaryKey = 'key';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'key',
        'value',
    ];

    protected $casts = [
        'value' => 'json',
    ];

    public static function defaultAdminSidebarPermissions(): array
    {
        return [
            'school_admin' => [
                'dashboard' => true,
                'admissions' => true,
                'users' => true,
                'question_bank' => true,
                'exams' => true,
                'live_exams' => true,
                'practice_demo' => true,
                'elearning' => true,
                'evaluation' => true,
                'reports' => true,
                'settings' => true,
                'logs' => true,
            ],
            'sub_admin' => [
                'dashboard' => true,
                'admissions' => true,
                'users' => true,
                'question_bank' => true,
                'exams' => true,
                'live_exams' => true,
                'practice_demo' => true,
                'elearning' => true,
                'evaluation' => true,
                'reports' => true,
                'settings' => false,
                'logs' => true,
            ],
            'invigilator' => [
                'dashboard' => true,
                'admissions' => false,
                'users' => false,
                'question_bank' => false,
                'exams' => false,
                'live_exams' => true,
                'practice_demo' => false,
                'elearning' => false,
                'evaluation' => false,
                'reports' => false,
                'settings' => false,
                'logs' => true,
            ],
            'staff' => [
                'dashboard' => true,
                'admissions' => false,
                'users' => false,
                'question_bank' => true,
                'exams' => false,
                'live_exams' => false,
                'practice_demo' => false,
                'elearning' => false,
                'evaluation' => false,
                'reports' => false,
                'settings' => false,
                'logs' => true,
            ],
        ];
    }

    public static function adminSidebarSections(): array
    {
        return [
            'dashboard' => 'Dashboard',
            'admissions' => 'Admissions',
            'users' => 'Users',
            'question_bank' => 'Question Bank',
            'exams' => 'Exams',
            'live_exams' => 'Live Exams',
            'practice_demo' => 'Practice / Demo',
            'elearning' => 'E-Learning',
            'evaluation' => 'Evaluation & Results',
            'reports' => 'Reports',
            'settings' => 'Settings',
            'logs' => 'Logs',
        ];
    }

    public static function getAdminSidebarPermissions(): array
    {
        $defaults = static::defaultAdminSidebarPermissions();
        $saved = static::where('key', static::ADMIN_SIDEBAR_PERMISSIONS_KEY)->value('value');

        if (is_string($saved)) {
            $saved = json_decode($saved, true) ?? [];
        }

        if (!is_array($saved)) {
            $saved = [];
        }

        foreach ($defaults as $role => $sections) {
            $saved[$role] = array_merge($sections, $saved[$role] ?? []);
        }

        return $saved;
    }

    public static function defaultSuperAdminSidebarPermissions(): array
    {
        return [
            'superadmin' => array_fill_keys(array_keys(static::superAdminSidebarSections()), true),
            'sub_superadmin' => [
                'dashboard' => true,
                'schools' => false,
                'admins' => false,
                'sub_superadmins' => false,
                'roles_permissions' => false,
                'students' => false,
                'exams' => false,
                'live_monitoring' => true,
                'reports' => false,
                'logs' => false,
                'settings' => false,
            ],
        ];
    }

    public static function superAdminSidebarSections(): array
    {
        return [
            'dashboard' => 'Dashboard',
            'schools' => 'School Management',
            'admins' => 'Admin & Staff',
            'sub_superadmins' => 'Sub Super Admins',
            'roles_permissions' => 'Roles & Permissions',
            'students' => 'Student Control',
            'exams' => 'Exam Control',
            'live_monitoring' => 'Live Monitoring',
            'reports' => 'Reports & Analytics',
            'logs' => 'Logs & Security',
            'settings' => 'System Configuration',
        ];
    }

    public static function resolveFaviconUrl(?string $schoolLogoPath = null): ?string
    {
        $path = $schoolLogoPath;

        if (!$path) {
            $paths = static::query()
                ->whereIn('key', ['app_logo', 'app_favicon'])
                ->pluck('value', 'key');

            $path = $paths->get('app_logo') ?: $paths->get('app_favicon');
        }

        if (!is_string($path) || $path === '') {
            return null;
        }

        if (!Storage::disk('public')->exists($path)) {
            return public_storage_legacy_url($path);
        }

        return public_storage_url($path);
    }

    public static function welcomePortalSectionTitle(): string
    {
        $title = static::query()
            ->where('key', static::WELCOME_PORTAL_SECTION_TITLE_KEY)
            ->value('value');

        return is_string($title) && trim($title) !== ''
            ? trim($title)
            : 'Olympiad & Student Portal';
    }

    public static function welcomePortalLinks(): array
    {
        $links = static::query()
            ->where('key', static::WELCOME_PORTAL_LINKS_KEY)
            ->value('value');

        if (!is_array($links)) {
            return [];
        }

        return collect($links)
            ->filter(fn ($link) => is_array($link)
                && ($link['is_active'] ?? true)
                && trim((string) ($link['label'] ?? '')) !== ''
                && trim((string) ($link['url'] ?? '')) !== '')
            ->sortBy(fn ($link) => (int) ($link['sort_order'] ?? 0))
            ->values()
            ->all();
    }

    public static function saveWelcomePortalLinks(array $links, ?string $sectionTitle = null): void
    {
        $normalized = collect($links)
            ->filter(fn ($link) => is_array($link))
            ->map(function (array $link, int $index) {
                return [
                    'label' => trim((string) ($link['label'] ?? '')),
                    'url' => trim((string) ($link['url'] ?? '')),
                    'type' => in_array($link['type'] ?? 'custom', ['olympiad', 'status', 'custom'], true)
                        ? $link['type']
                        : 'custom',
                    'is_active' => filter_var($link['is_active'] ?? true, FILTER_VALIDATE_BOOLEAN),
                    'sort_order' => (int) ($link['sort_order'] ?? $index),
                ];
            })
            ->filter(fn (array $link) => $link['label'] !== '' && $link['url'] !== '')
            ->values()
            ->all();

        static::updateOrCreate(
            ['key' => static::WELCOME_PORTAL_LINKS_KEY],
            ['value' => $normalized]
        );

        if ($sectionTitle !== null) {
            static::updateOrCreate(
                ['key' => static::WELCOME_PORTAL_SECTION_TITLE_KEY],
                ['value' => trim($sectionTitle) ?: 'Olympiad & Student Portal']
            );
        }
    }
}
