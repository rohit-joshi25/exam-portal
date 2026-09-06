@extends('layouts.superadmin')

@section('title', 'Login History')

@section('content')
@php
    $eventBadge = function (string $event): string {
        return match (true) {
            str_contains($event, 'failed') => 'bg-red-100 text-red-800 ring-red-600/20',
            str_contains($event, 'expired') => 'bg-amber-100 text-amber-900 ring-amber-600/20',
            str_contains($event, 'logout') => 'bg-slate-100 text-slate-700 ring-slate-500/20',
            str_contains($event, 'page_visited') => 'bg-blue-50 text-blue-800 ring-blue-600/20',
            str_contains($event, 'success') || str_contains($event, 'login') => 'bg-emerald-100 text-emerald-800 ring-emerald-600/20',
            default => 'bg-gray-100 text-gray-700 ring-gray-500/20',
        };
    };
    $guardLabel = fn ($guard) => match ($guard) {
        'superadmin' => 'Super Admin',
        'admin' => 'Admin / Staff',
        'student' => 'Student',
        'web' => 'Web',
        default => ucfirst((string) $guard),
    };
    $qs = request()->except('page');
@endphp
<div class="max-w-7xl mx-auto">
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Login History</h1>
            <p class="mt-1 text-sm text-gray-500">Authentication events across super admins, institution staff, and students.</p>
        </div>
        <a href="{{ route('superadmin.security.logs.export', $qs) }}"
           class="inline-flex items-center gap-1.5 rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
            Export CSV
        </a>
    </div>

    <div class="mb-5 grid grid-cols-2 gap-3 lg:grid-cols-3 xl:grid-cols-6">
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Login events</p>
            <p class="mt-1 text-xl font-bold text-gray-900">{{ number_format($summary['total_login_events']) }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Successful today</p>
            <p class="mt-1 text-xl font-bold text-emerald-700">{{ number_format($summary['success_today']) }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Failed today</p>
            <p class="mt-1 text-xl font-bold {{ $summary['failed_today'] > 0 ? 'text-red-700' : 'text-gray-900' }}">{{ number_format($summary['failed_today']) }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Success (7d)</p>
            <p class="mt-1 text-xl font-bold text-gray-900">{{ number_format($summary['success_7d']) }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Failed (7d)</p>
            <p class="mt-1 text-xl font-bold {{ $summary['failed_7d'] > 0 ? 'text-amber-700' : 'text-gray-900' }}">{{ number_format($summary['failed_7d']) }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Unique logins (7d)</p>
            <p class="mt-1 text-xl font-bold text-gray-900">{{ number_format($summary['unique_actors_7d']) }}</p>
            <p class="text-xs text-gray-400">{{ number_format($summary['all_activity']) }} total activity rows</p>
        </div>
    </div>

    <div class="mb-4 flex flex-wrap gap-2">
        <a href="{{ route('superadmin.security.logs', array_merge($qs, ['scope' => 'login', 'page' => null])) }}"
           class="inline-flex items-center rounded-full px-3 py-1.5 text-xs font-semibold {{ ($scope ?? 'login') === 'login' ? 'bg-slate-900 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
            Login events
        </a>
        <a href="{{ route('superadmin.security.logs', array_merge($qs, ['scope' => 'all', 'page' => null])) }}"
           class="inline-flex items-center rounded-full px-3 py-1.5 text-xs font-semibold {{ ($scope ?? 'login') === 'all' ? 'bg-slate-900 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
            All activity
        </a>
    </div>

    <form method="GET" action="{{ route('superadmin.security.logs') }}" class="mb-5 grid grid-cols-1 gap-3 rounded-xl border border-gray-200 bg-white p-4 shadow-sm md:grid-cols-6">
        <input type="hidden" name="scope" value="{{ $scope ?? 'login' }}">
        <div class="md:col-span-2">
            <label class="mb-1 block text-xs font-medium text-gray-500">Search</label>
            <input type="text" name="search" value="{{ request('search') }}" placeholder="IP, email hint, event, user id"
                   class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
        </div>
        <div>
            <label class="mb-1 block text-xs font-medium text-gray-500">Guard</label>
            <select name="guard" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                <option value="">All</option>
                <option value="superadmin" {{ request('guard') === 'superadmin' ? 'selected' : '' }}>Super Admin</option>
                <option value="admin" {{ request('guard') === 'admin' ? 'selected' : '' }}>Admin / Staff</option>
                <option value="student" {{ request('guard') === 'student' ? 'selected' : '' }}>Student</option>
                <option value="web" {{ request('guard') === 'web' ? 'selected' : '' }}>Web</option>
            </select>
        </div>
        <div>
            <label class="mb-1 block text-xs font-medium text-gray-500">Event</label>
            <select name="event" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                <option value="">All events</option>
                @foreach($eventOptions as $event => $total)
                    <option value="{{ $event }}" {{ request('event') === $event ? 'selected' : '' }}>
                        {{ str_replace('_', ' ', $event) }} ({{ $total }})
                    </option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="mb-1 block text-xs font-medium text-gray-500">From</label>
            <input type="date" name="from" value="{{ request('from') }}"
                   class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
        </div>
        <div>
            <label class="mb-1 block text-xs font-medium text-gray-500">To</label>
            <input type="date" name="to" value="{{ request('to') }}"
                   class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
        </div>
        <div class="flex items-end gap-2 md:col-span-6">
            <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">Filter</button>
            <a href="{{ route('superadmin.security.logs', ['scope' => $scope ?? 'login']) }}" class="inline-flex items-center justify-center rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">Reset</a>
            <span class="ml-auto text-xs text-gray-500">{{ number_format($logs->total()) }} matching</span>
        </div>
    </form>

    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-200 bg-gray-50 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                        <th class="px-5 py-3">Time</th>
                        <th class="px-3 py-3">Actor</th>
                        <th class="px-3 py-3">Guard</th>
                        <th class="px-3 py-3">Event</th>
                        <th class="px-3 py-3">Details</th>
                        <th class="px-3 py-3">IP</th>
                        <th class="px-3 py-3">Device</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($logs as $log)
                        <tr class="hover:bg-gray-50/80">
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <div class="font-medium text-gray-900">{{ $log->created_at?->format('d M Y') }}</div>
                                <div class="text-xs text-gray-500">{{ $log->created_at?->format('H:i:s') }}</div>
                                <div class="text-[11px] text-gray-400">{{ $log->created_at?->diffForHumans() }}</div>
                            </td>
                            <td class="px-3 py-3.5">
                                <div class="font-semibold text-gray-900">{{ $log->actor_name }}</div>
                                <div class="text-xs text-gray-500">{{ $log->actor_email }}</div>
                                <div class="mt-1 inline-flex rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-700">
                                    {{ str_replace('_', ' ', $log->actor_role) }}
                                </div>
                            </td>
                            <td class="px-3 py-3.5 text-gray-700">{{ $guardLabel($log->guard) }}</td>
                            <td class="px-3 py-3.5">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset {{ $eventBadge($log->event) }}">
                                    {{ str_replace('_', ' ', $log->event) }}
                                </span>
                            </td>
                            <td class="px-3 py-3.5 text-xs text-gray-700 max-w-xs">
                                @if(data_get($log->payload, 'route_name') || data_get($log->payload, 'method'))
                                    <div class="font-medium">{{ data_get($log->payload, 'method', '') }} {{ data_get($log->payload, 'route_name', '') }}</div>
                                @endif
                                @if($log->description)
                                    <div class="text-gray-500 {{ data_get($log->payload, 'route_name') ? 'mt-1' : '' }}">{{ $log->description }}</div>
                                @endif
                                @unless($log->description || data_get($log->payload, 'route_name'))
                                    <span class="text-gray-400">—</span>
                                @endunless
                            </td>
                            <td class="px-3 py-3.5 font-mono text-xs text-gray-700">{{ $log->ip_address ?: '—' }}</td>
                            <td class="px-3 py-3.5 text-xs text-gray-600">
                                <div class="font-medium text-gray-800">{{ $log->browser }} {{ $log->browser_version }}</div>
                                <div class="text-gray-400">{{ $log->platform }} · {{ $log->device }}</div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-16 text-center text-gray-500">No login / activity records for these filters.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($logs->hasPages())
            <div class="border-t border-gray-100 px-5 py-3">{{ $logs->links() }}</div>
        @endif
    </div>
</div>
@endsection
