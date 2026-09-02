{{--
  Single Options dropdown for an exam row.
  Props: $exam, optional $align ('right'|'left')
--}}
@php
    $now = now();
    $isLive = $exam->schedule && $now->between($exam->schedule->start_at, $exam->schedule->end_at);
    $ready = ($exam->exam_type === 'mock' || $exam->schedule) && $exam->hasQuestionsConfigured();
    $align = $align ?? 'right';
    $item = 'flex w-full items-center gap-2 px-3 py-2 text-left text-sm text-gray-700 hover:bg-slate-50';
@endphp

<div class="relative inline-block text-left" x-data="{ open: false }" @keydown.escape.window="open = false">
    <button
        type="button"
        @click="open = !open"
        class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-medium text-gray-700 shadow-sm hover:bg-gray-50"
        :aria-expanded="open.toString()"
        aria-haspopup="true"
    >
        Options
        <i class="bi bi-chevron-down text-[10px] text-gray-400" :class="open && 'rotate-180'"></i>
    </button>

    <div
        x-show="open"
        x-cloak
        @click.outside="open = false"
        x-transition.origin.top.right
        class="absolute z-30 mt-1 w-44 rounded-xl border border-gray-200 bg-white py-1 shadow-lg {{ $align === 'left' ? 'left-0 origin-top-left' : 'right-0 origin-top-right' }}"
        role="menu"
    >
        @if($exam->status === 'draft')
            <a href="{{ route('admin.exams.setup', $exam->id) }}" class="{{ $item }}" role="menuitem">
                Continue Setup
            </a>
            @if($ready)
                <form method="POST" action="{{ route('admin.exams.publish', $exam->id) }}" data-confirm="Publish this exam?" data-confirm-ok="Publish">
                    @csrf
                    <button type="submit" class="{{ $item }} text-green-700" role="menuitem">Publish</button>
                </form>
            @else
                <span class="flex w-full cursor-not-allowed items-center gap-2 px-3 py-2 text-left text-sm text-amber-700" title="Add questions and schedule before publishing">
                    Not ready
                </span>
            @endif
        @endif

        @if($exam->status === 'published' && $isLive)
            <a href="{{ route('admin.exams.monitor', $exam->id) }}" class="{{ $item }}" role="menuitem">
                Monitor
            </a>
        @endif

        <a href="{{ route('admin.exams.show', $exam->id) }}" class="{{ $item }}" role="menuitem">
            View
        </a>

        @if(auth('admin')->user()->role === 'school_admin')
            <a href="{{ route('admin.exams.monitor-blocks.index', $exam->id) }}" class="{{ $item }}" role="menuitem">
                Blocks
            </a>
        @endif

        @if($exam->status !== 'closed')
            <a href="{{ route('admin.exams.edit', $exam->id) }}" class="{{ $item }}" role="menuitem">
                Edit
            </a>
            @if($exam->exam_type !== 'mock')
                <a href="{{ route('admin.exams.reschedule', $exam->id) }}" class="{{ $item }}" role="menuitem">
                    {{ $exam->schedule ? 'Reschedule' : 'Set schedule' }}
                </a>
            @endif
        @endif

        @if($exam->status === 'published')
            <form method="POST" action="{{ route('admin.exams.close', $exam->id) }}" data-confirm="Close this exam?" data-confirm-danger data-confirm-ok="Close">
                @csrf
                <button type="submit" class="{{ $item }} text-red-600" role="menuitem">Close</button>
            </form>
        @endif
    </div>
</div>
