<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class Admin extends Authenticatable
{
    public const ROLE_SCHOOL_ADMIN = 'school_admin';

    public const ROLE_SUB_ADMIN = 'sub_admin';

    public const ROLE_INVIGILATOR = 'invigilator';

    public const ROLE_STAFF = 'staff';

    protected $table = 'admins';

    protected $fillable = [
        'school_id',
        'name',
        'email',
        'mobile',
        'password',
        'role',
        'status',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [];
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}
