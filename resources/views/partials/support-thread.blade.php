@php
    $messages = $ticket['messages'] ?? [];
@endphp
<div class="space-y-3">
    @forelse($messages as $message)
        <div class="rounded-2xl border border-gray-100 bg-gray-50 px-4 py-3">
            <div class="flex items-center justify-between gap-3 text-xs text-gray-500">
                <span class="font-semibold text-gray-800">{{ $message['author']['name'] ?? 'User' }}</span>
                <span>{{ $message['created_at'] ? \Carbon\Carbon::parse($message['created_at'])->timezone(config('app.timezone'))->format('d M Y H:i') : '' }}</span>
            </div>
            <p class="mt-2 whitespace-pre-wrap text-sm text-gray-700">{{ $message['body'] ?? '' }}</p>
        </div>
    @empty
        <p class="text-sm text-gray-500">No messages yet.</p>
    @endforelse
</div>
