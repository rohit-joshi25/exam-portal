@extends('layouts.admin')

@section('title', 'Termination Audit')

@section('content')
<div class="max-w-7xl mx-auto space-y-6">
    @if(session('warning'))
        <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">{{ session('warning') }}</div>
    @endif
    @if(session('error'))
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ session('error') }}</div>
    @endif

    <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
        <div>
            <h1 class="text-2xl font-semibold text-gray-800">{{ $isEliminated ? 'Termination Audit' : 'Violation Audit' }}</h1>
            <p class="text-sm text-gray-500">{{ $isEliminated ? 'Eliminated student — full violation proof' : 'Student violation history and proof' }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            @if($hasAnySnapshots)
                <a href="{{ route('admin.reports.violation-terminations.evidence', $attempt->id) }}"
                   class="inline-flex items-center justify-center gap-2 rounded-lg border border-green-300 bg-green-50 px-4 py-2 text-sm text-green-700 hover:bg-green-100">
                    <i class="bi bi-file-zip"></i> Download Evidence ZIP
                </a>
            @endif
            <a href="{{ route('admin.reports.violation-terminations') }}"
               class="inline-flex items-center justify-center rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                Back to List
            </a>
            <a href="{{ route('admin.reports.exams.violations', $attempt->exam_id) }}"
               class="inline-flex items-center justify-center rounded-lg border border-red-200 bg-red-50 px-4 py-2 text-sm text-red-700 hover:bg-red-100">
                All Exam Violations
            </a>
        </div>
    </div>

    {{-- Primary evidence — final violation screenshots --}}
    @if($finalEvidence && ($finalEvidence->face_url || $finalEvidence->screen_url))
        <div class="overflow-hidden rounded-2xl border border-amber-200 bg-white shadow-sm">
            <div class="border-b border-amber-100 bg-amber-50 px-5 py-4">
                <h2 class="text-lg font-semibold text-gray-900">Termination Evidence Screenshots</h2>
                <p class="mt-1 text-sm text-gray-600">
                    Captured at the final violation
                    (<span class="capitalize font-medium">{{ str_replace('_', ' ', $finalEvidence->violation->type) }}</span>)
                    on {{ \Carbon\Carbon::parse($finalEvidence->violation->occurred_at)->format('d M Y, H:i:s') }}
                </p>
            </div>
            <div class="grid grid-cols-1 gap-6 p-5 md:grid-cols-2">
                @if($finalEvidence->face_url)
                    <div class="rounded-xl border border-gray-200 bg-gray-50 p-4">
                        <div class="mb-3 flex items-center justify-between">
                            <span class="text-sm font-semibold text-gray-800"><i class="bi bi-person-bounding-box mr-1 text-indigo-600"></i> Face at Violation</span>
                            <a href="{{ $finalEvidence->face_url }}" target="_blank" class="text-xs font-medium text-indigo-600 hover:text-indigo-800">Open full size</a>
                        </div>
                        <a href="{{ $finalEvidence->face_url }}" target="_blank" class="block overflow-hidden rounded-lg border border-gray-200 bg-black/5">
                            <img src="{{ $finalEvidence->face_url }}" alt="Face at final violation"
                                 class="mx-auto max-h-80 w-full object-contain">
                        </a>
                    </div>
                @endif
                @if($finalEvidence->screen_url)
                    <div class="rounded-xl border border-gray-200 bg-gray-50 p-4">
                        <div class="mb-3 flex items-center justify-between">
                            <span class="text-sm font-semibold text-gray-800"><i class="bi bi-display mr-1 text-red-600"></i> Screen at Violation</span>
                            <a href="{{ $finalEvidence->screen_url }}" target="_blank" class="text-xs font-medium text-indigo-600 hover:text-indigo-800">Open full size</a>
                        </div>
                        <a href="{{ $finalEvidence->screen_url }}" target="_blank" class="block overflow-hidden rounded-lg border border-gray-200 bg-black/5">
                            <img src="{{ $finalEvidence->screen_url }}" alt="Screen at final violation"
                                 class="mx-auto max-h-80 w-full object-contain">
                        </a>
                    </div>
                @endif
            </div>
        </div>
    @elseif(!$hasAnySnapshots)
        <div class="rounded-2xl border border-dashed border-gray-300 bg-gray-50 px-5 py-8 text-center">
            <i class="bi bi-camera-video-off text-3xl text-gray-400"></i>
            <p class="mt-2 text-sm font-medium text-gray-700">No screenshots available for this termination.</p>
            <p class="mt-1 text-xs text-gray-500">Snapshots may not have been captured, or retention period may have expired.</p>
        </div>
    @endif

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="lg:col-span-2 space-y-6">
            <div class="rounded-2xl border border-red-200 bg-red-50/50 p-6 shadow-sm">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <div class="text-xs font-semibold uppercase tracking-wide text-red-600">Eliminated Student</div>
                        <h2 class="mt-1 text-xl font-bold text-gray-900">{{ $attempt->user->name ?? 'Unknown' }}</h2>
                        <p class="mt-1 text-sm text-gray-600">{{ $attempt->user->admission_number ?? '-' }} • {{ $attempt->user->email ?? '-' }}</p>
                    </div>
                    <span class="rounded-full px-4 py-1.5 text-xs font-bold uppercase text-white {{ $isEliminated ? 'bg-red-600' : 'bg-amber-500' }}">
                        {{ $isEliminated ? 'Eliminated' : ucfirst(str_replace('_', ' ', $attempt->status)) }}
                    </span>
                </div>
                <div class="mt-6 grid grid-cols-2 gap-4 sm:grid-cols-4 text-sm">
                    <div>
                        <div class="text-xs text-gray-500">Exam</div>
                        <div class="mt-1 font-medium text-gray-800">{{ $attempt->exam->title ?? '-' }}</div>
                    </div>
                    <div>
                        <div class="text-xs text-gray-500">Class / Subject</div>
                        <div class="mt-1 font-medium text-gray-800">{{ $attempt->exam->class ?? '-' }} / {{ $attempt->exam->subject ?? '-' }}</div>
                    </div>
                    <div>
                        <div class="text-xs text-gray-500">Total Violations</div>
                        <div class="mt-1 text-lg font-bold text-red-700">{{ $attempt->violations_count }}</div>
                    </div>
                    <div>
                        <div class="text-xs text-gray-500">Score at Termination</div>
                        <div class="mt-1 font-medium text-gray-800">{{ $attempt->score ?? 0 }} / {{ $attempt->exam->total_marks ?? '-' }}</div>
                    </div>
                </div>
                <div class="mt-4 rounded-xl border border-red-200 bg-white px-4 py-3 text-sm">
                    <span class="font-semibold text-red-800">Reason:</span>
                    <span class="text-gray-700">{{ $attempt->terminated_reason ?? 'Not recorded' }}</span>
                </div>
                <div class="mt-3 text-xs text-gray-500">
                    Case reference: <span class="font-mono font-semibold text-indigo-700">{{ $attempt->violationCaseRef() }}</span>
                </div>
                <div class="mt-3 text-xs text-gray-500">
                    Terminated at {{ $attempt->submitted_at?->format('d M Y, H:i:s') ?? '—' }}
                    @if($attempt->ip_address) • IP: {{ $attempt->ip_address }} @endif
                </div>
            </div>

            <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
                <div class="border-b px-5 py-4">
                    <h3 class="font-semibold text-gray-800">Violation Timeline ({{ $evidenceItemsChronological->count() }} events)</h3>
                    <p class="text-xs text-gray-500">Each event has a unique reference (VIO-…) you can share with admin for lookup.</p>
                </div>
                <div class="divide-y">
                    @forelse($evidenceItemsChronological as $item)
                        @php
                            $violation = $item->violation;
                            $isFinal = $loop->last;
                            $eventRef = $violation->reference_no ?? sprintf('VIO-%s-%06d', \Carbon\Carbon::parse($violation->occurred_at)->format('Ymd'), $violation->id);
                        @endphp
                        <div class="p-5 {{ $isFinal ? 'bg-amber-50/40' : '' }}">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <span class="inline-flex items-center rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-semibold capitalize text-red-800">
                                        {{ str_replace('_', ' ', $violation->type) }}
                                    </span>
                                    @if($isFinal)
                                        <span class="ml-2 text-xs font-medium text-amber-700">Final violation before termination</span>
                                    @endif
                                    <div class="mt-2 text-sm text-gray-600">
                                        {{ \Carbon\Carbon::parse($violation->occurred_at)->format('d M Y, H:i:s') }}
                                        @if($violation->ip_address) • {{ $violation->ip_address }} @endif
                                    </div>
                                </div>
                                <span class="rounded-full bg-indigo-100 px-2.5 py-1 font-mono text-[11px] font-bold text-indigo-800">{{ $eventRef }}</span>
                            </div>

                            @if($item->face_url || $item->screen_url)
                                <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                                    @if($item->face_url)
                                        <div class="rounded-xl border border-gray-200 bg-gray-50 p-3">
                                            <div class="mb-2 text-xs font-semibold text-gray-600">Face</div>
                                            <a href="{{ $item->face_url }}" target="_blank" class="block overflow-hidden rounded-lg border border-gray-200">
                                                <img src="{{ $item->face_url }}" alt="Face at violation"
                                                     class="h-40 w-full object-cover sm:h-48">
                                            </a>
                                        </div>
                                    @endif
                                    @if($item->screen_url)
                                        <div class="rounded-xl border border-gray-200 bg-gray-50 p-3">
                                            <div class="mb-2 text-xs font-semibold text-gray-600">Screen</div>
                                            <a href="{{ $item->screen_url }}" target="_blank" class="block overflow-hidden rounded-lg border border-gray-200">
                                                <img src="{{ $item->screen_url }}" alt="Screen at violation"
                                                     class="h-40 w-full object-cover sm:h-48">
                                            </a>
                                        </div>
                                    @endif
                                </div>
                            @else
                                <p class="mt-3 text-xs text-gray-400">No screenshots captured for this event.</p>
                            @endif
                        </div>
                    @empty
                        <div class="px-5 py-10 text-center text-gray-500">No violation events recorded.</div>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="space-y-4">
            @if($hasAnySnapshots)
                <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
                    <h3 class="text-sm font-semibold text-gray-800">All Screenshot Proof</h3>
                    <div class="mt-4 grid grid-cols-2 gap-2">
                        @foreach($evidenceItems as $item)
                            @if($item->face_url)
                                <a href="{{ $item->face_url }}" target="_blank" class="group block overflow-hidden rounded-lg border border-gray-200">
                                    <img src="{{ $item->face_url }}" alt="Face" class="h-20 w-full object-cover group-hover:opacity-90">
                                </a>
                            @endif
                            @if($item->screen_url)
                                <a href="{{ $item->screen_url }}" target="_blank" class="group block overflow-hidden rounded-lg border border-gray-200">
                                    <img src="{{ $item->screen_url }}" alt="Screen" class="h-20 w-full object-cover group-hover:opacity-90">
                                </a>
                            @endif
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
                <h3 class="text-sm font-semibold text-gray-800">Summary for Client / Audit</h3>
                <ul class="mt-4 space-y-3 text-sm text-gray-600">
                    <li class="flex gap-2">
                        <i class="bi bi-check-circle text-green-600"></i>
                        <span>Student attempted <strong>{{ $attempt->violations_count }}</strong> proctoring violation(s).</span>
                    </li>
                    <li class="flex gap-2">
                        <i class="bi bi-check-circle text-green-600"></i>
                        <span>Exam auto-terminated after exceeding allowed limit.</span>
                    </li>
                    <li class="flex gap-2">
                        <i class="bi bi-check-circle text-green-600"></i>
                        <span>Screenshots attached on this page where capture was successful.</span>
                    </li>
                </ul>
            </div>

            <div class="rounded-2xl border border-indigo-100 bg-indigo-50/50 p-5">
                <h3 class="text-sm font-semibold text-indigo-900">Violation Breakdown</h3>
                <div class="mt-3 space-y-2">
                    @php
                        $byType = $attempt->violations->groupBy('type')->map->count();
                    @endphp
                    @forelse($byType as $type => $count)
                        <div class="flex items-center justify-between rounded-lg bg-white px-3 py-2 text-sm">
                            <span class="capitalize text-gray-700">{{ str_replace('_', ' ', $type) }}</span>
                            <span class="font-bold text-indigo-700">{{ $count }}×</span>
                        </div>
                    @empty
                        <p class="text-sm text-gray-500">No breakdown available.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
