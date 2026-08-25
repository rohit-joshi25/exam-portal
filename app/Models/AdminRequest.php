<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AdminRequest extends Model
{
    use HasFactory;

    public const TARGET_ADMIN = 'admin';
    public const TARGET_STUDENT = 'student';

    protected $fillable = [
        'school_id',
        'requester_id',
        'target_type',
        'target_user_id',
        'request_type',
        'reason',
        'status',
        'rejection_reason',
        'acted_by',
        'acted_at',
    ];

    protected $casts = [
        'acted_at' => 'datetime',
    ];

    public function school()
    {
        return $this->belongsTo(School::class);
    }

    public function requester()
    {
        return $this->belongsTo(Admin::class, 'requester_id');
    }

    public function targetUser()
    {
        return $this->belongsTo(Admin::class, 'target_user_id');
    }

    public function targetStudent()
    {
        return $this->belongsTo(User::class, 'target_user_id');
    }

    public function isStudentTarget(): bool
    {
        return ($this->target_type ?? self::TARGET_ADMIN) === self::TARGET_STUDENT;
    }

    public function resolvedTarget(): Admin|User|null
    {
        if ($this->isStudentTarget()) {
            return $this->relationLoaded('targetStudent')
                ? $this->targetStudent
                : $this->targetStudent()->first();
        }

        return $this->relationLoaded('targetUser')
            ? $this->targetUser
            : $this->targetUser()->first();
    }
}
