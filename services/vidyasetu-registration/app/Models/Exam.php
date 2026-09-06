<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Exam extends Model
{
    protected $fillable = [
        'school_id', 'title', 'class', 'subject', 'academic_session',
        'exam_type', 'exam_mode', 'status',
        'registration_token', 'registration_enabled', 'registration_fee',
        'registration_opens_at', 'registration_closes_at',
        'slot_auto_assign_mode', 'slot_auto_capacity', 'slot_access_mode',
    ];

    protected $casts = [
        'registration_enabled' => 'boolean',
        'registration_fee' => 'decimal:2',
        'registration_opens_at' => 'datetime',
        'registration_closes_at' => 'datetime',
        'slot_auto_capacity' => 'integer',
    ];

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function slots(): HasMany
    {
        return $this->hasMany(ExamSlot::class);
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(ExamRegistration::class);
    }

    public function isOlympiad(): bool
    {
        return $this->exam_mode === 'olympiad' || (bool) $this->registration_enabled;
    }

    public function registrationIsOpen(): bool
    {
        if (! $this->registration_enabled) {
            return false;
        }
        $now = now();
        if ($this->registration_opens_at && $now->lt($this->registration_opens_at)) {
            return false;
        }
        if ($this->registration_closes_at && $now->gt($this->registration_closes_at)) {
            return false;
        }

        return true;
    }
}
