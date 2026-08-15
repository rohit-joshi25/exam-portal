@extends('layouts.admin')

@section('title', 'View Students')

@section('breadcrumb')
    Home &gt; User &gt; Students &gt; <strong>View Students</strong>
@endsection

@section('content')
<div class="mx-auto max-w-[1028px]" data-live-filter-root>
    @if(session('bulk_report'))
        @php $report = session('bulk_report'); @endphp
        <div class="mb-4 flex items-start gap-3 rounded-xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-800">
            <i class="bi bi-check-circle-fill mt-0.5 text-blue-600"></i>
            <div>
                <p class="mb-1 font-semibold">Bulk Upload Report</p>
                <ul class="space-y-0.5">
                    <li><span class="font-medium text-green-700">{{ $report['imported'] }}</span> students imported successfully.</li>
                    <li><span class="font-medium text-yellow-700">{{ $report['skipped'] }}</span> skipped (duplicate email).</li>
                    <li><span class="font-medium text-red-700">{{ $report['failed'] }}</span> rows failed due to missing data.</li>
                </ul>
            </div>
        </div>
    @endif

    {{-- Page header --}}
    <div class="mb-6 flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
        <h1 class="text-2xl font-bold text-[#1e3a5f]">Students List</h1>

        <div class="flex flex-wrap gap-3">
            <a href="#" class="admin-btn-outline">
                Sign Up Link
            </a>
            <a href="{{ route('admin.students.bulk_create') }}" class="admin-btn-outline">
                Bulk Upload
            </a>
            <a href="{{ route('admin.students.create') }}" class="admin-btn-primary">
                Add Student
            </a>
        </div>
    </div>

    {{-- Filters --}}
    <form method="GET" action="{{ route('admin.students.index') }}" autocomplete="off" class="live-filter-form mb-6 overflow-hidden rounded-2xl border border-[#ededed] bg-white">
        <div class="flex flex-col sm:flex-row sm:items-stretch">
            <div class="relative w-full sm:w-48 sm:border-r sm:border-[#ededed]">
                <select
                    name="grade"
                    data-live-filter-change
                    class="w-full appearance-none border-0 bg-gray-50 py-3.5 pl-4 pr-10 text-sm text-gray-700 focus:outline-none focus:ring-0"
                >
                    <option value="">All Classes</option>
                    @foreach($grades as $grade)
                        <option value="{{ $grade }}" {{ request('grade') == $grade ? 'selected' : '' }}>{{ $grade }}</option>
                    @endforeach
                </select>
                <i class="bi bi-chevron-down pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-sm text-gray-400"></i>
            </div>
            <div class="relative min-w-0 flex-1 border-t border-[#ededed] sm:border-t-0">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex w-11 items-center justify-center text-gray-400">
                    <i class="bi bi-search text-sm leading-none"></i>
                </span>
                <input type="text" tabindex="-1" autocomplete="username" class="sr-only" aria-hidden="true">
                <input
                    type="text"
                    name="search"
                    data-live-filter-input
                    value="{{ request('search') }}"
                    placeholder="Type a name, phone, or email"
                    autocomplete="off"
                    autocorrect="off"
                    autocapitalize="off"
                    spellcheck="false"
                    data-lpignore="true"
                    data-form-type="other"
                    class="w-full border-0 bg-transparent py-3.5 pl-11 pr-4 text-sm text-gray-800 placeholder:text-gray-400 focus:outline-none focus:ring-0"
                >
            </div>
        </div>
    </form>

    {{-- Students table --}}
    <div class="overflow-hidden rounded-2xl border border-[#ededed] bg-white" data-live-filter-results>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[720px] text-left text-sm text-gray-600">
                <thead class="border-b border-[#ededed] bg-[#f9fafb] text-xs font-semibold uppercase tracking-wide text-gray-700">
                    <tr>
                        <th class="px-5 py-3.5">Name</th>
                        <th class="px-5 py-3.5">Admission no.</th>
                        <th class="px-5 py-3.5">Grade</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#ededed]">
                    @forelse($students as $student)
                        <tr class="transition hover:bg-gray-50/80" data-live-row data-search="{{ strtolower(trim(($student->name ?? '').' '.($student->email ?? '').' '.($student->phone_number ?? '').' '.($student->admission_number ?? '').' '.($student->grade ?? ''))) }}">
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
                            <td class="px-5 py-4">
                                @if($student->status === 'active')
                                    <span class="inline-flex items-center rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">
                                        Active
                                    </span>
                                @elseif($student->status === 'inactive')
                                    <span class="inline-flex items-center rounded-full bg-red-100 px-3 py-1 text-xs font-semibold text-red-700">
                                        Inactive
                                    </span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-700">
                                        {{ ucfirst($student->status) }}
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-right">
                                <a
                                    href="{{ route('admin.students.edit', $student->id) }}"
                                    class="inline-flex items-center justify-center rounded-lg p-1.5 text-[#3386b7] transition hover:bg-blue-50"
                                    title="Edit student"
                                >
                                    <i class="bi bi-pencil-square text-base"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-12 text-center text-gray-500">
                                No students found.
                            </td>
                        </tr>
                    @endforelse
                    <tr data-live-empty hidden>
                        <td colspan="5" class="px-5 py-12 text-center text-gray-500">No matching students.</td>
                    </tr>
                </tbody>
            </table>
        </div>

        @if($students->hasPages())
            <div class="border-t border-[#ededed] px-5 py-4" data-live-pager>
                {{ $students->withQueryString()->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
