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
}
