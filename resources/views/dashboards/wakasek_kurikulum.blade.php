@extends('layouts.app')

@section('title', 'Dashboard Wakasek Bid. Kurikulum - Akademik & KBM')

@section('content')
<div class="space-y-6 max-w-7xl mx-auto">
    <!-- Header Wakasek Kurikulum -->
    <div class="bg-gradient-to-r from-slate-900 via-sky-950 to-slate-900 rounded-2xl sm:rounded-3xl p-4 sm:p-6 lg:p-8 text-white shadow-xl border border-slate-800">
        <div class="flex flex-wrap items-center gap-2">
            <span class="px-3 py-1 bg-sky-500/20 text-sky-300 border border-sky-500/30 rounded-full text-xs font-bold tracking-wide">
                BIDANG KURIKULUM & AKADEMIK
            </span>
            <span class="px-2.5 py-0.5 bg-emerald-500/20 text-emerald-300 rounded-full text-[11px] font-mono flex items-center gap-1.5 border border-emerald-500/30">
                <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                TA {{ $activeYear->name ?? '2026/2027' }} • SEMESTER AKTIF
            </span>
        </div>
        <h1 class="text-xl sm:text-3xl font-black text-white mt-2">Wakasek Bid. Kurikulum</h1>
        <p class="text-xs text-slate-300 mt-1 max-w-2xl leading-relaxed">
            Supervisi KBM, Jurnal Mengajar LMS terkunci jadwal &amp; GPS, Refleksi &amp; Penilaian Siswa atas Guru, Ujian CBT, Rapor Kurnas, dan Tadarus Al-Qur'an.
        </p>
    </div>

    <!-- Menu Cepat Wakasek Kurikulum -->
    @include('dashboards.partials.staff_quick_actions')

    <!-- Key Metrics Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white dark:bg-slate-900 p-5 rounded-3xl border border-slate-200 dark:border-slate-800 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase">Tingkat Kehadiran KBM</span>
                <div class="w-8 h-8 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400 flex items-center justify-center font-bold">
                    ✓
                </div>
            </div>
            <div class="text-3xl font-black text-emerald-600 dark:text-emerald-400 mt-2">{{ $attendanceRateToday }}%</div>
            <p class="text-xs text-slate-400 mt-1">{{ $presentToday }} Hadir • {{ $lateToday }} Terlambat hari ini</p>
        </div>

        <div class="bg-white dark:bg-slate-900 p-5 rounded-3xl border border-slate-200 dark:border-slate-800 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase">Total Rombel / Kelas</span>
                <div class="w-8 h-8 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 flex items-center justify-center font-bold">
                    🏫
                </div>
            </div>
            <div class="text-3xl font-black text-indigo-600 dark:text-indigo-400 mt-2">{{ $totalClasses }} <span class="text-xs font-normal text-slate-400">Kelas</span></div>
            <p class="text-xs text-slate-400 mt-1">Tingkat X, XI, dan XII Terpadu</p>
        </div>

        <div class="bg-white dark:bg-slate-900 p-5 rounded-3xl border border-slate-200 dark:border-slate-800 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase">Setoran Tahfidz Juz 30</span>
                <div class="w-8 h-8 rounded-xl bg-teal-50 dark:bg-teal-950/60 text-teal-600 dark:text-teal-400 flex items-center justify-center font-bold">
                    📖
                </div>
            </div>
            <div class="text-3xl font-black text-teal-600 dark:text-teal-400 mt-2">{{ $totalTahfidzRecords }}</div>
            <p class="text-xs text-slate-400 mt-1">Total riwayat hafalan tersertifikasi</p>
        </div>
    </div>

    <!-- Pembaruan Akademik Terbaru: Jurnal GPS LMS, Refleksi Siswa, CBT, Tadarus & Konten Web -->
    @php
        $kLms = $featureSummary['lms'] ?? [];
        $kTadarus = $featureSummary['tadarus'] ?? [];
        $kMod = $featureSummary['modules'] ?? [];
    @endphp
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white dark:bg-slate-900 p-4 rounded-2xl border border-indigo-200/80 dark:border-indigo-900/60 shadow-xs flex flex-col justify-between gap-2">
            <div>
                <span class="text-[10px] font-black uppercase text-indigo-600 dark:text-indigo-400">Jurnal Mengajar LMS (GPS)</span>
                <div class="text-2xl font-black text-slate-900 dark:text-white mt-1 tabular-num">{{ $kLms['journals_month'] ?? 0 }} <span class="text-xs font-semibold text-slate-400">bln ini</span></div>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">Hari ini: {{ $kLms['journals_today'] ?? 0 }} • Terverifikasi: {{ $kLms['journals_verified'] ?? 0 }} • GPS: {{ $kLms['journals_gps'] ?? 0 }}</p>
            </div>
            <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-100 dark:border-slate-800 text-xs">
                <a href="{{ route('lms.journals.index') }}" class="font-bold text-indigo-600 dark:text-indigo-400 hover:underline">Pantau Jurnal LMS →</a>
                <a href="{{ route('students.learning-agendas.index') }}" class="font-bold text-blue-600 dark:text-blue-400 hover:underline">Rekap Agenda KBM →</a>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-900 p-4 rounded-2xl border border-cyan-200/80 dark:border-cyan-900/60 shadow-xs flex flex-col justify-between gap-2">
            <div>
                <span class="text-[10px] font-black uppercase text-cyan-600 dark:text-cyan-400">Refleksi Siswa atas Guru</span>
                <div class="text-2xl font-black text-cyan-600 dark:text-cyan-400 mt-1 tabular-num">{{ $kLms['reflections_count'] ?? 0 }} <span class="text-xs font-semibold text-slate-400">ulasan ({{ number_format($kLms['reflections_avg'] ?? 0, 1) }}/5)</span></div>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">Penilaian pembelajaran siswa pada tiap mata pelajaran LMS</p>
            </div>
            <a href="{{ route('lms.index') }}" class="text-xs font-bold text-cyan-600 dark:text-cyan-400 hover:underline pt-2 border-t border-slate-100 dark:border-slate-800">Buka Ruang LMS →</a>
        </div>

        <div class="bg-white dark:bg-slate-900 p-4 rounded-2xl border border-amber-200/80 dark:border-amber-900/60 shadow-xs flex flex-col justify-between gap-2">
            <div>
                <span class="text-[10px] font-black uppercase text-amber-600 dark:text-amber-400">Ujian Online (CBT)</span>
                <div class="text-2xl font-black text-amber-600 dark:text-amber-400 mt-1 tabular-num">{{ $kLms['cbt_active'] ?? 0 }}/{{ $kLms['cbt_total'] ?? 0 }} <span class="text-xs font-semibold text-slate-400">paket aktif</span></div>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">Penilaian berbasis komputer terintegrasi nilai Rapor Kurnas</p>
            </div>
            <a href="{{ route('cbt.index') }}" class="text-xs font-bold text-amber-600 dark:text-amber-400 hover:underline pt-2 border-t border-slate-100 dark:border-slate-800">Kelola Ujian CBT →</a>
        </div>

        <div class="bg-white dark:bg-slate-900 p-4 rounded-2xl border border-sky-200/80 dark:border-sky-800/60 shadow-xs flex flex-col justify-between gap-2">
            <div>
                <span class="text-[10px] font-black uppercase text-sky-600 dark:text-sky-400">Tadarus &amp; Konten Web</span>
                <div class="text-lg font-black text-emerald-600 dark:text-emerald-400 mt-1 tabular-num">{{ number_format($kTadarus['school_month_ayahs'] ?? 0) }} <span class="text-xs font-semibold text-slate-400">ayat bln ini</span></div>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">Akses Web: {{ $kMod['website_scope_label'] ?? 'Berita & Agenda' }}</p>
            </div>
            <div class="flex flex-wrap gap-2 pt-2 border-t border-slate-100 dark:border-slate-800 text-xs">
                <a href="{{ route('master.website_content') }}" class="font-bold text-sky-600 dark:text-sky-400 hover:underline">Berita &amp; Agenda →</a>
                <a href="{{ route('quran.tadarus.report') }}" class="font-semibold text-emerald-600 dark:text-emerald-400 hover:underline">Audit Tadarus</a>
            </div>
        </div>
    </div>

    <!-- Attendance Breakdown per Jenjang (X, XI, XII) -->
    <div class="bg-white dark:bg-slate-900 rounded-3xl p-6 border border-slate-200 dark:border-slate-800 shadow-xs">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Monitoring Presensi KBM per Tingkatan Jenjang</h2>
                <p class="text-xs text-slate-400">Tingkat kehadiran siswa pada jam belajar aktif hari ini</p>
            </div>
            <span class="px-3 py-1 bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 rounded-full text-xs font-semibold">
                {{ \Carbon\Carbon::now()->translatedFormat('l, d F Y') }}
            </span>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            @foreach(['X' => 'Kelas X (Fase E)', 'XI' => 'Kelas XI (Fase F)', 'XII' => 'Kelas XII (Fase F Tingkat Akhir)'] as $gKey => $gLabel)
                @php
                    $stat = $gradeStats[$gKey] ?? ['total' => 0, 'present' => 0, 'rate' => 0];
                @endphp
                <div class="p-4 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700/60 space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="font-bold text-sm text-slate-800 dark:text-slate-100">{{ $gLabel }}</span>
                        <span class="font-black text-xs {{ $stat['rate'] >= 90 ? 'text-emerald-600' : ($stat['rate'] >= 75 ? 'text-amber-600' : 'text-rose-600') }}">{{ $stat['rate'] }}%</span>
                    </div>
                    <div class="w-full bg-slate-200 dark:bg-slate-700 h-2.5 rounded-full overflow-hidden">
                        <div class="bg-sky-500 h-full rounded-full transition-all duration-500" style="width: {{ min(100, $stat['rate']) }}%"></div>
                    </div>
                    <div class="flex items-center justify-between text-[11px] text-slate-500 dark:text-slate-400">
                        <span>Hadir: <strong>{{ $stat['present'] }}</strong> siswa</span>
                        <span>Total: <strong>{{ $stat['total'] }}</strong> siswa</span>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <!-- 2 Columns: Tahfidz Monitoring & Quick Actions -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Monitoring Hafalan Al-Qur'an Juz 30 -->
        <div class="bg-white dark:bg-slate-900 rounded-3xl p-6 border border-slate-200 dark:border-slate-800 shadow-xs">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100">Setoran Hafalan Tahfidz Terkini</h3>
                    <p class="text-xs text-slate-400">Catatan perkembangan surah & tajwid siswa</p>
                </div>
                <a href="{{ route('tahfidz.index') }}" class="text-xs font-bold text-sky-600 dark:text-sky-400 hover:underline">
                    Lihat Semua →
                </a>
            </div>
            <div class="divide-y divide-slate-100 dark:divide-slate-800 text-xs">
                @forelse($recentTahfidz as $th)
                    <div class="py-3 flex items-center justify-between gap-3">
                        <div>
                            <div class="font-bold text-slate-800 dark:text-slate-200">{{ $th->student->name ?? 'Siswa' }}</div>
                            <div class="text-[11px] text-slate-400">
                                {{ $th->student->schoolClass->name ?? '-' }} • Surah: <span class="font-semibold text-slate-700 dark:text-slate-300">{{ $th->surah_name ?? 'Juz 30' }}</span> (Ayat {{ $th->verse_range ?? '-' }})
                            </div>
                        </div>
                        <span class="px-2.5 py-1 rounded-lg text-[10px] font-bold uppercase {{ match($th->predicate ?? 'LANCAR') {
                            'MUMTAZ', 'SANGAT_BAIK' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/80 dark:text-emerald-300',
                            'JAYYID', 'BAIK' => 'bg-sky-100 text-sky-800 dark:bg-sky-950/80 dark:text-sky-300',
                            default => 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300'
                        } }}">
                            {{ $th->predicate ?? 'Tuntas' }}
                        </span>
                    </div>
                @empty
                    <div class="py-6 text-center text-slate-400 text-xs">Belum ada catatan setoran tahfidz hari ini.</div>
                @endforelse
            </div>
        </div>

        <!-- Fasilitas Supervisi Kurikulum -->
        <div class="bg-white dark:bg-slate-900 rounded-3xl p-6 border border-slate-200 dark:border-slate-800 shadow-xs space-y-4">
            <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100">Pusat Layanan Supervisi Akademik</h3>
            <p class="text-xs text-slate-400">Tautan cepat evaluasi kurikulum dan dokumen resmi</p>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2">
                <a href="{{ route('rapor_kurnas.index') }}" class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 hover:border-emerald-500 transition group">
                    <div class="w-8 h-8 rounded-xl bg-emerald-100 dark:bg-emerald-950 text-emerald-600 dark:text-emerald-400 flex items-center justify-center font-bold mb-2 group-hover:scale-105 transition-transform">
                        📊
                    </div>
                    <div class="font-bold text-xs text-slate-800 dark:text-slate-200">Rapor Kurnas</div>
                    <div class="text-[10px] text-slate-400 mt-0.5">Penilaian e-Rapor SMA resmi</div>
                </a>

                <a href="{{ route('lms.index') }}" class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 hover:border-cyan-500 transition group">
                    <div class="w-8 h-8 rounded-xl bg-cyan-100 dark:bg-cyan-950 text-cyan-600 dark:text-cyan-400 flex items-center justify-center font-bold mb-2 group-hover:scale-105 transition-transform">
                        💻
                    </div>
                    <div class="font-bold text-xs text-slate-800 dark:text-slate-200">LMS Pembelajaran</div>
                    <div class="text-[10px] text-slate-400 mt-0.5">Materi, tugas, refleksi siswa &amp; jurnal GPS</div>
                </a>

                <a href="{{ route('cbt.index') }}" class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 hover:border-amber-500 transition group">
                    <div class="w-8 h-8 rounded-xl bg-amber-100 dark:bg-amber-950 text-amber-600 dark:text-amber-400 flex items-center justify-center font-bold mb-2 group-hover:scale-105 transition-transform">
                        📝
                    </div>
                    <div class="font-bold text-xs text-slate-800 dark:text-slate-200">Ujian Online (CBT)</div>
                    <div class="text-[10px] text-slate-400 mt-0.5">Bank soal &amp; pelaksanaan CBT</div>
                </a>

                <a href="{{ route('reports.print.combined') }}" target="_blank" class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 hover:border-sky-500 transition group">
                    <div class="w-8 h-8 rounded-xl bg-indigo-100 dark:bg-indigo-950 text-indigo-600 dark:text-indigo-400 flex items-center justify-center font-bold mb-2 group-hover:scale-105 transition-transform">
                        📑
                    </div>
                    <div class="font-bold text-xs text-slate-800 dark:text-slate-200">Laporan Terpadu 8 Pilar</div>
                    <div class="text-[10px] text-slate-400 mt-0.5">Rekap komprehensif sekolah</div>
                </a>

                <a href="{{ route('library.books.index') }}" class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 hover:border-amber-500 transition group">
                    <div class="w-8 h-8 rounded-xl bg-amber-100 dark:bg-amber-950 text-amber-600 dark:text-amber-400 flex items-center justify-center font-bold mb-2 group-hover:scale-105 transition-transform">
                        📚
                    </div>
                    <div class="font-bold text-xs text-slate-800 dark:text-slate-200">Perpustakaan</div>
                    <div class="text-[10px] text-slate-400 mt-0.5">Katalog buku fisik & E-Book Flip 3D</div>
                </a>

                <a href="{{ route('students.learning-agendas.index') }}" class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 hover:border-blue-500 transition group">
                    <div class="w-8 h-8 rounded-xl bg-blue-100 dark:bg-blue-950 text-blue-600 dark:text-blue-400 flex items-center justify-center font-bold mb-2 group-hover:scale-105 transition-transform">
                        📋
                    </div>
                    <div class="font-bold text-xs text-slate-800 dark:text-slate-200">Rekap Agenda KBM</div>
                    <div class="text-[10px] text-slate-400 mt-0.5">Rekapitulasi &amp; cetak agenda KBM kelas</div>
                </a>
            </div>
        </div>
    </div>

    <!-- Agenda & Kegiatan Sekolah Terupdate -->
    @include('dashboards.partials.school_agendas_summary')

    <!-- Ringkasan LMS Pembelajaran & Perpustakaan Digital Kurikulum -->
    @include('dashboards.partials.lms_library_summary')
</div>
@endsection
