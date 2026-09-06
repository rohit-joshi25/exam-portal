@extends('layouts.superadmin')

@section('title', 'Block & Unblock Requests')

@section('content')
@php
    $tabs = [
        'pending' => 'Pending',
        'approved' => 'Approved',
        'rejected' => 'Rejected',
        'all' => 'All',
    ];
    $typeLabel = fn ($type) => match ($type) {
        'block_user' => 'Block',
        'unblock_user' => 'Unblock',
        default => ucwords(str_replace('_', ' ', (string) $type)),
    };
    $actionUrlTemplate = route('superadmin.admin-requests.action', ['adminRequest' => 0]);
@endphp
<div class="max-w-7xl mx-auto">
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Block & Unblock Requests</h1>
            <p class="mt-1 text-sm text-gray-500">Review institution requests to block or unblock staff and student accounts.</p>
        </div>
        <div class="flex flex-wrap gap-2 text-sm">
            <span class="rounded-full bg-amber-100 px-3 py-1 font-semibold text-amber-900">{{ $counts['pending'] }} pending</span>
            <span class="rounded-full bg-emerald-100 px-3 py-1 font-semibold text-emerald-800">{{ $counts['approved'] }} approved</span>
            <span class="rounded-full bg-red-100 px-3 py-1 font-semibold text-red-800">{{ $counts['rejected'] }} rejected</span>
        </div>
    </div>

    @if(session('success'))
        <div class="mb-5 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="mb-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ session('error') }}</div>
    @endif

    <div class="mb-4 flex flex-wrap gap-2 border-b border-gray-200">
        @foreach($tabs as $key => $label)
            <a href="{{ route('superadmin.admin-requests.index', array_filter([
                    'status' => $key,
                    'school_id' => request('school_id') ?: null,
                    'request_type' => request('request_type') ?: null,
                    'target_type' => request('target_type') ?: null,
                    'search' => request('search') ?: null,
                ])) }}"
               class="border-b-2 px-3 py-2 text-sm font-medium {{ $status === $key ? 'border-blue-600 text-blue-700' : 'border-transparent text-gray-500 hover:text-gray-800' }}">
                {{ $label }}
                <span class="ml-1 text-xs text-gray-400">({{ $counts[$key] }})</span>
            </a>
        @endforeach
    </div>

    <form method="GET" action="{{ route('superadmin.admin-requests.index') }}" class="mb-5 grid grid-cols-1 gap-3 rounded-xl border border-gray-200 bg-white p-4 shadow-sm md:grid-cols-6">
        <input type="hidden" name="status" value="{{ $status }}">
        <div class="md:col-span-2">
            <label class="mb-1 block text-xs font-medium text-gray-500">Search</label>
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Name, email, institution, or reason"
                   class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
        </div>
        <div>
            <label class="mb-1 block text-xs font-medium text-gray-500">Institution</label>
            <select name="school_id" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                <option value="">All institutions</option>
                @foreach($schools as $school)
                    <option value="{{ $school->id }}" {{ (string) request('school_id') === (string) $school->id ? 'selected' : '' }}>
                        {{ $school->name }}
                    </option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="mb-1 block text-xs font-medium text-gray-500">Account</label>
            <select name="target_type" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                <option value="">All</option>
                <option value="admin" {{ request('target_type') === 'admin' ? 'selected' : '' }}>Staff</option>
                <option value="student" {{ request('target_type') === 'student' ? 'selected' : '' }}>Student</option>
            </select>
        </div>
        <div>
            <label class="mb-1 block text-xs font-medium text-gray-500">Type</label>
            <select name="request_type" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                <option value="">All types</option>
                <option value="block_user" {{ request('request_type') === 'block_user' ? 'selected' : '' }}>Block</option>
                <option value="unblock_user" {{ request('request_type') === 'unblock_user' ? 'selected' : '' }}>Unblock</option>
            </select>
        </div>
        <div class="flex items-end gap-2">
            <button type="submit" class="inline-flex flex-1 items-center justify-center rounded-lg bg-slate-900 px-3 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                Filter
            </button>
            <a href="{{ route('superadmin.admin-requests.index', ['status' => $status]) }}"
               class="inline-flex items-center justify-center rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                Reset
            </a>
        </div>
    </form>

    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-200 bg-gray-50 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                        <th class="px-5 py-3">Target</th>
                        <th class="px-3 py-3">Institution</th>
                        <th class="px-3 py-3">Requester</th>
                        <th class="px-3 py-3">Type</th>
                        <th class="px-3 py-3">Reason</th>
                        <th class="px-3 py-3">Submitted</th>
                        <th class="px-3 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($requests as $req)
                        @php
                            $isStudent = $req->isStudentTarget();
                            $target = $isStudent ? $req->targetStudent : $req->targetUser;
                            $statusClass = match ($req->status) {
                                'pending' => 'bg-amber-100 text-amber-900 ring-amber-600/20',
                                'approved' => 'bg-emerald-100 text-emerald-800 ring-emerald-600/20',
                                'rejected' => 'bg-red-100 text-red-800 ring-red-600/20',
                                default => 'bg-gray-100 text-gray-700 ring-gray-500/20',
                            };
                            $typeClass = $req->request_type === 'unblock_user'
                                ? 'bg-emerald-50 text-emerald-800'
                                : 'bg-red-50 text-red-800';
                            $targetStatus = (string) ($target->status ?? '');
                            $targetStatusClass = match (true) {
                                in_array($targetStatus, ['active'], true) => 'bg-emerald-100 text-emerald-800',
                                in_array($targetStatus, ['blocked', 'inactive'], true) => 'bg-red-100 text-red-800',
                                default => 'bg-gray-100 text-gray-700',
                            };
                            $targetId = $req->target_user_id ?: ($target->id ?? null);
                            $viewUrl = $targetId
                                ? ($isStudent
                                    ? route('superadmin.students.show', $targetId)
                                    : route('superadmin.admins.show', $targetId))
                                : null;
                            $targetName = $target->name ?? 'this user';
                        @endphp
                        <tr class="hover:bg-gray-50/80">
                            <td class="px-5 py-3.5">
                                @if($target)
                                    @if($viewUrl)
                                        <a href="{{ $viewUrl }}" class="font-semibold text-gray-900 hover:text-blue-700">
                                            {{ $target->name }}
                                        </a>
                                    @else
                                        <div class="font-semibold text-gray-900">{{ $target->name }}</div>
                                    @endif
                                    <div class="text-xs text-gray-500">{{ $target->email }}</div>
                                    <div class="mt-1 flex flex-wrap items-center gap-1.5">
                                        <span class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $isStudent ? 'bg-sky-100 text-sky-800' : 'bg-violet-100 text-violet-800' }}">
                                            {{ $isStudent ? 'Student' : 'Staff' }}
                                        </span>
                                        <span class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $targetStatusClass }}">
                                            {{ ucfirst($targetStatus ?: 'unknown') }}
                                        </span>
                                    </div>
                                @else
                                    <span class="text-sm font-medium text-red-600">{{ $isStudent ? 'Student' : 'User' }} not found</span>
                                @endif
                            </td>
                            <td class="px-3 py-3.5 text-gray-800">
                                @if($req->school)
                                    <a href="{{ route('superadmin.schools.show', $req->school->id) }}" class="hover:text-blue-700">{{ $req->school->name }}</a>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="px-3 py-3.5">
                                <div class="text-gray-800">{{ $req->requester->name ?? '—' }}</div>
                                <div class="text-xs text-gray-400">{{ $req->requester->email ?? '' }}</div>
                            </td>
                            <td class="px-3 py-3.5">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $typeClass }}">
                                    {{ $typeLabel($req->request_type) }}
                                </span>
                            </td>
                            <td class="px-3 py-3.5 max-w-[240px]">
                                <div class="line-clamp-2 text-gray-700" title="{{ $req->reason }}">{{ $req->reason ?: '—' }}</div>
                            </td>
                            <td class="px-3 py-3.5 text-gray-600">
                                <div>{{ $req->created_at?->format('d M Y') }}</div>
                                <div class="text-xs text-gray-400">{{ $req->created_at?->diffForHumans() }}</div>
                            </td>
                            <td class="px-3 py-3.5">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset {{ $statusClass }}">
                                    {{ ucfirst($req->status) }}
                                </span>
                                @if($req->status === 'rejected' && $req->rejection_reason)
                                    <div class="mt-1 max-w-[140px] truncate text-xs text-red-600" title="{{ $req->rejection_reason }}">
                                        {{ $req->rejection_reason }}
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-3.5">
                                <div class="flex flex-wrap items-center justify-end gap-1.5">
                                    @if($viewUrl)
                                        <a href="{{ $viewUrl }}"
                                           class="inline-flex items-center rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50">
                                            View
                                        </a>
                                    @endif
                                    @if($req->status === 'pending')
                                        <form action="{{ route('superadmin.admin-requests.action', $req->id) }}" method="POST" class="inline"
                                              data-confirm="Approve this {{ strtolower($typeLabel($req->request_type)) }} request for {{ $targetName }}?"
                                              data-confirm-ok="Approve">
                                            @csrf
                                            <input type="hidden" name="action" value="approve">
                                            <button type="submit"
                                                    class="inline-flex items-center rounded-lg bg-emerald-600 px-2.5 py-1.5 text-xs font-semibold text-white hover:bg-emerald-700">
                                                Approve
                                            </button>
                                        </form>
                                        <button type="button"
                                                class="inline-flex items-center rounded-lg bg-red-600 px-2.5 py-1.5 text-xs font-semibold text-white hover:bg-red-700"
                                                data-reject-id="{{ $req->id }}"
                                                data-reject-name="{{ $targetName }}">
                                            Reject
                                        </button>
                                    @else
                                        <span class="text-xs text-gray-400">Processed</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-5 py-16 text-center text-gray-500">
                                <p class="font-medium text-gray-700">No requests in this view</p>
                                <p class="mt-1 text-sm">Try another status tab or clear filters.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($requests->hasPages())
            <div class="border-t border-gray-100 px-5 py-3">
                {{ $requests->links() }}
            </div>
        @endif
    </div>
