<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-50 text-slate-800 antialiased">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes, viewport-fit=cover">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="format-detection" content="telephone=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') - {{ $appName }} | {{ $schoolName }}</title>

    <!-- Google Fonts & Tailwind CSS v4 -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Amiri:ital,wght@0,400;0,700;1,400;1,700&family=Outfit:wght@300;400;500;600;700;800;900&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <!-- Alpine.js (Local & Offline Capable with CDN Fallback) -->
    <script defer src="{{ asset('js/alpine.min.js') }}"></script>
    <style>
        [x-cloak] { display: none !important; }
    </style>

    <link rel="icon" type="image/png" href="{{ $schoolFaviconUrl ?? ($appLogoUrl ?? asset('images/logo.png')) }}">
    <link rel="shortcut icon" href="{{ $schoolFaviconUrl ?? ($appLogoUrl ?? asset('images/logo.png')) }}">

    <!-- Anti-flash Dark Mode Script with Safe Storage Fallback for Older Chrome/WebView -->
    <script>
        try {
            var savedTheme = null;
            if (typeof localStorage !== 'undefined') {
                savedTheme = localStorage.getItem('color-theme');
            }
            if (savedTheme === 'dark' || (!savedTheme && window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
                document.documentElement.classList.add('dark');
            } else {
                document.documentElement.classList.remove('dark');
            }
        } catch (e) {
            // Safe fallback if localStorage or matchMedia is restricted in Chrome/WebView
        }
    </script>

    @stack('styles')
</head>
<body class="h-full flex flex-col bg-slate-50 dark:bg-slate-950 text-slate-800 dark:text-slate-100 antialiased selection:bg-indigo-500 selection:text-white transition-colors duration-200">
    <!-- Accessible Skip Link for Keyboard & Screen Reader Navigation -->
    <a href="#main-scroll-area" class="skip-link">Loncat ke konten utama</a>

    <!-- Top Notification / Alert Toasts -->
    <div id="toast-container" class="fixed top-4 right-4 sm:top-5 sm:right-5 z-50 flex flex-col gap-2 max-w-sm w-[calc(100%-2rem)] sm:w-full pointer-events-none">
        @if(session('success'))
            <div class="pointer-events-auto flex items-start gap-3 p-4 bg-emerald-50 dark:bg-emerald-950/80 border border-emerald-200 dark:border-emerald-800 text-emerald-900 dark:text-emerald-200 rounded-2xl shadow-xl transition-all duration-300">
                <svg class="w-5 h-5 text-emerald-600 dark:text-emerald-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <div class="flex-1 text-sm font-medium">{{ session('success') }}</div>
                <button onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700 dark:hover:text-emerald-300 p-1">✕</button>
            </div>
        @endif

        @if(session('error') || (isset($errors) && $errors->any()))
            <div class="pointer-events-auto flex items-start gap-3 p-4 bg-rose-50 dark:bg-rose-950/80 border border-rose-200 dark:border-rose-800 text-rose-900 dark:text-rose-200 rounded-2xl shadow-xl transition-all duration-300">
                <svg class="w-5 h-5 text-rose-600 dark:text-rose-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <div class="flex-1 text-sm font-medium">
                    {{ session('error') ?? (isset($errors) ? $errors->first() : '') }}
                </div>
                <button onclick="this.parentElement.remove()" class="text-rose-500 hover:text-rose-700 dark:hover:text-rose-300 p-1">✕</button>
            </div>
        @endif
    </div>

    <!-- Main Container -->
    <div class="flex-1 flex overflow-hidden">
        <!-- Sidebar (Desktop lg+) -->
        <aside id="desktop-sidebar" class="hidden lg:flex lg:flex-col w-56 xl:w-60 2xl:w-68 bg-slate-900 dark:bg-slate-950 text-slate-200 border-r border-slate-800 shrink-0 transition-all duration-300 ease-in-out">
            <!-- Brand Header -->
            <div class="p-4 sm:p-5 flex items-center justify-between border-b border-slate-800 bg-slate-950/40">
                <div class="flex items-center gap-3 min-w-0 brand-container">
                    <div class="w-10 h-10 rounded-2xl bg-gradient-to-tr from-indigo-600 to-emerald-400 p-0.5 flex items-center justify-center shadow-lg shadow-indigo-500/20 shrink-0">
                        <div class="w-full h-full bg-slate-900 rounded-[14px] flex items-center justify-center font-extrabold text-white text-base tracking-wider overflow-hidden">
                            @if(!empty($appLogoUrl))
                                <img src="{{ $appLogoUrl }}" alt="Logo" class="w-full h-full object-contain p-1 rounded-[14px]">
                            @else
                                1LE
                            @endif
                        </div>
                    </div>
                    <div class="truncate sidebar-brand-text">
                        <h1 class="font-extrabold text-white text-sm sm:text-base tracking-tight leading-none truncate">{{ $appName }}</h1>
                        <p class="text-[11px] text-slate-400 mt-1 font-medium truncate">{{ $schoolName }}</p>
                    </div>
                </div>
                <!-- Toggle Collapse Button for Desktop Sidebar -->
                <button type="button" onclick="toggleDesktopSidebar()" id="sidebar-toggle-btn" title="Ciutkan / Lebarkan Sidebar (Ctrl+B)" class="hidden lg:flex items-center justify-center w-7 h-7 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800 transition cursor-pointer">
                    <svg id="sidebar-toggle-icon" class="w-4 h-4 transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 19l-7-7 7-7m8 14l-7-7 7-7"/>
                    </svg>
                </button>
            </div>

            <!-- Role Badge & Quick Switcher -->
            <div class="sidebar-role-panel px-4 py-3 border-b border-slate-800/80 bg-slate-950/20">
                @php
                    $currUser = Auth::user();
                    $activeRoles = $currUser ? $currUser->all_roles : ['guest'];
                    $currentActiveSlug = $currUser ? $currUser->active_role : 'guest';
                    $currentActiveTitle = $currUser ? $currUser->getRoleTitleFor($currentActiveSlug) : 'Tamu';
                @endphp
                <div class="text-[10px] font-semibold text-slate-400 uppercase tracking-wider mb-1.5 flex items-center justify-between">
                    <span>Peran Aktif</span>
                    <span class="flex items-center gap-1 text-emerald-400 text-[10px] font-medium">
                        <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                        Online
                    </span>
                </div>
                <div class="mb-2">
                    <div class="flex items-center gap-1.5 px-2.5 py-1.5 rounded-xl bg-gradient-to-r from-indigo-500/20 to-emerald-500/15 border border-indigo-500/40 text-indigo-200">
                        <span class="w-2 h-2 rounded-full bg-emerald-400 shrink-0"></span>
                        <div class="text-xs font-extrabold tracking-wide text-white leading-snug break-words" title="{{ $currentActiveTitle }}">
                            {{ $currentActiveTitle }}
                        </div>
                    </div>
                    @if(count($activeRoles) > 1)
                        <div class="flex flex-wrap gap-1 mt-1.5">
                            @foreach($activeRoles as $actRole)
                                @if($actRole !== $currentActiveSlug)
                                    <a href="{{ route('user.switch_role_get', $actRole) }}" class="px-2 py-0.5 text-[9.5px] font-bold rounded-md bg-slate-800 hover:bg-indigo-600 text-slate-300 hover:text-white border border-slate-700/80 transition max-w-full leading-snug" title="Klik untuk beralih ke {{ $currUser->getRoleTitleFor($actRole) }}">
                                        + {{ $currUser->getRoleTitleFor($actRole) }}
                                    </a>
                                @endif
                            @endforeach
                            @if($currentActiveSlug !== 'all_roles')
                                <a href="{{ route('user.switch_role_get', 'all_roles') }}" class="px-2 py-0.5 text-[9.5px] font-bold rounded-md bg-purple-950/80 hover:bg-purple-600 text-purple-200 hover:text-white border border-purple-500/40 transition">
                                    ⚡ Semua Peran
                                </a>
                            @endif
                        </div>
                    @endif
                </div>

                <div class="flex items-center justify-between gap-1.5">
                    @if(Auth::check() && (Auth::user()->role === 'super_admin' || session('switched_from_super_admin')))
                        @php $quickSwitchCurrent = session('active_role') ?: (Auth::user()->role ?? ''); @endphp
                        <form action="{{ route('quick.switch') }}" method="POST" class="w-full">
                            @csrf
                            <select name="role" onchange="this.form.submit()" title="Ganti Role (Khusus Super Admin)" class="w-full text-xs bg-slate-800 border border-slate-700 text-slate-200 rounded-lg px-2 py-1.5 outline-none focus:border-indigo-500 cursor-pointer hover:bg-slate-700 transition">
                                <option value="" disabled selected>⚡ Simulasi Role Super Admin</option>
                                <option value="super_admin" {{ $quickSwitchCurrent === 'super_admin' ? 'selected' : '' }}>Super Admin</option>
                                <option value="admin" {{ $quickSwitchCurrent === 'admin' ? 'selected' : '' }}>Admin</option>
                                <option value="kepala_sekolah" {{ $quickSwitchCurrent === 'kepala_sekolah' ? 'selected' : '' }}>Kepala Sekolah</option>
                                <option value="pengawas_pembina" {{ $quickSwitchCurrent === 'pengawas_pembina' ? 'selected' : '' }}>Pengawas Pembina (Supervisi)</option>
                                <option value="wakasek_kurikulum" {{ $quickSwitchCurrent === 'wakasek_kurikulum' ? 'selected' : '' }}>Wakasek Kurikulum</option>
                                <option value="wakasek_kesiswaan" {{ $quickSwitchCurrent === 'wakasek_kesiswaan' ? 'selected' : '' }}>Wakasek Kesiswaan</option>
                                <option value="wakasek_humas" {{ $quickSwitchCurrent === 'wakasek_humas' ? 'selected' : '' }}>Wakasek Humas</option>
                                <option value="wakasek_sarpras" {{ $quickSwitchCurrent === 'wakasek_sarpras' ? 'selected' : '' }}>Wakasek Sarpras</option>
                                <option value="kepala_laboratorium" {{ $quickSwitchCurrent === 'kepala_laboratorium' ? 'selected' : '' }}>Kepala Laboratorium</option>
                                <option value="kepala_perpustakaan" {{ $quickSwitchCurrent === 'kepala_perpustakaan' ? 'selected' : '' }}>Kepala Perpustakaan</option>
                                <option value="pengelola_perpustakaan" {{ $quickSwitchCurrent === 'pengelola_perpustakaan' ? 'selected' : '' }}>Pengelola Perpustakaan</option>
                                <option value="koordinator_bk" {{ $quickSwitchCurrent === 'koordinator_bk' ? 'selected' : '' }}>Koordinator BP/BK</option>
                                <option value="koordinator_keagamaan" {{ $quickSwitchCurrent === 'koordinator_keagamaan' ? 'selected' : '' }}>Koordinator Keagamaan</option>
                                <option value="wali_kelas" {{ $quickSwitchCurrent === 'wali_kelas' ? 'selected' : '' }}>Wali Kelas</option>
                                <option value="bk" {{ $quickSwitchCurrent === 'bk' ? 'selected' : '' }}>Guru BK</option>
                                <option value="guru_piket" {{ $quickSwitchCurrent === 'guru_piket' ? 'selected' : '' }}>Guru Piket</option>
                                <option value="pembina_ekstra" {{ $quickSwitchCurrent === 'pembina_ekstra' ? 'selected' : '' }}>Pembina Ekstrakurikuler</option>
                                <option value="kepala_administrasi" {{ $quickSwitchCurrent === 'kepala_administrasi' ? 'selected' : '' }}>Kepala Urusan Tata Usaha</option>
                                <option value="bendahara_bosp" {{ $quickSwitchCurrent === 'bendahara_bosp' ? 'selected' : '' }}>Bendahara BOSP</option>
                                <option value="bendahara_bopd" {{ $quickSwitchCurrent === 'bendahara_bopd' ? 'selected' : '' }}>Bendahara BOPD</option>
                                <option value="bendahara_gaji" {{ $quickSwitchCurrent === 'bendahara_gaji' ? 'selected' : '' }}>Bendahara Gaji</option>
                                <option value="operator_dapodik" {{ $quickSwitchCurrent === 'operator_dapodik' ? 'selected' : '' }}>Operator Dapodik</option>
                                <option value="ta_kesiswaan" {{ $quickSwitchCurrent === 'ta_kesiswaan' ? 'selected' : '' }}>Adm. Urusan Kesiswaan</option>
                                <option value="ta_kepegawaian" {{ $quickSwitchCurrent === 'ta_kepegawaian' ? 'selected' : '' }}>Adm. Urusan Kepegawaian</option>
                                <option value="ta_sarpras" {{ $quickSwitchCurrent === 'ta_sarpras' ? 'selected' : '' }}>Adm. Urusan Sarpras</option>
                                <option value="ta_persuratan" {{ $quickSwitchCurrent === 'ta_persuratan' ? 'selected' : '' }}>Adm. Urusan Persuratan</option>
                                <option value="tu_piket" {{ $quickSwitchCurrent === 'tu_piket' ? 'selected' : '' }}>Petugas TU Piket</option>
                                <option value="guru" {{ $quickSwitchCurrent === 'guru' ? 'selected' : '' }}>Guru Mata Pelajaran</option>
                                <option value="staff" {{ $quickSwitchCurrent === 'staff' ? 'selected' : '' }}>Tenaga Kependidikan (Staf TU)</option>
                                <option value="siswa" {{ $quickSwitchCurrent === 'siswa' ? 'selected' : '' }}>Siswa</option>
                                <option value="orang_tua" {{ $quickSwitchCurrent === 'orang_tua' ? 'selected' : '' }}>Orang Tua</option>
                            </select>
                        </form>
                    @elseif($currUser && count($activeRoles) > 1)
                        <form action="{{ route('user.switch_active_role') }}" method="POST" class="w-full">
                            @csrf
                            <label class="block text-[10px] text-indigo-300 font-semibold mb-1">Beralih Mode Tampilan:</label>
                            <select name="role" onchange="this.form.submit()" title="Beralih Mode Peran Tambahan" class="w-full text-xs bg-indigo-950/90 border border-indigo-500/50 text-indigo-200 rounded-xl px-2.5 py-1.5 outline-none focus:border-indigo-400 cursor-pointer hover:bg-indigo-900 transition font-medium">
                                <option value="all_roles" {{ ($currentActiveSlug === 'all_roles') ? 'selected' : '' }}>
                                    ⚡ Semua Peran (Akses Lengkap)
                                </option>
                                @foreach($activeRoles as $r)
                                    <option value="{{ $r }}" {{ ($currentActiveSlug === $r) ? 'selected' : '' }}>
                                        Mode: {{ $currUser->getRoleTitleFor($r) }}
                                    </option>
                                @endforeach
                            </select>
                        </form>
                    @endif
                </div>
            </div>

            <!-- Navigation Links -->
            <nav class="flex-1 overflow-y-auto px-3.5 py-3 space-y-1">
                @php
                    $navUser = Auth::user();
                    $roles = $navUser ? $navUser->all_roles : ['guest'];
                    $hasRole = fn (...$check) => !empty(array_intersect($check, $roles));
                    $canNav = fn (string $key) => $navUser ? $navUser->canAccessInActiveRole($key) : false;
                    $canRecordManual = $navUser ? $navUser->canRecordAttendanceManual() : false;
                    $canManageTahfidz = $navUser ? $navUser->canManageTahfidz() : false;
                    $isStudentOnly = count($roles) === 1 && in_array('siswa', $roles);
                    $studentGender = $navUser?->student?->gender ?? $navUser?->parentProfile?->student?->gender;
                    $canSeeKiosk = $navUser && ! ($hasRole('siswa', 'sekretaris_kelas', 'wali_kelas', 'koordinator_keagamaan') && ! $hasRole('admin', 'super_admin'));
                    $isGuruOnly = $navUser && ($navUser->role === 'guru' && ! $navUser->hasAnyRole(['admin', 'super_admin', 'wali_kelas', 'koordinator_keagamaan', 'kepala_sekolah', 'pembina_ekstra', 'wakasek_kesiswaan', 'wakasek_kurikulum', 'wakasek_humas', 'wakasek_sarpras', 'kesiswaan']));
                    $isPengawasUser = $navUser && $navUser->isPengawasPembina();
                    $isStudentUser = ! $isPengawasUser && $navUser && ($navUser->role === 'siswa' || in_array('siswa', $roles)) && ! $hasRole('pembina_ekstra', 'admin', 'super_admin', 'guru', 'wali_kelas', 'kesiswaan', 'wakasek_kesiswaan', 'wakasek_kurikulum', 'wakasek_humas', 'wakasek_sarpras', 'kepala_sekolah', 'bk');
                    $canSeeExtraAttendance = ! $isStudentUser || ($navUser && $navUser->isExtracurricularMember());
                    $isKesiswaanActive = request()->routeIs('attendance.*')
                        || request()->routeIs('worship.*')
                        || request()->routeIs('extracurricular.*')
                        || request()->routeIs('violations.*')
                        || request()->routeIs('achievements.*')
                        || request()->routeIs('guidance.*')
                        || request()->routeIs('discipline.*')
                        || request()->routeIs('tahfidz.*')
                        || request()->routeIs('habits.*')
                        || request()->routeIs('ai.*')
                        || request()->routeIs('spmb.*')
                        || request()->routeIs('elections.*')
                        || request()->routeIs('kiosk.*');
                    $isKurikulumActive = request()->routeIs('lms.*')
                        || request()->routeIs('cbt.*')
                        || request()->routeIs('curriculum_schedules.*')
                        || request()->routeIs('rapor_kurnas.*');
                    $isSupervisiActive = request()->routeIs('pengawas.*');
                    $isBkActive = request()->routeIs('bk.*');
                    $isTuActive = request()->routeIs('tu.*')
                        || request()->routeIs('adm_tu.*')
                        || request()->routeIs('letters.*')
                        || request()->routeIs('dispositions.*')
                        || request()->routeIs('sppds.*')
                        || request()->routeIs('archives.*')
                        || request()->routeIs('sarpras.*')
                        || request()->routeIs('warehouse.*')
                        || request()->routeIs('employees.*')
                        || request()->routeIs('duk.*')
                        || request()->routeIs('dso.*')
                        || request()->routeIs('finance.*')
                        || request()->routeIs('guests.*')
                        || request()->routeIs('buku-induk.*')
                        || request()->routeIs('klaper.*')
                        || request()->routeIs('mutations.*')
                        || request()->routeIs('students.diplomas.*')
                        || request()->routeIs('alumni.*')
                        || request()->routeIs('ppdb.*')
                        || request()->routeIs('spmb.*')
                        || request()->routeIs('students.learning-agendas.*');
                @endphp

                <div class="sidebar-heading text-[11px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider px-3 mb-1.5">Menu Utama</div>

                <!-- 1. Dashboard -->
                <a href="{{ route('dashboard') }}" data-tooltip="Dashboard" class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-[13.5px] font-semibold leading-snug transition {{ request()->routeIs('dashboard') ? 'bg-indigo-600 text-white shadow-xs shadow-indigo-600/30' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
                    <svg class="w-4.5 h-4.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                    </svg>
                    <span class="sidebar-label">Dashboard</span>
                </a>

            @if($isPengawasUser)
                @include('layouts.partials.pengawas_sidebar_links', ['isDesktop' => true])

            @elseif($isStudentUser || $navUser?->isStudent())
                {{-- ========================================================
                     NAVIGASI KHUSUS SISWA (FOKUS, MANDIRI & RAMAH SISWA)
                     ======================================================== --}}
                
                <!-- Presensi Harian Siswa -->
                <a href="{{ route('attendance.index') }}" data-tooltip="Presensi Saya" class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-[13.5px] font-semibold leading-snug transition {{ request()->routeIs('attendance.*') ? 'bg-indigo-600 text-white shadow-xs shadow-indigo-600/30' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
                    <svg class="w-4.5 h-4.5 shrink-0 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                    </svg>
                    <span class="sidebar-label">Presensi Saya</span>
                </a>

                <!-- 7 KAIH (Karakter & Pembiasaan) -->
                <a href="{{ route('habits.journal') }}" data-tooltip="7 KAIH" class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-[13.5px] font-semibold leading-snug transition {{ (request()->routeIs('habits.*') || request()->routeIs('ai.*')) ? 'bg-indigo-600 text-white shadow-xs shadow-indigo-600/30' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
                    <svg class="w-4.5 h-4.5 shrink-0 text-teal-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/>
                    </svg>
                    <span class="sidebar-label">7 KAIH</span>
                </a>

                <!-- Hafalan Al-Qur'an (Tahfidz) -->
                <a href="{{ route('tahfidz.index') }}" data-tooltip="Hafalan Qur'an" class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-[13.5px] font-semibold leading-snug transition {{ request()->routeIs('tahfidz.*') ? 'bg-indigo-600 text-white shadow-xs shadow-indigo-600/30' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
                    <svg class="w-4.5 h-4.5 shrink-0 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                    </svg>
                    <span class="sidebar-label">Hafalan Qur'an</span>
                </a>

                <!-- LMS Pembelajaran Siswa -->
                <a href="{{ route('lms.index') }}" data-tooltip="LMS Belajar" class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-[13.5px] font-semibold leading-snug transition {{ request()->routeIs('lms.*') ? 'bg-indigo-600 text-white shadow-xs shadow-indigo-600/30' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
                    <svg class="w-4.5 h-4.5 shrink-0 text-cyan-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                    </svg>
                    <span class="sidebar-label">LMS Belajar</span>
                </a>

                <!-- Ujian Online (CBT) Siswa -->
                <a href="{{ route('cbt.index') }}" data-tooltip="Ujian Online (CBT)" class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-[13.5px] font-semibold leading-snug transition {{ request()->routeIs('cbt.*') ? 'bg-indigo-600 text-white shadow-xs shadow-indigo-600/30' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
                    <svg class="w-4.5 h-4.5 shrink-0 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span class="sidebar-label font-bold text-amber-300">Ujian Online (CBT)</span>
                </a>

                <!-- Rapor Siswa Kurnas -->
                <a href="{{ route('rapor_kurnas.index') }}" data-tooltip="Rapor Siswa" class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-[13.5px] font-semibold leading-snug transition {{ request()->routeIs('rapor_kurnas.*') ? 'bg-indigo-600 text-white shadow-xs shadow-indigo-600/30' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
                    <svg class="w-4.5 h-4.5 shrink-0 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                    </svg>
                    <span class="sidebar-label">Rapor Siswa</span>
                </a>

                <!-- Curhat BK Siswa -->
                <a href="{{ route('bk.curhat.index') }}" data-tooltip="Curhat BK" class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-[13.5px] font-semibold leading-snug transition {{ request()->routeIs('bk.*') ? 'bg-teal-600 text-white shadow-xs shadow-teal-600/30' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
                    <svg class="w-4.5 h-4.5 shrink-0 text-teal-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                    </svg>
                    <span class="sidebar-label font-bold text-teal-300">Curhat BK</span>
                </a>

                <!-- Perpustakaan Digital Siswa -->
                <a href="{{ route('library.index') }}" data-tooltip="Perpustakaan" class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-[13.5px] font-semibold leading-snug transition {{ request()->routeIs('library.*') ? 'bg-indigo-600 text-white shadow-xs shadow-indigo-600/30' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
                    <svg class="w-4.5 h-4.5 shrink-0 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 14v3m4-3v3m4-3v3M3 21h18M3 10h18M3 7l9-4 9 4M4 10h16v11H4V10z"/>
                    </svg>
                    <span class="sidebar-label">Perpustakaan</span>
                </a>

                <!-- Menu Khusus Tadarus Al-Qur'an (Tepat di bawah Perpustakaan) -->
                <a href="{{ route('quran.tadarus.index') }}" data-tooltip="Tadarus Al-Qur'an" class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-[13.5px] font-semibold leading-snug transition {{ request()->routeIs('quran.tadarus.*') ? 'bg-emerald-600 text-white shadow-xs shadow-emerald-600/30' : 'text-emerald-200 hover:bg-emerald-900/40 hover:text-white' }}">
                    <span class="text-base leading-none shrink-0">🕌</span>
                    <span class="sidebar-label font-bold">Tadarus Al-Qur'an</span>
                </a>

                <!-- Al-Qur'an Digital -->
                <a href="{{ route('quran.index') }}" data-tooltip="Al-Qur'an Digital" class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-[13.5px] font-semibold leading-snug transition {{ request()->routeIs('quran.index') || request()->routeIs('quran.show') ? 'bg-emerald-600 text-white shadow-xs shadow-emerald-600/30' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
                    <svg class="w-4.5 h-4.5 shrink-0 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                    </svg>
                    <span class="sidebar-label">Al-Qur'an Digital</span>
                </a>

                <!-- E-VOTING (Pemilihan OSIS, MPK & Ketua Ekskul) -->
                <a href="{{ route('elections.index') }}" data-tooltip="E-VOTING" class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-[13.5px] font-semibold leading-snug transition {{ request()->routeIs('elections.*') ? 'bg-indigo-600 text-white shadow-xs shadow-indigo-600/30' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
                    <svg class="w-4.5 h-4.5 shrink-0 text-teal-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span class="sidebar-label font-bold text-teal-300">E-VOTING</span>
                </a>

                <!-- Khusus Siswa bertugas Admin Web (adm_web) -->
                @if($canNav('website_content'))
                <a href="{{ route('master.website_content') }}" data-tooltip="Kelola Konten Web" class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-[13.5px] font-semibold leading-snug transition {{ request()->routeIs('master.website_content*') ? 'bg-indigo-600 text-white shadow-xs shadow-indigo-600/30' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
                    <svg class="w-4.5 h-4.5 shrink-0 text-sky-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z"/>
                    </svg>
                    <span class="sidebar-label font-bold text-sky-300">Kelola Konten Web</span>
                </a>
                @endif

            @else
                {{-- ========================================================
                     NAVIGASI PENDIDIK & TENAGA KEPENDIDIKAN (GURU, TU, WAKASEK, KEPSEK, ADMIN)
                     ======================================================== --}}

                <!-- 2. Master Data -->
                @if($canNav('master_data'))
                <a href="{{ route('master.school_profile') }}" data-tooltip="Master Data" class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-[13.5px] font-semibold leading-snug transition {{ (request()->routeIs('master.*') && ! request()->routeIs('master.website_content*')) ? 'bg-indigo-600 text-white shadow-xs shadow-indigo-600/30' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
                    <svg class="w-4.5 h-4.5 shrink-0 text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4"/>
                    </svg>
                    <span class="sidebar-label">Master Data</span>
                </a>
                @endif

                <!-- 3. Kesiswaan (Parent Menu) -->
                @if($canNav('kesiswaan'))
                <div>
                    <button type="button" onclick="toggleSidebarMenu('kesiswaan-menu-desktop', 'kesiswaan-chevron-desktop')" data-tooltip="Kesiswaan" class="sidebar-accordion-btn w-full flex items-center justify-between px-3 py-2.5 rounded-xl text-[13.5px] font-semibold leading-snug transition {{ $isKesiswaanActive ? 'text-indigo-400 bg-indigo-500/10' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }} cursor-pointer">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <svg class="w-4.5 h-4.5 shrink-0 text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                            </svg>
                            <span class="sidebar-label font-bold">Kesiswaan</span>
                            @if(in_array($currentActiveSlug, ['wakasek_kesiswaan', 'wali_kelas', 'pembina_ekstra', 'guru_piket', 'koordinator_keagamaan']))
                                <span class="sidebar-label px-1.5 py-0.5 text-[9px] font-extrabold rounded-md bg-indigo-500/25 text-indigo-300 border border-indigo-500/30">Aktif</span>
                            @endif
                        </div>
                        <svg id="kesiswaan-chevron-desktop" class="sidebar-chevron w-4 h-4 text-slate-400 transition-transform duration-200 {{ $isKesiswaanActive ? 'rotate-180' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>
                    <div id="kesiswaan-menu-desktop" class="sidebar-accordion-menu {{ $isKesiswaanActive ? '' : 'hidden' }} pl-3 pr-1 py-1 space-y-1 border-l-2 border-indigo-500/30 ml-4 mt-0.5">
                        <!-- Presensi -->
                        @if($canNav('attendance'))
                        <a href="{{ route('attendance.index') }}" data-tooltip="Presensi Harian" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-[13px] font-medium leading-snug transition {{ (request()->routeIs('attendance.*') || request()->routeIs('worship.*') || request()->routeIs('extracurricular.*')) ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
                            <svg class="w-4 h-4 shrink-0 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                            </svg>
                            <span class="sidebar-label">Presensi Harian</span>
                        </a>
                        @endif

                        <!-- SPMB Siswa Baru -->
                        @if($canNav('spmb'))
                        <a href="{{ route('spmb.index') }}" data-tooltip="SPMB" class="flex items-center justify-between px-3 py-2 rounded-xl text-[13px] font-medium leading-snug transition {{ request()->routeIs('spmb.*') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
                            <div class="flex items-center gap-2.5">
                                <svg class="w-4 h-4 shrink-0 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/>
                                </svg>
                                <span class="sidebar-label">SPMB</span>
                            </div>
                        </a>
                        @endif

                        <!-- Tata Tertib Siswa -->
                        @if($canNav('discipline'))
                        <a href="{{ route('violations.index') }}" data-tooltip="Tata Tertib Siswa" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-[13px] font-medium leading-snug transition {{ (request()->routeIs('achievements.*') || request()->routeIs('violations.*') || request()->routeIs('guidance.*') || request()->routeIs('discipline.*')) ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
                            <svg class="w-4 h-4 shrink-0 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                            </svg>
                            <span class="sidebar-label">Tata Tertib Siswa</span>
                        </a>
                        @endif

                        <!-- Hafalan Al-Qur'an -->
                        @if($canNav('tahfidz'))
                        <a href="{{ route('tahfidz.index') }}" data-tooltip="Hafalan Al-Qur'an" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-[13px] font-medium leading-snug transition {{ request()->routeIs('tahfidz.*') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
                            <svg class="w-4 h-4 shrink-0 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                            </svg>
                            <span class="sidebar-label">Hafalan Al-Qur'an</span>
                        </a>
                        @endif

                        <!-- 7 KAIH -->
                        @if($canNav('habits'))
                        <a href="{{ route('habits.journal') }}" data-tooltip="7 KAIH" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-[13px] font-medium leading-snug transition {{ (request()->routeIs('habits.*') || request()->routeIs('ai.*')) ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
                            <svg class="w-4 h-4 shrink-0 text-teal-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/>
                            </svg>
                            <span class="sidebar-label">7 KAIH</span>
                        </a>
                        @endif

                        <!-- E-VOTING (Pemilihan OSIS, MPK & Ketua Ekskul) -->
                        @if($canNav('elections'))
                        <a href="{{ route('elections.index') }}" data-tooltip="E-VOTING" class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl text-[13px] font-medium leading-snug transition {{ request()->routeIs('elections.*') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <svg class="w-4 h-4 shrink-0 text-teal-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/>
                                </svg>
                                <span class="sidebar-label truncate">E-VOTING</span>
                            </div>
                        </a>
                        @endif
                    </div>
                </div>
                @endif

                <!-- 4. Kurikulum (Parent Menu) -->
                @if($canNav('kurikulum'))
                <div>
                    <button type="button" onclick="toggleSidebarMenu('kurikulum-menu-desktop', 'kurikulum-chevron-desktop')" data-tooltip="Kurikulum" class="sidebar-accordion-btn w-full flex items-center justify-between px-3 py-2.5 rounded-xl text-[13.5px] font-semibold leading-snug transition {{ $isKurikulumActive ? 'text-indigo-400 bg-indigo-500/10' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }} cursor-pointer">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <svg class="w-4.5 h-4.5 shrink-0 text-sky-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14zm-4 6v-7.5l4-2.222"/>
                            </svg>
                            <span class="sidebar-label font-bold">Kurikulum</span>
                            @if(in_array($currentActiveSlug, ['wakasek_kurikulum', 'guru']))
                                <span class="sidebar-label px-1.5 py-0.5 text-[9px] font-extrabold rounded-md bg-sky-500/25 text-sky-300 border border-sky-500/30">Aktif</span>
                            @endif
                        </div>
                        <svg id="kurikulum-chevron-desktop" class="sidebar-chevron w-4 h-4 text-slate-400 transition-transform duration-200 {{ $isKurikulumActive ? 'rotate-180' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>
                    <div id="kurikulum-menu-desktop" class="sidebar-accordion-menu {{ $isKurikulumActive ? '' : 'hidden' }} pl-3 pr-1 py-1 space-y-1 border-l-2 border-indigo-500/30 ml-4 mt-0.5">
                        <!-- Ujian Online (CBT) -->
                        @if($canNav('cbt'))
                        <a href="{{ route('cbt.index') }}" data-tooltip="Ujian Online (CBT)" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-[13px] font-medium leading-snug transition {{ request()->routeIs('cbt.*') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
                            <svg class="w-4 h-4 shrink-0 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <span class="sidebar-label font-bold text-amber-300">Ujian Online (CBT)</span>
                        </a>
                        @endif

                        <!-- LMS Pembelajaran -->
                        @if($canNav('lms'))
                        <a href="{{ route('lms.index') }}" data-tooltip="LMS Pembelajaran" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-[13px] font-medium leading-snug transition {{ request()->routeIs('lms.*') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
                            <svg class="w-4 h-4 shrink-0 text-cyan-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                            </svg>
                            <span class="sidebar-label">LMS Pembelajaran</span>
                        </a>
                        @endif

                        <!-- Rapor Kurnas -->
                        @if($canNav('rapor_kurnas'))
                        <a href="{{ route('rapor_kurnas.index') }}" data-tooltip="Rapor Kurnas" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-[13px] font-medium leading-snug transition {{ request()->routeIs('rapor_kurnas.*') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
                            <svg class="w-4 h-4 shrink-0 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                            </svg>
                            <span class="sidebar-label">Rapor Kurnas</span>
                        </a>
                        @endif

                        <!-- Jadwal Pembelajaran (Jadwal KBM) -->
                        @if($canNav('curriculum_schedules'))
                        <a href="{{ route('curriculum_schedules.index') }}" data-tooltip="Jadwal Pembelajaran (Jadwal KBM)" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-[13px] font-medium leading-snug transition {{ request()->routeIs('curriculum_schedules.*') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
                            <svg class="w-4 h-4 shrink-0 text-violet-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                            </svg>
                            <span class="sidebar-label font-semibold">Jadwal Pembelajaran (Jadwal KBM)</span>
                        </a>
                        @endif
                    </div>
                </div>
                @endif

                {{-- Supervisi Eksekutif Lintas 6 Bidang (Tepat di bawah Menu Kurikulum) --}}
                @if($canNav('pengawas_reports') && ! $isPengawasUser)
                <div>
                    <button type="button" onclick="toggleSidebarMenu('supervisi-menu-desktop', 'supervisi-chevron-desktop')" data-tooltip="Supervisi 6 Bidang" class="sidebar-accordion-btn w-full flex items-center justify-between px-3 py-2.5 rounded-xl text-[13.5px] font-semibold leading-snug transition {{ $isSupervisiActive ? 'text-cyan-300 bg-cyan-500/10' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }} cursor-pointer">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <svg class="w-4.5 h-4.5 shrink-0 text-cyan-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                            <span class="sidebar-label font-bold">Supervisi 6 Bidang</span>
                        </div>
                        <svg id="supervisi-chevron-desktop" class="sidebar-chevron w-4 h-4 text-slate-400 transition-transform duration-200 {{ $isSupervisiActive ? 'rotate-180' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>
                    <div id="supervisi-menu-desktop" class="sidebar-accordion-menu {{ $isSupervisiActive ? '' : 'hidden' }} pl-3 pr-1 py-1 space-y-1 border-l-2 border-cyan-500/30 ml-4 mt-0.5">
                        <a href="{{ route('pengawas.kesiswaan') }}" class="flex items-center gap-2 px-3 py-1.5 rounded-xl text-[13px] font-medium transition {{ request()->routeIs('pengawas.kesiswaan') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
                            <span>👥</span><span class="sidebar-label truncate">Kesiswaan</span>
                        </a>
                        <a href="{{ route('pengawas.kurikulum.ujian') }}" class="flex items-center gap-2 px-3 py-1.5 rounded-xl text-[13px] font-medium transition {{ request()->routeIs('pengawas.kurikulum.ujian') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
                            <span>📝</span><span class="sidebar-label truncate">Kurikulum: Ujian CBT</span>
                        </a>
                        <a href="{{ route('pengawas.kurikulum.lms') }}" class="flex items-center gap-2 px-3 py-1.5 rounded-xl text-[13px] font-medium transition {{ request()->routeIs('pengawas.kurikulum.lms') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
                            <span>💻</span><span class="sidebar-label truncate">Kurikulum: LMS &amp; Refleksi</span>
                        </a>
                        <a href="{{ route('pengawas.kurikulum.rapor') }}" class="flex items-center gap-2 px-3 py-1.5 rounded-xl text-[13px] font-medium transition {{ request()->routeIs('pengawas.kurikulum.rapor') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
                            <span>📊</span><span class="sidebar-label truncate">Kurikulum: Rapor Kurnas</span>
                        </a>
                        <a href="{{ route('pengawas.bk') }}" class="flex items-center gap-2 px-3 py-1.5 rounded-xl text-[13px] font-medium transition {{ request()->routeIs('pengawas.bk') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
                            <span>🧭</span><span class="sidebar-label truncate">Bimbingan Konseling</span>
                        </a>
                        <a href="{{ route('pengawas.perpustakaan') }}" class="flex items-center gap-2 px-3 py-1.5 rounded-xl text-[13px] font-medium transition {{ request()->routeIs('pengawas.perpustakaan') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
                            <span>📚</span><span class="sidebar-label truncate">Perpustakaan DDC</span>
                        </a>
                        <a href="{{ route('pengawas.tadarus') }}" class="flex items-center gap-2 px-3 py-1.5 rounded-xl text-[13px] font-medium transition {{ request()->routeIs('pengawas.tadarus') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
                            <span>🕌</span><span class="sidebar-label truncate">Tadarus &amp; Tahfidz</span>
                        </a>
                        <a href="{{ route('pengawas.tu') }}" class="flex items-center gap-2 px-3 py-1.5 rounded-xl text-[13px] font-medium transition {{ request()->routeIs('pengawas.tu') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
                            <span>🏛️</span><span class="sidebar-label truncate">Ketatausahaan (TU)</span>
                        </a>
                    </div>
                </div>
                @endif

                <!-- 5. Bimbingan Konseling (BK) -->
                @if($canNav('bk'))
                <a href="{{ route('bk.dashboard') }}" data-tooltip="Bimbingan Konseling" class="flex items-center justify-between px-3 py-2.5 rounded-xl text-[13.5px] font-semibold leading-snug transition {{ request()->routeIs('bk.*') ? 'bg-teal-600 text-white shadow-xs shadow-teal-600/30' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <svg class="w-4.5 h-4.5 shrink-0 text-teal-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                        </svg>
                        <span class="sidebar-label font-bold">Bimbingan Konseling</span>
                    </div>
                    @if(in_array($currentActiveSlug, ['koordinator_bk', 'guru_bk', 'bk']))
                        <span class="sidebar-label px-1.5 py-0.5 text-[9px] font-extrabold rounded-md bg-teal-500/25 text-teal-300 border border-teal-500/30">Aktif</span>
                    @endif
                </a>
                @endif

                <!-- 6. Perpustakaan -->
                @if($canNav('library'))
                <a href="{{ route('library.index') }}" data-tooltip="Perpustakaan" class="flex items-center justify-between px-3 py-2.5 rounded-xl text-[13.5px] font-semibold leading-snug transition {{ request()->routeIs('library.*') ? 'bg-indigo-600 text-white shadow-xs shadow-indigo-600/30' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <svg class="w-4.5 h-4.5 shrink-0 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 14v3m4-3v3m4-3v3M3 21h18M3 10h18M3 7l9-4 9 4M4 10h16v11H4V10z"/>
                        </svg>
                        <span class="sidebar-label">Perpustakaan</span>
                    </div>
                    @if(in_array($currentActiveSlug, ['kepala_perpustakaan', 'pengelola_perpustakaan', 'pustakawan']))
                        <span class="sidebar-label px-1.5 py-0.5 text-[9px] font-extrabold rounded-md bg-amber-500/25 text-amber-300 border border-amber-500/30">Aktif</span>
                    @endif
                </a>
                @endif

                <!-- Menu Khusus Tadarus Al-Qur'an (Tepat di bawah Perpustakaan) -->
                <a href="{{ route('quran.tadarus.index') }}" data-tooltip="Tadarus Al-Qur'an" class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-[13.5px] font-semibold leading-snug transition {{ request()->routeIs('quran.*') ? 'bg-emerald-600 text-white shadow-xs shadow-emerald-600/30' : 'text-emerald-200 hover:bg-emerald-900/40 hover:text-white' }}">
                    <span class="text-base leading-none shrink-0">🕌</span>
                    <span class="sidebar-label font-bold">Tadarus Al-Qur'an</span>
                </a>

                @if($canNav('tu') && ($navUser?->role !== 'guru' || $navUser?->hasAnyRole(['kepala_sekolah', 'admin', 'super_admin', 'kepala_administrasi'])))
                {{-- 7. Adm. Ketatausahaan (Menu Kontrol Terpadu TU & Eksekutif) --}}
                <a href="{{ route('tu.dashboard') }}" data-tooltip="Adm. Ketatausahaan" class="flex items-center justify-between px-3 py-2.5 rounded-xl text-[13.5px] font-semibold leading-snug transition {{ $isTuActive ? 'bg-emerald-600 text-white shadow-xs shadow-emerald-600/30' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <svg class="w-4.5 h-4.5 shrink-0 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                        </svg>
                        <span class="sidebar-label font-bold">Adm. Ketatausahaan</span>
                    </div>
                    @if(in_array($currentActiveSlug, ['kepala_administrasi', 'ta_kesiswaan', 'ta_kepegawaian', 'ta_persuratan', 'ta_sarpras', 'bendahara_bosp', 'bendahara_bopd', 'bendahara_gaji', 'tu_piket', 'operator_dapodik']))
                        <span class="sidebar-label px-1.5 py-0.5 text-[9px] font-extrabold rounded-md bg-emerald-500/25 text-emerald-300 border border-emerald-500/30">Aktif</span>
                    @endif
                </a>
                @endif

                @if($canNav('website_content'))
                <!-- Kelola Konten Web (Khusus Humas, Adm Web, Admin & Kepsek) -->
                <a href="{{ route('master.website_content') }}" data-tooltip="Kelola Konten Web" class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-[13.5px] font-semibold leading-snug transition {{ request()->routeIs('master.website_content*') ? 'bg-indigo-600 text-white shadow-xs shadow-indigo-600/30' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
                    <svg class="w-4.5 h-4.5 shrink-0 text-sky-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z"/>
                    </svg>
                    <span class="sidebar-label font-bold">Kelola Konten Web</span>
                </a>
                @endif

                <!-- Bel Sekolah (Hanya untuk Staf yang berwenang, bukan siswa atau tamu umum) -->
                @if(Auth::check() && $canNav('school_bell'))
                <a href="{{ route('school_bell.index') }}" data-tooltip="Bel Sekolah" class="flex items-center justify-between px-3 py-2.5 rounded-xl text-[13.5px] font-semibold leading-snug transition {{ request()->routeIs('school_bell.*') ? 'bg-amber-600 text-white shadow-xs shadow-amber-600/30' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <svg class="w-4.5 h-4.5 shrink-0 text-amber-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                        </svg>
                        <span class="sidebar-label font-bold">Bel Sekolah</span>
                    </div>
                </a>
                @endif

                {{-- 8. Layanan Pengaduan & Aspirasi Publik (Khusus Kepsek & Wakasek) --}}
                @if($navUser?->hasAnyRole(['kepala_sekolah', 'wakasek_kurikulum', 'wakasek_kesiswaan', 'wakasek_humas', 'wakasek_sarpras', 'super_admin']) || in_array($navUser?->role, ['kepala_sekolah', 'super_admin']))
                @php
                    $pendingComplaintsCount = \App\Models\Complaint::countPendingSafe();
                    $complaintsAdminUrl = \Illuminate\Support\Facades\Route::has('complaints.admin.index') ? route('complaints.admin.index') : url('/admin/pengaduan');
                @endphp
                <a href="{{ $complaintsAdminUrl }}" data-tooltip="Kanal Pengaduan" class="flex items-center justify-between px-3 py-2.5 rounded-xl text-[13.5px] font-semibold leading-snug transition {{ (request()->routeIs('complaints.admin.*') || request()->is('admin/pengaduan*')) ? 'bg-rose-600 text-white shadow-xs shadow-rose-600/30' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <svg class="w-4.5 h-4.5 shrink-0 text-rose-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                        </svg>
                        <span class="sidebar-label font-bold">Kanal Pengaduan</span>
                    </div>
                    @if($pendingComplaintsCount > 0)
                        <span class="sidebar-label px-2 py-0.5 rounded-full text-[10px] font-black bg-rose-500 text-white animate-pulse">
                            {{ $pendingComplaintsCount }}
                        </span>
                    @endif
                </a>
                @endif

            @endif

                <!-- 7. Website Resmi Sekolah -->
                <a href="{{ route('website.home') }}" target="_blank" data-tooltip="Website Sekolah" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-[13.5px] font-semibold leading-snug transition text-amber-300 hover:bg-amber-500/10 hover:text-amber-200 border border-amber-500/20">
                    <svg class="w-4.5 h-4.5 shrink-0 text-amber-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"/>
                    </svg>
                    <span class="sidebar-label">Website Sekolah</span>
                </a>
            </nav>

            <!-- User Footer with Logout -->
            @auth
            <div class="p-3.5 border-t border-slate-800 flex items-center justify-between bg-slate-950/40">
                <a href="{{ route('profile') }}" data-tooltip="Profil Akun" class="flex items-center gap-3 truncate hover:opacity-85 transition">
                    <div class="w-9 h-9 rounded-xl bg-indigo-600 text-white flex items-center justify-center font-bold text-sm shrink-0 shadow-md">
                        {{ strtoupper(substr(Auth::user()->name ?? 'U', 0, 1)) }}
                    </div>
                    <div class="sidebar-label truncate">
                        <div class="text-xs font-semibold text-white truncate">{{ Auth::user()->name }}</div>
                        <div class="text-[11px] text-slate-400 truncate">{{ Auth::user()->email }}</div>
                    </div>
                </a>
                <form action="{{ route('logout') }}" method="POST" class="sidebar-label">
                    @csrf
                    <button type="submit" title="Keluar Akun" class="touch-target text-slate-400 hover:text-rose-400 hover:bg-slate-800 rounded-xl transition cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                        </svg>
                    </button>
                </form>
            </div>
            @else
            <div class="p-3.5 border-t border-slate-800 flex items-center justify-between bg-slate-950/40">
                <a href="{{ route('login') }}" class="w-full py-2 px-3 bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold rounded-xl flex items-center justify-center gap-2 transition shadow-sm">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"/></svg>
                    <span class="sidebar-label">Masuk Akun</span>
                </a>
            </div>
            @endauth
        </aside>

        <!-- Content Area (Refined, Smooth & Atmospheric) -->
        <div class="flex-1 flex flex-col min-w-0 max-w-full overflow-x-clip">
            <!-- Topbar (Sleek Glassmorphism & Modern Dashboard Header) -->
            <header class="app-header min-h-14 sm:min-h-16 w-full max-w-full bg-white/80 dark:bg-slate-900/80 backdrop-blur-xl border-b border-slate-200/80 dark:border-slate-800/80 flex flex-wrap items-center justify-between gap-x-2 gap-y-1.5 px-2.5 xs:px-3.5 sm:px-5 py-1.5 shrink-0 shadow-xs z-30 transition-colors">
                <!-- Left: Mobile Trigger, Brand Logo, Sidebar Toggle & Breadcrumbs -->
                <div class="app-header-left flex items-center gap-2 sm:gap-2.5 shrink-0 2xl:shrink 2xl:min-w-0 2xl:flex-1 overflow-hidden">
                    <!-- Hamburger button for mobile/tablet -->
                    <button id="mobile-drawer-trigger" aria-controls="mobile-drawer" aria-expanded="false" onclick="toggleMobileDrawer(true)" aria-label="Buka Menu Navigasi" class="lg:!hidden inline-flex items-center justify-center w-9 h-9 shrink-0 text-slate-600 dark:text-slate-300 hover:text-indigo-600 dark:hover:text-indigo-400 hover:bg-slate-100 dark:hover:bg-slate-800 rounded-xl cursor-pointer active:scale-95 transition">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                        </svg>
                    </button>

                    <!-- Desktop Sidebar Toggle Icon Button -->
                    <button onclick="toggleDesktopSidebar()" type="button" aria-label="Toggle Sidebar" title="Ciutkan / Buka Menu (Ctrl+B)" class="hidden lg:flex shrink-0 items-center justify-center w-8.5 h-8.5 text-slate-500 dark:text-slate-400 hover:text-indigo-600 dark:hover:text-indigo-400 hover:bg-slate-100 dark:hover:bg-slate-800 rounded-xl transition cursor-pointer active:scale-95">
                        <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h7"/>
                        </svg>
                    </button>

                    <!-- Mobile Brand Logo -->
                    <div class="flex items-center gap-2 lg:hidden min-w-0 shrink-0">
                        <div class="w-8 h-8 rounded-xl bg-gradient-to-tr from-indigo-600 to-emerald-400 p-0.5 flex items-center justify-center shrink-0 shadow-xs">
                            <div class="w-full h-full bg-slate-900 rounded-[10px] flex items-center justify-center font-extrabold text-white text-[11px] overflow-hidden">
                                @if(!empty($appLogoUrl))
                                    <img src="{{ $appLogoUrl }}" alt="Logo" class="w-full h-full object-contain p-0.5">
                                @else
                                    1LE
                                @endif
                            </div>
                        </div>
                        <span class="font-extrabold text-slate-900 dark:text-white tracking-tight text-xs xs:text-sm whitespace-nowrap">
                            {{ $appName }}
                        </span>
                    </div>

                    <!-- Desktop Breadcrumb & Realtime Indicator -->
                    <nav aria-label="Breadcrumb" class="app-header-breadcrumb hidden 2xl:flex items-center gap-2 text-xs min-w-0 flex-1 overflow-hidden">
                        <span class="font-bold text-slate-400 dark:text-slate-500 hidden 4xl:flex items-center gap-1.5 hover:text-indigo-600 dark:hover:text-indigo-400 transition-colors min-w-0 overflow-hidden">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                            <span class="truncate max-w-[130px]">{{ $schoolName }}</span>
                        </span>
                        <svg class="w-3 h-3 text-slate-300 dark:text-slate-600 hidden 4xl:block shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full font-extrabold text-slate-800 dark:text-slate-100 bg-slate-100/90 dark:bg-slate-800/90 border border-slate-200/80 dark:border-slate-700/80 shadow-2xs whitespace-nowrap min-w-0 max-w-full 3xl:max-w-xs 4xl:max-w-md overflow-hidden">
                            <span class="w-1.5 h-1.5 rounded-full bg-indigo-500 shrink-0"></span>
                            <span class="truncate">@yield('title', 'Sistem Informasi Siswa')</span>
                        </span>
                    </nav>

                    <!-- Realtime Live Clock & Date Widget (Widescreen 3XL+, date on 4XL+) -->
                    <div class="app-header-clock hidden 3xl:flex items-center gap-2 px-3 py-1 bg-slate-100/80 dark:bg-slate-800/80 rounded-full border border-slate-200/80 dark:border-slate-700/80 text-[11px] font-mono text-slate-600 dark:text-slate-300 shadow-2xs tabular-num whitespace-nowrap shrink-0">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse shrink-0"></span>
                        <span id="live-header-clock" class="font-bold text-slate-800 dark:text-slate-100 whitespace-nowrap">--:--:-- WIB</span>
                        <span class="hidden 4xl:inline text-slate-300 dark:text-slate-600 shrink-0">•</span>
                        <span id="live-header-date" class="hidden 4xl:inline text-slate-500 dark:text-slate-400 font-sans font-medium whitespace-nowrap">--</span>
                    </div>
                </div>

                <!-- Right Actions: System Status, Auto Scale, Theme Toggle, Quick Role, Notifications, Profile -->
                <div class="app-header-actions flex flex-wrap items-center justify-end gap-1 sm:gap-1.5 min-w-0 max-w-full flex-1 2xl:flex-initial">
                    <!-- Live Online Status Pill -->
                    <div class="hidden 3xl:inline-flex items-center gap-1.5 px-2.5 py-1 bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 rounded-full text-[11px] font-bold text-emerald-700 dark:text-emerald-300 whitespace-nowrap shrink-0">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 pulse-emerald shrink-0"></span>
                        <span>Online</span>
                    </div>

                    {{-- Website Resmi Sekolah Link --}}
                    <a href="{{ route('website.home') }}" target="_blank" aria-label="Buka Website Resmi Sekolah" title="Buka Website Resmi SMAN 1 Lengkong"
                        class="inline-flex items-center gap-1 sm:gap-1.5 px-1.5 sm:px-2 2xl:px-2.5 py-1 text-slate-600 dark:text-slate-300 hover:text-indigo-600 dark:hover:text-indigo-400 hover:bg-slate-100 dark:hover:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700/80 transition text-[11px] 2xl:text-xs font-bold active:scale-95 shrink-0">
                        <span class="text-sm shrink-0">🌐</span>
                        <span class="app-header-link-label hidden md:inline 2xl:hidden">Website</span>
                        <span class="app-header-link-label hidden 2xl:inline">Website Sekolah</span>
                    </a>

                    {{-- Al-Qur'an Digital Link (Mushaf 30 Juz & Terjemahan) --}}
                    <a href="{{ route('quran.index') }}" aria-label="Al-Qur'an Digital 30 Juz" title="Mushaf Al-Qur'an Digital 30 Juz & Terjemahan"
                        class="inline-flex items-center gap-1 sm:gap-1.5 px-1.5 sm:px-2 2xl:px-2.5 py-1 text-emerald-700 dark:text-emerald-300 hover:text-emerald-600 dark:hover:text-emerald-400 bg-emerald-50/70 dark:bg-emerald-950/40 hover:bg-emerald-100 dark:hover:bg-emerald-900/60 rounded-xl border border-emerald-300/80 dark:border-emerald-800 transition text-[11px] 2xl:text-xs font-bold active:scale-95 shrink-0">
                        <span class="text-sm shrink-0">📖</span>
                        <span class="app-header-link-label hidden md:inline 2xl:hidden">Al-Qur'an</span>
                        <span class="app-header-link-label hidden 2xl:inline">Al-Qur'an Digital</span>
                    </a>

                    {{-- Menu Khusus Tadarus Terverifikasi & Ranking (Siswa, Guru, Kepsek & TU) --}}
                    <a href="{{ route('quran.tadarus.index') }}" aria-label="Tadarus Al-Qur'an Terverifikasi" title="Menu Khusus Tadarus Al-Qur'an"
                        class="inline-flex items-center gap-1 sm:gap-1.5 px-1.5 sm:px-2 2xl:px-2.5 py-1 {{ request()->routeIs('quran.tadarus.index') ? 'bg-teal-600 text-white border-teal-500 shadow-xs' : 'text-teal-700 dark:text-teal-300 bg-teal-50/70 dark:bg-teal-950/40 hover:bg-teal-100 dark:hover:bg-teal-900/60 border-teal-300/80 dark:border-teal-800' }} rounded-xl border transition text-[11px] 2xl:text-xs font-bold active:scale-95 shrink-0">
                        <span class="text-sm shrink-0">🕌</span>
                        <span class="app-header-link-label hidden sm:inline">Tadarus</span>
                    </a>

                    <a href="{{ route('quran.tadarus.ranking') }}" aria-label="Ranking & Piagam Tadarus" title="Ranking Mingguan & Bulanan Ayat Terbanyak"
                        class="hidden xl:inline-flex items-center gap-1 px-2 2xl:px-2.5 py-1 {{ request()->routeIs('quran.tadarus.ranking*') ? 'bg-amber-500 text-slate-950 border-amber-400 shadow-xs' : 'text-amber-700 dark:text-amber-300 bg-amber-50/70 dark:bg-amber-950/40 hover:bg-amber-100 dark:hover:bg-amber-900/60 border-amber-300/80 dark:border-amber-800' }} rounded-xl border transition text-[11px] 2xl:text-xs font-bold active:scale-95 shrink-0">
                        <span class="text-sm shrink-0">🏆</span>
                        <span class="app-header-link-label">Ranking</span>
                    </a>

                    @if(Auth::user()?->canViewTadarusLeadershipReport())
                    <a href="{{ route('quran.tadarus.report') }}" aria-label="Laporan Tadarus Pimpinan" title="Laporan Monitoring & Audit Tadarus Pimpinan"
                        class="hidden xl:inline-flex items-center gap-1 px-2 2xl:px-2.5 py-1 {{ request()->routeIs('quran.tadarus.report*') ? 'bg-indigo-600 text-white border-indigo-500 shadow-xs' : 'text-amber-800 dark:text-amber-300 bg-amber-50/80 dark:bg-amber-950/40 hover:bg-amber-100 dark:hover:bg-amber-900/60 border-amber-300/80 dark:border-amber-800' }} rounded-xl border transition text-[11px] 2xl:text-xs font-bold active:scale-95 shrink-0">
                        <span class="text-sm shrink-0">📋</span>
                        <span class="app-header-link-label xl:inline 2xl:hidden">Laporan</span>
                        <span class="app-header-link-label hidden 2xl:inline">Lap. Tadarus</span>
                    </a>
                    @endif

                    <!-- Auto Device Display Scaler Button (Adopt Kios TV Auto Mode) -->
                    <button onclick="cycleAppDisplayZoom()" type="button" id="btnAppDisplayZoom"
                        aria-label="Skala Tampilan Otomatis"
                        title="Skala Tampilan Otomatis Menyesuaikan Perangkat (Klik: Auto / 85% / 95% / 100% / 110% / 125%)"
                        class="inline-flex items-center gap-1 px-1.5 sm:px-2 py-1 rounded-xl border border-slate-200 dark:border-slate-700/80 bg-slate-50 dark:bg-slate-800/80 hover:border-indigo-400 text-slate-700 dark:text-slate-200 transition text-[11px] font-bold cursor-pointer active:scale-95 shrink-0">
                        <span class="text-xs leading-none">📐</span>
                        <span id="appZoomLabel" class="font-mono text-[10.5px] font-extrabold text-indigo-600 dark:text-indigo-400 whitespace-nowrap">Auto</span>
                    </button>

                    <!-- Fullscreen Toggle Button for Classroom/Kiosk/Laptop Displays -->
                    <button onclick="toggleAppFullscreen()" type="button" aria-label="Layar Penuh" title="Layar Penuh / Maksimalkan Luas Tampilan"
                        class="hidden md:inline-flex text-slate-500 dark:text-slate-400 hover:text-indigo-600 dark:hover:text-indigo-400 hover:bg-slate-100 dark:hover:bg-slate-800 rounded-xl transition cursor-pointer active:scale-95 shrink-0 w-8 h-8 items-center justify-center">
                        <svg id="fullscreen-icon-expand" class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8V4m0 0h4M4 4l5 5m11-5h-4m4 0v4m0-4l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4"/>
                        </svg>
                        <svg id="fullscreen-icon-compress" class="w-4.5 h-4.5 hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 14h6m0 0v6m0-6l-7 7m17-7h-6m0 0v6m0-6l7 7M10 4v6m0 0H4m6 0L3 3m14 7h6m-6 0V4m0 6l7-7"/>
                        </svg>
                    </button>

                    <!-- Dark Mode Toggle Button -->
                    <button onclick="toggleTheme()" type="button" aria-label="Ganti Tema Gelap / Terang" title="Ganti Tema (Dark / Light)"
                        class="touch-target w-8 h-8 flex items-center justify-center text-slate-500 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 rounded-xl transition cursor-pointer active:scale-95 shrink-0">
                        <!-- Sun Icon (shown in dark mode) -->
                        <svg id="theme-icon-sun" class="w-4.5 h-4.5 hidden text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/>
                        </svg>
                        <!-- Moon Icon (shown in light mode) -->
                        <svg id="theme-icon-moon" class="w-4.5 h-4.5 text-slate-600 dark:text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/>
                        </svg>
                    </button>

                    <!-- Quick Switcher Compact (Khusus Super Admin & Multi Role) -->
                    @php
                        $topUser = Auth::user();
                        $topRoles = $topUser ? $topUser->all_roles : [];
                        $activeRoleCurrent = $topUser ? ($topUser->active_role) : null;
                    @endphp
                    @if($topUser && ($topUser->role === 'super_admin' || session('switched_from_super_admin')))
                        @php $topQuickCurrent = session('active_role') ?: ($topUser->role ?? ''); @endphp
                        <div class="app-header-role-picker hidden sm:flex items-center gap-1 bg-slate-100 dark:bg-slate-800 px-2 py-1 rounded-lg border border-slate-200 dark:border-slate-700 text-xs min-w-0 max-w-[11rem] lg:max-w-[13rem] 2xl:max-w-[16rem] shrink">
                            <span class="text-slate-500 dark:text-slate-400 font-medium text-[10px] shrink-0 hidden 2xl:inline">Super:</span>
                            <form action="{{ route('quick.switch') }}" method="POST" class="inline-flex min-w-0 flex-1">
                                @csrf
                                <select name="role" onchange="this.form.submit()" title="Ganti Role (Khusus Super Admin)" class="bg-transparent font-bold text-indigo-600 dark:text-indigo-400 outline-none cursor-pointer text-xs w-full min-w-0">
                                    <option value="super_admin" {{ $topQuickCurrent === 'super_admin' ? 'selected' : '' }}>Super Admin</option>
                                    <option value="admin" {{ $topQuickCurrent === 'admin' ? 'selected' : '' }}>Admin</option>
                                    <option value="kepala_sekolah" {{ $topQuickCurrent === 'kepala_sekolah' ? 'selected' : '' }}>Kepala Sekolah</option>
                                    <option value="pengawas_pembina" {{ $topQuickCurrent === 'pengawas_pembina' ? 'selected' : '' }}>Pengawas Pembina</option>
                                    <option value="wakasek_kurikulum" {{ $topQuickCurrent === 'wakasek_kurikulum' ? 'selected' : '' }}>Wakasek Kurikulum</option>
                                    <option value="wakasek_kesiswaan" {{ $topQuickCurrent === 'wakasek_kesiswaan' ? 'selected' : '' }}>Wakasek Kesiswaan</option>
                                    <option value="wakasek_humas" {{ $topQuickCurrent === 'wakasek_humas' ? 'selected' : '' }}>Wakasek Humas</option>
                                    <option value="wakasek_sarpras" {{ $topQuickCurrent === 'wakasek_sarpras' ? 'selected' : '' }}>Wakasek Sarpras</option>
                                    <option value="kepala_laboratorium" {{ $topQuickCurrent === 'kepala_laboratorium' ? 'selected' : '' }}>Kepala Laboratorium</option>
                                    <option value="kepala_perpustakaan" {{ $topQuickCurrent === 'kepala_perpustakaan' ? 'selected' : '' }}>Kepala Perpustakaan</option>
                                    <option value="pengelola_perpustakaan" {{ $topQuickCurrent === 'pengelola_perpustakaan' ? 'selected' : '' }}>Pengelola Perpustakaan</option>
                                    <option value="koordinator_bk" {{ $topQuickCurrent === 'koordinator_bk' ? 'selected' : '' }}>Koordinator BP/BK</option>
                                    <option value="koordinator_keagamaan" {{ $topQuickCurrent === 'koordinator_keagamaan' ? 'selected' : '' }}>Koord. Keagamaan</option>
                                    <option value="wali_kelas" {{ $topQuickCurrent === 'wali_kelas' ? 'selected' : '' }}>Wali Kelas</option>
                                    <option value="bk" {{ $topQuickCurrent === 'bk' ? 'selected' : '' }}>Guru BK</option>
                                    <option value="guru_piket" {{ $topQuickCurrent === 'guru_piket' ? 'selected' : '' }}>Guru Piket</option>
                                    <option value="pembina_ekstra" {{ $topQuickCurrent === 'pembina_ekstra' ? 'selected' : '' }}>Pembina Ekstra</option>
                                    <option value="kepala_administrasi" {{ $topQuickCurrent === 'kepala_administrasi' ? 'selected' : '' }}>Kepala TU</option>
                                    <option value="bendahara_bosp" {{ $topQuickCurrent === 'bendahara_bosp' ? 'selected' : '' }}>Bendahara BOSP</option>
                                    <option value="bendahara_bopd" {{ $topQuickCurrent === 'bendahara_bopd' ? 'selected' : '' }}>Bendahara BOPD</option>
                                    <option value="bendahara_gaji" {{ $topQuickCurrent === 'bendahara_gaji' ? 'selected' : '' }}>Bendahara Gaji</option>
                                    <option value="operator_dapodik" {{ $topQuickCurrent === 'operator_dapodik' ? 'selected' : '' }}>Operator Dapodik</option>
                                    <option value="ta_kesiswaan" {{ $topQuickCurrent === 'ta_kesiswaan' ? 'selected' : '' }}>Adm. Kesiswaan</option>
                                    <option value="ta_kepegawaian" {{ $topQuickCurrent === 'ta_kepegawaian' ? 'selected' : '' }}>Adm. Kepegawaian</option>
                                    <option value="ta_sarpras" {{ $topQuickCurrent === 'ta_sarpras' ? 'selected' : '' }}>Adm. Sarpras</option>
                                    <option value="ta_persuratan" {{ $topQuickCurrent === 'ta_persuratan' ? 'selected' : '' }}>Adm. Persuratan</option>
                                    <option value="tu_piket" {{ $topQuickCurrent === 'tu_piket' ? 'selected' : '' }}>TU Piket</option>
                                    <option value="guru" {{ $topQuickCurrent === 'guru' ? 'selected' : '' }}>Guru Mapel</option>
                                    <option value="staff" {{ $topQuickCurrent === 'staff' ? 'selected' : '' }}>Staf TU</option>
                                    <option value="siswa" {{ $topQuickCurrent === 'siswa' ? 'selected' : '' }}>Siswa</option>
                                    <option value="orang_tua" {{ $topQuickCurrent === 'orang_tua' ? 'selected' : '' }}>Orang Tua</option>
                                </select>
                            </form>
                        </div>
                    @elseif($topUser && count($topRoles) > 1)
                        <div class="app-header-role-picker hidden sm:flex items-center gap-1 bg-indigo-50/90 dark:bg-indigo-950/60 px-2 py-1 rounded-xl border border-indigo-200 dark:border-indigo-800/80 text-xs min-w-0 max-w-[10.5rem] lg:max-w-[12.5rem] 2xl:max-w-[15.5rem] shrink shadow-2xs">
                            <span class="inline-flex items-center gap-1 text-[11px] font-bold text-indigo-700 dark:text-indigo-300 shrink-0">
                                <svg class="w-3.5 h-3.5 text-indigo-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                                <span class="hidden 2xl:inline">Mode:</span>
                            </span>
                            <form action="{{ route('user.switch_active_role') }}" method="POST" class="inline-flex min-w-0 flex-1">
                                @csrf
                                <select name="role" onchange="this.form.submit()" title="Beralih Mode Peran Tambahan" class="bg-transparent font-extrabold text-indigo-700 dark:text-indigo-300 outline-none cursor-pointer text-xs w-full min-w-0 truncate pr-1">
                                    <option value="all_roles" {{ ($activeRoleCurrent === 'all_roles') ? 'selected' : '' }} class="text-indigo-700 dark:text-indigo-300 dark:bg-slate-900 font-extrabold">
                                        ⚡ Semua Peran (Akses Lengkap)
                                    </option>
                                    @foreach($topRoles as $r)
                                        <option value="{{ $r }}" {{ ($activeRoleCurrent === $r) ? 'selected' : '' }} class="text-slate-800 dark:text-slate-100 dark:bg-slate-900 font-semibold">
                                            {{ $topUser->getRoleTitleFor($r) }}
                                        </option>
                                    @endforeach
                                </select>
                            </form>
                        </div>
                    @endif

                    <!-- Notification Bell & Profile Cluster (Never Detached or Clipped) -->
                    <div class="app-header-end-cluster flex items-center gap-1 sm:gap-1.5 shrink-0">
                        <!-- Notification Bell with Interactive Dropdown -->
                        @auth
                        <div class="relative shrink-0" id="notification-bell-container">
                            <button type="button" onclick="toggleNotificationDropdown(event)" aria-label="Notifikasi" class="touch-target relative text-slate-500 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 rounded-xl transition cursor-pointer p-1.5 sm:p-2 flex items-center justify-center active:scale-95">
                                <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                                </svg>
                                @php $unreadCount = Auth::user()->unreadNotificationsCount(); @endphp
                                @if($unreadCount > 0)
                                    <span class="absolute top-1 right-1 w-3.5 h-3.5 bg-rose-500 text-white rounded-full text-[9px] font-extrabold flex items-center justify-center shadow-xs">
                                        {{ $unreadCount > 9 ? '9+' : $unreadCount }}
                                    </span>
                                @endif
                            </button>

                            <!-- Notification Dropdown Popover -->
                            <div id="notification-dropdown" data-responsive-popover class="hidden absolute right-0 mt-2 w-[min(22rem,calc(100vw-1rem))] sm:w-96 max-h-[min(78dvh,32rem)] flex flex-col overflow-hidden bg-white dark:bg-slate-900 rounded-2xl shadow-2xl border border-slate-200 dark:border-slate-800 py-3 z-50 text-left">
                                <div class="px-4 pb-2 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
                                    <div class="font-bold text-xs text-slate-900 dark:text-white flex items-center gap-1.5">
                                        <span>Notifikasi Sistem</span>
                                        @if($unreadCount > 0)
                                            <span class="px-1.5 py-0.5 rounded-full bg-rose-500/10 text-rose-500 text-[10px] font-extrabold">{{ $unreadCount }} Baru</span>
                                        @endif
                                    </div>
                                    @if($unreadCount > 0)
                                        <form action="{{ route('notifications.read_all') }}" method="POST">
                                            @csrf
                                            <button type="submit" class="text-[11px] text-indigo-600 dark:text-indigo-400 hover:underline font-semibold cursor-pointer">Tandai Semua Dibaca</button>
                                        </form>
                                    @endif
                                </div>
                                <div class="max-h-72 overflow-y-auto divide-y divide-slate-100 dark:divide-slate-800/60">
                                    @php
                                        $recentNotifs = Auth::user()->systemNotifications()->orderByDesc('created_at')->limit(5)->get();
                                    @endphp
                                    @forelse($recentNotifs as $rn)
                                        <a href="{{ $rn->link_url ?: route('notifications.index') }}" class="block px-4 py-3 hover:bg-slate-50 dark:hover:bg-slate-800/50 transition {{ !$rn->is_read ? 'bg-indigo-50/40 dark:bg-indigo-950/20' : '' }}">
                                            <div class="flex items-start gap-2.5">
                                                <span class="w-2 h-2 rounded-full mt-1.5 shrink-0 {{ !$rn->is_read ? 'bg-indigo-600 animate-pulse' : 'bg-slate-300 dark:bg-slate-700' }}"></span>
                                                <div class="min-w-0 flex-1">
                                                    <div class="text-xs font-bold text-slate-800 dark:text-slate-100 truncate">{{ $rn->title }}</div>
                                                    <div class="text-[11px] text-slate-500 dark:text-slate-400 line-clamp-2 mt-0.5 leading-snug">{{ $rn->message }}</div>
                                                    <div class="text-[9.5px] text-slate-400 mt-1">{{ $rn->created_at->diffForHumans() }}</div>
                                                </div>
                                            </div>
                                        </a>
                                    @empty
                                        <div class="py-8 text-center text-xs text-slate-400">
                                            <svg class="w-8 h-8 mx-auto mb-2 text-slate-300 dark:text-slate-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                                            Tidak ada notifikasi saat ini
                                        </div>
                                    @endforelse
                                </div>
                                <div class="pt-2 px-4 border-t border-slate-100 dark:border-slate-800 text-center">
                                    <a href="{{ route('notifications.index') }}" class="text-xs font-bold text-indigo-600 dark:text-indigo-400 hover:text-indigo-700 block py-1">
                                        Buka Halaman Notifikasi Lengkap &rarr;
                                    </a>
                                </div>
                            </div>
                        </div>

                        <!-- Profile Pill & Role Badge -->
                        <a href="{{ route('profile') }}" class="app-header-profile flex items-center gap-1.5 sm:gap-2 pl-1.5 sm:pl-2 border-l border-slate-200/80 dark:border-slate-800/80 group shrink-0">
                            <div class="w-8 h-8 rounded-xl bg-gradient-to-tr from-indigo-600 to-indigo-800 text-white font-extrabold text-xs flex items-center justify-center shadow-xs group-hover:scale-105 transition-transform shrink-0">
                                {{ strtoupper(substr(Auth::user()->name ?? 'U', 0, 1)) }}
                            </div>
                            <div class="hidden md:flex flex-col text-left min-w-0">
                                <span class="app-header-profile-name text-xs font-bold text-slate-800 dark:text-slate-100 truncate max-w-[130px] xl:max-w-[160px] 2xl:max-w-[190px] group-hover:text-indigo-600 dark:group-hover:text-indigo-400 transition-colors leading-tight">{{ Auth::user()->name }}</span>
                                <span class="app-header-profile-role text-[10px] font-bold text-indigo-600 dark:text-indigo-400 uppercase tracking-wider leading-tight truncate max-w-[135px] xl:max-w-[165px] 2xl:max-w-[200px]" title="{{ Auth::user()->getRoleTitleFor(Auth::user()->active_role) }}">{{ Auth::user()->getRoleTitleFor(Auth::user()->active_role) }}</span>
                            </div>
                        </a>
                        @else
                        <a href="{{ route('login') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white font-bold text-xs shadow-xs transition active:scale-95 shrink-0">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"/></svg>
                            <span>Masuk</span>
                        </a>
                        @endauth
                    </div>
                </div>
            </header>

            <!-- Sleek Top Micro Progress Bar for Page Transitions -->
            <div id="page-progress-bar" class="h-0.5 bg-gradient-to-r from-indigo-500 via-teal-400 to-emerald-500 w-0 opacity-0 transition-all duration-300 pointer-events-none z-40"></div>

            <!-- Main Page Scrollable Content (Responsive padding & safe margin) -->
            <main id="main-scroll-area" tabindex="-1" class="flex-1 min-w-0 w-full overflow-y-auto overflow-x-hidden safe-pb-nav pb-32 xs:pb-36 sm:pb-36 lg:pb-12 p-2 sm:p-3 md:p-3.5 lg:p-4 xl:p-5 2xl:p-6 transition-colors relative focus:outline-hidden">
                <div class="w-full max-w-full min-w-0 mx-auto content-area min-h-[calc(100vh-140px)] flex flex-col overflow-x-clip">
                    @if(session('switched_from_super_admin'))
                        <div class="mb-4 p-3 rounded-xl bg-amber-500/15 border border-amber-500/40 text-amber-900 dark:text-amber-200 text-xs flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 shadow-sm">
                            <div class="flex items-center gap-2.5">
                                <span class="w-2 h-2 rounded-full bg-amber-500 animate-ping shrink-0"></span>
                                <div>
                                    <span class="font-extrabold uppercase tracking-wide">Mode Simulasi Peran (Super Admin):</span>
                                    <span> Saat ini Anda sedang meninjau sistem sebagai <strong>{{ Auth::user()->name }}</strong> (Role: <span class="uppercase font-bold text-amber-600 dark:text-amber-300">{{ str_replace('_', ' ', Auth::user()->role) }}</span>).</span>
                                </div>
                            </div>
                            <form action="{{ route('quick.switch') }}" method="POST" class="shrink-0">
                                @csrf
                                <input type="hidden" name="role" value="super_admin">
                                <button type="submit" class="w-full sm:w-auto px-3 py-1.5 bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold rounded-lg text-xs transition flex items-center justify-center gap-1.5 shadow-xs cursor-pointer">
                                    <svg class="w-3.5 h-3.5 text-slate-950" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M11 17l-5-5m0 0l5-5m-5 5h12"/></svg>
                                    Kembali ke Super Admin
                                </button>
                            </form>
                        </div>
                    @endif

                    @if(config('auth.two_factor_enabled', true) && Auth::check() && Auth::user()->role === 'super_admin' && ! Auth::user()->hasTwoFactorEnabled() && ! request()->routeIs('profile*'))
                        <div class="mb-4 p-3.5 rounded-2xl bg-gradient-to-r from-amber-500/15 via-rose-500/10 to-indigo-500/15 border border-amber-500/30 text-amber-900 dark:text-amber-200 text-xs flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-xs">
                            <div class="flex items-center gap-2.5">
                                <span class="text-xl shrink-0">🛡️</span>
                                <div>
                                    <strong class="font-extrabold text-amber-800 dark:text-amber-300">Peringatan Keamanan Super Admin:</strong>
                                    <span>Akun Anda belum mengaktifkan Otentikasi 2 Langkah (Google Authenticator). Amankan akses super admin dari kebocoran kata sandi sekarang.</span>
                                </div>
                            </div>
                            <a href="{{ route('profile') }}#two-factor-section" class="shrink-0 px-3.5 py-1.5 rounded-xl bg-gradient-to-r from-amber-500 to-indigo-600 hover:from-amber-400 hover:to-indigo-500 text-white font-bold text-xs shadow-xs transition flex items-center justify-center gap-1.5">
                                <span>Aktifkan 2FA Sekarang</span>
                                <span>&rarr;</span>
                            </a>
                        </div>
                    @endif

                    @if(Auth::check() && count(Auth::user()->getActiveRoleOptions()) > 1)
                        @php
                            $userActiveRole = Auth::user()->active_role;
                            $userAllRoles = Auth::user()->getActiveRoleOptions();
                        @endphp
                        <div class="mb-3 sm:mb-5 p-3 sm:p-4 rounded-2xl bg-gradient-to-r from-indigo-50/90 via-purple-50/60 to-emerald-50/70 dark:from-slate-800/90 dark:via-indigo-950/40 dark:to-emerald-950/30 border border-indigo-200/70 dark:border-indigo-800/60 shadow-xs flex flex-col xl:flex-row xl:items-center justify-between gap-3">
                            <!-- Informasi Peran Aktif -->
                            <div class="flex items-center gap-3 shrink-0">
                                <div class="w-9 h-9 rounded-xl bg-indigo-600 text-white flex items-center justify-center shrink-0 shadow-sm shadow-indigo-600/30">
                                    <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/>
                                    </svg>
                                </div>
                                <div class="leading-tight">
                                    <div class="text-[10.5px] uppercase tracking-wider font-extrabold text-indigo-700 dark:text-indigo-400">Mode Peran Aktif:</div>
                                    <div class="flex items-center gap-1.5 mt-0.5">
                                        <span class="font-black text-slate-900 dark:text-white text-sm">
                                            {{ Auth::user()->getRoleTitleFor($userActiveRole) }}
                                        </span>
                                        @if($userActiveRole === 'all_roles')
                                            <span class="px-1.5 py-0.5 rounded-md bg-amber-500/20 text-amber-700 dark:text-amber-300 font-extrabold text-[10px] border border-amber-500/30">
                                                Semua Aplikasi
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <!-- Pilihan Tombol Beralih Role -->
                            <div class="flex items-center gap-2 flex-wrap min-w-0">
                                <span class="text-[11px] font-bold text-slate-500 dark:text-slate-400 shrink-0">Pindah Role:</span>
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <a href="{{ route('user.switch_role_get', 'all_roles') }}"
                                       class="px-3 py-1.5 rounded-xl text-xs font-bold transition flex items-center gap-1.5 shrink-0 {{ $userActiveRole === 'all_roles' ? 'bg-indigo-600 text-white shadow-xs shadow-indigo-600/30' : 'bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-300 hover:bg-indigo-50 dark:hover:bg-slate-700 border border-slate-200 dark:border-slate-700' }}">
                                        <span>⚡ Semua Akses</span>
                                    </a>
                                    @foreach($userAllRoles as $rSlug)
                                        <a href="{{ route('user.switch_role_get', $rSlug) }}"
                                           class="px-3 py-1.5 rounded-xl text-xs font-semibold transition flex items-center gap-1.5 max-w-full min-w-0 {{ $userActiveRole === $rSlug ? 'bg-indigo-600 text-white font-bold shadow-xs shadow-indigo-600/30' : 'bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-300 hover:bg-indigo-50 dark:hover:bg-slate-700 border border-slate-200 dark:border-slate-700' }}"
                                           title="Beralih ke {{ Auth::user()->getRoleTitleFor($rSlug) }}">
                                            @if($userActiveRole === $rSlug)
                                                <span class="w-2 h-2 rounded-full bg-emerald-400 ring-2 ring-indigo-400 shrink-0"></span>
                                            @endif
                                            <span class="truncate">{{ Auth::user()->getRoleTitleFor($rSlug) }}</span>
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endif

                    @yield('content')
                </div>
            </main>

            <!-- Floating Back to Top Button (Positioned safely above bottom nav) -->
            <button id="back-to-top" onclick="scrollToTop()" aria-label="Kembali ke atas" title="Kembali ke atas" class="fixed bottom-20 right-3 sm:bottom-24 sm:right-4 z-30 w-8 h-8 sm:w-9 sm:h-9 bg-indigo-600/90 hover:bg-indigo-600 text-white rounded-xl shadow-lg hover:shadow-indigo-500/25 transition-all duration-300 opacity-0 pointer-events-none translate-y-3 flex items-center justify-center cursor-pointer">
                <svg class="w-4 h-4 sm:w-4.5 sm:h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 10l7-7m0 0l7 7m-7-7v18"/>
                </svg>
            </button>
        </div>
    </div>

    <!-- Mobile Drawer Backdrop Overlay -->
    <div id="mobile-drawer-backdrop" onclick="toggleMobileDrawer(false)" class="fixed inset-0 bg-slate-950/60 backdrop-blur-xs z-40 hidden transition-opacity duration-300 ease-in-out lg:hidden"></div>

    <!-- Mobile Navigation Drawer -->
    <aside id="mobile-drawer" class="fixed inset-y-0 left-0 z-50 w-[min(19rem,88vw)] sm:w-80 bg-slate-900 dark:bg-slate-950 text-slate-200 flex flex-col h-full shadow-2xl -translate-x-full transition-transform duration-300 ease-in-out lg:hidden">
        <!-- Header -->
        <div class="p-4 sm:p-5 flex items-center justify-between border-b border-slate-800 bg-slate-950/40">
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="w-9 h-9 rounded-xl bg-indigo-600 flex items-center justify-center font-bold text-white text-sm shrink-0 overflow-hidden">
                    @if(!empty($appLogoUrl))
                        <img src="{{ $appLogoUrl }}" alt="Logo" class="w-full h-full object-contain p-1">
                    @else
                        1LE
                    @endif
                </div>
                <div class="truncate">
                    <h2 class="font-extrabold text-white text-sm tracking-tight truncate">{{ $appName }}</h2>
                    <p class="text-[11px] text-slate-400 truncate">{{ $schoolName }}</p>
                </div>
            </div>
            <button onclick="toggleMobileDrawer(false)" aria-label="Tutup Menu" class="touch-target text-slate-400 hover:text-white p-1 rounded-lg">
                ✕
            </button>
        </div>

        <!-- Role Badge for Mobile -->
        <div class="px-4 py-3 border-b border-slate-800/80 bg-slate-950/30">
            <div class="text-[10px] font-semibold text-slate-400 uppercase tracking-wider mb-1.5 flex items-center justify-between">
                <span>Peran Aktif</span>
                <span class="flex items-center gap-1 text-emerald-400 text-[10px] font-medium">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                    Online
                </span>
            </div>
            <div class="mb-2">
                <div class="flex items-center gap-1.5 px-2.5 py-1.5 rounded-xl bg-gradient-to-r from-indigo-500/20 to-emerald-500/15 border border-indigo-500/40 text-indigo-200">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 shrink-0"></span>
                    <div class="text-xs font-extrabold tracking-wide text-white leading-snug break-words">
                        {{ $currentActiveTitle }}
                    </div>
                </div>
                @if($currUser && count($activeRoles) > 1)
                    <div class="flex flex-wrap gap-1 mt-1.5">
                        <a href="{{ route('user.switch_role_get', 'all_roles') }}" class="px-2 py-0.5 text-[9.5px] font-bold rounded-md {{ $currentActiveSlug === 'all_roles' ? 'bg-amber-500 text-slate-950 font-black' : 'bg-slate-800 text-amber-300 hover:bg-slate-700' }} border border-amber-500/40">
                            ⚡ Semua Akses
                        </a>
                        @foreach($activeRoles as $actRole)
                            @if($actRole !== $currentActiveSlug)
                                <a href="{{ route('user.switch_role_get', $actRole) }}" class="px-1.5 py-0.5 text-[9.5px] font-semibold rounded-md bg-slate-800 hover:bg-indigo-600 text-slate-300 hover:text-white border border-slate-700/80 transition max-w-full leading-snug" title="{{ $currUser->getRoleTitleFor($actRole) }}">
                                    + {{ $currUser->getRoleTitleFor($actRole) }}
                                </a>
                            @endif
                        @endforeach
                    </div>
                @endif
            </div>

            @if(Auth::check() && (Auth::user()->role === 'super_admin' || session('switched_from_super_admin')))
                @php $mobileQuickCurrent = session('active_role') ?: (Auth::user()->role ?? ''); @endphp
                <form action="{{ route('quick.switch') }}" method="POST" class="mt-2">
                    @csrf
                    <select name="role" onchange="this.form.submit()" class="w-full text-xs bg-slate-800 border border-slate-700 text-slate-200 rounded-xl px-3 py-1.5 outline-none focus:border-indigo-500 cursor-pointer">
                        <option value="" disabled selected>⚡ Simulasi Role Super Admin</option>
                        <option value="super_admin" {{ $mobileQuickCurrent === 'super_admin' ? 'selected' : '' }}>Super Admin</option>
                        <option value="admin" {{ $mobileQuickCurrent === 'admin' ? 'selected' : '' }}>Admin</option>
                        <option value="kepala_sekolah" {{ $mobileQuickCurrent === 'kepala_sekolah' ? 'selected' : '' }}>Kepala Sekolah</option>
                        <option value="pengawas_pembina" {{ $mobileQuickCurrent === 'pengawas_pembina' ? 'selected' : '' }}>Pengawas Pembina (Supervisi)</option>
                        <option value="wakasek_kurikulum" {{ $mobileQuickCurrent === 'wakasek_kurikulum' ? 'selected' : '' }}>Wakasek Kurikulum</option>
                        <option value="wakasek_kesiswaan" {{ $mobileQuickCurrent === 'wakasek_kesiswaan' ? 'selected' : '' }}>Wakasek Kesiswaan</option>
                        <option value="wakasek_humas" {{ $mobileQuickCurrent === 'wakasek_humas' ? 'selected' : '' }}>Wakasek Humas</option>
                        <option value="wakasek_sarpras" {{ $mobileQuickCurrent === 'wakasek_sarpras' ? 'selected' : '' }}>Wakasek Sarpras</option>
                        <option value="kepala_laboratorium" {{ $mobileQuickCurrent === 'kepala_laboratorium' ? 'selected' : '' }}>Kepala Laboratorium</option>
                        <option value="kepala_perpustakaan" {{ $mobileQuickCurrent === 'kepala_perpustakaan' ? 'selected' : '' }}>Kepala Perpustakaan</option>
                        <option value="pengelola_perpustakaan" {{ $mobileQuickCurrent === 'pengelola_perpustakaan' ? 'selected' : '' }}>Pengelola Perpustakaan</option>
                        <option value="koordinator_bk" {{ $mobileQuickCurrent === 'koordinator_bk' ? 'selected' : '' }}>Koordinator BP/BK</option>
                        <option value="koordinator_keagamaan" {{ $mobileQuickCurrent === 'koordinator_keagamaan' ? 'selected' : '' }}>Koordinator Keagamaan</option>
                        <option value="wali_kelas" {{ $mobileQuickCurrent === 'wali_kelas' ? 'selected' : '' }}>Wali Kelas</option>
                        <option value="bk" {{ $mobileQuickCurrent === 'bk' ? 'selected' : '' }}>Guru BK</option>
                        <option value="guru_piket" {{ $mobileQuickCurrent === 'guru_piket' ? 'selected' : '' }}>Guru Piket</option>
                        <option value="pembina_ekstra" {{ $mobileQuickCurrent === 'pembina_ekstra' ? 'selected' : '' }}>Pembina Ekstrakurikuler</option>
                        <option value="kepala_administrasi" {{ $mobileQuickCurrent === 'kepala_administrasi' ? 'selected' : '' }}>Kepala Urusan Tata Usaha</option>
                        <option value="bendahara_bosp" {{ $mobileQuickCurrent === 'bendahara_bosp' ? 'selected' : '' }}>Bendahara BOSP</option>
                        <option value="bendahara_bopd" {{ $mobileQuickCurrent === 'bendahara_bopd' ? 'selected' : '' }}>Bendahara BOPD</option>
                        <option value="bendahara_gaji" {{ $mobileQuickCurrent === 'bendahara_gaji' ? 'selected' : '' }}>Bendahara Gaji</option>
                        <option value="operator_dapodik" {{ $mobileQuickCurrent === 'operator_dapodik' ? 'selected' : '' }}>Operator Dapodik</option>
                        <option value="ta_kesiswaan" {{ $mobileQuickCurrent === 'ta_kesiswaan' ? 'selected' : '' }}>Adm. Urusan Kesiswaan</option>
                        <option value="ta_kepegawaian" {{ $mobileQuickCurrent === 'ta_kepegawaian' ? 'selected' : '' }}>Adm. Urusan Kepegawaian</option>
                        <option value="ta_sarpras" {{ $mobileQuickCurrent === 'ta_sarpras' ? 'selected' : '' }}>Adm. Urusan Sarpras</option>
                        <option value="ta_persuratan" {{ $mobileQuickCurrent === 'ta_persuratan' ? 'selected' : '' }}>Adm. Urusan Persuratan</option>
                        <option value="tu_piket" {{ $mobileQuickCurrent === 'tu_piket' ? 'selected' : '' }}>Petugas TU Piket</option>
                        <option value="guru" {{ $mobileQuickCurrent === 'guru' ? 'selected' : '' }}>Guru Mata Pelajaran</option>
                        <option value="staff" {{ $mobileQuickCurrent === 'staff' ? 'selected' : '' }}>Tenaga Kependidikan (Staf TU)</option>
                        <option value="siswa" {{ $mobileQuickCurrent === 'siswa' ? 'selected' : '' }}>Siswa</option>
                        <option value="orang_tua" {{ $mobileQuickCurrent === 'orang_tua' ? 'selected' : '' }}>Orang Tua</option>
                    </select>
                </form>
            @elseif(count($activeRoles) > 1)
                <form action="{{ route('user.switch_active_role') }}" method="POST" class="mt-2">
                    @csrf
                    <label class="block text-[10px] text-indigo-300 font-semibold mb-1">Beralih Mode Tampilan:</label>
                    <select name="role" onchange="this.form.submit()" class="w-full text-xs bg-indigo-950/90 border border-indigo-500/50 text-indigo-200 rounded-xl px-3 py-1.5 outline-none focus:border-indigo-400 cursor-pointer">
                        <option value="all_roles" {{ ($currentActiveSlug === 'all_roles') ? 'selected' : '' }}>
                            ⚡ Semua Peran (Akses Lengkap)
                        </option>
                        @foreach($activeRoles as $r)
                            <option value="{{ $r }}" {{ ($currentActiveSlug === $r) ? 'selected' : '' }}>
                                Mode: {{ $currUser->getRoleTitleFor($r) }}
                            </option>
                        @endforeach
                    </select>
                </form>
            @endif
        </div>

        <!-- Navigation items list -->
        <nav class="flex-1 overflow-y-auto px-3.5 py-3 space-y-1">
            <!-- 1. Dashboard -->
            <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-[13.5px] font-semibold leading-snug transition {{ request()->routeIs('dashboard') || request()->is('/') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
                <svg class="w-4.5 h-4.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                </svg>
                <span>Dashboard</span>
            </a>

            @if($isPengawasUser)
                @include('layouts.partials.pengawas_sidebar_links', ['isDesktop' => false])

            @elseif($isStudentUser || $navUser?->isStudent())
                {{-- ========================================================
                     NAVIGASI MOBILE KHUSUS SISWA (FOKUS & SESUAI KAPASITAS)
                     ======================================================== --}}

                <!-- Presensi Harian Siswa -->
                <a href="{{ route('attendance.index') }}" class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-[13.5px] font-semibold leading-snug transition {{ request()->routeIs('attendance.*') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
                    <svg class="w-4.5 h-4.5 shrink-0 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                    </svg>
                    <span>Presensi Saya</span>
                </a>

                <!-- 7 KAIH (Karakter) -->
                <a href="{{ route('habits.journal') }}" class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-[13.5px] font-semibold leading-snug transition {{ (request()->routeIs('habits.*') || request()->routeIs('ai.*')) ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
                    <svg class="w-4.5 h-4.5 shrink-0 text-teal-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/>
                    </svg>
                    <span>7 KAIH</span>
                </a>

                <!-- Hafalan Al-Qur'an (Tahfidz) -->
                <a href="{{ route('tahfidz.index') }}" class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-[13.5px] font-semibold leading-snug transition {{ request()->routeIs('tahfidz.*') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
                    <svg class="w-4.5 h-4.5 shrink-0 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                    </svg>
                    <span>Hafalan Qur'an</span>
                </a>

                <!-- LMS Pembelajaran Siswa -->
                <a href="{{ route('lms.index') }}" class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-[13.5px] font-semibold leading-snug transition {{ request()->routeIs('lms.*') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
                    <svg class="w-4.5 h-4.5 shrink-0 text-cyan-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                    </svg>
                    <span>LMS Belajar</span>
                </a>

                <!-- Ujian Online (CBT) Siswa -->
                <a href="{{ route('cbt.index') }}" class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-[13.5px] font-semibold leading-snug transition {{ request()->routeIs('cbt.*') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
                    <svg class="w-4.5 h-4.5 shrink-0 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span class="font-bold text-amber-300">Ujian Online (CBT)</span>
                </a>

                <!-- Rapor Siswa Kurnas -->
                <a href="{{ route('rapor_kurnas.index') }}" class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-[13.5px] font-semibold leading-snug transition {{ request()->routeIs('rapor_kurnas.*') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
                    <svg class="w-4.5 h-4.5 shrink-0 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                    </svg>
                    <span>Rapor Siswa</span>
                </a>

                <!-- Curhat BK Siswa -->
                <a href="{{ route('bk.curhat.index') }}" class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-[13.5px] font-semibold leading-snug transition {{ request()->routeIs('bk.*') ? 'bg-teal-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
                    <svg class="w-4.5 h-4.5 shrink-0 text-teal-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                    </svg>
                    <span class="font-bold text-teal-300">Curhat BK</span>
                </a>

                <!-- Perpustakaan Siswa -->
                <a href="{{ route('library.index') }}" class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-[13.5px] font-semibold leading-snug transition {{ request()->routeIs('library.*') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
                    <svg class="w-4.5 h-4.5 shrink-0 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 14v3m4-3v3m4-3v3M3 21h18M3 10h18M3 7l9-4 9 4M4 10h16v11H4V10z"/>
                    </svg>
                    <span>Perpustakaan</span>
                </a>

                <!-- Menu Khusus Tadarus Al-Qur'an Mobile Siswa -->
                <a href="{{ route('quran.tadarus.index') }}" class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-[13.5px] font-semibold leading-snug transition {{ request()->routeIs('quran.tadarus.*') ? 'bg-emerald-600 text-white shadow-xs' : 'text-emerald-200 hover:bg-emerald-900/40 hover:text-white' }}">
                    <span class="text-base leading-none shrink-0">🕌</span>
                    <span class="font-bold">Tadarus Al-Qur'an</span>
                </a>

                <!-- Al-Qur'an Digital -->
                <a href="{{ route('quran.index') }}" class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-[13.5px] font-semibold leading-snug transition {{ request()->routeIs('quran.index') || request()->routeIs('quran.show') ? 'bg-emerald-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
                    <svg class="w-4.5 h-4.5 shrink-0 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                    </svg>
                    <span>Al-Qur'an Digital</span>
                </a>

                <!-- E-VOTING (Pemilihan OSIS, MPK & Ketua Ekskul) -->
                <a href="{{ route('elections.index') }}" class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-[13.5px] font-semibold leading-snug transition {{ request()->routeIs('elections.*') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
                    <svg class="w-4.5 h-4.5 shrink-0 text-teal-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span class="font-bold text-teal-300">E-VOTING</span>
                </a>

                <!-- Khusus Siswa bertugas Admin Web (adm_web) -->
                @if($canNav('website_content'))
                <a href="{{ route('master.website_content') }}" class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-[13.5px] font-semibold leading-snug transition {{ request()->routeIs('master.website_content*') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
                    <svg class="w-4.5 h-4.5 shrink-0 text-sky-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z"/>
                    </svg>
                    <span class="font-bold text-sky-300">Kelola Konten Web</span>
                </a>
                @endif

            @else
                {{-- ========================================================
                     NAVIGASI MOBILE PENDIDIK & TENAGA KEPENDIDIKAN
                     ======================================================== --}}

                <!-- 2. Master Data -->
                @if($canNav('master_data'))
                <a href="{{ route('master.school_profile') }}" class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-[13.5px] font-semibold leading-snug transition {{ (request()->routeIs('master.*') && ! request()->routeIs('master.website_content*')) ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
                    <svg class="w-4.5 h-4.5 shrink-0 text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4"/>
                    </svg>
                    <span>Master Data</span>
                </a>
                @endif

                <!-- 3. Kesiswaan (Parent Menu) -->
                @if($canNav('kesiswaan'))
                <div>
                    <button type="button" onclick="toggleSidebarMenu('kesiswaan-menu-mobile', 'kesiswaan-chevron-mobile')" class="w-full flex items-center justify-between px-3 py-2.5 rounded-xl text-[13.5px] font-semibold leading-snug transition {{ $isKesiswaanActive ? 'text-indigo-400 bg-indigo-500/10' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }} cursor-pointer">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <svg class="w-4.5 h-4.5 shrink-0 text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                            </svg>
                            <span class="font-bold">Kesiswaan</span>
                            @if(in_array($currentActiveSlug, ['wakasek_kesiswaan', 'wali_kelas', 'pembina_ekstra', 'guru_piket', 'koordinator_keagamaan']))
                                <span class="px-1.5 py-0.5 text-[9px] font-extrabold rounded-md bg-indigo-500/25 text-indigo-300 border border-indigo-500/30">Aktif</span>
                            @endif
                        </div>
                        <svg id="kesiswaan-chevron-mobile" class="w-4 h-4 text-slate-400 transition-transform duration-200 {{ $isKesiswaanActive ? 'rotate-180' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>
                    <div id="kesiswaan-menu-mobile" class="{{ $isKesiswaanActive ? '' : 'hidden' }} pl-3 pr-1 py-1 space-y-1 border-l-2 border-indigo-500/30 ml-4 mt-0.5">
                        @if($canNav('attendance'))
                        <!-- Presensi -->
                        <a href="{{ route('attendance.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-[13px] font-medium leading-snug transition {{ (request()->routeIs('attendance.*') || request()->routeIs('worship.*') || request()->routeIs('extracurricular.*')) ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
                            <svg class="w-4 h-4 shrink-0 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                            </svg>
                            <span>Presensi Harian</span>
                        </a>
                        @endif

                        @if($canNav('spmb'))
                        <!-- SPMB Siswa Baru -->
                        <a href="{{ route('spmb.index') }}" class="flex items-center justify-between px-3 py-2 rounded-xl text-[13px] font-medium leading-snug transition {{ request()->routeIs('spmb.*') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
                            <div class="flex items-center gap-2.5">
                                <svg class="w-4 h-4 shrink-0 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/>
                                </svg>
                                <span>SPMB</span>
                            </div>
                        </a>
                        @endif

                        @if($canNav('discipline'))
                        <!-- Tata Tertib Siswa -->
                        <a href="{{ route('violations.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-[13px] font-medium leading-snug transition {{ (request()->routeIs('achievements.*') || request()->routeIs('violations.*') || request()->routeIs('guidance.*') || request()->routeIs('discipline.*')) ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
                            <svg class="w-4 h-4 shrink-0 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                            </svg>
                            <span>Tata Tertib Siswa</span>
                        </a>
                        @endif

                        @if($canNav('tahfidz'))
                        <!-- Hafalan Al-Qur'an -->
                        <a href="{{ route('tahfidz.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-[13px] font-medium leading-snug transition {{ request()->routeIs('tahfidz.*') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
                            <svg class="w-4 h-4 shrink-0 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                            </svg>
                            <span>Hafalan Al-Qur'an</span>
                        </a>
                        @endif

                        @if($canNav('habits'))
                        <!-- 7 KAIH -->
                        <a href="{{ route('habits.journal') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-[13px] font-medium leading-snug transition {{ (request()->routeIs('habits.*') || request()->routeIs('ai.*')) ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
                            <svg class="w-4 h-4 shrink-0 text-teal-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/>
                            </svg>
                            <span>7 KAIH</span>
                        </a>
                        @endif

                        @if($canNav('elections'))
                        <!-- E-VOTING (Pemilihan OSIS, MPK & Ketua Ekskul) -->
                        <a href="{{ route('elections.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-[13px] font-medium leading-snug transition {{ request()->routeIs('elections.*') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
                            <svg class="w-4 h-4 shrink-0 text-teal-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/>
                            </svg>
                            <span>E-VOTING</span>
                        </a>
                        @endif
                    </div>
                </div>
                @endif

                <!-- 4. Kurikulum (Parent Menu) -->
                @if($canNav('kurikulum'))
                <div>
                    <button type="button" onclick="toggleSidebarMenu('kurikulum-menu-mobile', 'kurikulum-chevron-mobile')" class="w-full flex items-center justify-between px-3 py-2.5 rounded-xl text-[13.5px] font-semibold leading-snug transition {{ $isKurikulumActive ? 'text-indigo-400 bg-indigo-500/10' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }} cursor-pointer">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <svg class="w-4.5 h-4.5 shrink-0 text-sky-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14zm-4 6v-7.5l4-2.222"/>
                            </svg>
                            <span class="font-bold">Kurikulum</span>
                            @if(in_array($currentActiveSlug, ['wakasek_kurikulum', 'guru']))
                                <span class="px-1.5 py-0.5 text-[9px] font-extrabold rounded-md bg-sky-500/25 text-sky-300 border border-sky-500/30">Aktif</span>
                            @endif
                        </div>
                        <svg id="kurikulum-chevron-mobile" class="w-4 h-4 text-slate-400 transition-transform duration-200 {{ $isKurikulumActive ? 'rotate-180' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>
                    <div id="kurikulum-menu-mobile" class="{{ $isKurikulumActive ? '' : 'hidden' }} pl-3 pr-1 py-1 space-y-1 border-l-2 border-indigo-500/30 ml-4 mt-0.5">
                        @if($canNav('cbt'))
                        <!-- Ujian Online (CBT) -->
                        <a href="{{ route('cbt.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-[13px] font-medium leading-snug transition {{ request()->routeIs('cbt.*') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
                            <svg class="w-4 h-4 shrink-0 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <span class="font-bold text-amber-300">Ujian Online (CBT)</span>
                        </a>
                        @endif

                        @if($canNav('lms'))
                        <!-- LMS Pembelajaran -->
                        <a href="{{ route('lms.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-[13px] font-medium leading-snug transition {{ request()->routeIs('lms.*') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
                            <svg class="w-4 h-4 shrink-0 text-cyan-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                            </svg>
                            <span>LMS Pembelajaran</span>
                        </a>
                        @endif

                        @if($canNav('rapor_kurnas'))
                        <!-- Rapor Kurnas -->
                        <a href="{{ route('rapor_kurnas.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-[13px] font-medium leading-snug transition {{ request()->routeIs('rapor_kurnas.*') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
                            <svg class="w-4 h-4 shrink-0 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                            </svg>
                            <span>{{ ($navUser && $navUser->isStudent()) ? 'Rapor Siswa (Kurnas)' : 'Rapor Kurnas' }}</span>
                        </a>
                        @endif

                        @if($canNav('curriculum_schedules'))
                        <!-- Jadwal Pembelajaran (Jadwal KBM) -->
                        <a href="{{ route('curriculum_schedules.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-[13px] font-medium leading-snug transition {{ request()->routeIs('curriculum_schedules.*') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
                            <svg class="w-4 h-4 shrink-0 text-violet-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                            </svg>
                            <span class="font-semibold">Jadwal Pembelajaran (Jadwal KBM)</span>
                        </a>
                        @endif
                    </div>
                </div>
                @endif

                {{-- Supervisi Eksekutif Lintas 6 Bidang Mobile (Tepat di bawah Menu Kurikulum) --}}
                @if($canNav('pengawas_reports') && ! $isPengawasUser)
                <div>
                    <button type="button" onclick="toggleSidebarMenu('supervisi-menu-mobile', 'supervisi-chevron-mobile')" class="w-full flex items-center justify-between px-3 py-2.5 rounded-xl text-[13.5px] font-semibold leading-snug transition {{ $isSupervisiActive ? 'text-cyan-300 bg-cyan-500/10' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }} cursor-pointer">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <svg class="w-4.5 h-4.5 shrink-0 text-cyan-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                            <span class="font-bold">Supervisi 6 Bidang</span>
                        </div>
                        <svg id="supervisi-chevron-mobile" class="w-4 h-4 text-slate-400 transition-transform duration-200 {{ $isSupervisiActive ? 'rotate-180' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>
                    <div id="supervisi-menu-mobile" class="{{ $isSupervisiActive ? '' : 'hidden' }} pl-3 pr-1 py-1 space-y-1 border-l-2 border-cyan-500/30 ml-4 mt-0.5">
                        <a href="{{ route('pengawas.kesiswaan') }}" class="flex items-center gap-2 px-3 py-1.5 rounded-xl text-[13px] font-medium transition {{ request()->routeIs('pengawas.kesiswaan') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
                            <span>👥</span><span>Kesiswaan</span>
                        </a>
                        <a href="{{ route('pengawas.kurikulum.ujian') }}" class="flex items-center gap-2 px-3 py-1.5 rounded-xl text-[13px] font-medium transition {{ request()->routeIs('pengawas.kurikulum.ujian') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
                            <span>📝</span><span>Kurikulum: Ujian CBT</span>
                        </a>
                        <a href="{{ route('pengawas.kurikulum.lms') }}" class="flex items-center gap-2 px-3 py-1.5 rounded-xl text-[13px] font-medium transition {{ request()->routeIs('pengawas.kurikulum.lms') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
                            <span>💻</span><span>Kurikulum: LMS &amp; Refleksi</span>
                        </a>
                        <a href="{{ route('pengawas.kurikulum.rapor') }}" class="flex items-center gap-2 px-3 py-1.5 rounded-xl text-[13px] font-medium transition {{ request()->routeIs('pengawas.kurikulum.rapor') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
                            <span>📊</span><span>Kurikulum: Rapor Kurnas</span>
                        </a>
                        <a href="{{ route('pengawas.bk') }}" class="flex items-center gap-2 px-3 py-1.5 rounded-xl text-[13px] font-medium transition {{ request()->routeIs('pengawas.bk') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
                            <span>🧭</span><span>Bimbingan Konseling</span>
                        </a>
                        <a href="{{ route('pengawas.perpustakaan') }}" class="flex items-center gap-2 px-3 py-1.5 rounded-xl text-[13px] font-medium transition {{ request()->routeIs('pengawas.perpustakaan') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
                            <span>📚</span><span>Perpustakaan DDC</span>
                        </a>
                        <a href="{{ route('pengawas.tadarus') }}" class="flex items-center gap-2 px-3 py-1.5 rounded-xl text-[13px] font-medium transition {{ request()->routeIs('pengawas.tadarus') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
                            <span>🕌</span><span>Tadarus &amp; Tahfidz</span>
                        </a>
                        <a href="{{ route('pengawas.tu') }}" class="flex items-center gap-2 px-3 py-1.5 rounded-xl text-[13px] font-medium transition {{ request()->routeIs('pengawas.tu') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
                            <span>🏛️</span><span>Ketatausahaan (TU)</span>
                        </a>
                    </div>
                </div>
                @endif

                <!-- 5. Bimbingan Konseling (BK) Mobile -->
                @if($canNav('bk'))
                <a href="{{ route('bk.dashboard') }}" class="flex items-center justify-between px-3 py-2.5 rounded-xl text-[13.5px] font-semibold leading-snug transition {{ request()->routeIs('bk.*') ? 'bg-teal-600 text-white shadow-xs shadow-teal-600/30' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <svg class="w-4.5 h-4.5 shrink-0 text-teal-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                        </svg>
                        <span class="font-bold">Bimbingan Konseling</span>
                    </div>
                    @if(in_array($currentActiveSlug, ['koordinator_bk', 'guru_bk', 'bk']))
                        <span class="px-1.5 py-0.5 text-[9px] font-extrabold rounded-md bg-teal-500/25 text-teal-300 border border-teal-500/30">Aktif</span>
                    @endif
                </a>
                @endif

                <!-- 6. Perpustakaan -->
                @if($canNav('library'))
                <a href="{{ route('library.index') }}" class="flex items-center justify-between px-3 py-2.5 rounded-xl text-[13.5px] font-semibold leading-snug transition {{ request()->routeIs('library.*') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <svg class="w-4.5 h-4.5 shrink-0 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 14v3m4-3v3m4-3v3M3 21h18M3 10h18M3 7l9-4 9 4M4 10h16v11H4V10z"/>
                        </svg>
                        <span>Perpustakaan</span>
                    </div>
                    @if(in_array($currentActiveSlug, ['kepala_perpustakaan', 'pengelola_perpustakaan', 'pustakawan']))
                        <span class="px-1.5 py-0.5 text-[9px] font-extrabold rounded-md bg-amber-500/25 text-amber-300 border border-amber-500/30">Aktif</span>
                    @endif
                </a>
                @endif

                <!-- Menu Khusus Tadarus Al-Qur'an Mobile Staff -->
                <a href="{{ route('quran.tadarus.index') }}" class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-[13.5px] font-semibold leading-snug transition {{ request()->routeIs('quran.*') ? 'bg-emerald-600 text-white shadow-xs' : 'text-emerald-200 hover:bg-emerald-900/40 hover:text-white' }}">
                    <span class="text-base leading-none shrink-0">🕌</span>
                    <span class="font-bold">Tadarus Al-Qur'an</span>
                </a>

                @if($canNav('tu') && ($navUser?->role !== 'guru' || $navUser?->hasAnyRole(['kepala_sekolah', 'admin', 'super_admin', 'kepala_administrasi'])))
                {{-- 7. Adm. Ketatausahaan Mobile (Menu Kontrol Terpadu TU & Eksekutif) --}}
                <a href="{{ route('tu.dashboard') }}" class="flex items-center justify-between px-3 py-2.5 rounded-xl text-[13.5px] font-semibold leading-snug transition {{ $isTuActive ? 'bg-emerald-600 text-white shadow-xs shadow-emerald-600/30' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <svg class="w-4.5 h-4.5 shrink-0 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                        </svg>
                        <span class="font-bold">Adm. Ketatausahaan</span>
                    </div>
                    @if(in_array($currentActiveSlug, ['kepala_administrasi', 'ta_kesiswaan', 'ta_kepegawaian', 'ta_persuratan', 'ta_sarpras', 'bendahara_bosp', 'bendahara_bopd', 'bendahara_gaji', 'tu_piket', 'operator_dapodik']))
                        <span class="px-1.5 py-0.5 text-[9px] font-extrabold rounded-md bg-emerald-500/25 text-emerald-300 border border-emerald-500/30">Aktif</span>
                    @endif
                </a>
                @endif

                @if($canNav('website_content'))
                <!-- Kelola Konten Web (Khusus Humas, Adm Web, Admin & Kepsek) -->
                <a href="{{ route('master.website_content') }}" class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-[13.5px] font-semibold leading-snug transition {{ request()->routeIs('master.website_content*') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
                    <svg class="w-4.5 h-4.5 shrink-0 text-sky-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z"/>
                    </svg>
                    <span class="font-bold">Kelola Konten Web</span>
                </a>
                @endif

                <!-- Bel Sekolah (Hanya untuk Staf yang berwenang, bukan siswa atau tamu umum) -->
                @if(Auth::check() && $canNav('school_bell'))
                <a href="{{ route('school_bell.index') }}" class="flex items-center justify-between px-3 py-2.5 rounded-xl text-[13.5px] font-semibold leading-snug transition {{ request()->routeIs('school_bell.*') ? 'bg-amber-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <svg class="w-4.5 h-4.5 shrink-0 text-amber-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                        </svg>
                        <span class="font-bold">Bel Sekolah</span>
                    </div>
                </a>
                @endif

                {{-- 8. Layanan Pengaduan & Aspirasi Publik Mobile (Khusus Kepsek & Wakasek) --}}
                @if($navUser?->hasAnyRole(['kepala_sekolah', 'wakasek_kurikulum', 'wakasek_kesiswaan', 'wakasek_humas', 'wakasek_sarpras', 'super_admin']) || in_array($navUser?->role, ['kepala_sekolah', 'super_admin']))
                @php
                    $pendingComplaintsCount = \App\Models\Complaint::countPendingSafe();
                    $complaintsAdminUrl = \Illuminate\Support\Facades\Route::has('complaints.admin.index') ? route('complaints.admin.index') : url('/admin/pengaduan');
                @endphp
                <a href="{{ $complaintsAdminUrl }}" class="flex items-center justify-between px-3 py-2.5 rounded-xl text-[13.5px] font-semibold leading-snug transition {{ (request()->routeIs('complaints.admin.*') || request()->is('admin/pengaduan*')) ? 'bg-rose-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <svg class="w-4.5 h-4.5 shrink-0 text-rose-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                        </svg>
                        <span class="font-bold">Kanal Pengaduan</span>
                    </div>
                    @if($pendingComplaintsCount > 0)
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-rose-500 text-white animate-pulse">
                            {{ $pendingComplaintsCount }}
                        </span>
                    @endif
                </a>
                @endif

            @endif

            <!-- 7. Website Resmi Sekolah -->
            <a href="{{ route('website.home') }}" target="_blank" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-[13.5px] font-semibold leading-snug transition text-amber-300 hover:bg-amber-500/10 hover:text-amber-200 border border-amber-500/20">
                <svg class="w-4.5 h-4.5 shrink-0 text-amber-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"/>
                </svg>
                <span>Website Sekolah</span>
            </a>
        </nav>

        <!-- Drawer Footer -->
        <div class="p-4 border-t border-slate-800 bg-slate-950/40">
            @auth
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="w-full flex items-center justify-center gap-2 py-2.5 px-3 bg-rose-600/20 hover:bg-rose-600/30 text-rose-300 border border-rose-600/30 rounded-xl text-sm font-semibold transition cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                    Keluar Akun
                </button>
            </form>
            @else
            <a href="{{ route('login') }}" class="w-full flex items-center justify-center gap-2 py-2.5 px-3 bg-indigo-600 hover:bg-indigo-500 text-white rounded-xl text-sm font-semibold transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"/></svg>
                Masuk Akun
            </a>
            @endauth
        </div>
    </aside>

    <!-- Mobile Floating Island Bottom Navigation (Role-Tailored, Touch-Friendly Ergonomics) -->
    <nav class="lg:hidden fixed bottom-3 inset-x-2.5 sm:inset-x-8 floating-island-nav rounded-2xl px-2 py-1.5 flex items-center justify-around z-40 shadow-2xl safe-pb transition-all">
        @php
            $botUser = Auth::user();
            $bRawRoles = $botUser ? array_map('strtolower', (array) $botUser->all_roles) : ['guest'];
            $bActive = $botUser ? strtolower((string) $botUser->active_role) : 'guest';
            $bRoles = ($bActive !== '' && $bActive !== 'all_roles') ? [$bActive] : $bRawRoles;
            $bHasRole = fn (...$check) => ! empty(array_intersect(array_map('strtolower', $check), $bRoles));
            $bCanManual = $botUser ? $botUser->canRecordAttendanceManual() : false;
        @endphp
        
        <!-- 1. Home / Dashboard -->
        <a href="{{ route('dashboard') }}" class="flex-1 min-w-0 flex flex-col items-center justify-center gap-0.5 py-1 px-1 touch-target text-[11px] xs:text-[12px] font-semibold tracking-tight transition active:scale-95 {{ request()->routeIs('dashboard') || request()->is('/') ? 'text-indigo-600 dark:text-indigo-400 font-extrabold bg-indigo-50/80 dark:bg-indigo-950/60 rounded-xl' : 'text-slate-500 dark:text-slate-400 hover:text-indigo-500' }}">
            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
            </svg>
            <span class="truncate max-w-[56px] xs:max-w-none">Home</span>
        </a>

        @if($bHasRole('sekretaris_kelas'))
            <!-- Sekretaris: Ajuan Izin -->
            <a href="{{ route('attendance.leave') }}" class="flex-1 min-w-0 flex flex-col items-center justify-center gap-0.5 py-1 px-1 touch-target text-[11px] xs:text-[12px] font-semibold tracking-tight transition active:scale-95 {{ request()->routeIs('attendance.leave*') ? 'text-indigo-600 dark:text-indigo-400 font-extrabold bg-indigo-50/80 dark:bg-indigo-950/60 rounded-xl' : 'text-slate-500 dark:text-slate-400 hover:text-indigo-500' }}">
                <svg class="w-5 h-5 text-amber-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                <span class="truncate max-w-[56px] xs:max-w-none">Izin/Sakit</span>
            </a>

            <!-- CENTER FAB: Presensi Selfie -->
            <button type="button" onclick="openSelfieModal(event)" class="flex-1 min-w-0 flex flex-col items-center justify-center -mt-5 group cursor-pointer" title="Menu Presensi Selfie">
                <div class="nav-fab-btn w-12 h-12 rounded-full bg-gradient-to-tr from-emerald-500 to-teal-400 text-slate-950 flex items-center justify-center shadow-lg shadow-emerald-500/35 border-3 border-white dark:border-slate-900 group-hover:scale-105 transition-transform">
                    <svg class="w-5.5 h-5.5 text-slate-950" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                        <circle cx="12" cy="13" r="3" stroke-width="2.2"/>
                    </svg>
                </div>
                <span class="text-[11px] font-extrabold text-emerald-600 dark:text-emerald-400 -mt-1 truncate">Selfie</span>
            </button>

            <!-- Presensi Siswa -->
            <button type="button" onclick="openPresensiModal(event)" class="flex-1 min-w-0 flex flex-col items-center justify-center gap-0.5 py-1 px-1 touch-target text-[11px] xs:text-[12px] font-semibold tracking-tight transition active:scale-95 cursor-pointer text-slate-500 dark:text-slate-400 hover:text-indigo-500">
                <svg class="w-5 h-5 text-indigo-600 dark:text-indigo-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                </svg>
                <span class="truncate max-w-[56px] xs:max-w-none">Presensi</span>
            </button>
        @elseif($bHasRole('siswa'))
            <!-- Siswa: Ajuan Izin/Sakit -->
            <a href="{{ route('attendance.leave') }}" class="flex-1 min-w-0 flex flex-col items-center justify-center gap-0.5 py-1 px-1 touch-target text-[11px] xs:text-[12px] font-semibold tracking-tight transition active:scale-95 {{ request()->routeIs('attendance.leave*') ? 'text-indigo-600 dark:text-indigo-400 font-extrabold bg-indigo-50/80 dark:bg-indigo-950/60 rounded-xl' : 'text-slate-500 dark:text-slate-400 hover:text-indigo-500' }}">
                <svg class="w-5 h-5 text-amber-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                <span class="truncate max-w-[56px] xs:max-w-none">Izin/Sakit</span>
            </a>

            <!-- CENTER FAB: Presensi Selfie Siswa -->
            <button type="button" onclick="openSelfieModal(event)" class="flex-1 min-w-0 flex flex-col items-center justify-center -mt-5 group cursor-pointer" title="Menu Presensi Selfie">
                <div class="nav-fab-btn w-12 h-12 rounded-full bg-gradient-to-tr from-emerald-500 to-teal-400 text-slate-950 flex items-center justify-center shadow-lg shadow-emerald-500/35 border-3 border-white dark:border-slate-900 group-hover:scale-105 transition-transform">
                    <svg class="w-5.5 h-5.5 text-slate-950" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                        <circle cx="12" cy="13" r="3" stroke-width="2.2"/>
                    </svg>
                </div>
                <span class="text-[11px] font-extrabold text-emerald-600 dark:text-emerald-400 -mt-1 truncate">Selfie</span>
            </button>

            <!-- 7 Karakter Hebat -->
            <a href="{{ route('habits.journal') }}" class="flex-1 min-w-0 flex flex-col items-center justify-center gap-0.5 py-1 px-1 touch-target text-[11px] xs:text-[12px] font-semibold tracking-tight transition active:scale-95 {{ request()->routeIs('habits.*') ? 'text-indigo-600 dark:text-indigo-400 font-extrabold bg-indigo-50/80 dark:bg-indigo-950/60 rounded-xl' : 'text-slate-500 dark:text-slate-400 hover:text-indigo-500' }}">
                <svg class="w-5 h-5 text-teal-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                </svg>
                <span class="truncate max-w-[56px] xs:max-w-none">Karakter</span>
            </a>
        @elseif($bHasRole('koordinator_keagamaan'))
            <!-- Keagamaan: Shalat Dhuha/Dzuhur -->
            <a href="{{ route('worship.index', 'dhuha') }}" class="flex-1 min-w-0 flex flex-col items-center justify-center gap-0.5 py-1 px-1 touch-target text-[11px] xs:text-[12px] font-semibold tracking-tight transition active:scale-95 {{ request()->is('worship*') ? 'text-indigo-600 dark:text-indigo-400 font-extrabold bg-indigo-50/80 dark:bg-indigo-950/60 rounded-xl' : 'text-slate-500 dark:text-slate-400 hover:text-indigo-500' }}">
                <svg class="w-5 h-5 text-amber-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/>
                </svg>
                <span class="truncate max-w-[56px] xs:max-w-none">Ibadah</span>
            </a>

            <!-- CENTER FAB: Tahfidz Al-Qur'an -->
            <a href="{{ route('tahfidz.index') }}" class="flex-1 min-w-0 flex flex-col items-center justify-center -mt-5 group" title="Setoran Tahfidz">
                <div class="nav-fab-btn w-12 h-12 rounded-full bg-gradient-to-tr from-emerald-600 to-teal-500 text-white flex items-center justify-center shadow-lg shadow-emerald-600/35 border-3 border-white dark:border-slate-900 group-hover:scale-105 transition-transform">
                    <svg class="w-5.5 h-5.5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                    </svg>
                </div>
                <span class="text-[11px] font-extrabold text-emerald-600 dark:text-emerald-400 -mt-1 truncate">Tahfidz</span>
            </a>

            <!-- Karakter / 7 KAIH Pembiasaan -->
            <a href="{{ route('habits.journal') }}" class="flex-1 min-w-0 flex flex-col items-center justify-center gap-0.5 py-1 px-1 touch-target text-[11px] xs:text-[12px] font-semibold tracking-tight transition active:scale-95 {{ request()->routeIs('habits.*') ? 'text-indigo-600 dark:text-indigo-400 font-extrabold bg-indigo-50/80 dark:bg-indigo-950/60 rounded-xl' : 'text-slate-500 dark:text-slate-400 hover:text-indigo-500' }}">
                <svg class="w-5 h-5 text-teal-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                </svg>
                <span class="truncate max-w-[56px] xs:max-w-none">Karakter</span>
            </a>
        @elseif($bHasRole('pembina_ekstra', 'sekretaris_ekstra'))
            <!-- Ekstrakurikuler -->
            <a href="{{ route('extracurricular.index') }}" class="flex-1 min-w-0 flex flex-col items-center justify-center gap-0.5 py-1 px-1 touch-target text-[11px] xs:text-[12px] font-semibold tracking-tight transition active:scale-95 {{ request()->routeIs('extracurricular.*') ? 'text-purple-600 dark:text-purple-400 font-extrabold bg-purple-50/80 dark:bg-purple-950/60 rounded-xl' : 'text-slate-500 dark:text-slate-400 hover:text-purple-500' }}">
                <svg class="w-5 h-5 text-purple-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                </svg>
                <span class="truncate max-w-[56px] xs:max-w-none">Ekstra</span>
            </a>

            <!-- CENTER FAB: Presensi Ekstrakurikuler -->
            <a href="{{ route('extracurricular.index') }}" class="flex-1 min-w-0 flex flex-col items-center justify-center -mt-5 group" title="Presensi Ekstrakurikuler">
                <div class="nav-fab-btn w-12 h-12 rounded-full bg-gradient-to-tr from-purple-600 to-indigo-600 text-white flex items-center justify-center shadow-lg shadow-purple-600/35 border-3 border-white dark:border-slate-900 group-hover:scale-105 transition-transform">
                    <svg class="w-5.5 h-5.5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                    </svg>
                </div>
                <span class="text-[11px] font-extrabold text-purple-600 dark:text-purple-400 -mt-1 truncate">Presensi</span>
            </a>

            <!-- Prestasi Ekstra / Siswa -->
            <a href="{{ route('achievements.index') }}" class="flex-1 min-w-0 flex flex-col items-center justify-center gap-0.5 py-1 px-1 touch-target text-[11px] xs:text-[12px] font-semibold tracking-tight transition active:scale-95 {{ request()->routeIs('achievements.*') ? 'text-indigo-600 dark:text-indigo-400 font-extrabold bg-indigo-50/80 dark:bg-indigo-950/60 rounded-xl' : 'text-slate-500 dark:text-slate-400 hover:text-indigo-500' }}">
                <svg class="w-5 h-5 text-amber-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"/>
                </svg>
                <span class="truncate max-w-[56px] xs:max-w-none">Prestasi</span>
            </a>
        @elseif($bHasRole('wali_kelas', 'guru', 'guru_piket', 'petugas_piket', 'piket_guru', 'tu_piket', 'piket_tu', 'kepala_administrasi', 'admin', 'super_admin', 'kesiswaan', 'wakasek_kesiswaan', 'wakasek_kurikulum', 'wakasek_humas', 'wakasek_sarpras', 'kepala_sekolah', 'guru_bk', 'bk', 'koordinator_bk') || $bCanManual)
            <!-- Ajuan Izin & Sakit Siswa -->
            <a href="{{ route('attendance.leaves.index') }}" class="flex-1 min-w-0 flex flex-col items-center justify-center gap-0.5 py-1 px-1 touch-target text-[11px] xs:text-[12px] font-semibold tracking-tight transition active:scale-95 {{ request()->routeIs('attendance.leaves*') ? 'text-indigo-600 dark:text-indigo-400 font-extrabold bg-indigo-50/80 dark:bg-indigo-950/60 rounded-xl' : 'text-slate-500 dark:text-slate-400 hover:text-indigo-500' }}">
                <svg class="w-5 h-5 text-amber-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                </svg>
                <span class="truncate max-w-[56px] xs:max-w-none">Ajuan</span>
            </a>

            <!-- CENTER FAB: Pusat Presensi Terpadu (Wali Kelas, Piket TU, Piket Guru, Guru & Pimpinan) -->
            <button type="button" onclick="openPresensiModal(event)" class="flex-1 min-w-0 flex flex-col items-center justify-center -mt-5 group cursor-pointer" title="Pusat Presensi & Perizinan">
                <div class="nav-fab-btn w-12 h-12 rounded-full bg-gradient-to-tr from-indigo-600 to-emerald-500 text-white flex items-center justify-center shadow-lg shadow-indigo-600/35 border-3 border-white dark:border-slate-900 group-hover:scale-105 transition-transform">
                    <svg class="w-5.5 h-5.5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                    </svg>
                </div>
                <span class="text-[11px] font-extrabold text-indigo-600 dark:text-indigo-400 -mt-1 truncate">Presensi</span>
            </button>

            <!-- Pelanggaran Tata Tertib Siswa -->
            <a href="{{ route('violations.index') }}" class="flex-1 min-w-0 flex flex-col items-center justify-center gap-0.5 py-1 px-1 touch-target text-[10px] xs:text-[11px] font-semibold tracking-tight transition active:scale-95 {{ request()->routeIs('violations.*') ? 'text-rose-600 dark:text-rose-400 font-extrabold bg-rose-50/80 dark:bg-rose-950/60 rounded-xl' : 'text-slate-500 dark:text-slate-400 hover:text-rose-500' }}">
                <svg class="w-5 h-5 text-rose-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
                <span class="truncate max-w-[62px] xs:max-w-none font-bold">Tatib</span>
            </a>
        @elseif(!Auth::check())
            <!-- Guest Mode (Tanpa Login: Bel Sekolah, Display Kiosk & Akses Publik) -->
            <!-- 1. Web Sekolah -->
            <a href="{{ route('website.home') }}" class="flex-1 min-w-0 flex flex-col items-center justify-center gap-0.5 py-1 px-1 touch-target text-[11px] xs:text-[12px] font-semibold tracking-tight transition active:scale-95 text-slate-500 dark:text-slate-400 hover:text-indigo-500">
                <svg class="w-5 h-5 shrink-0 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"/>
                </svg>
                <span class="truncate max-w-[56px] xs:max-w-none">Web</span>
            </a>

            <!-- 2. Kios Tamu -->
            <a href="{{ route('guests.kiosk') }}" target="_blank" class="flex-1 min-w-0 flex flex-col items-center justify-center gap-0.5 py-1 px-1 touch-target text-[11px] xs:text-[12px] font-semibold tracking-tight transition active:scale-95 text-slate-500 dark:text-slate-400 hover:text-indigo-500">
                <svg class="w-5 h-5 text-teal-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                </svg>
                <span class="truncate max-w-[56px] xs:max-w-none">Kios Tamu</span>
            </a>

            <!-- CENTER FAB: Bel Sekolah Terpadu (Akses Langsung Tanpa Login) -->
            <a href="{{ route('school_bell.index') }}" class="flex-1 min-w-0 flex flex-col items-center justify-center -mt-5 group" title="Bel Sekolah Digital">
                <div class="nav-fab-btn w-12 h-12 rounded-full bg-gradient-to-tr from-amber-500 to-amber-400 text-slate-950 flex items-center justify-center shadow-lg shadow-amber-500/35 border-3 border-white dark:border-slate-900 group-hover:scale-105 transition-transform">
                    <svg class="w-5.5 h-5.5 text-slate-950" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                    </svg>
                </div>
                <span class="text-[11px] font-extrabold text-amber-600 dark:text-amber-400 -mt-1 truncate">Bel Sekolah</span>
            </a>

            <!-- 4. Masuk Akun -->
            <a href="{{ route('login') }}" class="flex-1 min-w-0 flex flex-col items-center justify-center gap-0.5 py-1 px-1 touch-target text-[11px] xs:text-[12px] font-semibold tracking-tight transition active:scale-95 text-slate-500 dark:text-slate-400 hover:text-indigo-500">
                <svg class="w-5 h-5 text-indigo-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"/>
                </svg>
                <span class="truncate max-w-[56px] xs:max-w-none">Masuk</span>
            </a>
        @else
            <!-- Default / Fallback Role (Orang Tua / Wali): Riwayat Presensi -->
            <a href="{{ route('attendance.history') }}" class="flex-1 min-w-0 flex flex-col items-center justify-center gap-0.5 py-1 px-1 touch-target text-[11px] xs:text-[12px] font-semibold tracking-tight transition active:scale-95 {{ request()->routeIs('attendance.history*') ? 'text-indigo-600 dark:text-indigo-400 font-extrabold bg-indigo-50/80 dark:bg-indigo-950/60 rounded-xl' : 'text-slate-500 dark:text-slate-400 hover:text-indigo-500' }}">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span class="truncate max-w-[56px] xs:max-w-none">Riwayat</span>
            </a>

            <!-- CENTER FAB: Presensi Utama -->
            <button type="button" onclick="openPresensiModal(event)" class="flex-1 min-w-0 flex flex-col items-center justify-center -mt-5 group cursor-pointer" title="Pusat Presensi & Perizinan">
                <div class="nav-fab-btn w-12 h-12 rounded-full bg-gradient-to-tr from-indigo-600 to-emerald-500 text-white flex items-center justify-center shadow-lg shadow-indigo-600/35 border-3 border-white dark:border-slate-900 group-hover:scale-105 transition-transform">
                    <svg class="w-5.5 h-5.5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                    </svg>
                </div>
                <span class="text-[11px] font-extrabold text-indigo-600 dark:text-indigo-400 -mt-1 truncate">Presensi</span>
            </button>

            <!-- Prestasi / Pencapaian Siswa -->
            <a href="{{ route('achievements.index') }}" class="flex-1 min-w-0 flex flex-col items-center justify-center gap-0.5 py-1 px-1 touch-target text-[11px] xs:text-[12px] font-semibold tracking-tight transition active:scale-95 {{ request()->routeIs('achievements.*') ? 'text-indigo-600 dark:text-indigo-400 font-extrabold bg-indigo-50/80 dark:bg-indigo-950/60 rounded-xl' : 'text-slate-500 dark:text-slate-400 hover:text-indigo-500' }}">
                <svg class="w-5 h-5 text-amber-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"/>
                </svg>
                <span class="truncate max-w-[56px] xs:max-w-none">Prestasi</span>
            </a>
        @endif

        <!-- 5. Buka Menu Drawer Lengkap (One-Thumb Reach) -->
        <button type="button" onclick="toggleMobileDrawer(true)" aria-label="Buka Menu Lengkap" class="flex-1 min-w-0 flex flex-col items-center justify-center gap-0.5 py-1 px-1 touch-target text-[11px] xs:text-[12px] font-semibold tracking-tight text-slate-500 dark:text-slate-400 hover:text-indigo-600 dark:hover:text-indigo-400 transition active:scale-95 cursor-pointer">
            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h7"/>
            </svg>
            <span class="truncate max-w-[56px] xs:max-w-none">Menu</span>
        </button>
    </nav>

    <!-- Global Scripts: Theme Toggle, Desktop Sidebar Toggle, Mobile Drawer, Keyboard navigation, Scroll to Top -->
    <script>
        // Sidebar & Mobile Drawer Accordion Menu Toggle Controller
        function toggleSidebarMenu(menuId, chevronId) {
            const menu = document.getElementById(menuId);
            const chevron = document.getElementById(chevronId);
            if (!menu) return;

            const sidebar = document.getElementById('desktop-sidebar');
            // Auto-expand compact desktop sidebar when clicking a submenu group so labels and nested links are never clipped
            if (sidebar && sidebar.classList.contains('is-compact') && menu.closest('#desktop-sidebar')) {
                toggleDesktopSidebar(false);
                menu.classList.remove('hidden');
                if (chevron) chevron.classList.add('rotate-180');
                return;
            }

            const isHidden = menu.classList.contains('hidden');
            if (isHidden) {
                menu.classList.remove('hidden');
                if (chevron) chevron.classList.add('rotate-180');
            } else {
                menu.classList.add('hidden');
                if (chevron) chevron.classList.remove('rotate-180');
            }
        }

        // Desktop Sidebar Collapse Controller (Responsive compact icon mode)
        function toggleDesktopSidebar(forceCollapse) {
            const sidebar = document.getElementById('desktop-sidebar');
            const toggleIcon = document.getElementById('sidebar-toggle-icon');
            if (!sidebar) return;

            let isCompact;
            if (typeof forceCollapse === 'boolean') {
                isCompact = forceCollapse;
            } else {
                isCompact = !sidebar.classList.contains('is-compact');
            }

            if (isCompact) {
                sidebar.classList.add('is-compact');
                try { if (typeof localStorage !== 'undefined') localStorage.setItem('sidebar-collapsed', 'true'); } catch (e) {}
                if (toggleIcon) toggleIcon.style.transform = 'rotate(180deg)';
            } else {
                sidebar.classList.remove('is-compact');
                try { if (typeof localStorage !== 'undefined') localStorage.setItem('sidebar-collapsed', 'false'); } catch (e) {}
                if (toggleIcon) toggleIcon.style.transform = 'rotate(0deg)';
            }

            if (typeof adjustHeaderLayout === 'function') {
                setTimeout(adjustHeaderLayout, 320);
            }
        }

        // Keyboard Shortcut Ctrl+B or Cmd+B to toggle sidebar
        document.addEventListener('keydown', function (e) {
            if ((e.ctrlKey || e.metaKey) && e.key && e.key.toLowerCase() === 'b') {
                e.preventDefault();
                toggleDesktopSidebar();
            }
        });

        // Restore desktop sidebar state on page load
        try {
            if (typeof localStorage !== 'undefined' && localStorage.getItem('sidebar-collapsed') === 'true') {
                toggleDesktopSidebar(true);
            }
        } catch (e) {}

        // Mobile Drawer Controller (Multi-Engine & Older Chrome / WebView Compatible)
        function toggleMobileDrawer(open) {
            const drawer = document.getElementById('mobile-drawer');
            const backdrop = document.getElementById('mobile-drawer-backdrop');
            const trigger = document.getElementById('mobile-drawer-trigger');
            if (!drawer) return;

            const shouldOpen = typeof open === 'boolean' ? open : drawer.classList.contains('-translate-x-full');

            if (shouldOpen) {
                drawer.classList.remove('-translate-x-full');
                drawer.classList.add('is-open');
                drawer.style.transform = 'translateX(0)';
                drawer.style.webkitTransform = 'translateX(0)';
                if (backdrop) {
                    backdrop.classList.remove('hidden');
                    backdrop.style.display = 'block';
                }
                if (trigger) trigger.setAttribute('aria-expanded', 'true');
                document.body.classList.add('overflow-hidden');
            } else {
                drawer.classList.add('-translate-x-full');
                drawer.classList.remove('is-open');
                drawer.style.transform = 'translateX(-100%)';
                drawer.style.webkitTransform = 'translateX(-100%)';
                if (backdrop) {
                    backdrop.classList.add('hidden');
                    backdrop.style.display = 'none';
                }
                if (trigger) {
                    trigger.setAttribute('aria-expanded', 'false');
                    if (document.activeElement && drawer.contains(document.activeElement)) {
                        trigger.focus();
                    }
                }
                document.body.classList.remove('overflow-hidden');
            }
        }

        // Close drawer with Escape key
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                toggleMobileDrawer(false);
            }
        });

        // Touch swipe-to-close gesture on mobile drawer (Ergonomic & Scroll-Aware)
        (function() {
            let touchStartX = 0;
            let touchStartY = 0;
            let touchCurrentX = 0;
            let touchCurrentY = 0;
            const drawerEl = document.getElementById('mobile-drawer');

            if (drawerEl) {
                drawerEl.addEventListener('touchstart', function(e) {
                    if (e.touches && e.touches.length > 0) {
                        touchStartX = e.touches[0].clientX;
                        touchStartY = e.touches[0].clientY;
                        touchCurrentX = touchStartX;
                        touchCurrentY = touchStartY;
                    }
                }, { passive: true });

                drawerEl.addEventListener('touchmove', function(e) {
                    if (e.touches && e.touches.length > 0) {
                        touchCurrentX = e.touches[0].clientX;
                        touchCurrentY = e.touches[0].clientY;
                    }
                }, { passive: true });

                drawerEl.addEventListener('touchend', function() {
                    const diffX = touchStartX - touchCurrentX;
                    const diffY = Math.abs(touchStartY - touchCurrentY);
                    // Only close on intentional horizontal left swipe (> 80px) and NOT during vertical menu scrolling
                    if (diffX > 80 && diffX > diffY * 1.8 && touchCurrentX !== 0) {
                        toggleMobileDrawer(false);
                    }
                    touchStartX = 0;
                    touchStartY = 0;
                    touchCurrentX = 0;
                    touchCurrentY = 0;
                });
            }
        })();

        // Notification Dropdown Controller
        function toggleNotificationDropdown(e) {
            if (e) e.stopPropagation();
            const dd = document.getElementById('notification-dropdown');
            if (dd) {
                dd.classList.toggle('hidden');
                if (!dd.classList.contains('hidden') && window.clampPopoverToViewport) {
                    requestAnimationFrame(() => window.clampPopoverToViewport(dd));
                }
            }
        }

        // Global Viewport Edge-Clamping Engine for Clicked Submenus, Dropdowns & Inline Form Popovers
        window.clampPopoverToViewport = function(el) {
            if (!el || el.classList.contains('hidden')) return;
            const cs = window.getComputedStyle(el);
            if (cs.display === 'none' || cs.visibility === 'hidden') return;
            if (cs.position !== 'absolute' && cs.position !== 'fixed') return;

            el.style.transform = '';
            const pad = 8;
            const vw = window.innerWidth || document.documentElement.clientWidth;
            const vh = window.innerHeight || document.documentElement.clientHeight;
            el.style.maxWidth = Math.max(220, vw - pad * 2) + 'px';

            const rect = el.getBoundingClientRect();
            if (!rect.width && !rect.height) return;

            let shiftX = 0;
            if (rect.left < pad) {
                shiftX = pad - rect.left;
            } else if (rect.right > vw - pad) {
                shiftX = (vw - pad) - rect.right;
            }
            if (Math.abs(shiftX) > 1) {
                el.style.transform = `translateX(${Math.round(shiftX)}px)`;
            }

            if (rect.bottom > vh - pad && rect.top > vh * 0.45) {
                const availBelow = Math.max(160, vh - rect.top - pad);
                el.style.maxHeight = availBelow + 'px';
                el.style.overflowY = 'auto';
            } else if (rect.top < pad) {
                const availAbove = Math.max(160, vh - pad * 2);
                el.style.maxHeight = availAbove + 'px';
                el.style.overflowY = 'auto';
            }
        };

        window.clampAllVisiblePopovers = function() {
            const candidates = document.querySelectorAll('[data-responsive-popover], .responsive-popover, .dropdown-menu, #notification-dropdown, [id$="-dropdown"], [id$="-dropdown-menu"], #attach-menu');
            candidates.forEach((el) => window.clampPopoverToViewport(el));
        };

        document.addEventListener('click', function() {
            requestAnimationFrame(window.clampAllVisiblePopovers);
        }, true);
        window.addEventListener('resize', window.clampAllVisiblePopovers, { passive: true });
        window.addEventListener('orientationchange', function() {
            setTimeout(window.clampAllVisiblePopovers, 120);
        }, { passive: true });

        document.addEventListener('click', function(e) {
            const bellContainer = document.getElementById('notification-bell-container');
            const dd = document.getElementById('notification-dropdown');
            if (dd && !dd.classList.contains('hidden')) {
                if (bellContainer && !bellContainer.contains(e.target)) {
                    dd.classList.add('hidden');
                }
            }
        });

        // Theme Toggle Controller
        function updateThemeIcons(isDark) {
            const sunIcon = document.getElementById('theme-icon-sun');
            const moonIcon = document.getElementById('theme-icon-moon');
            if (!sunIcon || !moonIcon) return;

            if (isDark) {
                sunIcon.classList.remove('hidden');
                moonIcon.classList.add('hidden');
            } else {
                sunIcon.classList.add('hidden');
                moonIcon.classList.remove('hidden');
            }
        }

        function toggleTheme() {
            const isDark = document.documentElement.classList.toggle('dark');
            try {
                if (typeof localStorage !== 'undefined') {
                    localStorage.setItem('color-theme', isDark ? 'dark' : 'light');
                }
            } catch (e) {}
            updateThemeIcons(isDark);
        }

        // Fullscreen Toggle Controller for Widescreen/Kiosk/Laptop Displays
        function toggleAppFullscreen() {
            const expandIcon = document.getElementById('fullscreen-icon-expand');
            const compressIcon = document.getElementById('fullscreen-icon-compress');
            if (!document.fullscreenElement) {
                document.documentElement.requestFullscreen().catch(() => {});
                if (expandIcon && compressIcon) {
                    expandIcon.classList.add('hidden');
                    compressIcon.classList.remove('hidden');
                }
            } else {
                if (document.exitFullscreen) {
                    document.exitFullscreen().catch(() => {});
                }
                if (expandIcon && compressIcon) {
                    expandIcon.classList.remove('hidden');
                    compressIcon.classList.add('hidden');
                }
            }
        }

        // =========================================================================
        // ADAPTIVE DEVICE AUTO-SCALING & HEADER ANTI-CLIPPING ENGINE
        // Mengadopsi fitur skala otomatis Kios TV ('Auto') agar antarmuka proporsional di semua perangkat:
        // Mobile, Tablet/iPad, Laptop, Desktop, Smart TV/Android TV, Kiosk & Proyektor (Landscape/Portrait).
        // =========================================================================
        let appDisplayZoomMode = 'auto';
        try {
            if (typeof localStorage !== 'undefined') {
                appDisplayZoomMode = localStorage.getItem('app_display_zoom_mode') || 'auto';
            }
        } catch (e) {}

        function adjustHeaderLayout() {
            const header = document.querySelector('header.app-header');
            if (!header) return;
            header.removeAttribute('data-header-compact');
            header.removeAttribute('data-header-tight');
            header.removeAttribute('data-hide-clock');
            header.removeAttribute('data-hide-breadcrumb');
            if ((window.innerWidth || document.documentElement.clientWidth) < 1024) {
                return;
            }

            const left = header.querySelector('.app-header-left');
            const actions = header.querySelector('.app-header-actions');
            const bellCluster = header.querySelector('.app-header-end-cluster');
            if (!left || !actions) return;

            const breadcrumb = left.querySelector('.app-header-breadcrumb');
            const clock = left.querySelector('.app-header-clock');
            const isVisible = (el) => {
                if (!el || el.offsetParent === null) return false;
                const r = el.getBoundingClientRect();
                return r.height > 0 && r.width > 0;
            };

            const isOverflowOrWrapped = () => {
                const hr = header.getBoundingClientRect();
                const lr = left.getBoundingClientRect();
                const ar = actions.getBoundingClientRect();
                const visibleActions = Array.from(actions.children).filter(isVisible);
                const firstAction = visibleActions.length > 0 ? visibleActions[0].getBoundingClientRect() : null;
                const lastRect = (bellCluster && bellCluster.offsetParent !== null)
                    ? bellCluster.getBoundingClientRect()
                    : (visibleActions.length > 0 ? visibleActions[visibleActions.length - 1].getBoundingClientRect() : null);
                const actionsWrapped = firstAction && lastRect && (lastRect.top > firstAction.bottom - 2);
                const headerWrapped = lr.height > 0 && ar.top > lr.bottom - 2;
                return header.scrollWidth > header.clientWidth + 2
                    || ar.right > hr.right + 2
                    || lr.right > ar.left + 2
                    || actionsWrapped
                    || headerWrapped;
            };

            const isLeftSqueezed = () => {
                if (left.scrollWidth > left.clientWidth + 2) return true;
                if (isVisible(breadcrumb)) {
                    const br = breadcrumb.getBoundingClientRect();
                    if (br.width < 110 || breadcrumb.scrollWidth > breadcrumb.clientWidth + 2) {
                        return true;
                    }
                    if (isVisible(clock)) {
                        const cr = clock.getBoundingClientRect();
                        if (br.right > cr.left - 4) {
                            return true;
                        }
                    }
                }
                return false;
            };

            if (isOverflowOrWrapped()) {
                header.setAttribute('data-header-compact', 'true');
                if (isOverflowOrWrapped()) {
                    header.setAttribute('data-header-tight', 'true');
                }
            }

            if (isLeftSqueezed() || isOverflowOrWrapped()) {
                header.setAttribute('data-hide-clock', 'true');
                if (isLeftSqueezed() || isOverflowOrWrapped()) {
                    header.setAttribute('data-hide-breadcrumb', 'true');
                }
            }
        }

        (function bindHeaderResizeObserver() {
            const header = document.querySelector('header.app-header');
            if (header && typeof ResizeObserver === 'function') {
                new ResizeObserver(() => adjustHeaderLayout()).observe(header);
            }
            if (document.fonts && document.fonts.ready) {
                document.fonts.ready.then(() => adjustHeaderLayout()).catch(() => {});
            }
        })();

        function applyAppAutoScaling() {
            const vw = window.innerWidth || document.documentElement.clientWidth || 1280;
            const vh = window.innerHeight || document.documentElement.clientHeight || 800;
            const isFs = !!document.fullscreenElement;
            let scale = 1.0;

            if (appDisplayZoomMode === 'auto') {
                if (vw < 380) {
                    scale = 0.875;
                } else if (vw < 640) {
                    scale = 0.935;
                } else if (vw < 1024) {
                    scale = (vh <= 540 && vw > vh) ? 0.85 : (vw < 820 ? 0.92 : 0.96);
                } else if (vw < 1440) {
                    scale = Math.max(0.86, Math.min(0.98, vw / 1460));
                } else if (vw < 1740 && !isFs) {
                    scale = 1.0;
                } else {
                    const scaleW = vw / 1660;
                    const scaleH = vh / 920;
                    scale = Math.max(1.04, Math.min(Math.min(scaleW, scaleH) * (isFs ? 1.06 : 1.0), 1.38));
                }
            } else {
                const parsed = parseFloat(appDisplayZoomMode);
                scale = Number.isFinite(parsed) && parsed >= 60 ? parsed / 100 : 1.0;
            }

            scale = Math.max(0.82, Math.min(Math.round(scale * 100) / 100, 1.4));
            document.documentElement.style.fontSize = (16 * scale).toFixed(2) + 'px';

            const label = document.getElementById('appZoomLabel');
            const zoomBtn = document.getElementById('btnAppDisplayZoom');
            const pct = Math.round(scale * 100);
            if (label) {
                label.textContent = appDisplayZoomMode === 'auto' ? 'Auto' : `${pct}%`;
            }
            if (zoomBtn) {
                zoomBtn.title = appDisplayZoomMode === 'auto'
                    ? `Skala Otomatis Aktif: ${pct}% (Klik untuk ubah: Auto / 85% / 95% / 100% / 110% / 125%)`
                    : `Skala Manual: ${pct}% (Klik untuk kembali ke Auto atau pilih ukuran lain)`;
            }

            requestAnimationFrame(adjustHeaderLayout);
        }

        function cycleAppDisplayZoom() {
            const modes = ['auto', '85', '95', '100', '110', '125'];
            const idx = modes.indexOf(appDisplayZoomMode);
            appDisplayZoomMode = modes[(idx + 1) % modes.length];
            try {
                if (typeof localStorage !== 'undefined') {
                    localStorage.setItem('app_display_zoom_mode', appDisplayZoomMode);
                }
            } catch (e) {}
            applyAppAutoScaling();
        }

        window.addEventListener('resize', applyAppAutoScaling, { passive: true });
        window.addEventListener('orientationchange', function() {
            setTimeout(applyAppAutoScaling, 140);
        }, { passive: true });

        document.addEventListener('fullscreenchange', function() {
            const expandIcon = document.getElementById('fullscreen-icon-expand');
            const compressIcon = document.getElementById('fullscreen-icon-compress');
            if (expandIcon && compressIcon) {
                if (document.fullscreenElement) {
                    expandIcon.classList.add('hidden');
                    compressIcon.classList.remove('hidden');
                } else {
                    expandIcon.classList.remove('hidden');
                    compressIcon.classList.add('hidden');
                }
            }
            setTimeout(applyAppAutoScaling, 100);
        });

        // Initialize theme icons, auto-scaling, and live clock on load
        document.addEventListener('DOMContentLoaded', function () {
            const isDark = document.documentElement.classList.contains('dark');
            updateThemeIcons(isDark);
            applyAppAutoScaling();

            // Live Digital Clock & Indonesian Date Updater
            function updateLiveHeaderClock() {
                const clockEl = document.getElementById('live-header-clock');
                const dateEl = document.getElementById('live-header-date');
                if (!clockEl && !dateEl) return;
                const now = new Date();
                if (clockEl) {
                    const hours = String(now.getHours()).padStart(2, '0');
                    const minutes = String(now.getMinutes()).padStart(2, '0');
                    const seconds = String(now.getSeconds()).padStart(2, '0');
                    clockEl.textContent = `${hours}:${minutes}:${seconds} WIB`;
                }
                if (dateEl) {
                    const days = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
                    const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
                    dateEl.textContent = `${days[now.getDay()]}, ${now.getDate()} ${months[now.getMonth()]} ${now.getFullYear()}`;
                }
            }
            updateLiveHeaderClock();
            setInterval(updateLiveHeaderClock, 1000);
        });
        setTimeout(applyAppAutoScaling, 50);

        // Floating Back to Top Button Controller
        const backToTopBtn = document.getElementById('back-to-top');
        const mainScrollArea = document.getElementById('main-scroll-area');

        function handleScroll() {
            if (!backToTopBtn) return;
            const scrollPos = mainScrollArea ? mainScrollArea.scrollTop : (window.scrollY || document.documentElement.scrollTop);
            if (scrollPos > 260) {
                backToTopBtn.classList.remove('opacity-0', 'pointer-events-none', 'translate-y-4');
                backToTopBtn.classList.add('opacity-100', 'translate-y-0');
            } else {
                backToTopBtn.classList.add('opacity-0', 'pointer-events-none', 'translate-y-4');
                backToTopBtn.classList.remove('opacity-100', 'translate-y-0');
            }
        }

        if (mainScrollArea) {
            mainScrollArea.addEventListener('scroll', handleScroll, { passive: true });
        }
        window.addEventListener('scroll', handleScroll, { passive: true });

        function scrollToTop() {
            if (mainScrollArea) {
                mainScrollArea.scrollTo({ top: 0, behavior: 'smooth' });
            }
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        // Smooth Page Navigation Transition Handler (Optimized to Prevent Mobile Chromium GPU Crash)
        document.addEventListener('click', function (e) {
            const link = e.target.closest('a[href]');
            if (!link) return;
            const href = link.getAttribute('href');
            if (!href || href.startsWith('#') || href.startsWith('javascript:') || link.target === '_blank' || link.hasAttribute('download')) {
                return;
            }

            const isMobile = window.innerWidth < 1024;
            // Close mobile drawer immediately if a link inside drawer is clicked
            if (isMobile && link.closest('#mobile-drawer')) {
                toggleMobileDrawer(false);
            }

            try {
                const targetUrl = new URL(link.href, window.location.origin);
                if (targetUrl.origin === window.location.origin && targetUrl.pathname !== window.location.pathname) {
                    const progressBar = document.getElementById('page-progress-bar');
                    if (progressBar) {
                        progressBar.style.width = '35%';
                        progressBar.classList.remove('opacity-0');
                        setTimeout(function () {
                            progressBar.style.width = '80%';
                        }, 120);
                    }
                    // NEVER trigger 2D transform on .content-area on mobile to avoid GPU texture memory overflow / white blank crash
                    if (!isMobile) {
                        const contentArea = document.querySelector('.content-area');
                        if (contentArea) {
                            contentArea.style.transition = 'opacity 0.16s ease-out';
                            contentArea.style.opacity = '0.85';
                        }
                    }
                }
            } catch (err) {}
        });

        // Restore DOM state when restored from BFCache (Back/Forward in Chrome Mobile)
        window.addEventListener('pageshow', function () {
            const progressBar = document.getElementById('page-progress-bar');
            if (progressBar) {
                progressBar.style.width = '0%';
                progressBar.classList.add('opacity-0');
            }
            const contentArea = document.querySelector('.content-area');
            if (contentArea) {
                contentArea.style.opacity = '1';
                contentArea.style.transform = 'none';
            }
            toggleMobileDrawer(false);
        });
        // Modal Pop-up Presensi & Perizinan (Saat klik tombol Presensi di Navigasi Mobile)
        function openPresensiModal(event) {
            if (event) {
                event.preventDefault();
                event.stopPropagation();
            }
            const backdrop = document.getElementById('presensi-modal-backdrop');
            const panel = document.getElementById('presensi-modal-panel');
            if (!backdrop || !panel) return;

            backdrop.classList.remove('opacity-0', 'pointer-events-none');
            backdrop.classList.add('opacity-100');
            panel.classList.remove('translate-y-full', 'sm:translate-y-4', 'sm:scale-95');
            panel.classList.add('translate-y-0', 'sm:translate-y-0', 'sm:scale-100');
            document.body.style.overflow = 'hidden';
        }

        function closePresensiModal() {
            const backdrop = document.getElementById('presensi-modal-backdrop');
            const panel = document.getElementById('presensi-modal-panel');
            if (!backdrop || !panel) return;

            backdrop.classList.remove('opacity-100');
            backdrop.classList.add('opacity-0', 'pointer-events-none');
            panel.classList.remove('translate-y-0', 'sm:translate-y-0', 'sm:scale-100');
            panel.classList.add('translate-y-full', 'sm:translate-y-4', 'sm:scale-95');
            document.body.style.overflow = '';
        }

        // Modal Pop-up Selfie Terpadu (Saat klik tombol Selfie di Bottom Nav Mobile)
        function openSelfieModal(event) {
            if (event) {
                event.preventDefault();
                event.stopPropagation();
            }
            const backdrop = document.getElementById('selfie-modal-backdrop');
            const panel = document.getElementById('selfie-modal-panel');
            if (!backdrop || !panel) return;

            backdrop.classList.remove('opacity-0', 'pointer-events-none');
            backdrop.classList.add('opacity-100');
            panel.classList.remove('translate-y-full', 'sm:translate-y-4', 'sm:scale-95');
            panel.classList.add('translate-y-0', 'sm:translate-y-0', 'sm:scale-100');
            document.body.style.overflow = 'hidden';
        }

        function closeSelfieModal() {
            const backdrop = document.getElementById('selfie-modal-backdrop');
            const panel = document.getElementById('selfie-modal-panel');
            if (!backdrop || !panel) return;

            backdrop.classList.remove('opacity-100');
            backdrop.classList.add('opacity-0', 'pointer-events-none');
            panel.classList.remove('translate-y-0', 'sm:translate-y-0', 'sm:scale-100');
            panel.classList.add('translate-y-full', 'sm:translate-y-4', 'sm:scale-95');
            document.body.style.overflow = '';
        }

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closePresensiModal();
                closeSelfieModal();
            }
        });
    </script>

    <!-- Universal Searchable Select for Students & Teachers across SIS-SMA1LE -->
    <script src="{{ asset('js/searchable-select.js') }}"></script>

    <!-- ========================================================
         MODAL POP-UP MENU PRESENSI & PERIZINAN TERPADU
         (Pilihan modul presensi & perizinan saat klik Presensi di Bottom Nav)
         ======================================================== -->
    <div id="presensi-modal-backdrop"
         class="fixed inset-0 z-50 bg-slate-950/70 backdrop-blur-xs flex items-end sm:items-center justify-center p-0 sm:p-4 opacity-0 pointer-events-none transition-all duration-300"
         onclick="if(event.target === this) closePresensiModal()">
        
        <div id="presensi-modal-panel"
             class="w-full sm:max-w-md bg-white dark:bg-slate-900 border-t sm:border border-slate-200 dark:border-slate-800 rounded-t-3xl sm:rounded-3xl shadow-2xl overflow-hidden transform translate-y-full sm:translate-y-4 sm:scale-95 transition-all duration-300 max-h-[90vh] flex flex-col">
            
            <!-- Handle Drag Indicator untuk Mobile Bottom Sheet -->
            <div class="pt-3 pb-1 flex justify-center sm:hidden">
                <div class="w-12 h-1.5 rounded-full bg-slate-300 dark:bg-slate-700"></div>
            </div>

            <!-- Modal Header -->
            <div class="p-4 sm:p-5 border-b border-slate-100 dark:border-slate-800/80 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-2xl bg-gradient-to-tr from-indigo-600 to-emerald-500 text-white flex items-center justify-center shadow-md shadow-indigo-500/20">
                        <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-sm font-extrabold text-slate-900 dark:text-white">Layanan Presensi & Perizinan</h3>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">Pilih modul presensi atau perizinan siswa</p>
                    </div>
                </div>
                <button type="button"
                        onclick="closePresensiModal()"
                        class="p-2 rounded-xl text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 transition"
                        title="Tutup Menu">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <!-- Modal Content Menu Options -->
            <div class="p-3 sm:p-4 overflow-y-auto space-y-2.5 flex-1">
                <!-- 1. Akses Cepat -->
                <div class="p-3 rounded-2xl bg-gradient-to-br from-indigo-50/90 to-emerald-50/70 dark:from-indigo-950/40 dark:to-emerald-950/30 border border-indigo-200/80 dark:border-indigo-800/60">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-[11px] font-black uppercase tracking-wider text-indigo-700 dark:text-indigo-300 flex items-center gap-1.5">
                            <span>⚡</span>
                            <span>Akses Cepat</span>
                        </span>
                        <span class="text-[10px] font-semibold text-slate-500 dark:text-slate-400">1-Klik Layanan Piket &amp; Kelas</span>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <a href="{{ route('attendance.qr.scanner') }}"
                           class="flex items-center gap-2 p-2.5 rounded-xl bg-white dark:bg-slate-900/80 hover:bg-indigo-50 dark:hover:bg-slate-800 border border-indigo-100 dark:border-slate-700 text-xs font-bold text-slate-800 dark:text-slate-100 transition">
                            <span class="text-sm">📷</span>
                            <span class="truncate">Scan QR Siswa</span>
                        </a>
                        <a href="{{ route('attendance.qr.session') }}"
                           class="flex items-center gap-2 p-2.5 rounded-xl bg-white dark:bg-slate-900/80 hover:bg-amber-50 dark:hover:bg-slate-800 border border-indigo-100 dark:border-slate-700 text-xs font-bold text-slate-800 dark:text-slate-100 transition">
                            <span class="text-sm">📲</span>
                            <span class="truncate">Buka QR Sesi</span>
                        </a>
                        <a href="{{ route('attendance.leaves.index') }}"
                           class="flex items-center gap-2 p-2.5 rounded-xl bg-white dark:bg-slate-900/80 hover:bg-emerald-50 dark:hover:bg-slate-800 border border-indigo-100 dark:border-slate-700 text-xs font-bold text-slate-800 dark:text-slate-100 transition">
                            <span class="text-sm">📝</span>
                            <span class="truncate">Ajuan Izin/Sakit</span>
                        </a>
                        @if(Auth::user()?->canRecordAttendanceManual())
                            <a href="{{ route('attendance.manual') }}"
                               class="flex items-center gap-2 p-2.5 rounded-xl bg-white dark:bg-slate-900/80 hover:bg-teal-50 dark:hover:bg-slate-800 border border-indigo-100 dark:border-slate-700 text-xs font-bold text-slate-800 dark:text-slate-100 transition">
                                <span class="text-sm">✍️</span>
                                <span class="truncate">Absen Manual</span>
                            </a>
                        @else
                            <a href="{{ route('attendance.picket-schedules.index') }}"
                               class="flex items-center gap-2 p-2.5 rounded-xl bg-white dark:bg-slate-900/80 hover:bg-teal-50 dark:hover:bg-slate-800 border border-indigo-100 dark:border-slate-700 text-xs font-bold text-slate-800 dark:text-slate-100 transition">
                                <span class="text-sm">🗓️</span>
                                <span class="truncate">Jadwal Piket</span>
                            </a>
                        @endif
                    </div>
                </div>

                <!-- 2. Izin Keluar Sekolah & 3. Izin Pulang Cepat -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    <a href="{{ route('attendance.school-pass.index') }}"
                       class="group p-3 rounded-2xl bg-sky-50/70 dark:bg-sky-950/30 hover:bg-sky-100 dark:hover:bg-sky-900/40 border border-sky-200/80 dark:border-sky-900/50 transition flex items-center gap-3">
                        <div class="w-9 h-9 rounded-xl bg-sky-600 text-white flex items-center justify-center shrink-0">
                            <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <h4 class="text-xs font-bold text-slate-800 dark:text-slate-100 truncate">Izin Keluar Sekolah</h4>
                            <p class="text-[10px] text-slate-500 dark:text-slate-400 truncate">Izin keluar sementara / dinas</p>
                        </div>
                    </a>

                    <a href="{{ route('attendance.early-leave.index') }}"
                       class="group p-3 rounded-2xl bg-amber-50/70 dark:bg-amber-950/30 hover:bg-amber-100 dark:hover:bg-amber-900/40 border border-amber-200/80 dark:border-amber-900/50 transition flex items-center gap-3">
                        <div class="w-9 h-9 rounded-xl bg-amber-500 text-slate-950 flex items-center justify-center shrink-0">
                            <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <h4 class="text-xs font-bold text-slate-800 dark:text-slate-100 truncate">Izin Pulang Cepat</h4>
                            <p class="text-[10px] text-slate-500 dark:text-slate-400 truncate">Sakit / keperluan mendesak</p>
                        </div>
                    </a>
                </div>

                <!-- 4. Presensi Harian -->
                <a href="{{ route('attendance.index') }}"
                   class="group flex items-center gap-3.5 p-3 rounded-2xl bg-slate-50 dark:bg-slate-800/50 hover:bg-indigo-50 dark:hover:bg-indigo-950/40 border border-slate-100 dark:border-slate-800 hover:border-indigo-200 dark:hover:border-indigo-800 transition">
                    <div class="w-10 h-10 rounded-xl bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                        </svg>
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center justify-between">
                            <h4 class="text-xs font-bold text-slate-800 dark:text-slate-100 group-hover:text-indigo-600 dark:group-hover:text-indigo-400">Presensi Harian</h4>
                            <span class="text-[10px] font-semibold text-indigo-600 dark:text-indigo-400">Utama &rarr;</span>
                        </div>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate">Presensi kehadiran masuk, pulang &amp; rekap harian siswa</p>
                    </div>
                </a>

                <!-- 5. Presensi Ekstrakurikuler -->
                <a href="{{ route('extracurricular.index') }}"
                   class="group flex items-center gap-3.5 p-3 rounded-2xl bg-slate-50 dark:bg-slate-800/50 hover:bg-purple-50 dark:hover:bg-purple-950/40 border border-slate-100 dark:border-slate-800 hover:border-purple-200 dark:hover:border-purple-800 transition">
                    <div class="w-10 h-10 rounded-xl bg-purple-500/10 text-purple-600 dark:text-purple-400 flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                        </svg>
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center justify-between">
                            <h4 class="text-xs font-bold text-slate-800 dark:text-slate-100 group-hover:text-purple-600 dark:group-hover:text-purple-400">Presensi Ekstrakurikuler</h4>
                            <span class="text-[10px] font-semibold text-purple-600 dark:text-purple-400">Ekskul &rarr;</span>
                        </div>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate">Presensi kehadiran kegiatan ekstrakurikuler &amp; klub</p>
                    </div>
                </a>

                <!-- 6. Presensi Salat Zuhur -->
                <a href="{{ route('worship.index', 'dzuhur-jumat') }}"
                   class="group flex items-center gap-3.5 p-3 rounded-2xl bg-slate-50 dark:bg-slate-800/50 hover:bg-emerald-50 dark:hover:bg-emerald-950/40 border border-slate-100 dark:border-slate-800 hover:border-emerald-200 dark:hover:border-emerald-800 transition">
                    <div class="w-10 h-10 rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/>
                        </svg>
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center justify-between">
                            <h4 class="text-xs font-bold text-slate-800 dark:text-slate-100 group-hover:text-emerald-600 dark:group-hover:text-emerald-400">Presensi Salat Zuhur</h4>
                            <span class="text-[10px] font-semibold text-emerald-600 dark:text-emerald-400">Berjamaah &rarr;</span>
                        </div>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate">Monitoring presensi ibadah Shalat Dzuhur / Jum'at berjamaah</p>
                    </div>
                </a>

                <!-- 7. Presensi Salat Duha -->
                <a href="{{ route('worship.index', 'dhuha') }}"
                   class="group flex items-center gap-3.5 p-3 rounded-2xl bg-slate-50 dark:bg-slate-800/50 hover:bg-amber-50 dark:hover:bg-amber-950/40 border border-slate-100 dark:border-slate-800 hover:border-amber-200 dark:hover:border-amber-800 transition">
                    <div class="w-10 h-10 rounded-xl bg-amber-500/10 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center justify-between">
                            <h4 class="text-xs font-bold text-slate-800 dark:text-slate-100 group-hover:text-amber-600 dark:group-hover:text-amber-400">Presensi Salat Duha</h4>
                            <span class="text-[10px] font-semibold text-amber-600 dark:text-amber-400">Sunnah Pagi &rarr;</span>
                        </div>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate">Pembiasaan ibadah Shalat Sunnah Dhuha pagi hari</p>
                    </div>
                </a>

                <!-- 8. Presensi Keputrian -->
                <a href="{{ route('worship.index', 'keputrian') }}"
                   class="group flex items-center gap-3.5 p-3 rounded-2xl bg-slate-50 dark:bg-slate-800/50 hover:bg-rose-50 dark:hover:bg-rose-950/40 border border-slate-100 dark:border-slate-800 hover:border-rose-200 dark:hover:border-rose-800 transition">
                    <div class="w-10 h-10 rounded-xl bg-rose-500/10 text-rose-600 dark:text-rose-400 flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
                        </svg>
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center justify-between">
                            <h4 class="text-xs font-bold text-slate-800 dark:text-slate-100 group-hover:text-rose-600 dark:group-hover:text-rose-400">Presensi Keputrian</h4>
                            <span class="text-[10px] font-semibold text-rose-600 dark:text-rose-400">Khusus Putri &rarr;</span>
                        </div>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate">Kajian &amp; amaliyah ibadah keputrian hari Jumat</p>
                    </div>
                </a>
            </div>

            <!-- Modal Footer -->
            <div class="p-3 bg-slate-50 dark:bg-slate-800/40 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between text-[11px] text-slate-500">
                <span>SIS-SMA1LE &bull; Presensi Terpadu</span>
                <button type="button" onclick="closePresensiModal()" class="px-3 py-1 rounded-lg bg-slate-200 dark:bg-slate-700 text-slate-700 dark:text-slate-300 font-bold hover:bg-slate-300 transition">Tutup</button>
            </div>
        </div>
    </div>

    <!-- ========================================================
         MODAL POP-UP MENU PRESENSI SELFIE TERPADU
         (Pilihan modul presensi kamera selfie saat klik Selfie di Bottom Nav)
         ======================================================== -->
    @php
        $selfieUser = Auth::user();
        $selfieStudent = $selfieUser?->student;
        $selfieIsFemale = ($selfieStudent?->gender === 'P') || ($selfieUser?->gender === 'P');
        $selfieHasExtra = false;
        if ($selfieStudent) {
            $selfieHasExtra = $selfieStudent->extracurriculars()->where('is_active', true)->exists();
        } elseif ($selfieUser?->hasAnyRole(['pembina_ekstra', 'sekretaris_ekstra', 'admin', 'super_admin'])) {
            $selfieHasExtra = true;
        }
    @endphp
    <div id="selfie-modal-backdrop"
         class="fixed inset-0 z-50 bg-slate-950/70 backdrop-blur-xs flex items-end sm:items-center justify-center p-0 sm:p-4 opacity-0 pointer-events-none transition-all duration-300"
         onclick="if(event.target === this) closeSelfieModal()">
        
        <div id="selfie-modal-panel"
             class="w-full sm:max-w-md bg-white dark:bg-slate-900 border-t sm:border border-slate-200 dark:border-slate-800 rounded-t-3xl sm:rounded-3xl shadow-2xl overflow-hidden transform translate-y-full sm:translate-y-4 sm:scale-95 transition-all duration-300 max-h-[90vh] flex flex-col">
            
            <!-- Handle Drag Indicator untuk Mobile Bottom Sheet -->
            <div class="pt-3 pb-1 flex justify-center sm:hidden">
                <div class="w-12 h-1.5 rounded-full bg-slate-300 dark:bg-slate-700"></div>
            </div>

            <!-- Modal Header -->
            <div class="p-4 sm:p-5 border-b border-slate-100 dark:border-slate-800/80 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-2xl bg-gradient-to-tr from-emerald-500 to-teal-400 text-slate-950 flex items-center justify-center shadow-md shadow-emerald-500/25">
                        <svg class="w-5.5 h-5.5 text-slate-950" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                            <circle cx="12" cy="13" r="3" stroke-width="2.2"/>
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-sm font-extrabold text-slate-900 dark:text-white">Presensi Selfie Kamera</h3>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">Pilih jenis presensi selfie yang akan dilakukan</p>
                    </div>
                </div>
                <button type="button"
                        onclick="closeSelfieModal()"
                        class="p-2 rounded-xl text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 transition"
                        title="Tutup Menu">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <!-- Modal Content Menu Options -->
            <div class="p-3 sm:p-4 overflow-y-auto space-y-2 flex-1">
                <!-- 1. Selfie Presensi Harian (Masuk & Pulang) -->
                <a href="{{ route('attendance.selfie') }}"
                   class="group flex items-center gap-3.5 p-3 rounded-2xl bg-slate-50 dark:bg-slate-800/50 hover:bg-emerald-50 dark:hover:bg-emerald-950/40 border border-slate-100 dark:border-slate-800 hover:border-emerald-200 dark:hover:border-emerald-800 transition">
                    <div class="w-10 h-10 rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                            <circle cx="12" cy="13" r="3" stroke-width="2.2"/>
                        </svg>
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center justify-between">
                            <h4 class="text-xs font-bold text-slate-800 dark:text-slate-100 group-hover:text-emerald-600 dark:group-hover:text-emerald-400">Selfie Presensi Harian</h4>
                            <span class="text-[10px] font-bold text-emerald-600 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-950 px-2 py-0.5 rounded-full">Masuk & Pulang &rarr;</span>
                        </div>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate">Presensi kehadiran masuk dan pulang sekolah dengan kamera langsung & GPS</p>
                    </div>
                </a>

                <!-- 2. Selfie Presensi Ekstra (Hanya jika masuk anggota ekstra) -->
                @if($selfieHasExtra)
                <a href="{{ route('extracurricular.index', ['tab' => 'selfie']) }}"
                   class="group flex items-center gap-3.5 p-3 rounded-2xl bg-slate-50 dark:bg-slate-800/50 hover:bg-purple-50 dark:hover:bg-purple-950/40 border border-slate-100 dark:border-slate-800 hover:border-purple-200 dark:hover:border-purple-800 transition">
                    <div class="w-10 h-10 rounded-xl bg-purple-500/10 text-purple-600 dark:text-purple-400 flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                        </svg>
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center justify-between">
                            <h4 class="text-xs font-bold text-slate-800 dark:text-slate-100 group-hover:text-purple-600 dark:group-hover:text-purple-400">Selfie Presensi Ekstra</h4>
                            <span class="text-[10px] font-bold text-purple-600 dark:text-purple-400 bg-purple-50 dark:bg-purple-950 px-2 py-0.5 rounded-full">Anggota Ekskul &rarr;</span>
                        </div>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate">Presensi kehadiran kegiatan latihan ekstrakurikuler & klub siswa</p>
                    </div>
                </a>
                @endif

                <!-- 3. Selfie Presensi Shalat Dzuhur -->
                <a href="{{ route('worship.index', ['activity' => 'dzuhur', 'tab' => 'selfie']) }}"
                   class="group flex items-center gap-3.5 p-3 rounded-2xl bg-slate-50 dark:bg-slate-800/50 hover:bg-teal-50 dark:hover:bg-teal-950/40 border border-slate-100 dark:border-slate-800 hover:border-teal-200 dark:hover:border-teal-800 transition">
                    <div class="w-10 h-10 rounded-xl bg-teal-500/10 text-teal-600 dark:text-teal-400 flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/>
                        </svg>
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center justify-between">
                            <h4 class="text-xs font-bold text-slate-800 dark:text-slate-100 group-hover:text-teal-600 dark:group-hover:text-teal-400">Selfie Presensi Shalat Dzuhur</h4>
                            <span class="text-[10px] font-bold text-teal-600 dark:text-teal-400 bg-teal-50 dark:bg-teal-950 px-2 py-0.5 rounded-full">Berjamaah &rarr;</span>
                        </div>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate">Presensi ibadah Shalat Dzuhur / Jum'at berjamaah di masjid sekolah</p>
                    </div>
                </a>

                <!-- 4. Selfie Presensi Shalat Dzuha -->
                <a href="{{ route('worship.index', ['activity' => 'dhuha', 'tab' => 'selfie']) }}"
                   class="group flex items-center gap-3.5 p-3 rounded-2xl bg-slate-50 dark:bg-slate-800/50 hover:bg-amber-50 dark:hover:bg-amber-950/40 border border-slate-100 dark:border-slate-800 hover:border-amber-200 dark:hover:border-amber-800 transition">
                    <div class="w-10 h-10 rounded-xl bg-amber-500/10 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center justify-between">
                            <h4 class="text-xs font-bold text-slate-800 dark:text-slate-100 group-hover:text-amber-600 dark:group-hover:text-amber-400">Selfie Presensi Shalat Dzuha</h4>
                            <span class="text-[10px] font-bold text-amber-600 dark:text-amber-400 bg-amber-50 dark:bg-amber-950 px-2 py-0.5 rounded-full">Sunnah Pagi &rarr;</span>
                        </div>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate">Pembiasaan ibadah Shalat Sunnah Dhuha pagi hari</p>
                    </div>
                </a>

                <!-- 5. Selfie Presensi Keputrian (Hanya jika jenis kelamin perempuan) -->
                @if($selfieIsFemale)
                <a href="{{ route('worship.index', ['activity' => 'keputrian', 'tab' => 'selfie']) }}"
                   class="group flex items-center gap-3.5 p-3 rounded-2xl bg-slate-50 dark:bg-slate-800/50 hover:bg-rose-50 dark:hover:bg-rose-950/40 border border-slate-100 dark:border-slate-800 hover:border-rose-200 dark:hover:border-rose-800 transition">
                    <div class="w-10 h-10 rounded-xl bg-rose-500/10 text-rose-600 dark:text-rose-400 flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
                        </svg>
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center justify-between">
                            <h4 class="text-xs font-bold text-slate-800 dark:text-slate-100 group-hover:text-rose-600 dark:group-hover:text-rose-400">Selfie Presensi Keputrian</h4>
                            <span class="text-[10px] font-bold text-rose-600 dark:text-rose-400 bg-rose-50 dark:bg-rose-950 px-2 py-0.5 rounded-full">Khusus Putri &rarr;</span>
                        </div>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate">Kajian & amaliyah ibadah keputrian siswi hari Jumat</p>
                    </div>
                </a>
                @endif
            </div>

            <!-- Modal Footer -->
            <div class="p-3 bg-slate-50 dark:bg-slate-800/40 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between text-[11px] text-slate-500">
                <span>SIS-SMA1LE &bull; Presensi Kamera Selfie</span>
                <button type="button" onclick="closeSelfieModal()" class="px-3 py-1 rounded-lg bg-slate-200 dark:bg-slate-700 text-slate-700 dark:text-slate-300 font-bold hover:bg-slate-300 transition">Tutup</button>
            </div>
        </div>
    </div>

    @stack('modals')
    @stack('scripts')
</body>
</html>
