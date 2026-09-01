<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExamAttempt extends Model
{
    protected $fillable = [
        'school_id',
        'user_id',
        'exam_id',
        'monitor_block_id',
        'total_questions',
        'total_correct',
        'score',
        'started_at',
        'submitted_at',
        'approval_status',
        'approved_by',
        'approved_at',
        'status',
        'expires_at',
        'last_activity_at',
        'session_token',
        'extra_time_seconds',
        'terminated_reason',
        'terminated_at',
        'ip_address',
        'question_order',
        'assigned_set_code',
        'section_state',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'submitted_at' => 'datetime',
        'expires_at' => 'datetime',
        'last_activity_at' => 'datetime',
        'terminated_at' => 'datetime',
        'section_state' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function exam()
    {
        return $this->belongsTo(Exam::class);
    }

    public function answers()
    {
        return $this->hasMany(UserExamAnswer::class, 'attempt_id');
    }

    public function monitorBlock()
    {
        return $this->belongsTo(ExamMonitorBlock::class, 'monitor_block_id');
    }

    public function violations()
    {
        return $this->hasMany(ExamViolation::class, 'attempt_id');
    }

    /**
     * Marks awarded as a 0–100 percentage of the exam total.
     */
    public function scorePercent(): float
    {
        $max = (float) ($this->exam?->total_marks ?? 0);
        if ($max <= 0) {
            return 0.0;
        }

        return max(0, min(100, ((float) $this->score / $max) * 100));
    }

    public function hasPassed(): bool
    {
        $passMarks = $this->exam?->pass_marks;
        if ($passMarks === null || $passMarks === '') {
            return $this->scorePercent() >= 33;
        }

        return (float) $this->score >= (float) $passMarks;
    }

    public function violationCaseRef(): string
    {
        return \App\Support\ViolationReference::forAttemptCase($this);
    }


}
