<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QbClass extends Model
{
    protected $table = 'qb_classes';

    protected $fillable = [
        'school_id',
        'name',
    ];
}
