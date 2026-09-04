@extends('layouts.superadmin')

@section('title', 'Live Monitor: ' . $exam->title)

@section('content')
<div class="h-[calc(100vh-140px)] flex flex-col" x-data="monitorApp()">

        <!-- Header -->
        <div class="flex justify-between items-center mb-4 shrink-0">
            <div>
                <h1 class="text-2xl font-bold text-gray-800">Live Monitor</h1>
                <p class="text-sm text-gray-500">{{ $exam->title }} | Class {{ $exam->class }} | <span
                        class="font-semibold">{{ $exam->school->name }}</span></p>
            </div>
            <div class="flex gap-3 items-center">
                <div class="px-4 py-2 bg-white rounded-lg shadow-sm border text-sm">
                    <span class="text-gray-500">Exam</span>
                    <span class="ml-2 font-semibold text-gray-800" x-text="countdownLabel">—</span>
                </div>
                <a href="{{ route('superadmin.exams.monitor-blocks.index', $exam->id) }}"
                    class="px-4 py-2 bg-white text-gray-700 rounded-lg border border-gray-300 hover:bg-gray-50">Manage Blocks</a>
                <div class="px-4 py-2 bg-white rounded-lg shadow-sm border flex items-center gap-2">
                    <div class="w-3 h-3 rounded-full bg-green-500 animate-pulse"></div>
                    <span class="text-sm font-medium">Live</span>
                </div>
                <a href="{{ route('superadmin.exams.index') }}"
                    class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200">Exit</a>
            </div>
        </div>

    <div class="mb-4 grid grid-cols-3 gap-3 shrink-0">
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3">
            <p class="text-xs font-semibold uppercase tracking-wide text-emerald-700">Started</p>
            <p class="mt-1 text-2xl font-bold text-emerald-800" x-text="startedCount">0</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white px-4 py-3">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Not started</p>
            <p class="mt-1 text-2xl font-bold text-slate-800" x-text="notStartedCount">0</p>
        </div>
        <div class="rounded-xl border border-blue-200 bg-blue-50 px-4 py-3">
            <p class="text-xs font-semibold uppercase tracking-wide text-blue-700">Submitted</p>
            <p class="mt-1 text-2xl font-bold text-blue-800" x-text="submittedCount">0</p>
        </div>
    </div>

    <!-- Grid -->
    <div class="flex-1 overflow-y-auto bg-gray-100 p-4 rounded-xl border border-gray-200">
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6">

                <template x-for="student in students" :key="student.id">
                    <div x-data="studentCard(student.attempt_id)"
                        class="bg-white rounded-xl shadow-sm border p-5 flex flex-col gap-4 transition-all"
                        :class="{
                            'border-red-500 ring-1 ring-red-200': student.violation_count > maxViolations || student
                                .status === 'terminated',
                            'border-yellow-400': student.is_idle && student.status === 'in_progress',
                            'opacity-75': student.status === 'submitted',
                            'ring-2 ring-green-500 bg-green-50': audioActive
                        }">

                    <!-- Header -->
                    <div class="flex items-start justify-between">
                        <div class="flex items-center gap-4">
                            <!-- Video / Photo Area -->
                            <div
                                class="w-16 h-16 rounded-full bg-gray-100 overflow-hidden border border-gray-200 relative shrink-0">
                                <!-- Static Photo -->
                                <div x-show="!streaming" class="w-full h-full">
                                    <template x-if="student.photo_url">
                                        <img :src="student.photo_url" class="w-full h-full object-cover">
                                    </template>
                                    <template x-if="!student.photo_url">
                                        <div class="w-full h-full flex items-center justify-center text-gray-500 font-bold text-xl"
                                            x-text="student.student_name.charAt(0)"></div>
                                    </template>
                                </div>

                                <!-- Live Video Mini Preview (Optional, or just indicator) -->
                                <div x-show="streaming"
                                    class="absolute inset-0 bg-black flex items-center justify-center">
                                    <i class="bi bi-camera-video-fill text-white animate-pulse"></i>
                                </div>
                            </div>

                                <div>
                                    <div class="font-bold text-gray-800 text-lg truncate w-48 flex items-center gap-2">
                                        <span x-text="student.student_name"></span>
                                        <i class="bi bi-mic-fill"
                                        :class="audioActive ? 'text-green-600' : 'text-gray-400'"
                                        title="Microphone"></i>
                                    </div>
                                    <div class="text-sm text-gray-500" x-text="student.admission_number"></div>
                                    <div class="text-xs font-mono mt-1 text-gray-400">
                                        Attempt: <span x-text="student.attempt_id ?? 'Not started'"></span>
                                    </div>
                                </div>
                            </div>
                            <div class="flex flex-col items-end gap-2 shrink-0">
                            <span class="px-2 py-1 rounded text-xs font-bold uppercase"
                                :class="{
                                    'bg-green-100 text-green-700': student.status === 'in_progress',
                                    'bg-blue-100 text-blue-700': student.status === 'submitted',
                                    'bg-red-100 text-red-700': student.status === 'terminated' || student
                                        .status === 'expired',
                                    'bg-gray-100 text-gray-700': student.status === 'not_started'
                                }"
                                x-text="student.status.replace('_', ' ')"></span>
                            <button type="button" @click="toggleCamera(student.attempt_id)"
                                class="py-1.5 px-3 rounded text-sm font-medium transition-colors flex items-center justify-center gap-1"
                                :disabled="!student.attempt_id"
                                :class="streaming ? 'bg-gray-800 text-white hover:bg-gray-900' :
                                    (student.attempt_id ? 'bg-indigo-600 text-white hover:bg-indigo-700' : 'bg-gray-200 text-gray-500 cursor-not-allowed')">
                                <i class="bi" :class="streaming ? 'bi-eye-slash' : 'bi-camera-video'"></i>
                                <span x-text="streaming ? 'Close' : (student.attempt_id ? 'Watch' : 'Awaiting')"></span>
                            </button>
                            </div>
                        </div>

                    <!-- Live feed: camera + screen together (PiP / modes) + big view -->
                    <div x-show="streaming" x-transition class="space-y-2">
                        <div class="relative w-full bg-black rounded-lg overflow-hidden aspect-video border border-gray-800">
                            <video x-ref="screen" autoplay playsinline muted
                                class="absolute inset-0 h-full w-full object-contain transition-opacity"
                                :class="(!hasScreen || layoutMode === 'camera') ? 'opacity-0 z-0' : 'opacity-100 z-10'"></video>
                            <video x-ref="video" autoplay playsinline muted
                                class="object-cover transition-all"
                                :class="(layoutMode === 'split' && hasScreen)
                                    ? 'absolute bottom-2 right-2 z-20 h-[30%] w-[32%] rounded-md border-2 border-white/90 shadow-lg object-cover'
                                    : (layoutMode === 'screen' && hasScreen)
                                        ? 'absolute inset-0 opacity-0 pointer-events-none'
                                        : 'absolute inset-0 z-10 h-full w-full object-contain'"></video>
                        <audio x-ref="audio" autoplay playsinline></audio>

                        <div x-show="loading"
                                class="absolute inset-0 z-30 flex items-center justify-center bg-black/50 text-white text-xs">
                            <i class="bi bi-arrow-repeat animate-spin mr-2"></i> Connecting...
                        </div>

                            <button type="button" @click="toggleCamera(student.attempt_id)"
                                class="absolute top-2 right-2 z-30 rounded bg-red-600/80 p-1 text-xs text-white hover:bg-red-600"
                                title="Close stream">
                                <i class="bi bi-x-lg"></i>
                            </button>
                            <button type="button" @click="openExpand()"
                                class="absolute top-2 left-2 z-30 rounded bg-indigo-600/90 px-2.5 py-1.5 text-xs font-semibold text-white hover:bg-indigo-500 shadow"
                                title="Full screen big view">
                                <i class="bi bi-arrows-fullscreen mr-1"></i> Big view
                            </button>
                            <div class="absolute bottom-2 left-2 z-30 flex flex-wrap gap-1" x-show="hasScreen">
                                <button type="button" @click="layoutMode = 'split'"
                                    class="rounded px-2 py-1 text-[11px] font-medium"
                                    :class="layoutMode === 'split' ? 'bg-indigo-600 text-white' : 'bg-gray-800/80 text-white hover:bg-gray-700'">
                                    Both
                                </button>
                                <button type="button" @click="layoutMode = 'camera'"
                                    class="rounded px-2 py-1 text-[11px] font-medium"
                                    :class="layoutMode === 'camera' ? 'bg-indigo-600 text-white' : 'bg-gray-800/80 text-white hover:bg-gray-700'">
                                    Camera
                                </button>
                                <button type="button" @click="layoutMode = 'screen'"
                                    class="rounded px-2 py-1 text-[11px] font-medium"
                                    :class="layoutMode === 'screen' ? 'bg-indigo-600 text-white' : 'bg-gray-800/80 text-white hover:bg-gray-700'">
                                    Screen
                                </button>
                            </div>
                        </div>
                    </div>

                    <div x-show="expanded" x-cloak x-ref="expandShell"
                        class="fixed inset-0 z-[80] flex flex-col bg-black"
                        @keydown.escape.window="closeExpand()">
                        <div class="flex shrink-0 items-center justify-between gap-3 border-b border-white/10 bg-slate-950 px-3 py-2 sm:px-4">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-white sm:text-base" x-text="student.student_name"></p>
                                <p class="text-[11px] text-slate-400">Full-window monitor · Esc to exit</p>
                            </div>
                            <div class="flex shrink-0 flex-wrap items-center gap-2">
                                <button type="button" @click="expandLayout = 'both'"
                                    class="rounded px-2.5 py-1 text-xs font-medium"
                                    :class="expandLayout === 'both' ? 'bg-indigo-600 text-white' : 'bg-white/10 text-slate-200 hover:bg-white/20'">Both</button>
                                <button type="button" @click="expandLayout = 'camera'"
                                    class="rounded px-2.5 py-1 text-xs font-medium"
                                    :class="expandLayout === 'camera' ? 'bg-indigo-600 text-white' : 'bg-white/10 text-slate-200 hover:bg-white/20'">Camera</button>
                                <button type="button" @click="expandLayout = 'screen'"
                                    class="rounded px-2.5 py-1 text-xs font-medium"
                                    :class="expandLayout === 'screen' ? 'bg-indigo-600 text-white' : 'bg-white/10 text-slate-200 hover:bg-white/20'">Screen</button>
                                <button type="button" @click="toggleBrowserFullscreen()"
                                    class="rounded bg-white/10 px-2.5 py-1 text-xs font-medium text-slate-100 hover:bg-white/20"
                                    title="Toggle browser fullscreen">
                                    <i class="bi" :class="isBrowserFullscreen ? 'bi-fullscreen-exit' : 'bi-fullscreen'"></i>
                                    <span class="ml-1 hidden sm:inline" x-text="isBrowserFullscreen ? 'Exit FS' : 'Fullscreen'"></span>
                                </button>
                                <button type="button" @click="closeExpand()"
                                    class="rounded bg-red-600/90 px-2.5 py-1 text-xs font-semibold text-white hover:bg-red-500">
                                    <i class="bi bi-x-lg"></i> Close
                                </button>
                            </div>
                        </div>
                        <div class="relative min-h-0 flex-1 p-1 sm:p-2"
                            :class="expandLayout === 'both' ? 'grid gap-1 sm:gap-2 grid-cols-1 lg:grid-cols-[minmax(280px,32%)_1fr]' : 'flex'">
                            <div class="relative flex min-h-0 flex-col overflow-hidden rounded-lg bg-zinc-950 ring-1 ring-white/10"
                                :class="expandLayout === 'screen' ? 'hidden' : (expandLayout === 'camera' ? 'flex-1' : '')"
                                x-show="expandLayout !== 'screen'">
                                <p class="absolute left-2 top-2 z-10 rounded bg-black/60 px-2 py-0.5 text-[11px] font-semibold uppercase tracking-wide text-white">Camera</p>
                                <video x-ref="videoExpand" autoplay playsinline muted
                                    class="h-full w-full flex-1 bg-black object-contain"></video>
                            </div>
                            <div class="relative flex min-h-0 flex-col overflow-hidden rounded-lg bg-zinc-950 ring-1 ring-white/10"
                                :class="expandLayout === 'camera' ? 'hidden' : (expandLayout === 'screen' ? 'flex-1' : '')"
                                x-show="expandLayout !== 'camera'">
                                <p class="absolute left-2 top-2 z-10 rounded bg-black/60 px-2 py-0.5 text-[11px] font-semibold uppercase tracking-wide text-white">Screen share</p>
                                <video x-ref="screenExpand" autoplay playsinline muted
                                    class="h-full w-full flex-1 bg-black object-contain"></video>
                                <p x-show="!hasScreen" class="absolute inset-0 flex items-center justify-center text-sm text-slate-400">No screen share yet</p>
                            </div>
                        </div>
                    </div>

                    <!-- Stats -->
                    <div class="grid grid-cols-2 gap-3 text-sm">
                        <div class="bg-gray-50 p-2 rounded">
                            <div class="text-gray-500">Violations</div>
                            <div class="font-bold text-lg"
                                :class="student.violation_count > 0 ? 'text-red-600' : 'text-gray-800'"
                                x-text="student.violation_count"></div>
                        </div>
                        <div class="bg-gray-50 p-2 rounded">
                            <div class="text-gray-500">Time Left</div>
                            <div class="font-bold text-lg text-gray-800" x-text="formatTime(student.remaining_seconds)">
                            </div>
                        </div>
                    </div>

                    <!-- Status Text -->
                    <div class="text-xs text-center h-4">
                        <span x-show="student.is_idle" class="text-yellow-600 font-bold"><i
                                class="bi bi-exclamation-circle"></i> Idle for > 30s</span>
                        <span x-show="student.status === 'terminated'" class="text-red-600 truncate"
                            x-text="student.terminated_reason"></span>
                    </div>

                        <!-- Actions -->
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 mt-auto">
                            <button @click="extendTime(student.attempt_id)"
                                :disabled="!student.attempt_id"
                                :class="student.attempt_id ? 'bg-blue-50 text-blue-600 border-blue-200 hover:bg-blue-100' : 'bg-gray-100 text-gray-400 border-gray-200 cursor-not-allowed'"
                                class="col-span-1 py-2 border rounded text-sm font-medium">
                                +5 Min
                            </button>
                            <button @click="terminate(student.attempt_id)"
                                :disabled="!student.attempt_id"
                                :class="student.attempt_id ? 'bg-red-50 text-red-600 border-red-200 hover:bg-red-100' : 'bg-gray-100 text-gray-400 border-gray-200 cursor-not-allowed'"
                                class="col-span-1 py-2 border rounded text-sm font-medium">
                                Stop
                            </button>
                            <button @click="forceSubmit(student.attempt_id)"
                                :disabled="!student.attempt_id"
                                :class="student.attempt_id ? 'bg-amber-50 text-amber-700 border-amber-200 hover:bg-amber-100' : 'bg-gray-100 text-gray-400 border-gray-200 cursor-not-allowed'"
                                class="col-span-1 py-2 border rounded text-sm font-medium">
                                Submit
                            </button>
                            <button 
                            @click="listenToStudent()"
                            :class="Alpine.store('monitor').selectedAudioStudent === studentId 
                                ? 'bg-green-600 text-white border-green-600' 
                                : 'bg-green-50 text-green-600 border-green-200'"
                            class="col-span-1 py-2 border rounded text-sm font-medium hover:bg-green-100">
                            <i class="bi bi-headphones"></i> Listen
                            </button>
                        </div>
                    </div>
                </template>

        </div>
    </div>

