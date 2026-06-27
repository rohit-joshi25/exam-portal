@extends('layouts.admin')

@section('title', 'Violation Terminations')

@section('content')
<div class="max-w-7xl mx-auto space-y-6">
    <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
        <div>
            <h1 class="text-2xl font-semibold text-gray-800">Violation Reports</h1>
            <p class="text-sm text-gray-500">All students with proctoring violations. Filter to see only eliminated (terminated) students.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.reports.violation-terminations.export', request()->query()) }}"
               class="inline-flex items-center justify-center gap-2 rounded-lg border border-green-300 bg-green-50 px-4 py-2 text-sm text-green-700 hover:bg-green-100">
                <i class="bi bi-file-earmark-spreadsheet"></i> Export CSV
            </a>
            <a href="{{ route('admin.reports.exams') }}"
               class="inline-flex items-center justify-center rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                Exam Reports
            </a>
        </div>
    </div>

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="rounded-2xl border border-red-100 bg-red-50/60 p-5 shadow-sm">
            <div class="text-sm text-red-700">Students with Violations</div>
            <div class="mt-1 text-3xl font-bold text-red-900">{{ $stats['total'] }}</div>
        </div>
        <div class="rounded-2xl border border-amber-100 bg-amber-50/60 p-5 shadow-sm">
            <div class="text-sm text-amber-700">Eliminated (Terminated)</div>
            <div class="mt-1 text-3xl font-bold text-amber-900">{{ $stats['eliminated'] }}</div>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="text-sm text-gray-500">This Month</div>
            <div class="mt-1 text-3xl font-bold text-gray-800">{{ $stats['this_month'] }}</div>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="text-sm text-gray-500">Exams Affected</div>
            <div class="mt-1 text-3xl font-bold text-gray-800">{{ $stats['unique_exams'] }}</div>
        </div>
    </div>

    <form method="GET" class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
        <div class="mb-4 flex items-center gap-2 text-sm font-semibold text-gray-800">
            <i class="bi bi-funnel text-indigo-600"></i> Advanced Filters
        </div>
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4">
            <div>
                <label class="mb-1 block text-xs font-medium text-gray-600">Reference No.</label>
                <input type="text" name="reference" value="{{ request('reference') }}" placeholder="VRC-... or VIO-..."
                    class="w-full rounded-xl border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-gray-600">Search Student</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Name, admission, email, or ref"
                    class="w-full rounded-xl border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-gray-600">Exam</label>
                <select name="exam_id" class="w-full rounded-xl border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="">All exams</option>
                    @foreach($exams as $exam)
                        <option value="{{ $exam->id }}" @selected(request('exam_id') == $exam->id)>{{ $exam->title }} (Class {{ $exam->class }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-gray-600">Class</label>
                <input type="text" name="class" value="{{ request('class') }}" placeholder="e.g. 10"
                    class="w-full rounded-xl border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-gray-600">Min Violations</label>
                <input type="number" name="min_violations" min="1" value="{{ request('min_violations') }}" placeholder="Any"
                    class="w-full rounded-xl border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-gray-600">Status</label>
                <select name="status_filter" class="w-full rounded-xl border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="all" @selected(request('status_filter', 'all') === 'all')>All with violations</option>
                    <option value="eliminated" @selected(request('status_filter') === 'eliminated')>Eliminated only</option>
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-gray-600">Violation Type</label>
                <select name="violation_type" class="w-full rounded-xl border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="">All types</option>
                    @foreach($violationTypes as $type)
                        <option value="{{ $type }}" @selected(request('violation_type') === $type)>{{ ucfirst(str_replace('_', ' ', $type)) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-gray-600">From Date</label>
                <input type="date" name="date_from" value="{{ request('date_from') }}"
                    class="w-full rounded-xl border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-gray-600">To Date</label>
                <input type="date" name="date_to" value="{{ request('date_to') }}"
                    class="w-full rounded-xl border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
            </div>
            <div class="flex items-end gap-2">
                <button type="submit" class="flex-1 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">
                    Apply Filters
                </button>
                <a href="{{ route('admin.reports.violation-terminations') }}"
                   class="rounded-xl border border-gray-300 px-4 py-2.5 text-sm text-gray-600 hover:bg-gray-50">
                    Reset
                </a>
            </div>
        </div>
    </form>

    <div class="overflow-hidden rounded-3xl border border-gray-200 bg-white shadow-sm">
        <div class="space-y-4 p-4 sm:hidden">
            @forelse($attempts as $attempt)
                @php $lastViolation = $attempt->violations->first(); @endphp
                <div class="rounded-2xl border border-red-100 bg-red-50/30 p-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-start gap-3">
                            <span class="inline-flex rounded-lg bg-slate-100 px-2 py-1 font-mono text-[11px] font-bold text-slate-700">{{ $attempt->violationCaseRef() }}</span>
                            <div>
                            <div class="text-base font-semibold text-gray-800">{{ $attempt->user->name ?? 'Unknown' }}</div>
                            <div class="mt-1 text-xs text-gray-500">{{ $attempt->user->admission_number ?? '-' }}</div>
                            </div>
                        </div>
                        @php
                            $isEliminated = $attempt->status === 'terminated' && str_contains(strtolower($attempt->terminated_reason ?? ''), 'violation');
                        @endphp
                        <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $isEliminated ? 'bg-red-100 text-red-800' : 'bg-amber-100 text-amber-800' }}">
                            {{ $isEliminated ? 'Eliminated' : ucfirst(str_replace('_', ' ', $attempt->status)) }}
                        </span>
                    </div>
                    <div class="mt-3 space-y-1 text-sm text-gray-600">
                        <div><span class="text-gray-400">Exam:</span> {{ $attempt->exam->title ?? '-' }}</div>
                        <div><span class="text-gray-400">Violations:</span> {{ $attempt->violations_count }}</div>
                        <div><span class="text-gray-400">Last type:</span> {{ $lastViolation ? ucfirst(str_replace('_', ' ', $lastViolation->type)) : '-' }}</div>
                        <div><span class="text-gray-400">Updated:</span> {{ $attempt->updated_at?->format('d M Y H:i') ?? '-' }}</div>
                    </div>
                    @if($lastViolation && ($lastViolation->face_snapshot_path || $lastViolation->screen_snapshot_path))
                        <div class="mt-3 flex flex-wrap gap-2">
                            @if($lastViolation->face_snapshot_path)
                                <a href="{{ route('admin.reports.exams.violations.snapshot', ['violation' => $lastViolation->id, 'kind' => 'face']) }}" target="_blank">
                                    <img src="{{ route('admin.reports.exams.violations.snapshot', ['violation' => $lastViolation->id, 'kind' => 'face']) }}" alt="Face" class="h-14 w-20 rounded border border-gray-200 object-cover">
                                </a>
                            @endif
                            @if($lastViolation->screen_snapshot_path)
                                <a href="{{ route('admin.reports.exams.violations.snapshot', ['violation' => $lastViolation->id, 'kind' => 'screen']) }}" target="_blank">
                                    <img src="{{ route('admin.reports.exams.violations.snapshot', ['violation' => $lastViolation->id, 'kind' => 'screen']) }}" alt="Screen" class="h-14 w-24 rounded border border-gray-200 object-cover">
                                </a>
                            @endif
                        </div>
                    @endif
                    <div class="mt-4 flex flex-wrap gap-2">
                        <a href="{{ route('admin.reports.violation-terminations.detail', $attempt->id) }}"
                           class="inline-flex items-center gap-1 text-sm font-medium text-indigo-600">
                            View full audit <i class="bi bi-arrow-right"></i>
                        </a>
                        <a href="{{ route('admin.reports.violation-terminations.evidence', $attempt->id) }}"
                           class="inline-flex items-center gap-1 text-sm font-medium text-green-700">
                            <i class="bi bi-file-zip"></i> Download ZIP
                        </a>
                    </div>
                </div>
            @empty
                <div class="rounded-2xl border border-dashed border-slate-300 px-4 py-10 text-center text-gray-500">
                    No students with violations match your filters. Violations appear here as soon as a proctoring event is logged during an exam.
                </div>
            @endforelse
        </div>

        <div class="hidden overflow-x-auto sm:block">
            <table class="min-w-full text-sm">
                <thead class="bg-gray-50 text-xs uppercase text-gray-600">
                    <tr>
                        <th class="px-5 py-3 text-left">Case Ref.</th>
                        <th class="px-5 py-3 text-left">Student</th>
                        <th class="px-5 py-3 text-left">Exam</th>
                        <th class="px-5 py-3 text-left">Violations</th>
                        <th class="px-5 py-3 text-left">Last Violation</th>
                        <th class="px-5 py-3 text-left">Status</th>
                        <th class="px-5 py-3 text-left">Updated</th>
                        <th class="px-5 py-3 text-left">Snapshots</th>
                        <th class="px-5 py-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    @forelse($attempts as $attempt)
                        @php
                            $lastViolation = $attempt->violations->first();
                            $isEliminated = $attempt->status === 'terminated' && str_contains(strtolower($attempt->terminated_reason ?? ''), 'violation');
                        @endphp
                        <tr class="hover:bg-gray-50">
                            <td class="px-5 py-3">
                                <span class="font-mono text-xs font-semibold text-indigo-700">{{ $attempt->violationCaseRef() }}</span>
                            </td>
                            <td class="px-5 py-3">
                                <div class="font-medium text-gray-800">{{ $attempt->user->name ?? 'Unknown' }}</div>
                                <div class="text-xs text-gray-500">{{ $attempt->user->admission_number ?? '-' }}</div>
                            </td>
                            <td class="px-5 py-3">
                                <div class="text-gray-800">{{ $attempt->exam->title ?? '-' }}</div>
                                <div class="text-xs text-gray-500">Class {{ $attempt->exam->class ?? '-' }} • {{ $attempt->exam->subject ?? '-' }}</div>
                            </td>
                            <td class="px-5 py-3">
                                <span class="inline-flex items-center rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-bold text-red-800">{{ $attempt->violations_count }}</span>
                            </td>
                            <td class="px-5 py-3">
                                @if($lastViolation)
                                    <span class="capitalize text-gray-700">{{ str_replace('_', ' ', $lastViolation->type) }}</span>
                                    <div class="text-xs text-gray-400">{{ \Carbon\Carbon::parse($lastViolation->occurred_at)->format('d M H:i:s') }}</div>
                                @else
                                    <span class="text-gray-400">—</span>
                                @endif
                            </td>
                            <td class="px-5 py-3">
                                @if($isEliminated)
                                    <span class="inline-flex items-center rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-semibold text-red-800">Eliminated</span>
                                    @if($attempt->terminated_reason)
                                        <div class="mt-1 max-w-xs truncate text-xs text-gray-500" title="{{ $attempt->terminated_reason }}">{{ $attempt->terminated_reason }}</div>
                                    @endif
                                @else
                                    <span class="inline-flex items-center rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-medium capitalize text-amber-800">{{ str_replace('_', ' ', $attempt->status) }}</span>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-gray-600">{{ $attempt->updated_at?->format('d M Y H:i:s') ?? '—' }}</td>
                            <td class="px-5 py-3">
                                @if($lastViolation && ($lastViolation->face_snapshot_path || $lastViolation->screen_snapshot_path))
                                    <div class="flex items-center gap-2">
                                        @if($lastViolation->face_snapshot_path)
                                            <a href="{{ route('admin.reports.exams.violations.snapshot', ['violation' => $lastViolation->id, 'kind' => 'face']) }}" target="_blank" title="Face at last violation">
                                                <img src="{{ route('admin.reports.exams.violations.snapshot', ['violation' => $lastViolation->id, 'kind' => 'face']) }}" alt="Face" class="h-10 w-14 rounded border border-gray-200 object-cover">
                                            </a>
                                        @endif
                                        @if($lastViolation->screen_snapshot_path)
                                            <a href="{{ route('admin.reports.exams.violations.snapshot', ['violation' => $lastViolation->id, 'kind' => 'screen']) }}" target="_blank" title="Screen at last violation">
                                                <img src="{{ route('admin.reports.exams.violations.snapshot', ['violation' => $lastViolation->id, 'kind' => 'screen']) }}" alt="Screen" class="h-10 w-16 rounded border border-gray-200 object-cover">
                                            </a>
                                        @endif
                                    </div>
                                @else
                                    <span class="text-xs text-gray-400">—</span>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-right">
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('admin.reports.violation-terminations.evidence', $attempt->id) }}"
                                       class="inline-flex items-center rounded-lg border border-green-200 bg-green-50 px-2.5 py-1.5 text-xs font-medium text-green-700 hover:bg-green-100"
                                       title="Download all screenshots as ZIP">
                                        <i class="bi bi-file-zip"></i>
                                    </a>
                                    <a href="{{ route('admin.reports.violation-terminations.detail', $attempt->id) }}"
                                       class="inline-flex items-center rounded-lg bg-indigo-50 px-3 py-1.5 text-xs font-medium text-indigo-700 hover:bg-indigo-100">
                                        Audit Trail
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-6 py-10 text-center text-gray-500">No students eliminated by violations match your filters.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($attempts->hasPages())
            <div class="border-t px-4 py-3">
                {{ $attempts->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
