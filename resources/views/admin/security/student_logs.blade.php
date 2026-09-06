@extends('layouts.admin')

@section('title', 'Activity Logs')

@section('content')
<div class="p-4 sm:p-6">

    <div class="mb-4 flex flex-col gap-3 sm:mb-6 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h3 class="text-xl font-semibold text-gray-800 sm:text-2xl">Student Activity Logs</h3>
            <p class="mt-1 text-sm text-gray-500">Portal activity for students in your institution (logins, page access, security events).</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <span class="text-sm text-gray-500">Total: {{ $logs->total() }} records</span>
            <a href="{{ route('admin.activity.logs.export') }}"
                class="rounded bg-blue-600 px-3 py-2 text-sm text-white hover:bg-blue-700">
                Export CSV
            </a>
        </div>
    </div>

    <div class="rounded-lg border bg-white">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="sticky top-0 z-10 border-b bg-gray-100">
                    <tr class="text-gray-700">
                        <th class="px-3 py-2 text-left">Time</th>
                        <th class="px-3 py-2 text-left">Student</th>
                        <th class="px-3 py-2 text-left">Event</th>
                        <th class="px-3 py-2 text-left">IP</th>
                        <th class="px-3 py-2 text-left">Description</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    @forelse($logs as $log)
                        <tr class="hover:bg-gray-50">
                            <td class="px-3 py-2 whitespace-nowrap">
                                <div class="text-xs text-gray-500">{{ $log->created_at?->format('d M Y') }}</div>
                                <div class="text-xs font-medium">{{ $log->created_at?->format('H:i:s') }}</div>
                            </td>
                            <td class="px-3 py-2">
                                <div class="font-medium text-gray-800">{{ $log->student_name ?? '—' }}</div>
                                <div class="text-xs text-gray-500">{{ $log->student_email ?? '' }}</div>
                            </td>
                            <td class="px-3 py-2">
                                @php
                                    $color = match (true) {
                                        str_contains((string) $log->event, 'failed') => 'bg-red-100 text-red-700',
                                        str_contains((string) $log->event, 'logout') => 'bg-gray-100 text-gray-700',
                                        default => 'bg-emerald-100 text-emerald-700',
                                    };
                                @endphp
                                <span class="rounded px-2 py-0.5 text-xs font-semibold {{ $color }}">{{ $log->event }}</span>
                            </td>
                            <td class="px-3 py-2 text-xs text-gray-700">{{ $log->ip_address }}</td>
                            <td class="max-w-md truncate px-3 py-2 text-xs text-gray-600" title="{{ $log->description }}">
                                {{ $log->description ?: '—' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-3 py-10 text-center text-gray-500">
                                No student activity logs yet for this institution.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($logs->hasPages())
            <div class="border-t px-4 py-3">
                {{ $logs->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
