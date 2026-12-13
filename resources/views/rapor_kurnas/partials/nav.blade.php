@php
    $u = auth()->user();
    $canManage = $u ? ($u->isSuperAdmin() || $u->isAdmin() || $u->isWakasekKurikulum() || $u->isKepalaSekolah() || $u->isOperator()) : false;
    $canManageCocurricular = $u ? ($u->isSuperAdmin() || $u->isAdmin() || $u->isWakasekKurikulum()) : false;
    $isHomeroom = $u ? ($u->isHomeroom() || (bool) $u->teacher?->homeroomClass) : false;
    $isTeacher = $u ? ($u->isTeacher() || (bool) $u->teacher) : false;
    $isCounselor = $u ? $u->isCounselor() : false;
    $coachesExtracurricular = $u && $u->teacher
        ? ($u->teacher->ledExtracurriculars()->exists() || $u->teacher->extracurriculars()->exists())
        : false;

    $navBase = 'px-2.5 xs:px-3 py-1.5 rounded-xl text-[11px] xs:text-xs font-semibold transition-all inline-flex items-center gap-1.5 whitespace-nowrap shrink-0 border focus-visible:outline-2 focus-visible:outline-indigo-500';
    $navInactive = 'border-transparent text-slate-600 dark:text-slate-300 hover:text-indigo-600 dark:hover:text-indigo-300 hover:bg-slate-100/90 dark:hover:bg-slate-800/80 hover:border-slate-200/80 dark:hover:border-slate-700/70';
    $navActive = 'border-indigo-500/40 bg-indigo-600 text-white shadow-sm shadow-indigo-600/25';
@endphp

