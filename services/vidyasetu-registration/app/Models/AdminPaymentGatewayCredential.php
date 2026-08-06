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

    public function setCredentialsAttribute(mixed $value): void
    {
        if ($value === null || $value === '') {
            $this->attributes['credentials'] = null;

            return;
        }

        $payload = is_array($value) ? $value : json_decode((string) $value, true);
        $this->attributes['credentials'] = Crypt::encryptString(json_encode($payload ?? []));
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

    /**
     * @return array<string, string>
     */
    public static function gatewayLabels(): array
    {
        return [
            self::GATEWAY_RAZORPAY => 'Razorpay',
            self::GATEWAY_CASHFREE => 'Cashfree',
            self::GATEWAY_PAYPAL => 'PayPal',
        ];
    }
}
