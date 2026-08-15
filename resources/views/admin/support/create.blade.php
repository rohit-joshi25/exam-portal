@extends('layouts.admin')

@section('title', 'Raise to superadmin')

@section('content')
<div class="max-w-xl mx-auto space-y-6">
    <h1 class="text-2xl font-semibold text-gray-800">Raise ticket to superadmin</h1>
    @include('partials.support-flash')
    <form method="POST" action="{{ route('admin.support.store') }}" class="space-y-4 rounded-3xl border border-gray-200 bg-white p-6 shadow-sm">
        @csrf
        <div>
            <label class="text-sm font-medium text-gray-700">Category</label>
            <select name="category" class="mt-1 w-full rounded-xl border-gray-300 text-sm" required>
                <option value="platform">Platform</option>
                <option value="exam">Exam</option>
                <option value="registration_payment">Registration / payment</option>
                <option value="account">Account</option>
                <option value="other">Other</option>
            </select>
        </div>
        <div>
            <label class="text-sm font-medium text-gray-700">Priority</label>
            <select name="priority" class="mt-1 w-full rounded-xl border-gray-300 text-sm">
                <option value="normal">Normal</option>
                <option value="high">High</option>
            </select>
        </div>
        <div>
            <label class="text-sm font-medium text-gray-700">Subject</label>
            <input name="subject" value="{{ old('subject') }}" class="mt-1 w-full rounded-xl border-gray-300 text-sm" required maxlength="180">
        </div>
        <div>
            <label class="text-sm font-medium text-gray-700">Message</label>
            <textarea name="body" rows="6" class="mt-1 w-full rounded-xl border-gray-300 text-sm" required maxlength="5000">{{ old('body') }}</textarea>
        </div>
        <div class="flex justify-end gap-3">
            <a href="{{ route('admin.support.index') }}" class="rounded-xl border px-4 py-2 text-sm text-gray-700">Cancel</a>
            <button class="rounded-xl bg-indigo-600 px-4 py-2 text-sm font-medium text-white">Submit</button>
        </div>
    </form>
</div>
@endsection
