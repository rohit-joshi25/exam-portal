@php
    $questionModel = $question ?? null;
    $isEdit = filled($questionModel);
    $formAction = $isEdit
        ? route('admin.questions.update', $questionModel->id)
        : route('admin.questions.store');
    $oldLanguage = old('language', $questionModel->language ?? 'en');
    $oldType = old('type', $questionModel->type ?? 'mcq');
@endphp

@push('styles')
<link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Devanagari:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
    .font-hindi { font-family: 'Noto Sans Devanagari', 'Inter', sans-serif; }
    .lang-tab-active { background: #eef2ff; color: #4338ca; border-color: #c7d2fe; }
</style>
@endpush

<form method="POST" action="{{ $formAction }}" enctype="multipart/form-data"
    x-data="questionForm({
        language: @js($oldLanguage),
        type: @js($oldType),
        previewTab: 'en',
        selectedClass: @js(old('class', $questionModel->class ?? request('class', ''))),
        selectedSubject: @js(old('subject', $questionModel->subject ?? request('subject', ''))),
        subjectsByClass: @js(($subjectsByClass ?? collect())->toArray()),
        questionEn: @js(old('question_text', $questionModel->question_text ?? '')),
        questionHi: @js(old('question_text_hi', $questionModel->question_text_hi ?? '')),
        questionImageUrl: @js(($questionModel?->question_image) ? public_storage_url($questionModel->question_image) : null),
        optionImageUrls: {
            a: @js(($questionModel?->option_a_image) ? public_storage_url($questionModel->option_a_image) : null),
            b: @js(($questionModel?->option_b_image) ? public_storage_url($questionModel->option_b_image) : null),
            c: @js(($questionModel?->option_c_image) ? public_storage_url($questionModel->option_c_image) : null),
            d: @js(($questionModel?->option_d_image) ? public_storage_url($questionModel->option_d_image) : null),
        },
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
        correctOption: @js(strtoupper(explode(',', (string) old('correct_option', $questionModel->correct_option ?? 'A'))[0] ?: 'A')),
        correctOptions: @js(array_values(array_filter(explode(',', strtoupper((string) old('correct_option', $questionModel->correct_option ?? '')))))),
    })"
    @submit="if (prepareTrueFalse() === false) $event.preventDefault()">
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
                            <select name="class" x-model="selectedClass" required
                                class="w-full rounded-xl border border-gray-300 bg-gray-50 px-4 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                <option value="">Select class</option>
                                @foreach($classes as $class)
                                    <option value="{{ $class }}" @selected(old('class', $questionModel->class ?? request('class', '')) == $class)>{{ $class }}</option>
                                @endforeach
                            </select>
                            <p class="mt-1 text-xs text-gray-500">
                                Missing a class?
                                <a href="{{ route('admin.questions.index') }}#create-class" class="font-medium text-indigo-600 hover:underline">Create Class</a>
                            </p>
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-medium text-gray-700">Subject <span class="text-red-500">*</span></label>
                            <select name="subject" x-model="selectedSubject" required
                                class="w-full rounded-xl border border-gray-300 bg-gray-50 px-4 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                <option value="">Select subject</option>
                                <template x-for="subj in subjectsForClass" :key="subj">
                                    <option :value="subj" x-text="subj"></option>
                                </template>
                            </select>
                            <p class="mt-1 text-xs text-gray-500">
                                Missing a subject?
                                <a href="{{ route('admin.questions.index', array_filter(['class' => old('class', $questionModel->class ?? null)])) }}" class="font-medium text-indigo-600 hover:underline">Open class → Create Subject</a>
                            </p>
                            <p class="mt-1 text-xs text-amber-600" x-show="selectedClass && subjectsForClass.length === 0" x-cloak>
                                No subjects for this class yet. Create a subject first.
                            </p>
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
                                <p class="mt-1 text-xs text-amber-600">No passages yet. Create one from <a href="{{ route('admin.passages.create') }}" class="underline">Passages → Add Passage</a> first.</p>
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

                    <div class="rounded-xl border border-dashed border-gray-300 bg-gray-50 p-4">
                        <label class="mb-2 block text-sm font-medium text-gray-700">Question image (optional)</label>
                        <p class="mb-3 text-xs text-gray-500">JPG, PNG, or WEBP · max 5 MB. Shown to students under the question text.</p>
                        <input type="file" name="question_image" accept="image/jpeg,image/png,image/webp"
                            @change="onImagePick($event, 'question')"
                            class="block w-full text-sm text-gray-600 file:mr-3 file:rounded-lg file:border-0 file:bg-indigo-50 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-indigo-700 hover:file:bg-indigo-100">
                        <div x-show="questionImagePreview || questionImageUrl" class="mt-3 flex flex-wrap items-start gap-3" x-cloak>
                            <img :src="questionImagePreview || questionImageUrl" alt="Question preview"
                                class="max-h-40 max-w-full rounded-lg border border-gray-200 object-contain bg-white">
                            <label class="inline-flex items-center gap-2 text-xs text-red-600" x-show="questionImageUrl && !questionImagePreview">
                                <input type="checkbox" name="remove_question_image" value="1" class="rounded border-gray-300 text-red-600 focus:ring-red-500">
                                Remove current image
                            </label>
                        </div>
                        @error('question_image')
                            <p class="mt-2 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            <div x-show="needsOptions" x-cloak class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-md">
                <div class="border-b bg-gray-50 px-6 py-4">
                    <h3 class="text-lg font-semibold text-gray-800">Answer Options</h3>
                    <p class="text-sm text-gray-500"
                        x-text="type === 'true_false'
                            ? 'True / False question with bilingual labels.'
                            : (type === 'msq'
                                ? 'Add up to 4 options and mark all correct answers (select at least two).'
                                : 'Add up to 4 options and mark the correct answer.')"></p>
                </div>

                <div class="space-y-4 p-6">
                    <input type="hidden" name="correct_option" :value="type === 'msq' ? correctOptionsSorted : correctOption">
                    <template x-for="opt in visibleOptions" :key="opt">
                        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                            <div class="mb-3 flex items-center gap-3">
                                <template x-if="type === 'msq'">
                                    <input type="checkbox" :value="opt.toUpperCase()" x-model="correctOptions"
                                        class="h-4 w-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                                </template>
                                <template x-if="type !== 'msq'">
                                    <input type="radio" name="correct_option_ui" :value="opt.toUpperCase()" x-model="correctOption"
                                        class="h-4 w-4 border-gray-300 text-indigo-600 focus:ring-indigo-500">
                                </template>
                                <span class="text-xs font-bold uppercase tracking-wide text-gray-400" x-text="opt"></span>
                                <span class="text-xs text-indigo-600"
                                    x-show="type === 'msq' ? correctOptions.includes(opt.toUpperCase()) : correctOption === opt.toUpperCase()"
                                    x-text="type === 'msq' ? 'Correct (one of)' : 'Correct answer'"></span>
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

                            <div class="mt-3 rounded-lg border border-dashed border-gray-200 bg-gray-50 p-3">
                                <label class="mb-1 block text-xs font-medium text-gray-600">Option image (optional)</label>
                                <input type="file" :name="'option_' + opt + '_image'" accept="image/jpeg,image/png,image/webp"
                                    @change="onImagePick($event, 'option', opt)"
                                    class="block w-full text-xs text-gray-600 file:mr-2 file:rounded-md file:border-0 file:bg-indigo-50 file:px-2 file:py-1.5 file:text-xs file:font-semibold file:text-indigo-700">
                                <div x-show="optionImagePreviews[opt] || optionImageUrls[opt]" class="mt-2 flex flex-wrap items-start gap-2" x-cloak>
                                    <img :src="optionImagePreviews[opt] || optionImageUrls[opt]" alt="Option preview"
                                        class="max-h-24 max-w-full rounded border border-gray-200 object-contain bg-white">
                                    <label class="inline-flex items-center gap-1.5 text-[11px] text-red-600"
                                        x-show="optionImageUrls[opt] && !optionImagePreviews[opt]">
                                        <input type="checkbox" :name="'remove_option_' + opt + '_image'" value="1"
                                            class="rounded border-gray-300 text-red-600 focus:ring-red-500">
                                        Remove
                                    </label>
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
                        <img x-show="questionImagePreview || questionImageUrl" :src="questionImagePreview || questionImageUrl"
                            alt="Question" class="mt-3 max-h-36 max-w-full rounded-lg border border-gray-200 object-contain bg-white" x-cloak>
                    </div>

                    <div x-show="needsOptions" class="space-y-2">
                        <template x-for="opt in visibleOptions" :key="'preview-' + opt">
                            <div class="flex items-start gap-2 rounded-lg border px-3 py-2 text-sm"
                                :class="isCorrectOpt(opt) ? 'border-green-200 bg-green-50' : 'border-gray-200 bg-white'">
                                <span class="font-semibold text-gray-500" x-text="opt.toUpperCase() + '.'"></span>
                                <div class="min-w-0 flex-1">
                                    <span class="text-gray-700" :class="previewTab === 'hi' ? 'font-hindi' : ''" x-text="previewOption(opt)"></span>
                                    <img x-show="optionImagePreviews[opt] || optionImageUrls[opt]"
                                        :src="optionImagePreviews[opt] || optionImageUrls[opt]"
                                        alt="Option" class="mt-2 max-h-20 max-w-full rounded border border-gray-200 object-contain bg-white" x-cloak>
                                </div>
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
                    <li>• Upload images on the question and/or each option (diagrams, figures).</li>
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
        selectedClass: initial.selectedClass || '',
        selectedSubject: initial.selectedSubject || '',
        subjectsByClass: initial.subjectsByClass || {},
        questionEn: initial.questionEn,
        questionHi: initial.questionHi,
        questionImageUrl: initial.questionImageUrl || null,
        questionImagePreview: null,
        optionImageUrls: initial.optionImageUrls || { a: null, b: null, c: null, d: null },
        optionImagePreviews: { a: null, b: null, c: null, d: null },
        optionsEn: initial.optionsEn,
        optionsHi: initial.optionsHi,
        correctOption: initial.correctOption || 'A',
        correctOptions: Array.isArray(initial.correctOptions)
            ? initial.correctOptions.map((v) => String(v).toUpperCase()).filter(Boolean)
            : [],

        get subjectsForClass() {
            const list = this.subjectsByClass[this.selectedClass] || [];
            return Array.isArray(list) ? list : Object.values(list);
        },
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
            return ['mcq', 'msq', 'true_false'].includes(this.type);
        },
        get visibleOptions() {
            return this.type === 'true_false' ? ['a', 'b'] : ['a', 'b', 'c', 'd'];
        },
        get correctOptionsSorted() {
            return [...new Set((this.correctOptions || []).map((v) => String(v).toUpperCase()).filter(Boolean))].sort().join(',');
        },
        isCorrectOpt(opt) {
            const letter = String(opt).toUpperCase();
            if (this.type === 'msq') {
                return (this.correctOptions || []).map((v) => String(v).toUpperCase()).includes(letter);
            }
            return this.correctOption === letter;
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
        onImagePick(event, kind, opt) {
            const file = event.target.files && event.target.files[0];
            if (!file) {
                if (kind === 'question') this.questionImagePreview = null;
                else if (opt) this.optionImagePreviews[opt] = null;
                return;
            }
            const url = URL.createObjectURL(file);
            if (kind === 'question') {
                this.questionImagePreview = url;
            } else if (opt) {
                this.optionImagePreviews[opt] = url;
            }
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
            this.optionsHi.b = 'गलت';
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
            const emitContext = () => {
                window.dispatchEvent(new CustomEvent('qb-context', {
                    detail: {
                        class: this.selectedClass || '',
                        subject: this.selectedSubject || '',
                    },
                }));
            };
            this.$watch('language', (value) => {
                if (value === 'hi') this.previewTab = 'hi';
                if (value === 'en') this.previewTab = 'en';
            });
            this.$watch('selectedClass', () => {
                if (this.selectedSubject && !this.subjectsForClass.includes(this.selectedSubject)) {
                    this.selectedSubject = '';
                }
                emitContext();
            });
            this.$watch('selectedSubject', () => emitContext());
            emitContext();
        },
    };
}
</script>
@endpush
