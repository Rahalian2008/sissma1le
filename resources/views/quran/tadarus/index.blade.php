@extends('layouts.app')

@section('title', 'Tadarus Al-Qur\'an Terverifikasi - SMAN 1 Lengkong')

@section('content')
@php
    $roleCtx = $stats['role_context'] ?? [];
    $heroGradient = $roleCtx['hero_gradient'] ?? 'from-emerald-900 via-teal-950 to-slate-950';
    $profileKey = $roleCtx['profile_key'] ?? 'teacher';
    $supSummary = $roleCtx['supervision_summary'] ?? null;
    $supBreakdown = $roleCtx['supervision_breakdown'] ?? [];
    $childSummary = $roleCtx['child_summary'] ?? null;
    $topThreePeers = $roleCtx['category_top_three'] ?? collect();
    $myWeeklyEntry = $roleCtx['my_weekly_entry'] ?? null;
@endphp
<div class="space-y-6" x-data="{ activeTab: 'history' }">

    <!-- NAVIGASI TADARUS MENYAMPING -->
    @include('quran.tadarus.partials.nav')

    <!-- HERO HEADER DASHBOARD TADARUS (MENYESUAIKAN ROLE AKTIF) -->
    <div class="relative overflow-hidden rounded-3xl bg-gradient-to-br {{ $heroGradient }} p-6 sm:p-8 text-white border border-emerald-500/30 shadow-2xl">
        <div class="absolute -right-16 -top-16 w-80 h-80 rounded-full bg-emerald-500/15 blur-3xl pointer-events-none"></div>
        <div class="absolute -left-16 -bottom-16 w-80 h-80 rounded-full bg-amber-500/10 blur-3xl pointer-events-none"></div>

        <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
            <div class="space-y-2 max-w-2xl">
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-widest bg-emerald-500/20 text-emerald-300 border border-emerald-400/30">
                        {{ $roleCtx['role_badge'] ?? '🕌 PROGRAM TADARUS TERVERIFIKASI' }}
                    </span>
                    <span class="px-3 py-1 rounded-full text-[10px] font-bold bg-white/10 text-amber-200 border border-white/15">
                        {{ $roleCtx['identity_meta'] ?? $stats['participant_group_label'] }}
                    </span>
                </div>

                <h1 class="text-2xl sm:text-3xl font-black tracking-tight text-white">
                    {{ $roleCtx['hero_title'] ?? "Dashboard Tadarus Al-Qur'an" }}
                </h1>

                <p class="text-xs sm:text-sm text-emerald-100/90 leading-relaxed">
                    Selamat datang, <strong>{{ $user->getOfficialName() ?: $user->name }}</strong>. {{ $roleCtx['hero_subtitle'] ?? "Setiap bacaan Anda pada Mushaf Digital direkam otomatis berbasis durasi fokus layar, jangkauan ayat, dan uji pemahaman ayat." }}
                </p>

                <div class="pt-2 flex flex-wrap items-center gap-2">
                    <a href="{{ route('quran.index') }}" class="px-4 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-black text-xs shadow-lg transition flex items-center gap-1.5">
                        <span>📖 Buka Mushaf & Mulai Tadarus</span>
                    </a>
                    @if(!empty($stats['last_read_log']))
                        <a href="{{ route('quran.show', $stats['last_read_log']->surah_number) }}#ayah-{{ $stats['last_read_log']->ayah_end }}"
                           class="px-4 py-2.5 rounded-xl bg-white/10 hover:bg-white/20 text-white border border-white/20 font-bold text-xs transition flex items-center gap-1.5">
                            <span>▶ Lanjutkan QS. {{ $stats['last_read_log']->surah_name }}:{{ $stats['last_read_log']->ayah_end }}</span>
                        </a>
                    @endif
                    <a href="{{ route('quran.tadarus.ranking', ['category' => $profileKey === 'leadership' ? 'all' : ($roleCtx['ranking_group'] ?? 'all')]) }}"
                       class="px-4 py-2.5 rounded-xl bg-amber-400 hover:bg-amber-300 text-slate-950 font-black text-xs shadow-lg transition flex items-center gap-1.5">
                        <span>🏆 Peringkat {{ $profileKey === 'leadership' ? 'Sekolah' : ($roleCtx['ranking_category_label'] ?? 'Tadarus') }}</span>
                    </a>
                    @if($canViewReport)
                        <a href="{{ route('quran.tadarus.report') }}" class="px-4 py-2.5 rounded-xl bg-indigo-500 hover:bg-indigo-400 text-white font-black text-xs shadow-lg transition flex items-center gap-1.5">
                            <span>📋 {{ $profileKey === 'homeroom' ? 'Audit Kelas Binaan' : ($profileKey === 'tu_head' ? 'Audit Staf TU' : 'Laporan Monitoring Pimpinan') }}</span>
                        </a>
                    @endif
                </div>
            </div>

            <!-- Kartu Statistik Pribadi -->
            <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-2 gap-3 shrink-0 lg:w-80">
                <div class="p-3.5 rounded-2xl bg-white/10 border border-white/15 backdrop-blur-md">
                    <div class="text-[10px] font-bold uppercase tracking-wider text-emerald-300">Hari Ini (Valid)</div>
                    <div class="text-2xl font-black text-white mt-0.5">{{ $stats['today_valid_ayahs'] }} <span class="text-xs font-normal text-slate-300">/ {{ $stats['daily_target_ayahs'] }} ay</span></div>
                    <div class="mt-2 h-1.5 w-full bg-white/15 rounded-full overflow-hidden">
                        <div class="h-full bg-emerald-400 rounded-full" style="width: {{ $stats['today_target_pct'] }}%"></div>
                    </div>
                </div>

                <div class="p-3.5 rounded-2xl bg-white/10 border border-white/15 backdrop-blur-md">
                    <div class="text-[10px] font-bold uppercase tracking-wider text-amber-300">Streak Harian</div>
                    <div class="text-2xl font-black text-amber-300 mt-0.5">{{ $stats['streak_days'] }} <span class="text-xs font-normal text-slate-300">hari</span></div>
                    <div class="text-[10px] text-slate-300 mt-1">Konsistensi berturut</div>
                </div>

                <div class="p-3.5 rounded-2xl bg-white/10 border border-white/15 backdrop-blur-md">
                    <div class="text-[10px] font-bold uppercase tracking-wider text-teal-300">Total Ayat Valid</div>
                    <div class="text-2xl font-black text-white mt-0.5">{{ number_format($stats['total_valid_ayahs']) }}</div>
                    <div class="text-[10px] text-slate-300 mt-1">{{ $stats['total_valid_sessions'] }} sesi terverifikasi</div>
                </div>

                <div class="p-3.5 rounded-2xl bg-white/10 border border-white/15 backdrop-blur-md">
                    <div class="text-[10px] font-bold uppercase tracking-wider text-sky-300">Durasi & Surat</div>
                    <div class="text-2xl font-black text-white mt-0.5">{{ $stats['total_valid_minutes'] }} <span class="text-xs font-normal text-slate-300">mnt</span></div>
                    <div class="text-[10px] text-slate-300 mt-1">{{ $stats['total_surahs_read'] }} dari 114 surat</div>
                </div>
            </div>
        </div>
    </div>

    <!-- PANEL KHUSUS PERAN PENGGUNA (KENDALI PIMPINAN / WALI KELAS / KTU / ORANG TUA / PEER RANKING) -->
    @if(in_array($profileKey, ['leadership', 'homeroom', 'tu_head'], true) && !empty($supSummary))
        <div class="p-5 rounded-3xl bg-white dark:bg-slate-900 border border-indigo-200 dark:border-indigo-900 shadow-xs space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <div class="text-[10px] font-black uppercase tracking-wider text-indigo-600 dark:text-indigo-400">
                        Panel Pembinaan &amp; Monitoring Hari Ini
                    </div>
                    <h2 class="text-sm sm:text-base font-black text-slate-900 dark:text-white">{{ $roleCtx['supervision_title'] }}</h2>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('quran.tadarus.report') }}" class="px-3.5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-extrabold transition">
                        📋 Detail &amp; Audit
                    </a>
                    <a href="{{ route('quran.tadarus.report_print') }}" target="_blank" class="px-3.5 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-800 dark:text-slate-200 text-xs font-bold transition">
                        🖨️ Cetak Hari Ini
                    </a>
                </div>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                <div class="p-3.5 rounded-2xl bg-emerald-50/70 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800">
                    <div class="text-[10px] font-black uppercase text-emerald-700 dark:text-emerald-300">Sudah Tadarus Sah</div>
                    <div class="text-xl font-black text-emerald-700 dark:text-emerald-300 mt-1">{{ $supSummary['valid_participants'] }} <span class="text-xs font-bold">/ {{ $supSummary['total_members'] }}</span></div>
                </div>
                <div class="p-3.5 rounded-2xl bg-rose-50/70 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800">
                    <div class="text-[10px] font-black uppercase text-rose-700 dark:text-rose-300">Belum Tadarus Sah</div>
                    <div class="text-xl font-black text-rose-700 dark:text-rose-300 mt-1">{{ $supSummary['not_yet_participants'] }}</div>
                </div>
                <div class="p-3.5 rounded-2xl bg-amber-50/70 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800">
                    <div class="text-[10px] font-black uppercase text-amber-700 dark:text-amber-300">Antrean Audit/Anomali</div>
                    <div class="text-xl font-black text-amber-700 dark:text-amber-300 mt-1">{{ $supSummary['flagged_sessions'] }}</div>
                </div>
                <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200 dark:border-slate-700">
                    <div class="text-[10px] font-black uppercase text-slate-500">Total Ayat Sah</div>
                    <div class="text-xl font-black text-slate-900 dark:text-white mt-1">{{ number_format($supSummary['valid_ayahs']) }}</div>
                </div>
            </div>

            @if(count($supBreakdown) > 1)
                <div class="space-y-2">
                    <div class="text-[11px] font-bold text-slate-500 dark:text-slate-400">
                        Rincian Partisipasi Hari Ini per Unsur <span class="font-normal">(Sudah Tadarus / Total Unsur Aktif)</span>:
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5">
                        @foreach($supBreakdown as $grp)
                            <div class="p-3 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 flex items-center justify-between gap-2 text-xs">
                                <span class="font-bold text-slate-700 dark:text-slate-300">{{ $grp['label'] }}</span>
                                <span class="font-black text-emerald-600 dark:text-emerald-400 whitespace-nowrap">{{ $grp['valid_participants'] }}/{{ $grp['total_members'] }} ({{ $grp['participation_pct'] }}%)</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    @elseif($profileKey === 'parent' && !empty($childSummary))
        <div class="p-5 rounded-3xl bg-white dark:bg-slate-900 border border-teal-200 dark:border-teal-800 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <div class="text-[10px] font-black uppercase tracking-wider text-teal-600 dark:text-teal-400">Pantauan Orang Tua</div>
                <h2 class="text-sm sm:text-base font-black text-slate-900 dark:text-white">
                    Capaian Tadarus Ananda: {{ $childSummary['student_name'] }} ({{ $childSummary['class_name'] }})
                </h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                    Hari ini terbaca sah: <strong class="text-emerald-600 dark:text-emerald-400">{{ $childSummary['today_ayahs'] }} ayat</strong> • Total akumulasi: <strong>{{ number_format($childSummary['total_ayahs']) }} ayat</strong>
                    @if(!empty($childSummary['last_surah']))
                        • Terakhir: QS. {{ $childSummary['last_surah'] }}:{{ $childSummary['last_ayah_end'] }}
                    @endif
                </p>
            </div>
        </div>
    @else
        <!-- Panel Ringkas Peringkat Mingguan Sesama Unsur (Siswa / Guru / Staf TU) -->
        <div class="p-4 sm:p-5 rounded-3xl bg-white dark:bg-slate-900 border border-emerald-200/80 dark:border-emerald-900/60 shadow-xs flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="space-y-1">
                <div class="text-[10px] font-black uppercase tracking-wider text-amber-600 dark:text-amber-400">
                    🏆 Papan Peringkat Minggu Ini • Kategori {{ $roleCtx['ranking_category_label'] ?? 'Warga Sekolah' }}
                </div>
                <div class="text-sm font-black text-slate-900 dark:text-white">
                    @if($myWeeklyEntry)
                        Posisi Anda: <span class="text-emerald-600 dark:text-emerald-400">Peringkat #{{ $myWeeklyEntry['rank'] }}</span> dengan {{ number_format($myWeeklyEntry['total_ayahs']) }} ayat terverifikasi minggu ini.
                    @else
                        Anda belum memiliki catatan ayat terverifikasi minggu ini. Mulai tadarus untuk masuk peringkat {{ $roleCtx['ranking_category_label'] ?? '' }}!
                    @endif
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                @foreach($topThreePeers as $peer)
                    <span class="px-3 py-1.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-[11px] font-bold text-slate-700 dark:text-slate-200">
                        {{ $peer['rank'] === 1 ? '🥇' : ($peer['rank'] === 2 ? '🥈' : '🥉') }} {{ \Illuminate\Support\Str::limit($peer['name'], 18) }} ({{ $peer['total_ayahs'] }} ay)
                    </span>
                @endforeach
                <a href="{{ route('quran.tadarus.ranking', ['category' => $roleCtx['ranking_group'] ?? 'all']) }}" class="px-3.5 py-1.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-black transition">
                    Lihat Ranking ➔
                </a>
            </div>
        </div>
    @endif

    <!-- FLASH MESSAGES -->
    @if(session('success'))
        <div class="p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-300 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200 text-xs font-bold">
            ✅ {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/50 border border-rose-300 dark:border-rose-800 text-rose-800 dark:text-rose-200 text-xs font-bold">
            ⚠️ {{ session('error') }}
        </div>
    @endif
    @if($errors->any())
        <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/50 border border-rose-300 dark:border-rose-800 text-rose-800 dark:text-rose-200 text-xs space-y-1">
            @foreach($errors->all() as $err)
                <div>• {{ $err }}</div>
            @endforeach
        </div>
    @endif

    <!-- PANDUAN KEABSAHAN & TABS -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2 flex-wrap">
            <button type="button" @click="activeTab = 'history'"
                    :class="activeTab === 'history' ? 'bg-emerald-600 text-white shadow-xs' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-800'"
                    class="px-4 py-2.5 rounded-xl text-xs font-extrabold transition cursor-pointer">
                📜 Riwayat Sesi Tadarus ({{ $stats['recent_logs']->count() }})
            </button>
            <button type="button" @click="activeTab = 'quick_start'"
                    :class="activeTab === 'quick_start' ? 'bg-emerald-600 text-white shadow-xs' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-800'"
                    class="px-4 py-2.5 rounded-xl text-xs font-extrabold transition cursor-pointer">
                ⭐ Pilih Surat Tadarus Cepat
            </button>
            <button type="button" @click="activeTab = 'manual_print'"
                    :class="activeTab === 'manual_print' ? 'bg-amber-500 text-slate-950 shadow-xs' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-800'"
                    class="px-4 py-2.5 rounded-xl text-xs font-extrabold transition cursor-pointer">
                📕 Catat Tadarus Mushaf Cetak
            </button>
        </div>

        @if($stats['flagged_or_pending_count'] > 0)
            <div class="px-3.5 py-2 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-300 dark:border-amber-800 text-xs font-bold text-amber-800 dark:text-amber-300">
                ⏳ {{ $stats['flagged_or_pending_count'] }} catatan menunggu verifikasi / tinjauan pimpinan
            </div>
        @endif
    </div>

    <!-- TAB 1: RIWAYAT TADARUS PRIBADI -->
    <div x-show="activeTab === 'history'" class="rounded-3xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xs overflow-hidden">
        <div class="p-5 border-b border-slate-100 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h2 class="text-sm sm:text-base font-black text-slate-900 dark:text-white">Riwayat Sesi & Skor Keabsahan Tadarus</h2>
                <p class="text-[11px] text-slate-500 dark:text-slate-400">Hanya sesi dengan status <strong>Terverifikasi Sistem</strong> atau <strong>Disetujui Pimpinan</strong> yang dihitung pada capaian resmi.</p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50 dark:bg-slate-800/70 text-[10px] font-black uppercase tracking-wider text-slate-500 dark:text-slate-400 border-b border-slate-200 dark:border-slate-800">
                        <th class="px-4 py-3">Tanggal & Waktu</th>
                        <th class="px-4 py-3">Surat & Rentang Ayat</th>
                        <th class="px-4 py-3">Metode Baca</th>
                        <th class="px-4 py-3">Durasi & Pace</th>
                        <th class="px-4 py-3">Uji Ayat & Skor</th>
                        <th class="px-4 py-3">Status Verifikasi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse($stats['recent_logs'] as $log)
                        <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/30 transition">
                            <td class="px-4 py-3 whitespace-nowrap">
                                <div class="font-bold text-slate-900 dark:text-white">{{ $log->reading_date?->translatedFormat('d M Y') ?? '-' }}</div>
                                <div class="text-[11px] text-slate-500">{{ $log->completed_at?->format('H:i') }} WIB</div>
                            </td>
                            <td class="px-4 py-3">
                                <a href="{{ route('quran.show', $log->surah_number) }}#ayah-{{ $log->ayah_end }}" class="font-black text-emerald-700 dark:text-emerald-400 hover:underline">
                                    {{ $log->surah_number }}. {{ $log->surah_name }}
                                </a>
                                <div class="text-[11px] text-slate-500 dark:text-slate-400">
                                    Ayat {{ $log->ayah_start }}–{{ $log->ayah_end }} ({{ $log->total_ayahs }} ayat)
                                </div>
                                @if($log->reflection_note)
                                    <div class="text-[11px] italic text-slate-500 dark:text-slate-400 mt-0.5 max-w-xs">
                                        "{{ $log->reflection_note }}"
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                @if($log->reading_mode === \App\Models\QuranTadarusLog::MODE_DIGITAL)
                                    <span class="px-2 py-0.5 rounded-lg bg-teal-50 dark:bg-teal-950/60 text-teal-700 dark:text-teal-300 border border-teal-200 dark:border-teal-800 font-bold text-[10px]">
                                        📱 Mushaf Digital
                                    </span>
                                    <div class="text-[10px] text-slate-400 mt-1">Scroll layar: {{ $log->scroll_coverage_pct }}%</div>
                                @else
                                    <span class="px-2 py-0.5 rounded-lg bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-800 font-bold text-[10px]">
                                        📕 Mushaf Cetak
                                    </span>
                                    <div class="text-[10px] text-slate-400 mt-1">Saksi: {{ $log->witness_name ?? '-' }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <div class="font-bold text-slate-800 dark:text-slate-200">{{ $log->duration_formatted }}</div>
                                <div class="text-[10px] text-slate-400">{{ $log->pace_seconds_per_ayah }} dtk/ayat (min {{ $log->min_expected_seconds }}d)</div>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <div class="font-black text-sm {{ $log->validity_score >= 75 ? 'text-emerald-600 dark:text-emerald-400' : ($log->validity_score >= 50 ? 'text-amber-600 dark:text-amber-400' : 'text-rose-600 dark:text-rose-400') }}">
                                    {{ $log->validity_score }}%
                                </div>
                                @if($log->checkpoint_passed === true)
                                    <span class="text-[10px] text-emerald-600 dark:text-emerald-400 font-bold">✓ Uji ayat lulus</span>
                                @elseif($log->checkpoint_passed === false)
                                    <span class="text-[10px] text-rose-600 dark:text-rose-400 font-bold">✕ Uji ayat gagal</span>
                                @else
                                    <span class="text-[10px] text-slate-400">Verifikasi manual</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                @php
                                    $statusStyle = match ($log->verification_status) {
                                        'verified', 'approved' => 'bg-emerald-100 dark:bg-emerald-950/60 text-emerald-800 dark:text-emerald-300 border-emerald-300 dark:border-emerald-800',
                                        'flagged', 'pending_manual' => 'bg-amber-100 dark:bg-amber-950/60 text-amber-800 dark:text-amber-300 border-amber-300 dark:border-amber-800',
                                        'rejected' => 'bg-rose-100 dark:bg-rose-950/60 text-rose-800 dark:text-rose-300 border-rose-300 dark:border-rose-800',
                                        default => 'bg-slate-100 text-slate-700 border-slate-300',
                                    };
                                @endphp
                                <span class="inline-block px-2.5 py-1 rounded-full border text-[10px] font-black {{ $statusStyle }}">
                                    {{ $log->status_label }}
                                </span>
                                @if($log->flag_reason && !$log->isCountedValid())
                                    <div class="text-[10px] text-amber-700 dark:text-amber-400 mt-1 max-w-xs">{{ $log->flag_reason }}</div>
                                @endif
                                @if($log->review_note)
                                    <div class="text-[10px] text-slate-500 mt-1">Catatan Audit: {{ $log->review_note }}</div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-10 text-center text-slate-500 dark:text-slate-400">
                                <div class="text-3xl mb-2">📖</div>
                                <div class="font-bold text-slate-700 dark:text-slate-300">Belum ada riwayat sesi tadarus tercatat.</div>
                                <div class="text-xs mt-1">Klik tombol <strong>Buka Mushaf & Mulai Tadarus</strong> di atas untuk memulai pembacaan Al-Qur'an terverifikasi.</div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- TAB 2: PILIH SURAT CEPAT -->
    <div x-show="activeTab === 'quick_start'" x-cloak class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        @foreach($featuredSurahs as $surah)
            @php
                $prog = $stats['surah_progress'][$surah['number']] ?? null;
            @endphp
            <a href="{{ route('quran.show', $surah['number']) }}" class="p-5 rounded-3xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 hover:border-emerald-500 transition shadow-xs flex flex-col justify-between gap-3">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <div class="text-[10px] font-black uppercase tracking-wider text-emerald-600 dark:text-emerald-400">Surat Ke-{{ $surah['number'] }} • Juz {{ $surah['juz'] }}</div>
                        <h3 class="text-base font-black text-slate-900 dark:text-white mt-0.5">{{ $surah['name'] }}</h3>
                        <div class="text-xs text-slate-500 dark:text-slate-400">{{ $surah['translation'] }} ({{ $surah['ayah_count'] }} ayat)</div>
                    </div>
                    <span class="px-2.5 py-1 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 text-xs font-bold">
                        Mulai ➔
                    </span>
                </div>
                @if($prog)
                    <div>
                        <div class="flex justify-between text-[10px] font-bold text-slate-500 mb-1">
                            <span>Terbaca s.d. Ayat {{ $prog['max_ayah_end'] }}</span>
                            <span>{{ $prog['pct'] }}%</span>
                        </div>
                        <div class="h-1.5 w-full bg-slate-100 dark:bg-slate-800 rounded-full overflow-hidden">
                            <div class="h-full bg-emerald-500 rounded-full" style="width: {{ $prog['pct'] }}%"></div>
                        </div>
                    </div>
                @endif
            </a>
        @endforeach
    </div>

    <!-- TAB 3: FORM MUSHAF CETAK (NON-LAYAR) -->
    <div x-show="activeTab === 'manual_print'" x-cloak class="rounded-3xl bg-white dark:bg-slate-900 border border-amber-300/70 dark:border-amber-800 p-6 shadow-xs space-y-4">
        <div class="p-4 rounded-2xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800 text-xs text-amber-800 dark:text-amber-300">
            ℹ️ <strong>Catatan Transparansi:</strong> Pencatatan Mushaf Cetak diperuntukkan bagi warga sekolah yang bertadarus menggunakan Al-Qur'an fisik (misal saat tadarus pagi bersama di kelas/masjid). Status laporan ini otomatis bertanda <strong>Menunggu Verifikasi Manual</strong> sampai disetujui Koordinator Keagamaan, Wali Kelas, atau Pimpinan agar tetap kredibel.
        </div>

        <form action="{{ route('quran.tadarus.manual.store') }}" method="POST" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            @csrf

            <div>
                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Nama Surat Al-Qur'an *</label>
                <select name="surah_number" required class="w-full px-3.5 py-2.5 text-xs font-semibold rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-white">
                    @foreach($allSurahs as $s)
                        <option value="{{ $s['number'] }}" {{ old('surah_number') == $s['number'] ? 'selected' : '' }}>
                            {{ $s['number'] }}. {{ $s['name'] }} ({{ $s['ayah_count'] }} ayat)
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Dari Ayat *</label>
                    <input type="number" name="ayah_start" value="{{ old('ayah_start', 1) }}" min="1" max="300" required
                           class="w-full px-3.5 py-2.5 text-xs font-semibold rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-white">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Sampai Ayat *</label>
                    <input type="number" name="ayah_end" value="{{ old('ayah_end', 10) }}" min="1" max="300" required
                           class="w-full px-3.5 py-2.5 text-xs font-semibold rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-white">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Durasi (Menit) *</label>
                    <input type="number" name="duration_minutes" value="{{ old('duration_minutes', 10) }}" min="1" max="240" required
                           class="w-full px-3.5 py-2.5 text-xs font-semibold rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-white">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Tanggal Baca *</label>
                    <input type="date" name="reading_date" value="{{ old('reading_date', \Carbon\Carbon::now('Asia/Jakarta')->toDateString()) }}" max="{{ \Carbon\Carbon::now('Asia/Jakarta')->toDateString() }}"
                           class="w-full px-3.5 py-2.5 text-xs font-semibold rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-white">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Nama Saksi / Guru / Pembina Pendamping *</label>
                <input type="text" name="witness_name" value="{{ old('witness_name') }}" required placeholder="Contoh: Ust. Ahmad / Wali Kelas / Rekan Sejawat"
                       class="w-full px-3.5 py-2.5 text-xs font-semibold rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-white">
            </div>

            <div class="md:col-span-2">
                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Catatan Hikmah / Ringkasan Bacaan</label>
                <input type="text" name="reflection_note" value="{{ old('reflection_note') }}" placeholder="Tuliskan inti pesan ayat atau suasana tadarus pagi..."
                       class="w-full px-3.5 py-2.5 text-xs font-semibold rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-white">
            </div>

            <div class="md:col-span-2 lg:col-span-3 flex justify-end">
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-black text-xs shadow-sm transition cursor-pointer">
                    📤 Kirim Catatan Mushaf Cetak untuk Verifikasi
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
