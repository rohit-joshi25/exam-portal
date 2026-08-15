@php
    $messages = $ticket['messages'] ?? [];
    $description = $messages[0]['body'] ?? '';
    $activity = array_slice($messages, 1);
    $attachments = $ticket['attachments'] ?? [];
    $isClosed = ($ticket['status'] ?? '') === 'closed';
    $statusLabel = match ($ticket['status'] ?? '') {
        'closed' => 'Closed',
        'assigned' => 'Assigned',
        'waiting_on_requester' => 'Waiting',
        'resolved' => 'Resolved',
        default => 'Open',
    };
    $categoryLabel = match ($ticket['category'] ?? '') {
        'exam' => 'Exam',
        'registration_payment' => 'Registration / payment',
        'account' => 'Account',
        'platform' => 'Platform',
        default => 'Other',
    };
    $fmtDay = function (?string $iso) {
        if (! $iso) {
            return '—';
        }
        try {
            return \Carbon\Carbon::parse($iso)->timezone(config('app.timezone'))->format('D, j M Y');
        } catch (\Throwable) {
            return '—';
        }
    };
    $fmtStamp = function (?string $iso) {
        if (! $iso) {
            return '';
        }
        try {
            $dt = \Carbon\Carbon::parse($iso)->timezone(config('app.timezone'));

            return $dt->format('j F Y').' at '.$dt->format('H:i');
        } catch (\Throwable) {
            return '';
        }
    };
    $backUrl = $backUrl ?? route('student.support.index');
    $reopenUrl = $reopenUrl ?? null;
    $replyUrl = $replyUrl ?? null;
    $closeUrl = $closeUrl ?? null;
