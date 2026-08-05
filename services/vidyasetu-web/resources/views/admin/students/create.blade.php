@extends('layouts.admin')

@section('title', 'Add New Student')

@section('breadcrumb')
    Home &gt; Admissions &gt; <strong>Add New Student</strong>
@endsection

@section('content')
<div class="mx-auto max-w-[1028px]" x-data="admissionForm()">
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

    <form x-ref="admissionForm" action="{{ route('admin.students.store') }}" method="POST" enctype="multipart/form-data" class="admin-form-card">
        @csrf

        <div class="admin-form-card-header">
            <h1 class="admin-form-card-title">Add New Student</h1>
            <a href="{{ route('admin.students.index') }}" class="admin-btn-primary">
                View Student List
            </a>
        </div>

        {{-- Account Information --}}
        <section class="admin-form-section">
            <h2 class="admin-form-section-title">Account Information</h2>
            <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                <div>
                    <label for="name" class="admin-form-label">
                        Full Student<span class="required">*</span>
                    </label>
                    <input type="text" id="name" name="name" value="{{ old('name') }}" required x-model="name"
                        class="admin-form-input @error('name') is-error @enderror"
                        autocomplete="off" placeholder="Enter your full name">
                    @error('name')<p class="admin-form-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="email" class="admin-form-label">
                        Email Address<span class="required">*</span>
                    </label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" required x-model="email"
                        class="admin-form-input @error('email') is-error @enderror"
                        autocomplete="off" placeholder="Enter your email address">
                    @error('email')<p class="admin-form-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="password" class="admin-form-label">
                        Password<span class="required">*</span>
                    </label>
                    <input type="password" id="password" name="password" required
                        class="admin-form-input @error('password') is-error @enderror"
                        autocomplete="new-password" placeholder="Enter your password">
                    @error('password')<p class="admin-form-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="password_confirmation" class="admin-form-label">
                        Confirm Password<span class="required">*</span>
                    </label>
                    <input type="password" id="password_confirmation" name="password_confirmation" required
                        class="admin-form-input" autocomplete="new-password" placeholder="Re-enter your password">
                </div>
            </div>
        </section>

        {{-- Personal Details --}}
        <section class="admin-form-section">
            <h2 class="admin-form-section-title">Personal Details</h2>
            <div class="space-y-5">
                <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                    <div>
                        <label for="phone_number" class="admin-form-label">
                            Phone Number<span class="required">*</span>
                        </label>
                        <input type="text" id="phone_number" name="phone_number" value="{{ old('phone_number') }}" required x-model="phone"
                            maxlength="10" minlength="10" pattern="[0-9]{10}" inputmode="numeric"
                            @input="sanitizeDigits($event, 'phone', 10)"
                            class="admin-form-input @error('phone_number') is-error @enderror"
                            autocomplete="off" placeholder="Enter your phone no.">
                        @error('phone_number')<p class="admin-form-error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="aadhar_number" class="admin-form-label">
                            Aadhar Number<span class="required">*</span>
                        </label>
                        <input type="text" id="aadhar_number" name="aadhar_number" value="{{ old('aadhar_number') }}"
                            maxlength="12" pattern="[0-9]{12}" inputmode="numeric"
                            @input="sanitizeDigits($event, 'aadhar', 12)"
                            class="admin-form-input @error('aadhar_number') is-error @enderror"
                            autocomplete="off" placeholder="Enter your aadhar no.">
                        @error('aadhar_number')<p class="admin-form-error">{{ $message }}</p>@enderror
                    </div>
                </div>
                <div>
                    <label for="address" class="admin-form-label">Address</label>
                    <input type="text" id="address" name="address" value="{{ old('address') }}" required x-model="address"
                        class="admin-form-input @error('address') is-error @enderror"
                        autocomplete="off" placeholder="Enter your address">
                    @error('address')<p class="admin-form-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="photo" class="admin-form-label">Student Photo</label>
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
                            <img :src="photoPreview" alt="Preview" class="h-28 w-28 rounded-xl object-cover shadow-sm ring-2 ring-white">
                        </template>
                        <input type="file" id="photo" name="photo" accept="image/*" class="sr-only"
                            @change="previewPhoto($event)">
                    </label>
                    @error('photo')<p class="admin-form-error">{{ $message }}</p>@enderror
                </div>
            </div>
        </section>

        {{-- Admission Details --}}
        <section class="admin-form-section">
            <h2 class="admin-form-section-title">Admission Details</h2>
            <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                <div>
                    <label for="admission_number" class="admin-form-label">Admission Number</label>
                    <input type="text" id="admission_number" name="admission_number"
                        value="{{ old('admission_number', $nextAdmissionNumber ?? '') }}" x-model="admissionNumber"
                        class="admin-form-input font-mono @error('admission_number') is-error @enderror"
                        autocomplete="off" placeholder="001-ADM015">
                    @error('admission_number')<p class="admin-form-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="grade" class="admin-form-label">
                        <span>Grade / Class</span>
                        <button type="button" @click="classModalOpen = true"
                            class="ml-2 text-xs font-semibold text-[#3386b7] hover:underline">
                            + Add Class
                        </button>
                    </label>
                    <select id="grade" name="grade" x-model="grade" class="admin-form-input">
                        <option value="">Select Class</option>
                        @foreach($grades as $gradeOption)
                            <option value="{{ $gradeOption }}" @selected(old('grade') == $gradeOption)>{{ $gradeOption }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </section>

        <div class="admin-form-footer">
            <button type="button" @click="resetForm()" class="admin-btn-outline">
                Reset
            </button>
            <button type="submit" class="admin-btn-primary">
                Add Student
            </button>
        </div>
    </form>

    {{-- Add Class Modal --}}
    <div x-show="classModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/50 p-4 backdrop-blur-sm"
         @keydown.escape.window="classModalOpen = false">
        <div class="w-full max-w-md rounded-2xl border border-[#EDEDED] bg-white p-6 shadow-2xl" @click.outside="classModalOpen = false">
            <h2 class="text-lg font-bold text-gray-900">Add New Class</h2>
            <p class="mt-1 text-sm text-gray-500">Create a class and assign it to this student.</p>
            <label for="newClassName" class="admin-form-label mt-5">Class Name</label>
            <input type="text" id="newClassName" x-model="newClassName" @keydown.enter.prevent="saveClass()"
                placeholder="Example: 10th, Class 12 Science"
                class="admin-form-input">
            <p x-show="classError" x-text="classError" class="admin-form-error"></p>
            <div class="mt-6 flex flex-col gap-3 sm:flex-row sm:justify-end">
                <button type="button" @click="classModalOpen = false; newClassName = ''; classError = ''"
                    class="admin-btn-outline">
                    Cancel
                </button>
                <button type="button" @click="saveClass()" class="admin-btn-primary">
                    Save Class
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('script')
<script>
    function admissionForm() {
        return {
            name: @json(old('name', '')),
            email: @json(old('email', '')),
            phone: @json(old('phone_number', '')),
            address: @json(old('address', '')),
            grade: @json(old('grade', '')),
            admissionNumber: @json(old('admission_number', $nextAdmissionNumber ?? '')),
            aadhar: @json(old('aadhar_number', '')),
            photoPreview: null,
            classModalOpen: false,
            newClassName: '',
            classError: '',

            sanitizeDigits(event, field, maxLength) {
                const value = event.target.value.replace(/\D/g, '').slice(0, maxLength);
                event.target.value = value;
                this[field] = value;
            },

            previewPhoto(event) {
                const file = event.target.files?.[0];
                if (!file) {
                    this.photoPreview = null;
                    return;
                }
                const reader = new FileReader();
                reader.onload = (e) => { this.photoPreview = e.target.result; };
                reader.readAsDataURL(file);
            },

            resetPreview() {
                this.photoPreview = null;
                this.name = '';
                this.email = '';
                this.phone = '';
                this.address = '';
                this.grade = '';
                this.aadhar = '';
                this.admissionNumber = @json($nextAdmissionNumber ?? '');
            },

            resetForm() {
                this.$refs.admissionForm.reset();
                this.resetPreview();
            },

            saveClass() {
                const newClass = this.newClassName.trim();
                this.classError = '';

                if (!newClass) {
                    this.classError = 'Class name is required.';
                    return;
                }

                const select = document.getElementById('grade');
                const exists = [...select.options].some(opt => opt.value.toLowerCase() === newClass.toLowerCase());

                if (exists) {
                    this.classError = 'This class already exists.';
                    return;
                }

                const option = document.createElement('option');
                option.value = newClass;
                option.text = newClass;
                select.appendChild(option);
                this.grade = newClass;
                this.newClassName = '';
                this.classModalOpen = false;
            }
        };
    }
</script>
@endpush
