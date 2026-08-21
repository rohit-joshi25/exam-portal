@php
    $examControlNav = [
        ['route' => 'superadmin.exams.index', 'label' => 'All Exams', 'match' => ['superadmin.exams.index', 'superadmin.exams.show', 'superadmin.exams.monitor', 'superadmin.exams.monitor-blocks.*']],
        ['route' => 'superadmin.exams.violation-summary', 'label' => 'Violations', 'match' => 'superadmin.exams.violation-summary'],
    ];
@endphp
<nav class="mb-5 flex flex-wrap gap-2" aria-label="Exam Control">
    @foreach($examControlNav as $item)
        @php $active = request()->routeIs($item['match']); @endphp
        <a href="{{ route($item['route']) }}"
           class="inline-flex items-center rounded-full px-3 py-1.5 text-xs font-semibold {{ $active ? 'bg-slate-900 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
            {{ $item['label'] }}
        </a>
    @endforeach
</nav>
