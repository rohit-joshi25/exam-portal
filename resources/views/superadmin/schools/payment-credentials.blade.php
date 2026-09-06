@extends('layouts.superadmin')

@section('title', 'Institution Payment Credentials')

@php
    $razorpay = $credentials->get('razorpay');
    $cashfree = $credentials->get('cashfree');
    $paypal = $credentials->get('paypal');
    $razorpayCreds = $razorpay?->getCredentialsArray() ?? [];
    $cashfreeCreds = $cashfree?->getCredentialsArray() ?? [];
    $paypalCreds = $paypal?->getCredentialsArray() ?? [];
    $active = old('active_payment_gateway', $school->active_payment_gateway);
@endphp

@section('content')
<div class="sa-page space-y-6">
    <div class="sa-page-header !mb-0">
        <div>
            <h1 class="sa-page-title">Payment Gateways</h1>
            <p class="sa-page-subtitle">{{ $school->name }} — credentials for olympiad student payments</p>
        </div>
        <a href="{{ route('superadmin.schools.edit', $school->id) }}" class="sa-btn-secondary">
            <i class="bi bi-arrow-left"></i> Back to Institution
        </a>
    </div>

    @if(session('success'))
        <div class="sa-alert-success">{{ session('success') }}</div>
    @endif

    @if($errors->any())
        <div class="sa-alert-error space-y-1">
            @foreach($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <div class="sa-stat-grid sa-stat-grid-3">
        @foreach($gateways as $key => $label)
            <div class="sa-stat-card {{ $active === $key ? 'border-indigo-300 ring-2 ring-indigo-100' : '' }}">
                <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">{{ $label }}</p>
                <p class="mt-2 text-sm font-semibold {{ $credentials->get($key)?->is_configured ? 'text-green-700' : 'text-gray-400' }}">
                    {{ $credentials->get($key)?->is_configured ? '● Configured' : '○ Not configured' }}
                </p>
                @if($active === $key)
                    <p class="mt-2 text-xs font-bold text-indigo-700">Active for students</p>
                @endif
            </div>
        @endforeach
    </div>

    <form method="POST" action="{{ route('superadmin.schools.payment-credentials.update', $school) }}" class="sa-card">
        @csrf @method('PUT')

        <div class="sa-card-header">
            <h2>Active Gateway</h2>
            <p>Only one gateway is shown to students during olympiad checkout.</p>
        </div>
        <div class="sa-card-body">
            <label class="sa-label">Select gateway</label>
            <select name="active_payment_gateway" class="sa-select max-w-md">
                <option value="">None — payments disabled</option>
                @foreach($gateways as $key => $label)
                    <option value="{{ $key }}" @selected($active === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div class="sa-gateway-section">
            <div class="sa-gateway-section-header bg-blue-50">
                <h3 class="font-semibold text-blue-900"><i class="bi bi-credit-card"></i> Razorpay</h3>
                <p class="text-xs text-blue-700 mt-1">India — cards, UPI, netbanking</p>
            </div>
            <div class="sa-gateway-section-body">
                <div>
                    <label class="sa-label">Key ID</label>
                    <input type="text" name="razorpay_key_id" value="{{ old('razorpay_key_id', $razorpayCreds['key_id'] ?? '') }}" class="sa-input">
                </div>
                <div>
                    <label class="sa-label">Key Secret</label>
                    <input type="password" name="razorpay_key_secret" placeholder="Paste Key Secret from Razorpay" class="sa-input" autocomplete="new-password">
                    <p class="mt-1 text-xs text-gray-500">Copy Key ID and Key Secret together from the same row in Razorpay (Test mode = <code>rzp_test_</code>, Live mode = <code>rzp_live_</code>). Always paste the secret when saving — do not leave blank.</p>
                    @error('razorpay_key_secret')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="sa-label">Currency</label>
                    <input type="text" name="razorpay_currency" value="{{ old('razorpay_currency', $razorpayCreds['currency'] ?? 'INR') }}" class="sa-input">
                </div>
            </div>
        </div>

        <div class="sa-gateway-section">
            <div class="sa-gateway-section-header bg-emerald-50">
                <h3 class="font-semibold text-emerald-900"><i class="bi bi-wallet2"></i> Cashfree</h3>
                <p class="text-xs text-emerald-700 mt-1">India — PG orders API v2023</p>
            </div>
            <div class="sa-gateway-section-body">
                <div>
                    <label class="sa-label">App ID</label>
                    <input type="text" name="cashfree_app_id" value="{{ old('cashfree_app_id', $cashfreeCreds['app_id'] ?? '') }}" class="sa-input">
                </div>
                <div>
                    <label class="sa-label">Secret Key</label>
                    <input type="password" name="cashfree_secret_key" placeholder="Leave blank to keep existing" class="sa-input">
                </div>
                <div>
                    <label class="sa-label">Environment</label>
                    <select name="cashfree_environment" class="sa-select">
                        <option value="sandbox" @selected(old('cashfree_environment', $cashfreeCreds['environment'] ?? 'sandbox') === 'sandbox')>Sandbox</option>
                        <option value="production" @selected(old('cashfree_environment', $cashfreeCreds['environment'] ?? '') === 'production')>Production</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="sa-gateway-section">
            <div class="sa-gateway-section-header bg-amber-50">
                <h3 class="font-semibold text-amber-900"><i class="bi bi-paypal"></i> PayPal</h3>
                <p class="text-xs text-amber-700 mt-1">International — checkout orders v2</p>
            </div>
            <div class="sa-gateway-section-body">
                <div>
                    <label class="sa-label">Client ID</label>
                    <input type="text" name="paypal_client_id" value="{{ old('paypal_client_id', $paypalCreds['client_id'] ?? '') }}" class="sa-input">
                </div>
                <div>
                    <label class="sa-label">Client Secret</label>
                    <input type="password" name="paypal_client_secret" placeholder="Leave blank to keep existing" class="sa-input">
                </div>
                <div>
                    <label class="sa-label">Mode</label>
                    <select name="paypal_mode" class="sa-select">
                        <option value="sandbox" @selected(old('paypal_mode', $paypalCreds['mode'] ?? 'sandbox') === 'sandbox')>Sandbox</option>
                        <option value="live" @selected(old('paypal_mode', $paypalCreds['mode'] ?? '') === 'live')>Live</option>
                    </select>
                </div>
                <div>
                    <label class="sa-label">Currency</label>
                    <input type="text" name="paypal_currency" value="{{ old('paypal_currency', $paypalCreds['currency'] ?? 'USD') }}" class="sa-input">
                </div>
            </div>
        </div>

        <div class="sa-card-footer">
            <button type="submit" class="sa-btn-primary">Save Payment Settings</button>
        </div>
    </form>
</div>
@endsection
