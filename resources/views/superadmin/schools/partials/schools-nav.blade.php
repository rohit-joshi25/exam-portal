@php
    $schoolsNav = [
        ['route' => 'superadmin.schools.index', 'label' => 'All Institutions', 'match' => 'superadmin.schools.index'],
        ['route' => 'superadmin.schools.create', 'label' => 'Add Institution', 'match' => 'superadmin.schools.create'],
        ['route' => 'superadmin.schools.suspension', 'label' => 'Suspension', 'match' => 'superadmin.schools.suspension'],
        ['route' => 'superadmin.schools.analytics', 'label' => 'Analytics', 'match' => 'superadmin.schools.analytics*'],
    ];
@endphp
<nav class="mb-5 flex flex-wrap gap-2" aria-label="Institution Management">
    @foreach($schoolsNav as $item)
        @php $active = request()->routeIs($item['match']); @endphp
        <a href="{{ route($item['route']) }}"
           class="inline-flex items-center rounded-full px-3 py-1.5 text-xs font-semibold {{ $active ? 'bg-slate-900 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
            {{ $item['label'] }}
        </a>
    @endforeach
</nav>
