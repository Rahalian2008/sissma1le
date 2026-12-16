@extends('layouts.app')

@section('title', 'Sinkronisasi Web e-Rapor SMA & Backup Restore - Kurnas')

@section('content')
<div class="space-y-6">
    @include('rapor_kurnas.partials.nav')

    @if(session('success'))
        <div class="p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200 text-xs font-bold flex items-start gap-3">
            <svg class="w-5 h-5 text-emerald-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <div class="space-y-2 flex-1">
                <p>{{ session('success') }}</p>
                @if(session('web_sync_summary'))
                    @php $s = session('web_sync_summary'); @endphp
                    <div class="grid grid-cols-2 sm:grid-cols-5 gap-2 pt-1 text-[11px] font-semibold">
                        <div class="px-2.5 py-1.5 rounded-xl bg-white/80 dark:bg-slate-900/60 border border-emerald-200/70">Siswa Cocok: <strong>{{ $s['matched_students'] ?? 0 }}</strong></div>
                        <div class="px-2.5 py-1.5 rounded-xl bg-white/80 dark:bg-slate-900/60 border border-emerald-200/70">Nilai Mapel: <strong>{{ $s['scores_synced'] ?? 0 }}</strong></div>
                        <div class="px-2.5 py-1.5 rounded-xl bg-white/80 dark:bg-slate-900/60 border border-emerald-200/70">Kokurikuler: <strong>{{ $s['cocurricular_scores_synced'] ?? 0 }}</strong></div>
                        <div class="px-2.5 py-1.5 rounded-xl bg-white/80 dark:bg-slate-900/60 border border-emerald-200/70">Ekskul: <strong>{{ $s['extracurriculars_synced'] ?? 0 }}</strong></div>
                        <div class="px-2.5 py-1.5 rounded-xl bg-white/80 dark:bg-slate-900/60 border border-emerald-200/70">Catatan Walas: <strong>{{ $s['homeroom_synced'] ?? 0 }}</strong></div>
                    </div>
                @endif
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

    <!-- Hero Header Sinkronisasi Web e-Rapor SMA -->
    <div class="relative overflow-hidden rounded-3xl bg-gradient-to-r from-slate-950 via-teal-950 to-emerald-950 border border-emerald-900/40 p-6 sm:p-8 shadow-xl text-white">
        <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
            <div>
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-semibold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 mb-3">
                    <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                    <span>Sinkronisasi Resmi Web e-Rapor SMA</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-black tracking-tight text-white">Sinkronisasi e-Rapor SMA &amp; Backup Restore</h1>
                <p class="text-sm text-slate-300 mt-1 max-w-2xl leading-relaxed">
                    Tarik langsung seluruh nilai mata pelajaran, deskripsi kompetensi, capaian kokurikuler/P5, nilai ekstrakurikuler, kehadiran, dan catatan wali kelas dari <strong>{{ $eraporWebConfig['url'] }}</strong> ke Rapor Kurnas SIS-SMA1LE tanpa menimpa Master Data sekolah.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <form action="{{ route('rapor_kurnas.backup_restore.direct_sync_from_erapor') }}" method="POST">
                    @csrf
                    <button type="submit" onclick="return confirm('Tarik seluruh data nilai mapel, kokurikuler, ekskul, dan catatan wali kelas dari {{ $eraporWebConfig['url'] }} sekarang?')"
                            class="px-4 py-2.5 rounded-xl text-xs font-black bg-emerald-500 hover:bg-emerald-400 text-slate-950 transition flex items-center gap-2 shadow-lg cursor-pointer">
                        <span>⚡ Direct Sync Semua Data Sekarang</span>
                    </button>
                </form>

                <a href="{{ $eraporWebConfig['url'] }}/login/login" target="_blank"
                   class="px-4 py-2.5 rounded-xl text-xs font-bold bg-white/10 hover:bg-white/20 border border-white/20 text-white transition flex items-center gap-2 shadow-xs">
                    <span>🌐 Buka Web e-Rapor</span>
                </a>
            </div>
        </div>
    </div>

    <!-- Ringkasan Data Aktif di Rapor Kurnas -->
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl p-6 shadow-sm space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-slate-100 dark:border-slate-800">
            <div>
                <h2 class="text-base font-black text-slate-900 dark:text-white">Statistik Data Rapor Kurnas (Sumber Master Data SIS-SMA1LE)</h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    @if($eraporWebConfig['last_synced_at'])
                        Sinkronisasi web terakhir: <strong class="text-emerald-600">{{ $eraporWebConfig['last_synced_at']->format('d M Y H:i') }}</strong>
                    @else
                        Belum pernah dilakukan penarikan data dari web e-Rapor.
                    @endif
                </p>
            </div>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-8 gap-2.5 text-xs">
            <div class="p-3 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/60 dark:border-slate-700">
                <span class="text-slate-400 block font-medium">Siswa</span>
                <span class="text-lg font-black text-slate-800 dark:text-white">{{ $localStats['students'] }}</span>
            </div>
            <div class="p-3 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/60 dark:border-slate-700">
                <span class="text-slate-400 block font-medium">Guru &amp; PTK</span>
                <span class="text-lg font-black text-slate-800 dark:text-white">{{ $localStats['teachers'] }}</span>
            </div>
            <div class="p-3 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/60 dark:border-slate-700">
                <span class="text-slate-400 block font-medium">Rombel</span>
                <span class="text-lg font-black text-slate-800 dark:text-white">{{ $localStats['classes'] }}</span>
            </div>
            <div class="p-3 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/60 dark:border-slate-700">
                <span class="text-slate-400 block font-medium">Mapel</span>
                <span class="text-lg font-black text-slate-800 dark:text-white">{{ $localStats['subjects'] }}</span>
            </div>
            <div class="p-3 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/60 dark:border-slate-700">
                <span class="text-slate-400 block font-medium">Nilai Mapel</span>
                <span class="text-lg font-black text-indigo-600 dark:text-indigo-400">{{ $localStats['scores'] }}</span>
            </div>
            <div class="p-3 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/60 dark:border-slate-700">
                <span class="text-slate-400 block font-medium">Kokurikuler</span>
                <span class="text-lg font-black text-amber-600 dark:text-amber-400">{{ $localStats['cocurricular'] }}</span>
            </div>
            <div class="p-3 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/60 dark:border-slate-700">
                <span class="text-slate-400 block font-medium">Nilai Ekstra</span>
                <span class="text-lg font-black text-emerald-600 dark:text-emerald-400">{{ $localStats['extracurriculars'] }}</span>
            </div>
            <div class="p-3 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/60 dark:border-slate-700">
                <span class="text-slate-400 block font-medium">Catatan Walas</span>
                <span class="text-lg font-black text-sky-600 dark:text-sky-400">{{ $localStats['homeroom'] }}</span>
            </div>
        </div>
    </div>

    <!-- Pengaturan Kredensial & Eksekusi Sinkronisasi Web e-Rapor -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Form Pengaturan Akun & URL e-Rapor -->
        <div class="bg-white dark:bg-slate-900 border border-indigo-200 dark:border-indigo-800/70 rounded-3xl p-6 shadow-sm space-y-4">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h3 class="text-base font-black text-slate-900 dark:text-white flex items-center gap-2">
                        <span>🔐</span>
                        <span>Konfigurasi Kredensial Web e-Rapor SMA</span>
                    </h3>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Ubah username/password di sini kapan saja apabila akun administrator pada server web e-Rapor diperbarui. Password disimpan terenkripsi.
                    </p>
                </div>
                <form action="{{ route('rapor_kurnas.backup_restore.web_test') }}" method="POST">
                    @csrf
                    <button type="submit" class="px-3 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold shadow-xs transition cursor-pointer whitespace-nowrap">
                        🔍 Tes Koneksi
                    </button>
                </form>
            </div>

            <form action="{{ route('rapor_kurnas.backup_restore.web_config') }}" method="POST" class="space-y-3 text-xs">
                @csrf
                <div>
                    <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1">URL Web e-Rapor SMA</label>
                    <input type="text" id="erapor_web_url" name="erapor_web_url" value="{{ old('erapor_web_url', $eraporWebConfig['url']) }}" required
                           class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 text-xs text-slate-800 dark:text-white"
                           placeholder="https://erapor.sissma1le.school">
                    <div class="mt-1.5 flex flex-wrap items-center gap-1.5 text-[11px]">
                        <span class="text-slate-500">Preset cepat:</span>
                        <button type="button" onclick="document.getElementById('erapor_web_url').value='https://erapor.sissma1le.school'"
                                class="px-2 py-0.5 rounded-lg bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-300 font-semibold transition cursor-pointer">
                            erapor.sissma1le.school
                        </button>
                        <button type="button" onclick="document.getElementById('erapor_web_url').value='https://erapor.sman1lengkong.school'"
                                class="px-2 py-0.5 rounded-lg bg-blue-50 hover:bg-blue-100 dark:bg-blue-900/30 dark:hover:bg-blue-900/50 text-blue-700 dark:text-blue-300 font-semibold transition cursor-pointer">
                            erapor.sman1lengkong.school
                        </button>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1">Username e-Rapor</label>
                        <input type="text" name="erapor_web_username" value="{{ old('erapor_web_username', $eraporWebConfig['username']) }}" required
                               class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 text-xs text-slate-800 dark:text-white"
                               placeholder="administrator">
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1">
                            Password Baru <span class="font-normal text-slate-400">({{ $eraporWebConfig['has_password'] ? 'terpasang' : 'belum diset' }})</span>
                        </label>
                        <input type="password" name="erapor_web_password"
                               class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 text-xs text-slate-800 dark:text-white"
                               placeholder="Kosongkan jika tidak ingin mengubah password">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1">Kode Semester Target Web</label>
                        <input type="text" name="erapor_web_semester" value="{{ old('erapor_web_semester', $eraporWebConfig['semester']) }}"
                               class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 text-xs text-slate-800 dark:text-white"
                               placeholder="auto atau misal 20242">
                        <span class="text-[10px] text-slate-400">Aktif terdeteksi: <strong>{{ $eraporWebConfig['resolved_semester'] }}</strong> (misal 20242 = 2024/2025 Genap)</span>
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1">Mode Beban Kurikulum</label>
                        <select name="erapor_web_beban" class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 text-xs text-slate-800 dark:text-white">
                            <option value="SP" {{ $eraporWebConfig['beban'] === 'SP' ? 'selected' : '' }}>SP (Satuan Pendidikan / Default)</option>
                            <option value="SKS" {{ $eraporWebConfig['beban'] === 'SKS' ? 'selected' : '' }}>SKS</option>
                        </select>
                    </div>
                </div>

                <div class="pt-1">
                    <button type="submit" class="px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-xs transition cursor-pointer">
                        💾 Simpan Konfigurasi Web e-Rapor
                    </button>
                </div>
            </form>
        </div>

        <!-- Form Tarik Data Selektif / Penuh -->
        <div class="bg-white dark:bg-slate-900 border border-emerald-200 dark:border-emerald-800/70 rounded-3xl p-6 shadow-sm space-y-4">
            <div>
                <h3 class="text-base font-black text-slate-900 dark:text-white flex items-center gap-2">
                    <span>⚡</span>
                    <span>Tarik Data Nilai dari Web e-Rapor SMA</span>
                </h3>
                <p class="text-xs text-slate-500 mt-0.5">
                    Pilih komponen data yang akan ditarik dan diselaraskan ke Rapor Kurnas. Data master guru, siswa, rombel, dan ekstra tetap merujuk ke SIS-SMA1LE.
                </p>
            </div>

            <form action="{{ route('rapor_kurnas.backup_restore.web_sync') }}" method="POST" class="space-y-3 text-xs">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1">Filter Rombel (Opsional)</label>
                        <select name="school_class_id" class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 text-xs text-slate-800 dark:text-white">
                            <option value="">-- Semua Kelas / Seluruh Siswa --</option>
                            @foreach($classes as $cls)
                                <option value="{{ $cls->id }}">{{ $cls->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1">Override Semester Web (Opsional)</label>
                        <input type="text" name="remote_semester" value="{{ $eraporWebConfig['resolved_semester'] }}"
                               class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 text-xs text-slate-800 dark:text-white">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 pt-1">
                    <label class="flex items-center gap-2 p-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 cursor-pointer">
                        <input type="checkbox" name="sync_scores" value="1" checked class="rounded text-emerald-600">
                        <span class="font-bold text-slate-700 dark:text-slate-200">Semua Nilai &amp; Deskripsi Mapel</span>
                    </label>
                    <label class="flex items-center gap-2 p-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 cursor-pointer">
                        <input type="checkbox" name="sync_cocurricular" value="1" checked class="rounded text-emerald-600">
                        <span class="font-bold text-slate-700 dark:text-slate-200">Nilai &amp; Catatan Kokurikuler / P5</span>
                    </label>
                    <label class="flex items-center gap-2 p-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 cursor-pointer">
                        <input type="checkbox" name="sync_extracurriculars" value="1" checked class="rounded text-emerald-600">
                        <span class="font-bold text-slate-700 dark:text-slate-200">Nilai &amp; Predikat Ekstrakurikuler</span>
                    </label>
                    <label class="flex items-center gap-2 p-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 cursor-pointer">
                        <input type="checkbox" name="sync_homeroom" value="1" checked class="rounded text-emerald-600">
                        <span class="font-bold text-slate-700 dark:text-slate-200">Kehadiran, Catatan Walas &amp; Kenaikan</span>
                    </label>
                </div>

                <div class="pt-2">
                    <button type="submit" onclick="return confirm('Mulai penarikan data dari {{ $eraporWebConfig['url'] }}? Proses ini menyinkronkan data ke semester aktif Rapor Kurnas.')"
                            class="w-full py-3 px-4 rounded-xl text-xs font-black bg-emerald-600 hover:bg-emerald-700 text-white transition flex items-center justify-center gap-2 shadow-sm cursor-pointer">
                        <span>⬇️ Tarik &amp; Selaraskan Data dari {{ $eraporWebConfig['url'] }}</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Backup & Restore Berkas Lokal (.SQL / .XSP) -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white dark:bg-slate-900 border border-blue-200 dark:border-blue-800/80 rounded-3xl p-6 shadow-sm flex flex-col justify-between space-y-4">
            <div class="space-y-3">
                <h3 class="text-base font-black text-slate-900 dark:text-white flex items-center gap-2">
                    <span>💾</span>
                    <span>Download Backup Arsip (.sql / .xsp)</span>
                </h3>
                <p class="text-xs text-slate-600 dark:text-slate-400">
                    Unduh file arsip backup Rapor Kurnas untuk pengarsipan sekolah.
                </p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 pt-1">
                    <a href="{{ route('rapor_kurnas.backup_restore.export_sql') }}"
                       class="py-2.5 px-4 rounded-xl text-xs font-bold bg-blue-600 hover:bg-blue-700 text-white transition flex items-center justify-center gap-2">
                        <span>Download Backup .SQL</span>
                    </a>
                    <a href="{{ route('rapor_kurnas.backup_restore.export_xsp') }}"
                       class="py-2.5 px-4 rounded-xl text-xs font-bold bg-slate-800 hover:bg-slate-700 text-white transition flex items-center justify-center gap-2">
                        <span>Download Arsip .XSP</span>
                    </a>
                </div>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-900 border border-purple-200 dark:border-purple-800/80 rounded-3xl p-6 shadow-sm flex flex-col justify-between space-y-4">
            <div class="space-y-3">
                <h3 class="text-base font-black text-slate-900 dark:text-white flex items-center gap-2">
                    <span>📤</span>
                    <span>Upload &amp; Restore File Backup</span>
                </h3>
                <form action="{{ route('rapor_kurnas.backup_restore.restore_upload') }}" method="POST" enctype="multipart/form-data" class="space-y-3">
                    @csrf
                    <input type="file" name="backup_file" required accept=".sql,.xsp,.zip"
                           class="w-full text-xs p-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 file:mr-2 file:py-1 file:px-2.5 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-purple-600 file:text-white hover:file:bg-purple-700">
                    <button type="submit" onclick="return confirm('Apakah Anda yakin ingin memulihkan data dari file backup ini?')"
                            class="w-full py-2.5 px-4 rounded-xl text-xs font-bold bg-purple-600 hover:bg-purple-700 text-white transition cursor-pointer">
                        <span>Upload dan Restore Data (.sql / .xsp)</span>
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
