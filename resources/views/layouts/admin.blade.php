<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>School Admin | @yield('title')</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    @include('partials.favicon', ['schoolLogo' => auth()->user()?->school?->logo])

    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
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

        function adminSidebarShape() {
            const viewHeight = 878;
            const flatPath = 'M255 0C263.837 0 271 7.1634 271 16V862C271 870.837 263.837 878 255 878H16C7.1634 878 0 870.837 0 862V16C0 7.1634 7.1634 0 16 0H255Z';

            const buildNotchPath = (cy) => {
                const y = Math.round(cy * 10) / 10;
                return `M255 0C263.837 0 271 7.1634 271 16V${y - 41.5}C271 ${y - 31.5} 261.939 ${y - 23.7} 254.883 ${y - 16.6}C250.476 ${y - 12.2} 248 ${y - 6.2} 248 ${y}C248 ${y + 6.2} 250.476 ${y + 12.2} 254.883 ${y + 16.6}C261.938 ${y + 23.7} 271 ${y + 31.5} 271 ${y + 61.5}V862C271 870.837 263.837 878 255 878H16C7.1634 878 0 870.837 0 862V16C0 7.1634 7.1634 0 16 0H255Z`;
            };

            return {
                sidebarPath: flatPath,
                init() {
                    this.$nextTick(() => {
                        this.updateNotch();
                        window.addEventListener('resize', () => this.updateNotch());
                        const scroller = this.$refs.sidebarNav;
                        if (scroller) {
                            scroller.addEventListener('scroll', () => this.updateNotch(), { passive: true });
                        }
                    });
                },
                updateNotch() {
                    if (window.innerWidth < 1024) {
                        return;
                    }

                    const sidebar = this.$el;
                    const active = sidebar.querySelector('.sidebar-sub-link-active')
                        || sidebar.querySelector('.admin-sidebar-link.nav-link-active:not(.sidebar-parent-link)')
                        || sidebar.querySelector('.sidebar-parent-link.nav-link-active');

                    if (!active) {
                        this.sidebarPath = flatPath;
                        return;
                    }

                    const sidebarRect = sidebar.getBoundingClientRect();
                    const activeRect = active.getBoundingClientRect();
                    const centerPx = activeRect.top - sidebarRect.top + (activeRect.height / 2);
                    const scale = viewHeight / sidebarRect.height;
                    const cy = centerPx * scale;
                    const clampedCy = Math.max(70, Math.min(viewHeight - 70, cy));

                    this.sidebarPath = buildNotchPath(clampedCy);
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
            background: rgba(51, 134, 183, 0.25);
            border-radius: 3px;
        }

        .sidebar-scroll {
            scrollbar-width: thin;
            scrollbar-color: rgba(51, 134, 183, 0.25) transparent;
        }

        .admin-sidebar-link {
            position: relative;
            color: #9596a3;
        }

        .admin-sidebar-link:hover {
            color: #4b5563;
            background: transparent;
        }

        .admin-sidebar-link.nav-link-active {
            color: #3386b7 !important;
        }

        .admin-sidebar-link.nav-link-active::after,
        .sidebar-parent-link.nav-link-active::after,
        .sidebar-sub-link-active::after {
            content: '';
            position: absolute;
            right: 3px;
            top: 50%;
            z-index: 20;
            width: 9px;
            height: 9px;
            border-radius: 9999px;
            background: #3386b7;
            transform: translateY(-50%);
            pointer-events: none;
        }

        .sidebar-submenu a {
            position: relative;
        }

        .sidebar-sub-link-active::after {
            right: calc(-0.75rem + 3px);
        }

        .sidebar-parent-link.nav-link-active:has(+ .sidebar-submenu .sidebar-sub-link-active)::after {
            content: none;
        }

        @media (max-width: 1023px) {
            .admin-sidebar-link.nav-link-active::after,
            .sidebar-parent-link.nav-link-active::after,
            .sidebar-sub-link-active::after {
                content: none;
            }
        }

        .nav-link-active {
            color: #3386b7 !important;
            background: transparent !important;
            border-left-color: transparent !important;
        }

        .sidebar-parent-link {
            font-weight: 600;
            font-size: 0.875rem;
            letter-spacing: 0.01em;
        }

        .sidebar-parent-link.sidebar-section-open,
        .sidebar-parent-link.nav-link-active {
            color: #3386b7 !important;
            background: transparent !important;
            border-left-color: transparent !important;
        }

        .sidebar-submenu {
            margin: 0.15rem 0.75rem 0.45rem;
            padding: 0.25rem 0;
            border-radius: 0.75rem;
            background: #f8f9fc;
            border-left: 2px solid rgba(51, 134, 183, 0.25);
            box-shadow: none;
        }

        .sidebar-submenu a {
            display: block;
            margin: 0.08rem 0.35rem;
            padding: 0.42rem 0.65rem 0.42rem 2rem !important;
            border-radius: 0.5rem;
            font-size: 0.8125rem !important;
            font-weight: 500;
            line-height: 1.25rem;
            color: #9596a3 !important;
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
            background: rgba(149, 150, 163, 0.55);
            transition: background 0.15s;
        }

        .sidebar-submenu a:hover {
            color: #374151 !important;
            background: #eef2f7 !important;
        }

        .sidebar-submenu a:hover::before {
            background: #3386b7;
        }

        .sidebar-submenu a.bg-white\/10,
        .sidebar-submenu a.text-white {
            color: #3386b7 !important;
            background: rgba(51, 134, 183, 0.1) !important;
            box-shadow: none;
        }

        .sidebar-submenu a.bg-white\/10::before,
        .sidebar-submenu a.text-white::before {
            background: #3386b7;
            box-shadow: none;
        }

        .admin-glass {
            background: #fff;
            backdrop-filter: none;
        }

        .mobile-safe-scroll {
            -webkit-overflow-scrolling: touch;
        }
    </style>
</head>

<body class="admin-shell bg-[#FBFBFD] h-full text-gray-900"
    x-data="{
        sidebarOpen: window.innerWidth >= 1024,
        isDesktop: window.innerWidth >= 1024,
        init() {
            const syncLayout = () => {
                this.isDesktop = window.innerWidth >= 1024;
                if (this.isDesktop) {
                    this.sidebarOpen = true;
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
    }" x-cloak>

    <div x-show="sidebarOpen && !isDesktop" x-transition.opacity @click="sidebarOpen = false"
        class="fixed inset-0 z-40 bg-slate-950/50 backdrop-blur-[2px] lg:hidden"></div>

    <!-- Sidebar -->
    <div class="admin-sidebar fixed top-0 left-0 z-50 flex h-screen flex-col text-gray-700 transition-transform duration-300 admin-sidebar-mobile lg:bg-transparent"
        :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
        x-data="adminSidebarShape()"
        x-init="init()">
        <svg class="admin-sidebar-bg absolute inset-0 hidden h-full w-full lg:block" preserveAspectRatio="none" viewBox="0 0 271 878" aria-hidden="true">
            <path :d="sidebarPath" fill="#ffffff"/>
        </svg>
        <div class="relative z-10 flex h-full min-h-0 flex-col">
        <div class="shrink-0 px-5 py-5">
            <div class="flex items-center justify-between gap-3 lg:justify-start">
                <div class="flex min-w-0 items-center gap-3">
                    <div class="flex h-[53px] w-[53px] shrink-0 items-center justify-center rounded-[13px] bg-[#3386B7] text-white shadow-sm">
                        @if(auth()->user()?->school?->logo)
                            <img src="{{ asset('storage/' . auth()->user()->school->logo) }}" alt="Logo" class="h-8 w-8 rounded-md object-contain">
                        @else
                            <i class="bi bi-mortarboard-fill text-2xl"></i>
                        @endif
                    </div>
                    <span class="text-xl font-bold tracking-tight text-gray-900">{{ config('app.name', 'VidyaSetu') }}</span>
                </div>
                <button type="button" @click="sidebarOpen = false"
                    class="inline-flex h-9 w-9 items-center justify-center rounded-full border border-gray-200 text-gray-500 transition hover:bg-gray-50 lg:hidden">
                    <i class="bi bi-x-lg text-sm"></i>
                </button>
            </div>
        </div>
        <div class="mobile-safe-scroll admin-sidebar-scroll sidebar-scroll flex-1 overflow-y-auto pb-4" x-ref="sidebarNav">
            <ul class="flex flex-col space-y-1">
                @php
                $adminUser = auth('admin')->user();
                $questionOpen = request()->is('admin/questions*');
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
                    <a class="admin-sidebar-link flex items-center justify-between border-l-4 border-transparent px-5 py-3 transition-colors {{ request()->routeIs('admin.dashboard') ? 'nav-link-active' : '' }}"
                        href="{{ route('admin.dashboard') }}" @click="closeSidebarOnMobile()">
                        <div><i class="bi bi-speedometer2 mr-2"></i> Dashboard</div>
                    </a>
                </li>
                @endif

                <!-- Admissions -->
                @if($canManageStudents)
                <li
                    x-data="sidebarDropdown('admin-admissions', {{ request()->routeIs('admin.students.create') || request()->routeIs('admin.students.bulk_create') || request()->routeIs('admin.students.batch.assign') ? 'true' : 'false' }})">
                    <a class="sidebar-parent-link admin-sidebar-link flex items-center justify-between px-5 py-3 transition-colors border-l-4 border-transparent {{ request()->routeIs('admin.students.create') || request()->routeIs('admin.students.bulk_create') || request()->routeIs('admin.students.batch.assign') ? 'nav-link-active' : '' }}"
                        href="#" @click.prevent="toggle()" :class="open ? 'sidebar-section-open' : ''">
                        <div><i class="bi bi-person-plus mr-2"></i> Admissions</div>
                        <i class="bi bi-chevron-down text-xs transition-transform"
                            :class="open ? 'rotate-180' : ''"></i>
                    </a>
                    <div x-show="open" x-collapse class="sidebar-submenu">
                        <ul class="flex flex-col py-1">
                            <li><a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10 {{ request()->routeIs('admin.students.create') ? 'sidebar-sub-link-active text-white bg-white/10' : '' }}"
                                    href="{{ route('admin.students.create') }}" @click="closeSidebarOnMobile()">New
                                    Admission</a></li>
                            <li><a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10 {{ request()->routeIs('admin.students.bulk_create') ? 'sidebar-sub-link-active text-white bg-white/10' : '' }}"
                                    href="{{ route('admin.students.bulk_create') }}" @click="closeSidebarOnMobile()">Bulk Upload</a></li>

                            <li><a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10 {{ request()->routeIs('admin.students.batch.assign') ? 'sidebar-sub-link-active text-white bg-white/10' : '' }}"
                                    href="{{ route('admin.students.batch.assign') }}" @click="closeSidebarOnMobile()">Batch Assignment</a></li>
                        </ul>
                    </div>
                </li>
                @endif

                <!-- Users (School Only) -->
                @if($showUsersSection && ($canManageStudents || $canManageStaffRequests))
                <li x-data="sidebarDropdown('admin-users', {{ $usersOpen ? 'true' : 'false' }})">
                    <a class="sidebar-parent-link admin-sidebar-link flex items-center justify-between px-5 py-3 transition-colors border-l-4 border-transparent {{ $usersOpen ? 'nav-link-active' : '' }}"
                        href="#" @click.prevent="toggle()" :class="open ? 'sidebar-section-open' : ''">
                        <div><i class="bi bi-people mr-2"></i> Users</div>
                        <i class="bi bi-chevron-down text-xs transition-transform"
                            :class="open ? 'rotate-180' : ''"></i>
                    </a>
                    <div x-show="open" x-collapse class="sidebar-submenu">
                        <ul class="flex flex-col py-1">
                            @if($canManageStaffRequests)
                            <li>
                                <div class="px-5 py-2 text-gray-500 text-xs uppercase font-bold mt-2">Staff Management
                                </div>
                            </li>
                            <li>
                                <a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10 {{ request()->routeIs('admin.staff.index') || request()->routeIs('admin.staff.edit') ? 'sidebar-sub-link-active text-white bg-white/10' : '' }}"
                                    href="{{ route('admin.staff.index') }}" @click="closeSidebarOnMobile()">Manage Staff</a>
                            </li>
                            <li>
                                <a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10 {{ request()->routeIs('admin.staff.create.*') ? 'sidebar-sub-link-active text-white bg-white/10' : '' }}"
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
                            <li><a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10 {{ request()->routeIs('admin.students.index') ? 'sidebar-sub-link-active text-white bg-white/10' : '' }}"
                                    href="{{ route('admin.students.index') }}" @click="closeSidebarOnMobile()">View
                                    Students</a></li>
                            <li><a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10"
                                    href="#">Reset Attempt</a></li>
                            <li><a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10"
                                    href="#">Request Block Student</a></li>
                            @endif
                        </ul>
                    </div>
                </li>
                @endif

                <!-- Question Bank -->
                @if($canManageQuestionBank)
                <li x-data="sidebarDropdown('admin-question-bank', {{ $questionOpen ? 'true' : 'false' }})">
                    <a class="sidebar-parent-link admin-sidebar-link flex items-center justify-between px-5 py-3 border-l-4 border-transparent transition-colors {{ $questionOpen ? 'nav-link-active' : '' }}"
                        href="#" @click.prevent="toggle()" :class="open ? 'sidebar-section-open' : ''">
                        <div>
                            <i class="bi bi-collection mr-2"></i>
                            Question Bank
                        </div>
                        <i class="bi bi-chevron-down text-xs transition-transform"
                            :class="open ? 'rotate-180' : ''"></i>
                    </a>

                    <div x-show="open" x-collapse class="sidebar-submenu">
                        <ul class="flex flex-col py-1">

                            <li>
                                <a href="{{ route('admin.questions.index') }}" @click="closeSidebarOnMobile()" class="block px-5 py-2 pl-11 text-sm
                                {{ request()->routeIs('admin.questions.index')
                                    ? 'sidebar-sub-link-active text-white bg-white/10'
                                    : 'text-gray-400 hover:text-white hover:bg-white/10' }}">
                                    All Questions (MCQ)
                                </a>
                            </li>

                            <li>
                                <a href="{{ route('admin.questions.create') }}" @click="closeSidebarOnMobile()" class="block px-5 py-2 pl-11 text-sm
                                  {{ request()->routeIs('admin.questions.create')
                                    ? 'sidebar-sub-link-active text-white bg-white/10'
                                    : 'text-gray-400 hover:text-white hover:bg-white/10' }}">
                                    Add New Question
                                </a>
                            </li>
                        </ul>
                    </div>
                </li>
                @endif

                <!-- Exams -->
                @if($canManageExams)
                <li x-data="sidebarDropdown('admin-exams', {{ $examOpen ? 'true' : 'false' }})">
                    <a class="sidebar-parent-link admin-sidebar-link flex items-center justify-between px-5 py-3 border-l-4 border-transparent transition-colors {{ $examOpen ? 'nav-link-active' : '' }}"
                        href="#" @click.prevent="toggle()" :class="open ? 'sidebar-section-open' : ''">
                        <div>
                            <i class="bi bi-file-earmark-text mr-2"></i>
                            Exams
                        </div>
                        <i class="bi bi-chevron-down text-xs transition-transform"
                            :class="open ? 'rotate-180' : ''"></i>
                    </a>

                    <div x-show="open" x-collapse class="sidebar-submenu">
                        <ul class="flex flex-col py-1">

                            <li>
                                <a href="{{ route('admin.exams.create') }}" @click="closeSidebarOnMobile()" class="block px-5 py-2 pl-11 text-sm
                                    {{ request()->routeIs('admin.exams.create')
                                        ? 'sidebar-sub-link-active text-white bg-white/10'
                                        : 'text-gray-400 hover:text-white hover:bg-white/10' }}">
                                    Create Exam
                                </a>
                            </li>

                            <li>
                                <a href="{{ route('admin.exams.index') }}" @click="closeSidebarOnMobile()" class="block px-5 py-2 pl-11 text-sm
                                {{ request()->routeIs('admin.exams.index')
                                    ? 'sidebar-sub-link-active text-white bg-white/10'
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
                    <a class="sidebar-parent-link admin-sidebar-link flex items-center justify-between px-5 py-3 transition-colors border-l-4 border-transparent {{ (request()->routeIs('admin.live-exams.index') || request()->routeIs('admin.exams.monitor') || request()->routeIs('admin.exams.monitor.data')) ? 'nav-link-active' : '' }}"
                        href="#" @click.prevent="toggle()" :class="open ? 'sidebar-section-open' : ''">
                        <div><i class="bi bi-camera-video mr-2"></i> Live Exams</div>
                        <i class="bi bi-chevron-down text-xs transition-transform"
                            :class="open ? 'rotate-180' : ''"></i>
                    </a>
                    <div x-show="open" x-collapse class="sidebar-submenu">
                        <ul class="flex flex-col py-1">
                            <li>
                                <a href="{{ route('admin.live-exams.index', ['filter' => 'live']) }}" @click="closeSidebarOnMobile()" class="block px-5 py-2 pl-11 text-sm 
                                        {{ request()->routeIs('admin.exams.monitor') || request()->routeIs('admin.live-exams.index')
                                    ? 'sidebar-sub-link-active text-white bg-white/10'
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
                    <a class="sidebar-parent-link admin-sidebar-link flex items-center justify-between px-5 py-3 transition-colors border-l-4 border-transparent {{ (request()->routeIs('admin.exams.practice') || request()->routeIs('admin.exams.solution') || request()->routeIs('admin.exams.practice.solutions')) ? 'nav-link-active' : '' }}"
                        href="#" @click.prevent="toggle()" :class="open ? 'sidebar-section-open' : ''">
                        <div><i class="bi bi-laptop mr-2"></i> Practice / Demo</div>
                        <i class="bi bi-chevron-down text-xs transition-transform"
                            :class="open ? 'rotate-180' : ''"></i>
                    </a>
                    <div x-show="open" x-collapse class="sidebar-submenu">
                        <ul class="flex flex-col py-1">
                            <li>
                                <a href="{{ route('admin.exams.practice') }}" @click="closeSidebarOnMobile()"
                                    class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10">
                                    Practice Exam
                                </a>
                            </li>

                            <li>
                                <a href="{{ route('admin.exams.practice.solutions') }}" @click="closeSidebarOnMobile()"
                                    class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10">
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
                    <a class="sidebar-parent-link admin-sidebar-link flex items-center justify-between px-5 py-3 transition-colors border-l-4 border-transparent {{ request()->routeIs('admin.elearning.*') ? 'nav-link-active' : '' }}"
                        href="#" @click.prevent="toggle()" :class="open ? 'sidebar-section-open' : ''">
                        <div><i class="bi bi-laptop mr-2"></i> Elearning</div>
                        <i class="bi bi-chevron-down text-xs transition-transform"
                            :class="open ? 'rotate-180' : ''"></i>
                    </a>

                    <div x-show="open" x-collapse class="sidebar-submenu">
                        <ul class="flex flex-col py-1">
                            <li>
                                <a href="{{ route('admin.elearning.create') }}" @click="closeSidebarOnMobile()"
                                    class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10">
                                    Add Elearning
                                </a>
                            </li>
                        </ul>
                    </div>
                </li>
                @endif

                <!-- Evaluation & Results -->
                @if($canViewEvaluation)
                <li x-data="sidebarDropdown('admin-evaluation', {{ (request()->routeIs('admin.results.*') || request()->routeIs('admin.results.attempts') || request()->routeIs('admin.results.view')) ? 'true' : 'false' }})">
                    <a class="sidebar-parent-link admin-sidebar-link flex items-center justify-between px-5 py-3 transition-colors border-l-4 border-transparent {{ (request()->routeIs('admin.results.*') || request()->routeIs('admin.results.attempts') || request()->routeIs('admin.results.view')) ? 'nav-link-active' : '' }}"
                        href="#" @click.prevent="toggle()" :class="open ? 'sidebar-section-open' : ''">
                        <div><i class="bi bi-check2-square mr-2"></i> Evaluation</div>
                        <i class="bi bi-chevron-down text-xs transition-transform"
                            :class="open ? 'rotate-180' : ''"></i>
                    </a>
                    <div x-show="open" x-collapse class="sidebar-submenu">
                        <ul class="flex flex-col py-1">
                            <li>
                                <a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10 {{ request()->routeIs('admin.results.*') ? 'sidebar-sub-link-active bg-white/10 text-white' : '' }}"
                                    href="{{ route('admin.results.pending') }}" @click="closeSidebarOnMobile()">
                                    Auto Evaluation
                                </a>
                            </li>

                            <li>
                                <a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10"
                                    href="{{ route('admin.results.attempts') }}" @click="closeSidebarOnMobile()">
                                    Manual Checking
                                </a>
                            </li>
                            <!-- <li><a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10"
                                    href="#">Scorecards</a></li>
                            <li><a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10"
                                    href="#">Certificates</a></li> -->
                        </ul>
                    </div>
                </li>
                @endif

                <!-- Reports -->
                @if($canViewReports)
                <li x-data="sidebarDropdown('admin-reports', {{ request()->routeIs('admin.reports.*') ? 'true' : 'false' }})">
                    <a class="sidebar-parent-link admin-sidebar-link flex items-center justify-between px-5 py-3 transition-colors border-l-4 border-transparent {{ request()->routeIs('admin.reports.*') ? 'nav-link-active' : '' }}"
                        href="#" @click.prevent="toggle()" :class="open ? 'sidebar-section-open' : ''">
                        <div><i class="bi bi-bar-chart mr-2"></i> Reports</div>
                        <i class="bi bi-chevron-down text-xs transition-transform"
                            :class="open ? 'rotate-180' : ''"></i>
                    </a>
                    <div x-show="open" x-collapse class="sidebar-submenu">
                        <ul class="flex flex-col py-1">
                            <li><a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10 {{ request()->routeIs('admin.reports.index') ? 'sidebar-sub-link-active text-white bg-white/10' : '' }}"
                                    href="{{ route('admin.reports.index') }}" @click="closeSidebarOnMobile()">Overview</a></li>
                            <li><a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10 {{ request()->routeIs('admin.reports.exams') || request()->routeIs('admin.reports.exams.detail') ? 'sidebar-sub-link-active text-white bg-white/10' : '' }}"
                                    href="{{ route('admin.reports.exams') }}" @click="closeSidebarOnMobile()">Exam Reports</a></li>
                            <li><a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10 {{ request()->routeIs('admin.reports.analytics') ? 'sidebar-sub-link-active text-white bg-white/10' : '' }}"
                                    href="{{ route('admin.reports.analytics') }}" @click="closeSidebarOnMobile()">Performance Analytics</a></li>
                            <li><a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10 {{ request()->routeIs('admin.reports.violation-terminations*') ? 'sidebar-sub-link-active text-white bg-white/10' : '' }}"
                                    href="{{ route('admin.reports.violation-terminations') }}" @click="closeSidebarOnMobile()">Violation Terminations</a></li>
                        </ul>
                    </div>
                </li>
                @endif

                <!-- School Settings -->
                @if($canManageSettings)
                <li
                    x-data="sidebarDropdown('admin-settings', {{ $settingsOpen ? 'true' : 'false' }})">
                    <a class="sidebar-parent-link admin-sidebar-link flex items-center justify-between px-5 py-3 transition-colors border-l-4 border-transparent {{ $settingsOpen ? 'nav-link-active' : '' }}"
                        href="#" @click.prevent="toggle()" :class="open ? 'sidebar-section-open' : ''">
                        <div><i class="bi bi-gear mr-2"></i> Settings</div>
                        <i class="bi bi-chevron-down text-xs transition-transform"
                            :class="open ? 'rotate-180' : ''"></i>
                    </a>
                    <div x-show="open" x-collapse class="sidebar-submenu">
                        <ul class="flex flex-col py-1">
                            <li><a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10 {{ request()->routeIs('admin.settings.school') ? 'sidebar-sub-link-active text-white bg-white/10' : '' }}"
                                    href="{{ route('admin.settings.school') }}" @click="closeSidebarOnMobile()">School Profile</a></li>
                            <li><a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10 {{ request()->routeIs('admin.settings.exam_rules') ? 'sidebar-sub-link-active text-white bg-white/10' : '' }}"
                                    href="{{ route('admin.settings.exam_rules') }}" @click="closeSidebarOnMobile()">Exam Rules</a></li>
                            <li><a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10 {{ request()->routeIs('admin.settings.notifications') ? 'sidebar-sub-link-active text-white bg-white/10' : '' }}"
                                    href="{{ route('admin.settings.notifications') }}" @click="closeSidebarOnMobile()">Notification Settings</a></li>
                        </ul>
                    </div>
                </li>
                @endif

                <!-- Logs -->
                @if($canViewLogs)
                <li x-data="sidebarDropdown('admin-logs', {{ request()->routeIs('admin.security.logs') ? 'true' : 'false' }})">
                    <a class="sidebar-parent-link admin-sidebar-link flex items-center justify-between px-5 py-3 transition-colors border-l-4 border-transparent {{ request()->routeIs('admin.security.logs') ? 'nav-link-active' : '' }}"
                        href="#" @click.prevent="toggle()" :class="open ? 'sidebar-section-open' : ''">
                        <div><i class="bi bi-journal-text mr-2"></i> Logs</div>
                        <i class="bi bi-chevron-down text-xs transition-transform"
                            :class="open ? 'rotate-180' : ''"></i>
                    </a>
                    <div x-show="open" x-collapse class="sidebar-submenu">
                        <ul class="flex flex-col py-1">
                            <li><a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10"
                                    href="#">Activity Logs</a></li>
                            <li>
                                <a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10 {{ request()->routeIs('admin.security.logs') ? 'sidebar-sub-link-active text-white bg-white/10' : '' }}"
                                    href="{{ route('admin.security.logs') }}" @click="closeSidebarOnMobile()">
                                    Login History
                                </a>
                            </li>
                            <li><a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10"
                                    href="#">Violation Logs</a></li>
                        </ul>
                    </div>
                </li>
                @endif

            </ul>

            <div class="mt-4 border-t border-[#EDEDED] px-2 pt-4">
                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button type="submit" class="admin-sidebar-link flex w-full items-center border-l-4 border-transparent px-5 py-3 text-left transition-colors hover:text-[#E63746]" @click="closeSidebarOnMobile()">
                        <i class="bi bi-box-arrow-right mr-2 text-[#E63746]"></i>
                        <span class="text-[#E63746]">Log out</span>
                    </button>
                </form>
            </div>
        </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="min-h-screen flex flex-col transition-all duration-300"
        :class="sidebarOpen && isDesktop ? 'lg:ml-[271px]' : 'lg:ml-0'">
        <!-- Topbar -->
        <nav class="admin-topbar sticky top-0 z-30 flex items-center justify-between px-4 py-3 sm:px-6 lg:px-8">
            <div class="flex min-w-0 items-center gap-3 sm:gap-4">
                <button @click="sidebarOpen = !sidebarOpen"
                    class="inline-flex h-10 w-10 items-center justify-center rounded-lg text-gray-600 transition hover:bg-gray-50 focus:outline-none">
                    <i class="bi bi-list text-2xl"></i>
                </button>
                <div class="min-w-0">
                    <p class="admin-breadcrumb truncate">
                        @hasSection('breadcrumb')
                            @yield('breadcrumb')
                        @else
                            Home &gt; <strong>@yield('title')</strong>
                        @endif
                    </p>
                </div>
            </div>
            <div class="flex items-center gap-3 sm:gap-4">
                @include('partials.notification-dropdown', [
                'variant' => 'admin',
                'notifications' => $notificationPreviewItems ?? collect(),
                'unreadCount' => $unreadNotificationsCount ?? 0,
                'unreadCountRoute' => route('admin.notifications.unreadCount'),
                'allNotificationsUrl' => route('admin.notifications'),
                'refreshInterval' => 10000,
                'soundPreference' => $notificationSoundPreference ?? ['tone' => 'chime', 'custom_sound_name' => null,
                'custom_sound_url' => null],
                'soundPreferenceUpdateUrl' => route('admin.notifications.soundPreference.update'),
                ])
                @php
                    $adminUser = auth('admin')->user();                    
                @endphp
                <!-- Profile Dropdown -->
                <div class="relative" x-data="{ open: false }">
                    <button
                        type="button"
                        class="admin-topbar-profile-btn focus:outline-none"
                        @click="open = !open" @click.away="open = false">
                        @if($adminUser?->photo)
                        <img src="{{ asset('storage/' . $adminUser->photo) }}" alt="{{ $adminUser->name }}" class="admin-topbar-avatar">
                        @else
                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-full bg-[#3386B7]/10 text-[#3386B7]">
                            <i class="bi bi-person-fill text-xl"></i>
                        </span>
                        @endif
                        <span class="hidden max-w-[160px] truncate text-sm font-semibold text-gray-800 sm:inline">{{ $adminUser?->name ?? 'Admin' }}</span>
                        <i class="bi bi-chevron-down hidden text-xs text-gray-500 sm:inline"></i>
                    </button>
                    <div x-show="open" x-cloak x-transition
                        class="admin-profile-menu absolute right-0 z-50 mt-2 overflow-hidden py-1">
                        <div class="border-b border-[#EDEDED] px-4 py-3">
                            <p class="truncate text-sm font-semibold text-gray-900">{{ $adminUser?->name ?? 'Admin' }}</p>
                            <p class="truncate text-xs text-gray-500">{{ $adminUser?->email ?? '' }}</p>
                        </div>
                        <a href="{{ route('admin.profile') }}"
                            class="flex items-center px-4 py-2.5 text-sm text-gray-700 transition hover:bg-gray-50">
                            <i class="bi bi-person-gear mr-2"></i> Profile
                        </a>
                        <form method="POST" action="{{ route('admin.logout') }}" class="m-0">
                            @csrf
                            <button type="submit"
                                class="flex w-full items-center px-4 py-2.5 text-left text-sm text-[#E63746] transition hover:bg-red-50">
                                <i class="bi bi-box-arrow-right mr-2"></i> Log out
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </nav>

        <!-- Page Content -->
        <div class="flex-1 p-4 sm:p-6 lg:p-8">
            @yield('content')
        </div>
    </div>

</body>
@stack('script')

</html>
