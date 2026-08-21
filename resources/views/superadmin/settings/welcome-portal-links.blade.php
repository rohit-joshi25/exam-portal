@extends('layouts.superadmin')

@section('title', 'Welcome Portal Links')

@section('content')
@php
    $rows = old('links', $links ?: []);
    $statusCheckUrl = route('olympiad.status.check');
@endphp

<div class="max-w-7xl mx-auto">
    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Welcome Portal Links</h1>
            <p class="mt-1 text-sm text-gray-500">Student quick-access links shown below the homepage header.</p>
        </div>
        <a href="{{ route('welcome') }}" target="_blank" class="inline-flex items-center gap-1.5 rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
            View homepage
        </a>
    </div>

    @include('superadmin.settings.partials.settings-nav')

<div class="sa-page" style="padding:0;max-width:none;">
    @if(session('success'))
        <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
    @endif

    @if($errors->any())
        <div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            <p class="font-semibold mb-1">Please fix the following:</p>
            <ul class="list-disc pl-5 space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

  <div class="sa-tips-banner">
    <p class="font-semibold"><i class="bi bi-lightbulb"></i> Tips</p>
    <ul>
      <li>Always add <strong>Check Registration Status</strong> for returning students.</li>
      <li>Add one link per live olympiad exam registration.</li>
      <li>Use sort order: status check first, then active olympiads.</li>
    </ul>
  </div>

    <div class="sa-stat-grid">
        <div class="sa-stat-card">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Active Links</p>
            <p class="mt-2 text-3xl font-bold text-slate-900">{{ $stats['active_links'] }}</p>
            <p class="mt-1 text-sm text-slate-500">Visible on welcome page</p>
        </div>
        <div class="sa-stat-card border-blue-200 bg-blue-50/50">
            <p class="text-xs font-semibold uppercase tracking-wider text-blue-700">Olympiad Links</p>
            <p class="mt-2 text-3xl font-bold text-blue-900">{{ $stats['olympiad_links'] }}</p>
            <p class="mt-1 text-sm text-blue-700">Registration entry points</p>
        </div>
        <div class="sa-stat-card border-violet-200 bg-violet-50/50">
            <p class="text-xs font-semibold uppercase tracking-wider text-violet-700">Olympiad Exams</p>
            <p class="mt-2 text-3xl font-bold text-violet-900">{{ $stats['olympiad_exams'] }}</p>
            <p class="mt-1 text-sm text-violet-700">Available to quick-add</p>
        </div>
        <div class="sa-stat-card border-amber-200 bg-amber-50/50">
            <p class="text-xs font-semibold uppercase tracking-wider text-amber-700">Saved Total</p>
            <p class="mt-2 text-3xl font-bold text-amber-900">{{ $stats['total_saved'] }}</p>
            <p class="mt-1 text-sm text-amber-700">Including inactive rows</p>
        </div>
    </div>

    <form action="{{ route('superadmin.settings.welcome-portal-links.update') }}" method="POST" id="portalLinksForm">
        @csrf
        @method('PUT')

        <div class="sa-layout-split">
            <div class="space-y-6 min-w-0">
                <div class="sa-card">
                    <div class="sa-card-header">
                        <h2>Section Settings</h2>
                        <p>Title for the homepage portal block.</p>
                    </div>
                    <div class="sa-card-body">
                        <label class="sa-label">Section Title</label>
                        <input type="text" name="section_title" id="sectionTitleInput" value="{{ old('section_title', $sectionTitle) }}" required
                            class="sa-input" placeholder="Olympiad & Student Portal">
                    </div>
                </div>

                <div class="sa-card">
                    <div class="sa-card-header">
                        <h2>Quick Add</h2>
                        <p>Add common links in one click.</p>
                    </div>
                    <div class="sa-card-body space-y-4">
                        <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-emerald-900">Check Registration Status</p>
                                    <p class="text-xs text-emerald-700 mt-1 break-all">{{ $statusCheckUrl }}</p>
                                </div>
                                <button type="button" data-preset-link
                                    data-label="Check Registration Status"
                                    data-url="{{ $statusCheckUrl }}"
                                    data-type="status"
                                    data-sort="0"
                                    class="sa-btn-primary shrink-0 bg-emerald-600 hover:bg-emerald-700">
                                    Add Link
                                </button>
                            </div>
                        </div>

                        <div class="rounded-xl border border-blue-200 bg-blue-50 p-4">
                            <label class="block text-sm font-semibold text-blue-900 mb-2">Add from Olympiad Exam</label>
                            @if($olympiadExams->isEmpty())
                                <p class="text-sm text-blue-800">No olympiad exams with registration links yet.</p>
                            @else
                                <div class="flex flex-wrap gap-3">
                                    <select id="olympiadExamPicker" class="sa-select flex-1 min-w-[240px]">
                                        <option value="">Select olympiad exam…</option>
                                        @foreach($olympiadExams as $exam)
                                            <option value="{{ $exam->registrationUrl() }}"
                                                data-label="{{ $exam->title }} Registration">
                                                {{ $exam->title }} — {{ $exam->school?->name ?? 'Organizer' }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <button type="button" id="addOlympiadLink" class="sa-btn-primary shrink-0">
                                        <i class="bi bi-trophy"></i> Add Olympiad Link
                                    </button>
                                </div>
                            @endif
                        </div>

                        <button type="button" id="addLinkRow" class="sa-btn-secondary border-dashed w-full justify-center py-3">
                            <i class="bi bi-plus-lg"></i> Add Custom Link
                        </button>
                    </div>
                </div>

                <div class="sa-card">
                    <div class="sa-card-header">
                        <h2>Configured Links</h2>
                        <p>Use sort order: 0 = status check, then 1, 2… for olympiads. Inactive links stay saved but hidden.</p>
                    </div>
                    <div id="linksContainer" class="sa-card-body space-y-4">
                        @forelse($rows as $index => $link)
                            @include('superadmin.settings.partials.welcome-portal-link-row', ['index' => $index, 'link' => $link])
                        @empty
                            <div id="emptyLinksState" class="rounded-xl border border-dashed border-gray-300 bg-gray-50 px-6 py-10 text-center">
                                <i class="bi bi-link-45deg text-3xl text-gray-400"></i>
                                <p class="mt-3 text-sm font-medium text-gray-700">No links configured yet</p>
                                <p class="mt-1 text-sm text-gray-500">Use Quick Add above or add a custom link.</p>
                            </div>
                        @endforelse
                    </div>
                    <div class="sa-card-footer">
                        <button type="submit" class="sa-btn-primary">
                            <i class="bi bi-check2-circle"></i> Save Portal Links
                        </button>
                    </div>
                </div>
            </div>

            <div class="space-y-6 min-w-0">
                <div class="sa-card sa-preview-panel">
                    <div class="sa-card-header flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h2>Live Preview</h2>
                            <p>Approximate homepage appearance</p>
                        </div>
                        <span class="rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">Homepage</span>
                    </div>
                    <div class="sa-card-body">
                        <div class="rounded-xl border border-slate-200 overflow-hidden bg-gradient-to-b from-[#f7fcfe] to-[#eef6fb]">
                            <div class="border-b border-slate-200 bg-white px-4 py-2.5 text-xs font-semibold text-slate-500">Header</div>
                            <div class="p-4" id="portalPreview">
                                <p class="text-[10px] font-bold uppercase tracking-wider text-[#19345f]">Student Access</p>
                                <p class="mt-2 text-lg font-bold text-[#092472]" id="previewTitle">{{ old('section_title', $sectionTitle) }}</p>
                                <p class="mt-1 text-xs text-slate-500">Register for olympiads or track your application status.</p>
                                <div class="mt-4 space-y-2 max-h-80 overflow-y-auto" id="previewLinks">
                                    @forelse(collect($rows)->filter(fn($l) => $l['is_active'] ?? true)->sortBy('sort_order') as $link)
                                        <div class="flex items-center gap-3 rounded-xl border border-white bg-white/90 px-3 py-3 shadow-sm">
                                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-blue-50 text-blue-600 text-xs font-bold">↗</span>
                                            <div class="min-w-0">
                                                <p class="truncate text-sm font-semibold text-slate-800">{{ $link['label'] ?? 'Untitled' }}</p>
                                                <p class="text-[11px] text-slate-500">{{ ucfirst($link['type'] ?? 'custom') }}</p>
                                            </div>
                                        </div>
                                    @empty
                                        <p class="text-sm text-slate-500 italic">Links will appear here after you add them.</p>
                                    @endforelse
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<template id="linkRowTemplate">
    @include('superadmin.settings.partials.welcome-portal-link-row', ['index' => '__INDEX__', 'link' => ['label' => '', 'url' => '', 'type' => 'custom', 'is_active' => true, 'sort_order' => 0]])
</template>

@push('script')
<script>
let linkIndex = {{ max(count($rows), 0) }};

function hideEmptyState() {
    document.getElementById('emptyLinksState')?.remove();
}

function nextSortOrder() {
    const orders = [...document.querySelectorAll('[data-field="sort_order"]')].map(el => parseInt(el.value, 10) || 0);
    return orders.length ? Math.max(...orders) + 1 : 0;
}

function addLinkRow(data = {}) {
    hideEmptyState();
    const html = document.getElementById('linkRowTemplate').innerHTML.replaceAll('__INDEX__', String(linkIndex++));
    document.getElementById('linksContainer').insertAdjacentHTML('beforeend', html);
    const row = document.getElementById('linksContainer').lastElementChild;
    if (data.label) row.querySelector('[data-field="label"]').value = data.label;
    if (data.url) row.querySelector('[data-field="url"]').value = data.url;
    if (data.type) row.querySelector('[data-field="type"]').value = data.type;
    const sortEl = row.querySelector('[data-field="sort_order"]');
    if (sortEl) sortEl.value = data.sort_order ?? nextSortOrder();
    refreshPreview();
}

function refreshPreview() {
    const title = document.getElementById('sectionTitleInput')?.value || 'Olympiad & Student Portal';
    document.getElementById('previewTitle').textContent = title;

    const previewLinks = document.getElementById('previewLinks');
    const rows = document.querySelectorAll('[data-link-row]');
    const items = [];

    rows.forEach((row) => {
        const active = row.querySelector('[data-field="active"]')?.checked;
        if (!active) return;
        const label = row.querySelector('[data-field="label"]')?.value?.trim();
        const type = row.querySelector('[data-field="type"]')?.value || 'custom';
        const sort = parseInt(row.querySelector('[data-field="sort_order"]')?.value, 10) || 0;
        if (!label) return;
        items.push({ label, type, sort });
    });

    items.sort((a, b) => a.sort - b.sort);

    if (!items.length) {
        previewLinks.innerHTML = '<p class="text-sm text-slate-500 italic">Links will appear here after you add them.</p>';
        return;
    }

    previewLinks.innerHTML = items.map((item) => `
        <div class="flex items-center gap-3 rounded-xl border border-white bg-white/90 px-3 py-3 shadow-sm">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-blue-50 text-blue-600 text-xs font-bold">↗</span>
            <div class="min-w-0">
                <p class="truncate text-sm font-semibold text-slate-800">${item.label}</p>
                <p class="text-[11px] text-slate-500">${item.type}</p>
            </div>
        </div>
    `).join('');
}

document.getElementById('addLinkRow')?.addEventListener('click', () => addLinkRow());
document.getElementById('sectionTitleInput')?.addEventListener('input', refreshPreview);

document.getElementById('addOlympiadLink')?.addEventListener('click', () => {
    const picker = document.getElementById('olympiadExamPicker');
    const option = picker?.options[picker.selectedIndex];
    if (!option?.value) return;
    addLinkRow({ label: option.dataset.label || '', url: option.value, type: 'olympiad', sort_order: nextSortOrder() });
    picker.selectedIndex = 0;
});

document.querySelectorAll('[data-preset-link]').forEach((btn) => {
    btn.addEventListener('click', () => {
        addLinkRow({
            label: btn.dataset.label,
            url: btn.dataset.url,
            type: btn.dataset.type,
            sort_order: parseInt(btn.dataset.sort, 10) || 0,
        });
    });
});

document.getElementById('linksContainer')?.addEventListener('click', (e) => {
    if (e.target.closest('[data-remove-link]')) {
        e.target.closest('[data-link-row]')?.remove();
        refreshPreview();
    }
});

document.getElementById('linksContainer')?.addEventListener('input', refreshPreview);
document.getElementById('linksContainer')?.addEventListener('change', refreshPreview);
</script>
@endpush
</div>
</div>
@endsection
