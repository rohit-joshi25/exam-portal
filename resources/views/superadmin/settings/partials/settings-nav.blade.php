@php
    $settingsNav = [
        ['route' => 'superadmin.settings.exam-rules', 'label' => 'Exam Rules'],
        ['route' => 'superadmin.settings.proctoring-settings', 'label' => 'Proctoring'],
        ['route' => 'superadmin.settings.camera-rules', 'label' => 'Camera'],
        ['route' => 'superadmin.settings.anti-cheat-settings', 'label' => 'Anti-Cheat'],
        ['route' => 'superadmin.settings.notification-templates', 'label' => 'Notifications'],
        ['route' => 'superadmin.settings.welcome-portal-links', 'label' => 'Portal Links'],
        ['route' => 'superadmin.settings.system', 'label' => 'General'],
    ];
@endphp
<nav class="mb-5 flex flex-wrap gap-2" aria-label="System Config">
    @foreach($settingsNav as $item)
        @php $active = request()->routeIs($item['route']); @endphp
        <a href="{{ route($item['route']) }}"
           class="inline-flex items-center rounded-full px-3 py-1.5 text-xs font-semibold {{ $active ? 'bg-slate-900 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
            {{ $item['label'] }}
        </a>
    @endforeach
</nav>
