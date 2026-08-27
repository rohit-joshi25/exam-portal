<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>School Admin | @yield('title')</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    @include('partials.favicon', ['schoolLogo' => auth()->user()?->school?->logo])

    <!-- Tailwind via Vite build (do not use cdn.tailwindcss.com — it JIT-compiles every page load) -->
    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/@alpinejs/collapse@3.x.x/dist/cdn.min.js"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    @stack('styles')
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>[x-cloak] { display: none !important; }</style>

    <!-- Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">

    <script>
        document.addEventListener('alpine:init', () => {
            @include('partials.exam-start-countdown-alpine')
            @include('partials.support-unread-alpine')
            Alpine.store('sidebarNav', {
                openKey: null,
                setOpen(key) {
                    this.openKey = key;
                },
                clear(key) {
                    if (this.openKey === key) {
                        this.openKey = null;
                    }
                },
            });
        });
        document.addEventListener('alpine:initialized', () => {
            document.documentElement.setAttribute('data-alpine-ready', '1');
        });

        function sidebarDropdown(key, isActive = false) {
            return {
                key: key,
                open: isActive,
                isActive: isActive,
                init() {
                    if (this.isActive) {
                        this.open = true;
                        Alpine.store('sidebarNav').setOpen(key);
                    }

                    this.$watch('$store.sidebarNav.openKey', (activeKey) => {
                        if (activeKey === key) {
                            this.open = true;
                            return;
                        }

                        if (activeKey === null && this.isActive) {
                            this.open = true;
                            Alpine.store('sidebarNav').setOpen(key);
                            return;
                        }

                        this.open = false;
                    });
                },
                toggle() {
                    if (this.open) {
                        if (this.isActive) {
                            return;
                        }

                        Alpine.store('sidebarNav').clear(key);
                        this.open = false;
                        return;
                    }

                    Alpine.store('sidebarNav').setOpen(key);
                    this.open = true;
                }
            };
        }
    </script>

    <style>
        body {
            font-family: 'Inter', sans-serif;
        }

        [x-cloak] {
            display: none !important;
        }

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
            background: rgba(255, 255, 255, 0.05);
            border-left-color: #3b82f6 !important;
        }

        .sidebar-parent-link {
            font-weight: 600;
            font-size: 0.875rem;
            letter-spacing: 0.01em;
        }

        .sidebar-parent-link.sidebar-section-open,
        .sidebar-parent-link.nav-link-active {
            color: #fff !important;
            background: rgba(255, 255, 255, 0.08) !important;
            border-left-color: #6366f1 !important;
        }

        .sidebar-submenu {
            margin: 0.2rem 0.5rem 0.55rem;
            padding: 0.35rem 0;
            border-radius: 0.625rem;
            background: rgba(0, 0, 0, 0.38);
            border-left: 2px solid rgba(96, 165, 250, 0.4);
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.04);
        }

        .sidebar-submenu a {
            display: block;
            margin: 0.1rem 0.35rem;
            padding: 0.45rem 0.65rem 0.45rem 2rem !important;
            border-radius: 0.5rem;
            font-size: 0.8125rem !important;
            font-weight: 500;
            line-height: 1.25rem;
            color: #94a3b8 !important;
            background: transparent !important;
            position: relative;
            transition: background 0.15s, color 0.15s;
        }

        .sidebar-submenu a::before {
            content: '';
            position: absolute;
            left: 0.85rem;
            top: 50%;
            transform: translateY(-50%);
            width: 5px;
            height: 5px;
            border-radius: 50%;
            background: rgba(148, 163, 184, 0.55);
            transition: background 0.15s;
        }

        .sidebar-submenu a:hover {
            color: #e2e8f0 !important;
            background: rgba(255, 255, 255, 0.06) !important;
        }

        .sidebar-submenu a:hover::before {
            background: #93c5fd;
        }

        .sidebar-submenu a.bg-white\/10,
        .sidebar-submenu a.text-white {
            color: #bfdbfe !important;
            background: rgba(37, 99, 235, 0.22) !important;
            box-shadow: inset 0 0 0 1px rgba(96, 165, 250, 0.22);
        }

        .sidebar-submenu a.bg-white\/10::before,
        .sidebar-submenu a.text-white::before {
            background: #60a5fa;
            box-shadow: 0 0 6px rgba(96, 165, 250, 0.55);
        }

        .admin-glass {
            background: rgba(255, 255, 255, 0.78);
            backdrop-filter: blur(14px);
        }

        .mobile-safe-scroll {
            -webkit-overflow-scrolling: touch;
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
                margin-left: 18rem;
            }
            .shell-main.shell-main--collapsed {
                margin-left: 0;
            }
        }
        .shell-main.shell-main--ready {
            transition: margin-left 0.3s ease;
        }

        /* Prevent horizontal scroll on phones */
        html, body {
            max-width: 100%;
            overflow-x: hidden;
        }
        .shell-main {
            min-width: 0;
            max-width: 100%;
        }

        @media (max-width: 639px) {
            .admin-wizard-step {
                width: 1.75rem;
                height: 1.75rem;
                font-size: 0.75rem;
            }
            .admin-wizard-step-label {
                max-width: 3.25rem;
                font-size: 0.5625rem;
            }
            .admin-wizard-step-line {
                margin-left: 0.2rem;
                margin-right: 0.2rem;
                margin-bottom: 1.1rem;
            }
            .exam-create-stat-pill {
                padding: 0.5rem 0.6rem;
            }
            .exam-create-stat-pill__value {
                font-size: 0.875rem;
            }
            .admin-notification-panel {
                width: min(20rem, calc(100vw - 1.25rem)) !important;
                right: 0;
            }
            .admin-welcome-banner {
                min-height: 8.5rem;
            }
        }

        /* Before Alpine: only show the active section's submenu (avoid expand-all then collapse) */
        html:not([data-alpine-ready]) .sidebar-submenu {
            display: none !important;
        }
        html:not([data-alpine-ready]) li:has(> a.nav-link-active) > .sidebar-submenu {
            display: block !important;
        }
    </style>
