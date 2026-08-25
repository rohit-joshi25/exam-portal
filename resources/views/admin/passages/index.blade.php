@extends('layouts.admin')

@section('title', 'Passages')

@section('content')
<div class="mx-auto max-w-6xl space-y-6 py-6">
    <div class="flex flex-col gap-3 border-b border-gray-200 bg-gray-50 px-4 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
        <div>
            <h2 class="text-lg font-semibold text-gray-800">Passages</h2>
            <p class="text-sm text-gray-500">Reading passages for comprehension-style questions.</p>
        </div>
        <a href="{{ route('admin.passages.create') }}"
            class="inline-flex items-center justify-center rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700">
            + Add Passage
        </a>
    </div>

    @if (session('success'))
        <div class="rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">
            {{ session('success') }}
        </div>
    @endif

    <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-md">
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="border-b border-gray-200 bg-gray-50 text-xs uppercase tracking-wide text-gray-500">
                    <tr>
                        <th class="px-4 py-3 text-left font-semibold">Class</th>
                        <th class="px-4 py-3 text-left font-semibold">Subject</th>
                        <th class="px-4 py-3 text-left font-semibold">Title</th>
                        <th class="px-4 py-3 text-left font-semibold">Passage</th>
                        <th class="px-4 py-3 text-right font-semibold">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($passages as $p)
                        <tr class="transition hover:bg-gray-50/80">
                            <td class="px-4 py-3 whitespace-nowrap">
                                <span class="rounded-full bg-blue-100 px-3 py-1 text-xs font-semibold text-blue-700">{{ $p->class }}</span>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-gray-700">{{ $p->subject }}</td>
                            <td class="px-4 py-3 font-medium text-gray-800">{{ $p->title ?: '—' }}</td>
                            <td class="max-w-md px-4 py-3 text-gray-600">{{ Str::limit($p->content, 90) }}</td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap items-center justify-end gap-2">
                                    <a href="{{ route('admin.passages.edit', $p->id) }}"
                                        class="rounded-lg bg-blue-50 px-3 py-1.5 text-xs font-medium text-blue-700 hover:bg-blue-100">
                                        Edit
                                    </a>
                                    <form method="POST" action="{{ route('admin.passages.destroy', $p->id) }}"
                                        data-confirm="Delete this passage? Linked questions keep their text but lose the passage link." data-confirm-danger data-confirm-ok="Delete">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                            class="rounded-lg bg-red-50 px-3 py-1.5 text-xs font-medium text-red-700 hover:bg-red-100">
                                            Delete
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-14 text-center text-gray-500">
                                <p class="text-base font-medium text-gray-700">No passages yet</p>
                                <p class="mt-1 text-sm">Create a reading passage, then link comprehension questions to it.</p>
                                <a href="{{ route('admin.passages.create') }}"
                                    class="mt-4 inline-flex rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                                    Add Passage
                                </a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($passages->hasPages())
            <div class="border-t border-gray-200 p-4">
                {{ $passages->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
