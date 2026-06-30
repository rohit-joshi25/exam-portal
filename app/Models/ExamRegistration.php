<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class ExamRegistration extends Model
{
    public const STEP_DETAILS = 'details';
    public const STEP_PREVIEW = 'preview';
    public const STEP_PAYMENT = 'payment';
    public const STEP_COMPLETED = 'completed';

    public const PAYMENT_PENDING = 'pending';
    public const PAYMENT_PAID = 'paid';
    public const PAYMENT_ADMIN_PAID = 'admin_paid';
    public const PAYMENT_FAILED = 'failed';
    public const PAYMENT_REFUNDED = 'refunded';

    public const SOURCE_STUDENT = 'student';
    public const SOURCE_ADMIN = 'admin';

    protected $fillable = [
        'exam_id',
        'user_id',
        'registration_no',
        'resume_token',
        'name',
        'email',
        'phone',
        'grade',
        'school_name',
        'city',
        'state',
        'form_data',
        'step',
        'payment_status',
        'payment_gateway',
        'payment_order_id',
        'payment_transaction_id',
        'amount',
        'paid_at',
        'exam_slot_id',
        'slot_assigned_at',
        'slot_assigned_by',
        'source',
        'created_by_admin_id',
    ];

    protected $casts = [
        'form_data' => 'array',
        'amount' => 'decimal:2',
        'paid_at' => 'datetime',
        'slot_assigned_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (ExamRegistration $registration) {
            if (empty($registration->resume_token)) {
                $registration->resume_token = (string) Str::uuid();
            }
        });
    }

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function slot(): BelongsTo
    {
        return $this->belongsTo(ExamSlot::class, 'exam_slot_id');
    }

    public function isPaid(): bool
    {
        return in_array($this->payment_status, [self::PAYMENT_PAID, self::PAYMENT_ADMIN_PAID], true);
    }

    public function canResumePayment(): bool
    {
        return !$this->isPaid()
            && in_array($this->payment_status, [self::PAYMENT_PENDING, self::PAYMENT_FAILED], true)
            && in_array($this->step, [self::STEP_PREVIEW, self::STEP_PAYMENT], true);
    }

    public function formValue(string $key, mixed $default = null): mixed
    {
        return data_get($this->form_data, $key, $default);
    }

    public function registrationStatusLabel(): string
    {
        if ($this->isPaid() && $this->exam_slot_id) {
            return 'Slot assigned';
        }

        if ($this->isPaid()) {
            return 'Paid — awaiting slot';
        }

        if ($this->canResumePayment()) {
            return 'Payment pending';
        }

        return 'In progress';
    }
}
