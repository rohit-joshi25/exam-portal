@extends('layouts.admin')

@section('title', 'Request Block Student')

@section('breadcrumb')
    Home &gt; User &gt; Students &gt; <strong>Request Block Student</strong>
@endsection

@section('content')
<div class="mx-auto max-w-[1028px]">
    @if(session('success'))
        <div class="mb-4 flex items-start gap-3 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
            <i class="bi bi-check-circle-fill mt-0.5 text-green-600"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif
    @if(session('error'))
        <div class="mb-4 flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            <i class="bi bi-exclamation-circle-fill mt-0.5 text-red-600"></i>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    <form action="{{ route('admin.students.request-block.store') }}" method="POST" class="admin-form-card">
        @csrf

        <div class="admin-form-card-header">
            <h1 class="admin-form-card-title">Request Block / Unblock Student</h1>
            <p class="mt-1 text-sm text-gray-500">Super Admin must approve before the student account status changes.</p>
        </div>

        <section class="admin-form-section">
            <h2 class="admin-form-section-title">Student &amp; action</h2>

            <div class="space-y-5">
                <div>
                    <label for="student-search" class="admin-form-label">Select Student</label>
                    @php
                        $selectedStudentId = old('user_id', request('user_id'));
                        $selectedStudent = $students->firstWhere('id', (int) $selectedStudentId);
                    @endphp
                    <div
                        class="relative"
                        x-data="{
                            open: false,
                            query: @js($selectedStudent ? ($selectedStudent->name.' ('.$selectedStudent->email.')') : ''),
                            selectedId: @js($selectedStudentId ? (string) $selectedStudentId : ''),
                            students: @js($students->map(fn ($s) => [
                                'id' => (string) $s->id,
                                'name' => $s->name,
                                'email' => $s->email,
                                'admission' => $s->admission_number,
                                'grade' => $s->grade,
                                'status' => $s->status,
                            ])->values()),
                            get filtered() {
                                const q = (this.query || '').toLowerCase().trim();
                                if (!q) return this.students;
                                return this.students.filter((s) =>
                                    (s.name + ' ' + s.email + ' ' + (s.admission || '') + ' ' + (s.grade || '') + ' ' + (s.status || '')).toLowerCase().includes(q)
                                );
                            },
                            choose(s) {
                                this.selectedId = s.id;
                                this.query = s.name + ' (' + s.email + ')';
                                this.open = false;
                            }
                        }"
                        @click.away="open = false"
                    >
                        <input type="hidden" name="user_id" :value="selectedId" required>
                        <input
                            id="student-search"
                            type="text"
                            x-model="query"
                            @focus="open = true"
                            @input="open = true"
                            autocomplete="off"
                            placeholder="Search by name, email, admission, or grade"
                            class="admin-form-input @error('user_id') is-error @enderror"
                        >
                        <div
                            x-show="open"
                            x-cloak
                            class="absolute z-20 mt-1 max-h-64 w-full overflow-auto rounded-xl border border-[#ededed] bg-white py-1"
                        >
                            <template x-for="s in filtered" :key="s.id">
                                <button
                                    type="button"
                                    class="flex w-full items-center justify-between px-4 py-2 text-left text-sm hover:bg-slate-50"
                                    :class="selectedId === s.id ? 'bg-indigo-50' : ''"
                                    @click="choose(s)"
                                >
                                    <span>
                                        <span class="font-medium text-gray-800" x-text="s.name"></span>
                                        <span class="ml-1 text-xs text-gray-500" x-text="s.email"></span>
                                        <span class="ml-1 text-xs text-gray-400" x-show="s.admission" x-text="'· ' + s.admission"></span>
                                    </span>
                                    <span
                                        class="rounded-full px-2 py-0.5 text-[10px] font-semibold uppercase"
                                        :class="(s.status === 'inactive' || s.status === 'blocked') ? 'bg-red-100 text-red-700' : 'bg-green-100 text-green-700'"
                                        x-text="s.status || 'active'"
                                    ></span>
                                </button>
                            </template>
                            <p class="px-4 py-3 text-sm text-gray-500" x-show="filtered.length === 0">No matching students.</p>
                        </div>
                    </div>
                    @error('user_id')<p class="admin-form-error">{{ $message }}</p>@enderror
                </div>

                <div>
                    <span class="admin-form-label">Request type</span>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <label class="cursor-pointer">
                            <input
                                type="radio"
                                name="request_type"
                                value="block_user"
                                class="peer sr-only"
                                @checked(old('request_type', request('request_type', 'block_user')) === 'block_user')
                            >
                            <div class="flex items-center justify-center rounded-xl border-2 border-[#ededed] bg-white px-4 py-4 text-sm font-semibold text-gray-700 transition peer-checked:border-red-500 peer-checked:bg-red-50 peer-checked:text-red-600">
                                Block Student
                            </div>
                        </label>
                        <label class="cursor-pointer">
                            <input
                                type="radio"
                                name="request_type"
                                value="unblock_user"
                                class="peer sr-only"
                                @checked(old('request_type', request('request_type')) === 'unblock_user')
                            >
                            <div class="flex items-center justify-center rounded-xl border-2 border-[#ededed] bg-white px-4 py-4 text-sm font-semibold text-gray-700 transition peer-checked:border-green-500 peer-checked:bg-green-50 peer-checked:text-green-700">
                                Unblock Student
                            </div>
                        </label>
                    </div>
                    @error('request_type')<p class="admin-form-error">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="reason" class="admin-form-label">Reason for Request</label>
                    <textarea
                        id="reason"
                        name="reason"
                        rows="5"
                        required
                        placeholder="Explain why this student should be blocked or unblocked..."
                        class="admin-form-input resize-none @error('reason') is-error @enderror"
                    >{{ old('reason') }}</textarea>
                    @error('reason')<p class="admin-form-error">{{ $message }}</p>@enderror
                </div>
            </div>
        </section>

        <div class="admin-form-footer">
            <a href="{{ route('admin.students.index') }}" class="admin-btn-outline">Back</a>
            <button type="submit" class="admin-btn-primary">Submit request</button>
        </div>
    </form>

    @if($recent->isNotEmpty())
        <div class="mt-6 overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
            <div class="border-b border-gray-100 px-5 py-3">
                <h2 class="text-sm font-semibold text-gray-900">Your recent student requests</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="border-b border-gray-100 bg-gray-50 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                            <th class="px-5 py-2.5">Student</th>
                            <th class="px-3 py-2.5">Type</th>
                            <th class="px-3 py-2.5">Status</th>
                            <th class="px-3 py-2.5">Submitted</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($recent as $req)
                            @php
                                $target = $req->targetStudent;
                                $typeLabel = $req->request_type === 'unblock_user' ? 'Unblock' : 'Block';
                            @endphp
                            <tr>
                                <td class="px-5 py-3">
                                    <div class="font-medium text-gray-900">{{ $target->name ?? '—' }}</div>
                                    <div class="text-xs text-gray-500">{{ $target->email ?? '' }}</div>
                                </td>
                                <td class="px-3 py-3">
                                    <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $req->request_type === 'unblock_user' ? 'bg-emerald-50 text-emerald-800' : 'bg-red-50 text-red-800' }}">
                                        {{ $typeLabel }}
                                    </span>
                                </td>
                                <td class="px-3 py-3">
                                    <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold
                                        {{ $req->status === 'pending' ? 'bg-amber-100 text-amber-900' : ($req->status === 'approved' ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-800') }}">
                                        {{ ucfirst($req->status) }}
                                    </span>
                                </td>
                                <td class="px-3 py-3 text-gray-600">{{ $req->created_at?->diffForHumans() }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
@endsection
