<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Hash;

class User extends Model
{
    protected $table = 'users';

    protected $fillable = [
        'name', 'email', 'password', 'phone_number', 'role', 'school_id',
        'status', 'grade', 'admission_number', 'must_change_password',
    ];

    protected $hidden = ['password'];

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function setPasswordAttribute(mixed $value): void
    {
        if ($value === null || $value === '') {
            return;
        }
        $this->attributes['password'] = Hash::needsRehash((string) $value)
            ? Hash::make((string) $value)
            : (string) $value;
    }
}
