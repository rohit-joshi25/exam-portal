@extends('layouts.admin')

@section('title', 'Dashboard')

@section('content')
@php
    $adminName = auth('admin')->user()->name ?? 'Admin';
    $firstName = explode(' ', trim($adminName))[0];
@endphp

<div class="mx-auto max-w-[1400px] space-y-6">
    {{-- Welcome banner --}}
    <section class="admin-welcome-banner relative overflow-hidden px-6 py-8 sm:px-8 sm:py-10">
        <div class="relative z-10 max-w-xl">
            <h1 class="text-3xl font-bold tracking-tight text-white sm:text-4xl">Hi, {{ $firstName }}</h1>
            <p class="mt-2 text-sm text-white/75 sm:text-base">Ready to Transform Your Assessment Process?</p>
        </div>
        <img
            src="{{ asset('images/admin-dashboard/banner-laptop.png') }}"
            alt=""
            class="pointer-events-none absolute bottom-0 right-0 hidden h-[92%] max-w-[42%] object-contain object-bottom lg:block"
        >
    </section>

    {{-- Stat cards --}}
    <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-5">
        <a href="{{ route('admin.students.index') }}" class="admin-stat-card bg-[#F0EDFF] p-5 transition hover:-translate-y-0.5 hover:shadow-md">
            <div class="mb-8 inline-flex h-8 w-8 items-center justify-center rounded-md bg-[#B7AAF4] text-white">
                <i class="bi bi-people-fill text-sm"></i>
            </div>
            <p class="text-sm font-medium text-gray-600">Total Students</p>
            <p class="mt-1 text-3xl font-bold text-gray-900">{{ number_format($totalStudents) }}</p>
        </a>

        <a href="{{ route('admin.exams.index') }}" class="admin-stat-card bg-[#FFF7E7] p-5 transition hover:-translate-y-0.5 hover:shadow-md">
            <div class="mb-8 inline-flex h-8 w-8 items-center justify-center rounded-md bg-[#F67BA9] text-white">
                <i class="bi bi-calendar-event text-sm"></i>
            </div>
            <p class="text-sm font-medium text-gray-600">Upcoming Exams</p>
            <p class="mt-1 text-3xl font-bold text-gray-900">{{ str_pad($upcomingExams, 2, '0', STR_PAD_LEFT) }}.00</p>
        </a>

        <a href="{{ route('admin.exams.index') }}" class="admin-stat-card bg-[#EBFDEE] p-5 transition hover:-translate-y-0.5 hover:shadow-md">
            <div class="mb-8 inline-flex h-8 w-8 items-center justify-center rounded-md bg-[#73DB91] text-white">
                <i class="bi bi-file-earmark-text text-sm"></i>
            </div>
            <p class="text-sm font-medium text-gray-600">Live Exams</p>
            <p class="mt-1 text-3xl font-bold text-gray-900">{{ str_pad($liveExams, 2, '0', STR_PAD_LEFT) }}.00</p>
        </a>

        <a href="{{ route('admin.reports.exams') }}" class="admin-stat-card bg-[#FDFFCB] p-5 transition hover:-translate-y-0.5 hover:shadow-md">
            <div class="mb-8 inline-flex h-8 w-8 items-center justify-center rounded-md bg-[#FDD761] text-white">
                <i class="bi bi-hourglass-split text-sm"></i>
            </div>
            <p class="text-sm font-medium text-gray-600">Pending Evaluation</p>
            <p class="mt-1 text-3xl font-bold text-gray-900">{{ str_pad($pendingEvaluations, 2, '0', STR_PAD_LEFT) }}.00</p>
        </a>

        <a href="{{ route('admin.reports.exams') }}" class="admin-stat-card bg-[#FFF4F4] p-5 transition hover:-translate-y-0.5 hover:shadow-md">
            <div class="mb-8 inline-flex h-8 w-8 items-center justify-center rounded-md bg-[#FF6D7A] text-white">
                <i class="bi bi-exclamation-circle text-sm"></i>
            </div>
            <p class="text-sm font-medium text-gray-600">Violation Alert</p>
            <p class="mt-1 text-3xl font-bold text-gray-900">{{ str_pad($violationAlerts, 2, '0', STR_PAD_LEFT) }}.00</p>
        </a>
    </section>

    {{-- Recent activity --}}
    <section class="overflow-hidden rounded-3xl border border-[#EDEDED] bg-white">
        <div class="border-b border-[#EDEDED] px-6 py-5">
            <h2 class="text-lg font-bold text-gray-900">Recent Activity</h2>
        </div>

        <div class="space-y-3 p-4 sm:p-6">
            @forelse($recentActivities as $activity)
                @php
                    $studentName = $activity->user->name ?? 'Unknown Student';
                    $examTitle = $activity->exam->title ?? 'N/A';
                    $action = in_array($activity->status, ['completed', 'submitted'], true) ? 'submitted the exam' : 'started the exam';
                @endphp
                <div class="admin-activity-row flex flex-col gap-4 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-5">
                    <div class="flex min-w-0 items-start gap-4">
                        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full border-2 border-[#FFC4DA] bg-white text-base font-semibold text-[#FF6D7A]">
                            {{ strtoupper(substr($studentName, 0, 1)) }}
                        </div>
                        <div class="min-w-0">
                            <p class="text-sm text-gray-800">
                                <span class="font-semibold">{{ $studentName }}</span>
                                {{ $action }}
                                <span class="font-semibold">{{ $examTitle }}</span>.
                            </p>
                            <p class="mt-1 text-xs text-gray-500">{{ $activity->updated_at->diffForHumans() }}</p>
                        </div>
                    </div>
                    <a href="{{ route('admin.reports.exams.detail', $activity->exam_id) }}" class="admin-view-report inline-flex shrink-0 items-center justify-center">
                        View Report
                    </a>
                </div>
            @empty
                <div class="admin-activity-row px-5 py-8 text-center text-sm text-gray-500">
                    No recent activities to display.
                </div>
            @endforelse
        </div>
    </section>
</div>
@endsection
