@extends('layouts.admin')

@section('title','Exams')

@section('content')

<div class="max-w-7xl mx-auto space-y-6">

    <!-- Page header -->
    <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
        <div class="flex flex-col gap-4">
            <h1 class="text-2xl font-semibold text-gray-800">Exams</h1>
            <div class="mobile-safe-scroll flex max-w-full items-center gap-1 overflow-x-auto rounded-2xl border border-gray-200 bg-white p-1 text-sm font-medium shadow-sm">
                <a href="{{ route('admin.exams.index', array_merge(request()->query(), ['filter' => null, 'page' => null])) }}" class="px-3 py-1 rounded-full transition-colors {{ !request('filter') ? 'bg-indigo-600 text-white shadow' : 'text-gray-600 hover:bg-gray-100' }}">All</a>
                <a href="{{ route('admin.exams.index', array_merge(request()->query(), ['filter' => 'live', 'page' => null])) }}" class="px-3 py-1 rounded-full transition-colors {{ request('filter') == 'live' ? 'bg-green-500 text-white shadow' : 'text-gray-600 hover:bg-gray-100' }}">Live</a>
                <a href="{{ route('admin.exams.index', array_merge(request()->query(), ['filter' => 'upcoming', 'page' => null])) }}" class="px-3 py-1 rounded-full transition-colors {{ request('filter') == 'upcoming' ? 'bg-yellow-500 text-white shadow' : 'text-gray-600 hover:bg-gray-100' }}">Upcoming</a>
                <a href="{{ route('admin.exams.index', array_merge(request()->query(), ['filter' => 'closed', 'page' => null])) }}" class="px-3 py-1 rounded-full transition-colors {{ request('filter') == 'closed' ? 'bg-red-500 text-white shadow' : 'text-gray-600 hover:bg-gray-100' }}">Closed</a>
            </div>
        </div>

        <a href="{{ route('admin.exams.create') }}"
            class="inline-flex items-center justify-center rounded-2xl bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-indigo-700">
            + Create Exam
        </a>
    </div>

    @if(session('success'))
        <div class="flex items-start gap-3 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
            <i class="bi bi-check-circle-fill mt-0.5 text-green-600"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    <div class="rounded-3xl border border-gray-200 bg-white shadow-sm">

        <div class="space-y-4 p-4 md:hidden">
            @forelse($exams as $exam)
                @php
                    $now = now();
                    $isLive = $exam->schedule && $now->between($exam->schedule->start_at, $exam->schedule->end_at);
                    $ready = ($exam->exam_type === 'mock' || $exam->schedule)
                        && $exam->hasQuestionsConfigured();
                    $map = [
                        'draft' => 'bg-gray-100 text-gray-700',
                        'published' => 'bg-green-100 text-green-700',
                        'closed' => 'bg-red-100 text-red-700',
                    ];
                @endphp
                <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <a href="{{ route('admin.exams.show',$exam->id) }}" class="block truncate text-base font-semibold text-indigo-700">
                                {{ $exam->title }}
                            </a>
                            <div class="mt-1 text-xs text-gray-500">{{ $exam->academic_session }}</div>
                        </div>
                        <span class="inline-flex shrink-0 items-center rounded-full px-3 py-1 text-xs font-semibold {{ $map[$exam->status] ?? 'bg-gray-100 text-gray-700' }}">
                            {{ ucfirst($exam->status) }}
                        </span>
                    </div>
                    @if($exam->schedule)
                        <div class="mt-1 flex justify-end">
                            @include('student.partials.exam-start-countdown', ['startAt' => $exam->schedule->start_at, 'variant' => 'caption'])
                        </div>
                    @endif

                    <div class="mt-4 grid grid-cols-2 gap-3 text-sm">
                        <div>
                            <div class="text-[11px] uppercase tracking-wide text-gray-400">Class</div>
                            <div class="mt-1 font-medium text-gray-800">Class {{ $exam->class }}</div>
                            <div class="text-xs text-gray-500">{{ $exam->subject }}</div>
                        </div>
                        <div>
                            <div class="text-[11px] uppercase tracking-wide text-gray-400">Marks</div>
                            <div class="mt-1 font-medium text-gray-800">{{ $exam->total_marks }} / {{ $exam->pass_marks }}</div>
                            <div class="text-xs text-gray-500">Total / Pass</div>
                        </div>
                    </div>

                    <div class="mt-4">
                        <div class="text-[11px] uppercase tracking-wide text-gray-400">Schedule</div>
                        @if($exam->exam_type === 'mock')
                            <div class="mt-1 text-sm font-medium text-gray-500">No schedule required</div>
                        @elseif($exam->schedule)
                            <div class="mt-1 text-sm font-medium text-gray-800">{{ $exam->schedule->start_at->format('d M Y H:i') }}</div>
                            <div class="text-xs text-gray-500">to {{ $exam->schedule->end_at->format('d M Y H:i') }}</div>
                        @else
                            <div class="mt-1 text-sm font-medium text-red-600">Not scheduled</div>
                        @endif
                    </div>

                    <div class="mt-4">
                        @include('admin.exams.partials.row-actions', ['exam' => $exam, 'align' => 'left'])
                    </div>
                </div>
            @empty
                <div class="rounded-2xl border border-dashed border-slate-300 px-4 py-10 text-center text-gray-500">
                    No exams created yet.
                </div>
            @endforelse
        </div>

        <div class="hidden md:block">

            <table class="min-w-full text-sm">

                <thead class="bg-gray-50 text-xs uppercase text-gray-600">
                    <tr>
                        <th class="px-5 py-3 text-left">#</th>
                        <th class="px-5 py-3 text-left">Exam</th>
                        <th class="px-5 py-3 text-left">Class / Subject</th>
                        <th class="px-5 py-3 text-left">Schedule</th>
                        <th class="px-5 py-3 text-left">Total Marks</th>
                        <th class="px-5 py-3 text-left">Pass Marks</th>
                        <th class="px-5 py-3 text-left">Status</th>
                        <th class="px-5 py-3 text-right">Actions</th>
                    </tr>
                </thead>

                <tbody class="divide-y">

                    @forelse($exams as $exam)

                    <tr class="hover:bg-gray-50">

                        <td class="px-5 py-3">
                            {{ $loop->iteration }}
                        </td>

                        <td class="px-5 py-3">
                            <a href="{{ route('admin.exams.show',$exam->id) }}"
                                class="font-medium text-indigo-700 hover:underline">
                                {{ $exam->title }}
                            </a>

                            <div class="text-xs text-gray-500">
                                {{ $exam->academic_session }}
                            </div>
                        </td>

                        <td class="px-5 py-3">
                            <div class="text-gray-800">
                                Class {{ $exam->class }}
                            </div>
                            <div class="text-xs text-gray-500">
                                {{ $exam->subject }}
                            </div>
                        </td>

                        <td class="px-5 py-3 text-sm text-gray-600">

                            @if($exam->exam_type === 'mock')

                            <span class="text-gray-400">-</span>

                            @elseif($exam->schedule)

                            <div>
                                {{ $exam->schedule->start_at->format('d M Y H:i') }}
                            </div>
                            <div class="text-xs text-gray-500">
                                to {{ $exam->schedule->end_at->format('d M Y H:i') }}
                            </div>

                            @else

                            <span class="text-xs text-red-600 font-medium">
                                Not scheduled
                            </span>

                            @endif

                        </td>


                        <td class="px-5 py-3">
                            {{ $exam->total_marks }}
                        </td>
                        <td class="px-5 py-3">
                            {{ $exam->pass_marks }}
                        </td>

                        <td class="px-5 py-3">
                            @php
                            $map = [
                            'draft' => 'bg-gray-100 text-gray-700',
                            'published' => 'bg-green-100 text-green-700',
                            'closed' => 'bg-red-100 text-red-700',
                            ];
                            @endphp

                            <span
                                class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold {{ $map[$exam->status] ?? 'bg-gray-100 text-gray-700' }}">
                                {{ ucfirst($exam->status) }}
                            </span>
                            @if($exam->schedule)
                                <div class="mt-1">
                                    @include('student.partials.exam-start-countdown', ['startAt' => $exam->schedule->start_at, 'variant' => 'caption'])
                                </div>
                            @endif
                        </td>

                        <td class="relative px-5 py-3 text-right">
                            <div class="flex items-center justify-end gap-2">
                                @if($exam->status === 'published')
                                    <a href="{{ route('admin.exams.monitor', $exam->id) }}"
                                        class="inline-flex items-center gap-1 rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-700">
                                        <i class="bi bi-camera-video"></i> Monitor
                                    </a>
                                @endif
                                @include('admin.exams.partials.row-actions', ['exam' => $exam, 'align' => 'right'])
                            </div>
                        </td>

                    </tr>

                    @empty

                    <tr>
                        <td colspan="7" class="px-6 py-10 text-center text-gray-500">
                            No exams created yet.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 py-3 border-t">
            {{ $exams->withQueryString()->links() }}
        </div>
    </div>
</div>
@endsection
