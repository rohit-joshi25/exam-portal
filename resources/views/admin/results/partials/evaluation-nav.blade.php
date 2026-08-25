@php
    $evaluationNav = [
        ['route' => 'admin.results.pending', 'label' => 'Auto Evaluation', 'match' => 'admin.results.pending'],
        ['route' => 'admin.results.answer-key', 'label' => 'Answer Key', 'match' => 'admin.results.answer-key'],
        ['route' => 'admin.results.attempts', 'label' => 'Manual Checking', 'match' => ['admin.results.attempts', 'admin.results.viewAttempt']],
        ['route' => 'admin.results.list', 'label' => 'Approved Results', 'match' => 'admin.results.list'],
    ];
@endphp
<nav class="mb-5 flex flex-wrap gap-2" aria-label="Evaluation">
    @foreach($evaluationNav as $item)
        @php $active = request()->routeIs($item['match']); @endphp
        <a href="{{ route($item['route']) }}"
           class="inline-flex items-center rounded-full px-3 py-1.5 text-xs font-semibold {{ $active ? 'bg-slate-900 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
            {{ $item['label'] }}
        </a>
    @endforeach
</nav>
