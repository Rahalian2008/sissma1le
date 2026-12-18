@extends('layouts.app')

@section('title', 'Rapor Kurikulum Nasional (Kurnas) SMA')

@section('content')
<div class="space-y-6">
    <!-- Sub-Navigasi Horizontal Rapor Kurnas -->
    @include('rapor_kurnas.partials.nav')

    <!-- Top Hero Banner Rapor Kurnas -->
    <div class="relative overflow-hidden rounded-3xl bg-gradient-to-r from-slate-950 via-indigo-950 to-slate-900 border border-indigo-900/50 p-6 sm:p-8 shadow-2xl text-white">
        <div class="absolute -top-12 -right-12 w-64 h-64 bg-indigo-500/15 rounded-full blur-3xl pointer-events-none"></div>
        <div class="absolute -bottom-10 -left-10 w-64 h-64 bg-cyan-500/15 rounded-full blur-3xl pointer-events-none"></div>

        <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
            <div class="space-y-3 max-w-3xl">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-indigo-500/20 border border-indigo-400/30 text-indigo-300 text-xs font-semibold uppercase tracking-wider">
                        <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                        e-Rapor SMA Standar Resmi Kemendikdasmen 2025
                    </span>
                    <span class="px-3 py-1 rounded-full bg-slate-800/80 border border-slate-700 text-slate-300 text-xs font-medium">
                        Tahun Ajaran: <strong class="text-white">{{ $academicYear->name ?? '2025/2026' }}</strong> (Semester {{ $setting->semester == '1' ? '1 - Ganjil' : '2 - Genap' }})
                    </span>
                    @if($setting->is_locked)
                        <span class="px-3 py-1 rounded-full bg-rose-500/20 border border-rose-500/40 text-rose-300 text-xs font-bold flex items-center gap-1">
                            🔒 Input Nilai Dikunci
                        </span>
                    @else
                        <span class="px-3 py-1 rounded-full bg-emerald-500/20 border border-emerald-500/40 text-emerald-300 text-xs font-bold flex items-center gap-1">
                            🔓 Input Nilai Dibuka
                        </span>
                    @endif
                    @if($setting->is_published_to_students)
                        <span class="px-3 py-1 rounded-full bg-sky-500/20 border border-sky-400/40 text-sky-200 text-xs font-bold flex items-center gap-1">
                            👁️ Tampil ke Siswa &amp; Ortu
                        </span>
                    @else
                        <span class="px-3 py-1 rounded-full bg-amber-500/20 border border-amber-400/40 text-amber-200 text-xs font-bold flex items-center gap-1">
                            🙈 Jangan Tampilkan ke Siswa &amp; Ortu
                        </span>
                    @endif
                </div>

                <h1 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold tracking-tight text-white flex items-center gap-3">
                    <span>Aplikasi Rapor Kurnas SMA</span>
                </h1>
                <p class="text-sm sm:text-base text-slate-300 leading-relaxed">
                    Sistem Rapor Kurikulum Nasional & Merdeka Terpadu Standar Direktorat SMA. Penilaian berbasis Tujuan Pembelajaran (TP), otomatisasi Deskripsi Capaian Kompetensi, Kokurikuler (P5 / Profil Lulusan), Kelengkapan Wali Kelas, serta Cetak Rapor Resmi & Transkrip Ijazah mandiri tanpa ketergantungan Dapodik.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-3 shrink-0">
                @if($canManage)
                    <form action="{{ route('rapor_kurnas.toggle_lock') }}" method="POST">
                        @csrf
                        <button type="submit" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl font-bold text-xs sm:text-sm shadow-lg transition cursor-pointer {{ $setting->is_locked ? 'bg-emerald-600 hover:bg-emerald-500 text-white' : 'bg-rose-600 hover:bg-rose-500 text-white' }}">
                            @if($setting->is_locked)
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 11V7a4 4 0 118 0m-4 8v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2z"/>
                                </svg>
                                <span>Buka Kunci Input Nilai</span>
                            @else
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                                </svg>
                                <span>Kunci / Tutup Input Nilai</span>
                            @endif
                        </button>
                    </form>

                    <a href="{{ route('rapor_kurnas.settings') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 border border-slate-700 text-white font-bold text-xs sm:text-sm shadow-md transition">
                        <span>⚙️ Pengaturan</span>
                    </a>
                @endif

                @if($canManage || $isHomeroom)
                    <a href="{{ route('rapor_kurnas.print_hub') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white font-bold text-xs sm:text-sm shadow-lg shadow-indigo-600/30 transition">
                        <span>🖨️ Cetak Rapor</span>
                    </a>
                @endif
            </div>
        </div>
    </div>

    <!-- Statistik Utama Sesuai Peran Pengguna -->
    @if($canManage)
        <!-- Baris 1: 6 Kartu Rekap Data (1:1 e-Rapor SMA Versi 2025.1) + Panel Kontrol & Info Aplikasi -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 sm:gap-5">
            <div class="lg:col-span-8 bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-2xl p-5 shadow-xs space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-3">
                    <h2 class="text-sm font-black uppercase tracking-wider text-slate-800 dark:text-white flex items-center gap-2">
                        <span>📊</span>
                        <span>Rekap Data Aplikasi e-Rapor</span>
                    </h2>
                    <span class="text-[11px] font-bold text-indigo-600 dark:text-indigo-400">
                        {{ $schoolIdentity->name ?? 'SMAN 1 LENGKONG' }} &bull; Semester {{ $academicYear->name ?? '2025/2026' }} {{ $setting->semester == '1' ? 'Ganjil' : 'Genap' }}
                    </span>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                    <a href="{{ route('rapor_kurnas.users') }}" class="rounded-2xl p-4 bg-gradient-to-br from-violet-600 to-indigo-700 text-white shadow-sm hover:opacity-95 transition flex items-center justify-between">
                        <div>
                            <p class="text-[11px] font-semibold text-white/80">Pengguna</p>
                            <p class="text-2xl font-black mt-0.5">{{ number_format($totalUsers ?? 0) }}</p>
                        </div>
                        <span class="text-2xl opacity-80">👥</span>
                    </a>
                    <a href="{{ route('rapor_kurnas.monitoring') }}" class="rounded-2xl p-4 bg-gradient-to-br from-emerald-500 to-teal-600 text-white shadow-sm hover:opacity-95 transition flex items-center justify-between">
                        <div>
                            <p class="text-[11px] font-semibold text-white/80">Progres Nilai</p>
                            <p class="text-2xl font-black mt-0.5">{{ $scoredPercentage }}%</p>
                        </div>
                        <span class="text-2xl opacity-80">📈</span>
                    </a>
                    <a href="{{ route('rapor_kurnas.references', ['tab' => 'guru']) }}" class="rounded-2xl p-4 bg-gradient-to-br from-rose-500 to-red-600 text-white shadow-sm hover:opacity-95 transition flex items-center justify-between">
                        <div>
                            <p class="text-[11px] font-semibold text-white/80">Guru &amp; KS</p>
                            <p class="text-2xl font-black mt-0.5">{{ number_format($totalTeachers) }}</p>
                        </div>
                        <span class="text-2xl opacity-80">👨‍🏫</span>
                    </a>
                    <a href="{{ route('rapor_kurnas.references', ['tab' => 'siswa']) }}" class="rounded-2xl p-4 bg-gradient-to-br from-fuchsia-600 to-purple-700 text-white shadow-sm hover:opacity-95 transition flex items-center justify-between">
                        <div>
                            <p class="text-[11px] font-semibold text-white/80">Siswa</p>
                            <p class="text-2xl font-black mt-0.5">{{ number_format($totalStudents) }}</p>
                        </div>
                        <span class="text-2xl opacity-80">👨‍🎓</span>
                    </a>
                    <a href="{{ route('rapor_kurnas.references', ['tab' => 'kelas']) }}" class="rounded-2xl p-4 bg-gradient-to-br from-amber-500 to-orange-600 text-white shadow-sm hover:opacity-95 transition flex items-center justify-between">
                        <div>
                            <p class="text-[11px] font-semibold text-white/80">Rombel</p>
                            <p class="text-2xl font-black mt-0.5">{{ number_format($totalClasses) }}</p>
                        </div>
                        <span class="text-2xl opacity-80">🏛️</span>
                    </a>
                    <a href="{{ route('rapor_kurnas.references', ['tab' => 'pembelajaran']) }}" class="rounded-2xl p-4 bg-gradient-to-br from-sky-500 to-blue-600 text-white shadow-sm hover:opacity-95 transition flex items-center justify-between">
                        <div>
                            <p class="text-[11px] font-semibold text-white/80">Pembelajaran</p>
                            <p class="text-2xl font-black mt-0.5">{{ number_format($totalCourseClasses) }}</p>
                        </div>
                        <span class="text-2xl opacity-80">📚</span>
                    </a>
                </div>
            </div>

            <!-- Panel Kontrol & Status Input Guru/Wali + Referensi Singkat -->
            <div class="lg:col-span-4 bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-2xl p-5 shadow-xs flex flex-col justify-between gap-4">
                <div class="space-y-3">
                    <div class="p-4 rounded-2xl {{ $setting->is_locked ? 'bg-rose-600' : 'bg-indigo-600' }} text-white space-y-2.5">
                        <div class="text-xs font-extrabold flex items-center gap-2">
                            <span>{{ $setting->is_locked ? '🔒' : '🔓' }}</span>
                            <span>Input Nilai Oleh Guru dan Wali {{ $setting->is_locked ? 'ditutup' : 'dibuka' }}</span>
                        </div>
                        <form action="{{ route('rapor_kurnas.toggle_lock') }}" method="POST">
                            @csrf
                            <button type="submit" class="px-3.5 py-1.5 rounded-lg text-[11px] font-black shadow-xs transition cursor-pointer {{ $setting->is_locked ? 'bg-emerald-500 hover:bg-emerald-400 text-white' : 'bg-rose-600 hover:bg-rose-500 text-white border border-white/25' }}">
                                {{ $setting->is_locked ? '⇄ Buka Input Nilai' : '⇄ Tutup Input Nilai' }}
                            </button>
                        </form>
                    </div>

                    <div class="grid grid-cols-2 gap-2.5 text-xs">
                        <a href="{{ route('rapor_kurnas.references', ['tab' => 'mapel']) }}" class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/60 dark:border-slate-700/60 hover:border-indigo-400 transition">
                            <div class="text-[10px] text-slate-500 dark:text-slate-400 font-semibold">Mapel Aktif</div>
                            <div class="text-lg font-black text-slate-800 dark:text-white">{{ number_format($totalSubjects) }}</div>
                        </a>
                        <a href="{{ route('rapor_kurnas.references', ['tab' => 'ekskul']) }}" class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/60 dark:border-slate-700/60 hover:border-indigo-400 transition">
                            <div class="text-[10px] text-slate-500 dark:text-slate-400 font-semibold">Ekstrakurikuler</div>
                            <div class="text-lg font-black text-slate-800 dark:text-white">{{ number_format($totalExtracurriculars) }}</div>
                        </a>
                        <a href="{{ route('rapor_kurnas.cocurricular', ['tab' => 'themes']) }}" class="p-3 rounded-xl bg-purple-50/70 dark:bg-purple-950/30 border border-purple-200/60 dark:border-purple-800/40 hover:border-purple-400 transition col-span-2 flex items-center justify-between">
                            <div>
                                <div class="text-[10px] text-purple-700 dark:text-purple-300 font-semibold">Data Kokurikuler (Tema &amp; Kelompok) &bull; Walas {{ $completedHomeroomsCount }}/{{ $totalClasses }}</div>
                                <div class="text-base font-black text-purple-900 dark:text-white">{{ number_format($totalCocurricularProjects) }} Kegiatan Aktif</div>
                            </div>
                            <span class="text-xl">🌟</span>
                        </a>
                    </div>

                    <div class="p-3 rounded-xl {{ $setting->is_published_to_students ? 'bg-emerald-50 dark:bg-emerald-950/30 border-emerald-200 dark:border-emerald-800' : 'bg-amber-50/70 dark:bg-amber-950/30 border-amber-200/80 dark:border-amber-800' }} border space-y-2">
                        <div class="text-[11px] flex items-center justify-between gap-2">
                            <div>
                                <div class="font-bold text-slate-800 dark:text-white">Tampilkan Rapor ke Siswa &amp; Portal Ortu</div>
                                <div class="text-slate-500 dark:text-slate-400">
                                    {{ $setting->is_published_to_students ? 'Saat ini: Ditampilkan ke Siswa & Orang Tua (Login / Tanpa Login)' : 'Saat ini: Jangan Tampilkan (Disembunyikan dari Siswa & Orang Tua)' }}
                                </div>
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-1.5">
                            <form action="{{ route('rapor_kurnas.toggle_publish') }}" method="POST">
                                @csrf
                                <input type="hidden" name="published" value="1">
                                <button type="submit" class="w-full px-2.5 py-1.5 rounded-lg text-[10px] font-black transition cursor-pointer {{ $setting->is_published_to_students ? 'bg-emerald-600 text-white shadow-xs' : 'bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700 hover:bg-emerald-50' }}">
                                    👁️ Tampilkan
                                </button>
                            </form>
                            <form action="{{ route('rapor_kurnas.toggle_publish') }}" method="POST">
                                @csrf
                                <input type="hidden" name="published" value="0">
                                <button type="submit" class="w-full px-2.5 py-1.5 rounded-lg text-[10px] font-black transition cursor-pointer {{ ! $setting->is_published_to_students ? 'bg-rose-600 text-white shadow-xs' : 'bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700 hover:bg-rose-50' }}">
                                    🙈 Jangan Tampilkan
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                <form action="{{ route('rapor_kurnas.references.sync_master') }}" method="POST" class="pt-2 border-t border-slate-100 dark:border-slate-800">
                    @csrf
                    <input type="hidden" name="target" value="all">
                    <button type="submit" class="w-full py-2.5 px-3 rounded-xl bg-slate-800 dark:bg-indigo-600 hover:bg-slate-900 dark:hover:bg-indigo-700 text-white text-xs font-bold transition cursor-pointer">
                        🔄 Sinkronkan Semua dari Master Data SIS-SMA1LE
                    </button>
                </form>
            </div>
        </div>

        <!-- Baris 2: Tabel Status Kerja Administrator 20 Langkah (Standar e-Rapor SMA Versi 2025.1) -->
        <div class="bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-2xl p-5 shadow-xs space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-black uppercase tracking-wider text-slate-800 dark:text-white flex items-center gap-2">
                        <span>✅</span>
                        <span>Status Kerja Administrator Rapor (Standar e-Rapor SMA 2025.1)</span>
                    </h2>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                        Seluruh referensi guru, siswa, rombel, jadwal, dan logo terhubung langsung dengan Master Data SIS-SMA1LE tanpa perlu server Dapodik terpisah.
                    </p>
                </div>
                <span class="px-3 py-1 rounded-full text-xs font-black bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-800">
                    {{ $adminWorkflowCompleted }} / {{ count($adminWorkflowSteps) }} Item Selesai ({{ number_format($adminWorkflowPercentage, 2) }}%)
                </span>
            </div>

            <div class="overflow-x-auto rounded-2xl border border-slate-200/80 dark:border-slate-800">
                <table class="w-full text-left text-xs">
                    <thead class="bg-indigo-600 text-white font-bold text-[11px] uppercase tracking-wider">
                        <tr>
                            <th class="py-2.5 px-3 w-12 text-center">No</th>
                            <th class="py-2.5 px-3">Jenis Kegiatan Admin</th>
                            <th class="py-2.5 px-3 w-44 text-center">Status Pekerjaan</th>
                            <th class="py-2.5 px-3 w-44">Progress</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach($adminWorkflowSteps as $step)
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40 transition">
                                <td class="py-2 px-3 text-center font-mono text-slate-500">{{ $step['no'] }}</td>
                                <td class="py-2 px-3">
                                    <a href="{{ $step['route'] }}" class="font-semibold text-slate-800 dark:text-slate-200 hover:text-indigo-600 dark:hover:text-indigo-400 transition">
                                        {{ $step['title'] }}
                                    </a>
                                </td>
                                <td class="py-2 px-3 text-center">
                                    @if($step['done'])
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-md bg-emerald-600 text-white font-bold text-[10px]">
                                            ✓ Sudah dikerjakan
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-md bg-rose-600 text-white font-bold text-[10px]">
                                            ✕ Belum dikerjakan
                                        </span>
                                    @endif
                                </td>
                                <td class="py-2 px-3">
                                    <div class="w-full bg-slate-100 dark:bg-slate-800 rounded-full h-4 overflow-hidden relative border border-slate-200/60 dark:border-slate-700">
                                        @if($step['progress'] > 0)
                                            <div class="h-full rounded-full flex items-center justify-center text-[10px] font-black text-white {{ $step['progress'] >= 100 ? 'bg-emerald-600' : 'bg-amber-500' }}" style="width: {{ max(15, $step['progress']) }}%">
                                                {{ $step['progress'] }}%
                                            </div>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="space-y-1.5 pt-1">
                <div class="text-xs font-bold text-slate-600 dark:text-slate-300">
                    Progres Kerja Utama Administrator : {{ number_format($adminWorkflowPercentage, 2) }}%
                </div>
                <div class="w-full bg-slate-100 dark:bg-slate-800 rounded-full h-4 overflow-hidden border border-slate-200/70 dark:border-slate-700">
                    <div class="bg-indigo-600 h-full rounded-full text-[10px] font-black text-white flex items-center justify-center transition-all" style="width: {{ max(8, $adminWorkflowPercentage) }}%">
                        {{ number_format($adminWorkflowPercentage, 2) }}%
                    </div>
                </div>
            </div>
        </div>
    @elseif($isCounselor)
        <!-- Matriks 4 Kartu Guru BK / Konselor -->
        <div class="grid grid-cols-1 xs:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 xl:gap-6">
            <div class="bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-2xl p-4 sm:p-5 shadow-xs">
                <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Total Siswa Terdaftar</p>
                <p class="text-2xl font-black text-slate-800 dark:text-white mt-1">{{ number_format($totalStudents) }}</p>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-3">Target Pantauan BK</p>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-2xl p-4 sm:p-5 shadow-xs">
                <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Rombongan Belajar</p>
                <p class="text-2xl font-black text-indigo-600 dark:text-indigo-400 mt-1">{{ $totalClasses }} Rombel</p>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-3">Kelas X, XI, XII</p>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-2xl p-4 sm:p-5 shadow-xs">
                <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Tracker SNBP Siswa</p>
                <p class="text-2xl font-black text-purple-600 dark:text-purple-400 mt-1">Multi-Semester</p>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-3">Grafik Nilai Semester 1-6</p>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-2xl p-4 sm:p-5 shadow-xs">
                <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Buku Induk & Transkrip</p>
                <p class="text-2xl font-black text-emerald-600 dark:text-emerald-400 mt-1">Siap Akses</p>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-3">Riwayat Lengkap Belajar</p>
            </div>
        </div>
    @else
        <!-- Matriks 4 Kartu Guru Mata Pelajaran / Wali Kelas -->
        <div class="grid grid-cols-1 xs:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 xl:gap-6">
            <!-- 1. Rombel yang Diampu -->
            <div class="bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-2xl p-4 sm:p-5 shadow-xs">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Kelas yang Anda Ampu</p>
                        <p class="text-2xl font-black text-indigo-600 dark:text-indigo-400 mt-1">{{ $myTotalCourses }} Kelas</p>
                    </div>
                    <div class="w-12 h-12 rounded-2xl bg-indigo-50 dark:bg-indigo-950/50 flex items-center justify-center text-indigo-600 dark:text-indigo-400 text-xl">
                        📚
                    </div>
                </div>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-3 flex items-center gap-1">
                    <span>Semester Ini</span>
                </p>
            </div>

            <!-- 2. Progres Nilai Mapel Anda -->
            <div class="bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-2xl p-4 sm:p-5 shadow-xs">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Progres Nilai Anda</p>
                        <p class="text-2xl font-black text-emerald-600 dark:text-emerald-400 mt-1">{{ $myScoredPercentage }}%</p>
                    </div>
                    <div class="w-12 h-12 rounded-2xl bg-emerald-50 dark:bg-emerald-950/50 flex items-center justify-center text-emerald-600 dark:text-emerald-400 text-xl">
                        📝
                    </div>
                </div>
                <div class="w-full bg-slate-100 dark:bg-slate-800 rounded-full h-1.5 mt-3 overflow-hidden">
                    <div class="bg-emerald-500 h-1.5 rounded-full" style="width: {{ $myScoredPercentage }}%"></div>
                </div>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">
                    {{ $myScoredCount }} dari {{ $myTotalCourses }} kelas mapel terisi
                </p>
            </div>

            <!-- 3. Kelas Binaan Wali Kelas -->
            <div class="bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-2xl p-4 sm:p-5 shadow-xs">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Kelas Binaan</p>
                        <p class="text-lg font-black text-slate-800 dark:text-white mt-1 truncate">
                            {{ $myHomeroomClass ? $myHomeroomClass->name : 'Bukan Walas' }}
                        </p>
                    </div>
                    <div class="w-12 h-12 rounded-2xl bg-amber-50 dark:bg-amber-950/50 flex items-center justify-center text-amber-600 dark:text-amber-400 text-xl">
                        🌟
                    </div>
                </div>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-3 flex items-center gap-1">
                    <span>{{ $myHomeroomClass ? 'Wali Kelas Resmi' : 'Guru Mata Pelajaran' }}</span>
                </p>
            </div>

            <!-- 4. Status Akses Pengisian -->
            <div class="bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-2xl p-4 sm:p-5 shadow-xs">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Status Periode</p>
                        <p class="text-lg font-black {{ $setting->is_locked ? 'text-rose-600' : 'text-emerald-600' }} mt-1">
                            {{ $setting->is_locked ? 'Terkunci' : 'Dibuka' }}
                        </p>
                    </div>
                    <div class="w-12 h-12 rounded-2xl bg-slate-100 dark:bg-slate-800 flex items-center justify-center text-xl">
                        {{ $setting->is_locked ? '🔒' : '🔓' }}
                    </div>
                </div>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-3 flex items-center gap-1">
                    <span>{{ $setting->is_locked ? 'Menunggu Tim Kurikulum' : 'Bisa Mengisi Nilai Rapor' }}</span>
                </p>
            </div>
        </div>

        @if(! empty($teacherWorkflowSteps))
            <div class="bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-2xl p-5 shadow-xs space-y-3">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-sm font-black uppercase tracking-wider text-slate-800 dark:text-white flex items-center gap-2">
                            <span>✅</span>
                            <span>Status Kerja Guru &amp; Wali Kelas (Standar e-Rapor SMA 2025.1)</span>
                        </h2>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">Checklist tugas penilaian yang disesuaikan dengan peran mengajar dan kelas binaan Anda.</p>
                    </div>
                </div>
                <div class="overflow-x-auto rounded-2xl border border-slate-200/80 dark:border-slate-800">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-indigo-600 text-white font-bold text-[11px] uppercase tracking-wider">
                            <tr>
                                <th class="py-2 px-3 w-12 text-center">No</th>
                                <th class="py-2 px-3">Jenis Kegiatan</th>
                                <th class="py-2 px-3 w-40 text-center">Status</th>
                                <th class="py-2 px-3 w-40">Progress</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach($teacherWorkflowSteps as $idxStep => $tStep)
                                <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40 transition">
                                    <td class="py-2 px-3 text-center font-mono text-slate-500">{{ $idxStep + 1 }}</td>
                                    <td class="py-2 px-3">
                                        <a href="{{ $tStep['route'] }}" class="font-semibold text-slate-800 dark:text-slate-200 hover:text-indigo-600 transition">{{ $tStep['title'] }}</a>
                                    </td>
                                    <td class="py-2 px-3 text-center">
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-md {{ $tStep['done'] ? 'bg-emerald-600' : 'bg-amber-500' }} text-white font-bold text-[10px]">
                                            {{ $tStep['done'] ? '✓ Sudah dikerjakan' : '⏳ Belum selesai' }}
                                        </span>
                                    </td>
                                    <td class="py-2 px-3">
                                        <div class="w-full bg-slate-100 dark:bg-slate-800 rounded-full h-4 overflow-hidden border border-slate-200/60 dark:border-slate-700">
                                            @if($tStep['progress'] > 0)
                                                <div class="h-full rounded-full flex items-center justify-center text-[10px] font-black text-white {{ $tStep['progress'] >= 100 ? 'bg-emerald-600' : 'bg-indigo-500' }}" style="width: {{ max(18, $tStep['progress']) }}%">
                                                    {{ $tStep['progress'] }}%
                                                </div>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    @endif

    <!-- Quick Access Hub Disesuaikan Kapasitas Peran -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        @if($isCounselor)
            <!-- Kartu BK 1: Perkembangan Nilai & SNBP Tracker -->
            <div class="bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-2xl p-6 shadow-xs flex flex-col justify-between">
                <div class="space-y-3">
                    <div class="w-10 h-10 rounded-xl bg-purple-50 dark:bg-purple-950/60 text-purple-600 dark:text-purple-400 flex items-center justify-center text-xl">
                        📉
                    </div>
                    <h2 class="text-lg font-bold text-slate-800 dark:text-white">Perkembangan Nilai & SNBP</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                        Lacak grafik nilai rata-rata siswa semester 1 hingga semester 6, peringkat paralel siswa di angkatan, serta penentuan kuota siswa eligible SNBP (40% Akreditasi A).
                    </p>
                </div>
                <div class="mt-6 pt-4 border-t border-slate-100 dark:border-slate-800">
                    <a href="{{ route('rapor_kurnas.growth') }}" class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-purple-600 hover:bg-purple-700 text-white text-xs font-bold transition">
                        <span>Buka Perkembangan SNBP</span>
                        <span>→</span>
                    </a>
                </div>
            </div>

            <!-- Kartu BK 2: Buku Induk & Leger -->
            <div class="bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-2xl p-6 shadow-xs flex flex-col justify-between">
                <div class="space-y-3">
                    <div class="w-10 h-10 rounded-xl bg-blue-50 dark:bg-blue-950/60 text-blue-600 dark:text-blue-400 flex items-center justify-center text-xl">
                        📜
                    </div>
                    <h2 class="text-lg font-bold text-slate-800 dark:text-white">Buku Induk & Rekam Jejak</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                        Akses rekam jejak akademik, ketidakhadiran kumulatif, serta catatan ekstrakurikuler peserta didik untuk keperluan konseling dan rekomendasi penjurusan.
                    </p>
                </div>
                <div class="mt-6 pt-4 border-t border-slate-100 dark:border-slate-800">
                    <a href="{{ route('rapor_kurnas.transcripts') }}" class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold transition">
                        <span>Buka Buku Induk & Leger</span>
                        <span>→</span>
                    </a>
                </div>
            </div>

            <!-- Kartu BK 3: Status Penilaian Live -->
            <div class="bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-2xl p-6 shadow-xs flex flex-col justify-between">
                <div class="space-y-3">
                    <div class="w-10 h-10 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400 flex items-center justify-center text-xl">
                        📈
                    </div>
                    <h2 class="text-lg font-bold text-slate-800 dark:text-white">Live Monitoring Penilaian</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                        Pantau progres kelengkapan nilai mata pelajaran dari seluruh guru untuk memastikan tidak ada siswa binaan yang tertinggal dalam penilaian rapor.
                    </p>
                </div>
                <div class="mt-6 pt-4 border-t border-slate-100 dark:border-slate-800">
                    <a href="{{ route('rapor_kurnas.monitoring') }}" class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition">
                        <span>Pantau Status Penilaian</span>
                        <span>→</span>
                    </a>
                </div>
            </div>
        @else
            <!-- Kartu 1: Input Nilai Mapel Saya -->
            <div class="bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-2xl p-6 shadow-xs flex flex-col justify-between">
                <div class="space-y-3">
                    <div class="w-10 h-10 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 flex items-center justify-center text-xl">
                        📝
                    </div>
                    <h2 class="text-lg font-bold text-slate-800 dark:text-white">Input Nilai Guru Mapel</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                        Input nilai akhir skala 0-100, pilih ketercapaian Tujuan Pembelajaran (TP optimal & TP perlu peningkatan), dan generate deskripsi capaian otomatis.
                    </p>
                    @if(!empty($myCourseClasses) && count($myCourseClasses) > 0)
                        <div class="pt-2">
                            <p class="text-[11px] font-semibold text-slate-400 mb-1">Mata Pelajaran Anda ({{ count($myCourseClasses) }}):</p>
                            <div class="flex flex-wrap gap-1">
                                @foreach($myCourseClasses->take(3) as $cc)
                                    <span class="text-[10px] bg-indigo-50 dark:bg-indigo-950/50 text-indigo-700 dark:text-indigo-300 px-2 py-0.5 rounded border border-indigo-200 dark:border-indigo-800">
                                        {{ $cc->subject->name ?? 'Mapel' }} ({{ $cc->schoolClass->name ?? '' }})
                                    </span>
                                @endforeach
                                @if(count($myCourseClasses) > 3)
                                    <span class="text-[10px] text-slate-400">+{{ count($myCourseClasses) - 3 }} lainnya</span>
                                @endif
                            </div>
                        </div>
                    @endif
                </div>
                <div class="mt-6 pt-4 border-t border-slate-100 dark:border-slate-800">
                    <a href="{{ route('rapor_kurnas.scores') }}" class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold transition">
                        <span>Buka Input Nilai Mapel</span>
                        <span>→</span>
                    </a>
                </div>
            </div>

            <!-- Kartu 2: Wali Kelas / TP Mapel -->
            @if($isHomeroom)
                <div class="bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-2xl p-6 shadow-xs flex flex-col justify-between">
                    <div class="space-y-3">
                        <div class="w-10 h-10 rounded-xl bg-blue-50 dark:bg-blue-950/60 text-blue-600 dark:text-blue-400 flex items-center justify-center text-xl">
                            📋
                        </div>
                        <h2 class="text-lg font-bold text-slate-800 dark:text-white">Kelengkapan Wali Kelas</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                            Rekap ketidakhadiran (bisa ditarik otomatis 1-klik dari Presensi Harian), input catatan wali kelas, dan tentukan status kenaikan kelas / kelulusan.
                        </p>
                        @if($myHomeroomClass)
                            <div class="p-2.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-300 text-xs font-semibold flex items-center gap-2">
                                <span>🌟</span>
                                <span>Kelas Binaan: <strong>{{ $myHomeroomClass->name }}</strong></span>
                            </div>
                        @endif
                    </div>
                    <div class="mt-6 pt-4 border-t border-slate-100 dark:border-slate-800">
                        <a href="{{ route('rapor_kurnas.homeroom') }}" class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold transition">
                            <span>Buka Menu Wali Kelas</span>
                            <span>→</span>
                        </a>
                    </div>
                </div>
            @else
                <div class="bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-2xl p-6 shadow-xs flex flex-col justify-between">
                    <div class="space-y-3">
                        <div class="w-10 h-10 rounded-xl bg-cyan-50 dark:bg-cyan-950/60 text-cyan-600 dark:text-cyan-400 flex items-center justify-center text-xl">
                            🎯
                        </div>
                        <h2 class="text-lg font-bold text-slate-800 dark:text-white">Tujuan Pembelajaran (TP)</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                            Kelola bank Tujuan Pembelajaran untuk mata pelajaran yang Anda ampu pada Fase E (Kelas X) atau Fase F (Kelas XI & XII) sesuai kaidah e-Rapor 2025.
                        </p>
                    </div>
                    <div class="mt-6 pt-4 border-t border-slate-100 dark:border-slate-800">
                        <a href="{{ route('rapor_kurnas.learning_goals') }}" class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-bold transition">
                            <span>Kelola Tujuan Pembelajaran</span>
                            <span>→</span>
                        </a>
                    </div>
                </div>
            @endif

            <!-- Kartu 3: Cetak Rapor Resmi & Leger (Hanya Admin / Wali Kelas) -->
            @if($canManage || $isHomeroom)
                <div class="bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-2xl p-6 shadow-xs flex flex-col justify-between">
                    <div class="space-y-3">
                        <div class="w-10 h-10 rounded-xl bg-amber-50 dark:bg-amber-950/60 text-amber-600 dark:text-amber-400 flex items-center justify-center text-xl">
                            🖨️
                        </div>
                        <h2 class="text-lg font-bold text-slate-800 dark:text-white">Pusat Cetak & Leger Nilai</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                            Cetak Sampul, Data Peserta Didik, Rapor Akademik &amp; Kokurikuler, serta Unduh Leger Nilai Kelas format standar dinas Kemendikdasmen.
                        </p>
                        @if($canAssessCocurricular ?? false)
                            <div class="text-[11px] text-purple-800 dark:text-purple-200 bg-purple-50 dark:bg-purple-950/40 p-2.5 rounded-xl border border-purple-200/70 dark:border-purple-800 flex items-center justify-between gap-2">
                                <span>🌟 Penilaian Kokurikuler ({{ $myCocurricularProjectsCount ?? 0 }} kegiatan)</span>
                                <a href="{{ route('rapor_kurnas.cocurricular') }}" class="font-bold text-purple-700 dark:text-purple-300 underline shrink-0">Isi Nilai →</a>
                            </div>
                        @else
                            <div class="text-[11px] text-slate-500 dark:text-slate-400 bg-slate-50 dark:bg-slate-800/50 p-2.5 rounded-xl border border-slate-200/60 dark:border-slate-700">
                                Format dinas: Tanda tangan Kepala Sekolah di posisi <strong>KIRI</strong>, Wali Kelas di posisi <strong>KANAN</strong>.
                            </div>
                        @endif
                    </div>
                    <div class="mt-6 pt-4 border-t border-slate-100 dark:border-slate-800">
                        <a href="{{ route('rapor_kurnas.print_hub') }}" class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 font-bold text-xs transition">
                            <span>Buka Pusat Cetak Rapor</span>
                            <span>→</span>
                        </a>
                    </div>
                </div>
            @elseif($canAssessCocurricular ?? false)
                <!-- Kartu 3: Penilaian Kokurikuler (Wali Kelas / Koordinator) -->
                <div class="bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-2xl p-6 shadow-xs flex flex-col justify-between">
                    <div class="space-y-3">
                        <div class="w-10 h-10 rounded-xl bg-purple-50 dark:bg-purple-950/60 text-purple-600 dark:text-purple-400 flex items-center justify-center text-xl">
                            🌟
                        </div>
                        <h2 class="text-lg font-bold text-slate-800 dark:text-white">Penilaian Kokurikuler ({{ $setting->usesKokurikuler2025() ? 'PPA 2025' : 'P5' }})</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                            Input capaian 8 Dimensi Profil Lulusan (Berkembang / Cakap / Mahir) &amp; deskripsi kegiatan kokurikuler siswa kelas binaan oleh Wali Kelas / Koordinator.
                        </p>
                    </div>
                    <div class="mt-6 pt-4 border-t border-slate-100 dark:border-slate-800">
                        <a href="{{ route('rapor_kurnas.cocurricular') }}" class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-purple-600 hover:bg-purple-700 text-white font-bold text-xs transition">
                            <span>Buka Penilaian Kokurikuler</span>
                            <span>→</span>
                        </a>
                    </div>
                </div>
            @elseif($coachesExtracurricular ?? false)
                <!-- Kartu 3 untuk Guru Pembina Ekstrakurikuler -->
                <div class="bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-2xl p-6 shadow-xs flex flex-col justify-between">
                    <div class="space-y-3">
                        <div class="w-10 h-10 rounded-xl bg-amber-50 dark:bg-amber-950/60 text-amber-600 dark:text-amber-400 flex items-center justify-center text-xl">
                            🏆
                        </div>
                        <h2 class="text-lg font-bold text-slate-800 dark:text-white">Penilaian Ekstrakurikuler</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                            Input predikat dan deskripsi keaktifan anggota pada {{ $myExtraCount ?? 0 }} ekstrakurikuler yang Anda bina ({{ $myExtraMembersCount ?? 0 }} anggota).
                        </p>
                    </div>
                    <div class="mt-6 pt-4 border-t border-slate-100 dark:border-slate-800">
                        <a href="{{ route('rapor_kurnas.extracurriculars') }}" class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 font-bold text-xs transition">
                            <span>Isi Nilai Ekstrakurikuler</span>
                            <span>→</span>
                        </a>
                    </div>
                </div>
            @else
                <!-- Kartu 3 untuk Guru Mapel / Pembina Ekskul -->
                <div class="bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-2xl p-6 shadow-xs flex flex-col justify-between">
                    <div class="space-y-3">
                        <div class="w-10 h-10 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400 flex items-center justify-center text-xl">
                            ✅
                        </div>
                        <h2 class="text-lg font-bold text-slate-800 dark:text-white">Nilai Tersimpan &amp; Ekskul</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                            Periksa kembali nilai dan deskripsi rapor yang telah Anda simpan atau kelola nilai ekstrakurikuler sesuai binaan Anda.
                        </p>
                    </div>
                    <div class="mt-6 pt-4 border-t border-slate-100 dark:border-slate-800">
                        <a href="{{ route('rapor_kurnas.saved_scores') }}" class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs transition">
                            <span>Cek Nilai Tersimpan</span>
                            <span>→</span>
                        </a>
                    </div>
                </div>
            @endif
        @endif
    </div>

    <!-- Alur Kerja e-Rapor Kurnas SMA (Berdasarkan Buku Panduan Resmi 2025) -->
    <div class="bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-2xl p-6 shadow-xs">
        <h2 class="text-base font-bold text-slate-800 dark:text-white mb-4 flex items-center gap-2">
            <span>📖</span>
            <span>Alur Pelaksanaan Rapor Kurikulum Nasional (Panduan Resmi 2025)</span>
        </h2>

        <div class="grid grid-cols-1 md:grid-cols-5 gap-4 text-xs">
            <!-- Langkah 1 -->
            <a href="{{ route('rapor_kurnas.learning_goals') }}" class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/60 dark:border-slate-700/60 space-y-2 hover:border-indigo-500 hover:shadow-xs transition block group">
                <div class="w-6 h-6 rounded-full bg-indigo-600 text-white font-black flex items-center justify-center text-[11px] group-hover:scale-110 transition">1</div>
                <p class="font-bold text-slate-800 dark:text-white group-hover:text-indigo-600 transition">Tujuan Pembelajaran</p>
                <p class="text-slate-500 dark:text-slate-400 text-[11px]">
                    Guru menyusun TP per fase (E/F) dengan format huruf kecil tanpa frasa "siswa dapat".
                </p>
            </a>

            <!-- Langkah 2 -->
            <a href="{{ route('rapor_kurnas.scores') }}" class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/60 dark:border-slate-700/60 space-y-2 hover:border-indigo-500 hover:shadow-xs transition block group">
                <div class="w-6 h-6 rounded-full bg-indigo-600 text-white font-black flex items-center justify-center text-[11px] group-hover:scale-110 transition">2</div>
                <p class="font-bold text-slate-800 dark:text-white group-hover:text-indigo-600 transition">Penilaian & Deskripsi</p>
                <p class="text-slate-500 dark:text-slate-400 text-[11px]">
                    Input nilai akhir angka (0-100), centang TP optimal & minimal, lalu generate deskripsi capaian.
                </p>
            </a>

            <!-- Langkah 3 -->
            <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/60 dark:border-slate-700/60 space-y-2">
                <div class="w-6 h-6 rounded-full bg-indigo-600 text-white font-black flex items-center justify-center text-[11px]">3</div>
                <p class="font-bold text-slate-800 dark:text-white">Ekskul & Kokurikuler</p>
                <p class="text-slate-500 dark:text-slate-400 text-[11px]">
                    Admin &amp; Wakasek Kurikulum mengatur Tema/Kegiatan Kokurikuler; Wali Kelas menilai Kokurikuler; Pembina Ekskul menilai Ekskul.
                </p>
            </div>

            <!-- Langkah 4 -->
            <a href="{{ route('rapor_kurnas.homeroom') }}" class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/60 dark:border-slate-700/60 space-y-2 hover:border-indigo-500 hover:shadow-xs transition block group">
                <div class="w-6 h-6 rounded-full bg-indigo-600 text-white font-black flex items-center justify-center text-[11px] group-hover:scale-110 transition">4</div>
                <p class="font-bold text-slate-800 dark:text-white group-hover:text-indigo-600 transition">Rekapitulasi Walas</p>
                <p class="text-slate-500 dark:text-slate-400 text-[11px]">
                    Wali kelas menarik absensi otomatis, memberi catatan motivasi, dan menentukan kenaikan kelas.
                </p>
            </a>

            <!-- Langkah 5 -->
            <a href="{{ route('rapor_kurnas.print_hub') }}" class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/60 dark:border-slate-700/60 space-y-2 hover:border-indigo-500 hover:shadow-xs transition block group">
                <div class="w-6 h-6 rounded-full bg-indigo-600 text-white font-black flex items-center justify-center text-[11px] group-hover:scale-110 transition">5</div>
                <p class="font-bold text-slate-800 dark:text-white group-hover:text-indigo-600 transition">Cetak Rapor & Leger</p>
                <p class="text-slate-500 dark:text-slate-400 text-[11px]">
                    Unduh dan cetak buku rapor lengkap, transkrip ijazah, dan lembar leger nilai resmi sekolah.
                </p>
            </a>
        </div>
    </div>
</div>
@endsection
