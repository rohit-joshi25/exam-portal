@extends('layouts.superadmin')

@section('title', 'Performance Analytics')

@section('content')
<div class="max-w-7xl mx-auto">
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Performance Analytics</h1>
            <p class="mt-1 text-sm text-gray-500">Platform-wide institutions, exams, attempts, and integrity signals.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('superadmin.reports.exams') }}" class="rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">Exam reports</a>
            <a href="{{ route('superadmin.reports.violations') }}" class="rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">Violations</a>
            <a href="{{ route('superadmin.reports.schools') }}" class="rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">Institutions</a>
        </div>
    </div>

    <div class="mb-5 grid grid-cols-2 gap-3 lg:grid-cols-4 xl:grid-cols-8">
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Institutions</p>
            <p class="mt-1 text-xl font-bold text-gray-900">{{ number_format($stats['total_schools']) }}</p>
            <p class="text-xs text-gray-400">{{ $stats['active_schools'] }} active</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Students</p>
            <p class="mt-1 text-xl font-bold text-gray-900">{{ number_format($stats['total_students']) }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Staff</p>
            <p class="mt-1 text-xl font-bold text-gray-900">{{ number_format($stats['total_admins']) }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Exams</p>
            <p class="mt-1 text-xl font-bold text-gray-900">{{ number_format($stats['total_exams']) }}</p>
            <p class="text-xs text-gray-400">{{ $stats['live_exams'] }} live now</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Attempts</p>
            <p class="mt-1 text-xl font-bold text-gray-900">{{ number_format($stats['total_attempts']) }}</p>
            <p class="text-xs text-gray-400">{{ $stats['attempts_7d'] }} in 7d</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Submitted</p>
            <p class="mt-1 text-xl font-bold text-gray-900">{{ number_format($stats['submitted_attempts']) }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Avg score</p>
            <p class="mt-1 text-xl font-bold text-gray-900">{{ number_format($stats['avg_score'], 1) }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Violations</p>
            <p class="mt-1 text-xl font-bold text-gray-900">{{ number_format($stats['violations']) }}</p>
            <p class="text-xs text-gray-400">{{ $stats['olympiad_paid'] }}/{{ $stats['olympiad_regs'] }} olympiad paid</p>
        </div>
    </div>

    <div class="mb-5 grid gap-5 lg:grid-cols-3">
        <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <h2 class="text-sm font-semibold text-gray-900">Exam status mix</h2>
            <div class="mt-4 space-y-3 text-sm">
                @foreach([
                    ['Draft', $stats['draft_exams'], 'bg-slate-400'],
                    ['Published', $stats['published_exams'], 'bg-emerald-500'],
                    ['Closed', $stats['closed_exams'], 'bg-blue-500'],
                ] as [$label, $count, $bar])
                    @php $pct = $stats['total_exams'] > 0 ? (int) round(($count / $stats['total_exams']) * 100) : 0; @endphp
                    <div>
                        <div class="mb-1 flex justify-between"><span class="text-gray-600">{{ $label }}</span><span class="font-semibold">{{ $count }}</span></div>
                        <div class="h-1.5 overflow-hidden rounded-full bg-gray-100"><div class="h-full {{ $bar }}" style="width: {{ $pct }}%"></div></div>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm lg:col-span-2">
            <h2 class="text-sm font-semibold text-gray-900">Attempts — last 7 days</h2>
            <div class="mt-4 flex items-end gap-2 h-32">
                @foreach($attemptTrend as $day)
                    @php $h = max(8, (int) round(($day['count'] / $trendPeak) * 100)); @endphp
                    <div class="flex flex-1 flex-col items-center gap-1">
                        <span class="text-[10px] text-gray-500">{{ $day['count'] }}</span>
                        <div class="w-full rounded-t bg-blue-500/80" style="height: {{ $h }}%"></div>
                        <span class="text-[10px] font-medium text-gray-600">{{ $day['label'] }}</span>
                    </div>
                @endforeach
            </div>
        </section>
    </div>

    <div class="grid gap-5 lg:grid-cols-3">
        <section class="rounded-xl border border-gray-200 bg-white shadow-sm overflow-hidden">
            <div class="border-b border-gray-100 px-5 py-3">
                <h2 class="text-sm font-semibold text-gray-900">Top institutions by attempts</h2>
            </div>
            <ul class="divide-y divide-gray-100">
                @forelse($topSchools as $school)
                    <li class="flex items-center justify-between gap-3 px-5 py-3 text-sm">
                        <a href="{{ route('superadmin.schools.show', $school->id) }}" class="font-medium text-gray-800 hover:text-blue-700">{{ $school->name }}</a>
                        <span class="rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-semibold text-blue-700">{{ number_format($school->attempts_count) }}</span>
                    </li>
                @empty
                    <li class="px-5 py-8 text-center text-sm text-gray-500">No attempt data yet.</li>
                @endforelse
            </ul>
            <div class="border-t border-gray-100 px-5 py-3 text-right">
                <a href="{{ route('superadmin.reports.schools') }}" class="text-xs font-semibold text-blue-600 hover:text-blue-700">All institutions →</a>
            </div>
        </section>

        <section class="rounded-xl border border-gray-200 bg-white shadow-sm overflow-hidden lg:col-span-2">
            <div class="border-b border-gray-100 px-5 py-3">
                <h2 class="text-sm font-semibold text-gray-900">Recent exams</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="border-b border-gray-100 bg-gray-50 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                            <th class="px-5 py-2.5">Exam</th>
                            <th class="px-3 py-2.5">Institution</th>
                            <th class="px-3 py-2.5">Status</th>
                            <th class="px-3 py-2.5 text-right">Attempts</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($recentExams as $exam)
                            <tr class="hover:bg-gray-50/80">
                                <td class="px-5 py-3">
                                    <a href="{{ route('superadmin.exams.show', $exam->id) }}" class="font-medium text-gray-900 hover:text-blue-700">{{ $exam->title }}</a>
                                    <div class="text-xs text-gray-400">{{ $exam->created_at?->diffForHumans() }}</div>
                                </td>
                                <td class="px-3 py-3 text-gray-700">{{ $exam->school->name ?? '—' }}</td>
                                <td class="px-3 py-3"><span class="text-xs font-semibold text-gray-600">{{ ucfirst($exam->status) }}</span></td>
                                <td class="px-3 py-3 text-right tabular-nums">{{ number_format($exam->attempts_count) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-5 py-8 text-center text-gray-500">No exams yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-gray-100 px-5 py-3 text-right">
                <a href="{{ route('superadmin.reports.exams') }}" class="text-xs font-semibold text-blue-600 hover:text-blue-700">All exam reports →</a>
            </div>
        </section>
    </div>

    @if($violationTypes->isNotEmpty())
        <section class="mt-5 rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between gap-3">
                <h2 class="text-sm font-semibold text-gray-900">Top violation types</h2>
                <a href="{{ route('superadmin.reports.violations') }}" class="text-xs font-semibold text-blue-600 hover:text-blue-700">View all →</a>
            </div>
            <div class="mt-4 flex flex-wrap gap-2">
                @foreach($violationTypes as $row)
                    <span class="inline-flex items-center gap-2 rounded-full bg-red-50 px-3 py-1 text-xs font-semibold text-red-800">
                        {{ str_replace('_', ' ', $row->type) }}
                        <span class="rounded-full bg-white px-1.5 text-red-700">{{ $row->total }}</span>
                    </span>
                @endforeach
            </div>
        </section>
    @endif
</div>
@endsection
