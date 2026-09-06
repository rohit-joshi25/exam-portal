@extends('layouts.superadmin')

@section('title', 'Proctoring Settings')

@section('content')
@php
    $toggles = [
        'enable_ai_proctoring' => ['Enable AI proctoring', 'Automated incident scanning for active sessions.'],
        'face_presence_required' => ['Require face visibility', 'Flag when the candidate face leaves the frame.'],
        'detect_multiple_faces' => ['Detect multiple faces', 'Incident when more than one face is visible.'],
        'auto_warn_student' => ['Auto warn student', 'Show an on-screen warning on rule breach.'],
        'auto_pause_exam' => ['Auto pause exam', 'Pause the attempt after severe / repeated violations.'],
        'incident_review_required' => ['Require manual review', 'Queue flagged incidents for follow-up.'],
    ];
    $enabled = collect($toggles)->keys()->filter(fn ($k) => !empty($settings[$k]))->count();
@endphp
<div class="max-w-7xl mx-auto">
    <div class="mb-4">
        <h1 class="text-2xl font-bold text-gray-900">Proctoring Settings</h1>
        <p class="mt-1 text-sm text-gray-500">Platform defaults for automated exam monitoring.</p>
    </div>

    @include('superadmin.settings.partials.settings-nav')

    @if(session('success'))
        <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
    @endif

    <div class="mb-5 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Automation</p>
            <p class="mt-1 text-lg font-bold {{ !empty($settings['enable_ai_proctoring']) ? 'text-emerald-700' : 'text-slate-600' }}">
                {{ !empty($settings['enable_ai_proctoring']) ? 'Enabled' : 'Disabled' }}
            </p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Rules on</p>
            <p class="mt-1 text-xl font-bold text-gray-900">{{ $enabled }}/{{ count($toggles) }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Max violations</p>
            <p class="mt-1 text-xl font-bold text-gray-900">{{ $settings['warning_limit'] }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Confidence</p>
            <p class="mt-1 text-xl font-bold text-gray-900">{{ $settings['confidence_threshold'] }}%</p>
        </div>
    </div>

    <form action="{{ route('superadmin.settings.proctoring-settings.update') }}" method="POST" class="grid gap-5 lg:grid-cols-3">
        @csrf
        @method('PUT')

        <div class="space-y-5 lg:col-span-2">
            <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <h2 class="text-sm font-semibold text-gray-900">Monitoring rules</h2>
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

            <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <h2 class="text-sm font-semibold text-gray-900">Thresholds</h2>
                <div class="mt-4 grid gap-4 md:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-500">Max violations before auto-submit</label>
                        <input type="number" name="warning_limit" min="0" max="20" value="{{ old('warning_limit', $settings['warning_limit']) }}"
                               class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                        <p class="mt-1 text-xs text-gray-400">Used when a institution has not set its own limit.</p>
                        @error('warning_limit')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-500">Confidence threshold</label>
                        <div class="relative">
                            <input type="number" name="confidence_threshold" min="50" max="100" value="{{ old('confidence_threshold', $settings['confidence_threshold']) }}"
                                   class="w-full rounded-lg border border-gray-300 px-3 py-2 pr-8 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                            <span class="pointer-events-none absolute inset-y-0 right-3 flex items-center text-sm text-gray-400">%</span>
                        </div>
                        @error('confidence_threshold')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>
                </div>
            </section>
        </div>

        <section class="h-fit rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <h2 class="text-sm font-semibold text-gray-900">Save</h2>
            <p class="mt-2 text-sm text-gray-500">These defaults apply before institution-level overrides.</p>
            <button type="submit" class="mt-5 w-full rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-800">Save proctoring settings</button>
        </section>
    </form>
</div>
@endsection
