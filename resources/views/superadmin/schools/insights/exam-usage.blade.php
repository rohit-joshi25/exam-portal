@extends('layouts.superadmin')

@section('title', 'Exam Usage & Monitoring')

@section('content')
<div class="max-w-7xl mx-auto">
    <div class="mb-4">
        <h1 class="text-2xl font-bold text-gray-900">Exam Usage & Monitoring</h1>
        <p class="mt-1 text-sm text-gray-500">
            Published vs held exams, student participation, and proctoring session hours across the platform.
        </p>
    </div>

    @include('superadmin.schools.partials.schools-nav')
    @include('superadmin.schools.partials.insights-nav')

    <div class="mb-4 rounded-xl border border-indigo-100 bg-indigo-50/60 px-4 py-3 text-sm text-indigo-900">
        <strong>Monitoring hours</strong>
        @if(($summary['monitoring_hours_source'] ?? '') === 'proctor')
            = time invigilators spent watching LiveKit streams (proctor viewer sessions with heartbeats).
            Student exam session hours (proxy): <strong>{{ number_format($summary['student_session_hours_total'] ?? 0, 1) }}h</strong> all-time.
        @else
            = sum of active student exam sessions (attempt start → submit / last activity) until invigilators start watching streams.
            Proctor viewer hours will appear here once Live Monitor sessions are recorded.
        @endif
        Scheduled window hours = total exam slot duration for exams that were actually held.
        Mock exams are excluded from live exam counts.
    </div>

    <div class="mb-5 grid grid-cols-2 gap-3 md:grid-cols-4 xl:grid-cols-8">
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Published</p>
            <p class="mt-1 text-2xl font-bold text-gray-900">{{ number_format($summary['published']) }}</p>
        </div>
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 shadow-sm">
            <p class="text-xs text-emerald-700">Held (conducted)</p>
            <p class="mt-1 text-2xl font-bold text-emerald-800">{{ number_format($summary['held']) }}</p>
        </div>
        <div class="rounded-xl border border-sky-200 bg-sky-50 p-4 shadow-sm">
            <p class="text-xs text-sky-700">Live now</p>
            <p class="mt-1 text-2xl font-bold text-sky-900">{{ number_format($summary['live_now']) }}</p>
        </div>
        <div class="rounded-xl border border-violet-200 bg-violet-50 p-4 shadow-sm">
            <p class="text-xs text-violet-700">Upcoming</p>
            <p class="mt-1 text-2xl font-bold text-violet-900">{{ number_format($summary['upcoming']) }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Students taking exams</p>
            <p class="mt-1 text-2xl font-bold text-gray-900">{{ number_format($summary['unique_students']) }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Attempts started</p>
            <p class="mt-1 text-2xl font-bold text-gray-900">{{ number_format($summary['attempts_started']) }}</p>
        </div>
        <div class="rounded-xl border border-indigo-200 bg-indigo-50 p-4 shadow-sm">
            <p class="text-xs text-indigo-700">Monitoring hours (all time)</p>
            <p class="mt-1 text-2xl font-bold text-indigo-900">{{ number_format($summary['monitoring_hours_total'], 1) }}</p>
        </div>
        <div class="rounded-xl border border-indigo-200 bg-indigo-50 p-4 shadow-sm">
            <p class="text-xs text-indigo-700">Monitoring hours (30d)</p>
            <p class="mt-1 text-2xl font-bold text-indigo-900">{{ number_format($summary['monitoring_hours_30d'], 1) }}</p>
        </div>
    </div>

    <div class="mb-5 grid gap-3 md:grid-cols-4">
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Draft exams</p>
            <p class="mt-1 text-xl font-bold text-gray-900">{{ number_format($summary['draft']) }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Closed exams</p>
            <p class="mt-1 text-xl font-bold text-gray-900">{{ number_format($summary['closed']) }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Scheduled window hours (held)</p>
            <p class="mt-1 text-xl font-bold text-gray-900">{{ number_format($summary['scheduled_window_hours'], 1) }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">In progress now</p>
            <p class="mt-1 text-xl font-bold text-amber-700">{{ number_format($summary['attempts_in_progress']) }}</p>
        </div>
    </div>

    <section class="mb-5 overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="border-b border-gray-100 px-5 py-3">
            <h2 class="text-sm font-semibold text-gray-900">Monitoring hours trend (6 months)</h2>
        </div>
        <div class="px-5 py-4">
            <div class="flex h-36 items-end gap-2">
                @foreach($monthlyHours as $month)
                    @php $h = $hoursPeak > 0 ? max(4, ($month['hours'] / $hoursPeak) * 100) : 4; @endphp
                    <div class="flex flex-1 flex-col items-center gap-1">
                        <span class="text-[10px] font-medium text-gray-700">{{ number_format($month['hours'], 1) }}h</span>
                        <div class="w-full rounded-t bg-indigo-500" style="height: {{ $h }}%"></div>
                        <span class="text-[10px] text-gray-500">{{ $month['label'] }}</span>
                        <span class="text-[10px] text-gray-400">{{ $month['attempts'] }} att.</span>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <div class="grid gap-5 lg:grid-cols-2">
        <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
            <div class="border-b border-gray-100 px-5 py-3">
                <h2 class="text-sm font-semibold text-gray-900">By institution</h2>
                <p class="text-xs text-gray-500">Top institutions by monitoring hours and participation.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="border-b bg-gray-50 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                            <th class="px-5 py-2.5">Institution</th>
                            <th class="px-3 py-2.5 text-right">Published</th>
                            <th class="px-3 py-2.5 text-right">Held</th>
                            <th class="px-3 py-2.5 text-right">Students</th>
                            <th class="px-3 py-2.5 text-right">Hours</th>
                            <th class="px-3 py-2.5"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($byInstitution as $row)
                            <tr class="hover:bg-gray-50/80">
                                <td class="px-5 py-3">
                                    <div class="font-medium text-gray-900">{{ $row->school_name }}</div>
                                    <div class="text-xs text-gray-500">{{ $row->school_code }}</div>
                                </td>
                                <td class="px-3 py-3 text-right">{{ number_format($row->published_count) }}</td>
                                <td class="px-3 py-3 text-right">{{ number_format($row->held_count) }}</td>
                                <td class="px-3 py-3 text-right">{{ number_format($row->students_count) }}</td>
                                <td class="px-3 py-3 text-right font-semibold text-indigo-700">{{ number_format($row->monitoring_hours, 1) }}</td>
                                <td class="px-3 py-3 text-right">
                                    <a href="{{ route('superadmin.schools.360', ['school' => $row->school_id, 'tab' => 'usage']) }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-800">360</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-5 py-10 text-center text-gray-500">No exam activity yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
            <div class="border-b border-gray-100 px-5 py-3">
                <h2 class="text-sm font-semibold text-gray-900">Top exams by monitoring hours</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="border-b bg-gray-50 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                            <th class="px-5 py-2.5">Exam</th>
                            <th class="px-3 py-2.5 text-right">Students</th>
                            <th class="px-3 py-2.5 text-right">Attempts</th>
                            <th class="px-3 py-2.5 text-right">Hours</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($topExams as $exam)
                            <tr class="hover:bg-gray-50/80">
                                <td class="px-5 py-3">
                                    <div class="font-medium text-gray-900">{{ $exam->title }}</div>
                                    <div class="text-xs text-gray-500">{{ $exam->school_name }} · {{ ucfirst($exam->status) }}</div>
                                </td>
                                <td class="px-3 py-3 text-right">{{ number_format($exam->students_count) }}</td>
                                <td class="px-3 py-3 text-right">{{ number_format($exam->attempts_count) }}</td>
                                <td class="px-3 py-3 text-right font-semibold text-indigo-700">{{ number_format($exam->monitoring_hours, 1) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-5 py-10 text-center text-gray-500">No held exams yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</div>
@endsection
