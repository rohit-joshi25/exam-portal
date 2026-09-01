@extends('layouts.student')

@section('title', 'Dashboard')

@section('content')
<div class="mx-auto max-w-7xl space-y-8">
    @include('student.partials.page-hero', [
        'badge' => 'Overview',
        'icon' => 'bi-speedometer2',
        'title' => 'Welcome back, ' . auth()->user()->name,
        'description' => 'Track upcoming exams, recent performance, and quick links to prepare for your next assessment.',
        'stats' => [
            ['label' => 'Scheduled', 'value' => $upcomingExams->count()],
            ['label' => 'Completed', 'value' => $completedExamsCount, 'class' => 'text-emerald-300'],
            ['label' => 'Average', 'value' => round($averageScore, 1) . '%', 'class' => 'text-amber-300'],
            ['label' => 'Results', 'value' => $recentResults->count()],
        ],
    ])

    @include('student.partials.quick-actions')

    <div class="grid gap-8 xl:grid-cols-[minmax(0,1.35fr)_minmax(280px,0.65fr)]">
        <section class="overflow-hidden rounded-3xl border border-gray-100 bg-white shadow-sm">
            <div class="flex items-center justify-between border-b border-gray-100 bg-gradient-to-r from-indigo-50/70 via-white to-white px-5 py-5 sm:px-6">
                <div>
                    <h2 class="flex items-center gap-2 text-lg font-bold text-gray-900">
                        <i class="bi bi-calendar-event text-indigo-500"></i>
                        Scheduled & Live Exams
                    </h2>
                    <p class="mt-1 text-sm text-gray-500">Exams assigned to you that are open now or coming soon.</p>
                </div>
                <a href="{{ route('student.exams.index') }}" class="hidden text-sm font-semibold text-indigo-600 hover:text-indigo-700 sm:inline-flex sm:items-center sm:gap-1">
                    View all <i class="bi bi-arrow-right"></i>
                </a>
            </div>

            @if($upcomingExams->isNotEmpty())
                <div class="divide-y divide-gray-100">
                    @foreach($upcomingExams as $exam)
                        @php
                            $now = now();
                            $tz = config('app.timezone', 'Asia/Kolkata');
                            $start = $exam->schedule?->start_at?->timezone($tz);
                            $end = $exam->schedule?->end_at?->timezone($tz);
                            $isLive = $start && $end && $now->between($start, $end);
                            $isAttempted = $exam->relationLoaded('attempts')
                                ? $exam->attempts->contains(fn ($a) => $a->submitted_at || in_array($a->status, ['submitted', 'evaluated', 'approved', 'rejected', 'expired', 'terminated'], true))
                                : false;
                            $isInProgress = $exam->relationLoaded('attempts')
                                ? $exam->attempts->contains(fn ($a) => $a->status === 'in_progress' && ! $a->submitted_at)
                                : false;
                            $secondsUntilStart = $start ? max(0, $start->getTimestamp() - $now->getTimestamp()) : 0;
                            $showCountdown = ! $isAttempted && ! $isInProgress && ! $isLive && $secondsUntilStart > 0 && $secondsUntilStart <= 86400;
                        @endphp
                        <div class="group p-5 transition-colors hover:bg-gray-50 sm:p-6">
                            <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                                <div class="min-w-0">
                                    <div class="mb-2 flex flex-wrap items-center gap-2">
                                        <span class="rounded-full px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wide {{ $isAttempted ? 'bg-emerald-100 text-emerald-700' : ($isInProgress ? 'bg-amber-100 text-amber-800' : ($isLive ? 'bg-red-100 text-red-600' : ($showCountdown ? 'bg-indigo-100 text-indigo-700' : 'bg-blue-100 text-blue-700'))) }}">
                                            {{ $isAttempted ? 'Submitted' : ($isInProgress ? 'In progress' : ($isLive ? 'Live Now' : ($showCountdown ? 'Starting soon' : 'Upcoming'))) }}
                                        </span>
                                        <span class="text-xs text-gray-500">{{ $exam->subject }}</span>
                                    </div>
                                    <h3 class="truncate text-lg font-semibold text-gray-900 group-hover:text-indigo-600">
                                        {{ $exam->title }}
                                    </h3>
                                    <div class="mt-2 flex flex-col gap-2 text-sm text-gray-500 sm:flex-row sm:items-center sm:gap-4">
                                        <span class="inline-flex items-center gap-1"><i class="bi bi-clock"></i> {{ $exam->duration_minutes }} min</span>
                                        <span class="inline-flex items-center gap-1"><i class="bi bi-journal-check"></i> {{ $exam->total_marks }} marks</span>
                                    </div>
                                    @if($start)
                                        <p class="mt-2 text-xs text-gray-400">
                                            {{ $start->format('M d, h:i A') }} – {{ $end->format('h:i A') }}
                                        </p>
                                    @endif
                                </div>
                                <div class="shrink-0">
                                    @if($isAttempted)
                                        <span class="inline-flex w-full items-center justify-center rounded-xl border border-emerald-100 bg-emerald-50 px-5 py-2.5 text-sm font-semibold text-emerald-700 sm:w-auto">
                                            Submitted
                                        </span>
                                    @elseif($isInProgress && $isLive)
                                        <a href="{{ route('student.exams.live', $exam->id) }}" class="inline-flex w-full items-center justify-center rounded-xl bg-amber-500 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-amber-600 sm:w-auto">
                                            Continue Exam <i class="bi bi-arrow-right ml-2"></i>
                                        </a>
                                    @elseif($isLive)
                                        <a href="{{ route('student.exams.live', $exam->id) }}" class="inline-flex w-full items-center justify-center rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm shadow-indigo-200 transition hover:bg-indigo-700 sm:w-auto">
                                            Start Exam <i class="bi bi-arrow-right ml-2"></i>
                                        </a>
                                    @elseif($showCountdown)
                                        @include('student.partials.exam-start-countdown', ['startAt' => $start])
                                    @else
                                        <span class="inline-flex w-full items-center justify-center rounded-xl bg-gray-100 px-5 py-2.5 text-sm font-medium text-gray-500 sm:w-auto">
                                            Waiting to open
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="p-10 text-center sm:p-12">
                    <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-2xl bg-gray-50 text-2xl text-gray-400">
                        <i class="bi bi-calendar-x"></i>
                    </div>
                    <h3 class="font-semibold text-gray-900">No scheduled exams right now</h3>
                    <p class="mx-auto mt-2 max-w-sm text-sm text-gray-500">New exam windows will appear here when your institution publishes them.</p>
                    <a href="{{ route('student.exams.mock') }}" class="mt-5 inline-flex items-center rounded-xl border border-indigo-100 bg-indigo-50 px-4 py-2.5 text-sm font-semibold text-indigo-700 hover:bg-indigo-100">
                        Browse practice exams
                    </a>
                </div>
            @endif
        </section>

        <section class="overflow-hidden rounded-3xl border border-gray-100 bg-white shadow-sm xl:sticky xl:top-6 xl:self-start">
            <div class="border-b border-gray-100 bg-gray-50/70 px-5 py-5 sm:px-6">
                <h2 class="flex items-center gap-2 text-lg font-bold text-gray-900">
                    <i class="bi bi-bar-chart-line text-indigo-500"></i>
                    Recent Results
                </h2>
                <p class="mt-1 text-sm text-gray-500">Latest published scores from completed exams.</p>
            </div>

            @if($recentResults->isNotEmpty())
                <div class="divide-y divide-gray-100">
                    @foreach($recentResults as $result)
                        @continue(!$result->exam)
                        <div class="p-4 transition-colors hover:bg-gray-50 sm:p-5">
                            <div class="mb-1 flex items-start justify-between gap-3">
                                <h3 class="line-clamp-2 text-sm font-semibold text-gray-800" title="{{ $result->exam->title }}">
                                    {{ $result->exam->title }}
                                </h3>
                                <span class="shrink-0 text-xs font-bold {{ $result->hasPassed() ? 'text-emerald-600' : 'text-rose-600' }}"
                                    title="{{ rtrim(rtrim(number_format((float) $result->score, 2), '0'), '.') }} / {{ $result->exam->total_marks }} marks">
                                    {{ round($result->scorePercent()) }}%
                                </span>
                            </div>
                            <p class="text-xs text-gray-500">{{ $result->exam->subject }}</p>
                            <div class="mt-3 flex items-center justify-between">
                                <span class="text-[11px] text-gray-400">{{ $result->submitted_at->diffForHumans() }}</span>
                                <a href="{{ route('student.result', $result->id) }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-700">
                                    View report
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
                <div class="border-t border-gray-100 p-4 text-center">
                    <a href="{{ route('student.results.index') }}" class="text-sm font-semibold text-gray-600 hover:text-gray-900">
                        View all results
                    </a>
                </div>
            @else
                <div class="p-8 text-center">
                    <p class="text-sm text-gray-500">No published results yet.</p>
                </div>
            @endif
        </section>
    </div>
</div>
@endsection
