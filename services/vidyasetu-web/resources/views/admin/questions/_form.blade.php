@php
    $questionModel = $question ?? ($questionModel ?? null);
    $isEdit = filled($questionModel);
    $formAction = $isEdit
        ? route('admin.questions.update', $questionModel->id)
        : route('admin.questions.store');
    $oldLanguage = old('language', $questionModel->language ?? 'en');
    $oldType = old('type', $questionModel->type ?? 'mcq');
    $classes = $classes ?? collect();
    $subjects = $subjects ?? collect();
    $types = $types ?? [
        'mcq' => 'Multiple Choice (MCQ)',
        'true_false' => 'True / False',
        'subjective' => 'Subjective (Descriptive)',
        'summary' => 'Comprehension / Passage',
    ];
    $languages = $languages ?? [
        'en' => 'English',
        'hi' => 'Hindi',
        'bilingual' => 'English + Hindi',
    ];
    $passages = $passages ?? collect();
    $difficulties = $difficulties ?? ['easy', 'medium', 'hard'];
@endphp

@push('styles')
<link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Devanagari:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
    .font-hindi { font-family: 'Noto Sans Devanagari', 'Inter', sans-serif; }
    .lang-tab-active { background: #eef2ff; color: #4338ca; border-color: #c7d2fe; }
</style>
@endpush

<form method="POST" action="{{ $formAction }}"
    x-data="questionForm({
        language: @js($oldLanguage),
        type: @js($oldType),
        previewTab: 'en',
        questionEn: @js(old('question_text', $questionModel->question_text ?? '')),
        questionHi: @js(old('question_text_hi', $questionModel->question_text_hi ?? '')),
        optionsEn: {
            a: @js(old('option_a', $questionModel->option_a ?? '')),
            b: @js(old('option_b', $questionModel->option_b ?? '')),
            c: @js(old('option_c', $questionModel->option_c ?? '')),
            d: @js(old('option_d', $questionModel->option_d ?? '')),
        },
        optionsHi: {
            a: @js(old('option_a_hi', $questionModel->option_a_hi ?? '')),
            b: @js(old('option_b_hi', $questionModel->option_b_hi ?? '')),
            c: @js(old('option_c_hi', $questionModel->option_c_hi ?? '')),
            d: @js(old('option_d_hi', $questionModel->option_d_hi ?? '')),
        },
        correctOption: @js(strtoupper(old('correct_option', $questionModel->correct_option ?? 'A'))),
    })"
    @submit="prepareTrueFalse">
    @csrf
    @if($isEdit)
        @method('PUT')
    @endif

    <div class="grid grid-cols-1 gap-8 xl:grid-cols-3">
        <div class="space-y-6 xl:col-span-2">
            <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-md">
                <div class="border-b bg-gradient-to-r from-indigo-50 to-white px-6 py-5">
                    <h3 class="text-lg font-semibold text-gray-800">Question Setup</h3>
                    <p class="mt-1 text-sm text-gray-500">Class, subject, type, and language settings.</p>
                </div>

                <div class="space-y-6 p-6">
                    <div class="grid grid-cols-1 gap-5 md:grid-cols-2 xl:grid-cols-3">
                        <div>
                            <label class="mb-2 block text-sm font-medium text-gray-700">Class <span class="text-red-500">*</span></label>
                            <input type="text" name="class" list="classList" required
                                value="{{ old('class', $questionModel->class ?? '') }}"
                                class="w-full rounded-xl border border-gray-300 bg-gray-50 px-4 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            <datalist id="classList">
                                @foreach($classes as $class)
                                    <option value="{{ $class }}"></option>
                                @endforeach
                            </datalist>
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-medium text-gray-700">Subject <span class="text-red-500">*</span></label>
                            <input type="text" name="subject" list="subjectList" required
                                value="{{ old('subject', $questionModel->subject ?? '') }}"
                                class="w-full rounded-xl border border-gray-300 bg-gray-50 px-4 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            <datalist id="subjectList">
                                @foreach($subjects as $subject)
                                    <option value="{{ $subject }}"></option>
                                @endforeach
                            </datalist>
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-medium text-gray-700">Topic / Chapter</label>
                            <input type="text" name="topic"
                                value="{{ old('topic', $questionModel->topic ?? '') }}"
                                placeholder="e.g. Algebra, Photosynthesis"
                                class="w-full rounded-xl border border-gray-300 bg-gray-50 px-4 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-medium text-gray-700">Question Type <span class="text-red-500">*</span></label>
                            <select name="type" x-model="type" @change="handleTypeChange"
                                class="w-full rounded-xl border border-gray-300 bg-gray-50 px-4 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                @foreach($types as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-medium text-gray-700">Language <span class="text-red-500">*</span></label>
                            <select name="language" x-model="language"
                                class="w-full rounded-xl border border-gray-300 bg-gray-50 px-4 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                @foreach($languages as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div x-show="type === 'summary'" x-cloak>
                            <label class="mb-2 block text-sm font-medium text-gray-700">Passage <span class="text-red-500">*</span></label>
                            <select name="passage_id"
                                class="w-full rounded-xl border border-gray-300 bg-gray-50 px-4 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                <option value="">Select passage</option>
                                @foreach($passages as $passage)
                                    <option value="{{ $passage->id }}" @selected(old('passage_id', $questionModel->passage_id ?? '') == $passage->id)>
                                        {{ $passage->title }}
                                    </option>
                                @endforeach
                            </select>
                            @if($passages->isEmpty())
                                <p class="mt-1 text-xs text-amber-600">No passages yet. Create one from Passages menu first.</p>
                            @endif
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-medium text-gray-700">Marks <span class="text-red-500">*</span></label>
                            <input type="number" name="marks" min="1" max="100" required
                                value="{{ old('marks', $questionModel->marks ?? 1) }}"
                                class="w-full rounded-xl border border-gray-300 bg-gray-50 px-4 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-medium text-gray-700">Difficulty <span class="text-red-500">*</span></label>
                            <select name="difficulty" required
                                class="w-full rounded-xl border border-gray-300 bg-gray-50 px-4 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                <option value="">Select difficulty</option>
                                @foreach($difficulties as $level)
                                    <option value="{{ $level }}" @selected(old('difficulty', $questionModel->difficulty ?? '') === $level)>
                                        {{ ucfirst($level) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-md">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b bg-gray-50 px-6 py-4">
                    <div>
                        <h3 class="text-lg font-semibold text-gray-800">Question Content</h3>
                        <p class="text-sm text-gray-500">Write in English, Hindi, or both.</p>
                    </div>
                    <div class="inline-flex rounded-xl border border-gray-200 bg-white p-1 text-sm">
                        <button type="button" @click="previewTab = 'en'" :class="previewTab === 'en' ? 'lang-tab-active' : 'text-gray-600'"
                            class="rounded-lg px-3 py-1.5 font-medium transition">English</button>
                        <button type="button" @click="previewTab = 'hi'" :class="previewTab === 'hi' ? 'lang-tab-active' : 'text-gray-600'"
                            class="rounded-lg px-3 py-1.5 font-medium transition font-hindi">हिंदी</button>
                    </div>
                </div>

                <div class="space-y-6 p-6">
                    <div x-show="showEnglish" x-cloak>
                        <label class="mb-2 block text-sm font-medium text-gray-700">
                            Question (English) <span class="text-red-500" x-show="needsEnglish">*</span>
                        </label>
                        <textarea name="question_text" rows="4" x-model="questionEn"
                            :required="needsEnglish"
                            placeholder="Enter question in English..."
                            class="w-full resize-none rounded-xl border border-gray-300 bg-gray-50 px-4 py-3 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500"></textarea>
                    </div>

                    <div x-show="showHindi" x-cloak>
                        <label class="mb-2 block text-sm font-medium text-gray-700 font-hindi">
                            प्रश्न (हिंदी) <span class="text-red-500" x-show="needsHindi">*</span>
                        </label>
                        <textarea name="question_text_hi" rows="4" x-model="questionHi"
                            :required="needsHindi"
                            placeholder="हिंदी में प्रश्न लिखें..."
                            class="font-hindi w-full resize-none rounded-xl border border-gray-300 bg-gray-50 px-4 py-3 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500"></textarea>
                        <p class="mt-1 text-xs text-gray-500 font-hindi">Tip: Windows Hindi typing — Win + Space to switch keyboard.</p>
                    </div>
                </div>
            </div>

            <div x-show="needsOptions" x-cloak class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-md">
                <div class="border-b bg-gray-50 px-6 py-4">
                    <h3 class="text-lg font-semibold text-gray-800">Answer Options</h3>
                    <p class="text-sm text-gray-500" x-text="type === 'true_false' ? 'True / False question with bilingual labels.' : 'Add up to 4 options and mark the correct answer.'"></p>
                </div>

                <div class="space-y-4 p-6">
                    <template x-for="opt in visibleOptions" :key="opt">
                        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                            <div class="mb-3 flex items-center gap-3">
                                <input type="radio" name="correct_option" :value="opt.toUpperCase()" x-model="correctOption"
                                    class="h-4 w-4 border-gray-300 text-indigo-600 focus:ring-indigo-500">
                                <span class="text-xs font-bold uppercase tracking-wide text-gray-400" x-text="opt"></span>
                                <span class="text-xs text-indigo-600" x-show="correctOption === opt.toUpperCase()">Correct answer</span>
                            </div>

                            <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                                <div x-show="showEnglish">
                                    <label class="mb-1 block text-xs font-medium text-gray-600">English</label>
                                    <input type="text" :name="'option_' + opt" x-model="optionsEn[opt]"
                                        :required="needsOptions && needsEnglish && type !== 'true_false'"
                                        :readonly="type === 'true_false'"
                                        class="w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                </div>
                                <div x-show="showHindi">
                                    <label class="mb-1 block text-xs font-medium text-gray-600 font-hindi">हिंदी</label>
                                    <input type="text" :name="'option_' + opt + '_hi'" x-model="optionsHi[opt]"
                                        :required="needsOptions && needsHindi && type !== 'true_false'"
                                        :readonly="type === 'true_false'"
                                        class="font-hindi w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                </div>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-md">
                <div class="border-b bg-gray-50 px-6 py-4">
                    <h3 class="text-lg font-semibold text-gray-800">Explanation (Optional)</h3>
                    <p class="text-sm text-gray-500">Help students understand the correct answer after the exam.</p>
                </div>
                <div class="grid grid-cols-1 gap-4 p-6 md:grid-cols-2">
                    <div x-show="showEnglish">
                        <label class="mb-2 block text-sm font-medium text-gray-700">Explanation (English)</label>
                        <textarea name="explanation" rows="3"
                            class="w-full resize-none rounded-xl border border-gray-300 bg-gray-50 px-4 py-3 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500">{{ old('explanation', $questionModel->explanation ?? '') }}</textarea>
                    </div>
                    <div x-show="showHindi">
                        <label class="mb-2 block text-sm font-medium text-gray-700 font-hindi">व्याख्या (हिंदी)</label>
                        <textarea name="explanation_hi" rows="3"
                            class="font-hindi w-full resize-none rounded-xl border border-gray-300 bg-gray-50 px-4 py-3 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500">{{ old('explanation_hi', $questionModel->explanation_hi ?? '') }}</textarea>
                    </div>
                </div>
            </div>
        </div>

        <div class="space-y-6 xl:sticky xl:top-6 xl:self-start">
            <div class="overflow-hidden rounded-2xl border border-indigo-100 bg-white shadow-md">
                <div class="border-b bg-indigo-600 px-5 py-4 text-white">
                    <h3 class="font-semibold">Live Preview</h3>
                    <p class="text-sm text-indigo-100">How students will see this question.</p>
                </div>
                <div class="space-y-4 p-5">
                    <div class="flex flex-wrap gap-2 text-xs">
                        <span class="rounded-full bg-indigo-50 px-3 py-1 font-medium text-indigo-700" x-text="typeLabel"></span>
                        <span class="rounded-full bg-emerald-50 px-3 py-1 font-medium text-emerald-700" x-text="languageLabel"></span>
                    </div>

                    <div class="rounded-xl border border-gray-200 bg-gray-50 p-4">
                        <p class="text-xs font-semibold uppercase tracking-wide text-gray-400">Question</p>
                        <p class="mt-2 text-sm font-medium text-gray-800" :class="previewTab === 'hi' ? 'font-hindi' : ''" x-text="previewQuestion || 'Question preview will appear here...'"></p>
                    </div>

                    <div x-show="needsOptions" class="space-y-2">
                        <template x-for="opt in visibleOptions" :key="'preview-' + opt">
                            <div class="flex items-start gap-2 rounded-lg border px-3 py-2 text-sm"
                                :class="correctOption === opt.toUpperCase() ? 'border-green-200 bg-green-50' : 'border-gray-200 bg-white'">
                                <span class="font-semibold text-gray-500" x-text="opt.toUpperCase() + '.'"></span>
                                <span class="text-gray-700" :class="previewTab === 'hi' ? 'font-hindi' : ''" x-text="previewOption(opt)"></span>
                            </div>
                        </template>
                    </div>

                    <div x-show="!needsOptions" class="rounded-xl border border-dashed border-gray-300 px-4 py-6 text-center text-sm text-gray-500">
                        Subjective / passage questions do not show MCQ options.
                    </div>
                </div>
            </div>

            <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
                <h4 class="mb-3 text-sm font-semibold text-gray-800">Quick Tips</h4>
                <ul class="space-y-2 text-xs text-gray-600">
                    <li>• Use <strong>Bilingual</strong> for board-style Hindi + English papers.</li>
                    <li>• <strong>True/False</strong> auto-fills सही / गलत options.</li>
                    <li>• Comprehension questions need a linked passage.</li>
                    <li>• Hindi text is fully supported (UTF-8).</li>
                </ul>
            </div>
        </div>
    </div>

    <div class="mt-8 flex flex-wrap justify-end gap-3">
        <a href="{{ route('admin.questions.index') }}"
            class="rounded-xl border border-gray-300 px-5 py-2.5 text-sm text-gray-700 transition hover:bg-gray-100">
            Cancel
        </a>
        @unless($isEdit)
            <button type="submit" name="save_add_more" value="1"
                class="rounded-xl bg-indigo-100 px-6 py-2.5 text-sm font-medium text-indigo-700 transition hover:bg-indigo-200">
                Save & Add More
            </button>
        @endunless
        <button type="submit"
            class="rounded-xl bg-indigo-600 px-6 py-2.5 text-sm font-medium text-white shadow-sm transition hover:bg-indigo-700">
            {{ $isEdit ? 'Update Question' : 'Save Question' }}
        </button>
    </div>
</form>

@push('script')
<script>
function questionForm(initial) {
    return {
        language: initial.language,
        type: initial.type,
        previewTab: initial.language === 'hi' ? 'hi' : 'en',
        questionEn: initial.questionEn,
        questionHi: initial.questionHi,
        optionsEn: initial.optionsEn,
        optionsHi: initial.optionsHi,
        correctOption: initial.correctOption,

        get showEnglish() {
            return ['en', 'bilingual'].includes(this.language);
        },
        get showHindi() {
            return ['hi', 'bilingual'].includes(this.language);
        },
        get needsEnglish() {
            return this.showEnglish;
        },
        get needsHindi() {
            return this.showHindi;
        },
        get needsOptions() {
            return ['mcq', 'true_false'].includes(this.type);
        },
        get visibleOptions() {
            return this.type === 'true_false' ? ['a', 'b'] : ['a', 'b', 'c', 'd'];
        },
        get typeLabel() {
            const labels = @js($types);
            return labels[this.type] || this.type;
        },
        get languageLabel() {
            const labels = @js($languages);
            return labels[this.language] || this.language;
        },
        get previewQuestion() {
            return this.previewTab === 'hi' ? (this.questionHi || this.questionEn) : (this.questionEn || this.questionHi);
        },
        previewOption(opt) {
            if (this.previewTab === 'hi') {
                return this.optionsHi[opt] || this.optionsEn[opt] || '';
            }
            return this.optionsEn[opt] || this.optionsHi[opt] || '';
        },
        handleTypeChange() {
            if (this.type === 'true_false') {
                this.applyTrueFalseDefaults();
                this.correctOption = 'A';
            }
        },
        applyTrueFalseDefaults() {
            this.optionsEn.a = 'True';
            this.optionsEn.b = 'False';
            this.optionsHi.a = 'सही';
            this.optionsHi.b = 'गलत';
        },
        prepareTrueFalse() {
            if (this.type === 'true_false') {
                this.applyTrueFalseDefaults();
            }
        },
        init() {
            if (this.type === 'true_false' && !this.optionsEn.a) {
                this.applyTrueFalseDefaults();
            }
            this.$watch('language', (value) => {
                if (value === 'hi') this.previewTab = 'hi';
                if (value === 'en') this.previewTab = 'en';
            });
        },
    };
}
</script>
@endpush
