@extends('layouts.admin')

@section('title', 'Edit Passage')

@section('content')
<div class="mx-auto max-w-4xl space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-semibold text-gray-800">Edit Passage</h1>
            <p class="text-sm text-gray-500">Updates apply to all questions linked to this passage.</p>
        </div>
        <a href="{{ route('admin.passages.index') }}"
            class="rounded-lg border px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
            Back
        </a>
    </div>

    @include('admin.passages._form', ['passage' => $passage])
</div>
@endsection
