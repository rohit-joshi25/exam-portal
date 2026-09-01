@extends('layouts.admin')

@section('title', 'Dashboard')

@section('breadcrumb')
    Home &gt; <strong>Dashboard</strong>
@endsection

@section('content')
@php
    $adminName = auth('admin')->user()->name ?? 'Admin';
    $firstName = strtok(trim($adminName), ' ') ?: $adminName;
    $olympiad = $olympiad ?? ['olympiads' => 0, 'registrations' => 0, 'paid' => 0, 'pending' => 0];
    $support = $support ?? ['open' => 0, 'unassigned' => 0, 'available' => false];
    $quickActions = $quickActions ?? [];
    $opsToday = $opsToday ?? [];
    $attentionQueue = $attentionQueue ?? [];
@endphp

<div class="admin-dashboard">
    {{-- Welcome banner --}}
    <div class="admin-welcome-banner-shell">
        <section class="admin-welcome-banner px-4 py-6 sm:px-8 sm:py-10">
            <div class="relative z-10 max-w-xl">
                <h1 class="admin-welcome-banner__title">Hi, {{ $firstName }}</h1>
                <p class="admin-welcome-banner__subtitle">Ready to Transform Your Assessment Process?</p>
            </div>
        </section>
        <img
            src="{{ asset('images/admin-dashboard/banner-laptop.png') }}"
            alt=""
            class="admin-welcome-banner__image hidden lg:block"
        >
    </div>

    {{-- Quick actions --}}
    @if(! empty($quickActions))
    <section class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm sm:p-5">
        <div class="mb-3 flex items-center justify-between gap-2">
            <h2 class="text-sm font-semibold uppercase tracking-wide text-gray-500">Quick actions</h2>
        </div>
        <div class="flex flex-wrap gap-2">
            @foreach($quickActions as $action)
                <a href="{{ $action['href'] }}"
                    class="inline-flex items-center gap-2 rounded-xl border border-gray-200 bg-gray-50 px-3.5 py-2.5 text-sm font-semibold text-gray-800 hover:border-indigo-200 hover:bg-indigo-50 hover:text-indigo-800">
                    <i class="bi {{ $action['icon'] }} text-base opacity-80"></i>
                    {{ $action['label'] }}
                </a>
            @endforeach
        </div>
    </section>
    @endif

    {{-- Ops today --}}
    <section class="rounded-2xl border border-gray-200 bg-white shadow-sm overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 px-5 py-4">
            <div>
                <h2 class="text-sm font-semibold uppercase tracking-wide text-gray-500">Ops today</h2>
                <p class="mt-0.5 text-sm text-gray-600">Live now and starting within 24 hours</p>
            </div>
            <a href="{{ route('admin.live-exams.index') }}" class="text-sm font-semibold text-indigo-600 hover:text-indigo-800">All live exams</a>
        </div>
        <div class="divide-y divide-gray-100">
            @forelse($opsToday as $exam)
                <div class="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="font-semibold text-gray-900 truncate">{{ $exam['title'] }}</p>
                            <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $exam['state'] === 'live' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-800' }}">
                                {{ $exam['state_label'] }}
                            </span>
                            @if($exam['is_olympiad'])
                                <span class="rounded-full bg-violet-50 px-2.5 py-0.5 text-xs font-semibold text-violet-700">Olympiad</span>
                            @endif
                        </div>
                        <p class="mt-1 text-xs text-gray-500">{{ $exam['window'] }}</p>
                        @if($exam['is_olympiad'] && ($exam['unassigned_slots'] ?? 0) > 0)
                            <p class="mt-1 text-xs font-medium text-amber-700">{{ $exam['unassigned_slots'] }} paid without a slot</p>
                        @endif
                    </div>
                    <div class="flex flex-wrap gap-2 shrink-0">
                        <a href="{{ $exam['monitor_url'] }}" class="rounded-lg bg-indigo-600 px-3 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Open monitor</a>
                        @if($exam['slots_url'])
                            <a href="{{ $exam['slots_url'] }}" class="rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">Slots</a>
                        @endif
                    </div>
                </div>
            @empty
                <div class="px-5 py-8 text-center text-sm text-gray-500">
                    No exams live or starting in the next 24 hours.
                </div>
            @endforelse
        </div>
    </section>

    {{-- Stat cards --}}
    <section class="admin-dashboard__stats">
        <a href="{{ route('admin.students.index') }}" class="admin-stat-card admin-stat-card--students">
            <span class="admin-stat-card__icon"><i class="bi bi-people-fill"></i></span>
            <p class="admin-stat-card__label">Total Students</p>
            <p class="admin-stat-card__value">{{ number_format($totalStudents) }}</p>
        </a>

        <a href="{{ route('admin.exams.index', ['filter' => 'upcoming']) }}" class="admin-stat-card admin-stat-card--upcoming">
            <span class="admin-stat-card__icon"><i class="bi bi-calendar-event"></i></span>
            <p class="admin-stat-card__label">Upcoming Exams</p>
            <p class="admin-stat-card__value">{{ number_format($upcomingExams) }}</p>
        </a>

        <a href="{{ route('admin.exams.index', ['filter' => 'live']) }}" class="admin-stat-card admin-stat-card--live">
            <span class="admin-stat-card__icon"><i class="bi bi-journal-richtext"></i></span>
            <p class="admin-stat-card__label">Live Exams</p>
            <p class="admin-stat-card__value">{{ number_format($liveExams) }}</p>
        </a>

        <a href="{{ route('admin.reports.exams') }}" class="admin-stat-card admin-stat-card--pending">
            <span class="admin-stat-card__icon"><i class="bi bi-hourglass-split"></i></span>
            <p class="admin-stat-card__label">Pending Evaluation</p>
            <p class="admin-stat-card__value">{{ number_format($pendingEvaluations) }}</p>
        </a>

        <a href="{{ route('admin.reports.violation-terminations') }}" class="admin-stat-card admin-stat-card--violations">
            <span class="admin-stat-card__icon"><i class="bi bi-exclamation-circle"></i></span>
            <p class="admin-stat-card__label">Violation Alert</p>
            <p class="admin-stat-card__value">{{ number_format($violationAlerts) }}</p>
        </a>
    </section>

    {{-- Olympiad + Support strips --}}
    <section class="grid gap-4 lg:grid-cols-2">
        <a href="{{ route('admin.olympiad-registrants.index') }}"
            class="block rounded-2xl border border-violet-100 bg-gradient-to-br from-violet-50 to-white p-5 shadow-sm transition hover:border-violet-200 hover:shadow-md">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-violet-600">Olympiads</p>
                    <p class="mt-1 text-sm text-gray-600">Registrations across your olympiad exams</p>
                </div>
                <span class="rounded-full bg-violet-100 px-2.5 py-1 text-xs font-semibold text-violet-800">View all</span>
            </div>
            <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
                <div>
                    <p class="text-2xl font-semibold text-gray-900">{{ number_format($olympiad['olympiads']) }}</p>
                    <p class="text-xs text-gray-500">Olympiads</p>
                </div>
                <div>
                    <p class="text-2xl font-semibold text-gray-900">{{ number_format($olympiad['registrations']) }}</p>
                    <p class="text-xs text-gray-500">Registrations</p>
                </div>
                <div>
                    <p class="text-2xl font-semibold text-emerald-700">{{ number_format($olympiad['paid']) }}</p>
                    <p class="text-xs text-gray-500">Paid / filled</p>
                </div>
                <div>
                    <p class="text-2xl font-semibold text-amber-700">{{ number_format($olympiad['pending']) }}</p>
                    <p class="text-xs text-gray-500">Pending pay</p>
                </div>
            </div>
        </a>

        <a href="{{ route('admin.support.index', ['queue' => 'school', 'inbox' => 'open']) }}"
            class="block rounded-2xl border border-sky-100 bg-gradient-to-br from-sky-50 to-white p-5 shadow-sm transition hover:border-sky-200 hover:shadow-md">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-sky-600">Support</p>
                    <p class="mt-1 text-sm text-gray-600">Institution queue tickets needing attention</p>
                </div>
                <span class="rounded-full bg-sky-100 px-2.5 py-1 text-xs font-semibold text-sky-800">Open inbox</span>
            </div>
            <div class="mt-4 grid grid-cols-2 gap-3">
                <div>
                    <p class="text-2xl font-semibold text-gray-900">{{ number_format($support['open']) }}</p>
                    <p class="text-xs text-gray-500">Open tickets</p>
                </div>
                <div>
                    <p class="text-2xl font-semibold {{ $support['unassigned'] > 0 ? 'text-amber-700' : 'text-gray-900' }}">{{ number_format($support['unassigned']) }}</p>
                    <p class="text-xs text-gray-500">Unassigned</p>
                </div>
            </div>
            @if(! ($support['available'] ?? true))
                <p class="mt-3 text-xs text-gray-400">Support counts unavailable.</p>
            @endif
        </a>
    </section>

    {{-- Attention queue --}}
    <section class="rounded-2xl border border-gray-200 bg-white shadow-sm overflow-hidden">
        <div class="border-b border-gray-100 px-5 py-4">
            <h2 class="text-sm font-semibold uppercase tracking-wide text-gray-500">Attention queue</h2>
            <p class="mt-0.5 text-sm text-gray-600">Things that need a decision or follow-up</p>
        </div>
        <div class="divide-y divide-gray-100">
            @forelse($attentionQueue as $item)
                @php
                    $tone = $item['tone'] ?? 'slate';
                    $badge = match ($tone) {
                        'amber' => 'bg-amber-50 text-amber-800',
                        'violet' => 'bg-violet-50 text-violet-800',
                        default => 'bg-slate-100 text-slate-700',
                    };
                @endphp
                <a href="{{ $item['href'] }}" class="flex flex-col gap-1 px-5 py-4 hover:bg-gray-50 sm:flex-row sm:items-center sm:justify-between">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $badge }}">Needs attention</span>
                            <p class="font-semibold text-gray-900">{{ $item['title'] }}</p>
                        </div>
                        <p class="mt-1 text-sm text-gray-500">{{ $item['detail'] }}</p>
                    </div>
                    <span class="text-sm font-semibold text-indigo-600 shrink-0">Open →</span>
                </a>
            @empty
                <div class="px-5 py-8 text-center text-sm text-emerald-700">
                    Nothing urgent right now.
                </div>
            @endforelse
        </div>
    </section>

    {{-- Recent activity (collapsed by default) --}}
    <section class="admin-activity-panel" x-data="{ open: false }">
        <button type="button"
            class="admin-activity-panel__header flex w-full items-center justify-between gap-3 text-left"
            @click="open = !open"
            :aria-expanded="open.toString()">
            <div class="min-w-0">
                <h2 class="admin-activity-panel__title">Recent Activity</h2>
                <p class="mt-0.5 text-sm text-gray-500">
                    {{ $recentActivities->count() }} recent
                    {{ $recentActivities->count() === 1 ? 'item' : 'items' }}
                    <span x-text="open ? '· click to hide' : '· click to show'"></span>
                </p>
            </div>
            <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-full border border-gray-200 bg-white text-gray-600">
                <i class="bi bi-chevron-down text-sm transition-transform" :class="open ? 'rotate-180' : ''"></i>
            </span>
        </button>

        <div class="admin-activity-panel__body" x-show="open" x-cloak x-collapse>
            @forelse($recentActivities as $activity)
                @php
                    $studentName = $activity->user->name ?? 'Unknown Student';
                    $examTitle = $activity->exam->title ?? 'N/A';
                    $action = in_array($activity->status, ['completed', 'submitted'], true) ? 'submitted the exam' : 'started the exam';
                @endphp
                <div class="admin-activity-row">
                    <div class="admin-activity-row__content">
                        <div class="admin-activity-row__avatar">
                            {{ strtoupper(substr($studentName, 0, 1)) }}
                        </div>
                        <div class="min-w-0">
                            <p class="admin-activity-row__text">
                                <span class="font-semibold">{{ $studentName }}</span>
                                {{ $action }}
                                <span class="font-semibold">{{ $examTitle }}</span>.
                            </p>
                            <p class="admin-activity-row__time">{{ $activity->updated_at->diffForHumans() }}</p>
                        </div>
                    </div>
                    @if($activity->exam_id)
                        <a href="{{ route('admin.reports.exams.detail', $activity->exam_id) }}" class="admin-view-report">
                            View Report
                        </a>
                    @endif
                </div>
            @empty
                <div class="admin-activity-row text-center text-sm text-gray-500">
                    No recent activities to display.
                </div>
            @endforelse
        </div>
    </section>
</div>
@endsection
