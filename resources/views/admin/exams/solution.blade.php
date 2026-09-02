@extends('layouts.admin')

@section('title', $exam->title.' — Solution')

@section('content')
@php
    $optionKeys = ['A', 'B', 'C', 'D'];
@endphp
<div class="max-w-5xl mx-auto" x-data="{ jump: '' }">
    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <a href="{{ route('admin.exams.practice.solutions') }}" class="text-xs font-medium text-blue-600 hover:text-blue-700">← Solution View</a>
            <h1 class="mt-1 text-2xl font-bold text-gray-900">{{ $exam->title }}</h1>
            <p class="mt-1 text-sm text-gray-500">
                Answer key
                @if($exam->class) · Class {{ $exam->class }} @endif
                @if($exam->subject) · {{ $exam->subject }} @endif
                · {{ $questions->count() }} question{{ $questions->count() === 1 ? '' : 's' }}
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.exams.practice') }}"
               class="inline-flex items-center rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                Practice list
            </a>
            <a href="{{ route('admin.exams.setup', ['id' => $exam->id, 'step' => 'questions']) }}"
               class="inline-flex items-center rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                Edit questions
            </a>
            <button type="button" onclick="window.print()"
                    class="inline-flex items-center rounded-lg bg-slate-900 px-3 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                Print
            </button>
        </div>
    </div>

    @if(!empty($setCodes))
        <div class="mb-5 flex flex-wrap gap-2">
            <a href="{{ route('admin.exams.solution', $exam->id) }}"
               class="inline-flex rounded-full px-3 py-1.5 text-xs font-semibold {{ empty($activeSet) ? 'bg-slate-900 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
                All sets
            </a>
            @foreach($setCodes as $code)
                <a href="{{ route('admin.exams.solution', ['exam' => $exam->id, 'set' => $code]) }}"
                   class="inline-flex rounded-full px-3 py-1.5 text-xs font-semibold {{ ($activeSet ?? null) === $code ? 'bg-slate-900 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
                    Set {{ $code }}
                </a>
            @endforeach
        </div>
    @endif

    @if(($missingCount ?? 0) > 0)
        <div class="mb-5 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            {{ $missingCount }} question{{ $missingCount === 1 ? '' : 's' }} referenced by this exam could not be loaded (deleted or inaccessible).
        </div>
    @endif

    @if($questions->isEmpty())
        <div class="rounded-xl border border-dashed border-gray-300 bg-white px-6 py-16 text-center">
            <p class="text-base font-semibold text-gray-800">No questions attached</p>
            <p class="mt-2 text-sm text-gray-500">This practice exam has no answer key yet. Attach questions in exam setup.</p>
            <a href="{{ route('admin.exams.setup', ['id' => $exam->id, 'step' => 'questions']) }}"
               class="mt-4 inline-flex items-center rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                Attach questions
            </a>
        </div>
    @else
        <div class="mb-5 flex flex-wrap gap-2 rounded-xl border border-gray-200 bg-white p-3 shadow-sm print:hidden">
            <span class="self-center px-1 text-xs font-medium text-gray-500">Jump to</span>
            @foreach($questions as $index => $question)
                <a href="#q-{{ $question->id }}"
                   class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-gray-200 text-xs font-semibold text-gray-700 hover:bg-slate-900 hover:text-white hover:border-slate-900">
                    {{ $index + 1 }}
                </a>
            @endforeach
        </div>

        <div class="space-y-4">
            @foreach($questions as $index => $question)
                @php
                    $correct = strtoupper((string) ($question->correct_option ?? ''));
                    $type = strtolower((string) ($question->type ?? 'mcq'));
                    $options = [
                        'A' => $question->option_a,
                        'B' => $question->option_b,
                        'C' => $question->option_c,
                        'D' => $question->option_d,
                    ];
                    $optionImages = [
                        'A' => $question->option_a_image,
                        'B' => $question->option_b_image,
                        'C' => $question->option_c_image,
                        'D' => $question->option_d_image,
                    ];
                @endphp
                <article id="q-{{ $question->id }}" class="scroll-mt-24 rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="inline-flex h-7 min-w-7 items-center justify-center rounded-lg bg-slate-900 px-2 text-xs font-bold text-white">Q{{ $index + 1 }}</span>
                            @if($question->marks)
                                <span class="rounded-full bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-600">{{ $question->marks }} mark{{ $question->marks == 1 ? '' : 's' }}</span>
                            @endif
                            @if($question->difficulty)
                                <span class="rounded-full bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-600">{{ ucfirst($question->difficulty) }}</span>
                            @endif
                            @if($question->topic)
                                <span class="rounded-full bg-blue-50 px-2 py-0.5 text-xs font-medium text-blue-700">{{ $question->topic }}</span>
                            @endif
                        </div>
                        @if($correct !== '')
                            <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-800 ring-1 ring-inset ring-emerald-600/20">
                                Correct: {{ $correct }}
                            </span>
                        @endif
                    </div>

                    @if(filled($question->passage))
                        <div class="mt-3 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-700 whitespace-pre-wrap">{{ $question->passage }}</div>
                    @endif

                    <p class="mt-3 text-sm font-medium text-gray-900 whitespace-pre-wrap">{{ $question->question_text }}</p>
                    @if(filled($question->question_text_hi))
                        <p class="mt-1 text-sm text-gray-600 whitespace-pre-wrap">{{ $question->question_text_hi }}</p>
                    @endif
                    @if(!empty($question->question_image))
                        <img src="{{ public_storage_url($question->question_image) }}" alt="Question"
                             class="mt-3 max-h-56 max-w-full rounded-lg border border-gray-200 object-contain bg-white">
                    @endif

                    @if(in_array($type, ['mcq', 'true_false', 'msq', ''], true) || collect($options)->filter()->isNotEmpty() || collect($optionImages)->filter()->isNotEmpty())
                        <ul class="mt-4 space-y-2">
                            @foreach($options as $key => $option)
                                @if(!filled($option) && empty($optionImages[$key]))
                                    @continue
                                @endif
                                @php $isCorrect = $correct === $key; @endphp
                                <li class="rounded-lg border px-3 py-2.5 text-sm {{ $isCorrect ? 'border-emerald-300 bg-emerald-50 text-emerald-900' : 'border-gray-200 bg-gray-50 text-gray-700' }}">
                                    <div class="flex items-start justify-between gap-3">
                                        <span><span class="font-semibold">{{ $key }}.</span> {{ $option }}</span>
                                        @if($isCorrect)
                                            <span class="shrink-0 text-xs font-bold text-emerald-700">Correct</span>
                                        @endif
                                    </div>
                                    @if(!empty($optionImages[$key]))
                                        <img src="{{ public_storage_url($optionImages[$key]) }}" alt="Option {{ $key }}"
                                             class="mt-2 max-h-40 max-w-full rounded-md border border-white/70 object-contain bg-white">
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @endif

                    @if(filled($question->explanation) || filled($question->explanation_hi))
                        <div class="mt-4 rounded-lg border border-blue-100 bg-blue-50 px-3 py-2.5">
                            <p class="text-xs font-semibold uppercase tracking-wide text-blue-700">Explanation</p>
                            @if(filled($question->explanation))
                                <p class="mt-1 text-sm text-blue-950 whitespace-pre-wrap">{{ $question->explanation }}</p>
                            @endif
                            @if(filled($question->explanation_hi))
                                <p class="mt-1 text-sm text-blue-900 whitespace-pre-wrap">{{ $question->explanation_hi }}</p>
                            @endif
                        </div>
                    @endif
                </article>
            @endforeach
        </div>
    @endif
</div>

<style>
@media print {
    .sidebar, nav, header, .print\:hidden, button { display: none !important; }
    body { background: white !important; }
}
</style>
@endsection
