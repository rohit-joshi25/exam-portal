@extends('layouts.student')

@section('title', 'Study Materials')

@section('content')
<div class="mx-auto max-w-7xl space-y-8">
    @include('student.partials.page-hero', [
        'badge' => 'Learning',
        'icon' => 'bi-journal-bookmark',
        'title' => 'Study Materials',
        'description' => 'Access lessons, notes, and learning resources assigned to your class.',
    ])

    @if(!student_user()->grade || trim(student_user()->grade) === '')
        <div class="flex items-start gap-4 rounded-2xl border border-rose-200 bg-rose-50 px-5 py-4 text-sm text-rose-900">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-rose-100 text-rose-600">
                <i class="bi bi-exclamation-triangle-fill"></i>
            </div>
            <div>
                <p class="font-semibold">Class not assigned</p>
                <p class="mt-1 text-rose-800/80">Your profile does not have a class yet. Contact your institution administrator to unlock study materials.</p>
            </div>
        </div>
    @else
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @forelse($classes as $class)
                <a href="{{ route('student.elearning.class', $class->class_id) }}"
                    class="group overflow-hidden rounded-3xl border border-gray-100 bg-white shadow-sm transition hover:-translate-y-1 hover:border-indigo-100 hover:shadow-lg">
                    <div class="bg-gradient-to-br from-indigo-600 to-blue-700 px-6 py-8 text-white">
                        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-indigo-100">Your Class</p>
                        <h2 class="mt-2 text-3xl font-black">Class {{ $class->class_id }}</h2>
                    </div>
                    <div class="flex items-center justify-between px-6 py-4">
                        <span class="text-sm font-medium text-gray-600">Open lessons & resources</span>
                        <span class="inline-flex h-9 w-9 items-center justify-center rounded-full bg-indigo-50 text-indigo-600 transition group-hover:bg-indigo-600 group-hover:text-white">
                            <i class="bi bi-arrow-right"></i>
                        </span>
                    </div>
                </a>
            @empty
                <div class="col-span-full rounded-3xl border border-dashed border-gray-200 bg-white px-6 py-14 text-center shadow-sm">
                    <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-2xl bg-amber-50 text-2xl text-amber-500">
                        <i class="bi bi-journal-x"></i>
                    </div>
                    <h3 class="text-lg font-semibold text-gray-900">No content published yet</h3>
                    <p class="mx-auto mt-2 max-w-md text-sm text-gray-500">Study materials for Class {{ student_user()->grade }} will appear here when your teachers upload them.</p>
                </div>
            @endforelse
        </div>
    @endif
</div>
@endsection
