<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class NotificationSoundPreference extends Model
{
    protected $fillable = [
        'notifiable_id',
        'notifiable_type',
        'tone',
        'custom_sound_path',
        'custom_sound_name',
    ];

    public function notifiable(): MorphTo
    {
        return $this->morphTo();
    }
}
