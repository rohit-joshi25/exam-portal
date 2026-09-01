@extends('layouts.admin')

@section('title', 'Answer Key')

@section('content')
@include('admin.results.partials.evaluation-nav')

@php
    $questionTypes = \App\Models\Question::types();
    $autoKeyTypes = ['mcq', 'msq', 'true_false'];

    $formatOptionLabel = static function (array $option): string {
        $en = trim((string) ($option['text'] ?? ''));
        $hi = trim((string) ($option['text_hi'] ?? ''));
        $parts = array_values(array_filter([$en, $hi], fn ($v) => $v !== ''));
        if ($parts !== []) {
            return implode(' · ', $parts);
        }
        if (filled($option['image'] ?? null)) {
            return 'Image option';
        }

        return '—';
    };

    $optionsForQuestion = static function (array $q) use ($autoKeyTypes): array {
        $type = (string) ($q['type'] ?? 'mcq');
        if (! in_array($type, $autoKeyTypes, true)) {
            return [];
        }

        $options = collect($q['options'] ?? [])
            ->filter(fn ($opt) => is_array($opt))
            ->values();

        if ($options->isNotEmpty()) {
            return $options->all();
        }

        if ($type === 'true_false') {
            return [
                ['id' => 'A', 'text' => 'True', 'text_hi' => 'सही'],
                ['id' => 'B', 'text' => 'False', 'text_hi' => 'गलत'],
            ];
        }

        return collect(['A', 'B', 'C', 'D'])
            ->map(fn (string $id) => ['id' => $id, 'text' => null, 'text_hi' => null, 'image' => null])
            ->all();
    };
@endphp

