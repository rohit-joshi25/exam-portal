@php
    $passageModel = $passage ?? null;
    $isEdit = filled($passageModel);
    $formAction = $isEdit
        ? route('admin.passages.update', $passageModel->id)
        : route('admin.passages.store');
    $classes = $classes ?? collect();
    $subjectsByClass = $subjectsByClass ?? collect();
    $oldClass = old('class', $passageModel->class ?? request('class', ''));
    $oldSubject = old('subject', $passageModel->subject ?? request('subject', ''));
    $oldTitle = old('title', $passageModel->title ?? '');
    $oldContent = old('content', $passageModel->content ?? '');
@endphp

<form method="POST" action="{{ $formAction }}"
    x-data="passageForm({
        selectedClass: @js($oldClass),
        selectedSubject: @js($oldSubject),
        subjectsByClass: @js(($subjectsByClass instanceof \Illuminate\Support\Collection ? $subjectsByClass : collect($subjectsByClass))->toArray()),
        title: @js($oldTitle),
        content: @js($oldContent),
    })">
    @csrf
    @if($isEdit)
        @method('PUT')
    @endif

    <div class="grid grid-cols-1 gap-8 xl:grid-cols-3">
        <div class="space-y-6 xl:col-span-2">
            <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-md">
                <div class="border-b border-gray-200 bg-gradient-to-r from-indigo-50 to-white px-6 py-5">
                    <h3 class="text-lg font-semibold text-gray-800">Passage details</h3>
                    <p class="mt-1 text-sm text-gray-500">Class, subject, and the reading text students will see.</p>
                </div>

                <div class="space-y-6 p-6">
                    @if ($errors->any())
                        <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                            <ul class="ml-4 list-disc space-y-1">
                                @foreach ($errors->all() as $err)
                                    <li>{{ $err }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="grid grid-cols-1 gap-5 md:grid-cols-2 xl:grid-cols-3">
                        <div>
                            <label class="mb-2 block text-sm font-medium text-gray-700">Class <span class="text-red-500">*</span></label>
                            @if($classes->isNotEmpty())
                                <select name="class" x-model="selectedClass" required
                                    class="w-full rounded-xl border border-gray-300 bg-gray-50 px-4 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                    <option value="">Select class</option>
                                    @foreach($classes as $class)
                                        <option value="{{ $class }}" @selected($oldClass == $class)>{{ $class }}</option>
                                    @endforeach
                                </select>
                                <p class="mt-1 text-xs text-gray-500">
                                    Missing a class?
                                    <a href="{{ route('admin.questions.index') }}#create-class" class="font-medium text-indigo-600 hover:underline">Create Class</a>
                                </p>
                            @else
                                <input type="text" name="class" x-model="selectedClass" required
                                    value="{{ $oldClass }}"
                                    placeholder="e.g. Class 10"
                                    class="w-full rounded-xl border border-gray-300 bg-gray-50 px-4 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            @endif
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-medium text-gray-700">Subject <span class="text-red-500">*</span></label>
                            @if($classes->isNotEmpty())
                                <select name="subject" x-model="selectedSubject" required
                                    class="w-full rounded-xl border border-gray-300 bg-gray-50 px-4 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                    <option value="">Select subject</option>
                                    <template x-for="subj in subjectsForClass" :key="subj">
                                        <option :value="subj" x-text="subj"></option>
                                    </template>
                                </select>
                                <p class="mt-1 text-xs text-gray-500">
                                    Missing a subject?
                                    <a href="{{ route('admin.questions.index', array_filter(['class' => $oldClass ?: null])) }}" class="font-medium text-indigo-600 hover:underline">Open class → Create Subject</a>
                                </p>
                                <p class="mt-1 text-xs text-amber-600" x-show="selectedClass && subjectsForClass.length === 0" x-cloak>
                                    No subjects for this class yet. Create a subject first.
                                </p>
                            @else
                                <input type="text" name="subject" x-model="selectedSubject" required
                                    value="{{ $oldSubject }}"
                                    placeholder="e.g. English"
                                    class="w-full rounded-xl border border-gray-300 bg-gray-50 px-4 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            @endif
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-medium text-gray-700">Title <span class="text-gray-400">(optional)</span></label>
                            <input type="text" name="title" x-model="title"
                                value="{{ $oldTitle }}"
                                placeholder="e.g. The Water Cycle"
                                class="w-full rounded-xl border border-gray-300 bg-gray-50 px-4 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        </div>
                    </div>

                    <div>
                        <div class="mb-2 flex items-end justify-between gap-3">
                            <label class="block text-sm font-medium text-gray-700">
                                Passage / Paragraph <span class="text-red-500">*</span>
                            </label>
                            <span class="text-xs text-gray-400" x-text="(content || '').length + ' characters'"></span>
                        </div>
                        <textarea name="content" x-model="content" rows="12" required
                            placeholder="Write the full passage students will read before answering linked questions..."
                            class="w-full resize-y rounded-xl border border-gray-300 bg-gray-50 px-4 py-3 text-sm leading-relaxed focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500">{{ $oldContent }}</textarea>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-end gap-3 border-t border-gray-200 bg-gray-50 px-6 py-4">
                    <a href="{{ route('admin.passages.index') }}"
                        class="rounded-xl border border-gray-300 bg-white px-5 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-100">
                        Cancel
                    </a>
                    <button type="submit"
                        class="rounded-xl bg-indigo-600 px-6 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700">
                        {{ $isEdit ? 'Update Passage' : 'Save Passage' }}
                    </button>
                </div>
            </div>
        </div>

        <div class="space-y-6">
            <div class="overflow-hidden rounded-2xl border border-indigo-100 bg-white shadow-md">
                <div class="border-b border-indigo-100 bg-indigo-600 px-5 py-4 text-white">
                    <h3 class="text-sm font-semibold uppercase tracking-wide">Live preview</h3>
                    <p class="mt-1 text-xs text-indigo-100">How the passage reads for students.</p>
                </div>
                <div class="space-y-4 p-5">
                    <div class="flex flex-wrap gap-2 text-xs">
                        <span class="rounded-full bg-blue-100 px-3 py-1 font-semibold text-blue-700"
                            x-text="selectedClass || 'Class'"></span>
                        <span class="rounded-full bg-violet-100 px-3 py-1 font-medium text-violet-700"
                            x-text="selectedSubject || 'Subject'"></span>
                    </div>
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-gray-400">Title</p>
                        <p class="mt-1 text-base font-semibold text-gray-800"
                            x-text="title || 'Untitled passage'"></p>
                    </div>
                    <div class="rounded-xl border border-gray-200 bg-gray-50 p-4">
                        <p class="whitespace-pre-wrap text-sm leading-relaxed text-gray-700"
                            x-text="content || 'Passage preview will appear here as you type…'"></p>
                    </div>
                </div>
            </div>

            <div class="rounded-2xl border border-amber-100 bg-amber-50/70 p-5 text-sm text-amber-900">
                <p class="font-semibold">Quick tips</p>
                <ul class="mt-2 list-disc space-y-1.5 pl-4 text-amber-800/90">
                    <li>One passage can power many comprehension questions.</li>
                    <li>Keep paragraphs clear — students see this text during the exam.</li>
                    <li>Match class and subject to the question bank folders.</li>
                </ul>
            </div>
        </div>
    </div>
</form>

@push('script')
<script>
function passageForm(initial) {
    return {
        selectedClass: initial.selectedClass || '',
        selectedSubject: initial.selectedSubject || '',
        subjectsByClass: initial.subjectsByClass || {},
        title: initial.title || '',
        content: initial.content || '',
        get subjectsForClass() {
            const list = this.subjectsByClass[this.selectedClass] || [];
            return Array.isArray(list) ? list : [];
        },
        init() {
            this.$watch('selectedClass', () => {
                if (this.selectedSubject && !this.subjectsForClass.includes(this.selectedSubject)) {
                    this.selectedSubject = '';
                }
            });
        },
    };
}
</script>
@endpush
