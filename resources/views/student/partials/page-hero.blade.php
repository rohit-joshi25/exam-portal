@php
    $badge = $badge ?? 'Student Portal';
    $title = $title ?? '';
    $description = $description ?? '';
    $icon = $icon ?? 'bi-mortarboard';
@endphp

<section class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-blue-900 p-6 text-white shadow-xl sm:p-8">
    <div class="absolute inset-0 bg-[radial-gradient(circle_at_top_right,rgba(96,165,250,0.16),transparent_40%)]"></div>
    <div class="relative z-10 flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
        <div class="max-w-3xl">
            <div class="mb-3 inline-flex items-center gap-2 rounded-full border border-white/10 bg-white/10 px-3 py-1 text-xs font-semibold uppercase tracking-[0.2em] text-blue-100">
                <i class="bi {{ $icon }}"></i>
                {{ $badge }}
            </div>
            <h1 class="text-3xl font-black tracking-tight sm:text-4xl">{{ $title }}</h1>
            @if($description)
                <p class="mt-3 text-sm leading-relaxed text-blue-100/90 sm:text-base">{{ $description }}</p>
            @endif
        </div>
        @isset($actions)
            <div class="flex flex-wrap gap-3">
                {{ $actions }}
            </div>
        @endisset
    </div>
    @isset($stats)
        <div class="relative z-10 mt-6 grid grid-cols-2 gap-3 sm:grid-cols-4 sm:gap-4 lg:max-w-xl">
            @foreach($stats as $stat)
                <div class="rounded-2xl border border-white/10 bg-white/10 px-4 py-3 backdrop-blur-sm">
                    <p class="text-[10px] font-semibold uppercase tracking-wide text-blue-200/80">{{ $stat['label'] }}</p>
                    <p class="mt-1 text-xl font-bold {{ $stat['class'] ?? 'text-white' }}">{{ $stat['value'] }}</p>
                </div>
            @endforeach
        </div>
    @endisset
</section>
