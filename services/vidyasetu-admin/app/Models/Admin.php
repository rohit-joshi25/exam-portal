<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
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
        'photo',
        'staff_type',
        'professional_details',
        'aadhaar_number',
        'aadhaar_name',
        'aadhaar_dob',
        'aadhaar_gender',
        'login_method',
        'two_factor',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'professional_details' => 'array',
            'two_factor' => 'boolean',
        ];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}
