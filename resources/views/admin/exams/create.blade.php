@extends('layouts.admin')

@section('title', 'Create Exam')

@section('breadcrumb')
    Home &gt; Exams &gt; <strong>Create Exam</strong>
@endsection

@section('content')
@php
    $selectedClass = old('class', $lastExam->class ?? '');
    $selectedSubject = old('subject', $lastExam->subject ?? '');
    $instructions = old('instructions', $defaultInstructions);
    if (empty($instructions)) {
        $instructions = [''];
    }
    $errorStep = 1;
    if ($errors->hasAny(['duration_minutes', 'pass_marks', 'negative_marks', 'result_release_mode'])) {
        $errorStep = 2;
    }
    if ($errors->has('instructions')) {
        $errorStep = 3;
    }
@endphp

{{-- Avoid full-page x-cloak blank on slow mobile after POST --}}
<div class="mx-auto max-w-6xl" x-data="examCreateForm()">
    {{-- Page header --}}
    <div class="mb-6 flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <div class="mb-3 inline-flex items-center gap-2 rounded-full border border-[rgba(51,134,183,0.2)] bg-[#f0f7fb] px-3 py-1 text-xs font-semibold uppercase tracking-wide text-[var(--admin-sidebar-active)]">
                <i class="bi bi-journal-plus"></i>
                New Examination
            </div>
            <h1 class="text-2xl font-bold text-[#1e3a5f] sm:text-[1.75rem]">Create Exam</h1>
            <p class="mt-1 max-w-2xl text-sm text-gray-500">
                Set up academic details, scoring rules, and student instructions. You'll attach questions in the next step.
            </p>
        </div>

        <div class="grid grid-cols-3 gap-2 sm:gap-3">
            <div class="exam-create-stat-pill">
                <p class="exam-create-stat-pill__label">Duration</p>
                <p class="exam-create-stat-pill__value"><span x-text="duration || '—'">—</span><span class="text-xs font-medium text-gray-400"> min</span></p>
            </div>
            <div class="exam-create-stat-pill">
                <p class="exam-create-stat-pill__label">Type</p>
                <p class="exam-create-stat-pill__value capitalize" x-text="examTypeLabel">—</p>
            </div>
            <div class="exam-create-stat-pill">
                <p class="exam-create-stat-pill__label">Q Bank</p>
                <p class="exam-create-stat-pill__value" x-text="questionCount !== null ? questionCount : '—'">—</p>
            </div>
        </div>
    </div>

    @if($lastExam)
        <div class="mb-5 flex items-start gap-3 rounded-xl border border-[rgba(51,134,183,0.25)] bg-[#f0f7fb] px-4 py-3 text-sm text-[#1e3a5f]">
            <i class="bi bi-lightbulb mt-0.5 text-[var(--admin-sidebar-active)]"></i>
            <div>
                <p class="font-semibold">Quick tip</p>
                <p class="mt-0.5 text-gray-600">
                    Fields are pre-filled from your last exam. For multiple subjects in the same session, change only <strong>Subject</strong> and continue.
                </p>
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

    <form method="POST" action="{{ route('admin.exams.store') }}"
        @submit="onSubmit($event)">
        @csrf

        <div class="grid gap-6 lg:grid-cols-[1fr_18rem]">
            <div class="min-w-0">
                <div class="admin-wizard-stepper mb-5">
                    <ol class="flex w-full items-start">
                        <li class="flex flex-1 items-center">
                            <div class="flex shrink-0 flex-col items-center">
                                <span class="admin-wizard-step"
                                    :class="{ 'is-active': currentStep === 1, 'is-complete': currentStep > 1 }">
                                    <template x-if="currentStep > 1"><i class="bi bi-check-lg"></i></template>
                                    <template x-if="currentStep <= 1"><span>1</span></template>
                                </span>
                                <span class="admin-wizard-step-label" :class="{ 'is-active': currentStep === 1, 'is-complete': currentStep > 1 }">Academic</span>
                            </div>
                            <div class="admin-wizard-step-line" :class="{ 'is-active': currentStep > 1 }"></div>
                        </li>
                        <li class="flex flex-1 items-center">
                            <div class="flex shrink-0 flex-col items-center">
                                <span class="admin-wizard-step"
                                    :class="{ 'is-active': currentStep === 2, 'is-complete': currentStep > 2 }">
                                    <template x-if="currentStep > 2"><i class="bi bi-check-lg"></i></template>
                                    <template x-if="currentStep <= 2"><span>2</span></template>
                                </span>
                                <span class="admin-wizard-step-label" :class="{ 'is-active': currentStep === 2, 'is-complete': currentStep > 2 }">Configuration</span>
                            </div>
                            <div class="admin-wizard-step-line" :class="{ 'is-active': currentStep > 2 }"></div>
                        </li>
                        <li class="flex flex-1 items-center">
                            <div class="flex shrink-0 flex-col items-center">
                                <span class="admin-wizard-step"
                                    :class="{ 'is-active': currentStep === 3, 'is-complete': currentStep > 3 }">
                                    <template x-if="currentStep > 3"><i class="bi bi-check-lg"></i></template>
                                    <template x-if="currentStep <= 3"><span>3</span></template>
                                </span>
                                <span class="admin-wizard-step-label" :class="{ 'is-active': currentStep === 3, 'is-complete': currentStep > 3 }">Instructions</span>
                            </div>
                            <div class="admin-wizard-step-line" :class="{ 'is-active': currentStep > 3 }"></div>
                        </li>
                        <li class="flex flex-1 items-center">
                            <div class="flex shrink-0 flex-col items-center">
                                <span class="admin-wizard-step is-pending"><span>4</span></span>
                                <span class="admin-wizard-step-label">Questions</span>
                            </div>
                            <div class="admin-wizard-step-line"></div>
                        </li>
                        <li class="flex flex-1 items-center max-w-[4.5rem] sm:max-w-[5.5rem]">
                            <div class="flex shrink-0 flex-col items-center">
                                <span class="admin-wizard-step is-pending"><span>5</span></span>
                                <span class="admin-wizard-step-label" x-text="examType === 'mock' ? 'Launch' : 'Schedule'">Schedule</span>
                            </div>
                        </li>
                    </ol>
                </div>

                {{-- Step 1: Academic --}}
                <div x-show="currentStep === 1" class="admin-form-card">
                    <div class="admin-form-card-header">
                        <div>
                            <h2 class="admin-form-card-title">Academic Information</h2>
                            <p class="mt-0.5 text-sm text-gray-500">Define what this exam is about and who it targets.</p>
                        </div>
                        <a href="{{ route('admin.exams.index') }}" class="admin-btn-outline !py-2">
                            <i class="bi bi-arrow-left"></i> Back
                        </a>
                    </div>

                    <section class="admin-form-section">
                        <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                            <div class="md:col-span-2">
                                <label for="title" class="admin-form-label">Exam Title<span class="required">*</span></label>
                                <input type="text" name="title" id="title" required x-model="title"
                                    value="{{ old('title') }}"
                                    class="admin-form-input @error('title') is-error @enderror"
                                    placeholder="e.g. Mid Term Examination — Mathematics">
                                @error('title')<p class="admin-form-error">{{ $message }}</p>@enderror
                            </div>

                            <div>
                                <div class="mb-2 flex items-center justify-between">
                                    <label for="classSelect" class="admin-form-label !mb-0">Class / Grade<span class="required">*</span></label>
                                    <button type="button" @click="showNewClass = !showNewClass" class="text-xs font-semibold text-[var(--admin-sidebar-active)] hover:underline">
                                        <span x-text="showNewClass ? 'Use list' : '+ Add new'"></span>
                                    </button>
                                </div>
                                <select name="class" id="classSelect" x-show="!showNewClass" x-model="selectedClass"
                                    @change="onClassChange()"
                                    class="admin-form-input @error('class') is-error @enderror">
                                    <option value="">Select class</option>
                                    @foreach($classes as $class)
                                        <option value="{{ $class }}" @selected($selectedClass == $class)>{{ $class }}</option>
                                    @endforeach
                                </select>
                                <input type="text" name="new_class" x-show="showNewClass" x-model="newClass"
                                    placeholder="Enter new class"
                                    class="admin-form-input mt-0 @error('class') is-error @enderror">
                                @error('class')<p class="admin-form-error">{{ $message }}</p>@enderror
                            </div>

                            <div>
                                <div class="mb-2 flex items-center justify-between">
                                    <label for="subjectSelect" class="admin-form-label !mb-0">Subject<span class="required">*</span></label>
                                    <button type="button" @click="showNewSubject = !showNewSubject" class="text-xs font-semibold text-[var(--admin-sidebar-active)] hover:underline">
                                        <span x-text="showNewSubject ? 'Use list' : '+ Add new'"></span>
                                    </button>
                                </div>
                                <select name="subject" id="subjectSelect" x-show="!showNewSubject" x-model="selectedSubject"
                                    @change="updateQuestionCount()"
                                    class="admin-form-input @error('subject') is-error @enderror">
                                    <option value="">Select subject</option>
                                    @foreach($subjects as $sub)
                                        <option value="{{ $sub }}" @selected($selectedSubject == $sub)>{{ $sub }}</option>
                                    @endforeach
                                </select>
                                <input type="text" name="new_subject" x-show="showNewSubject" x-model="newSubject"
                                    @input="updateQuestionCount()"
                                    placeholder="Enter new subject"
                                    class="admin-form-input mt-0 @error('subject') is-error @enderror">
                                @error('subject')<p class="admin-form-error">{{ $message }}</p>@enderror

                                <div x-show="questionCount !== null && effectiveClass() && effectiveSubject()" class="mt-2 flex items-center gap-2 text-xs text-gray-500">
                                    <i class="bi bi-database text-[var(--admin-sidebar-active)]"></i>
                                    <span><strong x-text="questionCount"></strong> questions available in bank</span>
                                </div>
                            </div>

                            <div>
                                <label for="academic_session" class="admin-form-label">Academic Session<span class="required">*</span></label>
                                <input type="text" name="academic_session" id="academic_session" required x-model="academicSession"
                                    value="{{ old('academic_session', $lastExam->academic_session ?? $defaults['academic_session']) }}"
                                    class="admin-form-input @error('academic_session') is-error @enderror"
                                    placeholder="2025–26">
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
                                        <label class="exam-create-type-card"
                                            :class="{ 'is-selected': examType === '{{ $value }}' }">
                                            <input type="radio" name="exam_type" value="{{ $value }}" class="sr-only"
                                                x-model="examType" required
                                                @checked(old('exam_type', $lastExam->exam_type ?? 'term') === $value)>
                                            <div class="exam-create-type-card__icon"><i class="bi {{ $icon }}"></i></div>
                                            <p class="exam-create-type-card__title">{{ $label }}</p>
                                            <p class="exam-create-type-card__desc">{{ $desc }}</p>
                                        </label>
                                    @endforeach
                                </div>
                                @error('exam_type')<p class="admin-form-error">{{ $message }}</p>@enderror
                            </div>

                            <div class="md:col-span-2">
                                <label class="admin-form-label">How will students join?<span class="required">*</span></label>
                                <p class="mb-3 text-xs text-gray-500">Choose <strong>Olympiad</strong> if students will register via a public link (with payment). Choose <strong>Institution Exam</strong> for students already in your portal.</p>
                                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    <label class="exam-create-type-card" :class="{ 'is-selected': examMode === 'school' }">
                                        <input type="radio" name="exam_mode" value="school" class="sr-only" x-model="examMode" required>
                                        <div class="exam-create-type-card__icon"><i class="bi bi-building"></i></div>
                                        <p class="exam-create-type-card__title">Institution Exam</p>
                                        <p class="exam-create-type-card__desc">For enrolled students only — no public link</p>
                                    </label>
                                    <label class="exam-create-type-card" :class="{ 'is-selected': examMode === 'olympiad' }">
                                        <input type="radio" name="exam_mode" value="olympiad" class="sr-only" x-model="examMode">
                                        <div class="exam-create-type-card__icon"><i class="bi bi-trophy"></i></div>
                                        <p class="exam-create-type-card__title">Olympiad Exam</p>
                                        <p class="exam-create-type-card__desc">Public registration link + payment — share with anyone</p>
                                    </label>
                                </div>
                                @error('exam_mode')<p class="admin-form-error">{{ $message }}</p>@enderror
                            </div>

                            <div class="md:col-span-2" x-show="examMode === 'olympiad'" x-cloak>
                                <label for="registration_fee" class="admin-form-label">Registration Fee (₹)</label>
                                <input type="number" step="0.01" min="0" name="registration_fee" id="registration_fee" x-model="registrationFee" class="admin-form-input max-w-xs" placeholder="e.g. 299" :disabled="examMode !== 'olympiad'">
                                <p class="mt-1 text-xs text-gray-500">Set 0 for free registration. A unique public link is created as soon as you save this exam.</p>
                            </div>
                            <div x-show="examMode === 'olympiad'" x-cloak>
                                <label for="registration_opens_at" class="admin-form-label">Registration Opens</label>
                                <input type="datetime-local" name="registration_opens_at" id="registration_opens_at" class="admin-form-input" :disabled="examMode !== 'olympiad'">
                            </div>
                            <div x-show="examMode === 'olympiad'" x-cloak>
                                <label for="registration_closes_at" class="admin-form-label">Registration Closes</label>
                                <input type="datetime-local" name="registration_closes_at" id="registration_closes_at" class="admin-form-input" :disabled="examMode !== 'olympiad'">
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
                                        class="exam-create-preset-btn"
                                        :class="{ 'is-active': duration == {{ $preset }} }">
                                        {{ $preset }} min
                                    </button>
                                @endforeach
                            </div>
                            <input type="number" name="duration_minutes" id="duration_minutes" required min="1"
                                x-model.number="duration"
                                value="{{ old('duration_minutes', $lastExam->duration_minutes ?? $defaults['duration_minutes']) }}"
                                class="admin-form-input max-w-xs @error('duration_minutes') is-error @enderror">
                            @error('duration_minutes')<p class="admin-form-error">{{ $message }}</p>@enderror
                        </div>

                        <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                            <div>
                                <label for="pass_marks" class="admin-form-label">Passing Marks</label>
                                <input type="number" name="pass_marks" id="pass_marks" min="0" x-model="passMarks"
                                    value="{{ old('pass_marks', $lastExam->pass_marks ?? '') }}"
                                    class="admin-form-input @error('pass_marks') is-error @enderror"
                                    placeholder="e.g. 18">
                                <p class="mt-1.5 text-xs text-gray-500">Leave blank to set after attaching questions.</p>
                                @error('pass_marks')<p class="admin-form-error">{{ $message }}</p>@enderror
                            </div>

                            <div x-show="negativeMarking" x-collapse>
                                <label for="negative_marks" class="admin-form-label">Negative Marks per Wrong Answer</label>
                                <input type="number" name="negative_marks" id="negative_marks" step="0.25" min="0"
                                    x-model="negativeMarks"
                                    value="{{ old('negative_marks', $lastExam->negative_marks ?? $defaults['negative_marks']) }}"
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
                            <p class="mt-2 text-xs text-gray-500">When enabled, scoring uses Evaluation → Answer Key after the exam (not question-bank answers).</p>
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
                                        class="admin-form-input flex-1"
                                        placeholder="Instruction point">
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
                        <button type="submit" class="admin-btn-primary min-h-[44px]" :disabled="submitting"
                            :class="{ 'opacity-70 pointer-events-none': submitting }">
                            <template x-if="!submitting">
                                <span><i class="bi bi-check-lg"></i> Save &amp; Continue to Questions</span>
                            </template>
                            <template x-if="submitting">
                                <span><i class="bi bi-arrow-repeat animate-spin mr-1"></i> Creating exam…</span>
                            </template>
                        </button>
                    </div>
                </div>
            </div>

            {{-- Live summary sidebar --}}
            <aside class="hidden lg:block">
                <div class="exam-create-summary sticky top-6">
                    <h3 class="exam-create-summary__title">Exam Summary</h3>
                    <dl class="exam-create-summary__list">
                        <div>
                            <dt>Title</dt>
                            <dd x-text="title || '—'">—</dd>
                        </div>
                        <div>
                            <dt>Class &amp; Subject</dt>
                            <dd>
                                <span x-text="effectiveClass() || '—'"></span>
                                <template x-if="effectiveSubject()">
                                    <span> · <span x-text="effectiveSubject()"></span></span>
                                </template>
                            </dd>
                        </div>
                        <div>
                            <dt>Session</dt>
                            <dd x-text="academicSession || '—'">—</dd>
                        </div>
                        <div>
                            <dt>Exam Type</dt>
                            <dd class="capitalize" x-text="examTypeLabel">—</dd>
                        </div>
                        <div>
                            <dt>Duration</dt>
                            <dd><span x-text="duration || '—'"></span> minutes</dd>
                        </div>
                        <div>
                            <dt>Question Bank</dt>
                            <dd x-text="questionCount !== null ? questionCount + ' available' : 'Select class & subject'">—</dd>
                        </div>
                    </dl>

                    <div class="exam-create-summary__badges">
                        <span x-show="negativeMarking" class="exam-create-badge is-warn">Negative Marking</span>
                        <span x-show="disableCopyPaste" class="exam-create-badge">No Copy/Paste</span>
                        <span x-show="fullScreenMode" class="exam-create-badge">Full Screen</span>
                        <span x-show="examType === 'mock'" class="exam-create-badge is-info">No Schedule</span>
                    </div>

                    <p class="exam-create-summary__hint">
                        <i class="bi bi-info-circle"></i>
                    Next: attach questions from your bank, then schedule and publish.
                    </p>
                </div>
            </aside>
        </div>
    </form>
</div>

<script>
    const classSubjects = @json($classSubjects);
    const questionBankStats = @json($questionBankStats);
    const initialSelectedSubject = @json($selectedSubject);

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

    function examCreateForm() {
        return {
            currentStep: {{ $errors->any() ? $errorStep : 1 }},
            title: @json(old('title', '')),
            selectedClass: @json($selectedClass),
            selectedSubject: @json($selectedSubject),
            newClass: @json(old('new_class', '')),
            newSubject: @json(old('new_subject', '')),
            showNewClass: {{ old('new_class') ? 'true' : 'false' }},
            showNewSubject: {{ old('new_subject') ? 'true' : 'false' }},
            academicSession: @json(old('academic_session', $lastExam->academic_session ?? $defaults['academic_session'])),
            examType: @json(old('exam_type', $lastExam->exam_type ?? 'term')),
            examMode: @json(old('exam_mode', 'school')),
            registrationFee: {{ (float) old('registration_fee', 0) }},
            duration: {{ (int) old('duration_minutes', $lastExam->duration_minutes ?? $defaults['duration_minutes']) }},
            passMarks: @json(old('pass_marks', $lastExam->pass_marks ?? '')),
            negativeMarking: {{ old('negative_marking', $lastExam->negative_marking ?? $defaults['negative_marking']) ? 'true' : 'false' }},
            negativeMarks: {{ old('negative_marks', $lastExam->negative_marks ?? $defaults['negative_marks']) }},
            disableCopyPaste: {{ old('disable_copy_paste', $defaults['disable_copy_paste']) ? 'true' : 'false' }},
            fullScreenMode: {{ old('full_screen_mode', $defaults['full_screen_mode']) ? 'true' : 'false' }},
            allowMobileExam: {{ old('allow_mobile_exam') ? 'true' : 'false' }},
            releaseMode: @json(old('result_release_mode', $defaults['result_release_mode'])),
            deferAnswerKey: {{ old('defer_answer_key') ? 'true' : 'false' }},
            questionCount: null,
            submitting: false,

            get examTypeLabel() {
                const labels = { term: 'Term', mock: 'Mock', final: 'Final' };
                return labels[this.examType] || '—';
            },

            init() {
                this.onClassChange(initialSelectedSubject);
            },

            effectiveClass() {
                return this.showNewClass ? this.newClass : this.selectedClass;
            },

            effectiveSubject() {
                return this.showNewSubject ? this.newSubject : this.selectedSubject;
            },

            updateQuestionCount() {
                const cls = this.effectiveClass();
                const sub = this.effectiveSubject();
                if (!cls || !sub || !questionBankStats[cls]) {
                    this.questionCount = questionBankStats[cls]?.[sub] ?? (cls && sub ? 0 : null);
                    return;
                }
                this.questionCount = questionBankStats[cls][sub] ?? 0;
            },

            onClassChange(preserveSubject = '') {
                const subjectSelect = document.getElementById('subjectSelect');
                if (!subjectSelect || this.showNewClass) {
                    this.updateQuestionCount();
                    return;
                }

                const subjects = classSubjects[this.selectedClass] || [];
                subjectSelect.innerHTML = '<option value="">Select subject</option>';
                subjects.forEach((subject) => {
                    const option = document.createElement('option');
                    option.value = subject;
                    option.textContent = subject;
                    if (preserveSubject && preserveSubject === subject) {
                        option.selected = true;
                    }
                    subjectSelect.appendChild(option);
                });

                if (preserveSubject) {
                    this.selectedSubject = preserveSubject;
                } else if (!subjects.includes(this.selectedSubject)) {
                    this.selectedSubject = '';
                }

                this.updateQuestionCount();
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
                if (!this.title.trim()) {
                    alert('Please enter an exam title.');
                    return false;
                }
                if (!this.effectiveClass()) {
                    alert('Please select or enter a class.');
                    return false;
                }
                if (!this.effectiveSubject()) {
                    alert('Please select or enter a subject.');
                    return false;
                }
                if (!this.academicSession.trim()) {
                    alert('Please enter an academic session.');
                    return false;
                }
                if (!this.examType) {
                    alert('Please select an exam type.');
                    return false;
                }
                return true;
            },

            validateStep2() {
                if (!this.duration || this.duration < 1) {
                    alert('Please enter a valid duration.');
                    return false;
                }
                return true;
            },

            onSubmit(e) {
                if (this.submitting) {
                    e.preventDefault();
                    return;
                }
                if (!this.validateStep1() || !this.validateStep2()) {
                    e.preventDefault();
                    if (!this.validateStep1()) this.currentStep = 1;
                    else if (!this.validateStep2()) this.currentStep = 2;
                    return;
                }
                this.submitting = true;
            },
        };
    }
</script>
@endsection
