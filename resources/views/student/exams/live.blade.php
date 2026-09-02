<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $exam->title }} | Live Exam</title>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Devanagari:wght@400;500;600&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        [x-cloak] { display: none !important; }
        .font-hindi { font-family: 'Noto Sans Devanagari', 'Inter', sans-serif; }
        /* Custom scrollbar for question palette */
        .palette-scroll::-webkit-scrollbar { width: 6px; }
        .palette-scroll::-webkit-scrollbar-thumb { background-color: #cbd5e1; border-radius: 3px; }
        /*
         * Keep capture videos painted in the layout tree.
         * display:none and far off-screen (-9999px) can make Chrome stop
         * delivering getDisplayMedia frames → invigilator sees a black screen.
         */
        .exam-capture-video {
            position: fixed;
            left: 0;
            bottom: 0;
            width: 16px;
            height: 16px;
            opacity: 0.02;
            pointer-events: none;
            z-index: 0;
            overflow: hidden;
        }
        html, body { max-width: 100vw; overflow-x: hidden; }
        @supports (padding: env(safe-area-inset-bottom)) {
            .exam-bottom-nav {
                padding-bottom: max(0.75rem, env(safe-area-inset-bottom));
            }
        }
    </style>
</head>
<body class="bg-gray-50 h-[100dvh] flex flex-col overflow-hidden select-none" @if(!($preExamMode ?? false)) x-data="examApp()" x-init="init()" @endif>
    @if($preExamMode ?? false)
    <div class="min-h-screen bg-slate-100 flex items-center justify-center p-3 sm:p-4">
        <div class="w-full max-w-4xl bg-white rounded-2xl sm:rounded-3xl shadow-xl border border-slate-200 overflow-hidden">
            <div class="px-4 py-5 sm:px-8 sm:py-6 bg-slate-900 text-white">
                <p class="text-xs uppercase tracking-[0.2em] text-slate-300">Exam Instructions</p>
                <h1 class="mt-2 text-xl font-semibold leading-snug sm:text-2xl md:text-3xl">{{ $exam->title }}</h1>
                <p class="mt-2 text-sm text-slate-300">{{ $exam->subject }} | Class {{ $exam->class }}</p>
            </div>

            <div class="space-y-5 p-4 sm:space-y-6 sm:p-8">
                <div class="flex flex-wrap items-center gap-3">
                    <span class="inline-flex items-center rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700">
                        @if(($instructionSource ?? 'none') === 'exam')
                            Exam Specific Instructions
                        @elseif(($instructionSource ?? 'none') === 'school')
                            Institution Exam Default Instructions
                        @elseif(($instructionSource ?? 'none') === 'global')
                            Global Default Instructions
                        @else
                            General Instructions
                        @endif
                    </span>
                    <span class="text-sm text-slate-500">Please read carefully before starting the exam.</span>
                </div>

                @if(!empty($instructionItems))
                <div class="rounded-2xl border border-slate-200 bg-slate-50 p-6">
                    <ol class="space-y-3 text-sm leading-6 text-slate-700 list-decimal list-inside">
                        @foreach($instructionItems as $instruction)
                        <li>{{ $instruction }}</li>
                        @endforeach
                    </ol>
                </div>
                @else
                <div class="rounded-2xl border border-amber-200 bg-amber-50 p-6 text-sm text-amber-900">
                    No exam-specific or institution default instructions were found for this exam.
                </div>
                @endif

                @if(!empty($startError))
                <div class="rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">
                    {{ $startError }}
                </div>
                @endif

                @if($canStart ?? true)
                <div class="rounded-2xl border border-slate-200 p-5">
                    <h2 class="text-base font-semibold text-slate-900">What happens next</h2>
                    <p class="mt-2 text-sm text-slate-600">
                        After you continue, allow camera and microphone.
                        @if($allowMobileExam ?? false)
                            On phone, your exam screen is also shared with the proctor (tab share on Android, or automatic exam-view capture on iPhone).
                        @else
                            Use a desktop or laptop computer — mobile and tablet are not allowed for this exam.
                        @endif
                    </p>
                </div>
                @endif

                <div class="flex flex-col-reverse sm:flex-row sm:justify-between gap-3">
                    <a href="{{ route('student.exams.index') }}"
                        class="inline-flex items-center justify-center rounded-xl border border-slate-300 px-5 py-3 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                        Back to Upcoming Exams
                    </a>
                    @if($canStart ?? true)
                    <a href="{{ route('student.exams.live', ['id' => $exam->id, 'begin' => 1]) }}"
                        class="inline-flex items-center justify-center rounded-xl bg-blue-600 px-5 py-3 text-sm font-semibold text-white hover:bg-blue-700">
                        Continue to Start Exam
                    </a>
                    @elseif(!empty($attempt?->id) && $attempt->submitted_at)
                    <a href="{{ route('student.result', $attempt->id) }}"
                        class="inline-flex items-center justify-center rounded-xl bg-slate-900 px-5 py-3 text-sm font-semibold text-white hover:bg-slate-800">
                        View result
                    </a>
                    @endif
                </div>
            </div>
        </div>
    </div>
    @else
    
    <video x-ref="faceCapture" autoplay muted playsinline class="exam-capture-video" aria-hidden="true"></video>
    <video x-ref="screenCapture" autoplay muted playsinline class="exam-capture-video" aria-hidden="true"></video>

    <!-- Permissions Setup Screen -->
    <div x-show="!isSetupComplete" class="fixed inset-0 z-[60] bg-white flex flex-col items-center justify-center p-4 text-center" x-cloak>
        <div class="max-w-md w-full bg-white p-8 rounded-2xl shadow-xl border border-gray-100">
            <div class="w-16 h-16 bg-indigo-100 text-indigo-600 rounded-full flex items-center justify-center mx-auto mb-6 text-3xl">
                <i class="bi bi-shield-lock"></i>
            </div>
            <h2 class="text-2xl font-bold text-gray-900 mb-3">Exam Security Check</h2>

            <div x-show="isMobileDevice && !allowMobileExam" class="mb-6 rounded-lg border border-red-200 bg-red-50 p-4 text-left text-sm text-red-800" x-cloak>
                <p class="font-semibold"><i class="bi bi-laptop mr-1"></i> Desktop required</p>
                <p class="mt-1">This exam requires a desktop computer. Mobile and tablet access is not allowed for your institution or this exam.</p>
            </div>

            <p class="text-gray-600 mb-4" x-show="!isMobileDevice">
                To ensure exam integrity, we require access to your <strong>camera</strong>, <strong>microphone</strong>, and your <strong>entire screen</strong> (full monitor).
                When a violation occurs (tab switch, fullscreen exit, etc.), a snapshot of your screen and face at that moment is saved as proof.
            </p>
            <div x-show="!isMobileDevice" class="mb-6 rounded-lg border border-amber-200 bg-amber-50 p-4 text-left text-sm text-amber-950">
                <p class="font-semibold"><i class="bi bi-display mr-1"></i> Screen share picker</p>
                <p class="mt-1">Choose <strong>Entire Screen</strong> / <strong>Full screen</strong> only. <strong>Window</strong> and <strong>Chrome Tab / This tab</strong> are <strong>not allowed</strong> — the exam will not start if you pick those.</p>
            </div>
            <p class="text-gray-600 mb-8" x-show="isMobileDevice && allowMobileExam" x-cloak>
                On phone, we share your <strong>exam screen</strong> with the proctor. Allow <strong>camera</strong> and <strong>microphone</strong>, and stay in <strong>full screen</strong> for the whole exam.
                If your browser asks to share the screen/tab, choose <strong>This tab</strong> or <strong>Start now</strong>.
                On iPhone, the exam page view is captured automatically when the browser cannot share the full screen.
            </p>

            <div x-show="isMobileDevice && allowMobileExam" class="mb-6 rounded-lg border border-blue-200 bg-blue-50 p-4 text-left text-sm text-blue-900" x-cloak>
                <p class="font-semibold"><i class="bi bi-phone mr-1"></i> Mobile screen sharing</p>
                <p class="mt-1 text-blue-800">Android: allow tab/screen share when prompted. iPhone: the <strong>exam page view</strong> is streamed automatically (phones cannot share the whole device screen like a laptop). Keep this tab open and stay in <strong>full screen</strong> — leaving full screen is a violation. Invigilators see your <strong>camera</strong> and your <strong>exam page</strong> (not other phone apps).</p>
            </div>

            {{-- Sticky reminder if exam started without FS (common on iOS) --}}
            <div x-show="isSetupComplete && !isFullScreen && !isSubmitting"
                class="fixed inset-x-0 top-0 z-[70] bg-amber-500 px-3 py-2 text-center text-sm font-semibold text-white shadow"
                style="display: none;"
                x-cloak>
                Full screen is required.
                <button type="button" @click="triggerFullScreen()" class="ml-2 underline">Tap to enter full screen</button>
            </div>

            <div x-show="permissionError" class="mb-6 p-4 bg-red-50 text-red-700 rounded-lg text-sm border border-red-200">
                <i class="bi bi-exclamation-circle mr-1"></i> <span x-text="permissionError"></span>
            </div>

            <button @click="requestPermissions"
                    x-show="allowMobileExam || !isMobileDevice"
                    class="w-full py-3 px-4 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold rounded-xl transition-colors flex items-center justify-center gap-2">
                <i class="bi bi-camera-video"></i> <i class="bi bi-mic"></i>
                <i class="bi bi-display" x-show="!isMobileDevice"></i>
                <span x-text="isMobileDevice ? 'Grant Camera, Mic & Screen — Start Exam' : 'Grant Access & Start'"></span>
            </button>
            <a href="{{ route('student.exams.index') }}"
               x-show="isMobileDevice && !allowMobileExam"
               x-cloak
               class="mt-3 inline-flex w-full items-center justify-center rounded-xl border border-slate-300 px-5 py-3 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                Back to My Exams
            </a>
        </div>  
    </div>

    <!-- Violation Warning Overlay -->
    <div x-show="showViolationWarning" 
         class="fixed inset-0 z-[70] bg-gray-900/95 backdrop-blur-sm flex items-center justify-center p-4"
         x-transition.opacity
         x-cloak>
        <div class="bg-white rounded-2xl shadow-2xl p-8 max-w-md w-full text-center">
            <div class="w-16 h-16 bg-red-100 text-red-600 rounded-full flex items-center justify-center mx-auto mb-4 text-3xl">
                <i class="bi bi-exclamation-triangle"></i>
            </div>
            <h2 class="text-2xl font-bold text-gray-900 mb-2">Warning: Navigation Prohibited</h2>
            <p class="text-gray-600 mb-6" x-text="violationMessage"></p>
            <button x-show="violationCount <= maxViolations" @click="dismissViolationWarning" 
                    class="w-full py-3 px-4 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-xl transition-colors">
                <span x-text="!isFullScreen ? 'Enter Full Screen' : 'I Understand, Return to Exam'"></span>
            </button>
        </div>
    </div>

    <!-- Submit Confirmation Overlay -->
    <div x-show="showSubmitConfirmation"
         class="fixed inset-0 z-[75] bg-black/60 backdrop-blur-sm flex items-center justify-center p-4"
         x-transition.opacity
         x-cloak>
        <div class="bg-white rounded-2xl shadow-2xl p-6 max-w-md w-full text-center">
            <div class="w-14 h-14 bg-indigo-100 text-indigo-600 rounded-full flex items-center justify-center mx-auto mb-4 text-2xl">
                <i class="bi bi-check2-circle"></i>
            </div>
            <h2 class="text-xl font-bold text-gray-900 mb-2">Submit Exam?</h2>
            <p class="text-gray-600 mb-6 text-sm">Are you sure you want to submit your exam?</p>
            <div class="flex gap-3">
                <button @click="showSubmitConfirmation = false"
                        class="flex-1 py-2.5 rounded-xl border border-gray-200 text-gray-600 font-semibold hover:bg-gray-50 transition text-sm">
                    Cancel
                </button>
                <button @click="submitExam"
                        class="flex-1 py-2.5 rounded-xl bg-green-600 text-white font-semibold hover:bg-green-700 transition text-sm">
                    Yes, Submit
                </button>
            </div>
        </div>
    </div>

    <div x-show="isSetupComplete" class="flex h-full w-full flex-col" x-ref="examShareRoot" x-cloak>
    <!-- Top Bar -->
    <header class="shrink-0 border-b border-gray-200 bg-white px-4 py-3 z-20 sm:px-6">
        <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
        <div class="min-w-0 flex items-center gap-3">
            <button @click="paletteOpen = true" class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-gray-200 bg-white text-gray-700 shadow-sm lg:hidden">
                <i class="bi bi-grid"></i>
            </button>
            <div class="min-w-0">
                <div class="truncate font-bold text-base text-gray-800 sm:text-lg">{{ $exam->title }}</div>
                <div class="mt-1 flex flex-wrap items-center gap-2">
                    <span class="rounded-full bg-gray-100 px-2.5 py-1 text-[11px] font-medium text-gray-600">{{ $exam->subject }}</span>
                    <span class="rounded-full bg-blue-50 px-2.5 py-1 text-[11px] font-medium text-blue-700 lg:hidden">
                        Q <span x-text="currentIndex + 1"></span>/<span x-text="questions.length"></span>
                    </span>
                </div>
            </div>
        </div>

            <div class="flex items-center justify-between gap-4 sm:justify-end sm:gap-6">
            <!-- Timer -->
            <div class="flex items-center gap-2 text-lg font-mono font-bold sm:text-xl" 
                 :class="remainingSeconds < 300 ? 'text-red-600 animate-pulse' : 'text-blue-600'">
                <i class="bi bi-stopwatch"></i>
                <span x-show="currentSectionName" class="hidden text-xs font-sans font-semibold uppercase tracking-wide text-slate-500 sm:inline" x-text="currentSectionName"></span>
                <span x-text="formatTime(remainingSeconds)"></span>
            </div>
            
            <div class="hidden h-8 w-px bg-gray-300 sm:block"></div>

            <div class="flex items-center gap-2">
                <div class="w-8 h-8 rounded-full bg-blue-100 flex items-center justify-center text-blue-700 font-bold text-sm">
                    {{ substr(auth()->user()->name, 0, 1) }}
                </div>
                <span class="text-sm font-medium text-gray-700 hidden md:block">{{ auth()->user()->name }}</span>
            </div>
        </div>
        </div>
    </header>

    <!-- Main Content -->
    <div class="flex-1 flex overflow-hidden">
        <div x-show="paletteOpen" @click="paletteOpen = false" class="fixed inset-0 z-30 bg-slate-950/45 backdrop-blur-sm lg:hidden" x-cloak></div>
        
        <!-- Question Area -->
        <main class="flex-1 flex flex-col h-full relative">
            <div class="flex-1 overflow-y-auto overflow-x-hidden p-3 sm:p-6 md:p-8 lg:p-10" id="question-container">
                <div class="mx-auto min-h-0 max-w-3xl rounded-2xl border border-gray-200 bg-white p-4 shadow-sm sm:min-h-[400px] sm:rounded-3xl sm:p-8">

                    <div x-show="paperSections.length >= 2" class="mb-5 flex flex-wrap gap-2" x-cloak>
                        <template x-for="section in paperSections" :key="section.id">
                            <button type="button" @click="switchSection(section.id)"
                                class="rounded-lg px-3 py-1.5 text-xs font-semibold"
                                :class="section.locked
                                    ? 'cursor-not-allowed bg-gray-100 text-gray-400'
                                    : (currentSectionId === section.id ? 'bg-blue-600 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200')">
                                <span x-text="section.name"></span>
                                <span class="ml-1 opacity-80" x-text="section.locked ? 'Locked' : formatTime(section.id === currentSectionId ? remainingSeconds : section.remaining_seconds)"></span>
                            </button>
                        </template>
                    </div>
                    <p x-show="isCurrentSectionLocked" class="mb-4 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-800" x-cloak>
                        This section’s time is up. Answers here are locked.
                    </p>
                    
                    <!-- Question Header -->
                    <div class="mb-6 flex flex-col gap-3 border-b border-gray-100 pb-4 sm:flex-row sm:items-start sm:justify-between">
                        <span class="text-sm font-semibold text-gray-500 uppercase tracking-wide">
                            Question <span x-text="currentIndex + 1"></span> of <span x-text="questions.length"></span>
                        </span>
                        <span class="text-sm font-medium text-gray-600 bg-gray-50 px-2 py-1 rounded">
                            <span x-text="currentQuestion.marks"></span> Marks
                        </span>
                    </div>

                    <!-- Question Text -->
                    <div class="mb-8 text-base font-medium leading-relaxed text-gray-900 sm:text-lg">
                        <div x-show="currentQuestion.text && currentQuestion.language !== 'hi'" x-text="currentQuestion.text"></div>
                        <div x-show="currentQuestion.text_hi" class="font-hindi" :class="currentQuestion.text && currentQuestion.language === 'bilingual' ? 'mt-3 text-gray-800' : ''" x-text="currentQuestion.text_hi"></div>
                        <div x-show="!currentQuestion.text && !currentQuestion.text_hi && !currentQuestion.image_url">Question not available.</div>
                        <img x-show="currentQuestion.image_url" :src="currentQuestion.image_url" alt="Question"
                            class="mt-4 max-h-72 max-w-full rounded-xl border border-gray-200 object-contain bg-white" x-cloak>
                    </div>

                    <!-- Options -->
                    <div class="space-y-3">
                        <p class="text-xs text-gray-500" x-show="currentQuestion.type === 'msq'" x-cloak>
                            Select all correct options.
                        </p>
                        <template x-for="option in currentQuestion.options" :key="option.id">
                            <label class="flex cursor-pointer items-start rounded-xl border p-4 transition-all hover:bg-gray-50 sm:items-center"
                                   :class="isOptionSelected(currentQuestion, option.id) ? 'border-blue-500 bg-blue-50 ring-1 ring-blue-500' : 'border-gray-200'">
                                <input x-show="currentQuestion.type !== 'msq'" type="radio" :name="'q_' + currentQuestion.id" :value="option.id"
                                       x-model="answers[currentQuestion.id]" class="mt-1 h-4 w-4 border-gray-300 text-blue-600 focus:ring-blue-500 sm:mt-0"
                                       :disabled="isCurrentSectionLocked">
                                <input x-show="currentQuestion.type === 'msq'" type="checkbox" :value="option.id"
                                       @change="toggleMsqOption(currentQuestion.id, option.id, $event.target.checked)"
                                       :checked="isOptionSelected(currentQuestion, option.id)"
                                       class="mt-1 h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500 sm:mt-0"
                                       :disabled="isCurrentSectionLocked">
                                <span class="ml-3 min-w-0 flex-1 text-sm text-gray-700 sm:text-base">
                                    <span x-show="option.text && currentQuestion.language !== 'hi'" x-text="option.text"></span>
                                    <span x-show="option.text_hi" class="font-hindi" :class="option.text && currentQuestion.language === 'bilingual' ? 'block text-gray-700' : ''" x-text="option.text_hi"></span>
                                    <img x-show="option.image_url" :src="option.image_url" alt="Option"
                                        class="mt-2 max-h-40 max-w-full rounded-lg border border-gray-200 object-contain bg-white" x-cloak>
                                </span>
                            </label>
                        </template>
                    </div>

                </div>
            </div>

            <!-- Bottom Navigation -->
            <div class="exam-bottom-nav shrink-0 border-t border-gray-200 bg-white p-3 sm:p-4">
                {{-- Phone: compact 2-row controls --}}
                <div class="flex flex-col gap-2 sm:hidden">
                    <div class="grid grid-cols-2 gap-2">
                        <button @click="prevQuestion" :disabled="currentIndex === 0"
                                class="inline-flex items-center justify-center gap-1 rounded-xl border border-gray-300 px-3 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-50">
                            <i class="bi bi-arrow-left"></i> Prev
                        </button>
                        <button @click="nextQuestion" x-show="currentIndex < questions.length - 1"
                                class="inline-flex items-center justify-center gap-1 rounded-xl bg-blue-600 px-3 py-2.5 text-sm font-medium text-white hover:bg-blue-700">
                            Next <i class="bi bi-arrow-right"></i>
                        </button>
                        <form id="autoSubmitFormMobile" x-show="currentIndex === questions.length - 1" method="POST" action="{{ route('student.exams.submit', $exam->id) }}" x-cloak @submit.prevent="openSubmitConfirm" class="col-span-1">
                            @csrf
                            <input type="hidden" name="set_code" value="{{ $assignedSetCode ?? ($attempt->assigned_set_code ?? 'A') }}">
                            <input type="hidden" name="answers" :value="JSON.stringify(answers)">
                            <input type="hidden" name="session_token" :value="sessionToken">
                            <button type="submit"
                                    class="inline-flex w-full items-center justify-center gap-1 rounded-xl bg-green-600 px-3 py-2.5 text-sm font-medium text-white hover:bg-green-700">
                                Submit <i class="bi bi-check-lg"></i>
                            </button>
                        </form>
                    </div>
                    <div class="flex gap-2">
                        <button @click="clearSelection" class="flex-1 rounded-xl border border-red-100 px-2 py-2 text-xs font-medium text-red-600 hover:bg-red-50">
                            Clear
                        </button>
                        <button @click="markForReview" class="inline-flex flex-1 items-center justify-center gap-1 rounded-xl border border-yellow-100 px-2 py-2 text-xs font-medium text-yellow-700 hover:bg-yellow-50">
                            <i class="bi" :class="isMarkedForReview(currentQuestion.id) ? 'bi-flag-fill' : 'bi-flag'"></i>
                            <span x-text="isMarkedForReview(currentQuestion.id) ? 'Unmark' : 'Review'"></span>
                        </button>
                        <button @click="paletteOpen = true" class="inline-flex flex-1 items-center justify-center gap-1 rounded-xl border border-gray-200 px-2 py-2 text-xs font-medium text-gray-700 hover:bg-gray-50">
                            <i class="bi bi-grid"></i> Palette
                        </button>
                    </div>
                </div>

                {{-- Tablet / desktop --}}
                <div class="hidden sm:flex sm:flex-col sm:gap-3 xl:flex-row xl:items-center xl:justify-between xl:gap-4">
                    <button @click="prevQuestion" :disabled="currentIndex === 0"
                            class="inline-flex items-center justify-center gap-2 rounded-xl border border-gray-300 px-5 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-50 sm:text-base">
                        <i class="bi bi-arrow-left"></i> Previous
                    </button>

                    <div class="flex flex-wrap justify-center gap-2 xl:flex-1">
                        <button @click="clearSelection" class="rounded-xl px-4 py-2 text-sm font-medium text-red-600 hover:bg-red-50 hover:text-red-800">
                            Clear Selection
                        </button>
                        <button @click="markForReview" class="inline-flex items-center justify-center gap-1 rounded-xl px-4 py-2 text-sm font-medium text-yellow-600 hover:bg-yellow-50 hover:text-yellow-800">
                            <i class="bi" :class="isMarkedForReview(currentQuestion.id) ? 'bi-flag-fill' : 'bi-flag'"></i>
                            <span x-text="isMarkedForReview(currentQuestion.id) ? 'Unmark Review' : 'Mark for Review'"></span>
                        </button>
                        <button @click="paletteOpen = true" class="inline-flex items-center justify-center gap-2 rounded-xl border border-gray-200 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 lg:hidden">
                            <i class="bi bi-grid"></i> Open Palette
                        </button>
                    </div>

                    <div class="flex justify-end gap-2">
                        <button @click="nextQuestion" x-show="currentIndex < questions.length - 1"
                                class="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-medium text-white hover:bg-blue-700 sm:text-base">
                            Next <i class="bi bi-arrow-right"></i>
                        </button>

                        <form id="autoSubmitForm" x-show="currentIndex === questions.length - 1" method="POST" action="{{ route('student.exams.submit', $exam->id) }}" x-cloak @submit.prevent="openSubmitConfirm">
                            @csrf
                            <input type="hidden" name="set_code" value="{{ $assignedSetCode ?? ($attempt->assigned_set_code ?? 'A') }}">
                            <input type="hidden" name="answers" :value="JSON.stringify(answers)">
                            <input type="hidden" name="session_token" :value="sessionToken">
                            <button type="submit"
                                    class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-green-600 px-5 py-2.5 text-sm font-medium text-white hover:bg-green-700 sm:text-base">
                                Submit Exam <i class="bi bi-check-lg"></i>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </main>

        <!-- Sidebar (Question Palette) -->
        <aside class="fixed inset-y-0 right-0 z-40 flex w-80 max-w-[88vw] flex-col border-l border-gray-200 bg-white shadow-2xl transition-transform duration-300 lg:static lg:w-72 lg:max-w-none lg:translate-x-0 lg:shadow-none"
               :class="paletteOpen ? 'translate-x-0' : 'translate-x-full lg:translate-x-0'">
            <div class="flex items-center justify-between border-b border-gray-100 p-4">
                <div>
                    <div class="font-semibold text-gray-700">Question Palette</div>
                    <div class="mt-1 text-xs text-gray-500"><span x-text="Object.keys(answers).length"></span> answered</div>
                </div>
                <button @click="paletteOpen = false" class="rounded-xl p-2 text-gray-500 hover:bg-gray-100 lg:hidden">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>
            
            <div class="flex-1 overflow-y-auto p-4 palette-scroll">
                <div class="grid grid-cols-4 gap-3">
                    <template x-for="(q, index) in questions" :key="q.id">
                        <button @click="currentIndex = index"
                                class="relative flex h-10 w-10 items-center justify-center rounded-lg border text-sm font-semibold transition-colors"
                                @click="paletteOpen = false"
                                :class="getPaletteClass(index, q.id)">
                            <span x-text="index + 1"></span>
                            <!-- Review Indicator -->
                            <div x-show="isMarkedForReview(q.id)" class="absolute top-0 right-0 -mt-1 -mr-1 w-2.5 h-2.5 bg-yellow-400 rounded-full border border-white"></div>
                        </button>
                    </template>
                </div>
            </div>

            <div class="p-4 border-t border-gray-200 bg-gray-50 text-xs space-y-2">
                <div class="flex items-center gap-2"><div class="w-3 h-3 rounded bg-green-500"></div> Answered</div>
                <div class="flex items-center gap-2"><div class="w-3 h-3 rounded bg-yellow-100 border border-yellow-400"></div> Marked for Review</div>
                <div class="flex items-center gap-2"><div class="w-3 h-3 rounded bg-gray-100 border border-gray-300"></div> Not Visited</div>
                <div class="flex items-center gap-2"><div class="w-3 h-3 rounded bg-blue-600"></div> Current</div>
            </div>
        </aside>
    </div>
    </div>

    <script>
        function examApp() {
            return {
                questions: @json($questionsData),
                currentIndex: 0,
                answers: {},
                reviewList: [],
                remainingSeconds: {{ $remainingSeconds }},
                sessionToken: '{{ $sessionToken }}',
                paperSections: @json($paperSections ?? []),
                currentSectionId: @json($currentSectionId ?? null),
                isFullScreen: false,
                violationCount: 0,
                maxViolations: {{ $maxViolations ?? 3 }},
                screenStopCount: 0,
                isHandlingViolation: false,
                isSubmitting: false,
                showSubmitConfirmation: false,
                isSetupComplete: false,
                securityMonitoringArmed: false,
                permissionError: null,
                mediaStream: null,
                screenStream: null,
                lastFaceSnapshot: null,
                lastScreenSnapshot: null,
                lastViolationEvidence: null,
                snapshotBufferTimer: null,
                isMobileDevice: false,
                allowMobileExam: @json((bool) ($allowMobileExam ?? false)),
                isScreenSharingSupported: false,
                screenShareRequired: false,
                screenStreamMode: null,
                viewportCaptureTimer: null,
                viewportCaptureCanvas: null,
                deferViewportCapture: false,
                peerConnection: null,
                showViolationWarning: false,
                violationMessage: '',
                paletteOpen: false,
                livekitRoom: null,
                attemptId: {{ (int) ($attempt->id ?? 0) }},
                get currentQuestion() {
                    return this.questions[this.currentIndex];
                },
                get currentSectionName() {
                    const section = (this.paperSections || []).find((row) => row.id === this.currentSectionId);
                    return section ? section.name : '';
                },
                get isCurrentSectionLocked() {
                    const section = (this.paperSections || []).find((row) => row.id === this.currentSectionId);
                    return !!(section && section.locked);
                },

                init() {
                    this.isMobileDevice = this.detectMobileDevice();
                    this.isScreenSharingSupported = !!(navigator.mediaDevices && navigator.mediaDevices.getDisplayMedia);
                    this.screenShareRequired = !this.isMobileDevice && this.isScreenSharingSupported;
                },

                detectMobileDevice() {
                    const ua = navigator.userAgent || '';
                    const mobileUa = /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(ua);
                    const coarsePointer = window.matchMedia('(pointer: coarse)').matches;
                    const narrowViewport = Math.min(window.screen.width, window.screen.height) <= 820;
                    return mobileUa || (coarsePointer && narrowViewport);
                },

                async requestPermissions() {
                    this.permissionError = null;
                    try {
                        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                            throw new Error('Camera and microphone access is not supported in this browser.');
                        }

                        // Fullscreen on the click gesture (needed on many phones). Monitoring stays
                        // disarmed until after camera/screen-share dialogs — those exit FS and must
                        // not count as "Fullscreen Exit" on the security-check screen.
                        this.triggerFullScreen().catch(() => {});

                        // Keep camera modest so phones/laptops can still encode a second (screen) stream.
                        this.mediaStream = await navigator.mediaDevices.getUserMedia({
                            video: {
                                facingMode: 'user',
                                width: { ideal: this.isMobileDevice ? 320 : 640, max: 1280 },
                                height: { ideal: this.isMobileDevice ? 240 : 480, max: 720 },
                                frameRate: { ideal: this.isMobileDevice ? 10 : 15, max: 24 },
                            },
                            audio: {
                                echoCancellation: true,
                                noiseSuppression: true,
                                autoGainControl: true,
                                channelCount: 1,
                            },
                        });

                        // Phones: do not call getDisplayMedia — it often kills or blacks the camera
                        // (one hardware encoder). Capture the exam page via canvas instead.
                        if (this.isMobileDevice) {
                            this.deferViewportCapture = true;
                        } else if (this.screenShareRequired) {
                            this.screenStream = await this.requestScreenShare();
                            this.screenStreamMode = 'display-media';
                        } else {
                            console.warn('Screen sharing is not supported on this browser. Continuing with camera and microphone only.');
                        }

                        await this.attachCaptureStreams();
                        
                        this.isSetupComplete = true;
                        // On phones, viewport screen capture is created after the exam UI mounts.
                        // Defer LiveKit until that stream exists so invigilators get camera + screen together.
                        await this.startExam({ skipLiveKit: this.deferViewportCapture });

                        if (this.deferViewportCapture) {
                            await this.$nextTick();
                            await new Promise(resolve => setTimeout(resolve, 400));
                            try {
                                this.screenStream = await this.startViewportCaptureStream();
                            } catch (e) {
                                console.warn('Mobile viewport capture unavailable', e);
                            }
                            if (this.screenStream) {
                                await this.attachCaptureStreams();
                                this.setupScreenStreamMonitor();
                            }
                            this.initSignaling();
                        } else if (this.screenStream) {
                            this.setupScreenStreamMonitor();
                        }

                        // Re-prompt fullscreen after permission/share dialogs (gesture already used; may soft-fail on iOS).
                        await this.$nextTick();
                        try {
                            await this.triggerFullScreen();
                        } catch (e) {}
                        this.isFullScreen = !!this.getFullscreenElement();

                    } catch (err) {
                        console.error("Permission error:", err);
                        this.permissionError = this.getPermissionErrorMessage(err);
                        
                        // Cleanup if partial success
                        if(this.mediaStream) this.mediaStream.getTracks().forEach(t => t.stop());
                        this.stopScreenShareResources();
                        this.mediaStream = null;
                    }
                },

                async tryNativeMobileScreenCapture() {
                    if (!navigator.mediaDevices?.getDisplayMedia) {
                        return null;
                    }

                    const attempts = [
                        { video: true, preferCurrentTab: true, selfBrowserSurface: 'include' },
                        { video: { displaySurface: 'browser' }, preferCurrentTab: true, selfBrowserSurface: 'include' },
                        { video: true },
                    ];

                    for (const constraints of attempts) {
                        try {
                            const stream = await navigator.mediaDevices.getDisplayMedia(constraints);
                            const track = stream.getVideoTracks()[0];
                            if (track && track.readyState === 'live') {
                                return stream;
                            }
                            stream.getTracks().forEach(t => t.stop());
                        } catch (err) {
                            continue;
                        }
                    }

                    return null;
                },

                async startViewportCaptureStream() {
                    this.stopViewportCapture();

                    const target = this.$refs.examShareRoot || document.body;
                    const fps = 5;
                    const maxWidth = 900;
                    const scale = Math.min(1, maxWidth / Math.max(window.innerWidth, 320));

                    const canvas = document.createElement('canvas');
                    canvas.width = Math.max(320, Math.floor(window.innerWidth * scale));
                    canvas.height = Math.max(480, Math.floor(window.innerHeight * scale));
                    canvas.className = 'exam-capture-video';
                    canvas.setAttribute('aria-hidden', 'true');
                    document.body.appendChild(canvas);
                    this.viewportCaptureCanvas = canvas;

                    const ctx = canvas.getContext('2d', { alpha: false, desynchronized: true });
                    const stream = canvas.captureStream(fps);
                    this.screenStreamMode = 'viewport-capture';

                    let capturing = false;

                    const captureFrame = async () => {
                        if (this.isSubmitting || capturing) {
                            return;
                        }

                        capturing = true;
                        try {
                            if (typeof html2canvas !== 'function') {
                                ctx.fillStyle = '#f3f4f6';
                                ctx.fillRect(0, 0, canvas.width, canvas.height);
                                ctx.fillStyle = '#111827';
                                ctx.font = '16px sans-serif';
                                ctx.fillText('Mobile exam view', 16, 32);
                            } else {
                                const shot = await html2canvas(target, {
                                    scale,
                                    useCORS: true,
                                    logging: false,
                                    backgroundColor: '#f9fafb',
                                    ignoreElements: (el) => {
                                        if (!el?.classList) {
                                            return false;
                                        }

                                        return el.classList.contains('exam-capture-video')
                                            || !!el.closest('[x-show="showViolationWarning"]')
                                            || !!el.closest('[x-show="!isSetupComplete"]')
                                            || !!el.closest('[x-show="showSubmitConfirmation"]');
                                    },
                                });
                                ctx.clearRect(0, 0, canvas.width, canvas.height);
                                ctx.drawImage(shot, 0, 0, canvas.width, canvas.height);
                            }
                            const vt = stream.getVideoTracks()[0];
                            if (vt && typeof vt.requestFrame === 'function') {
                                vt.requestFrame();
                            }
                        } catch (err) {
                            console.warn('Viewport capture failed', err);
                        } finally {
                            capturing = false;
                        }
                    };

                    await captureFrame();
                    this.viewportCaptureTimer = setInterval(captureFrame, Math.floor(1000 / fps));

                    return stream;
                },

                stopViewportCapture() {
                    if (this.viewportCaptureTimer) {
                        clearInterval(this.viewportCaptureTimer);
                        this.viewportCaptureTimer = null;
                    }
                    if (this.viewportCaptureCanvas && this.viewportCaptureCanvas.parentNode) {
                        this.viewportCaptureCanvas.parentNode.removeChild(this.viewportCaptureCanvas);
                    }
                    this.viewportCaptureCanvas = null;
                },

                stopScreenShareResources() {
                    this.stopViewportCapture();
                    if (this.screenStream) {
                        this.screenStream.getTracks().forEach(track => track.stop());
                        this.screenStream = null;
                    }
                    this.screenStreamMode = null;
                },

                setupScreenStreamMonitor() {
                    if (!this.screenStream || this.screenStreamMode === 'viewport-capture') {
                        return;
                    }

                    const track = this.screenStream.getVideoTracks()[0];
                    if (!track) {
                        return;
                    }

                    track.addEventListener('ended', () => {
                        this.handleScreenStop();
                    });

                    // Desktop: if browser later reports a non-monitor surface, force re-share.
                    if (!this.isMobileDevice) {
                        const verify = () => {
                            if (this.isSubmitting || !this.screenStream) return;
                            const t = this.screenStream.getVideoTracks()[0];
                            if (!t || t.readyState !== 'live') return;
                            if (!this.isEntireMonitorTrack(t)) {
                                t.stop();
                                this.permissionError = 'Only Entire Screen is allowed. Window and This tab were blocked — share again with Entire Screen.';
                                this.handleScreenStop();
                            }
                        };
                        setTimeout(verify, 1500);
                        setTimeout(verify, 5000);
                    }
                },

                async requestScreenShare() {
                    if (!this.isScreenSharingSupported) {
                        return null;
                    }

                    const maxAttempts = 3;
                    let lastError = null;

                    for (let attempt = 1; attempt <= maxAttempts; attempt++) {
                        let stream = null;
                        try {
                            stream = await this.promptEntireMonitorShare();
                            const track = stream?.getVideoTracks?.()?.[0];
                            if (!track || track.readyState !== 'live') {
                                stream?.getTracks?.().forEach((t) => t.stop());
                                throw new Error('Screen share did not start. Please try again and choose Entire Screen.');
                            }

                            if (track && 'contentHint' in track) {
                                try { track.contentHint = 'detail'; } catch (e) {}
                            }

                            // Mobile may use tab share; desktop must be entire monitor only.
                            if (this.isMobileDevice) {
                                return stream;
                            }

                            if (!this.isEntireMonitorTrack(track)) {
                                const surface = track.getSettings?.()?.displaySurface;
                                stream.getTracks().forEach((t) => t.stop());
                                if (surface === 'browser') {
                                    throw new Error('Window / This tab are not allowed. In the share dialog choose Entire Screen (full monitor), then click Share.');
                                }
                                if (surface === 'window') {
                                    throw new Error('Window sharing is not allowed. In the share dialog choose Entire Screen (full monitor), then click Share.');
                                }
                                throw new Error('Only Entire Screen is allowed. Do not pick Window or This tab / Chrome Tab.');
                            }

                            return stream;
                        } catch (err) {
                            lastError = err;
                            const msg = (err && err.message) ? String(err.message) : '';
                            const cancelled = err?.name === 'NotAllowedError' || err?.name === 'AbortError'
                                || /Permission denied|NotAllowed|abort/i.test(msg);
                            if (cancelled) {
                                throw new Error('Screen sharing is required. Please allow sharing and choose Entire Screen (not Window or This tab).');
                            }
                            // Wrong surface: show message and re-prompt (unless last attempt).
                            this.permissionError = msg || 'Only Entire Screen is allowed.';
                            if (attempt === maxAttempts) {
                                break;
                            }
                        }
                    }

                    throw lastError || new Error('Only Entire Screen is allowed. Window and This tab are blocked.');
                },

                async promptEntireMonitorShare() {
                    // Prefer constraints that bias the picker toward a full monitor and hide "this tab".
                    const preferred = {
                        video: {
                            displaySurface: 'monitor',
                            cursor: 'always',
                        },
                        audio: false,
                        preferCurrentTab: false,
                        selfBrowserSurface: 'exclude',
                        systemAudio: 'exclude',
                        surfaceSwitching: 'exclude',
                        monitorTypeSurfaces: 'include',
                    };

                    try {
                        return await navigator.mediaDevices.getDisplayMedia(preferred);
                    } catch (err) {
                        // Do not fall back to unconstrained share (that makes Window/Tab easy).
                        // Only retry a monitor-biased variant if the browser rejected the extra options.
                        if (err?.name === 'TypeError' || err?.name === 'OverconstrainedError') {
                            return await navigator.mediaDevices.getDisplayMedia({
                                video: { displaySurface: 'monitor', cursor: 'always' },
                                preferCurrentTab: false,
                                selfBrowserSurface: 'exclude',
                            });
                        }
                        throw err;
                    }
                },

                isEntireMonitorTrack(track) {
                    if (!track) {
                        return false;
                    }

                    const settings = (typeof track.getSettings === 'function') ? (track.getSettings() || {}) : {};
                    const surface = settings.displaySurface;

                    if (surface === 'monitor') {
                        return true;
                    }
                    if (surface === 'window' || surface === 'browser') {
                        return false;
                    }

                    // Some browsers omit displaySurface — use label heuristics.
                    const label = String(track.label || '').toLowerCase();
                    if (
                        label.includes('web-contents')
                        || label.includes('tab')
                        || label.startsWith('window:')
                        || label.includes('window')
                    ) {
                        return false;
                    }
                    if (
                        label.startsWith('screen:')
                        || label.includes('monitor')
                        || label.includes('display')
                        || label.includes('screen')
                    ) {
                        return true;
                    }

                    // Last resort: capture roughly full desktop size (allows multi-monitor / DPI variance).
                    const w = Number(settings.width) || 0;
                    const h = Number(settings.height) || 0;
                    if (w > 0 && h > 0) {
                        const sw = Math.max(window.screen.width || 0, window.screen.availWidth || 0) * (window.devicePixelRatio || 1);
                        const sh = Math.max(window.screen.height || 0, window.screen.availHeight || 0) * (window.devicePixelRatio || 1);
                        if (sw > 0 && sh > 0) {
                            const ratio = (w * h) / (sw * sh);
                            // Tabs/windows are usually much smaller than the OS desktop.
                            if (ratio >= 0.72) {
                                return true;
                            }
                        }
                    }

                    return false;
                },

                async attachCaptureStreams() {
                    if (this.mediaStream && this.$refs.faceCapture) {
                        this.$refs.faceCapture.srcObject = this.mediaStream;
                        await this.$refs.faceCapture.play().catch(() => {});
                        await this.waitForVideoReady(this.$refs.faceCapture);
                    }

                    if (this.screenStream && this.$refs.screenCapture) {
                        this.$refs.screenCapture.srcObject = this.screenStream;
                        await this.$refs.screenCapture.play().catch(() => {});
                        await this.waitForVideoReady(this.$refs.screenCapture);
                    }
                },

                waitForVideoReady(videoEl, timeoutMs = 8000) {
                    if (!videoEl) {
                        return Promise.resolve(false);
                    }

                    if (videoEl.readyState >= 2 && videoEl.videoWidth > 0) {
                        return Promise.resolve(true);
                    }

                    return new Promise((resolve) => {
                        const finish = (ok) => {
                            clearTimeout(timer);
                            videoEl.removeEventListener('loadeddata', onReady);
                            videoEl.removeEventListener('playing', onReady);
                            resolve(ok);
                        };
                        const onReady = () => finish(videoEl.videoWidth > 0);
                        const timer = setTimeout(() => finish(false), timeoutMs);

                        videoEl.addEventListener('loadeddata', onReady);
                        videoEl.addEventListener('playing', onReady);
                    });
                },

                getPermissionErrorMessage(err) {
                    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                        return 'This browser does not support camera and microphone access. Please use an updated browser.';
                    }

                    const msg = err && err.message ? String(err.message) : '';
                    if (
                        msg.includes('Entire Screen')
                        || msg.includes('Window')
                        || msg.includes('This tab')
                        || msg.includes('Chrome Tab')
                        || msg.includes('not allowed')
                    ) {
                        return msg;
                    }

                    if (err && (err.name === 'NotAllowedError' || err.name === 'PermissionDeniedError')) {
                        if (this.isMobileDevice) {
                            return 'Camera or microphone access was denied. Please allow both in your browser settings and try again.';
                        }
                        return 'Access denied. Please allow camera, microphone, and entire screen sharing to proceed.';
                    }

                    return 'Access denied: ' + ((err && err.message) || 'Unable to access required devices') + '. Please allow access to proceed.';
                },

                async startExam(options = {}) {
                    const skipLiveKit = !!options.skipLiveKit;
                    this.initTimer();
                    this.initSecurity();
                    this.initHeartbeat();
                    this.initAutoSave();
                    if (!skipLiveKit) {
                        this.initSignaling();
                    }
                    if (!this.livekitRetryTimer) {
                        this.livekitRetryTimer = setInterval(() => {
                            if (this.isSetupComplete && this.attemptId) {
                                this.connectLiveKitPublisher().catch((err) => {
                                    console.warn('LiveKit retry', err);
                                });
                            }
                        }, 8000);
                    }
                    this.startSnapshotBuffer();

                    // Fullscreen only after permission dialogs; then arm monitoring after a short grace.
                    await this.$nextTick();
                    try {
                        await this.triggerFullScreen();
                    } catch (e) {
                        // Soft prompt handled inside triggerFullScreen when gesture/API fails.
                    }
                    this.isFullScreen = !!this.getFullscreenElement();
                    await new Promise(resolve => setTimeout(resolve, 1500));
                    this.isFullScreen = !!this.getFullscreenElement();
                    this.securityMonitoringArmed = true;

                    // Keep nudging mobile users who never entered fullscreen (iOS often needs a fresh tap).
                    if (!this.isFullScreen && this.isMobileDevice) {
                        this.violationMessage = 'Full screen is required on phone. Tap the button below to enter full screen and continue.';
                        this.showViolationWarning = true;
                        this.isHandlingViolation = true;
                    }
                },

                initTimer() {
                    setInterval(() => {
                        if (this.remainingSeconds > 0) {
                            this.remainingSeconds--;
                            return;
                        }
                        if ((this.paperSections || []).length >= 2) {
                            this.lockCurrentSectionLocally();
                            return;
                        }
                        this.submitExam();
                    }, 1000);
                },
                
                initHeartbeat() {
                    if (!this.livekitRetryTimer) {
                        this.livekitRetryTimer = setInterval(() => {
                            if (!this.isSetupComplete) {
                                return;
                            }
                            this.connectLiveKitPublisher().catch((err) => {
                                console.warn('LiveKit retry failed', err);
                            });
                        }, 10000);
                    }
                    const heartbeatInterval = setInterval(() => {
                        fetch('{{ route("student.exams.heartbeat", $exam->id) }}', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                            body: JSON.stringify({ session_token: this.sessionToken })
                        })
                        .then(res => res.json())
                        .then(data => {
                            if (data.status === 'terminated' || data.status === 'expired' || data.status === 'submitted') {
                                clearInterval(heartbeatInterval);
                                window.location.href = '{{ route("student.exams.index") }}';
                            }
                            // Sync timer if needed, or handle extra time
                            if (data.remaining_seconds !== undefined) {
                                if (Math.abs(this.remainingSeconds - data.remaining_seconds) > 5) {
                                    this.remainingSeconds = data.remaining_seconds;
                                }
                            }
                            this.applySectionPayload(data);
                        });
                    }, 15000); // 15 seconds
                },

                initAutoSave() {
                    const saveAnswers = () => {
                        if (this.isSubmitting || !this.isSetupComplete) return;

                        fetch('{{ route("student.exams.save_answers", $exam->id) }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}'
                            },
                            body: JSON.stringify({
                                session_token: this.sessionToken,
                                answers: this.answers
                            })
                        }).catch(() => {});
                    };

                    setInterval(saveAnswers, 30000);
                    this.$watch('answers', () => {
                        clearTimeout(this._answerSaveDebounce);
                        this._answerSaveDebounce = setTimeout(saveAnswers, 3000);
                    }, { deep: true });
                },
                
                initSecurity() {
                    // 1. Full Screen Enforcement (desktop + phone)
                    this.checkFullScreen();
                    const onFsChange = () => this.checkFullScreen();
                    document.addEventListener('fullscreenchange', onFsChange);
                    document.addEventListener('webkitfullscreenchange', onFsChange);
                    document.addEventListener('mozfullscreenchange', onFsChange);
                    document.addEventListener('MSFullscreenChange', onFsChange);

                    // 2. Prevent Right Click
                    document.addEventListener('contextmenu', (e) => {
                        e.preventDefault();
                    });

                    // 3. Disable Keyboard (Only Mouse Allowed)
                    const blockKeyboard = (e) => {
                        e.preventDefault();
                        e.stopPropagation();
                        e.stopImmediatePropagation();
                        return false;
                    };

                    window.addEventListener('keydown', blockKeyboard, true);
                    window.addEventListener('keypress', blockKeyboard, true);
                    window.addEventListener('keyup', blockKeyboard, true);

                    // 4. Detect Tab Switching — only after exam UI is armed (not during setup dialogs)
                    window.addEventListener('blur', () => {
                        if (this.isSubmitting || !this.securityMonitoringArmed || this.isHandlingViolation) return;
                        this.lastViolationEvidence = this.captureViolationEvidence();
                    });

                    document.addEventListener('visibilitychange', () => {
                        if (this.isSubmitting || !this.securityMonitoringArmed) return;
                        if (document.visibilityState === 'hidden' && !this.isHandlingViolation) {
                            const evidence = this.lastViolationEvidence;
                            this.lastViolationEvidence = null;
                            this.handleViolation('tab_switch', false, evidence);
                        }
                    });
                },

                getFullscreenElement() {
                    return document.fullscreenElement
                        || document.webkitFullscreenElement
                        || document.mozFullScreenElement
                        || document.msFullscreenElement
                        || null;
                },

                supportsFullscreenApi() {
                    const el = document.documentElement;
                    return !!(
                        el.requestFullscreen
                        || el.webkitRequestFullscreen
                        || el.webkitRequestFullScreen
                        || el.mozRequestFullScreen
                        || el.msRequestFullscreen
                    );
                },

                checkFullScreen() {
                    if (this.isSubmitting) return;
                    const isNowFullScreen = !!this.getFullscreenElement();

                    // Only after setup + grace — permission/share dialogs exit FS during start.
                    if (this.securityMonitoringArmed && this.isFullScreen && !isNowFullScreen && this.isSetupComplete) {
                        const evidence = this.captureViolationEvidence();
                        this.handleViolation('fullscreen_exit', false, evidence);
                    }

                    this.isFullScreen = isNowFullScreen;
                },

                triggerFullScreen() {
                    if (this.getFullscreenElement()) {
                        this.isFullScreen = true;
                        return Promise.resolve();
                    }

                    const el = document.documentElement;
                    const request = el.requestFullscreen
                        || el.webkitRequestFullscreen
                        || el.webkitRequestFullScreen
                        || el.mozRequestFullScreen
                        || el.msRequestFullscreen;

                    if (!request) {
                        console.warn('Fullscreen API not available on this device/browser');
                        this.violationMessage = 'This browser does not support full screen. Please use Chrome or Safari updated to the latest version, or rotate/add to Home Screen and try again.';
                        this.showViolationWarning = true;
                        this.isHandlingViolation = true;
                        return Promise.reject(new Error('Fullscreen API unavailable'));
                    }

                    return Promise.resolve(request.call(el, { navigationUI: 'hide' }))
                        .then(() => {
                            this.isFullScreen = !!this.getFullscreenElement();
                            if (navigator.keyboard && navigator.keyboard.lock) {
                                navigator.keyboard.lock().catch(() => {});
                            }
                        })
                        .catch((err) => {
                            console.error(`Error attempting to enable full-screen mode: ${err.message} (${err.name})`);
                            // User gesture may be required on phone — prompt via violation overlay.
                            if (this.isSetupComplete && !this.isSubmitting) {
                                this.violationMessage = 'Full screen is required on phone and desktop. Tap the button below to enter full screen and continue the exam.';
                                this.showViolationWarning = true;
                                this.isHandlingViolation = true;
                            }
                        });
                },

                handleScreenStop() {
                    if (this.isSubmitting || !this.screenStream || this.screenStreamMode === 'viewport-capture') return;
                    this.screenStopCount++;
                    if (this.screenStopCount >= 2) {
                        const evidence = this.captureViolationEvidence();
                        this.handleViolation('screen_stop', true, evidence);
                    } else {
                        this.violationMessage = "Warning: You stopped screen sharing. Do not stop it again or the exam will be submitted. Click below to restart screen sharing.";
                        this.showViolationWarning = true;
                        this.isHandlingViolation = true;
                    }
                },

                startSnapshotBuffer() {
                    if (this.snapshotBufferTimer) {
                        clearInterval(this.snapshotBufferTimer);
                    }

                    this.snapshotBufferTimer = setInterval(() => {
                        const face = this.captureVideoFrame(this.$refs.faceCapture, { mirror: true });
                        const screen = this.captureVideoFrame(this.$refs.screenCapture);

                        if (face) this.lastFaceSnapshot = face;
                        if (screen) this.lastScreenSnapshot = screen;
                    }, 2000);
                },

                captureVideoFrame(videoEl, options = {}) {
                    if (!videoEl || videoEl.readyState < 2 || !videoEl.videoWidth) {
                        return null;
                    }

                    const canvas = document.createElement('canvas');
                    canvas.width = videoEl.videoWidth;
                    canvas.height = videoEl.videoHeight;
                    const ctx = canvas.getContext('2d');

                    if (options.mirror) {
                        ctx.translate(canvas.width, 0);
                        ctx.scale(-1, 1);
                    }

                    ctx.drawImage(videoEl, 0, 0);

                    return canvas.toDataURL('image/jpeg', 0.72);
                },

                captureViolationEvidence() {
                    return {
                        face: this.captureVideoFrame(this.$refs.faceCapture, { mirror: true }) || this.lastFaceSnapshot,
                        screen: this.captureVideoFrame(this.$refs.screenCapture) || this.lastScreenSnapshot,
                    };
                },

                async captureScreenFromTrackAsync() {
                    const track = this.screenStream?.getVideoTracks()?.[0];
                    if (!track || track.readyState !== 'live') {
                        return null;
                    }

                    if (typeof ImageCapture !== 'undefined') {
                        try {
                            const capture = new ImageCapture(track);
                            const bitmap = await capture.grabFrame();
                            const canvas = document.createElement('canvas');
                            canvas.width = bitmap.width;
                            canvas.height = bitmap.height;
                            canvas.getContext('2d').drawImage(bitmap, 0, 0);
                            bitmap.close();
                            return canvas.toDataURL('image/jpeg', 0.72);
                        } catch (err) {
                            console.warn('ImageCapture grabFrame failed', err);
                        }
                    }

                    return this.captureVideoFrame(this.$refs.screenCapture);
                },

                async enrichViolationEvidence(evidence, type) {
                    const result = evidence || this.captureViolationEvidence();

                    if (this.screenStream && ['tab_switch', 'screen_stop', 'fullscreen_exit'].includes(type)) {
                        const fromTrack = await this.captureScreenFromTrackAsync();
                        if (fromTrack) {
                            result.screen = fromTrack;
                        }
                    }

                    if (!result.face) {
                        result.face = this.captureVideoFrame(this.$refs.faceCapture, { mirror: true }) || this.lastFaceSnapshot;
                    }

                    return result;
                },

                buildViolationPayload(type, evidence) {
                    const e = evidence || this.captureViolationEvidence();
                    return {
                        type,
                        session_token: this.sessionToken,
                        face_snapshot: e.face,
                        screen_snapshot: e.screen,
                    };
                },

                async handleViolation(type = 'unknown', forceSubmit = false, preCaptured = null) {
                    if (this.isSubmitting) return;
                    if (this.isHandlingViolation) return;
                    this.isHandlingViolation = true;

                    const evidence = await this.enrichViolationEvidence(preCaptured, type);

                    this.violationMessage = "Verifying exam security...";
                    this.showViolationWarning = true;

                    fetch('{{ route("student.exams.violation", $exam->id) }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        },
                        body: JSON.stringify(this.buildViolationPayload(type, evidence))
                    })
                    .then(res => res.json())
                    .then(data => {
                        if (data.status === 'terminate' || forceSubmit) {
                            this.violationMessage = forceSubmit 
                                ? "Screen sharing stopped. Your exam will be submitted automatically." 
                                : data.message;
                            this.showViolationWarning = true;
                            setTimeout(() => this.submitExam(), 3000);
                        } else {
                            this.violationCount = data.count ?? (this.violationCount + 1);
                            if (data.max_violations !== undefined) {
                                this.maxViolations = data.max_violations;
                            }
                            this.violationMessage = `Warning: Suspicious activity detected (${type}). This is violation ${this.violationCount} of ${this.maxViolations}.`;
                            this.showViolationWarning = true;
                        }
                    })
                    .then(() => {
                        // If status was 409 (Conflict), the fetch throws or returns error json
                        // You might want to handle specific status codes here if fetch doesn't reject on 409 automatically
                        // (Fetch only rejects on network error usually)
                    })
                    .catch(err => {
                        console.error('Violation log failed', err);
                        // Fallback: increment locally
                        this.violationCount++;
                        
                        if (forceSubmit || this.violationCount > this.maxViolations) {
                             this.violationMessage = "Screen sharing stopped or violation limit exceeded. Exam submitting...";
                             this.showViolationWarning = true;
                             setTimeout(() => this.submitExam(), 3000);
                        } else {
                             this.showViolationWarning = true;
                        }
                    });
                },

                dismissViolationWarning() {
                    if (this.screenStopCount === 1 && this.screenStreamMode === 'display-media' && this.screenStream && this.screenStream.getVideoTracks()[0].readyState === 'ended') {
                        const restoreShare = this.isMobileDevice
                            ? this.startViewportCaptureStream()
                            : this.requestScreenShare();

                        restoreShare
                            .then(async (stream) => {
                                if (!stream && this.isMobileDevice) {
                                    stream = await this.startViewportCaptureStream();
                                }

                                if (!stream) {
                                    this.screenStopCount = 0;
                                    this.showViolationWarning = false;
                                    setTimeout(() => { this.isHandlingViolation = false; }, 100);
                                    return;
                                }

                                this.screenStream = stream;
                                this.screenStreamMode = this.viewportCaptureTimer ? 'viewport-capture' : 'display-media';

                                await this.attachCaptureStreams();
                                this.setupScreenStreamMonitor();
                                await this.publishScreenToLiveKit();

                                // Log warning to backend
                                fetch('{{ route("student.exams.violation", $exam->id) }}', {
                                    method: 'POST',
                                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                                    body: JSON.stringify(this.buildViolationPayload('screen_stop_warning', this.captureViolationEvidence()))
                                }).catch(e => console.error(e));

                                this.showViolationWarning = false;
                                setTimeout(() => { this.isHandlingViolation = false; }, 100);
                            })
                            .catch(err => {
                                console.error(err);
                                this.violationMessage = "Screen sharing is required. Please try again.";
                            });
                        return;
                    }

                    if (!this.isFullScreen) {
                        this.triggerFullScreen();
                    }

                    this.showViolationWarning = false;
                    // Reset flag after user acknowledges, with a small delay
                    setTimeout(() => {
                        this.isHandlingViolation = false;
                    }, 100);
                },

                openSubmitConfirm() {
                    if (this.isSubmitting) return;
                    this.showSubmitConfirmation = true;
                },

                submitExam() {
                    if (this.isSubmitting) return;
                    this.isSubmitting = true;
                    this.disconnectLiveKit();
                    this.showViolationWarning = false;
                    this.showSubmitConfirmation = false;
                    this.isHandlingViolation = false;

                    if (this.snapshotBufferTimer) {
                        clearInterval(this.snapshotBufferTimer);
                        this.snapshotBufferTimer = null;
                    }

                    this.stopScreenShareResources();

                    const form = document.getElementById('autoSubmitForm')
                        || document.getElementById('autoSubmitFormMobile');
                    form?.submit();
                },

                formatTime(seconds) {
                    const h = Math.floor(seconds / 3600);
                    const m = Math.floor((seconds % 3600) / 60);
                    const s = Math.floor(seconds % 60);
                    return `${h.toString().padStart(2, '0')}:${m.toString().padStart(2, '0')}:${s.toString().padStart(2, '0')}`;
                },

                nextQuestion() { if (this.currentIndex < this.questions.length - 1) this.currentIndex++; },
                prevQuestion() { if (this.currentIndex > 0) this.currentIndex--; },
                applySectionPayload(data) {
                    if (Array.isArray(data.paper_sections) && data.paper_sections.length) {
                        this.paperSections = data.paper_sections;
                    }
                    if (data.current_section_id && data.current_section_id !== this.currentSectionId) {
                        this.currentSectionId = data.current_section_id;
                        this.jumpToSection(data.current_section_id);
                    }
                    if (data.all_sections_locked) {
                        this.submitExam();
                    }
                },
                jumpToSection(id) {
                    const idx = this.questions.findIndex((q) => String(q.section_id || '') === String(id));
                    if (idx >= 0) this.currentIndex = idx;
                },
                switchSection(id) {
                    const section = (this.paperSections || []).find((row) => row.id === id);
                    if (!section || section.locked) return;
                    this.currentSectionId = id;
                    this.jumpToSection(id);
                },
                lockCurrentSectionLocally() {
                    this.paperSections = (this.paperSections || []).map((section) =>
                        section.id === this.currentSectionId
                            ? { ...section, locked: true, remaining_seconds: 0 }
                            : section
                    );
                    const next = (this.paperSections || []).find((section) => !section.locked);
                    if (!next) {
                        this.submitExam();
                        return;
                    }
                    this.currentSectionId = next.id;
                    this.remainingSeconds = next.remaining_seconds || (next.duration_minutes * 60);
                    this.jumpToSection(next.id);
                },
                clearSelection() { delete this.answers[this.currentQuestion.id]; },
                isOptionSelected(question, optionId) {
                    const value = this.answers[question.id];
                    if (question.type === 'msq') {
                        return Array.isArray(value) && value.map(String).includes(String(optionId));
                    }
                    return value === optionId;
                },
                toggleMsqOption(questionId, optionId, checked) {
                    let list = Array.isArray(this.answers[questionId]) ? [...this.answers[questionId]] : [];
                    const id = String(optionId);
                    if (checked) {
                        if (!list.map(String).includes(id)) list.push(optionId);
                    } else {
                        list = list.filter((v) => String(v) !== id);
                    }
                    if (list.length === 0) delete this.answers[questionId];
                    else this.answers[questionId] = list;
                },
                hasAnswer(id) {
                    const value = this.answers[id];
                    if (Array.isArray(value)) return value.length > 0;
                    return !!value;
                },
                
                markForReview() {
                    const id = this.currentQuestion.id;
                    if (this.reviewList.includes(id)) this.reviewList = this.reviewList.filter(i => i !== id);
                    else this.reviewList.push(id);
                },
                isMarkedForReview(id) { return this.reviewList.includes(id); },

                getPaletteClass(index, id) {
                    if (this.currentIndex === index) return 'bg-blue-600 text-white border-blue-600 shadow-md ring-2 ring-blue-200';
                    if (this.hasAnswer(id)) return 'bg-green-500 text-white border-green-600';
                    if (this.reviewList.includes(id)) return 'bg-yellow-50 text-yellow-700 border-yellow-400';
                    return 'bg-white text-gray-700 border-gray-300 hover:bg-gray-50';
                },

                // LiveKit publisher (SFU) — replaces legacy peer-to-peer WebRTC signaling
                initSignaling() {
                    this.connectLiveKitPublisher().catch((err) => {
                        console.error('LiveKit publisher failed', err);
                    });
                },

                async connectLiveKitPublisher() {
                    if (!this.attemptId) {
                        return;
                    }
                    if (typeof LivekitClient === 'undefined') {
                        console.warn('LiveKit client unavailable');
                        return;
                    }
                    if (this.livekitRoom) {
                        await this.publishCameraAndMicToLiveKit();
                        await this.publishScreenToLiveKit();
                        return;
                    }

                    const res = await fetch(`{{ url('/student/attempts') }}/${this.attemptId}/livekit-token`, {
                        headers: { 'Accept': 'application/json' },
                    });
                    const data = await res.json();
                    if (!res.ok || !data.enabled || !data.token || !data.url) {
                        console.warn('LiveKit token unavailable', data);
                        return;
                    }

                    const { Room, Track } = LivekitClient;
                    const room = new Room({
                        adaptiveStream: false,
                        dynacast: false,
                    });
                    await room.connect(data.url, data.token);
                    this.livekitRoom = room;

                    await this.publishCameraAndMicToLiveKit();
                    await this.publishScreenToLiveKit();
                    console.log('LiveKit publisher connected', data.room);
                },

                hasLivePublication(source) {
                    if (!this.livekitRoom) {
                        return false;
                    }
                    for (const pub of this.livekitRoom.localParticipant.trackPublications.values()) {
                        const mst = pub.track?.mediaStreamTrack;
                        if (pub.source === source && pub.track && !pub.isMuted && (!mst || mst.readyState === 'live')) {
                            return true;
                        }
                    }
                    return false;
                },

                async waitForTrackLive(track, timeoutMs = 4000) {
                    if (!track) {
                        return;
                    }
                    track.enabled = true;
                    if (!track.muted) {
                        return;
                    }
                    await new Promise((resolve) => {
                        const timer = setTimeout(resolve, timeoutMs);
                        track.addEventListener('unmute', () => {
                            clearTimeout(timer);
                            resolve();
                        }, { once: true });
                    });
                },

                async publishCameraAndMicToLiveKit() {
                    if (!this.livekitRoom || !this.mediaStream || typeof LivekitClient === 'undefined') {
                        return;
                    }
                    const { Track } = LivekitClient;
                    const participant = this.livekitRoom.localParticipant;
                    const isMobile = this.isMobileDevice;

                    for (const track of this.mediaStream.getTracks()) {
                        if (track.readyState !== 'live') continue;
                        await this.waitForTrackLive(track);

                        const source = track.kind === 'video' ? Track.Source.Camera : Track.Source.Microphone;
                        if (this.hasLivePublication(source)) {
                            continue;
                        }

                        const opts = track.kind === 'video'
                            ? {
                                source: Track.Source.Camera,
                                name: 'camera',
                                simulcast: false,
                                videoCodec: 'vp8',
                                videoEncoding: {
                                    maxBitrate: isMobile ? 180_000 : 350_000,
                                    maxFramerate: isMobile ? 8 : 12,
                                },
                            }
                            : {
                                source: Track.Source.Microphone,
                                name: 'mic',
                            };

                        try {
                            await participant.publishTrack(track, opts);
                        } catch (e) {
                            console.warn('publish camera/mic', e);
                        }
                    }
                },

                async publishScreenToLiveKit() {
                    if (!this.livekitRoom || !this.screenStream || typeof LivekitClient === 'undefined') {
                        return;
                    }
                    const { Track } = LivekitClient;
                    const participant = this.livekitRoom.localParticipant;
                    const isViewport = this.screenStreamMode === 'viewport-capture';

                    if (this.hasLivePublication(Track.Source.ScreenShare)) {
                        return;
                    }

                    // Drop stale screen publications (ended/replaced tracks) so restart works.
                    for (const pub of Array.from(participant.trackPublications.values())) {
                        if (pub.source !== Track.Source.ScreenShare) {
                            continue;
                        }
                        try {
                            if (pub.track) {
                                await participant.unpublishTrack(pub.track, true);
                            }
                        } catch (e) {
                            console.warn('unpublish old screen share', e);
                        }
                    }

                    for (const track of this.screenStream.getVideoTracks()) {
                        if (track.readyState !== 'live') continue;
                        try {
                            if ('contentHint' in track) {
                                track.contentHint = 'detail';
                            }
                        } catch (e) {}

                        try {
                            await participant.publishTrack(track, {
                                source: Track.Source.ScreenShare,
                                name: 'screen',
                                simulcast: false,
                                videoCodec: 'vp8',
                                videoEncoding: {
                                    maxBitrate: isViewport ? 500_000 : 1_200_000,
                                    maxFramerate: isViewport ? 5 : 8,
                                },
                            });
                        } catch (e) {
                            console.warn('publish screen share', e);
                        }
                    }
                },

                disconnectLiveKit() {
                    if (this.livekitRoom) {
                        try {
                            this.livekitRoom.disconnect();
                        } catch (e) {
                            console.warn('LiveKit disconnect', e);
                        }
                        this.livekitRoom = null;
                    }
                }
            }
        }
    </script>
    @endif
</body>
</html>
