@extends('layouts.admin')

@section('title', 'View Students')

@section('breadcrumb')
    Home &gt; User &gt; Students &gt; <strong>View Students</strong>
@endsection

@section('content')
@php
    $school = auth('admin')->user()?->school;
    $studentPortalUrl = route('student.login');
@endphp
<div class="mx-auto max-w-[1028px]" data-live-filter-root
    x-data="{
        signupOpen: false,
        copied: false,
        async copyLink() {
            const ok = await copyText(@js($studentPortalUrl), { successMessage: 'Student login link copied' });
            if (ok) {
                this.copied = true;
                setTimeout(() => this.copied = false, 2000);
            }
        }
    }">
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
            <a href="{{ route('admin.olympiad-registrants.index') }}" class="admin-btn-outline">
                Olympiad registrants
            </a>
            <button type="button" class="admin-btn-outline" @click="signupOpen = true">
                Sign Up Link
            </button>
            <a href="{{ route('admin.students.bulk_create') }}" class="admin-btn-outline">
                Bulk Upload
            </a>
            <a href="{{ route('admin.students.create') }}" class="admin-btn-primary">
                Add Student
            </a>
        </div>
    </div>

    {{-- Student portal share link --}}
    <div x-show="signupOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
        <div class="absolute inset-0 bg-slate-900/50" @click="signupOpen = false"></div>
        <div class="relative w-full max-w-lg overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-xl">
            <div class="border-b border-gray-100 px-5 py-4">
                <h2 class="text-lg font-semibold text-gray-900">Student portal link</h2>
                <p class="mt-1 text-sm text-gray-500">
                    Share this with students after you add them (Add Student / Bulk Upload). They sign in here with the email and password you set.
                </p>
            </div>
            <div class="space-y-4 px-5 py-5">
                @if($school)
                    <div class="rounded-xl border border-gray-100 bg-gray-50 px-4 py-3 text-sm text-gray-700">
                        <span class="font-semibold text-gray-900">{{ $school->name }}</span>
                        @if($school->code)
                            <span class="text-gray-500"> · Code {{ $school->code }}</span>
                        @endif
                    </div>
                @endif
                <div>
                    <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-gray-500">Portal URL</label>
                    <input x-ref="signupUrl" type="text" readonly value="{{ $studentPortalUrl }}"
                        class="w-full rounded-xl border border-gray-200 bg-white px-3 py-2.5 text-sm text-blue-700">
                </div>
                <p class="text-xs text-gray-500">
                    There is no public self-registration for institution students — create accounts first, then send this login link.
                </p>
            </div>
            <div class="flex flex-wrap items-center justify-end gap-2 border-t border-gray-100 bg-gray-50 px-5 py-4">
                <button type="button" class="rounded-lg border border-gray-200 bg-white px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50" @click="signupOpen = false">Close</button>
                <a href="{{ $studentPortalUrl }}" target="_blank" rel="noopener"
                    class="rounded-lg border border-blue-200 bg-white px-4 py-2 text-sm font-semibold text-blue-700 hover:bg-blue-50">Open</a>
                <button type="button" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700"
                    @click="copyLink()" x-text="copied ? 'Copied' : 'Copy link'"></button>
            </div>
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

    {{-- Students list --}}
    <div class="overflow-hidden rounded-2xl border border-[#ededed] bg-white" data-live-filter-results>
        {{-- Phone cards --}}
        <div class="space-y-3 p-3 md:hidden">
            @forelse($students as $student)
                @php
                    $searchBlob = strtolower(trim(($student->name ?? '').' '.($student->email ?? '').' '.($student->phone_number ?? '').' '.($student->admission_number ?? '').' '.($student->grade ?? '')));
                @endphp
                <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4" data-live-row data-search="{{ $searchBlob }}">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex min-w-0 items-center gap-3">
                            @if($student->photo)
                                <img src="{{ public_storage_url($student->photo) }}" alt="{{ $student->name }}" class="h-11 w-11 shrink-0 rounded-full object-cover">
                            @else
                                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-[#3386b7] text-sm font-bold text-white">
                                    {{ strtoupper(substr($student->name, 0, 1)) }}
                                </div>
                            @endif
                            <div class="min-w-0">
                                <div class="truncate font-semibold text-gray-900">{{ $student->name }}</div>
                                <div class="mt-0.5 text-xs text-gray-500">{{ $student->grade ?? '—' }} · {{ $student->admission_number ?? '—' }}</div>
                            </div>
                        </div>
                        @if($student->status === 'active')
                            <span class="inline-flex shrink-0 items-center rounded-full bg-green-100 px-2.5 py-1 text-xs font-semibold text-green-700">Active</span>
                        @elseif($student->status === 'inactive')
                            <span class="inline-flex shrink-0 items-center rounded-full bg-red-100 px-2.5 py-1 text-xs font-semibold text-red-700">Inactive</span>
                        @else
                            <span class="inline-flex shrink-0 items-center rounded-full bg-gray-100 px-2.5 py-1 text-xs font-semibold text-gray-700">{{ ucfirst($student->status) }}</span>
                        @endif
                    </div>
                    <div class="mt-3 flex items-center justify-between gap-2">
                        <span class="truncate text-xs text-gray-500">{{ $student->email ?? $student->phone_number ?? '' }}</span>
                        <div class="flex shrink-0 items-center gap-1.5">
                            <a href="{{ route('admin.students.edit', $student->id) }}"
                                class="inline-flex items-center gap-1.5 rounded-lg bg-white px-3 py-1.5 text-xs font-semibold text-[#3386b7] ring-1 ring-[#ededed] hover:bg-blue-50">
                                <i class="bi bi-pencil-square"></i> Edit
                            </a>
                            @php $studentBlocked = in_array((string) $student->status, ['inactive', 'blocked'], true); @endphp
                            @if($studentBlocked)
                                <form action="{{ route('admin.students.toggle-status', $student->id) }}" method="POST" class="inline"
                                      onsubmit="return confirm('Unblock this student? They will be able to sign in again.');">
                                    @csrf
                                    <input type="hidden" name="action" value="unblock">
                                    <button type="submit" class="inline-flex items-center rounded-lg bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700 hover:bg-emerald-100">
                                        Unblock
                                    </button>
                                </form>
                            @else
                                <form action="{{ route('admin.students.toggle-status', $student->id) }}" method="POST" class="inline"
                                      onsubmit="return confirm('Block this student? They will not be able to sign in.');">
                                    @csrf
                                    <input type="hidden" name="action" value="block">
                                    <button type="submit" class="inline-flex items-center rounded-lg bg-red-50 px-3 py-1.5 text-xs font-semibold text-red-700 hover:bg-red-100">
                                        Block
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <div class="rounded-2xl border border-dashed border-slate-300 px-4 py-10 text-center text-gray-500">
                    No students found.
                </div>
            @endforelse
            <div data-live-empty hidden class="rounded-2xl border border-dashed border-slate-300 px-4 py-10 text-center text-gray-500">
                No matching students.
            </div>
        </div>

        {{-- Desktop table --}}
        <div class="hidden overflow-x-auto md:block">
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
                                <div class="inline-flex items-center justify-end gap-1">
                                    <a
                                        href="{{ route('admin.students.edit', $student->id) }}"
                                        class="inline-flex items-center justify-center rounded-lg p-1.5 text-[#3386b7] transition hover:bg-blue-50"
                                        title="Edit student"
                                    >
                                        <i class="bi bi-pencil-square text-base"></i>
                                    </a>
                                    @php $studentBlocked = in_array((string) $student->status, ['inactive', 'blocked'], true); @endphp
                                    @if($studentBlocked)
                                        <form action="{{ route('admin.students.toggle-status', $student->id) }}" method="POST" class="inline"
                                              onsubmit="return confirm('Unblock this student? They will be able to sign in again.');">
                                            @csrf
                                            <input type="hidden" name="action" value="unblock">
                                            <button type="submit" title="Unblock student"
                                                    class="inline-flex items-center justify-center rounded-lg p-1.5 text-emerald-700 transition hover:bg-emerald-50">
                                                <i class="bi bi-unlock text-base"></i>
                                            </button>
                                        </form>
                                    @else
                                        <form action="{{ route('admin.students.toggle-status', $student->id) }}" method="POST" class="inline"
                                              onsubmit="return confirm('Block this student? They will not be able to sign in.');">
                                            @csrf
                                            <input type="hidden" name="action" value="block">
                                            <button type="submit" title="Block student"
                                                    class="inline-flex items-center justify-center rounded-lg p-1.5 text-red-700 transition hover:bg-red-50">
                                                <i class="bi bi-slash-circle text-base"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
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
            <div class="border-t border-[#ededed] px-3 py-4 sm:px-5" data-live-pager>
                {{ $students->withQueryString()->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
