@extends('olympiad.layout')

@section('title', 'Registration Successful')

@section('content')
<div class="rounded-3xl border border-green-200 bg-white p-8 text-center shadow-xl">
    <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-full bg-green-100 text-3xl text-green-600">
        <i class="bi bi-check2-circle"></i>
    </div>
    <h1 class="text-2xl font-bold text-slate-900">Registration Successful</h1>
    <p class="mt-2 text-slate-600">{{ $exam->title }}</p>
    @if($registration->registration_no)
        <p class="mt-4 text-sm text-slate-500">Registration Number</p>
        <p class="text-2xl font-bold font-mono text-blue-700">{{ $registration->registration_no }}</p>
        <p class="mt-2 text-sm text-slate-500">Save this number to check your status anytime.</p>
    @endif

    @if($newAccount ?? false)
        <div class="mx-auto mt-6 max-w-lg rounded-2xl border border-blue-200 bg-blue-50 px-5 py-4 text-left text-sm text-blue-900">
            <p class="font-semibold"><i class="bi bi-envelope-check"></i> Login details sent</p>
            <p class="mt-1 text-blue-800">Your student login email and temporary password have been sent to your mobile (SMS) and email. You must change your password on first login.</p>
        </div>
    @else
        <p class="mt-6 text-sm text-slate-600">
            Registration confirmation has been sent to your mobile and email.
        </p>
    @endif

    <p class="mt-4 text-sm text-slate-600">
        Your exam slot will be assigned by the organizer. Slot details will be sent via SMS and email.
    </p>

    <div class="mt-6 flex flex-col gap-3 sm:flex-row sm:justify-center">
        <a href="{{ route('olympiad.status', $registration->resume_token) }}" class="rounded-xl border border-slate-300 px-5 py-3 text-sm font-semibold text-slate-700">View Status</a>
        <a href="{{ route('student.login') }}" class="rounded-xl bg-blue-600 px-5 py-3 text-sm font-semibold text-white">Student Login</a>
    </div>
</div>
@endsection
