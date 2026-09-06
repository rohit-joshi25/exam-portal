@extends('layouts.superadmin')

@section('title', 'Suspension Control')

@section('content')
@php
    $statusMeta = function ($school): array {
        $status = strtolower((string) ($school->status ?? ''));
        if ($status === '' && isset($school->is_active)) {
            $status = $school->is_active ? 'active' : 'inactive';
        }
        return match ($status) {
            'active' => ['label' => 'Active', 'class' => 'bg-emerald-100 text-emerald-800 ring-emerald-600/20'],
            'inactive' => ['label' => 'Suspended', 'class' => 'bg-red-100 text-red-800 ring-red-600/20'],
            default => ['label' => ucfirst($status ?: 'Unknown'), 'class' => 'bg-gray-100 text-gray-700 ring-gray-500/20'],
        };
    };
@endphp
<div class="max-w-7xl mx-auto">
    <div class="mb-4">
        <h1 class="text-2xl font-bold text-gray-900">Suspension Control</h1>
        <p class="mt-1 text-sm text-gray-500">Suspend or restore institution access. Draft institutions are hidden here.</p>
    </div>

    @include('superadmin.schools.partials.schools-nav')

    @if(session('success'))
        <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ session('error') }}</div>
    @endif

    <div class="mb-5 grid grid-cols-2 gap-3 lg:grid-cols-3">
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Managed institutions</p>
            <p class="mt-1 text-xl font-bold text-gray-900">{{ number_format($summary['total_managed'] ?? 0) }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Active</p>
            <p class="mt-1 text-xl font-bold text-emerald-700">{{ number_format($summary['active'] ?? 0) }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Suspended</p>
            <p class="mt-1 text-xl font-bold text-red-700">{{ number_format($summary['inactive'] ?? 0) }}</p>
        </div>
    </div>

    <form method="GET" class="mb-5 grid grid-cols-1 gap-3 rounded-xl border border-gray-200 bg-white p-4 shadow-sm md:grid-cols-4">
        <div class="md:col-span-2">
            <label class="mb-1 block text-xs font-medium text-gray-500">Search</label>
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Name, code, or city"
                   class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
        </div>
        <div>
            <label class="mb-1 block text-xs font-medium text-gray-500">Status</label>
            <select name="status" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                <option value="">Active + suspended</option>
                <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active only</option>
                <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Suspended only</option>
            </select>
        </div>
        <div class="flex items-end gap-2">
            <button type="submit" class="inline-flex flex-1 items-center justify-center rounded-lg bg-slate-900 px-3 py-2 text-sm font-semibold text-white hover:bg-slate-800">Filter</button>
            <a href="{{ route('superadmin.schools.suspension') }}" class="inline-flex items-center justify-center rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">Reset</a>
        </div>
    </form>

    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-200 bg-gray-50 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                        <th class="px-5 py-3">Institution</th>
                        <th class="px-3 py-3">Code</th>
                        <th class="px-3 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($schools as $school)
                        @php
                            $badge = $statusMeta($school);
                            $isActive = strtolower((string) ($school->status ?? '')) === 'active';
                        @endphp
                        <tr class="hover:bg-gray-50/80">
                            <td class="px-5 py-3.5">
                                <div class="flex items-center gap-3">
                                    @if($school->logo)
                                        <img class="h-10 w-10 rounded-lg border border-gray-200 object-contain" src="{{ public_storage_url($school->logo) }}" alt="">
                                    @else
                                        <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-slate-100 text-sm font-semibold text-slate-600">
                                            {{ strtoupper(substr($school->name, 0, 1)) }}
                                        </div>
                                    @endif
                                    <div>
                                        <a href="{{ route('superadmin.schools.show', $school->id) }}" class="font-semibold text-gray-900 hover:text-blue-700">{{ $school->name }}</a>
                                        <div class="text-xs text-gray-500">{{ $school->email ?: ($school->city ?: '—') }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-3 py-3.5">
                                <span class="rounded-md bg-gray-100 px-2 py-1 font-mono text-xs text-gray-700">{{ $school->code }}</span>
                            </td>
                            <td class="px-3 py-3.5">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset {{ $badge['class'] }}">{{ $badge['label'] }}</span>
                            </td>
                            <td class="px-4 py-3.5 text-right">
                                <div class="flex flex-wrap items-center justify-end gap-1.5">
                                    <a href="{{ route('superadmin.schools.show', $school->id) }}" class="inline-flex items-center rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50">View</a>
                                    <form action="{{ route('superadmin.schools.toggle-suspension', $school->id) }}" method="POST"
                                          data-confirm="{{ $isActive ? 'Suspend access for this institution? Staff and students will be blocked from logging in.' : 'Restore access for this institution?' }}"
                                          data-confirm-danger data-confirm-ok="{{ $isActive ? 'Suspend' : 'Restore' }}">
                                        @csrf
                                        <button type="submit"
                                                class="inline-flex items-center rounded-lg px-2.5 py-1.5 text-xs font-semibold text-white {{ $isActive ? 'bg-red-600 hover:bg-red-700' : 'bg-emerald-600 hover:bg-emerald-700' }}">
                                            {{ $isActive ? 'Suspend' : 'Restore' }}
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-5 py-16 text-center text-gray-500">No institutions match these filters.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($schools->hasPages())
            <div class="border-t border-gray-100 px-5 py-3">{{ $schools->links() }}</div>
        @endif
    </div>
</div>
@endsection
