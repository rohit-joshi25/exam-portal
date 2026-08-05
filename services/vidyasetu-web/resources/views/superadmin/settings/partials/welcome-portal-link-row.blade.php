<div class="sa-link-row" data-link-row>
    <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
        <div class="flex items-center gap-3">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white border border-gray-200 text-sm font-bold text-slate-700">
                {{ is_numeric($index) ? ((int) $index + 1) : '#' }}
            </span>
            <div>
                <p class="text-sm font-semibold text-gray-900">Portal Link</p>
                <p class="text-xs text-gray-500">Shown as a card on the welcome page</p>
            </div>
        </div>
        <div class="flex items-center gap-2">
            <label class="inline-flex items-center gap-2 rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm text-gray-700">
                <input type="hidden" name="links[{{ $index }}][is_active]" value="0">
                <input type="checkbox" name="links[{{ $index }}][is_active]" value="1" data-field="active" @checked($link['is_active'] ?? true)>
                Active
            </label>
            <button type="button" data-remove-link class="inline-flex items-center rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm font-semibold text-red-700 hover:bg-red-100">
                <i class="bi bi-trash"></i>
            </button>
        </div>
    </div>

    <div class="grid gap-4 md:grid-cols-2">
        <div class="md:col-span-2">
            <label class="sa-label">Display Label</label>
            <input type="text" name="links[{{ $index }}][label]" value="{{ $link['label'] ?? '' }}" data-field="label" required
                class="sa-input" placeholder="e.g. Hindi Olympiad Registration">
        </div>
        <div class="md:col-span-2">
            <label class="sa-label">URL</label>
            <input type="text" name="links[{{ $index }}][url]" value="{{ $link['url'] ?? '' }}" data-field="url" required
                class="sa-input font-mono text-sm" placeholder="/olympiad/check-status or full URL">
        </div>
        <div>
            <label class="sa-label">Link Type</label>
            <select name="links[{{ $index }}][type]" data-field="type" class="sa-select">
                @foreach(['olympiad' => 'Olympiad Registration', 'status' => 'Check Status', 'custom' => 'Custom Link'] as $val => $label)
                    <option value="{{ $val }}" @selected(($link['type'] ?? 'custom') === $val)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="sa-label">Sort Order <span class="text-gray-400 font-normal">(0 = first)</span></label>
            <input type="number" name="links[{{ $index }}][sort_order]" value="{{ $link['sort_order'] ?? $index }}" min="0" data-field="sort_order"
                class="sa-input">
        </div>
    </div>
</div>
