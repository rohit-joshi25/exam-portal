<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphOne;

class User extends Model
{
    protected $table = 'users';

    protected $fillable = [
        'name',
        'email',
        'role',
        'school_id',
        'status',
    ];

    public function notificationSoundPreference(): MorphOne
    {
        return $this->morphOne(NotificationSoundPreference::class, 'notifiable');
    }
}
