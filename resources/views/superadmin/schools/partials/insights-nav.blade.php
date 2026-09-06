@php
    $insightsNav = [
        ['route' => 'superadmin.schools.analytics', 'label' => 'Overview', 'match' => 'superadmin.schools.analytics'],
        ['route' => 'superadmin.schools.insights.olympiad', 'label' => 'Olympiad & Revenue', 'match' => 'superadmin.schools.insights.olympiad'],
        ['route' => 'superadmin.schools.insights.health', 'label' => 'Health & At-Risk', 'match' => 'superadmin.schools.insights.health'],
        ['route' => 'superadmin.schools.insights.integrity', 'label' => 'Integrity', 'match' => 'superadmin.schools.insights.integrity'],
        ['route' => 'superadmin.schools.insights.exam-usage', 'label' => 'Exam Usage', 'match' => 'superadmin.schools.insights.exam-usage'],
    ];
@endphp
<nav class="mb-5 flex flex-wrap gap-2" aria-label="Institution insights">
    @foreach($insightsNav as $item)
        @php $active = request()->routeIs($item['match']); @endphp
        <a href="{{ route($item['route']) }}"
           class="inline-flex items-center rounded-full px-3 py-1.5 text-xs font-semibold {{ $active ? 'bg-indigo-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
            {{ $item['label'] }}
        </a>
    @endforeach
</nav>
