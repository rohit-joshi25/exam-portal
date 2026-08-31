<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Student Portal | @yield('title')</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    @php
    $school = auth()->user()?->school ?? (auth()->user()?->school_id ?
    \App\Models\School::find(auth()->user()->school_id) : null);
    @endphp

    @include('partials.favicon', ['schoolLogo' => $school?->logo])

    <!-- Tailwind via Vite build (do not use cdn.tailwindcss.com — it JIT-compiles every page load) -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <!-- Alpine.js -->
    <script>
        document.addEventListener('alpine:init', () => {
            @include('partials.exam-start-countdown-alpine')
            @include('partials.support-unread-alpine')
        });
        document.addEventListener('alpine:initialized', () => {
            document.documentElement.setAttribute('data-alpine-ready', '1');
        });
    </script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <!-- Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">

    <script>
        function studentLayout() {
            return {
                // Match admin: closed on phone/tablet, open on desktop
                sidebarOpen: window.innerWidth >= 1024,
                isDesktop: window.innerWidth >= 1024,
                storageKey: 'student.sidebarOpen',
                readStoredPreference() {
                    try {
                        const value = localStorage.getItem(this.storageKey);
                        if (value === null) {
                            return null;
                        }
                        return value === '1';
                    } catch (e) {
                        return null;
                    }
                },
                persistPreference() {
                    if (!this.isDesktop) {
                        return;
                    }
                    try {
                        localStorage.setItem(this.storageKey, this.sidebarOpen ? '1' : '0');
                    } catch (e) {
                        // ignore storage failures
                    }
                },
                toggleSidebar() {
                    this.sidebarOpen = !this.sidebarOpen;
                    this.persistPreference();
                },
                syncSidebarState() {
                    const wasDesktop = this.isDesktop;
                    this.isDesktop = window.innerWidth >= 1024;

                    if (this.isDesktop) {
                        const stored = this.readStoredPreference();
                        if (stored === null) {
                            this.sidebarOpen = true;
                        } else {
                            this.sidebarOpen = stored;
                        }
                    } else if (wasDesktop) {
                        // Switched to mobile: start closed.
                        this.sidebarOpen = false;
                    }
                },
                closeSidebarOnMobile() {
                    if (!this.isDesktop) {
                        this.sidebarOpen = false;
                    }
                },
                init() {
                    // Force closed on first paint for < lg (sync alone skipped this when already mobile)
                    this.isDesktop = window.innerWidth >= 1024;
                    if (this.isDesktop) {
                        const stored = this.readStoredPreference();
                        this.sidebarOpen = stored === null ? true : stored;
                    } else {
                        this.sidebarOpen = false;
                    }
                    window.addEventListener('resize', () => this.syncSidebarState());
                }
            };
        }
    </script>

    <script>
        document.addEventListener('keydown', function(e) {
            // Block F12, Ctrl+Shift+I, Ctrl+Shift+J, Ctrl+Shift+C, Ctrl+U
            if (
                e.key === 'F12' || e.keyCode === 123 ||
                (e.ctrlKey && e.shiftKey && ['I', 'J', 'C'].includes(e.key.toUpperCase())) ||
                (e.ctrlKey && e.key.toUpperCase() === 'U')
            ) {
                e.preventDefault();
            }
        });
    </script>

    <style>
        body {
            font-family: 'Inter', sans-serif;
        }

        /* Prevent sidebar blink when using x-cloak */
        [x-cloak] {
            display: none !important;
        }

        /* Custom Scrollbar for Sidebar */
        .sidebar-scroll::-webkit-scrollbar {
            width: 5px;
        }

        .sidebar-scroll::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, 0.2);
            border-radius: 3px;
        }

        .sidebar-scroll {
            scrollbar-width: thin;
            scrollbar-color: rgba(255, 255, 255, 0.2) transparent;
        }

        .nav-link-active {
            color: #fff !important;
            background: linear-gradient(90deg, rgba(59, 130, 246, 0.22), rgba(59, 130, 246, 0.05));
            border-left-color: #60a5fa !important;
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.05);
        }

        .sidebar-section-label {
            padding: 1rem 1rem 0.35rem;
            font-size: 0.625rem;
            font-weight: 700;
            letter-spacing: 0.2em;
            text-transform: uppercase;
            color: rgba(148, 163, 184, 0.72);
        }

        .student-shell {
            background:
                radial-gradient(circle at top, rgba(59, 130, 246, 0.12), transparent 28%),
                linear-gradient(180deg, #f8fafc 0%, #eef2ff 100%);
        }

        /* FOUC-safe shell: correct layout before Alpine loads (no body x-cloak) */
        .shell-sidebar {
            transform: translateX(-100%);
        }
        @media (min-width: 1024px) {
            .shell-sidebar {
                transform: translateX(0);
            }
        }
        .shell-sidebar.shell-sidebar--open {
            transform: translateX(0);
        }
        .shell-sidebar.shell-sidebar--closed {
            transform: translateX(-100%);
        }
        .shell-sidebar.shell-sidebar--ready {
            transition: transform 0.3s ease;
        }
        @media (min-width: 1024px) {
            .shell-main {
                margin-left: 16rem; /* lg:w-64 */
            }
            .shell-main.shell-main--collapsed {
                margin-left: 0;
            }
        }
        .shell-main.shell-main--ready {
            transition: margin-left 0.3s ease;
        }

        /* Prevent horizontal page scroll on phones / tablets */
        html, body {
            max-width: 100%;
            overflow-x: hidden;
        }
        .shell-main {
            min-width: 0;
            max-width: 100%;
        }
    </style>
</head>

<body class="student-shell h-full overflow-x-hidden text-gray-800" x-data="studentLayout()"
    oncontextmenu="return false">

    <!-- Sidebar Backdrop -->
    <div x-show="sidebarOpen && !isDesktop" @click="sidebarOpen = false"
        class="fixed inset-0 z-40 bg-slate-950/55 backdrop-blur-sm lg:hidden"
        x-cloak></div>

    <!-- Sidebar -->
    <div class="shell-sidebar fixed top-0 left-0 z-50 flex h-screen w-72 max-w-[86vw] flex-col overflow-hidden bg-slate-950 text-white shadow-2xl lg:w-64"
        :class="{
            'shell-sidebar--open': sidebarOpen,
            'shell-sidebar--closed': !sidebarOpen,
            'shell-sidebar--ready': true
        }">
        <div class="shrink-0 border-b border-white/10 bg-white/5 px-4 py-4 sm:px-5">
            <div class="flex items-center justify-between gap-3">
                <div class="flex min-w-0 items-center gap-3">
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-white/10 text-sm font-bold text-white ring-1 ring-white/10 sm:hidden">
                        {{ strtoupper(Str::substr($school?->name ?? 'SP', 0, 2)) }}
                    </div>
                    @if($school?->logo)
                    <div class="hidden h-12 w-12 shrink-0 items-center justify-center rounded-2xl border border-white/10 bg-white/95 p-2 shadow-sm sm:flex">
                        <img src="{{ public_storage_url($school->logo) }}" alt="Institution Logo"
                            class="h-full w-full object-contain">
                    </div>
                    @endif
                    <div class="min-w-0">
                        <span
                            class="block truncate text-sm font-semibold text-white sm:text-base"
                            title="{{ $school?->name }}">
                            {{ Str::limit($school?->name ?? 'ExamPlatform', 24) }}
                        </span>
                        <span class="mt-0.5 block text-xs font-medium uppercase tracking-[0.2em] text-blue-200/80">
                            Student Portal
                        </span>
                    </div>
                </div>
                <button
                    type="button"
                    @click="sidebarOpen = false"
                    class="rounded-xl p-2 text-white/70 transition hover:bg-white/10 hover:text-white lg:hidden"
                    title="Close menu"
                >
                    <i class="bi bi-x-lg text-sm"></i>
                </button>
            </div>
        </div>
        <div class="flex-1 overflow-y-auto sidebar-scroll px-3 py-3">
            @php
                $isExamsSection = request()->routeIs('student.exams.index')
                    || request()->routeIs('student.exams.mock')
                    || request()->routeIs('student.exams.history');
            @endphp
            <ul class="flex flex-col space-y-1">
                <li class="sidebar-section-label">Overview</li>
                <li>
                    <a @click="closeSidebarOnMobile()" class="flex items-center rounded-2xl border-l-4 border-transparent px-4 py-3 text-sm font-medium text-slate-300 transition-colors hover:bg-white/5 hover:text-white {{ request()->routeIs('student.dashboard') ? 'nav-link-active' : '' }}"
                        href="{{ Route::has('student.dashboard') ? route('student.dashboard') : '#' }}">
                        <i class="bi bi-speedometer2 mr-2"></i> Dashboard
                    </a>
                </li>

                <li class="sidebar-section-label">Learning</li>
                <li>
                    <a @click="closeSidebarOnMobile()" class="flex items-center rounded-2xl border-l-4 border-transparent px-4 py-3 text-sm font-medium text-slate-300 transition-colors hover:bg-white/5 hover:text-white {{ request()->routeIs('student.elearning*') ? 'nav-link-active' : '' }}"
                        href="{{ Route::has('student.elearning') ? route('student.elearning') : '#' }}">
                        <i class="bi bi-journal-bookmark mr-2"></i> Study Materials
                    </a>
                </li>

                <li class="sidebar-section-label">Assessments</li>
                <li>
                    <a @click="closeSidebarOnMobile()" class="flex items-center rounded-2xl border-l-4 border-transparent px-4 py-3 text-sm font-medium text-slate-300 transition-colors hover:bg-white/5 hover:text-white {{ $isExamsSection ? 'nav-link-active' : '' }}"
                        href="{{ Route::has('student.exams.index') ? route('student.exams.index') : '#' }}">
                        <i class="bi bi-journal-text mr-2"></i> My Exams
                    </a>
                </li>
                <li>
                    <a @click="closeSidebarOnMobile()" class="flex items-center rounded-2xl border-l-4 border-transparent px-4 py-3 text-sm font-medium text-slate-300 transition-colors hover:bg-white/5 hover:text-white {{ request()->routeIs('student.results.*') || request()->routeIs('student.result') ? 'nav-link-active' : '' }}"
                        href="{{ Route::has('student.results.index') ? route('student.results.index') : '#' }}">
                        <i class="bi bi-bar-chart-line mr-2"></i> Results
                    </a>
                </li>

                <li class="sidebar-section-label">Before Exam</li>
                <li>
                    <a @click="closeSidebarOnMobile()" class="flex items-center rounded-2xl border-l-4 border-transparent px-4 py-3 text-sm font-medium text-slate-300 transition-colors hover:bg-white/5 hover:text-white {{ request()->routeIs('student.system.check') ? 'nav-link-active' : '' }}"
                        href="{{ Route::has('student.system.check') ? route('student.system.check') : '#' }}">
                        <i class="bi bi-pc-display-horizontal mr-2"></i> System Check
                    </a>
                </li>
                <li>
                    <a @click="closeSidebarOnMobile()" class="flex items-center rounded-2xl border-l-4 border-transparent px-4 py-3 text-sm font-medium text-slate-300 transition-colors hover:bg-white/5 hover:text-white {{ request()->routeIs('student.instructions') ? 'nav-link-active' : '' }}"
                        href="{{ Route::has('student.instructions') ? route('student.instructions') : '#' }}">
                        <i class="bi bi-shield-check mr-2"></i> Instructions
                    </a>
                </li>

                <li class="sidebar-section-label">Account</li>
                <li>
                    <a @click="closeSidebarOnMobile()" class="flex items-center rounded-2xl border-l-4 border-transparent px-4 py-3 text-sm font-medium text-slate-300 transition-colors hover:bg-white/5 hover:text-white {{ request()->routeIs('student.notifications*') ? 'nav-link-active' : '' }}"
                        href="{{ Route::has('student.notifications') ? route('student.notifications') : '#' }}">
                        <i class="bi bi-bell mr-2"></i> Notifications
                    </a>
                </li>
                <li>
                    <a @click="closeSidebarOnMobile()" class="flex items-center justify-between rounded-2xl border-l-4 border-transparent px-4 py-3 text-sm font-medium text-slate-300 transition-colors hover:bg-white/5 hover:text-white {{ request()->routeIs('student.support*') ? 'nav-link-active' : '' }}"
                        href="{{ Route::has('student.support.index') ? route('student.support.index') : '#' }}">
                        <span><i class="bi bi-life-preserver mr-2"></i> My Tickets</span>
                        @include('partials.support-unread-badge', ['url' => Route::has('student.support.unread-count') ? route('student.support.unread-count') : null])
                    </a>
                </li>
                <li>
                    <a @click="closeSidebarOnMobile()" class="flex items-center rounded-2xl border-l-4 border-transparent px-4 py-3 text-sm font-medium text-slate-300 transition-colors hover:bg-white/5 hover:text-white {{ request()->routeIs('student.profile') ? 'nav-link-active' : '' }}"
                        href="{{ Route::has('student.profile') ? route('student.profile') : '#' }}">
                        <i class="bi bi-person-circle mr-2"></i> Profile
                    </a>
                </li>
            </ul>
        </div>
    </div>

    <!-- Main Content -->
    <div class="shell-main min-h-screen flex flex-col"
        :class="{
            'shell-main--collapsed': !(isDesktop && sidebarOpen),
            'shell-main--ready': true
        }">
        <!-- Topbar -->
        <nav class="sticky top-0 z-30 border-b border-white/70 bg-white/85 px-3 py-3 shadow-sm backdrop-blur sm:px-6">
            <div class="flex items-center justify-between gap-2 sm:gap-3">
            <div class="flex min-w-0 items-center gap-2 sm:gap-3">
                <!-- Sidebar toggle — same hamburger as admin -->
                <button
                    type="button"
                    @click.stop="toggleSidebar()"
                    class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl border border-slate-200 bg-white text-gray-600 shadow-sm transition hover:border-slate-300 hover:text-slate-900 focus:outline-none sm:h-11 sm:w-11"
                    title="Toggle menu"
                >
                    <i class="bi bi-list text-xl sm:text-2xl"></i>
                </button>
                <div class="min-w-0">
                    <p class="text-[10px] font-semibold uppercase tracking-[0.24em] text-indigo-500/80 sm:text-[11px]">Student Area</p>
                    <h5 class="truncate text-sm font-semibold text-gray-800 sm:text-lg">
                        @yield('title')
                    </h5>
                </div>
            </div>
            <div class="flex shrink-0 items-center gap-2 sm:gap-4">
                <div class="hidden text-right sm:block">
                    <small class="block text-gray-500 leading-tight">Welcome back,</small>
                    <span class="font-bold text-gray-800">{{ auth()->user()?->name ?? 'Student' }}</span>
                </div>
                @include('partials.notification-dropdown', [
                'notifications' => $notificationPreviewItems ?? collect(),
                'unreadCount' => $unreadNotificationsCount ?? 0,
                'unreadCountRoute' => route('student.notifications.unreadCount'),
                'allNotificationsUrl' => route('student.notifications'),
                'refreshInterval' => 10000,
                'soundPreference' => $notificationSoundPreference ?? ['tone' => 'chime', 'custom_sound_name' => null,
                'custom_sound_url' => null],
                'soundPreferenceUpdateUrl' => route('student.notifications.soundPreference.update'),
                ])
                <!-- Profile Dropdown -->
                <div class="relative" x-data="{ open: false }">
                    <button
                        class="flex h-10 w-10 items-center justify-center overflow-hidden rounded-full border border-gray-200 bg-gray-100 shadow-sm focus:outline-none"
                        @click="open = !open" @click.away="open = false">
                        @if(auth()->user()?->photo)
                        <img src="{{ public_storage_url(auth()->user()->photo) }}" alt="Profile"
                            class="w-full h-full object-cover">
                        @else
                        <i class="bi bi-person-fill text-gray-500 text-xl"></i>
                        @endif
                    </button>
                    <ul x-show="open" x-cloak
                        class="absolute right-0 mt-2 w-56 rounded-2xl border border-gray-100 bg-white py-2 shadow-lg z-50">
                        <li class="px-4 py-2 border-b border-gray-100">
                            <span class="font-bold text-gray-800 block truncate">{{ auth()->user()?->name ?? 'Student'
                                }}</span>
                            <span class="text-xs text-gray-500 block truncate">{{ auth()->user()?->email ?? '' }}</span>
                        </li>
                        <li>
                            <a href="{{ Route::has('student.profile') ? route('student.profile') : '#' }}"
                                class="block px-4 py-2 text-sm text-gray-700 transition-colors hover:bg-gray-50">
                                <i class="bi bi-person mr-2"></i> Profile
                            </a>
                        </li>
                        <li>
                            <form id="logout-form" method="POST"
                                action="{{ Route::has('student.logout') ? route('student.logout') : (Route::has('logout') ? route('logout') : '#') }}"
                                class="m-0">
                                @csrf
                                <button
                                    class="flex w-full items-center px-4 py-2 text-left text-sm text-red-600 transition-colors hover:bg-red-50"
                                    type="submit">
                                    <i class="bi bi-box-arrow-right mr-2"></i> Logout
                                </button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
            </div>
        </nav>

        <!-- Page Content -->
        <div class="min-w-0 flex-1 overflow-x-hidden px-3 py-4 sm:px-6 sm:py-6 md:px-8">
            @if(session('error') || session('success'))
            <div class="mx-auto mb-4 max-w-7xl">
                @if(session('error'))
                <div class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                    {{ session('error') }}
                </div>
                @endif
                @if(session('success'))
                <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                    {{ session('success') }}
                </div>
                @endif
            </div>
            @endif
            @yield('content')
        </div>
    </div>

    @include('partials.app-confirm-dialog')
</body>

</html>
