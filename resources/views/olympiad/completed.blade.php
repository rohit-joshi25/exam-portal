@extends('olympiad.layout')

@section('title', 'Already Registered')

@section('content')
<div class="rounded-3xl border border-green-200 bg-white p-8 shadow-xl">
    <h1 class="text-2xl font-bold text-slate-900">You are already registered</h1>
    <p class="mt-3 text-slate-600">
        Your form for <strong>{{ $exam->title }}</strong> is already submitted.
        @if($resume->registration_no)
            Registration No: <strong>{{ $resume->registration_no }}</strong>
        @endif
    </p>
    <p class="mt-4 text-sm text-slate-600">
        Slot details will be sent to your email and phone via SMS once your slot is assigned.
    </p>
    <a href="{{ route('olympiad.status', $resume->resume_token) }}" class="mt-6 inline-flex rounded-xl bg-blue-600 px-5 py-3 text-sm font-semibold text-white">View Registration Status</a>
</div>
@endsection
