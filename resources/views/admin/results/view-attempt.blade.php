@extends('layouts.admin')
@section('title', 'Check Paper')

@section('content')
@php
    $status = strtolower((string) ($attempt->approval_status ?? 'pending'));
    $badge = match ($status) {
        'approved' => ['label' => 'Approved', 'class' => 'bg-emerald-100 text-emerald-800'],
        'rejected' => ['label' => 'Rejected', 'class' => 'bg-red-100 text-red-800'],
        default => ['label' => 'Pending review', 'class' => 'bg-amber-100 text-amber-800'],
    };
@endphp
<div class="max-w-5xl mx-auto" x-data="{ score: {{ (float) ($attempt->score ?? 0) }} }">
    <div class="mb-4">
        <a href="{{ route('admin.results.attempts', ['class' => $attempt->exam->class ?? null]) }}"
           class="text-xs font-medium text-blue-600 hover:text-blue-700">← Manual Checking</a>
        <h1 class="mt-1 text-2xl font-bold text-gray-900">Check paper</h1>
    </div>

    @include('admin.results.partials.evaluation-nav')

    @if(session('success'))
        <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ session('error') }}</div>
    @endif

    <div class="mb-5 rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <p class="text-xs uppercase tracking-wide text-gray-400">Student</p>
                <p class="mt-1 font-semibold text-gray-900">{{ $attempt->user->name ?? '—' }}</p>
                <p class="text-xs text-gray-500">{{ $attempt->user->roll_no ?? $attempt->user->email ?? '' }}</p>
            </div>
            <div>
                <p class="text-xs uppercase tracking-wide text-gray-400">Exam</p>
                <p class="mt-1 font-semibold text-gray-900">{{ $attempt->exam->title ?? '—' }}</p>
                <p class="text-xs text-gray-500">Class {{ $attempt->exam->class ?? '—' }} · {{ $attempt->exam->subject ?? '' }}</p>
            </div>
            <div>
                <p class="text-xs uppercase tracking-wide text-gray-400">Score</p>
                <p class="mt-1 text-xl font-bold text-gray-900">
                    <span x-text="score"></span>@if($attempt->exam?->total_marks)<span class="text-sm font-medium text-gray-500"> / {{ $attempt->exam->total_marks }}</span>@endif
                </p>
                <p class="text-xs text-gray-500">{{ $checkedCount }}/{{ $answerCount }} answers verified</p>
            </div>
            <div>
                <p class="text-xs uppercase tracking-wide text-gray-400">Status</p>
                <span class="mt-1 inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $badge['class'] }}">{{ $badge['label'] }}</span>
                <p class="mt-1 text-xs text-gray-500">Submitted {{ optional($attempt->submitted_at)->format('d M Y H:i') ?? '—' }}</p>
            </div>
        </div>
    </div>

    @if($questions->isEmpty())
        <div class="rounded-xl border border-dashed border-gray-300 bg-white px-6 py-16 text-center text-gray-500">
            No questions found for this attempt.
        </div>
    @else
        <div class="space-y-4">
            @foreach ($questions as $index => $question)
                @php
                    $studentAnswer = $attempt->answers->firstWhere('question_id', $question->id);
                    $selectedOption = $studentAnswer->selected_option ?? null;
                    $correctOption = strtoupper((string) ($question->correct_option ?? ''));
                    $isCorrectAnswer = $selectedOption && strtoupper((string) $selectedOption) === $correctOption;
                    $type = strtolower((string) ($question->type ?? 'mcq'));
                @endphp

                <article class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0 flex-1">
                            <div class="mb-2 flex flex-wrap items-center gap-2">
                                <span class="inline-flex h-7 min-w-7 items-center justify-center rounded-lg bg-slate-900 px-2 text-xs font-bold text-white">Q{{ $index + 1 }}</span>
                                <span class="text-xs text-gray-500">{{ $question->marks }} mark{{ $question->marks == 1 ? '' : 's' }}</span>
                                @if(!$studentAnswer)
                                    <span class="rounded-full bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-600">Not answered</span>
                                @elseif($selectedOption)
                                    <span class="rounded-full bg-blue-50 px-2 py-0.5 text-xs font-medium text-blue-700">Answered: {{ strtoupper($selectedOption) }}</span>
                                @endif
                            </div>
                            <p class="text-sm font-medium text-gray-900 whitespace-pre-wrap">{{ $question->question_text }}</p>
                            @if(!empty($question->question_image))
                                <img src="{{ public_storage_url($question->question_image) }}" alt="Question"
                                     class="mt-3 max-h-56 max-w-full rounded-lg border border-gray-200 object-contain bg-white">
                            @endif
                        </div>

                        @if ($studentAnswer)
                            <div class="check-buttons flex shrink-0 gap-2">
                                @if ((int) ($studentAnswer->admin_checked ?? 0) === 0)
                                    <button type="button" class="mark-correct rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-700"
                                            data-id="{{ $studentAnswer->id }}">Correct</button>
                                    <button type="button" class="mark-wrong rounded-lg bg-red-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-red-700"
                                            data-id="{{ $studentAnswer->id }}">Wrong</button>
                                @elseif ((int) ($studentAnswer->is_correct ?? 0) === 1)
                                    <span class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white">Verified correct</span>
                                @else
                                    <span class="rounded-lg bg-red-600 px-3 py-1.5 text-xs font-semibold text-white">Verified wrong</span>
                                @endif
                            </div>
                        @endif
                    </div>

                    @if(in_array($type, ['mcq', 'true_false', 'msq', ''], true) || filled($question->option_a) || filled($question->option_a_image))
                        <div class="mt-4 grid gap-2">
                            @foreach (['A', 'B', 'C', 'D'] as $option)
                                @php
                                    $optionText = $question->{'option_' . strtolower($option)};
                                    $optionImage = $question->{'option_' . strtolower($option) . '_image'};
                                    $isStudent = strtoupper((string) $selectedOption) === $option;
                                    $isCorrect = $correctOption === $option;
                                    $optClass = 'bg-gray-50 border-gray-200 text-gray-700';
                                    if ($isStudent && $isCorrect) $optClass = 'bg-emerald-100 border-emerald-500 text-emerald-900';
                                    elseif ($isStudent && !$isCorrect) $optClass = 'bg-red-100 border-red-500 text-red-900';
                                    elseif (!$isStudent && $isCorrect) $optClass = 'bg-emerald-50 border-emerald-300 text-emerald-800';
                                @endphp
                                @if(filled($optionText) || filled($optionImage))
                                    <div class="rounded-lg border px-3 py-2.5 text-sm {{ $optClass }}">
                                        <span class="font-semibold">{{ $option }}.</span> {{ $optionText }}
                                        @if($isStudent)<span class="ml-2 text-xs font-bold">(Student)</span>@endif
                                        @if($isCorrect && !$isStudent)<span class="ml-2 text-xs font-bold">(Correct)</span>@endif
                                        @if(filled($optionImage))
                                            <img src="{{ public_storage_url($optionImage) }}" alt="Option {{ $option }}"
                                                 class="mt-2 max-h-40 max-w-full rounded-md border border-white/80 object-contain bg-white">
                                        @endif
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    @endif
                </article>
            @endforeach
        </div>
    @endif

    @if($status === 'pending')
        <div class="mt-6 flex flex-wrap gap-2">
            <form action="{{ route('admin.results.approve', $attempt->id) }}" method="POST" data-confirm="Approve this result?" data-confirm-ok="Approve">
                @csrf
                <button type="submit" class="rounded-lg bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700">Approve result</button>
            </form>
            <form action="{{ route('admin.results.reject', $attempt->id) }}" method="POST" data-confirm="Reject this result?" data-confirm-danger data-confirm-ok="Reject">
                @csrf
                <button type="submit" class="rounded-lg bg-red-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-red-700">Reject result</button>
            </form>
        </div>
    @endif
</div>
@endsection

@push('script')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const csrf = '{{ csrf_token() }}';
    const root = document.querySelector('[x-data]');

    function wire(selector, urlTemplate, html) {
        document.querySelectorAll(selector).forEach(btn => {
            btn.addEventListener('click', function () {
                const id = this.dataset.id;
                const wrapper = this.closest('.check-buttons');
                fetch(urlTemplate.replace(':id', id), {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrf,
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    }
                })
                .then(res => res.json())
                .then(data => {
                    wrapper.innerHTML = html;
                    if (data.score !== undefined && root && root._x_dataStack) {
                        root._x_dataStack[0].score = data.score;
                    } else if (data.score !== undefined) {
                        const scoreEl = document.querySelector('[x-text="score"]');
                        if (scoreEl) scoreEl.textContent = data.score;
                    }
                })
                .catch(err => console.error(err));
            });
        });
    }

    wire('.mark-correct', '/admin/answer/:id/correct',
        '<span class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white">Verified correct</span>');
    wire('.mark-wrong', '/admin/answer/:id/wrong',
        '<span class="rounded-lg bg-red-600 px-3 py-1.5 text-xs font-semibold text-white">Verified wrong</span>');
});
</script>
@endpush
