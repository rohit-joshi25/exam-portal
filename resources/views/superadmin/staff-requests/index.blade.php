@extends('layouts.superadmin')

@section('title', 'Staff Approval Queue')

@section('content')
@php
    $tabs = [
        'pending' => 'Pending',
        'approved' => 'Approved',
        'rejected' => 'Rejected',
        'all' => 'All',
    ];
@endphp
<div class="max-w-7xl mx-auto">
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Staff Approval Queue</h1>
            <p class="mt-1 text-sm text-gray-500">Review institution staff and sub-admin account requests.</p>
        </div>
        <div class="flex flex-wrap gap-2 text-sm">
            <span class="rounded-full bg-amber-100 px-3 py-1 font-semibold text-amber-900">{{ $counts['pending'] }} pending</span>
            <span class="rounded-full bg-emerald-100 px-3 py-1 font-semibold text-emerald-800">{{ $counts['approved'] }} approved</span>
            <span class="rounded-full bg-red-100 px-3 py-1 font-semibold text-red-800">{{ $counts['rejected'] }} rejected</span>
        </div>
    </div>

    @if (session('success'))
        <div class="mb-5 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="mb-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ session('error') }}</div>
    @endif

    <div class="mb-4 flex flex-wrap gap-2 border-b border-gray-200">
        @foreach($tabs as $key => $label)
            <a href="{{ route('superadmin.staff-requests.index', array_filter(['status' => $key, 'school_id' => request('school_id'), 'search' => request('search')])) }}"
               class="border-b-2 px-3 py-2 text-sm font-medium {{ $status === $key ? 'border-blue-600 text-blue-700' : 'border-transparent text-gray-500 hover:text-gray-800' }}">
                {{ $label }}
                <span class="ml-1 text-xs text-gray-400">({{ $counts[$key] }})</span>
            </a>
        @endforeach
    </div>

    <form method="GET" action="{{ route('superadmin.staff-requests.index') }}" class="mb-5 grid grid-cols-1 gap-3 rounded-xl border border-gray-200 bg-white p-4 shadow-sm md:grid-cols-4">
        <input type="hidden" name="status" value="{{ $status }}">
        <div class="md:col-span-2">
            <label class="mb-1 block text-xs font-medium text-gray-500">Search</label>
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Name, role, or staff type"
                   class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
        </div>
        <div>
            <label class="mb-1 block text-xs font-medium text-gray-500">Institution</label>
            <select name="school_id" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                <option value="">All institutions</option>
                @foreach($schools as $school)
                    <option value="{{ $school->id }}" {{ (string) request('school_id') === (string) $school->id ? 'selected' : '' }}>
                        {{ $school->name }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="flex items-end gap-2">
            <button type="submit" class="inline-flex flex-1 items-center justify-center rounded-lg bg-slate-900 px-3 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                Filter
            </button>
            <a href="{{ route('superadmin.staff-requests.index', ['status' => $status]) }}"
               class="inline-flex items-center justify-center rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                Reset
            </a>
        </div>
    </form>

    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-200 bg-gray-50 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                        <th class="px-5 py-3">Applicant</th>
                        <th class="px-3 py-3">Contact</th>
                        <th class="px-3 py-3">Institution</th>
                        <th class="px-3 py-3">Role</th>
                        <th class="px-3 py-3">Requested by</th>
                        <th class="px-3 py-3">Submitted</th>
                        <th class="px-3 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($pendingRequests as $req)
                        @php
                            $statusClass = match ($req->status) {
                                'pending_verification' => 'bg-amber-100 text-amber-900 ring-amber-600/20',
                                'approved' => 'bg-emerald-100 text-emerald-800 ring-emerald-600/20',
                                'rejected' => 'bg-red-100 text-red-800 ring-red-600/20',
                                default => 'bg-gray-100 text-gray-700 ring-gray-500/20',
                            };
                        @endphp
                        <tr class="hover:bg-gray-50/80">
                            <td class="px-5 py-3.5">
                                <div class="flex items-center gap-3">
                                    @if($req->photo)
                                        <img src="{{ public_storage_url($req->photo) }}" alt="" class="h-10 w-10 rounded-full object-cover border border-gray-200">
                                    @else
                                        <div class="flex h-10 w-10 items-center justify-center rounded-full bg-slate-100 text-sm font-semibold text-slate-600">
                                            {{ strtoupper(substr($req->name, 0, 1)) }}
                                        </div>
                                    @endif
                                    <div>
                                        <div class="font-semibold text-gray-900">{{ $req->name }}</div>
                                        <div class="text-xs text-gray-500">{{ $req->staffTypeLabel() }}</div>
                                        @if($req->hasUnreadablePii())
                                            <div class="mt-0.5 text-xs font-medium text-amber-700">Needs re-submit (PII unreadable)</div>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="px-3 py-3.5">
                                <div class="text-gray-800">{{ $req->displayEmail() }}</div>
                                <div class="text-xs text-gray-500">{{ $req->displayMobile() }}</div>
                            </td>
                            <td class="px-3 py-3.5 text-gray-800">
                                {{ $req->school->name ?? '—' }}
                                @if($req->school?->code)
                                    <div class="text-xs text-gray-400">{{ $req->school->code }}</div>
                                @endif
                            </td>
                            <td class="px-3 py-3.5">
                                <span class="inline-flex rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-semibold text-blue-700">
                                    {{ $req->roleLabel() }}
                                </span>
                            </td>
                            <td class="px-3 py-3.5 text-gray-700">
                                {{ $req->requester->name ?? '—' }}
                                @if($req->requester?->email)
                                    <div class="text-xs text-gray-400">{{ $req->requester->email }}</div>
                                @endif
                            </td>
                            <td class="px-3 py-3.5 text-gray-600">
                                <div>{{ $req->created_at?->format('d M Y') }}</div>
                                <div class="text-xs text-gray-400">{{ $req->created_at?->diffForHumans() }}</div>
                            </td>
                            <td class="px-3 py-3.5">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset {{ $statusClass }}">
                                    {{ $req->statusLabel() }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5 text-right">
                                <a href="{{ route('superadmin.staff-requests.show', $req) }}"
                                   class="inline-flex items-center gap-1 rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-gray-800 hover:bg-gray-50">
                                    Review
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-5 py-16 text-center text-gray-500">
                                <p class="font-medium text-gray-700">No staff requests in this view</p>
                                <p class="mt-1 text-sm">Try another status tab or clear filters.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($pendingRequests->hasPages())
            <div class="border-t border-gray-100 px-5 py-3">
                {{ $pendingRequests->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
