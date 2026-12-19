@extends('layouts.app')

@section('title', 'Dasbor Terpadu Multi-Peran')

@section('content')
<div class="space-y-6 max-w-7xl mx-auto">
    <!-- Header Multi-Peran Terpadu -->
    <div class="bg-gradient-to-r from-slate-900 via-indigo-950 to-slate-900 rounded-3xl p-6 sm:p-8 text-white shadow-xl border border-slate-800 relative overflow-hidden">
        <div class="absolute -right-10 -bottom-10 w-64 h-64 bg-indigo-500/10 rounded-full blur-3xl pointer-events-none"></div>
        <div class="space-y-2 relative z-10">
            <div class="flex flex-wrap items-center gap-2">
                <span class="px-3 py-1 bg-amber-500/20 text-amber-300 rounded-full text-xs font-bold border border-amber-500/30 flex items-center gap-1.5">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                    Mode Terpadu Multi-Peran
                </span>
                @foreach($activeRoleNames as $roleName)
                    <span class="px-2.5 py-0.5 bg-white/10 text-slate-200 rounded-full text-[11px] font-semibold border border-white/10">
                        {{ $roleName }}
                    </span>
                @endforeach
            </div>
            <h2 class="text-2xl sm:text-3xl font-extrabold text-white tracking-tight">
                Selamat Datang, {{ $teacher->name ?? $user->name }}
            </h2>
            <p class="text-xs sm:text-sm text-slate-300 max-w-3xl leading-relaxed">
                NIP: {{ $teacher->nip ?? ($user->nip ?? '-') }} • Anda sedang dalam mode <strong>Semua Peran (Akses Lengkap)</strong>. Seluruh tanggung jawab, pemantauan presensi, kelas binaan, dan tugas pengajaran disajikan terpadu sesuai peran aktif Anda.
            </p>
        </div>
    </div>

    @php
        $mr = $multiRoleFlags ?? [];
        $mTadarus = $featureSummary['tadarus'] ?? [];
        $mLms = $featureSummary['lms'] ?? [];
        $mMod = $featureSummary['modules'] ?? [];
    @endphp

    <!-- Quick Role Pill Jump Navigation -->
    <div class="flex items-center gap-2 overflow-x-auto pb-1 text-xs">
        <span class="text-slate-400 font-bold shrink-0">Lompat Cepat:</span>
        <a href="#ringkasan-terpadu" class="px-3 py-1.5 bg-indigo-50 dark:bg-indigo-950/70 text-indigo-700 dark:text-indigo-300 font-bold rounded-xl border border-indigo-200 dark:border-indigo-800 shrink-0 hover:bg-indigo-100 transition">
            ⚡ Ringkasan Terpadu
        </a>
        @if(!empty($mr['is_kurikulum']))
            <a href="#panel-kurikulum" class="px-3 py-1.5 bg-sky-50 dark:bg-sky-950/70 text-sky-700 dark:text-sky-300 font-bold rounded-xl border border-sky-200 dark:border-sky-800 shrink-0 hover:bg-sky-100 transition">
                🎓 Kurikulum &amp; LMS
            </a>
        @endif
        @if(in_array('wali_kelas', $allUserRoles, true) && $class)
            <a href="#panel-wali-kelas" class="px-3 py-1.5 bg-emerald-50 dark:bg-emerald-950/70 text-emerald-700 dark:text-emerald-300 font-bold rounded-xl border border-emerald-200 dark:border-emerald-800 shrink-0 hover:bg-emerald-100 transition">
                🏫 Kelas Binaan ({{ $class->name }})
            </a>
        @endif
        @if(in_array('guru', $allUserRoles, true))
            <a href="#panel-guru-mapel" class="px-3 py-1.5 bg-amber-50 dark:bg-amber-950/70 text-amber-700 dark:text-amber-300 font-bold rounded-xl border border-amber-200 dark:border-amber-800 shrink-0 hover:bg-amber-100 transition">
                👨‍🏫 Guru Mapel
            </a>
        @endif
        @if(!empty($mr['is_kesiswaan']))
            <a href="#panel-kesiswaan" class="px-3 py-1.5 bg-purple-50 dark:bg-purple-950/70 text-purple-700 dark:text-purple-300 font-bold rounded-xl border border-purple-200 dark:border-purple-800 shrink-0 hover:bg-purple-100 transition">
                🛡️ Kesiswaan &amp; E-Voting
            </a>
        @endif
        @if(!empty($mr['is_humas']))
            <a href="#panel-humas" class="px-3 py-1.5 bg-pink-50 dark:bg-pink-950/60 text-pink-700 dark:text-pink-300 font-bold rounded-xl border border-pink-200 dark:border-pink-800 shrink-0 hover:bg-pink-50 transition">
                📢 Humas &amp; Web
            </a>
        @endif
        @if(!empty($mr['is_sarpras']))
            <a href="#panel-sarpras" class="px-3 py-1.5 bg-teal-50 dark:bg-teal-950/70 text-teal-700 dark:text-teal-300 font-bold rounded-xl border border-teal-200 dark:border-teal-800 shrink-0 hover:bg-teal-100 transition">
                🖥️ Sarpras &amp; IoT
            </a>
        @endif
        @if(!empty($mr['is_tu']))
            <a href="#panel-tu" class="px-3 py-1.5 bg-purple-50 dark:bg-purple-950/70 text-purple-700 dark:text-purple-300 font-bold rounded-xl border border-purple-200 dark:border-purple-800 shrink-0 hover:bg-purple-100 transition">
                🏛️ Ketatausahaan TU
            </a>
        @endif
        @if(!empty($mr['is_library']))
            <a href="#panel-lms-perpustakaan" class="px-3 py-1.5 bg-amber-50 dark:bg-amber-950/70 text-amber-700 dark:text-amber-300 font-bold rounded-xl border border-amber-200 dark:border-amber-800 shrink-0 hover:bg-amber-100 transition">
                📚 Perpustakaan DDC
            </a>
        @else
            <a href="#panel-lms-perpustakaan" class="px-3 py-1.5 bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 font-bold rounded-xl border border-slate-200 dark:border-slate-700 shrink-0 hover:bg-slate-200 transition">
                📚 LMS &amp; Perpustakaan
            </a>
        @endif
    </div>

    <!-- Menu / Ikon Cepat Operasional -->
    @include('dashboards.partials.staff_quick_actions')

    <!-- Section 1: Ringkasan Metrik Terpadu Hari Ini -->
    <div id="ringkasan-terpadu" class="space-y-3">
        <h3 class="text-xs sm:text-sm font-extrabold text-slate-800 dark:text-slate-200 uppercase tracking-wider flex items-center gap-1.5 flex-wrap">
            <span class="w-2.5 h-2.5 rounded-full bg-indigo-500 shrink-0"></span>
            <span>Ringkasan Kinerja Hari Ini</span>
            <span class="text-[10px] sm:text-xs text-slate-400 font-semibold lowercase">({{ \Carbon\Carbon::parse($today)->translatedFormat('l, d M Y') }})</span>
        </h3>

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-4">
            @if(in_array('guru', $allUserRoles, true))
                <div class="bg-white dark:bg-slate-900 p-3 sm:p-5 rounded-2xl sm:rounded-3xl border border-slate-200/80 dark:border-slate-800 shadow-xs flex items-center justify-between">
                    <div class="min-w-0 pr-1">
                        <div class="text-[10px] sm:text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider truncate">Hadir Hari Ini</div>
                        <div class="text-xl sm:text-3xl font-black text-slate-900 dark:text-white mt-0.5 sm:mt-1">{{ $todayPresentCount }}</div>
                        <p class="text-[9.5px] sm:text-[11px] text-slate-400 dark:text-slate-500 mt-0.5 truncate hidden xs:block sm:block">Siswa hadir / terlambat</p>
                    </div>
                    <div class="w-9 h-9 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                </div>

                <div class="bg-white dark:bg-slate-900 p-3 sm:p-5 rounded-2xl sm:rounded-3xl border border-slate-200/80 dark:border-slate-800 shadow-xs flex items-center justify-between">
                    <div class="min-w-0 pr-1">
                        <div class="text-[10px] sm:text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider truncate">Verif Prestasi</div>
                        <div class="text-xl sm:text-3xl font-black text-amber-600 dark:text-amber-400 mt-0.5 sm:mt-1">{{ $pendingAchievements }}</div>
                        <a href="{{ route('achievements.index', ['status' => 'MENUNGGU_VERIFIKASI']) }}" class="text-[9.5px] sm:text-[11px] font-bold text-indigo-600 dark:text-indigo-400 hover:underline mt-0.5 inline-block truncate">Antrean →</a>
                    </div>
                    <div class="w-9 h-9 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl bg-amber-50 dark:bg-amber-950/60 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"/></svg>
                    </div>
                </div>

                <div class="bg-white dark:bg-slate-900 p-3 sm:p-5 rounded-2xl sm:rounded-3xl border border-slate-200/80 dark:border-slate-800 shadow-xs flex items-center justify-between">
                    <div class="min-w-0 pr-1">
                        <div class="text-[10px] sm:text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider truncate">Verif Pelanggaran</div>
                        <div class="text-xl sm:text-3xl font-black text-rose-600 dark:text-rose-400 mt-0.5 sm:mt-1">{{ $pendingViolations }}</div>
                        <a href="{{ route('violations.index', ['status' => 'MENUNGGU_VERIFIKASI']) }}" class="text-[9.5px] sm:text-[11px] font-bold text-indigo-600 dark:text-indigo-400 hover:underline mt-0.5 inline-block truncate">Antrean →</a>
                    </div>
                    <div class="w-9 h-9 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl bg-rose-50 dark:bg-rose-950/60 text-rose-600 dark:text-rose-400 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    </div>
                </div>
            @endif

            @if(in_array('wali_kelas', $allUserRoles, true) && $class)
                <div class="bg-white dark:bg-slate-900 p-3 sm:p-5 rounded-2xl sm:rounded-3xl border border-slate-200/80 dark:border-slate-800 shadow-xs flex items-center justify-between">
                    <div class="min-w-0 pr-1">
                        <div class="text-[10px] sm:text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider truncate">Kelas {{ $class->name }}</div>
                        <div class="text-xl sm:text-3xl font-black text-indigo-600 dark:text-indigo-400 mt-0.5 sm:mt-1">{{ $presentToday + $lateToday }}/{{ $totalStudents }}</div>
                        <p class="text-[9.5px] sm:text-[11px] text-slate-400 dark:text-slate-500 mt-0.5 truncate">{{ $permissionToday + $sickToday }} Izin • {{ $alphaToday }} Alpa</p>
                    </div>
                    <div class="w-9 h-9 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                    </div>
                </div>
            @endif

            @if(in_array('bk', $allUserRoles, true) || in_array('koordinator_bk', $allUserRoles, true) || in_array('guru_bk', $allUserRoles, true))
                <div class="bg-white dark:bg-slate-900 p-3 sm:p-5 rounded-2xl sm:rounded-3xl border border-slate-200/80 dark:border-slate-800 shadow-xs flex items-center justify-between">
                    <div class="min-w-0 pr-1">
                        <div class="text-[10px] sm:text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider truncate">Layanan BK</div>
                        <div class="text-xl sm:text-3xl font-black text-sky-600 dark:text-sky-400 mt-0.5 sm:mt-1">{{ $bkCasesCount }}</div>
                        <a href="{{ route('bk.dashboard') }}" class="text-[9.5px] sm:text-[11px] font-bold text-indigo-600 dark:text-indigo-400 hover:underline mt-0.5 inline-block truncate">Dasbor →</a>
                    </div>
                    <div class="w-9 h-9 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl bg-sky-50 dark:bg-sky-950/60 text-sky-600 dark:text-sky-400 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                    </div>
                </div>
            @endif

            @if(!empty($mr['is_kesiswaan']) || !empty($mr['is_piket']))
                <div class="bg-white dark:bg-slate-900 p-3 sm:p-5 rounded-2xl sm:rounded-3xl border border-slate-200/80 dark:border-slate-800 shadow-xs flex items-center justify-between">
                    <div class="min-w-0 pr-1">
                        <div class="text-[10px] sm:text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider truncate">Izin Pulang/Keluar</div>
                        <div class="text-xl sm:text-3xl font-black text-purple-600 dark:text-purple-400 mt-0.5 sm:mt-1">{{ $totalEarlyLeavesToday + $totalSchoolPassesToday }}</div>
                        <a href="{{ route('attendance.leaves.index') }}" class="text-[9.5px] sm:text-[11px] font-bold text-indigo-600 dark:text-indigo-400 hover:underline mt-0.5 inline-block truncate">Surat Izin →</a>
                    </div>
                    <div class="w-9 h-9 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl bg-purple-50 dark:bg-purple-950/60 text-purple-600 dark:text-purple-400 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    </div>
                </div>
            @endif

            @if(!empty($mr['is_kurikulum']) || !empty($mr['is_kepsek_or_admin']))
                <div class="bg-white dark:bg-slate-900 p-3 sm:p-5 rounded-2xl sm:rounded-3xl border border-slate-200/80 dark:border-slate-800 shadow-xs flex items-center justify-between">
                    <div class="min-w-0 pr-1">
                        <div class="text-[10px] sm:text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider truncate">Jurnal LMS GPS</div>
                        <div class="text-xl sm:text-3xl font-black text-indigo-600 dark:text-indigo-400 mt-0.5 sm:mt-1">{{ $mLms['journals_month'] ?? 0 }}</div>
                        <a href="{{ route('lms.journals.index') }}" class="text-[9.5px] sm:text-[11px] font-bold text-indigo-600 dark:text-indigo-400 hover:underline mt-0.5 inline-block truncate">Jurnal &amp; Refleksi ({{ $mLms['reflections_count'] ?? 0 }}) →</a>
                    </div>
                    <div class="w-9 h-9 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 flex items-center justify-center text-lg shrink-0">🧭</div>
                </div>
            @endif

            @if(!empty($mr['is_tu']))
                <div class="bg-white dark:bg-slate-900 p-3 sm:p-5 rounded-2xl sm:rounded-3xl border border-slate-200/80 dark:border-slate-800 shadow-xs flex items-center justify-between">
                    <div class="min-w-0 pr-1">
                        <div class="text-[10px] sm:text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider truncate">Ketatausahaan TU</div>
                        <div class="text-xl sm:text-3xl font-black text-purple-600 dark:text-purple-400 mt-0.5 sm:mt-1">{{ $mMod['incoming_month'] ?? 0 }}</div>
                        <a href="{{ route('tu.dashboard') }}" class="text-[9.5px] sm:text-[11px] font-bold text-purple-600 dark:text-purple-400 hover:underline mt-0.5 inline-block truncate">Surat Bln Ini • Buka TU →</a>
                    </div>
                    <div class="w-9 h-9 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl bg-purple-50 dark:bg-violet-950/60 text-purple-600 dark:text-purple-400 flex items-center justify-center text-lg shrink-0">🏛️</div>
                </div>
            @endif

            <!-- Tadarus Al-Qur'an Personal / Sekolah (Tersedia di Semua Peran Ganda) -->
            <div class="bg-white dark:bg-slate-900 p-3 sm:p-5 rounded-2xl sm:rounded-3xl border border-emerald-200/80 dark:border-emerald-900/60 shadow-xs flex items-center justify-between">
                <div class="min-w-0 pr-1">
                    <div class="text-[10px] sm:text-[11px] font-bold text-emerald-600 dark:text-emerald-400 uppercase tracking-wider truncate">Tadarus Saya Bln Ini</div>
                    <div class="text-xl sm:text-3xl font-black text-emerald-600 dark:text-emerald-400 mt-0.5 sm:mt-1">{{ number_format($mTadarus['personal_month_ayahs'] ?? 0) }}</div>
                    <a href="{{ route('quran.tadarus.index') }}" class="text-[9.5px] sm:text-[11px] font-bold text-emerald-600 dark:text-emerald-400 hover:underline mt-0.5 inline-block truncate">Tadarus • Ranking →</a>
                </div>
                <div class="w-9 h-9 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400 flex items-center justify-center text-lg shrink-0">🕌</div>
            </div>
        </div>
    </div>

    <!-- Section 1B: Panel Dinamis Khusus Peran Struktural & Tugas Tambahan Ganda -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 sm:gap-6">
        @if(!empty($mr['is_kepsek_or_admin']))
        <div class="bg-white dark:bg-slate-900 rounded-3xl p-5 border border-indigo-200/80 dark:border-indigo-900/60 shadow-xs space-y-3">
            <div class="flex items-center justify-between">
                <h4 class="text-sm font-extrabold text-slate-900 dark:text-white flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-indigo-500"></span>
                    Panel Eksekutif Kepala Sekolah &amp; Supervisi 6 Bidang
                </h4>
                <a href="{{ route('pengawas.kesiswaan') }}" class="text-xs font-bold text-indigo-600 dark:text-indigo-400 hover:underline">Buka Supervisi →</a>
            </div>
            <p class="text-xs text-slate-500 dark:text-slate-400">
                Pantau seluruh bidang operasional (Kesiswaan, Ujian CBT, LMS GPS &amp; Refleksi Siswa, Rapor Kurnas, BK, Perpustakaan DDC, Tadarus &amp; TU) serta kelola konten web secara penuh.
            </p>
            <div class="flex flex-wrap gap-2 text-xs">
                <a href="{{ route('pengawas.kurikulum.lms') }}" class="px-3 py-1.5 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 font-bold">LMS &amp; Refleksi</a>
                <a href="{{ route('quran.tadarus.report') }}" class="px-3 py-1.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 font-bold">Audit Tadarus ({{ number_format($mTadarus['school_month_ayahs'] ?? 0) }} ayat)</a>
                <a href="{{ route('master.website_content') }}" class="px-3 py-1.5 rounded-xl bg-sky-50 dark:bg-sky-950/60 text-sky-700 dark:text-sky-300 font-bold">Konten Web Penuh</a>
            </div>
        </div>
        @endif

        @if(!empty($mr['is_kurikulum']))
        <div id="panel-kurikulum" class="bg-white dark:bg-slate-900 rounded-3xl p-5 border border-sky-200/80 dark:border-sky-800/60 shadow-xs space-y-3">
            <div class="flex items-center justify-between">
                <h4 class="text-sm font-extrabold text-slate-900 dark:text-white flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-sky-500"></span>
                    Tugas Wakasek Kurikulum (LMS GPS, CBT &amp; Rapor)
                </h4>
                <a href="{{ route('lms.journals.index') }}" class="text-xs font-bold text-sky-600 dark:text-sky-400 hover:underline">Jurnal GPS →</a>
            </div>
            <div class="grid grid-cols-3 gap-2 text-center text-xs">
                <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/60">
                    <div class="text-[10px] text-slate-400 font-bold uppercase">Jurnal Bln Ini</div>
                    <div class="text-base font-black text-indigo-600 dark:text-indigo-400">{{ $mLms['journals_month'] ?? 0 }}</div>
                </div>
                <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/60">
                    <div class="text-[10px] text-slate-400 font-bold uppercase">Ujian CBT Aktif</div>
                    <div class="text-base font-black text-amber-600 dark:text-amber-400">{{ $mLms['cbt_active'] ?? 0 }}/{{ $mLms['cbt_total'] ?? 0 }}</div>
                </div>
                <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/60">
                    <div class="text-[10px] text-slate-400 font-bold uppercase">Refleksi Siswa</div>
                    <div class="text-base font-black text-cyan-600 dark:text-cyan-400">{{ $mLms['reflections_count'] ?? 0 }}</div>
                </div>
            </div>
            <div class="flex flex-wrap gap-2 text-xs">
                <a href="{{ route('cbt.index') }}" class="px-3 py-1.5 rounded-xl bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 font-bold">Kelola Ujian CBT</a>
                <a href="{{ route('rapor_kurnas.index') }}" class="px-3 py-1.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 font-bold">Rapor Kurnas</a>
                <a href="{{ route('students.learning-agendas.index') }}" class="px-3 py-1.5 rounded-xl bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300 font-bold">Rekap Agenda KBM</a>
                @if(!empty($mr['is_adm_web']))
                    <a href="{{ route('master.website_content') }}" class="px-3 py-1.5 rounded-xl bg-sky-50 dark:bg-sky-950/60 text-sky-700 dark:text-sky-300 font-bold">Web: {{ $mMod['website_scope_label'] ?? 'Berita & Agenda' }}</a>
                @endif
            </div>
        </div>
        @endif

        @if(!empty($mr['is_kesiswaan']))
        <div id="panel-kesiswaan" class="bg-white dark:bg-slate-900 rounded-3xl p-5 border border-purple-200/80 dark:border-purple-900/60 shadow-xs space-y-3">
            <div class="flex items-center justify-between">
                <h4 class="text-sm font-extrabold text-slate-900 dark:text-white flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-purple-500"></span>
                    Tugas Bidang Kesiswaan, E-Voting &amp; Beasiswa
                </h4>
                <a href="{{ route('elections.index') }}" class="text-xs font-bold text-purple-600 dark:text-purple-400 hover:underline">E-Voting →</a>
            </div>
            <div class="grid grid-cols-3 gap-2 text-center text-xs">
                <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/60">
                    <div class="text-[10px] text-slate-400 font-bold uppercase">Izin Hari Ini</div>
                    <div class="text-base font-black text-purple-600 dark:text-purple-400">{{ $totalEarlyLeavesToday + $totalSchoolPassesToday }}</div>
                </div>
                <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/60">
                    <div class="text-[10px] text-slate-400 font-bold uppercase">E-Voting Aktif</div>
                    <div class="text-base font-black text-teal-600 dark:text-teal-400">{{ $mMod['active_elections'] ?? 0 }}</div>
                </div>
                <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/60">
                    <div class="text-[10px] text-slate-400 font-bold uppercase">Beasiswa PIP/KETM</div>
                    <div class="text-base font-black text-amber-600 dark:text-amber-400">{{ $mMod['scholarships_total'] ?? 0 }}</div>
                </div>
            </div>
            <div class="flex flex-wrap gap-2 text-xs">
                <a href="{{ route('violations.index') }}" class="px-3 py-1.5 rounded-xl bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 font-bold">Tata Tertib</a>
                <a href="{{ route('students.scholarships.index') }}" class="px-3 py-1.5 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 font-bold">Data Beasiswa</a>
                @if(!empty($mr['is_adm_web']))
                    <a href="{{ route('master.website_content') }}" class="px-3 py-1.5 rounded-xl bg-sky-50 dark:bg-sky-950/60 text-sky-700 dark:text-sky-300 font-bold">Web: {{ $mMod['website_scope_label'] ?? 'Berita & Agenda' }}</a>
                @endif
            </div>
        </div>
        @endif

        @if(!empty($mr['is_humas']))
        <div id="panel-humas" class="bg-white dark:bg-slate-900 rounded-3xl p-5 border border-pink-200/80 dark:border-pink-900/60 shadow-xs space-y-3">
            <div class="flex items-center justify-between">
                <h4 class="text-sm font-extrabold text-slate-900 dark:text-white flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-pink-500"></span>
                    Tugas Bidang Humas, Konten Web &amp; Tamu SIKATAS
                </h4>
                <a href="{{ route('master.website_content') }}" class="text-xs font-bold text-pink-600 dark:text-pink-400 hover:underline">Kelola Web →</a>
            </div>
            <div class="grid grid-cols-3 gap-2 text-center text-xs">
                <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/60">
                    <div class="text-[10px] text-slate-400 font-bold uppercase">Tamu Hari Ini</div>
                    <div class="text-base font-black text-pink-600 dark:text-pink-400">{{ $mMod['guests_today'] ?? 0 }}</div>
                </div>
                <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/60">
                    <div class="text-[10px] text-slate-400 font-bold uppercase">Pengaduan Baru</div>
                    <div class="text-base font-black text-rose-600 dark:text-rose-400">{{ $mMod['pending_complaints'] ?? 0 }}</div>
                </div>
                <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/60">
                    <div class="text-[10px] text-slate-400 font-bold uppercase">Akses Konten</div>
                    <div class="text-[11px] font-black text-sky-600 dark:text-sky-400 mt-0.5 truncate">{{ $mMod['website_scope_label'] ?? 'Berita & Agenda' }}</div>
                </div>
            </div>
            <div class="flex flex-wrap gap-2 text-xs">
                <a href="{{ route('guests.index') }}" class="px-3 py-1.5 rounded-xl bg-pink-50 dark:bg-pink-950/60 text-pink-700 dark:text-pink-300 font-bold">Buku Tamu</a>
                <a href="{{ route('parent.portal') }}" target="_blank" class="px-3 py-1.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 font-bold">Portal Ortu</a>
                <a href="{{ route('complaints.admin.index') }}" class="px-3 py-1.5 rounded-xl bg-rose-50 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 font-bold">Kanal Pengaduan</a>
            </div>
        </div>
        @endif

        @if(!empty($mr['is_sarpras']))
        <div id="panel-sarpras" class="bg-white dark:bg-slate-900 rounded-3xl p-5 border border-teal-200/80 dark:border-teal-900/60 shadow-xs space-y-3">
            <div class="flex items-center justify-between">
                <h4 class="text-sm font-extrabold text-slate-900 dark:text-white flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-teal-500"></span>
                    Tugas Bidang Sarpras, Perangkat IoT &amp; Aset BMD
                </h4>
                <a href="{{ route('tu.sarpras.index') }}" class="text-xs font-bold text-teal-600 dark:text-teal-400 hover:underline">Buka Sarpras →</a>
            </div>
            <div class="grid grid-cols-3 gap-2 text-center text-xs">
                <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/60">
                    <div class="text-[10px] text-slate-400 font-bold uppercase">IoT Aktif</div>
                    <div class="text-base font-black text-teal-600 dark:text-teal-400">{{ $sarprasSummary['devices_active'] ?? 0 }}/{{ $sarprasSummary['devices_total'] ?? 0 }}</div>
                </div>
                <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/60">
                    <div class="text-[10px] text-slate-400 font-bold uppercase">Tap Hari Ini</div>
                    <div class="text-base font-black text-sky-600 dark:text-sky-400">{{ $sarprasSummary['scans_today'] ?? 0 }}</div>
                </div>
                <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/60">
                    <div class="text-[10px] text-slate-400 font-bold uppercase">Aset KIB/KIR</div>
                    <div class="text-base font-black text-indigo-600 dark:text-indigo-400">{{ $mMod['assets_total'] ?? 0 }}</div>
                </div>
            </div>
            <div class="flex flex-wrap gap-2 text-xs">
                <a href="{{ route('sarpras.assets.index') }}" class="px-3 py-1.5 rounded-xl bg-teal-50 dark:bg-teal-950/60 text-teal-700 dark:text-teal-300 font-bold">Aset BMD</a>
                <a href="{{ route('attendance.rfid.config') }}" class="px-3 py-1.5 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 font-bold">Konfigurasi IoT</a>
            </div>
        </div>
        @endif

        @if(!empty($mr['is_tu']))
        <div id="panel-tu" class="bg-white dark:bg-slate-900 rounded-3xl p-5 border border-purple-200/80 dark:border-purple-800 shadow-xs space-y-3">
            <div class="flex items-center justify-between">
                <h4 class="text-sm font-extrabold text-slate-900 dark:text-white flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-purple-500"></span>
                    Tugas Adm. Ketatausahaan (TU / Bendahara / Operator)
                </h4>
                <a href="{{ route('tu.dashboard') }}" class="text-xs font-bold text-purple-600 dark:text-purple-400 hover:underline">Pusat TU →</a>
            </div>
            <div class="grid grid-cols-3 gap-2 text-center text-xs">
                <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/60">
                    <div class="text-[10px] text-slate-400 font-bold uppercase">Surat Bln Ini</div>
                    <div class="text-base font-black text-purple-600 dark:text-purple-400">{{ $mMod['incoming_month'] ?? 0 }}</div>
                </div>
                <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/60">
                    <div class="text-[10px] text-slate-400 font-bold uppercase">Disposisi Aktif</div>
                    <div class="text-base font-black text-amber-600 dark:text-amber-400">{{ $mMod['dispositions_pending'] ?? 0 }}</div>
                </div>
                <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/60">
                    <div class="text-[10px] text-slate-400 font-bold uppercase">Cuti Pending</div>
                    <div class="text-base font-black text-sky-600 dark:text-sky-400">{{ $mMod['leaves_pending'] ?? 0 }}</div>
                </div>
            </div>
            <div class="flex flex-wrap gap-2 text-xs">
                @if($user->canAccessTuSubmodule('kesiswaan'))
                    <a href="{{ route('tu.kesiswaan.index') }}" class="px-2.5 py-1 rounded-lg bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300 font-bold">TU Kesiswaan</a>
                @endif
                @if($user->canAccessTuSubmodule('kepegawaian'))
                    <a href="{{ route('tu.kepegawaian.index') }}" class="px-2.5 py-1 rounded-lg bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 font-bold">TU Kepegawaian</a>
                @endif
                @if($user->canAccessTuSubmodule('persuratan'))
                    <a href="{{ route('tu.persuratan.index') }}" class="px-2.5 py-1 rounded-lg bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 font-bold">TU Persuratan</a>
                @endif
                @if($user->canAccessTuSubmodule('sarpras'))
                    <a href="{{ route('tu.sarpras.index') }}" class="px-2.5 py-1 rounded-lg bg-teal-50 dark:bg-teal-950/60 text-teal-700 dark:text-teal-300 font-bold">TU Sarpras</a>
                @endif
                @if($user->canAccessTuSubmodule('keuangan'))
                    <a href="{{ route('tu.keuangan.index') }}" class="px-2.5 py-1 rounded-lg bg-rose-50 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 font-bold">TU Keuangan BKU</a>
                @endif
            </div>
        </div>
        @endif

        @if(!empty($mr['is_keagamaan']) || !empty($mr['is_ekstra']) || !empty($mr['is_library']))
        <div class="bg-white dark:bg-slate-900 rounded-3xl p-5 border border-emerald-200/80 dark:border-emerald-900/60 shadow-xs space-y-3">
            <div class="flex items-center justify-between">
                <h4 class="text-sm font-extrabold text-slate-900 dark:text-white flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
                    Peran Khusus Keagamaan, Ekstrakurikuler &amp; Literasi
                </h4>
            </div>
            <div class="flex flex-wrap gap-2 text-xs">
                @if(!empty($mr['is_keagamaan']))
                    <a href="{{ route('quran.tadarus.report') }}" class="px-3 py-1.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 font-bold">Audit Tadarus ({{ $mTadarus['flagged_count'] ?? 0 }})</a>
                    <a href="{{ route('tahfidz.index') }}" class="px-3 py-1.5 rounded-xl bg-teal-50 dark:bg-teal-950/60 text-teal-700 dark:text-teal-300 font-bold">Tahfidz Juz 30</a>
                @endif
                @if(!empty($mr['is_ekstra']))
                    <a href="{{ route('extracurricular.index') }}" class="px-3 py-1.5 rounded-xl bg-cyan-50 dark:bg-cyan-950/60 text-cyan-700 dark:text-cyan-300 font-bold">
                        Pembinaan Ekskul ({{ isset($teacherExtracurriculars) ? $teacherExtracurriculars->count() : 0 }} Cabang)
                    </a>
                @endif
                @if(!empty($mr['is_library']))
                    <a href="{{ route('library.loans.index') }}" class="px-3 py-1.5 rounded-xl bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 font-bold">Sirkulasi Pustaka (DDC 000–900)</a>
                @endif
                @if(!empty($mr['is_adm_web']))
                    <a href="{{ route('master.website_content') }}" class="px-3 py-1.5 rounded-xl bg-sky-50 dark:bg-sky-950/60 text-sky-700 dark:text-sky-300 font-bold">Konten Web: {{ $mMod['website_scope_label'] ?? 'Berita Sekolah' }}</a>
                @endif
            </div>
        </div>
        @endif
    </div>

    <!-- Section 2: Panel Wali Kelas (Jika pengguna memiliki peran Wali Kelas) -->
    @if(in_array('wali_kelas', $allUserRoles, true) && $class)
        <div id="panel-wali-kelas" class="space-y-3 sm:space-y-4 pt-3 sm:pt-4 border-t border-slate-200 dark:border-slate-800">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1.5">
                <div>
                    <h3 class="text-sm sm:text-base font-extrabold text-slate-900 dark:text-white flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 shrink-0"></span>
                        <span>Tugas Wali Kelas: Kelas Binaan {{ $class->name }}</span>
                    </h3>
                    <p class="text-[11px] sm:text-xs text-slate-500 dark:text-slate-400 mt-0.5 leading-snug">Pemantauan kehadiran harian, ketertiban poin siswa, dan pendampingan binaan.</p>
                </div>
                <a href="{{ route('reports.index', ['class_id' => $class->id]) }}" class="text-xs font-bold text-indigo-600 dark:text-indigo-400 hover:underline shrink-0">Buka Laporan Kelas →</a>
            </div>

            <!-- Breakdown Kehadiran Kelas Binaan -->
            <div class="grid grid-cols-3 sm:grid-cols-6 gap-2 sm:gap-3">
                <div class="bg-white dark:bg-slate-900 p-2.5 sm:p-4 rounded-xl sm:rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xs text-center sm:text-left">
                    <span class="text-[9.5px] sm:text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider block truncate">Total Siswa</span>
                    <div class="text-lg sm:text-2xl font-black text-slate-900 dark:text-white mt-0.5">{{ $totalStudents }}</div>
                </div>
                <div class="bg-white dark:bg-slate-900 p-2.5 sm:p-4 rounded-xl sm:rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xs text-center sm:text-left">
                    <span class="text-[9.5px] sm:text-[11px] font-bold text-emerald-600 dark:text-emerald-400 uppercase tracking-wider block truncate">Hadir</span>
                    <div class="text-lg sm:text-2xl font-black text-emerald-600 dark:text-emerald-400 mt-0.5">{{ $presentToday }}</div>
                </div>
                <div class="bg-white dark:bg-slate-900 p-2.5 sm:p-4 rounded-xl sm:rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xs text-center sm:text-left">
                    <span class="text-[9.5px] sm:text-[11px] font-bold text-amber-600 dark:text-amber-400 uppercase tracking-wider block truncate">Terlambat</span>
                    <div class="text-lg sm:text-2xl font-black text-amber-600 dark:text-amber-400 mt-0.5">{{ $lateToday }}</div>
                </div>
                <div class="bg-white dark:bg-slate-900 p-2.5 sm:p-4 rounded-xl sm:rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xs text-center sm:text-left">
                    <span class="text-[9.5px] sm:text-[11px] font-bold text-sky-600 dark:text-sky-400 uppercase tracking-wider block truncate">Izin</span>
                    <div class="text-lg sm:text-2xl font-black text-sky-600 dark:text-sky-400 mt-0.5">{{ $permissionToday }}</div>
                </div>
                <div class="bg-white dark:bg-slate-900 p-2.5 sm:p-4 rounded-xl sm:rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xs text-center sm:text-left">
                    <span class="text-[9.5px] sm:text-[11px] font-bold text-purple-600 dark:text-purple-400 uppercase tracking-wider block truncate">Sakit</span>
                    <div class="text-lg sm:text-2xl font-black text-purple-600 dark:text-purple-400 mt-0.5">{{ $sickToday }}</div>
                </div>
                <div class="bg-white dark:bg-slate-900 p-2.5 sm:p-4 rounded-xl sm:rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xs text-center sm:text-left">
                    <span class="text-[9.5px] sm:text-[11px] font-bold text-rose-600 dark:text-rose-400 uppercase tracking-wider block truncate">Alpa</span>
                    <div class="text-lg sm:text-2xl font-black text-rose-600 dark:text-rose-400 mt-0.5">{{ $alphaToday }}</div>
                </div>
            </div>

            <!-- Warning Peringatan Pembinaan Siswa >= 75 Poin -->
            @if($needGuidanceStudents->isNotEmpty())
                <div class="p-4 sm:p-5 rounded-3xl bg-amber-500/10 border border-amber-500/30 text-amber-950 dark:text-amber-200 flex items-start gap-4">
                    <div class="w-10 h-10 rounded-2xl bg-amber-500 text-white flex items-center justify-center shrink-0 font-black text-lg">!</div>
                    <div>
                        <h4 class="font-extrabold text-sm text-amber-900 dark:text-amber-200">PERHATIAN WALI KELAS: Siswa Memerlukan Pembinaan & Koordinasi BK</h4>
                        <p class="text-xs text-amber-800 dark:text-amber-300 mt-0.5 leading-relaxed">
                            Terdapat {{ $needGuidanceStudents->count() }} siswa dengan akumulasi pelanggaran ≥ 75 poin:
                            @foreach($needGuidanceStudents as $ngs)
                                <span class="font-bold underline">{{ $ngs->name }} ({{ $ngs->totalViolationPoints() }} Poin)</span>{{ ! $loop->last ? ', ' : '' }}
                            @endforeach. Segera lakukan tindak lanjut atau jadwalkan panggilan orang tua bersama Guru BK.
                        </p>
                    </div>
                </div>
            @endif

            <!-- Tabel Siswa Kelas Binaan -->
            <div class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200 dark:border-slate-800 shadow-xs overflow-hidden">
                <div class="p-4 sm:p-5 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
                    <h4 class="font-bold text-sm text-slate-800 dark:text-slate-100">Daftar Siswa Kelas Binaan ({{ $students->count() }} Siswa)</h4>
                    <span class="text-xs text-slate-400">Status Hari Ini & Poin Tata Tertib</span>
                </div>
                <div class="overflow-x-auto max-h-96 overflow-y-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 dark:bg-slate-800 text-slate-500 dark:text-slate-400 uppercase font-bold tracking-wider sticky top-0">
                            <tr>
                                <th class="px-4 py-3">Nama Siswa</th>
                                <th class="px-3 py-3">NIS</th>
                                <th class="px-3 py-3 text-center">Presensi Hari Ini</th>
                                <th class="px-3 py-3 text-center">Poin Prestasi</th>
                                <th class="px-3 py-3 text-center">Poin Pelanggaran</th>
                                <th class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse($students as $s)
                                @php
                                    $todayAtt = $s->attendances->first();
                                    $achPoints = $s->totalAchievementPoints();
                                    $violPoints = $s->totalViolationPoints();
                                @endphp
                                <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/50 transition">
                                    <td class="px-4 py-2.5 font-bold text-slate-800 dark:text-slate-100">
                                        {{ $s->name }}
                                    </td>
                                    <td class="px-3 py-2.5 font-mono text-slate-500 dark:text-slate-400">
                                        {{ $s->nis }}
                                    </td>
                                    <td class="px-3 py-2.5 text-center">
                                        @if($todayAtt)
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $todayAtt->status === 'HADIR' ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300' : ($todayAtt->status === 'TERLAMBAT' ? 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300' : ($todayAtt->status === 'IZIN' ? 'bg-sky-100 text-sky-800 dark:bg-sky-950 dark:text-sky-300' : 'bg-rose-100 text-rose-800 dark:bg-rose-950 dark:text-rose-300')) }}">
                                                {{ $todayAtt->status }} {{ $todayAtt->time ? '('.substr($todayAtt->time, 0, 5).')' : '' }}
                                            </span>
                                        @else
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 dark:bg-slate-800 text-slate-400">
                                                Belum Presensi
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-3 py-2.5 text-center font-bold text-amber-600 dark:text-amber-400">
                                        +{{ $achPoints }}
                                    </td>
                                    <td class="px-3 py-2.5 text-center font-bold {{ $violPoints >= 75 ? 'text-rose-600 dark:text-rose-400 animate-pulse' : 'text-slate-600 dark:text-slate-300' }}">
                                        {{ $violPoints }}
                                    </td>
                                    <td class="px-4 py-2.5 text-right whitespace-nowrap">
                                        <a href="{{ route('reports.student.dossier', $s->id) }}" class="text-[11px] font-bold text-indigo-600 dark:text-indigo-400 hover:underline">
                                            Buku Induk / Profil →
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-4 py-6 text-center text-slate-400">Belum ada data siswa di kelas ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    <!-- Section 3: Panel Tenaga Pendidik (Guru Mapel) -->
    @if(in_array('guru', $allUserRoles, true))
        <div id="panel-guru-mapel" class="space-y-4 pt-4 border-t border-slate-200 dark:border-slate-800">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="text-base font-extrabold text-slate-900 dark:text-white flex items-center gap-2">
                        <span class="w-3 h-3 rounded-full bg-amber-500"></span>
                        Tugas Guru Mata Pelajaran
                    </h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Sesi presensi QR kelas yang sedang berlangsung hari ini dan alat bantu mengajar.</p>
                </div>
                <a href="{{ route('attendance.qr.session') }}" class="text-xs font-bold text-indigo-600 dark:text-indigo-400 hover:underline">+ Buat Sesi Presensi QR Baru</a>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <div class="lg:col-span-2 bg-white dark:bg-slate-900 p-6 rounded-3xl border border-slate-200 dark:border-slate-800 shadow-xs">
                    <div class="flex items-center justify-between mb-4">
                        <h4 class="text-sm font-bold text-slate-800 dark:text-slate-200">Sesi Presensi QR Aktif Hari Ini</h4>
                        <span class="text-xs text-slate-400">{{ $activeSessions->count() }} Sesi Terjadwal</span>
                    </div>

                    <div class="space-y-3">
                        @forelse($activeSessions as $session)
                            <div class="flex items-center justify-between p-4 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700">
                                <div>
                                    <span class="px-2 py-0.5 rounded-md bg-indigo-100 dark:bg-indigo-950/80 text-indigo-700 dark:text-indigo-300 text-xs font-bold">
                                        Kelas {{ $session->schoolClass?->name ?? 'Semua' }}
                                    </span>
                                    <h5 class="text-xs font-bold text-slate-800 dark:text-white mt-1">{{ $session->subject_or_activity ?? ($session->name ?? 'Pembelajaran') }}</h5>
                                    <p class="text-[11px] text-slate-400 mt-0.5 font-mono">
                                        {{ substr($session->start_time, 0, 5) }} - {{ substr($session->end_time, 0, 5) }} WIB
                                    </p>
                                </div>
                                <div class="flex items-center gap-2">
                                    <a href="{{ route('attendance.qr.session', ['session_id' => $session->id]) }}" class="px-3 py-1.5 bg-indigo-600 hover:bg-indigo-500 text-white font-bold rounded-xl text-xs transition">
                                        Tampilkan QR Code
                                    </a>
                                </div>
                            </div>
                        @empty
                            <div class="text-center py-8 text-slate-400 text-xs">
                                <p>Belum ada sesi presensi QR aktif yang Anda buat hari ini.</p>
                                <a href="{{ route('attendance.qr.session') }}" class="mt-2 inline-block font-bold text-indigo-600 dark:text-indigo-400 hover:underline">
                                    + Buat Sesi Presensi Sekarang
                                </a>
                            </div>
                        @endforelse
                    </div>
                </div>

                <!-- Fast Actions Box -->
                <div class="bg-gradient-to-br from-indigo-50 to-slate-50 dark:from-slate-800/80 dark:to-slate-900 p-6 rounded-3xl border border-indigo-100 dark:border-slate-700 space-y-3">
                    <h4 class="text-sm font-bold text-slate-800 dark:text-white">Alat Bantu Pendidik Cepat</h4>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Akses cepat formulir pencatatan prestasi dan pelanggaran siswa dari kelas yang Anda ajar.</p>
                    <div class="space-y-2 pt-2">
                        <a href="{{ route('achievements.create') }}" class="w-full py-2.5 px-3 bg-white dark:bg-slate-800 hover:bg-amber-50 dark:hover:bg-amber-950/40 text-amber-700 dark:text-amber-400 border border-amber-200 dark:border-amber-800/60 rounded-xl text-xs font-bold transition flex items-center justify-between shadow-2xs">
                            <span>🏆 + Catat Prestasi Siswa</span>
                            <span>→</span>
                        </a>
                        <a href="{{ route('violations.create') }}" class="w-full py-2.5 px-3 bg-white dark:bg-slate-800 hover:bg-rose-50 dark:hover:bg-rose-950/40 text-rose-700 dark:text-rose-400 border border-rose-200 dark:border-rose-800/60 rounded-xl text-xs font-bold transition flex items-center justify-between shadow-2xs">
                            <span>⚠️ + Catat Pelanggaran Siswa</span>
                            <span>→</span>
                        </a>
                        <a href="{{ route('lms.journals.index') }}" class="w-full py-2.5 px-3 bg-white dark:bg-slate-800 hover:bg-indigo-50 dark:hover:bg-indigo-950/40 text-indigo-700 dark:text-indigo-400 border border-indigo-200 dark:border-indigo-800/60 rounded-xl text-xs font-bold transition flex items-center justify-between shadow-2xs">
                            <span>🧭 Jurnal Mengajar LMS GPS ({{ $mLms['my_journals_month'] ?? 0 }})</span>
                            <span>→</span>
                        </a>
                        <a href="{{ route('lms.index') }}" class="w-full py-2.5 px-3 bg-white dark:bg-slate-800 hover:bg-cyan-50 dark:hover:bg-slate-800 text-cyan-700 dark:text-cyan-400 border border-cyan-200 dark:border-cyan-800/60 rounded-xl text-xs font-bold transition flex items-center justify-between shadow-2xs">
                            <span>💻 LMS &amp; Refleksi Siswa ({{ $mLms['my_reflections_count'] ?? 0 }})</span>
                            <span>→</span>
                        </a>
                        <a href="{{ route('cbt.index') }}" class="w-full py-2.5 px-3 bg-white dark:bg-slate-800 hover:bg-amber-50 dark:hover:bg-amber-950/40 text-amber-700 dark:text-amber-400 border border-amber-200 dark:border-amber-800/60 rounded-xl text-xs font-bold transition flex items-center justify-between shadow-2xs">
                            <span>📝 Ujian Online (CBT)</span>
                            <span>→</span>
                        </a>
                        @if(Auth::user()->canAccessInActiveRole('website_content'))
                        <a href="{{ route('master.website_content') }}" class="w-full py-2.5 px-3 bg-white dark:bg-slate-800 hover:bg-sky-50 dark:hover:bg-slate-800 text-sky-700 dark:text-sky-400 border border-sky-200 dark:border-sky-800/60 rounded-xl text-xs font-bold transition flex items-center justify-between shadow-2xs">
                            <span>🌐 Konten Web ({{ $mMod['website_scope_label'] ?? 'Berita' }})</span>
                            <span>→</span>
                        </a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Section 4: LMS & Perpustakaan Terpadu -->
    <div id="panel-lms-perpustakaan" class="space-y-4 pt-4 border-t border-slate-200 dark:border-slate-800">
        @include('dashboards.partials.lms_library_summary')
    </div>

    <!-- Section 5: Ibadah & Tahfidz Terpadu -->
    <div class="space-y-4 pt-4 border-t border-slate-200 dark:border-slate-800">
        <!-- AGENDA & KEGIATAN SEKOLAH TERUPDATE -->
        @include('dashboards.partials.school_agendas_summary')

        @include('dashboards.partials.worship_tahfidz_summary')
    </div>
</div>
@endsection

