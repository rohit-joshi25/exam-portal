@extends('layouts.superadmin')

@section('title', $school->name.' · Analytics')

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
@endphp
<div class="max-w-7xl mx-auto">
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <a href="{{ route('superadmin.schools.analytics') }}" class="text-xs font-semibold text-blue-600 hover:text-blue-700">← Institution Analytics</a>
            <div class="mt-2 flex flex-wrap items-center gap-2">
                <h1 class="text-2xl font-bold text-gray-900">{{ $school->name }}</h1>
                <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset {{ $badge['class'] }}">
                    {{ $badge['label'] }}
                </span>
            </div>
            <p class="mt-1 text-sm text-gray-500">
                Code <span class="font-mono text-gray-700">{{ $school->code }}</span>
                @if($school->city) · {{ $school->city }} @endif
                @if($school->board) · {{ $school->board }} @endif
            </p>
            <p class="mt-1 text-sm text-gray-500">Analytics breakdown for the overview columns.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('superadmin.schools.show', $school->id) }}"
               class="inline-flex items-center rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                Institution profile
            </a>
            <a href="{{ route('superadmin.schools.edit', $school->id) }}"
               class="inline-flex items-center rounded-lg bg-slate-900 px-3 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                Edit institution
            </a>
        </div>
    </div>

    <div class="mb-5 grid grid-cols-2 gap-3 lg:grid-cols-4 xl:grid-cols-8">
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Status</p>
            <p class="mt-1 text-sm font-bold text-gray-900">{{ $badge['label'] }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Students</p>
            <p class="mt-1 text-xl font-bold text-gray-900">{{ number_format($metrics['students_count']) }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Staff</p>
            <p class="mt-1 text-xl font-bold text-gray-900">{{ number_format($metrics['staff_count']) }}</p>
            <p class="text-xs text-gray-400">{{ $metrics['school_admin_count'] }} institution admin</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Exams</p>
            <p class="mt-1 text-xl font-bold text-gray-900">{{ number_format($metrics['exams_count']) }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Published</p>
            <p class="mt-1 text-xl font-bold text-emerald-700">{{ number_format($metrics['published_exams_count']) }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Olympiad regs</p>
            <p class="mt-1 text-xl font-bold text-gray-900">{{ number_format($metrics['regs_count']) }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Paid</p>
            <p class="mt-1 text-xl font-bold text-gray-900">{{ number_format($metrics['paid_count']) }}</p>
            <p class="text-xs text-gray-400">{{ $metrics['unpaid_count'] }} unpaid</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">No slot</p>
            <p class="mt-1 text-xl font-bold {{ $metrics['paid_no_slot_count'] > 0 ? 'text-amber-700' : 'text-gray-900' }}">
                {{ number_format($metrics['paid_no_slot_count']) }}
            </p>
            <p class="text-xs text-gray-400">{{ $metrics['slotted_count'] }} slotted</p>
        </div>
    </div>

    <div class="mb-5 grid gap-5 lg:grid-cols-3">
        <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <h2 class="text-sm font-semibold text-gray-900">Exam status</h2>
            <dl class="mt-4 space-y-3 text-sm">
                <div class="flex justify-between"><dt class="text-gray-500">Published</dt><dd class="font-semibold">{{ number_format($metrics['published_exams_count']) }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-500">Draft</dt><dd class="font-semibold">{{ number_format($metrics['draft_exams_count']) }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-500">Closed</dt><dd class="font-semibold">{{ number_format($metrics['closed_exams_count']) }}</dd></div>
                <div class="flex justify-between border-t border-gray-100 pt-3"><dt class="text-gray-500">Attempts (all)</dt><dd class="font-semibold">{{ number_format($metrics['attempts_count']) }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-500">Attempts (7d)</dt><dd class="font-semibold">{{ number_format($metrics['attempts_7d']) }}</dd></div>
            </dl>
        </section>

        <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <h2 class="text-sm font-semibold text-gray-900">Staff by role</h2>
            <ul class="mt-4 space-y-2 text-sm">
                @forelse($staffByRole as $role => $total)
                    <li class="flex items-center justify-between">
                        <span class="text-gray-600">{{ $roleLabel($role) }}</span>
                        <span class="font-semibold text-gray-900">{{ number_format($total) }}</span>
                    </li>
                @empty
                    <li class="text-gray-500">No staff linked yet.</li>
                @endforelse
            </ul>
        </section>

        <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <h2 class="text-sm font-semibold text-gray-900">Olympiad snapshot</h2>
            <dl class="mt-4 space-y-3 text-sm">
                <div class="flex justify-between"><dt class="text-gray-500">Total regs</dt><dd class="font-semibold">{{ number_format($metrics['regs_count']) }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-500">Paid</dt><dd class="font-semibold">{{ number_format($metrics['paid_count']) }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-500">Unpaid / failed</dt><dd class="font-semibold">{{ number_format($metrics['unpaid_count']) }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-500">Assigned slot</dt><dd class="font-semibold">{{ number_format($metrics['slotted_count']) }}</dd></div>
                <div class="flex justify-between border-t border-gray-100 pt-3">
                    <dt class="text-gray-500">Paid with no slot</dt>
                    <dd class="font-semibold {{ $metrics['paid_no_slot_count'] > 0 ? 'text-amber-700' : '' }}">{{ number_format($metrics['paid_no_slot_count']) }}</dd>
                </div>
            </dl>
        </section>
    </div>

    <div class="grid gap-5 lg:grid-cols-2">
        <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
            <div class="border-b border-gray-100 px-5 py-3">
                <h2 class="text-sm font-semibold text-gray-900">Staff</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="border-b border-gray-100 bg-gray-50 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                            <th class="px-5 py-2.5">Name</th>
                            <th class="px-3 py-2.5">Role</th>
                            <th class="px-3 py-2.5">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($staff as $member)
                            <tr>
                                <td class="px-5 py-3">
                                    <div class="font-medium text-gray-900">{{ $member->name }}</div>
                                    <div class="text-xs text-gray-500">{{ $member->email }}</div>
                                </td>
                                <td class="px-3 py-3 text-gray-700">{{ $roleLabel($member->role) }}</td>
                                <td class="px-3 py-3 text-gray-700">{{ ucfirst($member->status ?: '—') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="px-5 py-8 text-center text-gray-500">No staff found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
            <div class="border-b border-gray-100 px-5 py-3">
                <h2 class="text-sm font-semibold text-gray-900">Recent students</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="border-b border-gray-100 bg-gray-50 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                            <th class="px-5 py-2.5">Student</th>
                            <th class="px-3 py-2.5">Class</th>
                            <th class="px-3 py-2.5">Joined</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($students as $student)
                            <tr>
                                <td class="px-5 py-3">
                                    <div class="font-medium text-gray-900">{{ $student->name }}</div>
                                    <div class="text-xs text-gray-500">{{ $student->admission_number ?: $student->email }}</div>
                                </td>
                                <td class="px-3 py-3 text-gray-700">{{ $student->grade ?: '—' }}</td>
                                <td class="px-3 py-3 text-gray-600">{{ $student->created_at?->format('d M Y') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="px-5 py-8 text-center text-gray-500">No students found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <section class="mt-5 overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="border-b border-gray-100 px-5 py-3">
            <h2 class="text-sm font-semibold text-gray-900">Recent exams</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                        <th class="px-5 py-2.5">Exam</th>
                        <th class="px-3 py-2.5">Status</th>
                        <th class="px-3 py-2.5 text-right">Attempts</th>
                        <th class="px-3 py-2.5">Created</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($exams as $exam)
                        <tr>
                            <td class="px-5 py-3">
                                <a href="{{ route('superadmin.exams.show', $exam->id) }}" class="font-medium text-gray-900 hover:text-blue-700">{{ $exam->title }}</a>
                                <div class="text-xs text-gray-500">
                                    @if($exam->class) Class {{ $exam->class }} @endif
                                    @if($exam->subject) · {{ $exam->subject }} @endif
                                </div>
                            </td>
                            <td class="px-3 py-3 text-gray-700">{{ ucfirst($exam->status) }}</td>
                            <td class="px-3 py-3 text-right tabular-nums">{{ number_format($exam->attempts_count) }}</td>
                            <td class="px-3 py-3 text-gray-600">{{ $exam->created_at?->format('d M Y') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-5 py-8 text-center text-gray-500">No exams for this institution.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="mt-5 overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="border-b border-gray-100 px-5 py-3">
            <h2 class="text-sm font-semibold text-gray-900">Paid olympiad regs with no slot</h2>
            <p class="text-xs text-gray-500">These registrations are paid but still missing an exam slot assignment.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                        <th class="px-5 py-2.5">Student</th>
                        <th class="px-3 py-2.5">Exam</th>
                        <th class="px-3 py-2.5">Payment</th>
                        <th class="px-3 py-2.5">Registered</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($noSlotRegs as $reg)
                        <tr>
                            <td class="px-5 py-3">
                                <div class="font-medium text-gray-900">{{ $reg->user->name ?? '—' }}</div>
                                <div class="text-xs text-gray-500">{{ $reg->user->admission_number ?? '' }}</div>
                            </td>
                            <td class="px-3 py-3 text-gray-800">{{ $reg->exam->title ?? '—' }}</td>
                            <td class="px-3 py-3 text-gray-700">{{ str_replace('_', ' ', $reg->payment_status) }}</td>
                            <td class="px-3 py-3 text-gray-600">{{ $reg->created_at?->format('d M Y H:i') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-5 py-8 text-center text-gray-500">No paid registrations missing a slot.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
