@extends('layouts.admin')

@section('title', 'Dashboard')

@section('breadcrumb')
    Home &gt; <strong>Dashboard</strong>
@endsection

@section('content')
@php
    $adminName = auth('admin')->user()->name ?? 'Admin';
    $firstName = strtok(trim($adminName), ' ') ?: $adminName;
@endphp

<div class="admin-dashboard">
    {{-- Welcome banner --}}
    <div class="admin-welcome-banner-shell">
        <section class="admin-welcome-banner px-6 py-8 sm:px-8 sm:py-10">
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
            <p class="admin-stat-card__value">{{ str_pad($upcomingExams, 2, '0', STR_PAD_LEFT) }}.00</p>
        </a>

        <a href="{{ route('admin.exams.index', ['filter' => 'live']) }}" class="admin-stat-card admin-stat-card--live">
            <span class="admin-stat-card__icon"><i class="bi bi-journal-richtext"></i></span>
            <p class="admin-stat-card__label">Live Exams</p>
            <p class="admin-stat-card__value">{{ str_pad($liveExams, 2, '0', STR_PAD_LEFT) }}.00</p>
        </a>

        <a href="{{ route('admin.reports.exams') }}" class="admin-stat-card admin-stat-card--pending">
            <span class="admin-stat-card__icon"><i class="bi bi-hourglass-split"></i></span>
            <p class="admin-stat-card__label">Pending Evaluation</p>
            <p class="admin-stat-card__value">{{ str_pad($pendingEvaluations, 2, '0', STR_PAD_LEFT) }}.00</p>
        </a>

        <a href="{{ route('admin.reports.violation-terminations') }}" class="admin-stat-card admin-stat-card--violations">
            <span class="admin-stat-card__icon"><i class="bi bi-exclamation-circle"></i></span>
            <p class="admin-stat-card__label">Violation Alert</p>
            <p class="admin-stat-card__value">{{ str_pad($violationAlerts, 2, '0', STR_PAD_LEFT) }}.00</p>
        </a>
    </section>

    {{-- Recent activity --}}
    <section class="admin-activity-panel">
        <div class="admin-activity-panel__header">
            <h2 class="admin-activity-panel__title">Recent Activity</h2>
        </div>

        <div class="admin-activity-panel__body">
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
