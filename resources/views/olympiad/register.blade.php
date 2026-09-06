@extends('olympiad.layout')

@section('title', $exam->title . ' | Registration')

@php
    $fd = fn ($key, $default = '') => old($key, $registration?->formValue($key, $default) ?? $default);
    $states = ['Andhra Pradesh','Arunachal Pradesh','Assam','Bihar','Chhattisgarh','Goa','Gujarat','Haryana','Himachal Pradesh','Jharkhand','Karnataka','Kerala','Madhya Pradesh','Maharashtra','Manipur','Meghalaya','Mizoram','Nagaland','Odisha','Punjab','Rajasthan','Sikkim','Tamil Nadu','Telangana','Tripura','Uttar Pradesh','Uttarakhand','West Bengal','Delhi','Jammu and Kashmir','Ladakh','Puducherry','Chandigarh'];
@endphp

@section('content')
<div class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-2xl">
  <div class="relative bg-gradient-to-r from-slate-900 via-blue-900 to-indigo-900 px-6 py-10 text-white sm:px-8">
    <div class="absolute inset-0 opacity-20" style="background-image: radial-gradient(circle at 20% 20%, #fff 1px, transparent 1px); background-size: 24px 24px;"></div>
    <div class="relative">
      <p class="text-xs font-semibold uppercase tracking-[0.25em] text-blue-200">Olympiad Registration Portal</p>
      <h1 class="mt-3 text-3xl font-bold tracking-tight">{{ $exam->title }}</h1>
      <div class="mt-3 flex flex-wrap gap-3 text-sm text-blue-100">
        <span class="inline-flex items-center gap-1 rounded-full bg-white/10 px-3 py-1"><i class="bi bi-book"></i> {{ $exam->subject }}</span>
        <span class="inline-flex items-center gap-1 rounded-full bg-white/10 px-3 py-1"><i class="bi bi-mortarboard"></i> Class {{ $exam->class }}</span>
        @if($exam->school)
          <span class="inline-flex items-center gap-1 rounded-full bg-white/10 px-3 py-1"><i class="bi bi-building"></i> {{ $exam->school->name }}</span>
        @endif
      </div>
      @if($exam->registration_fee > 0)
        <p class="mt-4 inline-flex items-center gap-2 rounded-full bg-emerald-500/20 px-4 py-1.5 text-sm font-semibold text-emerald-100 ring-1 ring-emerald-400/30">
          <i class="bi bi-currency-rupee"></i> Registration Fee: ₹{{ number_format($exam->registration_fee, 2) }}
        </p>
      @else
        <p class="mt-4 inline-flex rounded-full bg-emerald-500/20 px-4 py-1.5 text-sm font-semibold text-emerald-100">Free Registration</p>
      @endif
    </div>
  </div>

  <div class="border-b border-slate-200 bg-slate-50 px-6 py-4 sm:px-8">
    <div class="flex items-center justify-between gap-4 text-sm">
      <div class="flex items-center gap-2">
        <span class="flex h-8 w-8 items-center justify-center rounded-full bg-blue-600 text-xs font-bold text-white">1</span>
        <span class="font-semibold text-slate-900">Student Details</span>
      </div>
      <div class="hidden h-px flex-1 bg-slate-300 sm:block"></div>
      <div class="flex items-center gap-2 text-slate-400">
        <span class="flex h-8 w-8 items-center justify-center rounded-full bg-slate-200 text-xs font-bold">2</span>
        <span>Preview</span>
      </div>
      <div class="hidden h-px flex-1 bg-slate-300 sm:block"></div>
      <div class="flex items-center gap-2 text-slate-400">
        <span class="flex h-8 w-8 items-center justify-center rounded-full bg-slate-200 text-xs font-bold">3</span>
        <span>Payment</span>
      </div>
    </div>
  </div>

  <div class="p-6 sm:p-8">
    <div id="duplicateAlert" class="mb-5 hidden rounded-2xl border p-4 text-sm"></div>

    @if(session('info'))
      <div class="mb-5 rounded-2xl border border-blue-200 bg-blue-50 p-4 text-sm text-blue-800">{{ session('info') }}</div>
    @endif

    @if(!$exam->registration_enabled)
      <div class="mb-5 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
        <p class="font-semibold"><i class="bi bi-lock"></i> Registration is currently disabled for this olympiad.</p>
        <p class="mt-1">Please check back later or contact the organizer.</p>
      </div>
    @elseif(!$windowOpen)
      <div class="mb-5 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
        @if($exam->registration_opens_at && now()->lt($exam->registration_opens_at))
          <p class="font-semibold"><i class="bi bi-clock"></i> Registration opens on {{ $exam->registration_opens_at->format('d M Y, h:i A') }}.</p>
        @elseif($exam->registration_closes_at && now()->gt($exam->registration_closes_at))
          <p class="font-semibold"><i class="bi bi-x-circle"></i> Registration closed on {{ $exam->registration_closes_at->format('d M Y, h:i A') }}.</p>
        @else
          <p class="font-semibold"><i class="bi bi-lock"></i> Registration is not open at this time.</p>
        @endif
      </div>
    @endif

    @if($errors->any())
      <div class="mb-5 rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
        <p class="font-semibold">Please fix the following:</p>
        <ul class="mt-2 list-disc pl-5">
          @foreach($errors->all() as $error)
            <li>{{ $error }}</li>
          @endforeach
        </ul>
      </div>
    @endif

    <form method="POST" action="{{ route('olympiad.step1', $exam->registration_token) }}" id="registrationForm" class="space-y-8">
      @csrf

      <section class="section-card">
        <div class="mb-5 flex items-center gap-3">
          <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-100 text-blue-700"><i class="bi bi-person-badge text-lg"></i></span>
          <div>
            <h2 class="text-lg font-bold text-slate-900">Student Information</h2>
            <p class="text-sm text-slate-500">Enter details exactly as they should appear on the certificate.</p>
          </div>
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
          <div class="sm:col-span-2">
            <label class="field-label">Full Name <span class="text-red-500">*</span></label>
            <input type="text" name="name" value="{{ old('name', $registration?->name ?? '') }}" required class="field-input" placeholder="Student full name">
          </div>
          <div>
            <label class="field-label">Date of Birth <span class="text-red-500">*</span></label>
            <input type="date" name="date_of_birth" value="{{ $fd('date_of_birth') }}" required class="field-input" max="{{ date('Y-m-d', strtotime('-4 years')) }}">
          </div>
          <div>
            <label class="field-label">Gender <span class="text-red-500">*</span></label>
            <select name="gender" required class="field-input">
              <option value="">Select gender</option>
              @foreach(['male' => 'Male', 'female' => 'Female', 'other' => 'Other'] as $val => $label)
                <option value="{{ $val }}" @selected($fd('gender') === $val)>{{ $label }}</option>
              @endforeach
            </select>
          </div>
          <div>
            <label class="field-label">Class / Grade <span class="text-red-500">*</span></label>
            <input type="text" name="grade" value="{{ old('grade', $registration?->grade ?? $exam->class) }}" required class="field-input" placeholder="e.g. 8">
          </div>
          <div>
            <label class="field-label">Institution Name <span class="text-red-500">*</span></label>
            <input type="text" name="institution_name" value="{{ old('institution_name', old('school_name', $registration?->school_name ?? '')) }}" required class="field-input" placeholder="Current institution name">
          </div>
        </div>
      </section>

      <section class="section-card">
        <div class="mb-5 flex items-center gap-3">
          <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-violet-100 text-violet-700"><i class="bi bi-people text-lg"></i></span>
          <div>
            <h2 class="text-lg font-bold text-slate-900">Parent / Guardian Details</h2>
            <p class="text-sm text-slate-500">Used for communication and slot notifications.</p>
          </div>
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
          <div class="sm:col-span-2">
            <label class="field-label">Parent / Guardian Name <span class="text-red-500">*</span></label>
            <input type="text" name="parent_name" value="{{ $fd('parent_name') }}" required class="field-input" placeholder="Full name">
          </div>
          <div>
            <label class="field-label">Relation <span class="text-red-500">*</span></label>
            <select name="parent_relation" required class="field-input">
              <option value="">Select relation</option>
              @foreach(['father' => 'Father', 'mother' => 'Mother', 'guardian' => 'Guardian'] as $val => $label)
                <option value="{{ $val }}" @selected($fd('parent_relation') === $val)>{{ $label }}</option>
              @endforeach
            </select>
          </div>
          <div>
            <label class="field-label">Parent Mobile <span class="text-red-500">*</span></label>
            <input type="tel" name="parent_phone" id="parent_phone" value="{{ $fd('parent_phone') }}" required class="field-input" placeholder="10-digit mobile" pattern="[0-9]{10}" maxlength="10">
          </div>
          <div class="sm:col-span-2">
            <label class="field-label">Parent Email</label>
            <input type="email" name="parent_email" value="{{ $fd('parent_email') }}" class="field-input" placeholder="Optional — for slot & result updates">
          </div>
        </div>
      </section>

      <section class="section-card">
        <div class="mb-5 flex items-center gap-3">
          <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-100 text-emerald-700"><i class="bi bi-geo-alt text-lg"></i></span>
          <div>
            <h2 class="text-lg font-bold text-slate-900">Contact & Address</h2>
            <p class="text-sm text-slate-500">Student mobile is used for login OTP.</p>
          </div>
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
          <div>
            <label class="field-label">Student Mobile <span class="text-red-500">*</span></label>
            <input type="tel" name="phone" id="phone" value="{{ old('phone', $registration?->phone ?? '') }}" required class="field-input" placeholder="10-digit mobile" pattern="[0-9]{10}" maxlength="10">
          </div>
          <div>
            <label class="field-label">Student Email <span class="text-red-500">*</span></label>
            <input type="email" name="email" id="email" value="{{ old('email', $registration?->email ?? '') }}" required class="field-input" placeholder="student@example.com">
          </div>
          <div class="sm:col-span-2">
            <label class="field-label">Residential Address <span class="text-red-500">*</span></label>
            <textarea name="address" rows="2" required class="field-input" placeholder="House no., street, locality">{{ $fd('address') }}</textarea>
          </div>
          <div>
            <label class="field-label">City <span class="text-red-500">*</span></label>
            <input type="text" name="city" value="{{ old('city', $registration?->city ?? '') }}" required class="field-input">
          </div>
          <div>
            <label class="field-label">State <span class="text-red-500">*</span></label>
            <select name="state" required class="field-input">
              <option value="">Select state</option>
              @foreach($states as $state)
                <option value="{{ $state }}" @selected(old('state', $registration?->state ?? '') === $state)>{{ $state }}</option>
              @endforeach
            </select>
          </div>
          <div>
            <label class="field-label">PIN Code</label>
            <input type="text" name="pincode" value="{{ $fd('pincode') }}" class="field-input" maxlength="6" pattern="[0-9]{6}" placeholder="6 digits">
          </div>
        </div>
      </section>

      <div class="flex flex-col gap-3 border-t border-slate-200 pt-6 sm:flex-row sm:items-center sm:justify-between">
        <a href="{{ route('olympiad.status.check') }}" class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-slate-700 hover:bg-slate-50">
          <i class="bi bi-search"></i> Check Registration Status
        </a>
        <button type="submit" @disabled(!$canSubmit)
          class="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600 px-6 py-3 text-sm font-semibold text-white shadow-lg shadow-blue-600/25 transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50">
          Review & Continue <i class="bi bi-arrow-right"></i>
        </button>
      </div>
    </form>
  </div>
