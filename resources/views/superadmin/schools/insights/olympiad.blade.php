@extends('layouts.superadmin')

@section('title', 'Olympiad & Revenue')

@section('content')
<div class="max-w-7xl mx-auto">
    <div class="mb-4">
        <h1 class="text-2xl font-bold text-gray-900">Olympiad & Revenue</h1>
        <p class="mt-1 text-sm text-gray-500">Registration funnel, payments, and revenue across all institutions.</p>
    </div>

    @include('superadmin.schools.partials.schools-nav')
    @include('superadmin.schools.partials.insights-nav')

    <div class="mb-5 grid grid-cols-2 gap-3 md:grid-cols-4 xl:grid-cols-6">
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Total registrations</p>
            <p class="mt-1 text-xl font-bold text-gray-900">{{ number_format($summary['total_regs']) }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Paid</p>
            <p class="mt-1 text-xl font-bold text-emerald-700">{{ number_format($summary['paid_regs']) }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Pending / failed</p>
            <p class="mt-1 text-xl font-bold text-amber-700">{{ number_format($summary['pending_regs']) }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Total revenue</p>
            <p class="mt-1 text-xl font-bold text-gray-900">₹{{ number_format($summary['revenue_total'], 2) }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Revenue (30d)</p>
            <p class="mt-1 text-xl font-bold text-indigo-700">₹{{ number_format($summary['revenue_30d'], 2) }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Paid, no slot</p>
            <p class="mt-1 text-xl font-bold {{ $summary['paid_no_slot'] > 0 ? 'text-red-700' : 'text-gray-900' }}">{{ number_format($summary['paid_no_slot']) }}</p>
        </div>
    </div>

    <div class="mb-5 grid gap-5 lg:grid-cols-2">
        <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <h2 class="text-sm font-semibold text-gray-900">Conversion funnel</h2>
            <div class="mt-4 space-y-4">
                @foreach($funnel as $step)
                    <div>
                        <div class="mb-1 flex items-center justify-between text-sm">
                            <span class="font-medium text-gray-800">{{ $step['step'] }}</span>
                            <span class="tabular-nums text-gray-600">{{ number_format($step['count']) }} · {{ $step['pct'] }}%</span>
                        </div>
                        <div class="h-2 overflow-hidden rounded-full bg-gray-100">
                            <div class="h-full rounded-full bg-indigo-500" style="width: {{ min(100, $step['pct']) }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
            <p class="mt-4 text-xs text-gray-500">Self-paid: {{ number_format($summary['self_paid']) }} · Admin-paid: {{ number_format($summary['admin_paid']) }} · Refunded: {{ number_format($summary['refunded_regs']) }}</p>
        </section>

        <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <h2 class="text-sm font-semibold text-gray-900">Monthly revenue (6 months)</h2>
            <div class="mt-4 flex h-40 items-end gap-2">
                @foreach($monthlyRevenue as $month)
                    @php $h = $revenuePeak > 0 ? max(4, ($month['revenue'] / $revenuePeak) * 100) : 4; @endphp
                    <div class="flex flex-1 flex-col items-center gap-1">
                        <span class="text-[10px] font-medium text-gray-600">₹{{ number_format($month['revenue'], 0) }}</span>
                        <div class="w-full rounded-t bg-emerald-500" style="height: {{ $h }}%"></div>
                        <span class="text-[10px] text-gray-500">{{ $month['label'] }}</span>
                    </div>
                @endforeach
            </div>
        </section>
    </div>

    @if($byGateway->isNotEmpty())
    <section class="mb-5 rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
        <h2 class="text-sm font-semibold text-gray-900">Payment gateways</h2>
        <div class="mt-3 flex flex-wrap gap-3">
            @foreach($byGateway as $gw)
                <div class="rounded-lg border border-gray-100 bg-gray-50 px-4 py-3 text-sm">
                    <div class="font-semibold text-gray-900">{{ ucfirst($gw->payment_gateway) }}</div>
                    <div class="text-gray-600">{{ number_format($gw->total) }} payments · ₹{{ number_format((float) $gw->revenue, 2) }}</div>
                </div>
            @endforeach
        </div>
    </section>
    @endif

    <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="border-b border-gray-100 px-5 py-3">
            <h2 class="text-sm font-semibold text-gray-900">Top institutions by olympiad revenue</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                        <th class="px-5 py-2.5">Institution</th>
                        <th class="px-3 py-2.5 text-right">Registrations</th>
                        <th class="px-3 py-2.5 text-right">Paid</th>
                        <th class="px-3 py-2.5 text-right">Revenue</th>
                        <th class="px-3 py-2.5 text-right">No slot</th>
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
                            <td class="px-3 py-3 text-right tabular-nums">{{ number_format($row->regs_count) }}</td>
                            <td class="px-3 py-3 text-right tabular-nums">{{ number_format($row->paid_count) }}</td>
                            <td class="px-3 py-3 text-right tabular-nums font-semibold">₹{{ number_format((float) $row->revenue, 2) }}</td>
                            <td class="px-3 py-3 text-right tabular-nums {{ $row->paid_no_slot > 0 ? 'text-amber-700 font-semibold' : '' }}">{{ number_format($row->paid_no_slot) }}</td>
                            <td class="px-3 py-3 text-right">
                                <a href="{{ route('superadmin.schools.360', ['school' => $row->school_id, 'tab' => 'olympiad']) }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-800">Institution 360</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-10 text-center text-gray-500">No olympiad registrations yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
