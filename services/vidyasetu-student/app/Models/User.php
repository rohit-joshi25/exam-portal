<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class User extends Model
{
    use SoftDeletes;

    protected $table = 'users';

    protected $fillable = [
        'name',
        'email',
        'mobile',
        'role',
        'school_id',
        'grade',
        'status',
        'photo',
        'phone_number',
        'aadhar_number',
        'address',
        'admission_number',
    ];

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function notificationSoundPreference(): MorphOne
    {
        return $this->morphOne(NotificationSoundPreference::class, 'notifiable');
    }
}
