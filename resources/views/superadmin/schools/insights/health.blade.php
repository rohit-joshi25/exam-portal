@extends('layouts.superadmin')

@section('title', 'Institution Health & At-Risk')

@section('content')
<div class="max-w-7xl mx-auto">
    <div class="mb-4">
        <h1 class="text-2xl font-bold text-gray-900">Institution Health & At-Risk</h1>
        <p class="mt-1 text-sm text-gray-500">Composite health scores and institutions that need Super Admin attention.</p>
    </div>

    @include('superadmin.schools.partials.schools-nav')
    @include('superadmin.schools.partials.insights-nav')

    <div class="mb-5 grid grid-cols-2 gap-3 md:grid-cols-5">
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Platform avg score</p>
            <p class="mt-1 text-2xl font-bold text-gray-900">{{ $platformSummary['avg_score'] }}</p>
        </div>
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 shadow-sm">
            <p class="text-xs text-emerald-700">Healthy (80+)</p>
            <p class="mt-1 text-2xl font-bold text-emerald-800">{{ number_format($platformSummary['healthy']) }}</p>
        </div>
        <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 shadow-sm">
            <p class="text-xs text-amber-800">Watch (60–79)</p>
            <p class="mt-1 text-2xl font-bold text-amber-900">{{ number_format($platformSummary['watch']) }}</p>
        </div>
        <div class="rounded-xl border border-red-200 bg-red-50 p-4 shadow-sm">
            <p class="text-xs text-red-700">At risk (&lt;60)</p>
            <p class="mt-1 text-2xl font-bold text-red-800">{{ number_format($platformSummary['critical']) }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Needs attention</p>
            <p class="mt-1 text-2xl font-bold text-gray-900">{{ number_format($platformSummary['at_risk_count']) }}</p>
        </div>
    </div>

    @if($atRisk->isNotEmpty())
    <section class="mb-5 overflow-hidden rounded-xl border border-red-200 bg-white shadow-sm">
        <div class="border-b border-red-100 bg-red-50 px-5 py-3">
            <h2 class="text-sm font-semibold text-red-900">At-risk institutions</h2>
            <p class="text-xs text-red-700">Score below 60 or three or more negative health factors.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                        <th class="px-5 py-2.5">Institution</th>
                        <th class="px-3 py-2.5">Health</th>
                        <th class="px-3 py-2.5">Status</th>
                        <th class="px-3 py-2.5">Top factors</th>
                        <th class="px-3 py-2.5"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach($atRisk as $row)
                        <tr class="hover:bg-gray-50/80">
                            <td class="px-5 py-3">
                                <div class="font-medium text-gray-900">{{ $row['name'] }}</div>
                                <div class="text-xs text-gray-500">{{ $row['code'] }} @if($row['city']) · {{ $row['city'] }} @endif</div>
                            </td>
                            <td class="px-3 py-3">
                                @include('superadmin.schools.partials.health-score-badge', [
                                    'health' => ['score' => $row['score'], 'band' => $row['band'], 'band_class' => $row['band_class']],
                                    'size' => 'sm',
                                ])
                            </td>
                            <td class="px-3 py-3 capitalize text-gray-700">{{ $row['status'] }}</td>
                            <td class="px-3 py-3 text-xs text-gray-600">
                                @foreach(collect($row['factors'])->where('impact', 'negative')->take(2) as $factor)
                                    <div>{{ $factor['label'] }}</div>
                                @endforeach
                            </td>
                            <td class="px-3 py-3 text-right">
                                <a href="{{ route('superadmin.schools.360', $row['id']) }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-800">Open 360</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
    @endif

    <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="border-b border-gray-100 px-5 py-3">
            <h2 class="text-sm font-semibold text-gray-900">All institutions — health ranking</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                        <th class="px-5 py-2.5">Institution</th>
                        <th class="px-3 py-2.5">Score</th>
                        <th class="px-3 py-2.5 text-right">Students</th>
                        <th class="px-3 py-2.5 text-right">Attempts</th>
                        <th class="px-3 py-2.5 text-right">Violations</th>
                        <th class="px-3 py-2.5 text-right">Open tickets</th>
                        <th class="px-3 py-2.5 text-right">Paid no slot</th>
                        <th class="px-3 py-2.5"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach($rows->sortByDesc('score') as $row)
                        <tr class="hover:bg-gray-50/80">
                            <td class="px-5 py-3">
                                <div class="font-medium text-gray-900">{{ $row['name'] }}</div>
                                <div class="text-xs text-gray-500">{{ $row['code'] }}</div>
                            </td>
                            <td class="px-3 py-3">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-bold ring-1 ring-inset {{ $row['band_class'] }}">{{ $row['score'] }} · {{ $row['band'] }}</span>
                            </td>
                            <td class="px-3 py-3 text-right tabular-nums">{{ number_format($row['metrics']['students_count']) }}</td>
                            <td class="px-3 py-3 text-right tabular-nums">{{ number_format($row['metrics']['attempts_count']) }}</td>
                            <td class="px-3 py-3 text-right tabular-nums">{{ number_format($row['metrics']['violations_count']) }}</td>
                            <td class="px-3 py-3 text-right tabular-nums">{{ number_format($row['metrics']['open_tickets']) }}</td>
                            <td class="px-3 py-3 text-right tabular-nums {{ $row['metrics']['paid_no_slot_count'] > 0 ? 'text-amber-700 font-semibold' : '' }}">{{ number_format($row['metrics']['paid_no_slot_count']) }}</td>
                            <td class="px-3 py-3 text-right">
                                <a href="{{ route('superadmin.schools.360', $row['id']) }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-800">360</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
