<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SchoolSetting extends Model
{
    public const ADMIN_SIDEBAR_PERMISSIONS_KEY = 'admin_sidebar_permissions';

    protected $fillable = [
        'school_id',
        'key',
        'value',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'array',
        ];
    }

    public function school()
    {
        return $this->belongsTo(School::class);
    }
}
