@php
    $selectedCount = 0;
    foreach ($sections as $key => $label) {
        $checked = (bool) old("permissions.$key", $defaults[$key] ?? false);
        if ($checked) {
            $selectedCount++;
        }
    }
@endphp
<section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm" x-data="{
    selected: {{ $selectedCount }},
    total: {{ count($sections) }},
    sync() {
        this.selected = [...this.\$refs.grid.querySelectorAll('input[type=checkbox]:checked')].length;
    },
    all() {
        this.\$refs.grid.querySelectorAll('input[type=checkbox]').forEach((el) => { el.checked = true; });
        this.sync();
    },
    none() {
        this.\$refs.grid.querySelectorAll('input[type=checkbox]').forEach((el) => { el.checked = false; });
        this.sync();
    }
}">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h2 class="text-sm font-semibold text-gray-900">Panel access</h2>
            <p class="mt-1 text-xs text-gray-500">Enable only the sidebar sections this account should open.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700" x-text="selected + ' / ' + total + ' enabled'"></span>
            <button type="button" @click="all()" class="rounded-lg border border-gray-300 px-2.5 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50">Select all</button>
            <button type="button" @click="none()" class="rounded-lg border border-gray-300 px-2.5 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50">Clear</button>
        </div>
    </div>

    <div class="mt-3 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800">
        For live exam watching, enable <strong>Live Monitoring</strong>. Enable <strong>Exam Control</strong> if they also need to browse exams.
    </div>

    <div class="mt-4 grid gap-3 sm:grid-cols-2" x-ref="grid" @change="sync()">
        @foreach($sections as $key => $label)
            @php $checked = (bool) old("permissions.$key", $defaults[$key] ?? false); @endphp
            <label class="flex items-start gap-3 rounded-lg border border-gray-100 px-4 py-3 hover:bg-gray-50">
                <input type="checkbox" name="permissions[{{ $key }}]" value="1" {{ $checked ? 'checked' : '' }}
                       class="mt-1 h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                <span>
                    <span class="block text-sm font-medium text-gray-800">{{ $label }}</span>
                    <span class="block text-xs text-gray-500">Allow access to {{ strtolower($label) }}.</span>
                </span>
            </label>
        @endforeach
    </div>
</section>
