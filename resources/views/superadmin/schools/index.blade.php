@extends('layouts.superadmin')

@section('title', 'All Schools')

@section('content')
@php
    $statusMeta = function ($school): array {
        $status = strtolower((string) ($school->status ?? ''));
        if ($status === '' && isset($school->is_active)) {
            $status = $school->is_active ? 'active' : 'inactive';
        }
        return match ($status) {
            'active' => ['label' => 'Active', 'class' => 'bg-emerald-100 text-emerald-800 ring-emerald-600/20'],
            'inactive' => ['label' => 'Inactive', 'class' => 'bg-slate-100 text-slate-700 ring-slate-500/20'],
            'draft' => ['label' => 'Draft', 'class' => 'bg-amber-100 text-amber-900 ring-amber-600/20'],
            default => ['label' => $status !== '' ? ucfirst($status) : 'Unknown', 'class' => 'bg-gray-100 text-gray-700 ring-gray-500/20'],
        };
    };
@endphp
<div class="max-w-7xl mx-auto">
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">School Management</h1>
            <p class="mt-1 text-sm text-gray-500">View, edit, and configure schools on the platform.</p>
        </div>
        <a href="{{ route('superadmin.schools.create') }}"
           class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-blue-700">
            <i class="bi bi-plus-lg"></i>
            Add school
        </a>
    </div>

    @if (session('success'))
        <div class="mb-5 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            {{ session('success') }}
        </div>
    @endif

    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <form method="GET" action="{{ route('superadmin.schools.index') }}" class="border-b border-gray-100 px-5 py-4">
            <div class="grid grid-cols-1 gap-3 md:grid-cols-5">
                <div>
                    <label class="mb-1 block text-xs font-medium text-gray-500">School name</label>
                    <input type="text" name="name" value="{{ request('name') }}" placeholder="Search name"
                           class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-gray-500">Code</label>
                    <input type="text" name="code" value="{{ request('code') }}" placeholder="School code"
                           class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-gray-500">City</label>
                    <input type="text" name="city" value="{{ request('city') }}" placeholder="City"
                           class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-gray-500">Status</label>
                    <select name="status"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                        <option value="">Any status</option>
                        <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>Active</option>
                        <option value="inactive" {{ request('status') == 'inactive' ? 'selected' : '' }}>Inactive</option>
                        <option value="draft" {{ request('status') == 'draft' ? 'selected' : '' }}>Draft</option>
                    </select>
                </div>
                <div class="flex items-end gap-2">
                    <button type="submit"
                            class="inline-flex flex-1 items-center justify-center gap-1.5 rounded-lg bg-slate-900 px-3 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                        <i class="bi bi-search"></i> Filter
                    </button>
                    <a href="{{ route('superadmin.schools.index') }}"
                       class="inline-flex items-center justify-center rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                        Reset
                    </a>
                </div>
            </div>
        </form>

        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-200 bg-gray-50 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                        <th class="px-5 py-3">School</th>
                        <th class="px-4 py-3">Code</th>
                        <th class="px-4 py-3">City</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Created</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($schools as $school)
                        @php $badge = $statusMeta($school); @endphp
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
                                        <a href="{{ route('superadmin.schools.show', $school->id) }}" class="font-semibold text-gray-900 hover:text-blue-700">
                                            {{ $school->name }}
                                        </a>
                                        <div class="text-xs text-gray-500">{{ $school->board ?: 'Board N/A' }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3.5">
                                <span class="rounded-md bg-gray-100 px-2 py-1 font-mono text-xs font-medium text-gray-700">{{ $school->code }}</span>
                            </td>
                            <td class="px-4 py-3.5 text-gray-700">
                                {{ $school->city ? ucfirst($school->city) : '—' }}
                                @if($school->state)
                                    <div class="text-xs text-gray-400">{{ $school->state }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3.5">
                                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset {{ $badge['class'] }}">
                                    {{ $badge['label'] }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5 text-gray-600">
                                @if($school->created_at)
                                    <div>{{ $school->created_at->format('d M Y') }}</div>
                                    <div class="text-xs text-gray-400">{{ $school->created_at->diffForHumans() }}</div>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="px-4 py-3.5">
                                <div class="flex flex-wrap items-center justify-end gap-1.5">
                                    <a href="{{ route('superadmin.schools.show', $school->id) }}"
                                       class="inline-flex items-center gap-1 rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50"
                                       title="View">
                                        <i class="bi bi-eye"></i> View
                                    </a>
                                    <a href="{{ route('superadmin.schools.edit', $school->id) }}"
                                       class="inline-flex items-center gap-1 rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50"
                                       title="Edit">
                                        <i class="bi bi-pencil"></i> Edit
                                    </a>
                                    <a href="{{ route('superadmin.schools.payment-credentials', $school->id) }}"
                                       class="inline-flex items-center gap-1 rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50"
                                       title="Payment gateways">
                                        <i class="bi bi-credit-card"></i> Pay
                                    </a>
                                    @if(strtolower((string) ($school->status ?? '')) === 'draft')
                                        <a href="{{ route('superadmin.schools.create-admin', $school->id) }}"
                                           class="inline-flex items-center gap-1 rounded-lg border border-blue-200 bg-blue-50 px-2.5 py-1.5 text-xs font-medium text-blue-700 hover:bg-blue-100"
                                           title="Continue setup">
                                            <i class="bi bi-arrow-right"></i> Setup
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-16 text-center text-gray-500">
                                <p class="font-medium text-gray-700">No schools found</p>
                                <a href="{{ route('superadmin.schools.create') }}" class="mt-3 inline-flex text-sm font-semibold text-blue-600 hover:text-blue-700">
                                    Create your first school
                                </a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($schools->hasPages())
            <div class="border-t border-gray-100 px-5 py-3">
                {{ $schools->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
