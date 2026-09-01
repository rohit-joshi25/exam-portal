@extends('layouts.superadmin')

@section('title', $school->name)

@section('content')
@php
    $status = strtolower((string) ($school->status ?? ''));
    if ($status === '' && isset($school->is_active)) {
        $status = $school->is_active ? 'active' : 'inactive';
    }
    $badge = match ($status) {
        'active' => ['label' => 'Active', 'class' => 'bg-emerald-100 text-emerald-800 ring-emerald-600/20'],
        'inactive' => ['label' => 'Inactive', 'class' => 'bg-slate-100 text-slate-700 ring-slate-500/20'],
        'draft' => ['label' => 'Draft', 'class' => 'bg-amber-100 text-amber-900 ring-amber-600/20'],
        default => ['label' => $status !== '' ? ucfirst($status) : 'Unknown', 'class' => 'bg-gray-100 text-gray-700 ring-gray-500/20'],
    };
@endphp
<div class="max-w-5xl mx-auto">
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div class="flex items-start gap-4">
            @if($school->logo)
                <img src="{{ public_storage_url($school->logo) }}" alt="" class="h-14 w-14 rounded-xl border border-gray-200 object-contain bg-white">
            @else
                <div class="flex h-14 w-14 items-center justify-center rounded-xl bg-slate-100 text-lg font-bold text-slate-600">
                    {{ strtoupper(substr($school->name, 0, 1)) }}
                </div>
            @endif
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="text-2xl font-bold text-gray-900">{{ $school->name }}</h1>
                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset {{ $badge['class'] }}">
                        {{ $badge['label'] }}
                    </span>
                    @if($school->allow_mobile_exam)
                        <span class="inline-flex items-center rounded-full bg-indigo-100 px-2.5 py-0.5 text-xs font-semibold text-indigo-800 ring-1 ring-inset ring-indigo-600/20">
                            Mobile / tablet exams allowed
                        </span>
                    @else
                        <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-600 ring-1 ring-inset ring-slate-500/20">
                            Desktop exams only
                        </span>
                    @endif
                </div>
                <p class="mt-1 text-sm text-gray-500">
                    Code <span class="font-mono text-gray-700">{{ $school->code }}</span>
                    @if($school->board) · {{ $school->board }} @endif
                    @if($school->type) · {{ $school->type }} @endif
                </p>
            </div>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('superadmin.schools.index') }}"
               class="inline-flex items-center rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                Back
            </a>
            <a href="{{ route('superadmin.schools.360', $school->id) }}"
               class="inline-flex items-center rounded-lg border border-indigo-200 bg-indigo-50 px-3 py-2 text-sm font-semibold text-indigo-800 hover:bg-indigo-100">
                Institution 360
            </a>
            <a href="{{ route('superadmin.schools.payment-credentials', $school->id) }}"
               class="inline-flex items-center rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                Payments
            </a>
            <a href="{{ route('superadmin.schools.edit', $school->id) }}"
               class="inline-flex items-center gap-1.5 rounded-lg bg-slate-900 px-3 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                Edit
            </a>
        </div>
    </div>

    <div class="grid gap-5 lg:grid-cols-3">
        <div class="space-y-5 lg:col-span-2">
            <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <h2 class="text-sm font-semibold text-gray-900">Institution details</h2>
                <dl class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-gray-400">Email</dt>
                        <dd class="mt-1 text-sm text-gray-800">{{ $school->email ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-gray-400">Contact</dt>
                        <dd class="mt-1 text-sm text-gray-800">{{ $school->contact_number ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-gray-400">Registration no.</dt>
                        <dd class="mt-1 text-sm text-gray-800">{{ $school->registration_no ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-gray-400">Established</dt>
                        <dd class="mt-1 text-sm text-gray-800">{{ $school->established_year ?: '—' }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-xs font-medium uppercase tracking-wide text-gray-400">Address</dt>
                        <dd class="mt-1 text-sm text-gray-800">
                            {{ collect([$school->address, $school->city, $school->state, $school->pincode])->filter()->implode(', ') ?: '—' }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-gray-400">Mobile / tablet exams</dt>
                        <dd class="mt-1 text-sm text-gray-800">
                            {{ $school->allow_mobile_exam ? 'Allowed (institution admins can enable per exam)' : 'Desktop only' }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-gray-400">Created</dt>
                        <dd class="mt-1 text-sm text-gray-800">
                            {{ $school->created_at?->format('d M Y, H:i') ?? '—' }}
                        </dd>
                    </div>
                </dl>
            </section>

            <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <h2 class="text-sm font-semibold text-gray-900">Institution admin</h2>
                @if($admin)
                    <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <p class="font-medium text-gray-900">{{ $admin->name }}</p>
                            <p class="text-sm text-gray-500">{{ $admin->email }}</p>
                        </div>
                        <a href="{{ route('superadmin.schools.edit-admin', $school->id) }}"
                           class="text-sm font-semibold text-blue-600 hover:text-blue-700">
                            Edit admin
                        </a>
                    </div>
                @else
                    <p class="mt-3 text-sm text-gray-500">No institution admin assigned yet.</p>
                    <a href="{{ route('superadmin.schools.create-admin', $school->id) }}"
                       class="mt-3 inline-flex text-sm font-semibold text-blue-600 hover:text-blue-700">
                        Create institution admin
                    </a>
                @endif
            </section>
        </div>

        <aside class="space-y-3">
            <a href="{{ route('superadmin.schools.payment-credentials', $school->id) }}"
               class="flex items-center gap-3 rounded-xl border border-gray-200 bg-white px-4 py-3 text-sm font-medium text-gray-800 shadow-sm hover:bg-gray-50">
                <i class="bi bi-credit-card text-emerald-600"></i>
                Payment gateways
            </a>
            <a href="{{ route('superadmin.roles-permissions.index', ['school_id' => $school->id]) }}"
               class="flex items-center gap-3 rounded-xl border border-gray-200 bg-white px-4 py-3 text-sm font-medium text-gray-800 shadow-sm hover:bg-gray-50">
                <i class="bi bi-shield-lock text-blue-600"></i>
                Roles & permissions
            </a>
            @if($status === 'draft')
                <a href="{{ route('superadmin.schools.create-admin', $school->id) }}"
                   class="flex items-center gap-3 rounded-xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm font-medium text-blue-800 hover:bg-blue-100">
                    <i class="bi bi-arrow-right-circle"></i>
                    Continue setup
                </a>
            @endif
        </aside>
    </div>
</div>
@endsection
