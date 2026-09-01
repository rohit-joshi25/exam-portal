@extends('layouts.admin')

@section('title', 'Exam Setup')

@section('breadcrumb')
    Home &gt; Exams &gt; <strong>Setup — {{ $exam->title }}</strong>
@endsection

@section('content')
@php
    $isMock = $exam->exam_type === 'mock';
    $useQuestionSets = (bool) $exam->use_question_sets;
    $setCodes = $useQuestionSets ? $exam->activeSetCodes() : [];
    $questionSets = $exam->question_sets ?? [];
    $attachedIds = $useQuestionSets
        ? collect($questionSets)->flatten()->unique()->values()->all()
        : ($exam->selected_questions ?? []);
    $selectedQuestions = $questions->whereIn('id', $attachedIds);
    $totalSelectedMarks = $useQuestionSets
        ? collect($setCodes)->map(fn ($code) => $questions->whereIn('id', $questionSets[$code] ?? [])->sum('marks'))->max()
        : $selectedQuestions->sum('marks');
    $wizardStep = match ($setupStep) {
        'schedule', 'launch' => 5,
        default => 4,
    };
    $difficultyCounts = $questions->groupBy(fn ($q) => strtolower($q->difficulty ?? 'unknown'))->map->count();
    $topics = $questions->pluck('topic')->filter()->unique()->sort()->values();
    $paperSectionsInitial = collect($exam->paper_sections ?? [])->map(function ($section) {
        return [
            'id' => $section['id'] ?? (string) \Illuminate\Support\Str::uuid(),
            'name' => $section['name'] ?? '',
            'duration_minutes' => (int) ($section['duration_minutes'] ?? 1),
            'question_ids' => array_map('intval', $section['question_ids'] ?? []),
        ];
    })->values()->all();
    $usePaperSectionsInitial = count($paperSectionsInitial) >= 2;
    $questionMeta = $questions->mapWithKeys(function ($q) {
        return [
            (int) $q->id => [
                'text' => \Illuminate\Support\Str::limit(strip_tags((string) ($q->question_text ?: $q->question_text_hi)), 100),
                'marks' => (int) $q->marks,
            ],
        ];
    })->all();
@endphp

