<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class SuperAdmin extends Authenticatable
{
    public const ROLE_SUPERADMIN = 'superadmin';

    public const ROLE_SUB_SUPERADMIN = 'sub_superadmin';

    protected $table = 'super_admins';

    protected $fillable = [
        'name',
        'email',
        'role',
        'is_active',
    ];

    protected $hidden = [
        'password',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function isMainSuperAdmin(): bool
    {
        return $this->role === self::ROLE_SUPERADMIN || $this->role === null || $this->role === '';
    }

    public function isSubSuperAdmin(): bool
    {
        return $this->role === self::ROLE_SUB_SUPERADMIN;
    }

    public function canBePlatformAssignee(): bool
    {
        return $this->isSubSuperAdmin() && (bool) $this->is_active;
    }
}
