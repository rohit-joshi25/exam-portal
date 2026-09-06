<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class Admin extends Authenticatable
{
    public const ROLE_SCHOOL_ADMIN = 'school_admin';

    public const ROLE_SUB_ADMIN = 'sub_admin';

    public const ROLE_STAFF = 'staff';

    public const ROLE_INVIGILATOR = 'invigilator';

    protected $table = 'admins';

    protected $fillable = [
        'school_id',
        'name',
        'email',
        'role',
        'status',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    public function isSchoolAdmin(): bool
    {
        return $this->role === self::ROLE_SCHOOL_ADMIN;
    }

    public function canBeAssignee(): bool
    {
        return in_array($this->role, [self::ROLE_STAFF, self::ROLE_SUB_ADMIN], true);
    }
}
