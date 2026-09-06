@extends('layouts.admin')

@section('title', 'Exam Rules')

@section('content')
@php
    $effectiveMaxViolations = old('max_violations', $rules['max_violations'] ?? '') !== '' && old('max_violations', $rules['max_violations'] ?? '') !== null
        ? (int) old('max_violations', $rules['max_violations'])
        : (int) $platformDefault;
    $passingPercentage = old('passing_percentage', $rules['passing_percentage'] ?? 33);
    $defaultDuration = old('default_duration', $rules['default_duration'] ?? 60);
    $releaseMode = old('result_release_mode', $rules['result_release_mode'] ?? 'immediate');
@endphp

<div class="max-w-6xl mx-auto py-8 px-4 lg:px-0" x-data="examRulesForm()">
    <div class="mb-8 flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <div class="mb-3 inline-flex items-center gap-2 rounded-full border border-indigo-100 bg-indigo-50 px-3 py-1 text-xs font-semibold uppercase tracking-wide text-indigo-700">
                <i class="bi bi-sliders"></i>
                Institution Configuration
            </div>
            <h1 class="text-3xl font-black tracking-tight text-gray-900 sm:text-4xl">Exam Rules & Defaults</h1>
            <p class="mt-2 max-w-2xl text-sm text-gray-500 sm:text-base">
                Set the default behavior for exams in your institution — scoring, timing, security, and student instructions.
            </p>
        </div>

        <div class="grid grid-cols-3 gap-3 sm:gap-4">
            <div class="rounded-2xl border border-gray-100 bg-white px-4 py-3 shadow-sm">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-gray-400">Pass Mark</p>
                <p class="mt-1 text-xl font-bold text-indigo-600">{{ $passingPercentage }}%</p>
            </div>
            <div class="rounded-2xl border border-gray-100 bg-white px-4 py-3 shadow-sm">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-gray-400">Duration</p>
                <p class="mt-1 text-xl font-bold text-gray-900">{{ $defaultDuration }}<span class="ml-1 text-sm font-medium text-gray-400">min</span></p>
            </div>
            <div class="rounded-2xl border border-gray-100 bg-white px-4 py-3 shadow-sm">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-gray-400">Violations</p>
                <p class="mt-1 text-xl font-bold text-rose-600">{{ $effectiveMaxViolations }}</p>
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="mb-6 flex items-start gap-3 rounded-2xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
            <i class="bi bi-check-circle-fill mt-0.5 text-green-600"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    <form action="{{ route('admin.settings.exam_rules.update') }}" method="POST">
        @csrf
        @method('PUT')

        <div class="grid gap-8 lg:grid-cols-[1.15fr_0.85fr]">
            <div class="space-y-6">
                <section class="overflow-hidden rounded-3xl border border-gray-100 bg-white shadow-sm ring-1 ring-gray-50">
                    <div class="border-b border-gray-100 bg-gradient-to-r from-indigo-50/80 via-white to-white px-6 py-5">
                        <div class="flex items-center gap-3">
                            <div class="flex h-11 w-11 items-center justify-center rounded-2xl bg-indigo-600 text-white shadow-lg shadow-indigo-200">
                                <i class="bi bi-journal-check text-lg"></i>
                            </div>
                            <div>
                                <h2 class="text-lg font-bold text-gray-900">General Defaults</h2>
                                <p class="text-sm text-gray-500">Applied when creating new exams for your institution.</p>
                            </div>
                        </div>
                    </div>

                    <div class="space-y-6 p-6">
                        <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                            <div>
                                <label class="mb-2 block text-sm font-semibold text-gray-800">Default Passing Percentage</label>
                                <div class="relative">
                                    <input type="number" name="passing_percentage" x-model="passingPercentage" min="0" max="100" required
                                        class="w-full rounded-xl border-2 border-gray-200 bg-gray-50 px-4 py-3 pr-10 text-gray-900 shadow-sm transition focus:border-indigo-500 focus:bg-white focus:ring-2 focus:ring-indigo-500">
                                    <span class="pointer-events-none absolute inset-y-0 right-4 flex items-center text-sm font-medium text-gray-400">%</span>
                                </div>
                                <p class="mt-2 text-xs text-gray-500">Minimum score required for a student to pass.</p>
                            </div>

                            <div>
                                <label class="mb-2 block text-sm font-semibold text-gray-800">Default Duration</label>
                                <div class="relative">
                                    <input type="number" name="default_duration" x-model="defaultDuration" min="1" required
                                        class="w-full rounded-xl border-2 border-gray-200 bg-gray-50 px-4 py-3 pr-16 text-gray-900 shadow-sm transition focus:border-indigo-500 focus:bg-white focus:ring-2 focus:ring-indigo-500">
                                    <span class="pointer-events-none absolute inset-y-0 right-4 flex items-center text-sm font-medium text-gray-400">minutes</span>
                                </div>
                                <p class="mt-2 text-xs text-gray-500">Standard time limit pre-filled for new exams.</p>
                            </div>
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-semibold text-gray-800">Result Release Mode</label>
                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <label class="cursor-pointer rounded-2xl border-2 p-4 transition"
                                    :class="releaseMode === 'immediate' ? 'border-indigo-500 bg-indigo-50/70 ring-1 ring-indigo-100' : 'border-gray-200 bg-gray-50 hover:border-gray-300'">
                                    <input type="radio" name="result_release_mode" value="immediate" x-model="releaseMode" class="sr-only">
                                    <div class="flex items-start gap-3">
                                        <div class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-white text-indigo-600 shadow-sm">
                                            <i class="bi bi-lightning-charge-fill"></i>
                                        </div>
                                        <div>
                                            <p class="font-semibold text-gray-900">Immediate</p>
                                            <p class="mt-1 text-xs text-gray-500">Students see results right after submission.</p>
                                        </div>
                                    </div>
                                </label>

                                <label class="cursor-pointer rounded-2xl border-2 p-4 transition"
                                    :class="releaseMode === 'manual' ? 'border-indigo-500 bg-indigo-50/70 ring-1 ring-indigo-100' : 'border-gray-200 bg-gray-50 hover:border-gray-300'">
                                    <input type="radio" name="result_release_mode" value="manual" x-model="releaseMode" class="sr-only">
                                    <div class="flex items-start gap-3">
                                        <div class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-white text-amber-600 shadow-sm">
                                            <i class="bi bi-person-check-fill"></i>
                                        </div>
                                        <div>
                                            <p class="font-semibold text-gray-900">Manual Approval</p>
                                            <p class="mt-1 text-xs text-gray-500">Results are released only after teacher review.</p>
                                        </div>
                                    </div>
                                </label>
                            </div>
                        </div>
                    </div>
                </section>

                <section class="overflow-hidden rounded-3xl border border-gray-100 bg-white shadow-sm ring-1 ring-gray-50">
                    <div class="border-b border-gray-100 bg-gradient-to-r from-rose-50/80 via-white to-white px-6 py-5">
                        <div class="flex items-center gap-3">
                            <div class="flex h-11 w-11 items-center justify-center rounded-2xl bg-rose-600 text-white shadow-lg shadow-rose-200">
                                <i class="bi bi-shield-lock-fill text-lg"></i>
                            </div>
                            <div>
                                <h2 class="text-lg font-bold text-gray-900">Security & Proctoring</h2>
                                <p class="text-sm text-gray-500">Control exam integrity and violation handling.</p>
                            </div>
                        </div>
                    </div>

                    <div class="space-y-4 p-6">
                        <label class="flex cursor-pointer items-start gap-4 rounded-2xl border border-gray-100 px-4 py-4 transition hover:border-gray-200 hover:bg-gray-50/80">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
                                <i class="bi bi-shuffle"></i>
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center justify-between gap-4 pr-1">
                                    <span class="min-w-0 font-semibold text-gray-900">Shuffle Questions</span>
                                    <div class="relative box-border flex h-6 w-11 shrink-0 items-center overflow-hidden rounded-full p-0.5 transition-colors duration-200"
                                         :class="shuffleQuestions ? 'bg-indigo-600' : 'bg-gray-200'">
                                        <input type="checkbox" name="shuffle_questions" id="shuffle_questions" x-model="shuffleQuestions" class="sr-only">
                                        <span class="block h-5 w-5 shrink-0 rounded-full bg-white shadow-md transition-transform duration-200 ease-in-out will-change-transform"
                                              :style="{ transform: shuffleQuestions ? 'translateX(1.25rem)' : 'translateX(0)' }"></span>
                                    </div>
                                </div>
                                <p class="mt-1 text-sm text-gray-500">Randomize question order for each student.</p>
                            </div>
                        </label>

                        <label class="flex cursor-pointer items-start gap-4 rounded-2xl border border-gray-100 px-4 py-4 transition hover:border-gray-200 hover:bg-gray-50/80">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-600">
                                <i class="bi bi-clipboard-x"></i>
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center justify-between gap-4 pr-1">
                                    <span class="min-w-0 font-semibold text-gray-900">Disable Copy / Paste</span>
                                    <div class="relative box-border flex h-6 w-11 shrink-0 items-center overflow-hidden rounded-full p-0.5 transition-colors duration-200"
                                         :class="disableCopyPaste ? 'bg-indigo-600' : 'bg-gray-200'">
                                        <input type="checkbox" name="disable_copy_paste" id="disable_copy_paste" x-model="disableCopyPaste" class="sr-only">
                                        <span class="block h-5 w-5 shrink-0 rounded-full bg-white shadow-md transition-transform duration-200 ease-in-out will-change-transform"
                                              :style="{ transform: disableCopyPaste ? 'translateX(1.25rem)' : 'translateX(0)' }"></span>
                                    </div>
                                </div>
                                <p class="mt-1 text-sm text-gray-500">Block copying and pasting during the exam.</p>
                            </div>
                        </label>

                        <label class="flex cursor-pointer items-start gap-4 rounded-2xl border border-gray-100 px-4 py-4 transition hover:border-gray-200 hover:bg-gray-50/80">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-sky-600">
                                <i class="bi bi-fullscreen"></i>
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center justify-between gap-4 pr-1">
                                    <span class="min-w-0 font-semibold text-gray-900">Enforce Full Screen</span>
                                    <div class="relative box-border flex h-6 w-11 shrink-0 items-center overflow-hidden rounded-full p-0.5 transition-colors duration-200"
                                         :class="fullScreenMode ? 'bg-indigo-600' : 'bg-gray-200'">
                                        <input type="checkbox" name="full_screen_mode" id="full_screen_mode" x-model="fullScreenMode" class="sr-only">
                                        <span class="block h-5 w-5 shrink-0 rounded-full bg-white shadow-md transition-transform duration-200 ease-in-out will-change-transform"
                                              :style="{ transform: fullScreenMode ? 'translateX(1.25rem)' : 'translateX(0)' }"></span>
                                    </div>
                                </div>
                                <p class="mt-1 text-sm text-gray-500">Leaving full screen can trigger a violation warning.</p>
                            </div>
                        </label>

                        <div class="rounded-2xl border border-rose-100 bg-gradient-to-br from-rose-50/80 to-white p-5">
                            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                                <div class="flex items-start gap-3">
                                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-rose-100 text-rose-600">
                                        <i class="bi bi-exclamation-triangle-fill"></i>
                                    </div>
                                    <div>
                                        <label for="max_violations" class="block text-sm font-semibold text-gray-900">Max Violations Before Auto-Submit</label>
                                        <p class="mt-1 max-w-md text-xs leading-relaxed text-gray-500">
                                            Tab switches, fullscreen exits, and screen-share stops count as violations. Leave empty to use the platform default.
                                        </p>
                                    </div>
                                </div>
                                <div class="sm:w-36">
                                    <input type="number" id="max_violations" name="max_violations" min="0" max="20"
                                        x-model="maxViolations"
                                        placeholder="{{ $platformDefault }}"
                                        class="w-full rounded-xl border-2 border-rose-200 bg-white px-4 py-3 text-center text-lg font-bold text-rose-700 shadow-sm focus:border-rose-500 focus:ring-2 focus:ring-rose-500">
                                    @error('max_violations')
                                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>
                            <div class="mt-4 flex items-center gap-2 rounded-xl bg-white/80 px-3 py-2 text-xs text-gray-600">
                                <i class="bi bi-info-circle text-rose-500"></i>
                                Platform default: <strong class="text-gray-900">{{ $platformDefault }}</strong>
                                <span class="text-gray-300">|</span>
                                Effective limit: <strong class="text-rose-700" x-text="effectiveMaxViolations"></strong>
                            </div>
                        </div>
                    </div>
                </section>

                <section class="overflow-hidden rounded-3xl border border-gray-100 bg-white shadow-sm ring-1 ring-gray-50">
                    <div class="border-b border-gray-100 px-6 py-5">
                        <div class="flex items-center gap-3">
                            <div class="flex h-11 w-11 items-center justify-center rounded-2xl bg-slate-800 text-white shadow-lg">
                                <i class="bi bi-card-text text-lg"></i>
                            </div>
                            <div>
                                <h2 class="text-lg font-bold text-gray-900">Default Instructions</h2>
                                <p class="text-sm text-gray-500">Pre-filled guidance shown to students before exams start.</p>
                            </div>
                        </div>
                    </div>

                    <div class="p-6">
                        <textarea name="default_instructions" rows="6"
                            class="w-full rounded-2xl border-2 border-gray-200 bg-gray-50 px-4 py-3 text-sm leading-relaxed text-gray-800 shadow-sm transition focus:border-indigo-500 focus:bg-white focus:ring-2 focus:ring-indigo-500"
                            placeholder="Enter default instructions that will appear on all new exams...">{{ old('default_instructions', $rules['default_instructions'] ?? "Read all questions carefully.\nDo not switch tabs.\nEnsure stable internet connection.") }}</textarea>
                        <p class="mt-2 text-xs text-gray-500">Tip: Use short, clear bullet-style lines for better readability.</p>
                    </div>
                </section>
            </div>

            <div class="space-y-6">
                <div class="sticky top-6 space-y-6">
                    <div class="overflow-hidden rounded-3xl border border-slate-200 bg-slate-900 p-6 text-white shadow-xl">
                        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-slate-400">Live Preview</p>
                        <div class="mt-5 space-y-4">
                            <div class="rounded-2xl border border-white/10 bg-white/5 p-4">
                                <p class="text-xs text-slate-400">Passing score</p>
                                <p class="mt-1 text-2xl font-bold" x-text="passingPercentage + '%'"></p>
                            </div>
                            <div class="rounded-2xl border border-white/10 bg-white/5 p-4">
                                <p class="text-xs text-slate-400">Exam duration</p>
                                <p class="mt-1 text-2xl font-bold"><span x-text="defaultDuration"></span> <span class="text-sm font-medium text-slate-400">min</span></p>
                            </div>
                            <div class="rounded-2xl border border-white/10 bg-white/5 p-4">
                                <p class="text-xs text-slate-400">Results</p>
                                <p class="mt-1 text-lg font-semibold" x-text="releaseMode === 'immediate' ? 'Released immediately' : 'Teacher approval required'"></p>
                            </div>
                            <div class="rounded-2xl border border-white/10 bg-white/5 p-4">
                                <p class="text-xs text-slate-400">Security profile</p>
                                <div class="mt-3 flex min-w-0 flex-wrap gap-2">
                                    <span class="rounded-full px-2.5 py-1 text-[11px] font-semibold"
                                        :class="shuffleQuestions ? 'bg-indigo-500/20 text-indigo-200' : 'bg-white/10 text-slate-400'">Shuffle</span>
                                    <span class="rounded-full px-2.5 py-1 text-[11px] font-semibold"
                                        :class="disableCopyPaste ? 'bg-amber-500/20 text-amber-200' : 'bg-white/10 text-slate-400'">No Copy</span>
                                    <span class="rounded-full px-2.5 py-1 text-[11px] font-semibold"
                                        :class="fullScreenMode ? 'bg-sky-500/20 text-sky-200' : 'bg-white/10 text-slate-400'">Fullscreen</span>
                                </div>
                            </div>
                            <div class="rounded-2xl border border-rose-400/20 bg-rose-500/10 p-4">
                                <p class="text-xs text-rose-200">Violation limit</p>
                                <p class="mt-1 text-3xl font-black text-white" x-text="effectiveMaxViolations"></p>
                                <p class="mt-1 text-xs text-rose-100">Auto-submit after this count is exceeded</p>
                            </div>
                        </div>
                    </div>

                    <div class="rounded-3xl border border-gray-100 bg-white p-6 shadow-sm ring-1 ring-gray-50">
                        <h3 class="text-base font-bold text-gray-900">Save Configuration</h3>
                        <p class="mt-2 text-sm text-gray-500">These defaults apply to new exams in your institution. Existing exams are not changed automatically.</p>
                        <div class="mt-6 flex flex-col gap-3">
                            <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-5 py-3 text-sm font-bold text-white shadow-lg shadow-indigo-200 transition hover:bg-indigo-700">
                                <i class="bi bi-check2-circle"></i>
                                Save Exam Rules
                            </button>
                            <button type="reset" class="inline-flex items-center justify-center gap-2 rounded-xl border border-gray-200 bg-gray-50 px-5 py-3 text-sm font-semibold text-gray-700 transition hover:bg-gray-100">
                                <i class="bi bi-arrow-counterclockwise"></i>
                                Reset Form
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
    function examRulesForm() {
        return {
            passingPercentage: @json((int) $passingPercentage),
            defaultDuration: @json((int) $defaultDuration),
            releaseMode: @json($releaseMode),
            shuffleQuestions: @json(!empty($rules['shuffle_questions'])),
            disableCopyPaste: @json(!empty($rules['disable_copy_paste'])),
            fullScreenMode: @json(!empty($rules['full_screen_mode'])),
            maxViolations: @json(old('max_violations', $rules['max_violations'] ?? '')),
            platformDefault: @json((int) $platformDefault),

            get effectiveMaxViolations() {
                const value = String(this.maxViolations ?? '').trim();
                if (value === '') {
                    return this.platformDefault;
                }

                const parsed = parseInt(value, 10);
                return Number.isNaN(parsed) ? this.platformDefault : parsed;
            }
        };
    }
</script>
@endsection
