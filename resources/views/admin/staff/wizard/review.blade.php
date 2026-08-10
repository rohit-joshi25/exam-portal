@extends('layouts.admin')

@section('title', 'Add New Staff - Review')

@section('breadcrumb')
    Home &gt; User &gt; Staff Management &gt; Add New Staff &gt; <strong>Review & Submit</strong>
@endsection

@section('content')
@php
    $step1 = $wizardData['step1'];
    $step2 = $wizardData['step2'] ?? [];
    $step3 = $wizardData['step3'] ?? [];
@endphp

<div class="mx-auto max-w-[1028px]">
    <h1 class="mb-5 text-[1.375rem] font-bold text-[#1e3a5f]">Add New Staff</h1>

    @include('admin.staff.wizard.partials.stepper', ['currentStep' => 4])

    <form method="POST" action="{{ route('admin.staff.create.submit') }}" class="admin-form-card">
        @csrf

        <section class="admin-form-section">
            <h2 class="admin-form-section-title">Basic Information</h2>

            <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                <div>
                    <p class="admin-form-label">Full Name</p>
                    <p class="text-sm font-medium text-gray-900">{{ $step1['name'] }}</p>
                </div>

                <div>
                    <p class="admin-form-label">Email Address</p>
                    <p class="text-sm font-medium text-gray-900">{{ $step1['email'] }}</p>
                </div>

                <div>
                    <p class="admin-form-label">Mobile Number</p>
                    <p class="text-sm font-medium text-gray-900">{{ $step1['mobile'] }}</p>
                </div>

                <div>
                    <p class="admin-form-label">Staff Type</p>
                    <p class="text-sm font-medium text-gray-900">{{ ucfirst(str_replace('_', ' ', $step1['staff_type'])) }}</p>
                </div>
            </div>

            @if(!empty($step1['aadhaar_number']))
            <div class="mt-5">
                <p class="admin-form-label">Aadhar Number</p>
                <p class="text-sm font-medium text-gray-900">{{ $step1['aadhaar_number'] }}</p>
            </div>
            @endif

            @if(!empty($step1['aadhaar_dob']) || !empty($step1['aadhaar_gender']))
            <div class="mt-5 grid grid-cols-1 gap-5 md:grid-cols-2">
                @if(!empty($step1['aadhaar_dob']))
                <div>
                    <p class="admin-form-label">Date of Birth</p>
                    <p class="text-sm font-medium text-gray-900">{{ \Illuminate\Support\Carbon::parse($step1['aadhaar_dob'])->format('d-m-Y') }}</p>
                </div>
                @endif

                @if(!empty($step1['aadhaar_gender']))
                <div>
                    <p class="admin-form-label">Gender</p>
                    <p class="text-sm font-medium text-gray-900">{{ ucfirst($step1['aadhaar_gender']) }}</p>
                </div>
                @endif
            </div>
            @endif

            @if(!empty($step1['photo']))
            <div class="mt-5">
                <p class="admin-form-label">Profile Photo</p>
                @php($photoUrl = public_storage_url($step1['photo']))
                @if($photoUrl)
                <img src="{{ $photoUrl }}" alt="Profile photo"
                    class="h-28 w-28 rounded-xl object-cover shadow-sm ring-2 ring-white">
                @else
                <p class="text-sm text-gray-500">Photo uploaded (preview unavailable).</p>
                @endif
            </div>
            @endif
        </section>

        <section class="admin-form-section">
            <h2 class="admin-form-section-title">Professional Information</h2>

            @if($step1['staff_type'] === 'teacher')
            <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                <div>
                    <p class="admin-form-label">Qualification</p>
                    <p class="text-sm font-medium text-gray-900">{{ $step2['qualification'] ?? '—' }}</p>
                </div>

                <div>
                    <p class="admin-form-label">Subject Specialization</p>
                    <p class="text-sm font-medium text-gray-900">{{ $step2['subject_specialization'] ?? '—' }}</p>
                </div>
            </div>

            @if(isset($step2['experience_years']) && $step2['experience_years'] !== '' && $step2['experience_years'] !== null)
            <div class="mt-5">
                <p class="admin-form-label">Experience (Years)</p>
                <p class="text-sm font-medium text-gray-900">{{ $step2['experience_years'] }}</p>
            </div>
            @endif
            @else
            <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                <div>
                    <p class="admin-form-label">Department</p>
                    <p class="text-sm font-medium text-gray-900">{{ $step2['department'] ?? '—' }}</p>
                </div>

                <div>
                    <p class="admin-form-label">Designation</p>
                    <p class="text-sm font-medium text-gray-900">{{ $step2['designation'] ?? '—' }}</p>
                </div>
            </div>
            @endif
        </section>

        <section class="admin-form-section">
            <h2 class="admin-form-section-title">Role & System Access</h2>

            <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                <div>
                    <p class="admin-form-label">System Role</p>
                    <p class="text-sm font-medium text-gray-900">{{ ucfirst(str_replace('_', ' ', $step3['role'])) }}</p>
                </div>

                <div>
                    <p class="admin-form-label">Login Method</p>
                    <p class="text-sm font-medium text-gray-900">
                        {{ ($step3['login_method'] ?? 'password') === 'otp' ? 'Password + OTP' : 'Password Only' }}
                    </p>
                </div>

                <div>
                    <p class="admin-form-label">Two-Factor Auth</p>
                    <p class="text-sm font-medium text-gray-900">
                        {{ ($step3['two_factor'] ?? false) ? 'Enabled' : 'Disabled' }}
                    </p>
                </div>
            </div>
        </section>

        <div class="admin-form-footer">
            <a href="{{ route('admin.staff.create.step3') }}" class="admin-btn-outline">
                Back
            </a>
            <button type="submit" class="admin-btn-primary">
                Submit for Verification
            </button>
        </div>
    </form>
</div>
@endsection
