@extends('layouts.admin')

@section('title', 'Staff workload — '.$member->name)

@section('content')
<div class="mx-auto max-w-5xl space-y-6">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wide text-indigo-600">Staff workload</p>
            <h1 class="text-2xl font-bold text-gray-900">{{ $member->name }}</h1>
            <p class="mt-1 text-sm text-gray-500">
                {{ $member->email }} · {{ str_replace('_', ' ', $member->role) }}
                @if($member->staff_type)
                    · {{ str_replace('_', ' ', $member->staff_type) }}
                @endif
            </p>
        </div>
        <a href="{{ route('admin.staff.workload') }}" class="rounded-lg border border-gray-200 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
            Back to workload
        </a>
    </div>

    <div class="flex flex-wrap gap-2">
        @if(($tickets['total'] ?? 0) > 0)
            <span class="rounded-full bg-violet-50 px-3 py-1 text-xs font-semibold text-violet-700">Managing tickets</span>
        @endif
        @if(($exams['monitored_count'] ?? 0) > 0 || ($exams['pool_count'] ?? 0) > 0)
            <span class="rounded-full bg-sky-50 px-3 py-1 text-xs font-semibold text-sky-700">Monitoring exams</span>
        @endif
        @if(($tickets['total'] ?? 0) === 0 && ($exams['monitored_count'] ?? 0) === 0 && ($exams['pool_count'] ?? 0) === 0)
            <span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-600">No active tasks yet</span>
        @endif
    </div>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-2xl border border-amber-100 bg-gradient-to-br from-amber-50 to-white p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-amber-700">Open</p>
            <p class="mt-2 text-3xl font-semibold text-gray-900">{{ $tickets['open'] }}</p>
        </div>
        <div class="rounded-2xl border border-blue-100 bg-gradient-to-br from-blue-50 to-white p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-blue-700">In progress</p>
            <p class="mt-2 text-3xl font-semibold text-gray-900">{{ $tickets['in_progress'] }}</p>
            <p class="mt-1 text-xs text-gray-500">Assigned + waiting on requester</p>
        </div>
        <div class="rounded-2xl border border-emerald-100 bg-gradient-to-br from-emerald-50 to-white p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-emerald-700">Resolved</p>
            <p class="mt-2 text-3xl font-semibold text-gray-900">{{ $tickets['resolved'] }}</p>
        </div>
        <div class="rounded-2xl border border-gray-200 bg-gradient-to-br from-gray-50 to-white p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-gray-600">Closed</p>
            <p class="mt-2 text-3xl font-semibold text-gray-900">{{ $tickets['closed'] }}</p>
        </div>
    </div>

    <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
        <div class="border-b border-gray-100 px-5 py-4">
            <h2 class="text-lg font-semibold text-gray-900">Exams monitored</h2>
            <p class="mt-1 text-sm text-gray-500">Block assignments and monitoring staff pool membership.</p>
        </div>
        @if(empty($exams['exams']))
            <p class="px-5 py-8 text-sm text-gray-500">Not assigned to any exam monitoring blocks or pools yet.</p>
        @else
            <ul class="divide-y divide-gray-100">
                @foreach($exams['exams'] as $exam)
                    <li class="flex flex-wrap items-center justify-between gap-3 px-5 py-4">
                        <div class="min-w-0">
                            <p class="font-medium text-gray-900">{{ $exam['title'] }}</p>
                            <p class="text-xs text-gray-500">
                                @if($exam['class'] ?? null) Class {{ $exam['class'] }} @endif
                                @if(($exam['class'] ?? null) && ($exam['subject'] ?? null)) · @endif
                                {{ $exam['subject'] ?? '' }}
                            </p>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            @if(($exam['blocks'] ?? 0) > 0)
                                <span class="rounded-full bg-sky-50 px-2.5 py-1 text-xs font-semibold text-sky-700">
                                    {{ $exam['blocks'] }} block{{ $exam['blocks'] === 1 ? '' : 's' }}
                                </span>
                            @endif
                            @if(! empty($exam['in_pool']))
                                <span class="rounded-full bg-violet-50 px-2.5 py-1 text-xs font-semibold text-violet-700">In staff pool</span>
                            @endif
                            <a href="{{ route('admin.exams.monitor-blocks.index', $exam['id']) }}"
                                class="text-xs font-semibold text-indigo-600 hover:text-indigo-800">Blocks</a>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>

    <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
        <div class="border-b border-gray-100 px-5 py-4 flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-lg font-semibold text-gray-900">Recent tickets</h2>
                <p class="mt-1 text-sm text-gray-500">Last 20 tickets assigned to this person.</p>
            </div>
            <a href="{{ route('admin.support.index') }}" class="text-sm font-semibold text-indigo-600 hover:text-indigo-800">Open Support</a>
        </div>
        @if($recentTickets->isEmpty())
            <p class="px-5 py-8 text-sm text-gray-500">No tickets assigned yet.</p>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="border-b bg-gray-50 text-left text-gray-600">
                        <tr>
                            <th class="px-5 py-3">Ticket</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3">Updated</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($recentTickets as $ticket)
                            @php
                                $statusLabel = match ($ticket->status) {
                                    'open' => 'Open',
                                    'assigned' => 'In progress',
                                    'waiting_on_requester' => 'Waiting',
                                    'resolved' => 'Resolved',
                                    'closed' => 'Closed',
                                    default => str_replace('_', ' ', $ticket->status),
                                };
                                $statusClass = match ($ticket->status) {
                                    'open' => 'bg-amber-50 text-amber-800',
                                    'assigned', 'waiting_on_requester' => 'bg-blue-50 text-blue-800',
                                    'resolved' => 'bg-emerald-50 text-emerald-800',
                                    'closed' => 'bg-gray-100 text-gray-700',
                                    default => 'bg-gray-100 text-gray-700',
                                };
                            @endphp
                            <tr class="hover:bg-gray-50">
                                <td class="px-5 py-3">
                                    <a href="{{ route('admin.support.show', $ticket->public_id) }}" class="font-medium text-indigo-600 hover:text-indigo-800">
                                        {{ $ticket->public_id }}
                                    </a>
                                    <div class="truncate text-xs text-gray-500 max-w-md">{{ $ticket->subject }}</div>
                                </td>
                                <td class="px-5 py-3">
                                    <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $statusClass }}">{{ $statusLabel }}</span>
                                </td>
                                <td class="px-5 py-3 text-xs text-gray-500">
                                    {{ \Carbon\Carbon::parse($ticket->updated_at)->format('M d, Y g:i A') }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
