<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class School extends Model
{
    protected $fillable = [
        'name',
        'code',
        'status',
        'exam_rules',
        'notification_settings',
    ];

    protected function casts(): array
    {
        return [
            'exam_rules' => 'array',
            'notification_settings' => 'array',
        ];
    }
}
