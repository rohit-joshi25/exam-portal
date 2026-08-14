@extends('layouts.admin')
@section('title','Auto Evaluation')

@section('content')

<div class="max-w-6xl mx-auto space-y-8">
    <div class="flex justify-center border-b border-gray-200 pb-6">
        <p class="text-center text-sm text-gray-500">Review and approve submitted exam results.</p>
    </div>

    @if(session('success'))
        <div class="rounded-lg border border-green-200 bg-green-50 px-6 py-4 text-sm text-green-700">
            {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="rounded-lg border border-red-200 bg-red-50 px-6 py-4 text-sm text-red-700">
            {{ session('error') }}
        </div>
    @endif

    @if(!isset($exam))
        <div class="rounded-3xl border bg-white p-4 shadow-sm sm:p-6">
            <h2 class="mb-6 text-center text-lg font-semibold text-gray-800">Select Exam For Auto Evaluation</h2>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @forelse($exams as $examId => $examAttempts)
                    @php $first = $examAttempts->first(); @endphp
                    <a href="{{ route('admin.results.pending', ['exam' => $examId]) }}"
                        class="rounded-2xl border border-indigo-200 bg-indigo-50 p-5 text-left transition hover:shadow-md">
                        <div class="text-base font-bold text-indigo-700">{{ $first?->exam?->title ?? 'Exam #'.$examId }}</div>
                        <div class="mt-2 text-sm text-gray-500">
                            Class {{ $first?->exam?->class ?? '—' }} · {{ $examAttempts->count() }} pending
                        </div>
                    </a>
                @empty
                    <div class="col-span-full text-center text-gray-500">No pending evaluations.</div>
                @endforelse
            </div>
        </div>
    @else
        <div class="mb-2 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <h2 class="text-xl font-semibold text-gray-800">{{ $exam->title }}</h2>
                <p class="text-sm text-gray-500">Class {{ $exam->class }} · pending student results</p>
            </div>
            <a href="{{ route('admin.results.pending') }}" class="text-sm text-indigo-600 hover:underline">Back to exams</a>
        </div>

        <form method="POST" action="{{ route('admin.results.bulk-approve') }}" class="overflow-hidden rounded-3xl border border-gray-200 bg-white shadow-sm">
            @csrf
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 bg-gray-50 px-4 py-3 sm:px-6">
                <label class="inline-flex items-center gap-2 text-sm text-gray-600">
                    <input type="checkbox" class="rounded border-gray-300" onclick="document.querySelectorAll('.attempt-checkbox').forEach(c => c.checked = this.checked)">
                    Select all
                </label>
                <button type="submit" class="rounded-xl bg-green-600 px-4 py-2 text-sm font-semibold text-white hover:bg-green-700">
                    Bulk Approve
                </button>
            </div>

            <div class="space-y-4 p-4 sm:hidden">
                @forelse($attempts as $attempt)
                    <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4">
                        <label class="flex items-start gap-3">
                            <input type="checkbox" name="attempt_ids[]" value="{{ $attempt->id }}" class="attempt-checkbox mt-1 rounded border-gray-300">
                            <div>
                                <div class="text-base font-semibold text-gray-800">{{ $attempt->user->name }}</div>
                                <div class="mt-1 text-sm text-gray-500">Score {{ $attempt->score }}</div>
                            </div>
                        </label>
                        <div class="mt-4 flex flex-wrap gap-2">
                            <button form="approve-{{ $attempt->id }}" class="rounded-xl bg-green-600 px-4 py-2 text-xs font-medium text-white hover:bg-green-700">Approve</button>
                            <button form="reject-{{ $attempt->id }}" class="rounded-xl bg-red-600 px-4 py-2 text-xs font-medium text-white hover:bg-red-700">Reject</button>
                        </div>
                    </div>
                @empty
                    <div class="rounded-2xl border border-dashed border-slate-300 px-4 py-10 text-center text-gray-400">No pending students for this exam.</div>
                @endforelse
            </div>

            <div class="hidden overflow-x-auto sm:block">
                <table class="min-w-full text-sm">
                    <thead class="border-b border-gray-200 bg-gray-50">
                        <tr class="text-xs uppercase tracking-wider text-gray-600">
                            <th class="px-6 py-4 text-left font-semibold"></th>
                            <th class="px-6 py-4 text-left font-semibold">Student</th>
                            <th class="px-6 py-4 text-left font-semibold">Score</th>
                            <th class="px-6 py-4 text-left font-semibold">Status</th>
                            <th class="px-6 py-4 text-left font-semibold">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($attempts as $attempt)
                            <tr class="transition duration-150 hover:bg-gray-50">
                                <td class="px-6 py-5">
                                    <input type="checkbox" name="attempt_ids[]" value="{{ $attempt->id }}" class="attempt-checkbox rounded border-gray-300">
                                </td>
                                <td class="px-6 py-5 font-medium text-gray-800">{{ $attempt->user->name }}</td>
                                <td class="px-6 py-5">
                                    <span class="rounded-full bg-indigo-50 px-3 py-1 text-xs font-medium text-indigo-700">{{ $attempt->score }}</span>
                                </td>
                                <td class="px-6 py-5">
                                    <span class="rounded-full bg-yellow-100 px-3 py-1 text-xs font-medium text-yellow-700">Pending</span>
                                </td>
                                <td class="space-x-2 px-6 py-5">
                                    <button form="approve-{{ $attempt->id }}" class="rounded-lg bg-green-600 px-4 py-2 text-xs font-medium text-white hover:bg-green-700">Approve</button>
                                    <button form="reject-{{ $attempt->id }}" class="rounded-lg bg-red-600 px-4 py-2 text-xs font-medium text-white hover:bg-red-700">Reject</button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-12 text-center text-gray-400">No pending students for this exam.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($attempts instanceof \Illuminate\Pagination\AbstractPaginator && $attempts->hasPages())
                <div class="border-t px-6 py-4">{{ $attempts->links() }}</div>
            @endif
        </form>

        @foreach($attempts as $attempt)
            <form id="approve-{{ $attempt->id }}" method="POST" action="{{ route('admin.results.approve', $attempt->id) }}" class="hidden">@csrf</form>
            <form id="reject-{{ $attempt->id }}" method="POST" action="{{ route('admin.results.reject', $attempt->id) }}" class="hidden">@csrf</form>
        @endforeach
    @endif
</div>

@endsection
