@extends('layouts.superadmin')

@section('title', 'Exam Reports')

@section('content')
@php
    $statusBadge = fn ($status) => match ($status) {
        'published' => 'bg-emerald-100 text-emerald-800 ring-emerald-600/20',
        'closed' => 'bg-slate-100 text-slate-700 ring-slate-500/20',
        'draft' => 'bg-amber-100 text-amber-900 ring-amber-600/20',
        default => 'bg-gray-100 text-gray-700 ring-gray-500/20',
    };
@endphp
<div class="max-w-7xl mx-auto">
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Exam Reports</h1>
            <p class="mt-1 text-sm text-gray-500">All institution exams with attempts and status across the platform.</p>
        </div>
        <a href="{{ route('superadmin.reports.exams.export', request()->query()) }}"
           class="inline-flex items-center gap-1.5 rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
            Export CSV
        </a>
    </div>

    <div class="mb-5 grid grid-cols-2 gap-3 lg:grid-cols-5">
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Matching exams</p>
            <p class="mt-1 text-xl font-bold text-gray-900">{{ number_format($summary['total']) }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Published</p>
            <p class="mt-1 text-xl font-bold text-emerald-700">{{ number_format($summary['published']) }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Closed</p>
            <p class="mt-1 text-xl font-bold text-slate-700">{{ number_format($summary['closed']) }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Draft</p>
            <p class="mt-1 text-xl font-bold text-amber-700">{{ number_format($summary['draft']) }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Attempts</p>
            <p class="mt-1 text-xl font-bold text-gray-900">{{ number_format($summary['attempts']) }}</p>
        </div>
    </div>

    <form method="GET" class="mb-5 grid grid-cols-1 gap-3 rounded-xl border border-gray-200 bg-white p-4 shadow-sm md:grid-cols-5">
        <div class="md:col-span-2">
            <label class="mb-1 block text-xs font-medium text-gray-500">Search</label>
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Title, subject, or class"
                   class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
        </div>
        <div>
            <label class="mb-1 block text-xs font-medium text-gray-500">Institution</label>
            <select name="school_id" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                <option value="">All institutions</option>
                @foreach($schools as $school)
                    <option value="{{ $school->id }}" {{ (string) request('school_id') === (string) $school->id ? 'selected' : '' }}>{{ $school->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="mb-1 block text-xs font-medium text-gray-500">Status</label>
            <select name="status" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                <option value="">All statuses</option>
                <option value="draft" {{ request('status') === 'draft' ? 'selected' : '' }}>Draft</option>
                <option value="published" {{ request('status') === 'published' ? 'selected' : '' }}>Published</option>
                <option value="closed" {{ request('status') === 'closed' ? 'selected' : '' }}>Closed</option>
            </select>
        </div>
        <div class="flex items-end gap-2">
            <button type="submit" class="inline-flex flex-1 items-center justify-center rounded-lg bg-slate-900 px-3 py-2 text-sm font-semibold text-white hover:bg-slate-800">Filter</button>
            <a href="{{ route('superadmin.reports.exams') }}" class="inline-flex items-center justify-center rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">Reset</a>
        </div>
    </form>

    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-200 bg-gray-50 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                        <th class="px-5 py-3">Exam</th>
                        <th class="px-3 py-3">Institution</th>
                        <th class="px-3 py-3">Status</th>
                        <th class="px-3 py-3 text-right">Attempts</th>
                        <th class="px-3 py-3 text-right">Avg score</th>
                        <th class="px-3 py-3 text-right">Marks</th>
                        <th class="px-3 py-3">Created</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($exams as $exam)
                        <tr class="hover:bg-gray-50/80">
                            <td class="px-5 py-3.5">
                                <div class="font-semibold text-gray-900">{{ $exam->title }}</div>
                                <div class="text-xs text-gray-500">
                                    @if($exam->class) Class {{ $exam->class }} @endif
                                    @if($exam->subject) · {{ $exam->subject }} @endif
                                </div>
                            </td>
                            <td class="px-3 py-3.5 text-gray-800">
                                @if($exam->school)
                                    <a href="{{ route('superadmin.schools.show', $exam->school->id) }}" class="hover:text-blue-700">{{ $exam->school->name }}</a>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="px-3 py-3.5">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset {{ $statusBadge($exam->status) }}">
                                    {{ ucfirst($exam->status) }}
                                </span>
                            </td>
                            <td class="px-3 py-3.5 text-right tabular-nums text-gray-800">{{ number_format($exam->attempts_count) }}</td>
                            <td class="px-3 py-3.5 text-right tabular-nums text-gray-800">
                                {{ $exam->attempts_avg_score !== null ? number_format((float) $exam->attempts_avg_score, 1) : '—' }}
                            </td>
                            <td class="px-3 py-3.5 text-right tabular-nums text-gray-600">{{ $exam->total_marks ?? '—' }}</td>
                            <td class="px-3 py-3.5 text-gray-600">
                                <div>{{ $exam->created_at?->format('d M Y') }}</div>
                                <div class="text-xs text-gray-400">{{ $exam->created_at?->format('H:i') }}</div>
                            </td>
                            <td class="px-4 py-3.5 text-right">
                                <a href="{{ route('superadmin.exams.show', $exam->id) }}"
                                   class="inline-flex items-center rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50">
                                    View
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-5 py-16 text-center text-gray-500">No exams match these filters.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($exams->hasPages())
            <div class="border-t border-gray-100 px-5 py-3">{{ $exams->links() }}</div>
        @endif
    </div>
</div>
@endsection
