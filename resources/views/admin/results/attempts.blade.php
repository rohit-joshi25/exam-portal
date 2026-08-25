@extends('layouts.admin')
@section('title', 'Manual Checking')

@section('content')
<div class="max-w-7xl mx-auto">
    <div class="mb-4">
        <h1 class="text-2xl font-bold text-gray-900">Manual Checking</h1>
        <p class="mt-1 text-sm text-gray-500">Open student papers, verify answers, then approve or reject.</p>
    </div>

    @include('admin.results.partials.evaluation-nav')

    @if(session('success'))
        <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ session('error') }}</div>
    @endif

    <div class="mb-5 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Submitted</p>
            <p class="mt-1 text-xl font-bold text-gray-900">{{ number_format($summary['total'] ?? 0) }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Pending</p>
            <p class="mt-1 text-xl font-bold text-amber-700">{{ number_format($summary['pending'] ?? 0) }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Approved</p>
            <p class="mt-1 text-xl font-bold text-emerald-700">{{ number_format($summary['approved'] ?? 0) }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Rejected</p>
            <p class="mt-1 text-xl font-bold text-red-700">{{ number_format($summary['rejected'] ?? 0) }}</p>
        </div>
    </div>

    @if(!isset($class))
        <form method="GET" class="mb-5 grid grid-cols-1 gap-3 rounded-xl border border-gray-200 bg-white p-4 shadow-sm md:grid-cols-3">
            <div>
                <label class="mb-1 block text-xs font-medium text-gray-500">Search exam</label>
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Exam title or subject"
                       class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-gray-500">Status</label>
                <select name="status" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                    <option value="">All statuses</option>
                    <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>Approved</option>
                    <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>Rejected</option>
                </select>
            </div>
            <div class="flex items-end gap-2">
                <button type="submit" class="inline-flex flex-1 items-center justify-center rounded-lg bg-slate-900 px-3 py-2 text-sm font-semibold text-white hover:bg-slate-800">Filter</button>
                <a href="{{ route('admin.results.attempts') }}" class="inline-flex items-center justify-center rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">Reset</a>
            </div>
        </form>

        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <h2 class="mb-4 text-sm font-semibold text-gray-900">Select class</h2>
            <div class="grid grid-cols-2 gap-3 md:grid-cols-4 lg:grid-cols-6">
                @forelse($classes as $className => $classAttempts)
                    <a href="{{ route('admin.results.attempts', array_filter(['class' => $className, 'q' => request('q'), 'status' => request('status')])) }}"
                       class="rounded-xl border border-gray-200 bg-slate-50 p-4 text-center transition hover:border-slate-400 hover:bg-white">
                        <div class="text-lg font-bold text-gray-900">{{ $className }}</div>
                        <div class="mt-1 text-xs text-gray-500">{{ $classAttempts->count() }} attempt{{ $classAttempts->count() === 1 ? '' : 's' }}</div>
                        @php $pending = $classAttempts->where('approval_status', 'pending')->count(); @endphp
                        @if($pending > 0)
                            <div class="mt-2 text-xs font-semibold text-amber-700">{{ $pending }} pending</div>
                        @endif
                    </a>
                @empty
                    <div class="col-span-full rounded-xl border border-dashed border-gray-300 px-6 py-16 text-center text-gray-500">
                        No submitted attempts found.
                    </div>
                @endforelse
            </div>
        </div>
    @else
        <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <a href="{{ route('admin.results.attempts', array_filter(['q' => request('q'), 'status' => request('status')])) }}" class="text-xs font-medium text-blue-600 hover:text-blue-700">← All classes</a>
                <h2 class="mt-1 text-xl font-bold text-gray-900">Class {{ $class }}</h2>
            </div>
        </div>

        <form method="GET" action="{{ route('admin.results.attempts') }}" class="mb-4 flex flex-wrap gap-2">
            <input type="hidden" name="class" value="{{ $class }}">
            @if(request('q'))<input type="hidden" name="q" value="{{ request('q') }}">@endif
            @if(request('status'))<input type="hidden" name="status" value="{{ request('status') }}">@endif
            <input type="text" name="student" value="{{ request('student') }}" placeholder="Search student"
                   class="min-w-[220px] flex-1 rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
            <button type="submit" class="rounded-lg bg-slate-900 px-3 py-2 text-sm font-semibold text-white hover:bg-slate-800">Search</button>
        </form>

        <form method="POST" action="{{ route('admin.results.bulk-approve') }}" class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm"
              data-confirm="Approve all selected pending results?" data-confirm-ok="Approve">
            @csrf
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 bg-gray-50 px-4 py-3">
                <label class="inline-flex items-center gap-2 text-sm text-gray-600">
                    <input type="checkbox" class="rounded border-gray-300" onclick="document.querySelectorAll('.attempt-checkbox').forEach(c => c.checked = this.checked)">
                    Select pending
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
                            <th class="px-3 py-3">Exam</th>
                            <th class="px-3 py-3 text-right">Score</th>
                            <th class="px-3 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @php $rowCount = 0; @endphp
                        @forelse($students as $studentAttempts)
                            @foreach($studentAttempts as $attempt)
                                @php $rowCount++; @endphp
                                <tr class="hover:bg-gray-50/80">
                                    <td class="px-4 py-3">
                                        @if($attempt->approval_status == 'pending')
                                            <input type="checkbox" name="attempt_ids[]" value="{{ $attempt->id }}" class="attempt-checkbox rounded border-gray-300">
                                        @endif
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="font-semibold text-gray-900">{{ $attempt->user->name ?? '—' }}</div>
                                        <div class="text-xs text-gray-400">{{ $attempt->user->roll_no ?? '' }}</div>
                                    </td>
                                    <td class="px-3 py-3 text-gray-700">
                                        <div>{{ $attempt->exam->title ?? '—' }}</div>
                                        <div class="text-xs text-gray-400">{{ $attempt->exam->subject ?? '' }}</div>
                                    </td>
                                    <td class="px-3 py-3 text-right tabular-nums text-gray-800">
                                        {{ $attempt->score ?? 0 }}@if($attempt->exam?->total_marks) / {{ $attempt->exam->total_marks }}@endif
                                    </td>
                                    <td class="px-3 py-3">
                                        @if($attempt->approval_status == 'pending')
                                            <span class="inline-flex rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-800">Pending</span>
                                        @elseif($attempt->approval_status == 'approved')
                                            <span class="inline-flex rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-800">Approved</span>
                                        @else
                                            <span class="inline-flex rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-semibold text-red-800">Rejected</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <a href="{{ route('admin.results.viewAttempt', $attempt->id) }}"
                                           class="inline-flex items-center rounded-lg bg-slate-900 px-2.5 py-1.5 text-xs font-semibold text-white hover:bg-slate-800">
                                            Check paper
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-16 text-center text-gray-500">No attempts found for this class.</td>
                            </tr>
                        @endforelse
                        @if($rowCount === 0 && $students->isNotEmpty())
                            <tr>
                                <td colspan="6" class="px-5 py-16 text-center text-gray-500">No attempts match your search.</td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </form>
    @endif
</div>
@endsection
