@extends('layouts.admin')

@section('title', 'Exam Setup')

@section('breadcrumb')
    Home &gt; Exams &gt; <strong>Setup — {{ $exam->title }}</strong>
@endsection

@section('content')
@php
    $isMock = $exam->exam_type === 'mock';
    $attachedIds = $exam->selected_questions ?? [];
    $selectedQuestions = $questions->whereIn('id', $attachedIds);
    $totalSelectedMarks = $selectedQuestions->sum('marks');
    $wizardStep = match ($setupStep) {
        'schedule', 'launch' => 5,
        default => 4,
    };
    $difficultyCounts = $questions->groupBy(fn ($q) => strtolower($q->difficulty ?? 'unknown'))->map->count();
    $topics = $questions->pluck('topic')->filter()->unique()->sort()->values();
@endphp

<div class="mx-auto max-w-6xl" x-data="examSetupForm()" x-cloak>
    @include('admin.exams.partials.olympiad-registration-link', ['exam' => $exam])

    {{-- Header --}}
    <div class="mb-6 flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <div class="mb-3 inline-flex items-center gap-2 rounded-full border border-[rgba(51,134,183,0.2)] bg-[#f0f7fb] px-3 py-1 text-xs font-semibold uppercase tracking-wide text-[var(--admin-sidebar-active)]">
                <i class="bi bi-gear-wide-connected"></i>
                Exam Setup
            </div>
            <h1 class="text-2xl font-bold text-[#1e3a5f]">{{ $exam->title }}</h1>
            <p class="mt-1 text-sm text-gray-500">
                Class {{ $exam->class }} · {{ $exam->subject }} · {{ ucfirst($exam->exam_type) }} · {{ $exam->duration_minutes }} min
            </p>
        </div>

        <div class="grid grid-cols-3 gap-3">
            <div class="exam-create-stat-pill">
                <p class="exam-create-stat-pill__label">Selected</p>
                <p class="exam-create-stat-pill__value"><span x-text="selectedCount">{{ count($attachedIds) }}</span></p>
            </div>
            <div class="exam-create-stat-pill">
                <p class="exam-create-stat-pill__label">Total Marks</p>
                <p class="exam-create-stat-pill__value"><span x-text="totalMarks">{{ $totalSelectedMarks }}</span></p>
            </div>
            <div class="exam-create-stat-pill">
                <p class="exam-create-stat-pill__label">Bank</p>
                <p class="exam-create-stat-pill__value">{{ $questions->count() }}</p>
            </div>
        </div>
    </div>

    @if(session('error'))
        <div class="mb-5 flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            <i class="bi bi-exclamation-circle-fill mt-0.5 text-red-600"></i>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    @if(session('success'))
        <div class="mb-5 flex items-start gap-3 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
            <i class="bi bi-check-circle-fill mt-0.5 text-green-600"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if($errors->any())
        <div class="mb-5 flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            <i class="bi bi-exclamation-circle-fill mt-0.5 text-red-600"></i>
            <ul class="list-inside list-disc">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-[1fr_18rem]">
        <div class="min-w-0">
            @include('admin.exams.partials.wizard-stepper', ['currentStep' => $wizardStep, 'exam' => $exam])

            {{-- Step tabs within setup --}}
            <div class="mb-5 flex gap-2 rounded-xl border border-[#ededed] bg-white p-1">
                <a href="{{ route('admin.exams.setup', ['id' => $exam->id, 'step' => 'questions']) }}"
                    @class([
                        'flex-1 rounded-lg px-4 py-2.5 text-center text-sm font-semibold transition',
                        'bg-[var(--admin-sidebar-active)] text-white shadow-sm' => $setupStep === 'questions',
                        'text-gray-600 hover:bg-gray-50' => $setupStep !== 'questions',
                    ])>
                    <i class="bi bi-ui-checks mr-1"></i> Questions
                </a>
                @if($isMock)
                    <a href="{{ route('admin.exams.setup', ['id' => $exam->id, 'step' => 'launch']) }}"
                        @class([
                            'flex-1 rounded-lg px-4 py-2.5 text-center text-sm font-semibold transition',
                            'bg-[var(--admin-sidebar-active)] text-white shadow-sm' => $setupStep === 'launch',
                            'text-gray-600 hover:bg-gray-50' => $setupStep !== 'launch',
                            'pointer-events-none opacity-40' => empty($attachedIds),
                        ])>
                        <i class="bi bi-rocket-takeoff mr-1"></i> Launch
                    </a>
                @else
                    <a href="{{ route('admin.exams.setup', ['id' => $exam->id, 'step' => 'schedule']) }}"
                        @class([
                            'flex-1 rounded-lg px-4 py-2.5 text-center text-sm font-semibold transition',
                            'bg-[var(--admin-sidebar-active)] text-white shadow-sm' => $setupStep === 'schedule',
                            'text-gray-600 hover:bg-gray-50' => $setupStep !== 'schedule',
                            'pointer-events-none opacity-40' => empty($attachedIds),
                        ])>
                        <i class="bi bi-calendar-event mr-1"></i> Schedule &amp; Publish
                    </a>
                @endif
            </div>

            {{-- QUESTIONS STEP --}}
            @if($setupStep === 'questions')
                <form id="attachForm" method="POST" action="{{ route('admin.exams.attach', $exam->id) }}">
                    @csrf
                    <div class="admin-form-card">
                        <div class="admin-form-card-header">
                            <div>
                                <h2 class="admin-form-card-title">Select Questions</h2>
                                <p class="mt-0.5 text-sm text-gray-500">Choose from your question bank for Class {{ $exam->class }} — {{ $exam->subject }}.</p>
                            </div>
                            <a href="{{ route('admin.questions.create') }}" target="_blank" class="admin-btn-outline !py-2">
                                <i class="bi bi-plus-lg"></i> Add Question
                            </a>
                        </div>

                        <section class="admin-form-section !pb-4">
                            <div class="exam-setup-filters">
                                <div class="relative flex-1 min-w-[12rem]">
                                    <i class="bi bi-search exam-setup-filters__icon"></i>
                                    <input type="text" x-model="search" @input="applyFilters()" placeholder="Search questions…" class="admin-form-input !pl-10">
                                </div>
                                <select x-model="filterDifficulty" @change="applyFilters()" class="admin-form-input exam-setup-filters__select">
                                    <option value="">All difficulties</option>
                                    <option value="easy">Easy ({{ $difficultyCounts['easy'] ?? 0 }})</option>
                                    <option value="medium">Medium ({{ $difficultyCounts['medium'] ?? 0 }})</option>
                                    <option value="hard">Hard ({{ $difficultyCounts['hard'] ?? 0 }})</option>
                                </select>
                                @if($topics->isNotEmpty())
                                    <select x-model="filterTopic" @change="applyFilters()" class="admin-form-input exam-setup-filters__select">
                                        <option value="">All topics</option>
                                        @foreach($topics as $topic)
                                            <option value="{{ strtolower($topic) }}">{{ $topic }}</option>
                                        @endforeach
                                    </select>
                                @endif
                            </div>

                            <div class="mt-3 flex flex-wrap gap-2">
                                <button type="button" @click="selectByDifficulty('easy')" class="exam-create-preset-btn">+ All Easy</button>
                                <button type="button" @click="selectByDifficulty('medium')" class="exam-create-preset-btn">+ All Medium</button>
                                <button type="button" @click="selectByDifficulty('hard')" class="exam-create-preset-btn">+ All Hard</button>
                                <button type="button" @click="selectVisible()" class="exam-create-preset-btn">Select Visible</button>
                                <button type="button" @click="clearSelection()" class="exam-create-preset-btn">Clear All</button>
                            </div>
                        </section>

                        @if($questions->isEmpty())
                            <section class="admin-form-section text-center">
                                <div class="mx-auto max-w-sm py-8">
                                    <i class="bi bi-inbox text-4xl text-gray-300"></i>
                                    <p class="mt-3 font-semibold text-gray-700">No questions in bank</p>
                                    <p class="mt-1 text-sm text-gray-500">Add questions for this class and subject first.</p>
                                    <a href="{{ route('admin.questions.create') }}" class="admin-btn-primary mt-4 inline-flex">Create Question</a>
                                </div>
                            </section>
                        @else
                            <div class="exam-setup-question-list">
                                <div class="exam-setup-question-list__head hidden sm:grid">
                                    <span><input type="checkbox" id="selectAll" @change="toggleAll($event.target.checked)" class="rounded border-gray-300 text-[var(--admin-sidebar-active)]"></span>
                                    <span>Question</span>
                                    <span>Topic</span>
                                    <span>Difficulty</span>
                                    <span class="text-right">Marks</span>
                                </div>

                                @foreach($questions as $q)
                                    <label class="exam-setup-question-row question-row"
                                        data-difficulty="{{ strtolower($q->difficulty ?? '') }}"
                                        data-topic="{{ strtolower($q->topic ?? '') }}"
                                        data-search="{{ strtolower(strip_tags($q->question_text)) }}">
                                        <input type="checkbox" name="questions[]" value="{{ $q->id }}"
                                            class="question-check rounded border-gray-300 text-[var(--admin-sidebar-active)]"
                                            data-marks="{{ $q->marks }}"
                                            @checked(in_array($q->id, $attachedIds))
                                            @change="updateSummary()">
                                        <div class="exam-setup-question-row__text">
                                            <p class="line-clamp-2 text-sm text-gray-800">{{ $q->question_text }}</p>
                                            <p class="mt-0.5 text-xs text-gray-400 sm:hidden">{{ $q->topic ?: '—' }} · {{ ucfirst($q->difficulty) }}</p>
                                        </div>
                                        <span class="hidden text-sm text-gray-600 sm:block">{{ $q->topic ?: '—' }}</span>
                                        <span class="exam-setup-difficulty exam-setup-difficulty--{{ strtolower($q->difficulty ?? 'medium') }} hidden sm:inline-flex">
                                            {{ ucfirst($q->difficulty) }}
                                        </span>
                                        <span class="exam-setup-marks">{{ $q->marks }}</span>
                                    </label>
                                @endforeach
                            </div>

                            <div class="exam-setup-sticky-bar">
                                <div class="text-sm text-gray-600">
                                    <strong x-text="selectedCount" class="text-[#1e3a5f]">{{ count($attachedIds) }}</strong> selected
                                    · <strong x-text="totalMarks" class="text-[#1e3a5f]">{{ $totalSelectedMarks }}</strong> marks
                                    <template x-if="passMarksHint">
                                        <span class="text-gray-400"> · pass: <span x-text="passMarksHint"></span></span>
                                    </template>
                                </div>
                                <button type="button" @click="openConfirm()" class="admin-btn-primary" :disabled="selectedCount === 0">
                                    Continue <i class="bi bi-arrow-right"></i>
                                </button>
                            </div>
                        @endif
                    </div>
                </form>

                {{-- Confirm modal --}}
                <div x-show="confirmOpen" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4" style="display: none;">
                    <div @click.outside="confirmOpen = false" class="w-full max-w-lg overflow-hidden rounded-2xl bg-white shadow-2xl">
                        <div class="border-b border-[#ededed] px-6 py-4">
                            <h3 class="font-bold text-gray-900">Confirm Question Selection</h3>
                            <p class="mt-1 text-sm text-gray-500">
                                <span x-text="selectedCount"></span> questions · <span x-text="totalMarks"></span> total marks
                            </p>
                        </div>
                        <div class="max-h-64 overflow-y-auto px-6 py-4">
                            <ul class="space-y-2 text-sm text-gray-700" id="confirmPreviewList"></ul>
                        </div>
                        <div class="flex justify-end gap-3 border-t border-[#ededed] px-6 py-4">
                            <button type="button" @click="confirmOpen = false" class="admin-btn-outline">Back</button>
                            <button type="submit" form="attachForm" class="admin-btn-primary">
                                @if($isMock)
                                    Save &amp; Go to Launch
                                @else
                                    Save &amp; Schedule Exam
                                @endif
                            </button>
                        </div>
                    </div>
                </div>
            @endif

            {{-- SCHEDULE STEP (term/final) --}}
            @if($setupStep === 'schedule')
                <form method="POST" action="{{ route('admin.exams.schedule.store', $exam->id) }}">
                    @csrf
                    <div class="admin-form-card">
                        <div class="admin-form-card-header">
                            <div>
                                <h2 class="admin-form-card-title">Schedule &amp; Publish</h2>
                                <p class="mt-0.5 text-sm text-gray-500">Set availability window and publish when ready.</p>
                            </div>
                            <a href="{{ route('admin.exams.setup', ['id' => $exam->id, 'step' => 'questions']) }}" class="admin-btn-outline !py-2">
                                <i class="bi bi-pencil"></i> Edit Questions
                            </a>
                        </div>

                        <section class="admin-form-section">
                            <div class="exam-setup-schedule-preview mb-6">
                                <div class="exam-setup-schedule-preview__item">
                                    <i class="bi bi-ui-checks"></i>
                                    <div>
                                        <p class="text-xs font-semibold uppercase tracking-wide text-gray-400">Questions</p>
                                        <p class="font-semibold text-gray-800">{{ count($attachedIds) }} selected · {{ $totalSelectedMarks }} marks</p>
                                    </div>
                                </div>
                                <div class="exam-setup-schedule-preview__divider"></div>
                                <div class="exam-setup-schedule-preview__item">
                                    <i class="bi bi-clock"></i>
                                    <div>
                                        <p class="text-xs font-semibold uppercase tracking-wide text-gray-400">Duration</p>
                                        <p class="font-semibold text-gray-800">{{ $exam->duration_minutes }} minutes per attempt</p>
                                    </div>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                                <div>
                                    <label class="admin-form-label">Start Date &amp; Time<span class="required">*</span></label>
                                    <input type="datetime-local" name="start_at" required x-model="startAt" @change="syncEndTime()"
                                        value="{{ old('start_at', optional($exam->schedule)->start_at?->format('Y-m-d\TH:i')) }}"
                                        class="admin-form-input @error('start_at') is-error @enderror">
                                    @error('start_at')<p class="admin-form-error">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label class="admin-form-label">End Date &amp; Time<span class="required">*</span></label>
                                    <input type="datetime-local" name="end_at" required x-model="endAt"
                                        value="{{ old('end_at', optional($exam->schedule)->end_at?->format('Y-m-d\TH:i')) }}"
                                        class="admin-form-input @error('end_at') is-error @enderror">
                                    <p class="mt-1.5 text-xs text-gray-500">Auto-filled from duration; adjust if needed.</p>
                                    @error('end_at')<p class="admin-form-error">{{ $message }}</p>@enderror
                                </div>
                            </div>

                            <div x-show="startAt && endAt" class="mt-5 rounded-xl border border-[rgba(51,134,183,0.2)] bg-[#f0f7fb] px-4 py-3">
                                <p class="text-sm font-semibold text-[#1e3a5f]"><i class="bi bi-calendar-range mr-1"></i> Availability Window</p>
                                <p class="mt-1 text-sm text-gray-600" x-text="windowLabel"></p>
                            </div>

                            <div class="mt-6">
                                <label class="exam-create-toggle-card w-full !flex-row !justify-start !gap-4 !p-4" :class="{ 'is-on': publishNow }">
                                    <input type="checkbox" name="publish_now" value="1" class="sr-only" x-model="publishNow" @change="syncRedirectDefault()">
                                    <i class="bi bi-send-check exam-create-toggle-card__icon !text-xl"></i>
                                    <div class="text-left">
                                        <span class="exam-create-toggle-card__label !text-base">Publish immediately</span>
                                        <p class="mt-0.5 text-xs font-normal text-gray-500">Students can access the exam during the scheduled window. Leave off to save as draft.</p>
                                    </div>
                                </label>
                            </div>

                            <div class="mt-6">
                                <p class="admin-form-section-title !mb-3">After saving, go to</p>
                                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                                    <label class="exam-create-release-card" :class="{ 'is-selected': redirectTo === 'list' }">
                                        <input type="radio" name="redirect_to" value="list" class="sr-only" x-model="redirectTo">
                                        <i class="bi bi-list-ul"></i>
                                        <div>
                                            <p class="font-semibold text-gray-800">Exam List</p>
                                            <p class="text-xs text-gray-500">Create or manage more exams</p>
                                        </div>
                                    </label>
                                    @if(auth('admin')->user()->role === 'school_admin')
                                    <label class="exam-create-release-card" :class="{ 'is-selected': redirectTo === 'blocks' }">
                                        <input type="radio" name="redirect_to" value="blocks" class="sr-only" x-model="redirectTo">
                                        <i class="bi bi-grid-3x3-gap"></i>
                                        <div>
                                            <p class="font-semibold text-gray-800">Monitor Blocks</p>
                                            <p class="text-xs text-gray-500">Assign invigilators &amp; student blocks</p>
                                        </div>
                                    </label>
                                    @endif
                                    <label class="exam-create-release-card" :class="{ 'is-selected': redirectTo === 'show' }">
                                        <input type="radio" name="redirect_to" value="show" class="sr-only" x-model="redirectTo">
                                        <i class="bi bi-eye"></i>
                                        <div>
                                            <p class="font-semibold text-gray-800">Exam Details</p>
                                            <p class="text-xs text-gray-500">Review full exam summary</p>
                                        </div>
                                    </label>
                                </div>
                            </div>
                        </section>

                        <div class="admin-form-footer !justify-between">
                            <a href="{{ route('admin.exams.setup', ['id' => $exam->id, 'step' => 'questions']) }}" class="admin-btn-outline">
                                <i class="bi bi-arrow-left"></i> Questions
                            </a>
                            <button type="submit" class="admin-btn-primary">
                                <i class="bi bi-check-lg"></i>
                                <span x-text="publishNow ? 'Save & Publish Exam' : 'Save Schedule'">Save Schedule</span>
                            </button>
                        </div>
                    </div>
                </form>
            @endif

            {{-- LAUNCH STEP (mock) --}}
            @if($setupStep === 'launch')
                <div class="admin-form-card">
                    <div class="admin-form-card-header">
                        <div>
                            <h2 class="admin-form-card-title">Review &amp; Launch</h2>
                            <p class="mt-0.5 text-sm text-gray-500">Mock exams are available immediately — no schedule required.</p>
                        </div>
                        <a href="{{ route('admin.exams.setup', ['id' => $exam->id, 'step' => 'questions']) }}" class="admin-btn-outline !py-2">
                            <i class="bi bi-pencil"></i> Edit Questions
                        </a>
                    </div>

                    <section class="admin-form-section space-y-5">
                        <div class="grid grid-cols-2 gap-4 sm:grid-cols-4">
                            <div class="exam-create-stat-pill !min-w-0">
                                <p class="exam-create-stat-pill__label">Questions</p>
                                <p class="exam-create-stat-pill__value">{{ count($attachedIds) }}</p>
                            </div>
                            <div class="exam-create-stat-pill !min-w-0">
                                <p class="exam-create-stat-pill__label">Marks</p>
                                <p class="exam-create-stat-pill__value">{{ $totalSelectedMarks }}</p>
                            </div>
                            <div class="exam-create-stat-pill !min-w-0">
                                <p class="exam-create-stat-pill__label">Duration</p>
                                <p class="exam-create-stat-pill__value">{{ $exam->duration_minutes }}<span class="text-xs text-gray-400">m</span></p>
                            </div>
                            <div class="exam-create-stat-pill !min-w-0">
                                <p class="exam-create-stat-pill__label">Type</p>
                                <p class="exam-create-stat-pill__value capitalize">Mock</p>
                            </div>
                        </div>

                        <div class="rounded-xl border border-[#ededed] bg-[#fafafa] p-4">
                            <p class="mb-3 text-sm font-semibold text-gray-800">Selected Questions</p>
                            <ul class="max-h-48 space-y-2 overflow-y-auto text-sm text-gray-700">
                                @foreach($selectedQuestions as $index => $q)
                                    <li class="flex items-start gap-2">
                                        <span class="font-semibold text-gray-400">{{ $index + 1 }}.</span>
                                        <span class="line-clamp-1 flex-1">{{ $q->question_text }}</span>
                                        <span class="shrink-0 text-xs font-semibold text-gray-500">{{ $q->marks }}m</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </section>

                    <div class="admin-form-footer !justify-between">
                        <a href="{{ route('admin.exams.setup', ['id' => $exam->id, 'step' => 'questions']) }}" class="admin-btn-outline">
                            <i class="bi bi-arrow-left"></i> Questions
                        </a>
                        <form method="POST" action="{{ route('admin.exams.publish', $exam->id) }}" class="flex flex-col items-end gap-4 sm:flex-row sm:items-center">
                            @csrf
                            <div class="flex flex-wrap justify-end gap-2 text-sm">
                                <label class="inline-flex cursor-pointer items-center gap-2 rounded-lg border border-[#ededed] px-3 py-2">
                                    <input type="radio" name="redirect_to" value="list" checked class="text-[var(--admin-sidebar-active)]">
                                    <span>Exam List</span>
                                </label>
                                @if(auth('admin')->user()->role === 'school_admin')
                                <label class="inline-flex cursor-pointer items-center gap-2 rounded-lg border border-[#ededed] px-3 py-2">
                                    <input type="radio" name="redirect_to" value="blocks" class="text-[var(--admin-sidebar-active)]">
                                    <span>Monitor Blocks</span>
                                </label>
                                @endif
                                <label class="inline-flex cursor-pointer items-center gap-2 rounded-lg border border-[#ededed] px-3 py-2">
                                    <input type="radio" name="redirect_to" value="show" class="text-[var(--admin-sidebar-active)]">
                                    <span>Exam Details</span>
                                </label>
                            </div>
                            <button type="submit" class="admin-btn-primary">
                                <i class="bi bi-rocket-takeoff"></i> Publish Mock Exam
                            </button>
                        </form>
                    </div>
                </div>
            @endif
        </div>

        {{-- Sidebar --}}
        <aside class="hidden lg:block">
            <div class="exam-create-summary sticky top-6">
                <h3 class="exam-create-summary__title">Setup Progress</h3>
                <dl class="exam-create-summary__list">
                    <div>
                        <dt>Exam</dt>
                        <dd>{{ $exam->title }}</dd>
                    </div>
                    <div>
                        <dt>Class &amp; Subject</dt>
                        <dd>{{ $exam->class }} · {{ $exam->subject }}</dd>
                    </div>
                    <div>
                        <dt>Questions</dt>
                        <dd>
                            @if(empty($attachedIds))
                                <span class="text-amber-600">Not selected yet</span>
                            @else
                                {{ count($attachedIds) }} · {{ $totalSelectedMarks }} marks
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt>Schedule</dt>
                        <dd>
                            @if($isMock)
                                <span class="text-blue-600">Not required (mock)</span>
                            @elseif($exam->schedule)
                                {{ $exam->schedule->start_at->format('d M Y, H:i') }}
                            @else
                                <span class="text-amber-600">Pending</span>
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt>Status</dt>
                        <dd class="capitalize">{{ $exam->status }}</dd>
                    </div>
                </dl>

                <div class="exam-create-summary__badges">
                    @if($exam->shuffle_questions)<span class="exam-create-badge">Shuffled Q</span>@endif
                    @if($exam->negative_marking)<span class="exam-create-badge is-warn">Negative</span>@endif
                    @if($isMock)<span class="exam-create-badge is-info">Mock</span>@endif
                </div>

                <p class="exam-create-summary__hint">
                    <i class="bi bi-info-circle"></i>
                    @if($setupStep === 'questions')
                        Select questions, then continue to {{ $isMock ? 'launch' : 'schedule' }}.
                    @elseif($isMock)
                        Review and publish to make the mock exam live.
                    @else
                        Set the window and publish to open the exam to students.
                    @endif
                </p>
            </div>
        </aside>
    </div>
</div>

<script>
    function examSetupForm() {
        return {
            confirmOpen: false,
            search: '',
            filterDifficulty: '',
            filterTopic: '',
            selectedCount: {{ count($attachedIds) }},
            totalMarks: {{ $totalSelectedMarks }},
            passMarksHint: @json($exam->pass_marks ? (string) $exam->pass_marks : null),
            durationMinutes: {{ $exam->duration_minutes }},
            startAt: @json(old('start_at', optional($exam->schedule)->start_at?->format('Y-m-d\TH:i') ?? '')),
            endAt: @json(old('end_at', optional($exam->schedule)->end_at?->format('Y-m-d\TH:i') ?? '')),
            publishNow: {{ old('publish_now') ? 'true' : 'false' }},
            redirectTo: @json(old('redirect_to', 'list')),
            isSchoolAdmin: @json(auth('admin')->user()->role === 'school_admin'),

            syncRedirectDefault() {
                if (this.publishNow) {
                    this.redirectTo = this.isSchoolAdmin ? 'blocks' : 'list';
                } else {
                    this.redirectTo = 'list';
                }
            },

            get windowLabel() {
                if (!this.startAt || !this.endAt) return '';
                const start = new Date(this.startAt);
                const end = new Date(this.endAt);
                if (isNaN(start) || isNaN(end)) return '';
                const fmt = (d) => d.toLocaleString(undefined, { dateStyle: 'medium', timeStyle: 'short' });
                return `${fmt(start)} → ${fmt(end)}`;
            },

            init() {
                this.updateSummary();
                this.applyFilters();
                if (!@json(old('redirect_to'))) {
                    this.syncRedirectDefault();
                }
            },

            updateSummary() {
                let count = 0;
                let marks = 0;
                document.querySelectorAll('.question-check:checked').forEach((ch) => {
                    count++;
                    marks += parseInt(ch.dataset.marks || 0, 10);
                });
                this.selectedCount = count;
                this.totalMarks = marks;
            },

            applyFilters() {
                const search = this.search.toLowerCase().trim();
                const diff = this.filterDifficulty.toLowerCase();
                const topic = this.filterTopic.toLowerCase();

                document.querySelectorAll('.question-row').forEach((row) => {
                    const rd = (row.dataset.difficulty || '').toLowerCase();
                    const rt = (row.dataset.topic || '').toLowerCase();
                    const rs = (row.dataset.search || '').toLowerCase();
                    let show = true;
                    if (diff && rd !== diff) show = false;
                    if (topic && rt !== topic) show = false;
                    if (search && !rs.includes(search)) show = false;
                    row.style.display = show ? '' : 'none';
                });
            },

            toggleAll(checked) {
                document.querySelectorAll('.question-row').forEach((row) => {
                    if (row.style.display === 'none') return;
                    const ch = row.querySelector('.question-check');
                    if (ch) ch.checked = checked;
                });
                this.updateSummary();
            },

            selectByDifficulty(level) {
                document.querySelectorAll('.question-row').forEach((row) => {
                    if ((row.dataset.difficulty || '').toLowerCase() === level) {
                        const ch = row.querySelector('.question-check');
                        if (ch) ch.checked = true;
                    }
                });
                this.updateSummary();
            },

            selectVisible() {
                document.querySelectorAll('.question-row').forEach((row) => {
                    if (row.style.display === 'none') return;
                    const ch = row.querySelector('.question-check');
                    if (ch) ch.checked = true;
                });
                this.updateSummary();
            },

            clearSelection() {
                document.querySelectorAll('.question-check').forEach((ch) => { ch.checked = false; });
                this.updateSummary();
            },

            openConfirm() {
                if (this.selectedCount === 0) {
                    alert('Please select at least one question.');
                    return;
                }
                const list = document.getElementById('confirmPreviewList');
                if (list) {
                    list.innerHTML = '';
                    let i = 1;
                    document.querySelectorAll('.question-check:checked').forEach((ch) => {
                        const row = ch.closest('.question-row');
                        const text = row?.querySelector('.exam-setup-question-row__text p')?.innerText || '';
                        const marks = ch.dataset.marks;
                        const li = document.createElement('li');
                        li.className = 'flex justify-between gap-2';
                        li.innerHTML = `<span class="line-clamp-1">${i++}. ${text}</span><span class="shrink-0 font-semibold">${marks}</span>`;
                        list.appendChild(li);
                    });
                }
                this.confirmOpen = true;
            },

            syncEndTime() {
                if (!this.startAt) return;
                const start = new Date(this.startAt);
                if (isNaN(start)) return;
                const end = new Date(start.getTime() + this.durationMinutes * 60000);
                const pad = (n) => String(n).padStart(2, '0');
                this.endAt = `${end.getFullYear()}-${pad(end.getMonth() + 1)}-${pad(end.getDate())}T${pad(end.getHours())}:${pad(end.getMinutes())}`;
            },
        };
    }
</script>
@endsection
