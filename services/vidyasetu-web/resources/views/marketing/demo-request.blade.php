@extends('layouts.marketing')

@section('title', 'Request a Demo — Vidyasetu')

@section('content')
<section class="mx-auto max-w-xl">
    <h1 class="display text-3xl font-bold text-slate-900">Request a Demo</h1>
    <p class="mt-2 text-sm text-slate-600">Tell us about your institution. We’ll follow up by email — no payment details required.</p>

    <form method="post" action="{{ route('request.demo.store') }}" class="mt-8 space-y-4 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        @csrf
        <div>
            <label class="block text-sm font-medium text-slate-700" for="name">Name</label>
            <input id="name" name="name" value="{{ old('name') }}" required maxlength="255"
                   class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-teal-600 focus:outline-none focus:ring-1 focus:ring-teal-600">
            @error('name')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="block text-sm font-medium text-slate-700" for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required maxlength="255"
                   class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-teal-600 focus:outline-none focus:ring-1 focus:ring-teal-600">
            @error('email')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="block text-sm font-medium text-slate-700" for="institution">Institution</label>
            <input id="institution" name="institution" value="{{ old('institution') }}" required maxlength="255"
                   class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-teal-600 focus:outline-none focus:ring-1 focus:ring-teal-600">
            @error('institution')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="block text-sm font-medium text-slate-700" for="phone">Phone (optional)</label>
                <input id="phone" name="phone" value="{{ old('phone') }}" maxlength="20"
                       class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-teal-600 focus:outline-none focus:ring-1 focus:ring-teal-600">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700" for="role">Role (optional)</label>
                <input id="role" name="role" value="{{ old('role') }}" maxlength="100"
                       class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-teal-600 focus:outline-none focus:ring-1 focus:ring-teal-600">
            </div>
        </div>
        <div>
            <label class="block text-sm font-medium text-slate-700" for="message">Message (optional)</label>
            <textarea id="message" name="message" rows="4" maxlength="2000"
                      class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-teal-600 focus:outline-none focus:ring-1 focus:ring-teal-600">{{ old('message') }}</textarea>
        </div>
        <button type="submit" class="w-full rounded-xl bg-teal-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-teal-500">
            Submit request
        </button>
    </form>
</section>
@endsection
