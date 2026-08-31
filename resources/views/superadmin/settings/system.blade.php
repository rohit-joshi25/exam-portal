@extends('layouts.superadmin')

@section('title', 'General Settings')

@section('content')
@php
    $rules = is_array($settings['default_exam_rules'] ?? null) ? $settings['default_exam_rules'] : [];
    $mailConfigured = filled($settings['mail_host'] ?? null) && filled($settings['mail_from_address'] ?? null);
@endphp
<div class="max-w-7xl mx-auto">
    <div class="mb-4">
        <h1 class="text-2xl font-bold text-gray-900">General Settings</h1>
        <p class="mt-1 text-sm text-gray-500">Branding, SMTP, and baseline exam defaults for the platform.</p>
    </div>

    @include('superadmin.settings.partials.settings-nav')

    @if(session('success'))
        <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{!! session('error') !!}</div>
    @endif

    <div class="mb-5 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">App name</p>
            <p class="mt-1 truncate text-sm font-bold text-gray-900">{{ $settings['app_name'] ?? config('app.name') }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">SMTP</p>
            <p class="mt-1 text-lg font-bold {{ $mailConfigured ? 'text-emerald-700' : 'text-amber-700' }}">{{ $mailConfigured ? 'Configured' : 'Incomplete' }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Logo</p>
            <p class="mt-1 text-lg font-bold text-gray-900">{{ isset($settings['app_logo']) ? 'Uploaded' : 'Default' }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Default pass mark</p>
            <p class="mt-1 text-xl font-bold text-gray-900">{{ $rules['passing_percentage'] ?? 33 }}%</p>
        </div>
    </div>

    <form id="test-mail-form" action="{{ route('superadmin.settings.system.test-mail') }}" method="POST" class="hidden">@csrf</form>

    <form action="{{ route('superadmin.settings.system.update') }}" method="POST" enctype="multipart/form-data" class="space-y-5">
        @csrf
        @method('PUT')

        <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <h2 class="text-sm font-semibold text-gray-900">Branding</h2>
            <div class="mt-4 grid gap-4 md:grid-cols-2">
                <div class="md:col-span-2">
                    <label class="mb-1 block text-xs font-medium text-gray-500">Application name</label>
                    <input type="text" name="app_name" value="{{ old('app_name', $settings['app_name'] ?? config('app.name')) }}"
                           class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-gray-500">Logo</label>
                    <input type="file" name="app_logo" class="w-full text-sm text-gray-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-slate-700">
                    @if(isset($settings['app_logo']))
                        <img src="{{ public_storage_url($settings['app_logo']) }}" alt="Logo" class="mt-3 max-h-14 rounded border border-gray-200 bg-white p-1">
                    @endif
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-gray-500">Favicon (.ico / .png)</label>
                    <input type="file" name="app_favicon" class="w-full text-sm text-gray-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-slate-700">
                    @if(isset($settings['app_favicon']))
                        <img src="{{ public_storage_url($settings['app_favicon']) }}" alt="Favicon" class="mt-3 max-h-10 rounded border border-gray-200 bg-white p-1">
                    @endif
                </div>
            </div>
        </section>

        <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <div class="flex flex-col gap-3 border-b border-gray-100 pb-4 sm:flex-row sm:items-center sm:justify-between">
                <h2 class="text-sm font-semibold text-gray-900">Email (SMTP)</h2>
                <div class="flex flex-wrap items-center gap-2">
                    <input type="email" name="test_email" form="test-mail-form" placeholder="you@example.com" required
                           class="w-56 rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                    <button type="submit" form="test-mail-form" class="rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">Send test</button>
                </div>
            </div>
            <div class="mt-4 grid gap-4 md:grid-cols-3">
                <div>
                    <label class="mb-1 block text-xs font-medium text-gray-500">Mailer</label>
                    <select name="mail_mailer" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                        <option value="smtp" {{ ($settings['mail_mailer'] ?? 'smtp') == 'smtp' ? 'selected' : '' }}>SMTP</option>
                        <option value="log" {{ ($settings['mail_mailer'] ?? '') == 'log' ? 'selected' : '' }}>Log (testing)</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-gray-500">Host</label>
                    <input type="text" name="mail_host" value="{{ $settings['mail_host'] ?? '' }}" placeholder="smtp.example.com"
                           class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-gray-500">Port</label>
                    <input type="text" name="mail_port" value="{{ $settings['mail_port'] ?? '587' }}"
                           class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-gray-500">Username</label>
                    <input type="text" name="mail_username" value="{{ $settings['mail_username'] ?? '' }}"
                           class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-gray-500">Password</label>
                    <input type="password" name="mail_password" value="" placeholder="Leave empty to keep current"
                           class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-gray-500">Encryption</label>
                    <select name="mail_encryption" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                        <option value="tls" {{ ($settings['mail_encryption'] ?? 'tls') == 'tls' ? 'selected' : '' }}>TLS</option>
                        <option value="ssl" {{ ($settings['mail_encryption'] ?? '') == 'ssl' ? 'selected' : '' }}>SSL</option>
                        <option value="null" {{ ($settings['mail_encryption'] ?? '') == 'null' ? 'selected' : '' }}>None</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-gray-500">From address</label>
                    <input type="email" name="mail_from_address" value="{{ $settings['mail_from_address'] ?? '' }}"
                           class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-gray-500">From name</label>
                    <input type="text" name="mail_from_name" value="{{ $settings['mail_from_name'] ?? config('app.name', 'VidyaSetu') }}"
                           class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                </div>
            </div>
        </section>

        <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-semibold text-gray-900">Default exam rules (new institutions)</h2>
                    <p class="text-xs text-gray-500">Also editable in <a href="{{ route('superadmin.settings.exam-rules') }}" class="font-semibold text-blue-600 hover:text-blue-700">Exam Rules Engine</a>.</p>
                </div>
            </div>
            <div class="mt-4 grid gap-4 md:grid-cols-2">
                <div>
                    <label class="mb-1 block text-xs font-medium text-gray-500">Passing percentage</label>
                    <input type="number" name="exam_rules[passing_percentage]" min="0" max="100" required
                           value="{{ old('exam_rules.passing_percentage', $rules['passing_percentage'] ?? 33) }}"
                           class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-gray-500">Default duration (mins)</label>
                    <input type="number" name="exam_rules[default_duration]" min="1" required
                           value="{{ old('exam_rules.default_duration', $rules['default_duration'] ?? 60) }}"
                           class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                </div>
                <div class="md:col-span-2">
                    <label class="mb-1 block text-xs font-medium text-gray-500">Result release mode</label>
                    <select name="exam_rules[result_release_mode]" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                        <option value="immediate" {{ (old('exam_rules.result_release_mode', $rules['result_release_mode'] ?? '') == 'immediate') ? 'selected' : '' }}>Immediate after submission</option>
                        <option value="manual" {{ (old('exam_rules.result_release_mode', $rules['result_release_mode'] ?? '') == 'manual') ? 'selected' : '' }}>Manual approval</option>
                    </select>
                </div>
            </div>
            <div class="mt-4 grid gap-3 md:grid-cols-3">
                @foreach ([
                    'shuffle_questions' => 'Shuffle questions',
                    'disable_copy_paste' => 'Disable copy / paste',
                    'full_screen_mode' => 'Enforce full screen',
                ] as $field => $label)
                    <label class="flex items-center gap-2 rounded-lg border border-gray-100 px-3 py-2 text-sm text-gray-800 hover:bg-gray-50">
                        <input type="checkbox" name="exam_rules[{{ $field }}]" {{ old('exam_rules.'.$field, !empty($rules[$field])) ? 'checked' : '' }} class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                        {{ $label }}
                    </label>
                @endforeach
            </div>
            <div class="mt-4">
                <label class="mb-1 block text-xs font-medium text-gray-500">Default instructions</label>
                <textarea name="exam_rules[default_instructions]" rows="4"
                          class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">{{ old('exam_rules.default_instructions', $rules['default_instructions'] ?? "Read all questions carefully.\nDo not switch tabs.") }}</textarea>
            </div>
        </section>

        <div class="flex justify-end">
            <button type="submit" class="rounded-lg bg-slate-900 px-5 py-2.5 text-sm font-semibold text-white hover:bg-slate-800">Save general settings</button>
        </div>
    </form>
</div>
@endsection
