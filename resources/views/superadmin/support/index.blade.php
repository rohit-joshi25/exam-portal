@extends('layouts.superadmin')

@section('title', 'Support')

@section('content')
@php
    $isClosedInbox = ($inbox ?? 'open') === 'closed';
    $isSub = ($role ?? '') === 'sub_superadmin';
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
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-gray-900">Support</h1>
        @if($isSub)
            <p class="mt-1 text-sm text-gray-500">Institution-admin tickets assigned to you. Reply and mark resolved when done.</p>
        @else
            <p class="mt-1 text-sm text-gray-500">Tickets from institution admins. Assign to your staff so they can resolve the issue.</p>
        @endif
    </div>
    @include('partials.support-flash')

    <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
        <div class="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
            <form method="GET" action="{{ route('superadmin.support.index') }}">
                <input type="hidden" name="per_page" value="{{ $perPage }}">
                <select name="inbox" onchange="this.form.submit()" class="rounded-lg border-gray-300 py-2 text-sm text-gray-800">
                    <option value="open" @selected(! $isClosedInbox)>Open</option>
                    <option value="closed" @selected($isClosedInbox)>Closed</option>
                </select>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="border-y border-gray-200 bg-gray-50 text-left text-gray-700">
                        <th class="px-5 py-3 font-semibold">ID</th>
                        <th class="px-5 py-3 font-semibold">From</th>
                        <th class="px-5 py-3 font-semibold">Institution</th>
                        <th class="px-5 py-3 font-semibold">Subject</th>
                        <th class="px-5 py-3 font-semibold">Assigned to</th>
                        <th class="px-5 py-3 font-semibold">{{ $isClosedInbox ? 'Closed' : 'Opened' }}</th>
                        <th class="px-5 py-3 font-semibold">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($tickets as $ticket)
                        <tr class="border-b border-gray-200">
                            <td class="px-5 py-3 whitespace-nowrap">
                                <a href="{{ route('superadmin.support.show', $ticket['public_id'] ?? $ticket['id']) }}" class="font-medium text-blue-600 hover:text-blue-800">{{ $ticket['public_id'] }}</a>
                            </td>
                            <td class="px-5 py-3 text-gray-800">{{ $ticket['requester']['name'] ?? '—' }}</td>
                            <td class="px-5 py-3 text-gray-700">{{ $ticket['institution_name'] ?? '—' }}</td>
                            <td class="px-5 py-3 text-gray-800">{{ $ticket['subject'] }}</td>
                            <td class="px-5 py-3 text-gray-700">{{ $ticket['assignee']['name'] ?? 'Unassigned' }}</td>
                            <td class="px-5 py-3 whitespace-nowrap text-gray-700">{{ $fmt($isClosedInbox ? ($ticket['updated_at'] ?? null) : ($ticket['created_at'] ?? null)) }}</td>
                            <td class="px-5 py-3 text-gray-800">{{ $statusLabel($ticket['status'] ?? null) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-10 text-center text-gray-500">No data available.</td>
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
