@extends('layouts.admin')

@section('title', 'Violations: ' . $exam->title)

@section('content')
<div class="max-w-7xl mx-auto space-y-6">
    <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
        <div>
            <h1 class="text-2xl font-semibold text-gray-800">Violation Report</h1>
            <p class="text-sm text-gray-500">{{ $exam->title }} • Class {{ $exam->class }} • {{ $exam->subject }}</p>
        </div>
        <div class="grid grid-cols-1 gap-2 sm:grid-cols-2 lg:flex lg:items-center">
            <form method="GET" class="flex gap-2">
                <input type="text" name="reference" value="{{ request('reference') }}" placeholder="Search VIO- reference..."
                    class="rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                <button type="submit" class="rounded-lg bg-indigo-600 px-3 py-2 text-sm text-white hover:bg-indigo-700">Search</button>
            </form>
            <a href="{{ route('admin.reports.violation-terminations', ['exam_id' => $exam->id]) }}" class="inline-flex items-center justify-center gap-2 rounded-lg border border-red-300 bg-red-50 px-4 py-2 text-sm text-red-700 hover:bg-red-100">
                <i class="bi bi-person-x"></i> Terminated Students
            </a>
            <a href="{{ route('admin.reports.exams.violations.export', $exam->id) }}" class="inline-flex items-center justify-center gap-2 rounded-lg border border-green-300 bg-green-50 px-4 py-2 text-sm text-green-700 hover:bg-green-100">
                <i class="bi bi-file-earmark-spreadsheet"></i> Export CSV
            </a>
            <a href="{{ route('admin.reports.exams') }}" class="inline-flex items-center justify-center rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                Back to Reports
            </a>
        </div>
    </div>

    <div class="overflow-hidden rounded-3xl border border-gray-200 bg-white shadow-sm">
        <div class="space-y-4 p-4 sm:hidden">
            @forelse($violations as $violation)
                <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-start gap-3">
                            <span class="mt-0.5 inline-flex rounded-lg bg-indigo-50 px-2 py-1 font-mono text-[10px] font-bold text-indigo-800">{{ $violation->reference_no ?? ('VIO-'.\Carbon\Carbon::parse($violation->occurred_at)->format('Ymd').'-'.str_pad($violation->id, 6, '0', STR_PAD_LEFT)) }}</span>
                            <div>
                            <div class="text-base font-semibold text-gray-800">{{ $violation->student_name }}</div>
                            <div class="mt-1 text-xs text-gray-500">{{ $violation->admission_number }}</div>
                            </div>
                        </div>
                        <span class="rounded-full bg-red-100 px-3 py-1 text-xs font-semibold capitalize text-red-800">{{ str_replace('_', ' ', $violation->type) }}</span>
                    </div>
                    <div class="mt-4 space-y-2 text-sm text-gray-600">
                        <div><span class="text-gray-400">Time:</span> {{ \Carbon\Carbon::parse($violation->occurred_at)->format('d M Y H:i:s') }}</div>
                        <div><span class="text-gray-400">IP:</span> {{ $violation->ip_address }}</div>
                    </div>
                    @if($violation->face_snapshot_path || $violation->screen_snapshot_path)
                    <div class="mt-4 flex flex-wrap gap-3">
                        @if($violation->face_snapshot_path)
                            <a href="{{ route('admin.reports.exams.violations.snapshot', ['violation' => $violation->id, 'kind' => 'face']) }}" target="_blank" class="block">
                                <img src="{{ route('admin.reports.exams.violations.snapshot', ['violation' => $violation->id, 'kind' => 'face']) }}" alt="Face snapshot" class="h-20 w-28 rounded-lg border border-slate-200 object-cover">
                                <span class="mt-1 block text-center text-xs text-gray-500">Face at violation</span>
                            </a>
                        @endif
                        @if($violation->screen_snapshot_path)
                            <a href="{{ route('admin.reports.exams.violations.snapshot', ['violation' => $violation->id, 'kind' => 'screen']) }}" target="_blank" class="block">
                                <img src="{{ route('admin.reports.exams.violations.snapshot', ['violation' => $violation->id, 'kind' => 'screen']) }}" alt="Screen snapshot" class="h-20 w-36 rounded-lg border border-slate-200 object-cover">
                                <span class="mt-1 block text-center text-xs text-gray-500">Screen at violation</span>
                            </a>
                        @endif
                    </div>
                    @endif
                </div>
            @empty
                <div class="rounded-2xl border border-dashed border-slate-300 px-4 py-10 text-center text-gray-500">No violations recorded for this exam.</div>
            @endforelse
        </div>

        <div class="hidden overflow-x-auto sm:block">
            <table class="min-w-full text-sm">
                <thead class="bg-gray-50 text-xs uppercase text-gray-600">
                    <tr>
                        <th class="px-5 py-3 text-left">Reference No.</th>
                        <th class="px-5 py-3 text-left">Student</th>
                        <th class="px-5 py-3 text-left">Violation Type</th>
                        <th class="px-5 py-3 text-left">Time</th>
                        <th class="px-5 py-3 text-left">IP Address</th>
                        <th class="px-5 py-3 text-left">Snapshots</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    @forelse($violations as $violation)
                        <tr class="hover:bg-gray-50">
                            <td class="px-5 py-3 font-mono text-xs font-semibold text-indigo-700">{{ $violation->reference_no ?? ('VIO-'.\Carbon\Carbon::parse($violation->occurred_at)->format('Ymd').'-'.str_pad($violation->id, 6, '0', STR_PAD_LEFT)) }}</td>
                            <td class="px-5 py-3">
                                <div class="font-medium text-gray-800">{{ $violation->student_name }}</div>
                                <div class="text-xs text-gray-500">{{ $violation->admission_number }}</div>
                            </td>
                            <td class="px-5 py-3">
                                <span class="inline-flex items-center rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-medium capitalize text-red-800">{{ str_replace('_', ' ', $violation->type) }}</span>
                            </td>
                            <td class="px-5 py-3 text-gray-600">{{ \Carbon\Carbon::parse($violation->occurred_at)->format('d M Y H:i:s') }}</td>
                            <td class="px-5 py-3 text-gray-600">{{ $violation->ip_address }}</td>
                            <td class="px-5 py-3">
                                @if($violation->face_snapshot_path || $violation->screen_snapshot_path)
                                    <div class="flex items-center gap-2">
                                        @if($violation->face_snapshot_path)
                                            <a href="{{ route('admin.reports.exams.violations.snapshot', ['violation' => $violation->id, 'kind' => 'face']) }}" target="_blank" title="Face at {{ str_replace('_', ' ', $violation->type) }}">
                                                <img src="{{ route('admin.reports.exams.violations.snapshot', ['violation' => $violation->id, 'kind' => 'face']) }}" alt="Face" class="h-12 w-16 rounded border border-gray-200 object-cover">
                                            </a>
                                        @endif
                                        @if($violation->screen_snapshot_path)
                                            <a href="{{ route('admin.reports.exams.violations.snapshot', ['violation' => $violation->id, 'kind' => 'screen']) }}" target="_blank" title="Screen at {{ str_replace('_', ' ', $violation->type) }}">
                                                <img src="{{ route('admin.reports.exams.violations.snapshot', ['violation' => $violation->id, 'kind' => 'screen']) }}" alt="Screen" class="h-12 w-20 rounded border border-gray-200 object-cover">
                                            </a>
                                        @endif
                                    </div>
                                @else
                                    <span class="text-xs text-gray-400">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-10 text-center text-gray-500">No violations recorded for this exam.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($violations->hasPages())
            <div class="border-t px-4 py-3">
                {{ $violations->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
