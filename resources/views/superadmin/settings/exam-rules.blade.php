@extends('layouts.superadmin')

@section('title', 'Exam Rules Engine')

@section('content')
<div class="max-w-7xl mx-auto">
    <div class="mb-4">
        <h1 class="text-2xl font-bold text-gray-900">Exam Rules Engine</h1>
        <p class="mt-1 text-sm text-gray-500">Platform defaults for new institutions and inherited exam policies.</p>
    </div>

    @include('superadmin.settings.partials.settings-nav')

    @if(session('success'))
        <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
    @endif

    <div class="mb-5 grid grid-cols-2 gap-3 lg:grid-cols-3">
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Total institutions</p>
            <p class="mt-1 text-xl font-bold text-gray-900">{{ number_format($stats['total_institutions'] ?? $stats['total_schools'] ?? 0) }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Using defaults</p>
            <p class="mt-1 text-xl font-bold text-emerald-700">{{ number_format($stats['institutions_using_defaults'] ?? $stats['schools_using_defaults'] ?? 0) }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Custom institution rules</p>
            <p class="mt-1 text-xl font-bold text-amber-700">{{ number_format($stats['institutions_with_custom_rules'] ?? $stats['schools_with_custom_rules'] ?? 0) }}</p>
        </div>
    </div>

    <form action="{{ route('superadmin.settings.exam-rules.update') }}" method="POST" class="grid gap-5 lg:grid-cols-3">
        @csrf
        @method('PUT')

        <div class="space-y-5 lg:col-span-2">
            <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <h2 class="text-sm font-semibold text-gray-900">Core defaults</h2>
                <div class="mt-4 grid gap-4 md:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-500">Passing percentage</label>
                        <div class="relative">
                            <input type="number" name="passing_percentage" min="0" max="100" required
                                   value="{{ old('passing_percentage', $rules['passing_percentage'] ?? 33) }}"
                                   class="w-full rounded-lg border border-gray-300 px-3 py-2 pr-8 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                            <span class="pointer-events-none absolute inset-y-0 right-3 flex items-center text-sm text-gray-400">%</span>
                        </div>
                        @error('passing_percentage')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-500">Default duration (mins)</label>
                        <input type="number" name="default_duration" min="1" max="1440" required
                               value="{{ old('default_duration', $rules['default_duration'] ?? 60) }}"
                               class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                        @error('default_duration')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div class="md:col-span-2">
                        <label class="mb-1 block text-xs font-medium text-gray-500">Result release mode</label>
                        <select name="result_release_mode" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                            <option value="immediate" {{ old('result_release_mode', $rules['result_release_mode'] ?? 'immediate') === 'immediate' ? 'selected' : '' }}>Immediate after submission</option>
                            <option value="manual" {{ old('result_release_mode', $rules['result_release_mode'] ?? '') === 'manual' ? 'selected' : '' }}>Manual approval required</option>
                        </select>
                        @error('result_release_mode')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>
                </div>
            </section>

            <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <h2 class="text-sm font-semibold text-gray-900">Security defaults</h2>
                <div class="mt-4 space-y-3">
                    @foreach ([
                        'shuffle_questions' => ['Shuffle questions', 'Randomize question order by default.'],
                        'disable_copy_paste' => ['Disable copy / paste', 'Block clipboard shortcuts in the exam window.'],
                        'full_screen_mode' => ['Enforce full screen', 'Treat leaving full screen as a monitored event.'],
                    ] as $field => [$label, $desc])
                        <label class="flex items-start gap-3 rounded-lg border border-gray-100 px-4 py-3 hover:bg-gray-50">
                            <input type="checkbox" name="{{ $field }}" {{ old($field, !empty($rules[$field])) ? 'checked' : '' }} class="mt-1 h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                            <span>
                                <span class="block text-sm font-medium text-gray-800">{{ $label }}</span>
                                <span class="block text-xs text-gray-500">{{ $desc }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>
            </section>

            <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <h2 class="text-sm font-semibold text-gray-900">Default instructions</h2>
                <textarea name="default_instructions" rows="6"
                          class="mt-4 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                          placeholder="Instructions shown on new exams…">{{ old('default_instructions', $rules['default_instructions'] ?? "Read all questions carefully.\nDo not leave the exam window.\nKeep camera and internet stable.") }}</textarea>
                @error('default_instructions')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </section>
        </div>

        <div class="space-y-5">
            <section class="rounded-xl border border-gray-200 bg-slate-900 p-5 text-white shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Live summary</p>
                <dl class="mt-4 space-y-3 text-sm">
                    <div class="flex justify-between gap-3"><dt class="text-slate-400">Pass mark</dt><dd class="font-semibold">{{ old('passing_percentage', $rules['passing_percentage'] ?? 33) }}%</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-slate-400">Duration</dt><dd class="font-semibold">{{ old('default_duration', $rules['default_duration'] ?? 60) }} min</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-slate-400">Results</dt><dd class="font-semibold capitalize">{{ str_replace('_', ' ', old('result_release_mode', $rules['result_release_mode'] ?? 'immediate')) }}</dd></div>
                </dl>
            </section>
            <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <h2 class="text-sm font-semibold text-gray-900">Applies to</h2>
                <ul class="mt-3 space-y-2 text-sm text-gray-600">
                    <li>New institutions without custom exam rules</li>
                    <li>Inherited defaults when creating exams</li>
                    <li>Existing institution overrides stay unchanged</li>
                </ul>
                <button type="submit" class="mt-5 w-full rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-800">Save exam rules</button>
            </section>
        </div>
    </form>
</div>
@endsection
