@php
    $score = (int) ($health['score'] ?? 0);
    $band = $health['band'] ?? '—';
    $bandClass = $health['band_class'] ?? 'bg-gray-100 text-gray-700 ring-gray-500/20';
    $size = $size ?? 'md';
    $ring = match ($size) {
        'lg' => 'h-20 w-20 text-2xl',
        'sm' => 'h-10 w-10 text-sm',
        default => 'h-14 w-14 text-lg',
    };
@endphp
<div class="inline-flex flex-col items-center gap-1">
    <div class="flex {{ $ring }} items-center justify-center rounded-full font-bold ring-2 ring-inset {{ $bandClass }}">
        {{ $score }}
    </div>
    @if($showLabel ?? true)
        <span class="text-xs font-semibold text-gray-600">{{ $band }}</span>
    @endif
</div>