@endphp
<div class="w-full space-y-5" x-data="{ tab: 'activity' }">
    <h1 class="text-3xl font-bold text-gray-800">My Tickets</h1>
    @include('partials.support-flash')

    <div class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm sm:p-8">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex min-w-0 items-center gap-2">
                <a href="{{ $backUrl }}" class="text-xl text-gray-700 hover:text-gray-900" title="Back">←</a>
                <span class="text-lg font-semibold text-blue-600">Ticket #{{ $ticket['public_id'] ?? $ticket['id'] }}</span>
            </div>
            @if($isClosed && $reopenUrl)
                <form method="POST" action="{{ $reopenUrl }}">
                    @csrf
                    <button class="rounded-md bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700">Re Open</button>
                </form>
            @endif
        </div>

        <h2 class="mt-4 text-xl font-bold text-gray-900">{{ $ticket['subject'] ?? 'Ticket' }}</h2>
        <div class="mt-2 flex flex-wrap items-center justify-between gap-2 text-sm text-gray-600">
            <div class="flex flex-wrap gap-x-8 gap-y-1">
                <span>Opened: {{ $fmtDay($ticket['created_at'] ?? null) }}</span>
                <span>Status: {{ $statusLabel }}</span>
                <span>From: {{ $ticket['requester']['name'] ?? '—' }}</span>
                <span>Assigned to: {{ $ticket['assignee']['name'] ?? 'Unassigned' }}</span>
            </div>
            @if($isClosed)
                <span>Closed Date: {{ $fmtDay($ticket['updated_at'] ?? null) }}</span>
            @endif
        </div>

        @if(! $isClosed && (!empty($assignUrl) || !empty($statusUrl)))
            <div class="mt-5 rounded-xl border border-gray-200 bg-slate-50 p-4">
                <div class="flex flex-col gap-4 lg:flex-row lg:items-end">
                    @if(!empty($assignUrl))
                        <form method="POST" action="{{ $assignUrl }}" class="flex min-w-0 flex-1 flex-wrap items-end gap-3">
                            @csrf
                            <div class="min-w-[14rem] flex-1">
                                <label class="text-xs font-semibold text-gray-700">{{ $assignLabel ?? 'Assign to staff' }}</label>
                                @if(!empty($assignees))
                                    <select name="assignee_id" class="mt-1 w-full rounded-xl border-2 border-gray-200 bg-white px-3 py-2 text-sm" required>
                                        @foreach($assignees as $assignee)
                                            <option value="{{ $assignee['id'] }}" @selected(($ticket['assignee']['id'] ?? null) == $assignee['id'])>
                                                {{ $assignee['name'] }}@if(!empty($showAssigneeRole) && !empty($assignee['role'])) ({{ str_replace('_', ' ', $assignee['role']) }})@endif
                                            </option>
                                        @endforeach
                                    </select>
                                    @if(!empty($assignHint))
                                        <p class="mt-1 text-xs text-gray-500">{{ $assignHint }}</p>
                                    @endif
                                @else
                                    <p class="mt-1 text-sm text-gray-500">{{ $assignEmpty ?? 'No staff available to assign.' }}</p>
                                @endif
                            </div>
                            @if(!empty($assignees))
                                <button class="rounded-xl bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Assign</button>
                            @endif
                        </form>
                    @endif

                    @if(!empty($statusUrl))
                        <form method="POST" action="{{ $statusUrl }}" class="flex items-end gap-3">
                            @csrf
                            <div>
                                <label class="text-xs font-semibold text-gray-700">Status</label>
                                <select name="status" class="mt-1 rounded-xl border-2 border-gray-200 bg-white px-3 py-2 text-sm">
                                    @foreach(['open','assigned','waiting_on_requester','resolved','closed'] as $status)
                                        <option value="{{ $status }}" @selected(($ticket['status'] ?? '') === $status)>{{ str_replace('_', ' ', $status) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <button class="rounded-xl border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">Update</button>
                        </form>
                    @endif
                </div>
            </div>
        @endif

        <div class="mt-8">
            <p class="font-semibold text-gray-900">Description:</p>
            <p class="mt-2 whitespace-pre-wrap text-sm leading-6 text-gray-800">{{ $description }}</p>
            <p class="mt-4 text-sm text-gray-900"><span class="font-semibold">Category:</span> {{ $categoryLabel }}</p>
        </div>

        <div class="mt-8 border-b border-gray-200">
            <nav class="flex gap-6">
                <button type="button" @click="tab = 'activity'" class="border-b-2 pb-2 text-sm font-medium" :class="tab === 'activity' ? 'border-blue-600 text-blue-600' : 'border-transparent text-blue-500 hover:text-blue-700'">
                    Activity ({{ count($activity) }})
                </button>
                <button type="button" @click="tab = 'attachments'" class="border-b-2 pb-2 text-sm font-medium" :class="tab === 'attachments' ? 'border-blue-600 text-blue-600' : 'border-transparent text-blue-500 hover:text-blue-700'">
                    Attachments ({{ count($attachments) }})
                </button>
            </nav>
        </div>

        <div class="mt-5" x-show="tab === 'activity'" x-cloak>
            <div class="space-y-4">
                @forelse($activity as $message)
                    <div class="rounded-lg border border-gray-200 bg-gray-50 px-4 py-4">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <span class="inline-flex h-9 w-9 items-center justify-center rounded-full bg-gray-300 text-gray-600">
                                    <i class="bi bi-person-fill"></i>
                                </span>
                                <span class="font-semibold text-gray-900">{{ $message['author']['name'] ?? 'User' }}</span>
                            </div>
                            <span class="shrink-0 text-sm text-gray-500">{{ $fmtStamp($message['created_at'] ?? null) }}</span>
                        </div>
                        <p class="mt-3 whitespace-pre-wrap text-sm leading-6 text-gray-800">{{ $message['body'] ?? '' }}</p>
                    </div>
                @empty
                    <p class="py-6 text-center text-sm text-gray-500">No activity yet.</p>
                @endforelse
            </div>

            @if(! $isClosed && $replyUrl)
                <form method="POST" action="{{ $replyUrl }}" enctype="multipart/form-data" class="mt-6 space-y-3 border-t border-gray-200 pt-5">
                    @csrf
                    <label class="block text-sm font-medium text-gray-800">Reply</label>
                    <textarea name="body" rows="4" class="w-full rounded border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500" placeholder="Write your reply..." required></textarea>
                    <div>
                        <label class="block text-xs font-medium text-gray-600">Attach files (optional)</label>
                        <input type="file" name="files[]" multiple accept=".jpg,.jpeg,.png,.webp,.pdf,image/jpeg,image/png,image/webp,application/pdf" class="mt-1 block w-full text-sm text-gray-700">
                        <p class="mt-1 text-xs text-gray-500">Up to 3 files. JPG, PNG, WEBP, or PDF. Max 4 MB each.</p>
                    </div>
                    <div class="flex justify-end gap-3">
                        @if($closeUrl)
                            <button form="close-ticket" class="rounded-md bg-gray-700 px-4 py-2 text-sm font-medium text-white hover:bg-gray-800">Close ticket</button>
                        @endif
                        <button class="rounded-md bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700">Submit</button>
                    </div>
                </form>
                @if($closeUrl)
                    <form id="close-ticket" method="POST" action="{{ $closeUrl }}">@csrf</form>
                @endif
            @endif
        </div>

        <div class="mt-5" x-show="tab === 'attachments'" x-cloak>
            @forelse($attachments as $file)
                <div class="flex items-center justify-between gap-3 border-b border-gray-100 py-3">
                    <div class="min-w-0">
                        <p class="truncate text-sm font-medium text-gray-900">{{ $file['original_name'] ?? 'File' }}</p>
                        <p class="text-xs text-gray-500">{{ strtoupper(pathinfo($file['original_name'] ?? '', PATHINFO_EXTENSION) ?: ($file['mime'] ?? '')) }}</p>
                    </div>
                    @if(!empty($file['download_url']))
                        <a href="{{ $file['download_url'] }}" target="_blank" rel="noopener" class="shrink-0 rounded-lg bg-blue-600 px-3 py-1.5 text-sm font-medium text-white hover:bg-blue-700">View</a>
                    @else
                        <span class="text-xs text-gray-400">Unavailable</span>
                    @endif
                </div>
            @empty
                <p class="py-10 text-center text-sm text-gray-500">No attachments.</p>
            @endforelse
        </div>
    </div>
</div>
