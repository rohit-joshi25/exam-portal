@extends('layouts.admin')

@section('title', 'Edit Passage')

@section('content')
<div class="mx-auto max-w-7xl space-y-8 py-6">
    <div class="flex flex-col gap-3 border-b border-gray-200 bg-gray-50 px-4 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
        <div>
            <h2 class="text-lg font-semibold text-gray-800">Edit Passage</h2>
            <p class="text-sm text-gray-500">Updates apply to all questions linked to this passage.</p>
        </div>
        <a href="{{ route('admin.passages.index') }}"
            class="inline-flex items-center justify-center rounded-xl border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-100">
            ← Back to Passages
        </a>
    </div>

    @include('admin.passages._form', ['passage' => $passage])
</div>
@endsection
