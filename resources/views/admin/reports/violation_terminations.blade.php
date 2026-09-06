@extends('layouts.admin')

@section('title', 'Violation Reports')

@section('breadcrumb')
    Home &gt; Reports &gt; <strong>Violation Reports</strong>
@endsection

@section('content')
<div class="admin-violation-page" x-data="{ filtersOpen: true }">
    {{-- Header --}}
    <div class="mb-6 flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-[#1e3a5f]">Violation Reports</h1>
            <p class="mt-1 text-sm text-gray-500">Track proctoring violations, case references, and elimination proof.</p>
        </div>
        <div class="flex flex-wrap gap-3">
            <a href="{{ route('admin.reports.violation-terminations.export', request()->query()) }}" class="admin-btn-outline">
                <i class="bi bi-file-earmark-spreadsheet"></i> Export CSV
            </a>
            <a href="{{ route('admin.reports.exams') }}" class="admin-btn-outline">
                <i class="bi bi-journal-text"></i> Exam Reports
            </a>
        </div>
    </div>

    {{-- Stats --}}
    <section class="admin-violation-stats">
        <div class="admin-violation-stat admin-violation-stat--total">
            <span class="admin-violation-stat__label">Students with Violations</span>
            <span class="admin-violation-stat__value">{{ number_format($stats['total']) }}</span>
        </div>
        <div class="admin-violation-stat admin-violation-stat--eliminated">
            <span class="admin-violation-stat__label">Eliminated</span>
            <span class="admin-violation-stat__value">{{ number_format($stats['eliminated']) }}</span>
        </div>
        <div class="admin-violation-stat">
            <span class="admin-violation-stat__label">This Month</span>
            <span class="admin-violation-stat__value">{{ number_format($stats['this_month']) }}</span>
        </div>
        <div class="admin-violation-stat">
            <span class="admin-violation-stat__label">Exams Affected</span>
            <span class="admin-violation-stat__value">{{ number_format($stats['unique_exams']) }}</span>
        </div>
    </section>

    {{-- Filters --}}
    <div class="admin-form-card mb-6">
        <div class="admin-form-card-header">
            <div>
                <h2 class="admin-form-card-title">Search &amp; Filters</h2>
                <p class="mt-0.5 text-xs text-gray-500">Use case ref (VRC-…) or event ref (VIO-…) for quick lookup.</p>
            </div>
            <button type="button" class="admin-violation-filter-toggle lg:hidden" :class="filtersOpen && 'is-open'" @click="filtersOpen = !filtersOpen">
                <span x-text="filtersOpen ? 'Hide filters' : 'Show filters'"></span>
                <i class="bi bi-chevron-down text-xs"></i>
            </button>
        </div>

        <form method="GET" class="admin-form-section" x-bind:class="filtersOpen ? '' : 'hidden lg:block'">
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4">
                <div>
                    <label class="admin-form-label">Reference No.</label>
                    <input type="text" name="reference" value="{{ request('reference') }}" placeholder="VRC-... or VIO-..." class="admin-form-input">
                </div>
                <div>
                    <label class="admin-form-label">Search Student</label>
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex w-10 items-center justify-center text-gray-400">
                            <i class="bi bi-search text-sm"></i>
                        </span>
                        <input type="text" name="search" value="{{ request('search') }}" placeholder="Name, admission, email" class="admin-form-input !pl-10">
                    </div>
                </div>
                <div>
                    <label class="admin-form-label">Exam</label>
                    <div class="relative">
                        <select name="exam_id" class="admin-form-input appearance-none !pr-10">
                            <option value="">All exams</option>
                            @foreach($exams as $exam)
                                <option value="{{ $exam->id }}" @selected(request('exam_id') == $exam->id)>{{ $exam->title }} (Class {{ $exam->class }})</option>
                            @endforeach
                        </select>
                        <i class="bi bi-chevron-down pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-sm text-gray-400"></i>
                    </div>
                </div>
                <div>
                    <label class="admin-form-label">Class</label>
                    <input type="text" name="class" value="{{ request('class') }}" placeholder="e.g. 10" class="admin-form-input">
                </div>
                <div>
                    <label class="admin-form-label">Min Violations</label>
                    <input type="number" name="min_violations" min="1" value="{{ request('min_violations') }}" placeholder="Any" class="admin-form-input">
                </div>
                <div>
                    <label class="admin-form-label">Status</label>
                    <div class="relative">
                        <select name="status_filter" class="admin-form-input appearance-none !pr-10">
                            <option value="all" @selected(request('status_filter', 'all') === 'all')>All with violations</option>
                            <option value="eliminated" @selected(request('status_filter') === 'eliminated')>Eliminated only</option>
                        </select>
                        <i class="bi bi-chevron-down pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-sm text-gray-400"></i>
                    </div>
                </div>
                <div>
                    <label class="admin-form-label">Violation Type</label>
                    <div class="relative">
                        <select name="violation_type" class="admin-form-input appearance-none !pr-10">
                            <option value="">All types</option>
                            @foreach($violationTypes as $type)
                                <option value="{{ $type }}" @selected(request('violation_type') === $type)>{{ ucfirst(str_replace('_', ' ', $type)) }}</option>
                            @endforeach
                        </select>
                        <i class="bi bi-chevron-down pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-sm text-gray-400"></i>
                    </div>
                </div>
                <div>
                    <label class="admin-form-label">From Date</label>
                    <input type="date" name="date_from" value="{{ request('date_from') }}" class="admin-form-input">
                </div>
                <div>
                    <label class="admin-form-label">To Date</label>
                    <input type="date" name="date_to" value="{{ request('date_to') }}" class="admin-form-input">
                </div>
            </div>

            <div class="admin-form-footer !px-0 !pb-0 !border-t-0 !pt-5">
                <a href="{{ route('admin.reports.violation-terminations') }}" class="admin-btn-outline">Reset</a>
                <button type="submit" class="admin-btn-primary">
                    <i class="bi bi-funnel"></i> Apply Filters
                </button>
            </div>
        </form>
    </div>

    {{-- Results --}}
    <div class="admin-form-card">
        <div class="admin-form-card-header">
            <div>
                <h2 class="admin-form-card-title">Violation Cases</h2>
                <p class="mt-0.5 text-xs text-gray-500">{{ $attempts->total() }} record(s) found</p>
            </div>
        </div>

        {{-- Mobile cards --}}
        <div class="space-y-4 p-4 sm:hidden">
            @forelse($attempts as $attempt)
                @php
                    $lastViolation = $attempt->violations->first();
                    $isEliminated = $attempt->status === 'terminated' && str_contains(strtolower($attempt->terminated_reason ?? ''), 'violation');
                    $caseRef = $attempt->violationCaseRef();
                @endphp
                <article class="rounded-2xl border border-[#ededed] bg-white p-4 shadow-sm">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex min-w-0 items-start gap-3">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-[#3386b7] text-sm font-bold text-white">
                                {{ strtoupper(substr($attempt->user->name ?? '?', 0, 1)) }}
                            </div>
                            <div class="min-w-0">
                                <div class="truncate font-semibold text-gray-900">{{ $attempt->user->name ?? 'Unknown' }}</div>
                                <div class="text-xs text-gray-500">{{ $attempt->user->admission_number ?? '-' }}</div>
                            </div>
                        </div>
                        <span class="admin-violation-badge {{ $isEliminated ? 'admin-violation-badge--eliminated' : 'admin-violation-badge--warning' }}">
                            {{ $isEliminated ? 'Eliminated' : str_replace('_', ' ', $attempt->status) }}
                        </span>
                    </div>

                    <div class="mt-3 flex items-center gap-2">
                        <span class="admin-violation-ref">{{ $caseRef }}</span>
                        <button type="button" class="admin-violation-ref__copy" title="Copy reference" onclick="copyText({{ json_encode($caseRef) }}, { button: this, successMessage: 'Reference copied', copiedLabel: '✓' })">
                            <i class="bi bi-clipboard text-xs"></i>
                        </button>
                    </div>

                    <dl class="mt-4 grid grid-cols-2 gap-3 text-sm">
                        <div>
                            <dt class="text-xs text-gray-400">Exam</dt>
                            <dd class="mt-0.5 font-medium text-gray-800">{{ $attempt->exam->title ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-gray-400">Violations</dt>
                            <dd class="mt-0.5"><span class="admin-violation-count">{{ $attempt->violations_count }}</span></dd>
                        </div>
                        <div class="col-span-2">
                            <dt class="text-xs text-gray-400">Last violation</dt>
                            <dd class="mt-0.5 capitalize text-gray-700">{{ $lastViolation ? str_replace('_', ' ', $lastViolation->type) : '—' }}</dd>
                        </div>
                    </dl>

                    @if($lastViolation && ($lastViolation->face_snapshot_path || $lastViolation->screen_snapshot_path))
                        <div class="mt-3 flex gap-2">
                            @if($lastViolation->face_snapshot_path)
                                <a href="{{ route('admin.reports.exams.violations.snapshot', ['violation' => $lastViolation->id, 'kind' => 'face']) }}" target="_blank" class="admin-violation-thumb">
                                    <img src="{{ route('admin.reports.exams.violations.snapshot', ['violation' => $lastViolation->id, 'kind' => 'face']) }}" alt="Face" class="h-14 w-20 object-cover">
                                </a>
                            @endif
                            @if($lastViolation->screen_snapshot_path)
                                <a href="{{ route('admin.reports.exams.violations.snapshot', ['violation' => $lastViolation->id, 'kind' => 'screen']) }}" target="_blank" class="admin-violation-thumb">
                                    <img src="{{ route('admin.reports.exams.violations.snapshot', ['violation' => $lastViolation->id, 'kind' => 'screen']) }}" alt="Screen" class="h-14 w-24 object-cover">
                                </a>
                            @endif
                        </div>
                    @endif

                    <div class="mt-4 flex flex-wrap gap-2 border-t border-[#ededed] pt-4">
                        <a href="{{ route('admin.reports.violation-terminations.detail', $attempt->id) }}" class="admin-btn-primary !py-2 !text-xs">
                            Audit Trail
                        </a>
                        <a href="{{ route('admin.reports.violation-terminations.evidence', $attempt->id) }}" class="admin-btn-outline !py-2 !text-xs">
                            <i class="bi bi-file-zip"></i> ZIP
                        </a>
                    </div>
                </article>
            @empty
                <div class="admin-violation-empty">
                    <div class="admin-violation-empty__icon"><i class="bi bi-shield-check"></i></div>
                    <p class="text-sm font-medium text-gray-700">No violation cases found</p>
                    <p class="mt-1 text-xs text-gray-500">Try adjusting filters or wait for proctoring events during live exams.</p>
                </div>
            @endforelse
        </div>

        {{-- Desktop table --}}
        <div class="hidden overflow-x-auto sm:block">
            <table class="w-full min-w-[960px] text-left text-sm text-gray-600">
                <thead class="border-b border-[#ededed] bg-[#f9fafb] text-xs font-semibold uppercase tracking-wide text-gray-700">
                    <tr>
                        <th class="px-5 py-3.5">Case Ref.</th>
                        <th class="px-5 py-3.5">Student</th>
                        <th class="px-5 py-3.5">Exam</th>
                        <th class="px-5 py-3.5">Count</th>
                        <th class="px-5 py-3.5">Last Violation</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5">Updated</th>
                        <th class="px-5 py-3.5">Proof</th>
                        <th class="px-5 py-3.5 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#ededed]">
                    @forelse($attempts as $attempt)
                        @php
                            $lastViolation = $attempt->violations->first();
                            $isEliminated = $attempt->status === 'terminated' && str_contains(strtolower($attempt->terminated_reason ?? ''), 'violation');
                            $caseRef = $attempt->violationCaseRef();
                        @endphp
                        <tr class="transition hover:bg-gray-50/80">
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-1.5">
                                    <span class="admin-violation-ref">{{ $caseRef }}</span>
                                    <button type="button" class="admin-violation-ref__copy" title="Copy reference" onclick="copyText({{ json_encode($caseRef) }}, { button: this, successMessage: 'Reference copied', copiedLabel: '✓' })">
                                        <i class="bi bi-clipboard text-xs"></i>
                                    </button>
                                </div>
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[#3386b7] text-xs font-bold text-white">
                                        {{ strtoupper(substr($attempt->user->name ?? '?', 0, 1)) }}
                                    </div>
                                    <div>
                                        <div class="font-medium text-gray-900">{{ $attempt->user->name ?? 'Unknown' }}</div>
                                        <div class="text-xs text-gray-500">{{ $attempt->user->admission_number ?? '-' }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-4">
                                <div class="font-medium text-gray-800">{{ $attempt->exam->title ?? '-' }}</div>
                                <div class="text-xs text-gray-500">Class {{ $attempt->exam->class ?? '-' }} · {{ $attempt->exam->subject ?? '-' }}</div>
                            </td>
                            <td class="px-5 py-4">
                                <span class="admin-violation-count">{{ $attempt->violations_count }}</span>
                            </td>
                            <td class="px-5 py-4">
                                @if($lastViolation)
                                    <span class="capitalize text-gray-800">{{ str_replace('_', ' ', $lastViolation->type) }}</span>
                                    <div class="text-xs text-gray-400">{{ \Carbon\Carbon::parse($lastViolation->occurred_at)->format('d M Y, H:i') }}</div>
                                @else
                                    <span class="text-gray-400">—</span>
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                @if($isEliminated)
                                    <span class="admin-violation-badge admin-violation-badge--eliminated">Eliminated</span>
                                @elseif($attempt->status === 'in_progress')
                                    <span class="admin-violation-badge admin-violation-badge--progress">In progress</span>
                                @else
                                    <span class="admin-violation-badge admin-violation-badge--warning">{{ str_replace('_', ' ', $attempt->status) }}</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-gray-600">{{ $attempt->updated_at?->format('d M Y, H:i') ?? '—' }}</td>
                            <td class="px-5 py-4">
                                @if($lastViolation && ($lastViolation->face_snapshot_path || $lastViolation->screen_snapshot_path))
                                    <div class="flex items-center gap-2">
                                        @if($lastViolation->face_snapshot_path)
                                            <a href="{{ route('admin.reports.exams.violations.snapshot', ['violation' => $lastViolation->id, 'kind' => 'face']) }}" target="_blank" class="admin-violation-thumb" title="Face snapshot">
                                                <img src="{{ route('admin.reports.exams.violations.snapshot', ['violation' => $lastViolation->id, 'kind' => 'face']) }}" alt="Face" class="h-10 w-14 object-cover">
                                            </a>
                                        @endif
                                        @if($lastViolation->screen_snapshot_path)
                                            <a href="{{ route('admin.reports.exams.violations.snapshot', ['violation' => $lastViolation->id, 'kind' => 'screen']) }}" target="_blank" class="admin-violation-thumb" title="Screen snapshot">
                                                <img src="{{ route('admin.reports.exams.violations.snapshot', ['violation' => $lastViolation->id, 'kind' => 'screen']) }}" alt="Screen" class="h-10 w-16 object-cover">
                                            </a>
                                        @endif
                                    </div>
                                @else
                                    <span class="text-xs text-gray-400">No proof</span>
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('admin.reports.violation-terminations.evidence', $attempt->id) }}" class="admin-btn-outline !px-2.5 !py-1.5 !text-xs" title="Download evidence ZIP">
                                        <i class="bi bi-file-zip"></i>
                                    </a>
                                    <a href="{{ route('admin.reports.violation-terminations.detail', $attempt->id) }}" class="admin-btn-primary !px-3 !py-1.5 !text-xs">
                                        Audit
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9">
                                <div class="admin-violation-empty">
                                    <div class="admin-violation-empty__icon"><i class="bi bi-shield-check"></i></div>
                                    <p class="text-sm font-medium text-gray-700">No violation cases found</p>
                                    <p class="mt-1 text-xs text-gray-500">Try adjusting filters or wait for proctoring events during live exams.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($attempts->hasPages())
            <div class="border-t border-[#ededed] px-5 py-4">
                {{ $attempts->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
