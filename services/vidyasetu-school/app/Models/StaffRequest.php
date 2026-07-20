<?php

namespace App\Models;

use App\Casts\EncryptedOrPlain;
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

    protected $hidden = [
        'password',
    ];

    protected function casts(): array
    {
        return [
            'professional_details' => 'array',
            'approved_at' => 'datetime',
            'two_factor' => 'boolean',
            // PII at rest — tolerant of legacy plaintext rows
            'email' => EncryptedOrPlain::class,
            'mobile' => EncryptedOrPlain::class,
            'password' => EncryptedOrPlain::class,
            'aadhaar_name' => EncryptedOrPlain::class,
            'aadhaar_number' => EncryptedOrPlain::class,
        ];
    }

    public function school()
    {
        return $this->belongsTo(School::class);
    }

    /** True when the stored password is already a bcrypt hash (legacy rows). */
    public function hasHashedPassword(): bool
    {
        $password = (string) $this->password;

        return str_starts_with($password, '$2y$')
            || str_starts_with($password, '$2a$')
            || str_starts_with($password, '$2b$');
    }
}
