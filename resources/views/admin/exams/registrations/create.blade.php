@extends('layouts.admin')

@section('title', 'Manual Registration')

@section('content')
<div class="max-w-3xl admin-form-card">
    <div class="admin-form-card-header">
        <h1 class="admin-form-card-title">Manual Register — {{ $exam->title }}</h1>
    </div>
    <form method="POST" action="{{ route('admin.exams.registrations.store', $exam->id) }}" class="admin-form-section space-y-4">
        @csrf
        @include('admin.exams.registrations._form', ['registration' => null])
        <label class="flex items-center gap-2 text-sm text-gray-600">
            <input type="checkbox" checked disabled>
            Payment will be marked as done automatically
        </label>
        <button class="admin-btn-primary">Register Student</button>
    </form>
</div>
@endsection
