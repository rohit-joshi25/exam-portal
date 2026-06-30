@extends('olympiad.layout')

@section('title', 'Check Registration Status')

@section('content')
<div class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-2xl">
    <div class="bg-gradient-to-r from-indigo-900 via-blue-900 to-slate-900 px-6 py-10 text-white sm:px-8">
        <p class="text-xs font-semibold uppercase tracking-[0.25em] text-blue-200">Olympiad</p>
        <h1 class="mt-3 text-3xl font-bold tracking-tight">Check Registration Status</h1>
        <p class="mt-2 max-w-xl text-sm text-blue-100">Enter the registration number and mobile number you used during olympiad registration.</p>
    </div>

    <div class="p-6 sm:p-8">
        <form method="POST" action="{{ route('olympiad.status.check.submit') }}" class="mx-auto max-w-xl space-y-5">
            @csrf
            <div>
                <label class="field-label">Registration Number <span class="text-red-500">*</span></label>
                <input type="text" name="registration_no" value="{{ old('registration_no') }}" required class="field-input" placeholder="e.g. OLM-13-2026-00001" autofocus>
            </div>
            <div>
                <label class="field-label">Registered Mobile <span class="text-red-500">*</span></label>
                <input type="tel" name="phone" value="{{ old('phone') }}" required class="field-input" placeholder="10-digit mobile" maxlength="10">
            </div>
            <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-blue-600 px-6 py-3 text-sm font-semibold text-white hover:bg-blue-700">
                <i class="bi bi-search"></i> Check Status
            </button>
        </form>

        <div class="mt-8 flex flex-wrap items-center justify-center gap-4 border-t border-slate-200 pt-6 text-sm">
            <a href="{{ route('welcome') }}" class="font-semibold text-slate-600 hover:text-slate-900"><i class="bi bi-house"></i> Home</a>
            <span class="text-slate-300">|</span>
            <a href="{{ route('student.login') }}" class="font-semibold text-blue-700 hover:text-blue-800"><i class="bi bi-box-arrow-in-right"></i> Student Login</a>
        </div>
    </div>
</div>
@endsection
