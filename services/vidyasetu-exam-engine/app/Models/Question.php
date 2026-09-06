<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Question extends Model
{
    protected $fillable = [
        'school_id',
        'class',
        'subject',
        'question_text',
        'question_text_hi',
        'question_image',
        'marks',
        'type',
        'language',
        'status',
        'option_a',
        'option_a_hi',
        'option_a_image',
        'option_b',
        'option_b_hi',
        'option_b_image',
        'option_c',
        'option_c_hi',
        'option_c_image',
        'option_d',
        'option_d_hi',
        'option_d_image',
        'correct_option',
    ];
}
