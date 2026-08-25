@extends('layouts.admin')

@section('title', 'Exam Slots')

@section('content')
@php
    $isOlympiad = $isOlympiad ?? $exam->isOlympiad();
    $eligibleCount = $eligibleCount ?? 0;
    $unassignedCount = $unassignedCount ?? 0;
    $unassignedStudents = $unassignedStudents ?? collect();
    $assignedStudents = $assignedStudents ?? collect();
    $accessMode = old('slot_access_mode', $exam->slot_access_mode ?? 'admin_only');
    $autoMode = old('slot_auto_assign_mode', $exam->slot_auto_assign_mode ?? 'off');
    $autoCapacity = old('slot_auto_capacity', $exam->slot_auto_capacity);
@endphp
<div class="space-y-6">
    @if(session('success'))
        <div class="rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ session('error') }}</div>
    @endif

    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-gray-900">Exam slots</h1>
            <p class="mt-1 text-sm text-gray-500">{{ $exam->title }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.exams.show', $exam->id) }}" class="rounded-lg border border-gray-200 bg-white px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                ← Back to exam
            </a>
            @if($isOlympiad)
                <a href="{{ route('admin.exams.registrations.index', $exam->id) }}" class="rounded-lg border border-gray-200 bg-white px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                    Registrants
                </a>
            @endif
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-3">
        <div class="rounded-2xl border border-blue-100 bg-gradient-to-br from-blue-50 to-white p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-blue-600">{{ $isOlympiad ? 'Paid students' : 'Eligible students' }}</p>
            <p class="mt-1 text-2xl font-semibold text-gray-900">{{ $eligibleCount }}</p>
        </div>
        <div class="rounded-2xl border border-amber-100 bg-gradient-to-br from-amber-50 to-white p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-amber-600">Unassigned</p>
            <p class="mt-1 text-2xl font-semibold text-gray-900">{{ $unassignedCount }}</p>
        </div>
        <div class="rounded-2xl border border-violet-100 bg-gradient-to-br from-violet-50 to-white p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-violet-600">Slots</p>
            <p class="mt-1 text-2xl font-semibold text-gray-900">{{ $slots->count() }}</p>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <div class="space-y-6">
            <div class="admin-form-card">
                <div class="admin-form-card-header">
                    <h1 class="admin-form-card-title">Slots — {{ $exam->title }}</h1>
                </div>
                <div class="divide-y divide-gray-100">
                    @forelse($slots as $slot)
                        @php
                            $startLocal = !empty($slot->start_at) ? \Illuminate\Support\Carbon::parse($slot->start_at)->format('Y-m-d\TH:i') : '';
                            $endLocal = !empty($slot->end_at) ? \Illuminate\Support\Carbon::parse($slot->end_at)->format('Y-m-d\TH:i') : '';
                        @endphp
                        <div class="px-6 py-4" x-data="{ editing: false }">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <p class="font-semibold text-gray-900">{{ $slot->name }}</p>
                                    <p class="text-sm text-gray-500">{{ $slot->paid_count ?? 0 }} students assigned</p>
                                    @if(!empty($slot->start_at))
                                        <p class="text-xs text-gray-400">
                                            {{ \Illuminate\Support\Carbon::parse($slot->start_at)->format('d M Y, h:i A') }}
                                            @if(!empty($slot->end_at))
                                                - {{ \Illuminate\Support\Carbon::parse($slot->end_at)->format('h:i A') }}
                                            @endif
                                        </p>
                                    @endif
                                    @if(!empty($slot->description))
                                        <p class="mt-1 text-xs text-gray-500">{{ $slot->description }}</p>
                                    @endif
                                </div>
                                <div class="flex items-center gap-3 shrink-0">
                                    <button type="button" class="text-sm font-semibold text-blue-700 hover:text-blue-900" @click="editing = !editing" x-text="editing ? 'Close' : 'Edit'"></button>
                                    <form method="POST" action="{{ route('admin.exams.slots.destroy', [$exam->id, $slot->id]) }}" data-confirm="Delete this slot?" data-confirm-danger data-confirm-ok="Delete">
                                        @csrf @method('DELETE')
                                        <button class="text-red-600 text-sm">Delete</button>
                                    </form>
                                </div>
                            </div>

                            <form x-show="editing" x-cloak x-collapse method="POST" action="{{ route('admin.exams.slots.update', [$exam->id, $slot->id]) }}" class="mt-4 space-y-3 rounded-xl border border-gray-200 bg-gray-50 p-4">
                                @csrf
                                @method('PUT')
                                <div>
                                    <label class="admin-form-label">Slot Name *</label>
                                    <input type="text" name="name" class="admin-form-input" value="{{ $slot->name }}" required>
                                </div>
                                <div>
                                    <label class="admin-form-label">Description</label>
                                    <textarea name="description" class="admin-form-input" rows="2">{{ $slot->description }}</textarea>
                                </div>
                                <div class="grid gap-3 sm:grid-cols-2">
                                    <div>
                                        <label class="admin-form-label">Start</label>
                                        <input type="datetime-local" name="start_at" class="admin-form-input" value="{{ $startLocal }}">
                                    </div>
                                    <div>
                                        <label class="admin-form-label">End</label>
                                        <input type="datetime-local" name="end_at" class="admin-form-input" value="{{ $endLocal }}">
                                    </div>
                                </div>
                                <div class="flex justify-end gap-2">
                                    <button type="button" class="admin-btn-secondary" @click="editing = false">Cancel</button>
                                    <button type="submit" class="admin-btn-primary">Save Slot</button>
                                </div>
                            </form>
                        </div>
                    @empty
                        <p class="px-6 py-8 text-center text-gray-500">No slots yet. Create slots only if this exam needs time batches; otherwise leave empty for the full schedule.</p>
                    @endforelse
                </div>
            </div>

            <div class="admin-form-card">
                <div class="admin-form-card-header">
                    <h2 class="admin-form-card-title">Slot access mode</h2>
                </div>
                <form method="POST" action="{{ route('admin.exams.slots.auto-assign-settings', $exam->id) }}" class="admin-form-section space-y-4">
                    @csrf
                    @method('PUT')
                    <p class="text-sm text-gray-500">
                        When this exam has no slots, students use the full exam schedule.
                        When slots exist, this mode controls whether slot windows gate start.
                    </p>
                    <div>
                        <label class="admin-form-label">Access mode *</label>
                        <select name="slot_access_mode" class="admin-form-input" required>
                            <option value="admin_only" @selected($accessMode === 'admin_only')>Admin-only — organize batches; start uses full schedule</option>
                            <option value="soft" @selected($accessMode === 'soft')>Soft — assigned students must be in their slot; unassigned use full schedule</option>
                            <option value="strict" @selected($accessMode === 'strict')>Strict — must be assigned and inside slot window to start</option>
                        </select>
                    </div>

                    @if($isOlympiad)
                        <div class="border-t border-gray-100 pt-4 space-y-4">
                            <h3 class="text-sm font-semibold text-gray-800">Auto-assign on registration</h3>
                            <p class="text-sm text-gray-500">
                                When a student pays / completes olympiad registration, place them into a slot automatically.
                            </p>
                            <div>
                                <label class="admin-form-label">Registration mode</label>
                                <select name="slot_auto_assign_mode" class="admin-form-input">
                                    <option value="off" @selected($autoMode === 'off')>Off — assign manually later</option>
                                    <option value="sequential" @selected($autoMode === 'sequential')>Sequential — fill Slot A, then B, then C…</option>
                                    <option value="random" @selected($autoMode === 'random')>Random — pick among slots with room</option>
                                </select>
                            </div>
                            <div>
                                <label class="admin-form-label">Max students per slot (optional)</label>
                                <input type="number" name="slot_auto_capacity" class="admin-form-input" min="1" max="500" value="{{ $autoCapacity }}" placeholder="e.g. 30">
                                <p class="mt-1 text-xs text-gray-500">Leave blank for no limit. When all slots are full, new students stay unassigned.</p>
                            </div>
                        </div>
                    @endif

                    <button class="admin-btn-primary">Save settings</button>
                </form>
            </div>

            @if(! $isOlympiad)
                <div class="admin-form-card">
                    <div class="admin-form-card-header">
                        <h2 class="admin-form-card-title">Assign class roster</h2>
                    </div>
                    <div class="admin-form-section space-y-4">
                        <form method="POST" action="{{ route('admin.exams.slots.assign-student', $exam->id) }}" class="space-y-3">
                            @csrf
                            <div>
                                <label class="admin-form-label">Unassigned student</label>
                                <select name="user_id" class="admin-form-input" required>
                                    <option value="">Select student…</option>
                                    @foreach($unassignedStudents as $student)
                                        <option value="{{ $student->id }}">
                                            {{ $student->name }}
                                            @if($student->admission_number) ({{ $student->admission_number }}) @endif
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="admin-form-label">Slot</label>
                                <select name="exam_slot_id" class="admin-form-input" required>
                                    <option value="">Select slot…</option>
                                    @foreach($slots as $slot)
                                        <option value="{{ $slot->id }}">{{ $slot->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <button class="admin-btn-primary" @disabled($slots->isEmpty() || $unassignedStudents->isEmpty())>Assign student</button>
                        </form>

                        @if($assignedStudents->isNotEmpty())
                            <div class="border-t border-gray-100 pt-4">
                                <p class="mb-2 text-sm font-semibold text-gray-800">Assigned (latest {{ $assignedStudents->count() }})</p>
                                <div class="divide-y divide-gray-100 max-h-64 overflow-y-auto">
                                    @foreach($assignedStudents as $row)
                                        <div class="flex items-center justify-between gap-3 py-2 text-sm">
                                            <div>
                                                <p class="font-medium text-gray-900">{{ $row->user?->name ?? 'Student #'.$row->user_id }}</p>
                                                <p class="text-xs text-gray-500">{{ $row->slot?->name ?? 'Slot' }}</p>
                                            </div>
                                            <form method="POST" action="{{ route('admin.exams.slots.unassign-student', $exam->id) }}">
                                                @csrf
                                                <input type="hidden" name="user_id" value="{{ $row->user_id }}">
                                                <button class="text-red-600 text-xs font-semibold">Remove</button>
                                            </form>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            @endif
        </div>

        <div class="space-y-6">
            <div class="admin-form-card">
                <div class="admin-form-card-header">
                    <h2 class="admin-form-card-title">Create Single Slot</h2>
                </div>
                <form method="POST" action="{{ route('admin.exams.slots.store', $exam->id) }}" class="admin-form-section space-y-4">
                    @csrf
                    <p class="text-sm text-gray-500">
                        @if($isOlympiad)
                            Create a slot with no students yet — new registrants can fill it via auto-assign.
                        @else
                            Create a time batch for the class roster. Leave slots empty if everyone should use the full schedule.
                        @endif
                    </p>
                    <div>
                        <label class="admin-form-label">Slot Name *</label>
                        <input type="text" name="name" class="admin-form-input" placeholder="Morning Slot / 10 AM Batch" required>
                    </div>
                    <div>
                        <label class="admin-form-label">Description</label>
                        <textarea name="description" class="admin-form-input" rows="2"></textarea>
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="admin-form-label">Start</label>
                            <input type="datetime-local" name="start_at" class="admin-form-input">
                        </div>
                        <div>
                            <label class="admin-form-label">End</label>
                            <input type="datetime-local" name="end_at" class="admin-form-input">
                        </div>
                    </div>
                    <button class="admin-btn-primary">Add Slot</button>
                </form>
            </div>

            <div class="admin-form-card">
                <div class="admin-form-card-header">
                    <h2 class="admin-form-card-title">Bulk create &amp; assign existing</h2>
                </div>
                <form method="POST" action="{{ route('admin.exams.slots.auto-assign', $exam->id) }}" class="admin-form-section space-y-4"
                    data-confirm="{{ $isOlympiad ? 'Create slots and assign unassigned paid students?' : 'Create slots and assign unassigned class students?' }}"
                    data-confirm-when="#slot-redistribute"
                    data-confirm-alt="This clears existing slot assignments and recreates slots. Continue?"
                    data-confirm-ok="Create & Assign">
                    @csrf
                    <p class="text-sm text-gray-500">
                        @if($isOlympiad)
                            For students already paid: create slots and place them now.
                        @else
                            For the class roster: create slots and place unassigned students now.
                        @endif
                        Capacity = number of slots × students per slot.
                    </p>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="admin-form-label">Number of slots *</label>
                            <input type="number" name="number_of_slots" class="admin-form-input" value="{{ old('number_of_slots', max(1, (int) ceil(($unassignedCount ?: $eligibleCount) / 30))) }}" min="1" max="50" required>
                        </div>
                        <div>
                            <label class="admin-form-label">Students per slot *</label>
                            <input type="number" name="students_per_slot" class="admin-form-input" value="{{ old('students_per_slot', 30) }}" min="1" max="500" required>
                        </div>
                    </div>
                    <div>
                        <label class="admin-form-label">Name prefix</label>
                        <input type="text" name="name_prefix" class="admin-form-input" value="{{ old('name_prefix', 'Slot') }}" placeholder="Slot">
                        <p class="mt-1 text-xs text-gray-500">Creates names like Slot A, Slot B, Slot C…</p>
                    </div>
                    <div>
                        <label class="admin-form-label">Description (optional)</label>
                        <textarea name="description" class="admin-form-input" rows="2">{{ old('description') }}</textarea>
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="admin-form-label">Start (optional, all slots)</label>
                            <input type="datetime-local" name="start_at" class="admin-form-input" value="{{ old('start_at') }}">
                        </div>
                        <div>
                            <label class="admin-form-label">End (optional, all slots)</label>
                            <input type="datetime-local" name="end_at" class="admin-form-input" value="{{ old('end_at') }}">
                        </div>
                    </div>
                    <label class="flex items-start gap-2 text-sm text-gray-700">
                        <input id="slot-redistribute" type="checkbox" name="redistribute" value="1" class="mt-1 rounded border-gray-300 text-blue-600 focus:ring-blue-500" @checked(old('redistribute'))>
                        <span>
                            @if($isOlympiad)
                                Redistribute all paid students (clears current assignments and deletes existing slots first)
                            @else
                                Redistribute all class students (clears current assignments and deletes existing slots first)
                            @endif
                        </span>
                    </label>
                    <button class="admin-btn-primary">Auto Create &amp; Assign</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
