@extends('layouts.superadmin')

@section('title', 'Camera Rules')

@section('content')
@php
    $toggles = [
        'require_camera' => ['Require camera access', 'Students must grant webcam access before joining.'],
        'allow_mobile_camera' => ['Allow mobile camera fallback', 'Permit alternate mobile camera where supported.'],
        'capture_snapshots' => ['Capture snapshots', 'Take periodic still images during the session.'],
        'block_virtual_cameras' => ['Block virtual cameras', 'Reject software virtual camera devices where possible.'],
        'camera_permission_retry' => ['Allow retry on denial', 'Let students retry camera permission before failing checks.'],
        'capture_violation_snapshots' => ['Capture violation snapshots', 'Save face/screen images when a violation is logged.'],
    ];
    $enabled = collect($toggles)->keys()->filter(fn ($k) => !empty($settings[$k]))->count();
@endphp
<div class="max-w-7xl mx-auto">
    <div class="mb-4">
        <h1 class="text-2xl font-bold text-gray-900">Camera Rules</h1>
        <p class="mt-1 text-sm text-gray-500">Default camera access, quality, and evidence capture policies.</p>
    </div>

    @include('superadmin.settings.partials.settings-nav')

    @if(session('success'))
        <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
    @endif

    <div class="mb-5 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Rules on</p>
            <p class="mt-1 text-xl font-bold text-gray-900">{{ $enabled }}/{{ count($toggles) }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Min resolution</p>
            <p class="mt-1 text-xl font-bold text-gray-900">{{ $settings['minimum_resolution'] }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Snapshot interval</p>
            <p class="mt-1 text-xl font-bold text-gray-900">{{ $settings['snapshot_interval_seconds'] }}s</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Evidence retention</p>
            <p class="mt-1 text-xl font-bold text-gray-900">
                {{ (int) ($settings['violation_snapshot_retention_days'] ?? 30) === 0 ? 'Forever' : ($settings['violation_snapshot_retention_days'] ?? 30).'d' }}
            </p>
        </div>
    </div>

    <form action="{{ route('superadmin.settings.camera-rules.update') }}" method="POST" class="space-y-5">
        @csrf
        @method('PUT')

        <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <h2 class="text-sm font-semibold text-gray-900">Access & capture</h2>
            <div class="mt-4 grid gap-3 md:grid-cols-2">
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

        <div class="grid gap-5 md:grid-cols-3">
            <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <h2 class="text-sm font-semibold text-gray-900">Minimum resolution</h2>
                <select name="minimum_resolution" class="mt-4 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                    @foreach(['480p','720p','1080p'] as $res)
                        <option value="{{ $res }}" {{ old('minimum_resolution', $settings['minimum_resolution']) === $res ? 'selected' : '' }}>{{ $res }}</option>
                    @endforeach
                </select>
                @error('minimum_resolution')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </section>
            <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <h2 class="text-sm font-semibold text-gray-900">Snapshot interval</h2>
                <div class="relative mt-4">
                    <input type="number" name="snapshot_interval_seconds" min="5" max="300" value="{{ old('snapshot_interval_seconds', $settings['snapshot_interval_seconds']) }}"
                           class="w-full rounded-lg border border-gray-300 px-3 py-2 pr-12 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                    <span class="pointer-events-none absolute inset-y-0 right-3 flex items-center text-sm text-gray-400">sec</span>
                </div>
                @error('snapshot_interval_seconds')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </section>
            <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <h2 class="text-sm font-semibold text-gray-900">Retention after result</h2>
                <div class="relative mt-4">
                    <input type="number" name="violation_snapshot_retention_days" min="0" max="3650" value="{{ old('violation_snapshot_retention_days', $settings['violation_snapshot_retention_days'] ?? 30) }}"
                           class="w-full rounded-lg border border-gray-300 px-3 py-2 pr-14 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                    <span class="pointer-events-none absolute inset-y-0 right-3 flex items-center text-sm text-gray-400">days</span>
                </div>
                <p class="mt-2 text-xs text-gray-400">Use 0 to keep forever.</p>
                @error('violation_snapshot_retention_days')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </section>
        </div>

        <div class="flex justify-end">
            <button type="submit" class="rounded-lg bg-slate-900 px-5 py-2.5 text-sm font-semibold text-white hover:bg-slate-800">Save camera rules</button>
        </div>
    </form>
</div>
@endsection
