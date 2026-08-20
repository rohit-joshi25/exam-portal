@php
    $passageModel = $passage ?? null;
    $isEdit = filled($passageModel);
    $formAction = $isEdit
        ? route('admin.passages.update', $passageModel->id)
        : route('admin.passages.store');
@endphp

<form method="POST" action="{{ $formAction }}">
    @csrf
    @if($isEdit)
        @method('PUT')
    @endif

    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="space-y-5 p-6">
            @if ($errors->any())
                <div class="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700">
                    <ul class="ml-3 list-disc">
                        @foreach ($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="grid gap-4 md:grid-cols-3">
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Class <span class="text-red-500">*</span></label>
                    <input type="text" name="class" required
                        value="{{ old('class', $passageModel->class ?? '') }}"
                        class="w-full rounded-lg border-gray-300">
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Subject <span class="text-red-500">*</span></label>
                    <input type="text" name="subject" required
                        value="{{ old('subject', $passageModel->subject ?? '') }}"
                        class="w-full rounded-lg border-gray-300">
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Title (optional)</label>
                    <input type="text" name="title"
                        value="{{ old('title', $passageModel->title ?? '') }}"
                        class="w-full rounded-lg border-gray-300">
                </div>
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700">
                    Passage / Paragraph <span class="text-red-500">*</span>
                </label>
                <textarea name="content" rows="8" required
                    class="w-full rounded-lg border-gray-300"
                    placeholder="Write the full passage here...">{{ old('content', $passageModel->content ?? '') }}</textarea>
            </div>
        </div>

        <div class="flex justify-end gap-3 border-t px-6 py-4">
            <a href="{{ route('admin.passages.index') }}"
                class="rounded-lg border border-gray-300 bg-white px-5 py-2 text-sm text-gray-700 hover:bg-gray-50">
                Cancel
            </a>
            <button type="submit"
                class="rounded-lg bg-indigo-600 px-6 py-2 text-sm font-medium text-white hover:bg-indigo-700">
                {{ $isEdit ? 'Update Passage' : 'Save Passage' }}
            </button>
        </div>
    </div>
</form>