</div>

<div id="rejectModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/40 p-4">
    <div class="w-full max-w-md rounded-xl bg-white shadow-lg">
        <div class="flex items-center justify-between border-b border-gray-100 px-5 py-4">
            <h3 class="text-lg font-semibold text-gray-900">Reject request</h3>
            <button type="button" id="rejectModalClose" class="rounded-lg p-2 text-gray-500 hover:bg-gray-100">✕</button>
        </div>
        <form id="rejectForm" method="POST" action="">
            @csrf
            <input type="hidden" name="action" value="reject">
            <div class="px-5 py-4">
                <p id="rejectModalHint" class="mb-3 text-sm text-gray-500"></p>
                <label for="rejection_reason" class="mb-2 block text-sm font-medium text-gray-700">Reason <span class="text-red-600">*</span></label>
                <textarea id="rejection_reason" name="rejection_reason" rows="4" required
                          class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-red-500 focus:outline-none focus:ring-2 focus:ring-red-500/20"
                          placeholder="Explain why this request is rejected"></textarea>
            </div>
            <div class="flex justify-end gap-2 border-t border-gray-100 px-5 py-4">
                <button type="button" id="rejectModalCancel" class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                    Cancel
                </button>
                <button type="submit" class="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700">
                    Submit rejection
                </button>
            </div>
        </form>
    </div>
</div>

<script>
(function () {
    const modal = document.getElementById('rejectModal');
    const form = document.getElementById('rejectForm');
    const hint = document.getElementById('rejectModalHint');
    const reason = document.getElementById('rejection_reason');
    const actionTemplate = @json($actionUrlTemplate);

    function closeModal() {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    function openModal(id, name) {
        form.action = actionTemplate.replace(/\/0(\/action)?$/, '/' + id + '/action').replace('/0/', '/' + id + '/');
        // Prefer exact replace of trailing /0/action
        form.action = actionTemplate.replace('/0/action', '/' + id + '/action');
        hint.textContent = name ? ('Rejecting request for ' + name + '.') : '';
        reason.value = '';
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        reason.focus();
    }

    document.querySelectorAll('[data-reject-id]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            openModal(btn.getAttribute('data-reject-id'), btn.getAttribute('data-reject-name') || '');
        });
    });

    document.getElementById('rejectModalClose')?.addEventListener('click', closeModal);
    document.getElementById('rejectModalCancel')?.addEventListener('click', closeModal);
})();
</script>
@endsection
