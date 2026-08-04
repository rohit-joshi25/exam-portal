@extends('layouts.student')

@section('title', 'Notifications')

@section('content')
<div class="mx-auto max-w-4xl space-y-4">
    @if(!empty($loadError))
        <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">{{ $loadError }}</div>
    @endif
    @if(session('success'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-900">{{ session('error') }}</div>
    @endif
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-bold text-gray-900">Notifications</h1>
        <form method="POST" action="{{ route('student.notifications.markRead') }}">
            @csrf
            <button class="rounded-lg border border-gray-300 px-3 py-1.5 text-sm hover:bg-gray-50">Mark all read</button>
        </form>
    </div>
    <div class="overflow-hidden rounded-3xl border border-gray-100 bg-white shadow-sm">
        @forelse($notifications as $notification)
            @php $nid = (int) ($notification->id ?? 0); @endphp
            <div class="border-b border-gray-100 px-5 py-4">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                    <div>
                        <div class="font-semibold text-gray-900">{{ $notification->title ?? $notification->subject ?? 'Notification' }}</div>
                        <div class="mt-1 text-sm text-gray-600">{{ $notification->message ?? $notification->body ?? '' }}</div>
                    </div>
                    @if($nid > 0)
                    <div class="flex flex-wrap gap-2 shrink-0">
                        <form method="POST" action="{{ route('student.notifications.read', $nid) }}">
                            @csrf
                            <button class="rounded-lg border border-gray-200 px-2.5 py-1 text-xs text-gray-700 hover:bg-gray-50">Mark read</button>
                        </form>
                        <form method="POST" action="{{ route('student.notifications.unread', $nid) }}">
                            @csrf
                            <button class="rounded-lg border border-gray-200 px-2.5 py-1 text-xs text-gray-700 hover:bg-gray-50">Unread</button>
                        </form>
                        <form method="POST" action="{{ route('student.notifications.destroy', $nid) }}" onsubmit="return confirm('Delete this notification?')">
                            @csrf
                            @method('DELETE')
                            <button class="rounded-lg border border-rose-200 px-2.5 py-1 text-xs text-rose-700 hover:bg-rose-50">Delete</button>
                        </form>
                    </div>
                    @endif
                </div>
            </div>
        @empty
            <div class="p-10 text-center text-sm text-gray-500">No notifications.</div>
        @endforelse
    </div>
</div>
@endsection
