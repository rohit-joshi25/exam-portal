@extends('olympiad.layout')

@section('title', 'Registration Status')

@section('content')
<div class="rounded-3xl border border-slate-200 bg-white p-8 shadow-xl">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">{{ $exam->title ?? $registration->exam->title ?? 'Olympiad' }}</h1>
            <p class="mt-2 text-sm text-slate-500">Status: <strong class="text-slate-800">{{ $registration->registrationStatusLabel() }}</strong></p>
        </div>
        <a href="{{ route('olympiad.status.check') }}" class="inline-flex items-center gap-2 rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
            <i class="bi bi-arrow-left"></i> Back
        </a>
    </div>

    <dl class="mt-6 grid gap-4 sm:grid-cols-2 text-sm">
        <div><dt class="text-slate-500">Name</dt><dd class="font-semibold">{{ $registration->name }}</dd></div>
        <div><dt class="text-slate-500">Phone</dt><dd class="font-semibold">{{ $registration->phone }}</dd></div>
        <div><dt class="text-slate-500">Registration No</dt><dd class="font-semibold font-mono text-blue-700">{{ $registration->registration_no ?: 'Pending payment' }}</dd></div>
        <div><dt class="text-slate-500">Payment</dt><dd class="font-semibold">{{ ucfirst(str_replace('_', ' ', $registration->payment_status)) }}</dd></div>
        <div><dt class="text-slate-500">Slot</dt><dd class="font-semibold">{{ $registration->slot?->name ?: 'Not assigned yet' }}</dd></div>
        @if($registration->slot?->start_at)
        <div><dt class="text-slate-500">Slot Time</dt><dd class="font-semibold">{{ $registration->slot->start_at->format('d M Y, h:i A') }}</dd></div>
        @endif
    </dl>

    <div class="mt-6 flex flex-wrap gap-3">
        @if($registration->canResumePayment())
            <a href="{{ route('olympiad.payment', $exam->registration_token) }}" class="inline-flex rounded-xl bg-amber-600 px-5 py-3 text-sm font-semibold text-white">Resume Payment</a>
        @endif
        @if($registration->isPaid())
            <a href="{{ route('student.login') }}" class="inline-flex rounded-xl bg-blue-600 px-5 py-3 text-sm font-semibold text-white">Student Login</a>
        @endif
    </div>
</div>
@endsection
