@extends('layouts.admin')

@section('title', 'New Admission')

@section('content')
<div class="max-w-6xl mx-auto py-8 px-4 lg:px-0" x-data="admissionForm()">
    <div class="mb-8 flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <div class="mb-3 inline-flex items-center gap-2 rounded-full border border-blue-100 bg-blue-50 px-3 py-1 text-xs font-semibold uppercase tracking-wide text-blue-700">
                <i class="bi bi-person-plus-fill"></i>
                Admissions
            </div>
            <h1 class="text-3xl font-black tracking-tight text-gray-900 sm:text-4xl">New Admission</h1>
            <p class="mt-2 max-w-2xl text-sm text-gray-500 sm:text-base">
                Register a new student with login credentials, personal details, and class assignment.
            </p>
        </div>
        <a href="{{ route('admin.students.index') }}"
            class="inline-flex items-center justify-center gap-2 rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 shadow-sm transition hover:bg-gray-50">
            <i class="bi bi-arrow-left"></i>
            Back to Students
        </a>
    </div>

    @if(session('success'))
        <div class="mb-6 flex items-start gap-3 rounded-2xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
            <i class="bi bi-check-circle-fill mt-0.5 text-green-600"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if(session('error'))
        <div class="mb-6 flex items-start gap-3 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            <i class="bi bi-exclamation-circle-fill mt-0.5 text-red-600"></i>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    <form x-ref="admissionForm" action="{{ route('admin.students.store') }}" method="POST" enctype="multipart/form-data">
        @csrf

        <div class="grid gap-8 lg:grid-cols-[1.15fr_0.85fr]">
            <div class="space-y-6">
                {{-- Account --}}
                <section class="overflow-hidden rounded-3xl border border-gray-100 bg-white shadow-sm ring-1 ring-gray-50">
                    <div class="border-b border-gray-100 bg-gradient-to-r from-blue-50/80 via-white to-white px-6 py-5">
                        <div class="flex items-center gap-3">
                            <div class="flex h-11 w-11 items-center justify-center rounded-2xl bg-blue-600 text-white shadow-lg shadow-blue-200">
                                <i class="bi bi-key-fill text-lg"></i>
                            </div>
                            <div>
                                <h2 class="text-lg font-bold text-gray-900">Account Information</h2>
                                <p class="text-sm text-gray-500">Login credentials for the student portal.</p>
                            </div>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 gap-6 p-6 md:grid-cols-2">
                        <div class="md:col-span-2 md:grid md:grid-cols-2 md:gap-6">
                            <div>
                                <label for="name" class="mb-2 flex items-center gap-2 text-sm font-semibold text-gray-800">
                                    Full Name
                                    <span class="rounded-full bg-indigo-50 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-indigo-600">Required</span>
                                </label>
                                <input type="text" id="name" name="name" value="{{ old('name') }}" required x-model="name"
                                    class="field-input @error('name') field-input-error @enderror" autocomplete="off" placeholder="Student full name">
                                @error('name')<p class="field-error">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="email" class="mb-2 flex items-center gap-2 text-sm font-semibold text-gray-800">
                                    Email Address
                                    <span class="rounded-full bg-indigo-50 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-indigo-600">Required</span>
                                </label>
                                <input type="email" id="email" name="email" value="{{ old('email') }}" required x-model="email"
                                    class="field-input @error('email') field-input-error @enderror" autocomplete="off" placeholder="student@example.com">
                                @error('email')<p class="field-error">{{ $message }}</p>@enderror
                            </div>
                        </div>
                        <div>
                            <label for="password" class="mb-2 flex items-center gap-2 text-sm font-semibold text-gray-800">
                                Password
                                <span class="rounded-full bg-indigo-50 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-indigo-600">Required</span>
                            </label>
                            <input type="password" id="password" name="password" required
                                class="field-input @error('password') field-input-error @enderror" autocomplete="new-password" placeholder="Create a secure password">
                            @error('password')<p class="field-error">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="password_confirmation" class="mb-2 flex items-center gap-2 text-sm font-semibold text-gray-800">
                                Confirm Password
                                <span class="rounded-full bg-indigo-50 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-indigo-600">Required</span>
                            </label>
                            <input type="password" id="password_confirmation" name="password_confirmation" required
                                class="field-input" autocomplete="new-password" placeholder="Re-enter password">
                        </div>
                    </div>
                </section>

                {{-- Personal --}}
                <section class="overflow-hidden rounded-3xl border border-gray-100 bg-white shadow-sm ring-1 ring-gray-50">
                    <div class="border-b border-gray-100 bg-gradient-to-r from-emerald-50/80 via-white to-white px-6 py-5">
                        <div class="flex items-center gap-3">
                            <div class="flex h-11 w-11 items-center justify-center rounded-2xl bg-emerald-600 text-white shadow-lg shadow-emerald-200">
                                <i class="bi bi-person-vcard-fill text-lg"></i>
                            </div>
                            <div>
                                <h2 class="text-lg font-bold text-gray-900">Personal Details</h2>
                                <p class="text-sm text-gray-500">Contact information and student photo.</p>
                            </div>
                        </div>
                    </div>
                    <div class="space-y-6 p-6">
                        <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                            <div>
                                <label for="phone_number" class="mb-2 flex items-center gap-2 text-sm font-semibold text-gray-800">
                                    Phone Number
                                    <span class="rounded-full bg-indigo-50 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-indigo-600">Required</span>
                                </label>
                                <input type="text" id="phone_number" name="phone_number" value="{{ old('phone_number') }}" required x-model="phone"
                                    maxlength="10" minlength="10" pattern="[0-9]{10}" inputmode="numeric"
                                    @input="sanitizeDigits($event, 'phone', 10)"
                                    class="field-input @error('phone_number') field-input-error @enderror" autocomplete="off" placeholder="10-digit mobile number">
                                @error('phone_number')<p class="field-error">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="aadhar_number" class="mb-2 flex items-center gap-2 text-sm font-semibold text-gray-800">
                                    Aadhar Number
                                    <span class="rounded-full bg-gray-100 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-gray-500">Optional</span>
                                </label>
                                <input type="text" id="aadhar_number" name="aadhar_number" value="{{ old('aadhar_number') }}"
                                    maxlength="12" pattern="[0-9]{12}" inputmode="numeric"
                                    @input="sanitizeDigits($event, 'aadhar', 12)"
                                    class="field-input @error('aadhar_number') field-input-error @enderror" autocomplete="off" placeholder="12-digit Aadhar number">
                                @error('aadhar_number')<p class="field-error">{{ $message }}</p>@enderror
                            </div>
                        </div>
                        <div>
                            <label for="address" class="mb-2 flex items-center gap-2 text-sm font-semibold text-gray-800">
                                Address
                                <span class="rounded-full bg-indigo-50 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-indigo-600">Required</span>
                            </label>
                            <textarea id="address" name="address" rows="3" required x-model="address"
                                class="field-input @error('address') field-input-error @enderror" placeholder="Full residential address">{{ old('address') }}</textarea>
                            @error('address')<p class="field-error">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="photo" class="mb-2 flex items-center gap-2 text-sm font-semibold text-gray-800">
                                Student Photo
                                <span class="rounded-full bg-gray-100 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-gray-500">Optional</span>
                            </label>
                            <label class="flex cursor-pointer flex-col items-center justify-center rounded-2xl border-2 border-dashed border-gray-200 bg-gray-50 px-6 py-8 transition hover:border-blue-300 hover:bg-blue-50/40">
                                <template x-if="!photoPreview">
                                    <div class="text-center">
                                        <i class="bi bi-camera text-3xl text-gray-400"></i>
                                        <p class="mt-2 text-sm font-medium text-gray-700">Click to upload photo</p>
                                        <p class="mt-1 text-xs text-gray-500">PNG, JPG up to 2MB</p>
                                    </div>
                                </template>
                                <template x-if="photoPreview">
                                    <img :src="photoPreview" alt="Preview" class="h-28 w-28 rounded-2xl object-cover shadow-md ring-2 ring-white">
                                </template>
                                <input type="file" id="photo" name="photo" accept="image/*" class="sr-only"
                                    @change="previewPhoto($event)">
                            </label>
                            @error('photo')<p class="field-error">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </section>

                {{-- Academic --}}
                <section class="overflow-hidden rounded-3xl border border-gray-100 bg-white shadow-sm ring-1 ring-gray-50">
                    <div class="border-b border-gray-100 bg-gradient-to-r from-violet-50/80 via-white to-white px-6 py-5">
                        <div class="flex items-center gap-3">
                            <div class="flex h-11 w-11 items-center justify-center rounded-2xl bg-violet-600 text-white shadow-lg shadow-violet-200">
                                <i class="bi bi-mortarboard-fill text-lg"></i>
                            </div>
                            <div>
                                <h2 class="text-lg font-bold text-gray-900">Academic Details</h2>
                                <p class="text-sm text-gray-500">Admission number and class assignment.</p>
                            </div>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 gap-6 p-6 md:grid-cols-2">
                        <div>
                            <label for="admission_number" class="mb-2 flex items-center gap-2 text-sm font-semibold text-gray-800">
                                Admission Number
                                <span class="rounded-full bg-gray-100 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-gray-500">Optional</span>
                            </label>
                            <input type="text" id="admission_number" name="admission_number"
                                value="{{ old('admission_number', $nextAdmissionNumber ?? '') }}" x-model="admissionNumber"
                                class="field-input font-mono @error('admission_number') field-input-error @enderror" autocomplete="off"
                                placeholder="Auto-generated if left blank">
                            <p class="mt-2 text-xs text-gray-500">Leave blank to auto-generate the next admission number.</p>
                            @error('admission_number')<p class="field-error">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="grade" class="mb-2 flex items-center justify-between gap-2 text-sm font-semibold text-gray-800">
                                <span class="flex items-center gap-2">
                                    Grade / Class
                                    <span class="rounded-full bg-gray-100 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-gray-500">Optional</span>
                                </span>
                                <button type="button" @click="classModalOpen = true"
                                    class="inline-flex items-center gap-1 rounded-lg bg-violet-50 px-2.5 py-1 text-xs font-semibold text-violet-700 transition hover:bg-violet-100">
                                    <i class="bi bi-plus-lg"></i> Add Class
                                </button>
                            </label>
                            <select id="grade" name="grade" x-model="grade" class="field-input">
                                <option value="">Select class</option>
                                @foreach($grades as $gradeOption)
                                    <option value="{{ $gradeOption }}" @selected(old('grade') == $gradeOption)>{{ $gradeOption }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </section>
            </div>

            {{-- Sidebar --}}
            <div class="space-y-6">
                <div class="sticky top-6 space-y-6">
                    <div class="overflow-hidden rounded-3xl border border-slate-200 bg-slate-900 p-6 text-white shadow-xl">
                        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-slate-400">Admission Preview</p>
                        <div class="mt-5 flex items-center gap-4">
                            <div class="flex h-16 w-16 shrink-0 items-center justify-center overflow-hidden rounded-2xl bg-white/10 text-2xl font-bold text-slate-300">
                                <template x-if="photoPreview">
                                    <img :src="photoPreview" alt="" class="h-full w-full object-cover">
                                </template>
                                <template x-if="!photoPreview">
                                    <span x-text="initials"></span>
                                </template>
                            </div>
                            <div class="min-w-0">
                                <p class="truncate text-lg font-bold" x-text="name || 'Student Name'"></p>
                                <p class="truncate text-sm text-slate-400" x-text="email || 'email@example.com'"></p>
                            </div>
                        </div>
                        <div class="mt-5 space-y-3 border-t border-white/10 pt-5 text-sm">
                            <div class="flex justify-between gap-3">
                                <span class="text-slate-400">Phone</span>
                                <span class="font-medium text-right" x-text="phone || '—'"></span>
                            </div>
                            <div class="flex justify-between gap-3">
                                <span class="text-slate-400">Class</span>
                                <span class="font-medium text-right" x-text="grade || 'Not assigned'"></span>
                            </div>
                            <div class="flex justify-between gap-3">
                                <span class="text-slate-400">Admission No.</span>
                                <span class="font-mono font-medium text-right" x-text="admissionNumber || 'Auto'"></span>
                            </div>
                        </div>
                    </div>

                    <div class="rounded-3xl border border-gray-100 bg-white p-6 shadow-sm ring-1 ring-gray-50">
                        <h3 class="text-base font-bold text-gray-900">Before you submit</h3>
                        <ul class="mt-4 space-y-3 text-sm text-gray-600">
                            <li class="flex items-start gap-2"><i class="bi bi-check-circle text-indigo-500 mt-0.5"></i> Required fields are marked with an indigo badge.</li>
                            <li class="flex items-start gap-2"><i class="bi bi-info-circle text-gray-400 mt-0.5"></i> Optional fields can be updated later from the student profile.</li>
                            <li class="flex items-start gap-2"><i class="bi bi-shield-lock text-emerald-500 mt-0.5"></i> Password is encrypted before storage.</li>
                        </ul>
                        <div class="mt-6 flex flex-col gap-3">
                            <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600 px-5 py-3 text-sm font-bold text-white shadow-lg shadow-blue-200 transition hover:bg-blue-700">
                                <i class="bi bi-person-plus-fill"></i>
                                Add Student
                            </button>
                            <button type="button" @click="resetForm()"
                                class="inline-flex items-center justify-center gap-2 rounded-xl border border-gray-200 bg-gray-50 px-5 py-3 text-sm font-semibold text-gray-700 transition hover:bg-gray-100">
                                <i class="bi bi-arrow-counterclockwise"></i>
                                Reset Form
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>

    {{-- Add Class Modal --}}
    <div x-show="classModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/50 p-4 backdrop-blur-sm"
         @keydown.escape.window="classModalOpen = false">
        <div class="w-full max-w-md rounded-3xl bg-white p-6 shadow-2xl" @click.outside="classModalOpen = false">
            <div class="mb-5 flex items-center gap-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-violet-100 text-violet-600">
                    <i class="bi bi-plus-lg"></i>
                </div>
                <div>
                    <h2 class="text-lg font-bold text-gray-900">Add New Class</h2>
                    <p class="text-sm text-gray-500">Create a class and assign it to this student.</p>
                </div>
            </div>
            <label for="newClassName" class="mb-2 block text-sm font-semibold text-gray-800">Class Name</label>
            <input type="text" id="newClassName" x-model="newClassName" @keydown.enter.prevent="saveClass()"
                placeholder="Example: 10th, Class 12 Science"
                class="field-input">
            <p x-show="classError" x-text="classError" class="mt-2 text-sm text-red-600"></p>
            <div class="mt-6 flex flex-col gap-3 sm:flex-row sm:justify-end">
                <button type="button" @click="classModalOpen = false; newClassName = ''; classError = ''"
                    class="rounded-xl border border-gray-200 bg-gray-50 px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-100">
                    Cancel
                </button>
                <button type="button" @click="saveClass()"
                    class="rounded-xl bg-violet-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-violet-700">
                    Save Class
                </button>
            </div>
        </div>
    </div>
</div>

<style>
    .field-input {
        width: 100%;
        border-radius: 0.75rem;
        border: 2px solid #e5e7eb;
        background: #f9fafb;
        padding: 0.75rem 1rem;
        font-size: 0.875rem;
        color: #111827;
        transition: border-color 0.15s, box-shadow 0.15s, background-color 0.15s;
    }
    .field-input:focus {
        outline: none;
        border-color: #3b82f6;
        background: #fff;
        box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.15);
    }
    .field-input-error {
        border-color: #f87171;
        background: #fef2f2;
    }
    .field-error {
        margin-top: 0.25rem;
        font-size: 0.75rem;
        color: #ef4444;
    }
</style>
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

            get initials() {
                const parts = (this.name || '').trim().split(/\s+/).filter(Boolean);
                if (!parts.length) return '?';
                if (parts.length === 1) return parts[0].charAt(0).toUpperCase();
                return (parts[0].charAt(0) + parts[parts.length - 1].charAt(0)).toUpperCase();
            },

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
