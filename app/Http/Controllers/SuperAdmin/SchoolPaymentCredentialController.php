<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\AdminPaymentGatewayCredential;
use App\Models\School;
use App\Services\PaymentGatewayService;
use Illuminate\Http\Request;

class SchoolPaymentCredentialController extends Controller
{
    public function edit(School $school)
    {
        $gateways = AdminPaymentGatewayCredential::gatewayLabels();
        $credentials = AdminPaymentGatewayCredential::where('school_id', $school->id)->get()->keyBy('gateway');

        return view('superadmin.schools.payment-credentials', compact('school', 'gateways', 'credentials'));
    }

    public function update(Request $request, School $school)
    {
        $validated = $request->validate([
            'active_payment_gateway' => 'nullable|in:razorpay,cashfree,paypal',
            'razorpay_key_id' => 'nullable|string|max:255',
            'razorpay_key_secret' => 'nullable|string|max:255',
            'razorpay_currency' => 'nullable|string|max:10',
            'cashfree_app_id' => 'nullable|string|max:255',
            'cashfree_secret_key' => 'nullable|string|max:255',
            'cashfree_environment' => 'nullable|in:sandbox,production',
            'paypal_client_id' => 'nullable|string|max:255',
            'paypal_client_secret' => 'nullable|string|max:255',
            'paypal_mode' => 'nullable|in:sandbox,live',
            'paypal_currency' => 'nullable|string|max:10',
        ]);

        $school->update([
            'active_payment_gateway' => $validated['active_payment_gateway'] ?? null,
        ]);

        $credentials = AdminPaymentGatewayCredential::where('school_id', $school->id)->get()->keyBy('gateway');

        $existingRazorpay = $credentials->get('razorpay')?->getCredentialsArray() ?? [];
        $existingCashfree = $credentials->get('cashfree')?->getCredentialsArray() ?? [];
        $existingPaypal = $credentials->get('paypal')?->getCredentialsArray() ?? [];

        $request->validate([
            'razorpay_key_secret' => [
                function ($attribute, $value, $fail) use ($request, $existingRazorpay) {
                    $newKeyId = trim((string) $request->input('razorpay_key_id', ''));
                    $oldKeyId = trim((string) ($existingRazorpay['key_id'] ?? ''));
                    if ($newKeyId === '') {
                        return;
                    }
                    if ($oldKeyId !== '' && $newKeyId !== $oldKeyId && !$request->filled('razorpay_key_secret')) {
                        $fail('When you change the Razorpay Key ID, you must enter the matching Key Secret again.');
                    }
                },
            ],
            'cashfree_secret_key' => [
                function ($attribute, $value, $fail) use ($request, $existingCashfree) {
                    $newAppId = trim((string) $request->input('cashfree_app_id', ''));
                    $oldAppId = trim((string) ($existingCashfree['app_id'] ?? ''));
                    if ($newAppId === '') {
                        return;
                    }
                    if ($oldAppId !== '' && $newAppId !== $oldAppId && !$request->filled('cashfree_secret_key')) {
                        $fail('When you change the Cashfree App ID, you must enter the matching Secret Key again.');
                    }
                },
            ],
            'paypal_client_secret' => [
                function ($attribute, $value, $fail) use ($request, $existingPaypal) {
                    $newClientId = trim((string) $request->input('paypal_client_id', ''));
                    $oldClientId = trim((string) ($existingPaypal['client_id'] ?? ''));
                    if ($newClientId === '') {
                        return;
                    }
                    if ($oldClientId !== '' && $newClientId !== $oldClientId && !$request->filled('paypal_client_secret')) {
                        $fail('When you change the PayPal Client ID, you must enter the matching Client Secret again.');
                    }
                },
            ],
        ]);

        $this->upsertGateway($school, AdminPaymentGatewayCredential::GATEWAY_RAZORPAY, [
            'key_id' => $validated['razorpay_key_id'] ?? null,
            'key_secret' => $validated['razorpay_key_secret'] ?? null,
            'currency' => $validated['razorpay_currency'] ?? 'INR',
        ], $request->filled('razorpay_key_id') && ($request->filled('razorpay_key_secret') || $credentials->get('razorpay')?->is_configured));

        $this->upsertGateway($school, AdminPaymentGatewayCredential::GATEWAY_CASHFREE, [
            'app_id' => $validated['cashfree_app_id'] ?? null,
            'secret_key' => $validated['cashfree_secret_key'] ?? null,
            'environment' => $validated['cashfree_environment'] ?? 'sandbox',
        ], $request->filled('cashfree_app_id') && ($request->filled('cashfree_secret_key') || $credentials->get('cashfree')?->is_configured));

        $this->upsertGateway($school, AdminPaymentGatewayCredential::GATEWAY_PAYPAL, [
            'client_id' => $validated['paypal_client_id'] ?? null,
            'client_secret' => $validated['paypal_client_secret'] ?? null,
            'mode' => $validated['paypal_mode'] ?? 'sandbox',
            'currency' => $validated['paypal_currency'] ?? 'USD',
        ], $request->filled('paypal_client_id') && ($request->filled('paypal_client_secret') || $credentials->get('paypal')?->is_configured));

        $razorpayRecord = AdminPaymentGatewayCredential::where('school_id', $school->id)
            ->where('gateway', AdminPaymentGatewayCredential::GATEWAY_RAZORPAY)
            ->first();

        if ($razorpayRecord?->is_configured) {
            $razorpayCreds = app(PaymentGatewayService::class)->getCredentials(
                $school,
                AdminPaymentGatewayCredential::GATEWAY_RAZORPAY
            );

            try {
                app(PaymentGatewayService::class)->verifyRazorpayCredentials($razorpayCreds);
            } catch (\RuntimeException $e) {
                $razorpayRecord->update(['is_configured' => false]);

                return back()
                    ->withInput()
                    ->withErrors(['razorpay_key_secret' => $e->getMessage()]);
            }
        }

        return back()->with('success', 'School payment gateway credentials updated.');
    }

