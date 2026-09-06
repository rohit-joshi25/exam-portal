@extends('layouts.admin')

@section('title', 'Olympiad Registrations')

@section('content')
<div class="max-w-7xl mx-auto space-y-6">
    <div class="admin-form-card">
        <div class="admin-form-card-header">
            <div>
                <h1 class="admin-form-card-title">{{ $exam->title }} — Registrations</h1>
                <p class="text-sm text-gray-500 mt-0.5">{{ $registrations->total() }} registrant{{ $registrations->total() === 1 ? '' : 's' }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                @if($registrationUrl)
                    <button type="button" onclick="copyText({{ json_encode($registrationUrl) }}, { button: this, successMessage: 'Registration link copied' })" class="admin-btn-secondary">
                        <i class="bi bi-clipboard"></i> Copy Link
                    </button>
                @endif
                <a href="{{ route('admin.exams.registrations.export', array_merge(['id' => $exam->id], request()->only(['payment_status', 'slot_id', 'q']))) }}" class="admin-btn-secondary">
                    <i class="bi bi-download"></i> Export Excel
                </a>
                <a href="{{ route('admin.exams.slots.index', $exam->id) }}" class="admin-btn-secondary">
                    <i class="bi bi-calendar3"></i> Slots
                </a>
                <a href="{{ route('admin.exams.registrations.bulk', $exam->id) }}" class="admin-btn-outline">Bulk Register</a>
                <a href="{{ route('admin.exams.registrations.create', $exam->id) }}" class="admin-btn-primary">
                    <i class="bi bi-person-plus"></i> Manual Register
                </a>
            </div>
        </div>

        @if($registrationUrl)
        <div class="admin-link-box">
            <span class="text-gray-500 shrink-0">Public link</span>
            <code>{{ $registrationUrl }}</code>
            <a href="{{ $registrationUrl }}" target="_blank" class="admin-btn-outline text-xs py-2 px-3 shrink-0">Open</a>
        </div>
        @endif

        <form method="GET" class="admin-filter-bar">
            <div class="admin-filter-field">
                <label>Search</label>
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Name, phone, reg no…" class="admin-form-input w-48 sm:w-56">
            </div>
            <div class="admin-filter-field">
                <label>Payment</label>
                <select name="payment_status" class="admin-form-input w-36">
                    <option value="">All</option>
                    @foreach(['pending','filled','paid','admin_paid','failed','refunded'] as $status)
                        <option value="{{ $status }}" @selected(request('payment_status') === $status)>{{ $status === 'filled' ? 'Filled (paid)' : ucfirst(str_replace('_',' ',$status)) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="admin-filter-field">
                <label>Slot</label>
                <select name="slot_id" class="admin-form-input w-40">
                    <option value="">All</option>
                    @foreach($slots as $slot)
                        <option value="{{ $slot->id }}" @selected(request('slot_id') == $slot->id)>{{ $slot->name }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="admin-btn-secondary">Apply Filter</button>
        </form>

        <div class="overflow-x-auto">
            <table class="admin-list-table">
                <thead>
                    <tr>
                        <th>Reg. No</th>
                        <th>Student</th>
                        <th>Contact</th>
                        <th>Payment</th>
                        <th>Slot</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($registrations as $registration)
                    <tr>
                        <td>
                            <span class="font-mono text-sm font-semibold text-blue-700">{{ $registration->registration_no ?: '—' }}</span>
                        </td>
                        <td>
                            <div class="font-semibold text-gray-900">{{ $registration->name }}</div>
                            @if($registration->grade)
                                <div class="text-xs text-gray-500 mt-0.5">Class {{ $registration->grade }}</div>
                            @endif
                        </td>
                        <td>
                            <div class="text-gray-900">{{ $registration->phone }}</div>
                            @if($registration->email)
                                <div class="text-xs text-gray-500 mt-0.5">{{ $registration->email }}</div>
                            @endif
                        </td>
                        <td>
                            @php
                                $badgeMap = [
                                    'paid' => 'bg-green-100 text-green-800',
                                    'admin_paid' => 'bg-green-100 text-green-800',
                                    'pending' => 'bg-amber-100 text-amber-800',
                                    'failed' => 'bg-red-100 text-red-800',
                                    'refunded' => 'bg-gray-100 text-gray-700',
                                ];
                                $badge = $badgeMap[$registration->payment_status] ?? 'bg-gray-100 text-gray-700';
                            @endphp
                            <span class="admin-badge {{ $badge }}">
                                {{ ucfirst(str_replace('_', ' ', $registration->payment_status)) }}
                            </span>
                            @if($registration->payment_status === 'failed' && $registration->formValue('payment_failure_reason'))
                                <p class="mt-1.5 max-w-xs text-xs text-red-600">{{ $registration->formValue('payment_failure_reason') }}</p>
                            @endif
                        </td>
                        <td>
                            @if($registration->slot)
                                <span class="text-sm text-gray-900">{{ $registration->slot->name }}</span>
                            @else
                                <span class="text-sm text-gray-400 italic">Not assigned</span>
                            @endif
                        </td>
                        <td>
                            <div class="space-y-2 min-w-[180px]">
                                @if($registration->isPaid() && $slots->count())
                                <form method="POST" action="{{ route('admin.exams.registrations.assign-slot', [$exam->id, $registration->id]) }}" class="flex items-center gap-2">
                                    @csrf
                                    <select name="exam_slot_id" class="admin-form-input text-xs py-1.5 flex-1 min-w-0">
                                        @foreach($slots as $slot)
                                            <option value="{{ $slot->id }}" @selected($registration->exam_slot_id == $slot->id)>{{ $slot->name }} ({{ $slot->paidRegistrationsCount() }})</option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="admin-btn-outline text-xs py-1.5 px-2.5 shrink-0">Assign</button>
                                </form>
                                @endif

                                @if(in_array($registration->payment_status, ['paid', 'admin_paid']))
                                <form method="POST" action="{{ route('admin.exams.registrations.refund', [$exam->id, $registration->id]) }}" data-confirm="Mark this registration as refunded?" data-confirm-danger data-confirm-ok="Mark refunded">
                                    @csrf
                                    <button type="submit" class="text-xs font-semibold text-red-600 hover:text-red-800 hover:underline">Mark Refunded</button>
                                </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="text-center py-12 text-gray-500">
                            <i class="bi bi-inbox text-3xl text-gray-300 block mb-2"></i>
                            No registrations yet.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($registrations->hasPages())
        <div class="admin-form-footer justify-center sm:justify-end">{{ $registrations->links() }}</div>
        @endif
    </div>
</div>
@endsection
