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
                    <label for="user_id" class="admin-form-label">Select Staff Member</label>
                    <div class="relative">
                        <select
                            id="user_id"
                            name="user_id"
                            required
                            class="admin-form-input appearance-none !pr-10 @error('user_id') is-error @enderror"
                        >
                            <option value="" selected disabled>Choose a staff member</option>
                            @forelse($staffMembers as $staff)
                                <option value="{{ $staff->id }}" @selected(old('user_id') == $staff->id)>
                                    {{ $staff->name }} ({{ $staff->email }})
                                </option>
                            @empty
                                <option value="" disabled>No staff members found</option>
                            @endforelse
                        </select>
                        <span class="pointer-events-none absolute inset-y-0 right-0 flex w-10 items-center justify-center text-gray-400">
                            <i class="bi bi-chevron-down text-sm leading-none"></i>
                        </span>
                    </div>
                    @error('user_id')<p class="admin-form-error">{{ $message }}</p>@enderror
                    <p class="mt-1.5 text-xs text-amber-600">
                        Select the staff member you wish to perform an action to.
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
                                @checked(old('request_type', 'block_user') === 'block_user')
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
                                @checked(old('request_type') === 'unblock_user')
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
