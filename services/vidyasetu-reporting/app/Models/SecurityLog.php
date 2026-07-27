<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class SecurityLog extends Model
{
    protected $fillable = [
        'guard',
        'user_id',
        'event',
        'ip_address',
        'user_agent',
        'description',
        'payload',
    ];

    protected $casts = [
        'payload' => 'array',
    ];

    public function user(): MorphTo
    {
        return $this->morphTo(null, 'guard', 'user_id');
    }
}
