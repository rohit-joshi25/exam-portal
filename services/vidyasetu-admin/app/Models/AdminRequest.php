<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdminRequest extends Model
{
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

    protected function casts(): array
    {
        return [
            'acted_at' => 'datetime',
        ];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'requester_id');
    }

    public function targetUser(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'target_user_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(SuperAdmin::class, 'acted_by');
    }
}
