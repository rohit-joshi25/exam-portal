<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    protected function casts(): array
    {
        return [
            'value' => 'array',
        ];
    }

    /**
     * @return array<string, array<string, bool>>
     */
    public static function defaultAdminSidebarPermissions(): array
    {
        $saved = static::query()->where('key', 'admin_sidebar_permissions')->value('value');

        if (is_string($saved)) {
            $saved = json_decode($saved, true);
        }

        if (! is_array($saved)) {
            return [
                'school_admin' => [
                    'dashboard' => true,
                    'users' => true,
                    'questions' => true,
                    'exams' => true,
                    'monitoring' => true,
                    'reports' => true,
                    'settings' => true,
                    'logs' => true,
                ],
                'sub_admin' => [],
                'invigilator' => [],
                'staff' => [],
            ];
        }

        return $saved;
    }

    /**
     * @return array<string, string>
     */
    public static function adminSidebarSections(): array
    {
        return [
            'dashboard' => 'Dashboard',
            'users' => 'Users',
            'questions' => 'Question Bank',
            'exams' => 'Exams',
            'monitoring' => 'Monitoring',
            'reports' => 'Reports',
            'settings' => 'Settings',
            'logs' => 'Logs',
        ];
    }
}
