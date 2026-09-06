@extends('layouts.superadmin')

@section('title', 'Sub Super Admins')

@section('content')
@php
    $sectionLabels = $sections ?? \App\Models\Setting::superAdminSidebarSections();
@endphp
<div class="max-w-7xl mx-auto">
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Sub Super Admins</h1>
            <p class="mt-1 text-sm text-gray-500">Limited-access platform accounts with section-level permissions.</p>
        </div>
        <a href="{{ route('superadmin.sub-superadmins.create') }}"
           class="inline-flex items-center gap-1.5 rounded-lg bg-slate-900 px-3 py-2 text-sm font-semibold text-white hover:bg-slate-800">
            Add Sub Super Admin
        </a>
    </div>

    @if(session('success'))
        <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
    @endif

    <div class="mb-5 grid grid-cols-2 gap-3 lg:grid-cols-5">
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Total</p>
            <p class="mt-1 text-xl font-bold text-gray-900">{{ number_format($summary['total']) }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Active</p>
            <p class="mt-1 text-xl font-bold text-emerald-700">{{ number_format($summary['active']) }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Inactive</p>
            <p class="mt-1 text-xl font-bold text-slate-700">{{ number_format($summary['inactive']) }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Live monitoring</p>
            <p class="mt-1 text-xl font-bold text-gray-900">{{ number_format($summary['with_live_monitoring']) }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Sections available</p>
            <p class="mt-1 text-xl font-bold text-gray-900">{{ number_format($summary['sections']) }}</p>
        </div>
    </div>

    <form method="GET" class="mb-5 grid grid-cols-1 gap-3 rounded-xl border border-gray-200 bg-white p-4 shadow-sm md:grid-cols-4">
        <div class="md:col-span-2">
            <label class="mb-1 block text-xs font-medium text-gray-500">Search</label>
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Name or email"
                   class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
        </div>
        <div>
            <label class="mb-1 block text-xs font-medium text-gray-500">Status</label>
            <select name="status" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                <option value="">Any</option>
                <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
            </select>
        </div>
        <div class="flex items-end gap-2">
            <button type="submit" class="inline-flex flex-1 items-center justify-center rounded-lg bg-slate-900 px-3 py-2 text-sm font-semibold text-white hover:bg-slate-800">Filter</button>
            <a href="{{ route('superadmin.sub-superadmins.index') }}" class="inline-flex items-center justify-center rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">Reset</a>
        </div>
    </form>

    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-200 bg-gray-50 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                        <th class="px-5 py-3">Account</th>
                        <th class="px-3 py-3">Status</th>
                        <th class="px-3 py-3">Access</th>
                        <th class="px-3 py-3">Created</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($subSuperAdmins as $subSuperAdmin)
                        @php
                            $enabled = collect($sectionLabels)
                                ->filter(fn ($label, $key) => $subSuperAdmin->canAccessSection($key));
                        @endphp
                        <tr class="hover:bg-gray-50/80">
                            <td class="px-5 py-3.5">
                                <a href="{{ route('superadmin.sub-superadmins.show', $subSuperAdmin) }}" class="font-semibold text-gray-900 hover:text-blue-700">{{ $subSuperAdmin->name }}</a>
                                <div class="text-xs text-gray-500">{{ $subSuperAdmin->email }}</div>
                            </td>
                            <td class="px-3 py-3.5">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset {{ $subSuperAdmin->is_active ? 'bg-emerald-100 text-emerald-800 ring-emerald-600/20' : 'bg-slate-100 text-slate-700 ring-slate-500/20' }}">
                                    {{ $subSuperAdmin->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="px-3 py-3.5 text-gray-700">
                                @if($enabled->isEmpty())
                                    <span class="text-amber-700">No sections</span>
                                @else
                                    <div class="font-medium">{{ $enabled->count() }} / {{ count($sectionLabels) }} sections</div>
                                    <div class="text-xs text-gray-500">{{ $enabled->take(3)->implode(', ') }}{{ $enabled->count() > 3 ? '…' : '' }}</div>
                                @endif
                            </td>
                            <td class="px-3 py-3.5 text-gray-600">
                                {{ optional($subSuperAdmin->created_at)->format('d M Y') ?? '—' }}
                            </td>
                            <td class="px-4 py-3.5">
                                <div class="flex flex-wrap items-center justify-end gap-1.5">
                                    <a href="{{ route('superadmin.sub-superadmins.show', $subSuperAdmin) }}"
                                       class="inline-flex items-center rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50">View</a>
                                    <a href="{{ route('superadmin.sub-superadmins.edit', $subSuperAdmin) }}"
                                       class="inline-flex items-center rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50">Edit</a>
                                    <form method="POST" action="{{ route('superadmin.sub-superadmins.toggle-status', $subSuperAdmin) }}" class="inline"
                                          onsubmit="return confirm('{{ $subSuperAdmin->is_active ? 'Deactivate' : 'Activate' }} this sub super admin?');">
                                        @csrf
                                        <button type="submit" class="inline-flex items-center rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-xs font-medium {{ $subSuperAdmin->is_active ? 'text-amber-700 hover:bg-amber-50' : 'text-emerald-700 hover:bg-emerald-50' }}">
                                            {{ $subSuperAdmin->is_active ? 'Deactivate' : 'Activate' }}
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-16 text-center text-gray-500">No sub super admins match these filters.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($subSuperAdmins->hasPages())
            <div class="border-t border-gray-100 px-5 py-3">{{ $subSuperAdmins->links() }}</div>
        @endif
    </div>
</div>
@endsection
