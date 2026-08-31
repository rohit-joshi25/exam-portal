@extends('layouts.admin')

@section('title', 'Edit Exam')

@section('breadcrumb')
    Home &gt; Exams &gt; <strong>Edit — {{ $exam->title }}</strong>
@endsection

@section('content')
@php
    $instructions = old('instructions', $exam->instructions ? json_decode($exam->instructions, true) : []);
    if (empty($instructions)) {
        $instructions = [''];
    }
    $attachedCount = count($attachedIds);
    $errorStep = 1;
    if ($errors->hasAny(['duration_minutes', 'pass_marks', 'negative_marks', 'result_release_mode'])) {
        $errorStep = 2;
    }
    if ($errors->has('instructions')) {
        $errorStep = 3;
    }
    $releaseMode = old('result_release_mode', $rules['result_release_mode'] ?? 'immediate');
    $isMock = $exam->exam_type === 'mock';
@endphp

<div class="mx-auto max-w-6xl" x-data="examEditForm()" x-cloak>
    {{-- Header --}}
    <div class="mb-6 flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <div class="mb-3 inline-flex items-center gap-2 rounded-full border border-[rgba(51,134,183,0.2)] bg-[#f0f7fb] px-3 py-1 text-xs font-semibold uppercase tracking-wide text-[var(--admin-sidebar-active)]">
                <i class="bi bi-pencil-square"></i>
                Edit Examination
            </div>
            <h1 class="text-2xl font-bold text-[#1e3a5f] sm:text-[1.75rem]">Edit Exam</h1>
            <p class="mt-1 text-sm text-gray-500">
                Class {{ $exam->class }} · {{ $exam->subject }} · <span class="capitalize">{{ $exam->status }}</span>
            </p>
        </div>

        <div class="grid grid-cols-3 gap-2 sm:gap-3">
            <div class="exam-create-stat-pill">
                <p class="exam-create-stat-pill__label">Duration</p>
                <p class="exam-create-stat-pill__value"><span x-text="duration || '—'">{{ $exam->duration_minutes }}</span><span class="text-xs font-medium text-gray-400"> min</span></p>
            </div>
            <div class="exam-create-stat-pill">
                <p class="exam-create-stat-pill__label">Attached</p>
                <p class="exam-create-stat-pill__value">{{ $attachedCount }}</p>
            </div>
            <div class="exam-create-stat-pill">
                <p class="exam-create-stat-pill__label">Marks</p>
                <p class="exam-create-stat-pill__value">{{ $exam->total_marks ?: '—' }}</p>
            </div>
        </div>
    </div>

    @if($exam->status === 'published')
        <div class="mb-5 flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            <i class="bi bi-exclamation-triangle mt-0.5 text-amber-600"></i>
            <div>
                <p class="font-semibold">Published exam</p>
                <p class="mt-0.5 text-amber-800">Changes to duration, questions, or rules may affect students currently taking this exam.</p>
            </div>
        </div>
    @endif

    @if($errors->any())
        <div class="mb-5 flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            <i class="bi bi-exclamation-circle-fill mt-0.5 text-red-600"></i>
            <div>
                <p class="font-semibold">Please fix the highlighted fields</p>
                <ul class="mt-1 list-inside list-disc text-red-700">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    <form method="POST" action="{{ route('admin.exams.update', $exam->id) }}" @submit="onSubmit">
        @csrf
        @method('PUT')

        <div class="grid gap-6 lg:grid-cols-[1fr_18rem]">
            <div class="min-w-0">
                {{-- Wizard stepper --}}
                <div class="admin-wizard-stepper exam-wizard-stepper mb-5">
                    <ol class="flex w-full items-start">
                        <li class="flex flex-1 items-center">
                            <div class="flex shrink-0 flex-col items-center">
                                <span class="admin-wizard-step" :class="{ 'is-active': currentStep === 1, 'is-complete': currentStep > 1 }">
                                    <template x-if="currentStep > 1"><i class="bi bi-check-lg"></i></template>
                                    <template x-if="currentStep <= 1"><span>1</span></template>
                                </span>
                                <span class="admin-wizard-step-label" :class="{ 'is-active': currentStep === 1, 'is-complete': currentStep > 1 }">Academic</span>
                            </div>
                            <div class="admin-wizard-step-line" :class="{ 'is-active': currentStep > 1 }"></div>
                        </li>
                        <li class="flex flex-1 items-center">
                            <div class="flex shrink-0 flex-col items-center">
                                <span class="admin-wizard-step" :class="{ 'is-active': currentStep === 2, 'is-complete': currentStep > 2 }">
                                    <template x-if="currentStep > 2"><i class="bi bi-check-lg"></i></template>
                                    <template x-if="currentStep <= 2"><span>2</span></template>
                                </span>
                                <span class="admin-wizard-step-label" :class="{ 'is-active': currentStep === 2, 'is-complete': currentStep > 2 }">Config</span>
                            </div>
                            <div class="admin-wizard-step-line" :class="{ 'is-active': currentStep > 2 }"></div>
                        </li>
                        <li class="flex flex-1 items-center">
                            <div class="flex shrink-0 flex-col items-center">
                                <span class="admin-wizard-step" :class="{ 'is-active': currentStep === 3, 'is-complete': currentStep > 3 }">
                                    <template x-if="currentStep > 3"><i class="bi bi-check-lg"></i></template>
                                    <template x-if="currentStep <= 3"><span>3</span></template>
                                </span>
                                <span class="admin-wizard-step-label" :class="{ 'is-active': currentStep === 3, 'is-complete': currentStep > 3 }">Instructions</span>
                            </div>
                            <div class="admin-wizard-step-line" :class="{ 'is-active': currentStep > 3 }"></div>
                        </li>
                        <li class="flex flex-1 items-center">
                            <div class="flex shrink-0 flex-col items-center">
                                <a href="{{ route('admin.exams.setup', ['id' => $exam->id, 'step' => 'questions']) }}"
                                    class="admin-wizard-step is-complete no-underline" title="Edit questions">
                                    <i class="bi bi-check-lg"></i>
                                </a>
                                <span class="admin-wizard-step-label is-complete">Questions</span>
                            </div>
                            <div class="admin-wizard-step-line is-active"></div>
                        </li>
                        <li class="flex flex-1 items-center max-w-[4.5rem] sm:max-w-[5.5rem]">
                            <div class="flex shrink-0 flex-col items-center">
                                @if($attachedCount > 0)
                                    <a href="{{ route('admin.exams.setup', ['id' => $exam->id, 'step' => $isMock ? 'launch' : 'schedule']) }}"
                                        @class([
                                            'admin-wizard-step no-underline',
                                            'is-complete' => $exam->schedule || ($isMock && $exam->status === 'published'),
                                            'is-pending' => !$exam->schedule && !($isMock && $exam->status === 'published'),
                                        ])
                                        title="{{ $isMock ? 'Launch' : 'Schedule' }}">
                                        @if($exam->schedule || ($isMock && $exam->status === 'published'))
                                            <i class="bi bi-check-lg"></i>
                                        @else
                                            <span>5</span>
                                        @endif
                                    </a>
                                @else
                                    <span class="admin-wizard-step is-pending"><span>5</span></span>
                                @endif
                                <span @class([
                                    'admin-wizard-step-label',
                                    'is-complete' => $exam->schedule || ($isMock && $exam->status === 'published'),
                                ])>{{ $isMock ? 'Launch' : 'Schedule' }}</span>
                            </div>
                        </li>
                    </ol>
                </div>

                {{-- Step 1: Academic --}}
                <div x-show="currentStep === 1" class="admin-form-card">
                    <div class="admin-form-card-header">
                        <div>
                            <h2 class="admin-form-card-title">Academic Information</h2>
                            <p class="mt-0.5 text-sm text-gray-500">Class and subject are locked after creation.</p>
                        </div>
                        <a href="{{ route('admin.exams.show', $exam->id) }}" class="admin-btn-outline !py-2">
                            <i class="bi bi-arrow-left"></i> Back
                        </a>
                    </div>

                    <section class="admin-form-section">
                        <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                            <div>
                                <label class="admin-form-label">Class / Grade</label>
                                <input type="text" value="{{ $exam->class }}" readonly class="admin-form-input !cursor-not-allowed !bg-gray-50 !text-gray-600">
                            </div>
                            <div>
                                <label class="admin-form-label">Subject</label>
                                <input type="text" value="{{ $exam->subject }}" readonly class="admin-form-input !cursor-not-allowed !bg-gray-50 !text-gray-600">
                            </div>

                            <div class="md:col-span-2">
                                <label for="title" class="admin-form-label">Exam Title<span class="required">*</span></label>
                                <input type="text" name="title" id="title" required x-model="title"
                                    value="{{ old('title', $exam->title) }}"
                                    class="admin-form-input @error('title') is-error @enderror">
                                @error('title')<p class="admin-form-error">{{ $message }}</p>@enderror
                            </div>

                            <div>
                                <label for="academic_session" class="admin-form-label">Academic Session<span class="required">*</span></label>
                                <input type="text" name="academic_session" id="academic_session" required x-model="academicSession"
                                    value="{{ old('academic_session', $exam->academic_session) }}"
                                    class="admin-form-input @error('academic_session') is-error @enderror">
                                @error('academic_session')<p class="admin-form-error">{{ $message }}</p>@enderror
                            </div>

                            <div class="md:col-span-2">
                                <label class="admin-form-label">Exam Type<span class="required">*</span></label>
                                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                                    @foreach([
                                        'term' => ['Term Exam', 'Scheduled assessment for a term', 'bi-journal-text'],
                                        'mock' => ['Mock Test', 'Practice exam — no schedule required', 'bi-lightning-charge'],
                                        'final' => ['Final Exam', 'End-of-session formal examination', 'bi-trophy'],
                                    ] as $value => [$label, $desc, $icon])
                                        <label class="exam-create-type-card" :class="{ 'is-selected': examType === '{{ $value }}' }">
                                            <input type="radio" name="exam_type" value="{{ $value }}" class="sr-only" x-model="examType" required
                                                @checked(old('exam_type', $exam->exam_type) === $value)>
                                            <div class="exam-create-type-card__icon"><i class="bi {{ $icon }}"></i></div>
                                            <p class="exam-create-type-card__title">{{ $label }}</p>
                                            <p class="exam-create-type-card__desc">{{ $desc }}</p>
                                        </label>
                                    @endforeach
                                </div>
                                @error('exam_type')<p class="admin-form-error">{{ $message }}</p>@enderror
                            </div>
                        </div>
                    </section>

                    <div class="admin-form-footer flex justify-end">
                        <button type="button" @click="nextStep()" class="admin-btn-primary">
                            Continue <i class="bi bi-arrow-right"></i>
                        </button>
                    </div>
                </div>

                {{-- Step 2: Configuration --}}
                <div x-show="currentStep === 2" class="admin-form-card">
                    <div class="admin-form-card-header">
                        <div>
                            <h2 class="admin-form-card-title">Exam Configuration</h2>
                            <p class="mt-0.5 text-sm text-gray-500">Timing, scoring, shuffling, and security options.</p>
                        </div>
                    </div>

                    <section class="admin-form-section space-y-6">
                        <div>
                            <label for="duration_minutes" class="admin-form-label">Duration (minutes)<span class="required">*</span></label>
                            <div class="mb-3 flex flex-wrap gap-2">
                                @foreach([30, 45, 60, 90, 120] as $preset)
                                    <button type="button" @click="duration = {{ $preset }}"
                                        class="exam-create-preset-btn" :class="{ 'is-active': duration == {{ $preset }} }">
                                        {{ $preset }} min
                                    </button>
                                @endforeach
                            </div>
                            <input type="number" name="duration_minutes" id="duration_minutes" required min="1"
                                x-model.number="duration"
                                value="{{ old('duration_minutes', $exam->duration_minutes) }}"
                                class="admin-form-input max-w-xs @error('duration_minutes') is-error @enderror">
                            @error('duration_minutes')<p class="admin-form-error">{{ $message }}</p>@enderror
                        </div>

                        <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                            <div>
                                <label for="pass_marks" class="admin-form-label">Passing Marks</label>
                                <input type="number" name="pass_marks" id="pass_marks" min="0" x-model="passMarks"
                                    value="{{ old('pass_marks', $exam->pass_marks) }}"
                                    class="admin-form-input @error('pass_marks') is-error @enderror"
                                    placeholder="e.g. {{ $exam->total_marks ? (int) round($exam->total_marks * 0.33) : 18 }}">
                                @if($exam->total_marks)
                                    <p class="mt-1.5 text-xs text-gray-500">Out of {{ $exam->total_marks }} total marks attached.</p>
                                @endif
                                @error('pass_marks')<p class="admin-form-error">{{ $message }}</p>@enderror
                            </div>

                            <div x-show="negativeMarking" x-collapse>
                                <label for="negative_marks" class="admin-form-label">Negative Marks per Wrong Answer</label>
                                <input type="number" name="negative_marks" id="negative_marks" step="0.25" min="0"
                                    x-model="negativeMarks"
                                    value="{{ old('negative_marks', $exam->negative_marks) }}"
                                    class="admin-form-input @error('negative_marks') is-error @enderror">
                                @error('negative_marks')<p class="admin-form-error">{{ $message }}</p>@enderror
                            </div>
                        </div>

                        <div>
                            <p class="admin-form-section-title !mb-3">Scoring</p>
                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <label class="exam-create-toggle-card" :class="{ 'is-on': negativeMarking }">
                                    <input type="checkbox" name="negative_marking" value="1" class="sr-only" x-model="negativeMarking">
                                    <i class="bi bi-dash-circle exam-create-toggle-card__icon"></i>
                                    <span class="exam-create-toggle-card__label">Negative Marking</span>
                                </label>
                            </div>
                        </div>

                        <div>
                            <p class="admin-form-section-title !mb-3">Security &amp; Results</p>
                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <label class="exam-create-toggle-card" :class="{ 'is-on': disableCopyPaste }">
                                    <input type="checkbox" name="disable_copy_paste" value="1" class="sr-only" x-model="disableCopyPaste">
                                    <i class="bi bi-clipboard-x exam-create-toggle-card__icon"></i>
                                    <span class="exam-create-toggle-card__label">Disable Copy / Paste</span>
                                </label>
                                <label class="exam-create-toggle-card" :class="{ 'is-on': fullScreenMode }">
                                    <input type="checkbox" name="full_screen_mode" value="1" class="sr-only" x-model="fullScreenMode">
                                    <i class="bi bi-fullscreen exam-create-toggle-card__icon"></i>
                                    <span class="exam-create-toggle-card__label">Enforce Full Screen</span>
                                </label>
                                @if($school?->allow_mobile_exam)
                                <label class="exam-create-toggle-card sm:col-span-2" :class="{ 'is-on': allowMobileExam }">
                                    <input type="checkbox" name="allow_mobile_exam" value="1" class="sr-only" x-model="allowMobileExam">
                                    <i class="bi bi-phone exam-create-toggle-card__icon"></i>
                                    <span class="exam-create-toggle-card__label">Allow Mobile / Tablet</span>
                                </label>
                                @else
                                <div class="sm:col-span-2 rounded-xl border border-dashed border-gray-200 bg-gray-50 px-4 py-3 text-xs text-gray-500">
                                    Mobile / tablet exams are desktop-only for this institution. Ask Super Admin to enable mobile access first.
                                </div>
                                @endif
                            </div>

                            <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <label class="exam-create-release-card" :class="{ 'is-selected': releaseMode === 'immediate' }">
                                    <input type="radio" name="result_release_mode" value="immediate" class="sr-only" x-model="releaseMode">
                                    <i class="bi bi-lightning-charge"></i>
                                    <div>
                                        <p class="font-semibold text-gray-800">Immediate</p>
                                        <p class="text-xs text-gray-500">Results visible right after submission</p>
                                    </div>
                                </label>
                                <label class="exam-create-release-card" :class="{ 'is-selected': releaseMode === 'manual' }">
                                    <input type="radio" name="result_release_mode" value="manual" class="sr-only" x-model="releaseMode">
                                    <i class="bi bi-hourglass-split"></i>
                                    <div>
                                        <p class="font-semibold text-gray-800">Manual</p>
                                        <p class="text-xs text-gray-500">Teacher approves before release</p>
                                    </div>
                                </label>
                            </div>

                            <label class="mt-4 exam-create-toggle-card" :class="{ 'is-on': deferAnswerKey }">
                                <input type="checkbox" name="defer_answer_key" value="1" class="sr-only" x-model="deferAnswerKey">
                                <i class="bi bi-key exam-create-toggle-card__icon"></i>
                                <span class="exam-create-toggle-card__label">Set answer key after exam</span>
                            </label>
                            <p class="mt-2 text-xs text-gray-500">When enabled, scoring uses Evaluation → Answer Key after the exam.</p>
                        </div>
                    </section>

                    <div class="admin-form-footer !justify-between">
                        <button type="button" @click="prevStep()" class="admin-btn-outline">
                            <i class="bi bi-arrow-left"></i> Back
                        </button>
                        <button type="button" @click="nextStep()" class="admin-btn-primary">
                            Continue <i class="bi bi-arrow-right"></i>
                        </button>
                    </div>
                </div>

                {{-- Step 3: Instructions --}}
                <div x-show="currentStep === 3" class="admin-form-card">
                    <div class="admin-form-card-header">
                        <div>
                            <h2 class="admin-form-card-title">Student Instructions</h2>
                            <p class="mt-0.5 text-sm text-gray-500">Shown to students before they begin the exam.</p>
                        </div>
                    </div>

                    <section class="admin-form-section">
                        <div class="space-y-3" id="instructionWrapper">
                            @foreach($instructions as $index => $inst)
                                <div class="flex items-center gap-3">
                                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[#f0f7fb] text-xs font-bold text-[var(--admin-sidebar-active)]">{{ $index + 1 }}</span>
                                    <input type="text" name="instructions[]" value="{{ $inst }}"
                                        class="admin-form-input flex-1" placeholder="Instruction point">
                                    @if($index > 0)
                                        <button type="button" onclick="this.closest('.flex').remove()" class="shrink-0 rounded-lg p-2 text-gray-400 hover:bg-red-50 hover:text-red-600" title="Remove">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    @else
                                        <span class="w-9 shrink-0"></span>
                                    @endif
                                </div>
                            @endforeach
                        </div>

                        <button type="button" onclick="addInstruction()" class="mt-4 inline-flex items-center gap-1.5 text-sm font-semibold text-[var(--admin-sidebar-active)] hover:underline">
                            <i class="bi bi-plus-circle"></i> Add instruction
                        </button>
                    </section>

                    <div class="admin-form-footer !justify-between">
                        <button type="button" @click="prevStep()" class="admin-btn-outline">
                            <i class="bi bi-arrow-left"></i> Back
                        </button>
                        <div class="flex flex-wrap gap-2">
                            <button type="submit" name="redirect" value="show" class="admin-btn-outline">
                                <i class="bi bi-check-lg"></i> Save Changes
                            </button>
                            <button type="submit" name="redirect" value="setup" class="admin-btn-primary">
                                <i class="bi bi-gear-wide-connected"></i> Save &amp; Go to Setup
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Sidebar --}}
            <aside class="hidden lg:block">
                <div class="exam-create-summary sticky top-6">
                    <h3 class="exam-create-summary__title">Exam Overview</h3>
                    <dl class="exam-create-summary__list">
                        <div>
                            <dt>Title</dt>
                            <dd x-text="title || '—'">{{ $exam->title }}</dd>
                        </div>
                        <div>
                            <dt>Class &amp; Subject</dt>
                            <dd>{{ $exam->class }} · {{ $exam->subject }}</dd>
                        </div>
                        <div>
                            <dt>Session</dt>
                            <dd x-text="academicSession || '—'">{{ $exam->academic_session }}</dd>
                        </div>
                        <div>
                            <dt>Status</dt>
                            <dd class="capitalize">{{ $exam->status }}</dd>
                        </div>
                        <div>
                            <dt>Questions</dt>
                            <dd>
                                @if($attachedCount)
                                    {{ $attachedCount }} attached · {{ $exam->total_marks }} marks
                                @else
                                    <span class="text-amber-600">None attached</span>
                                @endif
                            </dd>
                        </div>
                        <div>
                            <dt>Schedule</dt>
                            <dd>
                                @if($isMock)
                                    <span class="text-blue-600">Not required</span>
                                @elseif($exam->schedule)
                                    {{ $exam->schedule->start_at->format('d M Y, H:i') }}
                                @else
                                    <span class="text-amber-600">Not set</span>
                                @endif
                            </dd>
                        </div>
                        <div>
                            <dt>Question Bank</dt>
                            <dd>{{ $questionBankCount }} available</dd>
                        </div>
                    </dl>

                    <div class="exam-create-summary__badges">
                        <span x-show="negativeMarking" class="exam-create-badge is-warn">Negative Marking</span>
                        <span x-show="disableCopyPaste" class="exam-create-badge">No Copy/Paste</span>
                        <span x-show="fullScreenMode" class="exam-create-badge">Full Screen</span>
                    </div>

                    <div class="mt-4 space-y-2 border-t border-[var(--admin-sidebar-border)] pt-4">
                        <a href="{{ route('admin.exams.setup', $exam->id) }}" class="admin-btn-outline w-full !justify-center">
                            <i class="bi bi-ui-checks"></i> Questions &amp; Schedule
                        </a>
                        <a href="{{ route('admin.exams.show', $exam->id) }}" class="admin-btn-outline w-full !justify-center">
                            <i class="bi bi-eye"></i> View Exam
                        </a>
                    </div>
                </div>
            </aside>
        </div>
    </form>
