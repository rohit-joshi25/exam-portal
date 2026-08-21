@extends('layouts.admin')

@section('title', 'Passages')

@section('content')
<div class="mx-auto max-w-6xl space-y-5">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-xl font-semibold text-gray-800">Passages</h2>
            <p class="text-sm text-gray-500">Reading passages for comprehension-style questions.</p>
        </div>
        <a href="{{ route('admin.passages.create') }}"
            class="inline-flex items-center justify-center rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-indigo-700">
            Add Passage
        </a>
    </div>

    @if (session('success'))
        <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">
            {{ session('success') }}
        </div>
    @endif

    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white">
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-gray-50 text-xs uppercase text-gray-600">
                    <tr>
                        <th class="p-3 text-left">Class</th>
                        <th class="p-3 text-left">Subject</th>
                        <th class="p-3 text-left">Title</th>
                        <th class="p-3 text-left">Passage</th>
                        <th class="p-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($passages as $p)
                        <tr>
                            <td class="p-3 whitespace-nowrap">{{ $p->class }}</td>
                            <td class="p-3 whitespace-nowrap">{{ $p->subject }}</td>
                            <td class="p-3">{{ $p->title ?: '—' }}</td>
                            <td class="p-3 max-w-md text-gray-600">{{ Str::limit($p->content, 80) }}</td>
                            <td class="p-3">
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
                            <td colspan="5" class="px-4 py-10 text-center text-gray-500">
                                No passages yet.
                                <a href="{{ route('admin.passages.create') }}" class="text-indigo-600 hover:underline">Add one</a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($passages->hasPages())
            <div class="border-t p-3">
                {{ $passages->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
