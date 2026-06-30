<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class Exam extends Model
{
    protected $fillable = [
        'school_id',
        'created_by',
        'title',
        'class',
        'subject',
        'academic_session',
        'exam_type',
        'exam_mode',
        'registration_token',
        'registration_enabled',
        'registration_fee',
        'registration_opens_at',
        'registration_closes_at',
        'duration_minutes',
        'pass_marks',
        'negative_marking',
        'negative_marks',
        'shuffle_questions',
        'shuffle_options',
        'instructions',
        'rules',
        'notification_settings',
        'total_marks',
        'status',
        'selected_questions',
    ];

    protected $casts = [
        'selected_questions' => 'array',
        'rules' => 'array',
        'notification_settings' => 'array',
        'negative_marking' => 'boolean',
        'shuffle_questions' => 'boolean',
        'shuffle_options' => 'boolean',
        'registration_fee' => 'decimal:2',
        'registration_opens_at' => 'datetime',
        'registration_closes_at' => 'datetime',
        'registration_enabled' => 'boolean',
    ];

    public function school()
    {
        return $this->belongsTo(School::class);
    }

    public function questions()
    {
        return $this->belongsToMany(Question::class)
            ->withPivot(['serial_no', 'marks', 'set_code'])
            ->orderBy('pivot_set_code')
            ->orderBy('pivot_serial_no');
    }

    public function schedule()
    {
        return $this->hasOne(\App\Models\ExamSchedule::class,'exam_id');
    }

    public function attempts()
    {
        return $this->hasMany(ExamAttempt::class);
    }

    public function monitorBlocks()
    {
        return $this->hasMany(ExamMonitorBlock::class);
    }

    public function slots()
    {
        return $this->hasMany(ExamSlot::class)->orderBy('sort_order');
    }

    public function registrations()
    {
        return $this->hasMany(ExamRegistration::class);
    }

    public function isOlympiad(): bool
    {
        return $this->exam_mode === 'olympiad' || $this->registration_enabled;
    }

    public function registrationUrl(): ?string
    {
        return $this->registration_token
            ? route('olympiad.register', $this->registration_token)
            : null;
    }

   public function isExpired()
{
    if (!$this->schedule) {
        return false;
    }

    return now()->greaterThanOrEqualTo($this->schedule->end_at);
}

}
