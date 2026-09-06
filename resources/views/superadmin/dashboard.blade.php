@extends('layouts.superadmin')

@section('title', 'Dashboard')

@section('content')
@php
    $barColor = [
        'green' => 'bg-emerald-500',
        'blue' => 'bg-blue-500',
        'yellow' => 'bg-amber-500',
        'red' => 'bg-red-500',
        'amber' => 'bg-amber-500',
        'violet' => 'bg-violet-500',
        'cyan' => 'bg-cyan-500',
        'gray' => 'bg-gray-400',
    ];
    $valueColor = [
        'green' => 'text-emerald-700',
        'blue' => 'text-blue-700',
        'yellow' => 'text-amber-700',
        'red' => 'text-red-700',
        'amber' => 'text-amber-700',
        'violet' => 'text-violet-700',
        'cyan' => 'text-cyan-700',
        'gray' => 'text-gray-600',
    ];
    $toneChip = [
        'amber' => 'bg-amber-50 text-amber-800 ring-amber-600/20',
        'red' => 'bg-red-50 text-red-800 ring-red-600/20',
        'slate' => 'bg-slate-50 text-slate-700 ring-slate-500/20',
    ];
@endphp
<div class="max-w-7xl mx-auto">
    <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Dashboard</h1>
            <p class="mt-1 text-sm text-gray-500">Platform overview across institutions, exams, and system health.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('superadmin.schools.create') }}" class="inline-flex items-center rounded-lg bg-slate-900 px-3 py-2 text-sm font-semibold text-white hover:bg-slate-800">Add institution</a>
            <a href="{{ route('superadmin.exams.index') }}" class="inline-flex items-center rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">Exams</a>
            <a href="{{ route('superadmin.reports.analytics') }}" class="inline-flex items-center rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">Analytics</a>
        </div>
    </div>

    <div class="mb-5 grid grid-cols-2 gap-3 lg:grid-cols-3 xl:grid-cols-6">
        <a href="{{ route('superadmin.schools.index') }}" class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm transition hover:border-slate-400">
            <p class="text-xs text-gray-500">Institutions</p>
            <p class="mt-1 text-2xl font-bold text-gray-900">{{ number_format($totalInstitutions) }}</p>
            <p class="mt-1 text-xs text-gray-500">{{ $activeInstitutions }} active · {{ $draftInstitutions }} draft</p>
            @if($institutionGrowthPercentage > 0)
                <p class="mt-1 text-xs font-medium text-emerald-700">+{{ round($institutionGrowthPercentage) }}% this month</p>
            @endif
        </a>
        <a href="{{ route('superadmin.admins.index') }}" class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm transition hover:border-slate-400">
            <p class="text-xs text-gray-500">Admins & staff</p>
            <p class="mt-1 text-2xl font-bold text-gray-900">{{ number_format($totalAdmins) }}</p>
            <p class="mt-1 text-xs text-gray-500">Institution-side accounts</p>
        </a>
        <a href="{{ route('superadmin.students.index') }}" class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm transition hover:border-slate-400">
            <p class="text-xs text-gray-500">Students</p>
            <p class="mt-1 text-2xl font-bold text-gray-900">{{ number_format($totalStudents) }}</p>
            @if($studentGrowthPercentage > 0)
                <p class="mt-1 text-xs font-medium text-emerald-700">+{{ round($studentGrowthPercentage) }}% this month</p>
            @else
                <p class="mt-1 text-xs text-gray-500">Registered learners</p>
            @endif
        </a>
        <a href="{{ route('superadmin.exams.index') }}" class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm transition hover:border-slate-400">
            <p class="text-xs text-gray-500">Live exams</p>
            <p class="mt-1 text-2xl font-bold text-gray-900">{{ number_format($liveExams) }}</p>
            <p class="mt-1 text-xs {{ $liveExams > 0 ? 'font-medium text-red-600' : 'text-gray-500' }}">
                {{ $inProgressAttempts }} in progress · {{ $publishedExams }} published
            </p>
        </a>
        <a href="{{ route('superadmin.staff-requests.index') }}" class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm transition hover:border-slate-400">
            <p class="text-xs text-gray-500">Pending</p>
            <p class="mt-1 text-2xl font-bold text-amber-700">{{ number_format($pendingApprovals) }}</p>
            <p class="mt-1 text-xs text-gray-500">{{ $pendingStaffRequests }} staff · {{ $pendingAdminRequests }} admin</p>
        </a>
        <a href="{{ route('superadmin.security.logs') }}" class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm transition hover:border-slate-400">
            <p class="text-xs text-gray-500">Health alerts</p>
            <p class="mt-1 text-2xl font-bold {{ $systemAlerts > 0 ? 'text-red-700' : 'text-gray-900' }}">{{ number_format($systemAlerts) }}</p>
            <p class="mt-1 text-xs text-gray-500">{{ $healthWarnings }} warning{{ $healthWarnings === 1 ? '' : 's' }}</p>
        </a>
    </div>

    @if($attentionItems->isNotEmpty())
        <div class="mb-5 rounded-xl border border-amber-200 bg-amber-50/70 p-4">
            <div class="mb-3 flex items-center justify-between gap-2">
                <h2 class="text-sm font-semibold text-amber-900">Needs attention</h2>
                <span class="text-xs text-amber-700">{{ $attentionItems->count() }} item{{ $attentionItems->count() === 1 ? '' : 's' }}</span>
            </div>
            <div class="flex flex-wrap gap-2">
                @foreach($attentionItems as $item)
                    <a href="{{ $item['href'] }}"
                       class="inline-flex items-center gap-2 rounded-full px-3 py-1.5 text-xs font-semibold ring-1 ring-inset {{ $toneChip[$item['tone']] ?? $toneChip['slate'] }} hover:opacity-90">
                        {{ $item['label'] }}
                        <span class="rounded-full bg-white/70 px-1.5 py-0.5 tabular-nums">{{ $item['count'] }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    <div class="mb-5 grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-6">
        <a href="{{ route('superadmin.schools.index') }}" class="rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-center text-xs font-semibold text-gray-700 hover:bg-gray-50">All institutions</a>
        <a href="{{ route('superadmin.staff-requests.index') }}" class="rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-center text-xs font-semibold text-gray-700 hover:bg-gray-50">Staff queue</a>
        <a href="{{ route('superadmin.exams.index') }}" class="rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-center text-xs font-semibold text-gray-700 hover:bg-gray-50">Live monitor</a>
        <a href="{{ route('superadmin.reports.exams') }}" class="rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-center text-xs font-semibold text-gray-700 hover:bg-gray-50">Exam reports</a>
        <a href="{{ route('superadmin.support.index') }}" class="rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-center text-xs font-semibold text-gray-700 hover:bg-gray-50">Support</a>
        <a href="{{ route('superadmin.settings.hub') }}" class="rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-center text-xs font-semibold text-gray-700 hover:bg-gray-50">System config</a>
    </div>

    <div class="mb-5 grid grid-cols-1 gap-5 xl:grid-cols-3">
        <section class="rounded-xl border border-gray-200 bg-white shadow-sm xl:col-span-2">
            <div class="flex items-center justify-between border-b border-gray-100 px-5 py-4">
                <div>
                    <h2 class="text-sm font-semibold text-gray-900">Exam participation</h2>
                    <p class="text-xs text-gray-500">Attempts across all institutions · last 7 days</p>
                </div>
                <a href="{{ route('superadmin.reports.analytics') }}" class="text-xs font-semibold text-blue-600 hover:text-blue-700">Full analytics</a>
            </div>
            <div class="p-5">
                <div class="mb-5 grid grid-cols-3 gap-3">
                    <div class="rounded-xl border border-gray-100 bg-slate-50 p-3">
                        <p class="text-xs text-gray-500">Peak day</p>
                        <p class="mt-1 text-xl font-bold text-gray-900">{{ number_format($peakParticipation) }}</p>
                    </div>
                    <div class="rounded-xl border border-gray-100 bg-slate-50 p-3">
                        <p class="text-xs text-gray-500">7-day total</p>
                        <p class="mt-1 text-xl font-bold text-gray-900">{{ number_format($weekAttempts) }}</p>
                    </div>
                    <div class="rounded-xl border border-gray-100 bg-slate-50 p-3">
                        <p class="text-xs text-gray-500">Today</p>
                        <p class="mt-1 text-xl font-bold text-gray-900">{{ number_format($todayAttempts) }}</p>
                    </div>
                </div>
                <div class="flex h-48 items-end justify-between gap-2 sm:gap-3">
                    @foreach($participationTrend as $point)
                        <div class="flex flex-1 flex-col items-center justify-end gap-2">
                            <span class="text-[11px] font-semibold text-gray-500">{{ $point['attempts'] }}</span>
                            <div class="w-full max-w-[40px] rounded-t-lg bg-slate-800"
                                 style="height: {{ $point['height'] }}%; min-height: 8px;"
                                 title="{{ $point['full_date'] }}: {{ $point['attempts'] }} attempts"></div>
                            <div class="text-center">
                                <p class="text-[11px] font-semibold text-gray-700">{{ $point['label'] }}</p>
                                <p class="text-[10px] text-gray-400">{{ $point['full_date'] }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="rounded-xl border border-gray-200 bg-white shadow-sm">
            <div class="border-b border-gray-100 px-5 py-4">
                <h2 class="text-sm font-semibold text-gray-900">System health</h2>
                <p class="text-xs text-gray-500">Host and runtime checks from this node</p>
            </div>
            <div class="space-y-4 p-5">
                @foreach($systemHealth as $metric)
                    @php
                        $color = $metric['color'] ?? 'gray';
                        $bar = $barColor[$color] ?? 'bg-gray-400';
                        $text = $valueColor[$color] ?? 'text-gray-600';
                    @endphp
                    <div>
                        <div class="mb-1 flex items-center justify-between gap-2">
                            <span class="text-xs font-medium text-gray-600">{{ $metric['label'] }}</span>
                            <span class="text-xs font-semibold {{ $text }}">{{ $metric['value'] }}</span>
                        </div>
                        <div class="h-1.5 w-full rounded-full bg-gray-100">
                            <div class="h-1.5 rounded-full {{ $bar }}" style="width: {{ min(100, (int) ($metric['percentage'] ?? 0)) }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    </div>

    <div class="mb-5 grid grid-cols-1 gap-5 lg:grid-cols-2">
        <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
            <div class="flex items-center justify-between border-b border-gray-100 px-5 py-4">
                <div>
                    <h2 class="text-sm font-semibold text-gray-900">Live exams now</h2>
                    <p class="text-xs text-gray-500">Published exams inside their schedule window</p>
                </div>
                <a href="{{ route('superadmin.exams.index') }}" class="text-xs font-semibold text-blue-600 hover:text-blue-700">View all</a>
            </div>
            <div class="divide-y divide-gray-100">
                @forelse($liveExamList as $exam)
                    <a href="{{ route('superadmin.exams.show', $exam->id) }}" class="flex items-center justify-between gap-3 px-5 py-3.5 hover:bg-gray-50">
                        <div class="min-w-0">
                            <p class="truncate font-semibold text-gray-900">{{ $exam->title }}</p>
                            <p class="text-xs text-gray-500">{{ $exam->school->name ?? 'Institution' }} · Class {{ $exam->class ?? '—' }}</p>
                        </div>
                        <div class="text-right">
                            <span class="inline-flex rounded-full bg-red-100 px-2 py-0.5 text-[11px] font-semibold text-red-800">Live</span>
                            <p class="mt-1 text-xs text-gray-500">{{ $exam->in_progress_count ?? 0 }} active</p>
                        </div>
                    </a>
                @empty
                    <div class="px-5 py-12 text-center text-sm text-gray-500">No exams are live right now.</div>
                @endforelse
            </div>
        </section>

        <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
            <div class="flex items-center justify-between border-b border-gray-100 px-5 py-4">
                <div>
                    <h2 class="text-sm font-semibold text-gray-900">Recent activity</h2>
                    <p class="text-xs text-gray-500">Latest security / login events</p>
                </div>
                <a href="{{ route('superadmin.security.logs') }}" class="text-xs font-semibold text-blue-600 hover:text-blue-700">View all</a>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="border-b border-gray-100 bg-gray-50 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                            <th class="px-5 py-3">User</th>
                            <th class="px-3 py-3">Event</th>
                            <th class="px-3 py-3">When</th>
                            <th class="px-4 py-3 text-right">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($recentActivities as $log)
                            <tr class="hover:bg-gray-50/80">
                                <td class="px-5 py-3">
                                    <div class="font-medium text-gray-900">{{ $log->user->name ?? 'System' }}</div>
                                    <div class="text-xs text-gray-400 truncate max-w-[180px]">{{ $log->description ?? '—' }}</div>
                                </td>
                                <td class="px-3 py-3 text-gray-700">{{ $log->event }}</td>
                                <td class="px-3 py-3 text-gray-500">{{ optional($log->created_at)->diffForHumans() }}</td>
                                <td class="px-4 py-3 text-right">
                                    @if($log->event === 'login')
                                        <span class="inline-flex rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-800">Success</span>
                                    @elseif($log->event === 'failed')
                                        <span class="inline-flex rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-semibold text-red-800">Failed</span>
                                    @else
                                        <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700">Info</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-5 py-12 text-center text-gray-500">No recent activity.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Active institutions</p>
            <p class="mt-1 text-lg font-bold text-emerald-700">{{ number_format($activeInstitutions) }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Suspended</p>
            <p class="mt-1 text-lg font-bold text-red-700">{{ number_format($inactiveInstitutions) }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Draft exams</p>
            <p class="mt-1 text-lg font-bold text-amber-700">{{ number_format($draftExams) }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Students in exam</p>
            <p class="mt-1 text-lg font-bold text-gray-900">{{ number_format($inProgressAttempts) }}</p>
        </div>
    </div>
</div>
@endsection
