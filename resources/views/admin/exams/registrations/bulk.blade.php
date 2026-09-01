@extends('layouts.admin')

@section('title', 'Bulk Registration')

@section('content')
<div class="max-w-4xl admin-form-card">
    <div class="admin-form-card-header">
        <h1 class="admin-form-card-title">Bulk Register — {{ $exam->title }}</h1>
    </div>
    <form method="POST" action="{{ route('admin.exams.registrations.bulk.store', $exam->id) }}" class="admin-form-section space-y-4">
        @csrf
        <p class="text-sm text-gray-600">One student per line: <code>name, phone, email, grade, institution, city, state</code></p>
        <textarea name="rows" rows="12" class="admin-form-input font-mono text-sm" placeholder="Rahul Sharma, 9876543210, rahul@example.com, 8, DPS, Delhi, Delhi"></textarea>
        @if($slots->count())
        <div>
            <label class="admin-form-label">Assign all to slot (optional)</label>
            <select name="exam_slot_id" class="admin-form-input">
                <option value="">Assign later</option>
                @foreach($slots as $slot)
                    <option value="{{ $slot->id }}">{{ $slot->name }}</option>
                @endforeach
            </select>
        </div>
        @endif
        <button class="admin-btn-primary">Import Students</button>
    </form>
</div>
@endsection
