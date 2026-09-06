@extends('layouts.admin')
@section('title', 'Auto Evaluation')

@section('content')
<div class="max-w-7xl mx-auto">
    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Auto Evaluation</h1>
            <p class="mt-1 text-sm text-gray-500">Review auto-scored submissions and approve or reject results.</p>
        </div>
    </div>

    @include('admin.results.partials.evaluation-nav')

    @if(session('success'))
        <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ session('error') }}</div>
    @endif

    <div class="mb-5 grid grid-cols-2 gap-3 lg:grid-cols-3">
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Pending approvals</p>
            <p class="mt-1 text-xl font-bold text-amber-700">{{ number_format($summary['pending'] ?? 0) }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Exams with pending</p>
            <p class="mt-1 text-xl font-bold text-gray-900">{{ number_format($summary['exams'] ?? 0) }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Approved today</p>
            <p class="mt-1 text-xl font-bold text-emerald-700">{{ number_format($summary['approved_today'] ?? 0) }}</p>
        </div>
    </div>

    @if(!isset($exam))
        <form method="GET" class="mb-5 grid grid-cols-1 gap-3 rounded-xl border border-gray-200 bg-white p-4 shadow-sm md:grid-cols-4">
            <div class="md:col-span-2">
                <label class="mb-1 block text-xs font-medium text-gray-500">Search exam</label>
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Title, subject, class"
                       class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-gray-500">Class</label>
                <select name="class" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                    <option value="">All classes</option>
                    @foreach(($classes ?? []) as $className)
                        <option value="{{ $className }}" {{ request('class') == $className ? 'selected' : '' }}>{{ $className }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-end gap-2">
                <button type="submit" class="inline-flex flex-1 items-center justify-center rounded-lg bg-slate-900 px-3 py-2 text-sm font-semibold text-white hover:bg-slate-800">Filter</button>
                <a href="{{ route('admin.results.pending') }}" class="inline-flex items-center justify-center rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">Reset</a>
            </div>
        </form>

        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <h2 class="mb-4 text-sm font-semibold text-gray-900">Select exam</h2>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @forelse($exams as $examId => $examAttempts)
                    @php $first = $examAttempts->first(); @endphp
                    <a href="{{ route('admin.results.pending', array_filter(['exam' => $examId, 'q' => request('q'), 'class' => request('class')])) }}"
                       class="rounded-xl border border-gray-200 bg-slate-50 p-4 transition hover:border-slate-400 hover:bg-white">
                        <div class="font-semibold text-gray-900">{{ $first?->exam?->title ?? 'Exam #'.$examId }}</div>
                        <div class="mt-1 text-sm text-gray-500">
                            Class {{ $first?->exam?->class ?? '—' }}
                            @if($first?->exam?->subject) · {{ $first->exam->subject }} @endif
                        </div>
                        <div class="mt-3 inline-flex rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-800">
                            {{ $examAttempts->count() }} pending
                        </div>
                    </a>
                @empty
                    <div class="col-span-full rounded-xl border border-dashed border-gray-300 px-6 py-16 text-center text-gray-500">
                        <p class="font-medium text-gray-700">No pending evaluations</p>
                        <p class="mt-1 text-sm">Submitted exams awaiting approval will appear here.</p>
                    </div>
                @endforelse
            </div>
        </div>
    @else
        <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <a href="{{ route('admin.results.pending') }}" class="text-xs font-medium text-blue-600 hover:text-blue-700">← All exams</a>
                <h2 class="mt-1 text-xl font-bold text-gray-900">{{ $exam->title }}</h2>
                <p class="text-sm text-gray-500">Class {{ $exam->class }}@if($exam->subject) · {{ $exam->subject }}@endif · pending student results</p>
            </div>
        </div>

        <form method="GET" action="{{ route('admin.results.pending') }}" class="mb-4 flex flex-wrap gap-2">
            <input type="hidden" name="exam" value="{{ $exam->id }}">
            <input type="text" name="student" value="{{ request('student') }}" placeholder="Search student name / roll"
                   class="min-w-[220px] flex-1 rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
            <button type="submit" class="rounded-lg bg-slate-900 px-3 py-2 text-sm font-semibold text-white hover:bg-slate-800">Search</button>
            <a href="{{ route('admin.results.pending', ['exam' => $exam->id]) }}" class="rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">Clear</a>
        </form>

        <form method="POST" action="{{ route('admin.results.bulk-approve') }}" class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm"
              data-confirm="Approve all selected results?" data-confirm-ok="Approve">
            @csrf
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 bg-gray-50 px-4 py-3">
                <label class="inline-flex items-center gap-2 text-sm text-gray-600">
                    <input type="checkbox" class="rounded border-gray-300" onclick="document.querySelectorAll('.attempt-checkbox').forEach(c => c.checked = this.checked)">
                    Select all
                </label>
                <button type="submit" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">
                    Bulk approve
                </button>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="border-b border-gray-200 bg-gray-50 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                            <th class="px-4 py-3 w-10"></th>
                            <th class="px-4 py-3">Student</th>
                            <th class="px-3 py-3 text-right">Score</th>
                            <th class="px-3 py-3">Submitted</th>
                            <th class="px-3 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($attempts as $attempt)
                            <tr class="hover:bg-gray-50/80">
                                <td class="px-4 py-3">
                                    <input type="checkbox" name="attempt_ids[]" value="{{ $attempt->id }}" class="attempt-checkbox rounded border-gray-300">
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-semibold text-gray-900">{{ $attempt->user->name ?? '—' }}</div>
                                    <div class="text-xs text-gray-400">{{ $attempt->user->roll_no ?? $attempt->user->email ?? '' }}</div>
                                </td>
                                <td class="px-3 py-3 text-right">
                                    <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700">
                                        {{ $attempt->score ?? 0 }}@if($attempt->exam?->total_marks) / {{ $attempt->exam->total_marks }}@endif
                                    </span>
                                </td>
                                <td class="px-3 py-3 text-gray-600">
                                    {{ optional($attempt->submitted_at)->format('d M Y H:i') ?? '—' }}
                                </td>
                                <td class="px-3 py-3">
                                    <span class="inline-flex rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-800">Pending</span>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-wrap items-center justify-end gap-1.5">
                                        <a href="{{ route('admin.results.viewAttempt', $attempt->id) }}"
                                           class="inline-flex items-center rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50">Review</a>
                                        <button form="approve-{{ $attempt->id }}" class="inline-flex items-center rounded-lg bg-emerald-600 px-2.5 py-1.5 text-xs font-semibold text-white hover:bg-emerald-700">Approve</button>
                                        <button form="reject-{{ $attempt->id }}" class="inline-flex items-center rounded-lg bg-red-600 px-2.5 py-1.5 text-xs font-semibold text-white hover:bg-red-700">Reject</button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-16 text-center text-gray-500">No pending students for this exam.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($attempts instanceof \Illuminate\Pagination\AbstractPaginator && $attempts->hasPages())
                <div class="border-t border-gray-100 px-5 py-3">{{ $attempts->links() }}</div>
            @endif
        </form>

        @foreach($attempts as $attempt)
            <form id="approve-{{ $attempt->id }}" method="POST" action="{{ route('admin.results.approve', $attempt->id) }}" class="hidden" data-confirm="Approve this result?" data-confirm-ok="Approve">@csrf</form>
            <form id="reject-{{ $attempt->id }}" method="POST" action="{{ route('admin.results.reject', $attempt->id) }}" class="hidden" data-confirm="Reject this result?" data-confirm-danger data-confirm-ok="Reject">@csrf</form>
        @endforeach
    @endif
</div>
@endsection
