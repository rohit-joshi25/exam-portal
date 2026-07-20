<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Exam extends Model
{
    protected $fillable = [
        'school_id',
        'title',
        'class',
        'subject',
        'academic_session',
        'exam_type',
        'exam_mode',
        'registration_enabled',
        'status',
        'instructions',
        'rules',
    ];

    protected $casts = [
        'rules' => 'array',
        'registration_enabled' => 'boolean',
    ];

    public function schedule(): HasOne
    {
        return $this->hasOne(ExamSchedule::class, 'exam_id');
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(ExamAttempt::class);
    }

    public function isOlympiad(): bool
    {
        return $this->exam_mode === 'olympiad' || (bool) $this->registration_enabled;
    }

    public function isExpired(): bool
    {
        if (! $this->schedule) {
            return false;
        }

        return now()->greaterThanOrEqualTo($this->schedule->end_at);
    }
}
