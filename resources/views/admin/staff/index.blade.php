@extends('layouts.admin')

@section('title', 'Manage Staff')

@section('content')
<div class="space-y-6" data-live-filter-root>
    <div class="flex flex-wrap justify-between items-center gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Manage Staff</h1>
            <p class="text-sm text-gray-500">View, edit, and manage staff accounts.</p>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <a href="{{ route('admin.staff.create.step1') }}" class="inline-flex items-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700 transition">
                Add New Staff
            </a>
            <a href="{{ route('admin.staff.workload') }}" class="inline-flex items-center rounded-lg border border-violet-200 bg-violet-50 px-4 py-2 text-sm font-semibold text-violet-800 hover:bg-violet-100 transition">
                Staff workload
            </a>
        </div>
    </div>

    @php
        $tab = $tab ?? 'staff';
        $status = $status ?? 'all';
    @endphp

    <div class="flex flex-wrap items-center gap-3">
        <a href="{{ route('admin.staff.index', ['tab' => 'staff']) }}"
           class="px-4 py-2 text-sm font-semibold rounded-lg border {{ $tab === 'staff' ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white text-gray-700 border-gray-200 hover:bg-gray-50' }}">
            Staff Accounts
        </a>
        <a href="{{ route('admin.staff.index', ['tab' => 'requests']) }}"
           class="px-4 py-2 text-sm font-semibold rounded-lg border {{ $tab === 'requests' ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white text-gray-700 border-gray-200 hover:bg-gray-50' }}">
            Creation History
        </a>
    </div>

    <!-- Filters -->
    <form method="GET" autocomplete="off" class="live-filter-form overflow-hidden rounded-2xl border border-[#ededed] bg-white">
        <input type="hidden" name="tab" value="{{ $tab }}">
        <div class="flex flex-col gap-0 sm:flex-row sm:items-stretch">
            <div class="relative min-w-0 flex-1">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex w-11 items-center justify-center text-gray-400">
                    <i class="bi bi-search text-sm"></i>
                </span>
                {{-- decoy so the browser does not show previous-search suggestions --}}
                <input type="text" tabindex="-1" autocomplete="username" class="sr-only" aria-hidden="true">
                <input
                    type="text"
                    name="search"
                    data-live-filter-input
                    value="{{ request('search') }}"
                    placeholder="Type a name or email"
                    autocomplete="off"
                    autocorrect="off"
                    autocapitalize="off"
                    spellcheck="false"
                    data-lpignore="true"
                    data-form-type="other"
                    class="w-full border-0 bg-transparent py-3.5 pl-11 pr-4 text-sm text-gray-800 placeholder:text-gray-400 focus:outline-none focus:ring-0"
                >
            </div>
            <div class="flex items-stretch border-t border-[#ededed] sm:border-l sm:border-t-0">
                @if($tab === 'requests')
                    <select name="status" id="status" data-live-filter-change
                        class="min-w-[9.5rem] border-0 bg-gray-50 px-3 text-sm text-gray-700 focus:outline-none focus:ring-0">
                        <option value="all" {{ $status === 'all' ? 'selected' : '' }}>All</option>
                        <option value="pending" {{ $status === 'pending' ? 'selected' : '' }}>Pending</option>
                        <option value="approved" {{ $status === 'approved' ? 'selected' : '' }}>Approved</option>
                        <option value="rejected" {{ $status === 'rejected' ? 'selected' : '' }}>Rejected</option>
                    </select>
                @else
                    <select name="status" id="staff_status" data-live-filter-change
                        class="min-w-[9.5rem] border-0 bg-gray-50 px-3 text-sm text-gray-700 focus:outline-none focus:ring-0">
                        <option value="all" {{ ($status ?? 'all') === 'all' ? 'selected' : '' }}>All statuses</option>
                        <option value="active" {{ $status === 'active' ? 'selected' : '' }}>Active</option>
                        <option value="blocked" {{ $status === 'blocked' ? 'selected' : '' }}>Blocked</option>
                        <option value="pending" {{ $status === 'pending' ? 'selected' : '' }}>Pending</option>
                    </select>
                @endif
                <a href="{{ route('admin.staff.index', ['tab' => $tab]) }}"
                    class="inline-flex items-center border-l border-[#ededed] px-4 text-sm font-medium text-gray-500 hover:bg-gray-50 hover:text-gray-800">
                    Reset
                </a>
            </div>
        </div>
    </form>

    @if(session('success'))
    <div class="bg-green-100 border border-green-300 text-green-800 text-sm px-4 py-3 rounded" role="alert">
        {{ session('success') }}
    </div>
    @endif

    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm" data-live-filter-results>
        @if($tab === 'requests')
            <div class="space-y-3 p-3 md:hidden">
                @forelse($requests as $request)
                    @php
                        $statusClasses = [
                            'pending_verification' => 'bg-yellow-100 text-yellow-800',
                            'approved' => 'bg-green-100 text-green-700',
                            'rejected' => 'bg-red-100 text-red-700',
                        ];
                        $statusLabel = $request->status === 'pending_verification' ? 'Pending' : ucfirst($request->status);
                        $searchBlob = strtolower(trim(($request->name ?? '').' '.($request->email ?? '').' '.($request->role ?? '').' '.($request->staff_type ?? '')));
                    @endphp
                    <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4" data-live-row data-search="{{ $searchBlob }}">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex min-w-0 items-center gap-3">
                                @if($request->photo)
                                    <img src="{{ public_storage_url($request->photo) }}" alt="{{ $request->name }}" class="h-10 w-10 shrink-0 rounded-full object-cover">
                                @else
                                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-gray-200 text-sm font-semibold text-gray-500">
                                        {{ strtoupper(substr($request->name, 0, 1)) }}
                                    </span>
                                @endif
                                <div class="min-w-0">
                                    <div class="truncate font-semibold text-gray-900">{{ $request->name }}</div>
                                    <div class="truncate text-xs text-gray-500">{{ $request->email }}</div>
                                </div>
                            </div>
                            <span class="shrink-0 rounded px-2 py-1 text-xs font-bold {{ $statusClasses[$request->status] ?? 'bg-gray-100 text-gray-700' }}">
                                {{ $statusLabel }}
                            </span>
                        </div>
                        <div class="mt-3 grid grid-cols-2 gap-2 text-xs text-gray-600">
                            <div><span class="text-gray-400">Role</span><div class="font-medium text-gray-800">{{ ucfirst(str_replace('_', ' ', $request->role)) }}</div></div>
                            <div><span class="text-gray-400">Type</span><div class="font-medium text-gray-800">{{ ucfirst(str_replace('_', ' ', $request->staff_type)) }}</div></div>
                        </div>
                        <div class="mt-2 text-xs text-gray-500">{{ $request->created_at->format('M d, Y') }}</div>
                    </div>
                @empty
                    <div class="rounded-2xl border border-dashed border-slate-300 px-4 py-10 text-center text-gray-500">No staff requests found.</div>
                @endforelse
                <div data-live-empty hidden class="rounded-2xl border border-dashed border-slate-300 px-4 py-10 text-center text-gray-500">No matching staff requests.</div>
            </div>
            <div class="hidden overflow-x-auto md:block">
                <table class="min-w-full text-sm text-left">
                    <thead class="bg-gray-50 text-gray-600 font-medium border-b">
                        <tr>
                            <th class="px-6 py-3">Name</th>
                            <th class="px-6 py-3">Role</th>
                            <th class="px-6 py-3">Type</th>
                            <th class="px-6 py-3">Status</th>
                            <th class="px-6 py-3">Requested At</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($requests as $request)
                        <tr class="hover:bg-gray-50" data-live-row data-search="{{ strtolower(trim(($request->name ?? '').' '.($request->email ?? '').' '.($request->role ?? '').' '.($request->staff_type ?? ''))) }}">
                            <td class="px-6 py-3 font-medium text-gray-800">
                                <div class="flex items-center gap-3">
                                    @if($request->photo)
                                    <img src="{{ public_storage_url($request->photo) }}" alt="{{ $request->name }}" class="h-8 w-8 rounded-full object-cover">
                                    @else
                                    <span class="h-8 w-8 rounded-full bg-gray-200 flex items-center justify-center text-gray-500 font-semibold">
                                        {{ strtoupper(substr($request->name, 0, 1)) }}
                                    </span>
                                    @endif
                                    <div>
                                        {{ $request->name }}
                                        <div class="text-xs text-gray-500">{{ $request->email }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-3 text-gray-600">{{ ucfirst(str_replace('_', ' ', $request->role)) }}</td>
                            <td class="px-6 py-3 text-gray-600">{{ ucfirst(str_replace('_', ' ', $request->staff_type)) }}</td>
                            <td class="px-6 py-3">
                                @php
                                $statusClasses = [
                                    'pending_verification' => 'bg-yellow-100 text-yellow-800',
                                    'approved' => 'bg-green-100 text-green-700',
                                    'rejected' => 'bg-red-100 text-red-700',
                                ];
                                $statusLabel = $request->status === 'pending_verification' ? 'Pending' : ucfirst($request->status);
                                @endphp
                                <span class="px-2 py-1 rounded text-xs font-bold {{ $statusClasses[$request->status] ?? 'bg-gray-100 text-gray-700' }}">
                                    {{ $statusLabel }}
                                </span>
                                @if($request->status === 'rejected' && $request->rejection_reason)
                                    <span class="ml-2 inline-block align-middle text-gray-400" title="{{ $request->rejection_reason }}">
                                        <svg class="w-4 h-4 inline" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <circle cx="12" cy="12" r="10" />
                                            <line x1="12" y1="16" x2="12" y2="12" />
                                            <line x1="12" y1="8" x2="12.01" y2="8" />
                                        </svg>
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-3 text-gray-500 text-xs">
                                {{ $request->created_at->format('M d, Y') }}
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="px-6 py-8 text-center text-gray-500">
                                No staff requests found.
                            </td>
                        </tr>
                        @endforelse
                        <tr data-live-empty hidden>
                            <td colspan="5" class="px-6 py-8 text-center text-gray-500">No matching staff requests.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        @else
            <div class="space-y-3 p-3 md:hidden">
                @forelse($staff as $member)
                    @php
                        $statusClasses = [
                            'active' => 'bg-green-100 text-green-700',
                            'blocked' => 'bg-red-100 text-red-700',
                            'inactive' => 'bg-red-100 text-red-700',
                            'pending' => 'bg-yellow-100 text-yellow-800',
                        ];
                        $searchBlob = strtolower(trim(($member->name ?? '').' '.($member->email ?? '').' '.($member->role ?? '').' '.($member->staff_type ?? '')));
                    @endphp
                    <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4" data-live-row data-search="{{ $searchBlob }}">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex min-w-0 items-center gap-3">
                                @if($member->photo)
                                    <img src="{{ public_storage_url($member->photo) }}" alt="{{ $member->name }}" class="h-10 w-10 shrink-0 rounded-full object-cover">
                                @else
                                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-gray-200 text-sm font-semibold text-gray-500">
                                        {{ strtoupper(substr($member->name, 0, 1)) }}
                                    </span>
                                @endif
                                <div class="min-w-0">
                                    <div class="truncate font-semibold text-gray-900">{{ $member->name }}</div>
                                    <div class="truncate text-xs text-gray-500">{{ $member->email }}</div>
                                </div>
                            </div>
                            <span class="shrink-0 rounded px-2 py-1 text-xs font-bold {{ $statusClasses[$member->status] ?? 'bg-gray-100 text-gray-700' }}">
                                {{ ucfirst($member->status) }}
                            </span>
                        </div>
                        <div class="mt-3 grid grid-cols-2 gap-2 text-xs text-gray-600">
                            <div><span class="text-gray-400">Role</span><div class="font-medium text-gray-800">{{ ucfirst(str_replace('_', ' ', $member->role)) }}</div></div>
                            <div><span class="text-gray-400">Type</span><div class="font-medium text-gray-800">{{ ucfirst(str_replace('_', ' ', $member->staff_type)) }}</div></div>
                        </div>
                        <div class="mt-3 flex items-center justify-between gap-2">
                            <span class="text-xs text-gray-500">{{ $member->created_at->format('M d, Y') }}</span>
                            @if(($member->status ?? '') === 'blocked')
                                <form action="{{ route('admin.staff.toggle-status', $member->id) }}" method="POST" class="inline"
                                      onsubmit="return confirm('Unblock this staff member? They will be able to sign in again.');">
                                    @csrf
                                    <input type="hidden" name="action" value="unblock">
                                    <button type="submit"
                                       class="inline-flex items-center rounded-lg bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700 hover:bg-emerald-100">
                                        Unblock
                                    </button>
                                </form>
                            @else
                                <form action="{{ route('admin.staff.toggle-status', $member->id) }}" method="POST" class="inline"
                                      onsubmit="return confirm('Block this staff member? They will not be able to sign in.');">
                                    @csrf
                                    <input type="hidden" name="action" value="block">
                                    <button type="submit"
                                       class="inline-flex items-center rounded-lg bg-red-50 px-3 py-1.5 text-xs font-semibold text-red-700 hover:bg-red-100">
                                        Block
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="rounded-2xl border border-dashed border-slate-300 px-4 py-10 text-center text-gray-500">No staff members found.</div>
                @endforelse
                <div data-live-empty hidden class="rounded-2xl border border-dashed border-slate-300 px-4 py-10 text-center text-gray-500">No matching staff.</div>
            </div>
            <div class="hidden overflow-x-auto md:block">
                <table class="min-w-full text-sm text-left">
                    <thead class="bg-gray-50 text-gray-600 font-medium border-b">
                        <tr>
                            <th class="px-6 py-3">Name</th>
                            <th class="px-6 py-3">Role</th>
                            <th class="px-6 py-3">Type</th>
                            <th class="px-6 py-3">Status</th>
                            <th class="px-6 py-3">Joined At</th>
                            <th class="px-6 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($staff as $member)
                        <tr class="hover:bg-gray-50" data-live-row data-search="{{ strtolower(trim(($member->name ?? '').' '.($member->email ?? '').' '.($member->role ?? '').' '.($member->staff_type ?? ''))) }}">
                            <td class="px-6 py-3 font-medium text-gray-800">
                                <div class="flex items-center gap-3">
                                    @if($member->photo)
                                    <img src="{{ public_storage_url($member->photo) }}" alt="{{ $member->name }}" class="h-8 w-8 rounded-full object-cover">
                                    @else
                                    <span class="h-8 w-8 rounded-full bg-gray-200 flex items-center justify-center text-gray-500 font-semibold">
                                        {{ strtoupper(substr($member->name, 0, 1)) }}
                                    </span>
                                    @endif
                                    <div>
                                        {{ $member->name }}
                                        <div class="text-xs text-gray-500">{{ $member->email }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-3 text-gray-600">{{ ucfirst(str_replace('_', ' ', $member->role)) }}</td>
                            <td class="px-6 py-3 text-gray-600">{{ ucfirst(str_replace('_', ' ', $member->staff_type)) }}</td>
                            <td class="px-6 py-3">
                                @php
                                $statusClasses = [
                                    'active' => 'bg-green-100 text-green-700',
                                    'blocked' => 'bg-red-100 text-red-700',
                                    'inactive' => 'bg-red-100 text-red-700',
                                    'pending' => 'bg-yellow-100 text-yellow-800',
                                ];
                                @endphp
                                <span class="px-2 py-1 rounded text-xs font-bold {{ $statusClasses[$member->status] ?? 'bg-gray-100 text-gray-700' }}">
                                    {{ ucfirst($member->status) }}
                                </span>
                            </td>
                            <td class="px-6 py-3 text-gray-500 text-xs">
                                {{ $member->created_at->format('M d, Y') }}
                            </td>
                            <td class="px-6 py-3 text-right">
                                @if(($member->status ?? '') === 'blocked')
                                    <form action="{{ route('admin.staff.toggle-status', $member->id) }}" method="POST" class="inline"
                                          onsubmit="return confirm('Unblock this staff member? They will be able to sign in again.');">
                                        @csrf
                                        <input type="hidden" name="action" value="unblock">
                                        <button type="submit"
                                           class="inline-flex items-center rounded-lg bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700 hover:bg-emerald-100">
                                            Unblock
                                        </button>
                                    </form>
                                @else
                                    <form action="{{ route('admin.staff.toggle-status', $member->id) }}" method="POST" class="inline"
                                          onsubmit="return confirm('Block this staff member? They will not be able to sign in.');">
                                        @csrf
                                        <input type="hidden" name="action" value="block">
                                        <button type="submit"
                                           class="inline-flex items-center rounded-lg bg-red-50 px-3 py-1.5 text-xs font-semibold text-red-700 hover:bg-red-100">
                                            Block
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="px-6 py-8 text-center text-gray-500">
                                No staff members found.
                            </td>
                        </tr>
                        @endforelse
                        <tr data-live-empty hidden>
                            <td colspan="6" class="px-6 py-8 text-center text-gray-500">No matching staff.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        @endif
        @if(($tab === 'requests' && $requests->hasPages()) || ($tab !== 'requests' && $staff->hasPages()))
        <div class="border-t px-3 py-4 sm:px-6" data-live-pager>
            @if($tab === 'requests')
                {{ $requests->withQueryString()->links() }}
            @else
                {{ $staff->withQueryString()->links() }}
            @endif
        </div>
        @endif
    </div>
</div>
@endsection
