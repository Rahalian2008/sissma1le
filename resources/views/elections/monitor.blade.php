<!DOCTYPE html>
<html lang="id" class="dark h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Monitor Real-Time Pemilihan - {{ $selectedElection?->title ?? 'E-Voting' }} | {{ $schoolName }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800;900&family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&family=JetBrains+Mono:wght@500;700;800&display=swap" rel="stylesheet">
    <link rel="icon" type="image/png" href="{{ $school->logo_url ?? asset('images/logo.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script>
        if (localStorage.getItem('monitor_theme') === 'light') {
            document.documentElement.classList.remove('dark');
            document.documentElement.classList.add('light');
        } else {
            document.documentElement.classList.add('dark');
            document.documentElement.classList.remove('light');
        }
    </script>
    <script defer src="{{ asset('js/alpine.min.js') }}"></script>
    <style>
        html, body {
            margin: 0;
            padding: 0;
            max-width: 100%;
            overflow-x: hidden;
            box-sizing: border-box;
            font-family: 'Outfit', 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
            background-color: #040711;
            color: #f1f5f9;
        }
        *, *::before, *::after {
            box-sizing: border-box;
        }
        .btn-monitor-booth {
            background: linear-gradient(135deg, #10b981 0%, #14b8a6 100%);
            color: #020617 !important;
        }
        .btn-monitor-booth:hover {
            background: linear-gradient(135deg, #34d399 0%, #2dd4bf 100%);
        }
        .monitor-brand-name {
            max-width: 150px;
        }
        @media (min-width: 1280px) {
            .monitor-brand-name { max-width: 240px; }
        }
        .monitor-header-select {
            width: 135px;
        }
        @media (min-width: 640px) {
            .monitor-header-select { width: 170px; }
        }
        .monitor-photo-frame {
            width: 6rem;
            height: 8rem;
        }
        @media (min-width: 640px) {
            .monitor-photo-frame { width: 7.25rem; height: 9.5rem; }
        }
        @media (min-width: 1280px) {
            .monitor-photo-frame { width: 8.25rem; height: 10.75rem; }
        }
        .font-mono { font-family: 'JetBrains Mono', monospace; }
        [x-cloak] { display: none !important; }
        .glass-panel {
            background: rgba(12, 18, 34, 0.86);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border-color: rgba(255, 255, 255, 0.08);
        }
        .glass-card {
            background: rgba(15, 23, 42, 0.72);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.08);
        }
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }

        @keyframes monitorSlideUp {
            0% { opacity: 0.2; transform: translateY(28px); }
            100% { opacity: 1; transform: translateY(0); }
        }
        .monitor-slide-active {
            animation: monitorSlideUp 0.45s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }

        @keyframes tickerMove {
            0% { transform: translateX(100%); }
            100% { transform: translateX(-100%); }
        }
        .animate-ticker-marquee {
            display: inline-block;
            white-space: nowrap;
            animation: tickerMove 65s linear infinite;
        }
        .animate-ticker-marquee:hover { animation-play-state: paused; }

        /* Light mode adjustments matching Kiosk TV */
        html.light, html.light body {
            background-color: #f1f5f9 !important;
            color: #0f172a !important;
        }
        html.light .glass-panel {
            background: rgba(255, 255, 255, 0.94) !important;
            border-color: rgba(15, 23, 42, 0.08) !important;
        }
        html.light .glass-card,
        html.light .monitor-panel {
            background: rgba(255, 255, 255, 0.95) !important;
            border-color: rgba(15, 23, 42, 0.1) !important;
            color: #0f172a !important;
        }
        html.light .monitor-subcard {
            background: #f8fafc !important;
            border-color: rgba(15, 23, 42, 0.08) !important;
            color: #0f172a !important;
        }
        html.light .text-white { color: #0f172a !important; }
        html.light .text-slate-200 { color: #1e293b !important; }
        html.light .text-slate-300 { color: #334155 !important; }
        html.light .text-slate-400 { color: #64748b !important; }
        html.light .bg-slate-950\/70,
        html.light .bg-slate-950\/80,
        html.light .bg-slate-900\/90 {
            background-color: #f8fafc !important;
        }
    </style>
</head>
<body class="min-h-screen lg:h-screen lg:max-h-screen lg:overflow-hidden w-full max-w-full overflow-x-hidden flex flex-col justify-between antialiased selection:bg-teal-500 selection:text-white"
      x-data="publicMonitor({
          hasElection: {{ $selectedElection ? 'true' : 'false' }},
          liveUrl: '{{ $selectedElection ? route('public.elections.monitor.data', $selectedElection) : '' }}',
          initialAnalytics: @js($analytics),
          initialState: '{{ $selectedElection?->getEffectiveState() ?? 'draft' }}',
          initialStatusLabel: '{{ $selectedElection?->status_label ?? '' }}',
          startsAtIso: '{{ $selectedElection?->starts_at?->toIso8601String() ?? '' }}',
          endsAtIso: '{{ $selectedElection?->ends_at?->toIso8601String() ?? '' }}'
      })"
      @keydown.window.arrow-right="nextSlide()"
      @keydown.window.arrow-left="prevSlide()"
      @keydown.window.space.prevent="togglePlay()">

    <!-- AMBIENT GLOW BACKDROP -->
    <div class="fixed top-0 left-1/4 w-96 h-96 bg-indigo-600/10 rounded-full blur-3xl pointer-events-none z-0"></div>
    <div class="fixed bottom-0 right-1/4 w-96 h-96 bg-teal-500/10 rounded-full blur-3xl pointer-events-none z-0"></div>

    <!-- 1. COMPACT KIOSK HEADER BAR (Full-Width Identik Kiosk TV) -->
    <header class="relative z-30 h-14 w-full max-w-full shrink-0 glass-panel border-b px-2.5 sm:px-4 flex items-center justify-between gap-2 shadow-xl overflow-hidden">
        <!-- Brand Identity -->
        <div class="flex items-center gap-2 min-w-0 shrink">
            <div class="w-8 h-8 sm:w-9 sm:h-9 rounded-xl bg-gradient-to-tr from-teal-500 via-indigo-500 to-sky-400 p-0.5 shadow-md shrink-0">
                <div class="w-full h-full bg-slate-950 rounded-[10px] flex items-center justify-center overflow-hidden p-0.5">
                    @if($school->has_logo)
                        <img src="{{ $school->logo_url }}" alt="Logo" class="w-full h-full object-contain">
                    @else
                        <span class="text-xs font-black text-teal-300">S1L</span>
                    @endif
                </div>
            </div>
            <div class="min-w-0">
                <div class="flex items-center gap-1.5 min-w-0">
                    <span class="monitor-brand-name text-xs sm:text-sm font-black tracking-tight text-white uppercase truncate">{{ $schoolName }}</span>
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[9px] font-extrabold bg-emerald-500/20 text-emerald-400 border border-emerald-500/30 shrink-0">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                        <span>LIVE</span>
                    </span>
                </div>
                <p class="text-[10px] text-slate-400 hidden lg:block leading-tight truncate">Monitor Real-Time Terbuka (Sync 4 Detik)</p>
            </div>
        </div>

        <!-- Slide Navigation Pills (Kiosk TV Style) -->
        @if($selectedElection)
        <div class="hidden md:flex items-center gap-1 bg-slate-950/80 border border-white/10 rounded-xl p-1 flex-1 min-w-0 max-w-fit overflow-x-auto no-scrollbar">
            <template x-for="slide in slidesMeta" :key="slide.id">
                <button type="button" @click="goToSlide(slide.id)"
                        :class="currentSlide === slide.id ? 'bg-teal-500 text-slate-950 shadow-sm' : 'text-slate-400 hover:text-white hover:bg-white/5'"
                        class="px-2 py-1 rounded-lg font-extrabold text-[10px] transition whitespace-nowrap cursor-pointer shrink-0"
                        x-text="slide.label"></button>
            </template>
        </div>
        @endif

        <!-- Right Controls -->
        <div class="flex items-center gap-1 sm:gap-1.5 shrink-0">
            @if($elections->isNotEmpty())
            <select onchange="window.location.href = '{{ url('/pemilihan-monitor') }}/' + this.value"
                    class="monitor-header-select px-2 py-1.5 rounded-xl bg-slate-900 border border-white/15 text-[11px] font-bold text-white outline-none focus:border-teal-400 cursor-pointer truncate">
                @foreach($elections as $el)
                    <option value="{{ $el->id }}" {{ $selectedElection && $selectedElection->id === $el->id ? 'selected' : '' }}>
                        {{ $el->category_label }}: {{ \Illuminate\Support\Str::limit($el->title, 26) }}
                    </option>
                @endforeach
            </select>
            @endif

            @if($selectedElection)
            <div class="flex items-center bg-slate-950/80 border border-white/10 rounded-xl p-0.5 text-xs">
                <button type="button" @click="prevSlide()" class="p-1 rounded-lg text-slate-400 hover:text-white hover:bg-white/10 transition cursor-pointer" title="Slide Sebelumnya (Panah Kiri)">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"/></svg>
                </button>
                <button type="button" @click="togglePlay()" class="px-1.5 py-0.5 rounded-lg text-slate-300 hover:text-white hover:bg-white/10 font-bold transition flex items-center gap-1 cursor-pointer" title="Jeda / Putar Slide (Spasi)">
                    <span class="text-[10px]" x-text="slidePaused ? '▶️' : '⏸️'"></span>
                    <span class="font-mono text-[10px] text-teal-300" x-text="slideCountdown + 's'"></span>
                </button>
                <button type="button" @click="nextSlide()" class="p-1 rounded-lg text-slate-400 hover:text-white hover:bg-white/10 transition cursor-pointer" title="Slide Berikutnya (Panah Kanan)">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
                </button>
            </div>
            @endif

            <a href="{{ route('public.elections.booth', $selectedElection) }}"
               class="px-2 py-1.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-black text-[11px] transition shadow-sm flex items-center gap-1 whitespace-nowrap">
                <span>🗳️</span>
                <span class="hidden sm:inline">Bilik</span>
            </a>

            <button type="button" @click="toggleTheme()"
                    class="p-1.5 rounded-xl bg-slate-900/90 border border-white/10 hover:border-teal-500/50 text-slate-300 hover:text-white transition cursor-pointer"
                    title="Ganti Tema (Gelap / Terang)">
                <span class="text-xs" x-text="isLightTheme ? '☀️' : '🌙'"></span>
            </button>

            <button type="button" @click="cycleZoom()"
                    class="px-1.5 py-1.5 rounded-xl bg-slate-900/90 border border-white/10 hover:border-teal-500/50 text-slate-300 hover:text-white transition flex items-center gap-1 cursor-pointer"
                    title="Skala Tampilan Layar TV / Laptop">
                <span class="text-xs">📺</span>
                <span class="font-mono text-[10px] font-bold text-teal-300" x-text="zoomLabel"></span>
            </button>

            <button type="button" onclick="toggleFullscreenMonitor()"
                    class="p-1.5 rounded-xl bg-slate-900/90 border border-white/10 hover:border-teal-500/50 text-slate-300 hover:text-white transition cursor-pointer"
                    title="Layar Penuh (F11)">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4"/>
                </svg>
            </button>

            <!-- Live Clock -->
            <div class="bg-slate-950/90 border border-indigo-500/30 rounded-xl px-2 py-1 text-right shrink-0 hidden sm:block">
                <div class="text-[11px] font-mono font-black text-teal-300 tracking-tight leading-tight whitespace-nowrap" x-text="clockText"></div>
                <div class="text-[9px] text-slate-400 font-semibold leading-tight whitespace-nowrap" x-text="dateText"></div>
            </div>
        </div>
    </header>

    <!-- 2. TOP PROGRESS BAR (Slide Timer Progress) -->
    <div class="relative z-20 w-full bg-slate-950 h-1 shrink-0 overflow-hidden">
        <div class="h-full bg-gradient-to-r from-teal-400 via-indigo-500 to-emerald-400 transition-all duration-300 ease-linear"
             :style="'width:' + slideProgressPct + '%'"></div>
    </div>

    <!-- 3. MAIN VIEWPORT (Full-Width & Full-Height Edge-to-Edge Like Kiosk TV) -->
    <main class="relative z-10 flex-1 min-h-0 min-w-0 w-full max-w-full overflow-x-hidden overflow-y-auto lg:overflow-hidden p-3 sm:p-4 lg:p-5 flex flex-col">
        @if(! $selectedElection)
            <div class="flex-1 min-h-0 min-w-0 w-full max-w-full flex flex-col justify-between gap-3.5 monitor-slide-active">
                <!-- Standby Hero Banner -->
                <div class="glass-card monitor-panel rounded-3xl p-5 sm:p-6 border border-indigo-500/30 bg-gradient-to-r from-slate-900/95 via-indigo-950/90 to-slate-900/95 shadow-2xl flex flex-col lg:flex-row lg:items-center justify-between gap-5 shrink-0 min-w-0">
                    <div class="space-y-2 flex-1 min-w-0">
                        <div class="inline-flex flex-wrap items-center gap-2">
                            <span class="px-3 py-1 rounded-full text-[11px] font-black uppercase tracking-wider bg-emerald-500/20 text-emerald-300 border border-emerald-400/30 flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                                MODE STANDBY &bull; MENUNGGU AGENDA PEMILIHAN
                            </span>
                            <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-indigo-500/20 text-indigo-200 border border-indigo-400/30">
                                LUBER &bull; JURDIL &bull; TERENKRIPSI SHA-256
                            </span>
                        </div>
                        <h1 class="text-xl sm:text-3xl font-black tracking-tight text-white">
                            Layar Monitor Real-Time E-Voting {{ $schoolName }}
                        </h1>
                        <p class="text-xs sm:text-sm text-slate-300 leading-relaxed max-w-4xl">
                            Belum ada agenda pemilihan yang dibuat/diaktifkan pada database saat ini. Begitu Panitia Kesiswaan atau Pembina Ekstrakurikuler menambahkan agenda di menu <strong>E-VOTING</strong>, monitor ini otomatis menayangkan perolehan suara secara real-time tiap 4 detik.
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                        <a href="{{ route('public.elections.booth') }}"
                           class="btn-monitor-booth px-4 py-2.5 rounded-xl font-black text-xs sm:text-sm shadow-lg shadow-emerald-500/25 transition flex items-center gap-2">
                            <span>🗳️</span>
                            <span>Buka Bilik Suara (NISN/NIP/DPTb)</span>
                        </a>
                        <a href="{{ route('elections.index') }}"
                           class="px-4 py-2.5 rounded-xl bg-white/10 hover:bg-white/20 text-white border border-white/15 font-bold text-xs sm:text-sm transition flex items-center gap-2">
                            <span>⚙️</span>
                            <span>Kelola / Buat Pemilihan</span>
                        </a>
                        <a href="{{ route('portal.select') }}"
                           class="px-3.5 py-2.5 rounded-xl bg-slate-800/90 hover:bg-slate-700 text-slate-200 border border-white/10 font-bold text-xs transition flex items-center gap-1.5">
                            <span>🏠</span>
                            <span>Portal</span>
                        </a>
                    </div>
                </div>

                <!-- 4 Live School Readiness KPI Cards -->
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 shrink-0">
                    <div class="glass-card monitor-panel rounded-2xl p-4 sm:p-5 border border-sky-500/30 flex items-center justify-between gap-3">
                        <div>
                            <div class="text-[10.5px] font-bold uppercase tracking-wider text-sky-300">Total DPT Sekolah Siap</div>
                            <div class="text-xs text-slate-400 mt-1">Siswa + Kepsek, Guru &amp; TU</div>
                        </div>
                        <div class="text-3xl sm:text-4xl font-black text-white tabular-nums">{{ number_format($standbyStats['total_dpt'] ?? 0) }}</div>
                    </div>

                    <div class="glass-card monitor-panel rounded-2xl p-4 sm:p-5 border border-indigo-500/30 flex items-center justify-between gap-3">
                        <div>
                            <div class="text-[10.5px] font-bold uppercase tracking-wider text-indigo-300">Peserta Didik Aktif</div>
                            <div class="text-xs text-slate-400 mt-1">Tersebar di {{ $standbyStats['class_count'] ?? 0 }} Rombel</div>
                        </div>
                        <div class="text-3xl sm:text-4xl font-black text-indigo-300 tabular-nums">{{ number_format($standbyStats['student_dpt'] ?? 0) }}</div>
                    </div>

                    <div class="glass-card monitor-panel rounded-2xl p-4 sm:p-5 border border-emerald-500/30 flex items-center justify-between gap-3">
                        <div>
                            <div class="text-[10.5px] font-bold uppercase tracking-wider text-emerald-300">Kepsek, Guru &amp; TU</div>
                            <div class="text-xs text-slate-400 mt-1">DPT GTK Terverifikasi</div>
                        </div>
                        <div class="text-3xl sm:text-4xl font-black text-emerald-400 tabular-nums">{{ number_format($standbyStats['ptk_dpt'] ?? 0) }}</div>
                    </div>

                    <div class="glass-card monitor-panel rounded-2xl p-4 sm:p-5 border border-amber-500/30 flex items-center justify-between gap-3">
                        <div>
                            <div class="text-[10.5px] font-bold uppercase tracking-wider text-amber-300">Ekstrakurikuler Resmi</div>
                            <div class="text-xs text-slate-400 mt-1">Siap Pemilihan Ketua Ekskul</div>
                        </div>
                        <div class="text-3xl sm:text-4xl font-black text-amber-300 tabular-nums">{{ number_format($standbyStats['extra_count'] ?? 0) }}</div>
                    </div>
                </div>

                <!-- 3 Broadcast Mode Showcase Cards -->
                <div class="flex-1 min-h-0 grid grid-cols-1 lg:grid-cols-3 gap-4 items-stretch">
                    <div class="glass-card monitor-panel rounded-3xl p-5 sm:p-6 border border-indigo-500/25 flex flex-col justify-between gap-3">
                        <div class="flex items-center justify-between">
                            <span class="w-11 h-11 rounded-2xl bg-indigo-500/20 border border-indigo-400/30 flex items-center justify-center text-2xl">🏛️</span>
                            <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase bg-indigo-500/20 text-indigo-300">Siswa + GTK</span>
                        </div>
                        <div>
                            <h3 class="text-base sm:text-lg font-black text-white">Pemilihan Ketua &amp; Wakil OSIS</h3>
                            <p class="text-xs text-slate-400 mt-1 leading-relaxed">
                                Melibatkan seluruh peserta didik aktif ({{ number_format($standbyStats['student_dpt'] ?? 0) }} siswa) serta Kepala Sekolah, Dewan Guru, dan Staf TU secara langsung maupun lewat Bilik Suara NISN/NIP.
                            </p>
                        </div>
                        <div class="pt-3 border-t border-white/10 flex items-center justify-between text-[11px] font-bold text-indigo-300">
                            <span>Anti-Duplikasi Lintas Saluran</span>
                            <span>✓ Siap Tayang</span>
                        </div>
                    </div>

                    <div class="glass-card monitor-panel rounded-3xl p-5 sm:p-6 border border-teal-500/25 flex flex-col justify-between gap-3">
                        <div class="flex items-center justify-between">
                            <span class="w-11 h-11 rounded-2xl bg-teal-500/20 border border-teal-400/30 flex items-center justify-center text-2xl">⚖️</span>
                            <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase bg-teal-500/20 text-teal-300">Multi-Slide Live</span>
                        </div>
                        <div>
                            <h3 class="text-base sm:text-lg font-black text-white">Pemilihan Ketua Umum MPK</h3>
                            <p class="text-xs text-slate-400 mt-1 leading-relaxed">
                                Dilengkapi peta partisipasi 22 rombongan belajar, rincian tingkat kelas X/XI/XII, dan mode segel suara (<em>Blind Voting</em>) bila hasil akhir ingin diumumkan serentak setelah penutupan.
                            </p>
                        </div>
                        <div class="pt-3 border-t border-white/10 flex items-center justify-between text-[11px] font-bold text-teal-300">
                            <span>Auto-Refresh Live 4 Detik</span>
                            <span>✓ Siap Tayang</span>
                        </div>
                    </div>

                    <div class="glass-card monitor-panel rounded-3xl p-5 sm:p-6 border border-amber-500/25 flex flex-col justify-between gap-3">
                        <div class="flex items-center justify-between">
                            <span class="w-11 h-11 rounded-2xl bg-amber-500/20 border border-amber-400/30 flex items-center justify-center text-2xl">🏆</span>
                            <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase bg-amber-500/20 text-amber-300">Khusus Anggota</span>
                        </div>
                        <div>
                            <h3 class="text-base sm:text-lg font-black text-white">Pemilihan Ketua Ekstrakurikuler</h3>
                            <p class="text-xs text-slate-400 mt-1 leading-relaxed">
                                Hak pilih dibatasi otomatis hanya untuk anggota terdaftar pada {{ number_format($standbyStats['extra_count'] ?? 0) }} ekstrakurikuler resmi, dan pemenang otomatis disinkronkan sebagai Ketua Ekskul.
                            </p>
                        </div>
                        <div class="pt-3 border-t border-white/10 flex items-center justify-between text-[11px] font-bold text-amber-300">
                            <span>Sinkronisasi Ketua Otomatis</span>
                            <span>✓ Siap Tayang</span>
                        </div>
                    </div>
                </div>
            </div>
        @else

            <!-- =============================================================== -->
            <!-- SLIDE 1..N: RINGKASAN DPT & PEROLEHAN SUARA REAL-TIME KANDIDAT  -->
            <!-- =============================================================== -->
            <template x-for="(candChunk, candIdx) in candidateChunks" :key="'cand-slide-' + candIdx">
                <section x-show="currentSlide === (1 + candIdx)" x-cloak
                         :class="currentSlide === (1 + candIdx) ? 'monitor-slide-active' : ''"
                         class="h-full w-full flex flex-col justify-between gap-3 overflow-hidden">
                    <!-- Slide Title Row -->
                    <div class="flex flex-wrap items-center justify-between gap-2 shrink-0 pb-2 border-b border-white/10 min-w-0 max-w-full">
                        <div class="flex items-center gap-2.5 flex-1 min-w-0">
                            <div class="w-8 h-8 rounded-xl bg-teal-500/20 text-teal-300 flex items-center justify-center font-black text-sm shrink-0"
                                 x-text="String(1 + candIdx).padStart(2, '0')"></div>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase bg-indigo-500/25 text-indigo-200 border border-indigo-400/30">
                                        {{ $selectedElection->category_label }}
                                    </span>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase border"
                                          :class="effectiveState === 'live' ? 'bg-emerald-500/20 text-emerald-300 border-emerald-400/40' : (effectiveState === 'closed' ? 'bg-amber-500/20 text-amber-300 border-amber-400/40' : 'bg-white/10 text-slate-300 border-white/15')"
                                          x-text="statusLabel"></span>
                                    <h2 class="text-sm sm:text-lg font-extrabold text-white truncate">
                                        {{ $selectedElection->title }}
                                        <span class="text-teal-300 font-bold" x-show="candidateChunks.length > 1"
                                              x-text="'(Paslon ' + (candIdx + 1) + '/' + candidateChunks.length + ')'"></span>
                                    </h2>
                                </div>
                                <p class="text-[11px] text-slate-400 truncate">Perolehan Suara Real-Time Kandidat &bull; DPT: {{ $selectedElection->scope_label }} &bull; Periode {{ $selectedElection->period_label }}</p>
                            </div>
                        </div>

                        <div class="flex items-center gap-2 shrink-0">
                            <div x-show="countdownText" x-cloak
                                 class="px-2.5 py-1 rounded-xl bg-slate-900/90 border border-teal-500/30 text-[11px] font-mono font-black text-teal-300 whitespace-nowrap">
                                ⏱️ <span x-text="countdownText"></span>
                            </div>
                            <div class="px-2.5 py-1 rounded-xl bg-slate-900/90 border border-white/10 text-[11px] font-mono text-emerald-300 whitespace-nowrap">
                                Sync: <strong x-text="analytics.updated_at"></strong>
                            </div>
                        </div>
                    </div>

                    <!-- 4 KPI Ribbon -->
                    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 shrink-0 min-w-0 max-w-full">
                        <div class="glass-card monitor-panel rounded-2xl px-4 py-2.5 flex items-center justify-between gap-2 min-w-0">
                            <div class="min-w-0">
                                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Total DPT Terdaftar</div>
                                <div class="text-[11px] text-indigo-300 mt-0.5 truncate">
                                    <span x-text="analytics.student_dpt_count"></span> Siswa
                                    <template x-if="analytics.include_ptk"><span> + <span x-text="analytics.ptk_dpt_count"></span> GTK</span></template>
                                    <template x-if="(analytics.additional_dpt_count ?? 0) > 0"><span> + <span x-text="analytics.additional_dpt_count"></span> DPTb</span></template>
                                </div>
                            </div>
                            <div class="text-2xl sm:text-3xl font-black text-white tabular-nums shrink-0" x-text="analytics.dpt_count"></div>
                        </div>

                        <div class="glass-card monitor-panel rounded-2xl px-4 py-2.5 flex items-center justify-between gap-3 border-emerald-500/30 min-w-0">
                            <div class="flex-1 min-w-0">
                                <div class="text-[10px] font-bold uppercase tracking-wider text-emerald-300">Suara Masuk Sah</div>
                                <div class="w-full h-2 rounded-full bg-slate-800 mt-2 overflow-hidden">
                                    <div class="h-full bg-gradient-to-r from-emerald-500 to-teal-400 transition-all duration-700"
                                         :style="'width:' + Math.min(100, analytics.turnout_pct) + '%'"></div>
                                </div>
                            </div>
                            <div class="text-right shrink-0">
                                <div class="text-2xl sm:text-3xl font-black text-emerald-400 tabular-nums leading-none" x-text="analytics.participations_count"></div>
                                <div class="text-xs font-extrabold text-emerald-300 tabular-nums mt-0.5" x-text="analytics.turnout_pct + '%'"></div>
                            </div>
                        </div>

                        <div class="glass-card monitor-panel rounded-2xl px-4 py-2.5 flex items-center justify-between gap-2 min-w-0">
                            <div class="min-w-0">
                                <div class="text-[10px] font-bold uppercase tracking-wider text-amber-300">Belum Memilih</div>
                                <div class="text-[11px] text-slate-400 mt-0.5 truncate">Pemilih menunggu giliran</div>
                            </div>
                            <div class="text-2xl sm:text-3xl font-black text-amber-300 tabular-nums shrink-0" x-text="analytics.remaining_voters"></div>
                        </div>

                        <div class="glass-card monitor-panel rounded-2xl px-4 py-2.5 flex items-center justify-between gap-2 min-w-0">
                            <div class="min-w-0">
                                <div class="text-[10px] font-bold uppercase tracking-wider text-sky-300">Integritas Kotak Suara</div>
                                <div class="text-xs sm:text-sm font-black text-sky-300 mt-0.5 truncate" x-text="analytics.integrity_verified ? '100% Sah & Akurat' : 'Audit Data'"></div>
                            </div>
                            <div class="text-2xl shrink-0">🛡️</div>
                        </div>
                    </div>

                    <!-- Candidates Main Stage (Full Height Stretch + Foto Kandidat) -->
                    <div class="flex-1 min-h-0 min-w-0 flex items-stretch">
                        <template x-if="publicHidden">
                            <div class="glass-card monitor-panel rounded-3xl border border-indigo-500/30 p-8 sm:p-10 text-center space-y-3 w-full flex flex-col items-center justify-center">
                                <div class="text-5xl">🔒</div>
                                <h3 class="text-xl sm:text-2xl font-black text-white">Mode Blind Voting Aktif</h3>
                                <p class="text-xs sm:text-sm text-slate-400 max-w-2xl">
                                    Perolehan suara masing-masing kandidat disegel sementara oleh panitia hingga pemungutan suara resmi ditutup. Statistik partisipasi DPT dan Peta Rombel tayang pada slide berikutnya.
                                </p>
                            </div>
                        </template>

                        <template x-if="!publicHidden && candChunk.length > 0">
                            <div class="grid gap-4 w-full h-full items-stretch min-w-0"
                                 :class="candChunk.length === 1 ? 'grid-cols-1 max-w-3xl mx-auto' : (candChunk.length === 3 ? 'grid-cols-1 md:grid-cols-3' : 'grid-cols-1 md:grid-cols-2')">
                                <template x-for="cand in candChunk" :key="cand.id">
                                    <div class="glass-card monitor-panel rounded-3xl p-4 sm:p-5 flex flex-col justify-between gap-3 border transition-all duration-500 h-full min-w-0"
                                         :class="cand.is_sole_leader ? 'bg-gradient-to-br from-amber-500/15 via-emerald-500/10 to-slate-900 border-amber-400/60 shadow-xl' : 'border-white/10'">
                                        <div class="flex items-start sm:items-center gap-4 min-w-0 flex-1">
                                            <!-- Frame Foto Resmi Kandidat + Fallback Elegan -->
                                            <div x-data="{ imgFailed: false }"
                                                 class="monitor-photo-frame relative rounded-2xl overflow-hidden border-2 shrink-0 shadow-xl bg-gradient-to-br from-indigo-900/60 via-slate-900 to-teal-900/50"
                                                 :class="cand.is_sole_leader ? 'border-amber-400/80' : 'border-indigo-400/35'">
                                                <img x-show="cand.photo_url && !imgFailed"
                                                     :src="cand.photo_url"
                                                     :alt="cand.display_name"
                                                     x-on:error="imgFailed = true"
                                                     class="w-full h-full object-cover object-top">
                                                <div x-show="!cand.photo_url || imgFailed"
                                                     class="w-full h-full flex flex-col items-center justify-center p-2 text-center select-none">
                                                    <div class="w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-indigo-500/25 border border-indigo-400/40 flex items-center justify-center font-black text-xl sm:text-2xl text-white shadow-inner"
                                                         x-text="cand.initials || cand.formatted_number"></div>
                                                    <span class="mt-2 px-2 py-0.5 rounded-full bg-white/10 text-[9px] font-bold uppercase tracking-wider text-slate-300">
                                                        Foto Paslon
                                                    </span>
                                                </div>

                                                <div class="absolute top-1.5 left-1.5 px-2 py-0.5 rounded-lg font-black text-xs sm:text-sm shadow-md"
                                                     :class="cand.is_sole_leader ? 'bg-amber-400 text-slate-950' : 'bg-indigo-600 text-white'"
                                                     x-text="cand.formatted_number"></div>
                                            </div>

                                            <!-- Info Identitas & Visi Singkat Kandidat -->
                                            <div class="min-w-0 flex-1 space-y-1.5">
                                                <div class="flex items-center gap-1.5 flex-wrap">
                                                    <span class="px-2 py-0.5 rounded-lg text-[10px] font-black uppercase tracking-wider"
                                                          :class="cand.is_sole_leader ? 'bg-amber-400/20 text-amber-300 border border-amber-400/40' : 'bg-indigo-500/20 text-indigo-300 border border-indigo-400/30'"
                                                          x-text="'NOMOR URUT ' + cand.formatted_number"></span>
                                                    <span x-show="cand.is_sole_leader"
                                                          class="px-2.5 py-0.5 rounded-full bg-amber-400 text-slate-950 text-[10px] font-black uppercase">
                                                        👑 <span x-text="effectiveState === 'closed' ? 'PEMENANG RESMI' : 'UNGGUL SEMENTARA'"></span>
                                                    </span>
                                                    <span x-show="analytics.is_tie && cand.is_leading"
                                                          class="px-2.5 py-0.5 rounded-full bg-indigo-500/30 text-indigo-200 text-[10px] font-black uppercase">
                                                        ⚖️ IMBANG
                                                    </span>
                                                </div>

                                                <div>
                                                    <h3 class="text-base sm:text-xl font-black text-white leading-snug" x-text="cand.primary_name"></h3>
                                                    <div class="text-[11px] sm:text-xs text-indigo-300 font-bold" x-show="cand.primary_class" x-text="'Ketua • ' + cand.primary_class"></div>
                                                </div>

                                                <template x-if="cand.secondary_name">
                                                    <div class="pt-1 border-t border-white/10">
                                                        <div class="text-xs sm:text-sm font-extrabold text-slate-200 leading-snug" x-text="'& ' + cand.secondary_name"></div>
                                                        <div class="text-[11px] text-teal-300 font-semibold" x-show="cand.secondary_class" x-text="'Wakil • ' + cand.secondary_class"></div>
                                                    </div>
                                                </template>

                                                <p class="text-[11px] italic text-slate-400 line-clamp-2" x-show="cand.tagline" x-text="'“' + cand.tagline + '”'"></p>
                                            </div>
                                        </div>

                                        <div class="space-y-2 pt-2.5 border-t border-white/10 shrink-0">
                                            <div class="flex items-baseline justify-between">
                                                <div class="text-2xl sm:text-4xl font-black text-white tabular-nums">
                                                    <span x-text="cand.votes"></span>
                                                    <span class="text-xs sm:text-sm font-bold text-slate-400">suara sah</span>
                                                </div>
                                                <div class="text-xl sm:text-3xl font-black text-emerald-400 tabular-nums" x-text="cand.percentage + '%'"></div>
                                            </div>
                                            <div class="w-full h-3.5 sm:h-4 rounded-full bg-slate-800 overflow-hidden">
                                                <div class="h-full rounded-full transition-all duration-700"
                                                     :class="cand.is_sole_leader ? 'bg-gradient-to-r from-amber-400 via-emerald-400 to-teal-400' : 'bg-gradient-to-r from-indigo-500 to-sky-400'"
                                                     :style="'width:' + Math.min(100, cand.percentage) + '%'"></div>
                                            </div>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </template>

                        <template x-if="!publicHidden && (!analytics.ranked_candidates || analytics.ranked_candidates.length === 0)">
                            <div class="w-full text-center text-sm text-slate-400 py-8">Belum ada kandidat terdaftar pada pemilihan ini.</div>
                        </template>
                    </div>
                </section>
            </template>

            <!-- =============================================================== -->
            <!-- SLIDE UNSUR SEKOLAH, TINGKAT KELAS & SALURAN                    -->
            <!-- =============================================================== -->
            <section x-show="currentSlide === participationSlideNumber" x-cloak
                     :class="currentSlide === participationSlideNumber ? 'monitor-slide-active' : ''"
                     class="h-full w-full flex flex-col justify-between gap-3 overflow-hidden">
                <!-- Slide Title Row -->
                <div class="flex flex-wrap items-center justify-between gap-2 shrink-0 pb-2 border-b border-white/10">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-xl bg-emerald-500/20 text-emerald-300 flex items-center justify-center font-black text-sm shrink-0"
                             x-text="String(participationSlideNumber).padStart(2, '0')"></div>
                        <div>
                            <h2 class="text-sm sm:text-lg font-extrabold text-white">Partisipasi Unsur Sekolah, Tingkat Kelas &amp; Saluran Suara</h2>
                            <p class="text-[11px] text-slate-400">{{ $selectedElection->title }} &bull; Total Suara Masuk: <strong class="text-emerald-400" x-text="analytics.participations_count + ' / ' + analytics.dpt_count + ' (' + analytics.turnout_pct + '%)'"></strong></p>
                        </div>
                    </div>
                    <div class="text-xs font-mono text-emerald-300 px-3 py-1 rounded-xl bg-slate-900/90 border border-white/10">
                        Sync: <strong x-text="analytics.updated_at"></strong>
                    </div>
                </div>

                <!-- 3 Balanced Broadcast Columns -->
                <div class="flex-1 min-h-0 grid grid-cols-1 lg:grid-cols-3 gap-4 items-stretch">
                    <!-- Col 1: Unsur Sekolah -->
                    <div class="glass-card monitor-panel rounded-3xl p-4 sm:p-5 flex flex-col justify-between gap-3">
                        <div class="flex items-center justify-between">
                            <h3 class="text-sm sm:text-base font-black text-white">👥 Unsur Pemilih Sekolah</h3>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-indigo-500/20 text-indigo-300">Siswa &amp; GTK</span>
                        </div>

                        <div class="space-y-3 flex-1 flex flex-col justify-center">
                            <div class="monitor-subcard p-4 rounded-2xl bg-slate-950/70 border border-white/10 space-y-2">
                                <div class="flex items-center justify-between text-xs sm:text-sm">
                                    <span class="font-bold text-sky-300">🎓 Peserta Didik (Siswa)</span>
                                    <span class="font-black text-white tabular-nums">
                                        <span x-text="analytics.student_voted_count"></span>/<span x-text="analytics.student_dpt_count"></span>
                                        (<span x-text="analytics.student_turnout_pct"></span>%)
                                    </span>
                                </div>
                                <div class="w-full h-3 rounded-full bg-slate-800 overflow-hidden">
                                    <div class="h-full bg-sky-500 transition-all duration-500"
                                         :style="'width:' + Math.min(100, analytics.student_turnout_pct) + '%'"></div>
                                </div>
                            </div>

                            <template x-if="analytics.include_ptk">
                                <div class="monitor-subcard p-4 rounded-2xl bg-slate-950/70 border border-emerald-500/25 space-y-2.5">
                                    <div class="flex items-center justify-between text-xs sm:text-sm">
                                        <span class="font-bold text-emerald-300">👔 Kepsek, Guru &amp; TU</span>
                                        <span class="font-black text-white tabular-nums">
                                            <span x-text="analytics.ptk_voted_count"></span>/<span x-text="analytics.ptk_dpt_count"></span>
                                            (<span x-text="analytics.ptk_turnout_pct"></span>%)
                                        </span>
                                    </div>
                                    <div class="w-full h-3 rounded-full bg-slate-800 overflow-hidden">
                                        <div class="h-full bg-emerald-500 transition-all duration-500"
                                             :style="'width:' + Math.min(100, analytics.ptk_turnout_pct) + '%'"></div>
                                    </div>
                                    <div class="grid grid-cols-3 gap-2 text-center pt-1">
                                        <div class="p-2 rounded-xl bg-slate-900 border border-white/10">
                                            <div class="text-[10px] text-slate-400">Kepsek</div>
                                            <div class="text-lg font-black text-white tabular-nums" x-text="analytics.voter_group_breakdown?.kepala_sekolah ?? 0"></div>
                                        </div>
                                        <div class="p-2 rounded-xl bg-slate-900 border border-white/10">
                                            <div class="text-[10px] text-slate-400">Guru</div>
                                            <div class="text-lg font-black text-white tabular-nums" x-text="analytics.voter_group_breakdown?.guru ?? 0"></div>
                                        </div>
                                        <div class="p-2 rounded-xl bg-slate-900 border border-white/10">
                                            <div class="text-[10px] text-slate-400">Staf TU</div>
                                            <div class="text-lg font-black text-white tabular-nums" x-text="analytics.voter_group_breakdown?.tu ?? 0"></div>
                                        </div>
                                    </div>
                                </div>
                            </template>

                            <template x-if="(analytics.additional_dpt_count ?? 0) > 0">
                                <div class="monitor-subcard p-3.5 rounded-2xl bg-slate-950/70 border border-teal-500/25 flex items-center justify-between gap-2 text-xs">
                                    <div>
                                        <span class="font-bold text-teal-300">🎟️ Pemilih Tambahan (DPTb)</span>
                                        <div class="text-[10px] text-slate-400">Siswa/GTK Tambahan &amp; Pihak Luar (<span x-text="analytics.voter_group_breakdown?.pihak_luar ?? 0"></span> suara luar)</div>
                                    </div>
                                    <div class="text-base font-black text-white tabular-nums">
                                        <span x-text="analytics.additional_voted_count ?? 0"></span>/<span x-text="analytics.additional_dpt_count ?? 0"></span>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    <!-- Col 2: Progres Per Tingkat Kelas -->
                    <div class="glass-card monitor-panel rounded-3xl p-4 sm:p-5 flex flex-col justify-between gap-3">
                        <div class="flex items-center justify-between">
                            <h3 class="text-sm sm:text-base font-black text-white">🏫 Progres per Tingkat Kelas</h3>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-teal-500/20 text-teal-300">X &bull; XI &bull; XII</span>
                        </div>

                        <div class="space-y-3 flex-1 flex flex-col justify-center">
                            <template x-for="lvl in Object.values(analytics.level_breakdown)" :key="lvl.grade">
                                <div class="monitor-subcard p-4 rounded-2xl bg-slate-950/70 border border-white/10 space-y-2">
                                    <div class="flex justify-between text-xs sm:text-sm">
                                        <span class="font-extrabold text-slate-200" x-text="'Kelas ' + lvl.grade"></span>
                                        <span class="font-black text-white tabular-nums">
                                            <span x-text="lvl.voted"></span>/<span x-text="lvl.dpt"></span>
                                            (<span x-text="lvl.turnout_pct"></span>%)
                                        </span>
                                    </div>
                                    <div class="w-full h-3 rounded-full bg-slate-800 overflow-hidden">
                                        <div class="h-full bg-gradient-to-r from-indigo-500 to-teal-400 transition-all duration-500"
                                             :style="'width:' + Math.min(100, lvl.turnout_pct) + '%'"></div>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    <!-- Col 3: Saluran & Demografi -->
                    <div class="glass-card monitor-panel rounded-3xl p-4 sm:p-5 flex flex-col justify-between gap-3">
                        <div class="flex items-center justify-between">
                            <h3 class="text-sm sm:text-base font-black text-white">📡 Saluran Suara &amp; Gender</h3>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-sky-500/20 text-sky-300">Real-Time</span>
                        </div>

                        <div class="space-y-3 flex-1 flex flex-col justify-center">
                            <div class="monitor-subcard p-4 rounded-2xl bg-slate-950/70 border border-white/10 flex items-center justify-between">
                                <span class="text-xs sm:text-sm font-bold text-slate-300">🌐 Online Akun Sekolah</span>
                                <span class="text-2xl font-black text-white tabular-nums" x-text="analytics.method_breakdown?.online ?? 0"></span>
                            </div>
                            <div class="monitor-subcard p-4 rounded-2xl bg-slate-950/70 border border-white/10 flex items-center justify-between">
                                <span class="text-xs sm:text-sm font-bold text-slate-300">🖥️ Bilik Suara (NISN/NIP/DPTb)</span>
                                <span class="text-2xl font-black text-emerald-400 tabular-nums"
                                      x-text="(analytics.method_breakdown?.booth_nisn ?? 0) + (analytics.method_breakdown?.booth_rfid ?? 0) + (analytics.method_breakdown?.booth_nip ?? 0) + (analytics.method_breakdown?.booth_dptb ?? 0)"></span>
                            </div>
                            <div class="grid grid-cols-2 gap-3">
                                <div class="monitor-subcard p-3.5 rounded-2xl bg-sky-500/15 border border-sky-400/25 text-center">
                                    <div class="text-xs font-bold text-sky-300">Laki-Laki (L)</div>
                                    <div class="text-2xl sm:text-3xl font-black text-white mt-1 tabular-nums" x-text="analytics.gender_breakdown?.L ?? 0"></div>
                                </div>
                                <div class="monitor-subcard p-3.5 rounded-2xl bg-rose-500/15 border border-rose-400/25 text-center">
                                    <div class="text-xs font-bold text-rose-300">Perempuan (P)</div>
                                    <div class="text-2xl sm:text-3xl font-black text-white mt-1 tabular-nums" x-text="analytics.gender_breakdown?.P ?? 0"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- =============================================================== -->
            <!-- SLIDE ROMBEL (FLEKSIBEL 12 ROMBEL PER SLIDE)                    -->
            <!-- =============================================================== -->
            <template x-for="(chunk, chunkIdx) in classChunks" :key="'rombel-slide-' + chunkIdx">
                <section x-show="currentSlide === (classSlideStart + chunkIdx)" x-cloak
                         :class="currentSlide === (classSlideStart + chunkIdx) ? 'monitor-slide-active' : ''"
                         class="h-full w-full flex flex-col justify-between gap-3 overflow-hidden">
                    <!-- Slide Title Row -->
                    <div class="flex flex-wrap items-center justify-between gap-2 shrink-0 pb-2 border-b border-white/10">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-xl bg-sky-500/20 text-sky-300 flex items-center justify-center font-black text-sm shrink-0"
                                 x-text="String(classSlideStart + chunkIdx).padStart(2, '0')"></div>
                            <div>
                                <h2 class="text-sm sm:text-lg font-extrabold text-white">
                                    Peta Kehadiran Pemilih per Rombel
                                    <span class="text-teal-300 font-bold" x-show="classChunks.length > 1"
                                          x-text="'(Bagian ' + (chunkIdx + 1) + ' dari ' + classChunks.length + ')'"></span>
                                </h2>
                                <p class="text-[11px] text-slate-400">{{ $selectedElection->title }} &bull; Total {{ count($analytics['class_breakdown'] ?? []) }} Rombongan Belajar Terdaftar</p>
                            </div>
                        </div>

                        <div class="flex items-center gap-2">
                            <span class="px-3 py-1 rounded-xl bg-emerald-500/20 text-emerald-300 border border-emerald-400/30 text-xs font-black">
                                <span x-text="analytics.participations_count"></span> / <span x-text="analytics.dpt_count"></span> Suara (<span x-text="analytics.turnout_pct"></span>%)
                            </span>
                        </div>
                    </div>

                    <!-- Spacious 4x3 Class Cards Grid (Full Height Stretch) -->
                    <div class="flex-1 min-h-0 flex items-stretch">
                        <div class="w-full h-full grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3 sm:gap-4 content-stretch">
                            <template x-for="cls in chunk" :key="cls.class_id">
                                <div class="glass-card monitor-panel p-4 sm:p-5 rounded-2xl border flex flex-col justify-between gap-2.5 transition"
                                     :class="cls.turnout_pct >= 100 ? 'border-emerald-500/60 bg-emerald-950/35' : 'border-white/10'">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-sm sm:text-base font-black text-white truncate" x-text="cls.class_name"></span>
                                        <span class="text-xs font-black px-2 py-0.5 rounded-lg tabular-nums shrink-0"
                                              :class="cls.turnout_pct >= 100 ? 'bg-emerald-500/20 text-emerald-300' : 'bg-indigo-500/20 text-indigo-300'"
                                              x-text="cls.turnout_pct + '%'"></span>
                                    </div>
                                    <div class="flex items-baseline justify-between">
                                        <div class="text-xl sm:text-2xl font-black text-white tabular-nums">
                                            <span x-text="cls.voted"></span>
                                            <span class="text-xs font-bold text-slate-400">/ <span x-text="cls.dpt"></span></span>
                                        </div>
                                        <span class="text-xs text-slate-400">Sisa: <strong class="text-amber-300" x-text="cls.remaining"></strong></span>
                                    </div>
                                    <div class="w-full h-2.5 rounded-full bg-slate-800 overflow-hidden">
                                        <div class="h-full transition-all duration-500"
                                             :class="cls.turnout_pct >= 100 ? 'bg-emerald-400' : 'bg-indigo-500'"
                                             :style="'width:' + Math.min(100, cls.turnout_pct) + '%'"></div>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                </section>
            </template>

        @endif
    </main>

    <!-- 4. BOTTOM RUNNING TICKER FOOTER (Identik Kiosk TV) -->
    <footer class="relative z-30 h-9 w-full max-w-full shrink-0 glass-panel border-t px-4 flex items-center gap-3 overflow-hidden text-xs">
        <span class="px-2.5 py-0.5 rounded-md bg-teal-500 text-slate-950 font-black text-[10px] uppercase tracking-wider shrink-0">
            INFO PEMILIHAN
        </span>
        <div class="flex-1 min-w-0 overflow-hidden">
            <div class="animate-ticker-marquee font-semibold text-slate-300" x-text="tickerText"></div>
        </div>
        <span class="text-[10px] text-slate-400 font-mono hidden md:inline shrink-0 whitespace-nowrap">
            [Spasi] Jeda &bull; [←/→] Ganti Slide
        </span>
    </footer>

    <script>
        function toggleFullscreenMonitor() {
            if (!document.fullscreenElement) {
                document.documentElement.requestFullscreen?.();
            } else {
                document.exitFullscreen?.();
            }
        }

        function publicMonitor(config) {
            return {
                analytics: config.initialAnalytics || {
                    dpt_count: 0, student_dpt_count: 0, ptk_dpt_count: 0,
                    participations_count: 0, student_voted_count: 0, ptk_voted_count: 0,
                    student_turnout_pct: 0, ptk_turnout_pct: 0,
                    remaining_voters: 0, turnout_pct: 0,
                    integrity_verified: true, is_tie: false,
                    ranked_candidates: [], class_breakdown: [], level_breakdown: {},
                    voter_group_breakdown: {}, gender_breakdown: {}, method_breakdown: {}, updated_at: '-'
                },
                publicHidden: {{ $canShowCandidateTally ? 'false' : 'true' }},
                effectiveState: config.initialState,
                statusLabel: config.initialStatusLabel,
                countdownText: '',
                clockText: '--:--:-- WIB',
                dateText: '--',
                currentSlide: 1,
                slideDuration: 15,
                slideCountdown: 15,
                slidePaused: false,
                isLightTheme: localStorage.getItem('monitor_theme') === 'light',
                zoomLevels: [
                    { label: 'Auto', value: 'auto' },
                    { label: '90%', value: '0.9' },
                    { label: '100%', value: '1' },
                    { label: '110%', value: '1.1' },
                    { label: '125%', value: '1.25' }
                ],
                zoomIdx: 0,

                get zoomLabel() {
                    return this.zoomLevels[this.zoomIdx]?.label || 'Auto';
                },

                get candidateChunks() {
                    if (this.publicHidden) return [[]];
                    const list = Array.isArray(this.analytics.ranked_candidates) ? this.analytics.ranked_candidates : [];
                    if (list.length === 0) return [[]];
                    const chunks = [];
                    for (let i = 0; i < list.length; i += 4) {
                        chunks.push(list.slice(i, i + 4));
                    }
                    return chunks;
                },

                get participationSlideNumber() {
                    return this.candidateChunks.length + 1;
                },

                get classSlideStart() {
                    return this.participationSlideNumber + 1;
                },

                get classChunks() {
                    const list = Array.isArray(this.analytics.class_breakdown) ? this.analytics.class_breakdown : [];
                    if (list.length === 0) return [[]];
                    const chunks = [];
                    for (let i = 0; i < list.length; i += 12) {
                        chunks.push(list.slice(i, i + 12));
                    }
                    return chunks;
                },

                get totalSlides() {
                    return this.candidateChunks.length + 1 + this.classChunks.length;
                },

                get slidesMeta() {
                    const slides = [];
                    const candCount = this.candidateChunks.length;
                    for (let i = 0; i < candCount; i++) {
                        const no = 1 + i;
                        slides.push({
                            id: no,
                            label: candCount > 1 ? `${no}. Suara (${i + 1})` : `${no}. Perolehan Suara`
                        });
                    }
                    slides.push({
                        id: this.participationSlideNumber,
                        label: `${this.participationSlideNumber}. Unsur & Tingkat`
                    });
                    const totalChunks = this.classChunks.length;
                    for (let i = 0; i < totalChunks; i++) {
                        const slideNo = this.classSlideStart + i;
                        slides.push({
                            id: slideNo,
                            label: totalChunks > 1 ? `${slideNo}. Rombel (${i + 1})` : `${slideNo}. Peta Rombel`
                        });
                    }
                    return slides;
                },

                get slideProgressPct() {
                    return Math.round(((this.slideDuration - this.slideCountdown) / this.slideDuration) * 100);
                },

                get tickerText() {
                    if (!config.hasElection) {
                        return 'MONITOR REAL-TIME E-VOTING {{ strtoupper($schoolName) }}  •  STATUS STANDBY SIAP TAYANG  •  Total DPT Terdaftar: {{ number_format($standbyStats['total_dpt'] ?? 0) }} Pemilih ({{ number_format($standbyStats['student_dpt'] ?? 0) }} Siswa + {{ number_format($standbyStats['ptk_dpt'] ?? 0) }} Kepsek, Guru & TU)  •  {{ number_format($standbyStats['extra_count'] ?? 0) }} Ekstrakurikuler Resmi  •  Menunggu Panitia Kesiswaan Mengaktifkan Agenda Pemilihan.';
                    }
                    const dpt = this.analytics.dpt_count || 0;
                    const voted = this.analytics.participations_count || 0;
                    const pct = this.analytics.turnout_pct || 0;
                    const rem = this.analytics.remaining_voters || 0;
                    let leaderInfo = 'Hasil perolehan kandidat disegel (Mode Blind Voting).';
                    if (!this.publicHidden && Array.isArray(this.analytics.ranked_candidates) && this.analytics.ranked_candidates.length > 0) {
                        leaderInfo = this.analytics.ranked_candidates
                            .map(c => `No. ${c.formatted_number} ${c.display_name}: ${c.votes} suara (${c.percentage}%)`)
                            .join('  •  ');
                    }
                    return `MONITOR REAL-TIME E-VOTING {{ strtoupper($schoolName) }}  •  Total DPT: ${dpt} Pemilih  •  Suara Masuk: ${voted} (${pct}%)  •  Belum Memilih: ${rem}  •  ${leaderInfo}`;
                },

                init() {
                    this.updateClock();
                    this.updateCountdown();
                    this.applyZoom();
                    window.addEventListener('resize', () => this.applyZoom());

                    setInterval(() => {
                        this.updateClock();
                        this.updateCountdown();
                        this.tickSlide();
                    }, 1000);

                    if (config.hasElection && config.liveUrl) {
                        setInterval(() => this.pollLiveData(), 4000);
                    }
                },

                toggleTheme() {
                    this.isLightTheme = !this.isLightTheme;
                    if (this.isLightTheme) {
                        document.documentElement.classList.remove('dark');
                        document.documentElement.classList.add('light');
                        localStorage.setItem('monitor_theme', 'light');
                    } else {
                        document.documentElement.classList.add('dark');
                        document.documentElement.classList.remove('light');
                        localStorage.setItem('monitor_theme', 'dark');
                    }
                },

                cycleZoom() {
                    this.zoomIdx = (this.zoomIdx + 1) % this.zoomLevels.length;
                    this.applyZoom();
                },

                applyZoom() {
                    const preset = this.zoomLevels[this.zoomIdx]?.value || 'auto';
                    document.body.style.zoom = '1';
                    document.body.style.height = '';
                    document.body.style.maxHeight = '';
                    if (preset === 'auto') {
                        document.documentElement.style.fontSize = (window.innerWidth >= 1024 && (window.innerHeight < 760 || window.innerWidth < 1380))
                            ? '14px'
                            : '16px';
                    } else {
                        const scale = parseFloat(preset) || 1;
                        document.documentElement.style.fontSize = Math.round(16 * scale) + 'px';
                    }
                },

                tickSlide() {
                    if (this.slidePaused || !config.hasElection) return;
                    this.slideCountdown--;
                    if (this.slideCountdown <= 0) {
                        this.nextSlide();
                    }
                },

                nextSlide() {
                    this.currentSlide = this.currentSlide >= this.totalSlides ? 1 : this.currentSlide + 1;
                    this.slideCountdown = this.slideDuration;
                },

                prevSlide() {
                    this.currentSlide = this.currentSlide <= 1 ? this.totalSlides : this.currentSlide - 1;
                    this.slideCountdown = this.slideDuration;
                },

                goToSlide(n) {
                    this.currentSlide = Math.max(1, Math.min(this.totalSlides, n));
                    this.slideCountdown = this.slideDuration;
                },

                togglePlay() {
                    this.slidePaused = !this.slidePaused;
                },

                async pollLiveData() {
                    try {
                        const res = await fetch(config.liveUrl, { headers: { 'Accept': 'application/json' } });
                        if (!res.ok) return;
                        const data = await res.json();
                        this.publicHidden = Boolean(data.public_hidden);
                        this.effectiveState = data.effective_state || this.effectiveState;
                        this.statusLabel = data.status_label || this.statusLabel;

                        if (data.public_hidden) {
                            this.analytics.include_ptk = data.include_ptk;
                            this.analytics.dpt_count = data.dpt_count;
                            this.analytics.student_dpt_count = data.student_dpt_count;
                            this.analytics.ptk_dpt_count = data.ptk_dpt_count;
                            this.analytics.additional_dpt_count = data.additional_dpt_count;
                            this.analytics.participations_count = data.participations_count;
                            this.analytics.student_voted_count = data.student_voted_count;
                            this.analytics.ptk_voted_count = data.ptk_voted_count;
                            this.analytics.additional_voted_count = data.additional_voted_count;
                            this.analytics.student_turnout_pct = data.student_turnout_pct;
                            this.analytics.ptk_turnout_pct = data.ptk_turnout_pct;
                            this.analytics.additional_turnout_pct = data.additional_turnout_pct;
                            this.analytics.remaining_voters = data.remaining_voters;
                            this.analytics.turnout_pct = data.turnout_pct;
                            this.analytics.integrity_verified = data.integrity_verified;
                            this.analytics.level_breakdown = data.level_breakdown;
                            this.analytics.class_breakdown = data.class_breakdown;
                            this.analytics.voter_group_breakdown = data.voter_group_breakdown;
                            this.analytics.gender_breakdown = data.gender_breakdown;
                            this.analytics.method_breakdown = data.method_breakdown;
                            this.analytics.updated_at = data.updated_at;
                        } else {
                            this.analytics = data;
                        }

                        if (this.currentSlide > this.totalSlides) {
                            this.currentSlide = 1;
                        }
                    } catch (e) {
                        // Retry on next 4s tick
                    }
                },

                updateClock() {
                    const now = new Date();
                    const fmtTime = new Intl.DateTimeFormat('id-ID', {
                        timeZone: 'Asia/Jakarta',
                        hour: '2-digit',
                        minute: '2-digit',
                        second: '2-digit',
                        hour12: false
                    }).format(now);
                    const fmtDate = new Intl.DateTimeFormat('id-ID', {
                        timeZone: 'Asia/Jakarta',
                        weekday: 'short',
                        day: '2-digit',
                        month: 'short',
                        year: 'numeric'
                    }).format(now);
                    this.clockText = fmtTime.replace(/\./g, ':') + ' WIB';
                    this.dateText = fmtDate;
                },

                updateCountdown() {
                    const now = Date.now();
                    const startMs = config.startsAtIso ? Date.parse(config.startsAtIso) : null;
                    const endMs = config.endsAtIso ? Date.parse(config.endsAtIso) : null;

                    let diff = null;
                    let prefix = '';

                    if (startMs && now < startMs) {
                        diff = startMs - now;
                        prefix = 'Dibuka: ';
                    } else if (endMs && now < endMs && this.effectiveState === 'live') {
                        diff = endMs - now;
                        prefix = 'Sisa: ';
                    } else {
                        this.countdownText = '';
                        return;
                    }

                    const totalSec = Math.max(0, Math.floor(diff / 1000));
                    const hrs = Math.floor(totalSec / 3600);
                    const mins = Math.floor((totalSec % 3600) / 60);
                    const secs = totalSec % 60;
                    const pad = n => String(n).padStart(2, '0');
                    this.countdownText = `${prefix}${pad(hrs)}j ${pad(mins)}m ${pad(secs)}d`;
                }
            };
        }
    </script>
</body>
</html>
