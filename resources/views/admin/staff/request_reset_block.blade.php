@extends('layouts.admin')

@section('title', 'Request Reset / Block')

@section('breadcrumb')
    Home &gt; User &gt; Staff Management &gt; <strong>Request Reset / Block</strong>
@endsection

@section('content')
<div class="mx-auto max-w-[1028px]">
    @if(session('success'))
        <div class="mb-4 flex items-start gap-3 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
            <i class="bi bi-check-circle-fill mt-0.5 text-green-600"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if(session('error') || ! empty($error ?? null))
        <div class="mb-4 flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            <i class="bi bi-exclamation-triangle-fill mt-0.5 text-amber-600"></i>
            <span>{{ session('error') ?? $error }}</span>
        </div>
    @endif

    <form action="{{ route('admin.requests.staff.store') }}" method="POST" class="admin-form-card">
        @csrf

        <div class="admin-form-card-header">
            <h1 class="admin-form-card-title">Request Staff Action</h1>
        </div>

        <section class="admin-form-section">
            <h2 class="admin-form-section-title">Professional Information</h2>

            <div class="space-y-5">
                <div>
                    <label for="staff-search" class="admin-form-label">Select Staff Member</label>
                    @php
                        $selectedStaffId = old('user_id', request('user_id'));
                        $selectedStaff = $staffMembers->firstWhere('id', (int) $selectedStaffId);
                    @endphp
                    <div
                        class="relative"
                        x-data="{
                            open: false,
                            query: @js($selectedStaff ? ($selectedStaff->name.' ('.$selectedStaff->email.')') : ''),
                            selectedId: @js($selectedStaffId ? (string) $selectedStaffId : ''),
                            staff: @js($staffMembers->map(fn ($s) => [
                                'id' => (string) $s->id,
                                'name' => $s->name,
                                'email' => $s->email,
                                'status' => $s->status,
                            ])->values()),
                            get filtered() {
                                const q = (this.query || '').toLowerCase().trim();
                                if (!q) return this.staff;
                                return this.staff.filter((s) =>
                                    (s.name + ' ' + s.email + ' ' + (s.status || '')).toLowerCase().includes(q)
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
                            id="staff-search"
                            type="text"
                            x-model="query"
                            @focus="open = true"
                            @input="open = true"
                            autocomplete="off"
                            placeholder="Search staff by name or email"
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
                                    </span>
                                    <span
                                        class="rounded-full px-2 py-0.5 text-[10px] font-semibold uppercase"
                                        :class="s.status === 'blocked' ? 'bg-red-100 text-red-700' : 'bg-green-100 text-green-700'"
                                        x-text="s.status || 'active'"
                                    ></span>
                                </button>
                            </template>
                            <p class="px-4 py-3 text-sm text-gray-500" x-show="filtered.length === 0">No matching staff.</p>
                        </div>
                    </div>
                    @error('user_id')<p class="admin-form-error">{{ $message }}</p>@enderror
                    <p class="mt-1.5 text-xs text-amber-600">
                        Search and select the staff member. SuperAdmin approves block/unblock from Block &amp; unblock Account.
                    </p>
                </div>

                <div>
                    <span class="admin-form-label">Department</span>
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
                                Block User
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
                                Unblock User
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
                        placeholder="Please provide a reason for this request so the super admin can verify..."
                        class="admin-form-input resize-none @error('reason') is-error @enderror"
                    >{{ old('reason') }}</textarea>
                    @error('reason')<p class="admin-form-error">{{ $message }}</p>@enderror
                </div>
            </div>
        </section>

        <div class="admin-form-footer">
            <a href="{{ route('admin.staff.index') }}" class="admin-btn-outline">
                Back
            </a>
            <button type="submit" class="admin-btn-primary">
                Save and Next
            </button>
        </div>
    </form>
</div>
@endsection
