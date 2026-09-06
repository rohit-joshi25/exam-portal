@extends('layouts.admin')

@section('title', 'Question Bank')

@section('content')
@push('styles')
<link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Devanagari:wght@400;500;600&display=swap" rel="stylesheet">
<style>
.font-hindi { font-family: 'Noto Sans Devanagari', 'Inter', sans-serif; }
dialog.qb-modal {
    position: fixed;
    inset: 0;
    margin: auto;
    max-width: 28rem;
    width: calc(100% - 2rem);
    border: 0;
    padding: 0;
    border-radius: 1rem;
}
dialog.qb-modal::backdrop {
    background: rgb(15 23 42 / 0.45);
}
</style>
@endpush
@php
    $selectedClass = request('class');
    $selectedSubject = request('subject');
    $subjectFolders = $subjectFolders ?? collect();
    $classLabel = function ($name) {
        $name = trim((string) $name);
        return preg_match('/^class\b/i', $name) ? $name : ('Class '.$name);
    };
@endphp
<div class="max-w-7xl mx-auto space-y-6">
    <div class="overflow-hidden rounded-3xl border border-gray-200 bg-white shadow-sm">
        <div class="flex flex-col gap-4 border-b px-4 py-4 sm:px-6 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <h2 class="text-lg font-semibold text-gray-800">Question Bank</h2>
                <p class="mt-1 text-sm text-gray-500">Browse by class → subject folder → questions.</p>
            </div>

            <div class="flex flex-wrap items-center gap-2 lg:gap-3">
                @if(!filled($selectedClass))
                    <button type="button" onclick="document.getElementById('create-class-modal').showModal()"
                        class="inline-flex items-center justify-center rounded-2xl border border-indigo-200 bg-indigo-50 px-4 py-2.5 text-sm font-medium text-indigo-700 transition hover:bg-indigo-100">
                        <i class="bi bi-folder-plus mr-1.5"></i> Create Class
                    </button>
                @elseif(!filled($selectedSubject))
                    <button type="button" onclick="document.getElementById('create-subject-modal').showModal()"
                        class="inline-flex items-center justify-center rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-sm font-medium text-emerald-700 transition hover:bg-emerald-100">
                        <i class="bi bi-journal-plus mr-1.5"></i> Create Subject
                    </button>
                @else
                    <a href="{{ route('admin.questions.bulk.form') }}"
                        class="inline-flex items-center justify-center rounded-2xl bg-green-600 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-green-700">
                        Bulk Upload
                    </a>
                    <a href="{{ route('admin.questions.create', ['class' => $selectedClass, 'subject' => $selectedSubject]) }}"
                        class="inline-flex items-center justify-center rounded-2xl bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-indigo-700">
                        Add Question
                    </a>
                @endif
            </div>
        </div>

        {{-- Level 1: Class folders --}}
        @if(!filled($selectedClass))
            <div class="grid grid-cols-2 gap-4 p-4 sm:p-6 md:grid-cols-4 lg:grid-cols-6">
                @forelse($classes as $class)
                    <a href="{{ route('admin.questions.index', ['class' => $class]) }}"
                        class="rounded-2xl border border-gray-200 bg-white p-5 text-center shadow-sm transition hover:border-indigo-300 hover:shadow-md">
                        <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
                            <i class="bi bi-folder2-open text-xl"></i>
                        </div>
                        <div class="text-xl font-bold text-indigo-600">{{ $classLabel($class) }}</div>
                        <div class="mt-2 text-sm text-gray-500">Open subjects</div>
                    </a>
                @empty
                    <div class="col-span-full text-center text-gray-500">No classes available. Use Create Class to add one.</div>
                @endforelse
            </div>

        {{-- Level 2: Subject folders within class --}}
        @elseif(!filled($selectedSubject))
            <div class="flex flex-col gap-3 border-b bg-gray-50 px-4 py-4 sm:px-6 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-400">Class folder</p>
                    <h2 class="text-lg font-semibold text-gray-800">{{ $classLabel($selectedClass) }} — Subjects</h2>
                </div>
                <a href="{{ route('admin.questions.index') }}" class="text-sm text-indigo-600 hover:underline">← Back to Classes</a>
            </div>

            <div class="grid grid-cols-1 gap-4 p-4 sm:grid-cols-2 sm:p-6 md:grid-cols-3 lg:grid-cols-4">
                @forelse($subjectFolders as $folder)
                    @php
                        $subjectName = is_array($folder) ? ($folder['subject'] ?? '') : (string) $folder;
                        $count = is_array($folder) ? ($folder['questions_count'] ?? null) : null;
                    @endphp
                    <a href="{{ route('admin.questions.index', ['class' => $selectedClass, 'subject' => $subjectName]) }}"
                        class="group rounded-2xl border border-gray-200 bg-white p-5 shadow-sm transition hover:border-emerald-300 hover:shadow-md">
                        <div class="flex items-start gap-3">
                            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 group-hover:bg-emerald-100">
                                <i class="bi bi-folder-fill text-lg"></i>
                            </div>
                            <div class="min-w-0">
                                <div class="truncate text-base font-semibold text-gray-900">{{ $subjectName }}</div>
                                <div class="mt-1 text-sm text-gray-500">
                                    @if($count !== null)
                                        {{ $count }} {{ \Illuminate\Support\Str::plural('question', (int) $count) }}
                                    @else
                                        View questions
                                    @endif
                                </div>
                            </div>
                        </div>
                    </a>
                @empty
                    <div class="col-span-full rounded-2xl border border-dashed border-slate-300 px-4 py-10 text-center text-gray-500">
                        No subjects for this class yet. Click <span class="font-medium text-emerald-700">Create Subject</span> above.
                    </div>
                @endforelse
            </div>

        {{-- Level 3: Questions in class + subject --}}
        @else
            <div class="flex flex-col gap-3 border-b bg-gray-50 px-4 py-4 sm:px-6 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-400">
                        {{ $classLabel($selectedClass) }} / {{ $selectedSubject }}
                    </p>
                    <h2 class="text-lg font-semibold text-gray-800">{{ $selectedSubject }} Questions</h2>
                </div>
                <div class="flex flex-wrap items-center gap-3 text-sm">
                    <a href="{{ route('admin.questions.index', ['class' => $selectedClass]) }}" class="text-indigo-600 hover:underline">← Back to Subjects</a>
                    <a href="{{ route('admin.questions.index') }}" class="text-gray-500 hover:underline">All Classes</a>
                </div>
            </div>

            <div class="space-y-4 p-4 sm:hidden">
                @forelse($questions as $q)
                    <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4 shadow-sm">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <div class="text-xs font-semibold uppercase tracking-wide text-gray-400">
                                    #{{ $loop->iteration + ($questions->currentPage() - 1) * $questions->perPage() }}
                                </div>
                                <div class="mt-1 text-sm font-semibold text-indigo-700">{{ $q->subject }}</div>
                            </div>
                            <span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-medium text-gray-700">{{ $q->difficulty }}</span>
                        </div>

                        <div class="mt-4 text-sm font-medium text-gray-800">{{ $q->question_text ?: $q->question_text_hi }}</div>
                        @if($q->question_text_hi && $q->question_text)
                            <div class="mt-1 text-sm text-gray-600 font-hindi">{{ $q->question_text_hi }}</div>
                        @endif
                        @if(!empty($q->question_image))
                            <img src="{{ public_storage_url($q->question_image) }}" alt="Question" class="mt-3 max-h-32 max-w-full rounded-lg border border-gray-200 object-contain bg-white">
                        @endif

                        <div class="mt-3 space-y-2 text-xs text-gray-600">
                            <div class="flex gap-2"><span class="font-semibold">A.</span><span class="{{ strtoupper($q->correct_option) === 'A' ? 'font-semibold text-green-600' : '' }}">{{ $q->option_a }}@if($q->option_a_hi) <span class="font-hindi text-gray-500">/ {{ $q->option_a_hi }}</span>@endif</span></div>
                            <div class="flex gap-2"><span class="font-semibold">B.</span><span class="{{ strtoupper($q->correct_option) === 'B' ? 'font-semibold text-green-600' : '' }}">{{ $q->option_b }}@if($q->option_b_hi) <span class="font-hindi text-gray-500">/ {{ $q->option_b_hi }}</span>@endif</span></div>
                            <div class="flex gap-2"><span class="font-semibold">C.</span><span class="{{ strtoupper($q->correct_option) === 'C' ? 'font-semibold text-green-600' : '' }}">{{ $q->option_c }}@if($q->option_c_hi) <span class="font-hindi text-gray-500">/ {{ $q->option_c_hi }}</span>@endif</span></div>
                            <div class="flex gap-2"><span class="font-semibold">D.</span><span class="{{ strtoupper($q->correct_option) === 'D' ? 'font-semibold text-green-600' : '' }}">{{ $q->option_d }}@if($q->option_d_hi) <span class="font-hindi text-gray-500">/ {{ $q->option_d_hi }}</span>@endif</span></div>
                        </div>

                        <div class="mt-4 flex items-center justify-between gap-3">
                            <span class="rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">Correct: {{ strtoupper($q->correct_option) }}</span>
                            <span class="rounded-full bg-indigo-50 px-3 py-1 text-xs font-semibold text-indigo-700">{{ $q->marks }} Marks</span>
                        </div>

                        <div class="mt-4 flex flex-wrap gap-2">
                            <a href="{{ route('admin.questions.edit', $q->id) }}" class="rounded-xl bg-blue-50 px-3 py-2 text-xs font-medium text-blue-700">Edit</a>
                            <form method="POST" action="{{ route('admin.questions.destroy', $q->id) }}" data-confirm="Delete this question?" data-confirm-danger data-confirm-ok="Delete">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="rounded-xl bg-red-50 px-3 py-2 text-xs font-medium text-red-700">Delete</button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="rounded-2xl border border-dashed border-slate-300 px-4 py-10 text-center text-gray-500">No questions found in this subject.</div>
                @endforelse
            </div>

            <div class="hidden overflow-x-auto sm:block">
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-100 text-xs uppercase text-gray-600">
                        <tr>
                            <th class="px-4 py-3 text-left">#</th>
                            <th class="px-4 py-3 text-left">Language</th>
                            <th class="px-4 py-3 text-left">Question</th>
                            <th class="px-4 py-3 text-left">Marks</th>
                            <th class="px-4 py-3 text-left">Difficulty</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @forelse($questions as $q)
                            <tr class="transition hover:bg-gray-50">
                                <td class="px-4 py-3 font-medium text-gray-500">
                                    {{ $loop->iteration + ($questions->currentPage() - 1) * $questions->perPage() }}
                                </td>
                                <td class="px-4 py-3">
                                    <span class="rounded-full bg-emerald-50 px-2 py-1 text-xs">{{ $q->languageLabel() }}</span>
                                </td>
                                <td class="space-y-2 px-4 py-3 text-gray-700">
                                    <div class="font-medium text-gray-800">{{ $q->question_text ?: $q->question_text_hi }}</div>
                                    @if($q->question_text_hi && $q->question_text)
                                        <div class="text-sm text-gray-600 font-hindi">{{ $q->question_text_hi }}</div>
                                    @endif
                                    @if(!empty($q->question_image))
                                        <img src="{{ public_storage_url($q->question_image) }}" alt="Question" class="mt-2 max-h-28 max-w-xs rounded-lg border border-gray-200 object-contain bg-white">
                                    @endif
                                    <div class="space-y-1 text-xs">
                                        <div class="flex gap-2"><span class="font-semibold">A.</span><span class="{{ strtoupper($q->correct_option) === 'A' ? 'font-semibold text-green-600' : '' }}">{{ $q->option_a }}@if($q->option_a_hi) <span class="font-hindi text-gray-500">/ {{ $q->option_a_hi }}</span>@endif</span></div>
                                        <div class="flex gap-2"><span class="font-semibold">B.</span><span class="{{ strtoupper($q->correct_option) === 'B' ? 'font-semibold text-green-600' : '' }}">{{ $q->option_b }}@if($q->option_b_hi) <span class="font-hindi text-gray-500">/ {{ $q->option_b_hi }}</span>@endif</span></div>
                                        <div class="flex gap-2"><span class="font-semibold">C.</span><span class="{{ strtoupper($q->correct_option) === 'C' ? 'font-semibold text-green-600' : '' }}">{{ $q->option_c }}@if($q->option_c_hi) <span class="font-hindi text-gray-500">/ {{ $q->option_c_hi }}</span>@endif</span></div>
                                        <div class="flex gap-2"><span class="font-semibold">D.</span><span class="{{ strtoupper($q->correct_option) === 'D' ? 'font-semibold text-green-600' : '' }}">{{ $q->option_d }}@if($q->option_d_hi) <span class="font-hindi text-gray-500">/ {{ $q->option_d_hi }}</span>@endif</span></div>
                                    </div>
                                    <div class="mt-2">
                                        <span class="rounded-full bg-green-100 px-2 py-1 text-xs text-green-700">Correct: {{ strtoupper($q->correct_option) }}</span>
                                    </div>
                                </td>
                                <td class="px-4 py-3">{{ $q->marks }}</td>
                                <td class="px-4 py-3">
                                    <span class="rounded-full bg-gray-100 px-2 py-1 text-xs">{{ $q->difficulty }}</span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div class="inline-flex gap-2">
                                        <a href="{{ route('admin.questions.edit', $q->id) }}" class="rounded-lg bg-blue-50 px-3 py-1.5 text-xs font-medium text-blue-700 transition hover:bg-blue-100">Edit</a>
                                        <form method="POST" action="{{ route('admin.questions.destroy', $q->id) }}" data-confirm="Delete this question?" data-confirm-danger data-confirm-ok="Delete">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rounded-lg bg-red-50 px-3 py-1.5 text-xs font-medium text-red-700 transition hover:bg-red-100">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-10 text-center text-gray-500">No questions found in this subject.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if(method_exists($questions, 'hasPages') && $questions->hasPages())
                <div class="border-t bg-gray-50 px-4 py-4 sm:px-6">
                    {{ $questions->appends(request()->query())->links() }}
                </div>
            @endif
        @endif
    </div>
