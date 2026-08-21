@extends('layouts.admin')

@section('title', 'Reset Attempt')

@section('content')
<div class="max-w-7xl mx-auto">
    <div class="mb-4">
        <h1 class="text-2xl font-bold text-gray-900">Reset Attempt</h1>
        <p class="mt-1 text-sm text-gray-500">Clear a student’s exam attempt so they can sit the paper again. This deletes answers and related attempt data.</p>
    </div>

    @if(session('success'))
        <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ session('error') }}</div>
    @endif

    <div class="mb-5 grid grid-cols-3 gap-3">
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Total attempts</p>
            <p class="mt-1 text-xl font-bold text-gray-900">{{ number_format($summary['total'] ?? 0) }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">In progress</p>
            <p class="mt-1 text-xl font-bold text-amber-700">{{ number_format($summary['in_progress'] ?? 0) }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Submitted</p>
            <p class="mt-1 text-xl font-bold text-gray-900">{{ number_format($summary['submitted'] ?? 0) }}</p>
        </div>
    </div>

    <form method="GET" class="mb-5 grid grid-cols-1 gap-3 rounded-xl border border-gray-200 bg-white p-4 shadow-sm md:grid-cols-4">
        <div class="md:col-span-2">
            <label class="mb-1 block text-xs font-medium text-gray-500">Search</label>
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Student name, admission, roll, exam"
                   class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
        </div>
        <div>
            <label class="mb-1 block text-xs font-medium text-gray-500">Exam</label>
            <select name="exam_id" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                <option value="">All exams</option>
                @foreach($exams as $exam)
                    <option value="{{ $exam->id }}" @selected((string) request('exam_id') === (string) $exam->id)>
                        {{ $exam->title }}@if($exam->class) ({{ $exam->class }})@endif
                    </option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="mb-1 block text-xs font-medium text-gray-500">Status</label>
            <select name="status" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                <option value="">Any</option>
                <option value="in_progress" @selected(request('status') === 'in_progress')>In progress</option>
                <option value="submitted" @selected(request('status') === 'submitted')>Submitted</option>
                <option value="terminated" @selected(request('status') === 'terminated')>Terminated</option>
            </select>
        </div>
        <div class="md:col-span-4 flex gap-2">
            <button type="submit" class="inline-flex items-center rounded-lg bg-slate-900 px-3 py-2 text-sm font-semibold text-white hover:bg-slate-800">Filter</button>
            <a href="{{ route('admin.students.reset-attempt') }}" class="inline-flex items-center rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">Reset filters</a>
        </div>
    </form>

    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-200 bg-gray-50 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                        <th class="px-5 py-3">Student</th>
                        <th class="px-3 py-3">Exam</th>
                        <th class="px-3 py-3">Status</th>
                        <th class="px-3 py-3 text-right">Score</th>
                        <th class="px-3 py-3">Submitted</th>
                        <th class="px-4 py-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($attempts as $attempt)
                        <tr class="hover:bg-gray-50/80">
                            <td class="px-5 py-3.5">
                                <div class="font-semibold text-gray-900">{{ $attempt->user->name ?? '—' }}</div>
                                <div class="text-xs text-gray-400">
                                    {{ $attempt->user->admission_number ?? $attempt->user->roll_no ?? '' }}
                                </div>
                            </td>
                            <td class="px-3 py-3.5">
                                <div class="font-medium text-gray-800">{{ $attempt->exam->title ?? '—' }}</div>
                                <div class="text-xs text-gray-400">#{{ $attempt->exam_id }} · {{ $attempt->exam->subject ?? '' }}</div>
                            </td>
                            <td class="px-3 py-3.5">
                                @php $st = strtolower((string) ($attempt->status ?? '')); @endphp
                                @if($st === 'in_progress')
                                    <span class="inline-flex rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-800">In progress</span>
                                @elseif($attempt->submitted_at)
                                    <span class="inline-flex rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-800">Submitted</span>
                                @elseif($st === 'terminated')
                                    <span class="inline-flex rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-semibold text-red-800">Terminated</span>
                                @else
                                    <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700">{{ ucfirst($st ?: '—') }}</span>
                                @endif
                            </td>
                            <td class="px-3 py-3.5 text-right tabular-nums text-gray-800">{{ $attempt->score ?? '—' }}</td>
                            <td class="px-3 py-3.5 text-gray-600">
                                {{ optional($attempt->submitted_at)->format('d M Y H:i') ?? '—' }}
                            </td>
                            <td class="px-4 py-3.5 text-right">
                                <form method="POST" action="{{ route('admin.students.reset-attempt.store') }}"
                                      data-confirm="Reset attempt for {{ $attempt->user->name ?? 'this student' }} on {{ $attempt->exam->title ?? 'this exam' }}? Answers and attempt history for this exam will be deleted."
                                      data-confirm-danger data-confirm-ok="Reset attempt">
                                    @csrf
                                    <input type="hidden" name="user_id" value="{{ $attempt->user_id }}">
                                    <input type="hidden" name="exam_id" value="{{ $attempt->exam_id }}">
                                    <button type="submit" class="inline-flex items-center rounded-lg bg-red-600 px-2.5 py-1.5 text-xs font-semibold text-white hover:bg-red-700">
                                        Reset
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-16 text-center text-gray-500">
                                <p class="font-medium text-gray-700">No attempts found</p>
                                <p class="mt-1 text-sm">Try another search, or wait until a student has started an exam.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($attempts->hasPages())
            <div class="border-t border-gray-100 px-5 py-3">{{ $attempts->links() }}</div>
        @endif
    </div>
</div>
@endsection
