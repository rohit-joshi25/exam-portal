<?php

namespace App\Models;

use App\Services\ExamQuestionSetService;
use Illuminate\Database\Eloquent\Model;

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
    ];

    public function schedule()
    {
        return $this->hasOne(ExamSchedule::class, 'exam_id');
    }

    public function slots()
    {
        return $this->hasMany(ExamSlot::class)->orderBy('sort_order');
    }

    public function slotStudents()
    {
        return $this->hasMany(ExamSlotStudent::class);
    }

    public function school()
    {
        return $this->belongsTo(School::class);
    }

    /** Prefer rules JSON; column never existed on shared schema. */
    public function resultReleaseMode(): string
    {
        $rules = $this->rules ?? [];
        if (is_string($rules)) {
            $rules = json_decode($rules, true) ?? [];
        }

        $mode = $rules['result_release_mode'] ?? 'manual';

        return in_array($mode, ['immediate', 'manual'], true) ? $mode : 'manual';
    }

    public function defersAnswerKey(): bool
    {
        return (bool) $this->defer_answer_key;
    }

    public function hasAnswerKey(): bool
    {
        $key = $this->answer_key ?? [];
        if (is_string($key)) {
            $key = json_decode($key, true) ?? [];
        }

        return is_array($key) && $key !== [];
    }

    public function monitorBlocks()
    {
        return $this->hasMany(ExamMonitorBlock::class);
    }

    public function isOlympiad(): bool
    {
        return $this->exam_mode === 'olympiad' || (bool) $this->registration_enabled;
    }

    public function activeSetCodes(): array
    {
        if (! $this->use_question_sets) {
            return [];
        }

        return ExamQuestionSetService::setCodesFromCount((int) ($this->question_set_count ?: 1));
    }

    public function hasQuestionsConfigured(): bool
    {
        return app(ExamQuestionSetService::class)->hasQuestionsConfigured($this);
    }
}
