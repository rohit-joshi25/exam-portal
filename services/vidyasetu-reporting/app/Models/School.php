<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class School extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'exam_rules' => 'array',
        'notification_settings' => 'array',
    ];

    public function admins(): HasMany
    {
        return $this->hasMany(Admin::class);
    }

    public function students(): HasMany
    {
        return $this->hasMany(User::class)->where('role', 'student');
    }

    public function exams(): HasMany
    {
        return $this->hasMany(Exam::class);
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(ExamAttempt::class);
    }
}
