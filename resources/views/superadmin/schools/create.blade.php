@extends('layouts.superadmin')

@section('title', 'Add Institution')

@section('content')
<div class="max-w-7xl mx-auto">
    <div class="mb-4">
        <h1 class="text-2xl font-bold text-gray-900">Add Institution</h1>
        <p class="mt-1 text-sm text-gray-500">Step 1 of 2 — create the institution profile, then assign an institution admin.</p>
    </div>

    @include('superadmin.schools.partials.schools-nav')

    <div class="mb-5 flex flex-wrap items-center gap-2 text-xs font-semibold">
        <span class="rounded-full bg-slate-900 px-3 py-1 text-white">1 · Institution profile</span>
        <span class="text-gray-300">→</span>
        <span class="rounded-full bg-gray-100 px-3 py-1 text-gray-500">2 · Institution admin</span>
    </div>

    @if ($errors->any())
        <div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            <ul class="list-disc pl-5 space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('superadmin.schools.store') }}" enctype="multipart/form-data" class="space-y-5">
        @csrf

        <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <h2 class="text-sm font-semibold text-gray-900">Institution identity</h2>
            <div class="mt-4 grid gap-4 md:grid-cols-12">
                <div class="md:col-span-6">
                    <label class="mb-1 block text-xs font-medium text-gray-500">Institution name *</label>
                    <input type="text" name="name" value="{{ old('name') }}" required placeholder="Enter institution name"
                           class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20 @error('name') border-red-500 @enderror">
                    @error('name')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>
                <div class="md:col-span-3">
                    <label class="mb-1 block text-xs font-medium text-gray-500">Institution code *</label>
                    <input type="text" name="code" value="{{ old('code') }}" required placeholder="Ex: SCH-001"
                           class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20 @error('code') border-red-500 @enderror">
                    @error('code')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>
                <div class="md:col-span-3">
                    <label class="mb-1 block text-xs font-medium text-gray-500">Account status</label>
                    <select name="is_active" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                        <option value="1" {{ old('is_active', '1') == '1' ? 'selected' : '' }}>Active</option>
                        <option value="0" {{ old('is_active') == '0' ? 'selected' : '' }}>Inactive</option>
                    </select>
                </div>
                <div class="md:col-span-12">
                    <label class="flex items-start gap-3 rounded-xl border border-gray-200 bg-slate-50 px-4 py-3 cursor-pointer hover:bg-slate-100/80">
                        <input type="checkbox" name="allow_mobile_exam" value="1"
                            class="mt-1 h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                            {{ old('allow_mobile_exam') ? 'checked' : '' }}>
                        <span>
                            <span class="block text-sm font-semibold text-gray-800">Allow mobile / tablet exams</span>
                            <span class="mt-0.5 block text-xs text-gray-500">When enabled, institution admins can opt individual exams into phone/tablet access. Default remains desktop-only.</span>
                        </span>
                    </label>
                </div>
                <div class="md:col-span-3">
                    <label class="mb-1 block text-xs font-medium text-gray-500">Institution type</label>
                    <select name="type" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                        <option value="Government" {{ old('type') == 'Government' ? 'selected' : '' }}>Government</option>
                        <option value="Private" {{ old('type') == 'Private' ? 'selected' : '' }}>Private</option>
                        <option value="Semi-Government" {{ old('type') == 'Semi-Government' ? 'selected' : '' }}>Semi-Government</option>
                    </select>
                </div>
                <div class="md:col-span-3">
                    <label class="mb-1 block text-xs font-medium text-gray-500">Board / authority</label>
                    <select name="board" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                        <option value="CBSE" {{ old('board') == 'CBSE' ? 'selected' : '' }}>CBSE</option>
                        <option value="ICSE" {{ old('board') == 'ICSE' ? 'selected' : '' }}>ICSE</option>
                        <option value="State Board" {{ old('board') == 'State Board' ? 'selected' : '' }}>State Board</option>
                        <option value="University" {{ old('board') == 'University' ? 'selected' : '' }}>University</option>
                    </select>
                </div>
                <div class="md:col-span-3">
                    <label class="mb-1 block text-xs font-medium text-gray-500">Registration number</label>
                    <input type="text" name="registration_no" value="{{ old('registration_no') }}"
                           class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                </div>
                <div class="md:col-span-3">
                    <label class="mb-1 block text-xs font-medium text-gray-500">Year established</label>
                    <input type="number" name="established_year" value="{{ old('established_year') }}" min="1800" max="{{ date('Y') }}"
                           class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                </div>
                <div class="md:col-span-6">
                    <label class="mb-1 block text-xs font-medium text-gray-500">Email</label>
                    <input type="email" name="email" value="{{ old('email') }}" placeholder="institution@example.com"
                           class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                </div>
                <div class="md:col-span-6">
                    <label class="mb-1 block text-xs font-medium text-gray-500">Contact number</label>
                    <input type="text" name="contact_number" value="{{ old('contact_number') }}" placeholder="10-digit mobile"
                           class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                </div>
                <div class="md:col-span-12">
                    <label class="mb-1 block text-xs font-medium text-gray-500">Institution logo</label>
                    <input type="file" name="logo" accept="image/*"
                           class="w-full text-sm text-gray-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-slate-700">
                </div>
            </div>
        </section>

        <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <h2 class="text-sm font-semibold text-gray-900">Address & location</h2>
            <div class="mt-4 grid gap-4 md:grid-cols-12">
                <div class="md:col-span-6">
                    <label class="mb-1 block text-xs font-medium text-gray-500">Full address</label>
                    <textarea name="address" rows="2" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">{{ old('address') }}</textarea>
                </div>
                <div class="md:col-span-2">
                    <label class="mb-1 block text-xs font-medium text-gray-500">City</label>
                    <input name="city" value="{{ old('city') }}" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                </div>
                <div class="md:col-span-2">
                    <label class="mb-1 block text-xs font-medium text-gray-500">State</label>
                    <input name="state" value="{{ old('state') }}" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                </div>
                <div class="md:col-span-2">
                    <label class="mb-1 block text-xs font-medium text-gray-500">PIN code</label>
                    <input name="pincode" value="{{ old('pincode') }}" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                </div>
            </div>
        </section>

        <div class="flex flex-wrap justify-end gap-2">
            <button type="submit" name="action" value="draft"
                    class="rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50">
                Save as draft
            </button>
            <button type="submit" name="action" value="continue"
                    class="rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-800">
                Save & continue to admin
            </button>
        </div>
    </form>
</div>
@endsection
