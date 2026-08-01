@extends('layouts.student')

@section('title', 'Notifications')

@section('content')
<div class="mx-auto max-w-4xl space-y-4">
    @if(!empty($loadError))
        <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">{{ $loadError }}</div>
    @endif
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold text-gray-900">Notifications</h1>
        <form method="POST" action="{{ route('student.notifications.markRead') }}">
            @csrf
            <button class="rounded-lg border border-gray-300 px-3 py-1.5 text-sm hover:bg-gray-50">Mark all read</button>
        </form>
    </div>
    <div class="overflow-hidden rounded-3xl border border-gray-100 bg-white shadow-sm">
        @forelse($notifications as $notification)
            <div class="border-b border-gray-100 px-5 py-4">
                <div class="font-semibold text-gray-900">{{ $notification->title ?? $notification->subject ?? 'Notification' }}</div>
                <div class="mt-1 text-sm text-gray-600">{{ $notification->message ?? $notification->body ?? '' }}</div>
            </div>
        @empty
            <div class="p-10 text-center text-sm text-gray-500">No notifications.</div>
        @endforelse
    </div>
</div>
@endsection
