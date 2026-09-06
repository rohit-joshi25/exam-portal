@extends('layouts.student')

@section('title', 'My Tickets')

@section('content')
@php
    $isClosedInbox = ($inbox ?? 'open') === 'closed';
    $statusLabel = fn (?string $status) => match ($status) {
        'closed' => 'Closed',
        'assigned' => 'Assigned',
        'waiting_on_requester' => 'Waiting',
        'resolved' => 'Resolved',
        default => 'Open',
    };
    $fmt = function (?string $iso) {
        if (! $iso) {
            return '—';
        }
        try {
            return \Carbon\Carbon::parse($iso)->timezone(config('app.timezone'))->format('F j, Y');
        } catch (\Throwable) {
            return '—';
        }
    };
@endphp
<div class="w-full max-w-7xl space-y-5">
    <h1 class="text-2xl font-bold text-gray-800 sm:text-3xl">My Tickets</h1>
    @include('partials.support-flash')

    <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
        <div class="flex flex-col gap-3 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-5">
            <form method="GET" action="{{ route('student.support.index') }}" class="w-full sm:w-auto">
                <input type="hidden" name="per_page" value="{{ $perPage }}">
                <select name="inbox" onchange="this.form.submit()" class="w-full rounded-xl border-gray-300 py-2.5 text-sm text-gray-800 sm:w-auto">
                    <option value="open" @selected(! $isClosedInbox)>My Open Tickets</option>
                    <option value="closed" @selected($isClosedInbox)>My Closed Tickets</option>
                </select>
            </form>
            <a href="{{ route('student.support.create') }}" class="inline-flex w-full items-center justify-center rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-blue-700 sm:w-auto">+ New Ticket</a>
        </div>

        <div class="hidden overflow-x-auto md:block">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="border-y border-gray-200 bg-gray-50 text-left text-gray-700">
                        <th class="px-5 py-3 font-semibold">ID</th>
                        <th class="px-5 py-3 font-semibold">Subject</th>
                        <th class="px-5 py-3 font-semibold">Open Date</th>
                        <th class="px-5 py-3 font-semibold">Status</th>
                        @if($isClosedInbox)
                            <th class="px-5 py-3 font-semibold">Close Date</th>
                        @else
                            <th class="px-5 py-3 font-semibold">Expected Close Date</th>
                            <th class="px-5 py-3 font-semibold">Escalate</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($tickets as $ticket)
                        <tr class="border-b border-gray-200">
                            <td class="px-5 py-3 whitespace-nowrap">
                                <a href="{{ route('student.support.show', $ticket['public_id'] ?? $ticket['id']) }}" class="text-blue-600 underline hover:text-blue-800">{{ $ticket['public_id'] }}</a>
                            </td>
                            <td class="px-5 py-3 text-gray-800">{{ $ticket['subject'] }}</td>
                            <td class="px-5 py-3 whitespace-nowrap text-gray-700">{{ $fmt($ticket['created_at'] ?? null) }}</td>
                            <td class="px-5 py-3 text-gray-800">{{ $statusLabel($ticket['status'] ?? null) }}</td>
                            @if($isClosedInbox)
                                <td class="px-5 py-3 whitespace-nowrap text-gray-700">{{ $fmt($ticket['updated_at'] ?? null) }}</td>
                            @else
                                <td class="px-5 py-3 text-gray-500">—</td>
                                <td class="px-5 py-3 text-gray-400">—</td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $isClosedInbox ? 5 : 6 }}" class="px-5 py-10 text-center text-gray-500">No data available.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="divide-y divide-gray-100 md:hidden">
            @forelse($tickets as $ticket)
                <article class="space-y-3 px-4 py-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <a href="{{ route('student.support.show', $ticket['public_id'] ?? $ticket['id']) }}" class="text-sm font-semibold text-blue-600 hover:text-blue-800">
                                {{ $ticket['public_id'] }}
                            </a>
                            <h3 class="mt-1 break-words text-base font-semibold text-gray-900">{{ $ticket['subject'] }}</h3>
                        </div>
                        <span class="shrink-0 rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-700">
                            {{ $statusLabel($ticket['status'] ?? null) }}
                        </span>
                    </div>
                    <div class="grid grid-cols-1 gap-2 rounded-xl bg-gray-50 p-3 text-sm sm:grid-cols-2">
                        <div>
                            <p class="text-[10px] font-semibold uppercase tracking-wide text-gray-400">Open Date</p>
                            <p class="mt-0.5 text-gray-700">{{ $fmt($ticket['created_at'] ?? null) }}</p>
                        </div>
                        @if($isClosedInbox)
                            <div>
                                <p class="text-[10px] font-semibold uppercase tracking-wide text-gray-400">Close Date</p>
                                <p class="mt-0.5 text-gray-700">{{ $fmt($ticket['updated_at'] ?? null) }}</p>
                            </div>
                        @endif
                    </div>
                    <a href="{{ route('student.support.show', $ticket['public_id'] ?? $ticket['id']) }}" class="inline-flex w-full items-center justify-center rounded-xl border border-indigo-100 bg-indigo-50 px-4 py-2.5 text-sm font-semibold text-indigo-700 hover:bg-indigo-100">
                        Open ticket
                    </a>
                </article>
            @empty
                <div class="px-4 py-10 text-center text-gray-500">No data available.</div>
            @endforelse
        </div>

        @include('partials.support-pagination', [
            'meta' => $meta,
            'perPage' => $perPage,
            'query' => ['inbox' => $inbox],
        ])
    </div>
</div>
@endsection
