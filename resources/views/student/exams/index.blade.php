@extends('layouts.student')

@section('title', 'Scheduled Exams')

@section('content')
<div class="mx-auto max-w-7xl space-y-6">
    @include('student.partials.exams-nav', [
        'examHeading' => 'Scheduled Exams',
        'examSubheading' => 'View live, upcoming, and submitted exams assigned to you.',
    ])

    <div class="overflow-hidden rounded-3xl border border-gray-200 bg-white shadow-sm">
        <div class="border-b border-gray-100 px-5 py-4 sm:px-6">
            <h2 class="text-base font-bold text-gray-900">Exam schedule</h2>
            <p class="mt-1 text-sm text-gray-500">Join when the exam window is live. Submitted attempts are marked accordingly.</p>
        </div>
        {{-- Responsive Table: Hidden on small, used on md+ --}}
        <div class="hidden md:block">
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm text-left">
                    <thead class="bg-gray-50 text-gray-600 font-medium border-b">
                        <tr>
                            <th class="px-6 py-3">Exam Title</th>
                            <th class="px-6 py-3">Subject</th>
                            <th class="px-6 py-3">Schedule</th>
                            <th class="px-6 py-3">Duration</th>
                            <th class="px-6 py-3">Total Marks</th>
                            <th class="px-6 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($exams as $exam)
                        <tr class="hover:bg-gray-50 transition-colors">
                            <td class="px-6 py-4 font-medium text-gray-900">
                                {{ $exam->title }}
                            </td>
                            <td class="px-6 py-4">
                                {{ $exam->subject }}
                            </td>
                            <td class="px-6 py-4">
                                @if($exam->schedule)
                                    <div class="flex flex-col">
                                        <span class="text-gray-900 font-medium">
                                            {{ $exam->schedule->start_at->timezone(config('app.timezone', 'Asia/Kolkata'))->format('d M Y, h:i A') }}
                                        </span>
                                        <span class="text-xs text-gray-500">
                                            to {{ $exam->schedule->end_at->timezone(config('app.timezone', 'Asia/Kolkata'))->format('d M Y, h:i A') }}
                                        </span>
                                    </div>
                                @else
                                    <span class="text-gray-400 italic">Not Scheduled</span>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                @php
                                    $duration = (int) $exam->duration_minutes;
                                    $hours = intdiv($duration, 60);
                                    $minutes = $duration % 60;
                                    $formattedDuration = '';
                                    if ($hours > 0) {
                                        $formattedDuration .= $hours . ' ' . Str::plural('hour', $hours);
                                    }
                                    if ($minutes > 0) {
                                        if ($formattedDuration) $formattedDuration .= ' ';
                                        $formattedDuration .= $minutes . ' ' . Str::plural('minute', $minutes);
                                    }
                                    if ($formattedDuration === '') {
                                        $formattedDuration = '0 minute';
                                    }
                                @endphp
                                <span>
                                    {{ $formattedDuration }}
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                {{ $exam->total_marks }}
                            </td>
                            <td class="px-6 py-4 text-right">
                                @php
                                    $isAttempted = in_array($exam->id, $attemptedExamIds ?? []);
                                    $isInProgress = in_array($exam->id, $inProgressExamIds ?? []);
                                    $now = now();
                                    $tz = config('app.timezone', 'Asia/Kolkata');
                                    $start = $exam->schedule?->start_at?->timezone($tz);
                                    $end = $exam->schedule?->end_at?->timezone($tz);
                                    $isLive = $start && $end && $now->between($start, $end);
                                    $isUpcoming = $start && $now->lessThan($start);
                                    $isExpired = $end && $now->greaterThan($end);
                                    $secondsUntilStart = $start ? max(0, $start->getTimestamp() - $now->getTimestamp()) : 0;
                                    $showCountdown = ! $isAttempted && ! $isInProgress && $isUpcoming && $secondsUntilStart > 0 && $secondsUntilStart <= 86400;
                                @endphp

                                @if($isAttempted)
                                    <span class="inline-flex items-center px-3 py-1 bg-green-50 text-green-700 text-xs font-medium rounded border border-green-100">
                                        Submitted
                                    </span>
                                @elseif($isInProgress && $isLive)
                                    <a href="{{ route('student.exams.live', $exam->id) }}" class="inline-flex items-center px-4 py-2 bg-amber-500 text-white text-xs font-semibold rounded hover:bg-amber-600 transition">
                                        Continue Exam
                                    </a>
                                @elseif($isInProgress)
                                    <span class="inline-flex items-center px-3 py-1 bg-amber-50 text-amber-800 text-xs font-medium rounded border border-amber-100">
                                        In progress
                                    </span>
                                @elseif($isLive)
                                    <a href="{{ route('student.exams.live', $exam->id) }}" class="inline-flex items-center px-4 py-2 bg-green-600 text-white text-xs font-semibold rounded hover:bg-green-700 transition">
                                        Start Exam
                                    </a>
                                @elseif($showCountdown)
                                    @include('student.partials.exam-start-countdown', ['startAt' => $start, 'compact' => true])
                                @elseif($isUpcoming)
                                    <span class="inline-flex items-center px-3 py-1 bg-blue-50 text-blue-700 text-xs font-medium rounded border border-blue-100">
                                        Upcoming
                                    </span>
                                @elseif($isExpired)
                                    <span class="inline-flex items-center px-3 py-1 bg-gray-100 text-gray-500 text-xs font-medium rounded border border-gray-200">
                                        Expired
                                    </span>
                                @else
                                    <span class="text-gray-400 text-xs">-</span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="px-6 py-14 text-center">
                                <div class="mx-auto flex max-w-sm flex-col items-center">
                                    <div class="mb-4 flex h-16 w-16 items-center justify-center rounded-2xl bg-gray-50 text-2xl text-gray-400">
                                        <i class="bi bi-calendar-x"></i>
                                    </div>
                                    <p class="font-semibold text-gray-800">No scheduled exams</p>
                                    <p class="mt-2 text-sm text-gray-500">Check the Practice tab for mock tests or visit History for past windows.</p>
                                </div>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Mobile Cards: Visible on sm and below --}}
        <div class="md:hidden">
            @forelse($exams as $exam)
            <div class="space-y-3 border-b border-gray-100 px-4 py-4">
                <div class="flex flex-col gap-3">
                    <div class="min-w-0">
                        <h3 class="text-base font-semibold leading-snug text-gray-800 break-words">{{ $exam->title }}</h3>
                    </div>
                    @php
                        $isAttempted = in_array($exam->id, $attemptedExamIds ?? []);
                        $isInProgress = in_array($exam->id, $inProgressExamIds ?? []);
                        $now = now();
                        $tz = config('app.timezone', 'Asia/Kolkata');
                        $start = $exam->schedule?->start_at?->timezone($tz);
                        $end = $exam->schedule?->end_at?->timezone($tz);
                        $isLive = $start && $end && $now->between($start, $end);
                        $isUpcoming = $start && $now->lessThan($start);
                        $isExpired = $end && $now->greaterThan($end);
                        $secondsUntilStart = $start ? max(0, $start->getTimestamp() - $now->getTimestamp()) : 0;
                        $showCountdown = ! $isAttempted && ! $isInProgress && $isUpcoming && $secondsUntilStart > 0 && $secondsUntilStart <= 86400;
                    @endphp

                    <div class="flex flex-wrap items-center gap-2">
                    @if($isAttempted)
                        <span class="inline-flex items-center px-2.5 py-0.5 bg-green-50 text-green-700 text-xs font-medium rounded border border-green-100">
                            Submitted
                        </span>
                    @elseif($isInProgress && $isLive)
                        <a href="{{ route('student.exams.live', $exam->id) }}" class="inline-flex w-full items-center justify-center px-3 py-2.5 bg-amber-500 text-white text-sm font-semibold rounded-xl hover:bg-amber-600 transition sm:w-auto">
                            Continue Exam
                        </a>
                    @elseif($isInProgress)
                        <span class="inline-flex items-center px-2.5 py-0.5 bg-amber-50 text-amber-800 text-xs font-medium rounded border border-amber-100">
                            In progress
                        </span>
                    @elseif($isLive)
                        <a href="{{ route('student.exams.live', $exam->id) }}" class="inline-flex w-full items-center justify-center px-3 py-2.5 bg-green-600 text-white text-sm font-semibold rounded-xl hover:bg-green-700 transition sm:w-auto">
                            Start Exam
                        </a>
                    @elseif($showCountdown)
                        <div class="w-full sm:w-auto">
                            @include('student.partials.exam-start-countdown', ['startAt' => $start, 'compact' => true])
                        </div>
                    @elseif($isUpcoming)
                        <span class="inline-flex items-center px-2.5 py-0.5 bg-blue-50 text-blue-700 text-xs font-medium rounded border border-blue-100">
                            Upcoming
                        </span>
                    @elseif($isExpired)
                        <span class="inline-flex items-center px-2.5 py-0.5 bg-gray-100 text-gray-500 text-xs font-medium rounded border border-gray-200">
                            Expired
                        </span>
                    @else
                        <span class="text-gray-400 text-xs">-</span>
                    @endif
                    </div>
                </div>
                <div class="flex flex-col gap-1.5 text-sm">
                    <div>
                        <span class="font-medium text-gray-600">Subject:</span>
                        <span class="text-gray-800">{{ $exam->subject }}</span>
                    </div>
                    <div>
                        <span class="font-medium text-gray-600">Schedule:</span>
                        @if($exam->schedule)
                            <span class="text-gray-800">
                                {{ $exam->schedule->start_at->timezone(config('app.timezone', 'Asia/Kolkata'))->format('d M Y, h:i A') }}
                                <span class="block text-xs text-gray-500 sm:inline"> to {{ $exam->schedule->end_at->timezone(config('app.timezone', 'Asia/Kolkata'))->format('d M Y, h:i A') }}</span>
                            </span>
                        @else
                            <span class="text-gray-400 italic">Not Scheduled</span>
                        @endif
                    </div>
                    <div class="flex flex-wrap gap-x-4 gap-y-1">
                        <div>
                            <span class="font-medium text-gray-600">Duration:</span>
                            @php
                                $duration = (int) $exam->duration_minutes;
                                $hours = intdiv($duration, 60);
                                $minutes = $duration % 60;
                                $formattedDuration = '';
                                if ($hours > 0) {
                                    $formattedDuration .= $hours . ' ' . Str::plural('hour', $hours);
                                }
                                if ($minutes > 0) {
                                    if ($formattedDuration) $formattedDuration .= ' ';
                                    $formattedDuration .= $minutes . ' ' . Str::plural('minute', $minutes);
                                }
                                if ($formattedDuration === '') {
                                    $formattedDuration = '0 minute';
                                }
                            @endphp
                            <span class="text-gray-800">{{ $formattedDuration }}</span>
                        </div>
                        <div>
                            <span class="font-medium text-gray-600">Marks:</span>
                            <span class="text-gray-800">{{ $exam->total_marks }}</span>
                        </div>
                    </div>
                </div>
            </div>
            @empty
            <div class="px-4 py-12 text-center text-gray-500">
                <div class="flex flex-col items-center justify-center">
                    <i class="bi bi-clipboard-x text-4xl mb-2 text-gray-300"></i>
                    <p>No upcoming exams found.</p>
                </div>
            </div>
            @endforelse
        </div>
        
        @if($exams->hasPages())
        <div class="px-2 sm:px-6 py-4 border-t border-gray-100">
            {{ $exams->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
