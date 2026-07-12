<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExamAttempt extends Model
{
    protected $fillable = [
        'school_id',
        'user_id',
        'exam_id',
        'status',
    ];
}
