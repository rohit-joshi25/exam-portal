@extends('layouts.superadmin')

@section('title', $school->name.' · Institution 360')

@section('content')
@php
    $status = strtolower((string) ($metrics['status'] ?? ''));
    $badge = match ($status) {
        'active' => ['label' => 'Active', 'class' => 'bg-emerald-100 text-emerald-800 ring-emerald-600/20'],
        'inactive' => ['label' => 'Inactive', 'class' => 'bg-slate-100 text-slate-700 ring-slate-500/20'],
        'draft' => ['label' => 'Draft', 'class' => 'bg-amber-100 text-amber-900 ring-amber-600/20'],
        default => ['label' => $status !== '' ? ucfirst($status) : 'Unknown', 'class' => 'bg-gray-100 text-gray-700 ring-gray-500/20'],
    };
    $roleLabel = fn ($role) => match ($role) {
        'school_admin' => 'Institution admin',
        'sub_admin' => 'Sub admin',
        'invigilator' => 'Invigilator',
        'staff' => 'Staff',
        default => ucfirst(str_replace('_', ' ', (string) $role)),
    };
    $tabs = [
        'overview' => 'Overview',
        'students' => 'Students',
        'exams' => 'Exams',
        'usage' => 'Usage & monitoring',
        'olympiad' => 'Olympiad',
        'integrity' => 'Integrity',
        'support' => 'Support',
        'staff' => 'Staff',
    ];
    $usage = $examUsage['summary'] ?? [];
    $violationRate = ($metrics['attempts_count'] ?? 0) > 0
        ? round(($metrics['violations_count'] / $metrics['attempts_count']) * 100, 1)
        : 0;
    $completionRate = ($metrics['attempts_count'] ?? 0) > 0
        ? round(($metrics['submitted_attempts'] / $metrics['attempts_count']) * 100, 1)
        : 0;
