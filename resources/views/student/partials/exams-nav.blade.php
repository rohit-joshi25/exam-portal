@php
    $examHeading = $examHeading ?? 'Exam Center';
    $examSubheading = $examSubheading ?? 'Browse scheduled exams, practice tests, and your exam history.';

    $tabs = [
        [
            'route' => 'student.exams.index',
            'label' => 'Scheduled',
            'description' => 'Live & upcoming exams',
            'icon' => 'bi-calendar-event',
        ],
        [
            'route' => 'student.exams.mock',
            'label' => 'Practice',
            'description' => 'Mock & self-paced tests',
            'icon' => 'bi-lightning-charge',
        ],
        [
            'route' => 'student.exams.history',
            'label' => 'History',
            'description' => 'Past exam schedule',
            'icon' => 'bi-clock-history',
        ],
    ];
@endphp

<div class="overflow-hidden rounded-3xl border border-gray-100 bg-white shadow-sm ring-1 ring-gray-50">
    <div class="border-b border-gray-100 bg-gradient-to-r from-indigo-50/80 via-white to-white px-5 py-5 sm:px-6">
        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-indigo-600">My Exams</p>
        <h1 class="mt-1 text-2xl font-bold text-gray-900 sm:text-3xl">{{ $examHeading }}</h1>
        <p class="mt-1 text-sm text-gray-500">{{ $examSubheading }}</p>
    </div>

    <nav class="flex gap-1 overflow-x-auto border-b border-gray-100 bg-gray-50/70 p-2 sm:px-4 [-ms-overflow-style:none] [scrollbar-width:none] [&::-webkit-scrollbar]:hidden" aria-label="Exam sections">
        @foreach($tabs as $tab)
            @php $isActive = request()->routeIs($tab['route']); @endphp
            <a href="{{ Route::has($tab['route']) ? route($tab['route']) : '#' }}"
                class="group min-w-[7.5rem] flex-1 shrink-0 rounded-2xl border px-3 py-2.5 transition-all sm:min-w-[11rem] sm:px-4 sm:py-3"
                @class([
                    'border-indigo-200 bg-white text-indigo-700 shadow-sm ring-1 ring-indigo-100' => $isActive,
                    'border-transparent text-gray-600 hover:border-gray-200 hover:bg-white hover:text-gray-900' => ! $isActive,
                ])>
                <span class="flex items-center gap-2 text-sm font-semibold">
                    <i class="bi {{ $tab['icon'] }} {{ $isActive ? 'text-indigo-600' : 'text-gray-400 group-hover:text-indigo-500' }}"></i>
                    {{ $tab['label'] }}
                </span>
                <span class="mt-1 hidden text-xs sm:block {{ $isActive ? 'text-indigo-600/80' : 'text-gray-400' }}">
                    {{ $tab['description'] }}
                </span>
            </a>
        @endforeach
    </nav>
</div>
