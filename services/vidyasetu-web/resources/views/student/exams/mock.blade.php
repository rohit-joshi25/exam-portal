@extends('layouts.student')

@section('title', 'Practice Exams')

@section('content')
<div class="mx-auto max-w-7xl space-y-6">
    @include('student.partials.exams-nav', [
        'examHeading' => 'Practice Exams',
        'examSubheading' => 'Take mock tests anytime to prepare before your scheduled assessments.',
    ])

    <div class="overflow-hidden rounded-3xl border border-gray-200 bg-white shadow-sm">
        {{-- Responsive Table: Hidden on small, used on md+ --}}
        <div class="hidden md:block">
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm text-left">
                    <thead class="bg-gray-50 text-gray-600 font-medium border-b">
                        <tr>
                            <th class="px-6 py-3">Exam Title</th>
                            <th class="px-6 py-3">Subject</th>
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
                                <span class="ml-2 inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-indigo-100 text-indigo-800">
                                    Mock
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                {{ $exam->subject }}
                            </td>
                            <td class="px-6 py-4">
                                {{ $exam->duration_minutes }} Minutes
                            </td>
                            <td class="px-6 py-4">
                                {{ $exam->total_marks }}
                            </td>
                            <td class="px-6 py-4 text-right">
                                <a href="{{ route('student.exams.live', $exam->id) }}" class="inline-flex items-center px-4 py-2 bg-indigo-600 text-white text-xs font-semibold rounded hover:bg-indigo-700 transition">
                                    Start Mock
                                </a>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center text-gray-500">
                                <div class="flex flex-col items-center justify-center">
                                    <i class="bi bi-journal-x text-4xl mb-2 text-gray-300"></i>
                                    <p>No mock exams available.</p>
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
            <div class="border-b border-gray-100 px-4 py-2 flex flex-col gap-2">
                <div class="flex items-center justify-between">
                    <span class="text-base font-semibold text-gray-800">{{ $exam->title }}</span>
                    <a href="{{ route('student.exams.live', $exam->id) }}" class="ml-2 inline-flex items-center px-3 py-1 bg-indigo-600 text-white text-xs font-semibold rounded hover:bg-indigo-700 transition whitespace-nowrap">
                        Start
                    </a>
                </div>
                <div class="flex flex-col gap-1 text-sm">
                    <div>
                        <span class="font-medium text-gray-600">Subject:</span>
                        <span class="text-gray-800">{{ $exam->subject }}</span>
                    </div>
                    <div>
                        <span class="font-medium text-gray-600">Duration:</span>
                        <span class="text-gray-800">{{ $exam->duration_minutes }} Minutes</span>
                    </div>
                    <div>
                        <span class="font-medium text-gray-600">Total Marks:</span>
                        <span class="text-gray-800">{{ $exam->total_marks }}</span>
                    </div>
                </div>
            </div>
            @empty
            <div class="px-4 py-12 text-center text-gray-500">
                <div class="flex flex-col items-center justify-center">
                    <i class="bi bi-journal-x text-4xl mb-2 text-gray-300"></i>
                    <p>No mock exams available.</p>
                </div>
            </div>
            @endforelse
        </div>
        
        @if(method_exists($exams, 'hasPages') && $exams->hasPages())
        <div class="px-2 sm:px-6 py-4 border-t border-gray-100">
            {{ $exams->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
