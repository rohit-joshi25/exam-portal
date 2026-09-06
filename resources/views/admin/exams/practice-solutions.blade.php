@extends('layouts.admin')

@section('title', 'Solution View')

@section('content')
@php
    $questionCount = function ($exam): int {
        try {
            return count(app(\App\Services\ExamQuestionSetService::class)->allQuestionIds($exam));
        } catch (\Throwable) {
            $ids = $exam->selected_questions ?? [];
            return is_array($ids) ? count($ids) : 0;
        }
    };
@endphp
<div class="max-w-7xl mx-auto">
    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Solution View</h1>
            <p class="mt-1 text-sm text-gray-500">Answer keys for practice / demo exams in your institution.</p>
        </div>
        <a href="{{ route('admin.exams.practice') }}"
           class="inline-flex items-center rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
            Practice exams
        </a>
    </div>

    <div class="mb-5 grid grid-cols-2 gap-3 lg:grid-cols-3">
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Practice exams</p>
            <p class="mt-1 text-xl font-bold text-gray-900">{{ number_format($summary['total'] ?? 0) }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">With solutions</p>
            <p class="mt-1 text-xl font-bold text-emerald-700">{{ number_format($summary['with_questions'] ?? 0) }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Missing questions</p>
            <p class="mt-1 text-xl font-bold text-amber-700">{{ number_format($summary['without_questions'] ?? 0) }}</p>
        </div>
    </div>

    <form method="GET" class="mb-5 grid grid-cols-1 gap-3 rounded-xl border border-gray-200 bg-white p-4 shadow-sm md:grid-cols-4">
        <div class="md:col-span-2">
            <label class="mb-1 block text-xs font-medium text-gray-500">Search</label>
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Exam title, subject, class"
                   class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
        </div>
        <div>
            <label class="mb-1 block text-xs font-medium text-gray-500">Class</label>
            <select name="class" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                <option value="">All classes</option>
                @foreach($classes as $class)
                    <option value="{{ $class }}" {{ request('class') == $class ? 'selected' : '' }}>{{ $class }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="mb-1 block text-xs font-medium text-gray-500">Subject</label>
            <select name="subject" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                <option value="">All subjects</option>
                @foreach($subjects as $subject)
                    <option value="{{ $subject }}" {{ request('subject') == $subject ? 'selected' : '' }}>{{ $subject }}</option>
                @endforeach
            </select>
        </div>
        <div class="md:col-span-4 flex gap-2">
            <button type="submit" class="inline-flex items-center rounded-lg bg-slate-900 px-3 py-2 text-sm font-semibold text-white hover:bg-slate-800">Filter</button>
            <a href="{{ route('admin.exams.practice.solutions') }}" class="inline-flex items-center rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">Reset</a>
        </div>
    </form>

    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-200 bg-gray-50 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                        <th class="px-5 py-3">Exam</th>
                        <th class="px-3 py-3">Class</th>
                        <th class="px-3 py-3">Subject</th>
                        <th class="px-3 py-3 text-right">Questions</th>
                        <th class="px-3 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($exams as $exam)
                        @php $count = $questionCount($exam); @endphp
                        <tr class="hover:bg-gray-50/80">
                            <td class="px-5 py-3.5">
                                <div class="font-semibold text-gray-900">{{ $exam->title }}</div>
                                <div class="text-xs text-gray-400">#{{ $exam->id }} · {{ optional($exam->created_at)->format('d M Y') }}</div>
                            </td>
                            <td class="px-3 py-3.5 text-gray-700">{{ $exam->class ?: '—' }}</td>
                            <td class="px-3 py-3.5 text-gray-700">{{ $exam->subject ?: '—' }}</td>
                            <td class="px-3 py-3.5 text-right tabular-nums text-gray-800">{{ number_format($count) }}</td>
                            <td class="px-3 py-3.5">
                                @if($count > 0)
                                    <span class="inline-flex rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-800 ring-1 ring-inset ring-emerald-600/20">Ready</span>
                                @else
                                    <span class="inline-flex rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-900 ring-1 ring-inset ring-amber-600/20">No questions</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-right">
                                @if($count > 0)
                                    <a href="{{ route('admin.exams.solution', $exam->id) }}"
                                       class="inline-flex items-center rounded-lg bg-slate-900 px-2.5 py-1.5 text-xs font-semibold text-white hover:bg-slate-800">
                                        View solution
                                    </a>
                                @else
                                    <a href="{{ route('admin.exams.setup', ['id' => $exam->id, 'step' => 'questions']) }}"
                                       class="inline-flex items-center rounded-lg border border-amber-200 bg-amber-50 px-2.5 py-1.5 text-xs font-medium text-amber-800 hover:bg-amber-100">
                                        Attach questions
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-16 text-center text-gray-500">
                                <p class="font-medium text-gray-700">No practice exams found</p>
                                <p class="mt-1 text-sm">Create a practice / demo exam first, then return here for the answer key.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($exams->hasPages())
            <div class="border-t border-gray-100 px-5 py-3">{{ $exams->links() }}</div>
        @endif
    </div>
</div>
@endsection
