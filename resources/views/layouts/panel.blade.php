<!DOCTYPE html>
<html lang="id" class="h-full scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Panel Riset Sahabat Penelitian - Dashboard analitik dan manajemen naskah publikasi ilmiah.">
    <x-browser-tab>@yield('title', 'Panel Riset')</x-browser-tab>

    @fonts

    <!-- Theme Initialization Script to prevent FOUC -->
    <script>
        if (localStorage.getItem('sahabat_theme') === 'dark' || (!('sahabat_theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }
    </script>

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" integrity="sha512-DTOQO9RWCH3ppGqcWaEA1BIZOC6xxalwEsw9c2QQeAIftl+Vegovlnee1c9QX4TctnWMn13TZye+giMm8e2LwA==" crossorigin="anonymous" referrerpolicy="no-referrer" />
        <script src="https://cdn.tailwindcss.com"></script>
        <script>
            tailwind.config = {
                darkMode: 'class',
                theme: {
                    extend: {
                        colors: {
                            brand: {
                                50: '#eff6ff',
                                100: '#dbeafe',
                                200: '#bfdbfe',
                                300: '#93c5fd',
                                400: 'var(--brand-primary)',
                                500: 'var(--brand-primary)',
                                600: 'var(--brand-primary)',
                                700: '#1d4ed8',
                                800: '#1e40af',
                                900: '#1e3a8a',
                                950: '#172554',
                            }
                        }
                    }
                }
            }
        </script>
    @endif

    <style>
        /* Smooth transitions for sidebar expand/collapse */
        #panel-sidebar {
            transition: width 0.25s cubic-bezier(0.4, 0, 0.2, 1), transform 0.25s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .sidebar-text-label {
            transition: opacity 0.2s ease, transform 0.2s ease;
        }
        body.sidebar-collapsed #panel-sidebar {
            width: 5rem !important; /* 80px / w-20 */
        }
        body.sidebar-collapsed .sidebar-text-label,
        body.sidebar-collapsed .sidebar-group-title {
            display: none !important;
        }
        body.sidebar-collapsed .sidebar-nav-item {
            justify-content: center !important;
            padding-left: 0 !important;
            padding-right: 0 !important;
        }
    </style>
</head>
<body class="research-panel h-full font-sans antialiased selection:bg-forest selection:text-on-forest transition-colors duration-200 flex overflow-hidden">

    <!-- Mobile Sidebar Backdrop Overlay -->
    <div id="sidebar-mobile-backdrop" class="fixed inset-0 bg-slate-900/60 z-40 hidden md:hidden transition-opacity"></div>

    <!-- SIDEBAR NAVIGATION (COLLAPSIBLE & RESPONSIVE)                             -->
    <aside
        id="panel-sidebar"
        class="fixed md:static inset-y-0 left-0 z-50 w-64 bg-surface border-r border-rule flex flex-col justify-between shrink-0 transform -translate-x-full md:translate-x-0 shadow-xl md:shadow-none"
    >
        <!-- Sidebar Brand & Toggle -->
        <div>
            <div class="h-16 px-4 border-b border-rule flex items-center justify-between">
                <a href="{{ route('panel.dashboard') }}" aria-label="Sahabat Penelitian, Dashboard Riset" class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-forest flex items-center justify-center text-on-forest shrink-0">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                        </svg>
                    </div>
                    <div class="sidebar-text-label flex flex-col min-w-0">
                        <span class="text-base font-bold tracking-tight text-ink truncate">
                            Sahabat <span class="text-forest">Penelitian</span>
                        </span>
                        <span class="text-[11px] font-semibold text-metadata -mt-0.5">
                            Panel Riset &amp; Publikasi
                        </span>
                    </div>
                </a>

                <!-- Mobile Close Drawer Button -->
                <button
                    type="button"
                    id="btn-close-mobile-sidebar"
                    class="md:hidden p-1.5 rounded-lg text-slate-500 hover:text-slate-700 dark:hover:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800"
                    aria-label="Tutup Menu"
                >
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <!-- Navigation Links -->
            <nav class="p-3 space-y-6 overflow-y-auto max-h-[calc(100vh-8.5rem)]">

                <!-- Group 1: Workspace Utama -->
                <div>
                    <div class="sidebar-group-title px-3 mb-2 text-[11px] font-bold uppercase tracking-wider text-metadata">
                        Menu Utama
                    </div>
                    <div class="space-y-1">
                        <!-- Dashboard -->
                        <a
                            href="{{ route('panel.dashboard') }}"
                            class="sidebar-nav-item flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-colors duration-150 {{ request()->routeIs('panel.dashboard') ? 'current-page' : 'text-metadata hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white' }}"
                            title="Dashboard Riset"
                        >
                            <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('panel.dashboard') ? 'text-forest' : 'text-metadata' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                            </svg>
                            <span class="sidebar-text-label min-w-0 leading-tight">Dashboard Riset</span>
                        </a>

                        <!-- Documents -->
                        <a
                            href="{{ route('panel.documents') }}"
                            class="sidebar-nav-item flex items-center justify-between px-3 py-2.5 rounded-xl text-sm font-semibold transition-colors duration-150 {{ request()->routeIs('panel.documents') ? 'current-page' : 'text-metadata hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white' }}"
                            title="Manajemen Dokumen"
                        >
                            <div class="flex items-center gap-3 min-w-0">
                                <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('panel.documents') ? 'text-forest' : 'text-metadata' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                                <span class="sidebar-text-label min-w-0 leading-tight">Dokumen &amp; Naskah</span>
                            </div>
                        </a>

                        <!-- Direct Editor Studio -->
                        <a
                            href="{{ url('/editor') }}"
                            class="sidebar-nav-item flex items-center justify-between px-3 py-2.5 rounded-xl text-sm font-semibold text-metadata hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white transition-colors duration-150"
                            title="Buka Xishie Studio Editor"
                        >
                            <div class="flex items-center gap-3 min-w-0">
                                <svg class="w-5 h-5 shrink-0 text-metadata" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                </svg>
                                <span class="sidebar-text-label min-w-0 leading-tight">Xishie Studio</span>
                            </div>
                        </a>
                    </div>
                </div>

                <!-- Group 2: AI Studio -->
                <div>
                    <div class="sidebar-group-title px-3 mb-2 text-[11px] font-bold uppercase tracking-wider text-metadata flex items-center justify-between">
                        <span>AI Studio</span>
                    </div>
                    <div class="space-y-1">
                        <!-- AI Studio: Connection -->
                        <a
                            data-studio-tab="connections" href="{{ route('panel.ai-studio.index', ['tab' => 'connections']) }}"
                            class="sidebar-nav-item flex items-center justify-between px-3 py-2.5 rounded-xl text-sm font-semibold transition-colors duration-150 {{ (request()->routeIs('panel.ai-studio*') && !request()->routeIs('panel.ai-studio.personalize*') && (request()->query('tab') === 'connections' || !request()->query('tab'))) ? 'current-page' : 'text-metadata hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white' }}"
                            title="Koneksi Provider AI"
                        >
                            <div class="flex items-center gap-3 min-w-0">
                                <svg class="w-5 h-5 shrink-0 {{ (request()->routeIs('panel.ai-studio*') && !request()->routeIs('panel.ai-studio.personalize*') && (request()->query('tab') === 'connections' || !request()->query('tab'))) ? 'text-forest' : 'text-metadata' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" />
                                </svg>
                                <span class="sidebar-text-label min-w-0 leading-tight">Koneksi Provider</span>
                            </div>

                        </a>

                        <!-- AI Studio: Chat -->
                        <a
                            data-studio-tab="chat" href="{{ route('panel.ai-studio.index', ['tab' => 'chat']) }}"
                            class="sidebar-nav-item flex items-center justify-between px-3 py-2.5 rounded-xl text-sm font-semibold transition-colors duration-150 {{ (request()->routeIs('panel.ai-studio*') && !request()->routeIs('panel.ai-studio.personalize*') && request()->query('tab') === 'chat') ? 'current-page' : 'text-metadata hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white' }}"
                            title="Obrolan AI Studio"
                        >
                            <div class="flex items-center gap-3 min-w-0">
                                <svg class="w-5 h-5 shrink-0 {{ (request()->routeIs('panel.ai-studio*') && !request()->routeIs('panel.ai-studio.personalize*') && request()->query('tab') === 'chat') ? 'text-forest' : 'text-metadata' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z" />
                                </svg>
                                <span class="sidebar-text-label min-w-0 leading-tight">Obrolan AI Studio</span>
                            </div>

                        </a>

                        <!-- AI Studio: Personalize -->
                        <a
                            href="{{ route('panel.ai-studio.personalize') }}"
                            class="sidebar-nav-item flex items-center justify-between px-3 py-2.5 rounded-xl text-sm font-semibold transition-colors duration-150 {{ request()->routeIs('panel.ai-studio.personalize*') ? 'current-page' : 'text-metadata hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white' }}"
                            title="Personalisasi & Transparansi Model AI"
                        >
                            <div class="flex items-center gap-3 min-w-0">
                                <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('panel.ai-studio.personalize*') ? 'text-forest' : 'text-metadata' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4" />
                                </svg>
                                <span class="sidebar-text-label min-w-0 leading-tight">Personalisasi Model</span>
                            </div>

                        </a>
                    </div>
                </div>

                <!-- Group 3: Pintasan & Portal -->
                <div>
                    <div class="sidebar-group-title px-3 mb-2 text-[11px] font-bold uppercase tracking-wider text-metadata">
                        Pintasan Sistem
                    </div>
                    <div class="space-y-1">
                        <a
                            href="{{ url('/') }}"
                            class="sidebar-nav-item flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold text-metadata hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white transition-colors"
                            title="Kembali ke Beranda"
                        >
                            <svg class="w-4 h-4 shrink-0 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                            </svg>
                            <span class="sidebar-text-label min-w-0 leading-tight">Portal Beranda</span>
                        </a>
                    </div>
                </div>

            </nav>
        </div>

        <!-- Sidebar Footer: Desktop Collapse Toggle Button -->
        <div class="p-3 border-t border-rule">
            <button
                type="button"
                id="btn-toggle-desktop-sidebar"
                class="w-full flex items-center justify-center gap-2 px-3 py-2 rounded-xl text-xs font-semibold text-metadata hover:text-forest hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors"
                title="Sembunyikan / Lebarkan Sidebar"
            >
                <svg id="sidebar-toggle-icon" class="w-4 h-4 transform transition-transform" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M11 19l-7-7 7-7m8 14l-7-7 7-7" />
                </svg>
                <span class="sidebar-text-label">Kecilkan Menu</span>
            </button>
        </div>
    </aside>

    <!-- MAIN WORKSPACE CONTAINER                                                 -->
    <div class="flex-1 flex flex-col min-w-0 h-full overflow-hidden">

        <!-- Top Application Bar (Header Panel) -->
        <header class="h-16 bg-paper border-b border-rule px-4 sm:px-6 flex items-center justify-between shrink-0 z-20">

            <!-- Left Header: Mobile Hamburger & Breadcrumb -->
            <div class="flex items-center gap-3">
                <!-- Mobile Hamburger Toggle -->
                <button
                    type="button"
                    id="btn-open-mobile-sidebar"
                    class="md:hidden p-2 rounded-xl border border-rule text-metadata hover:bg-slate-100 dark:hover:bg-slate-800 focus:outline-none"
                    aria-label="Buka Menu Sidebar"
                >
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>

                <!-- Page Breadcrumbs -->
                <nav aria-label="Lokasi halaman" class="flex items-center text-xs font-medium text-metadata min-w-0">
                    <a href="{{ route('panel.dashboard') }}" class="hover:text-forest transition-colors hidden sm:inline">Panel</a>
                    <span class="mx-2 text-metadata hidden sm:inline">/</span>
                    <span class="font-bold text-ink leading-tight">@yield('breadcrumb', 'Dashboard')</span>
                </nav>
            </div>

            <!-- Right Header: Quick Actions, Theme Switch, & Profile -->
            <div class="flex items-center gap-2 sm:gap-3 shrink-0">

                @unless(request()->routeIs('panel.documents'))
                <button
                    type="button"
                    aria-label="Buat Naskah Baru" onclick="openCreateDocumentModal()"
                    class="inline-flex items-center gap-1.5 px-2.5 sm:px-3.5 py-1.5 rounded-xl font-bold text-xs text-on-forest bg-forest hover:bg-forest-hover active:bg-forest transition-all transform shrink-0"
                >
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                    </svg>
                    <span class="hidden sm:inline">Naskah Baru</span>
                </button>
                @endunless
                <!-- Theme Switch Toggle Button -->
                <button
                    id="theme-toggle-btn"
                    type="button"
                    aria-label="Ganti Tema (Gelap / Terang)"
                    class="p-2 rounded-xl border border-rule bg-paper text-ink hover:text-forest transition-colors focus:outline-none"
                    title="Ganti Tema (Gelap / Terang)"
                >
                    <!-- Sun Icon (Shown in Dark Mode) -->
                    <svg id="theme-icon-sun" class="w-4 h-4 hidden dark:block text-amber-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
                    </svg>
                    <!-- Moon Icon (Shown in Light Mode) -->
                    <svg id="theme-icon-moon" class="w-4 h-4 block dark:hidden text-forest" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" />
                    </svg>
                </button>

                <!-- Academic User Profile Dropdown Button -->
                <div class="relative" id="user-profile-menu-container">
                    <button
                        type="button"
                        id="user-profile-menu-button"
                        aria-expanded="false"
                        aria-haspopup="true"
                        class="flex items-center gap-2 pl-2 sm:pl-3 border-l border-rule hover:opacity-95 transition group focus:outline-none focus:ring-2 focus:ring-forest rounded-xl py-1 px-1.5 cursor-pointer"
                        title="Menu Profil Peneliti"
                    >
                        <div class="w-8 h-8 rounded-full bg-forest text-on-forest font-bold flex items-center justify-center text-xs shrink-0">
                            {{ strtoupper(substr(session('panel_user_name', 'Dr. Peneliti'), 0, 2)) }}
                        </div>
                        <div class="hidden sm:flex flex-col text-left">
                            <span class="text-xs font-bold text-ink leading-tight">
                                {{ session('panel_user_name', 'Dr. Peneliti') }}
                            </span>
                            <span class="text-[10px] text-metadata">
                                {{ session('panel_user_role', 'Penulis Utama') }}
                            </span>
                        </div>
                        <svg id="user-menu-chevron" class="w-3.5 h-3.5 text-slate-400 group-hover:text-slate-600 dark:group-hover:text-slate-200 transition-transform duration-200" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>

                    <!-- Dropdown Menu -->
                    <div
                        id="user-profile-dropdown"
                        class="hidden absolute right-0 mt-2 w-64 rounded-xl bg-surface border border-rule shadow-xl py-2 z-50 transition-all duration-150 animate-in fade-in"
                        role="menu"
                        aria-orientation="vertical"
                    >
                        <!-- User Identity Summary -->
                        <div class="px-4 py-3 border-b border-rule">
                            <p class="text-xs font-bold text-ink truncate">
                                {{ session('panel_user_name', 'Dr. Peneliti') }}
                            </p>
                            <p class="text-[11px] text-metadata truncate mt-0.5">
                                {{ session('panel_user_email', 'dr.peneliti@sahabatpenelitian.id') }}
                            </p>
                            <div class="mt-2">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-tint text-forest">
                                    {{ session('panel_user_role', 'Penulis Utama') }}
                                </span>
                            </div>
                        </div>

                        <!-- Menu Items -->
                        <div class="py-1">
                            <!-- Edit Profile Item -->
                            <button
                                type="button"
                                id="btn-open-edit-profile"
                                onclick="openEditProfileModal()"
                                class="w-full flex items-center gap-3 px-4 py-2.5 text-xs font-semibold text-ink hover:bg-tint dark:hover:bg-slate-800 hover:text-forest transition-colors text-left cursor-pointer"
                                role="menuitem"
                            >
                                <svg class="w-4 h-4 text-forest" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                </svg>
                                <span>Edit Profil</span>
                            </button>
                        </div>

                        <!-- Logout Item -->
                        <div class="border-t border-rule pt-1">
                            <form action="{{ route('panel.logout') }}" method="POST">
                                @csrf
                                <button
                                    type="submit"
                                    id="btn-panel-logout"
                                    class="w-full flex items-center gap-3 px-4 py-2.5 text-xs font-semibold text-editorial hover:bg-rose-50 dark:hover:bg-rose-950/40 transition-colors text-left cursor-pointer"
                                    role="menuitem"
                                >
                                    <svg class="w-4 h-4 text-editorial" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                                    </svg>
                                    <span>Keluar (Logout)</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

            </div>
        </header>

        <!-- Main Scrollable Content Viewport -->
        <main class="flex-1 overflow-y-auto p-3.5 sm:p-6 lg:p-8 min-w-0 w-full">
            <div class="max-w-7xl mx-auto space-y-6 min-w-0 w-full">
                <!-- Flash Notification Banner -->
                @if (session('success'))
                    <div class="p-4 rounded-xl bg-tint border border-rule text-forest text-sm font-semibold flex items-center justify-between gap-3">
                        <div class="flex items-center gap-2.5">
                            <svg class="w-5 h-5 text-forest shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span>{{ session('success') }}</span>
                        </div>
                        <button type="button" onclick="this.parentElement.remove()" class="text-forest hover:text-forest">&times;</button>
                    </div>
                @endif

                @if (session('error'))
                    <div class="p-4 rounded-xl bg-annotation border border-rule text-editorial text-sm font-semibold flex items-center justify-between gap-3">
                        <div class="flex items-center gap-2.5">
                            <svg class="w-5 h-5 text-editorial shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                            <span>{{ session('error') }}</span>
                        </div>
                        <button type="button" onclick="this.parentElement.remove()" class="text-rose-600 hover:text-rose-800 dark:hover:text-rose-100">&times;</button>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="p-4 rounded-xl bg-annotation border border-rule text-editorial text-xs sm:text-sm font-semibold space-y-1">
                        <div class="flex items-center gap-2 font-bold text-editorial">
                            <svg class="w-4 h-4 text-editorial shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                            <span>Terjadi kesalahan pada input data:</span>
                        </div>
                        <ul class="list-disc list-inside pl-2 space-y-0.5 text-editorial">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </div>
        </main>
    </div>

    <dialog id="command-palette" aria-label="Perintah cepat">
        <form method="dialog" class="flex items-center gap-3">
            <input type="search" placeholder="Cari naskah atau perintah" aria-label="Cari naskah atau perintah" autocomplete="off" autofocus>
            <button aria-label="Tutup pencarian" type="submit">Esc</button>
        </form>
        <div class="palette-results">
            <button data-command="new">Buat naskah baru</button>
            <a href="{{ route('panel.dashboard') }}">Dashboard Riset</a>
            <a href="{{ route('panel.documents') }}">Manajemen Dokumen</a>
            <a href="{{ route('panel.ai-studio.index', ['tab' => 'chat']) }}">Obrolan AI Studio</a>
            <a href="{{ route('panel.ai-studio.index', ['tab' => 'connections']) }}">Koneksi AI</a>
            <a href="{{ route('panel.ai-studio.personalize') }}">Personalisasi AI</a>
            <button data-command="theme">Ganti tema</button>
            <div id="palette-documents" data-url="{{ route('documents.program-documents') }}" data-editor="{{ route('editor.index') }}"></div>
            <p role="status"></p>
        </div>
    </dialog>

    <!-- MODAL: BUAT NASKAH PENELITIAN BARU / IMPOR DARI LOKAL                      -->
    <dialog id="modal-create-document" role="dialog" aria-modal="true" aria-labelledby="create-document-title"
        class="fixed inset-0 m-0 w-full h-full max-w-none max-h-none open:flex items-center justify-center p-4 bg-transparent backdrop:bg-slate-900/60 text-ink overflow-y-auto">
        <div class="w-full max-w-lg bg-surface rounded-xl p-6 sm:p-8 border border-rule shadow-2xl space-y-6 max-h-[90vh] overflow-y-auto my-auto">
            <div class="flex items-center justify-between border-b border-rule pb-4">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-tint text-forest flex items-center justify-center">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                        </svg>
                    </div>
                    <div>
                        <h3 id="create-document-title" class="text-base font-bold text-ink">Buat Naskah Riset Baru</h3>
                        <p class="text-xs text-metadata">Pilih draf templat atau impor naskah langsung dari komputer lokal.</p>
                    </div>
                </div>
                <button type="button" onclick="closeCreateDocumentModal()" aria-label="Tutup dialog" class="size-11 shrink-0 text-metadata hover:text-ink text-lg cursor-pointer">&times;</button>
            </div>

            <!-- Tab Mode Switcher -->
            <div class="flex items-center p-1 rounded-xl bg-slate-100 dark:bg-slate-800/80 border border-rule">
                <button
                    type="button"
                    id="tab-mode-template"
                    onclick="switchCreateDocMode('template')"
                    class="flex-1 py-2 px-3 rounded-lg text-xs font-bold transition flex items-center justify-center gap-2 bg-white dark:bg-slate-700 text-forest cursor-pointer"
                >
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    <span>Templat Naskah</span>
                </button>
                <button
                    type="button"
                    id="tab-mode-import"
                    onclick="switchCreateDocMode('import')"
                    class="flex-1 py-2 px-3 rounded-lg text-xs font-semibold transition flex items-center justify-center gap-2 text-metadata hover:text-forest cursor-pointer"
                >
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                    </svg>
                    <span>Impor Komputer Lokal</span>
                </button>
            </div>

            <form id="form-create-document" action="{{ route('panel.documents.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <input type="hidden" name="creation_mode" id="doc-creation-mode" value="template">

                <!-- PANEL 1: Mode Draf Templat Baru -->
                <div id="section-mode-template" class="space-y-4">
                    <div>
                        <label for="doc-title" class="block text-xs font-bold uppercase tracking-wider text-ink mb-1.5">
                            Judul Naskah / Artikel:
                        </label>
                        <input
                            type="text"
                            name="title"
                            id="doc-title"
                            required
                            placeholder="Contoh: Analisis Kinerja Jaringan Syaraf Tiruan pada Citra Satelit"
                            class="w-full px-4 py-2.5 rounded-xl border border-rule bg-surface text-sm text-ink focus:outline-none focus:ring-2 focus:ring-forest"
                        />
                    </div>

                    <div>
                        <label for="doc-template" class="block text-xs font-bold uppercase tracking-wider text-ink mb-1.5">
                            Format Templat Naskah:
                        </label>
                        <select
                            name="template"
                            id="doc-template"
                            class="w-full px-4 py-2.5 rounded-xl border border-rule bg-surface text-sm text-ink focus:outline-none focus:ring-2 focus:ring-forest"
                        >
                            <option value="journal">Artikel Jurnal Ilmiah (IMRAD SINTA / Scopus)</option>
                            <option value="thesis">Proposal / Skripsi</option>
                            <option value="proposal">Proposal Penelitian Hibah Riset</option>
                            <option value="blank">Dokumen Kosong (Blank Sheet)</option>
                        </select>
                    </div>
                </div>

                <!-- PANEL 2: Mode Impor Berkas Lokal -->
                <div id="section-mode-import" class="hidden space-y-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-ink mb-1.5">
                            Pilih Berkas Naskah dari Perangkat Lokal:
                        </label>
                        <label for="create-doc-file-input" class="border-2 border-dashed border-rule hover:border-forest dark:hover:border-forest rounded-xl p-6 flex flex-col items-center justify-center cursor-pointer bg-tint transition group">
                            <svg class="w-10 h-10 text-forest group-hover:scale-110 transition duration-200 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"></path>
                            </svg>
                            <span class="text-xs font-bold text-ink mb-1">Klik atau seret berkas naskah ke sini</span>
                            <span class="text-[11px] text-metadata">Mendukung .docx, .doc, .md, .markdown, .html, .txt, .json</span>
                            <input type="file" id="create-doc-file-input" name="file" class="hidden" accept=".docx,.doc,.md,.markdown,.html,.htm,.txt,.json" />
                        </label>
                        <div id="import-file-badge" class="hidden mt-2 p-2.5 rounded-xl bg-tint border border-rule flex items-center justify-between">
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="w-6 h-6 rounded-lg bg-forest text-on-forest flex items-center justify-center text-xs shrink-0">
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                </span>
                                <span id="import-file-name" class="text-xs font-bold text-ink truncate"></span>
                                <span id="import-file-size" class="text-[10px] text-slate-500 shrink-0"></span>
                            </div>
                            <button type="button" id="btn-clear-imported-file" class="text-slate-400 hover:text-red-500 text-xs px-1.5 cursor-pointer">&times;</button>
                        </div>
                    </div>

                    <div>
                        <label for="import-title-override" class="block text-xs font-bold uppercase tracking-wider text-ink mb-1.5">
                            Judul Naskah (Otomatis dari berkas jika kosong):
                        </label>
                        <input
                            type="text"
                            name="import_title"
                            id="import-title-override"
                            placeholder="Biarkan kosong untuk menggunakan judul dari berkas"
                            class="w-full px-4 py-2.5 rounded-xl border border-rule bg-surface text-sm text-ink focus:outline-none focus:ring-2 focus:ring-forest"
                        />
                    </div>

                    <div class="p-3 rounded-xl bg-tint border border-rule text-[11px] text-forest space-y-1">
                        <div class="font-bold flex items-center gap-1.5">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span>Integrasi Sistem Otomatis:</span>
                        </div>
                        <p class="leading-relaxed">
                            Seluruh isi teks, hierarki judul bab/subbab, tabel, dan metadata dari berkas lokal pengguna akan otomatis masuk ke database sistem naskah serta tercatat dalam riwayat versi pertama.
                        </p>
                    </div>
                </div>

                <!-- Hak Akses Bersama -->
                <div>
                    <label for="doc-protection" class="block text-xs font-bold uppercase tracking-wider text-ink mb-1.5">
                        Mode Hak Akses Naskah:
                    </label>
                    <select
                        name="restricted_mode"
                        id="doc-protection"
                        class="w-full px-4 py-2.5 rounded-xl border border-rule bg-surface text-sm text-ink focus:outline-none focus:ring-2 focus:ring-forest"
                    >
                        <option value="none">Bebas Sunting (Standard Full Editor)</option>
                        <option value="read_only">Hanya Baca (Read-Only Mode)</option>
                        <option value="comments_only">Hanya Komentar (Reviewer Mode)</option>
                    </select>
                </div>

                <div class="flex items-center justify-end gap-3 pt-4 border-t border-rule">
                    <button
                        type="button"
                        onclick="closeCreateDocumentModal()"
                        class="px-4 py-2 rounded-xl text-xs font-semibold text-metadata hover:bg-slate-100 dark:hover:bg-slate-800 cursor-pointer"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        id="btn-submit-create-doc"
                        class="px-5 py-2.5 rounded-xl text-xs font-bold text-on-forest bg-forest hover:bg-forest-hover active:bg-forest cursor-pointer flex items-center gap-2"
                    >
                        <span id="btn-submit-create-label">Buat &amp; Buka di Editor</span>
                    </button>
                </div>
            </form>
        </div>
    </dialog>

    <!-- MODAL: SUNTING PROFIL PENELITI (POPUP DITENGAH)                            -->
    <div id="modal-edit-profile" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 hidden transition-opacity overflow-y-auto">
        <div class="w-full max-w-lg bg-surface rounded-xl p-6 sm:p-8 border border-rule shadow-2xl space-y-6 max-h-[90vh] overflow-y-auto my-auto animate-in zoom-in-95">
            <div class="flex items-center justify-between border-b border-rule pb-4">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-tint text-forest flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-ink">Sunting Profil Peneliti</h3>
                        <p class="text-xs text-metadata">Perbarui identitas akademik dan afiliasi riset Anda.</p>
                    </div>
                </div>
                <button type="button" onclick="closeEditProfileModal()" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 text-lg cursor-pointer" aria-label="Tutup Modal">&times;</button>
            </div>

            <form action="{{ route('panel.profile.update') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label for="profile-name" class="block text-xs font-bold uppercase tracking-wider text-ink mb-1.5">
                        Nama Lengkap &amp; Gelar Akademik:
                    </label>
                    <input
                        type="text"
                        name="name"
                        id="profile-name"
                        required
                        value="{{ session('panel_user_name', 'Dr. Peneliti') }}"
                        placeholder="Contoh: Dr. Peneliti, M.Kom., Ph.D."
                        class="w-full px-4 py-2.5 rounded-xl border border-rule bg-surface text-sm text-ink focus:outline-none focus:ring-2 focus:ring-forest"
                    />
                </div>

                <div>
                    <label for="profile-role" class="block text-xs font-bold uppercase tracking-wider text-ink mb-1.5">
                        Peran Peneliti:
                    </label>
                    <input
                        type="text"
                        name="role"
                        id="profile-role"
                        value="{{ session('panel_user_role', 'Penulis Utama') }}"
                        placeholder="Contoh: Penulis Utama / Peneliti Senior"
                        class="w-full px-4 py-2.5 rounded-xl border border-rule bg-surface text-sm text-ink focus:outline-none focus:ring-2 focus:ring-forest"
                    />
                </div>

                <div>
                    <label for="profile-email" class="block text-xs font-bold uppercase tracking-wider text-ink mb-1.5">
                        Alamat Email Riset:
                    </label>
                    <input
                        type="email"
                        name="email"
                        id="profile-email"
                        value="{{ session('panel_user_email', 'dr.peneliti@sahabatpenelitian.id') }}"
                        placeholder="Contoh: dr.peneliti@sahabatpenelitian.id"
                        class="w-full px-4 py-2.5 rounded-xl border border-rule bg-surface text-sm text-ink focus:outline-none focus:ring-2 focus:ring-forest"
                    />
                </div>

                <div>
                    <label for="profile-affiliation" class="block text-xs font-bold uppercase tracking-wider text-ink mb-1.5">
                        Institusi / Lembaga Afiliasi:
                    </label>
                    <input
                        type="text"
                        name="affiliation"
                        id="profile-affiliation"
                        value="{{ session('panel_user_affiliation', 'Pusat Riset Komputasi & Bahasa') }}"
                        placeholder="Contoh: Universitas Riset Nasional"
                        class="w-full px-4 py-2.5 rounded-xl border border-rule bg-surface text-sm text-ink focus:outline-none focus:ring-2 focus:ring-forest"
                    />
                </div>

                <div class="flex items-center justify-end gap-3 pt-4 border-t border-rule">
                    <button
                        type="button"
                        onclick="closeEditProfileModal()"
                        class="px-4 py-2 rounded-xl text-xs font-semibold text-metadata hover:bg-slate-100 dark:hover:bg-slate-800 cursor-pointer"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        class="px-5 py-2.5 rounded-xl text-xs font-bold text-on-forest bg-forest hover:bg-forest-hover active:bg-forest cursor-pointer"
                    >
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Panel Sidebar & Theme Switch Client Logic -->
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            // Theme Switcher Logic
            const themeBtn = document.getElementById('theme-toggle-btn');
            function setTheme(isDark) {
                if (isDark) {
                    document.documentElement.classList.add('dark');
                    localStorage.setItem('sahabat_theme', 'dark');
                } else {
                    document.documentElement.classList.remove('dark');
                    localStorage.setItem('sahabat_theme', 'light');
                }
            }

            if (themeBtn) {
                themeBtn.addEventListener('click', () => {
                    const isDark = document.documentElement.classList.contains('dark');
                    setTheme(!isDark);
                });
            }

            // Desktop Sidebar Collapse Toggle
            const desktopToggleBtn = document.getElementById('btn-toggle-desktop-sidebar');
            const toggleIcon = document.getElementById('sidebar-toggle-icon');

            // Restore collapsed state
            if (localStorage.getItem('sahabat_panel_sidebar_collapsed') === 'true') {
                document.body.classList.add('sidebar-collapsed');
                if (toggleIcon) toggleIcon.style.transform = 'rotate(180deg)';
            }

            if (desktopToggleBtn) {
                desktopToggleBtn.addEventListener('click', () => {
                    const isCollapsed = document.body.classList.toggle('sidebar-collapsed');
                    localStorage.setItem('sahabat_panel_sidebar_collapsed', isCollapsed ? 'true' : 'false');
                    if (toggleIcon) {
                        toggleIcon.style.transform = isCollapsed ? 'rotate(180deg)' : 'rotate(0deg)';
                    }
                });
            }

            // Mobile Sidebar Drawer Toggle
            const mobileOpenBtn = document.getElementById('btn-open-mobile-sidebar');
            const mobileCloseBtn = document.getElementById('btn-close-mobile-sidebar');
            const mobileBackdrop = document.getElementById('sidebar-mobile-backdrop');
            const panelSidebar = document.getElementById('panel-sidebar');

            function openMobileSidebar() {
                if (panelSidebar && mobileBackdrop) {
                    panelSidebar.classList.remove('-translate-x-full');
                    panelSidebar.classList.add('translate-x-0');
                    mobileBackdrop.classList.remove('hidden');
                }
            }

            function closeMobileSidebar() {
                if (panelSidebar && mobileBackdrop) {
                    panelSidebar.classList.add('-translate-x-full');
                    panelSidebar.classList.remove('translate-x-0');
                    mobileBackdrop.classList.add('hidden');
                }
            }

            if (mobileOpenBtn) mobileOpenBtn.addEventListener('click', openMobileSidebar);
            if (mobileCloseBtn) mobileCloseBtn.addEventListener('click', closeMobileSidebar);
            if (mobileBackdrop) mobileBackdrop.addEventListener('click', closeMobileSidebar);

            // User Profile Dropdown Logic
            const profileBtn = document.getElementById('user-profile-menu-button');
            const profileDropdown = document.getElementById('user-profile-dropdown');
            const profileChevron = document.getElementById('user-menu-chevron');

            function toggleProfileDropdown() {
                if (!profileDropdown) return;
                const isHidden = profileDropdown.classList.contains('hidden');
                if (isHidden) {
                    profileDropdown.classList.remove('hidden');
                    if (profileChevron) profileChevron.style.transform = 'rotate(180deg)';
                    if (profileBtn) profileBtn.setAttribute('aria-expanded', 'true');
                } else {
                    closeProfileDropdown();
                }
            }

            function closeProfileDropdown() {
                if (!profileDropdown) return;
                profileDropdown.classList.add('hidden');
                if (profileChevron) profileChevron.style.transform = 'rotate(0deg)';
                if (profileBtn) profileBtn.setAttribute('aria-expanded', 'false');
            }

            if (profileBtn) {
                profileBtn.addEventListener('click', (e) => {
                    e.stopPropagation();
                    toggleProfileDropdown();
                });
            }

            document.addEventListener('click', (e) => {
                const container = document.getElementById('user-profile-menu-container');
                if (container && !container.contains(e.target)) {
                    closeProfileDropdown();
                }
            });

            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    closeProfileDropdown();
                    closeEditProfileModal();
                    closeCreateDocumentModal();
                }
            });

            // Backdrop click closing for modals
            const editProfileModal = document.getElementById('modal-edit-profile');
            if (editProfileModal) {
                editProfileModal.addEventListener('click', (e) => {
                    if (e.target === editProfileModal) {
                        closeEditProfileModal();
                    }
                });
            }

            const createDocModal = document.getElementById('modal-create-document');
            if (createDocModal) {
                createDocModal.addEventListener('click', (e) => {
                    if (e.target === createDocModal) {
                        closeCreateDocumentModal();
                    }
                });
            }

            const fileInput = document.getElementById('create-doc-file-input');
            const fileBadge = document.getElementById('import-file-badge');
            const fileNameEl = document.getElementById('import-file-name');
            const fileSizeEl = document.getElementById('import-file-size');
            const clearFileBtn = document.getElementById('btn-clear-imported-file');
            const importTitleInput = document.getElementById('import-title-override');
            const docTitleInput = document.getElementById('doc-title');

            if (fileInput) {
                fileInput.addEventListener('change', (e) => {
                    if (e.target.files && e.target.files.length > 0) {
                        const file = e.target.files[0];
                        if (fileBadge && fileNameEl && fileSizeEl) {
                            fileNameEl.textContent = file.name;
                            const sizeKb = (file.size / 1024).toFixed(1);
                            fileSizeEl.textContent = sizeKb > 1024 ? `${(sizeKb / 1024).toFixed(1)} MB` : `${sizeKb} KB`;
                            fileBadge.classList.remove('hidden');
                        }
                        const baseName = file.name.replace(/\.[^/.]+$/, '').replace(/[-_]/g, ' ');
                        if (importTitleInput && !importTitleInput.value) {
                            importTitleInput.placeholder = baseName;
                        }
                        if (docTitleInput && !docTitleInput.value) {
                            docTitleInput.value = baseName;
                        }
                    }
                });
            }

            if (clearFileBtn && fileInput && fileBadge) {
                clearFileBtn.addEventListener('click', (e) => {
                    e.preventDefault();
                    fileInput.value = '';
                    fileBadge.classList.add('hidden');
                });
            }
        });

        // Global Modal Helpers
        function switchCreateDocMode(mode) {
            const tabTemplate = document.getElementById('tab-mode-template');
            const tabImport = document.getElementById('tab-mode-import');
            const secTemplate = document.getElementById('section-mode-template');
            const secImport = document.getElementById('section-mode-import');
            const modeInput = document.getElementById('doc-creation-mode');
            const docTitle = document.getElementById('doc-title');
            const submitLabel = document.getElementById('btn-submit-create-label');

            if (modeInput) modeInput.value = mode;

            if (mode === 'import') {
                if (tabImport) {
                    tabImport.className = 'flex-1 py-2 px-3 rounded-lg text-xs font-bold transition flex items-center justify-center gap-2 bg-white dark:bg-slate-700 text-forest cursor-pointer';
                }
                if (tabTemplate) {
                    tabTemplate.className = 'flex-1 py-2 px-3 rounded-lg text-xs font-semibold transition flex items-center justify-center gap-2 text-metadata hover:text-forest cursor-pointer';
                }
                if (secTemplate) secTemplate.classList.add('hidden');
                if (secImport) secImport.classList.remove('hidden');
                if (docTitle) docTitle.removeAttribute('required');
                if (submitLabel) submitLabel.textContent = 'Impor & Simpan ke Sistem';
            } else {
                if (tabTemplate) {
                    tabTemplate.className = 'flex-1 py-2 px-3 rounded-lg text-xs font-bold transition flex items-center justify-center gap-2 bg-white dark:bg-slate-700 text-forest cursor-pointer';
                }
                if (tabImport) {
                    tabImport.className = 'flex-1 py-2 px-3 rounded-lg text-xs font-semibold transition flex items-center justify-center gap-2 text-metadata hover:text-forest cursor-pointer';
                }
                if (secTemplate) secTemplate.classList.remove('hidden');
                if (secImport) secImport.classList.add('hidden');
                if (docTitle) docTitle.setAttribute('required', 'required');
                if (submitLabel) submitLabel.textContent = 'Buat & Buka di Editor';
            }
        }

        function openCreateDocumentModal(defaultMode = 'template', template = null) {
            const modal = document.getElementById('modal-create-document');
            if (modal) {
                if (template) document.getElementById('doc-template').value = template;
                switchCreateDocMode(defaultMode);
                modal.showModal();
                document.getElementById(defaultMode === 'import' ? 'tab-mode-import' : 'doc-title').focus();
            }
        }

        function closeCreateDocumentModal() {
            document.getElementById('modal-create-document')?.close();
        }

        function openEditProfileModal() {
            const dropdown = document.getElementById('user-profile-dropdown');
            if (dropdown) dropdown.classList.add('hidden');
            const chevron = document.getElementById('user-menu-chevron');
            if (chevron) chevron.style.transform = 'rotate(0deg)';
            const modal = document.getElementById('modal-edit-profile');
            if (modal) modal.classList.remove('hidden');
        }

        function closeEditProfileModal() {
            const modal = document.getElementById('modal-edit-profile');
            if (modal) modal.classList.add('hidden');
        }
    </script>
</body>
</html>
