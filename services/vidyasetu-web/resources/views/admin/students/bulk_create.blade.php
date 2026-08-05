@extends('layouts.admin')

@section('title', 'Bulk Upload')

@section('breadcrumb')
    Home &gt; Admissions &gt; <strong>Bulk Upload</strong>
@endsection

@section('content')
<div class="mx-auto max-w-[1028px]" x-data="{ fileName: '' }">
    @if(session('error'))
        <div class="mb-4 flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            <i class="bi bi-exclamation-circle-fill mt-0.5 text-red-600"></i>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    {{-- Page header --}}
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <h1 class="text-2xl font-bold text-[#1e3a5f]">Bulk Upload</h1>

        <form method="GET" action="{{ route('admin.students.index') }}" class="relative w-full sm:w-72">
            <span class="pointer-events-none absolute inset-y-0 left-0 flex w-10 items-center justify-center text-gray-400">
                <i class="bi bi-search text-sm leading-none"></i>
            </span>
            <input
                type="text"
                name="search"
                placeholder="Search"
                class="admin-form-input !rounded-xl !py-2.5 !pl-10 !pr-4"
            >
        </form>
    </div>

    {{-- Upload card --}}
    <form action="{{ route('admin.students.bulk_store') }}" method="POST" enctype="multipart/form-data" class="mb-6">
        @csrf

        <div class="overflow-hidden rounded-2xl border border-[#ededed] bg-white px-6 py-5">
            <p class="mb-3 text-sm font-semibold text-gray-800">
                Select CSV File <span class="text-red-600">*</span>
            </p>

            <label for="file" class="block cursor-pointer">
                <div
                    class="admin-form-input flex items-center"
                    :class="fileName ? 'text-gray-900' : 'text-gray-400'"
                >
                    <span x-text="fileName || 'Choose file to upload...'"></span>
                </div>
                <input
                    type="file"
                    id="file"
                    name="file"
                    accept=".csv,.txt"
                    required
                    class="sr-only"
                    @change="fileName = $event.target.files[0]?.name || ''"
                >
            </label>

            @error('file')
                <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
            @enderror

            <p class="mt-2 text-sm text-gray-500">Max file size : 2MB. Allowed formats: .csv</p>

            <div class="mt-5 flex justify-end">
                <button type="submit" class="admin-btn-primary">
                    Upload &amp; Import
                </button>
            </div>
        </div>
    </form>

    {{-- Instructions card --}}
    <div class="overflow-hidden rounded-2xl border border-[#ededed] bg-white px-6 py-5">
        <div class="mb-6 flex flex-wrap gap-3">
            <a
                href="{{ route('admin.students.bulk_sample') }}"
                class="inline-flex items-center gap-2 rounded-xl bg-green-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-green-700"
            >
                <i class="bi bi-download"></i>
                Download Sample CSV
            </a>
            <a
                href="{{ route('admin.students.bulk_sample') }}"
                class="inline-flex items-center gap-2 rounded-xl border border-green-600 bg-white px-4 py-2.5 text-sm font-semibold text-green-700 transition hover:bg-green-50"
            >
                <i class="bi bi-download"></i>
                Download Sample Excel
            </a>
        </div>

        <div class="rounded-xl border border-blue-100 bg-[#f0f7fb] px-5 py-4">
            <div class="mb-3 flex items-center gap-2">
                <i class="bi bi-info-circle-fill text-[#3386b7]"></i>
                <span class="text-sm font-semibold text-[#3386b7]">CSV Format Instructions</span>
            </div>
            <p class="mb-3 text-sm text-gray-700">
                Please upload a CSV file with the first row as headers. The columns should be in the following order:
            </p>
            <ol class="ml-5 list-decimal space-y-1 text-sm text-gray-800">
                <li><span class="font-semibold">Name</span> <span class="text-gray-500">(Required)</span></li>
                <li><span class="font-semibold">Email</span> <span class="text-gray-500">(Required, Unique)</span></li>
                <li><span class="font-semibold">Password</span> <span class="text-gray-500">(Required)</span></li>
                <li><span class="font-semibold">Phone Number</span> <span class="text-gray-500">(Required)</span></li>
                <li><span class="font-semibold">Address</span> <span class="text-gray-500">(Required)</span></li>
                <li><span class="font-semibold">Admission Number</span> <span class="text-gray-500">(Optional)</span></li>
                <li><span class="font-semibold">Grade</span> <span class="text-gray-500">(Optional)</span></li>
                <li><span class="font-semibold">Aadhar Number</span> <span class="text-gray-500">(Optional)</span></li>
            </ol>
        </div>
    </div>
</div>
@endsection
