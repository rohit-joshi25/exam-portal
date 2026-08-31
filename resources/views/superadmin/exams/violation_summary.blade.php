@extends('layouts.superadmin')

@section('title', 'Exam Violation Summary')

@section('content')
<div class="max-w-7xl mx-auto">
    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Exam Violation Summary</h1>
            <p class="mt-1 text-sm text-gray-500">Proctoring violations across institutions and exams.</p>
        </div>
        <a href="{{ route('superadmin.exams.index') }}"
           class="inline-flex items-center rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
            All exams
        </a>
    </div>

    @include('superadmin.exams.partials.exam-control-nav')

    <div class="mb-5 grid grid-cols-3 gap-3">
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Total</p>
            <p class="mt-1 text-xl font-bold text-gray-900">{{ number_format($summary['total'] ?? 0) }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Today</p>
            <p class="mt-1 text-xl font-bold text-red-700">{{ number_format($summary['today'] ?? 0) }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Last 7 days</p>
            <p class="mt-1 text-xl font-bold text-amber-700">{{ number_format($summary['week'] ?? 0) }}</p>
        </div>
    </div>

    <form method="GET" class="mb-5 grid grid-cols-1 gap-3 rounded-xl border border-gray-200 bg-white p-4 shadow-sm md:grid-cols-4">
        <div>
            <label class="mb-1 block text-xs font-medium text-gray-500">Institution</label>
            <select name="school_id" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                <option value="">All institutions</option>
                @foreach($schools as $school)
                    <option value="{{ $school->id }}" @selected(request('school_id') == $school->id)>{{ $school->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="md:col-span-2">
            <label class="mb-1 block text-xs font-medium text-gray-500">Search</label>
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Student, admission no, exam, institution"
                   class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
        </div>
        <div class="flex items-end gap-2">
            <button type="submit" class="inline-flex flex-1 items-center justify-center rounded-lg bg-slate-900 px-3 py-2 text-sm font-semibold text-white hover:bg-slate-800">Filter</button>
            <a href="{{ route('superadmin.exams.violation-summary') }}" class="inline-flex items-center justify-center rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">Reset</a>
        </div>
    </form>

    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-200 bg-gray-50 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                        <th class="px-5 py-3">Student</th>
                        <th class="px-3 py-3">Exam / Institution</th>
                        <th class="px-3 py-3">Type</th>
                        <th class="px-3 py-3">When</th>
                        <th class="px-4 py-3">IP</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($violations as $violation)
                        <tr class="hover:bg-gray-50/80">
                            <td class="px-5 py-3.5">
                                <div class="font-semibold text-gray-900">{{ $violation->user->name ?? '—' }}</div>
                                <div class="text-xs text-gray-400">{{ $violation->user->admission_number ?? '—' }}</div>
                            </td>
                            <td class="px-3 py-3.5">
                                <div class="font-medium text-gray-800">{{ $violation->attempt->exam->title ?? '—' }}</div>
                                <div class="text-xs text-gray-400">{{ $violation->attempt->exam->school->name ?? '—' }}</div>
                            </td>
                            <td class="px-3 py-3.5">
                                <span class="inline-flex rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-semibold capitalize text-red-800">{{ $violation->type }}</span>
                            </td>
                            <td class="px-3 py-3.5 text-gray-600">
                                {{ optional($violation->occurred_at)->format('d M Y H:i') ?? '—' }}
                            </td>
                            <td class="px-4 py-3.5 font-mono text-xs text-gray-600">{{ $violation->ip_address ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-16 text-center text-gray-500">No violations found for the selected criteria.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($violations->hasPages())
            <div class="border-t border-gray-100 px-5 py-3">{{ $violations->withQueryString()->links() }}</div>
        @endif
    </div>
</div>
@endsection
