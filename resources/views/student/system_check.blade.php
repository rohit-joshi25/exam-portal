@extends('layouts.student')

@section('title', 'System Compatibility Check')

@section('content')
<div class="mx-auto max-w-7xl space-y-8" x-data="systemCheck()">
    {{-- Hero --}}
    <div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-blue-900 p-6 text-white shadow-xl sm:p-8">
        <div class="absolute inset-0 bg-[radial-gradient(circle_at_top_right,rgba(96,165,250,0.18),transparent_42%)]"></div>
        <div class="relative z-10 flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
            <div class="max-w-2xl">
                <div class="mb-3 inline-flex items-center gap-2 rounded-full border border-white/10 bg-white/10 px-3 py-1 text-xs font-semibold uppercase tracking-[0.2em] text-blue-100">
                    <i class="bi bi-cpu"></i>
                    Pre-Exam Diagnostics
                </div>
                <h1 class="text-2xl font-black tracking-tight sm:text-3xl md:text-4xl">System Compatibility Check</h1>
                <p class="mt-3 text-sm leading-relaxed text-blue-100/90 sm:text-base">
                    Verify your browser, screen, internet, camera, and microphone before joining a proctored exam. Run this check at least once on the same device you will use on exam day.
                </p>
            </div>

            <div class="grid grid-cols-3 gap-2 sm:gap-4">
                <div class="rounded-2xl border border-white/10 bg-white/10 px-2 py-3 backdrop-blur-sm sm:px-4">
                    <p class="text-[10px] font-semibold uppercase tracking-wide text-blue-200/80">Checks</p>
                    <p class="mt-1 text-xl font-bold sm:text-2xl" x-text="totalChecks"></p>
                </div>
                <div class="rounded-2xl border border-white/10 bg-white/10 px-2 py-3 backdrop-blur-sm sm:px-4">
                    <p class="text-[10px] font-semibold uppercase tracking-wide text-emerald-200/80">Passed</p>
                    <p class="mt-1 text-xl font-bold text-emerald-300 sm:text-2xl" x-text="passedCount"></p>
                </div>
                <div class="rounded-2xl border border-white/10 bg-white/10 px-2 py-3 backdrop-blur-sm sm:px-4">
                    <p class="text-[10px] font-semibold uppercase tracking-wide text-rose-200/80">Issues</p>
                    <p class="mt-1 text-xl font-bold text-rose-300 sm:text-2xl" x-text="failedCount"></p>
                </div>
            </div>
        </div>
        <div class="pointer-events-none absolute -bottom-8 right-4 opacity-[0.07]">
            <i class="bi bi-pc-display-horizontal text-[9rem]"></i>
        </div>
    </div>

    {{-- Status banners --}}
    <div x-show="overallStatus === 'ready'" x-cloak
        class="flex items-start gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm text-emerald-900">
        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-100 text-emerald-600">
            <i class="bi bi-check-circle-fill text-lg"></i>
        </div>
        <div>
            <p class="font-semibold">Your system is exam-ready</p>
            <p class="mt-1 text-emerald-800/80">All diagnostics passed. You can proceed to your scheduled exams with confidence.</p>
        </div>
    </div>

    <div x-show="overallStatus === 'issues'" x-cloak
        class="flex items-start gap-3 rounded-2xl border border-rose-200 bg-rose-50 px-5 py-4 text-sm text-rose-900">
        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-rose-100 text-rose-600">
            <i class="bi bi-exclamation-triangle-fill text-lg"></i>
        </div>
        <div>
            <p class="font-semibold">Some checks need attention</p>
            <p class="mt-1 text-rose-800/80">Fix the failed items below, then run the check again. Camera and microphone permissions are required for proctored exams.</p>
        </div>
    </div>

    <div class="grid gap-6 xl:grid-cols-[minmax(0,1.2fr)_minmax(260px,0.8fr)]">
        {{-- Left: diagnostic cards --}}
        <div class="space-y-6">
            <section class="overflow-hidden rounded-3xl border border-gray-100 bg-white shadow-sm ring-1 ring-gray-50">
                <div class="flex flex-col gap-4 border-b border-gray-100 bg-gradient-to-r from-slate-50 via-white to-white px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                    <div class="flex items-center gap-3">
                        <div class="flex h-11 w-11 items-center justify-center rounded-2xl bg-indigo-600 text-white shadow-lg shadow-indigo-200">
                            <i class="bi bi-list-check text-lg"></i>
                        </div>
                        <div>
                            <h2 class="text-lg font-bold text-gray-900">Diagnostic Checklist</h2>
                            <p class="text-sm text-gray-500" x-text="statusMessage"></p>
                        </div>
                    </div>

                    <button @click="runChecks()"
                        :disabled="isRunning"
                        class="inline-flex w-full items-center justify-center gap-2 rounded-xl px-5 py-3 text-sm font-semibold text-white shadow-md transition-all disabled:cursor-not-allowed disabled:opacity-60 sm:w-auto"
                        :class="isRunning ? 'bg-slate-400' : 'bg-gradient-to-r from-indigo-600 to-blue-600 hover:from-indigo-700 hover:to-blue-700 hover:shadow-lg'">
                        <i class="bi text-base" :class="isRunning ? 'bi-arrow-repeat animate-spin' : 'bi-play-circle-fill'"></i>
                        <span x-text="isRunning ? 'Running Diagnostics...' : (hasRun ? 'Run Again' : 'Start System Check')"></span>
                    </button>
                </div>

                <div x-show="isRunning" x-cloak class="border-b border-gray-100 bg-indigo-50/60 px-5 py-4 sm:px-6">
                    <div class="mb-2 flex items-center justify-between text-xs font-semibold uppercase tracking-wide text-indigo-700">
                        <span>Progress</span>
                        <span x-text="`${progressPercentage}%`"></span>
                    </div>
                    <div class="h-2.5 overflow-hidden rounded-full bg-indigo-100">
                        <div class="h-full rounded-full bg-gradient-to-r from-indigo-500 to-blue-500 transition-all duration-500 ease-out"
                            :style="`width: ${progressPercentage}%`"></div>
                    </div>
                </div>

                <div class="p-5 sm:p-6">
                    <div x-show="!hasRun && !isRunning" class="mb-6 rounded-2xl border border-dashed border-gray-200 bg-gray-50/80 px-5 py-8 text-center">
                        <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-2xl bg-white text-3xl text-indigo-500 shadow-sm ring-1 ring-gray-100">
                            <i class="bi bi-shield-check"></i>
                        </div>
                        <h3 class="text-lg font-bold text-gray-900">Ready when you are</h3>
                        <p class="mx-auto mt-2 max-w-md text-sm text-gray-500">
                            Click <strong>Start System Check</strong> to scan your device. You may be asked to allow camera and microphone access in your browser.
                        </p>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <template x-for="(check, key) in checks" :key="key">
                            <div class="relative overflow-hidden rounded-2xl border p-4 transition-all duration-300"
                                :class="getCardClass(check.status)">
                                <div class="absolute inset-y-0 left-0 w-1 rounded-l-2xl"
                                    :class="{
                                        'bg-emerald-500': check.status === 'pass',
                                        'bg-rose-500': check.status === 'fail',
                                        'bg-indigo-500 animate-pulse': check.status === 'running',
                                        'bg-gray-200': check.status === 'pending'
                                    }"></div>

                                <div class="flex items-start justify-between gap-3 pl-2">
                                    <div class="flex items-start gap-3">
                                        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-lg transition-colors"
                                            :class="{
                                                'bg-emerald-100 text-emerald-600': check.status === 'pass',
                                                'bg-rose-100 text-rose-600': check.status === 'fail',
                                                'bg-indigo-100 text-indigo-600': check.status === 'running',
                                                'bg-gray-100 text-gray-500': check.status === 'pending'
                                            }">
                                            <i class="bi" :class="getIcon(key, check.status)"></i>
                                        </div>
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-2">
                                                <span class="text-[10px] font-bold uppercase tracking-wider text-gray-400" x-text="String(getCheckOrder(key)).padStart(2, '0')"></span>
                                                <h3 class="font-semibold text-gray-900" x-text="check.label"></h3>
                                            </div>
                                            <p class="mt-1 text-sm leading-relaxed"
                                                :class="{
                                                    'text-emerald-700': check.status === 'pass',
                                                    'text-rose-700': check.status === 'fail',
                                                    'text-indigo-700': check.status === 'running',
                                                    'text-gray-500': check.status === 'pending'
                                                }"
                                                x-html="check.message"></p>
                                        </div>
                                    </div>

                                    <span class="shrink-0 rounded-full px-2.5 py-1 text-[11px] font-semibold uppercase tracking-wide"
                                        :class="{
                                            'bg-emerald-100 text-emerald-700': check.status === 'pass',
                                            'bg-rose-100 text-rose-700': check.status === 'fail',
                                            'bg-indigo-100 text-indigo-700': check.status === 'running',
                                            'bg-gray-100 text-gray-600': check.status === 'pending'
                                        }"
                                        x-text="getStatusLabel(check.status)"></span>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </section>

            {{-- Tips --}}
            <section class="rounded-3xl border border-gray-100 bg-white p-5 shadow-sm sm:p-6">
                <h3 class="flex items-center gap-2 text-base font-bold text-gray-900">
                    <i class="bi bi-lightbulb text-amber-500"></i>
                    Before your exam
                </h3>
                <ul class="mt-4 grid gap-3 sm:grid-cols-2">
                    <li class="flex items-start gap-3 rounded-2xl bg-gray-50 px-4 py-3 text-sm text-gray-600">
                        <i class="bi bi-browser-chrome mt-0.5 text-indigo-500"></i>
                        Use Chrome or Firefox on a laptop or desktop for best results.
                    </li>
                    <li class="flex items-start gap-3 rounded-2xl bg-gray-50 px-4 py-3 text-sm text-gray-600">
                        <i class="bi bi-wifi mt-0.5 text-indigo-500"></i>
                        Sit close to a stable internet connection and avoid switching networks.
                    </li>
                    <li class="flex items-start gap-3 rounded-2xl bg-gray-50 px-4 py-3 text-sm text-gray-600">
                        <i class="bi bi-webcam mt-0.5 text-indigo-500"></i>
                        Keep your webcam unobstructed and close other apps using the camera.
                    </li>
                    <li class="flex items-start gap-3 rounded-2xl bg-gray-50 px-4 py-3 text-sm text-gray-600">
                        <i class="bi bi-volume-up mt-0.5 text-indigo-500"></i>
                        Use a quiet room and test your microphone before the exam starts.
                    </li>
                </ul>
            </section>
        </div>

        {{-- Right: summary sidebar --}}
        <div class="space-y-6 xl:sticky xl:top-6 xl:self-start">
            <section class="overflow-hidden rounded-3xl border border-gray-100 bg-white shadow-sm">
                <div class="border-b border-gray-100 bg-gradient-to-br from-indigo-50 to-white px-6 py-5 text-center">
                    <p class="text-xs font-semibold uppercase tracking-[0.2em] text-indigo-600">Readiness Score</p>

                    <div class="relative mx-auto mt-4 flex h-40 w-40 items-center justify-center">
                        <svg class="h-full w-full -rotate-90" viewBox="0 0 120 120">
                            <circle cx="60" cy="60" r="52" fill="none" stroke="#e5e7eb" stroke-width="10"></circle>
                            <circle cx="60" cy="60" r="52" fill="none" stroke="url(#readinessGradient)" stroke-width="10"
                                stroke-linecap="round"
                                :stroke-dasharray="`${readinessScore * 3.27} 999`"
                                class="transition-all duration-700 ease-out"></circle>
                            <defs>
                                <linearGradient id="readinessGradient" x1="0%" y1="0%" x2="100%" y2="0%">
                                    <stop offset="0%" stop-color="#4f46e5"></stop>
                                    <stop offset="100%" stop-color="#2563eb"></stop>
                                </linearGradient>
                            </defs>
                        </svg>
                        <div class="absolute inset-0 flex flex-col items-center justify-center">
                            <span class="text-4xl font-black text-gray-900" x-text="`${readinessScore}%`"></span>
                            <span class="mt-1 text-xs font-semibold uppercase tracking-wide text-gray-400" x-text="readinessLabel"></span>
                        </div>
                    </div>
                </div>

                <div class="space-y-3 p-6">
                    <div class="flex items-center justify-between rounded-xl bg-gray-50 px-4 py-3 text-sm">
                        <span class="text-gray-500">Status</span>
                        <span class="font-semibold capitalize text-gray-900" x-text="overallStatusLabel"></span>
                    </div>
                    <div class="flex items-center justify-between rounded-xl bg-gray-50 px-4 py-3 text-sm">
                        <span class="text-gray-500">Completed</span>
                        <span class="font-semibold text-gray-900" x-text="`${passedCount + failedCount} / ${totalChecks}`"></span>
                    </div>
                    <div class="flex items-center justify-between rounded-xl bg-gray-50 px-4 py-3 text-sm">
                        <span class="text-gray-500">Recommended browser</span>
                        <span class="font-semibold text-gray-900">Chrome / Firefox</span>
                    </div>

                    @if(Route::has('student.exams.index'))
                    <a href="{{ route('student.exams.index') }}"
                        class="mt-2 flex items-center justify-center gap-2 rounded-xl border border-indigo-100 bg-indigo-50 px-4 py-3 text-sm font-semibold text-indigo-700 transition hover:bg-indigo-100">
                        <i class="bi bi-journal-text"></i>
                        Go to My Exams
                    </a>
                    @endif
                </div>
            </section>

            {{-- Webcam preview --}}
            <section x-show="checks.camera.status === 'pass'" x-cloak
                class="overflow-hidden rounded-3xl border border-gray-100 bg-white shadow-sm">
                <div class="flex items-center justify-between border-b border-gray-100 px-5 py-4">
                    <div>
                        <h3 class="font-bold text-gray-900">Webcam Preview</h3>
                        <p class="text-xs text-gray-500">Live feed from your camera</p>
                    </div>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-rose-100 px-2.5 py-1 text-[11px] font-bold uppercase tracking-wide text-rose-700">
                        <span class="h-2 w-2 animate-pulse rounded-full bg-rose-500"></span>
                        Live
                    </span>
                </div>
                <div class="p-5">
                    <div class="overflow-hidden rounded-2xl border-2 border-gray-200 bg-black shadow-inner">
                        <video x-ref="cameraPreview" autoplay playsinline muted
                            class="aspect-video w-full object-cover [transform:scaleX(-1)]"></video>
                    </div>
                    <p class="mt-3 text-xs leading-relaxed text-gray-500">
                        If the preview is black, close other apps using your camera and run the check again.
                    </p>
                </div>
            </section>

            <section class="rounded-3xl border border-amber-100 bg-amber-50/80 p-5">
                <h3 class="flex items-center gap-2 text-sm font-bold text-amber-900">
                    <i class="bi bi-info-circle-fill"></i>
                    Permission help
                </h3>
                <p class="mt-2 text-sm leading-relaxed text-amber-900/80">
                    If camera or mic fails, click the lock icon in your browser address bar and set both to <strong>Allow</strong>, then refresh this page.
                </p>
            </section>
        </div>
    </div>
