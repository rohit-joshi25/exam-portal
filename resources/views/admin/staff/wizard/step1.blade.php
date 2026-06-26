@extends('layouts.admin')

@section('title', 'Add New Staff - Step 1')

@section('breadcrumb')
    Home &gt; User &gt; Staff Management &gt; Add New Staff &gt; <strong>Basic Info</strong>
@endsection

@section('content')
<div class="mx-auto max-w-[1028px]" x-data="staffStep1Form()">
    <h1 class="mb-5 text-[1.375rem] font-bold text-[#1e3a5f]">Add New Staff</h1>

    @include('admin.staff.wizard.partials.stepper', ['currentStep' => 1])

    <form method="POST" action="{{ route('admin.staff.create.postStep1') }}" enctype="multipart/form-data" class="admin-form-card">
        @csrf

        <section class="admin-form-section">
            <h2 class="admin-form-section-title">Basic Information</h2>

            <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                <div>
                    <label for="name" class="admin-form-label">
                        Full Name<span class="required">*</span>
                    </label>
                    <input type="text" name="name" id="name" required
                        class="admin-form-input @error('name') is-error @enderror"
                        value="{{ old('name', $data['name'] ?? '') }}"
                        placeholder="Enter your full name">
                    @error('name')<p class="admin-form-error">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="email" class="admin-form-label">
                        Email Address<span class="required">*</span>
                    </label>
                    <input type="email" name="email" id="email" required
                        class="admin-form-input @error('email') is-error @enderror"
                        value="{{ old('email', $data['email'] ?? '') }}"
                        placeholder="Enter your email address">
                    @error('email')<p class="admin-form-error">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="mobile" class="admin-form-label">
                        Mobile Number<span class="required">*</span>
                    </label>
                    <input type="text" name="mobile" id="mobile" required
                        maxlength="10" minlength="10" pattern="[0-9]{10}" inputmode="numeric"
                        @input="sanitizeDigits($event, 'mobile', 10)"
                        class="admin-form-input @error('mobile') is-error @enderror"
                        value="{{ old('mobile', $data['mobile'] ?? '') }}"
                        placeholder="Enter your mobile no.">
                    @error('mobile')<p class="admin-form-error">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="staff_type" class="admin-form-label">
                        Staff Type<span class="required">*</span>
                    </label>
                    <select name="staff_type" id="staff_type" required
                        class="admin-form-input @error('staff_type') is-error @enderror">
                        <option value="">Select staff type</option>
                        @foreach(['teacher', 'admin_staff', 'librarian', 'lab_assistant'] as $type)
                        <option value="{{ $type }}"
                            {{ old('staff_type', $data['staff_type'] ?? '') === $type ? 'selected' : '' }}>
                            {{ ucfirst(str_replace('_', ' ', $type)) }}
                        </option>
                        @endforeach
                    </select>
                    @error('staff_type')<p class="admin-form-error">{{ $message }}</p>@enderror
                </div>
            </div>

            <div class="mt-5">
                <label for="aadhaar_number" class="admin-form-label">Aadhar Number</label>
                <input type="text" name="aadhaar_number" id="aadhaar_number"
                    maxlength="12" pattern="[0-9]{12}" inputmode="numeric"
                    @input="sanitizeDigits($event, 'aadhar', 12)"
                    class="admin-form-input @error('aadhaar_number') is-error @enderror"
                    value="{{ old('aadhaar_number', $data['aadhaar_number'] ?? '') }}"
                    placeholder="Enter your aadhar no.">
                @error('aadhaar_number')<p class="admin-form-error">{{ $message }}</p>@enderror
            </div>

            <div class="mt-5 grid grid-cols-1 gap-5 md:grid-cols-2">
                <div>
                    <label for="aadhaar_dob" class="admin-form-label">Date of Birth</label>
                    <input type="date" name="aadhaar_dob" id="aadhaar_dob"
                        class="admin-form-input @error('aadhaar_dob') is-error @enderror"
                        value="{{ old('aadhaar_dob', $data['aadhaar_dob'] ?? '') }}">
                    @error('aadhaar_dob')<p class="admin-form-error">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="aadhaar_gender" class="admin-form-label">Gender</label>
                    <select name="aadhaar_gender" id="aadhaar_gender"
                        class="admin-form-input @error('aadhaar_gender') is-error @enderror">
                        <option value="">Choose your gender</option>
                        @foreach(['male', 'female', 'other'] as $gender)
                        <option value="{{ $gender }}"
                            {{ old('aadhaar_gender', $data['aadhaar_gender'] ?? '') === $gender ? 'selected' : '' }}>
                            {{ ucfirst($gender) }}
                        </option>
                        @endforeach
                    </select>
                    @error('aadhaar_gender')<p class="admin-form-error">{{ $message }}</p>@enderror
                </div>
            </div>

            <div class="mt-5">
                <label for="photo" class="admin-form-label">Profile Photo</label>
                <label class="admin-photo-upload">
                    <template x-if="!photoPreview">
                        <div class="text-center">
                            <span class="inline-flex h-10 w-10 items-center justify-center rounded-full bg-[#3386b7]/10 text-[#3386b7]">
                                <i class="bi bi-cloud-arrow-up text-xl"></i>
                            </span>
                            <p class="mt-3 text-sm font-semibold text-[#3386b7]">Click to Upload</p>
                            <p class="mt-1 text-xs text-gray-500">or drag and drop (Max. file size: 2MB)</p>
                        </div>
                    </template>
                    <template x-if="photoPreview">
                        <img :src="photoPreview" alt="Profile photo preview" class="h-28 w-28 rounded-xl object-cover shadow-sm ring-2 ring-white">
                    </template>
                    <input type="file" name="photo" id="photo" accept="image/*" class="sr-only"
                        @change="previewPhoto($event)">
                </label>
                @error('photo')<p class="admin-form-error">{{ $message }}</p>@enderror
            </div>
        </section>

        <div class="admin-form-footer">
            <button type="submit" class="admin-btn-primary">
                Save and Next
            </button>
        </div>
    </form>
</div>
@endsection

@push('script')
<script>
    function staffStep1Form() {
        return {
            mobile: @json(old('mobile', $data['mobile'] ?? '')),
            aadhar: @json(old('aadhaar_number', $data['aadhaar_number'] ?? '')),
            photoPreview: @json(!empty($data['photo']) ? asset('storage/' . $data['photo']) : null),

            sanitizeDigits(event, field, maxLength) {
                const value = event.target.value.replace(/\D/g, '').slice(0, maxLength);
                event.target.value = value;
                this[field] = value;
            },

            previewPhoto(event) {
                const file = event.target.files?.[0];
                if (!file) {
                    return;
                }
                const reader = new FileReader();
                reader.onload = (e) => { this.photoPreview = e.target.result; };
                reader.readAsDataURL(file);
            },
        };
    }
</script>
@endpush
