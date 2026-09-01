@extends('layouts.admin')

@section('title', 'Monitor Blocks')

@section('content')
<div class="max-w-7xl mx-auto space-y-6">
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-blue-600">Live Monitoring Setup</p>
            <h1 class="text-3xl font-semibold text-gray-900">Monitoring Block Assignment</h1>
            <p class="text-sm text-gray-500 mt-1">{{ $exam->title }} | Class {{ $exam->class }} | {{ $exam->subject }}</p>
        </div>
        <div class="flex gap-3">
            <a href="{{ route('admin.exams.show', $exam->id) }}" class="px-4 py-2 rounded-lg border border-gray-300 text-sm font-medium text-gray-700 hover:bg-gray-100 transition shadow-sm">Exam Details</a>
            <a href="{{ route('admin.exams.index') }}" class="px-4 py-2 rounded-lg bg-gray-100 text-gray-700 text-sm font-medium hover:bg-gray-200">Back</a>
        </div>
    </div>

    @if(session('success'))
        <div class="flex items-start gap-3 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
            <i class="bi bi-check-circle-fill mt-0.5 text-green-600"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @php
        $blockCount = $exam->monitorBlocks->count();
        $blocksConfigured = $blockCount > 0;
        $rosterCount = $rosterStudents->count();
        $unassignedCount = $rosterStudents->filter(fn ($student) => !$exam->monitorBlocks->first(fn ($block) => $block->students->contains('id', $student->id)))->count();
        $assignedCount = max(0, $rosterCount - $unassignedCount);
    @endphp

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-2xl border border-blue-100 bg-gradient-to-br from-blue-50 to-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-blue-600">Total Students</p>
            <p class="mt-2 text-3xl font-semibold text-gray-900">{{ $rosterCount }}</p>
            <p class="mt-1 text-sm text-gray-500">{{ $exam->isOlympiad() ? 'Paid olympiad registrants available for assignment.' : 'Class roster available for assignment.' }}</p>
        </div>
        <div class="rounded-2xl border border-emerald-100 bg-gradient-to-br from-emerald-50 to-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-emerald-600">Started</p>
            <p class="mt-2 text-3xl font-semibold text-gray-900">{{ $attemptsByUser->count() }}</p>
            <p class="mt-1 text-sm text-gray-500">Students who have already opened the exam.</p>
        </div>
        <div class="rounded-2xl border border-amber-100 bg-gradient-to-br from-amber-50 to-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-amber-600">Blocks</p>
            <p class="mt-2 text-3xl font-semibold text-gray-900">{{ $blockCount }}</p>
            <p class="mt-1 text-sm text-gray-500">Manual or auto-created monitoring groups.</p>
        </div>
        @if($unassignedCount === 0 && $rosterCount > 0)
        <div class="rounded-2xl border border-emerald-100 bg-gradient-to-br from-emerald-50 to-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-emerald-600">Assigned</p>
            <p class="mt-2 text-3xl font-semibold text-gray-900">{{ $assignedCount }}</p>
            <p class="mt-1 text-sm text-gray-500">All students are in a monitoring block.</p>
        </div>
        @else
        <div class="rounded-2xl border border-violet-100 bg-gradient-to-br from-violet-50 to-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-violet-600">Unassigned</p>
            <p class="mt-2 text-3xl font-semibold text-gray-900">{{ $unassignedCount }}</p>
            <p class="mt-1 text-sm text-gray-500">Students not yet mapped to any block.</p>
        </div>
        @endif
    </div>

    @php
        $poolStaff = $assignableMonitors->whereIn('role', ['staff', 'invigilator', 'sub_admin', 'school_admin'])->values();
        $selectedPool = collect(old('monitor_pool_admin_ids', $poolIds ?? []))->map(fn ($id) => (int) $id)->all();
        $selectedPeople = $poolStaff->filter(fn ($m) => in_array((int) $m->id, $selectedPool, true))->values();
        $poolOpenByDefault = $selectedPeople->isEmpty() || $errors->has('monitor_pool_admin_ids') || $errors->has('monitor_pool_admin_ids.*');
        $assigneeChoices = ($poolIds ?? []) === [] ? $assignableMonitors : $poolMonitors;
    @endphp

    <form method="POST" action="{{ route('admin.exams.monitor-blocks.pool', $exam->id) }}" class="overflow-hidden rounded-2xl border border-violet-200 bg-white shadow-sm"
        x-data="{
            poolOpen: {{ $poolOpenByDefault ? 'true' : 'false' }},
            dirty: {{ $poolOpenByDefault ? 'true' : 'false' }},
            markDirty() { this.dirty = true },
            get showSave() { return this.poolOpen || this.dirty }
        }">
        @csrf
        @method('PUT')
        <div class="space-y-4 px-5 py-5">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-violet-600">Step 1</p>
                    <h2 class="text-lg font-semibold text-gray-900">Monitoring staff pool</h2>
                    <p class="mt-1 text-sm text-gray-500">
                        Pick which staff will monitor this exam. Auto-assign and block assignees use only this list (same idea as the Support ticket pool).
                    </p>
                </div>
                @if($poolStaff->isNotEmpty())
                    <button type="button" class="rounded-lg border border-gray-200 px-3 py-1.5 text-sm font-semibold text-gray-700 hover:bg-gray-50"
                        @click="poolOpen = !poolOpen; if (poolOpen) markDirty()"
                        x-text="poolOpen ? 'Close list' : 'Edit pool'">
                    </button>
                @endif
            </div>

            @if($poolStaff->isEmpty())
                <p class="text-sm text-amber-700">No active staff, invigilators, or sub-admins found. Add staff first.</p>
            @else
                <div x-show="!poolOpen" x-cloak class="rounded-xl border border-gray-200 bg-gray-50 px-4 py-3">
                    @if($selectedPeople->isEmpty())
                        <p class="text-sm text-gray-600">No staff selected yet. Click <span class="font-semibold">Edit pool</span> to choose who will monitor.</p>
                    @else
                        <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">{{ $selectedPeople->count() }} selected</p>
                        <ul class="mt-2 space-y-1">
                            @foreach($selectedPeople as $person)
                                <li class="text-sm text-gray-800">
                                    {{ $person->name }}
                                    <span class="text-xs text-gray-500">· {{ str_replace('_', ' ', $person->role) }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>

                <div x-show="poolOpen" x-cloak x-collapse>
                    <p class="mb-2 text-sm text-gray-500">Select staff from your institution. Only selected people can be assigned as monitors for this exam.</p>
                    <div class="max-h-72 divide-y divide-gray-100 overflow-y-auto rounded-xl border border-gray-200">
                        @foreach($poolStaff as $person)
                            @php $id = (int) $person->id; @endphp
                            <label class="flex cursor-pointer items-center gap-3 px-4 py-3 hover:bg-gray-50">
                                <input type="checkbox" name="monitor_pool_admin_ids[]" value="{{ $id }}"
                                    class="rounded border-gray-300 text-violet-600 focus:ring-violet-500"
                                    @checked(in_array($id, $selectedPool, true))
                                    @change="markDirty()">
                                <span class="min-w-0 flex-1">
                                    <span class="block text-sm font-medium text-gray-900">{{ $person->name }}</span>
                                    <span class="block text-xs text-gray-500">{{ str_replace('_', ' ', $person->role) }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
        <div class="border-t border-violet-100 bg-violet-50/60 px-5 py-4 flex flex-wrap items-center gap-3" x-show="showSave" x-cloak>
            <button type="submit" class="rounded-lg bg-violet-700 px-4 py-2 text-sm font-semibold text-white hover:bg-violet-800">Save staff pool</button>
            <button type="button" x-show="poolOpen" class="rounded-lg border border-gray-200 bg-white px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50"
                @click="poolOpen = false">Close list</button>
        </div>
    </form>

    <div class="grid gap-6 xl:grid-cols-3" x-data="{
        showSetupTools: {{ $blocksConfigured ? 'false' : 'true' }},
        showMoveTools: {{ $unassignedCount > 0 ? 'true' : 'false' }}
    }">
        <div class="xl:col-span-1 space-y-6">
            @if($blocksConfigured)
            <div class="bg-white rounded-2xl shadow-sm border border-emerald-200 p-6">
                <div class="flex items-start gap-3">
                    <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-700">
                        <i class="bi bi-check-lg text-lg"></i>
                    </span>
                    <div class="min-w-0">
                        <h2 class="text-lg font-semibold text-gray-900">Blocks ready</h2>
                        <p class="mt-1 text-sm text-gray-500">
                            {{ $blockCount }} monitoring {{ $blockCount === 1 ? 'block is' : 'blocks are' }} set up.
                            Edit them on the right. You do not need to create blocks again unless you want another room or a full redistribute.
                        </p>
                        @if($unassignedCount === 0 && $rosterStudents->isNotEmpty())
                            <p class="mt-3 text-sm font-medium text-emerald-700">
                                <i class="bi bi-check-circle-fill mr-1"></i>
                                All {{ $rosterCount }} students assigned.
                            </p>
                            <button type="button" @click="showMoveTools = !showMoveTools"
                                class="mt-2 text-sm font-semibold text-blue-700 hover:text-blue-900"
                                x-text="showMoveTools ? 'Hide placement tools' : 'Adjust student placement'"></button>
                        @elseif($unassignedCount > 0)
                            <p class="mt-3 text-sm font-medium text-amber-700">{{ $unassignedCount }} student{{ $unassignedCount === 1 ? '' : 's' }} still unassigned — open placement tools on the right.</p>
                            <button type="button" @click="showMoveTools = true"
                                class="mt-2 text-sm font-semibold text-blue-700 hover:text-blue-900">Show placement tools</button>
                        @endif
                        <button type="button" @click="showSetupTools = !showSetupTools"
                            class="mt-4 block text-sm font-semibold text-blue-700 hover:text-blue-900"
                            x-text="showSetupTools ? 'Hide add / recreate tools' : 'Add another block or recreate'"></button>
                    </div>
                </div>
            </div>
            @endif

            <div x-show="showSetupTools" x-collapse class="space-y-6">
                <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-6">
                    <div class="flex items-start justify-between gap-3 mb-4">
                        <div>
                            <h2 class="text-lg font-semibold text-gray-900">{{ $blocksConfigured ? 'Recreate with Auto Assign' : 'Auto Assign' }}</h2>
                            <p class="text-sm text-gray-500">
                                @if($blocksConfigured)
                                    Rebuilds all blocks from scratch and redistributes every student across the saved staff pool.
                                @else
                                    Split students across the staff you selected in the pool above. Each person only sees their block on Live Monitor.
                                @endif
                            </p>
                        </div>
                        <span class="rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700">{{ $blocksConfigured ? 'Replace' : 'Fast Setup' }}</span>
                    </div>
                    <form method="POST" action="{{ route('admin.exams.monitor-blocks.auto-assign', $exam->id) }}" class="space-y-4"
                        @if($blocksConfigured) data-confirm="This deletes existing blocks and redistributes all students. Continue?" data-confirm-danger data-confirm-ok="Rebuild" @endif>
                        @csrf
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Students Per Block</label>
                            <input type="number" name="students_per_block" value="15" min="1" max="100" class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        </div>
                        <div class="rounded-xl border border-gray-200 bg-gray-50 px-3 py-2 text-sm text-gray-600">
                            @if(($poolIds ?? []) === [])
                                <span class="text-amber-700">Save a monitoring staff pool first — auto-assign uses that list.</span>
                            @else
                                Uses {{ count($poolIds) }} selected staff (round-robin).
                            @endif
                        </div>
                        <button type="submit" class="w-full rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700 {{ ($poolIds ?? []) === [] ? 'opacity-60' : '' }}"
                            @if(($poolIds ?? []) === []) disabled @endif>
                            {{ $blocksConfigured ? 'Rebuild All Blocks' : 'Auto Create Blocks' }}
                        </button>
                    </form>
                </div>

                <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-6">
                    <div class="mb-4">
                        <h2 class="text-lg font-semibold text-gray-900">{{ $blocksConfigured ? 'Add Manual Block' : 'Create Manual Block' }}</h2>
                        <p class="text-sm text-gray-500">{{ $blocksConfigured ? 'Add one more room or zone without wiping existing blocks.' : 'Make a room, zone, or invigilator-specific block manually.' }}</p>
                    </div>
                    <form method="POST" action="{{ route('admin.exams.monitor-blocks.store', $exam->id) }}" class="space-y-4">
                        @csrf
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Block Name</label>
                            <input type="text" name="name" required placeholder="Block A / Room 1" class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Assign Monitor</label>
                            <select name="assignee_id" class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                <option value="">Unassigned</option>
                                @foreach($assigneeChoices as $monitor)
                                <option value="{{ $monitor->id }}">{{ $monitor->name }} ({{ str_replace('_', ' ', $monitor->role) }})</option>
                                @endforeach
                            </select>
                            @if(($poolIds ?? []) === [])
                                <p class="mt-1 text-xs text-amber-600">Tip: save a staff pool above to limit this list.</p>
                            @endif
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Assign Students Now</label>
                            <select name="student_ids[]" multiple size="8" class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                @foreach($rosterStudents as $student)
                                <option value="{{ $student->id }}">{{ $student->name }} ({{ $student->admission_number ?? 'N/A' }})</option>
                                @endforeach
                            </select>
                        </div>
                        <button type="submit" class="w-full rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                            {{ $blocksConfigured ? 'Add Block' : 'Create Empty Block' }}
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <div class="xl:col-span-2 space-y-6">
            <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-6">
                <div class="flex items-center justify-between gap-3 mb-4">
                    <div>
                        <h2 class="text-lg font-semibold text-gray-900">Existing Blocks</h2>
                        <p class="text-sm text-gray-500">Auto-assign already placed students. Save only appears if you change a name or monitor.</p>
                    </div>
                    <span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-700">{{ $blockCount }} total</span>
                </div>
                <div class="grid gap-4 lg:grid-cols-2">
                    @forelse($exam->monitorBlocks as $block)
                    @php
                        $initialAssigneeId = ($block->assignee_type === \App\Models\Admin::class && $block->assignee_id)
                            ? (string) $block->assignee_id
                            : '';
                    @endphp
                    <div class="rounded-2xl border border-gray-200 bg-gradient-to-br from-gray-50 to-white p-4 shadow-sm"
                        x-data="{
                            name: @js($block->name),
                            assigneeId: @js($initialAssigneeId),
                            initialName: @js($block->name),
                            initialAssigneeId: @js($initialAssigneeId),
                            get dirty() { return this.name !== this.initialName || this.assigneeId !== this.initialAssigneeId; }
                        }">
                        <form method="POST" action="{{ route('admin.exams.monitor-blocks.update', ['id' => $exam->id, 'block' => $block->id]) }}" class="space-y-3">
                            @csrf
                            @method('PUT')
                            <div>
                                <label class="block text-xs font-medium text-gray-500 mb-1">Block Name</label>
                                <input type="text" name="name" x-model="name" class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-500 mb-1">Assigned Monitor</label>
                                <select name="assignee_id" x-model="assigneeId" class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                    <option value="">Unassigned</option>
                                    @foreach($assigneeChoices as $monitor)
                                    <option value="{{ $monitor->id }}">{{ $monitor->name }} ({{ str_replace('_', ' ', $monitor->role) }})</option>
                                    @endforeach
                                    @if($block->assignee_id && $assigneeChoices->where('id', $block->assignee_id)->isEmpty())
                                        @php $orphan = $assignableMonitors->firstWhere('id', $block->assignee_id); @endphp
                                        @if($orphan)
                                        <option value="{{ $orphan->id }}">{{ $orphan->name }} ({{ str_replace('_', ' ', $orphan->role) }} · outside pool)</option>
                                        @endif
                                    @endif
                                </select>
                            </div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="rounded-full bg-white px-3 py-1 text-xs font-medium text-gray-600 border border-gray-200">{{ $block->students->count() }} students</span>
                                <span x-show="!dirty" class="inline-flex items-center gap-1 text-xs font-semibold text-emerald-700">
                                    <i class="bi bi-check-circle"></i> Assigned
                                </span>
                                <button type="submit" x-show="dirty" x-cloak class="rounded-lg bg-blue-600 px-3 py-2 text-sm font-medium text-white hover:bg-blue-700">Save changes</button>
                            </div>
                        </form>
                        <form method="POST" action="{{ route('admin.exams.monitor-blocks.destroy', ['id' => $exam->id, 'block' => $block->id]) }}" class="mt-2"
                            data-confirm="Delete this block? Students in it become unassigned." data-confirm-danger data-confirm-ok="Delete">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-sm font-medium text-red-600 hover:text-red-800">Delete Block</button>
                        </form>
                    </div>
                    @empty
                    <div class="rounded-xl border border-dashed border-gray-300 bg-gray-50 p-6 text-sm text-gray-500 lg:col-span-2">
                        No blocks created yet.
                    </div>
                    @endforelse
                </div>
            </div>

            <div x-show="showMoveTools" x-collapse class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">
                <div class="px-6 py-4 border-b bg-gradient-to-r from-gray-50 to-white flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="text-lg font-semibold text-gray-900">Student placement</h2>
                        <p class="text-sm text-gray-500 mt-1">Bulk assign or fine-tune individual student placement.</p>
                    </div>
                    @if($unassignedCount === 0 && $rosterStudents->isNotEmpty())
                    <button type="button" @click="showMoveTools = false"
                        class="text-sm font-semibold text-blue-700 hover:text-blue-900 shrink-0">Hide</button>
                    @endif
                </div>

                <form id="admin-bulk-assign-{{ $exam->id }}" method="POST" action="{{ route('admin.exams.monitor-students.bulk-move', ['id' => $exam->id]) }}" class="px-6 py-4 border-b bg-blue-50/60 flex flex-col lg:flex-row lg:items-center gap-3">
                    @csrf
                    <div class="text-sm font-medium text-gray-700">Select students, pick a block (or leave empty to clear), then assign.</div>
                    <div class="flex flex-1 flex-col sm:flex-row gap-3">
                        <select name="monitor_block_id" class="rounded-md border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                            <option value="">Clear assignment</option>
                            @foreach($exam->monitorBlocks as $block)
                            <option value="{{ $block->id }}">{{ $block->name }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">Assign Selected Students</button>
                    </div>
                </form>
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-gray-50 border-b border-gray-200 text-gray-600">
                            <tr>
                                <th class="px-6 py-3 text-left">
                                    <input type="checkbox" onclick="document.querySelectorAll('.admin-bulk-student-checkbox').forEach(cb => cb.checked = this.checked)">
                                </th>
                                <th class="px-6 py-3 text-left">Student</th>
                                <th class="px-6 py-3 text-left">Current Block</th>
                                <th class="px-6 py-3 text-left">Status</th>
                                <th class="px-6 py-3 text-left">Reassign</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse($rosterStudents as $student)
                            @php
                            $attempt = $attemptsByUser->get($student->id);
                            $currentBlock = $exam->monitorBlocks->first(fn ($block) => $block->students->contains('id', $student->id));
                            @endphp
                            <tr>
                                <td class="px-6 py-3">
                                    <input form="admin-bulk-assign-{{ $exam->id }}" type="checkbox" name="student_ids[]" value="{{ $student->id }}" class="admin-bulk-student-checkbox rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                </td>
                                <td class="px-6 py-3">
                                    <div class="font-medium text-gray-900">{{ $student->name }}</div>
                                    <div class="text-xs text-gray-500">{{ $student->admission_number ?? 'N/A' }}</div>
                                </td>
                                <td class="px-6 py-3 text-gray-700">
                                    <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ $currentBlock ? 'bg-blue-50 text-blue-700' : 'bg-gray-100 text-gray-600' }}">
                                        {{ $currentBlock->name ?? 'Unassigned' }}
                                    </span>
                                </td>
                                <td class="px-6 py-3">
                                    <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold uppercase {{ !$attempt ? 'bg-gray-100 text-gray-600' : ($attempt->status === 'in_progress' ? 'bg-emerald-50 text-emerald-700' : ($attempt->status === 'submitted' ? 'bg-blue-50 text-blue-700' : 'bg-amber-50 text-amber-700')) }}">
                                        {{ $attempt ? str_replace('_', ' ', $attempt->status) : 'NOT STARTED' }}
                                    </span>
                                </td>
                                <td class="px-6 py-3">
                                    <form method="POST" action="{{ route('admin.exams.monitor-students.move', ['id' => $exam->id, 'student' => $student->id]) }}" class="flex items-center gap-2">
                                        @csrf
                                        @method('PUT')
                                        <select name="monitor_block_id" class="rounded-md border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                                            <option value="">Clear assignment</option>
                                            @foreach($exam->monitorBlocks as $block)
                                            <option value="{{ $block->id }}" {{ $currentBlock && $currentBlock->id === $block->id ? 'selected' : '' }}>{{ $block->name }}</option>
                                            @endforeach
                                        </select>
                                        <button type="submit" class="rounded-lg bg-blue-600 px-3 py-2 text-xs font-semibold text-white hover:bg-blue-700">Move</button>
                                    </form>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="px-6 py-8 text-center text-gray-500">No students found for this class.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
