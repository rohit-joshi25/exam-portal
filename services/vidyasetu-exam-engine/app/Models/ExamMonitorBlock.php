<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExamMonitorBlock extends Model
{
    protected $fillable = [
        'exam_id',
        'name',
        'assignee_type',
        'assignee_id',
    ];

    public function exam()
    {
        return $this->belongsTo(Exam::class);
    }

    public function scopeAssignedTo($query, object $user)
    {
        return $query->where('assignee_type', $user::class)
            ->where('assignee_id', $user->id);
    }
}
