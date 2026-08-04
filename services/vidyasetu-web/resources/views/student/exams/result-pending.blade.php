@extends('layouts.student')

@section('title', 'Result Status')

@section('content')
@php $status = $status ?? 'pending'; @endphp
<div class="mx-auto max-w-3xl space-y-6">
    @if(!empty($loadError))
        <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">{{ $loadError }}</div>
        <a href="{{ route('student.results.index') }}" class="inline-flex items-center rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Back to results</a>
    @elseif($status === 'pending')
        @include('student.partials.page-hero', [
            'badge' => 'Under Review',
            'icon' => 'bi-hourglass-split',
            'title' => 'Result Under Review',
            'description' => 'Your submission has been received and is waiting for administrative approval before publication.',
        ])

        <section class="rounded-3xl border border-amber-100 bg-white p-8 text-center shadow-sm">
            <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-2xl bg-amber-50 text-3xl text-amber-500">
                <i class="bi bi-hourglass-split"></i>
            </div>
            <p class="text-sm leading-relaxed text-gray-600">
                Results are reviewed to ensure accuracy and exam integrity. You will be notified once your scorecard is published.
            </p>
            <a href="{{ route('student.results.index') }}" class="mt-6 inline-flex items-center rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">
                Back to results
            </a>
        </section>
    @elseif($status === 'rejected')
        @include('student.partials.page-hero', [
            'badge' => 'Not Approved',
            'icon' => 'bi-x-circle',
            'title' => 'Result Not Approved',
            'description' => 'This attempt was not approved for publication. Please contact your institution for clarification.',
        ])

        <section class="rounded-3xl border border-rose-100 bg-white p-8 text-center shadow-sm">
            <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-2xl bg-rose-50 text-3xl text-rose-500">
                <i class="bi bi-x-circle"></i>
            </div>
            <p class="text-sm leading-relaxed text-gray-600">
                If you believe this is an error, reach out to your exam coordinator or school administrator with your exam details.
            </p>
            <a href="{{ route('student.results.index') }}" class="mt-6 inline-flex items-center rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">
                Back to results
            </a>
        </section>
    @else
        <div class="rounded-xl border border-gray-200 bg-white px-4 py-3 text-sm text-gray-700">Result status: {{ $status }}</div>
        <a href="{{ route('student.results.index') }}" class="inline-flex items-center rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Back to results</a>
    @endif
</div>
@endsection
