@extends('layouts.admin')

@section('title', 'Ticket assign settings')

@section('content')
@php
    $mode = old('mode', $settings['mode'] ?? 'off');
    $assignees = $settings['assignees'] ?? [];
    $selected = collect(old('pool_admin_ids', $settings['pool_admin_ids'] ?? []))->map(fn ($id) => (int) $id)->all();
    $selectedPeople = collect($assignees)->filter(fn ($p) => in_array((int) $p['id'], $selected, true))->values();
    $poolOpenByDefault = $selectedPeople->isEmpty() || $errors->any() || (old() && ! session('success'));
@endphp
<div class="mx-auto max-w-3xl space-y-5">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-gray-900">Ticket auto-assign</h1>
            <p class="mt-1 text-sm text-gray-500">
                School queue only. New student tickets can auto-assign to staff in your pool with the fewest open tickets.
                You can still assign manually on any ticket.
            </p>
        </div>
        <a href="{{ route('admin.support.index') }}" class="rounded-lg border border-gray-200 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">Back to Support</a>
    </div>

    @include('partials.support-flash')
    @if($error ?? null)
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ $error }}</div>
    @endif
    @if($errors->any())
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            <ul class="list-disc pl-4">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('admin.support.assign-settings.update') }}" class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm"
        x-data="{
            poolOpen: {{ $poolOpenByDefault ? 'true' : 'false' }},
            dirty: {{ $poolOpenByDefault ? 'true' : 'false' }},
            markDirty() { this.dirty = true },
            get showSave() { return this.poolOpen || this.dirty }
        }">
        @csrf
        @method('PUT')
        <div class="space-y-5 px-5 py-5">
            <div>
                <label class="text-xs font-semibold uppercase tracking-wide text-gray-500">Mode</label>
                <select name="mode" class="mt-1 w-full rounded-xl border-2 border-gray-200 bg-white px-3 py-2 text-sm" @change="markDirty()">
                    <option value="off" @selected($mode === 'off')>Off — leave new tickets unassigned (manual assign)</option>
                    <option value="least_open" @selected($mode === 'least_open')>Auto — assign to pool member with least open tickets</option>
                </select>
            </div>

            <div>
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Staff pool</p>
                        <p class="mt-1 text-sm text-gray-500">Who can receive auto-assigned tickets.</p>
                    </div>
                    @if(! empty($assignees))
                        <button type="button" class="rounded-lg border border-gray-200 px-3 py-1.5 text-sm font-semibold text-gray-700 hover:bg-gray-50"
                            @click="poolOpen = !poolOpen; if (poolOpen) markDirty()"
                            x-text="poolOpen ? 'Close list' : 'Edit pool'">
                        </button>
                    @endif
                </div>

                @if(empty($assignees))
                    <p class="mt-3 text-sm text-amber-700">No active staff or sub-admins found. Add staff first.</p>
                @else
                    <div x-show="!poolOpen" x-cloak class="mt-3 rounded-xl border border-gray-200 bg-gray-50 px-4 py-3">
                        @if($selectedPeople->isEmpty())
                            <p class="text-sm text-gray-600">No staff selected yet. Click <span class="font-semibold">Edit pool</span> to choose.</p>
                        @else
                            <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">{{ $selectedPeople->count() }} selected</p>
                            <ul class="mt-2 space-y-1">
                                @foreach($selectedPeople as $person)
                                    <li class="text-sm text-gray-800">
                                        {{ $person['name'] }}
                                        <span class="text-xs text-gray-500">
                                            · {{ str_replace('_', ' ', $person['role'] ?? '') }}
                                            · {{ (int) ($person['open_count'] ?? 0) }} open
                                        </span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>

                    <div x-show="poolOpen" x-cloak x-collapse class="mt-3">
                        <p class="mb-2 text-sm text-gray-500">Select who can receive auto-assigned tickets. Manual assign can still use anyone.</p>
                        <div class="max-h-72 divide-y divide-gray-100 overflow-y-auto rounded-xl border border-gray-200">
                            @foreach($assignees as $person)
                                @php $id = (int) $person['id']; @endphp
                                <label class="flex cursor-pointer items-center gap-3 px-4 py-3 hover:bg-gray-50">
                                    <input type="checkbox" name="pool_admin_ids[]" value="{{ $id }}" class="rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                                        @checked(in_array($id, $selected, true))
                                        @change="markDirty()">
                                    <span class="min-w-0 flex-1">
                                        <span class="block text-sm font-medium text-gray-900">{{ $person['name'] }}</span>
                                        <span class="block text-xs text-gray-500">
                                            {{ str_replace('_', ' ', $person['role'] ?? '') }}
                                            · {{ (int) ($person['open_count'] ?? 0) }} open ticket(s)
                                        </span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>
        <div class="border-t border-gray-100 bg-gray-50 px-5 py-4 flex flex-wrap items-center gap-3" x-show="showSave" x-cloak>
            <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Save settings</button>
            <button type="button" x-show="poolOpen" class="rounded-lg border border-gray-200 bg-white px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50"
                @click="poolOpen = false">Close list</button>
        </div>
    </form>
</div>
@endsection
