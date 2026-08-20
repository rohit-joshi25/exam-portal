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
<div class="w-full space-y-5">
    <h1 class="text-3xl font-bold text-gray-800">My Tickets</h1>
    @include('partials.support-flash')

    <div class="rounded-lg border border-gray-200 bg-white shadow-sm">
        <div class="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
            <form method="GET" action="{{ route('student.support.index') }}">
                <input type="hidden" name="per_page" value="{{ $perPage }}">
                <select name="inbox" onchange="this.form.submit()" class="rounded border-gray-300 py-2 text-sm text-gray-800">
                    <option value="open" @selected(! $isClosedInbox)>My Open Tickets</option>
                    <option value="closed" @selected($isClosedInbox)>My Closed Tickets</option>
                </select>
            </form>
            <a href="{{ route('student.support.create') }}" class="inline-flex items-center justify-center rounded-md bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700">+ New Ticket</a>
        </div>

        <div class="overflow-x-auto">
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

        @include('partials.support-pagination', [
            'meta' => $meta,
            'perPage' => $perPage,
            'query' => ['inbox' => $inbox],
        ])
    </div>
</div>
@endsection
