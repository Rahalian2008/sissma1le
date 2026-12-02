@extends('layouts.app')

@section('title', 'Pemilihan OSIS, MPK & Ketua Ekstrakurikuler')

@section('content')
@php
    $defaultCreateCategory = old('category', in_array($categoryFilter, ['osis', 'mpk', 'ekstrakurikuler'], true)
        ? $categoryFilter
        : ($isFullManager ? 'osis' : 'ekstrakurikuler'));
    $defaultVoterScope = old('voter_scope', $defaultCreateCategory === 'ekstrakurikuler' ? 'extracurricular_members' : 'all_school');
@endphp

<div class="max-w-7xl 2xl:max-w-[1600px] mx-auto space-y-5 sm:space-y-6"
     x-data="electionHub({
        openCreateModal: {{ ($shouldAutoOpenCreate ?? false) || $errors->any() ? 'true' : 'false' }},
        category: @js($defaultCreateCategory),
        voterScope: @js($defaultVoterScope),
        selectedExtraId: @js(old('extracurricular_id', $preselectedExtraId ?? '')),
        titleText: @js(old('title', '')),
        periodLabel: @js(old('period_label', '2026/2027')),
        includePtk: {{ $defaultCreateCategory === 'ekstrakurikuler' ? 'false' : 'true' }},
        extracurriculars: @js($extracurricularsJson ?? [])
     })">

    <!-- 1. HERO HEADER E-VOTING KESISWAAN -->
    <div class="relative overflow-hidden rounded-2xl sm:rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 p-5 sm:p-6 lg:p-7 text-white shadow-xl border border-slate-800">
        <div class="absolute -right-12 -top-12 w-64 h-64 rounded-full bg-indigo-500/15 blur-3xl pointer-events-none"></div>
        <div class="absolute -left-12 -bottom-12 w-64 h-64 rounded-full bg-emerald-500/15 blur-3xl pointer-events-none"></div>

        <div class="relative z-10 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2.5">
                <div class="inline-flex flex-wrap items-center gap-2">
                    <span class="px-3 py-1 rounded-full text-[11px] font-extrabold uppercase tracking-wider bg-emerald-500/20 text-emerald-300 border border-emerald-400/30 flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                        LUBER &bull; JURDIL &bull; REAL-TIME
                    </span>
                    <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-white/10 text-indigo-200 border border-white/10">
                        Kesiswaan SMAN 1 Lengkong
                    </span>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('public.elections.monitor', $activeMonitorElection) }}" target="_blank"
                       class="px-3.5 py-1.5 rounded-xl bg-sky-500/20 hover:bg-sky-500/30 text-sky-200 border border-sky-400/30 font-bold text-xs transition flex items-center gap-1.5 backdrop-blur-xs">
                        <span>📺</span>
                        <span>Monitor Real-Time</span>
                    </a>

                    <a href="{{ route('public.elections.booth', $activeMonitorElection) }}" target="_blank"
                       class="px-3.5 py-1.5 rounded-xl bg-amber-500/20 hover:bg-amber-500/30 text-amber-200 border border-amber-400/30 font-bold text-xs transition flex items-center gap-1.5 backdrop-blur-xs">
                        <span>🗳️</span>
                        <span>Bilik Suara Publik</span>
                    </a>
                </div>
            </div>

            <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
                <div class="space-y-1.5 max-w-3xl">
                    <h1 class="text-xl sm:text-2xl lg:text-3xl font-black tracking-tight text-white leading-tight">
                        E-Voting Pemilihan OSIS, MPK &amp; Ketua Ekstrakurikuler
                    </h1>
                    <p class="text-xs sm:text-sm text-slate-300 leading-relaxed">
                        Terintegrasi Daftar Pemilih Tetap ({{ number_format($allStats['total_dpt_school']) }} siswa aktif + {{ number_format($allStats['total_ptk_dpt']) }} Kepsek, Guru &amp; TU) serta 15 ekstrakurikuler resmi. Terenkripsi, bebas duplikasi suara, dan dilengkapi monitor real-time publik.
                    </p>
                </div>

                @if($canManageAny)
                <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                    @if($isFullManager)
                    <form action="{{ route('elections.starter_pack') }}" method="POST" class="inline"
                          onsubmit="return confirm('Siapkan template otomatis Pemilihan OSIS, MPK, dan seluruh 15 Ekstrakurikuler (status Draf Persiapan)?')">
                        @csrf
                        <input type="hidden" name="include_all_extras" value="1">
                        <button type="submit"
                                class="px-4 py-2.5 rounded-xl bg-white/10 hover:bg-white/20 text-white border border-white/15 font-bold text-xs sm:text-sm transition flex items-center gap-2 cursor-pointer backdrop-blur-xs">
                            <span>⚡</span>
                            <span>Siapkan Paket Lengkap</span>
                        </button>
                    </form>
                    @endif

                    <button type="button" @click="openCreateModal = true"
                            class="px-4 sm:px-5 py-2.5 rounded-xl bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-400 hover:to-teal-400 text-slate-950 font-black text-xs sm:text-sm shadow-lg shadow-emerald-500/25 transition flex items-center gap-2 cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                        </svg>
                        <span>Buat Pemilihan Baru</span>
                    </button>
                </div>
                @endif
            </div>
        </div>

        <!-- 4 KPI Stats Cards -->
        <div class="relative z-10 grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 mt-5 pt-4 border-t border-white/10">
            <div class="bg-white/5 backdrop-blur-xs rounded-2xl p-3.5 border border-white/10">
                <div class="text-[10px] sm:text-xs font-bold text-slate-400 uppercase tracking-wider">Total Agenda Pemilihan</div>
                <div class="text-2xl sm:text-3xl font-black text-white mt-1 tabular-nums">{{ $allStats['total_elections'] }}</div>
                <div class="text-[11px] text-indigo-300 mt-0.5">OSIS ({{ $allStats['osis_count'] }}) &bull; MPK ({{ $allStats['mpk_count'] }}) &bull; Ekskul ({{ $allStats['ekstra_count'] }})</div>
            </div>

            <div class="bg-white/5 backdrop-blur-xs rounded-2xl p-3.5 border border-white/10">
                <div class="text-[10px] sm:text-xs font-bold text-slate-400 uppercase tracking-wider">Pemilihan Berlangsung</div>
                <div class="text-2xl sm:text-3xl font-black text-emerald-400 mt-1 tabular-nums">{{ $allStats['active_elections'] }}</div>
                <div class="text-[11px] text-emerald-200/80 mt-0.5">Status Live Voting Aktif</div>
            </div>

            <div class="bg-white/5 backdrop-blur-xs rounded-2xl p-3.5 border border-white/10">
                <div class="text-[10px] sm:text-xs font-bold text-slate-400 uppercase tracking-wider">DPT Sekolah Aktif</div>
                <div class="text-2xl sm:text-3xl font-black text-sky-300 mt-1 tabular-nums">{{ number_format($allStats['total_dpt_school'] + $allStats['total_ptk_dpt']) }}</div>
                <div class="text-[11px] text-slate-300 mt-0.5">{{ number_format($allStats['total_dpt_school']) }} Siswa &bull; {{ number_format($allStats['total_ptk_dpt']) }} Kepsek, Guru &amp; TU</div>
            </div>

            <div class="bg-white/5 backdrop-blur-xs rounded-2xl p-3.5 border border-white/10">
                <div class="text-[10px] sm:text-xs font-bold text-slate-400 uppercase tracking-wider">Total Suara Masuk</div>
                <div class="text-2xl sm:text-3xl font-black text-amber-300 mt-1 tabular-nums">{{ number_format($allStats['total_votes_cast']) }}</div>
                <div class="text-[11px] text-slate-300 mt-0.5">Terenkripsi &amp; Bebas Duplikasi</div>
            </div>
        </div>
    </div>

    <!-- 2. VOTER BALLOT CALL-TO-ACTION ALERT (SISWA & KEPSEK / GURU / TU) -->
    @if($student || $isPtkVoter)
        @php
            $voterDisplayName = $student ? $student->name : ($teacher?->name ?? auth()->user()->name);
            $voterDisplayUnit = $student
                ? ($student->schoolClass?->name ?? $student->current_rombel ?? 'Siswa Aktif')
                : ($teacher?->position ?: ($teacher?->employment_type ?? 'Guru / TU'));
        @endphp
        @if($pendingStudentBallots > 0)
            <div class="rounded-2xl bg-gradient-to-r from-emerald-50 to-teal-50 dark:from-emerald-950/60 dark:to-teal-950/50 border border-emerald-300 dark:border-emerald-700 p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-xs">
                <div class="flex items-start sm:items-center gap-3.5">
                    <div class="w-11 h-11 rounded-2xl bg-emerald-600 text-white flex items-center justify-center text-xl shrink-0 shadow-md shadow-emerald-600/30 animate-bounce">
                        🗳️
                    </div>
                    <div>
                        <h3 class="text-sm sm:text-base font-black text-emerald-950 dark:text-emerald-100">
                            Ada {{ $pendingStudentBallots }} Pemilihan Menunggu Suara Anda!
                        </h3>
                        <p class="text-xs text-emerald-800 dark:text-emerald-300 mt-0.5">
                            Halo <strong>{{ $voterDisplayName }}</strong> ({{ $voterDisplayUnit }}), gunakan hak pilih Anda sekarang sebelum waktu pemungutan suara berakhir.
                        </p>
                    </div>
                </div>
                <span class="px-3 py-1.5 rounded-xl bg-emerald-600 text-white text-xs font-extrabold self-start sm:self-center shrink-0">
                    Pilih Kartu di Bawah ↓
                </span>
            </div>
        @else
            <div class="rounded-2xl bg-slate-100/80 dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-3.5 sm:p-4 flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-indigo-500/15 text-indigo-600 dark:text-indigo-400 flex items-center justify-center text-lg shrink-0">✓</div>
                <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300">
                    Halo <strong>{{ $voterDisplayName }}</strong> ({{ $voterDisplayUnit }}). Tidak ada surat suara tertunda untuk Anda saat ini.
                </p>
            </div>
        @endif
    @endif

    <!-- 3. FILTER KATEGORI & STATUS -->
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/80 dark:border-slate-800 p-3.5 sm:p-4 flex flex-col md:flex-row md:items-center justify-between gap-3 shadow-2xs">
        <div class="flex flex-wrap items-center gap-1.5">
            @php
                $categoryTabs = [
                    'all' => ['label' => 'Semua Kategori', 'icon' => '🌐'],
                    'osis' => ['label' => 'Pemilihan OSIS', 'icon' => '🏛️'],
                    'mpk' => ['label' => 'Pemilihan MPK', 'icon' => '⚖️'],
                    'ekstrakurikuler' => ['label' => 'Ketua Ekstrakurikuler', 'icon' => '🏆'],
                ];
            @endphp
            @foreach($categoryTabs as $key => $tab)
                <a href="{{ route('elections.index', ['category' => $key, 'status' => $statusFilter]) }}"
                   class="px-3.5 py-2 rounded-xl text-xs font-bold transition flex items-center gap-1.5 {{ $categoryFilter === $key ? 'bg-indigo-600 text-white shadow-sm shadow-indigo-600/25' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-700' }}">
                    <span>{{ $tab['icon'] }}</span>
                    <span>{{ $tab['label'] }}</span>
                </a>
            @endforeach
        </div>

        <div class="flex items-center gap-2">
            <span class="text-[11px] font-bold text-slate-400 uppercase">Status:</span>
            @php
                $statusPills = [
                    'all' => 'Semua',
                    'active' => 'Live Voting',
                    'draft' => 'Draf',
                    'closed' => 'Selesai',
                ];
            @endphp
            <div class="flex flex-wrap items-center gap-1">
                @foreach($statusPills as $sKey => $sLabel)
                    <a href="{{ route('elections.index', ['category' => $categoryFilter, 'status' => $sKey]) }}"
                       class="px-2.5 py-1.5 rounded-lg text-[11px] font-bold transition {{ $statusFilter === $sKey ? 'bg-slate-900 dark:bg-slate-100 text-white dark:text-slate-900' : 'bg-slate-50 dark:bg-slate-800/70 text-slate-500 dark:text-slate-400 hover:bg-slate-200 dark:hover:bg-slate-700' }}">
                        {{ $sLabel }}
                    </a>
                @endforeach
            </div>
        </div>
    </div>

    <!-- 4. DAFTAR AGENDA PEMILIHAN -->
    @if($elections->isEmpty())
        <div class="bg-white dark:bg-slate-900 rounded-3xl border border-dashed border-slate-300 dark:border-slate-700 p-10 sm:p-14 text-center space-y-4">
            <div class="w-16 h-16 mx-auto rounded-2xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 flex items-center justify-center text-3xl">
                🗳️
            </div>
            <div class="max-w-md mx-auto">
                <h3 class="text-base sm:text-lg font-extrabold text-slate-900 dark:text-white">Belum Ada Agenda Pemilihan</h3>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-1">
                    @if($canManageAny)
                        Klik <strong>"Buat Pemilihan Baru"</strong> atau gunakan <strong>"Siapkan Paket Lengkap"</strong> untuk membuat agenda pemilihan OSIS, MPK, dan Ketua Ekstrakurikuler secara instan.
                    @else
                        Panitia Kesiswaan belum menerbitkan agenda pemilihan untuk kategori ini. Silakan periksa kembali secara berkala.
                    @endif
                </p>
            </div>
            @if($canManageAny)
                <div class="flex flex-wrap justify-center gap-3 pt-2">
                    <button type="button" @click="openCreateModal = true"
                            class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white font-bold text-xs sm:text-sm transition shadow-md cursor-pointer">
                        + Buat Pemilihan Pertama
                    </button>
                </div>
            @endif
        </div>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4 sm:gap-5">
            @foreach($elections as $election)
                @php
                    $effectiveState = $election->getEffectiveState();
                    $canManageThis = Auth::user() ? app(\App\Services\ElectionService::class)->canUserManageElection(Auth::user(), $election) : false;

                    $catBadge = match ($election->category) {
                        'osis' => ['bg' => 'bg-indigo-100 text-indigo-800 dark:bg-indigo-950/70 dark:text-indigo-300 border-indigo-200 dark:border-indigo-800', 'icon' => '🏛️', 'label' => 'OSIS'],
                        'mpk' => ['bg' => 'bg-teal-100 text-teal-800 dark:bg-teal-950/70 dark:text-teal-300 border-teal-200 dark:border-teal-800', 'icon' => '⚖️', 'label' => 'MPK'],
                        default => ['bg' => 'bg-amber-100 text-amber-800 dark:bg-amber-950/70 dark:text-amber-300 border-amber-200 dark:border-amber-800', 'icon' => '🏆', 'label' => 'EKSTRAKURIKULER'],
                    };

                    $stateBadge = match ($effectiveState) {
                        'live' => ['class' => 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border-emerald-500/30', 'dot' => 'bg-emerald-500 animate-pulse', 'text' => 'LIVE VOTING'],
                        'scheduled' => ['class' => 'bg-sky-500/15 text-sky-700 dark:text-sky-300 border-sky-500/30', 'dot' => 'bg-sky-500', 'text' => 'TERJADWAL'],
                        'ended' => ['class' => 'bg-amber-500/15 text-amber-700 dark:text-amber-300 border-amber-500/30', 'dot' => 'bg-amber-500', 'text' => 'WAKTU HABIS'],
                        'paused' => ['class' => 'bg-rose-500/15 text-rose-700 dark:text-rose-300 border-rose-500/30', 'dot' => 'bg-rose-500', 'text' => 'DIJEDA'],
                        'closed' => ['class' => 'bg-slate-200 text-slate-700 dark:bg-slate-800 dark:text-slate-300 border-slate-300 dark:border-slate-700', 'dot' => 'bg-slate-500', 'text' => 'SELESAI'],
                        default => ['class' => 'bg-slate-100 text-slate-600 dark:bg-slate-800/80 dark:text-slate-400 border-slate-200 dark:border-slate-700', 'dot' => 'bg-slate-400', 'text' => 'DRAF'],
                    };
                @endphp

                <div class="group bg-white dark:bg-slate-900 rounded-2xl sm:rounded-3xl border border-slate-200/90 dark:border-slate-800 hover:border-indigo-400 dark:hover:border-indigo-500/60 shadow-xs hover:shadow-xl transition-all duration-200 flex flex-col justify-between overflow-hidden">
                    <div class="p-5 space-y-4">
                        <!-- Top Badges Row -->
                        <div class="flex items-center justify-between gap-2 flex-wrap">
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-black border {{ $catBadge['bg'] }}">
                                <span>{{ $catBadge['icon'] }}</span>
                                <span>{{ $catBadge['label'] }}</span>
                            </span>

                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-extrabold border {{ $stateBadge['class'] }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ $stateBadge['dot'] }}"></span>
                                <span>{{ $stateBadge['text'] }}</span>
                            </span>
                        </div>

                        <!-- Title & Meta -->
                        <div>
                            <h3 class="text-base sm:text-lg font-extrabold text-slate-900 dark:text-white group-hover:text-indigo-600 dark:group-hover:text-indigo-400 transition leading-snug">
                                {{ $election->title }}
                            </h3>
                            <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1 text-[11px] text-slate-500 dark:text-slate-400 mt-1.5">
                                <span class="font-semibold text-slate-700 dark:text-slate-300">Periode {{ $election->period_label }}</span>
                                @if($election->extracurricular)
                                    <span>&bull;</span>
                                    <span class="font-bold text-amber-600 dark:text-amber-400">{{ $election->extracurricular->name }}</span>
                                    @if($election->extracurricular->category)
                                        <span class="px-1.5 py-0.5 rounded bg-amber-100 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 text-[10px] font-bold">
                                            {{ $election->extracurricular->category }}
                                        </span>
                                    @endif
                                @endif
                                <span>&bull;</span>
                                <span>{{ $election->scope_label }}</span>
                            </div>
                            @if($election->extracurricular)
                                <div class="text-[10.5px] text-slate-500 dark:text-slate-400 mt-1">
                                    Pembina: <strong class="text-slate-700 dark:text-slate-300">{{ $election->extracurricular->teacher_names }}</strong>
                                </div>
                            @endif
                        </div>

                        <!-- Candidate Preview Strip -->
                        <div class="flex items-center justify-between p-3 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-100 dark:border-slate-800">
                            <div class="flex items-center -space-x-2 overflow-hidden">
                                @forelse($election->candidates->take(4) as $cand)
                                    @if($cand->photo_url)
                                        <img src="{{ $cand->photo_url }}" alt="{{ $cand->display_name }}" class="inline-block h-9 w-9 rounded-full ring-2 ring-white dark:ring-slate-900 object-cover">
                                    @else
                                        <div class="inline-flex h-9 w-9 rounded-full ring-2 ring-white dark:ring-slate-900 bg-gradient-to-br from-indigo-500 to-teal-500 text-white items-center justify-center font-black text-xs">
                                            {{ $cand->formatted_number }}
                                        </div>
                                    @endif
                                @empty
                                    <span class="text-xs italic text-slate-400">Belum ada kandidat</span>
                                @endforelse
                            </div>
                            <span class="text-xs font-extrabold text-slate-700 dark:text-slate-200">
                                {{ $election->candidates_count }} Kandidat
                            </span>
                        </div>

                        <!-- Turnout Progress -->
                        <div class="space-y-1.5">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-semibold text-slate-500 dark:text-slate-400">Partisipasi DPT</span>
                                <span class="font-black text-slate-900 dark:text-white tabular-nums">
                                    {{ number_format($election->participations_count) }} / {{ number_format($election->dpt_count) }}
                                    <span class="text-indigo-600 dark:text-indigo-400">({{ $election->turnout_pct }}%)</span>
                                </span>
                            </div>
                            <div class="w-full h-2 rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                                <div class="h-full rounded-full bg-gradient-to-r from-indigo-500 via-teal-500 to-emerald-500 transition-all duration-500"
                                     style="width: {{ min(100, $election->turnout_pct) }}%"></div>
                            </div>
                        </div>

                        <!-- Winner Banner or Student Vote Status -->
                        @if($election->winnerCandidate)
                            <div class="p-2.5 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800 flex items-center gap-2 text-xs">
                                <span class="text-base">👑</span>
                                <div class="min-w-0">
                                    <div class="text-[10px] font-bold uppercase text-amber-700 dark:text-amber-300">Terpilih Resmi</div>
                                    <div class="font-black text-slate-900 dark:text-white truncate">{{ $election->winnerCandidate->display_name }}</div>
                                </div>
                            </div>
                        @elseif(($student || $isPtkVoter) && $election->student_has_voted)
                            <div class="p-2.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 flex items-center justify-between gap-2 text-xs">
                                <span class="font-bold text-emerald-700 dark:text-emerald-300 flex items-center gap-1.5">
                                    <span>✓</span> Sudah Memilih
                                </span>
                                <span class="font-mono text-[10px] font-bold text-emerald-800 dark:text-emerald-200 bg-emerald-100 dark:bg-emerald-900 px-2 py-0.5 rounded">
                                    {{ $election->student_participation?->receipt_code }}
                                </span>
                            </div>
                        @elseif(($student || $isPtkVoter) && $election->student_can_vote_now)
                            <div class="p-2.5 rounded-xl bg-indigo-50 dark:bg-indigo-950/40 border border-indigo-200 dark:border-indigo-800 flex items-center justify-between text-xs">
                                <span class="font-extrabold text-indigo-700 dark:text-indigo-300 flex items-center gap-1.5">
                                    <span class="w-2 h-2 rounded-full bg-indigo-500 animate-ping"></span>
                                    Hak Pilih Anda Tersedia!
                                </span>
                            </div>
                        @endif
                    </div>

                    <!-- Card Action Footer -->
                    <div class="px-4 sm:px-5 py-3.5 bg-slate-50/80 dark:bg-slate-800/40 border-t border-slate-100 dark:border-slate-800 space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            @if(($student || $isPtkVoter) && $election->student_can_vote_now)
                                <a href="{{ route('elections.show', ['election' => $election, 'tab' => 'ballot']) }}"
                                   class="flex-1 text-center px-4 py-2 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-500 hover:to-teal-500 text-white font-black text-xs shadow-sm transition">
                                    🗳️ Masuk Bilik Suara
                                </a>
                            @else
                                <a href="{{ route('elections.show', $election) }}"
                                   class="flex-1 text-center px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white font-bold text-xs shadow-xs transition">
                                    {{ $canManageThis ? '⚙️ Kelola & Quick Count' : '👁️ Lihat Pemilihan' }}
                                </a>
                            @endif

                            <a href="{{ route('public.elections.monitor', $election) }}" target="_blank"
                               title="Buka Monitor Real-Time Publik"
                               class="px-2.5 py-2 rounded-xl bg-sky-100 hover:bg-sky-200 dark:bg-sky-950/60 dark:hover:bg-sky-900 text-sky-800 dark:text-sky-300 transition text-xs font-bold shrink-0">
                                📺 Live
                            </a>

                            @if($canManageThis && $election->enable_booth_mode)
                                <a href="{{ route('elections.booth', $election) }}"
                                   title="Buka Mode Bilik Suara TPS (Scan RFID / NISN / NIP)"
                                   class="px-2.5 py-2 rounded-xl bg-amber-100 hover:bg-amber-200 dark:bg-amber-950/60 dark:hover:bg-amber-900 text-amber-800 dark:text-amber-300 transition text-xs font-bold shrink-0">
                                    🖥️ TPS
                                </a>
                            @endif
                        </div>

                        @if($canManageThis)
                            <div class="grid grid-cols-3 gap-1.5 pt-1 border-t border-slate-200/70 dark:border-slate-700/60">
                                <button type="button"
                                        @click="openEditElection(@js([
                                            'action' => route('elections.update', $election),
                                            'title' => $election->title,
                                            'category' => $election->category,
                                            'extracurricular_id' => $election->extracurricular_id ? (string) $election->extracurricular_id : '',
                                            'period_label' => $election->period_label,
                                            'voter_scope' => $election->voter_scope,
                                            'status' => $election->status,
                                            'starts_at' => $election->starts_at?->timezone('Asia/Jakarta')->format('Y-m-d\TH:i') ?? '',
                                            'ends_at' => $election->ends_at?->timezone('Asia/Jakarta')->format('Y-m-d\TH:i') ?? '',
                                            'description' => $election->description ?? '',
                                            'allow_public_quick_count' => (bool) $election->allow_public_quick_count,
                                            'enable_booth_mode' => (bool) $election->enable_booth_mode,
                                            'include_ptk' => $election->includesPtk(),
                                        ]))"
                                        title="Edit Pengaturan & Jadwal Pemilihan"
                                        class="px-2.5 py-1.5 rounded-xl bg-amber-50 hover:bg-amber-100 dark:bg-amber-950/50 dark:hover:bg-amber-900/70 text-amber-700 dark:text-amber-300 border border-amber-200/80 dark:border-amber-800/60 font-bold text-[11px] flex items-center justify-center gap-1 transition cursor-pointer">
                                    <span>✏️</span>
                                    <span>Edit</span>
                                </button>

                                <a href="{{ route('elections.print_minutes', $election) }}" target="_blank"
                                   title="Cetak Berita Acara Pemilihan"
                                   class="px-2.5 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700 font-bold text-[11px] flex items-center justify-center gap-1 transition">
                                    <span>🖨️</span>
                                    <span>Cetak</span>
                                </a>

                                <form action="{{ route('elections.destroy', $election) }}" method="POST"
                                      onsubmit="return confirm('Hapus permanen agenda {{ addslashes($election->title) }} beserta seluruh kandidat dan catatan suaranya?')"
                                      class="w-full">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            title="Hapus Pemilihan"
                                            class="w-full px-2.5 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 dark:bg-rose-950/50 dark:hover:bg-rose-900/70 text-rose-700 dark:text-rose-300 border border-rose-200/80 dark:border-rose-800/60 font-bold text-[11px] flex items-center justify-center gap-1 transition cursor-pointer">
                                        <span>🗑️</span>
                                        <span>Hapus</span>
                                    </button>
                                </form>
                            </div>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <!-- MODAL BUAT PEMILIHAN BARU -->
    @if($canManageAny)
    <div x-show="openCreateModal" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/75 backdrop-blur-xs"
         @keydown.escape.window="openCreateModal = false">
        <div @click.away="openCreateModal = false"
             class="w-full max-w-2xl bg-white dark:bg-slate-900 rounded-3xl border border-slate-200 dark:border-slate-800 shadow-2xl overflow-hidden max-h-[92vh] flex flex-col">
            <div class="px-6 py-4 bg-gradient-to-r from-indigo-600 to-teal-600 text-white flex items-center justify-between shrink-0">
                <div>
                    <h3 class="text-base sm:text-lg font-black">Buat Agenda Pemilihan Baru</h3>
                    <p class="text-[11px] text-indigo-100">OSIS, MPK, atau Ketua Ekstrakurikuler SMAN 1 Lengkong</p>
                </div>
                <button type="button" @click="openCreateModal = false" class="p-1.5 rounded-xl bg-white/15 hover:bg-white/25 text-white cursor-pointer">✕</button>
            </div>

            <form action="{{ route('elections.store') }}" method="POST" class="p-6 space-y-4 overflow-y-auto">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Kategori Pemilihan *</label>
                        <select name="category" x-model="category" @change="onCategoryChange($event.target.value)"
                                class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-sm font-semibold text-slate-800 dark:text-white outline-none focus:ring-2 focus:ring-indigo-500">
                            @if($isFullManager)
                                <option value="osis">🏛️ Pemilihan OSIS</option>
                                <option value="mpk">⚖️ Pemilihan MPK</option>
                            @endif
                            <option value="ekstrakurikuler">🏆 Pemilihan Ketua Ekstrakurikuler</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Periode Kepengurusan *</label>
                        <input type="text" name="period_label" x-model="periodLabel" required
                               placeholder="Contoh: 2026/2027"
                               class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-sm font-semibold text-slate-800 dark:text-white outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>
                </div>

                <!-- Pilihan Jenis & Ekstrakurikuler jika kategori = ekstrakurikuler -->
                <div x-show="category === 'ekstrakurikuler'"
                     class="p-4 rounded-2xl bg-amber-50/70 dark:bg-amber-950/30 border border-amber-300/80 dark:border-amber-700/60 space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <div class="text-xs font-black uppercase tracking-wider text-amber-800 dark:text-amber-300 flex items-center gap-1.5">
                            <span>🏆</span>
                            <span>Konfigurasi Pemilihan Ketua Ekstrakurikuler</span>
                        </div>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-500/20 text-amber-800 dark:text-amber-200">
                            Pemilih Khusus Anggota Ekstra
                        </span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Filter Jenis / Bidang Ekstra</label>
                            <select x-model="extraTypeFilter"
                                    class="w-full px-3.5 py-2.5 rounded-xl bg-white dark:bg-slate-900 border border-amber-200 dark:border-slate-700 text-xs sm:text-sm font-semibold text-slate-800 dark:text-white outline-none focus:ring-2 focus:ring-amber-500">
                                <option value="">Semua Jenis Ekstrakurikuler</option>
                                @foreach($extraCategories ?? [] as $cat)
                                    <option value="{{ $cat }}">{{ $cat }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Pilih Ekstrakurikuler *</label>
                            <select name="extracurricular_id" x-model="selectedExtraId"
                                    @change="onExtraSelected($event.target.value)"
                                    :required="category === 'ekstrakurikuler'"
                                    class="w-full px-3.5 py-2.5 rounded-xl bg-white dark:bg-slate-900 border border-amber-200 dark:border-slate-700 text-xs sm:text-sm font-semibold text-slate-800 dark:text-white outline-none focus:ring-2 focus:ring-amber-500">
                                <option value="">-- Pilih Jenis Ekstrakurikuler --</option>
                                <template x-for="ex in filteredCreateExtras" :key="ex.id">
                                    <option :value="ex.id" x-text="ex.name + ' • ' + ex.category + ' (' + ex.members_count + ' Anggota)'"></option>
                                </template>
                            </select>
                        </div>
                    </div>

                    <!-- Info DPT Otomatis Anggota Ekskul -->
                    <template x-if="selectedExtra">
                        <div class="p-3 rounded-xl bg-white/80 dark:bg-slate-900/90 border border-emerald-300/70 dark:border-emerald-700/60 flex flex-wrap items-center justify-between gap-2 text-xs">
                            <div class="space-y-0.5">
                                <div class="font-extrabold text-slate-900 dark:text-white">
                                    <span x-text="selectedExtra.name"></span>
                                    <span class="ml-1.5 px-2 py-0.5 rounded-full text-[10px] font-bold bg-indigo-100 dark:bg-indigo-950 text-indigo-700 dark:text-indigo-300" x-text="selectedExtra.category"></span>
                                </div>
                                <div class="text-[11px] text-slate-500 dark:text-slate-400">
                                    Pembina: <strong class="text-slate-700 dark:text-slate-200" x-text="selectedExtra.teacher_names || '-'"></strong>
                                </div>
                            </div>
                            <div class="px-3 py-1.5 rounded-xl bg-emerald-500/15 border border-emerald-500/30 text-emerald-700 dark:text-emerald-300 font-black text-xs">
                                DPT: <span x-text="selectedExtra.members_count"></span> Anggota Terdaftar
                            </div>
                        </div>
                    </template>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Judul Pemilihan *</label>
                    <input type="text" name="title" x-model="titleText" required
                           placeholder="Contoh: Pemilihan Ketua & Wakil Ketua OSIS Periode 2026/2027"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-sm font-semibold text-slate-800 dark:text-white outline-none focus:ring-2 focus:ring-indigo-500">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Cakupan Pemilih Tetap (DPT) *</label>
                        <select name="voter_scope" x-model="voterScope" @change="onVoterScopeChange($event.target.value)"
                                class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-sm font-semibold text-slate-800 dark:text-white outline-none focus:ring-2 focus:ring-indigo-500">
                            <option value="all_school">Seluruh Warga SMAN 1 Lengkong — Siswa, Kepsek, Guru &amp; TU ({{ $allStats['total_dpt_school'] + $allStats['total_ptk_dpt'] }} Pemilih)</option>
                            <option value="all_students">Seluruh Siswa Aktif ({{ $allStats['total_dpt_school'] }} Siswa)</option>
                            <option value="extracurricular_members">Khusus Anggota Ekstrakurikuler Terdaftar</option>
                            <option value="grade_x">Khusus Siswa Kelas X</option>
                            <option value="grade_xi">Khusus Siswa Kelas XI</option>
                            <option value="grade_xii">Khusus Siswa Kelas XII</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Status Awal</label>
                        <select name="status"
                                class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-sm font-semibold text-slate-800 dark:text-white outline-none focus:ring-2 focus:ring-indigo-500">
                            <option value="draft">📝 Draf Persiapan (Input Kandidat Dulu)</option>
                            <option value="active">🟢 Langsung Aktif (Terjadwal)</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Jadwal Mulai (WIB - Opsional)</label>
                        <input type="datetime-local" name="starts_at" value="{{ old('starts_at') }}"
                               class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-sm text-slate-800 dark:text-white outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Jadwal Selesai (WIB - Opsional)</label>
                        <input type="datetime-local" name="ends_at" value="{{ old('ends_at') }}"
                               class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-sm text-slate-800 dark:text-white outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Deskripsi / Ketentuan Pemilihan</label>
                    <textarea name="description" rows="2" placeholder="Catatan singkat pelaksanaan atau aturan pemungutan suara..."
                              class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-sm text-slate-800 dark:text-white outline-none focus:ring-2 focus:ring-indigo-500">{{ old('description') }}</textarea>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-1">
                    <label class="flex items-start gap-2.5 p-3 rounded-xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200 dark:border-slate-700 cursor-pointer">
                        <input type="hidden" name="include_ptk" value="0">
                        <input type="checkbox" name="include_ptk" value="1" x-model="includePtk" @change="onIncludePtkChange($event.target.checked)" class="mt-0.5 rounded text-indigo-600 focus:ring-indigo-500">
                        <div>
                            <div class="text-xs font-bold text-slate-800 dark:text-white">Libatkan Kepsek, Guru &amp; TU</div>
                            <div class="text-[10.5px] text-slate-500 dark:text-slate-400">Menambahkan {{ $allStats['total_ptk_dpt'] }} PTK ke Daftar Pemilih Tetap.</div>
                        </div>
                    </label>

                    <label class="flex items-start gap-2.5 p-3 rounded-xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200 dark:border-slate-700 cursor-pointer">
                        <input type="checkbox" name="allow_public_quick_count" value="1" checked class="mt-0.5 rounded text-indigo-600 focus:ring-indigo-500">
                        <div>
                            <div class="text-xs font-bold text-slate-800 dark:text-white">Tampilkan Live Quick Count Publik</div>
                            <div class="text-[10.5px] text-slate-500 dark:text-slate-400">Jika dimatikan, suara dirahasiakan sampai pemilu ditutup.</div>
                        </div>
                    </label>

                    <label class="flex items-start gap-2.5 p-3 rounded-xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200 dark:border-slate-700 cursor-pointer">
                        <input type="checkbox" name="enable_booth_mode" value="1" checked class="mt-0.5 rounded text-indigo-600 focus:ring-indigo-500">
                        <div>
                            <div class="text-xs font-bold text-slate-800 dark:text-white">Aktifkan Mode Bilik TPS</div>
                            <div class="text-[10.5px] text-slate-500 dark:text-slate-400">Pemilih mencoblos lewat RFID / NISN / NIP di bilik suara.</div>
                        </div>
                    </label>
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-slate-100 dark:border-slate-800">
                    <button type="button" @click="openCreateModal = false"
                            class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-300 font-bold text-xs cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                            class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white font-black text-xs shadow-md shadow-indigo-600/25 cursor-pointer">
                        Simpan &amp; Lanjut Tambah Kandidat →
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL EDIT PEMILIHAN -->
    <div x-show="openEditModal" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/75 backdrop-blur-xs"
         @keydown.escape.window="openEditModal = false">
        <div @click.away="openEditModal = false"
             class="w-full max-w-2xl bg-white dark:bg-slate-900 rounded-3xl border border-slate-200 dark:border-slate-800 shadow-2xl overflow-hidden max-h-[92vh] flex flex-col">
            <div class="px-6 py-4 bg-gradient-to-r from-amber-500 to-orange-500 text-slate-950 flex items-center justify-between shrink-0">
                <div>
                    <h3 class="text-base sm:text-lg font-black">✏️ Edit Agenda Pemilihan</h3>
                    <p class="text-[11px] font-semibold text-slate-900/80">Perbarui judul, kategori, status, jadwal, atau cakupan pemilih</p>
                </div>
                <button type="button" @click="openEditModal = false" class="p-1.5 rounded-xl bg-black/10 hover:bg-black/20 text-slate-950 font-bold cursor-pointer">✕</button>
            </div>

            <form :action="editForm.action" method="POST" class="p-6 space-y-4 overflow-y-auto">
                @csrf
                @method('PUT')
                <input type="hidden" name="redirect_to" value="index">

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Kategori Pemilihan *</label>
                        <select name="category" x-model="editForm.category" @change="onEditCategoryChange($event.target.value)"
                                class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-sm font-semibold text-slate-800 dark:text-white outline-none focus:ring-2 focus:ring-amber-500">
                            @if($isFullManager)
                                <option value="osis">🏛️ Pemilihan OSIS</option>
                                <option value="mpk">⚖️ Pemilihan MPK</option>
                            @endif
                            <option value="ekstrakurikuler">🏆 Pemilihan Ketua Ekstrakurikuler</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Periode Kepengurusan *</label>
                        <input type="text" name="period_label" x-model="editForm.period_label" required
                               class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-sm font-semibold text-slate-800 dark:text-white outline-none focus:ring-2 focus:ring-amber-500">
                    </div>
                </div>

                <div x-show="editForm.category === 'ekstrakurikuler'"
                     class="p-4 rounded-2xl bg-amber-50/70 dark:bg-amber-950/30 border border-amber-300/80 dark:border-amber-700/60 space-y-3">
                    <div class="text-xs font-black uppercase tracking-wider text-amber-800 dark:text-amber-300 flex items-center gap-1.5">
                        <span>🏆</span>
                        <span>Jenis &amp; Ekstrakurikuler</span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Filter Jenis / Bidang Ekstra</label>
                            <select x-model="editExtraTypeFilter"
                                    class="w-full px-3.5 py-2.5 rounded-xl bg-white dark:bg-slate-900 border border-amber-200 dark:border-slate-700 text-xs sm:text-sm font-semibold text-slate-800 dark:text-white outline-none focus:ring-2 focus:ring-amber-500">
                                <option value="">Semua Jenis Ekstrakurikuler</option>
                                @foreach($extraCategories ?? [] as $cat)
                                    <option value="{{ $cat }}">{{ $cat }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Ekstrakurikuler *</label>
                            <select name="extracurricular_id" x-model="editForm.extracurricular_id"
                                    :required="editForm.category === 'ekstrakurikuler'"
                                    class="w-full px-3.5 py-2.5 rounded-xl bg-white dark:bg-slate-900 border border-amber-200 dark:border-slate-700 text-xs sm:text-sm font-semibold text-slate-800 dark:text-white outline-none focus:ring-2 focus:ring-amber-500">
                                <option value="">-- Pilih Jenis Ekstrakurikuler --</option>
                                <template x-for="ex in filteredEditExtras" :key="ex.id">
                                    <option :value="ex.id" x-text="ex.name + ' • ' + ex.category + ' (' + ex.members_count + ' Anggota)'"></option>
                                </template>
                            </select>
                        </div>
                    </div>

                    <template x-if="selectedEditExtra">
                        <div class="p-2.5 rounded-xl bg-white/80 dark:bg-slate-900/90 border border-emerald-300/70 dark:border-emerald-700/60 flex flex-wrap items-center justify-between gap-2 text-xs">
                            <span class="font-bold text-slate-800 dark:text-white">
                                <span x-text="selectedEditExtra.name"></span> &bull; Pembina: <span x-text="selectedEditExtra.teacher_names || '-'"></span>
                            </span>
                            <span class="px-2.5 py-0.5 rounded-lg bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 font-black">
                                DPT: <span x-text="selectedEditExtra.members_count"></span> Anggota
                            </span>
                        </div>
                    </template>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Judul Pemilihan *</label>
                    <input type="text" name="title" x-model="editForm.title" required
                           class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-sm font-semibold text-slate-800 dark:text-white outline-none focus:ring-2 focus:ring-amber-500">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Cakupan Pemilih Tetap (DPT) *</label>
                        <select name="voter_scope" x-model="editForm.voter_scope" @change="onEditVoterScopeChange($event.target.value)"
                                class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-sm font-semibold text-slate-800 dark:text-white outline-none focus:ring-2 focus:ring-amber-500">
                            <option value="all_school">Seluruh Warga SMAN 1 Lengkong — Siswa, Kepsek, Guru &amp; TU ({{ $allStats['total_dpt_school'] + $allStats['total_ptk_dpt'] }} Pemilih)</option>
                            <option value="all_students">Seluruh Siswa Aktif ({{ $allStats['total_dpt_school'] }} Siswa)</option>
                            <option value="extracurricular_members">Khusus Anggota Ekstrakurikuler Terdaftar</option>
                            <option value="grade_x">Khusus Siswa Kelas X</option>
                            <option value="grade_xi">Khusus Siswa Kelas XI</option>
                            <option value="grade_xii">Khusus Siswa Kelas XII</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Status Pemilihan *</label>
                        <select name="status" x-model="editForm.status"
                                class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-sm font-semibold text-slate-800 dark:text-white outline-none focus:ring-2 focus:ring-amber-500">
                            <option value="draft">📝 Draf Persiapan</option>
                            <option value="active">🟢 Aktif (Live Voting)</option>
                            <option value="paused">⏸️ Dijeda Sementara</option>
                            <option value="closed">⏹️ Selesai &amp; Ditutup Resmi</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Jadwal Mulai (WIB - Opsional)</label>
                        <input type="datetime-local" name="starts_at" x-model="editForm.starts_at"
                               class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-sm text-slate-800 dark:text-white outline-none focus:ring-2 focus:ring-amber-500">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Jadwal Selesai (WIB - Opsional)</label>
                        <input type="datetime-local" name="ends_at" x-model="editForm.ends_at"
                               class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-sm text-slate-800 dark:text-white outline-none focus:ring-2 focus:ring-amber-500">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Deskripsi / Ketentuan Pemilihan</label>
                    <textarea name="description" x-model="editForm.description" rows="2"
                              class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-sm text-slate-800 dark:text-white outline-none focus:ring-2 focus:ring-amber-500"></textarea>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-1">
                    <label class="flex items-start gap-2.5 p-3 rounded-xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200 dark:border-slate-700 cursor-pointer">
                        <input type="hidden" name="include_ptk" value="0">
                        <input type="checkbox" name="include_ptk" value="1" x-model="editForm.include_ptk" @change="onEditIncludePtkChange($event.target.checked)" class="mt-0.5 rounded text-amber-500 focus:ring-amber-500">
                        <div>
                            <div class="text-xs font-bold text-slate-800 dark:text-white">Libatkan Kepsek, Guru &amp; TU</div>
                            <div class="text-[10.5px] text-slate-500 dark:text-slate-400">Menambahkan {{ $allStats['total_ptk_dpt'] }} PTK ke DPT pemilihan ini.</div>
                        </div>
                    </label>

                    <label class="flex items-start gap-2.5 p-3 rounded-xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200 dark:border-slate-700 cursor-pointer">
                        <input type="checkbox" name="allow_public_quick_count" value="1" x-model="editForm.allow_public_quick_count" class="mt-0.5 rounded text-amber-500 focus:ring-amber-500">
                        <div>
                            <div class="text-xs font-bold text-slate-800 dark:text-white">Tampilkan Live Quick Count Publik</div>
                            <div class="text-[10.5px] text-slate-500 dark:text-slate-400">Jika dimatikan, suara dirahasiakan sampai pemilu ditutup.</div>
                        </div>
                    </label>

                    <label class="flex items-start gap-2.5 p-3 rounded-xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200 dark:border-slate-700 cursor-pointer">
                        <input type="checkbox" name="enable_booth_mode" value="1" x-model="editForm.enable_booth_mode" class="mt-0.5 rounded text-amber-500 focus:ring-amber-500">
                        <div>
                            <div class="text-xs font-bold text-slate-800 dark:text-white">Aktifkan Mode Bilik TPS</div>
                            <div class="text-[10.5px] text-slate-500 dark:text-slate-400">Pemilih mencoblos lewat RFID / NISN / NIP di bilik suara.</div>
                        </div>
                    </label>
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-slate-100 dark:border-slate-800">
                    <button type="button" @click="openEditModal = false"
                            class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-300 font-bold text-xs cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                            class="px-5 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-black text-xs shadow-md shadow-amber-500/25 cursor-pointer">
                        ✓ Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
    @endif
</div>

<script>
    function electionHub(config) {
        return {
            openCreateModal: Boolean(config.openCreateModal),
            openEditModal: false,
            category: config.category || 'osis',
            voterScope: config.voterScope || 'all_school',
            selectedExtraId: String(config.selectedExtraId || ''),
            extraTypeFilter: '',
            titleText: config.titleText || '',
            periodLabel: config.periodLabel || '2026/2027',
            includePtk: Boolean(config.includePtk),
            extracurriculars: Array.isArray(config.extracurriculars) ? config.extracurriculars : [],
            editExtraTypeFilter: '',
            editForm: {
                action: '',
                title: '',
                category: 'osis',
                extracurricular_id: '',
                period_label: '',
                voter_scope: 'all_school',
                status: 'draft',
                starts_at: '',
                ends_at: '',
                description: '',
                allow_public_quick_count: true,
                enable_booth_mode: true,
                include_ptk: true
            },

            init() {
                this.$watch('category', (val) => this.applyCategoryDefaults(val));

                if (this.selectedExtraId && this.category === 'ekstrakurikuler' && !this.titleText) {
                    this.onExtraSelected(this.selectedExtraId);
                }
            },

            get filteredCreateExtras() {
                if (!this.extraTypeFilter) return this.extracurriculars;
                return this.extracurriculars.filter(e => e.category === this.extraTypeFilter);
            },

            get selectedExtra() {
                if (!this.selectedExtraId) return null;
                return this.extracurriculars.find(e => String(e.id) === String(this.selectedExtraId)) || null;
            },

            get filteredEditExtras() {
                if (!this.editExtraTypeFilter) return this.extracurriculars;
                return this.extracurriculars.filter(e => e.category === this.editExtraTypeFilter);
            },

            get selectedEditExtra() {
                if (!this.editForm.extracurricular_id) return null;
                return this.extracurriculars.find(e => String(e.id) === String(this.editForm.extracurricular_id)) || null;
            },

            onCategoryChange(val) {
                this.category = val;
                this.applyCategoryDefaults(val);
            },

            applyCategoryDefaults(val) {
                if (val === 'ekstrakurikuler') {
                    this.voterScope = 'extracurricular_members';
                    this.includePtk = false;
                } else {
                    this.voterScope = 'all_school';
                    this.selectedExtraId = '';
                    this.extraTypeFilter = '';
                    this.includePtk = true;
                }
            },

            onVoterScopeChange(val) {
                this.voterScope = val;
                this.includePtk = val === 'all_school';
            },

            onIncludePtkChange(checked) {
                this.includePtk = Boolean(checked);
                if (!this.includePtk && this.voterScope === 'all_school') {
                    this.voterScope = 'all_students';
                }
            },

            onExtraSelected(extraId) {
                this.selectedExtraId = String(extraId || '');
                const found = this.selectedExtra;
                if (found) {
                    this.voterScope = 'extracurricular_members';
                    this.includePtk = false;
                    if (!this.titleText.trim() || this.titleText.startsWith('Pemilihan Ketua ')) {
                        this.titleText = `Pemilihan Ketua ${found.name} Periode ${this.periodLabel || '2026/2027'}`;
                    }
                }
            },

            onEditCategoryChange(val) {
                this.editForm.category = val;
                this.applyEditCategoryDefaults(val);
            },

            applyEditCategoryDefaults(val) {
                if (val === 'ekstrakurikuler') {
                    this.editForm.voter_scope = 'extracurricular_members';
                    this.editForm.include_ptk = false;
                } else {
                    this.editForm.voter_scope = 'all_school';
                    this.editForm.extracurricular_id = '';
                    this.editExtraTypeFilter = '';
                    this.editForm.include_ptk = true;
                }
            },

            onEditVoterScopeChange(val) {
                this.editForm.voter_scope = val;
                this.editForm.include_ptk = val === 'all_school';
            },

            onEditIncludePtkChange(checked) {
                this.editForm.include_ptk = Boolean(checked);
                if (!this.editForm.include_ptk && this.editForm.voter_scope === 'all_school') {
                    this.editForm.voter_scope = 'all_students';
                }
            },

            openEditElection(data) {
                this.editExtraTypeFilter = '';
                this.editForm = Object.assign({}, data);
                this.openEditModal = true;
            }
        };
    }
</script>
@endsection
