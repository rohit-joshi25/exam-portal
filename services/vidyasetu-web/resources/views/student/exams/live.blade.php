@extends('layouts.student')

@section('title', 'Live Exam')

@section('content')
<div class="mx-auto max-w-3xl rounded-3xl border border-amber-200 bg-amber-50 p-8 text-amber-950">
    <h1 class="text-xl font-bold">Live exam runtime — next slice</h1>
    <p class="mt-2 text-sm">Exam #{{ $examId ?? '—' }} UI shell is on web. Full live attempt (exam-engine + proctoring via BFF) comes next.</p>
    @if(!empty($loadError))
        <p class="mt-4 text-sm">{{ $loadError }}</p>
    @endif
    <a href="{{ route('student.exams.index') }}" class="mt-6 inline-flex rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white">Back to exams</a>
</div>
@endsection