</div>

<script>
    function addInstruction() {
        const wrapper = document.getElementById('instructionWrapper');
        const count = wrapper.querySelectorAll('input[name="instructions[]"]').length + 1;
        const row = document.createElement('div');
        row.className = 'flex items-center gap-3';
        row.innerHTML = `
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[#f0f7fb] text-xs font-bold text-[var(--admin-sidebar-active)]">${count}</span>
            <input type="text" name="instructions[]" class="admin-form-input flex-1" placeholder="Instruction point">
            <button type="button" onclick="this.closest('.flex').remove()" class="shrink-0 rounded-lg p-2 text-gray-400 hover:bg-red-50 hover:text-red-600" title="Remove">
                <i class="bi bi-trash"></i>
            </button>
        `;
        wrapper.appendChild(row);
    }

    function examEditForm() {
        return {
            currentStep: {{ $errors->any() ? $errorStep : 1 }},
            title: @json(old('title', $exam->title)),
            academicSession: @json(old('academic_session', $exam->academic_session)),
            examType: @json(old('exam_type', $exam->exam_type)),
            duration: {{ (int) old('duration_minutes', $exam->duration_minutes) }},
            passMarks: @json(old('pass_marks', $exam->pass_marks)),
            negativeMarking: {{ old('negative_marking', $exam->negative_marking) ? 'true' : 'false' }},
            negativeMarks: {{ old('negative_marks', $exam->negative_marks ?? 0) }},
            disableCopyPaste: {{ old('disable_copy_paste', !empty($rules['disable_copy_paste'])) ? 'true' : 'false' }},
            fullScreenMode: {{ old('full_screen_mode', !empty($rules['full_screen_mode'])) ? 'true' : 'false' }},
            allowMobileExam: {{ old('allow_mobile_exam', !empty($rules['allow_mobile_exam'])) ? 'true' : 'false' }},
            releaseMode: @json($releaseMode),
            deferAnswerKey: {{ old('defer_answer_key', $exam->defer_answer_key) ? 'true' : 'false' }},

            get examTypeLabel() {
                const labels = { term: 'Term', mock: 'Mock', final: 'Final' };
                return labels[this.examType] || '—';
            },

            nextStep() {
                if (this.currentStep === 1 && !this.validateStep1()) return;
                if (this.currentStep === 2 && !this.validateStep2()) return;
                if (this.currentStep < 3) this.currentStep++;
            },

            prevStep() {
                if (this.currentStep > 1) this.currentStep--;
            },

            validateStep1() {
                if (!this.title.trim()) { alert('Please enter an exam title.'); return false; }
                if (!this.academicSession.trim()) { alert('Please enter an academic session.'); return false; }
                if (!this.examType) { alert('Please select an exam type.'); return false; }
                return true;
            },

            validateStep2() {
                if (!this.duration || this.duration < 1) { alert('Please enter a valid duration.'); return false; }
                return true;
            },

            onSubmit(e) {
                if (!this.validateStep1() || !this.validateStep2()) {
                    e.preventDefault();
                    if (!this.validateStep1()) this.currentStep = 1;
                    else if (!this.validateStep2()) this.currentStep = 2;
                }
            },
        };
    }
</script>
@endsection
