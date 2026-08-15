@extends('layouts.admin')

@section('title', $ticket['public_id'] ?? 'Ticket')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <div>
        <a href="{{ route('admin.support.index') }}" class="text-sm text-indigo-700 hover:underline">Back to tickets</a>
        <h1 class="mt-2 text-2xl font-semibold text-gray-800">{{ $ticket['subject'] ?? 'Ticket' }}</h1>
        <p class="mt-1 text-sm text-gray-500">{{ $ticket['public_id'] ?? '' }} · {{ $ticket['queue'] ?? '' }} · {{ str_replace('_', ' ', $ticket['status'] ?? '') }}</p>
        <p class="mt-1 text-sm text-gray-500">From {{ $ticket['requester']['name'] ?? '—' }} · Assignee {{ $ticket['assignee']['name'] ?? 'Unassigned' }}</p>
    </div>
    @include('partials.support-flash')
    @include('partials.support-thread', ['ticket' => $ticket])

    @if(($ticket['status'] ?? '') !== 'closed')
        @if($role === 'school_admin' && ($ticket['queue'] ?? '') === 'school' && !empty($assignees))
            <form method="POST" action="{{ route('admin.support.assign', $ticket['id']) }}" class="flex flex-wrap items-end gap-3 rounded-2xl border border-gray-200 bg-white p-4">
                @csrf
                <div class="min-w-[12rem] flex-1">
                    <label class="text-xs font-medium text-gray-500">Assign to staff / sub-admin</label>
                    <select name="assignee_id" class="mt-1 w-full rounded-xl border-gray-300 text-sm" required>
                        @foreach($assignees as $assignee)
                            <option value="{{ $assignee['id'] }}">{{ $assignee['name'] }} ({{ $assignee['role'] }})</option>
                        @endforeach
                    </select>
                </div>
                <button class="rounded-xl bg-violet-600 px-4 py-2 text-sm font-medium text-white">Assign</button>
            </form>
        @endif

        <form method="POST" action="{{ route('admin.support.status', $ticket['id']) }}" class="flex flex-wrap items-end gap-3 rounded-2xl border border-gray-200 bg-white p-4">
            @csrf
            <div>
                <label class="text-xs font-medium text-gray-500">Status</label>
                <select name="status" class="mt-1 rounded-xl border-gray-300 text-sm">
                    @foreach(['open','assigned','waiting_on_requester','resolved','closed'] as $status)
                        <option value="{{ $status }}" @selected(($ticket['status'] ?? '') === $status)>{{ str_replace('_', ' ', $status) }}</option>
                    @endforeach
                </select>
            </div>
            <button class="rounded-xl border px-4 py-2 text-sm text-gray-700">Update</button>
        </form>

        <form method="POST" action="{{ route('admin.support.reply', $ticket['id']) }}" class="space-y-3 rounded-3xl border border-gray-200 bg-white p-5 shadow-sm">
            @csrf
            <textarea name="body" rows="4" class="w-full rounded-xl border-gray-300 text-sm" placeholder="Reply…" required></textarea>
            <div class="flex justify-end">
                <button class="rounded-xl bg-indigo-600 px-4 py-2 text-sm font-medium text-white">Send reply</button>
            </div>
        </form>
    @endif
</div>
@endsection
