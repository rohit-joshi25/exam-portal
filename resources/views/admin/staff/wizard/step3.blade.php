@extends('layouts.admin')

@section('title', 'Add New Staff - Step 3')

@section('breadcrumb')
    Home &gt; User &gt; Staff Management &gt; Add New Staff &gt; <strong>Role & Access</strong>
@endsection

@section('content')
<div class="mx-auto max-w-[1028px]">
    <h1 class="mb-5 text-[1.375rem] font-bold text-[#1e3a5f]">Add New Staff</h1>

    @include('admin.staff.wizard.partials.stepper', ['currentStep' => 3])

    <form method="POST" action="{{ route('admin.staff.create.postStep3') }}" class="admin-form-card">
        @csrf

        <section class="admin-form-section">
            <h2 class="admin-form-section-title">Role & System Access</h2>

            <div>
                <label for="role" class="admin-form-label">
                    System Role<span class="required">*</span>
                </label>
                <select name="role" id="role" required
                    class="admin-form-input @error('role') is-error @enderror">
                    <option value="">Select system role</option>
                    @foreach(['staff', 'sub_admin', 'invigilator'] as $role)
                    <option value="{{ $role }}"
                        {{ old('role', $data['role'] ?? '') === $role ? 'selected' : '' }}>
                        {{ ucfirst(str_replace('_', ' ', $role)) }}
                    </option>
                    @endforeach
                </select>
                @error('role')<p class="admin-form-error">{{ $message }}</p>@enderror
            </div>

            <div class="mt-5 grid grid-cols-1 gap-5 md:grid-cols-2">
                <div>
                    <label for="login_method" class="admin-form-label">
                        Login Method<span class="required">*</span>
                    </label>
                    <select name="login_method" id="login_method" required
                        class="admin-form-input @error('login_method') is-error @enderror">
                        <option value="password" {{ old('login_method', $data['login_method'] ?? 'password') === 'password' ? 'selected' : '' }}>
                            Password Only
                        </option>
                        <option value="otp" {{ old('login_method', $data['login_method'] ?? '') === 'otp' ? 'selected' : '' }}>
                            Password + OTP
                        </option>
                    </select>
                    @error('login_method')<p class="admin-form-error">{{ $message }}</p>@enderror
                </div>

                <div class="flex items-end pb-2">
                    <div class="flex items-center">
                        <input id="two_factor" name="two_factor" type="checkbox" value="1"
                            class="h-4 w-4 rounded border-gray-300 text-[#3386b7] focus:ring-[#3386b7]"
                            {{ old('two_factor', $data['two_factor'] ?? false) ? 'checked' : '' }}>
                        <label for="two_factor" class="ml-2 block text-sm font-medium text-gray-700">
                            Enable Two-Factor Auth
                        </label>
                    </div>
                </div>
            </div>

            <div class="mt-5 grid grid-cols-1 gap-5 md:grid-cols-2">
                <div>
                    <label for="password" class="admin-form-label">
                        Password<span class="required">*</span>
                    </label>
                    <input type="password" name="password" id="password" required
                        class="admin-form-input @error('password') is-error @enderror"
                        placeholder="Enter new password">
                    @error('password')<p class="admin-form-error">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="password_confirmation" class="admin-form-label">
                        Confirm Password<span class="required">*</span>
                    </label>
                    <input type="password" name="password_confirmation" id="password_confirmation" required
                        class="admin-form-input"
                        placeholder="Confirm new password">
                </div>
            </div>
        </section>

        <div class="admin-form-footer">
            <a href="{{ route('admin.staff.create.step2') }}" class="admin-btn-outline">
                Back
            </a>
            <button type="submit" class="admin-btn-primary">
                Save and Next
            </button>
        </div>
    </form>
</div>
@endsection
