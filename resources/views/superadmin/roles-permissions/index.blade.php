@extends('layouts.superadmin')

@section('title', 'Roles & Permissions')

@section('content')
@php
    $selectedSchool = $selectedSchool ?? null;
    $selectedInstitutionName = $selectedSchool?->name ?? 'Select an institution';
@endphp
<div class="max-w-7xl mx-auto">
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Roles & Permissions</h1>
            <p class="mt-1 text-sm text-gray-500">Control which sidebar sections each institution role can see.</p>
        </div>

        <form action="{{ route('superadmin.roles-permissions.index') }}" method="GET" class="flex items-center gap-2">
            <label for="school_id" class="sr-only">School</label>
            <select
                id="school_id"
                name="school_id"
                onchange="this.form.submit()"
                class="min-w-[240px] rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-800 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                {{ empty($schools) || $schools->isEmpty() ? 'disabled' : '' }}
            >
                @forelse($schools as $school)
                    <option value="{{ $school->id }}" {{ (int) $selectedSchoolId === (int) $school->id ? 'selected' : '' }}>
                        {{ $school->name }}
                    </option>
                @empty
                    <option value="">No institutions available</option>
                @endforelse
            </select>
        </form>
    </div>

    @if(session('success'))
        <div class="mb-5 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            {{ session('success') }}
        </div>
    @endif
    @if($errors->any())
        <div class="mb-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            {{ $errors->first() }}
        </div>
    @endif

    <form action="{{ route('superadmin.roles-permissions.update') }}" method="POST">
        @csrf
        @method('PUT')
        <input type="hidden" name="school_id" value="{{ $selectedSchoolId }}">

        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
            <div class="sticky top-0 z-10 flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 bg-white/95 px-5 py-3.5 backdrop-blur">
                <div>
                    <p class="text-xs font-medium uppercase tracking-wide text-gray-400">Institution</p>
                    <p class="text-sm font-semibold text-gray-900">{{ $selectedInstitutionName }}</p>
                </div>
                <button
                    type="submit"
                    class="inline-flex items-center rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2"
                >
                    Save changes
                </button>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="border-b border-gray-200 bg-gray-50 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                            <th class="px-5 py-3 font-semibold">Section</th>
                            @foreach($roles as $role => $roleSections)
                                <th class="px-4 py-3 text-center font-semibold">{{ ucwords(str_replace('_', ' ', $role)) }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($sections as $sectionKey => $sectionLabel)
                            <tr class="transition-colors hover:bg-gray-50/80">
                                <td class="px-5 py-3.5 font-medium text-gray-800">{{ $sectionLabel }}</td>
                                @foreach($roles as $role => $roleSections)
                                    <td class="px-4 py-3.5 text-center">
                                        <label class="inline-flex cursor-pointer items-center justify-center p-1">
                                            <input
                                                type="checkbox"
                                                name="permissions[{{ $role }}][{{ $sectionKey }}]"
                                                value="1"
                                                {{ !empty($permissions[$role][$sectionKey]) ? 'checked' : '' }}
                                                class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                                            >
                                        </label>
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </form>
</div>
@endsection