@endphp
<div class="max-w-7xl mx-auto" x-data="{ tab: @js($tab) }">
    @if(session('success'))
        <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ session('error') }}</div>
    @endif
    <div class="mb-6 flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
        <div class="flex items-start gap-4">
            @if($school->logo)
                <img src="{{ public_storage_url($school->logo) }}" alt="" class="h-14 w-14 rounded-xl border border-gray-200 object-contain bg-white">
            @else
                <div class="flex h-14 w-14 items-center justify-center rounded-xl bg-slate-100 text-lg font-bold text-slate-600">
                    {{ strtoupper(substr($school->name, 0, 1)) }}
                </div>
            @endif
            <div>
                <a href="{{ route('superadmin.schools.analytics') }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-800">← Institution insights</a>
                <div class="mt-1 flex flex-wrap items-center gap-2">
                    <h1 class="text-2xl font-bold text-gray-900">{{ $school->name }}</h1>
                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset {{ $badge['class'] }}">{{ $badge['label'] }}</span>
                </div>
                <p class="mt-1 text-sm text-gray-500">
                    Code <span class="font-mono">{{ $school->code }}</span>
                    @if($school->city) · {{ $school->city }} @endif
                    @if($school->board) · {{ $school->board }} @endif
                </p>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-4">
            @include('superadmin.schools.partials.health-score-badge', ['health' => $health, 'size' => 'lg'])
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('superadmin.schools.show', $school->id) }}" class="rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">Profile</a>
                <a href="{{ route('superadmin.schools.edit', $school->id) }}" class="rounded-lg bg-slate-900 px-3 py-2 text-sm font-semibold text-white hover:bg-slate-800">Edit</a>
            </div>
        </div>
    </div>

    <nav class="mb-5 flex flex-wrap gap-1 overflow-x-auto rounded-xl border border-gray-200 bg-white p-1 shadow-sm">
        @foreach($tabs as $key => $label)
            <button type="button" @click="tab = @js($key)"
                :class="tab === @js($key) ? 'bg-indigo-600 text-white shadow' : 'text-gray-600 hover:bg-gray-100'"
                class="shrink-0 rounded-lg px-3 py-2 text-xs font-semibold transition">
                {{ $label }}
            </button>
        @endforeach
    </nav>

    {{-- Overview --}}
    <div x-show="tab === 'overview'" x-cloak class="space-y-5">
        <div class="grid grid-cols-2 gap-3 lg:grid-cols-4 xl:grid-cols-8">
            @foreach([
                ['Students', $metrics['students_count']],
                ['Staff', $metrics['staff_count']],
                ['Exams', $metrics['exams_count']],
                ['Published', $metrics['published_exams_count']],
                ['Attempts', $metrics['attempts_count']],
                ['Avg score', $metrics['avg_score']],
                ['Violations', $metrics['violations_count']],
                ['Open tickets', $metrics['open_tickets']],
            ] as [$label, $value])
                <div class="rounded-xl border border-gray-200 bg-white p-3 shadow-sm">
                    <p class="text-[10px] uppercase tracking-wide text-gray-400">{{ $label }}</p>
                    <p class="mt-1 text-lg font-bold text-gray-900">{{ is_numeric($value) ? number_format($value) : $value }}</p>
                </div>
            @endforeach
        </div>

        <div class="grid gap-5 lg:grid-cols-3">
            <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm lg:col-span-2">
                <h2 class="text-sm font-semibold text-gray-900">7-day attempt trend</h2>
                <div class="mt-4 flex h-32 items-end gap-2">
                    @foreach($attemptTrend as $day)
                        @php $h = $trendPeak > 0 ? max(4, ($day['count'] / $trendPeak) * 100) : 4; @endphp
                        <div class="flex flex-1 flex-col items-center gap-1">
                            <span class="text-[10px] font-medium">{{ $day['count'] }}</span>
                            <div class="w-full rounded-t bg-indigo-500" style="height: {{ $h }}%"></div>
                            <span class="text-[10px] text-gray-500">{{ $day['label'] }}</span>
                        </div>
                    @endforeach
                </div>
            </section>
            <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <h2 class="text-sm font-semibold text-gray-900">Health factors</h2>
                <ul class="mt-3 space-y-2 text-sm">
                    @forelse($health['factors'] as $factor)
                        <li class="flex gap-2 {{ $factor['impact'] === 'negative' ? 'text-red-700' : 'text-emerald-700' }}">
                            <span>{{ $factor['impact'] === 'negative' ? '−' : '+' }}</span>
                            <span>{{ $factor['label'] }}</span>
                        </li>
                    @empty
                        <li class="text-gray-500">No notable factors — institution looks healthy.</li>
                    @endforelse
                </ul>
            </section>
        </div>

        <div class="grid gap-5 md:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                <p class="text-xs text-gray-500">Completion rate</p>
                <p class="mt-1 text-2xl font-bold text-gray-900">{{ $completionRate }}%</p>
            </div>
            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                <p class="text-xs text-gray-500">Violation rate</p>
                <p class="mt-1 text-2xl font-bold {{ $violationRate > 10 ? 'text-red-700' : 'text-gray-900' }}">{{ $violationRate }}%</p>
            </div>
            <div class="rounded-xl border border-indigo-200 bg-indigo-50 p-4 shadow-sm">
                <p class="text-xs text-indigo-700">Monitoring hours</p>
                <p class="mt-1 text-2xl font-bold text-indigo-900">{{ number_format($usage['monitoring_hours_total'] ?? 0, 1) }}</p>
                <p class="mt-1 text-xs text-indigo-600">{{ number_format($usage['unique_students'] ?? 0) }} students · {{ number_format($usage['held'] ?? 0) }} held</p>
            </div>
            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                <p class="text-xs text-gray-500">Olympiad revenue</p>
                <p class="mt-1 text-2xl font-bold text-emerald-700">₹{{ number_format($revenueTotal, 2) }}</p>
            </div>
        </div>

        @if($admin)
        <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <h2 class="text-sm font-semibold text-gray-900">Primary institution admin</h2>
            <p class="mt-2 text-sm"><span class="font-medium">{{ $admin->name }}</span> · {{ $admin->email }}</p>
        </section>
        @endif
    </div>

    {{-- Students --}}
    <div x-show="tab === 'students'" x-cloak>
        <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
            <div class="border-b border-gray-100 px-5 py-3"><h2 class="text-sm font-semibold text-gray-900">Students</h2></div>
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="border-b bg-gray-50 text-left text-xs font-semibold uppercase text-gray-500">
                            <th class="px-5 py-2.5">Student</th>
                            <th class="px-3 py-2.5">Class</th>
                            <th class="px-3 py-2.5">Joined</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @forelse($students as $student)
                            <tr>
                                <td class="px-5 py-3">
                                    <div class="font-medium text-gray-900">{{ $student->name }}</div>
                                    <div class="text-xs text-gray-500">{{ $student->admission_number ?: $student->email }}</div>
                                </td>
                                <td class="px-3 py-3">{{ $student->grade ?: '—' }}</td>
                                <td class="px-3 py-3">{{ $student->created_at?->format('d M Y') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="px-5 py-10 text-center text-gray-500">No students found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    {{-- Exams --}}
    <div x-show="tab === 'exams'" x-cloak>
        <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
            <div class="border-b border-gray-100 px-5 py-3"><h2 class="text-sm font-semibold text-gray-900">Exams & results</h2></div>
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="border-b bg-gray-50 text-left text-xs font-semibold uppercase text-gray-500">
                            <th class="px-5 py-2.5">Exam</th>
                            <th class="px-3 py-2.5">Status</th>
                            <th class="px-3 py-2.5 text-right">Attempts</th>
                            <th class="px-3 py-2.5 text-right">Avg score</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @forelse($exams as $exam)
                            <tr>
                                <td class="px-5 py-3">
                                    <a href="{{ route('superadmin.exams.show', $exam->id) }}" class="font-medium text-indigo-700 hover:underline">{{ $exam->title }}</a>
                                    <div class="text-xs text-gray-500">Class {{ $exam->class }} · {{ $exam->subject }}</div>
                                </td>
                                <td class="px-3 py-3 capitalize">{{ $exam->status }}</td>
                                <td class="px-3 py-3 text-right tabular-nums">{{ number_format($exam->attempts_count) }}</td>
                                <td class="px-3 py-3 text-right tabular-nums">{{ $exam->attempts_avg_score !== null ? round((float) $exam->attempts_avg_score, 1) : '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-5 py-10 text-center text-gray-500">No exams.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    {{-- Usage & monitoring --}}
    <div x-show="tab === 'usage'" x-cloak class="space-y-5">
        <div class="grid grid-cols-2 gap-3 md:grid-cols-4 lg:grid-cols-6">
            @foreach([
                ['Published', $usage['published'] ?? 0],
                ['Held', $usage['held'] ?? 0],
                ['Live now', $usage['live_now'] ?? 0],
                ['Students', $usage['unique_students'] ?? 0],
                ['Attempts', $usage['attempts_started'] ?? 0],
                ['Monitoring hrs', $usage['monitoring_hours_total'] ?? 0],
            ] as [$label, $value])
                <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                    <p class="text-xs text-gray-500">{{ $label }}</p>
                    <p class="mt-1 text-xl font-bold text-gray-900">{{ $label === 'Monitoring hrs' ? number_format((float) $value, 1) : number_format((int) $value) }}</p>
                </div>
            @endforeach
        </div>
        <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
            <div class="border-b border-gray-100 px-5 py-3">
                <h2 class="text-sm font-semibold text-gray-900">Exam participation & monitoring hours</h2>
                <p class="text-xs text-gray-500">Held = at least one student started the exam. Hours = active session time per attempt.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="border-b bg-gray-50 text-left text-xs font-semibold uppercase text-gray-500">
                            <th class="px-5 py-2.5">Exam</th>
                            <th class="px-3 py-2.5">Schedule</th>
                            <th class="px-3 py-2.5">Status</th>
                            <th class="px-3 py-2.5 text-right">Students</th>
                            <th class="px-3 py-2.5 text-right">Attempts</th>
                            <th class="px-3 py-2.5 text-right">Hours</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @forelse($examUsage['exams'] ?? [] as $examRow)
                            <tr>
                                <td class="px-5 py-3">
                                    <a href="{{ route('superadmin.exams.show', $examRow->id) }}" class="font-medium text-indigo-700 hover:underline">{{ $examRow->title }}</a>
                                    <div class="text-xs text-gray-500">Class {{ $examRow->class }}</div>
                                </td>
                                <td class="px-3 py-3 text-xs text-gray-600">{{ $examRow->schedule_label }}</td>
                                <td class="px-3 py-3 capitalize">{{ $examRow->status }}</td>
                                <td class="px-3 py-3 text-right tabular-nums">{{ number_format($examRow->students) }}</td>
                                <td class="px-3 py-3 text-right tabular-nums">{{ number_format($examRow->attempts) }}</td>
                                <td class="px-3 py-3 text-right tabular-nums font-semibold text-indigo-700">{{ number_format($examRow->monitoring_hours, 1) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-5 py-10 text-center text-gray-500">No exam activity for this institution yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    {{-- Olympiad --}}
    <div x-show="tab === 'olympiad'" x-cloak class="space-y-5">
        <div class="grid grid-cols-2 gap-3 md:grid-cols-4">
            @foreach([
                ['Registrations', $metrics['regs_count']],
                ['Paid', $metrics['paid_count']],
                ['Slotted', $metrics['slotted_count']],
                ['Paid, no slot', $metrics['paid_no_slot_count']],
            ] as [$label, $value])
                <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                    <p class="text-xs text-gray-500">{{ $label }}</p>
                    <p class="mt-1 text-xl font-bold text-gray-900">{{ number_format($value) }}</p>
                </div>
            @endforeach
        </div>
        <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <h2 class="text-sm font-semibold text-gray-900">Olympiad funnel</h2>
            <div class="mt-4 space-y-3">
                @foreach($olympiadFunnel as $step)
                    <div>
                        <div class="mb-1 flex justify-between text-sm">
                            <span>{{ $step['step'] }}</span>
                            <span>{{ number_format($step['count']) }} ({{ $step['pct'] }}%)</span>
                        </div>
                        <div class="h-2 rounded-full bg-gray-100"><div class="h-full rounded-full bg-emerald-500" style="width: {{ min(100, $step['pct']) }}%"></div></div>
                    </div>
                @endforeach
            </div>
            <p class="mt-4 text-sm font-semibold text-gray-800">Revenue: ₹{{ number_format($revenueTotal, 2) }}</p>
        </section>
        @if($noSlotRegs->isNotEmpty())
        <section class="overflow-hidden rounded-xl border border-amber-200 bg-white shadow-sm">
            <div class="border-b border-amber-100 bg-amber-50 px-5 py-3 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-sm font-semibold text-amber-900">Paid registrations missing slot</h2>
                    <p class="text-xs text-amber-800">Assign evenly across existing exam slots (create slots first if none exist).</p>
                </div>
                <form method="POST" action="{{ route('superadmin.schools.olympiad.bulk-assign-slots', $school->id) }}"
                      onsubmit="return confirm('Assign slots to all listed paid registrations that still have no slot?');">
                    @csrf
                    <button type="submit" class="rounded-lg bg-amber-700 px-3 py-2 text-xs font-semibold text-white hover:bg-amber-800">
                        Bulk assign slots
                    </button>
                </form>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="border-b bg-amber-50/50 text-left text-xs font-semibold uppercase text-amber-900/70">
                            <th class="px-5 py-2.5">Student</th>
                            <th class="px-3 py-2.5">Exam</th>
                            <th class="px-3 py-2.5">Registered</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @foreach($noSlotRegs as $reg)
                            <tr>
                                <td class="px-5 py-3">{{ $reg->user->name ?? $reg->name ?? '—' }}</td>
                                <td class="px-3 py-3">{{ $reg->exam->title ?? '—' }}</td>
                                <td class="px-3 py-3">{{ $reg->created_at?->format('d M Y') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
        @endif
    </div>

    {{-- Integrity --}}
    <div x-show="tab === 'integrity'" x-cloak>
        <div class="mb-4 grid grid-cols-3 gap-3">
            <div class="rounded-xl border bg-white p-4 shadow-sm">
                <p class="text-xs text-gray-500">Violations</p>
                <p class="text-xl font-bold">{{ number_format($metrics['violations_count']) }}</p>
            </div>
            <div class="rounded-xl border bg-white p-4 shadow-sm">
                <p class="text-xs text-gray-500">Violation rate</p>
                <p class="text-xl font-bold {{ $violationRate > 10 ? 'text-red-700' : '' }}">{{ $violationRate }}%</p>
            </div>
            <div class="rounded-xl border bg-white p-4 shadow-sm">
                <p class="text-xs text-gray-500">Attempts (7d)</p>
                <p class="text-xl font-bold">{{ number_format($metrics['attempts_7d']) }}</p>
            </div>
        </div>
        <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
            <div class="border-b px-5 py-3"><h2 class="text-sm font-semibold">Recent violations</h2></div>
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead><tr class="border-b bg-gray-50 text-left text-xs uppercase text-gray-500"><th class="px-5 py-2">Student</th><th class="px-3 py-2">Exam</th><th class="px-3 py-2">Type</th><th class="px-3 py-2">When</th></tr></thead>
                    <tbody class="divide-y">
                        @forelse($recentViolations as $v)
                            <tr>
                                <td class="px-5 py-3">{{ $v->user->name ?? '—' }}</td>
                                <td class="px-3 py-3">{{ $v->attempt?->exam?->title ?? '—' }}</td>
                                <td class="px-3 py-3">{{ str_replace('_', ' ', $v->type) }}</td>
                                <td class="px-3 py-3">{{ $v->occurred_at?->format('d M Y H:i') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-5 py-10 text-center text-gray-500">No violations for this institution.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    {{-- Support --}}
    <div x-show="tab === 'support'" x-cloak>
        <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
            <div class="border-b px-5 py-3">
                <h2 class="text-sm font-semibold">Open support tickets ({{ number_format($metrics['open_tickets']) }})</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead><tr class="border-b bg-gray-50 text-left text-xs uppercase text-gray-500"><th class="px-5 py-2">Subject</th><th class="px-3 py-2">Status</th><th class="px-3 py-2">Priority</th><th class="px-3 py-2">Opened</th></tr></thead>
                    <tbody class="divide-y">
                        @forelse($openTickets as $ticket)
                            <tr>
                                <td class="px-5 py-3">{{ $ticket->subject ?? $ticket->public_id ?? '—' }}</td>
                                <td class="px-3 py-3">{{ $ticket->status ?? '—' }}</td>
                                <td class="px-3 py-3">{{ $ticket->priority ?? '—' }}</td>
                                <td class="px-3 py-3">{{ isset($ticket->created_at) ? \Carbon\Carbon::parse($ticket->created_at)->format('d M Y') : '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-5 py-10 text-center text-gray-500">No open tickets.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t px-5 py-3">
                <a href="{{ route('superadmin.support.index') }}" class="text-sm font-semibold text-indigo-600 hover:text-indigo-800">Platform support inbox →</a>
            </div>
        </section>
    </div>

    {{-- Staff --}}
    <div x-show="tab === 'staff'" x-cloak>
        <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
            <div class="border-b px-5 py-3"><h2 class="text-sm font-semibold">Staff roster</h2></div>
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead><tr class="border-b bg-gray-50 text-left text-xs uppercase text-gray-500"><th class="px-5 py-2">Name</th><th class="px-3 py-2">Role</th><th class="px-3 py-2">Status</th></tr></thead>
                    <tbody class="divide-y">
                        @forelse($staff as $member)
                            <tr>
                                <td class="px-5 py-3">
                                    <div class="font-medium">{{ $member->name }}</div>
                                    <div class="text-xs text-gray-500">{{ $member->email }}</div>
                                </td>
                                <td class="px-3 py-3">{{ $roleLabel($member->role) }}</td>
                                <td class="px-3 py-3 capitalize">{{ $member->status ?: '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="px-5 py-10 text-center text-gray-500">No staff.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</div>
@endsection
