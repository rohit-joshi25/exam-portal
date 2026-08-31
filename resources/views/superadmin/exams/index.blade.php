@extends('layouts.superadmin')

@section('title', 'All Exams')

@section('content')
@php
    $statusMeta = function ($exam): array {
        return match (strtolower((string) ($exam->status ?? ''))) {
            'published' => ['label' => 'Published', 'class' => 'bg-emerald-100 text-emerald-800 ring-emerald-600/20'],
            'closed' => ['label' => 'Closed', 'class' => 'bg-red-100 text-red-800 ring-red-600/20'],
            'draft' => ['label' => 'Draft', 'class' => 'bg-slate-100 text-slate-700 ring-slate-500/20'],
            default => ['label' => ucfirst((string) ($exam->status ?: 'Unknown')), 'class' => 'bg-gray-100 text-gray-700 ring-gray-500/20'],
        };
    };
    $typeLabel = fn ($type) => match (strtolower((string) $type)) {
        'mock' => 'Practice',
        'term' => 'Term',
        'olympiad' => 'Olympiad',
        default => $type ? ucfirst((string) $type) : '—',
    };
    $filterQuery = fn (array $extra = []) => array_filter(array_merge(request()->except('page'), $extra), fn ($v) => $v !== null && $v !== '');
@endphp
<div class="max-w-7xl mx-auto">
    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">All Exams</h1>
            <p class="mt-1 text-sm text-gray-500">Platform-wide exam inventory, monitoring, and force-close controls.</p>
        </div>
        <a href="{{ route('superadmin.exams.violation-summary') }}"
           class="inline-flex items-center rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
            Violation summary
        </a>
    </div>

    @include('superadmin.exams.partials.exam-control-nav')

    @if(session('success'))
        <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ session('error') }}</div>
    @endif

    <div class="mb-5 grid grid-cols-2 gap-3 lg:grid-cols-3 xl:grid-cols-6">
        <a href="{{ route('superadmin.exams.index') }}" class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm hover:border-slate-400">
            <p class="text-xs text-gray-500">Total</p>
            <p class="mt-1 text-xl font-bold text-gray-900">{{ number_format($summary['total'] ?? 0) }}</p>
        </a>
        <a href="{{ route('superadmin.exams.index', ['filter' => 'live']) }}" class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm hover:border-slate-400">
            <p class="text-xs text-gray-500">Live now</p>
            <p class="mt-1 text-xl font-bold text-red-700">{{ number_format($summary['live'] ?? 0) }}</p>
        </a>
        <a href="{{ route('superadmin.exams.index', ['filter' => 'upcoming']) }}" class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm hover:border-slate-400">
            <p class="text-xs text-gray-500">Upcoming</p>
            <p class="mt-1 text-xl font-bold text-amber-700">{{ number_format($summary['upcoming'] ?? 0) }}</p>
        </a>
        <a href="{{ route('superadmin.exams.index', ['filter' => 'closed']) }}" class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm hover:border-slate-400">
            <p class="text-xs text-gray-500">Closed</p>
            <p class="mt-1 text-xl font-bold text-slate-700">{{ number_format($summary['closed'] ?? 0) }}</p>
        </a>
        <a href="{{ route('superadmin.exams.index', ['filter' => 'draft']) }}" class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm hover:border-slate-400">
            <p class="text-xs text-gray-500">Draft</p>
            <p class="mt-1 text-xl font-bold text-gray-900">{{ number_format($summary['draft'] ?? 0) }}</p>
        </a>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Published</p>
            <p class="mt-1 text-xl font-bold text-emerald-700">{{ number_format($summary['published'] ?? 0) }}</p>
        </div>
    </div>

    <div class="mb-4 flex flex-wrap gap-2">
        @foreach([
            '' => 'All',
            'live' => 'Live',
            'upcoming' => 'Upcoming',
            'closed' => 'Closed',
            'draft' => 'Draft',
        ] as $key => $label)
            @php $active = (string) request('filter', '') === (string) $key; @endphp
            <a href="{{ route('superadmin.exams.index', $filterQuery(['filter' => $key ?: null])) }}"
               class="inline-flex rounded-full px-3 py-1.5 text-xs font-semibold {{ $active ? 'bg-slate-900 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    <form method="GET" class="mb-5 grid grid-cols-1 gap-3 rounded-xl border border-gray-200 bg-white p-4 shadow-sm md:grid-cols-5">
        @if(request('filter'))
            <input type="hidden" name="filter" value="{{ request('filter') }}">
        @endif
        <div class="md:col-span-2">
            <label class="mb-1 block text-xs font-medium text-gray-500">Search</label>
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Title, institution, class, subject"
                   class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
        </div>
        <div>
            <label class="mb-1 block text-xs font-medium text-gray-500">Institution</label>
            <select name="school_id" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                <option value="">All institutions</option>
                @foreach($schools as $school)
                    <option value="{{ $school->id }}" {{ (string) request('school_id') === (string) $school->id ? 'selected' : '' }}>{{ $school->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="mb-1 block text-xs font-medium text-gray-500">Status</label>
            <select name="status" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                <option value="">Any status</option>
                <option value="draft" {{ request('status') === 'draft' ? 'selected' : '' }}>Draft</option>
                <option value="published" {{ request('status') === 'published' ? 'selected' : '' }}>Published</option>
                <option value="closed" {{ request('status') === 'closed' ? 'selected' : '' }}>Closed</option>
            </select>
        </div>
        <div>
            <label class="mb-1 block text-xs font-medium text-gray-500">Type</label>
            <select name="exam_type" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                <option value="">Any type</option>
                <option value="term" {{ request('exam_type') === 'term' ? 'selected' : '' }}>Term</option>
                <option value="mock" {{ request('exam_type') === 'mock' ? 'selected' : '' }}>Practice</option>
                <option value="olympiad" {{ request('exam_type') === 'olympiad' ? 'selected' : '' }}>Olympiad</option>
            </select>
        </div>
        <div class="md:col-span-5 flex gap-2">
            <button type="submit" class="inline-flex items-center rounded-lg bg-slate-900 px-3 py-2 text-sm font-semibold text-white hover:bg-slate-800">Filter</button>
            <a href="{{ route('superadmin.exams.index') }}" class="inline-flex items-center rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">Reset</a>
        </div>
    </form>

    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-200 bg-gray-50 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                        <th class="px-5 py-3">Institution / Exam</th>
                        <th class="px-3 py-3">Class</th>
                        <th class="px-3 py-3">Type</th>
                        <th class="px-3 py-3">Schedule</th>
                        <th class="px-3 py-3">Status</th>
                        <th class="px-3 py-3 text-right">Attempts</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($exams as $exam)
                        @php
                            $badge = $statusMeta($exam);
                            $now = now();
                            $isLive = $exam->status === 'published'
                                && $exam->schedule
                                && $exam->schedule->start_at
                                && $exam->schedule->end_at
                                && $now->between($exam->schedule->start_at, $exam->schedule->end_at);
                            $isUpcoming = $exam->status === 'published'
                                && $exam->schedule
                                && $exam->schedule->start_at
                                && $exam->schedule->start_at->isFuture();
                            $isOver = $exam->schedule && $exam->schedule->end_at && $exam->schedule->end_at->isPast();
                        @endphp
                        <tr class="hover:bg-gray-50/80">
                            <td class="px-5 py-3.5">
                                <div class="flex items-start gap-3">
                                    @if($exam->school?->logo)
                                        <img class="h-10 w-10 rounded-lg border border-gray-200 object-contain" src="{{ public_storage_url($exam->school->logo) }}" alt="">
                                    @else
                                        <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-slate-100 text-sm font-semibold text-slate-600">
                                            {{ strtoupper(substr($exam->school->name ?? '?', 0, 1)) }}
                                        </div>
                                    @endif
                                    <div class="min-w-0">
                                        <a href="{{ route('superadmin.exams.show', $exam->id) }}" class="font-semibold text-gray-900 hover:text-blue-700">{{ $exam->title }}</a>
                                        <div class="text-xs text-gray-500">{{ $exam->school->name ?? 'Unknown institution' }} · #{{ $exam->id }}</div>
                                        @if($isLive)
                                            <span class="mt-1 inline-flex rounded-full bg-red-100 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-red-800">Live</span>
                                        @elseif($isUpcoming)
                                            <span class="mt-1 inline-flex rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-amber-900">Upcoming</span>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="px-3 py-3.5 text-gray-700">
                                <div>{{ $exam->class ? 'Class '.$exam->class : '—' }}</div>
                                <div class="text-xs text-gray-400">{{ $exam->subject ?: '—' }}</div>
                            </td>
                            <td class="px-3 py-3.5 text-gray-700">{{ $typeLabel($exam->exam_type) }}</td>
                            <td class="px-3 py-3.5 text-gray-600">
                                @if($exam->schedule?->start_at)
                                    <div>{{ $exam->schedule->start_at->format('d M Y H:i') }}</div>
                                    <div class="text-xs text-gray-400">to {{ optional($exam->schedule->end_at)->format('d M Y H:i') ?? '—' }}</div>
                                @else
                                    <span class="text-gray-400">No schedule</span>
                                @endif
                            </td>
                            <td class="px-3 py-3.5">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset {{ $badge['class'] }}">{{ $badge['label'] }}</span>
                            </td>
                            <td class="px-3 py-3.5 text-right tabular-nums text-gray-800">
                                @if(isset($exam->in_progress_count) || isset($exam->submitted_count))
                                    <div>{{ number_format($exam->in_progress_count ?? 0) }} live</div>
                                    <div class="text-xs text-gray-400">{{ number_format($exam->submitted_count ?? 0) }} submitted</div>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="px-4 py-3.5">
                                <div class="flex flex-wrap items-center justify-end gap-1.5">
                                    <a href="{{ route('superadmin.exams.show', $exam->id) }}"
                                       class="inline-flex items-center rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50">View</a>
                                    <a href="{{ route('superadmin.exams.monitor-blocks.index', $exam->id) }}"
                                       class="inline-flex items-center rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50">Blocks</a>
                                    @if($exam->status === 'published' && $isLive)
                                        <a href="{{ route('superadmin.exams.monitor', $exam->id) }}"
                                           class="inline-flex items-center rounded-lg bg-slate-900 px-2.5 py-1.5 text-xs font-semibold text-white hover:bg-slate-800">Monitor</a>
                                    @endif
                                    @if($exam->status === 'published')
                                        <form action="{{ route('superadmin.exams.force-close', $exam->id) }}" method="POST"
                                              data-confirm="{{ $isOver ? 'Mark this exam closed?' : 'Force stop this live/published exam?' }}"
                                              data-confirm-danger data-confirm-ok="{{ $isOver ? 'Close' : 'Force stop' }}">
                                            @csrf
                                            <button type="submit"
                                                    class="inline-flex items-center rounded-lg px-2.5 py-1.5 text-xs font-semibold text-white {{ $isOver ? 'bg-amber-600 hover:bg-amber-700' : 'bg-red-600 hover:bg-red-700' }}">
                                                {{ $isOver ? 'Close' : 'Force stop' }}
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-16 text-center text-gray-500">
                                <p class="font-medium text-gray-700">No exams match these filters</p>
                                <p class="mt-1 text-sm">Try clearing search or switching the schedule tab.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($exams->hasPages())
            <div class="border-t border-gray-100 px-5 py-3">{{ $exams->withQueryString()->links() }}</div>
        @endif
    </div>
</div>
@endsection
