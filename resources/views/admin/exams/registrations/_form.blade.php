<div class="grid gap-4 sm:grid-cols-2">
    <div class="sm:col-span-2">
        <label class="admin-form-label">Full Name *</label>
        <input type="text" name="name" value="{{ old('name') }}" required class="admin-form-input">
    </div>
    <div>
        <label class="admin-form-label">Phone *</label>
        <input type="text" name="phone" value="{{ old('phone') }}" required class="admin-form-input">
    </div>
    <div>
        <label class="admin-form-label">Email <span class="text-red-600">*</span></label>
        <input type="email" name="email" value="{{ old('email') }}" required class="admin-form-input">
    </div>
    <div>
        <label class="admin-form-label">Class</label>
        <input type="text" name="grade" value="{{ old('grade', $exam->class) }}" class="admin-form-input">
    </div>
    <div>
        <label class="admin-form-label">Institution</label>
        <input type="text" name="institution_name" value="{{ old('institution_name') }}" class="admin-form-input">
    </div>
    <div>
        <label class="admin-form-label">City</label>
        <input type="text" name="city" value="{{ old('city') }}" class="admin-form-input">
    </div>
    <div>
        <label class="admin-form-label">State</label>
        <input type="text" name="state" value="{{ old('state') }}" class="admin-form-input">
    </div>
    @if($slots->count())
    <div class="sm:col-span-2">
        <label class="admin-form-label">Assign Slot (optional)</label>
        <select name="exam_slot_id" class="admin-form-input">
            <option value="">Assign later</option>
            @foreach($slots as $slot)
                <option value="{{ $slot->id }}">{{ $slot->name }} ({{ $slot->paidRegistrationsCount() }} students)</option>
            @endforeach
        </select>
    </div>
    @endif
</div>
