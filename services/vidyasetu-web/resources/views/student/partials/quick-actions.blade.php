<div class="grid grid-cols-2 gap-3 sm:grid-cols-4 sm:gap-4">
    <a href="{{ route('student.system.check') }}"
        class="group rounded-2xl border border-gray-100 bg-white p-4 shadow-sm transition hover:-translate-y-0.5 hover:border-indigo-100 hover:shadow-md">
        <div class="mb-3 flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600 transition group-hover:bg-indigo-600 group-hover:text-white">
            <i class="bi bi-pc-display-horizontal"></i>
        </div>
        <p class="text-sm font-semibold text-gray-900">System Check</p>
        <p class="mt-1 text-xs text-gray-500">Test device readiness</p>
    </a>
    <a href="{{ route('student.instructions') }}"
        class="group rounded-2xl border border-gray-100 bg-white p-4 shadow-sm transition hover:-translate-y-0.5 hover:border-emerald-100 hover:shadow-md">
        <div class="mb-3 flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 transition group-hover:bg-emerald-600 group-hover:text-white">
            <i class="bi bi-shield-check"></i>
        </div>
        <p class="text-sm font-semibold text-gray-900">Instructions</p>
        <p class="mt-1 text-xs text-gray-500">Read exam rules</p>
    </a>
    <a href="{{ route('student.exams.index') }}"
        class="group rounded-2xl border border-gray-100 bg-white p-4 shadow-sm transition hover:-translate-y-0.5 hover:border-blue-100 hover:shadow-md">
        <div class="mb-3 flex h-10 w-10 items-center justify-center rounded-xl bg-blue-50 text-blue-600 transition group-hover:bg-blue-600 group-hover:text-white">
            <i class="bi bi-journal-text"></i>
        </div>
        <p class="text-sm font-semibold text-gray-900">My Exams</p>
        <p class="mt-1 text-xs text-gray-500">Scheduled & practice</p>
    </a>
    <a href="{{ route('student.elearning') }}"
        class="group rounded-2xl border border-gray-100 bg-white p-4 shadow-sm transition hover:-translate-y-0.5 hover:border-violet-100 hover:shadow-md">
        <div class="mb-3 flex h-10 w-10 items-center justify-center rounded-xl bg-violet-50 text-violet-600 transition group-hover:bg-violet-600 group-hover:text-white">
            <i class="bi bi-journal-bookmark"></i>
        </div>
        <p class="text-sm font-semibold text-gray-900">Study Materials</p>
        <p class="mt-1 text-xs text-gray-500">Lessons & resources</p>
    </a>
</div>
