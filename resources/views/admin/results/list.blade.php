@extends('layouts.admin')
@section('title', 'Approved Results')

@section('content')
<div class="max-w-7xl mx-auto">
    <div class="mb-4">
        <h1 class="text-2xl font-bold text-gray-900">Approved Results</h1>
        <p class="mt-1 text-sm text-gray-500">Final approved scorecards by class.</p>
    </div>

    @include('admin.results.partials.evaluation-nav')

    <div class="mb-5 grid grid-cols-2 gap-3">
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Approved attempts</p>
            <p class="mt-1 text-xl font-bold text-gray-900">{{ number_format($summary['approved'] ?? 0) }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Students</p>
            <p class="mt-1 text-xl font-bold text-gray-900">{{ number_format($summary['students'] ?? 0) }}</p>
        </div>
    </div>

    @if(!isset($class))
        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <h2 class="mb-4 text-sm font-semibold text-gray-900">Select class</h2>
            <div class="grid grid-cols-2 gap-3 md:grid-cols-4 lg:grid-cols-6">
                @forelse($classes as $className => $classAttempts)
                    <a href="{{ route('admin.results.list', ['class' => $className]) }}"
                       class="rounded-xl border border-gray-200 bg-slate-50 p-4 text-center transition hover:border-slate-400 hover:bg-white">
                        <div class="text-lg font-bold text-gray-900">{{ $className }}</div>
                        <div class="mt-1 text-xs text-gray-500">{{ $classAttempts->count() }} result{{ $classAttempts->count() === 1 ? '' : 's' }}</div>
                    </a>
                @empty
                    <div class="col-span-full rounded-xl border border-dashed border-gray-300 px-6 py-16 text-center text-gray-500">
                        No approved results found.
                    </div>
                @endforelse
            </div>
        </div>
    @else
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <div>
                <a href="{{ route('admin.results.list') }}" class="text-xs font-medium text-blue-600 hover:text-blue-700">← All classes</a>
                <h2 class="mt-1 text-xl font-bold text-gray-900">Class {{ $class }}</h2>
            </div>
            <a href="{{ route('admin.results.marksheets.zip', ['class' => $class]) }}"
               class="inline-flex items-center rounded-lg bg-slate-900 px-3 py-2 text-xs font-semibold text-white hover:bg-slate-800">
                Download marksheets (ZIP)
            </a>
        </div>

        @forelse($students as $studentId => $studentAttempts)
            @php
                $student = $studentAttempts->first()->user;
                $totalMax = 0;
                $totalObtained = 0;
            @endphp

            <div class="mb-5 overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                <div class="border-b border-gray-100 bg-gray-50 px-5 py-4">
                    <div class="font-semibold text-gray-900">{{ $student->name ?? 'Student' }}</div>
                    <div class="text-xs text-gray-500">Roll {{ $student->roll_no ?? 'N/A' }}</div>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead>
                            <tr class="border-b border-gray-100 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                                <th class="px-5 py-3">Subject / Exam</th>
                                <th class="px-3 py-3 text-right">Max</th>
                                <th class="px-3 py-3 text-right">Obtained</th>
                                <th class="px-4 py-3">Grade</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach($studentAttempts as $attempt)
                                @php
                                    $max = (float) ($attempt->exam->total_marks ?? 0);
                                    $score = (float) ($attempt->score ?? 0);
                                    $totalMax += $max;
                                    $totalObtained += $score;
                                    $percentage = $max > 0 ? ($score / $max) * 100 : 0;
                                    if ($percentage >= 90) { $grade = 'A+'; $color = 'bg-emerald-100 text-emerald-800'; }
                                    elseif ($percentage >= 75) { $grade = 'A'; $color = 'bg-blue-100 text-blue-800'; }
                                    elseif ($percentage >= 60) { $grade = 'B'; $color = 'bg-indigo-100 text-indigo-800'; }
                                    elseif ($percentage >= 45) { $grade = 'C'; $color = 'bg-amber-100 text-amber-900'; }
                                    elseif ($percentage >= 33) { $grade = 'D'; $color = 'bg-orange-100 text-orange-800'; }
                                    else { $grade = 'F'; $color = 'bg-red-100 text-red-800'; }
                                @endphp
                                <tr>
                                    <td class="px-5 py-3">
                                        <div class="font-medium text-gray-900">{{ $attempt->exam->subject ?: $attempt->exam->title }}</div>
                                        <div class="text-xs text-gray-400">{{ $attempt->exam->title }}</div>
                                    </td>
                                    <td class="px-3 py-3 text-right tabular-nums">{{ $max }}</td>
                                    <td class="px-3 py-3 text-right tabular-nums">{{ $score }}</td>
                                    <td class="px-4 py-3">
                                        <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $color }}">{{ $grade }}</span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @php
                    $percentage = $totalMax > 0 ? round(($totalObtained / $totalMax) * 100, 2) : 0;
                    $finalStatus = $percentage >= 33 ? 'Pass' : 'Fail';
                @endphp
                <div class="flex flex-wrap gap-4 border-t border-gray-100 px-5 py-4 text-sm text-gray-700">
                    <span>Total: <strong>{{ $totalObtained }} / {{ $totalMax }}</strong></span>
                    <span>Percentage: <strong>{{ $percentage }}%</strong></span>
                    <span class="font-semibold {{ $finalStatus === 'Pass' ? 'text-emerald-700' : 'text-red-700' }}">{{ $finalStatus }}</span>
                </div>
            </div>
        @empty
            <div class="rounded-xl border border-dashed border-gray-300 px-6 py-16 text-center text-gray-500">
                No results found for this class.
            </div>
        @endforelse
    @endif
</div>
@endsection
