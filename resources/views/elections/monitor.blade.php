<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-950 text-slate-100">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Monitor Real-Time Pemilihan - {{ $selectedElection?->title ?? 'E-Voting' }} | {{ $schoolName }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="icon" type="image/png" href="{{ $school->logo_url ?? asset('images/logo.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script defer src="{{ asset('js/alpine.min.js') }}"></script>
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        [x-cloak] { display: none !important; }
        @media (min-width: 1024px) {
            body.monitor-screen {
                height: 100vh;
                overflow: hidden;
            }
        }
    </style>
</head>
<body class="monitor-screen min-h-full flex flex-col bg-gradient-to-br from-slate-950 via-slate-900 to-indigo-950 text-slate-100 selection:bg-emerald-500 selection:text-slate-950"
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

    <!-- TOP BROADCAST BAR -->
    <header class="shrink-0 z-40 border-b border-white/10 bg-slate-950/90 backdrop-blur-xl">
        <div class="max-w-7xl 2xl:max-w-[1680px] mx-auto px-4 sm:px-6 py-2 flex flex-wrap items-center justify-between gap-2.5">
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="w-9 h-9 rounded-xl bg-gradient-to-tr from-indigo-500 to-emerald-400 p-0.5 shadow-lg shadow-emerald-500/20 shrink-0">
                    <div class="w-full h-full bg-slate-950 rounded-[10px] flex items-center justify-center font-black text-white text-xs overflow-hidden">
                        @if($school->has_logo)
                            <img src="{{ $school->logo_url }}" alt="Logo" class="w-full h-full object-contain p-1">
                        @else
                            1LE
                        @endif
                    </div>
                </div>
                <div class="min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="font-black text-xs sm:text-sm tracking-tight text-white truncate">{{ strtoupper($schoolName) }}</span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-emerald-500/20 text-emerald-300 border border-emerald-400/30 flex items-center gap-1.5">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                            LIVE &bull; SYNC 4S
                        </span>
                    </div>
                    <p class="text-[10px] text-slate-400 truncate hidden sm:block">Monitor Publik Real-Time E-Voting SMAN 1 Lengkong (Tanpa Login)</p>
                </div>
            </div>

            <!-- SLIDE SWITCHER CONTROLS (1 - 3 SLIDE) -->
            @if($selectedElection)
            <div class="flex flex-wrap items-center gap-1.5 bg-slate-900/90 border border-white/10 rounded-xl p-1">
                <button type="button" @click="goToSlide(1)"
                        :class="currentSlide === 1 ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-300 hover:bg-white/10'"
                        class="px-2.5 py-1 rounded-lg text-[11px] font-extrabold transition cursor-pointer whitespace-nowrap">
                    1. Perolehan Suara
                </button>
                <button type="button" @click="goToSlide(2)"
                        :class="currentSlide === 2 ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-300 hover:bg-white/10'"
                        class="px-2.5 py-1 rounded-lg text-[11px] font-extrabold transition cursor-pointer whitespace-nowrap">
                    2. Unsur &amp; Tingkat
                </button>
                <button type="button" @click="goToSlide(3)"
                        :class="currentSlide === 3 ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-300 hover:bg-white/10'"
                        class="px-2.5 py-1 rounded-lg text-[11px] font-extrabold transition cursor-pointer whitespace-nowrap">
                    3. Peta Rombel
                </button>

                <div class="flex items-center gap-1 pl-1 border-l border-white/10">
                    <button type="button" @click="prevSlide()" title="Slide Sebelumnya (Panah Kiri)"
                            class="w-6 h-6 rounded-md bg-white/10 hover:bg-white/20 text-white text-xs font-black flex items-center justify-center cursor-pointer">
                        ‹
                    </button>
                    <button type="button" @click="togglePlay()" :title="slidePaused ? 'Lanjutkan Auto-Slide' : 'Jeda Auto-Slide'"
                            class="px-2 h-6 rounded-md bg-white/10 hover:bg-white/20 text-[10px] font-mono font-bold text-emerald-300 flex items-center gap-1 cursor-pointer whitespace-nowrap">
                        <span x-text="slidePaused ? '▶' : '⏸'"></span>
                        <span x-text="slidePaused ? 'Jeda' : (slideCountdown + 's')"></span>
                    </button>
                    <button type="button" @click="nextSlide()" title="Slide Berikutnya (Panah Kanan)"
                            class="w-6 h-6 rounded-md bg-white/10 hover:bg-white/20 text-white text-xs font-black flex items-center justify-center cursor-pointer">
                        ›
                    </button>
                </div>
            </div>
            @endif

            <div class="flex flex-wrap items-center gap-2">
                @if($elections->isNotEmpty())
                <select onchange="window.location.href = '{{ url('/pemilihan-monitor') }}/' + this.value"
                        class="px-2.5 py-1.5 rounded-xl bg-slate-900 border border-white/15 text-xs font-bold text-white outline-none focus:border-emerald-400 cursor-pointer max-w-xs truncate">
                    @foreach($elections as $el)
                        <option value="{{ $el->id }}" {{ $selectedElection && $selectedElection->id === $el->id ? 'selected' : '' }}>
                            {{ $el->category_label }}: {{ \Illuminate\Support\Str::limit($el->title, 28) }}
                        </option>
                    @endforeach
                </select>
                @endif

                <a href="{{ route('public.elections.booth', $selectedElection) }}"
                   class="px-3 py-1.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-black text-xs transition shadow-md flex items-center gap-1 whitespace-nowrap">
                    <span>🗳️</span>
                    <span>Bilik Suara</span>
                </a>

                <button type="button" onclick="toggleFullscreenMonitor()"
                        class="px-2.5 py-1.5 rounded-xl bg-white/10 hover:bg-white/20 text-white font-bold text-xs border border-white/15 transition cursor-pointer whitespace-nowrap"
                        title="Mode Layar Penuh TV / Proyektor">
                    ⛶ Fullscreen
                </button>

                <div class="px-2.5 py-1.5 rounded-xl bg-slate-900 border border-white/10 font-mono text-xs font-bold text-teal-300 whitespace-nowrap" x-text="clockText"></div>
            </div>
        </div>
    </header>

    <!-- MAIN FULL-SCREEN VIEWPORT -->
    <main class="flex-1 min-h-0 flex flex-col max-w-7xl 2xl:max-w-[1680px] w-full mx-auto px-4 sm:px-6 py-3 gap-3">
        @if(! $selectedElection)
            <div class="flex-1 flex items-center justify-center">
                <div class="rounded-3xl bg-slate-900/90 border border-white/10 p-12 text-center space-y-3 max-w-lg">
                    <div class="text-5xl">📺</div>
                    <h2 class="text-xl font-black text-white">Belum Ada Agenda Pemilihan</h2>
                    <p class="text-sm text-slate-400">Panitia Kesiswaan belum menyiapkan agenda pemilihan OSIS, MPK, atau Ekstrakurikuler.</p>
                </div>
            </div>
        @else
            <!-- PERSISTENT COMPACT HEADER & 4 KPI STRIP -->
            <div class="shrink-0 space-y-2.5">
                <div class="rounded-2xl bg-gradient-to-r from-slate-900/95 via-indigo-950/90 to-slate-900/95 border border-indigo-500/30 px-4 py-2.5 sm:px-5 shadow-lg flex flex-col lg:flex-row lg:items-center justify-between gap-2.5">
                    <div class="flex flex-wrap items-center gap-2.5 min-w-0">
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase bg-indigo-500/25 text-indigo-200 border border-indigo-400/30 shrink-0">
                            {{ $selectedElection->category_label }}
                        </span>
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase border shrink-0"
                              :class="effectiveState === 'live' ? 'bg-emerald-500/20 text-emerald-300 border-emerald-400/40' : (effectiveState === 'closed' ? 'bg-amber-500/20 text-amber-300 border-amber-400/40' : 'bg-white/10 text-slate-300 border-white/15')"
                              x-text="statusLabel">
                        </span>
                        <h1 class="text-base sm:text-xl font-black tracking-tight text-white truncate">
                            {{ $selectedElection->title }}
                        </h1>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-teal-500/20 text-teal-200 border border-teal-400/25 hidden sm:inline">
                            {{ $selectedElection->scope_label }}
                        </span>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <div x-show="countdownText" x-cloak
                             class="px-3 py-1 rounded-xl bg-slate-950/70 border border-teal-500/30 text-xs font-mono font-black text-teal-300 whitespace-nowrap">
                            ⏱️ <span x-text="countdownText"></span>
                        </div>
                        <div class="px-3 py-1 rounded-xl bg-slate-950/70 border border-white/10 text-xs font-mono text-emerald-300 whitespace-nowrap">
                            Update: <strong x-text="analytics.updated_at"></strong>
                        </div>
                    </div>
                </div>

                <!-- 4 COMPACT KPI TILES -->
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-2.5">
                    <div class="rounded-xl bg-slate-900/90 border border-white/10 px-4 py-2.5 shadow-sm flex items-center justify-between gap-2">
                        <div>
                            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Total DPT Terdaftar</div>
                            <div class="text-[11px] text-indigo-300 mt-0.5">
                                <span x-text="analytics.student_dpt_count"></span> Siswa
                                <template x-if="analytics.include_ptk">
                                    <span> + <span x-text="analytics.ptk_dpt_count"></span> GTK</span>
                                </template>
                            </div>
                        </div>
                        <div class="text-2xl sm:text-3xl font-black text-white tabular-nums" x-text="analytics.dpt_count"></div>
                    </div>

                    <div class="rounded-xl bg-slate-900/90 border border-emerald-500/30 px-4 py-2.5 shadow-sm flex items-center justify-between gap-3">
                        <div class="flex-1 min-w-0">
                            <div class="text-[10px] font-bold uppercase tracking-wider text-emerald-300">Suara Masuk Sah</div>
                            <div class="w-full h-1.5 rounded-full bg-slate-800 mt-1.5 overflow-hidden">
                                <div class="h-full bg-gradient-to-r from-emerald-500 to-teal-400 transition-all duration-700"
                                     :style="'width:' + Math.min(100, analytics.turnout_pct) + '%'"></div>
                            </div>
                        </div>
                        <div class="text-right shrink-0">
                            <div class="text-2xl sm:text-3xl font-black text-emerald-400 tabular-nums leading-none" x-text="analytics.participations_count"></div>
                            <div class="text-[11px] font-extrabold text-emerald-200 tabular-nums mt-0.5" x-text="analytics.turnout_pct + '%'"></div>
                        </div>
                    </div>

                    <div class="rounded-xl bg-slate-900/90 border border-white/10 px-4 py-2.5 shadow-sm flex items-center justify-between gap-2">
                        <div>
                            <div class="text-[10px] font-bold uppercase tracking-wider text-amber-300">Belum Memilih</div>
                            <div class="text-[11px] text-slate-400 mt-0.5">Menunggu giliran suara</div>
                        </div>
                        <div class="text-2xl sm:text-3xl font-black text-amber-300 tabular-nums" x-text="analytics.remaining_voters"></div>
                    </div>

                    <div class="rounded-xl bg-slate-900/90 border border-white/10 px-4 py-2.5 shadow-sm flex items-center justify-between gap-2">
                        <div>
                            <div class="text-[10px] font-bold uppercase tracking-wider text-sky-300">Audit Kotak Suara</div>
                            <div class="text-xs font-black text-sky-300 mt-0.5" x-text="analytics.integrity_verified ? '100% Sah & Akurat' : 'Audit Data'"></div>
                        </div>
                        <div class="text-2xl shrink-0">🛡️</div>
                    </div>
                </div>
            </div>

            <!-- =================================================================== -->
            <!-- ACTIVE SLIDE STAGE (1 INFORMASI = 1 LAYAR PENUH TANPA SCROLL)       -->
            <!-- =================================================================== -->
            <div class="flex-1 min-h-0 flex flex-col">

                <!-- SLIDE 1: PEROLEHAN SUARA REAL-TIME KANDIDAT -->
                <section x-show="currentSlide === 1" x-cloak
                         class="flex-1 min-h-0 rounded-2xl sm:rounded-3xl bg-slate-900/90 border border-white/10 p-4 sm:p-6 shadow-xl flex flex-col justify-between gap-4">
                    <div class="flex items-center justify-between border-b border-white/10 pb-3 shrink-0">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="px-2 py-0.5 rounded-md bg-indigo-500/20 text-indigo-300 text-[10px] font-black uppercase">Slide 1 / 3</span>
                                <h2 class="text-base sm:text-xl font-black text-white">📊 Perolehan Suara Real-Time Kandidat</h2>
                            </div>
                            <p class="text-xs text-slate-400 mt-0.5">Rekapitulasi langsung kotak suara elektronik tanpa penundaan.</p>
                        </div>
                        <template x-if="!publicHidden && analytics.is_tie">
                            <span class="px-3 py-1 rounded-full bg-amber-500/20 text-amber-300 border border-amber-400/30 text-xs font-black">
                                ⚖️ Imbang Teratas
                            </span>
                        </template>
                    </div>

                    <div class="flex-1 min-h-0 flex flex-col justify-center">
                        <template x-if="publicHidden">
                            <div class="rounded-2xl bg-slate-950/70 border border-indigo-500/30 p-8 sm:p-10 text-center space-y-3 max-w-2xl mx-auto">
                                <div class="text-5xl">🔒</div>
                                <h3 class="text-xl font-black text-white">Mode Blind Voting Aktif</h3>
                                <p class="text-sm text-slate-400">
                                    Perolehan suara masing-masing kandidat disegel sementara oleh panitia hingga pemungutan suara resmi ditutup. Progres partisipasi DPT dan Peta Rombel tetap tayang pada Slide 2 &amp; Slide 3.
                                </p>
                            </div>
                        </template>

                        <template x-if="!publicHidden && analytics.ranked_candidates && analytics.ranked_candidates.length > 0">
                            <div class="grid gap-4"
                                 :class="analytics.ranked_candidates.length === 2 ? 'grid-cols-1 md:grid-cols-2' : (analytics.ranked_candidates.length >= 3 ? 'grid-cols-1 md:grid-cols-2 lg:grid-cols-3' : 'grid-cols-1 max-w-2xl mx-auto w-full')">
                                <template x-for="cand in analytics.ranked_candidates" :key="cand.id">
                                    <div class="p-4 sm:p-5 rounded-2xl border transition-all duration-500 flex flex-col justify-between gap-4"
                                         :class="cand.is_sole_leader ? 'bg-gradient-to-br from-amber-500/15 via-emerald-500/10 to-slate-900 border-amber-400/60 shadow-lg shadow-amber-500/10' : 'bg-slate-950/65 border-white/10'">
                                        <div class="flex items-start justify-between gap-3">
                                            <div class="flex items-center gap-3.5 min-w-0">
                                                <div class="w-12 h-12 rounded-2xl font-black text-xl flex items-center justify-center shrink-0 shadow-md"
                                                     :class="cand.is_sole_leader ? 'bg-amber-400 text-slate-950' : 'bg-indigo-600 text-white'"
                                                     x-text="cand.formatted_number"></div>

                                                <template x-if="cand.photo_url">
                                                    <img :src="cand.photo_url" :alt="cand.display_name"
                                                         class="w-16 h-20 sm:w-20 sm:h-24 rounded-2xl object-cover border border-white/20 shrink-0 shadow-md">
                                                </template>

                                                <div class="min-w-0">
                                                    <span x-show="cand.is_sole_leader"
                                                          class="inline-block mb-1 px-2.5 py-0.5 rounded-full bg-amber-400 text-slate-950 text-[10px] font-black uppercase">
                                                        👑 <span x-text="effectiveState === 'closed' ? 'PEMENANG' : 'UNGGUL'"></span>
                                                    </span>
                                                    <h3 class="text-base sm:text-xl font-black text-white leading-snug" x-text="cand.display_name"></h3>
                                                    <div class="text-xs text-indigo-300 font-semibold mt-0.5" x-text="cand.primary_class || ''"></div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="space-y-2 pt-2 border-t border-white/10">
                                            <div class="flex items-baseline justify-between">
                                                <div class="text-3xl sm:text-4xl font-black text-white tabular-nums">
                                                    <span x-text="cand.votes"></span>
                                                    <span class="text-sm font-bold text-slate-400">suara sah</span>
                                                </div>
                                                <div class="text-2xl sm:text-3xl font-black text-emerald-400 tabular-nums" x-text="cand.percentage + '%'"></div>
                                            </div>
                                            <div class="w-full h-4 rounded-full bg-slate-800 overflow-hidden">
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
                            <div class="p-8 text-center text-sm text-slate-400">Belum ada kandidat terdaftar pada pemilihan ini.</div>
                        </template>
                    </div>

                    <div class="shrink-0 flex items-center justify-between text-[11px] text-slate-400 pt-2 border-t border-white/10">
                        <span>Anonim &bull; Terenkripsi SHA-256 &bull; 1 Pemilih 1 Suara</span>
                        <span>Berikutnya: Slide 2 — Partisipasi Unsur Sekolah &amp; Tingkat</span>
                    </div>
                </section>

                <!-- SLIDE 2: PARTISIPASI UNSUR SEKOLAH, TINGKAT KELAS & SALURAN -->
                <section x-show="currentSlide === 2" x-cloak
                         class="flex-1 min-h-0 rounded-2xl sm:rounded-3xl bg-slate-900/90 border border-white/10 p-4 sm:p-6 shadow-xl flex flex-col justify-between gap-4">
                    <div class="flex items-center justify-between border-b border-white/10 pb-3 shrink-0">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="px-2 py-0.5 rounded-md bg-emerald-500/20 text-emerald-300 text-[10px] font-black uppercase">Slide 2 / 3</span>
                                <h2 class="text-base sm:text-xl font-black text-white">🏫 Partisipasi Unsur Sekolah, Tingkat Kelas &amp; Saluran</h2>
                            </div>
                            <p class="text-xs text-slate-400 mt-0.5">Rekap keterlibatan Siswa, Kepala Sekolah, Guru, TU serta metode pencoblosan.</p>
                        </div>
                    </div>

                    <div class="flex-1 min-h-0 grid grid-cols-1 lg:grid-cols-3 gap-4 items-stretch">
                        <!-- Kolom 1: Unsur Sekolah (Siswa & GTK) -->
                        <div class="rounded-2xl bg-slate-950/65 border border-white/10 p-4 sm:p-5 flex flex-col justify-between gap-3">
                            <h3 class="text-sm sm:text-base font-black text-white">Unsur Pemilih Sekolah</h3>
                            <div class="space-y-3 flex-1 flex flex-col justify-center">
                                <div class="p-3.5 rounded-2xl bg-slate-900 border border-white/10 space-y-2">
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
                                    <div class="p-3.5 rounded-2xl bg-slate-900 border border-emerald-500/25 space-y-2.5">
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
                                            <div class="p-2 rounded-xl bg-slate-950/80 border border-white/5">
                                                <div class="text-[10px] text-slate-400">Kepsek</div>
                                                <div class="text-base font-black text-white tabular-nums" x-text="analytics.voter_group_breakdown?.kepala_sekolah ?? 0"></div>
                                            </div>
                                            <div class="p-2 rounded-xl bg-slate-950/80 border border-white/5">
                                                <div class="text-[10px] text-slate-400">Guru</div>
                                                <div class="text-base font-black text-white tabular-nums" x-text="analytics.voter_group_breakdown?.guru ?? 0"></div>
                                            </div>
                                            <div class="p-2 rounded-xl bg-slate-950/80 border border-white/5">
                                                <div class="text-[10px] text-slate-400">Staf TU</div>
                                                <div class="text-base font-black text-white tabular-nums" x-text="analytics.voter_group_breakdown?.tu ?? 0"></div>
                                            </div>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <!-- Kolom 2: Progres Per Tingkat Kelas -->
                        <div class="rounded-2xl bg-slate-950/65 border border-white/10 p-4 sm:p-5 flex flex-col justify-between gap-3">
                            <h3 class="text-sm sm:text-base font-black text-white">Partisipasi per Tingkat Kelas</h3>
                            <div class="space-y-4 flex-1 flex flex-col justify-center">
                                <template x-for="lvl in Object.values(analytics.level_breakdown)" :key="lvl.grade">
                                    <div class="p-3.5 rounded-2xl bg-slate-900 border border-white/10 space-y-2">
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

                        <!-- Kolom 3: Saluran Pencoblosan & Gender -->
                        <div class="rounded-2xl bg-slate-950/65 border border-white/10 p-4 sm:p-5 flex flex-col justify-between gap-3">
                            <h3 class="text-sm sm:text-base font-black text-white">Saluran Suara &amp; Demografi</h3>
                            <div class="space-y-3 flex-1 flex flex-col justify-center">
                                <div class="p-3.5 rounded-2xl bg-slate-900 border border-white/10 flex items-center justify-between">
                                    <span class="text-xs sm:text-sm font-bold text-slate-300">🌐 Online Akun Sekolah</span>
                                    <span class="text-xl font-black text-white tabular-nums" x-text="analytics.method_breakdown?.online ?? 0"></span>
                                </div>
                                <div class="p-3.5 rounded-2xl bg-slate-900 border border-white/10 flex items-center justify-between">
                                    <span class="text-xs sm:text-sm font-bold text-slate-300">🖥️ Bilik Suara (NISN/RFID/NIP)</span>
                                    <span class="text-xl font-black text-emerald-300 tabular-nums"
                                          x-text="(analytics.method_breakdown?.booth_nisn ?? 0) + (analytics.method_breakdown?.booth_rfid ?? 0) + (analytics.method_breakdown?.booth_nip ?? 0)"></span>
                                </div>
                                <div class="grid grid-cols-2 gap-3 pt-1">
                                    <div class="p-3.5 rounded-2xl bg-sky-500/15 border border-sky-400/25 text-center">
                                        <div class="text-xs font-bold text-sky-300">Laki-Laki (L)</div>
                                        <div class="text-2xl font-black text-white mt-1 tabular-nums" x-text="analytics.gender_breakdown?.L ?? 0"></div>
                                    </div>
                                    <div class="p-3.5 rounded-2xl bg-rose-500/15 border border-rose-400/25 text-center">
                                        <div class="text-xs font-bold text-rose-300">Perempuan (P)</div>
                                        <div class="text-2xl font-black text-white mt-1 tabular-nums" x-text="analytics.gender_breakdown?.P ?? 0"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="shrink-0 flex items-center justify-between text-[11px] text-slate-400 pt-2 border-t border-white/10">
                        <span>Data diperbarui otomatis tiap 4 detik</span>
                        <span>Berikutnya: Slide 3 — Peta Kehadiran 22 Rombel</span>
                    </div>
                </section>

                <!-- SLIDE 3: PETA KEHADIRAN 22 ROMBEL -->
                <section x-show="currentSlide === 3" x-cloak
                         class="flex-1 min-h-0 rounded-2xl sm:rounded-3xl bg-slate-900/90 border border-white/10 p-4 sm:p-6 shadow-xl flex flex-col justify-between gap-3">
                    <div class="flex items-center justify-between border-b border-white/10 pb-3 shrink-0">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="px-2 py-0.5 rounded-md bg-sky-500/20 text-sky-300 text-[10px] font-black uppercase">Slide 3 / 3</span>
                                <h2 class="text-base sm:text-xl font-black text-white">📋 Peta Kehadiran Pemilih per Rombongan Belajar</h2>
                            </div>
                            <p class="text-xs text-slate-400 mt-0.5">Memantau kelengkapan partisipasi seluruh kelas secara real-time.</p>
                        </div>
                        <span class="px-3 py-1 rounded-full bg-emerald-500/20 text-emerald-300 border border-emerald-400/30 text-xs font-black"
                              x-text="analytics.class_breakdown.length + ' Rombel Aktif'"></span>
                    </div>

                    <div class="flex-1 min-h-0 flex items-center">
                        <div class="w-full grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-2.5 sm:gap-3">
                            <template x-for="cls in analytics.class_breakdown" :key="cls.class_id">
                                <div class="p-3 rounded-2xl bg-slate-950/75 border space-y-1.5 transition"
                                     :class="cls.turnout_pct >= 100 ? 'border-emerald-500/60 bg-emerald-950/35' : 'border-white/10'">
                                    <div class="flex items-center justify-between gap-1">
                                        <span class="text-xs font-extrabold text-white truncate" x-text="cls.class_name"></span>
                                        <span class="text-[10px] font-black px-1.5 py-0.5 rounded-md tabular-nums"
                                              :class="cls.turnout_pct >= 100 ? 'bg-emerald-500/20 text-emerald-300' : 'bg-indigo-500/20 text-indigo-300'"
                                              x-text="cls.turnout_pct + '%'"></span>
                                    </div>
                                    <div class="flex items-baseline justify-between text-xs">
                                        <span class="font-black text-white tabular-nums" x-text="cls.voted + ' / ' + cls.dpt"></span>
                                        <span class="text-[10px] text-slate-400">Sisa: <strong class="text-amber-300" x-text="cls.remaining"></strong></span>
                                    </div>
                                    <div class="w-full h-2 rounded-full bg-slate-800 overflow-hidden">
                                        <div class="h-full transition-all duration-500"
                                             :class="cls.turnout_pct >= 100 ? 'bg-emerald-400' : 'bg-indigo-500'"
                                             :style="'width:' + Math.min(100, cls.turnout_pct) + '%'"></div>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    <div class="shrink-0 flex items-center justify-between text-[11px] text-slate-400 pt-2 border-t border-white/10">
                        <span>Tekan Spasi untuk Jeda/Putar &bull; Panah Kiri/Kanan untuk pindah slide</span>
                        <span>Kembali ke: Slide 1 — Perolehan Suara Kandidat</span>
                    </div>
                </section>

            </div>
        @endif
    </main>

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
                currentSlide: 1,
                totalSlides: 3,
                slideDuration: 12,
                slideCountdown: 12,
                slidePaused: false,

                init() {
                    this.updateClock();
                    this.updateCountdown();
                    setInterval(() => {
                        this.updateClock();
                        this.updateCountdown();
                        this.tickSlide();
                    }, 1000);

                    if (config.hasElection && config.liveUrl) {
                        setInterval(() => this.pollLiveData(), 4000);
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
                    this.currentSlide = n;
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
                            this.analytics.participations_count = data.participations_count;
                            this.analytics.student_voted_count = data.student_voted_count;
                            this.analytics.ptk_voted_count = data.ptk_voted_count;
                            this.analytics.student_turnout_pct = data.student_turnout_pct;
                            this.analytics.ptk_turnout_pct = data.ptk_turnout_pct;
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
                    } catch (e) {
                        // Retry on next 4s tick
                    }
                },

                updateClock() {
                    const now = new Date();
                    const fmt = new Intl.DateTimeFormat('id-ID', {
                        timeZone: 'Asia/Jakarta',
                        hour: '2-digit',
                        minute: '2-digit',
                        second: '2-digit',
                        hour12: false
                    }).format(now);
                    this.clockText = fmt.replace(/\./g, ':') + ' WIB';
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
                        prefix = 'Sisa Waktu: ';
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
