@props([
    'currentStep' => 1,
    'exam' => null,
])

@php
$steps = [
    1 => 'Academic',
    2 => 'Config',
    3 => 'Instructions',
    4 => 'Questions',
    5 => $exam && $exam->exam_type === 'mock' ? 'Launch' : 'Schedule',
];
$editUrl = $exam ? route('admin.exams.edit', $exam->id) : null;
$setupQuestionsUrl = $exam ? route('admin.exams.setup', ['id' => $exam->id, 'step' => 'questions']) : null;
$setupFinalUrl = $exam
    ? route('admin.exams.setup', ['id' => $exam->id, 'step' => $exam->exam_type === 'mock' ? 'launch' : 'schedule'])
    : null;
@endphp

<div class="admin-wizard-stepper exam-wizard-stepper mb-5">
    <ol class="flex w-full items-start">
        @foreach($steps as $step => $label)
            @php
                $isComplete = $currentStep > $step;
                $isActive = $currentStep === $step;
                $isLast = $loop->last;
                $href = match ($step) {
                    1, 2, 3 => ($exam && $isComplete) ? $editUrl : null,
                    4 => ($exam && $currentStep >= 4) ? $setupQuestionsUrl : null,
                    5 => ($exam && $currentStep >= 5 && !empty($exam->selected_questions)) ? $setupFinalUrl : null,
                    default => null,
                };
            @endphp
            <li class="flex flex-1 items-center {{ $isLast ? 'max-w-[4.5rem] sm:max-w-[5.5rem]' : '' }}">
                <div class="flex shrink-0 flex-col items-center">
                    @if($href && !$isActive)
                        <a href="{{ $href }}" class="admin-wizard-step is-complete no-underline" title="Go to {{ $label }}">
                            <i class="bi bi-check-lg"></i>
                        </a>
                    @else
                        <span @class([
                            'admin-wizard-step',
                            'is-active' => $isActive,
                            'is-complete' => $isComplete,
                            'is-pending' => !$isActive && !$isComplete,
                        ])>
                            @if($isComplete)
                                <i class="bi bi-check-lg"></i>
                            @else
                                {{ $step }}
                            @endif
                        </span>
                    @endif
                    <span @class([
                        'admin-wizard-step-label',
                        'is-active' => $isActive,
                        'is-complete' => $isComplete,
                    ])>{{ $label }}</span>
                </div>
                @if(!$isLast)
                    <div @class(['admin-wizard-step-line', 'is-active' => $isComplete])></div>
                @endif
            </li>
        @endforeach
    </ol>
</div>
