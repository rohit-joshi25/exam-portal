@extends('layouts.student')

@section('title', 'Class ' . $class . ' Lessons')

@section('content')
<div class="mx-auto max-w-7xl space-y-6">
    <nav class="flex items-center gap-2 text-sm text-gray-500">
        <a href="{{ route('student.elearning') }}" class="font-medium text-indigo-600 hover:text-indigo-700">Study Materials</a>
        <i class="bi bi-chevron-right text-xs"></i>
        <span class="text-gray-800">Class {{ $class }}</span>
    </nav>

    @include('student.partials.page-hero', [
        'badge' => 'Class ' . $class,
        'icon' => 'bi-book',
        'title' => 'Lesson Library',
        'description' => 'Read lesson content, watch videos, and download notes shared by your institution.',
    ])

    @if(!auth()->user()->grade || trim(auth()->user()->grade) === '')
        <div class="rounded-2xl border border-rose-200 bg-rose-50 px-5 py-4 text-sm text-rose-900">
            Your class has not been assigned. Please contact your administrator.
        </div>
    @else
        <div class="space-y-6">
            @forelse($lessons as $lesson)
                <article class="overflow-hidden rounded-3xl border border-gray-100 bg-white shadow-sm">
                    <div class="border-b border-gray-100 bg-gradient-to-r from-indigo-600 to-blue-700 px-6 py-5 text-white">
                        <div class="flex flex-col gap-3 md:flex-row md:items-end md:justify-between">
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-indigo-100">Topic</p>
                                <h2 class="mt-1 text-2xl font-bold">{{ $lesson->topic }}</h2>
                            </div>
                            @if($lesson->sub_topic)
                                <div class="md:text-right">
                                    <p class="text-xs font-semibold uppercase tracking-[0.2em] text-indigo-100">Sub-topic</p>
                                    <p class="mt-1 text-lg font-medium">{{ $lesson->sub_topic }}</p>
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="grid gap-8 p-6 lg:grid-cols-[minmax(0,1.1fr)_minmax(300px,0.9fr)]">
                        <div>
                            <h3 class="mb-4 flex items-center gap-2 text-base font-bold text-gray-900">
                                <span class="h-6 w-1 rounded bg-indigo-600"></span>
                                Lesson Content
                            </h3>
                            <div class="prose prose-sm max-w-none text-gray-700">
                                {!! $lesson->content !!}
                            </div>
                        </div>

                        <aside>
                            <h3 class="mb-4 flex items-center gap-2 text-base font-bold text-gray-900">
                                <span class="h-6 w-1 rounded bg-orange-500"></span>
                                Videos &amp; notes
                            </h3>
                            @include('student.elearning.partials.lesson-resources', ['lesson' => $lesson])
                        </aside>
                    </div>
                </article>
            @empty
                <div class="rounded-3xl border border-dashed border-gray-200 bg-white px-6 py-14 text-center shadow-sm">
                    <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-2xl bg-amber-50 text-2xl text-amber-500">
                        <i class="bi bi-journal-x"></i>
                    </div>
                    <h3 class="text-lg font-semibold text-gray-900">No lessons available yet</h3>
                    <p class="mx-auto mt-2 max-w-md text-sm text-gray-500">Your teachers have not published content for this class. Please check back later.</p>
                </div>
            @endforelse
        </div>
    @endif
</div>
@endsection
