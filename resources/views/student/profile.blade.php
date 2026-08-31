@extends('layouts.student')

@section('title', 'My Profile')

@section('content')
@php
    $student = $student ?? auth()->user();
    $profileExtras = $profileExtras ?? [];
    $registrations = $registrations ?? collect();
    $photoUrl = $photoUrl ?? public_storage_url($student->photo ?? null);
    $display = function ($value, $fallback = '—') {
        if ($value === null || $value === '') {
            return $fallback;
        }
        return $value;
    };
@endphp
<div class="mx-auto max-w-6xl" x-data="{
    passwordModalOpen: {{ ($errors->has('current_password') || $errors->has('password') || $errors->has('otp') || session('open_password_modal')) ? 'true' : 'false' }},
    otpStep: {{ session('password_otp_step') === 'verify' ? 'true' : 'false' }},
    editingDetails: {{ ($errors->has('phone_number') || $errors->has('address')) ? 'true' : 'false' }},
    photoPreview: @js($photoUrl),
    uploading: false,
    onPhotoChange(event) {
        const file = event.target.files?.[0];
        if (!file) {
            return;
        }
        const reader = new FileReader();
        reader.onload = (e) => { this.photoPreview = e.target.result; };
        reader.readAsDataURL(file);
        this.$nextTick(() => this.$refs.photoForm.submit());
    }
}">
    <div class="mb-8 overflow-hidden rounded-3xl bg-gradient-to-r from-slate-900 via-indigo-900 to-blue-700 px-5 py-6 text-white shadow-xl sm:px-6">
        <p class="text-xs font-semibold uppercase tracking-[0.24em] text-blue-100/80">Profile Center</p>
        <h1 class="mt-2 text-2xl font-bold sm:text-3xl">My Profile</h1>
        <p class="mt-2 max-w-2xl text-sm text-blue-100/85">Your complete account, academic, contact, and registration details in one place.</p>
    </div>

    @if(session('success'))
        <div class="mb-6 flex items-center rounded-2xl border border-green-100 bg-green-50 p-4 text-green-800">
            <span class="flex-1 text-sm">{{ session('success') }}</span>
        </div>
    @endif

    @error('photo')
        <div class="mb-6 flex items-center rounded-2xl border border-rose-100 bg-rose-50 p-4 text-rose-800">
            <span class="flex-1 text-sm">{{ $message }}</span>
        </div>
    @enderror

    <div class="grid grid-cols-1 gap-8 lg:grid-cols-3">
        <div class="lg:col-span-1">
            <div class="relative overflow-hidden rounded-3xl border border-gray-100 bg-white p-6 text-center shadow-sm">
                <div class="absolute left-0 top-0 h-24 w-full bg-gradient-to-r from-indigo-500 to-purple-600"></div>

                <div class="relative z-10 -mt-12 mb-4">
                    <form
                        x-ref="photoForm"
                        action="{{ route('student.profile.photo') }}"
                        method="POST"
                        enctype="multipart/form-data"
                        class="relative mx-auto inline-block"
                        @submit="uploading = true"
                    >
                        @csrf
                        <div class="relative mx-auto h-28 w-28">
                            <template x-if="photoPreview">
                                <img
                                    :src="photoPreview"
                                    alt="Profile Photo"
                                    class="h-28 w-28 rounded-full border-4 border-white bg-slate-100 object-contain shadow-md"
                                >
                            </template>
                            <template x-if="!photoPreview">
                                <div class="flex h-28 w-28 items-center justify-center rounded-full border-4 border-white bg-indigo-100 text-3xl font-bold uppercase text-indigo-600 shadow-md">
                                    {{ mb_strtoupper(mb_substr($student->name ?? 'S', 0, 1)) }}
                                </div>
                            </template>

                            <label
                                for="student-profile-photo"
                                class="absolute bottom-1 right-1 inline-flex h-9 w-9 cursor-pointer items-center justify-center rounded-full border-2 border-white bg-indigo-600 text-white shadow-md transition hover:bg-indigo-700"
                                title="Change profile photo"
                            >
                                <i class="bi bi-camera-fill text-sm"></i>
                                <span class="sr-only">Upload profile photo</span>
                            </label>
                            <input
                                id="student-profile-photo"
                                type="file"
                                name="photo"
                                accept="image/jpeg,image/png,image/webp,image/gif"
                                class="sr-only"
                                @change="onPhotoChange($event)"
                            >
                        </div>
                    </form>
                    <p class="mt-3 text-xs text-gray-500" x-show="!photoPreview && !uploading">
                        Click the camera to upload a photo (JPG/PNG, max 2MB).
                    </p>
                    <p class="mt-3 text-xs font-medium text-indigo-600" x-show="uploading" x-cloak>
                        <span class="inline-flex items-center gap-1">
                            <i class="bi bi-arrow-repeat animate-spin"></i> Uploading…
                        </span>
                    </p>
                </div>

                <h2 class="text-xl font-bold text-gray-900">{{ $student->name }}</h2>
                <p class="mb-4 flex items-center justify-center gap-1 text-sm text-gray-500">
                    {{ $student->email }}
                </p>

                <div class="mb-6 flex flex-wrap justify-center gap-2">
                    <span class="rounded-full border border-indigo-100 bg-indigo-50 px-3 py-1 text-xs font-medium text-indigo-700">Student</span>
                    <span class="rounded-full border px-3 py-1 text-xs font-medium {{ ($student->status ?? '') === 'active' ? 'border-green-100 bg-green-50 text-green-700' : 'border-red-100 bg-red-50 text-red-700' }}">
                        {{ ucfirst($student->status ?? 'unknown') }}
                    </span>
                    @if($student->grade)
                        <span class="rounded-full border border-slate-200 bg-slate-50 px-3 py-1 text-xs font-medium text-slate-700">Class {{ $student->grade }}</span>
                    @endif
                </div>

                <div class="space-y-3 border-t border-gray-100 pt-6 text-left">
                    <div>
                        <label class="text-xs font-semibold uppercase tracking-wider text-gray-400">Institution</label>
                        <p class="flex items-center gap-2 text-sm font-medium text-gray-700">
                            <i class="bi bi-building text-gray-400"></i>
                            {{ $display($student->school?->name) }}
                            @if($student->school?->code)
                                <span class="text-xs text-gray-400">({{ $student->school->code }})</span>
                            @endif
                        </p>
                    </div>
                    <div>
                        <label class="text-xs font-semibold uppercase tracking-wider text-gray-400">Board / Type</label>
                        <p class="text-sm font-medium text-gray-700">
                            {{ $display(collect([$student->school?->board, $student->school?->type])->filter()->implode(' · ')) }}
                        </p>
                    </div>
                    <div>
                        <label class="text-xs font-semibold uppercase tracking-wider text-gray-400">Student ID</label>
                        <p class="text-sm font-medium text-gray-700">#{{ $student->id }}</p>
                    </div>
                    <div>
                        <label class="text-xs font-semibold uppercase tracking-wider text-gray-400">Joined</label>
                        <p class="flex items-center gap-2 text-sm font-medium text-gray-700">
                            <i class="bi bi-calendar3 text-gray-400"></i>
                            {{ optional($student->created_at)->timezone(config('app.timezone', 'Asia/Kolkata'))->format('M d, Y') ?? '—' }}
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <div class="space-y-6 lg:col-span-2">
            <div class="rounded-3xl border border-gray-100 bg-white p-6 shadow-sm">
                <h3 class="mb-4 flex items-center gap-2 text-lg font-bold text-gray-800">
                    <i class="bi bi-mortarboard text-indigo-600"></i>
                    Academic Information
                </h3>
                <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-500">Admission Number</label>
                        <div class="font-semibold text-gray-900">{{ $display($student->admission_number) }}</div>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-500">Class / Grade</label>
                        <div class="font-semibold text-gray-900">{{ $display($student->grade) }}</div>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-500">Account Role</label>
                        <div class="font-semibold capitalize text-gray-900">{{ $display($student->role) }}</div>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-500">Account Status</label>
                        <div class="font-semibold capitalize text-gray-900">{{ $display($student->status) }}</div>
                    </div>
                </div>
            </div>

            <div class="rounded-3xl border border-gray-100 bg-white p-6 shadow-sm">
                <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <h3 class="flex items-center gap-2 text-lg font-bold text-gray-800">
                        <i class="bi bi-person-vcard text-indigo-600"></i>
                        Personal Details
                    </h3>
                    <button
                        type="button"
                        @click="editingDetails = !editingDetails"
                        class="inline-flex items-center justify-center rounded-xl border border-indigo-100 bg-indigo-50 px-3 py-2 text-xs font-semibold text-indigo-700 hover:bg-indigo-100"
                        x-text="editingDetails ? 'Cancel edit' : 'Edit phone / address'"
                    >Edit phone / address</button>
                </div>

                <div x-show="!editingDetails" class="grid grid-cols-1 gap-6 md:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-500">Phone Number</label>
                        <div class="text-gray-900">{{ $display($student->phone_number) }}</div>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-500">Aadhar Number</label>
                        <div class="text-gray-900">{{ $display($student->aadhar_number) }}</div>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-500">Date of Birth</label>
                        <div class="text-gray-900">
                            @php
                                $dob = $profileExtras['date_of_birth'] ?? null;
                                try {
                                    $dobLabel = $dob ? \Carbon\Carbon::parse($dob)->format('d M Y') : null;
                                } catch (\Throwable) {
                                    $dobLabel = $dob;
                                }
                            @endphp
                            {{ $display($dobLabel) }}
                        </div>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-500">Gender</label>
                        <div class="capitalize text-gray-900">{{ $display($profileExtras['gender'] ?? null) }}</div>
                    </div>
                    <div class="md:col-span-2">
                        <label class="mb-1 block text-sm font-medium text-gray-500">Address</label>
                        <div class="text-gray-900">{{ $display($student->address) }}</div>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-500">City</label>
                        <div class="text-gray-900">{{ $display($profileExtras['city'] ?? null) }}</div>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-500">State</label>
                        <div class="text-gray-900">{{ $display($profileExtras['state'] ?? null) }}</div>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-500">Pincode</label>
                        <div class="text-gray-900">{{ $display($profileExtras['pincode'] ?? null) }}</div>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-500">Email</label>
                        <div class="text-gray-900">{{ $display($student->email) }}</div>
                    </div>
                </div>

                <form
                    x-show="editingDetails"
                    x-cloak
                    action="{{ route('student.profile.details') }}"
                    method="POST"
                    class="space-y-4"
                >
                    @csrf
                    @method('PUT')
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                        <div>
                            <label for="phone_number" class="mb-1 block text-sm font-medium text-gray-700">Phone Number</label>
                            <input
                                type="text"
                                name="phone_number"
                                id="phone_number"
                                value="{{ old('phone_number', $student->phone_number) }}"
                                maxlength="10"
                                inputmode="numeric"
                                required
                                class="w-full rounded-xl border-2 border-gray-200 bg-gray-50 px-4 py-3 text-sm focus:border-indigo-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500"
                            >
                            @error('phone_number')
                                <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="md:col-span-2">
                            <label for="address" class="mb-1 block text-sm font-medium text-gray-700">Address</label>
                            <textarea
                                name="address"
                                id="address"
                                rows="3"
                                required
                                class="w-full rounded-xl border-2 border-gray-200 bg-gray-50 px-4 py-3 text-sm focus:border-indigo-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500"
                            >{{ old('address', $student->address) }}</textarea>
                            @error('address')
                                <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                    <div class="flex justify-end gap-3">
                        <button type="button" @click="editingDetails = false" class="rounded-xl border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50">Cancel</button>
                        <button type="submit" class="rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Save details</button>
                    </div>
                </form>
            </div>

            @if(collect($profileExtras)->only(['parent_name','parent_phone','parent_email','parent_relation'])->filter()->isNotEmpty())
            <div class="rounded-3xl border border-gray-100 bg-white p-6 shadow-sm">
                <h3 class="mb-4 flex items-center gap-2 text-lg font-bold text-gray-800">
                    <i class="bi bi-people text-indigo-600"></i>
                    Parent / Guardian
                </h3>
                <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-500">Name</label>
                        <div class="text-gray-900">{{ $display($profileExtras['parent_name'] ?? null) }}</div>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-500">Relation</label>
                        <div class="capitalize text-gray-900">{{ $display($profileExtras['parent_relation'] ?? null) }}</div>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-500">Phone</label>
                        <div class="text-gray-900">{{ $display($profileExtras['parent_phone'] ?? null) }}</div>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-500">Email</label>
                        <div class="text-gray-900">{{ $display($profileExtras['parent_email'] ?? null) }}</div>
                    </div>
                </div>
            </div>
            @endif

            @if($registrations->isNotEmpty())
            <div class="rounded-3xl border border-gray-100 bg-white p-6 shadow-sm">
                <h3 class="mb-4 flex items-center gap-2 text-lg font-bold text-gray-800">
                    <i class="bi bi-ticket-perforated text-indigo-600"></i>
                    Olympiad Registrations
                </h3>
                <div class="space-y-3">
                    @foreach($registrations as $reg)
                        <div class="rounded-2xl border border-gray-100 bg-gray-50/70 px-4 py-3">
                            <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                                <div>
                                    <p class="font-semibold text-gray-900">{{ $reg->exam?->title ?? 'Exam #'.$reg->exam_id }}</p>
                                    <p class="text-xs text-gray-500">
                                        Reg No: <span class="font-medium text-gray-700">{{ $reg->registration_no }}</span>
                                        @if($reg->exam?->subject)
                                            · {{ $reg->exam->subject }}
                                        @endif
                                    </p>
                                </div>
                                <span class="inline-flex w-fit rounded-full border border-emerald-100 bg-emerald-50 px-2.5 py-1 text-[11px] font-semibold uppercase tracking-wide text-emerald-700">
                                    {{ str_replace('_', ' ', $reg->payment_status) }}
                                </span>
                            </div>
                            @if($reg->school_name || $reg->city || $reg->state)
                                <p class="mt-2 text-xs text-gray-500">
                                    Registered institution: {{ collect([$reg->school_name, $reg->city, $reg->state])->filter()->implode(', ') }}
                                </p>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
            @endif

            <div class="rounded-3xl border border-gray-100 bg-white p-6 shadow-sm">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h3 class="flex items-center gap-2 text-lg font-bold text-gray-800">
                            <i class="bi bi-shield-lock text-indigo-600"></i>
                            Security
                        </h3>
                        <p class="mt-1 text-sm text-gray-500">Change your password with a one-time OTP verification.</p>
                    </div>
                    <button @click="passwordModalOpen = true" class="inline-flex items-center justify-center rounded-xl border border-indigo-100 bg-indigo-50 px-4 py-2.5 text-sm font-medium text-indigo-600 transition hover:bg-indigo-100">
                        Change Password
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div x-show="passwordModalOpen"
         style="display: none;"
         class="fixed inset-0 z-50 overflow-y-auto"
         aria-labelledby="modal-title"
         role="dialog"
         aria-modal="true">

        <div x-show="passwordModalOpen"
             x-transition:enter="ease-out duration-300"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="ease-in duration-200"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity"
             @click="passwordModalOpen = false"></div>

        <div class="flex min-h-full items-end justify-center p-4 text-center sm:items-center sm:p-0">
            <div x-show="passwordModalOpen"
                 x-transition:enter="ease-out duration-300"
                 x-transition:enter-start="opacity-0 translate-y-4 sm:scale-95"
                 x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                 x-transition:leave="ease-in duration-200"
                 x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                 x-transition:leave-end="opacity-0 translate-y-4 sm:scale-95"
                 class="relative transform overflow-hidden rounded-2xl bg-white text-left shadow-xl transition-all sm:my-8 sm:w-full sm:max-w-lg">

                <div class="border-b border-gray-100 p-6">
                    <h3 class="text-lg font-medium leading-6 text-gray-900" id="modal-title">Change Password</h3>
                    <p class="mt-1 text-sm text-gray-500" x-show="!otpStep">Enter your current and new password to request an OTP.</p>
                    <p class="mt-1 text-sm text-gray-500" x-show="otpStep">Enter the OTP received on your registered email to confirm the change.</p>
                </div>

                <form action="{{ route('student.password.otp.send') }}" method="POST" class="p-6" x-show="!otpStep">
                    @csrf
                    <div class="space-y-4">
                        <div>
                            <label for="current_password" class="block text-sm font-medium text-gray-700">Current Password</label>
                            <input type="password" name="current_password" id="current_password" required class="mt-1 block w-full rounded-xl border-2 border-gray-200 bg-gray-50 px-4 py-3 text-sm transition focus:border-indigo-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            @error('current_password')
                                <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="password" class="block text-sm font-medium text-gray-700">New Password</label>
                            <input type="password" name="password" id="password" required class="mt-1 block w-full rounded-xl border-2 border-gray-200 bg-gray-50 px-4 py-3 text-sm transition focus:border-indigo-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            @error('password')
                                <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="password_confirmation" class="block text-sm font-medium text-gray-700">Confirm Password</label>
                            <input type="password" name="password_confirmation" id="password_confirmation" required class="mt-1 block w-full rounded-xl border-2 border-gray-200 bg-gray-50 px-4 py-3 text-sm transition focus:border-indigo-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        </div>
                    </div>
                    <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                        <button type="button" @click="passwordModalOpen = false" class="rounded-xl border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 shadow-sm hover:bg-gray-50">Cancel</button>
                        <button type="submit" class="rounded-xl border border-transparent bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white shadow-sm hover:bg-indigo-700">Update Password</button>
                    </div>
                </form>

                <div class="space-y-4 p-6" x-show="otpStep">
                    <div class="flex flex-col gap-3 rounded-xl border border-gray-200 bg-gray-50 px-4 py-3 text-sm text-gray-600 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            OTP sent to <span class="font-semibold text-gray-800">{{ $student->email }}</span>
                        </div>
                        <form action="{{ route('student.password.otp.resend') }}" method="POST">
                            @csrf
                            <button type="submit" class="rounded-xl border border-indigo-200 bg-indigo-50 px-3 py-2 text-xs font-medium text-indigo-700 hover:bg-indigo-100">
                                Resend OTP
                            </button>
                        </form>
                    </div>

                    <form action="{{ route('student.password.update') }}" method="POST">
                        @csrf
                        @method('PUT')
                        <div>
                            <label for="otp" class="block text-sm font-medium text-gray-700">OTP</label>
                            <input type="text" name="otp" id="otp" inputmode="numeric" maxlength="6" required class="mt-1 block w-full rounded-xl border-2 border-gray-200 bg-gray-50 px-4 py-3 text-sm transition focus:border-indigo-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            @error('otp')
                                <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                            <button type="button" @click="passwordModalOpen = false" class="rounded-xl border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 shadow-sm hover:bg-gray-50">Cancel</button>
                            <button type="submit" class="rounded-xl border border-transparent bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white shadow-sm hover:bg-indigo-700">Confirm OTP</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