@push('styles')
<style>
.exam-setup-order-row{display:flex;align-items:center;gap:.75rem;padding:.625rem .75rem;border:1px solid #e2e8f0;border-radius:.75rem;background:#fff}
.exam-setup-order-row__pos{display:inline-flex;width:1.5rem;height:1.5rem;flex-shrink:0;align-items:center;justify-content:center;border-radius:9999px;background:#e2e8f0;font-size:.75rem;font-weight:700;color:#334155}
.exam-setup-order-btn{display:inline-flex;min-width:1.75rem;height:1.75rem;align-items:center;justify-content:center;border-radius:.5rem;border:1px solid #cbd5e1;background:#f8fafc;font-size:.8rem;font-weight:700;color:#334155}
.exam-setup-order-btn:hover:not(:disabled){background:#e2e8f0}
.exam-setup-order-btn:disabled{opacity:.4;cursor:not-allowed}
.exam-setup-order-btn--danger{color:#b91c1c;border-color:#fecaca;background:#fef2f2}
</style>
@endpush

{{-- No full-page x-cloak: on slow phones Alpine delay blanked the wizard after save (exam already created). --}}
<div class="mx-auto max-w-6xl" x-data="examSetupForm()">
    @include('admin.exams.partials.olympiad-registration-link', ['exam' => $exam])
    @include('admin.exams.partials.institution-slots-link', ['exam' => $exam])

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
                            'pointer-events-none opacity-40' => !$exam->hasQuestionsConfigured(),
                        ])>
                        <i class="bi bi-rocket-takeoff mr-1"></i> Launch
                    </a>
                @else
                    <a href="{{ route('admin.exams.setup', ['id' => $exam->id, 'step' => 'schedule']) }}"
                        @class([
                            'flex-1 rounded-lg px-4 py-2.5 text-center text-sm font-semibold transition',
                            'bg-[var(--admin-sidebar-active)] text-white shadow-sm' => $setupStep === 'schedule',
                            'text-gray-600 hover:bg-gray-50' => $setupStep !== 'schedule',
                            'pointer-events-none opacity-40' => !$exam->hasQuestionsConfigured(),
                        ])>
                        <i class="bi bi-calendar-event mr-1"></i> Schedule &amp; Publish
                    </a>
                @endif
            </div>

            {{-- QUESTIONS STEP --}}
            @if($setupStep === 'questions')
                <form id="attachForm" method="POST" action="{{ route('admin.exams.attach', $exam->id) }}" @submit.prevent="submitQuestions">
                    @csrf

                    <div class="admin-form-card mb-5">
                        <div class="admin-form-card-header">
                            <div>
                                <h2 class="admin-form-card-title">Question Sets</h2>
                                <p class="mt-0.5 text-sm text-gray-500">Use multiple sets with different questions, or a single paper for all students.</p>
                            </div>
                        </div>
                        <section class="admin-form-section space-y-4">
                            <label class="exam-create-toggle-card w-full !flex-row !justify-start !gap-4 !p-4" :class="{ 'is-on': useQuestionSets }">
                                <input type="hidden" name="use_question_sets" :value="useQuestionSets ? 1 : 0">
                                <i class="bi bi-layers exam-create-toggle-card__icon !text-xl"></i>
                                <div class="text-left">
                                    <span class="exam-create-toggle-card__label !text-base">Multiple Question Sets</span>
                                    <p class="mt-0.5 text-xs font-normal text-gray-500">Create Set A–F. The same question can appear in more than one set with a different order in each.</p>
                                </div>
                                <input type="checkbox" class="sr-only" x-model="useQuestionSets" @change="onSetsModeChange()">
                            </label>

                            <div x-show="!useQuestionSets" x-collapse class="grid gap-3 sm:grid-cols-2">
                                <label class="exam-create-toggle-card w-full !flex-row !justify-start !gap-3 !p-3" :class="{ 'is-on': shuffleQuestions }">
                                    <input type="hidden" name="shuffle_questions" :value="shuffleQuestions ? 1 : 0">
                                    <i class="bi bi-shuffle exam-create-toggle-card__icon"></i>
                                    <div class="text-left">
                                        <span class="exam-create-toggle-card__label">Shuffle Questions</span>
                                        <p class="text-xs font-normal text-gray-500">Randomize question order for each student.</p>
                                    </div>
                                    <input type="checkbox" class="sr-only" x-model="shuffleQuestions">
                                </label>
                            </div>

                            <div x-show="useQuestionSets" x-collapse class="grid gap-4 md:grid-cols-2">
                                <div>
                                    <label class="admin-form-label">Number of Sets</label>
                                    <select name="question_set_count" x-model.number="setCount" @change="onSetCountChange()" class="admin-form-input">
                                        @for($n = 2; $n <= 6; $n++)
                                            <option value="{{ $n }}" @selected($exam->question_set_count == $n)>{{ $n }} sets (A – {{ chr(64 + $n) }})</option>
                                        @endfor
                                    </select>
                                </div>
                                <div class="space-y-3">
                                    <label class="exam-create-toggle-card w-full !flex-row !justify-start !gap-3 !p-3" :class="{ 'is-on': shuffleSetAssignment }">
                                        <input type="hidden" name="shuffle_set_assignment" :value="shuffleSetAssignment ? 1 : 0">
                                        <i class="bi bi-shuffle exam-create-toggle-card__icon"></i>
                                        <div class="text-left">
                                            <span class="exam-create-toggle-card__label">Shuffle Set Assignment</span>
                                            <p class="text-xs font-normal text-gray-500">Randomly assign Set A/B/C to each student.</p>
                                        </div>
                                        <input type="checkbox" class="sr-only" x-model="shuffleSetAssignment">
                                    </label>
                                    <label class="exam-create-toggle-card w-full !flex-row !justify-start !gap-3 !p-3" :class="{ 'is-on': shuffleWithinSets }">
                                        <input type="hidden" name="shuffle_within_sets" :value="shuffleWithinSets ? 1 : 0">
                                        <i class="bi bi-arrow-down-up exam-create-toggle-card__icon"></i>
                                        <div class="text-left">
                                            <span class="exam-create-toggle-card__label">Shuffle Within Set</span>
                                            <p class="text-xs font-normal text-gray-500">Ignore the set order below and randomize for each student. Turn off to keep your per-set order.</p>
                                        </div>
                                        <input type="checkbox" class="sr-only" x-model="shuffleWithinSets">
                                    </label>
                                </div>
                            </div>

                            <div class="border-t border-gray-100 pt-4">
                                <label class="exam-create-toggle-card w-full !flex-row !justify-start !gap-3 !p-3" :class="{ 'is-on': shuffleOptions }">
                                    <input type="hidden" name="shuffle_options" :value="shuffleOptions ? 1 : 0">
                                    <i class="bi bi-arrow-left-right exam-create-toggle-card__icon"></i>
                                    <div class="text-left">
                                        <span class="exam-create-toggle-card__label">Shuffle Options</span>
                                        <p class="text-xs font-normal text-gray-500">Randomize A/B/C/D order for each question (all modes).</p>
                                    </div>
                                    <input type="checkbox" class="sr-only" x-model="shuffleOptions">
                                </label>
                            </div>

                            <div x-show="!useQuestionSets" x-collapse class="border-t border-gray-100 pt-4 space-y-3">
                                <input type="hidden" name="use_paper_sections" :value="usePaperSections ? 1 : 0">
                                <label class="exam-create-toggle-card w-full !flex-row !justify-start !gap-3 !p-3" :class="{ 'is-on': usePaperSections }">
                                    <i class="bi bi-layout-split exam-create-toggle-card__icon"></i>
                                    <div class="text-left">
                                        <span class="exam-create-toggle-card__label">Timed paper sections</span>
                                        <p class="text-xs font-normal text-gray-500">Split the paper into sections with their own timers. Time-up locks that section only.</p>
                                    </div>
                                    <input type="checkbox" class="sr-only" x-model="usePaperSections" @change="onPaperSectionsToggle()">
                                </label>
                                <div x-show="usePaperSections" x-collapse class="space-y-3 rounded-xl border border-slate-200 bg-slate-50 p-4">
                                    <p class="text-xs text-slate-500">Exam duration becomes the sum of section times (<span class="font-semibold" x-text="sectionDurationSum"></span> min).</p>
                                    <template x-for="(section, sIndex) in paperSections" :key="section.id">
                                        <div class="rounded-lg border border-white bg-white p-3 space-y-2">
                                            <div class="flex flex-wrap items-end gap-3">
                                                <div class="min-w-[12rem] flex-1">
                                                    <label class="admin-form-label">Section name</label>
                                                    <input type="text" class="admin-form-input" x-model="section.name" :placeholder="'Section ' + String.fromCharCode(65 + sIndex)">
                                                </div>
                                                <div class="w-28">
                                                    <label class="admin-form-label">Minutes</label>
                                                    <input type="number" min="1" class="admin-form-input" x-model.number="section.duration_minutes">
                                                </div>
                                                <button type="button" class="mb-0.5 text-xs font-semibold text-red-600" @click="removePaperSection(sIndex)" x-show="paperSections.length > 2">Remove</button>
                                            </div>
                                            <div class="flex flex-wrap gap-2">
                                                <template x-for="qid in (setSelections.A || [])" :key="'s'+sIndex+'-'+qid">
                                                    <label class="inline-flex items-center gap-1 rounded-full border px-2 py-1 text-xs"
                                                        :class="section.question_ids.includes(qid) ? 'border-blue-300 bg-blue-50 text-blue-800' : 'border-gray-200 text-gray-600'">
                                                        <input type="checkbox" class="rounded border-gray-300"
                                                            :checked="section.question_ids.includes(qid)"
                                                            @change="toggleSectionQuestion(sIndex, qid, $event.target.checked)">
                                                        Q<span x-text="qid"></span>
                                                    </label>
                                                </template>
                                                <p class="text-xs text-amber-700" x-show="!(setSelections.A || []).length">Select questions below, then assign them here.</p>
                                            </div>
                                        </div>
                                    </template>
                                    <button type="button" class="text-sm font-semibold text-blue-700" @click="addPaperSection()">+ Add section</button>
                                </div>
                            </div>

                            <div x-show="useQuestionSets" x-collapse class="space-y-3">
                                <div class="flex flex-wrap gap-2">
                                    <template x-for="code in setCodes" :key="code">
                                        <button type="button" @click="switchSet(code)"
                                            class="rounded-lg px-4 py-2 text-sm font-semibold transition"
                                            :class="activeSet === code ? 'bg-[var(--admin-sidebar-active)] text-white shadow' : 'bg-gray-100 text-gray-600 hover:bg-gray-200'">
                                            Set <span x-text="code"></span>
                                            <span class="ml-1 rounded-full px-2 py-0.5 text-xs"
                                                :class="activeSet === code ? 'bg-white/20' : 'bg-white'"
                                                x-text="(setSelections[code] || []).length"></span>
                                        </button>
                                    </template>
                                </div>

                                <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 space-y-3">
                                    <div class="flex flex-wrap items-start justify-between gap-3">
                                        <div>
                                            <h3 class="text-sm font-semibold text-gray-800">
                                                Paper order · Set <span x-text="activeSet"></span>
                                            </h3>
                                            <p class="mt-0.5 text-xs text-gray-500">
                                                Drag order with ↑↓. Shared questions can sit in a different position in each set.
                                            </p>
                                            <p class="mt-1 text-xs text-amber-700" x-show="shuffleWithinSets">
                                                Shuffle Within Set is on — students will get a random order instead of this list.
                                            </p>
                                        </div>
                                        <div class="flex flex-wrap items-center gap-2" x-show="setCodes.length > 1">
                                            <label class="text-xs font-medium text-gray-600">Copy this set to</label>
                                            <select class="admin-form-input !py-1.5 !text-xs w-auto"
                                                x-model="copyTargetSet"
                                                @change="copyActiveSetTo(copyTargetSet); copyTargetSet = ''">
                                                <option value="">Choose…</option>
                                                <template x-for="code in setCodes.filter(c => c !== activeSet)" :key="'copy-'+code">
                                                    <option :value="code" x-text="'Set ' + code"></option>
                                                </template>
                                            </select>
                                        </div>
                                    </div>

                                    <div class="space-y-2" x-show="(setSelections[activeSet] || []).length">
                                        <template x-for="(qid, qIndex) in (setSelections[activeSet] || [])" :key="activeSet + '-' + qid + '-' + qIndex">
                                            <div class="exam-setup-order-row">
                                                <span class="exam-setup-order-row__pos" x-text="qIndex + 1"></span>
                                                <div class="min-w-0 flex-1">
                                                    <p class="truncate text-sm text-gray-800" x-text="questionLabel(qid)"></p>
                                                    <p class="text-xs text-gray-400">
                                                        <span x-text="(questionMeta[qid]?.marks ?? 0) + ' marks'"></span>
                                                        <span class="ml-2 text-indigo-600" x-show="otherSetsFor(qid).length"
                                                            x-text="'Also in ' + otherSetsFor(qid).join(', ')"></span>
                                                    </p>
                                                </div>
                                                <div class="flex shrink-0 items-center gap-1">
                                                    <button type="button" class="exam-setup-order-btn" @click="moveQuestion(qIndex, -1)" :disabled="qIndex === 0" title="Move up">↑</button>
                                                    <button type="button" class="exam-setup-order-btn" @click="moveQuestion(qIndex, 1)" :disabled="qIndex === (setSelections[activeSet] || []).length - 1" title="Move down">↓</button>
                                                    <button type="button" class="exam-setup-order-btn exam-setup-order-btn--danger" @click="removeOrderedQuestion(qIndex)" title="Remove">×</button>
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                    <p class="text-xs text-amber-700" x-show="!(setSelections[activeSet] || []).length">
                                        Select questions below for Set <span x-text="activeSet"></span>, then arrange them here.
                                    </p>
                                </div>
                            </div>
                        </section>
                    </div>

                    <div class="admin-form-card">
                        <div class="admin-form-card-header">
                            <div>
                                <h2 class="admin-form-card-title">
                                    Select Questions
                                    <span x-show="useQuestionSets" class="text-[var(--admin-sidebar-active)]">· Set <span x-text="activeSet"></span></span>
                                </h2>
                                <p class="mt-0.5 text-sm text-gray-500">
                                    Choose from your question bank for Class {{ $exam->class }} — {{ $exam->subject }}.
                                    <span x-show="useQuestionSets">Tick questions for the active set; the same item can be used in other sets with a different order.</span>
                                </p>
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
                                        data-question-id="{{ $q->id }}"
                                        data-difficulty="{{ strtolower($q->difficulty ?? '') }}"
                                        data-topic="{{ strtolower($q->topic ?? '') }}"
                                        data-search="{{ strtolower(strip_tags($q->question_text)) }}">
                                        <input type="checkbox"
                                            class="question-check rounded border-gray-300 text-[var(--admin-sidebar-active)]"
                                            data-marks="{{ $q->marks }}"
                                            data-question-id="{{ $q->id }}"
                                            @change="toggleQuestion({{ $q->id }}, $event.target.checked)">
                                        <div class="exam-setup-question-row__text">
                                            <p class="line-clamp-2 text-sm text-gray-800">{{ $q->question_text }}</p>
                                            <p class="mt-0.5 text-xs text-gray-400 sm:hidden">{{ $q->topic ?: '—' }} · {{ ucfirst($q->difficulty) }}</p>
                                            <p class="mt-1 hidden text-xs text-indigo-600 sm:block" x-show="useQuestionSets && otherSetsFor({{ $q->id }}).length"
                                                x-text="'Also in set ' + otherSetsFor({{ $q->id }}).join(', ')"></p>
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
                                <button type="button" @click="openConfirm()" class="admin-btn-primary min-h-[44px]"
                                    :disabled="selectedCount === 0 || submitting"
                                    :class="{ 'opacity-60 pointer-events-none': selectedCount === 0 || submitting }">
                                    Continue <i class="bi bi-arrow-right"></i>
                                </button>
                            </div>
                        @endif
                    </div>
                </form>

                {{-- Confirm modal — backdrop click via @click.self (more reliable than @click.outside on phones) --}}
                <div x-show="confirmOpen" x-transition.opacity
                    class="fixed inset-0 z-[60] flex items-end justify-center bg-black/50 p-0 sm:items-center sm:p-4"
                    style="display: none;"
                    @click.self="!submitting && (confirmOpen = false)">
                    <div class="w-full max-w-lg overflow-hidden rounded-t-2xl bg-white shadow-2xl sm:rounded-2xl"
                        @click.stop>
                        <div class="border-b border-[#ededed] px-6 py-4">
                            <h3 class="font-bold text-gray-900">Confirm Question Selection</h3>
                            <p class="mt-1 text-sm text-gray-500">
                                <span x-text="selectedCount"></span> questions · <span x-text="totalMarks"></span> total marks
                            </p>
                        </div>
                        <div class="max-h-64 overflow-y-auto px-6 py-4">
                            <ul class="space-y-2 text-sm text-gray-700" id="confirmPreviewList"></ul>
                        </div>
                        <div class="flex justify-end gap-3 border-t border-[#ededed] px-6 py-4 pb-[max(1rem,env(safe-area-inset-bottom))]">
                            <button type="button" @click="confirmOpen = false" class="admin-btn-outline min-h-[44px]" :disabled="submitting">Back</button>
                            <button type="submit" form="attachForm" class="admin-btn-primary min-h-[44px]" :disabled="submitting">
                                <template x-if="!submitting">
                                    <span>
                                        @if($isMock)
                                            Save &amp; Go to Launch
                                        @else
                                            Save &amp; Schedule Exam
                                        @endif
                                    </span>
                                </template>
                                <template x-if="submitting">
                                    <span><i class="bi bi-arrow-repeat animate-spin mr-1"></i> Saving…</span>
                                </template>
                            </button>
                        </div>
                    </div>
                </div>
            @endif

            {{-- SCHEDULE STEP (term/final) --}}
            @if($setupStep === 'schedule')
                <form method="POST" action="{{ route('admin.exams.schedule.store', $exam->id) }}"
                    @submit="if (submitting) { $event.preventDefault(); return; } submitting = true">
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
                            <button type="submit" class="admin-btn-primary min-h-[44px]" :disabled="submitting"
                                :class="{ 'opacity-70 pointer-events-none': submitting }">
                                <template x-if="!submitting">
                                    <span>
                                        <i class="bi bi-check-lg"></i>
                                        <span x-text="publishNow ? 'Save & Publish Exam' : 'Save Schedule'">Save Schedule</span>
                                    </span>
                                </template>
                                <template x-if="submitting">
                                    <span><i class="bi bi-arrow-repeat animate-spin mr-1"></i> Saving… please wait</span>
                                </template>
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
                        <form method="POST" action="{{ route('admin.exams.publish', $exam->id) }}"
                            class="flex flex-col items-end gap-4 sm:flex-row sm:items-center"
                            @submit="if (submitting) { $event.preventDefault(); return; } submitting = true">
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
                            <button type="submit" class="admin-btn-primary min-h-[44px]" :disabled="submitting"
                                :class="{ 'opacity-70 pointer-events-none': submitting }">
                                <template x-if="!submitting">
                                    <span><i class="bi bi-rocket-takeoff"></i> Publish Mock Exam</span>
                                </template>
                                <template x-if="submitting">
                                    <span><i class="bi bi-arrow-repeat animate-spin mr-1"></i> Publishing…</span>
                                </template>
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
                            @if(!$exam->hasQuestionsConfigured())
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
                    @if($exam->use_question_sets)
                        <span class="exam-create-badge">{{ $exam->question_set_count }} Sets</span>
                    @endif
                    @if($exam->shuffle_questions && !$exam->use_question_sets)<span class="exam-create-badge">Shuffled Q</span>@endif
                    @if($exam->shuffle_within_sets && $exam->use_question_sets)<span class="exam-create-badge">Shuffle in Set</span>@endif
                    @if($exam->shuffle_set_assignment)<span class="exam-create-badge">Shuffle Sets</span>@endif
                    @if($exam->shuffle_options)<span class="exam-create-badge">Shuffled Options</span>@endif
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
        const initialSets = @json($questionSets);
        const initialUseSets = @json($useQuestionSets);
        const initialSetCount = @json($exam->question_set_count ?: 2);
        const allCodes = @json(range('A', 'F'));
        const questionMeta = @json($questionMeta);
        const initialSelectedQuestions = @json($exam->selected_questions ?? []);

        function buildEmptySets(count) {
            const codes = allCodes.slice(0, Math.max(1, Math.min(6, count)));
            const sets = {};
            codes.forEach((code) => { sets[code] = []; });
            return sets;
        }

        function mergeInitialSets(count) {
            const sets = buildEmptySets(count);
            Object.keys(initialSets || {}).forEach((code) => {
                if (sets[code] !== undefined) {
                    sets[code] = (initialSets[code] || []).map((id) => parseInt(id, 10));
                }
            });
            if (!initialUseSets && initialSelectedQuestions.length) {
                sets['A'] = initialSelectedQuestions.map((id) => parseInt(id, 10));
            }
            return sets;
        }

        return {
            confirmOpen: false,
            submitting: false,
            search: '',
            filterDifficulty: '',
            filterTopic: '',
            useQuestionSets: initialUseSets,
            setCount: initialUseSets ? initialSetCount : 2,
            activeSet: 'A',
            setCodes: initialUseSets ? allCodes.slice(0, initialSetCount) : ['A'],
            setSelections: mergeInitialSets(initialUseSets ? initialSetCount : 1),
            copyTargetSet: '',
            questionMeta,
            shuffleSetAssignment: @json((bool) $exam->shuffle_set_assignment),
            shuffleWithinSets: @json((bool) $exam->shuffle_within_sets),
            shuffleQuestions: @json((bool) $exam->shuffle_questions),
            shuffleOptions: @json((bool) $exam->shuffle_options),
            usePaperSections: @json($usePaperSectionsInitial),
            paperSections: @json($paperSectionsInitial),
            selectedCount: {{ count($attachedIds) }},
            totalMarks: {{ (int) $totalSelectedMarks }},
            passMarksHint: @json($exam->pass_marks ? (string) $exam->pass_marks : null),
            durationMinutes: {{ $exam->duration_minutes }},
            startAt: @json(old('start_at', optional($exam->schedule)->start_at?->format('Y-m-d\TH:i') ?? '')),
            endAt: @json(old('end_at', optional($exam->schedule)->end_at?->format('Y-m-d\TH:i') ?? '')),
            publishNow: {{ old('publish_now') ? 'true' : 'false' }},
            redirectTo: @json(old('redirect_to', 'list')),
            isSchoolAdmin: @json(auth('admin')->user()->role === 'school_admin'),

            get sectionDurationSum() {
                return (this.paperSections || []).reduce((sum, section) => sum + (parseInt(section.duration_minutes, 10) || 0), 0);
            },

            questionLabel(qid) {
                return this.questionMeta[qid]?.text || ('Question #' + qid);
            },

            otherSetsFor(qid) {
                if (!this.useQuestionSets) return [];
                const id = parseInt(qid, 10);
                return this.setCodes.filter((code) => {
                    if (code === this.activeSet) return false;
                    return (this.setSelections[code] || []).includes(id);
                });
            },

            moveQuestion(index, delta) {
                const code = this.useQuestionSets ? this.activeSet : 'A';
                const list = [...(this.setSelections[code] || [])];
                const next = index + delta;
                if (next < 0 || next >= list.length) return;
                const tmp = list[index];
                list[index] = list[next];
                list[next] = tmp;
                this.setSelections[code] = list;
            },

            removeOrderedQuestion(index) {
                const code = this.useQuestionSets ? this.activeSet : 'A';
                const list = [...(this.setSelections[code] || [])];
                list.splice(index, 1);
                this.setSelections[code] = list;
                this.syncCheckboxes();
                this.updateSummary();
            },

            copyActiveSetTo(target) {
                if (!target || !this.setCodes.includes(target) || target === this.activeSet) return;
                this.setSelections[target] = [...(this.setSelections[this.activeSet] || [])];
                this.switchSet(target);
            },

            newPaperSection(index) {
                return {
                    id: 'sec-' + Date.now() + '-' + index,
                    name: 'Section ' + String.fromCharCode(65 + index),
                    duration_minutes: Math.max(1, Math.floor((this.durationMinutes || 60) / 2)),
                    question_ids: [],
                };
            },

            onPaperSectionsToggle() {
                if (this.usePaperSections && this.paperSections.length < 2) {
                    this.paperSections = [this.newPaperSection(0), this.newPaperSection(1)];
                }
            },

            addPaperSection() {
                this.paperSections.push(this.newPaperSection(this.paperSections.length));
            },

            removePaperSection(index) {
                if (this.paperSections.length <= 2) return;
                this.paperSections.splice(index, 1);
            },

            toggleSectionQuestion(sectionIndex, qid, checked) {
                const id = parseInt(qid, 10);
                this.paperSections = this.paperSections.map((section, i) => {
                    const ids = (section.question_ids || []).filter((existing) => existing !== id);
                    if (i === sectionIndex && checked) {
                        ids.push(id);
                    }
                    return { ...section, question_ids: ids };
                });
            },

            onSetsModeChange() {
                if (this.useQuestionSets) {
                    this.usePaperSections = false;
                    this.onSetCountChange();
                } else {
                    this.setCodes = ['A'];
                    this.activeSet = 'A';
                    if (!this.setSelections.A?.length) {
                        this.setSelections.A = [];
                    }
                }
                this.syncCheckboxes();
                this.updateSummary();
            },

            onSetCountChange() {
                const count = Math.max(2, Math.min(6, parseInt(this.setCount, 10) || 2));
                this.setCount = count;
                this.setCodes = allCodes.slice(0, count);
                const next = buildEmptySets(count);
                Object.keys(this.setSelections).forEach((code) => {
                    if (next[code] !== undefined) {
                        next[code] = [...(this.setSelections[code] || [])];
                    }
                });
                this.setSelections = next;
                if (!this.setCodes.includes(this.activeSet)) {
                    this.activeSet = this.setCodes[0];
                }
                this.syncCheckboxes();
                this.updateSummary();
            },

            switchSet(code) {
                this.activeSet = code;
                this.syncCheckboxes();
                this.updateSummary();
            },

            toggleQuestion(id, checked) {
                const qid = parseInt(id, 10);
                const code = this.useQuestionSets ? this.activeSet : 'A';
                const current = [...(this.setSelections[code] || [])];
                const idx = current.indexOf(qid);
                if (checked && idx === -1) current.push(qid);
                if (!checked && idx !== -1) current.splice(idx, 1);
                this.setSelections[code] = current;
                this.updateSummary();
            },

            syncCheckboxes() {
                const code = this.useQuestionSets ? this.activeSet : 'A';
                const selected = new Set(this.setSelections[code] || []);
                document.querySelectorAll('.question-check').forEach((ch) => {
                    const qid = parseInt(ch.dataset.questionId, 10);
                    ch.checked = selected.has(qid);
                });
            },

            syncRedirectDefault() {
                if (this.publishNow) {
                    this.redirectTo = this.isInstitutionAdmin ? 'blocks' : 'list';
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
                if (!this.useQuestionSets) {
                    this.setSelections = { A: initialSelectedQuestions.map((id) => parseInt(id, 10)) };
                }
                this.syncCheckboxes();
                this.updateSummary();
                this.applyFilters();
                if (!@json(old('redirect_to'))) {
                    this.syncRedirectDefault();
                }
            },

            updateSummary() {
                const code = this.useQuestionSets ? this.activeSet : 'A';
                const ids = this.setSelections[code] || [];
                let marks = 0;
                ids.forEach((qid) => {
                    marks += parseInt(this.questionMeta[qid]?.marks || 0, 10);
                });
                this.selectedCount = ids.length;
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
                const code = this.useQuestionSets ? this.activeSet : 'A';
                const current = [...(this.setSelections[code] || [])];
                document.querySelectorAll('.question-row').forEach((row) => {
                    if (row.style.display === 'none') return;
                    const ch = row.querySelector('.question-check');
                    const qid = parseInt(ch?.dataset.questionId, 10);
                    if (!qid) return;
                    const idx = current.indexOf(qid);
                    if (checked && idx === -1) current.push(qid);
                    if (!checked && idx !== -1) current.splice(idx, 1);
                });
                this.setSelections[code] = current;
                this.syncCheckboxes();
                this.updateSummary();
            },

            selectByDifficulty(level) {
                const code = this.useQuestionSets ? this.activeSet : 'A';
                const current = [...(this.setSelections[code] || [])];
                document.querySelectorAll('.question-row').forEach((row) => {
                    if ((row.dataset.difficulty || '').toLowerCase() === level) {
                        const qid = parseInt(row.querySelector('.question-check')?.dataset.questionId, 10);
                        if (qid && current.indexOf(qid) === -1) current.push(qid);
                    }
                });
                this.setSelections[code] = current;
                this.syncCheckboxes();
                this.updateSummary();
            },

            selectVisible() {
                const code = this.useQuestionSets ? this.activeSet : 'A';
                const current = [...(this.setSelections[code] || [])];
                document.querySelectorAll('.question-row').forEach((row) => {
                    if (row.style.display === 'none') return;
                    const qid = parseInt(row.querySelector('.question-check')?.dataset.questionId, 10);
                    if (qid && current.indexOf(qid) === -1) current.push(qid);
                });
                this.setSelections[code] = current;
                this.syncCheckboxes();
                this.updateSummary();
            },

            clearSelection() {
                const code = this.useQuestionSets ? this.activeSet : 'A';
                this.setSelections[code] = [];
                this.syncCheckboxes();
                this.updateSummary();
            },

            validateBeforeSubmit() {
                if (!this.useQuestionSets) {
                    if (!(this.setSelections.A || []).length) {
                        alert('Please select at least one question.');
                        return false;
                    }
                    if (this.usePaperSections) {
                        if ((this.paperSections || []).length < 2) {
                            alert('Add at least two timed sections, or turn sections off.');
                            return false;
                        }
                        const selected = new Set((this.setSelections.A || []).map((id) => parseInt(id, 10)));
                        const assigned = new Set();
                        for (const section of this.paperSections) {
                            if (!parseInt(section.duration_minutes, 10)) {
                                alert(`${section.name || 'A section'} needs a duration.`);
                                return false;
                            }
                            if (!(section.question_ids || []).length) {
                                alert(`${section.name || 'A section'} needs at least one question.`);
                                return false;
                            }
                            for (const qid of section.question_ids) {
                                if (!selected.has(parseInt(qid, 10))) {
                                    alert(`${section.name} has a question that is not selected on the paper.`);
                                    return false;
                                }
                                assigned.add(parseInt(qid, 10));
                            }
                        }
                        for (const qid of selected) {
                            if (!assigned.has(qid)) {
                                alert('Every selected question must belong to a section.');
                                return false;
                            }
                        }
                    }
                    return true;
                }
                for (const code of this.setCodes) {
                    if (!(this.setSelections[code] || []).length) {
                        alert(`Please select at least one question for Set ${code}.`);
                        this.switchSet(code);
                        return false;
                    }
                }
                return true;
            },

            prepareSubmit() {
                const form = document.getElementById('attachForm');
                form.querySelectorAll('[data-dynamic-set-input]').forEach((el) => el.remove());

                if (!this.useQuestionSets) {
                    (this.setSelections.A || []).forEach((id) => {
                        const input = document.createElement('input');
                        input.type = 'hidden';
                        input.name = 'questions[]';
                        input.value = id;
                        input.setAttribute('data-dynamic-set-input', '1');
                        form.appendChild(input);
                    });
                    if (this.usePaperSections) {
                        this.paperSections.forEach((section, index) => {
                            const fields = {
                                [`paper_sections[${index}][id]`]: section.id,
                                [`paper_sections[${index}][name]`]: section.name,
                                [`paper_sections[${index}][duration_minutes]`]: section.duration_minutes,
                            };
                            Object.entries(fields).forEach(([name, value]) => {
                                const input = document.createElement('input');
                                input.type = 'hidden';
                                input.name = name;
                                input.value = value ?? '';
                                input.setAttribute('data-dynamic-set-input', '1');
                                form.appendChild(input);
                            });
                            (section.question_ids || []).forEach((id) => {
                                const input = document.createElement('input');
                                input.type = 'hidden';
                                input.name = `paper_sections[${index}][question_ids][]`;
                                input.value = id;
                                input.setAttribute('data-dynamic-set-input', '1');
                                form.appendChild(input);
                            });
                        });
                    }
                    return;
                }

                this.setCodes.forEach((code) => {
                    (this.setSelections[code] || []).forEach((id) => {
                        const input = document.createElement('input');
                        input.type = 'hidden';
                        input.name = `question_sets[${code}][]`;
                        input.value = id;
                        input.setAttribute('data-dynamic-set-input', '1');
                        form.appendChild(input);
                    });
                });
            },

            submitQuestions() {
                if (this.submitting) return;
                if (!this.validateBeforeSubmit()) return;
                this.submitting = true;
                this.prepareSubmit();
                document.getElementById('attachForm').submit();
            },

            openConfirm() {
                if (this.submitting) return;
                if (!this.validateBeforeSubmit()) return;
                const list = document.getElementById('confirmPreviewList');
                const code = this.useQuestionSets ? this.activeSet : 'A';
                if (list) {
                    list.innerHTML = '';
                    const ids = this.setSelections[code] || [];
                    ids.forEach((qid, index) => {
                        const li = document.createElement('li');
                        li.className = 'flex justify-between gap-2';
                        const text = this.questionLabel(qid);
                        const marks = this.questionMeta[qid]?.marks ?? '';
                        li.innerHTML = `<span class="line-clamp-1">${index + 1}. ${text}</span><span class="shrink-0 font-semibold">${marks}</span>`;
                        list.appendChild(li);
                    });
                    if (this.useQuestionSets) {
                        const head = document.createElement('p');
                        head.className = 'mb-2 text-xs font-semibold uppercase text-gray-500';
                        head.textContent = `Set ${code} preview (saved order)`;
                        list.prepend(head);
                    }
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
