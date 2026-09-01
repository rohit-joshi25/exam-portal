@extends('layouts.superadmin')

@section('title', 'Admin List')

@section('content')
@php
    $roleLabel = fn ($role) => ucwords(str_replace('_', ' ', (string) $role));
@endphp
<div class="max-w-7xl mx-auto">
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Admin Management</h1>
            <p class="mt-1 text-sm text-gray-500">Institution admins, sub-admins, staff, and invigilators across all institutions.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('superadmin.staff-requests.index') }}"
               class="inline-flex items-center rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                Approval queue
            </a>
            <a href="{{ route('superadmin.admins.create') }}"
               class="inline-flex items-center gap-1.5 rounded-lg bg-blue-600 px-3 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                <i class="bi bi-plus-lg"></i> Add admin
            </a>
        </div>
    </div>

    @if (session('success'))
        <div class="mb-5 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="mb-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ session('error') }}</div>
    @endif

    <div class="mb-5 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs font-medium uppercase tracking-wide text-gray-400">Total</p>
            <p class="mt-1 text-2xl font-bold text-gray-900">{{ number_format($counts['total']) }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs font-medium uppercase tracking-wide text-gray-400">Active</p>
            <p class="mt-1 text-2xl font-bold text-emerald-700">{{ number_format($counts['active']) }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs font-medium uppercase tracking-wide text-gray-400">Blocked</p>
            <p class="mt-1 text-2xl font-bold text-red-700">{{ number_format($counts['blocked']) }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">By role</p>
            <p class="mt-1 text-sm text-gray-800">
                {{ $counts['school_admin'] }} admin · {{ $counts['sub_admin'] }} sub · {{ $counts['staff'] }} staff · {{ $counts['invigilator'] }} invig
            </p>
        </div>
    </div>

    <form method="GET" action="{{ route('superadmin.admins.index') }}" class="mb-5 grid grid-cols-1 gap-3 rounded-xl border border-gray-200 bg-white p-4 shadow-sm md:grid-cols-6">
        <div class="md:col-span-2">
            <label class="mb-1 block text-xs font-medium text-gray-500">Search</label>
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Name, email, or mobile"
                   class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
        </div>
        <div>
            <label class="mb-1 block text-xs font-medium text-gray-500">Institution</label>
            <select name="school_id" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                <option value="">All institutions</option>
                @foreach($schools as $school)
                    <option value="{{ $school->id }}" {{ (string) request('school_id') === (string) $school->id ? 'selected' : '' }}>{{ $school->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="mb-1 block text-xs font-medium text-gray-500">Role</label>
            <select name="role" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                <option value="">All roles</option>
                <option value="school_admin" {{ request('role') === 'school_admin' ? 'selected' : '' }}>Institution Admin</option>
                <option value="sub_admin" {{ request('role') === 'sub_admin' ? 'selected' : '' }}>Sub Admin</option>
                <option value="staff" {{ request('role') === 'staff' ? 'selected' : '' }}>Staff</option>
                <option value="invigilator" {{ request('role') === 'invigilator' ? 'selected' : '' }}>Invigilator</option>
            </select>
        </div>
        <div>
            <label class="mb-1 block text-xs font-medium text-gray-500">Status</label>
            <select name="status" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                <option value="">Any status</option>
                <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                <option value="blocked" {{ request('status') === 'blocked' ? 'selected' : '' }}>Blocked</option>
                <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
            </select>
        </div>
        <div class="flex items-end gap-2">
            <button type="submit" class="inline-flex flex-1 items-center justify-center rounded-lg bg-slate-900 px-3 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                Filter
            </button>
            <a href="{{ route('superadmin.admins.index') }}"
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
                        <th class="px-5 py-3">Person</th>
                        <th class="px-3 py-3">Role</th>
                        <th class="px-3 py-3">Institution</th>
                        <th class="px-3 py-3">Status</th>
                        <th class="px-3 py-3">Created</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($admins as $admin)
                        @php
                            $statusClass = match ($admin->status) {
                                'active' => 'bg-emerald-100 text-emerald-800 ring-emerald-600/20',
                                'blocked' => 'bg-red-100 text-red-800 ring-red-600/20',
                                'pending' => 'bg-amber-100 text-amber-900 ring-amber-600/20',
                                default => 'bg-gray-100 text-gray-700 ring-gray-500/20',
                            };
                        @endphp
                        <tr class="hover:bg-gray-50/80">
                            <td class="px-5 py-3.5">
                                <div class="flex items-center gap-3">
                                    <div class="flex h-10 w-10 items-center justify-center rounded-full bg-blue-50 text-sm font-semibold text-blue-700">
                                        {{ strtoupper(substr($admin->name, 0, 1)) }}
                                    </div>
                                    <div>
                                        <a href="{{ route('superadmin.admins.show', $admin->id) }}" class="font-semibold text-gray-900 hover:text-blue-700">
                                            {{ $admin->name }}
                                        </a>
                                        <div class="text-xs text-gray-500">{{ $admin->email }}</div>
                                        @if($admin->mobile)
                                            <div class="text-xs text-gray-400">{{ $admin->mobile }}</div>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="px-3 py-3.5">
                                <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700">
                                    {{ $roleLabel($admin->role) }}
                                </span>
                            </td>
                            <td class="px-3 py-3.5 text-gray-800">
                                @if($admin->school)
                                    <a href="{{ route('superadmin.schools.show', $admin->school->id) }}" class="hover:text-blue-700">
                                        {{ $admin->school->name }}
                                    </a>
                                @else
                                    <span class="text-gray-400">—</span>
                                @endif
                            </td>
                            <td class="px-3 py-3.5">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset {{ $statusClass }}">
                                    {{ ucfirst($admin->status) }}
                                </span>
                            </td>
                            <td class="px-3 py-3.5 text-gray-600">
                                @if($admin->created_at)
                                    <div>{{ $admin->created_at->format('d M Y') }}</div>
                                    <div class="text-xs text-gray-400">{{ $admin->created_at->diffForHumans() }}</div>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="px-4 py-3.5">
                                <div class="flex flex-wrap items-center justify-end gap-1.5">
                                    <a href="{{ route('superadmin.admins.show', $admin->id) }}"
                                       class="inline-flex items-center rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50">
                                        View
                                    </a>
                                    <a href="{{ route('superadmin.admins.edit', $admin->id) }}"
                                       class="inline-flex items-center rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50">
                                        Edit
                                    </a>
                                    <form action="{{ route('superadmin.admins.toggle-status', $admin->id) }}" method="POST" class="inline"
                                          data-confirm="{{ $admin->status === 'blocked' ? 'Unblock this account?' : 'Block this account?' }}"
                                          data-confirm-ok="{{ $admin->status === 'blocked' ? 'Unblock' : 'Block' }}">
                                        @csrf
                                        <button type="submit"
                                                class="inline-flex items-center rounded-lg border px-2.5 py-1.5 text-xs font-medium {{ $admin->status === 'blocked' ? 'border-emerald-200 bg-emerald-50 text-emerald-800 hover:bg-emerald-100' : 'border-red-200 bg-red-50 text-red-700 hover:bg-red-100' }}">
                                            {{ $admin->status === 'blocked' ? 'Unblock' : 'Block' }}
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-16 text-center text-gray-500">
                                <p class="font-medium text-gray-700">No admins found</p>
                                <p class="mt-1 text-sm">Try clearing filters or add a new admin.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($admins->hasPages())
            <div class="border-t border-gray-100 px-5 py-3">
                {{ $admins->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
