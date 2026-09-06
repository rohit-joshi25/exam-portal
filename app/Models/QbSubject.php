<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QbSubject extends Model
{
    protected $table = 'qb_subjects';

    protected $fillable = [
        'school_id',
        'class_name',
        'name',
    ];
}
