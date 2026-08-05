<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Crypt;

class AdminPaymentGatewayCredential extends Model
{
    public const GATEWAY_RAZORPAY = 'razorpay';
    public const GATEWAY_CASHFREE = 'cashfree';
    public const GATEWAY_PAYPAL = 'paypal';

    protected $table = 'admin_payment_gateway_credentials';

    protected $fillable = [
        'school_id',
        'gateway',
        'credentials',
        'is_configured',
    ];

    protected $casts = [
        'is_configured' => 'boolean',
    ];

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    /**
     * Decrypt credentials. Requires the same APP_KEY used when credentials were stored (monolith strangler).
     *
     * @return array<string, mixed>
     */
    public function getCredentialsArray(): array
    {
        if (empty($this->attributes['credentials'])) {
            return [];
        }

        try {
            return json_decode(Crypt::decryptString($this->attributes['credentials']), true) ?? [];
        } catch (\Throwable) {
            return [];
        }
    }
}
