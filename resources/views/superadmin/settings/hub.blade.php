@extends('layouts.superadmin')

@section('title', 'System Config')

@section('content')
@php
    $tabs = [
        'exam-rules' => 'Exam Rules',
        'proctoring' => 'Proctoring',
        'camera' => 'Camera',
        'anti-cheat' => 'Anti-Cheat',
        'notifications' => 'Notifications',
        'portal-links' => 'Portal Links',
        'general' => 'General',
    ];
@endphp
<div class="max-w-7xl mx-auto"
     data-settings-hub
     x-data="{
        tab: @js($tab),
        setTab(id) {
            this.tab = id;
            const url = new URL(window.location.href);
            url.searchParams.set('tab', id);
            history.replaceState({}, '', url);
        }
     }">
    <div class="mb-4">
        <h1 class="text-2xl font-bold text-gray-900">System Config</h1>
        <p class="mt-1 text-sm text-gray-500">Platform defaults for exams, proctoring, notifications, and branding. Tabs switch without reloading the app shell.</p>
    </div>

    <nav class="mb-5 flex flex-wrap gap-2" aria-label="System Config tabs">
        @foreach($tabs as $id => $label)
            <button type="button"
                    @click="setTab('{{ $id }}')"
                    :class="tab === '{{ $id }}' ? 'bg-slate-900 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'"
                    class="inline-flex items-center rounded-full px-3 py-1.5 text-xs font-semibold transition">
                {{ $label }}
            </button>
        @endforeach
    </nav>

    @if(session('success'))
        <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{!! session('error') !!}</div>
    @endif
    @if($errors->any())
        <div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            <ul class="list-disc pl-5 space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div x-show="tab === 'exam-rules'" x-cloak>
        @include('superadmin.settings.panels.exam-rules', ['rules' => $examRules, 'stats' => $examStats])
    </div>
    <div x-show="tab === 'proctoring'" x-cloak>
        @include('superadmin.settings.panels.proctoring', ['settings' => $proctoring])
    </div>
    <div x-show="tab === 'camera'" x-cloak>
        @include('superadmin.settings.panels.camera', ['settings' => $camera])
    </div>
    <div x-show="tab === 'anti-cheat'" x-cloak>
        @include('superadmin.settings.panels.anti-cheat', ['settings' => $antiCheat])
    </div>
    <div x-show="tab === 'notifications'" x-cloak>
        @include('superadmin.settings.panels.notifications', ['settings' => $notifications])
    </div>
    <div x-show="tab === 'portal-links'" x-cloak>
        @include('superadmin.settings.panels.portal-links', [
            'links' => $portalLinks,
            'stats' => $portalStats,
            'sectionTitle' => $sectionTitle,
            'olympiadExams' => $olympiadExams,
        ])
    </div>
    <div x-show="tab === 'general'" x-cloak>
        @include('superadmin.settings.panels.general', ['settings' => $generalSettings])
    </div>
</div>
@endsection

@push('script')
<script>
document.addEventListener('click', function (event) {
    const link = event.target.closest('a[href*="/superadmin/settings"]');
    if (!link) {
        return;
    }
    const hub = document.querySelector('[data-settings-hub]');
    if (!hub || !window.Alpine) {
        return;
    }
    let url;
    try {
        url = new URL(link.href, window.location.origin);
    } catch (_) {
        return;
    }
    if (!/\/superadmin\/settings\/?$/.test(url.pathname)) {
        return;
    }
    const tab = url.searchParams.get('tab');
    if (!tab) {
        return;
    }
    event.preventDefault();
    Alpine.$data(hub).setTab(tab);
});
</script>
@endpush