</div>

<script>
function systemCheck() {
    return {
        stream: null,
        isRunning: false,
        hasRun: false,
        statusMessage: 'Run the diagnostics to verify your device is ready for online exams.',
        progressPercentage: 0,
        completedChecks: 0,
        checks: {
            browser: { label: 'Browser Compatibility', status: 'pending', message: 'Waiting to be checked...' },
            resolution: { label: 'Screen Resolution', status: 'pending', message: 'Waiting to be checked...' },
            connection: { label: 'Internet Connection', status: 'pending', message: 'Waiting to be checked...' },
            mouse: { label: 'Mouse / Cursor', status: 'pending', message: 'Waiting to be checked...' },
            camera: { label: 'Webcam Access', status: 'pending', message: 'Waiting to be checked...' },
            microphone: { label: 'Microphone Access', status: 'pending', message: 'Waiting to be checked...' },
        },

        get totalChecks() {
            return Object.keys(this.checks).length;
        },

        get passedCount() {
            return Object.values(this.checks).filter(check => check.status === 'pass').length;
        },

        get failedCount() {
            return Object.values(this.checks).filter(check => check.status === 'fail').length;
        },

        get readinessScore() {
            if (!this.hasRun && !this.isRunning) {
                return 0;
            }
            return Math.round((this.passedCount / this.totalChecks) * 100);
        },

        get readinessLabel() {
            if (this.isRunning) return 'Checking';
            if (!this.hasRun) return 'Not started';
            if (this.readinessScore === 100) return 'Exam ready';
            if (this.readinessScore >= 70) return 'Almost ready';
            return 'Needs fixes';
        },

        get overallStatus() {
            if (this.isRunning) return 'running';
            if (!this.hasRun) return 'idle';
            if (this.failedCount > 0) return 'issues';
            if (this.passedCount === this.totalChecks) return 'ready';
            return 'idle';
        },

        get overallStatusLabel() {
            const labels = {
                idle: 'Not started',
                running: 'In progress',
                ready: 'Exam ready',
                issues: 'Action required',
            };
            return labels[this.overallStatus] || 'Unknown';
        },

        getIcon(key, status) {
            if (status === 'running') return 'bi-arrow-repeat animate-spin';
            const icons = {
                browser: 'bi-globe2',
                resolution: 'bi-display',
                connection: 'bi-wifi',
                mouse: 'bi-mouse',
                camera: 'bi-webcam',
                microphone: 'bi-mic',
            };
            return icons[key] || 'bi-gear';
        },

        getStatusLabel(status) {
            const labels = {
                pass: 'Pass',
                fail: 'Fail',
                running: 'Running',
                pending: 'Pending',
            };
            return labels[status] || status;
        },

        getCheckOrder(key) {
            const order = ['browser', 'resolution', 'connection', 'mouse', 'camera', 'microphone'];
            const index = order.indexOf(key);
            return index >= 0 ? index + 1 : 0;
        },

        getCardClass(status) {
            const classes = {
                pass: 'border-emerald-100 bg-emerald-50/40 shadow-sm',
                fail: 'border-rose-100 bg-rose-50/50 shadow-sm',
                running: 'border-indigo-200 bg-indigo-50/60 shadow-sm ring-2 ring-indigo-100',
                pending: 'border-gray-100 bg-white',
            };
            return classes[status] || classes.pending;
        },

        init() {
            this.$watch('checks.camera.status', (status) => {
                if (status === 'pass') {
                    this.$nextTick(() => this.attachCameraPreview());
                }
            });
        },

        stopAllStreams() {
            const videoEl = this.$refs.cameraPreview;
            if (videoEl) {
                videoEl.onloadedmetadata = null;
                videoEl.srcObject = null;
            }

            if (this.stream) {
                this.stream.getTracks().forEach(track => track.stop());
                this.stream = null;
            }
        },

        attachCameraPreview() {
            if (!this.stream || this.checks.camera.status !== 'pass') {
                return;
            }

            const videoEl = this.$refs.cameraPreview;
            if (!videoEl) {
                return;
            }

            const videoTracks = this.stream.getVideoTracks();
            if (!videoTracks.length) {
                return;
            }

            const previewStream = new MediaStream(videoTracks);
            videoEl.srcObject = previewStream;

            const playPreview = () => {
                videoEl.play().catch((error) => console.error('Camera preview play failed:', error));
            };

            if (videoEl.readyState >= HTMLMediaElement.HAVE_CURRENT_DATA) {
                playPreview();
            } else {
                videoEl.onloadedmetadata = playPreview;
            }
        },

        async runChecks() {
            this.isRunning = true;
            this.hasRun = true;
            this.statusMessage = 'Diagnostics in progress... Please wait.';
            this.progressPercentage = 0;
            this.completedChecks = 0;
            this.stopAllStreams();

            Object.keys(this.checks).forEach(k => {
                this.checks[k].status = 'pending';
                this.checks[k].message = 'Waiting to be checked...';
            });

            try {
                this.updateStatus('browser', 'running', 'Checking browser...');
                await new Promise(r => setTimeout(r, 300));
                const isChrome = /Chrome/.test(navigator.userAgent) && /Google Inc/.test(navigator.vendor);
                const isFirefox = /Firefox/.test(navigator.userAgent);
                if (isChrome || isFirefox) {
                    this.updateStatus('browser', 'pass', 'Supported browser detected (Chrome/Firefox).');
                } else {
                    this.updateStatus('browser', 'pass', 'Browser seems compatible, but Chrome or Firefox is recommended.');
                }

                this.updateStatus('resolution', 'running', 'Checking resolution...');
                await new Promise(r => setTimeout(r, 300));
                const width = window.screen.width;
                const height = window.screen.height;
                if (width >= 1024) {
                    this.updateStatus('resolution', 'pass', `Resolution: <b>${width}×${height}</b> — suitable for exams.`);
                } else {
                    this.updateStatus('resolution', 'fail', `Resolution: <b>${width}×${height}</b> — desktop or larger screen recommended.`);
                }

                this.updateStatus('connection', 'running', 'Pinging server...');
                const start = Date.now();
                try {
                    await fetch('{{ route("welcome") }}', { method: 'HEAD', cache: 'no-store', mode: 'no-cors' });
                    const latency = Date.now() - start;
                    const latencyLabel = latency < 200 ? 'excellent' : (latency < 500 ? 'good' : 'slow');
                    this.updateStatus('connection', 'pass', `Connection stable — latency <b>${latency}ms</b> (${latencyLabel}).`);
                } catch (e) {
                    this.updateStatus('connection', 'fail', 'Could not reach server. Check your internet connection.');
                }

                this.updateStatus('mouse', 'running', 'Detecting input device...');
                await new Promise(r => setTimeout(r, 300));
                const hasFinePointer = window.matchMedia('(pointer: fine)').matches;
                this.updateStatus('mouse', 'pass', hasFinePointer ? 'Mouse or trackpad detected.' : 'Touch input detected — mouse recommended for exams.');

                this.updateStatus('camera', 'running', 'Requesting camera access...');
                this.updateStatus('microphone', 'running', 'Requesting microphone access...');

                try {
                    if (!navigator.mediaDevices?.getUserMedia) {
                        throw new Error('MediaDevicesUnavailable');
                    }

                    this.stream = await navigator.mediaDevices.getUserMedia({
                        video: { facingMode: 'user', width: { ideal: 640 }, height: { ideal: 480 } },
                        audio: true,
                    });

                    const hasVideo = this.stream.getVideoTracks().some(track => track.readyState === 'live');
                    if (!hasVideo) {
                        this.updateStatus('camera', 'fail', 'Permission granted but no video feed detected.');
                    } else {
                        this.updateStatus('camera', 'pass', 'Webcam access granted and working.');
                        await this.$nextTick();
                        this.attachCameraPreview();
                    }

                    const hasAudio = this.stream.getAudioTracks().some(track => track.readyState === 'live');
                    if (hasAudio) {
                        this.updateStatus('microphone', 'pass', 'Microphone access granted and working.');
                    } else {
                        this.updateStatus('microphone', 'fail', 'Microphone not found or unavailable.');
                    }

                } catch (err) {
                    console.error('Media Error:', err);
                    if (err.message === 'MediaDevicesUnavailable') {
                        this.updateStatus('camera', 'fail', 'Your browser does not support camera access.');
                        this.updateStatus('microphone', 'fail', 'Your browser does not support microphone access.');
                    } else if (err.name === 'NotAllowedError' || err.name === 'PermissionDeniedError') {
                        this.updateStatus('camera', 'fail', 'Permission denied — allow camera in browser settings.');
                        this.updateStatus('microphone', 'fail', 'Permission denied — allow microphone in browser settings.');
                    } else {
                        this.updateStatus('camera', 'fail', 'Webcam not found or unavailable.');
                        this.updateStatus('microphone', 'fail', 'Microphone not found or unavailable.');
                    }
                }

                if (this.checks.camera.status === 'pass') {
                    await this.$nextTick();
                    requestAnimationFrame(() => this.attachCameraPreview());
                }

                const allPassed = Object.values(this.checks).every(c => c.status === 'pass');
                this.statusMessage = allPassed
                    ? 'All checks passed — your system is ready for proctored exams.'
                    : 'Review failed checks above, fix the issues, and run the test again.';

            } catch (e) {
                console.error('System Check Error:', e);
                this.statusMessage = 'An unexpected error occurred during the check.';
            } finally {
                this.isRunning = false;
            }
        },

        updateStatus(key, status, msg) {
            if (!this.checks[key]) return;

            this.checks[key].status = status;
            this.checks[key].message = msg;

            if (status === 'pass' || status === 'fail') {
                this.completedChecks++;
                this.progressPercentage = Math.round((this.completedChecks / this.totalChecks) * 100);
            }
        },
    };
}
</script>
@endsection
