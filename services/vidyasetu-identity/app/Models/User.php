<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * Auth-owned columns (long term): id, email, password, phone_number, role,
 * status, school_id, must_change_password, deleted_at.
 * `name` remains readable until profile moves fully to vidyasetu-student.
 */
class User extends Authenticatable
{
    use SoftDeletes;

    protected $fillable = [
        'email',
        'password',
        'phone_number',
        'role',
        'status',
        'school_id',
        'must_change_password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'must_change_password' => 'boolean',
        ];
    }
}
