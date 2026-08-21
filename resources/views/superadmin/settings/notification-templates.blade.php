@extends('layouts.superadmin')

@section('title', 'Notification Templates')

@section('content')
<div class="max-w-7xl mx-auto">
    <div class="mb-4">
        <h1 class="text-2xl font-bold text-gray-900">Notification Templates</h1>
        <p class="mt-1 text-sm text-gray-500">Default subjects and bodies for platform alerts.</p>
    </div>

    @include('superadmin.settings.partials.settings-nav')

    @if(session('success'))
        <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
    @endif

    <div class="mb-5 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Email channel</p>
            <p class="mt-1 text-lg font-bold {{ !empty($settings['email_enabled']) ? 'text-emerald-700' : 'text-slate-600' }}">
                {{ !empty($settings['email_enabled']) ? 'On' : 'Off' }}
            </p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Dashboard channel</p>
            <p class="mt-1 text-lg font-bold {{ !empty($settings['dashboard_enabled']) ? 'text-emerald-700' : 'text-slate-600' }}">
                {{ !empty($settings['dashboard_enabled']) ? 'On' : 'Off' }}
            </p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm col-span-2">
            <p class="text-xs text-gray-500">Templates</p>
            <p class="mt-1 text-sm font-semibold text-gray-900">Exam · Violation · System</p>
        </div>
    </div>

    <form action="{{ route('superadmin.settings.notification-templates.update') }}" method="POST" class="space-y-5">
        @csrf
        @method('PUT')

        <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <h2 class="text-sm font-semibold text-gray-900">Delivery channels</h2>
            <div class="mt-4 grid gap-3 md:grid-cols-2">
                <label class="flex items-start gap-3 rounded-lg border border-gray-100 px-4 py-3 hover:bg-gray-50">
                    <input type="checkbox" name="email_enabled" {{ old('email_enabled', !empty($settings['email_enabled'])) ? 'checked' : '' }} class="mt-1 h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                    <span>
                        <span class="block text-sm font-medium text-gray-800">Email notifications</span>
                        <span class="block text-xs text-gray-500">Use these templates for outgoing email alerts.</span>
                    </span>
                </label>
                <label class="flex items-start gap-3 rounded-lg border border-gray-100 px-4 py-3 hover:bg-gray-50">
                    <input type="checkbox" name="dashboard_enabled" {{ old('dashboard_enabled', !empty($settings['dashboard_enabled'])) ? 'checked' : '' }} class="mt-1 h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                    <span>
                        <span class="block text-sm font-medium text-gray-800">Dashboard notifications</span>
                        <span class="block text-xs text-gray-500">Reuse these messages for in-app alerts.</span>
                    </span>
                </label>
            </div>
        </section>

        <div class="grid gap-5 xl:grid-cols-3">
            @foreach ([
                'exam_alert' => 'Exam alert',
                'violation_alert' => 'Violation alert',
                'system_alert' => 'System alert',
            ] as $key => $label)
                <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <h2 class="text-sm font-semibold text-gray-900">{{ $label }}</h2>
                    <div class="mt-4 space-y-4">
                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-500">Subject</label>
                            <input type="text" name="{{ $key }}_subject" value="{{ old($key . '_subject', $settings[$key . '_subject']) }}"
                                   class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                            @error($key . '_subject')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-500">Body</label>
                            <textarea name="{{ $key }}_body" rows="7"
                                      class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">{{ old($key . '_body', $settings[$key . '_body']) }}</textarea>
                            @error($key . '_body')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </section>
            @endforeach
        </div>

        <div class="flex justify-end">
            <button type="submit" class="rounded-lg bg-slate-900 px-5 py-2.5 text-sm font-semibold text-white hover:bg-slate-800">Save notification templates</button>
        </div>
    </form>
</div>
@endsection
