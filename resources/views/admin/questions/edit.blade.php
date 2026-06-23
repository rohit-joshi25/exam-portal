@extends('layouts.admin')

@section('title', 'Edit Question')

@section('content')
<div class="mx-auto max-w-7xl space-y-8 py-8">

    <div class="flex flex-col gap-3 border-b bg-gray-50 px-6 py-5 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-lg font-semibold text-gray-800">Edit Question</h2>
            <p class="text-sm text-gray-500">Update question details, Hindi content, and answer options.</p>
        </div>
        <a href="{{ route('admin.questions.index') }}"
            class="rounded-xl border border-gray-300 px-4 py-2 text-sm text-gray-700 transition hover:bg-gray-100">
            Back
        </a>
    </div>

    @include('admin.questions._form', ['question' => $question])

</div>
@endsection
