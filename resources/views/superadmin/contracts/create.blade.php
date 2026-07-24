@extends('layouts.superadmin')

@section('title', 'Create Contract')

@section('content')
<div class="min-h-screen bg-gradient-to-tr from-slate-50 to-blue-50 pt-12 pb-16">
    <div class="max-w-3xl mx-auto px-2 md:px-6">
        <div class="rounded-2xl bg-white shadow-xl p-6 md:p-8">
            <h2 class="text-2xl font-bold text-slate-900 mb-6">Create School Contract</h2>

            @if(!empty($activeSubscription))
                <div class="mb-5 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                    This school already has an active subscription
                    @if(is_object($activeSubscription))
                        ({{ $activeSubscription->plan ?? 'plan' }} · ends {{ optional($activeSubscription->ends_at)->format('Y-m-d') ?? 'n/a' }}).
                    @elseif(is_array($activeSubscription))
                        ({{ $activeSubscription['plan'] ?? 'plan' }} · ends {{ $activeSubscription['ends_at'] ?? 'n/a' }}).
                    @endif
                    Creating another contract is allowed; activate carefully.
                </div>
            @endif

            <form method="POST" action="{{ route('superadmin.contracts.store') }}" class="space-y-5">
                @csrf
                <div>
                    <label class="block text-sm font-semibold text-slate-600 mb-1">School</label>
                    <select name="school_id" required class="w-full rounded-lg border border-slate-200 px-3 py-2">
                        <option value="">Select school</option>
                        @foreach($schools as $school)
                            <option value="{{ $school->id }}" @selected(old('school_id', $selectedSchoolId) == $school->id)>
                                {{ $school->name }} ({{ $school->code }})
                            </option>
                        @endforeach
                    </select>
                    @error('school_id')<p class="text-red-600 text-sm mt-1">{{ $message }}</p>@enderror
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-semibold text-slate-600 mb-1">Plan</label>
                        <input type="text" name="plan" value="{{ old('plan') }}" class="w-full rounded-lg border border-slate-200 px-3 py-2" placeholder="e.g. Standard Annual">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-600 mb-1">Type</label>
                        <input type="text" name="type" value="{{ old('type', 'subscription') }}" class="w-full rounded-lg border border-slate-200 px-3 py-2">
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-600 mb-1">Initial status</label>
                    <select name="status" class="w-full rounded-lg border border-slate-200 px-3 py-2">
                        @foreach(['draft','active'] as $status)
                            <option value="{{ $status }}" @selected(old('status', 'draft') === $status)>{{ ucfirst($status) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-semibold text-slate-600 mb-1">Starts at</label>
                        <input type="datetime-local" name="starts_at" value="{{ old('starts_at') }}" class="w-full rounded-lg border border-slate-200 px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-600 mb-1">Ends at</label>
                        <input type="datetime-local" name="ends_at" value="{{ old('ends_at') }}" class="w-full rounded-lg border border-slate-200 px-3 py-2">
                    </div>
                </div>
                <div class="flex gap-3 pt-2">
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-blue-600 text-white font-semibold hover:bg-blue-700">Create Contract</button>
                    <a href="{{ route('superadmin.contracts.index') }}" class="px-5 py-2.5 rounded-xl border border-slate-200 text-slate-700">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
