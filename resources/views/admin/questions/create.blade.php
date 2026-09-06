@extends('layouts.admin')

@section('title', 'Add Question')

@section('content')
@php
    $countsByClassSubject = $countsByClassSubject ?? [];
    $schoolTotal = $schoolTotal ?? ($total ?? 0);
    $totalLabel = $totalLabel ?? 'Total questions (institution)';
@endphp
<div class="mx-auto max-w-7xl space-y-8 py-8"
    x-data="questionCreateTotals({
        className: @js(old('class', request('class', ''))),
        subject: @js(old('subject', request('subject', ''))),
        schoolTotal: {{ (int) $schoolTotal }},
        counts: @js($countsByClassSubject),
    })"
    @qb-context.window="className = $event.detail.class; subject = $event.detail.subject">

    <div class="flex flex-col gap-3 border-b bg-gray-50 px-6 py-5 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-lg font-semibold text-gray-800">Create New Question</h2>
            <p class="text-sm text-gray-500">Advanced question builder with Hindi support.</p>
        </div>
        <div class="text-sm text-gray-600">
            <span x-text="label">{{ $totalLabel }}</span>:
            <span class="font-semibold text-blue-600" x-text="total">{{ $total }}</span>
        </div>
    </div>

    @if($questions->count() > 0)
        <div id="recentBox" class="rounded-xl border border-gray-200 bg-white shadow">
            <div class="flex items-center justify-between rounded-t-xl border-b bg-gray-50 px-6 py-3">
                <span class="text-sm font-semibold text-gray-800">Recently Added (Current Session)</span>
                <span id="recentCount" class="rounded-full bg-blue-100 px-3 py-1 text-xs text-blue-700">
                    {{ $questions->count() }} added
                </span>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full border-separate border-spacing-y-2 text-left text-sm">
                    <thead>
                        <tr class="text-xs uppercase text-gray-500">
                            <th class="px-4 py-2">#</th>
                            <th class="px-4 py-2">Class</th>
                            <th class="px-4 py-2">Subject</th>
                            <th class="px-4 py-2">Type</th>
                            <th class="px-4 py-2">Language</th>
                            <th class="px-4 py-2">Question</th>
                            <th class="px-4 py-2 text-right">Marks</th>
                        </tr>
                    </thead>
                    <tbody id="recentTable">
                        @foreach($questions as $index => $q)
                            <tr class="rounded-lg bg-white shadow-sm transition hover:shadow-md">
                                <td class="px-4 py-3 font-medium text-gray-500">{{ $index + 1 }}</td>
                                <td class="px-4 py-3">
                                    <span class="rounded-full bg-blue-100 px-3 py-1 text-xs font-semibold text-blue-700">{{ preg_match('/^class\b/i', (string) $q->class) ? $q->class : 'Class '.$q->class }}</span>
                                </td>
                                <td class="px-4 py-3 text-gray-700">{{ $q->subject }}</td>
                                <td class="px-4 py-3">
                                    <span class="rounded-full bg-indigo-100 px-3 py-1 text-xs font-medium text-indigo-700">{{ $q->typeLabel() }}</span>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-medium text-emerald-700">{{ $q->languageLabel() }}</span>
                                </td>
                                <td class="max-w-xs truncate px-4 py-3 text-gray-600">{{ $q->question_text ?: $q->question_text_hi }}</td>
                                <td class="px-4 py-3 text-right font-semibold text-gray-700">{{ $q->marks }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    @include('admin.questions._form')

</div>

@push('script')
<script>
function questionCreateTotals(initial) {
    return {
        className: initial.className || '',
        subject: initial.subject || '',
        institutionTotal: Number(initial.institutionTotal || 0),
        counts: initial.counts || {},
        get total() {
            const className = this.className || '';
            const subject = this.subject || '';
            if (className && subject) {
                return Number((this.counts[className] && this.counts[className][subject]) || 0);
            }
            if (className) {
                const row = this.counts[className] || {};
                return Object.values(row).reduce((sum, n) => sum + Number(n || 0), 0);
            }
            return this.institutionTotal;
        },
        get label() {
            if (this.className && this.subject) return 'Questions in this subject';
            if (this.className) return 'Questions in this class';
            return 'Total questions (institution)';
        },
    };
}
</script>
@endpush
@endsection
