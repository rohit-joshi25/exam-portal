@extends('layouts.superadmin')

@section('title', 'Integrity Dashboard')

@section('content')
<div class="max-w-7xl mx-auto">
    <div class="mb-4">
        <h1 class="text-2xl font-bold text-gray-900">Integrity Dashboard</h1>
        <p class="mt-1 text-sm text-gray-500">Exam violations, termination rates, and high-risk institutions.</p>
    </div>

    @include('superadmin.schools.partials.schools-nav')
    @include('superadmin.schools.partials.insights-nav')

    <div class="mb-5 grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-6">
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Total violations</p>
            <p class="mt-1 text-xl font-bold text-gray-900">{{ number_format($summary['total']) }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Today</p>
            <p class="mt-1 text-xl font-bold text-red-700">{{ number_format($summary['today']) }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Last 7 days</p>
            <p class="mt-1 text-xl font-bold text-amber-700">{{ number_format($summary['7d']) }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Exam attempts</p>
            <p class="mt-1 text-xl font-bold text-gray-900">{{ number_format($summary['attempts']) }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Violation rate</p>
            <p class="mt-1 text-xl font-bold {{ $summary['rate'] > 10 ? 'text-red-700' : 'text-gray-900' }}">{{ $summary['rate'] }}%</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Terminations</p>
            <p class="mt-1 text-xl font-bold text-gray-900">{{ number_format($summary['terminations']) }}</p>
        </div>
    </div>

    <div class="mb-5 grid gap-5 lg:grid-cols-2">
        <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <h2 class="text-sm font-semibold text-gray-900">Violations by type</h2>
            <div class="mt-4 space-y-3">
                @forelse($byType as $type)
                    @php $pct = $typePeak > 0 ? ($type->total / $typePeak) * 100 : 0; @endphp
                    <div>
                        <div class="mb-1 flex justify-between text-sm">
                            <span class="font-medium text-gray-800">{{ str_replace('_', ' ', ucfirst($type->type)) }}</span>
                            <span class="tabular-nums text-gray-600">{{ number_format($type->total) }}</span>
                        </div>
                        <div class="h-2 rounded-full bg-gray-100">
                            <div class="h-full rounded-full bg-red-500" style="width: {{ $pct }}%"></div>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-gray-500">No violations recorded.</p>
                @endforelse
            </div>
        </section>

        <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <h2 class="text-sm font-semibold text-gray-900">7-day violation trend</h2>
            <div class="mt-4 flex h-36 items-end gap-2">
                @foreach($trend as $day)
                    @php $h = $trendPeak > 0 ? max(4, ($day['count'] / $trendPeak) * 100) : 4; @endphp
                    <div class="flex flex-1 flex-col items-center gap-1">
                        <span class="text-[10px] font-medium text-gray-600">{{ $day['count'] }}</span>
                        <div class="w-full rounded-t bg-red-400" style="height: {{ $h }}%"></div>
                        <span class="text-[10px] text-gray-500">{{ $day['label'] }}</span>
                    </div>
                @endforeach
            </div>
        </section>
    </div>

    <section class="mb-5 overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="border-b border-gray-100 px-5 py-3">
            <h2 class="text-sm font-semibold text-gray-900">Institutions by violation count</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                        <th class="px-5 py-2.5">Institution</th>
                        <th class="px-3 py-2.5 text-right">Violations</th>
                        <th class="px-3 py-2.5 text-right">Attempts</th>
                        <th class="px-3 py-2.5 text-right">Rate</th>
                        <th class="px-3 py-2.5"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($byInstitution as $row)
                        <tr class="hover:bg-gray-50/80">
                            <td class="px-5 py-3">
                                <div class="font-medium text-gray-900">{{ $row->school_name }}</div>
                                <div class="text-xs text-gray-500">{{ $row->school_code }}</div>
                            </td>
                            <td class="px-3 py-3 text-right tabular-nums font-semibold">{{ number_format($row->violations_count) }}</td>
                            <td class="px-3 py-3 text-right tabular-nums">{{ number_format($row->attempts_count) }}</td>
                            <td class="px-3 py-3 text-right tabular-nums {{ $row->rate > 10 ? 'text-red-700 font-semibold' : '' }}">{{ $row->rate }}%</td>
                            <td class="px-3 py-3 text-right">
                                <a href="{{ route('superadmin.schools.360', ['school' => $row->school_id, 'tab' => 'integrity']) }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-800">Institution 360</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-10 text-center text-gray-500">No institution violation data.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="border-b border-gray-100 px-5 py-3">
            <h2 class="text-sm font-semibold text-gray-900">Recent violations</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                        <th class="px-5 py-2.5">Student</th>
                        <th class="px-3 py-2.5">Exam</th>
                        <th class="px-3 py-2.5">Institution</th>
                        <th class="px-3 py-2.5">Type</th>
                        <th class="px-3 py-2.5">When</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($recent as $v)
                        <tr>
                            <td class="px-5 py-3">
                                <div class="font-medium text-gray-900">{{ $v->user->name ?? '—' }}</div>
                                <div class="text-xs text-gray-500">{{ $v->reference_no }}</div>
                            </td>
                            <td class="px-3 py-3 text-gray-800">{{ $v->attempt?->exam?->title ?? '—' }}</td>
                            <td class="px-3 py-3 text-gray-700">{{ $v->attempt?->exam?->school?->name ?? '—' }}</td>
                            <td class="px-3 py-3 text-gray-700">{{ str_replace('_', ' ', $v->type) }}</td>
                            <td class="px-3 py-3 text-gray-600 whitespace-nowrap">{{ $v->occurred_at?->format('d M Y H:i') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-10 text-center text-gray-500">No recent violations.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
