<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Super Admin | @yield('title')</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    @include('partials.favicon')

    <!-- Tailwind via Vite build (do not use cdn.tailwindcss.com — it JIT-compiles every page load) -->

    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/@alpinejs/collapse@3.x.x/dist/cdn.min.js"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <!-- Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">

    @stack('styles')
    @vite(['resources/css/app.css', 'resources/js/app.js'])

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
                margin-left: 271px;
            }
            .shell-main.shell-main--collapsed {
                margin-left: 0;
            }
        }
        .shell-main.shell-main--ready {
            transition: margin-left 0.3s ease;
        }

        /* Before Alpine: only show the active section's submenu */
        html:not([data-alpine-ready]) .sidebar-submenu {
            display: none !important;
        }
        html:not([data-alpine-ready]) li:has(> a.nav-link-active) > .sidebar-submenu {
            display: block !important;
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
    }">

    <div x-show="sidebarOpen && !isDesktop" x-transition.opacity @click="sidebarOpen = false"
        class="fixed inset-0 z-40 bg-slate-950/50 backdrop-blur-[2px] lg:hidden" x-cloak></div>

    <!-- Sidebar -->
    <div class="shell-sidebar admin-sidebar fixed top-0 left-0 z-50 flex h-screen flex-col text-gray-700 admin-sidebar-mobile lg:bg-transparent"
        :class="{
            'shell-sidebar--open': sidebarOpen,
            'shell-sidebar--closed': !sidebarOpen,
            'shell-sidebar--ready': true
        }"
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
                        <i class="bi bi-shield-lock-fill text-2xl"></i>
                    </div>
                    <div class="min-w-0">
                        <span class="block text-xl font-bold tracking-tight text-gray-900">{{ config('app.name', 'VidyaSetu') }}</span>
                        <span class="block text-xs font-medium text-gray-500">Super Admin</span>
                    </div>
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
                $superAdminUser = auth('superadmin')->user();
                $canViewDashboard = $superAdminUser?->canAccessSection('dashboard') ?? false;
                $canManageSchools = $superAdminUser?->canAccessSection('schools') ?? false;
                $canManageAdmins = $superAdminUser?->canAccessSection('admins') ?? false;
                $canManageSubSuperAdmins = $superAdminUser?->canAccessSection('sub_superadmins') ?? false;
                $canManageRolePermissions = $superAdminUser?->canAccessSection('roles_permissions') ?? false;
                $canManageStudents = $superAdminUser?->canAccessSection('students') ?? false;
                $canManageExams = $superAdminUser?->canAccessSection('exams') ?? false;
                $canMonitorLive = $superAdminUser?->canAccessSection('live_monitoring') ?? false;
                $canViewReports = $superAdminUser?->canAccessSection('reports') ?? false;
                $canViewLogs = $superAdminUser?->canAccessSection('logs') ?? false;
                $canManageSettings = $superAdminUser?->canAccessSection('settings') ?? false;
                @endphp

                <!-- Dashboard -->
                @if($canViewDashboard)
                <li>
                    <a class="admin-sidebar-link flex items-center justify-between border-l-4 border-transparent px-5 py-3 transition-colors {{ request()->is('superadmin') ? 'nav-link-active' : '' }}"
                        href="{{ route('superadmin.dashboard') }}" @click="closeSidebarOnMobile()">
                        <div><i class="bi bi-speedometer2 mr-2"></i> Dashboard</div>
                    </a>
                </li>
                @endif

                <!-- School Management -->
                @if($canManageSchools)
                <li x-data="sidebarDropdown('superadmin-schools', {{ request()->is('superadmin/schools*') ? 'true' : 'false' }})">
                    @php $isSchoolActive = request()->is('superadmin/schools*'); @endphp
                    <a class="sidebar-parent-link admin-sidebar-link flex items-center justify-between px-5 py-3 transition-colors border-l-4 border-transparent {{ $isSchoolActive ? 'nav-link-active' : '' }}"
                        href="#" @click.prevent="toggle()" :class="open ? 'sidebar-section-open' : ''">
                        <div><i class="bi bi-building mr-2"></i> School Management</div>
                        <i class="bi bi-chevron-down text-xs transition-transform" :class="open ? 'rotate-180' : ''"></i>
                    </a>
                    <div x-show="open" class="sidebar-submenu">
                        <ul class="flex flex-col py-1">
                            <li>
                                <a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10 {{ request()->is('superadmin/schools') || request()->is('superadmin/schools/*/edit') ? 'sidebar-sub-link-active text-white bg-white/10' : '' }}"
                                    href="{{ route('superadmin.schools.index') }}">All Schools</a>
                            </li>
                            <li>
                                <a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10 {{ request()->is('superadmin/schools/create*') ? 'sidebar-sub-link-active text-white bg-white/10' : '' }}"
                                    href="{{ route('superadmin.schools.create') }}">Add School</a>
                            </li>
                            <li>
                                <a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10 {{ request()->routeIs('superadmin.schools.suspension') ? 'sidebar-sub-link-active text-white bg-white/10' : '' }}" href="{{ route('superadmin.schools.suspension') }}">Suspension Control</a>
                            </li>
                            <li>
                                <a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10 {{ request()->routeIs('superadmin.schools.insights.olympiad') ? 'sidebar-sub-link-active text-white bg-white/10' : '' }}"
                                    href="{{ route('superadmin.schools.insights.olympiad') }}">Olympiad & Revenue</a>
                            </li>
                            <li>
                                <a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10 {{ request()->routeIs('superadmin.schools.insights.health') ? 'sidebar-sub-link-active text-white bg-white/10' : '' }}"
                                    href="{{ route('superadmin.schools.insights.health') }}">Health & At-Risk</a>
                            </li>
                            <li>
                                <a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10 {{ request()->routeIs('superadmin.schools.insights.integrity') ? 'sidebar-sub-link-active text-white bg-white/10' : '' }}"
                                    href="{{ route('superadmin.schools.insights.integrity') }}">Integrity</a>
                            </li>
                            <li>
                                <a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10 {{ request()->routeIs('superadmin.schools.insights.exam-usage') ? 'sidebar-sub-link-active text-white bg-white/10' : '' }}"
                                    href="{{ route('superadmin.schools.insights.exam-usage') }}">Exam Usage</a>
                            </li>
                            <li>
                                <a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10 {{ request()->routeIs('superadmin.schools.analytics', 'superadmin.schools.360') ? 'sidebar-sub-link-active text-white bg-white/10' : '' }}"
                                    href="{{ route('superadmin.schools.analytics') }}">School Analytics</a>
                            </li>
                        </ul>
                    </div>
                </li>
                @endif

                <!-- Admin & Staff Control -->
                @if($canManageAdmins)
                <li x-data="sidebarDropdown('superadmin-admins', {{ (request()->is('superadmin/admins*') || request()->is('superadmin/staff-requests*') || request()->is('superadmin/admin-requests*')) ? 'true' : 'false' }})">
                    @php $isAdminActive = request()->is('superadmin/admins*') ||
                    request()->is('superadmin/staff-requests*') || request()->is('superadmin/admin-requests*'); @endphp
                    <a class="sidebar-parent-link admin-sidebar-link flex items-center justify-between px-5 py-3 transition-colors border-l-4 border-transparent {{ $isAdminActive ? 'nav-link-active' : '' }}"
                        href="#" @click.prevent="toggle()" :class="open ? 'sidebar-section-open' : ''">
                        <div><i class="bi bi-person-badge mr-2"></i> Admin & Staff</div>
                        <i class="bi bi-chevron-down text-xs transition-transform" :class="open ? 'rotate-180' : ''"></i>
                    </a>
                    <div x-show="open" class="sidebar-submenu">
                        <ul class="flex flex-col py-1">
                            <li><a
                                    class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10 {{ request()->is('superadmin/admins*') ? 'sidebar-sub-link-active text-white bg-white/10' : '' }}"
                                    href="{{ route('superadmin.admins.index') }}">All Admins & Staff</a></li>
                            <li><a
                                    class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10 {{ request()->is('superadmin/staff-requests*') ? 'sidebar-sub-link-active text-white bg-white/10' : '' }}"
                                    href="{{ route('superadmin.staff-requests.index') }}">Staff Approval Queue</a></li>
                            <li><a
                                    class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10 {{ request()->is('superadmin/admin-requests*') ? 'sidebar-sub-link-active text-white bg-white/10' : '' }}"
                                    href="{{ route('superadmin.admin-requests.index') }}">Block & unblock Account</a>
                            </li>
                        </ul>
                    </div>
                </li>
                @endif

                <!-- Sub Super Admins -->
                @if($canManageSubSuperAdmins)
                <li x-data="sidebarDropdown('superadmin-sub-superadmins', {{ request()->is('superadmin/sub-superadmins*') ? 'true' : 'false' }})">
                    @php $isSubSuperAdminActive = request()->is('superadmin/sub-superadmins*'); @endphp
                    <a class="sidebar-parent-link admin-sidebar-link flex items-center justify-between px-5 py-3 transition-colors border-l-4 border-transparent {{ $isSubSuperAdminActive ? 'nav-link-active' : '' }}"
                        href="#" @click.prevent="toggle()" :class="open ? 'sidebar-section-open' : ''">
                        <div><i class="bi bi-person-gear mr-2"></i> Sub Super Admins</div>
                        <i class="bi bi-chevron-down text-xs transition-transform" :class="open ? 'rotate-180' : ''"></i>
                    </a>
                    <div x-show="open" class="sidebar-submenu">
                        <ul class="flex flex-col py-1">
                            <li><a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10 {{ request()->routeIs('superadmin.sub-superadmins.index') ? 'sidebar-sub-link-active text-white bg-white/10' : '' }}" href="{{ route('superadmin.sub-superadmins.index') }}">All Sub Super Admins</a></li>
                            <li><a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10 {{ request()->routeIs('superadmin.sub-superadmins.create') ? 'sidebar-sub-link-active text-white bg-white/10' : '' }}" href="{{ route('superadmin.sub-superadmins.create') }}">Add Sub Super Admin</a></li>
                        </ul>
                    </div>
                </li>
                @endif

                <!-- Roles & Permissions -->
                @if($canManageRolePermissions)
                <li x-data="sidebarDropdown('superadmin-roles-permissions', {{ request()->routeIs('superadmin.roles-permissions.*') ? 'true' : 'false' }})">
                    <a class="sidebar-parent-link admin-sidebar-link flex items-center justify-between px-5 py-3 transition-colors border-l-4 border-transparent {{ request()->routeIs('superadmin.roles-permissions.*') ? 'nav-link-active' : '' }}"
                        href="#" @click.prevent="toggle()" :class="open ? 'sidebar-section-open' : ''">
                        <div><i class="bi bi-shield-lock mr-2"></i> Roles & Permissions</div>
                        <i class="bi bi-chevron-down text-xs transition-transform" :class="open ? 'rotate-180' : ''"></i>
                    </a>
                    <div x-show="open" class="sidebar-submenu">
                        <ul class="flex flex-col py-1">
                            <li><a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10 {{ request()->routeIs('superadmin.roles-permissions.index') ? 'sidebar-sub-link-active text-white bg-white/10' : '' }}" href="{{ route('superadmin.roles-permissions.index') }}">Permission Matrix</a></li>
                        </ul>
                    </div>
                </li>
                @endif

                <!-- Student Control -->
                @if($canManageStudents)
                <li x-data="sidebarDropdown('superadmin-students', {{ request()->routeIs('superadmin.students.*') ? 'true' : 'false' }})">
                    @php $isStudentActive = request()->routeIs('superadmin.students.*'); @endphp
                    <a class="sidebar-parent-link admin-sidebar-link flex items-center justify-between px-5 py-3 transition-colors border-l-4 border-transparent {{ $isStudentActive ? 'nav-link-active' : '' }}"
                        href="#" @click.prevent="toggle()" :class="open ? 'sidebar-section-open' : ''">
                        <div><i class="bi bi-people mr-2"></i> Student Control</div>
                        <i class="bi bi-chevron-down text-xs transition-transform" :class="open ? 'rotate-180' : ''"></i>
                    </a>
                    <div x-show="open" class="sidebar-submenu">
                        <ul class="flex flex-col py-1">
                            <li><a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10 {{ request()->routeIs('superadmin.students.index') ? 'sidebar-sub-link-active text-white bg-white/10' : '' }}" href="{{ route('superadmin.students.index') }}">View Students</a></li>
                            <li>
                                <span class="flex items-center justify-between px-5 py-2 pl-11 text-sm text-gray-500 cursor-not-allowed">
                                    <span>Batch Assignment</span>
                                    <span class="rounded-full bg-amber-500/15 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-amber-700">Soon</span>
                                </span>
                            </li>
                        </ul>
                    </div>
                </li>
                @endif

                <!-- Exam Control -->
                @if($canManageExams)
                <li x-data="sidebarDropdown('superadmin-exams', {{ request()->routeIs('superadmin.exams.*') ? 'true' : 'false' }})">
                    @php $isExamActive = request()->routeIs('superadmin.exams.*'); @endphp
                    <a class="sidebar-parent-link admin-sidebar-link flex items-center justify-between px-5 py-3 transition-colors border-l-4 border-transparent {{ $isExamActive ? 'nav-link-active' : '' }}"
                        href="#" @click.prevent="toggle()" :class="open ? 'sidebar-section-open' : ''">
                        <div><i class="bi bi-file-earmark-text mr-2"></i> Exam Control</div>
                        <i class="bi bi-chevron-down text-xs transition-transform" :class="open ? 'rotate-180' : ''"></i>
                    </a>
                    <div x-show="open" class="sidebar-submenu">
                        <ul class="flex flex-col py-1">
                            <li><a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10 {{ request()->routeIs('superadmin.exams.index') ? 'sidebar-sub-link-active text-white bg-white/10' : '' }}" href="{{ route('superadmin.exams.index') }}">View All Exams</a></li>
                            <li><a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10 {{ request()->routeIs('superadmin.exams.violation-summary') ? 'sidebar-sub-link-active text-white bg-white/10' : '' }}" href="{{ route('superadmin.exams.violation-summary') }}">Exam Violation Summary</a></li>
                        </ul>
                    </div>
                </li>
                @endif

                <!-- Live Monitoring -->
                @if($canMonitorLive)
                <li x-data="sidebarDropdown('superadmin-live-monitoring', {{ (request()->routeIs('superadmin.exams.monitor') || request()->routeIs('superadmin.exams.monitor.data') || request()->routeIs('superadmin.attempts.*') || request()->routeIs('superadmin.stream.*')) ? 'true' : 'false' }})">
                    <a class="sidebar-parent-link admin-sidebar-link flex items-center justify-between px-5 py-3 transition-colors border-l-4 border-transparent {{ (request()->routeIs('superadmin.exams.monitor') || request()->routeIs('superadmin.exams.monitor.data') || request()->routeIs('superadmin.attempts.*') || request()->routeIs('superadmin.stream.*')) ? 'nav-link-active' : '' }}"
                        href="#" @click.prevent="toggle()" :class="open ? 'sidebar-section-open' : ''">
                        <div><i class="bi bi-camera-video mr-2"></i> Live Monitoring</div>
                        <i class="bi bi-chevron-down text-xs transition-transform" :class="open ? 'rotate-180' : ''"></i>
                    </a>
                    <div x-show="open" class="sidebar-submenu">
                        <ul class="flex flex-col py-1">
                            <li><a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10 {{ request()->routeIs('superadmin.exams.index') || request()->routeIs('superadmin.exams.monitor') ? 'sidebar-sub-link-active text-white bg-white/10' : '' }}" href="{{ route('superadmin.exams.index') }}">Live Exam Monitor</a></li>
                            <li><a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10" href="#">Ongoing Exam Status</a></li>
                            <li><a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10" href="#">Violation Alerts</a></li>
                            <li><a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10" href="#">Issue Warning</a></li>
                            <li><a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10" href="#">Remove Student</a></li>
                            <li><a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10" href="#">Extend Time (Individual)</a></li>
                        </ul>
                    </div>
                </li>
                @endif

                <!-- Reports & Analytics -->
                @if($canViewReports)
                <li x-data="sidebarDropdown('superadmin-reports', {{ request()->routeIs('superadmin.reports.*') ? 'true' : 'false' }})">
                    @php $isReportsActive = request()->routeIs('superadmin.reports.*'); @endphp
                    <a class="sidebar-parent-link admin-sidebar-link flex items-center justify-between px-5 py-3 transition-colors border-l-4 border-transparent {{ $isReportsActive ? 'nav-link-active' : '' }}"
                        href="#" @click.prevent="toggle()" :class="open ? 'sidebar-section-open' : ''">
                        <div><i class="bi bi-bar-chart mr-2"></i> Reports & Analytics</div>
                        <i class="bi bi-chevron-down text-xs transition-transform" :class="open ? 'rotate-180' : ''"></i>
                    </a>
                    <div x-show="open" class="sidebar-submenu">
                        <ul class="flex flex-col py-1">
                            <li><a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10 {{ request()->routeIs('superadmin.reports.exams') ? 'sidebar-sub-link-active text-white bg-white/10' : '' }}" href="{{ route('superadmin.reports.exams') }}">Exam Reports</a></li>
                            <li><a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10 {{ request()->routeIs('superadmin.reports.analytics') ? 'sidebar-sub-link-active text-white bg-white/10' : '' }}" href="{{ route('superadmin.reports.analytics') }}">Performance Analytics</a></li>
                            <li><a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10 {{ request()->routeIs('superadmin.reports.violations') ? 'sidebar-sub-link-active text-white bg-white/10' : '' }}" href="{{ route('superadmin.reports.violations') }}">Violation Reports</a></li>
                            <li><a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10 {{ request()->routeIs('superadmin.reports.schools') ? 'sidebar-sub-link-active text-white bg-white/10' : '' }}" href="{{ route('superadmin.reports.schools') }}">School-wise Reports</a></li>
                        </ul>
                    </div>
                </li>
                @endif

                <!-- Logs & Security -->
                @if($canViewLogs)
                <li x-data="sidebarDropdown('superadmin-logs', {{ request()->routeIs('superadmin.security.logs') ? 'true' : 'false' }})">
                    @php $isLogsActive = request()->routeIs('superadmin.security.logs'); @endphp
                    <a class="sidebar-parent-link admin-sidebar-link flex items-center justify-between px-5 py-3 transition-colors border-l-4 border-transparent {{ $isLogsActive ? 'nav-link-active' : '' }}"
                        href="#" @click.prevent="toggle()" :class="open ? 'sidebar-section-open' : ''">
                        <div><i class="bi bi-journal-text mr-2"></i> Logs & Security</div>
                        <i class="bi bi-chevron-down text-xs transition-transform" :class="open ? 'rotate-180' : ''"></i>
                    </a>
                    <div x-show="open" class="sidebar-submenu">
                        <ul class="flex flex-col py-1">
                            <li>
                                <a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10 {{ request()->routeIs('superadmin.security.logs') ? 'sidebar-sub-link-active text-white bg-white/10' : '' }}" href="{{ route('superadmin.security.logs') }}">
                                    Login History
                                </a>
                            </li>
                        </ul>
                    </div>
                </li>
                @endif

                <!-- System Configuration -->
                @if($canManageSettings)
                <li x-data="sidebarDropdown('superadmin-settings', {{ request()->routeIs('superadmin.settings.*') ? 'true' : 'false' }})">
                    <a class="sidebar-parent-link admin-sidebar-link flex items-center justify-between px-5 py-3 transition-colors border-l-4 border-transparent {{ request()->routeIs('superadmin.settings.*') ? 'nav-link-active' : '' }}"
                        href="#" @click.prevent="toggle()" :class="open ? 'sidebar-section-open' : ''">
                        <div><i class="bi bi-gear mr-2"></i> System Config</div>
                        <i class="bi bi-chevron-down text-xs transition-transform" :class="open ? 'rotate-180' : ''"></i>
                    </a>
                    <div x-show="open" class="sidebar-submenu">
                        <ul class="flex flex-col py-1">
                            @php
                                $settingsTab = request('tab');
                                $onSettingsHub = request()->routeIs('superadmin.settings.hub');
                            @endphp
                            <li><a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10 {{ ($onSettingsHub && ($settingsTab === null || $settingsTab === 'exam-rules')) || request()->routeIs('superadmin.settings.exam-rules') ? 'sidebar-sub-link-active text-white bg-white/10' : '' }}" href="{{ route('superadmin.settings.hub', ['tab' => 'exam-rules']) }}">Exam Rules Engine</a></li>
                            <li><a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10 {{ ($onSettingsHub && $settingsTab === 'proctoring') || request()->routeIs('superadmin.settings.proctoring-settings') ? 'sidebar-sub-link-active text-white bg-white/10' : '' }}" href="{{ route('superadmin.settings.hub', ['tab' => 'proctoring']) }}">Proctoring Settings</a></li>
                            <li><a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10 {{ ($onSettingsHub && $settingsTab === 'camera') || request()->routeIs('superadmin.settings.camera-rules') ? 'sidebar-sub-link-active text-white bg-white/10' : '' }}" href="{{ route('superadmin.settings.hub', ['tab' => 'camera']) }}">Camera Rules</a></li>
                            <li><a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10 {{ ($onSettingsHub && $settingsTab === 'anti-cheat') || request()->routeIs('superadmin.settings.anti-cheat-settings') ? 'sidebar-sub-link-active text-white bg-white/10' : '' }}" href="{{ route('superadmin.settings.hub', ['tab' => 'anti-cheat']) }}">Anti-Cheat Settings</a></li>
                            <li><a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10 {{ ($onSettingsHub && $settingsTab === 'notifications') || request()->routeIs('superadmin.settings.notification-templates') ? 'sidebar-sub-link-active text-white bg-white/10' : '' }}" href="{{ route('superadmin.settings.hub', ['tab' => 'notifications']) }}">Notification Templates</a></li>
                            <li>
                                <a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10 {{ ($onSettingsHub && $settingsTab === 'portal-links') || request()->routeIs('superadmin.settings.welcome-portal-links') ? 'sidebar-sub-link-active text-white bg-white/10' : '' }}"
                                    href="{{ route('superadmin.settings.hub', ['tab' => 'portal-links']) }}">Welcome Portal Links</a>
                            </li>
                            <li>
                                <a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10 {{ ($onSettingsHub && $settingsTab === 'general') || request()->routeIs('superadmin.settings.system') ? 'sidebar-sub-link-active text-white bg-white/10' : '' }}"
                                    href="{{ route('superadmin.settings.hub', ['tab' => 'general']) }}">General Settings</a>
                            </li>
                        </ul>
                    </div>
                </li>
                @endif

                <!-- Infrastructure -->
                <!-- @if($superAdminUser?->isMainSuperAdmin())
                <li x-data="sidebarDropdown('superadmin-ai-advanced', {{ request()->routeIs('superadmin.ai-advanced.*') ? 'true' : 'false' }})">
                    <a class="sidebar-parent-link admin-sidebar-link flex items-center justify-between px-5 py-3 transition-colors border-l-4 border-transparent {{ request()->routeIs('superadmin.ai-advanced.*') ? 'nav-link-active' : '' }}"
                        href="#" @click.prevent="toggle()" :class="open ? 'sidebar-section-open' : ''">
                        <div><i class="bi bi-server mr-2"></i> Infrastructure</div>
                        <i class="bi bi-chevron-down text-xs transition-transform" :class="open ? 'rotate-180' : ''"></i>
                    </a>
                    <div x-show="open" class="sidebar-submenu">
                        <ul class="flex flex-col py-1">
                            <li><a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10" href="#">Redis Status</a></li>
                            <li><a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10" href="#">Queue Monitoring</a></li>
                            <li><a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10" href="#">Worker Health</a></li>
                            <li><a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10" href="#">Backup Status</a></li>
                            <li><a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10" href="#">Failover Logs</a></li>
                        </ul>
                    </div>
                </li>
                @endif -->

                <!-- AI & Advanced -->
                @if($superAdminUser?->isMainSuperAdmin())
                <li x-data="sidebarDropdown('superadmin-ai-advanced-soon', false)">
                    <a class="sidebar-parent-link admin-sidebar-link flex items-center justify-between px-5 py-3 transition-colors border-l-4 border-transparent"
                        href="#" @click.prevent="toggle()" :class="open ? 'sidebar-section-open' : ''">
                        <div class="flex items-center gap-2">
                            <span><i class="bi bi-cpu mr-2"></i> AI & Advanced</span>
                            <span class="rounded-full bg-amber-500/15 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-amber-700">Soon</span>
                        </div>
                        <i class="bi bi-chevron-down text-xs transition-transform" :class="open ? 'rotate-180' : ''"></i>
                    </a>
                    <div x-show="open" class="sidebar-submenu">
                        <ul class="flex flex-col py-1">
                            <li>
                                <span class="flex items-center justify-between px-5 py-2 pl-11 text-sm text-gray-500 cursor-not-allowed">
                                    <span>AI Proctoring Settings</span>
                                    <span class="rounded-full bg-gray-200 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-gray-600">Soon</span>
                                </span>
                            </li>
                            <li>
                                <span class="flex items-center justify-between px-5 py-2 pl-11 text-sm text-gray-500 cursor-not-allowed">
                                    <span>Face Recognition Rules</span>
                                    <span class="rounded-full bg-gray-200 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-gray-600">Soon</span>
                                </span>
                            </li>
                            <li>
                                <span class="flex items-center justify-between px-5 py-2 pl-11 text-sm text-gray-500 cursor-not-allowed">
                                    <span>Behavior Detection</span>
                                    <span class="rounded-full bg-gray-200 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-gray-600">Soon</span>
                                </span>
                            </li>
                            <li>
                                <span class="flex items-center justify-between px-5 py-2 pl-11 text-sm text-gray-500 cursor-not-allowed">
                                    <span>AI Analytics</span>
                                    <span class="rounded-full bg-gray-200 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-gray-600">Soon</span>
                                </span>
                            </li>
                        </ul>
                    </div>
                </li>
                @endif

                <li>
                    <a class="admin-sidebar-link flex items-center justify-between border-l-4 border-transparent px-5 py-3 transition-colors {{ request()->routeIs('superadmin.support*') ? 'nav-link-active' : '' }}"
                        href="{{ route('superadmin.support.index') }}" @click="closeSidebarOnMobile()">
                        <div><i class="bi bi-life-preserver mr-2"></i> Support</div>
                        @include('partials.support-unread-badge', ['url' => route('superadmin.support.unread-count')])
                    </a>
                </li>

                <!-- Profile & Access -->
                <li x-data="sidebarDropdown('superadmin-profile-access', {{ (request()->routeIs('superadmin.profile') || ($canViewLogs && request()->routeIs('superadmin.security.logs'))) ? 'true' : 'false' }})">
                    <a class="sidebar-parent-link admin-sidebar-link flex items-center justify-between px-5 py-3 transition-colors border-l-4 border-transparent"
                        href="#" @click.prevent="toggle()" :class="open ? 'sidebar-section-open' : ''">
                        <div><i class="bi bi-person-circle mr-2"></i> Profile & Access</div>
                        <i class="bi bi-chevron-down text-xs transition-transform" :class="open ? 'rotate-180' : ''"></i>
                    </a>
                    <div x-show="open" class="sidebar-submenu">
                        <ul class="flex flex-col py-1">
                            <li><a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10 {{ request()->routeIs('superadmin.profile') ? 'sidebar-sub-link-active text-white bg-white/10' : '' }}" href="{{ route('superadmin.profile') }}">My Profile</a></li>
                            <li><a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10 {{ request()->routeIs('superadmin.profile') ? 'sidebar-sub-link-active text-white bg-white/10' : '' }}" href="{{ route('superadmin.profile') }}#security">Change Password</a></li>
                            @if($canViewLogs)
                            <li><a class="block px-5 py-2 pl-11 text-sm text-gray-400 hover:text-white hover:bg-white/10 {{ request()->routeIs('superadmin.security.logs') ? 'sidebar-sub-link-active text-white bg-white/10' : '' }}" href="{{ route('superadmin.security.logs') }}">Active Sessions</a></li>
                            @endif
                        </ul>
                    </div>
                </li>
            </ul>

            <div class="mt-4 border-t border-[#EDEDED] px-2 pt-4">
                <form method="POST" action="{{ route('superadmin.logout') }}">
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
    <div class="shell-main min-h-screen flex flex-col"
        :class="{
            'shell-main--collapsed': !(sidebarOpen && isDesktop),
            'shell-main--ready': true
        }">
        <!-- Topbar -->
        <nav class="admin-topbar sticky top-0 z-30 flex items-center justify-between px-4 py-3 sm:px-6 lg:px-8">
            <div class="flex min-w-0 items-center gap-3 sm:gap-4">
                <button type="button" @click="sidebarOpen = !sidebarOpen"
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
                'unreadCountRoute' => route('superadmin.notifications.unreadCount'),
                'allNotificationsUrl' => route('superadmin.notifications.index'),
                'refreshInterval' => 15000,
                'soundPreference' => $notificationSoundPreference ?? ['tone' => 'chime', 'custom_sound_name' => null, 'custom_sound_url' => null],
                'soundPreferenceUpdateUrl' => route('superadmin.notifications.soundPreference.update'),
                ])
                <!-- Profile Dropdown -->
                <div class="relative" x-data="{ open: false }">
                    <button
                        type="button"
                        class="admin-topbar-profile-btn focus:outline-none"
                        @click="open = !open" @click.away="open = false">
                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-full bg-[#3386B7]/10 text-[#3386B7]">
                            <i class="bi bi-person-fill text-xl"></i>
                        </span>
                        <span class="hidden max-w-[160px] truncate text-sm font-semibold text-gray-800 sm:inline">{{ $superAdminUser?->name ?? 'Super Admin' }}</span>
                        <i class="bi bi-chevron-down hidden text-xs text-gray-500 sm:inline"></i>
                    </button>
                    <div x-show="open" x-cloak x-transition
                        class="admin-profile-menu absolute right-0 z-50 mt-2 overflow-hidden py-1">
                        <div class="border-b border-[#EDEDED] px-4 py-3">
                            <p class="truncate text-sm font-semibold text-gray-900">{{ $superAdminUser?->name ?? 'Super Admin' }}</p>
                            <p class="truncate text-xs text-gray-500">{{ $superAdminUser?->email ?? '' }}</p>
                        </div>
                        <a href="{{ route('superadmin.profile') }}"
                            class="flex items-center px-4 py-2.5 text-sm text-gray-700 transition hover:bg-gray-50">
                            <i class="bi bi-person-gear mr-2"></i> Profile
                        </a>
                        <form method="POST" action="{{ route('superadmin.logout') }}" class="m-0">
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

    @include('partials.live-search-script')
    @include('partials.app-confirm-dialog')
    @include('partials.copy-text-script')
</body>
@stack('script')

</html>