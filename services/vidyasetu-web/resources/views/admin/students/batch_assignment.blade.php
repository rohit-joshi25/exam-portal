@extends('layouts.admin')

@section('title', 'Batch Assignment')

@section('breadcrumb')
    Home &gt; Admissions &gt; <strong>Batch Assignment</strong>
@endsection

@section('content')
@php
    $pageStudentIds = $students->pluck('id')->values();
@endphp

<div class="mx-auto max-w-[1028px]" x-data="{
    allIds: {{ $pageStudentIds->toJson() }},
    selected: [],
    toggleAll(checked) {
        this.selected = checked ? this.allIds.map(String) : [];
    },
    isAllSelected() {
        return this.allIds.length > 0 && this.selected.length === this.allIds.length;
    }
}">
    @if(session('success'))
        <div class="mb-4 flex items-start gap-3 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
            <i class="bi bi-check-circle-fill mt-0.5 text-green-600"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if(session('error'))
        <div class="mb-4 flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            <i class="bi bi-exclamation-circle-fill mt-0.5 text-red-600"></i>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    {{-- Page header --}}
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <h1 class="text-2xl font-bold text-[#1e3a5f]">Batch Assignment</h1>

        <form method="GET" class="relative w-full sm:w-72">
            <span class="pointer-events-none absolute inset-y-0 left-0 flex w-10 items-center justify-center text-gray-400">
                <i class="bi bi-search text-sm leading-none"></i>
            </span>
            <input
                type="text"
                name="search"
                value="{{ request('search') }}"
                placeholder="Search"
                class="admin-form-input !rounded-xl !py-2.5 !pl-10 !pr-4"
            >
        </form>
    </div>

    <form action="{{ route('admin.students.batch.update') }}" method="POST">
        @csrf

        {{-- Assignment card --}}
        <div class="mb-6 overflow-hidden rounded-2xl border border-[#ededed] bg-white">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#ededed] px-6 py-4">
                <span class="text-sm font-semibold text-gray-800">Assign Selected To:</span>
                <span class="text-sm font-medium text-green-600">
                    <span x-text="selected.length">0</span> Students Selected
                </span>
            </div>

            <div class="px-6 py-5">
                <input
                    type="text"
                    name="grade"
                    placeholder="Enter Grade / Batch (eg. Class 10-A)"
                    required
                    class="admin-form-input mb-5"
                >

                <div class="flex justify-end">
                    <button
                        type="submit"
                        :disabled="selected.length === 0"
                        class="admin-btn-primary disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        Update Batch
                    </button>
                </div>
            </div>
        </div>

        {{-- Students table --}}
        <div class="overflow-hidden rounded-2xl border border-[#ededed] bg-white">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[720px] text-left text-sm text-gray-600">
                    <thead class="border-b border-[#ededed] bg-[#f9fafb] text-xs font-semibold uppercase tracking-wide text-gray-700">
                        <tr>
                            <th class="w-12 px-5 py-3.5">
                                <input
                                    type="checkbox"
                                    class="h-4 w-4 rounded border-gray-300 text-[#3386b7] focus:ring-[#3386b7]"
                                    :checked="isAllSelected()"
                                    @change="toggleAll($el.checked)"
                                >
                            </th>
                            <th class="px-5 py-3.5">Student Name</th>
                            <th class="px-5 py-3.5">Admission No.</th>
                            <th class="px-5 py-3.5">Current Grade/Batch</th>
                            <th class="px-5 py-3.5">Email Address</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#ededed]">
                        @forelse($students as $student)
                            <tr class="transition hover:bg-gray-50/80">
                                <td class="px-5 py-4">
                                    <input
                                        type="checkbox"
                                        name="student_ids[]"
                                        value="{{ $student->id }}"
                                        x-model="selected"
                                        class="h-4 w-4 rounded border-gray-300 text-[#3386b7] focus:ring-[#3386b7]"
                                    >
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-3">
                                        @if($student->photo)
                                            <img
                                                src="{{ public_storage_url($student->photo) }}"
                                                alt="{{ $student->name }}"
                                                class="h-10 w-10 rounded-full object-cover"
                                            >
                                        @else
                                            <div class="flex h-10 w-10 items-center justify-center rounded-full bg-[#3386b7] text-sm font-bold text-white">
                                                {{ strtoupper(substr($student->name, 0, 1)) }}
                                            </div>
                                        @endif
                                        <span class="font-medium text-gray-900">{{ $student->name }}</span>
                                    </div>
                                </td>
                                <td class="px-5 py-4 text-gray-700">{{ $student->admission_number ?? '-' }}</td>
                                <td class="px-5 py-4 text-gray-700">{{ $student->grade ?? '-' }}</td>
                                <td class="px-5 py-4 text-gray-700">{{ $student->email }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-12 text-center text-gray-500">
                                    No students found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($students->hasPages())
                <div class="border-t border-[#ededed] px-5 py-4">
                    {{ $students->withQueryString()->links() }}
                </div>
            @endif
        </div>
    </form>
</div>
@endsection
