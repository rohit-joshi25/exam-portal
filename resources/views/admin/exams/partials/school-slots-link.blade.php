@unless($exam->isOlympiad())
<div class="bg-white rounded-xl shadow-sm border border-violet-200">
    <div class="px-6 py-4 border-b bg-violet-50 rounded-t-xl flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-base font-semibold text-gray-800">Time slots (optional)</h2>
            <p class="text-xs text-gray-500 mt-1">
                Split the class into time batches. Leave empty to use the full exam schedule for everyone.
            </p>
        </div>
        <a href="{{ route('admin.exams.slots.index', $exam->id) }}" class="text-sm font-semibold text-violet-700">Manage slots</a>
    </div>
</div>
@endunless
