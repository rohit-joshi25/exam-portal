@extends('layouts.student')

@section('title', 'New ticket')

@section('content')
<div class="mx-auto max-w-xl space-y-6">
    <h1 class="text-2xl font-semibold text-gray-800">New support ticket</h1>
    @include('partials.support-flash')
    <form method="POST" action="{{ route('student.support.store') }}" class="space-y-4 rounded-3xl border border-gray-200 bg-white p-6 shadow-sm">
        @csrf
        <div>
            <label class="text-sm font-medium text-gray-700">Category</label>
            <select name="category" class="mt-1 w-full rounded-xl border-gray-300 text-sm" required>
                <option value="exam">Exam</option>
                <option value="registration_payment">Registration / payment</option>
                <option value="account">Account</option>
                <option value="other">Other</option>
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
            <a href="{{ route('student.support.index') }}" class="rounded-xl border px-4 py-2 text-sm text-gray-700">Cancel</a>
            <button class="rounded-xl bg-indigo-600 px-4 py-2 text-sm font-medium text-white">Submit</button>
        </div>
    </form>
</div>
@endsection
