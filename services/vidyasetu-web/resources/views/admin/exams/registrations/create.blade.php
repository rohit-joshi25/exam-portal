@extends('layouts.admin')

@section('title', 'Manual Registration')

@section('content')
@php
    $registeredCount = collect($classRoster)->filter(fn ($row) => in_array($row['status_tone'], ['registered', 'pending', 'failed'], true))->count();
    $availableCount = collect($classRoster)->where('can_register', true)->count();
@endphp

<div class="max-w-6xl mx-auto space-y-6">
    <div class="admin-form-card">
        <div class="admin-form-card-header">
            <div>
                <h1 class="admin-form-card-title">Manual Register — {{ $exam->title }}</h1>
                <p class="text-sm text-gray-500 mt-0.5">Class {{ $exam->class }} · {{ count($classRoster) }} students · {{ $registeredCount }} already in list · {{ $availableCount }} available to register</p>
            </div>
            <a href="{{ route('admin.exams.registrations.index', $exam->id) }}" class="admin-btn-secondary">Back to list</a>
        </div>

        @if(count($classRoster))
        <div class="admin-form-section" x-data="classRosterPicker()">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-base font-semibold text-gray-900">Class {{ $exam->class }} students</h2>
                    <p class="text-sm text-gray-500">Select students who are not registered yet. Payment will be marked as done automatically.</p>
                </div>
                <input
                    type="search"
                    x-model="search"
                    placeholder="Search name, phone, admission no…"
                    class="admin-form-input w-full sm:w-72"
                >
            </div>

            <form method="POST" action="{{ route('admin.exams.registrations.from-students', $exam->id) }}" class="space-y-4">
                @csrf
                <div class="overflow-x-auto rounded-xl border border-gray-200">
                    <table class="admin-list-table">
                        <thead>
                            <tr>
                                <th class="w-10">
                                    <input
                                        type="checkbox"
                                        class="rounded border-gray-300"
                                        :checked="allVisibleSelected"
                                        :indeterminate.prop="someVisibleSelected && !allVisibleSelected"
                                        @change="toggleAllVisible($event.target.checked)"
                                    >
                                </th>
                                <th>Student</th>
                                <th>Contact</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($classRoster as $row)
                                @php
                                    $student = $row['student'];
                                    $registration = $row['registration'];
                                    $badgeClass = match ($row['status_tone']) {
                                        'registered' => 'bg-emerald-100 text-emerald-700',
                                        'pending' => 'bg-amber-100 text-amber-700',
                                        'failed' => 'bg-rose-100 text-rose-700',
                                        'available' => 'bg-sky-100 text-sky-700',
                                        default => 'bg-gray-100 text-gray-600',
                                    };
                                @endphp
                                <tr
                                    x-show="matchesSearch(@js(strtolower($student->name . ' ' . ($student->phone_number ?? '') . ' ' . ($student->admission_number ?? '') . ' ' . ($student->email ?? ''))))"
                                    data-can-register="{{ $row['can_register'] ? '1' : '0' }}"
                                    data-student-id="{{ $student->id }}"
                                >
                                    <td>
                                        @if($row['can_register'])
                                            <input
                                                type="checkbox"
                                                name="user_ids[]"
                                                value="{{ $student->id }}"
                                                class="roster-checkbox rounded border-gray-300"
                                                x-model="selected"
                                            >
                                        @else
                                            <span class="inline-block h-4 w-4"></span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="font-medium text-gray-900">{{ $student->name }}</div>
                                        @if($student->admission_number)
                                            <div class="text-xs text-gray-500">Adm. {{ $student->admission_number }}</div>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="text-sm text-gray-700">{{ $student->phone_number ?: '—' }}</div>
                                        <div class="text-xs text-gray-500">{{ $student->email }}</div>
                                    </td>
                                    <td>
                                        <span class="admin-badge {{ $badgeClass }}">{{ $row['status_label'] }}</span>
                                        @if($registration?->registration_no)
                                            <div class="mt-1 text-xs text-gray-500">{{ $registration->registration_no }}</div>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                    <div class="text-sm text-gray-600">
                        <span x-text="selected.length"></span> student<span x-show="selected.length !== 1">s</span> selected
                    </div>
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-end">
                        @if($slots->count())
                        <div>
                            <label class="admin-form-label">Assign slot (optional)</label>
                            <select name="exam_slot_id" class="admin-form-input w-full sm:w-56">
                                <option value="">Assign later</option>
                                @foreach($slots as $slot)
                                    <option value="{{ $slot->id }}">{{ $slot->name }} ({{ $slot->paidRegistrationsCount() }} students)</option>
                                @endforeach
                            </select>
                        </div>
                        @endif
                        <button type="submit" class="admin-btn-primary" :disabled="selected.length === 0">
                            Register selected
                        </button>
                    </div>
                </div>
            </form>
        </div>
        @else
        <div class="admin-form-section">
            <div class="rounded-xl border border-dashed border-gray-200 bg-gray-50 p-6 text-center text-sm text-gray-600">
                No students found in class {{ $exam->class }}. Add students from the Students section or use the manual form below.
            </div>
        </div>
        @endif
    </div>

    <div class="admin-form-card" x-data="{ open: false }">
        <button type="button" @click="open = !open" class="admin-form-card-header w-full text-left">
            <div>
                <h2 class="admin-form-card-title text-base">Register someone not in the class list</h2>
                <p class="text-sm text-gray-500 mt-0.5">For external students or manual entry</p>
            </div>
            <i class="bi text-gray-400" :class="open ? 'bi-chevron-up' : 'bi-chevron-down'"></i>
        </button>
        <form
            method="POST"
            action="{{ route('admin.exams.registrations.store', $exam->id) }}"
            class="admin-form-section space-y-4 border-t border-gray-100"
            x-show="open"
            x-collapse
        >
            @csrf
            @include('admin.exams.registrations._form', ['registration' => null])
            <label class="flex items-center gap-2 text-sm text-gray-600">
                <input type="checkbox" checked disabled>
                Payment will be marked as done automatically
            </label>
            <button class="admin-btn-primary">Register student</button>
        </form>
    </div>
</div>

<script>
function classRosterPicker() {
    return {
        search: '',
        selected: [],
        matchesSearch(haystack) {
            const term = this.search.trim().toLowerCase();
            return term === '' || haystack.includes(term);
        },
        get visibleRows() {
            return Array.from(document.querySelectorAll('tbody tr[data-student-id]'))
                .filter((row) => row.offsetParent !== null);
        },
        get selectableVisibleIds() {
            return this.visibleRows
                .filter((row) => row.dataset.canRegister === '1')
                .map((row) => row.dataset.studentId);
        },
        get allVisibleSelected() {
            const ids = this.selectableVisibleIds;
            return ids.length > 0 && ids.every((id) => this.selected.includes(id));
        },
        get someVisibleSelected() {
            return this.selectableVisibleIds.some((id) => this.selected.includes(id));
        },
        toggleAllVisible(checked) {
            const ids = this.selectableVisibleIds;
            if (checked) {
                this.selected = [...new Set([...this.selected.map(String), ...ids])];
            } else {
                this.selected = this.selected.filter((id) => !ids.includes(String(id)));
            }
        },
    };
}
</script>
@endsection
