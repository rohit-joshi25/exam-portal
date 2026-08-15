@extends('layouts.superadmin')

@section('title', 'Support')

@section('content')
<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-gray-800">Support</h1>
        <p class="mt-1 text-sm text-gray-500">Platform tickets from school admins.</p>
    </div>
    @include('partials.support-flash')
    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <table class="min-w-full text-sm">
            <thead class="bg-gray-50 text-xs uppercase text-gray-600">
                <tr>
                    <th class="px-5 py-3 text-left">ID</th>
                    <th class="px-5 py-3 text-left">Subject</th>
                    <th class="px-5 py-3 text-left">From</th>
                    <th class="px-5 py-3 text-left">Assignee</th>
                    <th class="px-5 py-3 text-left">Priority</th>
                    <th class="px-5 py-3 text-left">Status</th>
                    <th class="px-5 py-3 text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y">
                @forelse($tickets as $ticket)
                    <tr class="hover:bg-gray-50">
                        <td class="px-5 py-3 font-mono text-xs">{{ $ticket['public_id'] }}</td>
                        <td class="px-5 py-3 font-medium text-gray-800">{{ $ticket['subject'] }}</td>
                        <td class="px-5 py-3 text-gray-600">{{ $ticket['requester']['name'] ?? '—' }}</td>
                        <td class="px-5 py-3 text-gray-600">{{ $ticket['assignee']['name'] ?? 'Unassigned' }}</td>
                        <td class="px-5 py-3 capitalize">{{ $ticket['priority'] ?? 'normal' }}</td>
                        <td class="px-5 py-3 capitalize">{{ str_replace('_', ' ', $ticket['status'] ?? '') }}</td>
                        <td class="px-5 py-3 text-right">
                            <a href="{{ route('superadmin.support.show', $ticket['id']) }}" class="text-indigo-700 hover:underline">Open</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-5 py-10 text-center text-gray-500">No platform tickets.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
