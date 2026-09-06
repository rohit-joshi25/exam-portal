@extends('layouts.superadmin')

@section('title', 'Edit Sub Super Admin')

@section('content')
@php
    $defaults = [];
    foreach ($sections as $key => $label) {
        $defaults[$key] = (bool) data_get($subSuperAdmin->permissions, $key, $subSuperAdmin->canAccessSection($key));
    }
@endphp
<div class="max-w-7xl mx-auto">
    <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Edit Sub Super Admin</h1>
            <p class="mt-1 text-sm text-gray-500">Update {{ $subSuperAdmin->name }}’s account and panel access.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('superadmin.sub-superadmins.show', $subSuperAdmin) }}" class="inline-flex items-center rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">View</a>
            <a href="{{ route('superadmin.sub-superadmins.index') }}" class="inline-flex items-center rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">Back to list</a>
        </div>
    </div>

    @if($errors->any())
        <div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            <ul class="list-disc pl-5 space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('superadmin.sub-superadmins.update', $subSuperAdmin) }}" method="POST" class="grid gap-5 lg:grid-cols-3">
        @csrf
        @method('PUT')
        <div class="space-y-5 lg:col-span-2">
            <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <h2 class="text-sm font-semibold text-gray-900">Account details</h2>
                <div class="mt-4 grid gap-4 md:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-500">Full name</label>
                        <input type="text" name="name" value="{{ old('name', $subSuperAdmin->name) }}" required
                               class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-500">Email</label>
                        <input type="email" name="email" value="{{ old('email', $subSuperAdmin->email) }}" required
                               class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-500">New password</label>
                        <input type="password" name="password" minlength="8"
                               class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                        <p class="mt-1 text-xs text-gray-400">Leave blank to keep the current password.</p>
                    </div>
                    <div class="flex items-end pb-2">
                        <label class="inline-flex items-center gap-2 text-sm text-gray-800">
                            <input type="checkbox" name="is_active" value="1" {{ old('is_active', $subSuperAdmin->is_active) ? 'checked' : '' }} class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                            Account is active
                        </label>
                    </div>
                </div>
            </section>

            @include('superadmin.sub-superadmins.partials.permissions', [
                'sections' => $sections,
                'defaults' => $defaults,
            ])
        </div>

        <section class="h-fit rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <h2 class="text-sm font-semibold text-gray-900">Save</h2>
            <p class="mt-2 text-sm text-gray-500">Permission changes apply on their next page load.</p>
            <button type="submit" class="mt-5 w-full rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-800">Update Sub Super Admin</button>
            <a href="{{ route('superadmin.sub-superadmins.show', $subSuperAdmin) }}" class="mt-2 inline-flex w-full items-center justify-center rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50">Cancel</a>
        </section>
    </form>
</div>
@endsection
