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
     * Matches monolith RolePermissionController / PDF admin sidebar matrix.
     *
     * @return array<string, array<string, bool>>
     */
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
                'question_bank' => false,
                'exams' => false,
                'live_exams' => false,
                'practice_demo' => false,
                'elearning' => false,
                'evaluation' => false,
                'reports' => false,
                'settings' => false,
                'logs' => false,
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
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
}
