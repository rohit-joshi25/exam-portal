@extends('layouts.admin')

@section('title', 'Support')

@section('content')
@php
    $isClosedInbox = ($inbox ?? 'open') === 'closed';
    $isSchoolAdmin = ($role ?? '') === 'school_admin';
    $isInstitutionAdmin = $isSchoolAdmin;
    $queue = $queue ?? ($isSchoolAdmin ? 'school' : 'all');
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
    $tabClass = fn (bool $on) => $on
        ? 'rounded-lg bg-blue-600 px-3 py-1.5 text-sm font-medium text-white'
        : 'rounded-lg px-3 py-1.5 text-sm font-medium text-gray-600 hover:bg-gray-100';
@endphp
<div class="w-full space-y-5">
    <div class="flex flex-wrap items-start justify-between gap-3">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-gray-900">Support</h1>
        @if($isInstitutionAdmin && $queue === 'platform')
            <p class="mt-1 text-sm text-gray-500">Tickets you escalated to Platform Support. Their team will resolve them.</p>
        @elseif($isInstitutionAdmin)
            <p class="mt-1 text-sm text-gray-500">Student tickets. Assign to staff or a sub-admin to resolve.</p>
        @elseif(($role ?? '') === 'sub_admin')
            <p class="mt-1 text-sm text-gray-500">Tickets assigned to you, plus any you escalated to Platform Support.</p>
        @else
            <p class="mt-1 text-sm text-gray-500">Student tickets assigned to you. Reply and mark resolved when done.</p>
        @endif
    </div>
    @if($isInstitutionAdmin)
        <a href="{{ route('admin.settings.ticket_assign') }}" class="rounded-lg border border-violet-200 bg-violet-50 px-3 py-2 text-sm font-semibold text-violet-800 hover:bg-violet-100">Auto-assign settings</a>
    @endif
    </div>
    @include('partials.support-flash')

    <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
        <div class="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex flex-wrap items-center gap-3">
                @if($isInstitutionAdmin)
                    <div class="flex rounded-lg bg-gray-100 p-1">
                        <a href="{{ route('admin.support.index', ['queue' => 'school', 'inbox' => $inbox, 'per_page' => $perPage]) }}" class="{{ $tabClass($queue === 'school') }}">From students</a>
                        <a href="{{ route('admin.support.index', ['queue' => 'platform', 'inbox' => $inbox, 'per_page' => $perPage]) }}" class="{{ $tabClass($queue === 'platform') }}">Sent to Platform</a>
                    </div>
                @endif
                <form method="GET" action="{{ route('admin.support.index') }}">
                    <input type="hidden" name="per_page" value="{{ $perPage }}">
                    <input type="hidden" name="queue" value="{{ $queue }}">
                    <select name="inbox" onchange="this.form.submit()" class="rounded-lg border-gray-300 py-2 text-sm text-gray-800">
                        <option value="open" @selected(! $isClosedInbox)>Open</option>
                        <option value="closed" @selected($isClosedInbox)>Closed</option>
                    </select>
                </form>
            </div>
            @if(in_array($role, ['school_admin', 'sub_admin'], true))
                <a href="{{ route('admin.support.create') }}" class="inline-flex items-center justify-center rounded-xl bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">+ Escalate to Platform</a>
            @endif
        </div>

        <div class="space-y-3 p-4 md:hidden">
            @forelse($tickets as $ticket)
                <a href="{{ route('admin.support.show', $ticket['public_id'] ?? $ticket['id']) }}"
                    class="block rounded-2xl border border-slate-200 bg-slate-50/70 p-4 transition hover:border-slate-300">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="font-semibold text-blue-700">{{ $ticket['public_id'] }}</div>
                            <div class="mt-1 truncate text-sm font-medium text-gray-900">{{ $ticket['subject'] }}</div>
                        </div>
                        <span class="shrink-0 rounded-full bg-white px-2.5 py-1 text-xs font-semibold text-gray-700 ring-1 ring-slate-200">
                            {{ $statusLabel($ticket['status'] ?? null) }}
                        </span>
                    </div>
                    <div class="mt-3 grid grid-cols-2 gap-2 text-xs text-gray-600">
                        <div>
                            <div class="text-[11px] uppercase tracking-wide text-gray-400">From</div>
                            <div class="mt-0.5 font-medium text-gray-800">{{ $ticket['requester']['name'] ?? '—' }}</div>
                        </div>
                        <div>
                            <div class="text-[11px] uppercase tracking-wide text-gray-400">Assigned</div>
                            <div class="mt-0.5 font-medium text-gray-800">{{ $ticket['assignee']['name'] ?? 'Unassigned' }}</div>
                        </div>
                    </div>
                    <div class="mt-2 text-xs text-gray-500">
                        {{ $isClosedInbox ? 'Closed' : 'Opened' }}:
                        {{ $fmt($isClosedInbox ? ($ticket['updated_at'] ?? null) : ($ticket['created_at'] ?? null)) }}
                    </div>
                </a>
            @empty
                <div class="rounded-2xl border border-dashed border-slate-300 px-4 py-10 text-center text-gray-500">No data available.</div>
            @endforelse
        </div>

        <div class="hidden overflow-x-auto md:block">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="border-y border-gray-200 bg-gray-50 text-left text-gray-700">
                        <th class="px-5 py-3 font-semibold">ID</th>
                        <th class="px-5 py-3 font-semibold">From</th>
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
                                <a href="{{ route('admin.support.show', $ticket['public_id'] ?? $ticket['id']) }}" class="font-medium text-blue-600 hover:text-blue-800">{{ $ticket['public_id'] }}</a>
                            </td>
                            <td class="px-5 py-3 text-gray-800">{{ $ticket['requester']['name'] ?? '—' }}</td>
                            <td class="px-5 py-3 text-gray-800">{{ $ticket['subject'] }}</td>
                            <td class="px-5 py-3 text-gray-700">{{ $ticket['assignee']['name'] ?? 'Unassigned' }}</td>
                            <td class="px-5 py-3 whitespace-nowrap text-gray-700">{{ $fmt($isClosedInbox ? ($ticket['updated_at'] ?? null) : ($ticket['created_at'] ?? null)) }}</td>
                            <td class="px-5 py-3 text-gray-800">{{ $statusLabel($ticket['status'] ?? null) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-gray-500">No data available.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @include('partials.support-pagination', [
            'meta' => $meta,
            'perPage' => $perPage,
            'query' => ['inbox' => $inbox, 'queue' => $queue],
        ])
    </div>
</div>
@endsection
