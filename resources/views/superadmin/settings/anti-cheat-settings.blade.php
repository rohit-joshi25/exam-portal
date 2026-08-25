@extends('layouts.superadmin')

@section('title', 'Anti-Cheat Settings')

@section('content')
@php
    $toggles = [
        'enforce_full_screen' => ['Enforce full screen', 'Treat exiting full screen as a monitored event.'],
        'disable_copy_paste' => ['Disable copy and paste', 'Block common clipboard shortcuts during exams.'],
        'disable_right_click' => ['Disable right click', 'Reduce shortcuts used for copying or inspecting content.'],
        'detect_tab_switches' => ['Detect tab switching', 'Log focus changes when the student leaves the exam window.'],
        'detect_multiple_displays' => ['Detect multiple displays', 'Flag attempts across more than one monitor where supported.'],
        'block_developer_tools' => ['Block developer tools', 'Apply available deterrents against browser inspection.'],
    ];
    $enabled = collect($toggles)->keys()->filter(fn ($k) => !empty($settings[$k]))->count();
@endphp
<div class="max-w-7xl mx-auto">
    <div class="mb-4">
        <h1 class="text-2xl font-bold text-gray-900">Anti-Cheat Settings</h1>
        <p class="mt-1 text-sm text-gray-500">Browser and session restrictions used during supervised exams.</p>
    </div>

    @include('superadmin.settings.partials.settings-nav')

    @if(session('success'))
        <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
    @endif

    <div class="mb-5 grid grid-cols-2 gap-3 lg:grid-cols-3">
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Restrictions on</p>
            <p class="mt-1 text-xl font-bold text-gray-900">{{ $enabled }}/{{ count($toggles) }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Max tab switches</p>
            <p class="mt-1 text-xl font-bold text-gray-900">{{ $settings['max_tab_switches'] }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Full screen</p>
            <p class="mt-1 text-lg font-bold {{ !empty($settings['enforce_full_screen']) ? 'text-emerald-700' : 'text-slate-600' }}">
                {{ !empty($settings['enforce_full_screen']) ? 'Enforced' : 'Optional' }}
            </p>
        </div>
    </div>

    <form action="{{ route('superadmin.settings.anti-cheat-settings.update') }}" method="POST" class="grid gap-5 lg:grid-cols-3">
        @csrf
        @method('PUT')

        <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm lg:col-span-2">
            <h2 class="text-sm font-semibold text-gray-900">Restriction rules</h2>
            <div class="mt-4 space-y-3">
                @foreach($toggles as $field => [$label, $desc])
                    <label class="flex items-start gap-3 rounded-lg border border-gray-100 px-4 py-3 hover:bg-gray-50">
                        <input type="checkbox" name="{{ $field }}" {{ old($field, !empty($settings[$field])) ? 'checked' : '' }} class="mt-1 h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                        <span>
                            <span class="block text-sm font-medium text-gray-800">{{ $label }}</span>
                            <span class="block text-xs text-gray-500">{{ $desc }}</span>
                        </span>
                    </label>
                @endforeach
            </div>
        </section>

        <div class="space-y-5">
            <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <h2 class="text-sm font-semibold text-gray-900">Tolerance</h2>
                <label class="mt-4 mb-1 block text-xs font-medium text-gray-500">Maximum tab switches</label>
                <input type="number" name="max_tab_switches" min="0" max="20" value="{{ old('max_tab_switches', $settings['max_tab_switches']) }}"
                       class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                @error('max_tab_switches')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </section>
            <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <button type="submit" class="w-full rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-800">Save anti-cheat settings</button>
            </section>
        </div>
    </form>
</div>
@endsection
