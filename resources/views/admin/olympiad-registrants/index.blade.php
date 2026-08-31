@extends('layouts.admin')

@section('title', 'Olympiad registrants')

@section('content')
@php
    $selectedExamIds = collect(old('exam_ids', request('exam_ids', [])))->map(fn ($id) => (int) $id)->all();
    if (request()->filled('exam_id') && $selectedExamIds === []) {
        $selectedExamIds = [(int) request('exam_id')];
    }
@endphp
<div class="mx-auto max-w-7xl space-y-6">
    <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Olympiad registrants</h1>
            <p class="mt-1 text-sm text-gray-500">
                All registrations for olympiads run by {{ $schoolName ?? 'your institution' }} only — including students from other institutions.
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.olympiad-registrants.export', request()->query()) }}"
                class="rounded-lg border border-gray-200 bg-white px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                Export Excel
            </a>
            <a href="{{ route('admin.students.index') }}"
                class="rounded-lg border border-gray-200 bg-white px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                Institution students
            </a>
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-2xl border border-blue-100 bg-gradient-to-br from-blue-50 to-white p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-blue-600">Olympiads</p>
            <p class="mt-1 text-3xl font-semibold text-gray-900">{{ $stats['olympiads'] }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-gradient-to-br from-slate-50 to-white p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-600">Registrations</p>
            <p class="mt-1 text-3xl font-semibold text-gray-900">{{ $stats['total'] }}</p>
            <p class="mt-1 text-xs text-gray-500">Matching current filters</p>
        </div>
        <div class="rounded-2xl border border-emerald-100 bg-gradient-to-br from-emerald-50 to-white p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-emerald-600">Paid / filled</p>
            <p class="mt-1 text-3xl font-semibold text-gray-900">{{ $stats['paid'] }}</p>
        </div>
        <div class="rounded-2xl border border-amber-100 bg-gradient-to-br from-amber-50 to-white p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-amber-600">Pending payment</p>
            <p class="mt-1 text-3xl font-semibold text-gray-900">{{ $stats['pending'] }}</p>
        </div>
    </div>

    <div class="flex flex-wrap gap-2">
        <a href="{{ route('admin.olympiad-registrants.index', array_merge(request()->except(['view', 'page']), ['view' => 'registrations'])) }}"
            class="rounded-lg px-4 py-2 text-sm font-semibold border {{ $view === 'registrations' ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white text-gray-700 border-gray-200 hover:bg-gray-50' }}">
            By registration
        </a>
        <a href="{{ route('admin.olympiad-registrants.index', array_merge(request()->except(['view', 'page']), ['view' => 'people'])) }}"
            class="rounded-lg px-4 py-2 text-sm font-semibold border {{ $view === 'people' ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white text-gray-700 border-gray-200 hover:bg-gray-50' }}">
            Unique people
            @if(isset($stats['unique_people']))
                <span class="ml-1 opacity-80">({{ $stats['unique_people'] }})</span>
            @endif
        </a>
    </div>

    <form method="GET" class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
        <input type="hidden" name="view" value="{{ $view }}">
        <div class="grid gap-4 border-b border-gray-100 px-5 py-4 md:grid-cols-2 xl:grid-cols-4">
            <div>
                <label class="text-xs font-semibold uppercase tracking-wide text-gray-500">Search</label>
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Name, phone, email, reg no…"
                    class="mt-1 w-full rounded-xl border border-gray-200 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="text-xs font-semibold uppercase tracking-wide text-gray-500">Payment</label>
                <select name="payment_status" class="mt-1 w-full rounded-xl border border-gray-200 px-3 py-2 text-sm">
                    <option value="">All</option>
                    @foreach(['filled' => 'Filled (paid)', 'paid' => 'Paid', 'admin_paid' => 'Admin paid', 'pending' => 'Pending', 'failed' => 'Failed', 'refunded' => 'Refunded'] as $val => $label)
                        <option value="{{ $val }}" @selected(request('payment_status') === $val)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="text-xs font-semibold uppercase tracking-wide text-gray-500">Institution (as entered)</label>
                <select name="institution_name" class="mt-1 w-full rounded-xl border border-gray-200 px-3 py-2 text-sm">
                    <option value="">All institutions</option>
                    @foreach($schoolNames as $name)
                        <option value="{{ $name }}" @selected(request('institution_name') === $name)>{{ $name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="text-xs font-semibold uppercase tracking-wide text-gray-500">Origin</label>
                <select name="origin" class="mt-1 w-full rounded-xl border border-gray-200 px-3 py-2 text-sm">
                    <option value="">All</option>
                    <option value="our_institution" @selected(request('origin') === 'our_institution')>Our institution students</option>
                    <option value="external" @selected(request('origin') === 'external')>Other / external</option>
                </select>
            </div>
        </div>
        <div class="border-b border-gray-100 px-5 py-4">
            <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Olympiads</p>
            @if($olympiads->isEmpty())
                <p class="mt-2 text-sm text-amber-700">No olympiad exams yet. Create an olympiad exam to collect registrations.</p>
            @else
                <div class="mt-2 flex flex-wrap gap-3">
                    @foreach($olympiads as $exam)
                        <label class="inline-flex items-center gap-2 rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-sm text-gray-800">
                            <input type="checkbox" name="exam_ids[]" value="{{ $exam->id }}" class="rounded border-gray-300 text-indigo-600"
                                @checked(in_array((int) $exam->id, $selectedExamIds, true))>
                            <span>{{ $exam->title }}</span>
                            <span class="text-xs text-gray-400">#{{ $exam->id }}</span>
                        </label>
                    @endforeach
                </div>
                <p class="mt-2 text-xs text-gray-500">Leave all unchecked to include every olympiad for your institution.</p>
            @endif
        </div>
        <div class="flex flex-wrap gap-2 bg-gray-50 px-5 py-3">
            <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Apply filters</button>
            <a href="{{ route('admin.olympiad-registrants.index', ['view' => $view]) }}" class="rounded-lg border border-gray-200 bg-white px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">Reset</a>
        </div>
    </form>

    <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
        @if($view === 'people')
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm text-left">
                    <thead class="border-b bg-gray-50 text-gray-600">
                        <tr>
                            <th class="px-5 py-3">Person</th>
                            <th class="px-5 py-3">Institution</th>
                            <th class="px-5 py-3">Olympiads</th>
                            <th class="px-5 py-3">Regs / paid</th>
                            <th class="px-5 py-3">Origin</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($people as $person)
                            <tr class="hover:bg-gray-50">
                                <td class="px-5 py-3">
                                    <div class="font-medium text-gray-900">{{ $person['name'] ?: '—' }}</div>
                                    <div class="text-xs text-gray-500">{{ $person['phone'] }} @if($person['email']) · {{ $person['email'] }} @endif</div>
                                    @if($person['grade'])
                                        <div class="text-xs text-gray-400">Grade {{ $person['grade'] }}</div>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-gray-700">{{ $person['institution_name'] ?: '—' }}</td>
                                <td class="px-5 py-3">
                                    <ul class="space-y-0.5">
                                        @foreach($person['olympiads'] as $title)
                                            <li class="text-xs text-gray-700">{{ $title }}</li>
                                        @endforeach
                                    </ul>
                                    <div class="mt-1 text-xs text-indigo-600 font-semibold">{{ count($person['olympiads']) }} olympiad{{ count($person['olympiads']) === 1 ? '' : 's' }}</div>
                                </td>
                                <td class="px-5 py-3 text-gray-800">
                                    {{ $person['registration_count'] }} / {{ $person['paid_count'] }} paid
                                </td>
                                <td class="px-5 py-3">
                                    @if($person['is_our_institution'])
                                        <span class="rounded-full bg-sky-50 px-2.5 py-0.5 text-xs font-semibold text-sky-700">Our institution</span>
                                    @else
                                        <span class="rounded-full bg-violet-50 px-2.5 py-0.5 text-xs font-semibold text-violet-700">External</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-10 text-center text-gray-500">No people match these filters.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($people && $people->hasPages())
                <div class="border-t border-gray-100 px-5 py-4">{{ $people->links() }}</div>
            @endif
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm text-left">
                    <thead class="border-b bg-gray-50 text-gray-600">
                        <tr>
                            <th class="px-5 py-3">Olympiad</th>
                            <th class="px-5 py-3">Reg. no</th>
                            <th class="px-5 py-3">Student</th>
                            <th class="px-5 py-3">Institution</th>
                            <th class="px-5 py-3">Payment</th>
                            <th class="px-5 py-3">Slot</th>
                            <th class="px-5 py-3 text-right">Open</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($registrations as $registration)
                            @php
                                $paid = in_array($registration->payment_status, ['paid', 'admin_paid'], true);
                            @endphp
                            <tr class="hover:bg-gray-50">
                                <td class="px-5 py-3">
                                    <div class="font-medium text-gray-900">{{ $registration->exam?->title ?? '—' }}</div>
                                    <div class="text-xs text-gray-400">Exam #{{ $registration->exam_id }}</div>
                                </td>
                                <td class="px-5 py-3 font-mono text-xs text-gray-700">{{ $registration->registration_no ?: '—' }}</td>
                                <td class="px-5 py-3">
                                    <div class="font-medium text-gray-900">{{ $registration->name }}</div>
                                    <div class="text-xs text-gray-500">{{ $registration->phone }} @if($registration->email) · {{ $registration->email }} @endif</div>
                                    @if($registration->grade)
                                        <div class="text-xs text-gray-400">Grade {{ $registration->grade }}</div>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-gray-700">{{ $registration->school_name ?: '—' }}</td>
                                <td class="px-5 py-3">
                                    <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $paid ? 'bg-emerald-50 text-emerald-700' : ($registration->payment_status === 'pending' ? 'bg-amber-50 text-amber-800' : 'bg-gray-100 text-gray-700') }}">
                                        {{ str_replace('_', ' ', $registration->payment_status) }}
                                    </span>
                                </td>
                                <td class="px-5 py-3 text-gray-600">{{ $registration->slot?->name ?: '—' }}</td>
                                <td class="px-5 py-3 text-right">
                                    <a href="{{ route('admin.exams.registrations.index', $registration->exam_id) }}"
                                        class="text-sm font-semibold text-indigo-600 hover:text-indigo-800">Exam list</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-5 py-10 text-center text-gray-500">No registrations match these filters.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($registrations && $registrations->hasPages())
                <div class="border-t border-gray-100 px-5 py-4">{{ $registrations->links() }}</div>
            @endif
        @endif
    </div>
</div>
@endsection
