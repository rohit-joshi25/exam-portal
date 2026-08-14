{{--
  Live countdown to exam start when the window opens within 24 hours.
  Props: $startAt (Carbon|string), optional $compact (bool), $alignEnd (bool), $variant (blocks|inline)
--}}
@php
    $tz = config('app.timezone', 'Asia/Kolkata');
    $start = $startAt instanceof \Carbon\CarbonInterface
        ? $startAt->copy()->timezone($tz)
        : \Carbon\Carbon::parse($startAt)->timezone($tz);
    $secondsUntil = max(0, $start->getTimestamp() - now()->getTimestamp());
    $withinDay = $secondsUntil > 0 && $secondsUntil <= 86400;
    $compact = (bool) ($compact ?? false);
    $alignEnd = (bool) ($alignEnd ?? $compact);
    $variant = $variant ?? 'blocks';
    $initH = intdiv($secondsUntil, 3600);
    $initM = intdiv($secondsUntil % 3600, 60);
    $initS = $secondsUntil % 60;
    $initLabel = $initH > 0
        ? sprintf('%02d:%02d:%02d', $initH, $initM, $initS)
        : sprintf('%02d:%02d', $initM, $initS);
    if ($secondsUntil <= 300) {
        $initHuman = $initM > 0
            ? $initM.'m '.str_pad((string) $initS, 2, '0', STR_PAD_LEFT).'s'
            : $initS.'s';
    } elseif ($initH > 0) {
        $initHuman = $initM > 0 ? $initH.'h '.$initM.'m' : $initH.'h';
    } else {
        $initHuman = max(1, $initM).'m';
    }
@endphp

@if($withinDay)
    @if($variant === 'caption')
        <div
            x-data="examStartCountdown({{ (int) $start->getTimestamp() }})"
            x-init="tick()"
            class="text-[11px] font-medium leading-tight"
            :class="urgent ? 'text-rose-600' : 'text-amber-700'"
            role="timer"
            aria-live="polite"
            :aria-label="'Exam starts in ' + human"
        >
            Starts in <span x-text="human">{{ $initHuman }}</span>
        </div>
    @elseif($variant === 'plain')
        <p
            x-data="examStartCountdown({{ (int) $start->getTimestamp() }})"
            x-init="tick()"
            class="mt-0.5 text-xs"
            :class="urgent ? 'text-rose-600' : 'text-gray-500'"
            role="timer"
            aria-live="polite"
            :aria-label="'Exam starts in ' + label"
        >
            <span x-text="urgent ? 'Starting soon' : 'Starts in'">Starts in</span>
            <span class="font-mono font-semibold tabular-nums" :class="urgent ? 'text-rose-700' : 'text-gray-700'" x-text="label">{{ $initLabel }}</span>
        </p>
    @elseif($variant === 'inline')
        <span
            x-data="examStartCountdown({{ (int) $start->getTimestamp() }})"
            x-init="tick()"
            class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 ring-1"
            :class="urgent
                ? 'bg-rose-50 text-rose-700 ring-rose-200'
                : 'bg-indigo-50 text-indigo-700 ring-indigo-100'"
            role="timer"
            aria-live="polite"
            :aria-label="'Exam starts in ' + label"
        >
            <i class="bi bi-hourglass-split text-[11px] leading-none" :class="urgent && 'animate-pulse'"></i>
            <span class="text-[10px] font-semibold uppercase tracking-wide" x-text="urgent ? 'Soon' : 'Starts in'">Starts in</span>
            <span class="font-mono text-xs font-bold tabular-nums tracking-tight" x-text="label">{{ $initLabel }}</span>
        </span>
    @else
        <div
            x-data="examStartCountdown({{ (int) $start->getTimestamp() }})"
            x-init="tick()"
            class="{{ $compact ? 'inline-flex flex-col gap-1.5 '.($alignEnd ? 'items-end' : 'items-start') : 'inline-flex flex-col items-stretch gap-2' }}"
            role="timer"
            aria-live="polite"
            :aria-label="'Exam starts in ' + label"
        >
            <div class="inline-flex items-center gap-1.5 {{ $compact ? '' : 'justify-center' }}">
                <span
                    class="inline-flex h-5 w-5 items-center justify-center rounded-full"
                    :class="urgent ? 'bg-rose-100 text-rose-600' : 'bg-indigo-100 text-indigo-600'"
                >
                    <i class="bi bi-hourglass-split text-[10px]" :class="urgent && 'animate-pulse'"></i>
                </span>
                <span
                    class="text-[10px] font-bold uppercase tracking-[0.14em]"
                    :class="urgent ? 'text-rose-600' : 'text-indigo-600'"
                    x-text="urgent ? 'Starting soon' : 'Starts in'"
                >Starts in</span>
            </div>

            <div
                class="inline-flex items-center rounded-2xl border p-1.5 shadow-sm"
                :class="urgent
                    ? 'border-rose-200 bg-gradient-to-b from-rose-50 to-white'
                    : 'border-indigo-100 bg-gradient-to-b from-indigo-50 to-white'"
            >
                <template x-if="showHours">
                    <div class="contents">
                        <div class="flex min-w-[2.35rem] flex-col items-center px-1.5 py-0.5 sm:min-w-[2.6rem]">
                            <span
                                class="font-mono text-base font-bold leading-none tabular-nums tracking-tight sm:text-lg"
                                :class="urgent ? 'text-rose-700' : 'text-slate-800'"
                                x-text="hh"
                            >{{ str_pad((string) $initH, 2, '0', STR_PAD_LEFT) }}</span>
                            <span class="mt-1 text-[9px] font-semibold uppercase tracking-wider text-slate-400">Hrs</span>
                        </div>
                        <span
                            class="pb-3 font-mono text-sm font-bold leading-none"
                            :class="urgent ? 'text-rose-300' : 'text-indigo-200'"
                        >:</span>
                    </div>
                </template>

                <div class="flex min-w-[2.35rem] flex-col items-center px-1.5 py-0.5 sm:min-w-[2.6rem]">
                    <span
                        class="font-mono text-base font-bold leading-none tabular-nums tracking-tight sm:text-lg"
                        :class="urgent ? 'text-rose-700' : 'text-slate-800'"
                        x-text="mm"
                    >{{ str_pad((string) $initM, 2, '0', STR_PAD_LEFT) }}</span>
                    <span class="mt-1 text-[9px] font-semibold uppercase tracking-wider text-slate-400">Min</span>
                </div>
                <span
                    class="pb-3 font-mono text-sm font-bold leading-none"
                    :class="urgent ? 'text-rose-300 animate-pulse' : 'text-indigo-200'"
                >:</span>
                <div class="flex min-w-[2.35rem] flex-col items-center px-1.5 py-0.5 sm:min-w-[2.6rem]">
                    <span
                        class="font-mono text-base font-bold leading-none tabular-nums tracking-tight sm:text-lg"
                        :class="urgent ? 'text-rose-700' : 'text-slate-800'"
                        x-text="ss"
                    >{{ str_pad((string) $initS, 2, '0', STR_PAD_LEFT) }}</span>
                    <span class="mt-1 text-[9px] font-semibold uppercase tracking-wider text-slate-400">Sec</span>
                </div>
            </div>
        </div>
    @endif
@endif
