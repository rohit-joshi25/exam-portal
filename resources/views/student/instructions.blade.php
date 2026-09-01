@extends('layouts.student')

@section('title', 'Exam Instructions')

@section('content')
<div class="mx-auto max-w-7xl space-y-8">
    @include('student.partials.page-hero', [
        'badge' => 'Before You Begin',
        'icon' => 'bi-shield-check',
        'title' => 'Exam Instructions & Guidelines',
        'description' => 'Review platform-wide and institution-specific rules before starting any proctored or scheduled assessment.',
    ])

    <div class="grid gap-6 lg:grid-cols-2">
        <section class="overflow-hidden rounded-3xl border border-gray-100 bg-white shadow-sm">
            <div class="border-b border-indigo-100 bg-gradient-to-r from-indigo-50 via-white to-white px-6 py-5">
                <div class="flex items-center gap-3">
                    <div class="flex h-11 w-11 items-center justify-center rounded-2xl bg-indigo-600 text-white shadow-lg shadow-indigo-200">
                        <i class="bi bi-globe2 text-lg"></i>
                    </div>
                    <div>
                        <h2 class="text-lg font-bold text-gray-900">Platform Guidelines</h2>
                        <p class="text-sm text-gray-500">General rules for all candidates on this system.</p>
                    </div>
                </div>
            </div>
            <div class="p-6">
                @if(!empty($generalInstructions))
                    <div class="prose prose-sm max-w-none text-gray-600">
                        {!! $generalInstructions !!}
                    </div>
                @else
                    <div class="rounded-2xl border border-dashed border-gray-200 bg-gray-50 px-5 py-8 text-center">
                        <i class="bi bi-file-text text-3xl text-gray-300"></i>
                        <p class="mt-3 text-sm text-gray-500">No general instructions have been published yet.</p>
                    </div>
                @endif
            </div>
        </section>

        <section class="overflow-hidden rounded-3xl border border-gray-100 bg-white shadow-sm">
            <div class="border-b border-blue-100 bg-gradient-to-r from-blue-50 via-white to-white px-6 py-5">
                <div class="flex items-center gap-3">
                    <div class="flex h-11 w-11 items-center justify-center rounded-2xl bg-blue-600 text-white shadow-lg shadow-blue-200">
                        <i class="bi bi-building text-lg"></i>
                    </div>
                    <div>
                        <h2 class="text-lg font-bold text-gray-900">{{ $school?->name ?? 'Institution' }} Instructions</h2>
                        <p class="text-sm text-gray-500">Institution-specific policies and exam conduct rules.</p>
                    </div>
                </div>
            </div>
            <div class="p-6">
                @if(!empty($schoolInstructions))
                    <div class="prose prose-sm max-w-none text-gray-600">
                        {!! $schoolInstructions !!}
                    </div>
                @else
                    <div class="rounded-2xl border border-dashed border-gray-200 bg-gray-50 px-5 py-8 text-center">
                        <i class="bi bi-building text-3xl text-gray-300"></i>
                        <p class="mt-3 text-sm text-gray-500">Your institution has not added custom instructions yet.</p>
                    </div>
                @endif
            </div>
        </section>
    </div>

    <section class="rounded-3xl border border-amber-100 bg-amber-50/80 p-6">
        <h3 class="flex items-center gap-2 text-base font-bold text-amber-950">
            <i class="bi bi-list-check text-amber-600"></i>
            Recommended pre-exam checklist
        </h3>
        <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <a href="{{ route('student.system.check') }}" class="rounded-2xl border border-amber-100 bg-white/80 px-4 py-3 text-sm text-amber-950 transition hover:bg-white">
                <span class="font-semibold">1. Run system check</span>
                <span class="mt-1 block text-xs text-amber-900/70">Camera, mic, browser, network</span>
            </a>
            <a href="{{ route('student.instructions') }}" class="rounded-2xl border border-amber-100 bg-white/80 px-4 py-3 text-sm text-amber-950 transition hover:bg-white">
                <span class="font-semibold">2. Read instructions</span>
                <span class="mt-1 block text-xs text-amber-900/70">Platform and institution rules</span>
            </a>
            <a href="{{ route('student.exams.index') }}" class="rounded-2xl border border-amber-100 bg-white/80 px-4 py-3 text-sm text-amber-950 transition hover:bg-white">
                <span class="font-semibold">3. Confirm schedule</span>
                <span class="mt-1 block text-xs text-amber-900/70">Check exam date and duration</span>
            </a>
            <a href="{{ route('student.profile') }}" class="rounded-2xl border border-amber-100 bg-white/80 px-4 py-3 text-sm text-amber-950 transition hover:bg-white">
                <span class="font-semibold">4. Verify profile</span>
                <span class="mt-1 block text-xs text-amber-900/70">Name, class, and photo</span>
            </a>
        </div>
    </section>
</div>
@endsection
