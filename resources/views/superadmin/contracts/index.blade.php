@extends('layouts.superadmin')

@section('title', 'School Contracts')

@section('content')
<div class="min-h-screen bg-gradient-to-tr from-slate-50 to-blue-50 pt-12 pb-16">
    <div class="max-w-6xl mx-auto px-2 md:px-6">
        <div class="rounded-2xl bg-white shadow-xl overflow-visible">
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 border-b border-blue-100 px-6 py-6">
                <div class="flex items-center gap-4">
                    <i class="bi bi-file-earmark-text text-blue-600 text-3xl"></i>
                    <div>
                        <div class="text-xs font-semibold text-slate-500 mb-1">Super Admin Panel</div>
                        <h2 class="text-2xl font-bold tracking-tight text-slate-900">School Contracts</h2>
                    </div>
                </div>
                <a href="{{ route('superadmin.contracts.create') }}"
                   class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-blue-600 text-white font-semibold shadow hover:bg-blue-700 transition">
                    <i class="bi bi-plus-circle text-lg"></i>
                    <span>New Contract</span>
                </a>
            </div>

            <div class="px-6 pt-6">
                <form method="GET">
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-slate-600 mb-1">School</label>
                            <select name="school_id" class="w-full rounded-lg border border-slate-200 px-3 py-2 bg-slate-50">
                                <option value="">All schools</option>
                                @foreach($schools as $school)
                                    <option value="{{ $school->id }}" @selected(request('school_id') == $school->id)>
                                        {{ $school->name }} ({{ $school->code }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-600 mb-1">Status</label>
                            <select name="status" class="w-full rounded-lg border border-slate-200 px-3 py-2 bg-slate-50">
                                <option value="">Any status</option>
                                @foreach(['draft','active','suspended','expired'] as $status)
                                    <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="md:col-span-2 flex items-end gap-2">
                            <button type="submit" class="px-4 py-2 rounded-lg bg-blue-50 text-blue-700 border border-blue-200 font-semibold">Filter</button>
                            <a href="{{ route('superadmin.contracts.index') }}" class="px-3 py-2 rounded-lg bg-slate-50 text-slate-600 border border-slate-200">Reset</a>
                        </div>
                    </div>
                </form>
            </div>

            @if(session('success'))
                <div class="mx-6 mt-4 bg-green-50 border border-green-200 text-green-800 px-4 py-3 rounded-lg">{{ session('success') }}</div>
            @endif

            <div class="p-6 overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="border-b border-slate-200 text-left text-slate-500 uppercase text-xs">
                            <th class="py-3 pr-4">ID</th>
                            <th class="py-3 pr-4">School</th>
                            <th class="py-3 pr-4">Plan</th>
                            <th class="py-3 pr-4">Status</th>
                            <th class="py-3 pr-4">Period</th>
                            <th class="py-3 pr-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($contracts as $contract)
                            <tr class="border-b border-slate-100 hover:bg-slate-50">
                                <td class="py-3 pr-4 font-medium">#{{ $contract->id }}</td>
                                <td class="py-3 pr-4">{{ $contract->school?->name ?? 'School #'.$contract->school_id }}</td>
                                <td class="py-3 pr-4">{{ $contract->plan ?: '—' }}</td>
                                <td class="py-3 pr-4">
                                    <span class="px-2 py-1 rounded-full text-xs font-semibold
                                        @if($contract->status === 'active') bg-green-100 text-green-700
                                        @elseif($contract->status === 'suspended') bg-amber-100 text-amber-700
                                        @elseif($contract->status === 'expired') bg-red-100 text-red-700
                                        @else bg-slate-100 text-slate-700 @endif">
                                        {{ ucfirst($contract->status) }}
                                    </span>
                                </td>
                                <td class="py-3 pr-4">
                                    {{ $contract->starts_at?->format('M d, Y') ?? '—' }}
                                    →
                                    {{ $contract->ends_at?->format('M d, Y') ?? '—' }}
                                </td>
                                <td class="py-3 pr-4">
                                    <a href="{{ route('superadmin.contracts.show', $contract->id) }}" class="text-blue-600 hover:underline">Manage</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="py-8 text-center text-slate-500">No contracts found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
                <div class="mt-4">{{ $contracts->links() }}</div>
            </div>
        </div>
    </div>
</div>
@endsection
