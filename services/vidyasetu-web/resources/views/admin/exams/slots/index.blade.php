@extends('layouts.admin')

@section('title', 'Exam Slots')

@section('content')
<div class="grid gap-6 lg:grid-cols-2">
    <div class="admin-form-card">
        <div class="admin-form-card-header">
            <h1 class="admin-form-card-title">Slots — {{ $exam->title }}</h1>
        </div>
        <div class="divide-y divide-gray-100">
            @forelse($slots as $slot)
                <div class="px-6 py-4">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <p class="font-semibold text-gray-900">{{ $slot->name }}</p>
                            <p class="text-sm text-gray-500">{{ $slot->paid_count ?? 0 }} students assigned</p>
                            @if(!empty($slot->start_at))
                                <p class="text-xs text-gray-400">
                                    {{ \Illuminate\Support\Carbon::parse($slot->start_at)->format('d M Y, h:i A') }}
                                    @if(!empty($slot->end_at))
                                        - {{ \Illuminate\Support\Carbon::parse($slot->end_at)->format('h:i A') }}
                                    @endif
                                </p>
                            @endif
                        </div>
                        <form method="POST" action="{{ route('admin.exams.slots.destroy', [$exam->id, $slot->id]) }}" onsubmit="return confirm('Delete this slot?')">
                            @csrf @method('DELETE')
                            <button class="text-red-600 text-sm">Delete</button>
                        </form>
                    </div>
                </div>
            @empty
                <p class="px-6 py-8 text-center text-gray-500">No slots created yet.</p>
            @endforelse
        </div>
    </div>

    <div class="admin-form-card">
        <div class="admin-form-card-header">
            <h2 class="admin-form-card-title">Create Slot</h2>
        </div>
        <form method="POST" action="{{ route('admin.exams.slots.store', $exam->id) }}" class="admin-form-section space-y-4">
            @csrf
            <div>
                <label class="admin-form-label">Slot Name *</label>
                <input type="text" name="name" class="admin-form-input" placeholder="Morning Slot / 10 AM Batch" required>
            </div>
            <div>
                <label class="admin-form-label">Description</label>
                <textarea name="description" class="admin-form-input" rows="2"></textarea>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="admin-form-label">Start</label>
                    <input type="datetime-local" name="start_at" class="admin-form-input">
                </div>
                <div>
                    <label class="admin-form-label">End</label>
                    <input type="datetime-local" name="end_at" class="admin-form-input">
                </div>
            </div>
            <button class="admin-btn-primary">Add Slot</button>
        </form>
    </div>
</div>
@endsection
