@extends('layouts.superadmin')

@section('title', 'Review Staff Request')

@section('content')
@php
    $isPending = $staffRequest->status === 'pending_verification';
    $statusClass = match ($staffRequest->status) {
        'pending_verification' => 'bg-amber-100 text-amber-900 ring-amber-600/20',
        'approved' => 'bg-emerald-100 text-emerald-800 ring-emerald-600/20',
        'rejected' => 'bg-red-100 text-red-800 ring-red-600/20',
        default => 'bg-gray-100 text-gray-700 ring-gray-500/20',
    };
    $details = is_array($staffRequest->professional_details) ? $staffRequest->professional_details : [];
@endphp
<div class="max-w-5xl mx-auto">
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div class="flex items-start gap-4">
            @if($staffRequest->photo)
                <img src="{{ public_storage_url($staffRequest->photo) }}" alt="" class="h-14 w-14 rounded-xl border border-gray-200 object-cover">
            @else
                <div class="flex h-14 w-14 items-center justify-center rounded-xl bg-slate-100 text-lg font-bold text-slate-600">
                    {{ strtoupper(substr($staffRequest->name, 0, 1)) }}
                </div>
            @endif
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="text-2xl font-bold text-gray-900">{{ $staffRequest->name }}</h1>
                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset {{ $statusClass }}">
                        {{ $staffRequest->statusLabel() }}
                    </span>
                </div>
                <p class="mt-1 text-sm text-gray-500">
                    {{ $staffRequest->roleLabel() }}
                    · {{ $staffRequest->staffTypeLabel() }}
                    · {{ $staffRequest->school->name ?? 'Unknown institution' }}
                </p>
            </div>
        </div>
        <a href="{{ route('superadmin.staff-requests.index') }}"
           class="inline-flex items-center rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
            Back to queue
        </a>
    </div>

    @if ($errors->any())
        <div class="mb-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            {{ $errors->first() }}
        </div>
    @endif
    @if (session('error'))
        <div class="mb-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ session('error') }}</div>
    @endif

    @if($staffRequest->hasUnreadablePii())
        <div class="mb-5 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            Email/mobile for this request cannot be decrypted (encrypted with a previous app key). Reject it and ask the institution admin to submit a new request.
        </div>
    @endif

    <div class="grid gap-5 lg:grid-cols-3">
        <div class="space-y-5 lg:col-span-2">
            <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <h2 class="text-sm font-semibold text-gray-900">Applicant details</h2>
                <dl class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-gray-400">Email</dt>
                        <dd class="mt-1 text-sm text-gray-800">{{ $staffRequest->displayEmail() }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-gray-400">Mobile</dt>
                        <dd class="mt-1 text-sm text-gray-800">{{ $staffRequest->displayMobile() }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-gray-400">Institution</dt>
                        <dd class="mt-1 text-sm text-gray-800">
                            {{ $staffRequest->school->name ?? '—' }}
                            @if($staffRequest->school)
                                <a href="{{ route('superadmin.schools.show', $staffRequest->school->id) }}" class="ml-1 text-blue-600 hover:text-blue-700">View</a>
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-gray-400">Requested by</dt>
                        <dd class="mt-1 text-sm text-gray-800">
                            {{ $staffRequest->requester->name ?? '—' }}
                            @if($staffRequest->requester?->email)
                                <div class="text-xs text-gray-500">{{ $staffRequest->requester->email }}</div>
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-gray-400">Submitted</dt>
                        <dd class="mt-1 text-sm text-gray-800">{{ $staffRequest->created_at?->format('d M Y, H:i') ?? '—' }}</dd>
                    </div>
                    @if($staffRequest->approved_at)
                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wide text-gray-400">Processed</dt>
                            <dd class="mt-1 text-sm text-gray-800">
                                {{ $staffRequest->approved_at->format('d M Y, H:i') }}
                                @if($staffRequest->approver)
                                    by {{ $staffRequest->approver->name }}
                                @endif
                            </dd>
                        </div>
                    @endif
                    @if($staffRequest->rejection_reason)
                        <div class="sm:col-span-2">
                            <dt class="text-xs font-medium uppercase tracking-wide text-gray-400">Rejection reason</dt>
                            <dd class="mt-1 text-sm text-gray-800">{{ $staffRequest->rejection_reason }}</dd>
                        </div>
                    @endif
                </dl>
            </section>

            <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <h2 class="text-sm font-semibold text-gray-900">Professional details</h2>
                @if(count($details))
                    <dl class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                        @foreach($details as $key => $value)
                            <div>
                                <dt class="text-xs font-medium uppercase tracking-wide text-gray-400">{{ ucwords(str_replace('_', ' ', $key)) }}</dt>
                                <dd class="mt-1 text-sm text-gray-800">{{ is_scalar($value) ? $value : json_encode($value) }}</dd>
                            </div>
                        @endforeach
                    </dl>
                @else
                    <p class="mt-3 text-sm text-gray-500">No professional details provided.</p>
                @endif
            </section>

            <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <h2 class="text-sm font-semibold text-gray-900">Aadhaar details</h2>
                <dl class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-gray-400">Name on Aadhaar</dt>
                        <dd class="mt-1 text-sm text-gray-800">
                            @php
                                $aadhaarName = $staffRequest->aadhaar_name;
                                $aadhaarNameDisplay = (! is_string($aadhaarName) || $aadhaarName === '')
                                    ? '—'
                                    : ($staffRequest->looksLikeCiphertext($aadhaarName) ? 'Unavailable (encrypted)' : $aadhaarName);
                            @endphp
                            {{ $aadhaarNameDisplay }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-gray-400">Aadhaar number</dt>
                        <dd class="mt-1 text-sm text-gray-800">
                            @php
                                $aadhaarNo = $staffRequest->aadhaar_number;
                                if (! is_string($aadhaarNo) || $aadhaarNo === '') {
                                    $aadhaarNoDisplay = '—';
                                } elseif ($staffRequest->looksLikeCiphertext($aadhaarNo) || ! preg_match('/^\d{12}$/', $aadhaarNo)) {
                                    $aadhaarNoDisplay = 'Unavailable (encrypted)';
                                } else {
                                    $aadhaarNoDisplay = '**** **** '.substr($aadhaarNo, -4);
                                }
                            @endphp
                            {{ $aadhaarNoDisplay }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-gray-400">DOB</dt>
                        <dd class="mt-1 text-sm text-gray-800">
                            {{ $staffRequest->aadhaar_dob ? \Carbon\Carbon::parse($staffRequest->aadhaar_dob)->format('d M Y') : '—' }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-gray-400">Gender</dt>
                        <dd class="mt-1 text-sm capitalize text-gray-800">{{ $staffRequest->aadhaar_gender ?: '—' }}</dd>
                    </div>
                </dl>
            </section>
        </div>

        <aside class="space-y-4">
            @if($isPending)
                <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <h2 class="text-sm font-semibold text-gray-900">Decision</h2>
                    <p class="mt-2 text-sm text-gray-500">Approving creates the admin/staff login via identity-service.</p>
                    <div class="mt-4 space-y-2">
                        <form action="{{ route('superadmin.staff-requests.approve', $staffRequest) }}" method="POST"
                              data-confirm="Approve this request and create the user account?" data-confirm-ok="Approve">
                            @csrf
                            <button type="submit"
                                    @disabled($staffRequest->hasUnreadablePii())
                                    class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-emerald-600 px-3 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-50">
                                Approve
                            </button>
                        </form>
                        <button type="button" id="rejectOpenBtn"
                                class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-red-600 px-3 py-2.5 text-sm font-semibold text-white hover:bg-red-700">
                            Reject
                        </button>
                    </div>
                </section>
            @endif

            <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <h2 class="text-sm font-semibold text-gray-900">Photo</h2>
                <div class="mt-3 flex min-h-[160px] items-center justify-center rounded-lg bg-gray-50">
                    @if($staffRequest->photo)
                        <img src="{{ public_storage_url($staffRequest->photo) }}" alt="" class="max-h-52 rounded-md object-cover">
                    @else
                        <span class="text-sm text-gray-400">No photo</span>
                    @endif
                </div>
            </section>
        </aside>
    </div>
</div>

@if($isPending)
<div id="rejectModalTailwind" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/40 p-4">
    <div class="w-full max-w-md rounded-xl bg-white shadow-lg">
        <div class="flex items-center justify-between border-b border-gray-100 px-5 py-4">
            <h3 class="text-lg font-semibold text-gray-900">Reject request</h3>
            <button type="button" class="rounded-lg p-2 text-gray-500 hover:bg-gray-100" id="rejectModalClose">✕</button>
        </div>
        <form action="{{ route('superadmin.staff-requests.reject', $staffRequest) }}" method="POST">
            @csrf
            <div class="px-5 py-4">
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
    const modal = document.getElementById('rejectModalTailwind');
    const openBtn = document.getElementById('rejectOpenBtn');
    const close = () => { modal.classList.add('hidden'); modal.classList.remove('flex'); };
    const open = () => { modal.classList.remove('hidden'); modal.classList.add('flex'); };
    openBtn?.addEventListener('click', open);
    document.getElementById('rejectModalClose')?.addEventListener('click', close);
    document.getElementById('rejectModalCancel')?.addEventListener('click', close);
})();
</script>
@endif
@endsection
