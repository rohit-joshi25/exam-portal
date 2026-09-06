@extends('layouts.superadmin')

@section('title', 'Monitor Blocks')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-blue-600">Live Monitoring Setup</p>
            <h1 class="text-3xl font-bold text-gray-900">Monitoring Block Assignment</h1>
            <p class="text-sm text-gray-500 mt-1">{{ $exam->title }} | {{ $exam->school->name ?? 'Unknown Institution' }}</p>
        </div>
        <div class="flex gap-3">
            <a href="{{ route('superadmin.exams.show', $exam->id) }}" class="px-4 py-2 bg-white border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50">Exam Details</a>
            <a href="{{ route('superadmin.exams.index') }}" class="px-4 py-2 bg-gray-100 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-200">Back</a>
        </div>
    </div>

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
            <p class="mt-1 text-sm text-gray-500">Roster available for this institution and class.</p>
        </div>
        <div class="rounded-2xl border border-emerald-100 bg-gradient-to-br from-emerald-50 to-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-emerald-600">Started</p>
            <p class="mt-2 text-3xl font-semibold text-gray-900">{{ $attemptsByUser->count() }}</p>
            <p class="mt-1 text-sm text-gray-500">Students who have already opened the exam.</p>
        </div>
        <div class="rounded-2xl border border-amber-100 bg-gradient-to-br from-amber-50 to-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-amber-600">Blocks</p>
            <p class="mt-2 text-3xl font-semibold text-gray-900">{{ $blockCount }}</p>
            <p class="mt-1 text-sm text-gray-500">Monitoring groups available for delegation.</p>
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

    <div class="grid gap-6 xl:grid-cols-3" x-data="{
        showSetupTools: {{ $blocksConfigured ? 'false' : 'true' }},
        showMoveTools: {{ $unassignedCount > 0 ? 'true' : 'false' }}
    }">
        <div class="xl:col-span-1 space-y-6">
            @if($blocksConfigured)
            <div class="bg-white rounded-2xl border border-emerald-200 shadow-sm p-6">
                <div class="flex items-start gap-3">
                    <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-700">
                        <i class="bi bi-check-lg text-lg"></i>
                    </span>
                    <div class="min-w-0">
                        <h2 class="text-lg font-semibold text-gray-900">Blocks ready</h2>
                        <p class="mt-1 text-sm text-gray-500">
                            {{ $blockCount }} monitoring {{ $blockCount === 1 ? 'block is' : 'blocks are' }} set up.
                            Edit them on the right. You do not need to create blocks again unless you want another zone or a full redistribute.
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
                <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-6">
                    <div class="flex items-start justify-between gap-3 mb-4">
                        <div>
                            <h2 class="text-lg font-semibold text-gray-900">{{ $blocksConfigured ? 'Recreate with Auto Assign' : 'Auto Assign' }}</h2>
                            <p class="text-sm text-gray-500">
                                @if($blocksConfigured)
                                    Rebuilds all blocks from scratch and redistributes every student.
                                @else
                                    Split students into ready-to-use monitoring groups.
                                @endif
                            </p>
                        </div>
                        <span class="rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700">{{ $blocksConfigured ? 'Replace' : 'Fast Setup' }}</span>
                    </div>
                    <form method="POST" action="{{ route('superadmin.exams.monitor-blocks.auto-assign', $exam->id) }}" class="space-y-4"
                        @if($blocksConfigured) data-confirm="This deletes existing blocks and redistributes all students. Continue?" data-confirm-danger data-confirm-ok="Rebuild" @endif>
                        @csrf
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Students Per Block</label>
                            <input type="number" name="students_per_block" value="15" min="1" max="100" class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Assign Sub Super Admins Round-Robin</label>
                            <select name="assignee_ids[]" multiple size="6" class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                @foreach($assignableSubSuperAdmins as $monitor)
                                <option value="{{ $monitor->id }}">{{ $monitor->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <button type="submit" class="w-full rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                            {{ $blocksConfigured ? 'Rebuild All Blocks' : 'Auto Create Blocks' }}
                        </button>
                    </form>
                </div>

                <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-6">
                    <div class="mb-4">
                        <h2 class="text-lg font-semibold text-gray-900">{{ $blocksConfigured ? 'Add Manual Block' : 'Create Manual Block' }}</h2>
                        <p class="text-sm text-gray-500">{{ $blocksConfigured ? 'Add one more zone without wiping existing blocks.' : 'Create zone-based or supervisor-specific monitoring groups.' }}</p>
                    </div>
                    <form method="POST" action="{{ route('superadmin.exams.monitor-blocks.store', $exam->id) }}" class="space-y-4">
                        @csrf
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Block Name</label>
                            <input type="text" name="name" required placeholder="Block A / Zone 1" class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Assign Sub Super Admin</label>
                            <select name="assignee_id" class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                <option value="">Unassigned</option>
                                @foreach($assignableSubSuperAdmins as $monitor)
                                <option value="{{ $monitor->id }}">{{ $monitor->name }}</option>
                                @endforeach
                            </select>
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
            <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-6">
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
                        $initialAssigneeId = ($block->assignee_type === \App\Models\SuperAdmin::class && $block->assignee_id)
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
                        <form method="POST" action="{{ route('superadmin.exams.monitor-blocks.update', ['id' => $exam->id, 'block' => $block->id]) }}" class="space-y-3">
                            @csrf
                            @method('PUT')
                            <div>
                                <label class="block text-xs font-medium text-gray-500 mb-1">Block Name</label>
                                <input type="text" name="name" x-model="name" class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-500 mb-1">Assigned Sub Super Admin</label>
                                <select name="assignee_id" x-model="assigneeId" class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                    <option value="">Unassigned</option>
                                    @foreach($assignableSubSuperAdmins as $monitor)
                                    <option value="{{ $monitor->id }}">{{ $monitor->name }}</option>
                                    @endforeach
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
                        <form method="POST" action="{{ route('superadmin.exams.monitor-blocks.destroy', ['id' => $exam->id, 'block' => $block->id]) }}" class="mt-2"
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

            <div x-show="showMoveTools" x-collapse class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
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

                <form id="superadmin-bulk-assign-{{ $exam->id }}" method="POST" action="{{ route('superadmin.exams.monitor-students.bulk-move', ['id' => $exam->id]) }}" class="px-6 py-4 border-b bg-blue-50/60 flex flex-col lg:flex-row lg:items-center gap-3">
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
                    <table class="min-w-full text-sm text-left">
                        <thead class="bg-gray-50 text-gray-600 font-medium border-b">
                            <tr>
                                <th class="px-6 py-3">
                                    <input type="checkbox" onclick="document.querySelectorAll('.superadmin-bulk-student-checkbox').forEach(cb => cb.checked = this.checked)">
                                </th>
                                <th class="px-6 py-3">Student</th>
                                <th class="px-6 py-3">Current Block</th>
                                <th class="px-6 py-3">Status</th>
                                <th class="px-6 py-3">Reassign</th>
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
                                    <input form="superadmin-bulk-assign-{{ $exam->id }}" type="checkbox" name="student_ids[]" value="{{ $student->id }}" class="superadmin-bulk-student-checkbox rounded border-gray-300 text-blue-600 focus:ring-blue-500">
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
                                    <form method="POST" action="{{ route('superadmin.exams.monitor-students.move', ['id' => $exam->id, 'student' => $student->id]) }}" class="flex items-center gap-2">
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
