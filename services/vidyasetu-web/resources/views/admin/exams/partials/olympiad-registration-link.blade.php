@if($exam->isOlympiad())
<div class="bg-white rounded-xl shadow-sm border border-blue-200">
    <div class="px-6 py-4 border-b bg-blue-50 rounded-t-xl flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-base font-semibold text-gray-800">Olympiad Registration</h2>
            <p class="text-xs text-gray-500 mt-1">Public link, fee, and registration window</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.exams.registrations.index', $exam->id) }}" class="text-sm font-semibold text-blue-700">Registrants</a>
            <a href="{{ route('admin.exams.slots.index', $exam->id) }}" class="text-sm font-semibold text-violet-700">Slots</a>
        </div>
    </div>
    <div class="p-6 space-y-5">
        @if($exam->registration_token)
            <div class="flex flex-wrap items-center gap-3">
                <code class="flex-1 text-sm text-blue-700 break-all bg-blue-50 rounded-lg px-3 py-2">{{ $exam->registrationUrl() }}</code>
                <button type="button" onclick="navigator.clipboard.writeText('{{ $exam->registrationUrl() }}')" class="rounded-lg bg-blue-600 px-4 py-2 text-xs font-semibold text-white">Copy Link</button>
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
                    <input type="datetime-local" name="registration_opens_at" value="{{ old('registration_opens_at', web_date($exam->registration_opens_at, 'Y-m-d\TH:i', '')) }}" class="w-full rounded-lg border-gray-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Closes At</label>
                    <input type="datetime-local" name="registration_closes_at" value="{{ old('registration_closes_at', web_date($exam->registration_closes_at, 'Y-m-d\TH:i', '')) }}" class="w-full rounded-lg border-gray-300 text-sm">
                </div>
            </div>
            <p class="text-xs text-gray-500">Leave dates empty for always-open registration. Students cannot submit outside this window.</p>
            <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-xs font-semibold text-white">Save Settings</button>
        </form>
    </div>
</div>
@endif
