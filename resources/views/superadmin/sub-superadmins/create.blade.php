@extends('layouts.superadmin')

@section('title', 'Add Sub Super Admin')

@section('content')
<div class="max-w-7xl mx-auto">
    <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Add Sub Super Admin</h1>
            <p class="mt-1 text-sm text-gray-500">Create a limited-access account and choose panel sections.</p>
        </div>
        <a href="{{ route('superadmin.sub-superadmins.index') }}" class="inline-flex items-center rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">Back to list</a>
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

    <form action="{{ route('superadmin.sub-superadmins.store') }}" method="POST" class="grid gap-5 lg:grid-cols-3">
        @csrf
        <div class="space-y-5 lg:col-span-2">
            <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <h2 class="text-sm font-semibold text-gray-900">Account details</h2>
                <div class="mt-4 grid gap-4 md:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-500">Full name</label>
                        <input type="text" name="name" value="{{ old('name') }}" required
                               class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-500">Email</label>
                        <input type="email" name="email" value="{{ old('email') }}" required
                               class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-500">Password</label>
                        <input type="password" name="password" required minlength="8"
                               class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                        <p class="mt-1 text-xs text-gray-400">Minimum 8 characters.</p>
                    </div>
                    <div class="flex items-end pb-2">
                        <label class="inline-flex items-center gap-2 text-sm text-gray-800">
                            <input type="checkbox" name="is_active" value="1" {{ old('is_active', true) ? 'checked' : '' }} class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                            Account is active
                        </label>
                    </div>
                </div>
            </section>

            @include('superadmin.sub-superadmins.partials.permissions', [
                'sections' => $sections,
                'defaults' => $defaultPermissions,
            ])
        </div>

        <section class="h-fit rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <h2 class="text-sm font-semibold text-gray-900">Create</h2>
            <p class="mt-2 text-sm text-gray-500">They sign in with the same Super Admin login flow and only see enabled sections.</p>
            <button type="submit" class="mt-5 w-full rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-800">Create Sub Super Admin</button>
            <a href="{{ route('superadmin.sub-superadmins.index') }}" class="mt-2 inline-flex w-full items-center justify-center rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50">Cancel</a>
        </section>
    </form>
</div>
@endsection