    protected function upsertGateway(School $school, string $gateway, array $payload, bool $configured): void
    {
        $record = AdminPaymentGatewayCredential::firstOrNew([
            'school_id' => $school->id,
            'gateway' => $gateway,
        ]);

        if ($configured || $record->exists) {
            $existing = $record->exists ? $record->getCredentialsArray() : [];

            $payload = array_map(
                fn ($value) => is_string($value) ? trim($value) : $value,
                $payload
            );

            $identityChanged = match ($gateway) {
                AdminPaymentGatewayCredential::GATEWAY_RAZORPAY => !empty($payload['key_id'])
                    && !empty($existing['key_id'])
                    && $payload['key_id'] !== $existing['key_id'],
                AdminPaymentGatewayCredential::GATEWAY_CASHFREE => !empty($payload['app_id'])
                    && !empty($existing['app_id'])
                    && $payload['app_id'] !== $existing['app_id'],
                AdminPaymentGatewayCredential::GATEWAY_PAYPAL => !empty($payload['client_id'])
                    && !empty($existing['client_id'])
                    && $payload['client_id'] !== $existing['client_id'],
                default => false,
            };

            $merged = array_merge($existing, array_filter($payload, fn ($v) => $v !== null && $v !== ''));

            foreach (['key_secret', 'secret_key', 'client_secret'] as $secretKey) {
                if ($identityChanged && empty($payload[$secretKey])) {
                    unset($merged[$secretKey]);
                    continue;
                }

                if (empty($merged[$secretKey]) && !empty($existing[$secretKey])) {
                    $merged[$secretKey] = $existing[$secretKey];
                }
            }

            $hasRequiredSecrets = match ($gateway) {
                AdminPaymentGatewayCredential::GATEWAY_RAZORPAY => !empty($merged['key_id']) && !empty($merged['key_secret']),
                AdminPaymentGatewayCredential::GATEWAY_CASHFREE => !empty($merged['app_id']) && !empty($merged['secret_key']),
                AdminPaymentGatewayCredential::GATEWAY_PAYPAL => !empty($merged['client_id']) && !empty($merged['client_secret']),
                default => !empty($merged),
            };

            $record->credentials = $merged;
            $record->is_configured = $hasRequiredSecrets;
            $record->save();
        }
    }
}
