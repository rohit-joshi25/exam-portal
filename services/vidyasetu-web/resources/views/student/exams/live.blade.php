<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $exam->title }} | Live Exam</title>
    @include('partials.favicon')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/html2canvas@1.4.1/dist/html2canvas.min.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Devanagari:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        [x-cloak] { display: none !important; }
        .font-hindi { font-family: 'Noto Sans Devanagari', 'Inter', sans-serif; }
        /* Custom scrollbar for question palette */
        .palette-scroll::-webkit-scrollbar { width: 6px; }
        .palette-scroll::-webkit-scrollbar-thumb { background-color: #cbd5e1; border-radius: 3px; }
        .sr-only {
            position: absolute;
            width: 1px;
            height: 1px;
            padding: 0;
            margin: -1px;
            overflow: hidden;
            clip: rect(0, 0, 0, 0);
            white-space: nowrap;
            border: 0;
        }
        /* Keep capture videos painted but off-screen — display:none breaks frame capture */
        .exam-capture-video {
            position: fixed;
            left: -9999px;
            top: 0;
            width: 640px;
            height: 480px;
            opacity: 0;
            pointer-events: none;
        }
    </style>
</head>
<body class="bg-gray-50 h-screen flex flex-col overflow-hidden select-none" @if(!($preExamMode ?? false)) x-data="examApp()" x-init="init()" @keydown.escape.window="paletteOpen = false" @endif>
    @if($preExamMode ?? false)
    <div class="min-h-screen bg-slate-100 flex items-center justify-center p-4">
        <div class="w-full max-w-4xl bg-white rounded-3xl shadow-xl border border-slate-200 overflow-hidden">
            <div class="px-8 py-6 bg-slate-900 text-white">
                <p class="text-xs uppercase tracking-[0.2em] text-slate-300">Exam Instructions</p>
                <h1 class="mt-2 text-3xl font-semibold">{{ $exam->title }}</h1>
                <p class="mt-2 text-sm text-slate-300">{{ $exam->subject }} | Class {{ $exam->class }}</p>
            </div>

            <div class="p-8 space-y-6">
                <div class="flex flex-wrap items-center gap-3">
                    <span class="inline-flex items-center rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700">
                        @if(($instructionSource ?? 'none') === 'exam')
                            Exam Specific Instructions
                        @elseif(($instructionSource ?? 'none') === 'school')
                            School Exam Default Instructions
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
                    No exam-specific or school default instructions were found for this exam.
                </div>
                @endif

                <div class="rounded-2xl border border-slate-200 p-5">
                    <h2 class="text-base font-semibold text-slate-900">What happens next</h2>
                    <p class="mt-2 text-sm text-slate-600">
                        After you continue, allow camera and microphone. On phone, your exam screen is also shared with the proctor (tab share on Android, or automatic exam-view capture on iPhone).
                    </p>
                </div>

                <div class="flex flex-col-reverse sm:flex-row sm:justify-between gap-3">
                    <a href="{{ route('student.exams.index') }}"
                        class="inline-flex items-center justify-center rounded-xl border border-slate-300 px-5 py-3 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                        Back to Upcoming Exams
                    </a>
                    <a href="{{ route('student.exams.live', ['id' => $exam->id, 'begin' => 1]) }}"
                        class="inline-flex items-center justify-center rounded-xl bg-blue-600 px-5 py-3 text-sm font-semibold text-white hover:bg-blue-700">
                        Continue to Start Exam
                    </a>
                </div>
            </div>
        </div>
    </div>
    @else
    
    <video x-ref="faceCapture" autoplay muted playsinline class="exam-capture-video" aria-hidden="true"></video>
    <video x-ref="screenCapture" autoplay muted playsinline class="exam-capture-video" aria-hidden="true"></video>

    <!-- Permissions Setup Screen -->
    <div x-show="!isSetupComplete" class="fixed inset-0 z-[60] bg-white flex flex-col items-center justify-center p-4 text-center" x-cloak
         role="dialog" aria-modal="true" aria-labelledby="exam-security-title">
        <div class="max-w-md w-full bg-white p-8 rounded-2xl shadow-xl border border-gray-100">
            <div class="w-16 h-16 bg-indigo-100 text-indigo-600 rounded-full flex items-center justify-center mx-auto mb-6 text-3xl" aria-hidden="true">
                <i class="bi bi-shield-lock"></i>
            </div>
            <h2 id="exam-security-title" class="text-2xl font-bold text-gray-900 mb-3">Exam Security Check</h2>
            <p class="text-gray-600 mb-8" x-show="!isMobileDevice">
                To ensure exam integrity, we require access to your <strong>camera</strong>, <strong>microphone</strong>, and your <strong>entire screen</strong> (full monitor — not this browser tab).
                When a violation occurs (tab switch, fullscreen exit, etc.), a snapshot of your screen and face at that moment is saved as proof.
            </p>
            <p class="text-gray-600 mb-8" x-show="isMobileDevice" x-cloak>
                On phone, we share your <strong>exam screen</strong> with the proctor. Allow <strong>camera</strong> and <strong>microphone</strong>.
                If your browser asks to share the screen/tab, choose <strong>This tab</strong> or <strong>Start now</strong>.
                On iPhone, the exam page view is captured automatically when the browser cannot share the full screen.
            </p>

            <div x-show="isMobileDevice" class="mb-6 rounded-lg border border-blue-200 bg-blue-50 p-4 text-left text-sm text-blue-900" x-cloak>
                <p class="font-semibold"><i class="bi bi-phone mr-1"></i> Mobile screen sharing</p>
                <p class="mt-1 text-blue-800">Android: allow tab/screen share when prompted. iPhone: exam view is streamed automatically. Keep this tab open during the exam.</p>
            </div>

            <div x-show="permissionError" class="mb-6 p-4 bg-red-50 text-red-700 rounded-lg text-sm border border-red-200" role="alert">
                <i class="bi bi-exclamation-circle mr-1" aria-hidden="true"></i> <span x-text="permissionError"></span>
            </div>

            <button type="button" @click="requestPermissions"
                    class="w-full min-h-[48px] py-3 px-4 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold rounded-xl transition-colors flex items-center justify-center gap-2 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                <i class="bi bi-camera-video" aria-hidden="true"></i> <i class="bi bi-mic" aria-hidden="true"></i>
                <i class="bi bi-display" x-show="!isMobileDevice" aria-hidden="true"></i>
                <span x-text="isMobileDevice ? 'Grant Camera, Mic & Screen — Start Exam' : 'Grant Access & Start'"></span>
            </button>
        </div>  
    </div>

    <!-- Violation Warning Overlay -->
    <div x-show="showViolationWarning" 
         class="fixed inset-0 z-[70] bg-gray-900/95 backdrop-blur-sm flex items-center justify-center p-4"
         x-transition.opacity
         role="alertdialog" aria-modal="true" aria-labelledby="violation-title" aria-describedby="violation-message"
         x-cloak>
        <div class="bg-white rounded-2xl shadow-2xl p-8 max-w-md w-full text-center">
            <div class="w-16 h-16 bg-red-100 text-red-600 rounded-full flex items-center justify-center mx-auto mb-4 text-3xl" aria-hidden="true">
                <i class="bi bi-exclamation-triangle"></i>
            </div>
            <h2 id="violation-title" class="text-2xl font-bold text-gray-900 mb-2">Warning: Navigation Prohibited</h2>
            <p id="violation-message" class="text-gray-600 mb-6" x-text="violationMessage"></p>
            <button type="button" x-show="violationCount <= maxViolations" @click="dismissViolationWarning" 
                    class="w-full min-h-[48px] py-3 px-4 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-xl transition-colors focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                <span x-text="isMobileDevice ? 'I Understand, Return to Exam' : (!isFullScreen ? 'Enter Full Screen' : 'I Understand, Return to Exam')"></span>
            </button>
        </div>
    </div>

    <!-- Submit Confirmation Overlay -->
    <div x-show="showSubmitConfirmation"
         class="fixed inset-0 z-[75] bg-black/60 backdrop-blur-sm flex items-center justify-center p-4"
         x-transition.opacity
         role="dialog" aria-modal="true" aria-labelledby="submit-confirm-title"
         x-cloak>
        <div class="bg-white rounded-2xl shadow-2xl p-6 max-w-md w-full text-center">
            <div class="w-14 h-14 bg-indigo-100 text-indigo-600 rounded-full flex items-center justify-center mx-auto mb-4 text-2xl" aria-hidden="true">
                <i class="bi bi-check2-circle"></i>
            </div>
            <h2 id="submit-confirm-title" class="text-xl font-bold text-gray-900 mb-2">Submit Exam?</h2>
            <p class="text-gray-600 mb-6 text-sm">Are you sure you want to submit your exam?</p>
            <div class="flex gap-3">
                <button type="button" @click="showSubmitConfirmation = false"
                        class="flex-1 min-h-[44px] py-2.5 rounded-xl border border-gray-200 text-gray-600 font-semibold hover:bg-gray-50 transition text-sm focus:outline-none focus:ring-2 focus:ring-gray-400">
                    Cancel
                </button>
                <button type="button" @click="submitExam"
                        class="flex-1 min-h-[44px] py-2.5 rounded-xl bg-green-600 text-white font-semibold hover:bg-green-700 transition text-sm focus:outline-none focus:ring-2 focus:ring-green-500">
                    Yes, Submit
                </button>
            </div>
        </div>
    </div>

    @php
        $liveStudent = student_user();
        $liveStudentName = (string) ($liveStudent->name ?? 'Student');
        $liveStudentInitial = mb_strtoupper(mb_substr($liveStudentName !== '' ? $liveStudentName : 'S', 0, 1));
    @endphp
    <div x-show="isSetupComplete" class="flex h-full w-full flex-col" x-ref="examShareRoot" x-cloak>
    <!-- Top Bar -->
    <header class="shrink-0 border-b border-gray-200 bg-white px-4 py-3 z-20 sm:px-6" role="banner">
        <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
        <div class="min-w-0 flex items-center gap-3">
            <button type="button" @click="paletteOpen = true"
                    class="inline-flex h-11 w-11 min-h-[44px] min-w-[44px] items-center justify-center rounded-xl border border-gray-200 bg-white text-gray-700 shadow-sm lg:hidden focus:outline-none focus:ring-2 focus:ring-blue-500"
                    aria-label="Open question palette" aria-controls="question-palette" :aria-expanded="paletteOpen.toString()">
                <i class="bi bi-grid" aria-hidden="true"></i>
            </button>
            <div class="min-w-0">
                <h1 class="truncate font-bold text-base text-gray-800 sm:text-lg">{{ $exam->title }}</h1>
                <div class="mt-1 flex flex-wrap items-center gap-2">
                    <span class="rounded-full bg-gray-100 px-2.5 py-1 text-[11px] font-medium text-gray-600">{{ $exam->subject }}</span>
                    <span class="rounded-full bg-blue-50 px-2.5 py-1 text-[11px] font-medium text-blue-700 lg:hidden" aria-live="polite">
                        Q <span x-text="currentIndex + 1"></span>/<span x-text="questions.length"></span>
                    </span>
                </div>
            </div>
        </div>

        <div class="flex items-center justify-between gap-4 sm:justify-end sm:gap-6">
            <!-- Timer -->
            <div class="flex items-center gap-2 text-lg font-mono font-bold sm:text-xl"
                 role="timer" aria-live="polite" aria-atomic="true" aria-label="Time remaining"
                 :class="remainingSeconds < 300 ? 'text-red-600 animate-pulse' : 'text-blue-600'">
                <i class="bi bi-stopwatch" aria-hidden="true"></i>
                <span x-text="formatTime(remainingSeconds)"></span>
            </div>
            
            <div class="hidden h-8 w-px bg-gray-300 sm:block" aria-hidden="true"></div>

            <div class="flex items-center gap-2">
                <div class="w-8 h-8 rounded-full bg-blue-100 flex items-center justify-center text-blue-700 font-bold text-sm" aria-hidden="true">
                    {{ $liveStudentInitial }}
                </div>
                <span class="text-sm font-medium text-gray-700 hidden md:block">{{ $liveStudentName }}</span>
            </div>
        </div>
        </div>
    </header>

    <!-- Main Content -->
    <div class="flex-1 flex overflow-hidden">
        <div x-show="paletteOpen" @click="paletteOpen = false" class="fixed inset-0 z-30 bg-slate-950/45 backdrop-blur-sm lg:hidden" x-cloak></div>
        
        <!-- Question Area -->
        <main class="flex-1 flex flex-col h-full relative" id="exam-main" tabindex="-1">
            <div class="flex-1 overflow-y-auto p-4 sm:p-6 md:p-8 lg:p-10" id="question-container">
                <div class="mx-auto min-h-[400px] max-w-3xl rounded-2xl border border-gray-200 bg-white p-5 shadow-sm sm:rounded-3xl sm:p-8">
                    
                    <!-- Question Header -->
                    <div class="mb-6 flex flex-col gap-3 border-b border-gray-100 pb-4 sm:flex-row sm:items-start sm:justify-between">
                        <span class="text-sm font-semibold text-gray-500 uppercase tracking-wide" aria-live="polite">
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
                        <div x-show="!currentQuestion.text && !currentQuestion.text_hi">Question not available.</div>
                    </div>

                    <!-- Options -->
                    <fieldset class="space-y-3 border-0 p-0 m-0">
                        <legend class="sr-only">Answer choices</legend>
                        <template x-for="option in currentQuestion.options" :key="option.id">
                            <label class="flex min-h-[48px] cursor-pointer items-start rounded-xl border p-4 transition-all hover:bg-gray-50 sm:items-center focus-within:ring-2 focus-within:ring-blue-500"
                                   :class="answers[currentQuestion.id] === option.id ? 'border-blue-500 bg-blue-50 ring-1 ring-blue-500' : 'border-gray-200'">
                                <input type="radio" :name="'q_' + currentQuestion.id" :value="option.id" 
                                       x-model="answers[currentQuestion.id]" class="mt-1 h-5 w-5 border-gray-300 text-blue-600 focus:ring-blue-500 sm:mt-0">
                                <span class="ml-3 text-sm text-gray-700 sm:text-base">
                                    <span x-show="option.text && currentQuestion.language !== 'hi'" x-text="option.text"></span>
                                    <span x-show="option.text_hi" class="font-hindi" :class="option.text && currentQuestion.language === 'bilingual' ? 'block text-gray-700' : ''" x-text="option.text_hi"></span>
                                </span>
                            </label>
                        </template>
                    </fieldset>

                </div>
            </div>

            <!-- Bottom Navigation -->
            <nav class="shrink-0 border-t border-gray-200 bg-white p-4" aria-label="Question navigation">
                <div class="flex flex-col gap-4 xl:flex-row xl:items-center xl:justify-between">
                <button type="button" @click="prevQuestion" :disabled="currentIndex === 0"
                        class="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-xl border border-gray-300 px-5 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-50 sm:text-base focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <i class="bi bi-arrow-left" aria-hidden="true"></i> Previous
                </button>

                <div class="flex flex-col gap-2 sm:flex-row sm:flex-wrap sm:justify-center xl:flex-1">
                    <button type="button" @click="clearSelection" class="min-h-[44px] rounded-xl px-4 py-2 text-sm font-medium text-red-600 hover:bg-red-50 hover:text-red-800 focus:outline-none focus:ring-2 focus:ring-red-400">
                        Clear Selection
                    </button>
                    <button type="button" @click="markForReview" class="inline-flex min-h-[44px] items-center justify-center gap-1 rounded-xl px-4 py-2 text-sm font-medium text-yellow-600 hover:bg-yellow-50 hover:text-yellow-800 focus:outline-none focus:ring-2 focus:ring-yellow-400">
                        <i class="bi" :class="isMarkedForReview(currentQuestion.id) ? 'bi-flag-fill' : 'bi-flag'" aria-hidden="true"></i>
                        <span x-text="isMarkedForReview(currentQuestion.id) ? 'Unmark Review' : 'Mark for Review'"></span>
                    </button>
                    <button type="button" @click="paletteOpen = true" class="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-xl border border-gray-200 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 lg:hidden focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <i class="bi bi-grid" aria-hidden="true"></i> Open Palette
                    </button>
                </div>

                <div class="flex flex-col gap-2 sm:flex-row sm:justify-end">
                    <button type="button" @click="nextQuestion" x-show="currentIndex < questions.length - 1"
                            class="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-medium text-white hover:bg-blue-700 sm:text-base focus:outline-none focus:ring-2 focus:ring-blue-500">
                        Next <i class="bi bi-arrow-right" aria-hidden="true"></i>
                    </button>

                    <form id="autoSubmitForm" x-show="currentIndex === questions.length - 1" method="POST" action="{{ route('student.exams.submit', $exam->id) }}" x-cloak @submit.prevent="openSubmitConfirm">
                        @csrf
                        <input type="hidden" name="set_code" value="{{ $assignedSetCode ?? ($attempt->assigned_set_code ?? 'A') }}">
                        <input type="hidden" name="answers" :value="JSON.stringify(answers)">
                        <input type="hidden" name="session_token" :value="sessionToken">
                        <button type="submit"
                                class="inline-flex w-full min-h-[44px] items-center justify-center gap-2 rounded-xl bg-green-600 px-5 py-2.5 text-sm font-medium text-white hover:bg-green-700 sm:text-base focus:outline-none focus:ring-2 focus:ring-green-500">
                            Submit Exam <i class="bi bi-check-lg" aria-hidden="true"></i>
                        </button>
                    </form>
                </div>
                </div>
            </nav>
        </main>

        <!-- Sidebar (Question Palette) -->
        <aside id="question-palette"
               class="fixed inset-y-0 right-0 z-40 flex w-80 max-w-[88vw] flex-col border-l border-gray-200 bg-white shadow-2xl transition-transform duration-300 lg:static lg:w-72 lg:max-w-none lg:translate-x-0 lg:shadow-none"
               :class="paletteOpen ? 'translate-x-0' : 'translate-x-full lg:translate-x-0'"
               aria-labelledby="palette-heading">
            <div class="flex items-center justify-between border-b border-gray-100 p-4">
                <div>
                    <div class="font-semibold text-gray-700" id="palette-heading">Question Palette</div>
                    <div class="mt-1 text-xs text-gray-500"><span x-text="Object.keys(answers).length"></span> answered</div>
                </div>
                <button type="button" @click="paletteOpen = false"
                        class="rounded-xl p-2 min-h-[44px] min-w-[44px] text-gray-500 hover:bg-gray-100 lg:hidden focus:outline-none focus:ring-2 focus:ring-blue-500"
                        aria-label="Close question palette">
                    <i class="bi bi-x-lg" aria-hidden="true"></i>
                </button>
            </div>
            
            <div class="flex-1 overflow-y-auto p-4 palette-scroll" role="list">
                <div class="grid grid-cols-4 gap-3">
                    <template x-for="(q, index) in questions" :key="q.id">
                        <button type="button" @click="currentIndex = index; paletteOpen = false"
                                class="relative flex h-11 w-11 min-h-[44px] min-w-[44px] items-center justify-center rounded-lg border text-sm font-semibold transition-colors focus:outline-none focus:ring-2 focus:ring-blue-500"
                                :class="getPaletteClass(index, q.id)"
                                role="listitem"
                                :aria-label="'Question ' + (index + 1) + (answers[q.id] ? ', answered' : ', not answered') + (isMarkedForReview(q.id) ? ', marked for review' : '')"
                                :aria-current="currentIndex === index ? 'true' : 'false'">
                            <span x-text="index + 1"></span>
                            <!-- Review Indicator -->
                            <div x-show="isMarkedForReview(q.id)" class="absolute top-0 right-0 -mt-1 -mr-1 w-2.5 h-2.5 bg-yellow-400 rounded-full border border-white" aria-hidden="true"></div>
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

    @php
        $livekitConfig = $livekitConfig ?? ['enabled' => false];
        if (! empty($livekitConfig['enabled']) && ! empty($attempt?->id) && empty($livekitConfig['token_url'])) {
            $livekitConfig['token_url'] = route('student.exams.livekit_token', $attempt->id);
        }
    @endphp
    @if(!empty($livekitConfig['enabled']))
    <script src="https://cdn.jsdelivr.net/npm/livekit-client@2.9.9/dist/livekit-client.umd.min.js"></script>
    @endif
    <script>
        window.LIVEKIT = @json($livekitConfig);
    </script>

    <script>
        function examApp() {
            return {
                questions: @json($questionsData),
                currentIndex: 0,
                answers: {},
                reviewList: [],
                remainingSeconds: {{ $remainingSeconds }},
                sessionToken: '{{ $sessionToken }}',
                isFullScreen: false,
                violationCount: 0,
                maxViolations: {{ $maxViolations ?? 3 }},
                screenStopCount: 0,
                isHandlingViolation: false,
                isSubmitting: false,
                showSubmitConfirmation: false,
                isSetupComplete: false,
                permissionError: null,
                mediaStream: null,
                screenStream: null,
                lastFaceSnapshot: null,
                lastScreenSnapshot: null,
                lastViolationEvidence: null,
                snapshotBufferTimer: null,
                isMobileDevice: false,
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

                peerConnections: {}, // { stream_id: pc }
                livekitRoom: null,
                get currentQuestion() {
                    return this.questions[this.currentIndex];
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

                        // Request Camera & Microphone
                        this.mediaStream = await navigator.mediaDevices.getUserMedia({ video: true,  audio: {
                        echoCancellation: true,
                        noiseSuppression: true,
                        autoGainControl: true,
                        channelCount: 2,
                        sampleRate: 48000
                    } });
                        
                        if (this.isMobileDevice) {
                            this.screenStream = await this.tryNativeMobileScreenCapture();
                            if (!this.screenStream) {
                                this.deferViewportCapture = true;
                            } else {
                                this.screenStreamMode = 'display-media';
                            }
                        } else if (this.screenShareRequired) {
                            this.screenStream = await this.requestScreenShare();
                            this.screenStreamMode = 'display-media';
                        } else {
                            console.warn('Screen sharing is not supported on this browser. Continuing with camera and microphone only.');
                        }

                        await this.attachCaptureStreams();
                        
                        this.isSetupComplete = true;
                        this.startExam();

                        if (this.deferViewportCapture) {
                            await this.$nextTick();
                            await new Promise(resolve => setTimeout(resolve, 400));
                            this.screenStream = await this.startViewportCaptureStream();
                            if (!this.screenStream) {
                                throw new Error('Unable to start mobile exam screen sharing. Please refresh and try again.');
                            }
                            await this.attachCaptureStreams();
                            this.setupScreenStreamMonitor();
                        } else if (this.screenStream) {
                            this.setupScreenStreamMonitor();
                        }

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
                    const fps = 3;
                    const maxWidth = 720;
                    const scale = Math.min(1, maxWidth / Math.max(window.innerWidth, 320));

                    const canvas = document.createElement('canvas');
                    canvas.width = Math.max(320, Math.floor(window.innerWidth * scale));
                    canvas.height = Math.max(480, Math.floor(window.innerHeight * scale));
                    this.viewportCaptureCanvas = canvas;

                    const ctx = canvas.getContext('2d');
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
                },

                async requestScreenShare() {
                    if (!this.isScreenSharingSupported) {
                        return null;
                    }

                    const constraints = {
                        video: {
                            displaySurface: 'monitor',
                            cursor: 'always',
                        },
                        preferCurrentTab: false,
                        selfBrowserSurface: 'exclude',
                        monitorTypeSurfaces: 'include',
                    };

                    let stream;

                    try {
                        stream = await navigator.mediaDevices.getDisplayMedia(constraints);
                    } catch (err) {
                        stream = await navigator.mediaDevices.getDisplayMedia({ video: true });
                    }

                    const track = stream.getVideoTracks()[0];
                    const surface = track?.getSettings?.()?.displaySurface;

                    if (this.isMobileDevice) {
                        return stream;
                    }

                    if (surface === 'browser') {
                        stream.getTracks().forEach(t => t.stop());
                        throw new Error('Please share your Entire Screen (full monitor), not this browser tab. Tab sharing cannot capture violation proof.');
                    }

                    if (surface === 'window') {
                        stream.getTracks().forEach(t => t.stop());
                        throw new Error('Please share your Entire Screen (full monitor), not a single application window.');
                    }

                    return stream;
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

                    if (err && err.message && err.message.includes('Entire Screen')) {
                        return err.message;
                    }

                    if (err && (err.name === 'NotAllowedError' || err.name === 'PermissionDeniedError')) {
                        if (this.isMobileDevice) {
                            return 'Camera or microphone access was denied. Please allow both in your browser settings and try again.';
                        }
                        return 'Access denied. Please allow camera, microphone, and entire screen sharing to proceed.';
                    }

                    return 'Access denied: ' + ((err && err.message) || 'Unable to access required devices') + '. Please allow access to proceed.';
                },

                startExam() {
                    this.initTimer();
                    this.initSecurity();
                    this.initHeartbeat();
                    this.initAutoSave();
                    if (window.LIVEKIT?.enabled) {
                        this.initLiveKit();
                    } else {
                        this.initSignaling();
                    }
                    this.startSnapshotBuffer();
                },

                initTimer() {
                    if (!this.isMobileDevice) {
                        this.triggerFullScreen();
                    }
                    
                    setInterval(() => {
                        if (this.remainingSeconds > 0) {
                            this.remainingSeconds--;
                        } else {
                            this.submitExam();
                        }
                    }, 1000);
                },
                
                initHeartbeat() {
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
                                // Optional: sync local timer if drift is large
                                if (Math.abs(this.remainingSeconds - data.remaining_seconds) > 5) {
                                    this.remainingSeconds = data.remaining_seconds;
                                }
                            }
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
                    // 1. Full Screen Enforcement
                    this.checkFullScreen();
                    document.addEventListener('fullscreenchange', () => {
                        this.checkFullScreen();
                    });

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

                    // 4. Detect Tab Switching — pre-capture on blur, log when tab hides
                    window.addEventListener('blur', () => {
                        if (this.isSubmitting || !this.isSetupComplete || this.isHandlingViolation) return;
                        this.lastViolationEvidence = this.captureViolationEvidence();
                    });

                    document.addEventListener('visibilitychange', () => {
                        if (this.isSubmitting) return;
                        if (document.visibilityState === 'hidden' && !this.isHandlingViolation) {
                            const evidence = this.lastViolationEvidence;
                            this.lastViolationEvidence = null;
                            this.handleViolation('tab_switch', false, evidence);
                        }
                    });
                },

                checkFullScreen() {
                    if (this.isSubmitting || this.isMobileDevice) return;
                    const isNowFullScreen = !!document.fullscreenElement;
                    
                    // If we were full screen, setup is done, and now we are not -> Violation
                    if (this.isFullScreen && !isNowFullScreen && this.isSetupComplete) {
                        const evidence = this.captureViolationEvidence();
                        this.handleViolation('fullscreen_exit', false, evidence);
                    }
                    
                    this.isFullScreen = isNowFullScreen;
                },

                triggerFullScreen() {
                    document.documentElement.requestFullscreen().then(() => {
                        // Attempt to lock system keys (Chrome/Edge only)
                        if (navigator.keyboard && navigator.keyboard.lock) {
                            navigator.keyboard.lock();
                        }
                    }).catch(err => {
                        console.error(`Error attempting to enable full-screen mode: ${err.message} (${err.name})`);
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
                            ? this.tryNativeMobileScreenCapture()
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
                                this.screenStreamMode = 'display-media';

                                await this.attachCaptureStreams();

                                this.setupScreenStreamMonitor();
                                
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

                    if (!this.isFullScreen && !this.isMobileDevice) {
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
                    this.showViolationWarning = false;
                    this.showSubmitConfirmation = false;
                    this.isHandlingViolation = false;

                    if (this.snapshotBufferTimer) {
                        clearInterval(this.snapshotBufferTimer);
                        this.snapshotBufferTimer = null;
                    }

                    this.stopScreenShareResources();

                    document.getElementById('autoSubmitForm').submit();
                },

                formatTime(seconds) {
                    const h = Math.floor(seconds / 3600);
                    const m = Math.floor((seconds % 3600) / 60);
                    const s = Math.floor(seconds % 60);
                    return `${h.toString().padStart(2, '0')}:${m.toString().padStart(2, '0')}:${s.toString().padStart(2, '0')}`;
                },

                nextQuestion() { if (this.currentIndex < this.questions.length - 1) this.currentIndex++; },
                prevQuestion() { if (this.currentIndex > 0) this.currentIndex--; },
                clearSelection() { delete this.answers[this.currentQuestion.id]; },
                
                markForReview() {
                    const id = this.currentQuestion.id;
                    if (this.reviewList.includes(id)) this.reviewList = this.reviewList.filter(i => i !== id);
                    else this.reviewList.push(id);
                },
                isMarkedForReview(id) { return this.reviewList.includes(id); },

                getPaletteClass(index, id) {
                    if (this.currentIndex === index) return 'bg-blue-600 text-white border-blue-600 shadow-md ring-2 ring-blue-200';
                    if (this.answers[id]) return 'bg-green-500 text-white border-green-600';
                    if (this.reviewList.includes(id)) return 'bg-yellow-50 text-yellow-700 border-yellow-400';
                    return 'bg-white text-gray-700 border-gray-300 hover:bg-gray-50';
                },

                // WebRTC / LiveKit proctoring
                async initLiveKit() {
                    if (!window.LIVEKIT?.enabled || typeof LivekitClient === 'undefined') {
                        this.initSignaling();
                        return;
                    }

                    try {
                        const res = await fetch(window.LIVEKIT.token_url);
                        if (!res.ok) {
                            throw new Error('LiveKit token unavailable');
                        }

                        const data = await res.json();
                        const { Room, Track } = LivekitClient;

                        this.livekitRoom = new Room();
                        await this.livekitRoom.connect(data.url, data.token);

                        if (this.mediaStream) {
                            for (const track of this.mediaStream.getTracks()) {
                                await this.livekitRoom.localParticipant.publishTrack(track, {
                                    name: track.kind === 'video' ? 'camera' : 'microphone',
                                    source: track.kind === 'video' ? Track.Source.Camera : Track.Source.Microphone,
                                });
                            }
                        }

                        if (this.screenStream) {
                            for (const track of this.screenStream.getVideoTracks()) {
                                await this.livekitRoom.localParticipant.publishTrack(track, {
                                    name: 'screen',
                                    source: Track.Source.ScreenShare,
                                });
                            }
                        }

                        console.log('LiveKit publisher connected:', data.room);
                    } catch (err) {
                        console.warn('LiveKit failed, falling back to legacy signaling', err);
                        if (this.livekitRoom) {
                            this.livekitRoom.disconnect();
                            this.livekitRoom = null;
                        }
                        this.initSignaling();
                    }
                },

                initSignaling() {
                    // Poll for signals from viewers (new requests, answers, ICE)
                    setInterval(() => this.pollSignals(), 3000);
                },

                async pollSignals() {
                    const res = await fetch('{{ route("student.exams.pollSignals", $attempt->id) }}');
                    const signals = await res.json();

                    for (const signal of signals) {
                        switch(signal.type) {
                            case 'new_viewer':
                                await this.handleNewViewer(signal.stream_id);
                                break;
                            case 'answer':
                                await this.handleAnswer(signal.stream_id, signal.payload);
                                break;
                            case 'viewer_ice':
                                this.handleViewerIce(signal.stream_id, signal.payload);
                                break;
                        }
                    }
                },

                async handleNewViewer(streamId) {
                    if (this.peerConnections[streamId] || !this.mediaStream) return;
                    console.log('New viewer requested stream. ID:', streamId);
                    
                    const config = { iceServers: [{ urls: 'stun:stun.l.google.com:19302' }] };
                    const pc = new RTCPeerConnection(config);
                    this.peerConnections[streamId] = pc;

                    pc.onicecandidate = (event) => {
                        if (event.candidate) {
                            this.sendStudentSignal(streamId, 'student_ice', JSON.stringify(event.candidate));
                        }
                    };

                    pc.onconnectionstatechange = () => {
                        if (pc.connectionState === 'disconnected' || pc.connectionState === 'closed' || pc.connectionState === 'failed') {
                            pc.close();
                            delete this.peerConnections[streamId];
                        }
                    };

                    // Add all media tracks to the new peer connection
                    this.mediaStream.getTracks().forEach(track => pc.addTrack(track, this.mediaStream));
                    if (this.screenStream) {
                        this.screenStream.getTracks().forEach(track => pc.addTrack(track, this.screenStream));
                    }

                    const offer = await pc.createOffer();
                    await pc.setLocalDescription(offer);

                    await this.sendStudentSignal(streamId, 'offer', JSON.stringify(pc.localDescription));
                },

                async handleAnswer(streamId, answerPayload) {
                    const pc = this.peerConnections[streamId];
                    if (pc && !pc.currentRemoteDescription) {
                        console.log('Received answer from viewer:', streamId);
                        await pc.setRemoteDescription(new RTCSessionDescription(JSON.parse(answerPayload)));
                    }
                },

                handleViewerIce(streamId, icePayload) {
                    const pc = this.peerConnections[streamId];
                    if (pc) {
                        icePayload.split('||').forEach(candidateStr => {
                            if (candidateStr) {
                                pc.addIceCandidate(new RTCIceCandidate(JSON.parse(candidateStr))).catch(e => console.error("ICE Add Error:", e));
                            }
                        });
                    }
                },

                sendStudentSignal(streamId, type, payload) {
                    return fetch('{{ route("student.exams.signal", $attempt->id) }}', {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                                body: JSON.stringify({
                                    stream_id: streamId,
                                    type: type,
                                    payload: payload
                                })
                            });
                }
            }
        }
    </script>
    @endif
</body>
</html>