</div>
@endsection

@push('scripts')
<script>
const emailInput = document.getElementById('email');
const phoneInput = document.getElementById('phone');
const alertBox = document.getElementById('duplicateAlert');
let checkTimer;

function checkDuplicate() {
    const email = emailInput.value.trim();
    const phone = phoneInput.value.trim();
    if (!phone || phone.length < 10) return;

    fetch('{{ route('olympiad.check', $exam->registration_token) }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Accept': 'application/json',
        },
        body: JSON.stringify({ email, phone }),
    })
    .then(res => res.json())
    .then(data => {
        alertBox.classList.remove('hidden');
        if (data.status === 'paid') {
            alertBox.className = 'mb-5 rounded-2xl border border-green-200 bg-green-50 p-4 text-sm text-green-800';
            alertBox.innerHTML = `<strong><i class="bi bi-check-circle"></i> Already registered.</strong> ${data.message}`;
        } else if (data.status === 'resume') {
            alertBox.className = 'mb-5 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900';
            alertBox.innerHTML = `<strong><i class="bi bi-info-circle"></i> Registration found.</strong> ${data.message} <a href="${data.redirect}" class="font-semibold underline">Continue to preview/payment</a>`;
            if (data.registration) {
                Object.entries(data.registration).forEach(([key, value]) => {
                    const input = document.querySelector(`[name="${key}"]`);
                    if (input && value) input.value = value;
                });
            }
        } else {
            alertBox.classList.add('hidden');
        }
    })
    .catch(() => alertBox.classList.add('hidden'));
}

[emailInput, phoneInput].forEach(el => {
    el.addEventListener('blur', () => {
        clearTimeout(checkTimer);
        checkTimer = setTimeout(checkDuplicate, 300);
    });
});
</script>
@endpush
