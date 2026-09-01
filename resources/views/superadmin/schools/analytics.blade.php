@extends('layouts.superadmin')

@section('title', 'Institution Analytics')

@section('content')
@php
    $statusBadge = function (string $status): array {
        return match (strtolower($status)) {
            'active' => ['label' => 'Active', 'class' => 'bg-emerald-100 text-emerald-800 ring-emerald-600/20'],
            'inactive' => ['label' => 'Inactive', 'class' => 'bg-slate-100 text-slate-700 ring-slate-500/20'],
            'draft' => ['label' => 'Draft', 'class' => 'bg-amber-100 text-amber-900 ring-amber-600/20'],
            default => ['label' => ucfirst($status ?: 'Unknown'), 'class' => 'bg-gray-100 text-gray-700 ring-gray-500/20'],
        };
    };
@endphp
<div class="max-w-7xl mx-auto">
    <div class="mb-4 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Institution Analytics</h1>
            <p class="mt-1 text-sm text-gray-500">Platform activity across institutions, exams, olympiads, and support.</p>
        </div>
        <a href="{{ route('superadmin.schools.create') }}"
           class="inline-flex items-center gap-1.5 rounded-lg bg-slate-900 px-3 py-2 text-sm font-semibold text-white hover:bg-slate-800">
            Add institution
        </a>
    </div>

    @include('superadmin.schools.partials.schools-nav')
    @include('superadmin.schools.partials.insights-nav')

    <div class="mb-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
        <a href="{{ route('superadmin.schools.insights.olympiad') }}" class="rounded-xl border border-emerald-200 bg-emerald-50/80 p-4 shadow-sm transition hover:border-emerald-300">
            <p class="text-xs font-semibold uppercase tracking-wide text-emerald-800">Olympiad & Revenue</p>
            <p class="mt-1 text-sm text-emerald-900">Funnel, payments, revenue by institution</p>
        </a>
        <a href="{{ route('superadmin.schools.insights.health') }}" class="rounded-xl border border-amber-200 bg-amber-50/80 p-4 shadow-sm transition hover:border-amber-300">
            <p class="text-xs font-semibold uppercase tracking-wide text-amber-900">Health & At-Risk</p>
            <p class="mt-1 text-sm text-amber-950">Scores, flags, institutions needing attention</p>
        </a>
        <a href="{{ route('superadmin.schools.insights.integrity') }}" class="rounded-xl border border-red-200 bg-red-50/80 p-4 shadow-sm transition hover:border-red-300">
            <p class="text-xs font-semibold uppercase tracking-wide text-red-800">Integrity</p>
            <p class="mt-1 text-sm text-red-900">Violations, rates, risky institutions</p>
        </a>
        <a href="{{ route('superadmin.schools.insights.exam-usage') }}" class="rounded-xl border border-indigo-200 bg-indigo-50/80 p-4 shadow-sm transition hover:border-indigo-300">
            <p class="text-xs font-semibold uppercase tracking-wide text-indigo-800">Exam Usage</p>
            <p class="mt-1 text-sm text-indigo-900">Published, held, students, monitoring hours</p>
        </a>
        <div class="rounded-xl border border-slate-200 bg-slate-50/80 p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-800">Institution 360</p>
            <p class="mt-1 text-sm text-slate-900">Open any institution row below for the full hub.</p>
        </div>
    </div>

    {{-- Institution status --}}
    <div class="mb-5 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs font-medium uppercase tracking-wide text-gray-400">Total institutions</p>
            <p class="mt-1 text-2xl font-bold text-gray-900">{{ number_format((int) $stats['total']) }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs font-medium uppercase tracking-wide text-gray-400">Active</p>
            <p class="mt-1 text-2xl font-bold text-emerald-700">{{ number_format((int) $stats['active']) }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs font-medium uppercase tracking-wide text-gray-400">Inactive</p>
            <p class="mt-1 text-2xl font-bold text-slate-700">{{ number_format((int) $stats['inactive']) }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs font-medium uppercase tracking-wide text-gray-400">Draft</p>
            <p class="mt-1 text-2xl font-bold text-amber-700">{{ number_format((int) $stats['draft']) }}</p>
        </div>
    </div>

    {{-- Platform KPIs --}}
    <div class="mb-5 grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-6">
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Students</p>
            <p class="mt-1 text-xl font-bold text-gray-900">{{ number_format($platform['students']) }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Staff / admins</p>
            <p class="mt-1 text-xl font-bold text-gray-900">{{ number_format($platform['staff']) }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Exams</p>
            <p class="mt-1 text-xl font-bold text-gray-900">{{ number_format($platform['exams']) }}</p>
            <p class="text-xs text-gray-400">{{ $platform['published_exams'] }} published · {{ $platform['live_exams'] }} live</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Olympiad regs</p>
            <p class="mt-1 text-xl font-bold text-gray-900">{{ number_format($platform['olympiad_regs']) }}</p>
            <p class="text-xs text-gray-400">{{ $platform['olympiad_paid'] }} paid · {{ $platform['olympiad_pending'] }} pending</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Attempts (7d)</p>
            <p class="mt-1 text-xl font-bold text-gray-900">{{ number_format($platform['attempts_7d']) }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Open tickets</p>
            <p class="mt-1 text-xl font-bold text-gray-900">{{ number_format($platform['open_tickets']) }}</p>
            <p class="text-xs text-gray-400">{{ $platform['pending_staff'] + $platform['pending_admins'] }} pending approvals</p>
        </div>
    </div>

    <div class="mb-5 grid gap-5 lg:grid-cols-3">
        {{-- Attention --}}
        <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm lg:col-span-1">
            <h2 class="text-sm font-semibold text-gray-900">Needs attention</h2>
            @if($attention->isEmpty())
                <p class="mt-4 text-sm text-gray-500">Nothing urgent right now.</p>
            @else
                <ul class="mt-4 space-y-3">
                    @foreach($attention as $item)
                        <li>
                            <a href="{{ $item['href'] }}" class="flex items-center justify-between gap-3 rounded-lg border border-gray-100 px-3 py-2.5 hover:bg-gray-50">
                                <span class="text-sm text-gray-700">{{ $item['label'] }}</span>
                                <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-900">{{ $item['count'] }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        {{-- Board --}}
        <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <h2 class="text-sm font-semibold text-gray-900">By board</h2>
            <div class="mt-4 space-y-3">
                @forelse($schoolsByBoard as $item)
                    @php $pct = (int) round(((int) $item->total / $boardTotal) * 100); @endphp
                    <div>
                        <div class="mb-1 flex justify-between text-sm">
                            <span class="text-gray-700">{{ $item->board ?: 'Unspecified' }}</span>
                            <span class="font-semibold text-gray-900">{{ $item->total }}</span>
                        </div>
                        <div class="h-1.5 overflow-hidden rounded-full bg-gray-100">
                            <div class="h-full rounded-full bg-blue-500" style="width: {{ $pct }}%"></div>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-gray-500">No board data.</p>
                @endforelse
            </div>
        </section>

        {{-- Type --}}
        <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <h2 class="text-sm font-semibold text-gray-900">By type</h2>
            <div class="mt-4 space-y-3">
                @forelse($schoolsByType as $item)
                    @php $pct = (int) round(((int) $item->total / $typeTotal) * 100); @endphp
                    <div>
                        <div class="mb-1 flex justify-between text-sm">
                            <span class="text-gray-700">{{ $item->type ?: 'Unspecified' }}</span>
                            <span class="font-semibold text-gray-900">{{ $item->total }}</span>
                        </div>
                        <div class="h-1.5 overflow-hidden rounded-full bg-gray-100">
                            <div class="h-full rounded-full bg-slate-500" style="width: {{ $pct }}%"></div>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-gray-500">No type data.</p>
                @endforelse
            </div>
        </section>
    </div>

    <div class="mb-5 grid gap-5 lg:grid-cols-2">
        <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <h2 class="text-sm font-semibold text-gray-900">Top institutions by students</h2>
            <ul class="mt-3 divide-y divide-gray-100">
                @forelse($topSchoolsByStudents as $school)
                    <li class="flex items-center justify-between gap-3 py-2.5">
                        <a href="{{ route('superadmin.schools.show', $school->id) }}" class="font-medium text-gray-800 hover:text-blue-700">{{ $school->name }}</a>
                        <span class="rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-semibold text-blue-700">{{ number_format($school->students_count) }}</span>
                    </li>
                @empty
                    <li class="py-4 text-sm text-gray-500">No student data yet.</li>
                @endforelse
            </ul>
        </section>
        <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <h2 class="text-sm font-semibold text-gray-900">Top institutions by exams</h2>
            <ul class="mt-3 divide-y divide-gray-100">
                @forelse($topSchoolsByExams as $school)
                    <li class="flex items-center justify-between gap-3 py-2.5">
                        <a href="{{ route('superadmin.schools.show', $school->id) }}" class="font-medium text-gray-800 hover:text-blue-700">{{ $school->name }}</a>
                        <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700">{{ number_format($school->exams_count) }}</span>
                    </li>
                @empty
                    <li class="py-4 text-sm text-gray-500">No exam data yet.</li>
                @endforelse
            </ul>
        </section>
    </div>

    {{-- Per-institution overview --}}
    <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 px-5 py-4">
            <div>
                <h2 class="text-sm font-semibold text-gray-900">Institution overview</h2>
                <p class="text-xs text-gray-500">Students, staff, exams, and olympiad registrations per institution.</p>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-200 bg-gray-50 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                        <th class="px-5 py-3">Institution</th>
                        <th class="px-3 py-3">Status</th>
                        <th class="px-3 py-3 text-right">Students</th>
                        <th class="px-3 py-3 text-right">Staff</th>
                        <th class="px-3 py-3 text-right">Exams</th>
                        <th class="px-3 py-3 text-right">Published</th>
                        <th class="px-3 py-3 text-right">Olympiad regs</th>
                        <th class="px-3 py-3 text-right">Paid</th>
                        <th class="px-3 py-3 text-right">No slot</th>
                        <th class="px-4 py-3 text-right"> </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($schoolRows as $school)
                        @php $badge = $statusBadge($school->status); @endphp
                        <tr class="hover:bg-gray-50/80">
                            <td class="px-5 py-3">
                                <div class="font-medium text-gray-900">{{ $school->name }}</div>
                                <div class="text-xs text-gray-500">
                                    {{ $school->code }}
                                    @if($school->city) · {{ $school->city }} @endif
                                    @if($school->school_admin_count < 1)
                                        · <span class="text-amber-700">No institution admin</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-3 py-3">
                                <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-semibold ring-1 ring-inset {{ $badge['class'] }}">
                                    {{ $badge['label'] }}
                                </span>
                            </td>
                            <td class="px-3 py-3 text-right tabular-nums text-gray-800">{{ number_format($school->students_count) }}</td>
                            <td class="px-3 py-3 text-right tabular-nums text-gray-800">{{ number_format($school->admins_count) }}</td>
                            <td class="px-3 py-3 text-right tabular-nums text-gray-800">{{ number_format($school->exams_count) }}</td>
                            <td class="px-3 py-3 text-right tabular-nums text-gray-800">{{ number_format($school->published_exams_count) }}</td>
                            <td class="px-3 py-3 text-right tabular-nums text-gray-800">{{ number_format($school->regs_count) }}</td>
                            <td class="px-3 py-3 text-right tabular-nums text-gray-800">{{ number_format($school->paid_count) }}</td>
                            <td class="px-3 py-3 text-right tabular-nums {{ $school->paid_no_slot_count > 0 ? 'font-semibold text-amber-700' : 'text-gray-800' }}">
                                {{ number_format($school->paid_no_slot_count) }}
                            </td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('superadmin.schools.360', $school->id) }}" class="text-xs font-semibold text-blue-600 hover:text-blue-700">School 360</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="px-5 py-10 text-center text-gray-500">No institutions yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
