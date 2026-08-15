<?php

namespace App\Services;

use App\Models\AdminPaymentGatewayCredential;
use App\Models\ExamRegistration;
use App\Models\School;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Server-side gateway order create / verify. Secrets never leave this service.
 * Credential rows are encrypted with the shared strangler APP_KEY.
 */
class PaymentGatewayService
{
    public function __construct(
        private readonly ExamRegistrationService $registrations,
    ) {}

    public function getActiveGatewayForSchool(School $school): ?string
    {
        return $school->active_payment_gateway;
    }

    /**
     * @return array<string, mixed>
     */
    public function getCredentials(School $school, string $gateway): array
    {
        $record = AdminPaymentGatewayCredential::query()
            ->where('school_id', $school->id)
            ->where('gateway', $gateway)
            ->where('is_configured', true)
            ->first();

        $credentials = $record?->getCredentialsArray() ?? [];

        return array_map(
            fn ($value) => is_string($value) ? trim($value) : $value,
            $credentials
        );
    }

    /**
     * @param  array<string, mixed>  $creds
     */
    public function verifyRazorpayCredentials(array $creds): void
    {
        $keyId = trim((string) ($creds['key_id'] ?? ''));
        $keySecret = trim((string) ($creds['key_secret'] ?? ''));

        if ($keyId === '' || $keySecret === '') {
            throw new \RuntimeException('Razorpay Key ID and Key Secret are both required.');
        }

        if (strlen($keySecret) < 16) {
            throw new \RuntimeException(
                'Razorpay Key Secret looks too short. Copy the full secret from Razorpay Dashboard → Settings → API Keys.'
            );
        }

        if (! str_starts_with($keyId, 'rzp_test_') && ! str_starts_with($keyId, 'rzp_live_')) {
            throw new \RuntimeException('Razorpay Key ID must start with rzp_test_ or rzp_live_.');
        }

        $response = Http::withBasicAuth($keyId, $keySecret)
            ->post('https://api.razorpay.com/v1/orders', [
                'amount' => 100,
                'currency' => $creds['currency'] ?? 'INR',
                'receipt' => 'verify_'.time(),
            ]);

        if ($response->successful()) {
            return;
        }

        $apiError = $response->json('error.description')
            ?? $response->json('error.reason')
            ?? 'Authentication failed';

        throw new \RuntimeException(
            'Razorpay rejected these credentials: '.$apiError
            .'. Regenerate API keys in Razorpay Dashboard and paste both Key ID and Key Secret together.'
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function createOrder(School $school, ExamRegistration $registration, string $publicWebBaseUrl): array
    {
        $amount = (float) $registration->amount;
        if ($amount <= 0) {
            $paid = $this->registrations->markPaid(
                $registration,
                'free',
                null,
                'FREE-'.Str::upper(Str::random(8))
            );

            return [
                'gateway' => 'free',
                'free' => true,
                'redirect_url' => rtrim($publicWebBaseUrl, '/').'/olympiad/success/'.$paid->resume_token,
            ];
        }

        $gateway = $this->getActiveGatewayForSchool($school);
        if (! $gateway && config('registration.payment_bypass')) {
            $paid = $this->registrations->markPaid(
                $registration,
                'bypass',
                null,
                'BYPASS-'.Str::upper(Str::random(8))
            );

            return [
                'gateway' => 'bypass',
                'free' => true,
                'redirect_url' => rtrim($publicWebBaseUrl, '/').'/olympiad/success/'.$paid->resume_token,
            ];
        }

        if (! $gateway) {
            throw new \RuntimeException('No active payment gateway configured for this organizer.');
        }

        return match ($gateway) {
            AdminPaymentGatewayCredential::GATEWAY_RAZORPAY => $this->createRazorpayOrder($school, $registration),
            AdminPaymentGatewayCredential::GATEWAY_CASHFREE => $this->createCashfreeOrder($school, $registration, $publicWebBaseUrl),
            AdminPaymentGatewayCredential::GATEWAY_PAYPAL => $this->createPaypalOrder($school, $registration, $publicWebBaseUrl),
            default => throw new \RuntimeException('Unsupported payment gateway.'),
        };
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function verifyRazorpayPayment(School $school, array $payload, ?ExamRegistration $expected = null): ExamRegistration
    {
        $creds = $this->getCredentials($school, AdminPaymentGatewayCredential::GATEWAY_RAZORPAY);
        $keySecret = $creds['key_secret'] ?? null;
        if (! $keySecret) {
            throw new \RuntimeException('Razorpay is not configured for this organizer.');
        }

        $orderId = (string) ($payload['razorpay_order_id'] ?? '');
        $paymentId = (string) ($payload['razorpay_payment_id'] ?? '');
        $signature = (string) ($payload['razorpay_signature'] ?? '');

        $expectedSig = hash_hmac('sha256', $orderId.'|'.$paymentId, $keySecret);
        if (! hash_equals($expectedSig, $signature)) {
            throw new \RuntimeException('Invalid payment signature.');
        }

        $registration = ExamRegistration::query()->where('payment_order_id', $orderId)->firstOrFail();
        if ($expected && (int) $registration->id !== (int) $expected->id) {
            throw new \RuntimeException('Payment order does not match this registration.');
        }

        return $this->registrations->markPaid(
            $registration,
            AdminPaymentGatewayCredential::GATEWAY_RAZORPAY,
            $orderId,
            $paymentId
        );
    }

    public function verifyCashfreePayment(School $school, string $orderId, ?ExamRegistration $expected = null): ExamRegistration
    {
        $creds = $this->getCredentials($school, AdminPaymentGatewayCredential::GATEWAY_CASHFREE);
        $baseUrl = $this->cashfreeBaseUrl($creds);

        $response = Http::withHeaders($this->cashfreeHeaders($creds))
            ->get("{$baseUrl}/pg/orders/{$orderId}");

        if (! $response->successful()) {
            throw new \RuntimeException('Unable to verify Cashfree payment.');
        }

        $status = strtoupper((string) ($response->json('order_status') ?? ''));
        $registration = ExamRegistration::query()->where('payment_order_id', $orderId)->firstOrFail();
        if ($expected && (int) $registration->id !== (int) $expected->id) {
            throw new \RuntimeException('Payment order does not match this registration.');
        }

        if (! in_array($status, ['PAID', 'SUCCESS'], true)) {
            $this->registrations->markPaymentFailed($registration, 'Cashfree status: '.$status);

            throw new \RuntimeException('Payment was not completed.');
        }

        $paymentId = $response->json('cf_order_id') ?? $response->json('order_id') ?? $orderId;

        return $this->registrations->markPaid(
            $registration,
            AdminPaymentGatewayCredential::GATEWAY_CASHFREE,
            $orderId,
            (string) $paymentId
        );
    }

    public function capturePaypalOrder(School $school, string $paypalOrderId, ?ExamRegistration $expected = null): ExamRegistration
    {
        $creds = $this->getCredentials($school, AdminPaymentGatewayCredential::GATEWAY_PAYPAL);
        $accessToken = $this->paypalAccessToken($creds);
        $baseUrl = $this->paypalBaseUrl($creds);

        $response = Http::withToken($accessToken)
            ->post("{$baseUrl}/v2/checkout/orders/{$paypalOrderId}/capture");

        if (! $response->successful()) {
            $registration = ExamRegistration::query()->where('payment_order_id', $paypalOrderId)->first();
            if ($registration) {
                $this->registrations->markPaymentFailed($registration, 'PayPal capture failed');
            }

            throw new \RuntimeException('PayPal payment capture failed.');
        }

        $body = $response->json();
        if (($body['status'] ?? '') !== 'COMPLETED') {
            $registration = ExamRegistration::query()->where('payment_order_id', $paypalOrderId)->firstOrFail();
            $this->registrations->markPaymentFailed($registration, 'PayPal status: '.($body['status'] ?? 'unknown'));

            throw new \RuntimeException('PayPal payment not completed.');
        }

        $captureId = data_get($body, 'purchase_units.0.payments.captures.0.id', $paypalOrderId);
        $registration = ExamRegistration::query()->where('payment_order_id', $paypalOrderId)->firstOrFail();
        if ($expected && (int) $registration->id !== (int) $expected->id) {
            throw new \RuntimeException('Payment order does not match this registration.');
        }

        return $this->registrations->markPaid(
            $registration,
            AdminPaymentGatewayCredential::GATEWAY_PAYPAL,
            $paypalOrderId,
            (string) $captureId
        );
    }

    /**
     * @return array<string, mixed>
     */
    protected function createRazorpayOrder(School $school, ExamRegistration $registration): array
    {
        $creds = $this->getCredentials($school, AdminPaymentGatewayCredential::GATEWAY_RAZORPAY);
        $keyId = $creds['key_id'] ?? null;
        $keySecret = $creds['key_secret'] ?? null;

        if (! $keyId || ! $keySecret) {
            throw new \RuntimeException('Razorpay credentials are not configured for this organizer.');
        }

        $receipt = 'reg_'.$registration->id.'_'.time();
        $amountPaise = (int) round((float) $registration->amount * 100);

        if ($amountPaise < 100) {
            throw new \RuntimeException('Registration fee must be at least ₹1 for online payment.');
        }

        $response = Http::withBasicAuth($keyId, $keySecret)
            ->post('https://api.razorpay.com/v1/orders', [
                'amount' => $amountPaise,
                'currency' => $creds['currency'] ?? 'INR',
                'receipt' => $receipt,
                'notes' => [
                    'registration_id' => (string) $registration->id,
                    'exam_id' => (string) $registration->exam_id,
                ],
            ]);

        if (! $response->successful()) {
            $apiError = $response->json('error.description')
                ?? $response->json('error.reason')
                ?? $response->json('message')
                ?? 'API error';

            throw new \RuntimeException('Unable to create Razorpay order: '.$apiError);
        }

        $order = $response->json();
        $registration->update([
            'payment_gateway' => AdminPaymentGatewayCredential::GATEWAY_RAZORPAY,
            'payment_order_id' => $order['id'] ?? null,
        ]);

        return [
            'gateway' => AdminPaymentGatewayCredential::GATEWAY_RAZORPAY,
            'order_id' => $order['id'] ?? null,
            'amount' => $registration->amount,
            'currency' => $order['currency'] ?? 'INR',
            'key_id' => $keyId,
            'registration_token' => $registration->resume_token,
            'student_name' => $registration->name,
            'student_email' => $registration->email,
            'student_phone' => $registration->phone,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function createCashfreeOrder(School $school, ExamRegistration $registration, string $publicWebBaseUrl): array
    {
        $creds = $this->getCredentials($school, AdminPaymentGatewayCredential::GATEWAY_CASHFREE);
        $appId = $creds['app_id'] ?? null;
        $secretKey = $creds['secret_key'] ?? null;

        if (! $appId || ! $secretKey) {
            throw new \RuntimeException('Cashfree credentials are not configured for this organizer.');
        }

        $orderId = 'OLM_CF_'.$registration->id.'_'.time();
        $baseUrl = $this->cashfreeBaseUrl($creds);
        $returnUrl = rtrim($publicWebBaseUrl, '/').'/olympiad/payment/cashfree/return/'.$registration->resume_token;

        $response = Http::withHeaders($this->cashfreeHeaders($creds))
            ->post("{$baseUrl}/pg/orders", [
                'order_id' => $orderId,
                'order_amount' => round((float) $registration->amount, 2),
                'order_currency' => $creds['currency'] ?? 'INR',
                'customer_details' => [
                    'customer_id' => 'cust_'.$registration->id,
                    'customer_phone' => $registration->phone,
                    'customer_email' => $registration->email ?: 'student@olympiad.local',
                    'customer_name' => $registration->name,
                ],
                'order_meta' => [
                    'return_url' => $returnUrl,
                ],
                'order_note' => 'Olympiad registration #'.$registration->id,
            ]);

        if (! $response->successful()) {
            throw new \RuntimeException('Unable to create Cashfree order: '.($response->json('message') ?? 'API error'));
        }

        $body = $response->json();
        $registration->update([
            'payment_gateway' => AdminPaymentGatewayCredential::GATEWAY_CASHFREE,
            'payment_order_id' => $body['order_id'] ?? $orderId,
        ]);

        return [
            'gateway' => AdminPaymentGatewayCredential::GATEWAY_CASHFREE,
            'order_id' => $body['order_id'] ?? $orderId,
            'payment_session_id' => $body['payment_session_id'] ?? null,
            'cashfree_mode' => ($creds['environment'] ?? 'sandbox') === 'production' ? 'production' : 'sandbox',
            'amount' => $registration->amount,
            'currency' => $body['order_currency'] ?? 'INR',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function createPaypalOrder(School $school, ExamRegistration $registration, string $publicWebBaseUrl): array
    {
        $creds = $this->getCredentials($school, AdminPaymentGatewayCredential::GATEWAY_PAYPAL);
        $accessToken = $this->paypalAccessToken($creds);
        $baseUrl = $this->paypalBaseUrl($creds);
        $currency = $creds['currency'] ?? 'USD';
        $exam = $registration->exam;
        $token = $exam?->registration_token ?? '';

        $response = Http::withToken($accessToken)
            ->post("{$baseUrl}/v2/checkout/orders", [
                'intent' => 'CAPTURE',
                'purchase_units' => [[
                    'reference_id' => (string) $registration->id,
                    'amount' => [
                        'currency_code' => $currency,
                        'value' => number_format((float) $registration->amount, 2, '.', ''),
                    ],
                    'description' => 'Olympiad Registration',
                ]],
                'application_context' => [
                    'return_url' => rtrim($publicWebBaseUrl, '/').'/olympiad/payment/paypal/return/'.$registration->resume_token,
                    'cancel_url' => rtrim($publicWebBaseUrl, '/').'/olympiad/'.$token.'/payment',
                    'brand_name' => config('app.name'),
                    'user_action' => 'PAY_NOW',
                ],
            ]);

        if (! $response->successful()) {
            throw new \RuntimeException('Unable to create PayPal order.');
        }

        $body = $response->json();
        $orderId = $body['id'] ?? null;
        $approveUrl = collect($body['links'] ?? [])->firstWhere('rel', 'approve')['href'] ?? null;

        if (! $orderId || ! $approveUrl) {
            throw new \RuntimeException('Invalid PayPal order response.');
        }

        $registration->update([
            'payment_gateway' => AdminPaymentGatewayCredential::GATEWAY_PAYPAL,
            'payment_order_id' => $orderId,
        ]);

        return [
            'gateway' => AdminPaymentGatewayCredential::GATEWAY_PAYPAL,
            'order_id' => $orderId,
            'approve_url' => $approveUrl,
            'amount' => $registration->amount,
            'currency' => $currency,
        ];
    }

    /**
     * @param  array<string, mixed>  $creds
     * @return array<string, string>
     */
    protected function cashfreeHeaders(array $creds): array
    {
        return [
            'x-client-id' => (string) $creds['app_id'],
            'x-client-secret' => (string) $creds['secret_key'],
            'x-api-version' => '2023-08-01',
            'Content-Type' => 'application/json',
        ];
    }

    /**
     * @param  array<string, mixed>  $creds
     */
    protected function cashfreeBaseUrl(array $creds): string
    {
        return ($creds['environment'] ?? 'sandbox') === 'production'
            ? 'https://api.cashfree.com'
            : 'https://sandbox.cashfree.com';
    }

    /**
     * @param  array<string, mixed>  $creds
     */
    protected function paypalBaseUrl(array $creds): string
    {
        return ($creds['mode'] ?? 'sandbox') === 'live'
            ? 'https://api-m.paypal.com'
            : 'https://api-m.sandbox.paypal.com';
    }

    /**
     * @param  array<string, mixed>  $creds
     */
    protected function paypalAccessToken(array $creds): string
    {
        $clientId = $creds['client_id'] ?? null;
        $clientSecret = $creds['client_secret'] ?? null;

        if (! $clientId || ! $clientSecret) {
            throw new \RuntimeException('PayPal credentials are not configured.');
        }

        $response = Http::withBasicAuth($clientId, $clientSecret)
            ->asForm()
            ->post($this->paypalBaseUrl($creds).'/v1/oauth2/token', [
                'grant_type' => 'client_credentials',
            ]);

        if (! $response->successful()) {
            throw new \RuntimeException('Unable to authenticate with PayPal.');
        }

        return (string) $response->json('access_token');
    }
}
