@extends('layouts.admin')

@section('title', 'Add New Staff - Step 2')

@section('breadcrumb')
    Home &gt; User &gt; Staff Management &gt; Add New Staff &gt; <strong>Professional</strong>
@endsection

@section('content')
<div class="mx-auto max-w-[1028px]">
    <h1 class="mb-5 text-[1.375rem] font-bold text-[#1e3a5f]">Add New Staff</h1>

    @include('admin.staff.wizard.partials.stepper', ['currentStep' => 2])

    <form method="POST" action="{{ route('admin.staff.create.postStep2') }}" class="admin-form-card">
        @csrf

        <section class="admin-form-section">
            <h2 class="admin-form-section-title">Professional Information</h2>

            @if($step1['staff_type'] === 'teacher')
            <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                <div>
                    <label for="qualification" class="admin-form-label">
                        Qualification<span class="required">*</span>
                    </label>
                    <input type="text" name="qualification" id="qualification" required
                        class="admin-form-input @error('qualification') is-error @enderror"
                        value="{{ old('qualification', $data['qualification'] ?? '') }}"
                        placeholder="Enter your qualification">
                    @error('qualification')<p class="admin-form-error">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="subject_specialization" class="admin-form-label">
                        Subject Specialization<span class="required">*</span>
                    </label>
                    <input type="text" name="subject_specialization" id="subject_specialization" required
                        class="admin-form-input @error('subject_specialization') is-error @enderror"
                        value="{{ old('subject_specialization', $data['subject_specialization'] ?? '') }}"
                        placeholder="Enter your subject specialization">
                    @error('subject_specialization')<p class="admin-form-error">{{ $message }}</p>@enderror
                </div>
            </div>

            <div class="mt-5">
                <label for="experience_years" class="admin-form-label">Experience (Years)</label>
                <input type="number" name="experience_years" id="experience_years" min="0"
                    class="admin-form-input @error('experience_years') is-error @enderror"
                    value="{{ old('experience_years', $data['experience_years'] ?? '') }}"
                    placeholder="Enter years of experience">
                @error('experience_years')<p class="admin-form-error">{{ $message }}</p>@enderror
            </div>
            @else
            @php
                $departments = ['Administration', 'Accounts', 'Library', 'Laboratory', 'Academic', 'HR', 'IT Support'];
                $designations = ['Manager', 'Assistant', 'Clerk', 'Coordinator', 'Executive', 'Supervisor'];
                $selectedDepartment = old('department', $data['department'] ?? '');
                $selectedDesignation = old('designation', $data['designation'] ?? '');
            @endphp

            <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                <div>
                    <label for="department" class="admin-form-label">
                        Department<span class="required">*</span>
                    </label>
                    <select name="department" id="department" required
                        class="admin-form-input @error('department') is-error @enderror">
                        <option value="">Choose your department</option>
                        @foreach($departments as $department)
                        <option value="{{ $department }}"
                            {{ $selectedDepartment === $department ? 'selected' : '' }}>
                            {{ $department }}
                        </option>
                        @endforeach
                        @if($selectedDepartment && !in_array($selectedDepartment, $departments, true))
                        <option value="{{ $selectedDepartment }}" selected>{{ $selectedDepartment }}</option>
                        @endif
                    </select>
                    @error('department')<p class="admin-form-error">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="designation" class="admin-form-label">
                        Designation<span class="required">*</span>
                    </label>
                    <select name="designation" id="designation" required
                        class="admin-form-input @error('designation') is-error @enderror">
                        <option value="">Choose your designation</option>
                        @foreach($designations as $designation)
                        <option value="{{ $designation }}"
                            {{ $selectedDesignation === $designation ? 'selected' : '' }}>
                            {{ $designation }}
                        </option>
                        @endforeach
                        @if($selectedDesignation && !in_array($selectedDesignation, $designations, true))
                        <option value="{{ $selectedDesignation }}" selected>{{ $selectedDesignation }}</option>
                        @endif
                    </select>
                    @error('designation')<p class="admin-form-error">{{ $message }}</p>@enderror
                </div>
            </div>
            @endif
        </section>

        <div class="admin-form-footer">
            <a href="{{ route('admin.staff.create.step1') }}" class="admin-btn-outline">
                Back
            </a>
            <button type="submit" class="admin-btn-primary">
                Save and Next
            </button>
        </div>
    </form>
</div>
@endsection