</div>

<script src="{{ asset('vendor/livekit-client.umd.min.js') }}"></script>
<script>
    // LiveKit: vendor UMD (same as working dev) plus Vite bundle if present
</script>
<script>
    function monitorApp() {
            return {
                students: [],
                maxViolations: {{ $maxViolations }},
                selectedAudioStudent: null,
                examStartAt: @json(optional($exam->schedule)->start_at?->toIso8601String()),
                examEndAt: @json(optional($exam->schedule)->end_at?->toIso8601String()),
                countdownLabel: '—',

                get startedCount() {
                    return this.students.filter((s) => s.status === 'in_progress').length;
                },
                get notStartedCount() {
                    return this.students.filter((s) => s.status === 'not_started' || !s.has_started).length;
                },
                get submittedCount() {
                    return this.students.filter((s) => ['submitted', 'terminated', 'expired'].includes(s.status)).length;
                },

                init() {
                    Alpine.store('monitor').selectedAudioStudent = null;
                    this.fetchData();
                    this.pollInterval = setInterval(() => this.fetchData(), 5000);
                    this.tickCountdown();
                    this.countdownInterval = setInterval(() => this.tickCountdown(), 1000);
                },

                tickCountdown() {
                    const start = this.examStartAt ? Date.parse(this.examStartAt) : NaN;
                    const end = this.examEndAt ? Date.parse(this.examEndAt) : NaN;
                    const now = Date.now();
                    if (!Number.isNaN(start) && now < start) {
                        this.countdownLabel = 'Starts in ' + this.formatTime(Math.floor((start - now) / 1000));
                        return;
                    }
                    if (!Number.isNaN(end) && now <= end) {
                        this.countdownLabel = 'Ends in ' + this.formatTime(Math.floor((end - now) / 1000));
                        return;
                    }
                    if (!Number.isNaN(end) && now > end) {
                        this.countdownLabel = 'Ended';
                        return;
                    }
                    this.countdownLabel = 'No schedule';
                },

                sortRoster(list) {
                    const rank = (s) => {
                        if (s.status === 'in_progress') return 0;
                        if (s.status === 'submitted') return 1;
                        if (s.status === 'terminated' || s.status === 'expired') return 2;
                        return 3;
                    };
                    return [...(list || [])].sort((a, b) => {
                        const diff = rank(a) - rank(b);
                        if (diff !== 0) {
                            return diff;
                        }
                        if (a.status === 'in_progress') {
                            return (a.started_at_unix || 0) - (b.started_at_unix || 0);
                        }
                        return String(a.student_name || '').localeCompare(String(b.student_name || ''));
                    });
                },

                fetchData() {
                    fetch('{{ route('superadmin.exams.monitor.data', $exam->id) }}')
                        .then(res => res.json())
                        .then(data => {
                            this.students = this.sortRoster(data.attempts);
                            if (data.max_violations !== undefined) {
                                this.maxViolations = data.max_violations;
                            }
                        });
                },

                formatTime(seconds) {
                    const h = Math.floor(seconds / 3600);
                    const m = Math.floor((seconds % 3600) / 60);
                    const s = Math.floor(seconds % 60);
                    return `${h.toString().padStart(2, '0')}:${m.toString().padStart(2, '0')}:${s.toString().padStart(2, '0')}`;
                },

                async terminate(id) {
                    if (!id) return;
                    if (!(await window.appConfirm('Are you sure you want to force terminate this exam?', { danger: true, confirmLabel: 'Terminate', title: 'Force terminate' }))) return;

                    fetch(`/superadmin/attempts/${id}/terminate`, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}'
                            },
                            body: JSON.stringify({
                                reason: 'SuperAdmin Manual Action'
                            })
                        })
                        .then(res => res.json())
                        .then(data => {
                            if (data.status === 'terminated') {
                                window.appAlert('Exam terminated successfully.');
                                this.fetchData();
                            } else {
                                window.appAlert('Error: ' + (data.error || 'Unknown'), { danger: true, title: 'Error' });
                            }
                        });
                },

                extendTime(id) {
                    if (!id) return;
                    fetch(`/superadmin/attempts/${id}/extend`, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}'
                            },
                            body: JSON.stringify({
                                minutes: 5
                            })
                        })
                        .then(res => res.json())
                        .then(data => {
                            window.appAlert('Added 5 minutes.');
                            this.fetchData();
                        });
                },

                async forceSubmit(id) {
                    if (!id) return;
                    if (!(await window.appConfirm('Force submit this exam with saved answers and evaluate the result?', { danger: true, confirmLabel: 'Force submit', title: 'Force submit' }))) return;

                    fetch(`/superadmin/attempts/${id}/force-submit`, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}'
                            },
                            body: JSON.stringify({
                                reason: 'Force submitted by SuperAdmin from monitor'
                            })
                        })
                        .then(res => res.json())
                        .then(data => {
                            if (data.status === 'evaluated') {
                                alert('Exam force-submitted and evaluated.');
                                this.fetchData();
                            } else {
                                alert(data.error || 'Failed to force submit');
                            }
                        });
                }
            }
        }

        function studentCard(studentId) {
            return {
                studentId: studentId,
                streaming: false,
                loading: false,
                livekitRoom: null,
                layoutMode: 'camera',
                hasScreen: false,
                expanded: false,
                expandLayout: 'both', // both | camera | screen
                isBrowserFullscreen: false,
                audioContext: null,
                analyser: null,
                audioActive: false,
                audioCheckInterval: null,
                audioStarted: false,
                async toggleCamera(attemptId) {
                    if (!attemptId) return;
                    if (this.streaming) {
                        this.stopCamera();
                    } else {
                        await this.startCamera(attemptId);
                    }
                },

                openExpand() {
                    this.expanded = true;
                    this.expandLayout = this.hasScreen ? 'both' : 'camera';
                    this.$nextTick(() => {
                        this.syncExpandVideos();
                        this.enterBrowserFullscreen();
                    });
                },
                closeExpand() {
                    this.exitBrowserFullscreen();
                    this.expanded = false;
                    this.isBrowserFullscreen = false;
                    if (this.$refs.videoExpand) this.$refs.videoExpand.srcObject = null;
                    if (this.$refs.screenExpand) this.$refs.screenExpand.srcObject = null;
                },
                getFullscreenElement() {
                    return document.fullscreenElement
                        || document.webkitFullscreenElement
                        || document.mozFullScreenElement
                        || document.msFullscreenElement
                        || null;
                },
                enterBrowserFullscreen() {
                    const el = this.$refs.expandShell;
                    if (!el) return;
                    const req = el.requestFullscreen
                        || el.webkitRequestFullscreen
                        || el.mozRequestFullScreen
                        || el.msRequestFullscreen;
                    if (!req) return;
                    Promise.resolve(req.call(el)).then(() => {
                        this.isBrowserFullscreen = !!this.getFullscreenElement();
                    }).catch(() => {
                        this.isBrowserFullscreen = false;
                    });
                },
                exitBrowserFullscreen() {
                    if (!this.getFullscreenElement()) return;
                    const exit = document.exitFullscreen
                        || document.webkitExitFullscreen
                        || document.mozCancelFullScreen
                        || document.msExitFullscreen;
                    if (exit) {
                        Promise.resolve(exit.call(document)).catch(() => {});
                    }
                    this.isBrowserFullscreen = false;
                },
                toggleBrowserFullscreen() {
                    if (this.getFullscreenElement()) {
                        this.exitBrowserFullscreen();
                    } else {
                        this.enterBrowserFullscreen();
                    }
                },
                syncExpandVideos() {
                    try {
                        if (this.$refs.video && this.$refs.videoExpand) {
                            this.$refs.videoExpand.srcObject = this.$refs.video.srcObject;
                            this.$refs.videoExpand.play().catch(() => {});
                        }
                        if (this.$refs.screen && this.$refs.screenExpand) {
                            this.$refs.screenExpand.srcObject = this.$refs.screen.srcObject;
                            this.$refs.screenExpand.play().catch(() => {});
                        }
                    } catch (e) {}
                },

                async startCamera(attemptId) {
                    this.streaming = true;
                    this.loading = true;
                    this.layoutMode = 'camera';
                    this.hasScreen = false;
                    this.audioStarted = false;
                    await this.$nextTick();

                    if (this.livekitRoom) {
                        try { this.livekitRoom.disconnect(); } catch (e) {}
                        this.livekitRoom = null;
                    }

                    if (typeof LivekitClient === 'undefined') {
                        alert('LiveKit client failed to load. Please refresh.');
                        this.stopCamera();
                        return;
                    }

                    try {
                        const res = await fetch(`/superadmin/attempts/${attemptId}/livekit-token`, {
                            headers: { 'Accept': 'application/json' },
                        });
                        const data = await res.json();
                        if (!res.ok || !data.enabled || !data.token || !data.url) {
                            alert(data.error || data.message || 'LiveKit is not available for this attempt.');
                            this.stopCamera();
                            return;
                        }

                        const { Room, RoomEvent, Track } = LivekitClient;
                        const room = new Room({ adaptiveStream: false, dynacast: false });
                        this.livekitRoom = room;

                        const isScreenPub = (publication) => {
                            const src = publication?.source;
                            const name = String(publication?.trackName || publication?.track?.name || '').toLowerCase();
                            return src === Track.Source.ScreenShare || src === 'screen_share' || name.includes('screen');
                        };
                        const isVideoTrack = (track) => track.kind === Track.Kind.Video || track.kind === 'video';
                        const isAudioTrack = (track) => track.kind === Track.Kind.Audio || track.kind === 'audio';

                        const attachTrack = (track, publication) => {
                            if (isVideoTrack(track)) {
                                const isScreen = isScreenPub(publication);
                                const el = isScreen ? this.$refs.screen : this.$refs.video;
                                if (!el) return;
                                if (isScreen) {
                                    this.hasScreen = true;
                                }
                                el.muted = true;
                                el.defaultMuted = true;
                                el.playsInline = true;
                                el.setAttribute('playsinline', 'true');
                                el.setAttribute('webkit-playsinline', 'true');
                                track.attach(el);
                                const play = () => el.play().catch(() => {});
                                el.addEventListener('loadedmetadata', play, { once: true });
                                play();
                                if (this.expanded) this.$nextTick(() => this.syncExpandVideos());
                            } else if (isAudioTrack(track)) {
                                track.attach(this.$refs.audio);
                                this.$refs.audio.muted = false;
                                const app = Alpine.store('monitor');
                                this.$refs.audio.volume = (app.selectedAudioStudent === this.studentId) ? 1 : 0;
                                this.$refs.audio.play().catch(() => {});
                                if (!this.audioStarted) {
                                    this.audioStarted = true;
                                    const stream = new MediaStream([track.mediaStreamTrack]);
                                    this.setupAudioDetection(stream, this.studentId);
                                }
                            }
                            this.loading = false;
                        };

                        const attachExisting = () => {
                            for (const participant of room.remoteParticipants.values()) {
                                participant.trackPublications.forEach((publication) => {
                                    try { publication.setSubscribed?.(true); } catch (e) {}
                                    if (publication.track) {
                                        attachTrack(publication.track, publication);
                                    }
                                });
                            }
                        };

                        room.on(RoomEvent.TrackSubscribed, (track, publication) => attachTrack(track, publication));
                        room.on(RoomEvent.TrackPublished, (publication) => {
                            try { publication.setSubscribed?.(true); } catch (e) {}
                        });
                        room.on(RoomEvent.TrackUnsubscribed, (track, publication) => {
                            track.detach();
                            if (isScreenPub(publication)) {
                                this.hasScreen = false;
                                if (this.$refs.screen) this.$refs.screen.srcObject = null;
                            }
                        });
                        room.on(RoomEvent.TrackMuted, (publication) => {
                            if (isScreenPub(publication)) {
                                console.warn('Student screen share muted');
                            }
                        });
                        room.on(RoomEvent.TrackUnmuted, (publication) => {
                            if (publication.track) {
                                attachTrack(publication.track, publication);
                            }
                        });

                        await room.connect(String(data.url || '').replace(/\/?$/, '/'), data.token, Array.isArray(data.ice_servers) && data.ice_servers.length
                            ? { rtcConfig: { iceServers: data.ice_servers } }
                            : undefined);
                        await this.$nextTick();
                        attachExisting();
                        setTimeout(attachExisting, 400);
                        setTimeout(attachExisting, 1500);

                        setTimeout(() => { if (this.streaming) this.loading = false; }, 4000);
                    } catch (e) {
                        console.error('LiveKit watch error:', e);
                        alert('Unable to start LiveKit stream.');
                        this.stopCamera();
                    }
                },
                setupAudioDetection(stream,studentId) {

                    try {

                        this.audioContext = new (window.AudioContext || window.webkitAudioContext)();

                        const source = this.audioContext.createMediaStreamSource(stream);

                        this.analyser = this.audioContext.createAnalyser();
                        this.analyser.fftSize = 1024;

                        source.connect(this.analyser);

                        const dataArray = new Uint8Array(this.analyser.frequencyBinCount);

                        this.audioCheckInterval = setInterval(() => {

                            this.analyser.getByteTimeDomainData(dataArray);

                            let sum = 0;
                                for (let i = 0; i < dataArray.length; i++) {
                                const value = dataArray[i] - 128;
                                sum += Math.abs(value);
                            }

                            const average = sum / dataArray.length;

                            this.audioActive = average > 10;
                            const app = Alpine.store('monitor');
                            if (this.$refs.audio) {
                                this.$refs.audio.volume = (app.selectedAudioStudent === studentId) ? 1 : 0;
                            }
                            if (this.audioActive) {
                                console.log("Student speaking detected. Level:", average);
                            }
                    }, 200);

                            } catch (e) {
                                console.error("Audio detection error:", e);
                            }

                    },

                stopCamera() {
                    this.streaming = false;
                    this.loading = false;
                    this.closeExpand();
                    if (this.$refs.video) this.$refs.video.srcObject = null;
                    if (this.$refs.screen) this.$refs.screen.srcObject = null;
                    if (this.$refs.audio) this.$refs.audio.srcObject = null;
                    this.audioActive = false;
                    this.audioStarted = false;
                    this.hasScreen = false;
                    this.layoutMode = 'camera';
                    if (this.audioCheckInterval) clearInterval(this.audioCheckInterval);
                    this.audioCheckInterval = null;
                    if (this.audioContext) {
                        this.audioContext.close();
                        this.audioContext = null;
                    }
                    if (this.livekitRoom) {
                        try { this.livekitRoom.disconnect(); } catch (e) {}
                        this.livekitRoom = null;
                    }
                },
                listenToStudent() {

                    const store = Alpine.store('monitor');

                    if (store.selectedAudioStudent === this.studentId) {
                        store.selectedAudioStudent = null;
                        if (this.$refs.audio) this.$refs.audio.volume = 0;
                    } else {
                        store.selectedAudioStudent = this.studentId;
                        if (this.$refs.audio) this.$refs.audio.volume = 1;
                    }
                }
            }
        }
</script>
<script>
    document.addEventListener('alpine:init', () => {
        Alpine.store('monitor', {
            selectedAudioStudent: null
        });
    });
</script>
@endsection