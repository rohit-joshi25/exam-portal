@extends('layouts.admin')

@section('title', 'Answer Key')

@section('content')
@include('admin.results.partials.evaluation-nav')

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
        <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <h2 class="text-lg font-semibold text-gray-900">{{ $examMeta['title'] ?? 'Exam' }}</h2>
                    <p class="mt-1 text-sm text-gray-500">
                        {{ $examMeta['class'] ?? '' }} / {{ $examMeta['subject'] ?? '' }}
                        · {{ (int) ($examMeta['answer_key_count'] ?? 0) }}/{{ (int) ($examMeta['question_count'] ?? 0) }} keys set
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
                <form method="POST" action="{{ route('admin.results.answer-key.save', $examId) }}" class="mt-6 space-y-4">
                    @csrf
                    <div class="overflow-x-auto rounded-xl border border-gray-100">
                        <table class="min-w-full text-sm">
                            <thead class="bg-gray-50 text-xs uppercase text-gray-500">
                                <tr>
                                    <th class="px-4 py-3 text-left">#</th>
                                    <th class="px-4 py-3 text-left">Question</th>
                                    <th class="px-4 py-3 text-left">Correct</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y">
                                @foreach($questions as $index => $q)
                                    @php $qid = (int) ($q['id'] ?? 0); @endphp
                                    <tr class="align-top">
                                        <td class="px-4 py-3 text-gray-500">{{ $index + 1 }}</td>
                                        <td class="px-4 py-3">
                                            <div class="font-medium text-gray-800">{{ \Illuminate\Support\Str::limit($q['text'] ?? $q['text_hi'] ?? 'Question #'.$qid, 160) }}</div>
                                            <div class="mt-1 text-xs text-gray-400">
                                                QID {{ $qid }} · {{ $q['marks'] ?? 1 }} mark(s)
                                                @if(($q['type'] ?? '') === 'msq') · MSQ @endif
                                            </div>
                                        </td>
                                        <td class="px-4 py-3">
                                            @php
                                                $qid = (int) ($q['id'] ?? 0);
                                                $selected = collect(explode(',', strtoupper((string) old('correct_option.'.$qid, $q['correct_option'] ?? ''))))
                                                    ->filter()
                                                    ->values()
                                                    ->all();
                                                $isMsq = ($q['type'] ?? '') === 'msq';
                                            @endphp
                                            <div class="flex flex-wrap gap-2">
                                                @foreach(['A','B','C','D'] as $opt)
                                                    <label class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 px-2.5 py-1.5 text-sm">
                                                        @if($isMsq)
                                                            <input type="checkbox" name="correct_option[{{ $qid }}][]" value="{{ $opt }}"
                                                                @checked(in_array($opt, $selected, true))
                                                                class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                                                        @else
                                                            <input type="radio" name="correct_option[{{ $qid }}]" value="{{ $opt }}"
                                                                @checked(in_array($opt, $selected, true))
                                                                class="border-gray-300 text-indigo-600 focus:ring-indigo-500">
                                                        @endif
                                                        <span>{{ $opt }}</span>
                                                    </label>
                                                @endforeach
                                            </div>
                                            @if($isMsq)
                                                <p class="mt-1 text-[11px] text-gray-400">MSQ — select all correct</p>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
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
