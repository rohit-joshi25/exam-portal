<?php

namespace App\Models;

use App\Support\ViolationReference;
use Illuminate\Database\Eloquent\Model;

class ExamViolation extends Model
{
    protected $fillable = [
        'attempt_id',
        'user_id',
        'type',
        'reference_no',
        'occurred_at',
        'ip_address',
        'face_snapshot_path',
        'screen_snapshot_path',
        'snapshots_expire_at',
    ];

    protected function casts(): array
    {
        return [
            'occurred_at' => 'datetime',
            'snapshots_expire_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::created(function (ExamViolation $violation) {
            if (empty($violation->reference_no)) {
                ViolationReference::assignToViolation($violation);
            }
        });
    }

    public function attempt()
    {
        return $this->belongsTo(ExamAttempt::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
