@extends('layouts.superadmin')

@section('title', 'Contract #'.$contract->id)

@section('content')
<div class="min-h-screen bg-gradient-to-tr from-slate-50 to-blue-50 pt-12 pb-16">
    <div class="max-w-4xl mx-auto px-2 md:px-6 space-y-6">
        @if(session('success'))
            <div class="bg-green-50 border border-green-200 text-green-800 px-4 py-3 rounded-lg">{{ session('success') }}</div>
        @endif

        <div class="rounded-2xl bg-white shadow-xl p-6 md:p-8">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-6">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Contract #{{ $contract->id }}</p>
                    <h2 class="text-2xl font-bold text-slate-900">{{ $school?->name ?? 'School #'.$contract->school_id }}</h2>
                    <p class="text-sm text-slate-500 mt-1">Status: <span class="font-semibold">{{ ucfirst($contract->status) }}</span></p>
                </div>
                <div class="flex flex-wrap gap-2">
                    @if($contract->status !== 'active')
                        <form method="POST" action="{{ route('superadmin.contracts.activate', $contract->id) }}">@csrf
                            <button class="px-4 py-2 rounded-lg bg-green-600 text-white text-sm font-semibold">Activate</button>
                        </form>
                    @endif
                    @if($contract->status === 'active')
                        <form method="POST" action="{{ route('superadmin.contracts.suspend', $contract->id) }}">@csrf
                            <button class="px-4 py-2 rounded-lg bg-amber-500 text-white text-sm font-semibold">Suspend</button>
                        </form>
                    @endif
                </div>
            </div>

            <form method="POST" action="{{ route('superadmin.contracts.update', $contract->id) }}" class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-8">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-sm font-semibold text-slate-600 mb-1">Plan</label>
                    <input type="text" name="plan" value="{{ old('plan', $contract->plan) }}" class="w-full rounded-lg border border-slate-200 px-3 py-2">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-600 mb-1">Type</label>
                    <input type="text" name="type" value="{{ old('type', $contract->type) }}" class="w-full rounded-lg border border-slate-200 px-3 py-2">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-600 mb-1">Status</label>
                    <select name="status" class="w-full rounded-lg border border-slate-200 px-3 py-2">
                        @foreach(['draft','active','suspended','expired'] as $status)
                            <option value="{{ $status }}" @selected(old('status', $contract->status) === $status)>{{ ucfirst($status) }}</option>
                        @endforeach
                    </select>
                </div>
                <div></div>
                <div>
                    <label class="block text-sm font-semibold text-slate-600 mb-1">Starts at</label>
                    <input type="datetime-local" name="starts_at" value="{{ old('starts_at', optional($contract->starts_at)->format('Y-m-d\TH:i')) }}" class="w-full rounded-lg border border-slate-200 px-3 py-2">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-600 mb-1">Ends at</label>
                    <input type="datetime-local" name="ends_at" value="{{ old('ends_at', optional($contract->ends_at)->format('Y-m-d\TH:i')) }}" class="w-full rounded-lg border border-slate-200 px-3 py-2">
                </div>
                <div class="md:col-span-2">
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-blue-600 text-white font-semibold hover:bg-blue-700">Save Changes</button>
                    <a href="{{ route('superadmin.contracts.index') }}" class="ml-2 text-slate-600 hover:underline">Back to list</a>
                </div>
            </form>

            <div class="border-t border-slate-100 pt-6">
                <h3 class="text-lg font-semibold text-slate-900 mb-3">Renew Contract</h3>
                <form method="POST" action="{{ route('superadmin.contracts.renew', $contract->id) }}" class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    @csrf
                    <div>
                        <label class="block text-sm font-semibold text-slate-600 mb-1">New end date</label>
                        <input type="datetime-local" name="ends_at" required class="w-full rounded-lg border border-slate-200 px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-600 mb-1">Plan (optional)</label>
                        <input type="text" name="plan" value="{{ $contract->plan }}" class="w-full rounded-lg border border-slate-200 px-3 py-2">
                    </div>
                    <div class="flex items-end">
                        <button type="submit" class="px-4 py-2 rounded-lg bg-indigo-600 text-white font-semibold">Renew</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
