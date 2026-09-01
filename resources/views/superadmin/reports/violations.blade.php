@extends('layouts.superadmin')

@section('title', 'Violation Reports')

@section('content')
<div class="max-w-7xl mx-auto">
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Violation Reports</h1>
            <p class="mt-1 text-sm text-gray-500">Integrity events across all institutions and live exams.</p>
        </div>
        <a href="{{ route('superadmin.reports.violations.export', request()->query()) }}"
           class="inline-flex items-center gap-1.5 rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
            Export CSV
        </a>
    </div>

    <div class="mb-5 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Total violations</p>
            <p class="mt-1 text-xl font-bold text-gray-900">{{ number_format($summary['total']) }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Today</p>
            <p class="mt-1 text-xl font-bold text-amber-700">{{ number_format($summary['today']) }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Last 7 days</p>
            <p class="mt-1 text-xl font-bold text-gray-900">{{ number_format($summary['7d']) }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Types</p>
            <p class="mt-1 text-xl font-bold text-gray-900">{{ number_format($summary['types']) }}</p>
        </div>
    </div>

    @if($types->isNotEmpty())
        <div class="mb-5 flex flex-wrap gap-2">
            @foreach($types as $type => $total)
                <a href="{{ route('superadmin.reports.violations', array_filter(['type' => $type, 'school_id' => request('school_id'), 'search' => request('search')])) }}"
                   class="inline-flex items-center gap-2 rounded-full px-3 py-1 text-xs font-semibold {{ request('type') === $type ? 'bg-red-600 text-white' : 'bg-red-50 text-red-800 hover:bg-red-100' }}">
                    {{ str_replace('_', ' ', $type) }}
                    <span class="rounded-full bg-white/80 px-1.5 text-red-700">{{ $total }}</span>
                </a>
            @endforeach
        </div>
    @endif

    <form method="GET" class="mb-5 grid grid-cols-1 gap-3 rounded-xl border border-gray-200 bg-white p-4 shadow-sm md:grid-cols-5">
        <div class="md:col-span-2">
            <label class="mb-1 block text-xs font-medium text-gray-500">Search</label>
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Student, admission no, exam, ref"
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
            <label class="mb-1 block text-xs font-medium text-gray-500">Type</label>
            <select name="type" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                <option value="">All types</option>
                @foreach($types->keys() as $type)
                    <option value="{{ $type }}" {{ request('type') === $type ? 'selected' : '' }}>{{ str_replace('_', ' ', $type) }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex items-end gap-2">
            <button type="submit" class="inline-flex flex-1 items-center justify-center rounded-lg bg-slate-900 px-3 py-2 text-sm font-semibold text-white hover:bg-slate-800">Filter</button>
            <a href="{{ route('superadmin.reports.violations') }}" class="inline-flex items-center justify-center rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">Reset</a>
        </div>
    </form>

    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-200 bg-gray-50 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                        <th class="px-5 py-3">Student</th>
                        <th class="px-3 py-3">Exam</th>
                        <th class="px-3 py-3">Institution</th>
                        <th class="px-3 py-3">Type</th>
                        <th class="px-3 py-3">Reference</th>
                        <th class="px-3 py-3">Occurred</th>
                        <th class="px-3 py-3">IP</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($violations as $violation)
                        <tr class="hover:bg-gray-50/80">
                            <td class="px-5 py-3.5">
                                <div class="font-semibold text-gray-900">{{ $violation->user->name ?? '—' }}</div>
                                <div class="text-xs text-gray-500">{{ $violation->user->admission_number ?? ($violation->user->email ?? '') }}</div>
                            </td>
                            <td class="px-3 py-3.5 text-gray-800">
                                @if($violation->attempt?->exam)
                                    <a href="{{ route('superadmin.exams.show', $violation->attempt->exam->id) }}" class="hover:text-blue-700">
                                        {{ $violation->attempt->exam->title }}
                                    </a>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="px-3 py-3.5 text-gray-700">{{ $violation->attempt?->exam?->school?->name ?? '—' }}</td>
                            <td class="px-3 py-3.5">
                                <span class="inline-flex rounded-full bg-red-50 px-2.5 py-0.5 text-xs font-semibold text-red-800">
                                    {{ str_replace('_', ' ', $violation->type) }}
                                </span>
                            </td>
                            <td class="px-3 py-3.5 font-mono text-xs text-gray-600">{{ $violation->reference_no ?: '—' }}</td>
                            <td class="px-3 py-3.5 text-gray-600">
                                <div>{{ $violation->occurred_at?->format('d M Y') }}</div>
                                <div class="text-xs text-gray-400">{{ $violation->occurred_at?->format('H:i:s') }}</div>
                            </td>
                            <td class="px-3 py-3.5 text-xs text-gray-500">{{ $violation->ip_address ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-16 text-center text-gray-500">No violations for these filters.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($violations->hasPages())
            <div class="border-t border-gray-100 px-5 py-3">{{ $violations->links() }}</div>
        @endif
    </div>
</div>
@endsection
