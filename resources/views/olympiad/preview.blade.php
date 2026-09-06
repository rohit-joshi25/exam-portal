@extends('olympiad.layout')

@section('title', 'Preview Registration')

@php
    $genderLabels = ['male' => 'Male', 'female' => 'Female', 'other' => 'Other'];
    $relationLabels = ['father' => 'Father', 'mother' => 'Mother', 'guardian' => 'Guardian'];
@endphp

@section('content')
<div class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-2xl">
    <div class="border-b border-slate-200 bg-slate-50 px-6 py-5 sm:px-8">
        <div class="mb-3 flex items-center gap-3 text-sm">
            <span class="flex h-8 w-8 items-center justify-center rounded-full bg-blue-600 text-xs font-bold text-white">2</span>
            <span class="font-semibold text-slate-900">Preview & Confirm</span>
        </div>
        <h1 class="text-2xl font-bold text-slate-900">Review your registration</h1>
        <p class="mt-1 text-sm text-slate-500">Verify all details before proceeding to payment.</p>
    </div>

    <div class="space-y-6 p-6 sm:p-8">
        <section class="rounded-2xl border border-slate-200 p-5">
            <h2 class="mb-4 text-sm font-bold uppercase tracking-wide text-slate-500">Student</h2>
            <dl class="grid gap-4 sm:grid-cols-2 text-sm">
                <div><dt class="text-slate-500">Full Name</dt><dd class="font-semibold text-slate-900">{{ $registration->name }}</dd></div>
                <div><dt class="text-slate-500">Date of Birth</dt><dd class="font-semibold text-slate-900">{{ $registration->formValue('date_of_birth') ? \Carbon\Carbon::parse($registration->formValue('date_of_birth'))->format('d M Y') : '—' }}</dd></div>
                <div><dt class="text-slate-500">Gender</dt><dd class="font-semibold text-slate-900">{{ $genderLabels[$registration->formValue('gender')] ?? '—' }}</dd></div>
                <div><dt class="text-slate-500">Class</dt><dd class="font-semibold text-slate-900">{{ $registration->grade ?: '—' }}</dd></div>
                <div class="sm:col-span-2"><dt class="text-slate-500">Institution</dt><dd class="font-semibold text-slate-900">{{ $registration->school_name ?: '—' }}</dd></div>
            </dl>
        </section>

        <section class="rounded-2xl border border-slate-200 p-5">
            <h2 class="mb-4 text-sm font-bold uppercase tracking-wide text-slate-500">Parent / Guardian</h2>
            <dl class="grid gap-4 sm:grid-cols-2 text-sm">
                <div><dt class="text-slate-500">Name</dt><dd class="font-semibold text-slate-900">{{ $registration->formValue('parent_name') ?: '—' }}</dd></div>
                <div><dt class="text-slate-500">Relation</dt><dd class="font-semibold text-slate-900">{{ $relationLabels[$registration->formValue('parent_relation')] ?? '—' }}</dd></div>
                <div><dt class="text-slate-500">Mobile</dt><dd class="font-semibold text-slate-900">{{ $registration->formValue('parent_phone') ?: '—' }}</dd></div>
                <div><dt class="text-slate-500">Email</dt><dd class="font-semibold text-slate-900">{{ $registration->formValue('parent_email') ?: '—' }}</dd></div>
            </dl>
        </section>

        <section class="rounded-2xl border border-slate-200 p-5">
            <h2 class="mb-4 text-sm font-bold uppercase tracking-wide text-slate-500">Contact & Address</h2>
            <dl class="grid gap-4 sm:grid-cols-2 text-sm">
                <div><dt class="text-slate-500">Student Mobile</dt><dd class="font-semibold text-slate-900">{{ $registration->phone }}</dd></div>
                <div><dt class="text-slate-500">Student Email</dt><dd class="font-semibold text-slate-900">{{ $registration->email ?: '—' }}</dd></div>
                <div class="sm:col-span-2"><dt class="text-slate-500">Address</dt><dd class="font-semibold text-slate-900">{{ $registration->formValue('address') ?: '—' }}</dd></div>
                <div><dt class="text-slate-500">City</dt><dd class="font-semibold text-slate-900">{{ $registration->city ?: '—' }}</dd></div>
                <div><dt class="text-slate-500">State</dt><dd class="font-semibold text-slate-900">{{ $registration->state ?: '—' }}</dd></div>
                <div><dt class="text-slate-500">PIN Code</dt><dd class="font-semibold text-slate-900">{{ $registration->formValue('pincode') ?: '—' }}</dd></div>
            </dl>
        </section>

        <div class="rounded-2xl bg-blue-50 px-5 py-4">
            <p class="text-sm text-slate-600">Registration Fee</p>
            <p class="text-2xl font-bold text-blue-700">₹{{ number_format($registration->amount, 2) }}</p>
        </div>

        <form method="POST" action="{{ route('olympiad.preview.confirm', $exam->registration_token) }}" class="space-y-4 border-t border-slate-200 pt-4">
            @csrf
            <label class="flex items-start gap-3 text-sm text-slate-700">
                <input type="checkbox" name="terms" value="1" required class="mt-1 rounded border-slate-300">
                <span>I confirm that the above details are correct. I understand that slot assignment will be communicated via SMS and email after payment.</span>
            </label>
            @error('terms')<p class="text-sm text-red-600">{{ $message }}</p>@enderror

            <div class="flex flex-col gap-3 sm:flex-row sm:justify-between">
                <a href="{{ route('olympiad.register', $exam->registration_token) }}" class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-300 px-5 py-3 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                    <i class="bi bi-pencil"></i> Edit Details
                </a>
                <button type="submit"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600 px-5 py-3 text-sm font-semibold text-white hover:bg-blue-700">
                    Proceed to Payment <i class="bi bi-credit-card"></i>
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
