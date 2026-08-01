<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class User extends Model
{
    protected $table = 'users';

    protected $fillable = [
        'name',
        'email',
        'role',
        'school_id',
        'status',
        'grade',
        'admission_number',
    ];
}
