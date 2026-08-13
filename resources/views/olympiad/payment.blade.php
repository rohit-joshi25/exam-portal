@extends('olympiad.layout')

@section('title', 'Payment')

@section('content')
<div class="rounded-3xl border border-slate-200 bg-white shadow-xl overflow-hidden">
    <div class="border-b border-slate-200 px-6 py-5">
        <div class="mb-2 flex items-center gap-3 text-sm">
            <span class="rounded-full bg-blue-600 px-3 py-1 font-semibold text-white">Step 3</span>
            <span class="text-slate-500">Payment</span>
        </div>
        <h1 class="text-xl font-bold text-slate-900">Complete your registration</h1>
        <p class="text-sm text-slate-500">{{ $registration->name }} • ₹{{ number_format($registration->amount, 2) }}</p>
        @if($registration->payment_status === 'failed')
            <p class="mt-2 text-sm text-amber-700">Previous payment attempt failed. You can try again below.</p>
        @endif
    </div>

    <div class="p-6 space-y-4">
        @if($registration->amount <= 0)
            <div class="rounded-xl border border-green-200 bg-green-50 p-4 text-sm text-green-700">
                This olympiad is free. No payment is required — just confirm your registration.
            </div>
            <button id="freePayBtn" class="w-full rounded-xl bg-green-600 px-5 py-3 text-sm font-semibold text-white">Confirm Registration</button>
        @elseif($paymentBypass ?? false)
            <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
                Payment gateway is not configured yet. Registration can be completed without online payment for now.
            </div>
            <button id="freePayBtn" class="w-full rounded-xl bg-amber-600 px-5 py-3 text-sm font-semibold text-white">
                Complete registration (₹{{ number_format($registration->amount, 2) }} — payment bypassed)
            </button>
        @elseif(!$activeGateway)
            <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                Payment gateway is not configured for this organizer yet. Please contact support.
            </div>
        @else
            <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 text-sm text-slate-600">
                Secure payment via <strong>{{ ucfirst($activeGateway) }}</strong>
            </div>
            <button id="payBtn" class="w-full rounded-xl bg-blue-600 px-5 py-3 text-sm font-semibold text-white">
                Pay ₹{{ number_format($registration->amount, 2) }}
            </button>
        @endif

        <a href="{{ route('olympiad.preview', $exam->registration_token) }}" class="block text-center text-sm text-slate-500 underline">Back to preview</a>
    </div>
</div>
@endsection

@push('scripts')
<script>
const token = @json($exam->registration_token);
const activeGateway = @json($activeGateway);
const orderUrl = @json(route('olympiad.payment.order', $exam->registration_token));
const verifyUrl = @json(route('olympiad.payment.verify', $exam->registration_token));
const failedUrl = @json(route('olympiad.payment.failed', $exam->registration_token));
const csrf = @json(csrf_token());

async function reportFailure(reason) {
    await fetch(failedUrl, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
        body: JSON.stringify({ reason }),
    });
}

async function startPayment() {
    const res = await fetch(orderUrl, {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
    });
    const data = await res.json();
    if (!res.ok) {
        alert(data.message || 'Unable to start payment.');
        return;
    }
    if (data.free && data.redirect_url) {
        window.location.href = data.redirect_url;
        return;
    }

    if (data.gateway === 'razorpay') {
        startRazorpay(data);
    } else if (data.gateway === 'cashfree') {
        startCashfree(data);
    } else if (data.gateway === 'paypal') {
        if (data.approve_url) window.location.href = data.approve_url;
    } else {
        alert('Unsupported payment gateway.');
    }
}

function startRazorpay(data) {
    const options = {
        key: data.key_id,
        amount: Math.round(data.amount * 100),
        currency: data.currency || 'INR',
        name: @json($exam->title),
        description: 'Olympiad Registration',
        order_id: data.order_id,
        prefill: {
            name: data.student_name,
            email: data.student_email || '',
            contact: data.student_phone || '',
        },
        modal: {
            ondismiss: function () {
                reportFailure('Razorpay checkout closed');
            },
        },
        handler: async function (response) {
            const verifyRes = await fetch(verifyUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                body: JSON.stringify(response),
            });
            const verifyData = await verifyRes.json();
            if (verifyData.redirect) {
                window.location.href = verifyData.redirect;
            } else {
                alert(verifyData.message || 'Payment verification failed.');
            }
        },
    };
    new Razorpay(options).open();
}

function startCashfree(data) {
    const script = document.createElement('script');
    script.src = 'https://sdk.cashfree.com/js/v3/cashfree.js';
    script.onload = () => {
        const cashfree = Cashfree({ mode: data.cashfree_mode || 'sandbox' });
        cashfree.checkout({
            paymentSessionId: data.payment_session_id,
            redirectTarget: '_self',
        }).catch(() => reportFailure('Cashfree checkout error'));
    };
    document.body.appendChild(script);
}

document.getElementById('payBtn')?.addEventListener('click', startPayment);
document.getElementById('freePayBtn')?.addEventListener('click', startPayment);
</script>
@if($activeGateway === 'razorpay' && $registration->amount > 0)
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
@endif
@endpush
