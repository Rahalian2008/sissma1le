@extends('layouts.app')

@section('title', 'Dashboard Supervisi Pengawas Pembina - SMAN 1 Lengkong')

@section('content')
<div class="w-full max-w-7xl mx-auto space-y-6 pb-12 px-1 sm:px-0">

    {{-- HERO BANNER PENGAWAS PEMBINA --}}
    <div class="bg-gradient-to-r from-slate-950 via-slate-900 to-indigo-950 rounded-3xl p-5 sm:p-7 lg:p-8 text-white shadow-xl border border-sky-500/20 relative overflow-hidden">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-5 relative z-10">
            <div class="space-y-2.5 max-w-3xl">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-3 py-1 bg-sky-500/20 text-sky-300 border border-sky-500/30 rounded-full text-[11px] font-black uppercase tracking-wider">
                        Pengawas Pembina • Pendamping Satuan Pendidikan
                    </span>
                    <span class="px-3 py-1 bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 rounded-full text-[11px] font-bold flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                        Mode Supervisi Read-Only
                    </span>
                    <span class="px-3 py-1 bg-indigo-500/20 text-indigo-200 border border-indigo-500/30 rounded-full text-[11px] font-bold">
                        PermenPANRB 21/2024 • SNP • 7 KAIH
                    </span>
                </div>

                <h1 class="text-xl sm:text-3xl font-heading font-black text-white tracking-tight">
                    Monitoring Mutu & Perkembangan {{ $supervisionSnapshot['school_name'] }}
                </h1>
                <p class="text-xs sm:text-sm text-slate-300 leading-relaxed">
                    Panel pengawasan eksternal berbasis data real-time SISMAILE untuk memantau ketercapaian program akademik, karakter 7 Kebiasaan Anak Indonesia Hebat, keagamaan (Tahfidz & Tadarus), literasi perpustakaan, serta tata kelola kesiswaan tanpa kewenangan mengubah data internal sekolah.
                </p>

                <div class="flex flex-wrap items-center gap-x-4 gap-y-1 pt-1 text-[11px] text-slate-300">
                    <span>🏫 NPSN: <strong class="text-white font-mono">{{ $supervisionSnapshot['npsn'] }}</strong></span>
                    <span>📅 TA: <strong class="text-white">{{ $supervisionSnapshot['active_academic_year'] }}</strong></span>
                    <span>👤 Kepala Sekolah: <strong class="text-white">{{ $supervisionSnapshot['headmaster_name'] }}</strong></span>
                    <span>🕒 {{ $schoolAgendasData['today_formatted'] }}</span>
                </div>
            </div>

            <div class="flex flex-wrap lg:flex-col items-stretch sm:items-center lg:items-end gap-2.5 shrink-0">
                <a href="{{ route('reports.index') }}" class="px-4 py-2.5 rounded-xl bg-sky-600 hover:bg-sky-500 text-white text-xs font-extrabold shadow-lg transition flex items-center justify-center gap-2">
                    <span>📊</span>
                    <span>Pusat Laporan Sekolah</span>
                </a>
                <a href="{{ route('reports.print.combined') }}" class="px-4 py-2.5 rounded-xl bg-white/10 hover:bg-white/20 text-white border border-white/20 text-xs font-bold transition flex items-center justify-center gap-2">
                    <span>🖨️</span>
                    <span>Cetak Laporan Gabungan</span>
                </a>
            </div>
        </div>
    </div>

    {{-- NOTICE BAR KAPASITAS READ-ONLY --}}
    <div class="p-4 rounded-2xl bg-sky-50 dark:bg-sky-950/30 border border-sky-200 dark:border-sky-800/60 text-sky-900 dark:text-sky-200 text-xs flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-xs">
        <div class="flex items-start sm:items-center gap-3">
            <div class="w-9 h-9 rounded-xl bg-sky-600 text-white flex items-center justify-center shrink-0 font-bold text-base">
                🛡️
            </div>
            <div>
                <span class="font-extrabold uppercase tracking-wide">Peran Pengawas Pembina (Non-Guru & Non-TU):</span>
                <span class="block sm:inline text-slate-600 dark:text-slate-300"> Anda memiliki akses penuh untuk memantau laporan dan grafik perkembangan seluruh program sekolah secara transparan. Fitur input/ubah/hapus data operasional dinonaktifkan sesuai tata kelola pengawasan.</span>
            </div>
        </div>
    </div>

    {{-- RINGKASAN 4 KARTU UTAMA SATUAN PENDIDIKAN --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white dark:bg-slate-900 rounded-2xl p-5 border border-slate-200 dark:border-slate-800 shadow-xs">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Peserta Didik Aktif</span>
                <span class="w-8 h-8 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 flex items-center justify-center text-sm font-bold">🎓</span>
            </div>
            <div class="text-2xl sm:text-3xl font-black text-slate-900 dark:text-white">{{ number_format($totalStudents) }}</div>
            <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-1.5 flex flex-wrap gap-x-2">
                <span>X: <strong>{{ $gradeStats['X']['total'] ?? 0 }}</strong></span>
                <span>• XI: <strong>{{ $gradeStats['XI']['total'] ?? 0 }}</strong></span>
                <span>• XII: <strong>{{ $gradeStats['XII']['total'] ?? 0 }}</strong></span>
                <span>• {{ $supervisionSnapshot['total_classes'] }} Rombel</span>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-900 rounded-2xl p-5 border border-slate-200 dark:border-slate-800 shadow-xs">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Pendidik & Staf TU</span>
                <span class="w-8 h-8 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400 flex items-center justify-center text-sm font-bold">👩‍🏫</span>
            </div>
            <div class="text-2xl sm:text-3xl font-black text-slate-900 dark:text-white">
                {{ number_format($supervisionSnapshot['total_teachers'] + $supervisionSnapshot['total_tendik']) }}
            </div>
            <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-1.5">
                Guru: <strong class="text-slate-700 dark:text-slate-200">{{ $supervisionSnapshot['total_teachers'] }}</strong>
                • Tendik / TU: <strong class="text-slate-700 dark:text-slate-200">{{ $supervisionSnapshot['total_tendik'] }}</strong>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-900 rounded-2xl p-5 border border-slate-200 dark:border-slate-800 shadow-xs">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Kehadiran Siswa Hari Ini</span>
                <span class="w-8 h-8 rounded-xl bg-sky-50 dark:bg-sky-950/60 text-sky-600 dark:text-sky-400 flex items-center justify-center text-sm font-bold">📋</span>
            </div>
            <div class="text-2xl sm:text-3xl font-black text-emerald-600 dark:text-emerald-400">{{ $attendanceStats['hadir_pct'] }}%</div>
            <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-1.5">
                Hadir/Telat: <strong>{{ $attendanceStats['hadir'] + $attendanceStats['terlambat'] }}</strong>
                • Izin/Sakit: <strong>{{ $attendanceStats['izin'] + $attendanceStats['sakit'] }}</strong>
                • Alpa: <strong class="text-rose-600 dark:text-rose-400">{{ $attendanceStats['alpa'] }}</strong>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-900 rounded-2xl p-5 border border-slate-200 dark:border-slate-800 shadow-xs">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400">7 KAIH & Ekstrakurikuler</span>
                <span class="w-8 h-8 rounded-xl bg-amber-50 dark:bg-amber-950/60 text-amber-600 dark:text-amber-400 flex items-center justify-center text-sm font-bold">⭐</span>
            </div>
            <div class="text-2xl sm:text-3xl font-black text-amber-600 dark:text-amber-400">{{ $habitCompletionRate }}%</div>
            <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-1.5">
                <strong>{{ number_format($completedHabitsCount) }}</strong> log kebiasaan hari ini •
                <strong>{{ $supervisionSnapshot['extracurricular_count'] }}</strong> ekskul aktif
            </div>
        </div>
    </div>

    {{-- PUSAT NAVIGASI 6 BIDANG MONITORING PENGAWAS PEMBINA --}}
    <div class="bg-white dark:bg-slate-900 rounded-3xl p-5 sm:p-6 border border-slate-200 dark:border-slate-800 shadow-xs space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h2 class="text-base sm:text-lg font-extrabold text-slate-900 dark:text-white flex items-center gap-2">
                    <span>🧭</span> Panel Cepat Monitoring Seluruh Bidang Sekolah
                </h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    Pilih bidang pengawasan di bawah ini untuk memantau rincian laporan operasional secara langsung (Mode Read-Only).
                </p>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <a href="{{ route('pengawas.kesiswaan') }}" class="p-4 rounded-2xl bg-indigo-50 hover:bg-indigo-100 dark:bg-indigo-950/30 dark:hover:bg-slate-800 border border-indigo-200 dark:border-indigo-800 transition">
                <div class="text-lg mb-1">🎓</div>
                <div class="text-xs font-extrabold text-indigo-900 dark:text-indigo-200">1. Bidang Kesiswaan</div>
                <div class="text-[11px] text-indigo-700 dark:text-indigo-300 mt-0.5">Presensi rombel, prestasi, tatib/SP, 7 KAIH, ekskul &amp; laporan cetak.</div>
            </a>
            <a href="{{ route('pengawas.kurikulum.ujian') }}" class="p-4 rounded-2xl bg-purple-50 hover:bg-purple-100 dark:bg-purple-950/30 dark:hover:bg-slate-800 border border-purple-200 dark:border-purple-800 transition">
                <div class="text-lg mb-1">📝</div>
                <div class="text-xs font-extrabold text-purple-900 dark:text-purple-200">2a. Kurikulum: Ujian (CBT)</div>
                <div class="text-[11px] text-purple-700 dark:text-purple-300 mt-0.5">Pantau paket ujian CBT, peserta, skor rerata &amp; keamanan ujian.</div>
            </a>
            <a href="{{ route('pengawas.kurikulum.lms') }}" class="p-4 rounded-2xl bg-sky-50 hover:bg-sky-100 dark:bg-sky-950/30 dark:hover:bg-slate-800 border border-sky-200 dark:border-sky-800 transition">
                <div class="text-lg mb-1">💻</div>
                <div class="text-xs font-extrabold text-sky-900 dark:text-sky-200">2b. Kurikulum: LMS &amp; Mengajar</div>
                <div class="text-[11px] text-sky-700 dark:text-sky-300 mt-0.5">Aktivitas LMS, jurnal guru GPS, modul ajar &amp; refleksi siswa.</div>
            </a>
            <a href="{{ route('pengawas.kurikulum.rapor') }}" class="p-4 rounded-2xl bg-violet-50 hover:bg-indigo-100 dark:bg-violet-950/30 dark:hover:bg-slate-800 border border-violet-200 dark:border-violet-800 transition">
                <div class="text-lg mb-1">📜</div>
                <div class="text-xs font-extrabold text-violet-800 dark:text-violet-300">2c. Kurikulum: Rapor Kurnas</div>
                <div class="text-[11px] text-violet-700 dark:text-violet-300 mt-0.5">Progres input nilai mapel, wali kelas, P5 &amp; ketuntasan KKTP.</div>
            </a>
            <a href="{{ route('pengawas.bk') }}" class="p-4 rounded-2xl bg-rose-50 hover:bg-rose-100 dark:bg-rose-950/30 dark:hover:bg-slate-800 border border-rose-200 dark:border-rose-800 transition">
                <div class="text-lg mb-1">🧭</div>
                <div class="text-xs font-extrabold text-rose-900 dark:text-rose-200">3. Bimbingan Konseling (BK)</div>
                <div class="text-[11px] text-rose-700 dark:text-rose-300 mt-0.5">Sesi konseling, home visit, panggilan ortu, psikotes &amp; AKPD.</div>
            </a>
            <a href="{{ route('pengawas.perpustakaan') }}" class="p-4 rounded-2xl bg-cyan-50 hover:bg-cyan-100 dark:bg-cyan-950/30 dark:hover:bg-slate-800 border border-cyan-200 dark:border-cyan-800 transition">
                <div class="text-lg mb-1">📚</div>
                <div class="text-xs font-extrabold text-cyan-900 dark:text-cyan-200">4. Perpustakaan &amp; Literasi</div>
                <div class="text-[11px] text-cyan-700 dark:text-cyan-300 mt-0.5">Koleksi buku/e-book, tren pengunjung &amp; sirkulasi peminjaman.</div>
            </a>
            <a href="{{ route('pengawas.tadarus') }}" class="p-4 rounded-2xl bg-emerald-50 hover:bg-emerald-100 dark:bg-emerald-950/30 dark:hover:bg-slate-800 border border-emerald-200 dark:border-emerald-800 transition">
                <div class="text-lg mb-1">🕌</div>
                <div class="text-xs font-extrabold text-emerald-900 dark:text-emerald-200">5. Tadarus &amp; Tahfidz Qur'an</div>
                <div class="text-[11px] text-emerald-700 dark:text-emerald-300 mt-0.5">Kepatuhan tadarus seluruh unsur, ranking rombel &amp; setoran tahfidz.</div>
            </a>
            <a href="{{ route('pengawas.tu') }}" class="p-4 rounded-2xl bg-amber-50 hover:bg-amber-100 dark:bg-amber-950/30 dark:hover:bg-slate-800 border border-amber-200 dark:border-amber-800 transition">
                <div class="text-lg mb-1">🏛️</div>
                <div class="text-xs font-extrabold text-amber-900 dark:text-amber-200">6. Adm. Ketatausahaan (TU)</div>
                <div class="text-[11px] text-amber-700 dark:text-amber-300 mt-0.5">PTK, persuratan, buku tamu, aset sarpras, gudang &amp; BKU keuangan.</div>
            </a>
        </div>
    </div>

    {{-- GRID SUPERVISI 6 PILAR KEGIATAN SEKOLAH --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">

        {{-- PILAR 1: KEHADIRAN PER TINGKAT & TATA TERTIB --}}
        <div class="bg-white dark:bg-slate-900 rounded-3xl p-5 sm:p-6 border border-slate-200 dark:border-slate-800 shadow-xs flex flex-col justify-between space-y-5">
            <div class="space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-800">
                            Pilar 1 • Kedisiplinan & Budaya Sekolah
                        </span>
                        <h2 class="text-base sm:text-lg font-extrabold text-slate-900 dark:text-white mt-1.5">
                            Presensi Per Tingkat & Tata Tertib Siswa
                        </h2>
                    </div>
                    <a href="{{ route('reports.print.attendance') }}" class="px-3 py-1.5 rounded-xl bg-indigo-50 hover:bg-indigo-100 dark:bg-indigo-950/60 dark:hover:bg-indigo-900/60 text-indigo-700 dark:text-indigo-300 text-[11px] font-bold shrink-0 transition">
                        Cetak Presensi &rarr;
                    </a>
                </div>

                <div class="space-y-3">
                    @foreach(['X', 'XI', 'XII'] as $grade)
                        @php $gStat = $gradeStats[$grade] ?? ['total' => 0, 'present' => 0, 'percentage' => 0]; @endphp
                        <div>
                            <div class="flex items-center justify-between text-xs mb-1">
                                <span class="font-bold text-slate-700 dark:text-slate-200">Tingkat Kelas {{ $grade }}</span>
                                <span class="font-mono text-slate-600 dark:text-slate-300">
                                    <strong>{{ $gStat['present'] }}</strong> / {{ $gStat['total'] }} siswa ({{ $gStat['percentage'] }}%)
                                </span>
                            </div>
                            <div class="w-full h-2.5 rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                                <div class="h-full rounded-full bg-indigo-600 transition-all" style="width: {{ min(100, $gStat['percentage']) }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5 pt-2">
                    <div class="p-3 rounded-2xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200/80 dark:border-emerald-800/50">
                        <div class="text-[10.5px] font-bold text-emerald-700 dark:text-emerald-300">Prestasi Terverifikasi</div>
                        <div class="text-lg font-black text-emerald-800 dark:text-emerald-200 mt-0.5">{{ number_format($totalVerifiedAchievements) }}</div>
                        <div class="text-[10px] text-emerald-600 dark:text-emerald-400">+{{ number_format($totalAchievementPoints) }} poin positif</div>
                    </div>
                    <div class="p-3 rounded-2xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200/80 dark:border-amber-800/50">
                        <div class="text-[10.5px] font-bold text-amber-700 dark:text-amber-300">Pelanggaran Terverifikasi</div>
                        <div class="text-lg font-black text-amber-800 dark:text-amber-200 mt-0.5">{{ number_format($totalVerifiedViolations) }}</div>
                        <div class="text-[10px] text-amber-600 dark:text-amber-400">{{ number_format($totalViolationPoints) }} total poin</div>
                    </div>
                    <div class="p-3 rounded-2xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200/80 dark:border-rose-800/50 col-span-2 sm:col-span-1">
                        <div class="text-[10.5px] font-bold text-rose-700 dark:text-rose-300">Perhatian Khusus</div>
                        <div class="text-lg font-black text-rose-800 dark:text-rose-200 mt-0.5">{{ $criticalGuidanceStudents->count() }} SP</div>
                        <div class="text-[10px] text-rose-600 dark:text-rose-400">{{ $chronicAlpaStudents->count() }} alpa &ge; 3 hari</div>
                    </div>
                </div>
            </div>

            <div class="pt-3 border-t border-slate-100 dark:border-slate-800 flex flex-wrap gap-2">
                <a href="{{ route('pengawas.kesiswaan') }}" class="px-3 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold transition">
                    Buka Monitor Kesiswaan
                </a>
                <a href="{{ route('discipline.report') }}" class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs font-bold transition">
                    Laporan Disiplin & Tatib
                </a>
                <a href="{{ route('reports.print.habits') }}" class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs font-bold transition">
                    Laporan 7 KAIH
                </a>
            </div>
        </div>

        {{-- PILAR 2: KURIKULUM, PEMBELAJARAN & ASESMEN --}}
        <div class="bg-white dark:bg-slate-900 rounded-3xl p-5 sm:p-6 border border-slate-200 dark:border-slate-800 shadow-xs flex flex-col justify-between space-y-5">
            <div class="space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase bg-sky-50 dark:bg-sky-950/60 text-sky-700 dark:text-sky-300 border border-sky-200 dark:border-sky-800">
                            Pilar 2 • Supervisi Akademik & Pembelajaran
                        </span>
                        <h2 class="text-base sm:text-lg font-extrabold text-slate-900 dark:text-white mt-1.5">
                            LMS, Perangkat Ajar, Jurnal KBM & CBT
                        </h2>
                    </div>
                    <a href="{{ route('reports.print.class_recap') }}" class="px-3 py-1.5 rounded-xl bg-sky-50 hover:bg-sky-100 dark:bg-sky-950/60 dark:hover:bg-slate-800 text-sky-700 dark:text-sky-300 text-[11px] font-bold shrink-0 transition">
                        Rekap Per Kelas &rarr;
                    </a>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                    <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/80 dark:border-slate-700/80">
                        <div class="text-[11px] text-slate-500 dark:text-slate-400 font-semibold">Kelas Mapel LMS</div>
                        <div class="text-xl font-black text-slate-900 dark:text-white mt-0.5">{{ number_format($lmsLibraryData['lms']['total_courses']) }}</div>
                        <div class="text-[10px] text-slate-400">{{ number_format($lmsLibraryData['lms']['total_materials']) }} bahan ajar</div>
                    </div>
                    <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/80 dark:border-slate-700/80">
                        <div class="text-[11px] text-slate-500 dark:text-slate-400 font-semibold">Tugas & Kuis LMS</div>
                        <div class="text-xl font-black text-slate-900 dark:text-white mt-0.5">{{ number_format($lmsLibraryData['lms']['total_assignments'] + $lmsLibraryData['lms']['total_quizzes']) }}</div>
                        <div class="text-[10px] text-slate-400">{{ number_format($curriculumStats['lesson_plans']) }} modul ajar</div>
                    </div>
                    <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/80 dark:border-slate-700/80">
                        <div class="text-[11px] text-slate-500 dark:text-slate-400 font-semibold">Jurnal KBM Bulan Ini</div>
                        <div class="text-xl font-black text-indigo-600 dark:text-indigo-400 mt-0.5">{{ number_format($curriculumStats['journals_month']) }}</div>
                        <div class="text-[10px] text-emerald-600 dark:text-emerald-400">{{ number_format($curriculumStats['journals_verified']) }} terverifikasi</div>
                    </div>
                    <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/80 dark:border-slate-700/80">
                        <div class="text-[11px] text-slate-500 dark:text-slate-400 font-semibold">Asesmen CBT</div>
                        <div class="text-xl font-black text-slate-900 dark:text-white mt-0.5">{{ number_format($curriculumStats['cbt_total']) }}</div>
                        <div class="text-[10px] text-slate-400">{{ number_format($curriculumStats['cbt_active']) }} ujian aktif/rilis</div>
                    </div>
                    <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/80 dark:border-slate-700/80">
                        <div class="text-[11px] text-slate-500 dark:text-slate-400 font-semibold">Agenda KBM Hari Ini</div>
                        <div class="text-xl font-black text-slate-900 dark:text-white mt-0.5">{{ number_format($schoolAgendasData['total_learning_agendas']) }}</div>
                        <div class="text-[10px] text-slate-400">tercatat oleh guru/kelas</div>
                    </div>
                    <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/80 dark:border-slate-700/80">
                        <div class="text-[11px] text-slate-500 dark:text-slate-400 font-semibold">Supervisi Akademik</div>
                        <div class="text-xl font-black text-emerald-600 dark:text-emerald-400 mt-0.5">{{ number_format($curriculumStats['supervisions_count']) }}</div>
                        <div class="text-[10px] text-slate-400">rerata skor: {{ $curriculumStats['supervisions_avg'] }}</div>
                    </div>
                </div>
            </div>

            <div class="pt-3 border-t border-slate-100 dark:border-slate-800 flex flex-wrap gap-2">
                <a href="{{ route('pengawas.kurikulum.ujian') }}" class="px-3 py-1.5 rounded-xl bg-purple-600 hover:bg-purple-700 text-white text-xs font-bold transition">
                    Monitor Ujian
                </a>
                <a href="{{ route('pengawas.kurikulum.lms') }}" class="px-3 py-1.5 rounded-xl bg-sky-500 hover:bg-indigo-600 text-white text-xs font-bold transition">
                    Monitor LMS
                </a>
                <a href="{{ route('pengawas.kurikulum.rapor') }}" class="px-3 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold transition">
                    Monitor Rapor
                </a>
                <a href="{{ route('reports.index') }}" class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs font-bold transition">
                    Buka Rekap Laporan
                </a>
            </div>
        </div>

        {{-- PILAR 3: KEAGAMAAN, TAHFIDZ JUZ 30 & TADARUS AL-QUR'AN --}}
        <div class="bg-white dark:bg-slate-900 rounded-3xl p-5 sm:p-6 border border-slate-200 dark:border-slate-800 shadow-xs flex flex-col justify-between space-y-5">
            <div class="space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800">
                            Pilar 3 • Pembinaan Imtaq & Akhlak Mulia
                        </span>
                        <h2 class="text-base sm:text-lg font-extrabold text-slate-900 dark:text-white mt-1.5">
                            Ibadah Harian, Tahfidz Juz 30 & Tadarus Terverifikasi
                        </h2>
                    </div>
                    <a href="{{ route('quran.tadarus.report') }}" class="px-3 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 dark:bg-emerald-950/60 dark:hover:bg-emerald-900/60 text-emerald-700 dark:text-emerald-300 text-[11px] font-bold shrink-0 transition">
                        Laporan Tadarus &rarr;
                    </a>
                </div>

                <div class="grid grid-cols-3 gap-2.5">
                    <div class="p-3 rounded-2xl bg-emerald-50/70 dark:bg-emerald-950/30 border border-emerald-200/70 dark:border-emerald-800/50 text-center">
                        <div class="text-[10.5px] font-bold text-slate-500 dark:text-slate-400">Shalat Dhuha</div>
                        <div class="text-lg font-black text-emerald-700 dark:text-emerald-300 mt-0.5">{{ $worshipTahfidzSummary['dhuha']['rate'] ?? 0 }}%</div>
                        <div class="text-[10px] text-slate-500">{{ $worshipTahfidzSummary['dhuha']['today_hadir'] ?? 0 }} hadir hari ini</div>
                    </div>
                    <div class="p-3 rounded-2xl bg-emerald-50/70 dark:bg-emerald-950/30 border border-emerald-200/70 dark:border-emerald-800/50 text-center">
                        <div class="text-[10.5px] font-bold text-slate-500 dark:text-slate-400">Dzuhur / Jum'at</div>
                        <div class="text-lg font-black text-emerald-700 dark:text-emerald-300 mt-0.5">{{ $worshipTahfidzSummary['dzuhur']['rate'] ?? 0 }}%</div>
                        <div class="text-[10px] text-slate-500">{{ $worshipTahfidzSummary['dzuhur']['today_hadir'] ?? 0 }} hadir hari ini</div>
                    </div>
                    <div class="p-3 rounded-2xl bg-emerald-50/70 dark:bg-emerald-950/30 border border-emerald-200/70 dark:border-emerald-800/50 text-center">
                        <div class="text-[10.5px] font-bold text-slate-500 dark:text-slate-400">Keputrian</div>
                        <div class="text-lg font-black text-emerald-700 dark:text-emerald-300 mt-0.5">{{ $worshipTahfidzSummary['keputrian']['rate'] ?? 0 }}%</div>
                        <div class="text-[10px] text-slate-500">{{ $worshipTahfidzSummary['keputrian']['today_hadir'] ?? 0 }} siswi hadir</div>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/80 dark:border-slate-700/80">
                        <div class="text-xs font-extrabold text-slate-800 dark:text-white">📖 Capaian Tadarus Warga Sekolah</div>
                        <div class="text-[11px] text-slate-600 dark:text-slate-300 mt-1.5 space-y-1">
                            <div>Hari Ini: <strong>{{ number_format($tadarusStats['today_sessions']) }} sesi</strong> ({{ number_format($tadarusStats['today_ayahs']) }} ayat valid)</div>
                            <div>Bulan Ini: <strong>{{ number_format($tadarusStats['month_sessions']) }} sesi</strong> ({{ number_format($tadarusStats['month_ayahs']) }} ayat valid)</div>
                        </div>
                    </div>
                    <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/80 dark:border-slate-700/80">
                        <div class="text-xs font-extrabold text-slate-800 dark:text-white">🏅 Setoran Tahfidz Juz 30</div>
                        <div class="text-[11px] text-slate-600 dark:text-slate-300 mt-1.5 space-y-1">
                            <div>Total Setoran: <strong>{{ number_format($worshipTahfidzSummary['tahfidz']['total_deposits'] ?? 0) }}</strong> ({{ $worshipTahfidzSummary['tahfidz']['pass_rate_pct'] ?? 0 }}% Lulus)</div>
                            <div>Siswa Sudah Setor: <strong>{{ number_format($worshipTahfidzSummary['tahfidz']['students_with_deposit'] ?? 0) }}</strong> siswa</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="pt-3 border-t border-slate-100 dark:border-slate-800 flex flex-wrap gap-2">
                <a href="{{ route('tahfidz.report') }}" class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs font-bold transition">
                    Laporan Tahfidz Juz 30
                </a>
                <a href="{{ route('quran.tadarus.ranking') }}" class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs font-bold transition">
                    Ranking Tadarus Sekolah
                </a>
            </div>
        </div>

        {{-- PILAR 4: LITERASI, PERPUSTAKAAN, DEMOKRASI & LAYANAN BK --}}
        <div class="bg-white dark:bg-slate-900 rounded-3xl p-5 sm:p-6 border border-slate-200 dark:border-slate-800 shadow-xs flex flex-col justify-between space-y-5">
            <div class="space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase bg-violet-50 dark:bg-violet-950/60 text-violet-700 dark:text-violet-300 border border-violet-200 dark:border-violet-800">
                            Pilar 4 • Literasi, Demokrasi & Layanan Konseling
                        </span>
                        <h2 class="text-base sm:text-lg font-extrabold text-slate-900 dark:text-white mt-1.5">
                            Perpustakaan, E-Voting OSIS/MPK & Agregat BK
                        </h2>
                    </div>
                    <a href="{{ route('library.reports.visitors') }}" class="px-3 py-1.5 rounded-xl bg-violet-50 hover:bg-purple-100 dark:bg-violet-950/60 dark:hover:bg-slate-800 text-violet-700 dark:text-violet-300 text-[11px] font-bold shrink-0 transition">
                        Grafik Pengunjung &rarr;
                    </a>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                    <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/80 dark:border-slate-700/80">
                        <div class="text-[11px] text-slate-500 dark:text-slate-400 font-semibold">Koleksi Pustaka</div>
                        <div class="text-xl font-black text-slate-900 dark:text-white mt-0.5">{{ number_format($lmsLibraryData['library']['total_books']) }}</div>
                        <div class="text-[10px] text-slate-400">{{ number_format($lmsLibraryData['library']['digital_books_count']) }} e-book digital</div>
                    </div>
                    <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/80 dark:border-slate-700/80">
                        <div class="text-[11px] text-slate-500 dark:text-slate-400 font-semibold">Kunjungan Pustaka</div>
                        <div class="text-xl font-black text-cyan-600 dark:text-cyan-400 mt-0.5">{{ number_format($supervisionSnapshot['monthly_library_visitors']) }}</div>
                        <div class="text-[10px] text-slate-400">{{ number_format($lmsLibraryData['library']['today_visitors_count']) }} pengunjung hari ini</div>
                    </div>
                    <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/80 dark:border-slate-700/80">
                        <div class="text-[11px] text-slate-500 dark:text-slate-400 font-semibold">Sirkulasi Pinjaman</div>
                        <div class="text-xl font-black text-slate-900 dark:text-white mt-0.5">{{ number_format($lmsLibraryData['library']['active_loans_count']) }}</div>
                        <div class="text-[10px] text-slate-400">pinjaman sedang berjalan</div>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="p-3.5 rounded-2xl bg-emerald-50/70 dark:bg-emerald-950/30 border border-emerald-200/80 dark:border-emerald-800/60">
                        <div class="text-xs font-extrabold text-teal-800 dark:text-teal-300">🗳️ Demokrasi Sekolah (E-Voting)</div>
                        <div class="text-[11px] text-slate-600 dark:text-slate-300 mt-1 space-y-0.5">
                            <div>Total Agenda: <strong>{{ $electionStats['total'] }}</strong> ({{ $electionStats['active'] }} berlangsung, {{ $electionStats['closed'] }} selesai)</div>
                            @if($electionStats['latest'])
                                <div class="truncate">Terbaru: <strong>{{ $electionStats['latest']->title }}</strong></div>
                            @endif
                        </div>
                    </div>
                    <div class="p-3.5 rounded-2xl bg-indigo-50/70 dark:bg-indigo-950/30 border border-indigo-200/80 dark:border-indigo-800/50">
                        <div class="text-xs font-extrabold text-indigo-800 dark:text-indigo-300">🧭 Layanan BP/BK (Agregat)</div>
                        <div class="text-[11px] text-slate-600 dark:text-slate-300 mt-1 space-y-0.5">
                            <div>Sesi Konseling Bulan Ini: <strong>{{ number_format($bkStats['counseling_month']) }}</strong> sesi</div>
                            <div>Kasus Pembinaan Berjalan: <strong>{{ number_format($bkStats['active_guidance']) }}</strong> kasus</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="pt-3 border-t border-slate-100 dark:border-slate-800 flex flex-wrap gap-2">
                <a href="{{ route('pengawas.perpustakaan') }}" class="px-3 py-1.5 rounded-xl bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-bold transition">
                    Monitor Perpustakaan
                </a>
                <a href="{{ route('pengawas.bk') }}" class="px-3 py-1.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold transition">
                    Monitor BK
                </a>
                <a href="{{ route('pengawas.tu') }}" class="px-3 py-1.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold transition">
                    Monitor Ketatausahaan
                </a>
                <a href="{{ route('library.reports.index') }}" class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs font-bold transition">
                    Inventaris Pustaka
                </a>
                <a href="{{ route('library.reports.loans') }}" class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs font-bold transition">
                    Laporan Sirkulasi
                </a>
                <a href="{{ route('elections.index') }}" class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs font-bold transition">
                    Monitor E-Voting
                </a>
                @if($electionStats['latest'])
                    <a href="{{ route('elections.print_minutes', $electionStats['latest']) }}" class="px-3 py-1.5 rounded-xl bg-teal-50 hover:bg-teal-100 dark:bg-teal-950/50 text-teal-700 dark:text-teal-300 text-xs font-bold transition">
                        Berita Acara Terakhir
                    </a>
                @endif
            </div>
        </div>
    </div>

    {{-- PUSAT DOKUMEN & LAPORAN CETAK RESMI SEKOLAH --}}
    <div class="bg-white dark:bg-slate-900 rounded-3xl p-5 sm:p-6 border border-slate-200 dark:border-slate-800 shadow-xs space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h2 class="text-base sm:text-lg font-extrabold text-slate-900 dark:text-white flex items-center gap-2">
                    <span>📑</span> Direktori Laporan & Cetak Resmi Supervisi Sekolah
                </h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    Seluruh dokumen di bawah ini terbuka dalam mode pantau/cetak (Read-Only) guna mendukung pendampingan dan pelaporan kinerja satuan pendidikan.
                </p>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <a href="{{ route('reports.print.combined') }}" class="p-4 rounded-2xl bg-slate-50 hover:bg-indigo-50 dark:bg-slate-800/60 dark:hover:bg-indigo-950/40 border border-slate-200 dark:border-slate-700/80 transition group">
                <div class="text-lg mb-1">📊</div>
                <div class="text-xs font-extrabold text-slate-900 dark:text-white group-hover:text-indigo-600 dark:group-hover:text-indigo-400">Laporan Gabungan 8 Pilar</div>
                <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">Rekap presensi, poin tatib & karakter 7 KAIH.</div>
            </a>

            <a href="{{ route('reports.print.attendance') }}" class="p-4 rounded-2xl bg-slate-50 hover:bg-indigo-50 dark:bg-slate-800/60 dark:hover:bg-indigo-950/40 border border-slate-200 dark:border-slate-700/80 transition group">
                <div class="text-lg mb-1">🗓️</div>
                <div class="text-xs font-extrabold text-slate-900 dark:text-white group-hover:text-indigo-600 dark:group-hover:text-indigo-400">Laporan Kehadiran Harian</div>
                <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">Monitoring hadir, terlambat, sakit, izin & alpa.</div>
            </a>

            <a href="{{ route('reports.print.discipline') }}" class="p-4 rounded-2xl bg-slate-50 hover:bg-indigo-50 dark:bg-slate-800/60 dark:hover:bg-indigo-950/40 border border-slate-200 dark:border-slate-700/80 transition group">
                <div class="text-lg mb-1">⚖️</div>
                <div class="text-xs font-extrabold text-slate-900 dark:text-white group-hover:text-indigo-600 dark:group-hover:text-indigo-400">Laporan Tata Tertib & SP</div>
                <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">Perkembangan poin pelanggaran & prestasi siswa.</div>
            </a>

            <a href="{{ route('reports.print.habits') }}" class="p-4 rounded-2xl bg-slate-50 hover:bg-indigo-50 dark:bg-slate-800/60 dark:hover:bg-indigo-950/40 border border-slate-200 dark:border-slate-700/80 transition group">
                <div class="text-lg mb-1">🌟</div>
                <div class="text-xs font-extrabold text-slate-900 dark:text-white group-hover:text-indigo-600 dark:group-hover:text-indigo-400">Laporan 7 KAIH</div>
                <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">Rekap 7 Kebiasaan Anak Indonesia Hebat.</div>
            </a>

            <a href="{{ route('quran.tadarus.report') }}" class="p-4 rounded-2xl bg-slate-50 hover:bg-emerald-50 dark:bg-slate-800/60 dark:hover:bg-emerald-950/40 border border-slate-200 dark:border-slate-700/80 transition group">
                <div class="text-lg mb-1">🕌</div>
                <div class="text-xs font-extrabold text-slate-900 dark:text-white group-hover:text-emerald-600 dark:group-hover:text-emerald-400">Laporan Tadarus Sekolah</div>
                <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">Monitoring keikutsertaan siswa, guru & TU.</div>
            </a>

            <a href="{{ route('tahfidz.report') }}" class="p-4 rounded-2xl bg-slate-50 hover:bg-emerald-50 dark:bg-slate-800/60 dark:hover:bg-emerald-950/40 border border-slate-200 dark:border-slate-700/80 transition group">
                <div class="text-lg mb-1">📖</div>
                <div class="text-xs font-extrabold text-slate-900 dark:text-white group-hover:text-emerald-600 dark:group-hover:text-emerald-400">Laporan Tahfidz Juz 30</div>
                <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">Perkembangan hafalan surat wajib per tingkat.</div>
            </a>

            <a href="{{ route('library.reports.visitors') }}" class="p-4 rounded-2xl bg-slate-50 hover:bg-indigo-50 dark:bg-slate-800/60 dark:hover:bg-indigo-950/40 border border-slate-200 dark:border-slate-700/80 transition group">
                <div class="text-lg mb-1">📈</div>
                <div class="text-xs font-extrabold text-slate-900 dark:text-white group-hover:text-cyan-600 dark:group-hover:text-cyan-400">Grafik Pengunjung Pustaka</div>
                <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">Diagram kunjungan harian, mingguan & bulanan.</div>
            </a>

            <a href="{{ route('reports.print.class_recap') }}" class="p-4 rounded-2xl bg-slate-50 hover:bg-indigo-50 dark:bg-slate-800/60 dark:hover:bg-indigo-950/40 border border-slate-200 dark:border-slate-700/80 transition group">
                <div class="text-lg mb-1">🏫</div>
                <div class="text-xs font-extrabold text-slate-900 dark:text-white group-hover:text-sky-600 dark:group-hover:text-sky-400">Rekapitulasi Per Rombel</div>
                <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">Rangkuman perkembangan seluruh kelas X–XII.</div>
            </a>
        </div>
    </div>

</div>
@endsection
