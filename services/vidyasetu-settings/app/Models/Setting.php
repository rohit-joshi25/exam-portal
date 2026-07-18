<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    public const ADMIN_SIDEBAR_PERMISSIONS_KEY = 'admin_sidebar_permissions';

    public const SUPERADMIN_SIDEBAR_PERMISSIONS_KEY = 'superadmin_sidebar_permissions';

    public const WELCOME_PORTAL_LINKS_KEY = 'welcome_portal_links';

    public const WELCOME_PORTAL_SECTION_TITLE_KEY = 'welcome_portal_section_title';

    public const DEFAULT_EXAM_RULES_KEY = 'default_exam_rules';

    public const PROCTORING_SETTINGS_KEY = 'superadmin_proctoring_settings';

    public const CAMERA_RULES_KEY = 'superadmin_camera_rules';

    public const ANTI_CHEAT_SETTINGS_KEY = 'superadmin_anti_cheat_settings';

    public const NOTIFICATION_TEMPLATES_KEY = 'superadmin_notification_templates';

    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'key',
        'value',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'json',
        ];
    }

    public static function getValue(string $key, mixed $default = null): mixed
    {
        $row = static::query()->where('key', $key)->first();

        return $row?->value ?? $default;
    }

    public static function putValue(string $key, mixed $value): self
    {
        return static::query()->updateOrCreate(
            ['key' => $key],
            ['value' => $value]
        );
    }

    public static function defaultAdminSidebarPermissions(): array
    {
        return [
            'school_admin' => [
                'dashboard' => true, 'admissions' => true, 'users' => true, 'question_bank' => true,
                'exams' => true, 'live_exams' => true, 'practice_demo' => true, 'elearning' => true,
                'evaluation' => true, 'reports' => true, 'settings' => true, 'logs' => true,
            ],
            'sub_admin' => [
                'dashboard' => true, 'admissions' => true, 'users' => true, 'question_bank' => true,
                'exams' => true, 'live_exams' => true, 'practice_demo' => true, 'elearning' => true,
                'evaluation' => true, 'reports' => true, 'settings' => false, 'logs' => true,
            ],
            'invigilator' => [
                'dashboard' => true, 'admissions' => false, 'users' => false, 'question_bank' => false,
                'exams' => false, 'live_exams' => true, 'practice_demo' => false, 'elearning' => false,
                'evaluation' => false, 'reports' => false, 'settings' => false, 'logs' => true,
            ],
            'staff' => [
                'dashboard' => true, 'admissions' => false, 'users' => false, 'question_bank' => true,
                'exams' => false, 'live_exams' => false, 'practice_demo' => false, 'elearning' => false,
                'evaluation' => false, 'reports' => false, 'settings' => false, 'logs' => true,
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

        static::putValue(static::WELCOME_PORTAL_LINKS_KEY, $normalized);

        if ($sectionTitle !== null) {
            static::putValue(
                static::WELCOME_PORTAL_SECTION_TITLE_KEY,
                trim($sectionTitle) ?: 'Olympiad & Student Portal'
            );
        }
    }
}
