<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\AdminPaymentGatewayCredential;
use App\Models\School;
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
            $merged = array_merge($existing, array_filter($payload, fn ($v) => $v !== null && $v !== ''));

            foreach (['key_secret', 'secret_key', 'client_secret'] as $secretKey) {
                if (empty($merged[$secretKey]) && !empty($existing[$secretKey])) {
                    $merged[$secretKey] = $existing[$secretKey];
                }
            }

            $record->credentials = $merged;
            $record->is_configured = $configured || !empty($merged);
            $record->save();
        }
    }
}
