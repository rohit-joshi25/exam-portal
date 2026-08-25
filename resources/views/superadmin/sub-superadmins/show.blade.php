@extends('layouts.superadmin')

@section('title', $subSuperAdmin->name)

@section('content')
<div class="max-w-7xl mx-auto">
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <a href="{{ route('superadmin.sub-superadmins.index') }}" class="text-xs font-semibold text-blue-600 hover:text-blue-700">← Sub Super Admins</a>
            <div class="mt-2 flex flex-wrap items-center gap-2">
                <h1 class="text-2xl font-bold text-gray-900">{{ $subSuperAdmin->name }}</h1>
                <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset {{ $subSuperAdmin->is_active ? 'bg-emerald-100 text-emerald-800 ring-emerald-600/20' : 'bg-slate-100 text-slate-700 ring-slate-500/20' }}">
                    {{ $subSuperAdmin->is_active ? 'Active' : 'Inactive' }}
                </span>
            </div>
            <p class="mt-1 text-sm text-gray-500">{{ $subSuperAdmin->email }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('superadmin.sub-superadmins.edit', $subSuperAdmin) }}"
               class="inline-flex items-center rounded-lg bg-slate-900 px-3 py-2 text-sm font-semibold text-white hover:bg-slate-800">Edit</a>
            <form method="POST" action="{{ route('superadmin.sub-superadmins.toggle-status', $subSuperAdmin) }}"
                  onsubmit="return confirm('{{ $subSuperAdmin->is_active ? 'Deactivate' : 'Activate' }} this account?');">
                @csrf
                <button type="submit" class="inline-flex items-center rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                    {{ $subSuperAdmin->is_active ? 'Deactivate' : 'Activate' }}
                </button>
            </form>
        </div>
    </div>

    @if(session('success'))
        <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
    @endif

    <div class="mb-5 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Status</p>
            <p class="mt-1 text-lg font-bold text-gray-900">{{ $subSuperAdmin->is_active ? 'Active' : 'Inactive' }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Sections enabled</p>
            <p class="mt-1 text-xl font-bold text-gray-900">{{ count($enabled) }} / {{ count($sections) }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Live monitoring</p>
            <p class="mt-1 text-lg font-bold {{ $subSuperAdmin->canAccessSection('live_monitoring') ? 'text-emerald-700' : 'text-slate-600' }}">
                {{ $subSuperAdmin->canAccessSection('live_monitoring') ? 'Yes' : 'No' }}
            </p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Created</p>
            <p class="mt-1 text-sm font-bold text-gray-900">{{ optional($subSuperAdmin->created_at)->format('d M Y H:i') ?? '—' }}</p>
        </div>
    </div>

    <div class="grid gap-5 lg:grid-cols-3">
        <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <h2 class="text-sm font-semibold text-gray-900">Account</h2>
            <dl class="mt-4 space-y-3 text-sm">
                <div>
                    <dt class="text-xs uppercase tracking-wide text-gray-400">Name</dt>
                    <dd class="mt-1 text-gray-800">{{ $subSuperAdmin->name }}</dd>
                </div>
                <div>
                    <dt class="text-xs uppercase tracking-wide text-gray-400">Email</dt>
                    <dd class="mt-1 text-gray-800">{{ $subSuperAdmin->email }}</dd>
                </div>
                <div>
                    <dt class="text-xs uppercase tracking-wide text-gray-400">Role</dt>
                    <dd class="mt-1 text-gray-800">Sub Super Admin</dd>
                </div>
            </dl>
        </section>

        <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm lg:col-span-2">
            <h2 class="text-sm font-semibold text-gray-900">Panel access map</h2>
            <div class="mt-4 grid gap-2 sm:grid-cols-2">
                @foreach($sections as $key => $label)
                    @php $on = $subSuperAdmin->canAccessSection($key); @endphp
                    <div class="flex items-center justify-between rounded-lg border border-gray-100 px-3 py-2 text-sm">
                        <span class="text-gray-800">{{ $label }}</span>
                        <span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $on ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">
                            {{ $on ? 'On' : 'Off' }}
                        </span>
                    </div>
                @endforeach
            </div>
        </section>
    </div>
</div>
@endsection
