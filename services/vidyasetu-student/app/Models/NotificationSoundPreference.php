<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NotificationSoundPreference extends Model
{
    protected $fillable = [
        'tone',
        'custom_sound_path',
        'custom_sound_name',
    ];

    public function notifiable()
    {
        return $this->morphTo();
    }
}