</div>

<dialog id="create-class-modal" class="qb-modal shadow-xl">
    <form method="POST" action="{{ route('admin.questions.classes.store') }}" class="p-6">
        @csrf
        <h3 class="text-lg font-semibold text-gray-900">Create Class</h3>
        <p class="mt-1 text-sm text-gray-500">Adds a class folder in Question Bank. Required before creating subjects.</p>
        <label class="mt-4 mb-1 block text-sm font-medium text-gray-700">Class name <span class="text-red-500">*</span></label>
        <input type="text" name="name" required maxlength="50" placeholder="e.g. Class 10"
            value="{{ old('name') }}"
            class="w-full rounded-xl border border-gray-300 bg-gray-50 px-4 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500">
        @error('name')
            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
        @enderror
        <div class="mt-5 flex justify-end gap-2">
            <button type="button" onclick="document.getElementById('create-class-modal').close()"
                class="rounded-xl border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">Cancel</button>
            <button type="submit" class="rounded-xl bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">Create Class</button>
        </div>
    </form>
</dialog>

<dialog id="create-subject-modal" class="qb-modal shadow-xl">
    <form method="POST" action="{{ route('admin.questions.subjects.store') }}" class="p-6">
        @csrf
        <h3 class="text-lg font-semibold text-gray-900">Create Subject</h3>
        <p class="mt-1 text-sm text-gray-500">Adds a subject folder under this class.</p>
        <label class="mt-4 mb-1 block text-sm font-medium text-gray-700">Class <span class="text-red-500">*</span></label>
        @if(filled($selectedClass))
            <input type="hidden" name="class_name" value="{{ $selectedClass }}">
            <div class="w-full rounded-xl border border-gray-200 bg-gray-100 px-4 py-2.5 text-sm text-gray-800">{{ $classLabel($selectedClass) }}</div>
        @else
            <select name="class_name" required
                class="w-full rounded-xl border border-gray-300 bg-gray-50 px-4 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                <option value="">Select class</option>
                @foreach($classes as $class)
                    <option value="{{ $class }}" @selected(old('class_name') == $class)>{{ $classLabel($class) }}</option>
                @endforeach
            </select>
        @endif
        @error('class_name')
            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
        @enderror
        <label class="mt-3 mb-1 block text-sm font-medium text-gray-700">Subject name <span class="text-red-500">*</span></label>
        <input type="text" name="name" required maxlength="100" placeholder="e.g. Mathematics"
            value="{{ old('name') }}"
            class="w-full rounded-xl border border-gray-300 bg-gray-50 px-4 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500">
        @error('name')
            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
        @enderror
        <div class="mt-5 flex justify-end gap-2">
            <button type="button" onclick="document.getElementById('create-subject-modal').close()"
                class="rounded-xl border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">Cancel</button>
            <button type="submit" class="rounded-xl bg-emerald-600 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-700">Create Subject</button>
        </div>
    </form>
</dialog>

@if($errors->any())
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const hasSubjectError = @json($errors->has('class_name') || ($errors->has('name') && old('class_name') !== null));
        const el = document.getElementById(hasSubjectError ? 'create-subject-modal' : 'create-class-modal');
        if (el) el.showModal();
    });
</script>
@endif
<script>
document.addEventListener('DOMContentLoaded', () => {
    if (location.hash === '#create-class') document.getElementById('create-class-modal')?.showModal();
    if (location.hash === '#create-subject') document.getElementById('create-subject-modal')?.showModal();
});
</script>
@endsection
