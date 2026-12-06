@extends('layouts.app')

@section('title', 'Pusat Backup & Restore e-Rapor SMA - Kurnas')

@section('content')
<div class="space-y-6">
    <!-- Sub-Navigasi Horizontal Rapor Kurnas -->
    @include('rapor_kurnas.partials.nav')

    <!-- Flash Messages -->
    @if(session('success'))
        <div class="p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200 text-xs font-bold flex items-center gap-3">
            <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <div>
                <p>{{ session('success') }}</p>
                @if(session('sync_logs'))
                    <div class="mt-2 text-[11px] font-normal text-emerald-700 dark:text-emerald-300 max-h-32 overflow-y-auto space-y-0.5">
                        @foreach(session('sync_logs') as $logItem)
                            <div>• {{ $logItem }}</div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    @endif
    @if(session('error'))
        <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/60 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-200 text-xs font-bold flex items-center gap-3">
            <svg class="w-5 h-5 text-rose-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    <!-- Hero Header Backup & Restore -->
    <div class="relative overflow-hidden rounded-3xl bg-gradient-to-r from-slate-950 via-teal-950 to-emerald-950 border border-emerald-900/40 p-6 sm:p-8 shadow-xl text-white">
        <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
            <div>
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-semibold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 mb-3">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-ping"></span>
                    <span>Interoperabilitas e-Rapor SMA Resmi (v2025.1)</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-black tracking-tight text-white">Pusat Backup & Restore e-Rapor SMA</h1>
                <p class="text-sm text-slate-300 mt-1 max-w-2xl leading-relaxed">
                    Sinkronisasi data bolak-balik antara <strong>Rapor Kurnas SIS-SMA1LE</strong> dan aplikasi resmi <strong>e-Rapor SMA</strong> (PostgreSQL port 54945 / Web port 8239), lengkap dengan backup file <code>.xsp</code> dan <code>.sql</code>.
                </p>
            </div>

            <div class="flex items-center gap-3">
                <a href="{{ $connStatus['web_url'] }}" target="_blank" 
                   class="px-4 py-2.5 rounded-xl text-xs font-bold bg-white/10 hover:bg-white/20 border border-white/20 text-white transition flex items-center gap-2 shadow-xs">
                    <svg class="w-4 h-4 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                    <span>Buka e-Rapor SMA (Port 8239)</span>
                </a>
            </div>
        </div>
    </div>

    <!-- Status Koneksi Service Lokal e-Rapor SMA -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <!-- PostgreSQL DB Status -->
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl p-5 shadow-xs flex items-center justify-between">
            <div class="flex items-center gap-3.5">
                <div class="w-12 h-12 rounded-2xl {{ $connStatus['database_connected'] ? 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600' : 'bg-rose-50 text-rose-600' }} flex items-center justify-center font-black text-xl shadow-xs">
                    🐘
                </div>
                <div>
                    <span class="text-xs font-bold text-slate-400 uppercase tracking-wider block">Database PostgreSQL</span>
                    <h3 class="text-sm font-black text-slate-900 dark:text-white flex items-center gap-2">
                        <span>{{ $connStatus['host'] }}:{{ $connStatus['port'] }} ({{ $connStatus['database'] }})</span>
                    </h3>
                    <div class="text-[11px] text-slate-500 mt-0.5">
                        Latency: <strong class="text-slate-700 dark:text-slate-300">{{ $connStatus['database_latency_ms'] }} ms</strong>
                    </div>
                </div>
            </div>
            <div>
                @if($connStatus['database_connected'])
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-black bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800">
                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                        <span>Terhubung</span>
                    </span>
                @else
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-black bg-rose-50 text-rose-700 border border-rose-200">
                        <span>Terputus</span>
                    </span>
                @endif
            </div>
        </div>

        <!-- Web Service e-Rapor Status -->
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl p-5 shadow-xs flex items-center justify-between">
            <div class="flex items-center gap-3.5">
                <div class="w-12 h-12 rounded-2xl {{ $connStatus['web_service_online'] ? 'bg-sky-50 dark:bg-sky-950/60 text-sky-600' : 'bg-amber-50 text-amber-600' }} flex items-center justify-center font-black text-xl shadow-xs">
                    🌐
                </div>
                <div>
                    <span class="text-xs font-bold text-slate-400 uppercase tracking-wider block">Aplikasi e-Rapor SMA</span>
                    <h3 class="text-sm font-black text-slate-900 dark:text-white flex items-center gap-2">
                        <span>{{ $connStatus['web_url'] }}</span>
                    </h3>
                    <div class="text-[11px] text-slate-500 mt-0.5">
                        Apache Web Service (Port 8239)
                    </div>
                </div>
            </div>
            <div>
                @if($connStatus['web_service_online'])
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-black bg-sky-50 dark:bg-sky-950/60 text-sky-700 dark:text-sky-300 border border-sky-200 dark:border-sky-800">
                        <span class="w-2 h-2 rounded-full bg-sky-500"></span>
                        <span>Aktif Online</span>
                    </span>
                @else
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-black bg-amber-50 text-amber-700 border border-amber-200">
                        <span>Offline</span>
                    </span>
                @endif
            </div>
        </div>
    </div>

    <!-- Komparasi Jumlah Data e-Rapor SMA vs Rapor Kurnas -->
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl p-6 shadow-sm space-y-4">
        <div class="flex items-center justify-between pb-2 border-b border-slate-100 dark:border-slate-800">
            <div>
                <h2 class="text-base font-black text-slate-900 dark:text-white">Status Sinkronisasi & Komparasi Data</h2>
                <p class="text-xs text-slate-500 mt-0.5">Perbandingan jumlah data antara database e-Rapor SMA dan Rapor Kurnas</p>
            </div>
            <a href="{{ route('rapor_kurnas.backup_restore') }}" class="text-xs font-bold text-indigo-600 hover:underline flex items-center gap-1">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                <span>Perbarui Status</span>
            </a>
        </div>

        <div class="grid grid-cols-1 xs:grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2.5 sm:gap-3 text-xs">
            <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/60 dark:border-slate-700">
                <span class="text-slate-400 block font-medium">Peserta Didik</span>
                <div class="mt-1 flex items-baseline justify-between">
                    <span class="text-lg font-black text-slate-800 dark:text-white">{{ $eraporStats['tabel_siswa']['count'] ?? 0 }}</span>
                    <span class="text-[10px] font-bold text-indigo-600 dark:text-indigo-400">Kurnas: {{ $localStats['students'] }}</span>
                </div>
            </div>
            <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/60 dark:border-slate-700">
                <span class="text-slate-400 block font-medium">Guru & PTK</span>
                <div class="mt-1 flex items-baseline justify-between">
                    <span class="text-lg font-black text-slate-800 dark:text-white">{{ $eraporStats['tabel_ptk']['count'] ?? 0 }}</span>
                    <span class="text-[10px] font-bold text-indigo-600 dark:text-indigo-400">Kurnas: {{ $localStats['teachers'] }}</span>
                </div>
            </div>
            <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/60 dark:border-slate-700">
                <span class="text-slate-400 block font-medium">Rombel Kelas</span>
                <div class="mt-1 flex items-baseline justify-between">
                    <span class="text-lg font-black text-slate-800 dark:text-white">{{ $eraporStats['tabel_kelas']['count'] ?? 0 }}</span>
                    <span class="text-[10px] font-bold text-indigo-600 dark:text-indigo-400">Kurnas: {{ $localStats['classes'] }}</span>
                </div>
            </div>
            <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/60 dark:border-slate-700">
                <span class="text-slate-400 block font-medium">Mata Pelajaran</span>
                <div class="mt-1 flex items-baseline justify-between">
                    <span class="text-lg font-black text-slate-800 dark:text-white">{{ $eraporStats['tabel_mapel']['count'] ?? 0 }}</span>
                    <span class="text-[10px] font-bold text-indigo-600 dark:text-indigo-400">Kurnas: {{ $localStats['subjects'] }}</span>
                </div>
            </div>
            <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/60 dark:border-slate-700">
                <span class="text-slate-400 block font-medium">Pembelajaran</span>
                <div class="mt-1 flex items-baseline justify-between">
                    <span class="text-lg font-black text-slate-800 dark:text-white">{{ $eraporStats['tabel_pembelajaran']['count'] ?? 0 }}</span>
                    <span class="text-[10px] font-bold text-indigo-600 dark:text-indigo-400">Kurnas: {{ $localStats['courses'] }}</span>
                </div>
            </div>
            <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/60 dark:border-slate-700">
                <span class="text-slate-400 block font-medium">Nilai Akhir Rapor</span>
                <div class="mt-1 flex items-baseline justify-between">
                    <span class="text-lg font-black text-slate-800 dark:text-white">{{ $eraporStats['tabel_nilaiakhir']['count'] ?? 0 }}</span>
                    <span class="text-[10px] font-bold text-indigo-600 dark:text-indigo-400">Kurnas: {{ $localStats['scores'] }}</span>
                </div>
            </div>
        </div>
    </div>

    <!-- TIGA FITUR UTAMA BACKUP & RESTORE -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- KARTU 1: DIRECT SYNC 1-KLIK (SANGAT PRAKTIS) -->
        <div class="bg-white dark:bg-slate-900 border border-emerald-200 dark:border-emerald-800/80 rounded-3xl p-6 shadow-sm flex flex-col justify-between space-y-5">
            <div class="space-y-3">
                <div class="w-12 h-12 rounded-2xl bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 flex items-center justify-center font-black text-xl shadow-xs">
                    ⚡
                </div>
                <h3 class="text-base font-black text-slate-900 dark:text-white">Direct Sync 1-Klik</h3>
                <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed">
                    Sinkronisasi instan antar database di localhost tanpa perlu download/upload file manual.
                </p>

                <div class="space-y-2 pt-2">
                    <!-- Tombol 1: Tarik dari e-Rapor -->
                    <form action="{{ route('rapor_kurnas.backup_restore.direct_sync_from_erapor') }}" method="POST">
                        @csrf
                        <button type="submit" onclick="return confirm('Tarik seluruh data dari e-Rapor SMA (745 siswa, guru, kelas, nilai) ke Rapor Kurnas SIS-SMA1LE?')"
                                class="w-full py-2.5 px-4 rounded-xl text-xs font-bold bg-indigo-600 hover:bg-indigo-700 text-white transition flex items-center justify-center gap-2 shadow-xs">
                            <svg class="w-4 h-4 text-cyan-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                            <span>Tarik Data dari e-Rapor SMA</span>
                        </button>
                    </form>

                    <!-- Tombol 2: Kirim ke e-Rapor -->
                    <form action="{{ route('rapor_kurnas.backup_restore.direct_sync_to_erapor') }}" method="POST">
                        @csrf
                        <button type="submit" onclick="return confirm('Kirim dan perbarui data nilai akhir, absensi, dan catatan walas dari Rapor Kurnas ke database e-Rapor SMA?')"
                                class="w-full py-2.5 px-4 rounded-xl text-xs font-bold bg-emerald-600 hover:bg-emerald-700 text-white transition flex items-center justify-center gap-2 shadow-xs">
                            <svg class="w-4 h-4 text-emerald-200" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                            <span>Kirim Nilai ke e-Rapor SMA</span>
                        </button>
                    </form>
                </div>
            </div>

            <div class="pt-3 border-t border-slate-100 dark:border-slate-800 text-[11px] text-slate-500">
                Data langsung terhubung ke PostgreSQL port 54945.
            </div>
        </div>

        <!-- KARTU 2: EXPORT BACKUP RESMI (.SQL & .XSP) -->
        <div class="bg-white dark:bg-slate-900 border border-blue-200 dark:border-blue-800/80 rounded-3xl p-6 shadow-sm flex flex-col justify-between space-y-5">
            <div class="space-y-3">
                <div class="w-12 h-12 rounded-2xl bg-blue-50 dark:bg-blue-950/60 text-blue-600 flex items-center justify-center font-black text-xl shadow-xs">
                    💾
                </div>
                <h3 class="text-base font-black text-slate-900 dark:text-white">Download Backup e-Rapor</h3>
                <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed">
                    Unduh file arsip backup dalam format resmi e-Rapor SMA untuk disimpan atau dipindahkan ke server lain.
                </p>

                <div class="space-y-2 pt-2">
                    <a href="{{ route('rapor_kurnas.backup_restore.export_sql') }}" 
                       class="w-full py-2.5 px-4 rounded-xl text-xs font-bold bg-blue-600 hover:bg-blue-700 text-white transition flex items-center justify-center gap-2 shadow-xs">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                        <span>Download Backup File SQL</span>
                    </a>

                    <a href="{{ route('rapor_kurnas.backup_restore.export_xsp') }}" 
                       class="w-full py-2.5 px-4 rounded-xl text-xs font-bold bg-slate-800 hover:bg-slate-700 text-white transition flex items-center justify-center gap-2 shadow-xs">
                        <svg class="w-4 h-4 text-amber-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/></svg>
                        <span>Download Arsip File .xsp</span>
                    </a>
                </div>
            </div>

            <div class="pt-3 border-t border-slate-100 dark:border-slate-800 text-[11px] text-slate-500">
                Kompatibel dengan fitur Restore di web e-Rapor port 8239.
            </div>
        </div>

        <!-- KARTU 3: UPLOAD & RESTORE FILE BACKUP -->
        <div class="bg-white dark:bg-slate-900 border border-purple-200 dark:border-purple-800/80 rounded-3xl p-6 shadow-sm flex flex-col justify-between space-y-5">
            <div class="space-y-3">
                <div class="w-12 h-12 rounded-2xl bg-purple-50 dark:bg-purple-950/60 text-purple-600 flex items-center justify-center font-black text-xl shadow-xs">
                    📤
                </div>
                <h3 class="text-base font-black text-slate-900 dark:text-white">Upload & Restore Data</h3>
                <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed">
                    Pulihkan database dari file backup <code>.xsp</code> atau <code>.sql</code> resmi e-Rapor SMA.
                </p>

                <form action="{{ route('rapor_kurnas.backup_restore.restore_upload') }}" method="POST" enctype="multipart/form-data" class="space-y-3 pt-2">
                    @csrf
                    <div>
                        <input type="file" name="backup_file" required accept=".sql,.xsp,.zip" 
                               class="w-full text-xs p-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 file:mr-2 file:py-1 file:px-2.5 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-purple-600 file:text-white hover:file:bg-purple-700">
                        <span class="text-[10px] text-slate-400 block mt-1">Format didukung: .xsp, .sql, atau .zip (Maks 150MB)</span>
                    </div>

                    <button type="submit" onclick="return confirm('Apakah Anda yakin ingin memulihkan data dari file backup ini?')"
                            class="w-full py-2.5 px-4 rounded-xl text-xs font-bold bg-purple-600 hover:bg-purple-700 text-white transition flex items-center justify-center gap-2 shadow-xs">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                        <span>Upload dan Restore Data</span>
                    </button>
                </form>
            </div>

            <div class="pt-3 border-t border-slate-100 dark:border-slate-800 text-[11px] text-slate-500">
                Otomatis me-restore ke database dan menyinkronkan data siswa/nilai.
            </div>
        </div>

    </div>
</div>
@endsection