<div class="mx-auto max-w-6xl space-y-6">
    <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
        <h1 class="text-xl font-semibold text-gray-900">Upload answer key after exam</h1>
        <p class="mt-1 text-sm text-gray-500">
            For exams where correct answers are not shared before the test: set the key here, then re-evaluate submitted attempts.
        </p>

        <form method="GET" action="{{ route('admin.results.answer-key') }}" class="mt-5 flex flex-col gap-3 sm:flex-row sm:items-end">
            <div class="flex-1">
                <label class="mb-1 block text-sm font-medium text-gray-700">Exam</label>
                <select name="exam" required
                    class="w-full rounded-xl border border-gray-300 bg-gray-50 px-4 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    <option value="">Select exam</option>
                    @foreach($exams as $exam)
                        <option value="{{ $exam->id }}" @selected($examId === (int) $exam->id)>
                            #{{ $exam->id }} — {{ $exam->title }} ({{ $exam->class }} / {{ $exam->subject }})
                            @if($exam->defer_answer_key) · key after exam @endif
                            @if(!empty($exam->answer_key_uploaded_at)) · key uploaded @endif
                        </option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="rounded-xl bg-slate-900 px-5 py-2.5 text-sm font-medium text-white hover:bg-slate-800">
                Load questions
            </button>
        </form>
    </div>

    @if($examMeta)
        @php
            $autoScorableCount = $questions->filter(fn ($q) => in_array($q['type'] ?? 'mcq', $autoKeyTypes, true))->count();
        @endphp
        <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <h2 class="text-lg font-semibold text-gray-900">{{ $examMeta['title'] ?? 'Exam' }}</h2>
                    <p class="mt-1 text-sm text-gray-500">
                        {{ $examMeta['class'] ?? '' }} / {{ $examMeta['subject'] ?? '' }}
                        · {{ (int) ($examMeta['answer_key_count'] ?? 0) }}/{{ $autoScorableCount }} auto-scored keys set
                        @if($questions->count() !== $autoScorableCount)
                            · {{ $questions->count() - $autoScorableCount }} manual-check question(s)
                        @endif
                        @if(!empty($examMeta['answer_key_uploaded_at']))
                            · uploaded {{ \Illuminate\Support\Carbon::parse($examMeta['answer_key_uploaded_at'])->timezone('Asia/Kolkata')->format('d M Y, h:i A') }}
                        @endif
                    </p>
                </div>
                <form method="POST" action="{{ route('admin.results.answer-key.reevaluate', $examId) }}">
                    @csrf
                    <button type="submit" class="rounded-xl border border-amber-300 bg-amber-50 px-4 py-2 text-sm font-medium text-amber-800 hover:bg-amber-100"
                        data-confirm="Re-score all submitted attempts for this exam using the current answer key?">
                        Re-evaluate attempts
                    </button>
                </form>
            </div>

            @if($questions->isEmpty())
                <p class="mt-6 text-sm text-gray-500">No questions attached to this exam yet.</p>
            @else
                <div class="mt-5 rounded-xl border border-blue-100 bg-blue-50 px-4 py-3 text-sm text-blue-900">
                    <p class="font-medium">How option keys work</p>
                    <p class="mt-1 text-blue-800">
                        Pick the correct answer by its <strong>option text</strong> below — not just the letter.
                        Labels A, B, C, D are fixed in the question bank. If options are shuffled for students, they still submit using those same labels, so your key stays valid.
                    </p>
                </div>

                <form method="POST" action="{{ route('admin.results.answer-key.save', $examId) }}" class="mt-6 space-y-4">
                    @csrf
                    <div class="space-y-4">
                        @foreach($questions as $index => $q)
                            @php
                                $qid = (int) ($q['id'] ?? 0);
                                $type = (string) ($q['type'] ?? 'mcq');
                                $typeLabel = $questionTypes[$type] ?? ucfirst(str_replace('_', ' ', $type));
                                $isAutoScored = in_array($type, $autoKeyTypes, true);
                                $isMsq = $type === 'msq';
                                $options = $optionsForQuestion($q);
                                $selected = collect(explode(',', strtoupper((string) old('correct_option.'.$qid, $q['correct_option'] ?? ''))))
                                    ->filter()
                                    ->values()
                                    ->all();
                            @endphp
                            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                                <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="text-xs font-semibold uppercase tracking-wide text-gray-400">Q{{ $index + 1 }}</span>
                                            <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-700">{{ $typeLabel }}</span>
                                        </div>
                                        <p class="mt-2 font-medium text-gray-900">{{ $q['text'] ?? $q['text_hi'] ?? 'Question #'.$qid }}</p>
                                        @if(filled($q['text_hi'] ?? null) && filled($q['text'] ?? null))
                                            <p class="mt-1 text-sm text-gray-600">{{ $q['text_hi'] }}</p>
                                        @endif
                                        <p class="mt-1 text-xs text-gray-400">QID {{ $qid }} · {{ $q['marks'] ?? 1 }} mark(s)</p>
                                    </div>
                                </div>

                                @if(! $isAutoScored)
                                    <div class="mt-4 rounded-lg border border-amber-100 bg-amber-50 px-3 py-2.5 text-sm text-amber-900">
                                        <i class="bi bi-pencil-square mr-1"></i>
                                        Manual checking only — use <strong>Manual Checking</strong> to award marks. No auto answer key for this question type.
                                    </div>
                                @else
                                    <div class="mt-4 space-y-2">
                                        <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">
                                            {{ $isMsq ? 'Select all correct options' : 'Select the correct option' }}
                                        </p>
                                        @foreach($options as $option)
                                            @php
                                                $optId = strtoupper((string) ($option['id'] ?? ''));
                                                $label = $formatOptionLabel($option);
                                            @endphp
                                            <label class="flex cursor-pointer items-start gap-3 rounded-lg border px-3 py-2.5 transition-colors
                                                {{ in_array($optId, $selected, true) ? 'border-indigo-400 bg-indigo-50 ring-1 ring-indigo-300' : 'border-gray-200 hover:bg-gray-50' }}">
                                                @if($isMsq)
                                                    <input type="checkbox" name="correct_option[{{ $qid }}][]" value="{{ $optId }}"
                                                        @checked(in_array($optId, $selected, true))
                                                        class="mt-0.5 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                                                @else
                                                    <input type="radio" name="correct_option[{{ $qid }}]" value="{{ $optId }}"
                                                        @checked(in_array($optId, $selected, true))
                                                        class="mt-0.5 border-gray-300 text-indigo-600 focus:ring-indigo-500">
                                                @endif
                                                <span class="min-w-0 flex-1">
                                                    <span class="inline-flex items-center gap-2 text-sm font-semibold text-gray-800">
                                                        <span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-md bg-slate-900 text-xs font-bold text-white">{{ $optId }}</span>
                                                        <span class="break-words">{{ $label }}</span>
                                                    </span>
                                                </span>
                                            </label>
                                        @endforeach
                                        @if($type === 'true_false')
                                            <p class="text-[11px] text-gray-400">True/False uses options A (True) and B (False) only.</p>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>

                    <label class="flex items-center gap-2 text-sm text-gray-700">
                        <input type="checkbox" name="re_evaluate" value="1" checked class="rounded border-gray-300 text-indigo-600">
                        Re-evaluate all submitted attempts after saving
                    </label>

                    <div class="flex justify-end">
                        <button type="submit" class="rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-medium text-white hover:bg-indigo-700">
                            Save answer key
                        </button>
                    </div>
                </form>
            @endif
        </div>
    @endif
</div>
@endsection
