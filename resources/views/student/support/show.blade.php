@extends('layouts.student')

@section('title', $ticket['public_id'] ?? 'Ticket')

@section('content')
<div class="mx-auto max-w-3xl space-y-6">
    <div>
        <a href="{{ route('student.support.index') }}" class="text-sm text-indigo-700 hover:underline">Back to tickets</a>
        <h1 class="mt-2 text-2xl font-semibold text-gray-800">{{ $ticket['subject'] ?? 'Ticket' }}</h1>
        <p class="mt-1 text-sm text-gray-500">{{ $ticket['public_id'] ?? '' }} · {{ str_replace('_', ' ', $ticket['status'] ?? '') }}</p>
    </div>
    @include('partials.support-flash')
    @include('partials.support-thread', ['ticket' => $ticket])

    @if(($ticket['status'] ?? '') !== 'closed')
        <form method="POST" action="{{ route('student.support.reply', $ticket['id']) }}" class="space-y-3 rounded-3xl border border-gray-200 bg-white p-5 shadow-sm">
            @csrf
            <textarea name="body" rows="4" class="w-full rounded-xl border-gray-300 text-sm" placeholder="Reply…" required></textarea>
            <div class="flex justify-end gap-3">
                <button form="close-ticket" class="rounded-xl border px-4 py-2 text-sm text-gray-700">Close ticket</button>
                <button class="rounded-xl bg-indigo-600 px-4 py-2 text-sm font-medium text-white">Send reply</button>
            </div>
        </form>
        <form id="close-ticket" method="POST" action="{{ route('student.support.close', $ticket['id']) }}">@csrf</form>
    @endif
</div>
@endsection
