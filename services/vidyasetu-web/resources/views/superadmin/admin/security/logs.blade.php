@extends('layouts.superadmin')

@section('title', 'Security Logs')

@section('content')
<div class="p-4 sm:p-6">

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between mb-4 sm:mb-6 gap-2">
        <h3 class="text-xl sm:text-2xl font-semibold text-gray-800">
            Security & Activity Logs
        </h3>

        <span class="text-sm text-gray-500">
            Total: {{ $logs->total() }} records
        </span>
        <a href="{{ route('superadmin.security.logs.export') }}" class="inline-flex items-center gap-2 px-4 py-2 text-sm font-semibold
          text-dark bg-blue-600 rounded-md
          hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500">
            Export CSV
        </a>


    </div>

    <div class="bg-white border rounded-lg">

        <div class="overflow-x-auto">
            <table class="w-full text-sm">

                <thead class="sticky top-0 bg-gray-100 border-b z-10">
                    <tr class="text-gray-700">
                        <th class="px-3 py-2 text-left">Time</th>
                        {{-- <th class="px-3 py-2 text-left">User</th> --}}
                        <th class="px-3 py-2 text-left">Event</th>
                        <th class="px-3 py-2 text-left">IP</th>
                        <th class="px-3 py-2 text-left">Browser</th>
                        {{-- <th class="px-3 py-2 text-left">Payload</th> --}}
                    </tr>
                </thead>

                <tbody class="divide-y">

                    @forelse($logs as $log)

                    <tr class="hover:bg-gray-50">

                        {{-- time --}}
                        <td class="px-3 py-2 whitespace-nowrap">
                            <div class="text-xs text-gray-500">
                                {{ web_date($log->created_at, 'd M Y') }}
                            </div>
                            <div class="text-xs font-medium">
                                {{ web_date($log->created_at, 'H:i:s') }}
                            </div>
                        </td>

                        {{-- user --}}
                        {{-- <td class="px-3 py-2">
                            <div class="font-medium capitalize">
                                {{ $log->guard }}
                            </div>
                            <div class="text-xs text-gray-500">
                                ID: {{ $log->user_id ?? '-' }}
                            </div>
                        </td> --}}

                        {{-- event --}}
                        <td class="px-3 py-2">
                            @php
                            $color = match(true) {
                            str_contains($log->event,'failed') => 'bg-red-100 text-red-700',
                            str_contains($log->event,'expired') => 'bg-yellow-100 text-yellow-700',
                            str_contains($log->event,'logout') => 'bg-gray-100 text-gray-700',
                            default => 'bg-emerald-100 text-emerald-700'
                            };
                            @endphp

                            <span class="px-2 py-0.5 rounded text-xs font-semibold {{ $color }}">
                                {{ $log->event }}
                            </span>
                        </td>

                        {{-- ip --}}
                        <td class="px-3 py-2 text-xs text-gray-700">
                            {{ $log->ip_address }}
                        </td>

                        {{-- browser (short, not full UA) --}}
                        <td class="px-3 py-2 text-xs text-gray-600 max-w-[220px] truncate"
                            title="{{ $log->user_agent }}">
                            {{ $log->user_agent }}
                        </td>

                        {{-- payload --}}
                        {{-- <td class="px-3 py-2 text-xs">

                            @if($log->payload)
                            <details class="cursor-pointer">
                                <summary class="text-blue-600 hover:underline">
                                    View
                                </summary>

                                <pre class="mt-2 p-2 bg-gray-50 border rounded text-xs max-h-40 overflow-auto">
{{ json_encode($log->payload, JSON_PRETTY_PRINT) }}
                                    </pre>
                            </details>
                            @else
                            <span class="text-gray-400">—</span>
                            @endif

                        </td> --}}

                    </tr>

                    @empty
                    <tr>
                        <td colspan="6" class="text-center text-gray-500 py-6">
                            No logs found
                        </td>
                    </tr>
                    @endforelse

                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-5">
        {{ $logs->links() }}
    </div>

</div>
@endsection