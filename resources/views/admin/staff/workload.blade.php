@extends('layouts.admin')

@section('title', 'Staff workload')

@section('content')
<div class="space-y-6" data-live-filter-root>
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Staff workload</h1>
            <p class="mt-1 text-sm text-gray-500">
                Who is handling tickets and monitoring exams — with ticket status counts and exams monitored.
            </p>
        </div>
        <a href="{{ route('admin.staff.index') }}" class="rounded-lg border border-gray-200 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
            Back to Manage Staff
        </a>
    </div>

    <form method="GET" autocomplete="off" class="live-filter-form overflow-hidden rounded-2xl border border-[#ededed] bg-white">
        <div class="relative min-w-0 flex-1">
            <span class="pointer-events-none absolute inset-y-0 left-0 flex w-11 items-center justify-center text-gray-400">
                <i class="bi bi-search text-sm"></i>
            </span>
            <input type="text" name="search" data-live-filter-input value="{{ request('search') }}"
                placeholder="Type a name or email"
                class="w-full border-0 bg-transparent py-3.5 pl-11 pr-4 text-sm text-gray-800 placeholder:text-gray-400 focus:outline-none focus:ring-0">
        </div>
    </form>

    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm" data-live-filter-results>
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm text-left">
                <thead class="border-b bg-gray-50 text-gray-600 font-medium">
                    <tr>
                        <th class="px-5 py-3">Staff</th>
                        <th class="px-5 py-3">Tasks</th>
                        <th class="px-5 py-3">Tickets</th>
                        <th class="px-5 py-3">Exams monitored</th>
                        <th class="px-5 py-3 text-right">Detail</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($rows as $row)
                        @php
                            $m = $row['member'];
                            $t = $row['tickets'];
                            $e = $row['exams'];
                        @endphp
                        <tr class="hover:bg-gray-50" data-live-row data-search="{{ strtolower(trim(($m->name ?? '').' '.($m->email ?? '').' '.($m->role ?? ''))) }}">
                            <td class="px-5 py-3">
                                <div class="font-medium text-gray-900">{{ $m->name }}</div>
                                <div class="text-xs text-gray-500">{{ $m->email }}</div>
                                <div class="mt-0.5 text-xs text-gray-400">{{ str_replace('_', ' ', $m->role) }}</div>
                            </td>
                            <td class="px-5 py-3">
                                <div class="flex flex-wrap gap-1.5">
                                    @if($row['tasks']['tickets'])
                                        <span class="rounded-full bg-violet-50 px-2.5 py-0.5 text-xs font-semibold text-violet-700">Tickets</span>
                                    @endif
                                    @if($row['tasks']['monitoring'])
                                        <span class="rounded-full bg-sky-50 px-2.5 py-0.5 text-xs font-semibold text-sky-700">Monitoring</span>
                                    @endif
                                    @if(! $row['tasks']['tickets'] && ! $row['tasks']['monitoring'])
                                        <span class="text-xs text-gray-400">None yet</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-5 py-3">
                                <div class="flex flex-wrap gap-2 text-xs">
                                    <span class="rounded-md bg-amber-50 px-2 py-1 text-amber-800" title="Open">Open <strong>{{ $t['open'] }}</strong></span>
                                    <span class="rounded-md bg-blue-50 px-2 py-1 text-blue-800" title="Assigned + waiting">In progress <strong>{{ $t['in_progress'] }}</strong></span>
                                    <span class="rounded-md bg-emerald-50 px-2 py-1 text-emerald-800" title="Resolved">Resolved <strong>{{ $t['resolved'] }}</strong></span>
                                    <span class="rounded-md bg-gray-100 px-2 py-1 text-gray-700" title="Closed">Closed <strong>{{ $t['closed'] }}</strong></span>
                                </div>
                                <div class="mt-1 text-xs text-gray-400">{{ $t['total'] }} total assigned</div>
                            </td>
                            <td class="px-5 py-3">
                                @if(($e['monitored_count'] ?? 0) === 0 && ($e['pool_count'] ?? 0) === 0)
                                    <span class="text-xs text-gray-400">—</span>
                                @else
                                    <div class="text-sm text-gray-800">
                                        <strong>{{ $e['monitored_count'] }}</strong> with blocks
                                        @if(($e['pool_count'] ?? 0) > 0)
                                            <span class="text-gray-400">·</span> {{ $e['pool_count'] }} in pool
                                        @endif
                                    </div>
                                    <ul class="mt-1 space-y-0.5">
                                        @foreach(array_slice($e['exams'], 0, 3) as $exam)
                                            <li class="truncate text-xs text-gray-500" title="{{ $exam['title'] }}">
                                                {{ $exam['title'] }}
                                                @if(($exam['blocks'] ?? 0) > 0)
                                                    <span class="text-sky-600">({{ $exam['blocks'] }} block{{ $exam['blocks'] === 1 ? '' : 's' }})</span>
                                                @elseif(! empty($exam['in_pool']))
                                                    <span class="text-violet-600">(pool)</span>
                                                @endif
                                            </li>
                                        @endforeach
                                        @if(count($e['exams']) > 3)
                                            <li class="text-xs text-gray-400">+{{ count($e['exams']) - 3 }} more</li>
                                        @endif
                                    </ul>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-right">
                                <a href="{{ route('admin.staff.workload.show', $m->id) }}"
                                    class="text-sm font-semibold text-indigo-600 hover:text-indigo-800">View</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-gray-500">No staff, sub-admins, or invigilators found.</td>
                        </tr>
                    @endforelse
                    <tr data-live-empty hidden>
                        <td colspan="5" class="px-5 py-10 text-center text-gray-500">No matching staff.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
