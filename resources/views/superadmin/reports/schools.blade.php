@extends('layouts.superadmin')

@section('title', 'Institution-wise Reports')

@section('content')
@php
    $statusBadge = fn ($status) => match ($status) {
        'active' => 'bg-emerald-100 text-emerald-800 ring-emerald-600/20',
        'inactive' => 'bg-slate-100 text-slate-700 ring-slate-500/20',
        'draft' => 'bg-amber-100 text-amber-900 ring-amber-600/20',
        default => 'bg-gray-100 text-gray-700 ring-gray-500/20',
    };
@endphp
<div class="max-w-7xl mx-auto">
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Institution-wise Reports</h1>
            <p class="mt-1 text-sm text-gray-500">Students, exams, and attempt activity by institution.</p>
        </div>
        <a href="{{ route('superadmin.reports.schools.export', request()->query()) }}"
           class="inline-flex items-center gap-1.5 rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
            Export CSV
        </a>
    </div>

    <div class="mb-5 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Institutions</p>
            <p class="mt-1 text-xl font-bold text-gray-900">{{ number_format($summary['total']) }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Active</p>
            <p class="mt-1 text-xl font-bold text-emerald-700">{{ number_format($summary['active']) }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Students</p>
            <p class="mt-1 text-xl font-bold text-gray-900">{{ number_format($summary['students']) }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Attempts</p>
            <p class="mt-1 text-xl font-bold text-gray-900">{{ number_format($summary['attempts']) }}</p>
        </div>
    </div>

    <form method="GET" class="mb-5 grid grid-cols-1 gap-3 rounded-xl border border-gray-200 bg-white p-4 shadow-sm md:grid-cols-4">
        <div class="md:col-span-2">
            <label class="mb-1 block text-xs font-medium text-gray-500">Search</label>
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Name, code, or city"
                   class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
        </div>
        <div>
            <label class="mb-1 block text-xs font-medium text-gray-500">Status</label>
            <select name="status" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                <option value="">Any status</option>
                <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                <option value="draft" {{ request('status') === 'draft' ? 'selected' : '' }}>Draft</option>
            </select>
        </div>
        <div class="flex items-end gap-2">
            <button type="submit" class="inline-flex flex-1 items-center justify-center rounded-lg bg-slate-900 px-3 py-2 text-sm font-semibold text-white hover:bg-slate-800">Filter</button>
            <a href="{{ route('superadmin.reports.schools') }}" class="inline-flex items-center justify-center rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">Reset</a>
        </div>
    </form>

    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-200 bg-gray-50 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                        <th class="px-5 py-3">Institution</th>
                        <th class="px-3 py-3">Code</th>
                        <th class="px-3 py-3 text-right">Staff</th>
                        <th class="px-3 py-3 text-right">Students</th>
                        <th class="px-3 py-3 text-right">Exams</th>
                        <th class="px-3 py-3 text-right">Attempts</th>
                        <th class="px-3 py-3 text-right">Avg score</th>
                        <th class="px-3 py-3">Status</th>
                        <th class="px-3 py-3">Joined</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($schools as $school)
                        <tr class="hover:bg-gray-50/80">
                            <td class="px-5 py-3.5">
                                <a href="{{ route('superadmin.schools.show', $school->id) }}" class="font-semibold text-gray-900 hover:text-blue-700">{{ $school->name }}</a>
                                <div class="text-xs text-gray-500">{{ $school->city ?: '—' }}</div>
                            </td>
                            <td class="px-3 py-3.5">
                                <span class="rounded-md bg-gray-100 px-2 py-1 font-mono text-xs text-gray-700">{{ $school->code }}</span>
                            </td>
                            <td class="px-3 py-3.5 text-right tabular-nums">{{ number_format($school->admins_count) }}</td>
                            <td class="px-3 py-3.5 text-right tabular-nums">{{ number_format($school->students_count) }}</td>
                            <td class="px-3 py-3.5 text-right tabular-nums">{{ number_format($school->exams_count) }}</td>
                            <td class="px-3 py-3.5 text-right tabular-nums">{{ number_format($school->attempts_count) }}</td>
                            <td class="px-3 py-3.5 text-right tabular-nums text-gray-800">
                                {{ $school->attempts_avg_score !== null ? number_format((float) $school->attempts_avg_score, 1) : '—' }}
                            </td>
                            <td class="px-3 py-3.5">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset {{ $statusBadge($school->status) }}">
                                    {{ ucfirst($school->status ?: 'unknown') }}
                                </span>
                            </td>
                            <td class="px-3 py-3.5 text-gray-600">{{ $school->created_at?->format('d M Y') }}</td>
                            <td class="px-4 py-3.5">
                                <div class="flex flex-wrap items-center justify-end gap-1.5">
                                    <a href="{{ route('superadmin.schools.show', $school->id) }}"
                                       class="inline-flex items-center rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50">View</a>
                                    <a href="{{ route('superadmin.reports.exams', ['school_id' => $school->id]) }}"
                                       class="inline-flex items-center rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50">Exams</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="px-5 py-16 text-center text-gray-500">No institutions match these filters.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($schools->hasPages())
            <div class="border-t border-gray-100 px-5 py-3">{{ $schools->links() }}</div>
        @endif
    </div>
</div>
@endsection
