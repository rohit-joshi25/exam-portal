<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class StaffRequest extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'school_id',
        'requester_id',
        'name',
        'email',
        'mobile',
        'photo',
        'staff_type',
        'professional_details',
        'role',
        'password',
        'aadhaar_name',
        'aadhaar_number',
        'aadhaar_dob',
        'aadhaar_gender',
        'status',
        'rejection_reason',
        'approved_by',
        'approved_at',
        'login_method',
        'two_factor',
    ];

    protected function casts(): array
    {
        return [
            'professional_details' => 'array',
            'approved_at' => 'datetime',
            'two_factor' => 'boolean',
        ];
    }

    public function school()
    {
        return $this->belongsTo(School::class);
    }
}
