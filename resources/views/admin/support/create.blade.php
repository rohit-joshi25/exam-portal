@extends('layouts.admin')

@section('title', 'My Tickets')

@section('content')
<div class="mx-auto max-w-5xl">
    <div class="mb-6">
        <h1 class="text-2xl font-bold tracking-tight text-gray-900">My Tickets</h1>
        <p class="mt-1 text-sm text-gray-500">This ticket goes to Platform Support. Their team will pick it up and resolve it.</p>
    </div>
    @include('partials.support-flash')

    <form method="POST" action="{{ route('admin.support.store') }}" enctype="multipart/form-data" class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-lg">
        @csrf
        <div class="border-b border-gray-100 bg-slate-50 px-6 py-4 sm:px-8">
            <h2 class="text-base font-semibold text-gray-900">Ticket details</h2>
            <p class="mt-0.5 text-sm text-gray-500">Please fill in the details below. Platform Support will receive this ticket.</p>
        </div>

        <div class="space-y-5 px-6 py-6 sm:px-8">
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <div>
                    <label class="mb-1.5 block text-sm font-semibold text-gray-800">Category <span class="text-red-500">*</span></label>
                    <select name="category" class="w-full rounded-xl border-2 border-gray-200 bg-gray-50 px-4 py-2.5 text-sm text-gray-900 shadow-sm focus:border-blue-500 focus:bg-white focus:ring-2 focus:ring-blue-500" required>
                        <option value="">--None--</option>
                        <option value="platform" @selected(old('category') === 'platform')>Platform</option>
                        <option value="exam" @selected(old('category') === 'exam')>Exam</option>
                        <option value="registration_payment" @selected(old('category') === 'registration_payment')>Registration / payment</option>
                        <option value="account" @selected(old('category') === 'account')>Account</option>
                        <option value="other" @selected(old('category') === 'other')>Other</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1.5 block text-sm font-semibold text-gray-800">Priority</label>
                    <select name="priority" class="w-full rounded-xl border-2 border-gray-200 bg-gray-50 px-4 py-2.5 text-sm text-gray-900 shadow-sm focus:border-blue-500 focus:bg-white focus:ring-2 focus:ring-blue-500">
                        <option value="normal" @selected(old('priority', 'normal') === 'normal')>Normal</option>
                        <option value="high" @selected(old('priority') === 'high')>High</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="mb-1.5 block text-sm font-semibold text-gray-800">Subject <span class="text-red-500">*</span></label>
                <input name="subject" value="{{ old('subject') }}" placeholder="Enter the ticket subject" class="w-full rounded-xl border-2 border-gray-200 bg-gray-50 px-4 py-2.5 text-sm text-gray-900 shadow-sm focus:border-blue-500 focus:bg-white focus:ring-2 focus:ring-blue-500" required maxlength="180">
            </div>
            <div>
                <label class="mb-1.5 block text-sm font-semibold text-gray-800">Description <span class="text-red-500">*</span></label>
                <textarea name="body" rows="7" placeholder="Please explain your query..." class="w-full rounded-xl border-2 border-gray-200 bg-gray-50 px-4 py-3 text-sm text-gray-900 shadow-sm focus:border-blue-500 focus:bg-white focus:ring-2 focus:ring-blue-500" required maxlength="5000">{{ old('body') }}</textarea>
            </div>
            <div x-data="{ attach: false }">
                <label class="flex items-center gap-3 rounded-xl border border-gray-200 bg-slate-50 px-4 py-3 text-sm text-gray-800">
                    <input type="checkbox" x-model="attach" class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                    <span>Do you want to attach related files/screenshots?</span>
                </label>
                <div x-show="attach" x-cloak class="mt-3 space-y-2">
                    <input type="file" name="files[]" multiple accept=".jpg,.jpeg,.png,.webp,.pdf,image/jpeg,image/png,image/webp,application/pdf" class="block w-full text-sm text-gray-700 file:mr-3 file:rounded-lg file:border-0 file:bg-blue-50 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-blue-700 hover:file:bg-blue-100">
                    <p class="text-xs text-gray-500">Up to 3 files. JPG, PNG, WEBP, or PDF. Max 4 MB each.</p>
                </div>
            </div>
        </div>

        <div class="flex items-center justify-end gap-3 border-t border-gray-100 bg-slate-50 px-6 py-4 sm:px-8">
            <a href="{{ route('admin.support.index') }}" class="rounded-xl border border-gray-300 bg-white px-5 py-2.5 text-sm font-semibold text-gray-700 shadow-sm hover:bg-gray-50">Cancel</a>
            <button class="rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-blue-700">Submit</button>
        </div>
    </form>
</div>
@endsection
