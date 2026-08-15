@php
    $page = max(1, (int) ($meta['current_page'] ?? 1));
    $last = max(1, (int) ($meta['last_page'] ?? 1));
    $total = max(0, (int) ($meta['total'] ?? 0));
    $per = max(1, (int) ($meta['per_page'] ?? $perPage ?? 10));
    $from = $total > 0 ? (($page - 1) * $per) + 1 : 0;
    $to = $total > 0 ? min($page * $per, $total) : 0;
    $baseQuery = $query ?? [];
    $pageUrl = fn (int $p) => request()->fullUrlWithQuery(array_merge($baseQuery, ['page' => $p, 'per_page' => $per]));
    $btn = 'inline-flex h-8 w-8 items-center justify-center rounded border border-gray-300 bg-white text-sm text-gray-700 hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-40';
@endphp
<div class="flex flex-col gap-3 border-t border-gray-200 px-4 py-3 text-sm text-gray-600 sm:flex-row sm:items-center sm:justify-between">
    <form method="GET" class="flex items-center gap-2">
        @foreach($baseQuery as $key => $value)
            @if($key !== 'per_page' && $key !== 'page')
                <input type="hidden" name="{{ $key }}" value="{{ $value }}">
            @endif
        @endforeach
        <span>Show:</span>
        <select name="per_page" onchange="this.form.submit()" class="rounded border-gray-300 py-1 text-sm">
            @foreach([10, 25, 50] as $n)
                <option value="{{ $n }}" @selected($per === $n)>{{ $n }}</option>
            @endforeach
        </select>
        <span>entries</span>
    </form>
    <div class="flex items-center justify-center gap-1">
        <a href="{{ $pageUrl(1) }}" class="{{ $btn }} {{ $page <= 1 ? 'pointer-events-none opacity-40' : '' }}">&lt;&lt;</a>
        <a href="{{ $pageUrl(max(1, $page - 1)) }}" class="{{ $btn }} {{ $page <= 1 ? 'pointer-events-none opacity-40' : '' }}">&lt;</a>
        <a href="{{ $pageUrl(min($last, $page + 1)) }}" class="{{ $btn }} {{ $page >= $last ? 'pointer-events-none opacity-40' : '' }}">&gt;</a>
        <a href="{{ $pageUrl($last) }}" class="{{ $btn }} {{ $page >= $last ? 'pointer-events-none opacity-40' : '' }}">&gt;&gt;</a>
    </div>
    <div class="text-right">
        @if($total > 0)
            Showing {{ $from }} - {{ $to }} of {{ $total }} rows
        @else
            No rows
        @endif
    </div>
</div>