</head>

<body class="bg-gray-50 h-full overflow-x-hidden text-gray-900"
    x-data="{
        sidebarOpen: window.innerWidth >= 1024,
        isDesktop: window.innerWidth >= 1024,
        init() {
            const syncLayout = () => {
                const wasDesktop = this.isDesktop;
                this.isDesktop = window.innerWidth >= 1024;
                if (this.isDesktop) {
                    this.sidebarOpen = true;
                } else if (wasDesktop) {
                    this.sidebarOpen = false;
                }
            };

            syncLayout();
            window.addEventListener('resize', syncLayout);
        },
        closeSidebarOnMobile() {
            if (!this.isDesktop) {
                this.sidebarOpen = false;
            }
        }
    }">

    <div x-show="sidebarOpen && !isDesktop" x-transition.opacity @click="sidebarOpen = false"
        class="fixed inset-0 z-40 bg-slate-950/50 backdrop-blur-[2px] lg:hidden" x-cloak></div>

    <!-- Sidebar -->
    <div class="shell-sidebar fixed top-0 left-0 z-50 flex h-screen w-72 max-w-[88vw] flex-col bg-slate-950 text-white shadow-2xl"
        :class="{
            'shell-sidebar--open': sidebarOpen,
            'shell-sidebar--closed': !sidebarOpen,
            'shell-sidebar--ready': true
        }">
        <div class="shrink-0 border-b border-white/10 bg-gradient-to-b from-white/8 to-transparent px-4 py-4 sm:px-5">
            <div class="flex items-center justify-between gap-3 lg:justify-start">
                <div class="flex min-w-0 items-center justify-start">
                @if(auth()->user()?->school?->logo)
                <div class="mr-3 flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-white/10 bg-white/10 text-[10px] font-semibold uppercase tracking-wide text-cyan-200 sm:hidden">
                    {{ strtoupper(substr(auth()->user()?->school?->name ?? 'EP', 0, 2)) }}
                </div>
                <img src="{{ public_storage_url(auth()->user()->school->logo) }}" alt="School Logo"
                    class="mr-3 hidden h-11 w-11 shrink-0 rounded-xl border border-white/10 bg-white/90 object-contain p-1 shadow-sm sm:block">
                @else
                <div class="mr-3 flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-white/10 bg-white/10 text-[10px] font-semibold uppercase tracking-wide text-cyan-200 sm:h-11 sm:w-11 sm:text-xs">
                    {{ strtoupper(substr(auth()->user()?->school?->name ?? 'EP', 0, 2)) }}
                </div>
                @endif
                <div class="flex flex-col items-start min-w-0">
                    <span
                        class="mb-0.5 max-w-[145px] overflow-hidden text-ellipsis whitespace-nowrap text-sm font-semibold leading-tight text-white sm:max-w-[165px] sm:text-base"
                        title="{{ auth()->user()?->school?->name }}">
                        {{ Str::limit(auth()->user()?->school?->name ?? 'ExamPlatform Pro', 18) }}
                    </span>
                    <span class="text-[11px] font-medium uppercase tracking-[0.22em] text-cyan-300/85 sm:text-xs">
                        School Admin Panel
                    </span>
                </div>
                </div>
                <button type="button" @click="sidebarOpen = false"
                    class="inline-flex h-9 w-9 items-center justify-center rounded-full border border-white/10 bg-white/5 text-slate-300 transition hover:bg-white/10 hover:text-white lg:hidden">
                    <i class="bi bi-x-lg text-sm"></i>
                </button>
            </div>
        </div>
        <div class="mobile-safe-scroll flex-1 overflow-y-auto sidebar-scroll py-3">
            <ul class="flex flex-col space-y-1">
                @php
                $adminUser = auth('admin')->user();
                $questionOpen = request()->is('admin/questions*') || request()->is('admin/passages*');
                $examOpen = request()->is('admin/exams*');
                $usersOpen = request()->is('admin/staff*') || request()->is('admin/students*') ||
                request()->is('admin/requests/staff*');
                $showDashboard = $adminUser?->canAccessSidebarSection('dashboard');
                $showUsersSection = $adminUser?->canAccessSidebarSection('users');
                $canManageStudents = $adminUser?->canAccessSidebarSection('admissions');
                $canManageStaffRequests = $showUsersSection && $adminUser?->canManageStaffRequests();
                $canManageQuestionBank = $adminUser?->canAccessSidebarSection('question_bank');
                $canManageExams = $adminUser?->canAccessSidebarSection('exams');
                $canMonitorExams = $adminUser?->canAccessSidebarSection('live_exams');
                $canViewPracticeDemo = $adminUser?->canAccessSidebarSection('practice_demo');
                $canElearning = $adminUser?->canAccessSidebarSection('elearning');
                $canViewEvaluation = $adminUser?->canAccessSidebarSection('evaluation');
                $canViewReports = $adminUser?->canAccessSidebarSection('reports');
                $canManageSettings = $adminUser?->canAccessSidebarSection('settings');
                $canViewLogs = $adminUser?->canAccessSidebarSection('logs');
                $settingsOpen = request()->routeIs('admin.settings.*');

                @endphp

                <!-- Dashboard -->
                @if($showDashboard)
                <li>
                    <a class="flex items-center justify-between border-l-4 border-transparent px-5 py-3 text-gray-400 transition-colors hover:bg-white/5 hover:text-white {{ request()->routeIs('admin.dashboard') ? 'nav-link-active' : '' }}"
                        href="{{ route('admin.dashboard') }}" @click="closeSidebarOnMobile()">
                        <div><i class="bi bi-speedometer2 mr-2"></i> Dashboard</div>
                    </a>
                </li>
                @endif

                <!-- Admissions -->
                @if($canManageStudents)
                <li
                    x-data="sidebarDropdown('admin-admissions', {{ request()->routeIs('admin.students.create') || request()->routeIs('admin.students.bulk_create') || request()->routeIs('admin.students.batch.assign') ? 'true' : 'false' }})">
                    <a class="sidebar-parent-link flex items-center justify-between px-5 py-3 text-gray-400 hover:bg-white/5 hover:text-white transition-colors border-l-4 border-transparent {{ request()->routeIs('admin.students.create') || request()->routeIs('admin.students.bulk_create') || request()->routeIs('admin.students.batch.assign') ? 'nav-link-active' : '' }}"
                        href="#" @click.prevent="toggle()" :class="open ? 'sidebar-section-open' : ''">
                        <div><i class="bi bi-person-plus mr-2"></i> Admissions</div>
                        <i class="bi bi-chevron-down text-xs transition-transform"
                            :class="open ? 'rotate-180' : ''"></i>
                    </a>
                    <div x-show="open" class="sidebar-submenu">
                        <ul class="flex flex-col py-1">
                            <li><a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10 {{ request()->routeIs('admin.students.create') ? 'text-white bg-white/10' : '' }}"
                                    href="{{ route('admin.students.create') }}" @click="closeSidebarOnMobile()">New
                                    Admission</a></li>
                            <li><a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10 {{ request()->routeIs('admin.students.bulk_create') ? 'text-white bg-white/10' : '' }}"
                                    href="{{ route('admin.students.bulk_create') }}" @click="closeSidebarOnMobile()">Bulk Upload</a></li>

                            <li><a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10 {{ request()->routeIs('admin.students.batch.assign') ? 'text-white bg-white/10' : '' }}"
                                    href="{{ route('admin.students.batch.assign') }}" @click="closeSidebarOnMobile()">Batch Assignment</a></li>
                        </ul>
                    </div>
                </li>
                @endif

                <!-- Users (School Only) -->
                @if($showUsersSection && ($canManageStudents || $canManageStaffRequests))
                <li x-data="sidebarDropdown('admin-users', {{ $usersOpen ? 'true' : 'false' }})">
                    <a class="sidebar-parent-link flex items-center justify-between px-5 py-3 text-gray-400 hover:bg-white/5 hover:text-white transition-colors border-l-4 border-transparent {{ $usersOpen ? 'nav-link-active' : '' }}"
                        href="#" @click.prevent="toggle()" :class="open ? 'sidebar-section-open' : ''">
                        <div><i class="bi bi-people mr-2"></i> Users</div>
                        <i class="bi bi-chevron-down text-xs transition-transform"
                            :class="open ? 'rotate-180' : ''"></i>
                    </a>
                    <div x-show="open" class="sidebar-submenu">
                        <ul class="flex flex-col py-1">
                            @if($canManageStaffRequests)
                            <li>
                                <div class="px-5 py-2 text-gray-500 text-xs uppercase font-bold mt-2">Staff Management
                                </div>
                            </li>
                            <li>
                                <a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10 {{ request()->routeIs('admin.staff.index') || request()->routeIs('admin.staff.edit') ? 'text-white bg-white/10' : '' }}"
                                    href="{{ route('admin.staff.index') }}" @click="closeSidebarOnMobile()">Manage Staff</a>
                            </li>
                            <li>
                                <a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10 {{ request()->routeIs('admin.staff.workload*') ? 'text-white bg-white/10' : '' }}"
                                    href="{{ route('admin.staff.workload') }}" @click="closeSidebarOnMobile()">Staff workload</a>
                            </li>
                            <li>
                                <a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10 {{ request()->routeIs('admin.staff.create.*') ? 'text-white bg-white/10' : '' }}"
                                    href="{{ route('admin.staff.create.step1') }}" @click="closeSidebarOnMobile()">Add Staff</a>
                            </li>
                            <li>
                                <a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10"
                                    href="{{ route('admin.requests.staff.create') }}" @click="closeSidebarOnMobile()">Request Reset /
                                    Block</a>
                            </li>
                            @endif
                            @if($canManageStudents)
                            <li>
                                <div class="px-5 py-2 text-gray-500 text-xs uppercase font-bold mt-2">Students</div>
                            </li>
                            <li><a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10 {{ request()->routeIs('admin.students.index') ? 'text-white bg-white/10' : '' }}"
                                    href="{{ route('admin.students.index') }}" @click="closeSidebarOnMobile()">View
                                    Students</a></li>
                            <li><a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10 {{ request()->routeIs('admin.olympiad-registrants.*') ? 'text-white bg-white/10' : '' }}"
                                    href="{{ route('admin.olympiad-registrants.index') }}" @click="closeSidebarOnMobile()">Olympiad
                                    registrants</a></li>
                            <li><a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10 {{ request()->routeIs('admin.students.reset-attempt*') ? 'sidebar-sub-link-active text-white bg-white/10' : '' }}"
                                    href="{{ route('admin.students.reset-attempt') }}" @click="closeSidebarOnMobile()">Reset Attempt</a></li>
                            <li><a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10 {{ request()->routeIs('admin.students.request-block*') ? 'sidebar-sub-link-active text-white bg-white/10' : '' }}"
                                    href="{{ route('admin.students.request-block') }}" @click="closeSidebarOnMobile()">Request Block Student</a></li>
                            @endif
                        </ul>
                    </div>
                </li>
                @endif

                <!-- Question Bank -->
                @if($canManageQuestionBank)
                <li x-data="sidebarDropdown('admin-question-bank', {{ $questionOpen ? 'true' : 'false' }})">
                    <a class="sidebar-parent-link flex items-center justify-between px-5 py-3 text-gray-400 border-l-4 border-transparent hover:bg-white/5 hover:text-white transition-colors {{ $questionOpen ? 'nav-link-active' : '' }}"
                        href="#" @click.prevent="toggle()" :class="open ? 'sidebar-section-open' : ''">
                        <div>
                            <i class="bi bi-collection mr-2"></i>
                            Question Bank
                        </div>
                        <i class="bi bi-chevron-down text-xs transition-transform"
                            :class="open ? 'rotate-180' : ''"></i>
                    </a>

                    <div x-show="open" class="sidebar-submenu">
                        <ul class="flex flex-col py-1">

                            <li>
                                <a href="{{ route('admin.questions.index') }}" @click="closeSidebarOnMobile()" class="block px-5 py-2 pl-11 text-sm
                                {{ request()->routeIs('admin.questions.index')
                                    ? 'text-white bg-white/10'
                                    : 'text-gray-400 hover:text-white hover:bg-white/10' }}">
                                    All Questions (MCQ)
                                </a>
                            </li>

                            <li>
                                <a href="{{ route('admin.questions.create') }}" @click="closeSidebarOnMobile()" class="block px-5 py-2 pl-11 text-sm
                                  {{ request()->routeIs('admin.questions.create')
                                    ? 'text-white bg-white/10'
                                    : 'text-gray-400 hover:text-white hover:bg-white/10' }}">
                                    Add New Question
                                </a>
                            </li>

                            <li>
                                <a href="{{ route('admin.questions.bulk.form') }}" @click="closeSidebarOnMobile()" class="block px-5 py-2 pl-11 text-sm
                                  {{ request()->routeIs('admin.questions.bulk.*')
                                    ? 'text-white bg-white/10'
                                    : 'text-gray-400 hover:text-white hover:bg-white/10' }}">
                                    Bulk Upload
                                </a>
                            </li>

                            <li>
                                <a href="{{ route('admin.passages.index') }}" @click="closeSidebarOnMobile()" class="block px-5 py-2 pl-11 text-sm
                                {{ request()->routeIs('admin.passages.index', 'admin.passages.edit')
                                    ? 'text-white bg-white/10'
                                    : 'text-gray-400 hover:text-white hover:bg-white/10' }}">
                                    Passages
                                </a>
                            </li>

                            <li>
                                <a href="{{ route('admin.passages.create') }}" @click="closeSidebarOnMobile()" class="block px-5 py-2 pl-11 text-sm
                                {{ request()->routeIs('admin.passages.create')
                                    ? 'text-white bg-white/10'
                                    : 'text-gray-400 hover:text-white hover:bg-white/10' }}">
                                    Add Passage
                                </a>
                            </li>
                        </ul>
                    </div>
                </li>
                @endif

                <!-- Exams -->
                @if($canManageExams)
                <li x-data="sidebarDropdown('admin-exams', {{ $examOpen ? 'true' : 'false' }})">
                    <a class="sidebar-parent-link flex items-center justify-between px-5 py-3 text-gray-400 border-l-4 border-transparent hover:bg-white/5 hover:text-white transition-colors {{ $examOpen ? 'nav-link-active' : '' }}"
                        href="#" @click.prevent="toggle()" :class="open ? 'sidebar-section-open' : ''">
                        <div>
                            <i class="bi bi-file-earmark-text mr-2"></i>
                            Exams
                        </div>
                        <i class="bi bi-chevron-down text-xs transition-transform"
                            :class="open ? 'rotate-180' : ''"></i>
                    </a>

                    <div x-show="open" class="sidebar-submenu">
                        <ul class="flex flex-col py-1">

                            <li>
                                <a href="{{ route('admin.exams.create') }}" @click="closeSidebarOnMobile()" class="block px-5 py-2 pl-11 text-sm
                                    {{ request()->routeIs('admin.exams.create')
                                        ? 'text-white bg-white/10'
                                        : 'text-gray-400 hover:text-white hover:bg-white/10' }}">
                                    Create Exam
                                </a>
                            </li>

                            <li>
                                <a href="{{ route('admin.exams.index') }}" @click="closeSidebarOnMobile()" class="block px-5 py-2 pl-11 text-sm
                                {{ request()->routeIs('admin.exams.index')
                                    ? 'text-white bg-white/10'
                                    : 'text-gray-400 hover:text-white hover:bg-white/10' }}">
                                    Manage Exams
                                </a>
                            </li>

                        </ul>
                    </div>
                </li>
                @endif


                <!-- Live Exams -->
                @if($canMonitorExams)
                <li x-data="sidebarDropdown('admin-live-exams', {{ (request()->routeIs('admin.live-exams.index') || request()->routeIs('admin.exams.monitor') || request()->routeIs('admin.exams.monitor.data')) ? 'true' : 'false' }})">
                    <a class="sidebar-parent-link flex items-center justify-between px-5 py-3 text-gray-400 hover:bg-white/5 hover:text-white transition-colors border-l-4 border-transparent {{ (request()->routeIs('admin.live-exams.index') || request()->routeIs('admin.exams.monitor') || request()->routeIs('admin.exams.monitor.data')) ? 'nav-link-active' : '' }}"
                        href="#" @click.prevent="toggle()" :class="open ? 'sidebar-section-open' : ''">
                        <div><i class="bi bi-camera-video mr-2"></i> Live Exams</div>
                        <i class="bi bi-chevron-down text-xs transition-transform"
                            :class="open ? 'rotate-180' : ''"></i>
                    </a>
                    <div x-show="open" class="sidebar-submenu">
                        <ul class="flex flex-col py-1">
                            <li>
                                <a href="{{ route('admin.live-exams.index', ['filter' => 'live']) }}" @click="closeSidebarOnMobile()" class="block px-5 py-2 pl-11 text-sm 
                                        {{ request()->routeIs('admin.exams.monitor') || request()->routeIs('admin.live-exams.index')
                                    ? 'text-white bg-white/10'
                                    : 'text-gray-400 hover:text-white hover:bg-white/10' }}">
                                    Live Exam Monitor
                                </a>
                            </li>
                            <!-- <li><a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10"
                                    href="#">Student Camera Grid</a></li>
                            <li><a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10"
                                    href="#">Issue Warning</a></li>
                            <li><a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10"
                                    href="#">Remove Student</a></li>
                            <li><a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10"
                                    href="#">Extend Time</a></li> -->
                        </ul>
                    </div>
                </li>
                @endif

                <!-- Practice / Demo Exams -->
                @if($canViewPracticeDemo)
                <li x-data="sidebarDropdown('admin-practice-demo', {{ (request()->routeIs('admin.exams.practice') || request()->routeIs('admin.exams.solution') || request()->routeIs('admin.exams.practice.solutions')) ? 'true' : 'false' }})">
                    <a class="sidebar-parent-link flex items-center justify-between px-5 py-3 text-gray-400 hover:bg-white/5 hover:text-white transition-colors border-l-4 border-transparent {{ (request()->routeIs('admin.exams.practice') || request()->routeIs('admin.exams.solution') || request()->routeIs('admin.exams.practice.solutions')) ? 'nav-link-active' : '' }}"
                        href="#" @click.prevent="toggle()" :class="open ? 'sidebar-section-open' : ''">
                        <div><i class="bi bi-laptop mr-2"></i> Practice / Demo</div>
                        <i class="bi bi-chevron-down text-xs transition-transform"
                            :class="open ? 'rotate-180' : ''"></i>
                    </a>
                    <div x-show="open" class="sidebar-submenu">
                        <ul class="flex flex-col py-1">
                            <li>
                                <a href="{{ route('admin.exams.practice') }}" @click="closeSidebarOnMobile()"
                                    class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10 {{ request()->routeIs('admin.exams.practice') ? 'sidebar-sub-link-active text-white bg-white/10' : '' }}">
                                    Practice Exam
                                </a>
                            </li>

                            <li>
                                <a href="{{ route('admin.exams.practice.solutions') }}" @click="closeSidebarOnMobile()"
                                    class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10 {{ (request()->routeIs('admin.exams.practice.solutions') || request()->routeIs('admin.exams.solution')) ? 'sidebar-sub-link-active text-white bg-white/10' : '' }}">
                                    Solution View
                                </a>
                            </li>


                        </ul>
                    </div>
                </li>
                @endif
                <!-- Elearning -->
                @if(isset($canElearning) && $canElearning)
                <li x-data="sidebarDropdown('admin-elearning', {{ request()->routeIs('admin.elearning.*') ? 'true' : 'false' }})">
                    <a class="sidebar-parent-link flex items-center justify-between px-5 py-3 text-gray-400 hover:bg-white/5 hover:text-white transition-colors border-l-4 border-transparent {{ request()->routeIs('admin.elearning.*') ? 'nav-link-active' : '' }}"
                        href="#" @click.prevent="toggle()" :class="open ? 'sidebar-section-open' : ''">
                        <div><i class="bi bi-laptop mr-2"></i> E-learning</div>
                        <i class="bi bi-chevron-down text-xs transition-transform"
                            :class="open ? 'rotate-180' : ''"></i>
                    </a>

                    <div x-show="open" class="sidebar-submenu">
                        <ul class="flex flex-col py-1">
                            <li>
                                <a href="{{ route('admin.elearning.create') }}" @click="closeSidebarOnMobile()"
                                    class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10">
                                    Add E-learning
                                </a>
                            </li>
                        </ul>
                    </div>
                </li>
                @endif

                <!-- Evaluation & Results -->
                @if($canViewEvaluation)
                <li x-data="sidebarDropdown('admin-evaluation', {{ (request()->routeIs('admin.results.*') || request()->routeIs('admin.results.attempts') || request()->routeIs('admin.results.viewAttempt') || request()->routeIs('admin.results.list')) ? 'true' : 'false' }})">
                    <a class="sidebar-parent-link flex items-center justify-between px-5 py-3 text-gray-400 hover:bg-white/5 hover:text-white transition-colors border-l-4 border-transparent {{ (request()->routeIs('admin.results.*') || request()->routeIs('admin.results.attempts') || request()->routeIs('admin.results.viewAttempt') || request()->routeIs('admin.results.list')) ? 'nav-link-active' : '' }}"
                        href="#" @click.prevent="toggle()" :class="open ? 'sidebar-section-open' : ''">
                        <div><i class="bi bi-check2-square mr-2"></i> Evaluation</div>
                        <i class="bi bi-chevron-down text-xs transition-transform"
                            :class="open ? 'rotate-180' : ''"></i>
                    </a>
                    <div x-show="open" class="sidebar-submenu">
                        <ul class="flex flex-col py-1">
                            <li>
                                <a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10 {{ request()->routeIs('admin.results.pending') ? 'sidebar-sub-link-active text-white bg-white/10' : '' }}"
                                    href="{{ route('admin.results.pending') }}" @click="closeSidebarOnMobile()">
                                    Auto Evaluation
                                </a>
                            </li>
                            <li>
                                <a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10 {{ request()->routeIs('admin.results.answer-key') ? 'sidebar-sub-link-active text-white bg-white/10' : '' }}"
                                    href="{{ route('admin.results.answer-key') }}" @click="closeSidebarOnMobile()">
                                    Answer Key
                                </a>
                            </li>

                            <li>
                                <a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10 {{ (request()->routeIs('admin.results.attempts') || request()->routeIs('admin.results.viewAttempt')) ? 'sidebar-sub-link-active text-white bg-white/10' : '' }}"
                                    href="{{ route('admin.results.attempts') }}" @click="closeSidebarOnMobile()">
                                    Manual Checking
                                </a>
                            </li>
                            <li>
                                <a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10 {{ request()->routeIs('admin.results.list') ? 'sidebar-sub-link-active text-white bg-white/10' : '' }}"
                                    href="{{ route('admin.results.list') }}" @click="closeSidebarOnMobile()">
                                    Approved Results
                                </a>
                            </li>
                        </ul>
                    </div>
                </li>
                @endif

                <!-- Reports -->
                @if($canViewReports)
                <li x-data="sidebarDropdown('admin-reports', {{ request()->routeIs('admin.reports.*') ? 'true' : 'false' }})">
                    <a class="sidebar-parent-link flex items-center justify-between px-5 py-3 text-gray-400 hover:bg-white/5 hover:text-white transition-colors border-l-4 border-transparent {{ request()->routeIs('admin.reports.*') ? 'nav-link-active' : '' }}"
                        href="#" @click.prevent="toggle()" :class="open ? 'sidebar-section-open' : ''">
                        <div><i class="bi bi-bar-chart mr-2"></i> Reports</div>
                        <i class="bi bi-chevron-down text-xs transition-transform"
                            :class="open ? 'rotate-180' : ''"></i>
                    </a>
                    <div x-show="open" class="sidebar-submenu">
                        <ul class="flex flex-col py-1">
                            <li><a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10 {{ request()->routeIs('admin.reports.index') ? 'text-white bg-white/10' : '' }}"
                                    href="{{ route('admin.reports.index') }}" @click="closeSidebarOnMobile()">Overview</a></li>
                            <li><a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10 {{ request()->routeIs('admin.reports.exams') || request()->routeIs('admin.reports.exams.detail') ? 'text-white bg-white/10' : '' }}"
                                    href="{{ route('admin.reports.exams') }}" @click="closeSidebarOnMobile()">Exam Reports</a></li>
                            <li><a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10 {{ request()->routeIs('admin.reports.analytics') ? 'text-white bg-white/10' : '' }}"
                                    href="{{ route('admin.reports.analytics') }}" @click="closeSidebarOnMobile()">Performance Analytics</a></li>
                        </ul>
                    </div>
                </li>
                @endif

                <!-- School Settings -->
                @if($canManageSettings)
                <li
                    x-data="sidebarDropdown('admin-settings', {{ $settingsOpen ? 'true' : 'false' }})">
                    <a class="sidebar-parent-link flex items-center justify-between px-5 py-3 text-gray-400 hover:bg-white/5 hover:text-white transition-colors border-l-4 border-transparent {{ $settingsOpen ? 'nav-link-active' : '' }}"
                        href="#" @click.prevent="toggle()" :class="open ? 'sidebar-section-open' : ''">
                        <div><i class="bi bi-gear mr-2"></i> Settings</div>
                        <i class="bi bi-chevron-down text-xs transition-transform"
                            :class="open ? 'rotate-180' : ''"></i>
                    </a>
                    <div x-show="open" class="sidebar-submenu">
                        <ul class="flex flex-col py-1">
                            <li><a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10 {{ request()->routeIs('admin.settings.school') ? 'text-white bg-white/10' : '' }}"
                                    href="{{ route('admin.settings.school') }}" @click="closeSidebarOnMobile()">School Profile</a></li>
                            <li><a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10 {{ request()->routeIs('admin.settings.exam_rules') ? 'text-white bg-white/10' : '' }}"
                                    href="{{ route('admin.settings.exam_rules') }}" @click="closeSidebarOnMobile()">Exam Rules</a></li>
                            <li><a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10 {{ request()->routeIs('admin.settings.notifications') ? 'text-white bg-white/10' : '' }}"
                                    href="{{ route('admin.settings.notifications') }}" @click="closeSidebarOnMobile()">Notification Settings</a></li>
                            @if(($adminUser->role ?? '') === 'school_admin')
                            <li><a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10 {{ request()->routeIs('admin.settings.ticket_assign*') ? 'text-white bg-white/10' : '' }}"
                                    href="{{ route('admin.settings.ticket_assign') }}" @click="closeSidebarOnMobile()">Ticket auto-assign</a></li>
                            @endif
                        </ul>
                    </div>
                </li>
                @endif

                <li>
                    <a class="flex items-center justify-between border-l-4 border-transparent px-5 py-3 text-gray-400 transition-colors hover:bg-white/5 hover:text-white {{ request()->routeIs('admin.support*') ? 'nav-link-active' : '' }}"
                        href="{{ route('admin.support.index') }}" @click="closeSidebarOnMobile()">
                        <div><i class="bi bi-life-preserver mr-2"></i> Support</div>
                        @include('partials.support-unread-badge', ['url' => route('admin.support.unread-count')])
                    </a>
                </li>

                <!-- Logs -->
                @if($canViewLogs)
                <li x-data="sidebarDropdown('admin-logs', {{ request()->routeIs('admin.security.logs', 'admin.activity.logs', 'admin.violation.logs', 'admin.reports.violation-terminations*') ? 'true' : 'false' }})">
                    <a class="sidebar-parent-link flex items-center justify-between px-5 py-3 text-gray-400 hover:bg-white/5 hover:text-white transition-colors border-l-4 border-transparent {{ request()->routeIs('admin.security.logs', 'admin.activity.logs', 'admin.violation.logs', 'admin.reports.violation-terminations*') ? 'nav-link-active' : '' }}"
                        href="#" @click.prevent="toggle()" :class="open ? 'sidebar-section-open' : ''">
                        <div><i class="bi bi-journal-text mr-2"></i> Logs</div>
                        <i class="bi bi-chevron-down text-xs transition-transform"
                            :class="open ? 'rotate-180' : ''"></i>
                    </a>
                    <div x-show="open" class="sidebar-submenu">
                        <ul class="flex flex-col py-1">
                            <li>
                                <a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10 {{ request()->routeIs('admin.activity.logs') ? 'text-white bg-white/10' : '' }}"
                                    href="{{ route('admin.activity.logs') }}" @click="closeSidebarOnMobile()">
                                    Activity Logs
                                </a>
                            </li>
                            <li>
                                <a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10 {{ request()->routeIs('admin.security.logs') ? 'text-white bg-white/10' : '' }}"
                                    href="{{ route('admin.security.logs') }}" @click="closeSidebarOnMobile()">
                                    Login History
                                </a>
                            </li>
                            <li>
                                <a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10 {{ request()->routeIs('admin.violation.logs', 'admin.reports.violation-terminations*') ? 'text-white bg-white/10' : '' }}"
                                    href="{{ route('admin.violation.logs') }}" @click="closeSidebarOnMobile()">
                                    Violation Logs
                                </a>
                            </li>
                        </ul>
                    </div>
                </li>
                @endif

            </ul>
        </div>
        </div>

    <!-- Main Content -->
    <div class="shell-main min-h-screen flex flex-col"
        :class="{
            'shell-main--collapsed': !(sidebarOpen && isDesktop),
            'shell-main--ready': true
        }">
        <!-- Topbar -->
        <nav class="admin-glass sticky top-0 z-30 flex items-center justify-between gap-2 border-b border-white/60 px-3 py-3 shadow-sm sm:px-6 lg:px-8">
            <div class="flex min-w-0 items-center gap-2 sm:gap-4">
                <button type="button" @click.stop="sidebarOpen = !sidebarOpen"
                    class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl border border-slate-200 bg-white text-gray-600 shadow-sm transition hover:border-slate-300 hover:text-slate-900 focus:outline-none sm:h-11 sm:w-11">
                    <i class="bi bi-list text-xl sm:text-2xl"></i>
                </button>
                <div class="min-w-0">
                    <p class="text-[10px] font-semibold uppercase tracking-[0.24em] text-slate-400 sm:text-[11px]">Admin Panel</p>
                    <h5 class="mb-0 truncate text-sm font-semibold text-slate-800 sm:text-lg">@yield('title')</h5>
                </div>
            </div>
            <div class="flex shrink-0 items-center gap-2 sm:gap-4">
                <div class="hidden text-right sm:block">
                    <small class="block leading-tight text-gray-500">Welcome, {{ auth()->user()->name ?? 'Admin'
                        }}</small>
                    <span class="block max-w-[220px] truncate font-semibold text-gray-800">{{ auth()->user()?->school?->name ?? 'School' }}</span>
                </div>
                @include('partials.notification-dropdown', [
                'notifications' => $notificationPreviewItems ?? collect(),
                'unreadCount' => $unreadNotificationsCount ?? 0,
                'unreadCountRoute' => route('admin.notifications.unreadCount'),
                'allNotificationsUrl' => route('admin.notifications'),
                'refreshInterval' => 10000,
                'soundPreference' => $notificationSoundPreference ?? ['tone' => 'chime', 'custom_sound_name' => null,
                'custom_sound_url' => null],
                'soundPreferenceUpdateUrl' => route('admin.notifications.soundPreference.update'),
                ])
                <!-- Profile Dropdown -->
                <div class="relative" x-data="{ open: false }">
                    <button
                        class="flex h-10 w-10 items-center justify-center overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm focus:outline-none"
                        @click="open = !open" @click.away="open = false">
                        <i class="bi bi-person-fill text-gray-500 text-xl"></i>
                    </button>
                    <ul x-show="open" x-cloak
                        class="absolute right-0 mt-2 w-48 bg-white rounded-md shadow-lg py-1 z-50 border border-gray-100">
                        <li class="px-4 py-2 border-b border-gray-100">
                            <span class="font-bold text-gray-800">{{ auth()->user()->name ?? 'Admin' }}</span>
                        </li>
                        <li>
                            <a href="{{ route('admin.profile') }}"
                                class="w-full text-left px-4 py-2 text-gray-700 hover:bg-gray-50 flex items-center transition-colors">
                                <i class="bi bi-person-gear mr-2"></i> Profile
                            </a>
                        </li>
                        <li>
                            <form id="logout-form" method="POST" action="{{ route('admin.logout') }}" class="m-0">
                                @csrf
                                <button
                                    class="w-full text-left px-4 py-2 text-red-600 hover:bg-red-50 flex items-center transition-colors"
                                    type="submit">
                                    <i class="bi bi-box-arrow-right mr-2"></i> Logout
                                </button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </nav>

        <!-- Page Content -->
        <div class="min-w-0 flex-1 overflow-x-hidden p-3 sm:p-6 lg:p-8">
            @yield('content')
        </div>
    </div>

    @include('partials.live-search-script')
    @include('partials.app-confirm-dialog')
    @include('partials.copy-text-script')
</body>
@stack('script')

</html>
