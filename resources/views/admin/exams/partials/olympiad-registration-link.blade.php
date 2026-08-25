@if($exam->isOlympiad())
@php
    $olympiadStats = $olympiadStats ?? ['total' => 0, 'filled' => 0, 'pending' => 0, 'failed' => 0];
@endphp
<div class="bg-white rounded-xl shadow-sm border border-blue-200">
    <div class="px-6 py-4 border-b bg-blue-50 rounded-t-xl flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-base font-semibold text-gray-800">Olympiad Registration</h2>
            <p class="text-xs text-gray-500 mt-1">Filled / registered counts — click a number for the student list</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.exams.registrations.index', $exam->id) }}" class="text-sm font-semibold text-blue-700">Registrants</a>
            <a href="{{ route('admin.exams.slots.index', $exam->id) }}" class="text-sm font-semibold text-violet-700">Slots</a>
        </div>
    </div>
    <div class="p-6 space-y-5">
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <a href="{{ route('admin.exams.registrations.index', $exam->id) }}" class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 hover:border-slate-300">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Registered</p>
                <p class="mt-1 text-2xl font-bold text-slate-800">{{ $olympiadStats['total'] }}</p>
                <p class="text-xs text-slate-500">All applications</p>
            </a>
            <a href="{{ route('admin.exams.registrations.index', [$exam->id, 'payment_status' => 'filled']) }}" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 hover:border-emerald-300">
                <p class="text-xs font-semibold uppercase tracking-wide text-emerald-700">Filled / Paid</p>
                <p class="mt-1 text-2xl font-bold text-emerald-800">{{ $olympiadStats['filled'] }}</p>
                <p class="text-xs text-emerald-700">Paid + admin-paid</p>
            </a>
            <a href="{{ route('admin.exams.registrations.index', [$exam->id, 'payment_status' => 'pending']) }}" class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 hover:border-amber-300">
                <p class="text-xs font-semibold uppercase tracking-wide text-amber-700">Pending</p>
                <p class="mt-1 text-2xl font-bold text-amber-800">{{ $olympiadStats['pending'] }}</p>
                <p class="text-xs text-amber-700">Awaiting payment</p>
            </a>
            <a href="{{ route('admin.exams.registrations.index', [$exam->id, 'payment_status' => 'failed']) }}" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 hover:border-red-300">
                <p class="text-xs font-semibold uppercase tracking-wide text-red-700">Failed</p>
                <p class="mt-1 text-2xl font-bold text-red-800">{{ $olympiadStats['failed'] }}</p>
                <p class="text-xs text-red-700">Payment failed</p>
            </a>
        </div>
        @if($exam->registration_token)
            <div class="flex flex-wrap items-center gap-3">
                <code class="flex-1 text-sm text-blue-700 break-all bg-blue-50 rounded-lg px-3 py-2">{{ $exam->registrationUrl() }}</code>
                <button type="button" onclick="copyText({{ json_encode($exam->registrationUrl()) }}, { button: this, successMessage: 'Registration link copied' })" class="rounded-lg bg-blue-600 px-4 py-2 text-xs font-semibold text-white">Copy Link</button>
            </div>
            @if($exam->status !== 'published')
                <p class="text-sm text-amber-700 bg-amber-50 border border-amber-200 rounded-lg px-3 py-2">
                    <i class="bi bi-info-circle"></i> Exam is in draft. Registration link is live; publish before the exam goes live.
                </p>
            @endif
        @endif

        <form method="POST" action="{{ route('admin.exams.registrations.settings', $exam->id) }}" class="rounded-xl border border-gray-200 bg-gray-50 p-4 space-y-4">
            @csrf
            @method('PUT')
            <h3 class="text-sm font-semibold text-gray-800">Registration Settings</h3>
            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Registration Fee (₹)</label>
                    <input type="number" step="0.01" min="0" name="registration_fee" value="{{ old('registration_fee', $exam->registration_fee) }}" class="w-full rounded-lg border-gray-300 text-sm">
                </div>
                <div class="flex items-end">
                    <label class="inline-flex items-center gap-2 text-sm text-gray-700">
                        <input type="hidden" name="registration_enabled" value="0">
                        <input type="checkbox" name="registration_enabled" value="1" @checked(old('registration_enabled', $exam->registration_enabled))>
                        Registration enabled
                    </label>
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Opens At</label>
                    <input type="datetime-local" name="registration_opens_at" value="{{ old('registration_opens_at', $exam->registration_opens_at?->format('Y-m-d\TH:i')) }}" class="w-full rounded-lg border-gray-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Closes At</label>
                    <input type="datetime-local" name="registration_closes_at" value="{{ old('registration_closes_at', $exam->registration_closes_at?->format('Y-m-d\TH:i')) }}" class="w-full rounded-lg border-gray-300 text-sm">
                </div>
            </div>
            <p class="text-xs text-gray-500">Leave dates empty for always-open registration. Students cannot submit outside this window.</p>
            <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-xs font-semibold text-white">Save Settings</button>
        </form>
    </div>
</div>
@endif
