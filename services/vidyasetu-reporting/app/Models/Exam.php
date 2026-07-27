<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Exam extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'registration_enabled' => 'boolean',
        'negative_marking' => 'boolean',
        'shuffle_questions' => 'boolean',
        'shuffle_options' => 'boolean',
        'use_question_sets' => 'boolean',
        'shuffle_set_assignment' => 'boolean',
        'shuffle_within_sets' => 'boolean',
        'selected_questions' => 'array',
        'question_sets' => 'array',
        'notification_settings' => 'array',
    ];

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function schedule(): HasOne
    {
        return $this->hasOne(ExamSchedule::class);
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(ExamAttempt::class);
    }
}