<nav aria-label="Navigasi Rapor Kurnas" class="bg-white/95 dark:bg-slate-900/95 border border-slate-200/80 dark:border-slate-800 shadow-xs mb-3 rounded-2xl p-2 xs:p-2.5 sm:p-3 space-y-2 max-w-full">
    @if($canManage)
        {{-- Baris 1: Alur Penilaian, Kokurikuler, Monitoring & Cetak Nilai (e-Rapor SMA 2025.1) --}}
        <div class="flex flex-wrap items-center justify-start gap-1.5 pb-2 border-b border-slate-100 dark:border-slate-800/90">
            <span class="hidden xl:inline-flex items-center px-2 py-1 rounded-lg text-[10px] font-extrabold uppercase tracking-wider text-slate-400 dark:text-slate-500 bg-slate-100/70 dark:bg-slate-800/70 mr-1 shrink-0">
                Rapor &amp; Nilai
            </span>

            <a href="{{ route('rapor_kurnas.index') }}" class="{{ $navBase }} {{ request()->routeIs('rapor_kurnas.index') ? $navActive : $navInactive }}">
                <span>🏠</span> <span>Dashboard</span>
            </a>

            <a href="{{ route('rapor_kurnas.learning_goals') }}" class="{{ $navBase }} {{ request()->routeIs('rapor_kurnas.learning_goals*') ? $navActive : $navInactive }}">
                <span>🎯</span> <span>Tujuan (TP)</span>
            </a>

            <a href="{{ route('rapor_kurnas.scores') }}" class="{{ $navBase }} {{ request()->routeIs('rapor_kurnas.scores') ? $navActive : $navInactive }}">
                <span>📝</span> <span>Nilai Guru</span>
            </a>

            <a href="{{ route('rapor_kurnas.saved_scores') }}" class="{{ $navBase }} {{ request()->routeIs('rapor_kurnas.saved_scores') ? $navActive : $navInactive }}">
                <span>✅</span> <span>Nilai Tersimpan</span>
            </a>

            @if($canManageCocurricular)
                <a href="{{ route('rapor_kurnas.cocurricular') }}" class="{{ $navBase }} {{ request()->routeIs('rapor_kurnas.cocurricular*') ? $navActive : $navInactive }}">
                    <span>🌟</span> <span>Data Kokurikuler</span>
                </a>
            @endif

            <a href="{{ route('rapor_kurnas.extracurriculars') }}" class="{{ $navBase }} {{ request()->routeIs('rapor_kurnas.extracurriculars*') ? $navActive : $navInactive }}">
                <span>🏆</span> <span>Ekstrakurikuler</span>
            </a>

            <a href="{{ route('rapor_kurnas.homeroom') }}" class="{{ $navBase }} {{ request()->routeIs('rapor_kurnas.homeroom*') ? $navActive : $navInactive }}">
                <span>📋</span> <span>Wali Kelas</span>
            </a>

            <a href="{{ route('rapor_kurnas.print_hub') }}" class="{{ $navBase }} {{ request()->routeIs('rapor_kurnas.print*') ? $navActive : $navInactive }}">
                <span>🖨️</span> <span>Cetak Nilai</span>
            </a>
        </div>

        {{-- Baris 2: Data Referensi, Monitoring, Perkembangan Nilai, Buku Induk, SKL/Ijazah & Backup --}}
        <div class="flex flex-wrap items-center justify-start gap-1.5">
            <span class="hidden xl:inline-flex items-center px-2 py-1 rounded-lg text-[10px] font-extrabold uppercase tracking-wider text-slate-400 dark:text-slate-500 bg-slate-100/70 dark:bg-slate-800/70 mr-1 shrink-0">
                Referensi &amp; Admin
            </span>

            <a href="{{ route('rapor_kurnas.users') }}" class="{{ $navBase }} {{ request()->routeIs('rapor_kurnas.users') ? $navActive : $navInactive }}">
                <span>👥</span> <span>Data Pengguna</span>
            </a>

            <a href="{{ route('rapor_kurnas.references') }}" class="{{ $navBase }} {{ request()->routeIs('rapor_kurnas.references*') || request()->routeIs('rapor_kurnas.combined_subjects*') ? $navActive : $navInactive }}">
                <span>📚</span> <span>Data Referensi</span>
            </a>

            <a href="{{ route('rapor_kurnas.monitoring') }}" class="{{ $navBase }} {{ request()->routeIs('rapor_kurnas.monitoring*') ? $navActive : $navInactive }}">
                <span>📊</span> <span>Status Penilaian</span>
            </a>

            <a href="{{ route('rapor_kurnas.growth') }}" class="{{ $navBase }} {{ request()->routeIs('rapor_kurnas.growth*') ? $navActive : $navInactive }}">
                <span>📉</span> <span>Perkembangan Nilai</span>
            </a>

            <a href="{{ route('rapor_kurnas.transcripts') }}" class="{{ $navBase }} {{ request()->routeIs('rapor_kurnas.transcripts*') ? $navActive : $navInactive }}">
                <span>📜</span> <span>Buku Induk &amp; TNR</span>
            </a>

            <a href="{{ route('rapor_kurnas.diploma') }}" class="{{ $navBase }} {{ request()->routeIs('rapor_kurnas.diploma*') ? $navActive : $navInactive }}">
                <span>🎓</span> <span>SKL &amp; Transkrip Ijazah</span>
            </a>

            <a href="{{ route('rapor_kurnas.settings') }}" class="{{ $navBase }} {{ request()->routeIs('rapor_kurnas.settings*') ? $navActive : $navInactive }}">
                <span>⚙️</span> <span>Pengaturan</span>
            </a>

            <a href="{{ route('rapor_kurnas.backup_restore') }}" class="{{ $navBase }} {{ request()->routeIs('rapor_kurnas.backup_restore*') ? 'border-emerald-500/40 bg-emerald-600 text-white shadow-sm shadow-emerald-600/25' : 'border-emerald-300/60 dark:border-emerald-700/60 text-emerald-700 dark:text-emerald-400 hover:bg-emerald-50 dark:hover:bg-emerald-950/40' }}">
                <span>💾</span> <span>Backup &amp; Restore</span>
            </a>
        </div>
    @else
        {{-- Tampilan Menu Terstruktur Peran (Guru Mapel / Wali Kelas / Koordinator Kokurikuler / Pembina Ekskul / BK / Siswa) --}}
        <div class="flex flex-wrap items-center justify-start gap-1.5">
            <a href="{{ route('rapor_kurnas.index') }}" class="{{ $navBase }} {{ request()->routeIs('rapor_kurnas.index') ? $navActive : $navInactive }}">
                <span>🏠</span> <span>Dashboard</span>
            </a>

            @if($isTeacher || $isHomeroom)
                <a href="{{ route('rapor_kurnas.learning_goals') }}" class="{{ $navBase }} {{ request()->routeIs('rapor_kurnas.learning_goals*') ? $navActive : $navInactive }}">
                    <span>🎯</span> <span>Tujuan Pembelajaran (TP)</span>
                </a>

                <a href="{{ route('rapor_kurnas.scores') }}" class="{{ $navBase }} {{ request()->routeIs('rapor_kurnas.scores') ? $navActive : $navInactive }}">
                    <span>📝</span> <span>Input Nilai Rapor</span>
                </a>

                <a href="{{ route('rapor_kurnas.saved_scores') }}" class="{{ $navBase }} {{ request()->routeIs('rapor_kurnas.saved_scores') ? $navActive : $navInactive }}">
                    <span>✅</span> <span>Nilai Tersimpan</span>
                </a>
            @endif

            @if($canManageCocurricular)
                <a href="{{ route('rapor_kurnas.cocurricular') }}" class="{{ $navBase }} {{ request()->routeIs('rapor_kurnas.cocurricular*') ? $navActive : $navInactive }}">
                    <span>🌟</span> <span>Kokurikuler</span>
                </a>
            @endif

            @if($coachesExtracurricular)
                <a href="{{ route('rapor_kurnas.extracurriculars') }}" class="{{ $navBase }} {{ request()->routeIs('rapor_kurnas.extracurriculars*') ? $navActive : $navInactive }}">
                    <span>🏆</span> <span>Ekstrakurikuler</span>
                </a>
            @endif

            @if($isHomeroom)
                <a href="{{ route('rapor_kurnas.homeroom') }}" class="{{ $navBase }} {{ request()->routeIs('rapor_kurnas.homeroom*') ? $navActive : $navInactive }}">
                    <span>📋</span> <span>Wali Kelas</span>
                </a>

                <a href="{{ route('rapor_kurnas.print_hub') }}" class="{{ $navBase }} {{ request()->routeIs('rapor_kurnas.print*') ? $navActive : $navInactive }}">
                    <span>🖨️</span> <span>Cetak Nilai</span>
                </a>

                <a href="{{ route('rapor_kurnas.transcripts') }}" class="{{ $navBase }} {{ request()->routeIs('rapor_kurnas.transcripts*') ? $navActive : $navInactive }}">
                    <span>📜</span> <span>Buku Induk</span>
                </a>
            @endif

            @if($isCounselor || $isHomeroom || $isTeacher)
                <a href="{{ route('rapor_kurnas.monitoring') }}" class="{{ $navBase }} {{ request()->routeIs('rapor_kurnas.monitoring*') ? $navActive : $navInactive }}">
                    <span>📊</span> <span>Status Penilaian</span>
                </a>
            @endif

            @if($isCounselor || $isHomeroom)
                <a href="{{ route('rapor_kurnas.growth') }}" class="{{ $navBase }} {{ request()->routeIs('rapor_kurnas.growth*') ? $navActive : $navInactive }}">
                    <span>📉</span> <span>Perkembangan Nilai</span>
                </a>
            @endif

            @if(! $isTeacher && ! $isHomeroom && ! $isCounselor && ! $coachesExtracurricular)
                <a href="{{ route('rapor_kurnas.my_report') }}" class="{{ $navBase }} {{ request()->routeIs('rapor_kurnas.my_report*') ? $navActive : $navInactive }}">
                    <span>📄</span> <span>File Rapor Saya</span>
                </a>
            @endif
        </div>
    @endif
</nav>
