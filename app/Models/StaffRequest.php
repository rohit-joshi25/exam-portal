<?php

namespace App\Models;

use App\Casts\EncryptedOrPlain;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class StaffRequest extends Model
{
    use HasFactory, SoftDeletes;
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
    ];

    protected $casts = [
        'professional_details' => 'array',
        'approved_at' => 'datetime',
        'email' => EncryptedOrPlain::class,
        'mobile' => EncryptedOrPlain::class,
        'password' => EncryptedOrPlain::class,
        'aadhaar_name' => EncryptedOrPlain::class,
        'aadhaar_number' => EncryptedOrPlain::class,
    ];

    public function school()
    {
        return $this->belongsTo(School::class);
    }

    public function requester()
    {
        return $this->belongsTo(Admin::class, 'requester_id');
    }

    public function approver()
    {
        return $this->belongsTo(SuperAdmin::class, 'approved_by');
    }

    /**
     * True when the cast value looks like undecryptable Laravel Crypt payload
     * (APP_KEY rotated / migrated without re-encrypt).
     */
    public function hasUnreadablePii(): bool
    {
        return $this->looksLikeCiphertext($this->email)
            || $this->looksLikeCiphertext($this->mobile);
    }

    public function displayEmail(): string
    {
        $email = is_string($this->email) ? trim($this->email) : '';

        if ($email === '') {
            return '—';
        }

        if ($this->looksLikeCiphertext($email) || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return 'Unavailable (encrypted)';
        }

        return $email;
    }

    public function displayMobile(): string
    {
        $mobile = is_string($this->mobile) ? trim($this->mobile) : '';

        if ($mobile === '') {
            return '—';
        }

        if ($this->looksLikeCiphertext($mobile) || ! preg_match('/^\d{10}$/', $mobile)) {
            return 'Unavailable (encrypted)';
        }

        return $mobile;
    }

    public function roleLabel(): string
    {
        return ucwords(str_replace('_', ' ', (string) $this->role));
    }

    public function staffTypeLabel(): string
    {
        return $this->staff_type
            ? ucwords(str_replace('_', ' ', (string) $this->staff_type))
            : '—';
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'pending_verification' => 'Pending',
            'approved' => 'Approved',
            'rejected' => 'Rejected',
            default => ucfirst((string) $this->status),
        };
    }

    public function looksLikeCiphertext(?string $value): bool
    {
        if ($value === null || $value === '') {
            return false;
        }

        if (! str_starts_with($value, 'eyJ')) {
            return false;
        }

        $decoded = json_decode((string) base64_decode($value, true), true);

        return is_array($decoded) && isset($decoded['iv'], $decoded['value'], $decoded['mac']);
    }
}
