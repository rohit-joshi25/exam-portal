@extends('layouts.superadmin')

@section('title', $admin->name)

@section('content')
@php
    $statusClass = match ($admin->status) {
        'active' => 'bg-emerald-100 text-emerald-800 ring-emerald-600/20',
        'blocked' => 'bg-red-100 text-red-800 ring-red-600/20',
        'pending' => 'bg-amber-100 text-amber-900 ring-amber-600/20',
        default => 'bg-gray-100 text-gray-700 ring-gray-500/20',
    };
    $details = is_array($admin->professional_details ?? null) ? $admin->professional_details : [];
@endphp
<div class="max-w-5xl mx-auto">
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div class="flex items-start gap-4">
            <div class="flex h-14 w-14 items-center justify-center rounded-xl bg-blue-50 text-lg font-bold text-blue-700">
                {{ strtoupper(substr($admin->name, 0, 1)) }}
            </div>
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="text-2xl font-bold text-gray-900">{{ $admin->name }}</h1>
                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset {{ $statusClass }}">
                        {{ ucfirst($admin->status) }}
                    </span>
                </div>
                <p class="mt-1 text-sm text-gray-500">
                    {{ ucwords(str_replace('_', ' ', $admin->role)) }}
                    @if($admin->school) · {{ $admin->school->name }} @endif
                </p>
            </div>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('superadmin.admins.index') }}"
               class="inline-flex items-center rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                Back
            </a>
            <a href="{{ route('superadmin.admins.edit', $admin->id) }}"
               class="inline-flex items-center gap-1.5 rounded-lg bg-blue-600 px-3 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                Edit
            </a>
        </div>
    </div>

    @if (session('success'))
        <div class="mb-5 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="mb-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ session('error') }}</div>
    @endif

    <div class="grid gap-5 lg:grid-cols-3">
        <div class="space-y-5 lg:col-span-2">
            <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <h2 class="text-sm font-semibold text-gray-900">Account details</h2>
                <dl class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-gray-400">Email</dt>
                        <dd class="mt-1 text-sm text-gray-800">{{ $admin->email }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-gray-400">Mobile</dt>
                        <dd class="mt-1 text-sm text-gray-800">{{ $admin->mobile ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-gray-400">Role</dt>
                        <dd class="mt-1 text-sm text-gray-800">{{ ucwords(str_replace('_', ' ', $admin->role)) }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-gray-400">Staff type</dt>
                        <dd class="mt-1 text-sm text-gray-800">
                            {{ $admin->staff_type ? ucwords(str_replace('_', ' ', $admin->staff_type)) : '—' }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-gray-400">Institution</dt>
                        <dd class="mt-1 text-sm text-gray-800">
                            @if($admin->school)
                                <a href="{{ route('superadmin.schools.show', $admin->school->id) }}" class="text-blue-600 hover:text-blue-700">
                                    {{ $admin->school->name }}
                                </a>
                            @else
                                —
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-gray-400">Login method</dt>
                        <dd class="mt-1 text-sm text-gray-800">{{ ucfirst($admin->login_method ?: 'password') }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-gray-400">Two-factor</dt>
                        <dd class="mt-1 text-sm text-gray-800">{{ $admin->two_factor ? 'Enabled' : 'Off' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-gray-400">Created</dt>
                        <dd class="mt-1 text-sm text-gray-800">{{ $admin->created_at?->format('d M Y, H:i') ?? '—' }}</dd>
                    </div>
                </dl>
            </section>

            @if(count($details))
                <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <h2 class="text-sm font-semibold text-gray-900">Professional details</h2>
                    <dl class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                        @foreach($details as $key => $value)
                            <div>
                                <dt class="text-xs font-medium uppercase tracking-wide text-gray-400">{{ ucwords(str_replace('_', ' ', $key)) }}</dt>
                                <dd class="mt-1 text-sm text-gray-800">{{ is_scalar($value) ? $value : json_encode($value) }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </section>
            @endif
        </div>

        <aside class="space-y-4">
            <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <h2 class="text-sm font-semibold text-gray-900">Quick actions</h2>
                <div class="mt-4 space-y-2">
                    <a href="{{ route('superadmin.admins.edit', $admin->id) }}"
                       class="flex items-center justify-center rounded-lg border border-gray-200 px-3 py-2.5 text-sm font-medium text-gray-800 hover:bg-gray-50">
                        Edit account
                    </a>
                    <form action="{{ route('superadmin.admins.toggle-status', $admin->id) }}" method="POST"
                          data-confirm="{{ $admin->status === 'blocked' ? 'Unblock this account?' : 'Block this account?' }}"
                          data-confirm-ok="{{ $admin->status === 'blocked' ? 'Unblock' : 'Block' }}">
                        @csrf
                        <button type="submit"
                                class="flex w-full items-center justify-center rounded-lg px-3 py-2.5 text-sm font-semibold text-white {{ $admin->status === 'blocked' ? 'bg-emerald-600 hover:bg-emerald-700' : 'bg-red-600 hover:bg-red-700' }}">
                            {{ $admin->status === 'blocked' ? 'Unblock account' : 'Block account' }}
                        </button>
                    </form>
                    @if($admin->school_id)
                        <a href="{{ route('superadmin.roles-permissions.index', ['school_id' => $admin->school_id]) }}"
                           class="flex items-center justify-center rounded-lg border border-gray-200 px-3 py-2.5 text-sm font-medium text-gray-800 hover:bg-gray-50">
                            Institution permissions
                        </a>
                    @endif
                </div>
            </section>
        </aside>
    </div>
</div>
@endsection
