<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class School extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'allow_mobile_exam' => 'boolean',
            'exam_rules' => 'array',
            'notification_settings' => 'array',
        ];
    }
}
