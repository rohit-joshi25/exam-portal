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
        'slot_auto_assign_mode',
        'slot_auto_capacity',
        'slot_access_mode',
        'monitor_pool_admin_ids',
        'duration_minutes',
        'pass_marks',
        'negative_marking',
        'negative_marks',
        'shuffle_questions',
        'shuffle_options',
        'use_question_sets',
        'question_set_count',
        'shuffle_set_assignment',
        'shuffle_within_sets',
        'instructions',
        'rules',
        'notification_settings',
        'total_marks',
        'status',
        'selected_questions',
        'question_sets',
        'paper_sections',
        'defer_answer_key',
        'answer_key',
        'answer_key_uploaded_at',
    ];

    protected $casts = [
        'selected_questions' => 'array',
        'question_sets' => 'array',
        'paper_sections' => 'array',
        'answer_key' => 'array',
        'rules' => 'array',
        'notification_settings' => 'array',
        'negative_marking' => 'boolean',
        'shuffle_questions' => 'boolean',
        'shuffle_options' => 'boolean',
        'use_question_sets' => 'boolean',
        'shuffle_set_assignment' => 'boolean',
        'shuffle_within_sets' => 'boolean',
        'defer_answer_key' => 'boolean',
        'answer_key_uploaded_at' => 'datetime',
        'registration_fee' => 'decimal:2',
        'registration_opens_at' => 'datetime',
        'registration_closes_at' => 'datetime',
        'registration_enabled' => 'boolean',
        'slot_auto_capacity' => 'integer',
        'monitor_pool_admin_ids' => 'array',
    ];

    public function school()
    {
        return $this->belongsTo(School::class);
    }

    public function institution()
    {
        return $this->school();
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

    public function slotStudents()
    {
        return $this->hasMany(ExamSlotStudent::class);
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

    public function activeSetCodes(): array
    {
        if (!$this->use_question_sets) {
            return [];
        }

        return \App\Services\ExamQuestionSetService::setCodesFromCount((int) ($this->question_set_count ?: 1));
    }

    public function hasQuestionsConfigured(): bool
    {
        return app(\App\Services\ExamQuestionSetService::class)->hasQuestionsConfigured($this);
    }

   public function isExpired()
{
    if (!$this->schedule) {
        return false;
    }

    return now()->greaterThanOrEqualTo($this->schedule->end_at);
}

}
