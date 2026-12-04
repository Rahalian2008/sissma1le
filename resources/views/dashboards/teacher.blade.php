@extends('layouts.app')

@section('title', 'Dashboard Guru')

@section('content')
<div class="w-full max-w-full min-w-0 space-y-4 sm:space-y-6 max-w-7xl mx-auto px-1 xs:px-2 sm:px-0 overflow-x-hidden">
    <!-- Header Guru -->
    <div class="bg-gradient-to-r from-slate-900 via-indigo-950 to-slate-900 rounded-2xl sm:rounded-3xl p-4 sm:p-6 lg:p-8 text-white shadow-xl border border-slate-800">
        <span class="px-3 py-1 bg-white/10 rounded-full text-xs font-semibold text-emerald-300 border border-white/10">
            Pendidik & Pembina Kesiswaan
        </span>
        <h2 class="text-xl sm:text-2xl font-extrabold text-white mt-2">Selamat Datang, {{ $teacher->name ?? Auth::user()->name }}</h2>
        <p class="text-xs text-slate-300 mt-1">NIP: {{ $teacher->nip ?? '-' }} • {{ $teacher->title ?? 'Guru Mata Pelajaran' }}</p>
    </div>

    <!-- Menu Cepat Guru & Pembina -->
    @include('dashboards.partials.staff_quick_actions')

    <!-- Ruang Kerja Digital Guru Terbaru SIS-SMA1LE -->
    @php
        $tTadarus = $featureSummary['tadarus'] ?? [];
        $tLms = $featureSummary['lms'] ?? [];
        $tMod = $featureSummary['modules'] ?? [];
    @endphp
    <div class="grid grid-cols-1 md:grid-cols-3 gap-3 sm:gap-5">
        <div class="bg-white dark:bg-slate-900 p-4 sm:p-5 rounded-2xl sm:rounded-3xl border border-indigo-200/80 dark:border-indigo-900/60 shadow-xs flex flex-col justify-between gap-3">
            <div>
                <div class="flex items-center justify-between">
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-indigo-100 text-indigo-800 dark:bg-indigo-950 dark:text-indigo-300">LMS &amp; GPS</span>
                    <span class="text-base">🧭</span>
                </div>
                <h3 class="text-sm font-extrabold text-slate-900 dark:text-white mt-2">Jurnal Mengajar LMS Terkunci Jadwal</h3>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">Isi jurnal pembelajaran langsung di dalam LMS sesuai jadwal mengajar &amp; radius GPS sekolah.</p>
                <div class="text-lg font-black text-indigo-600 dark:text-indigo-400 mt-2 tabular-num">
                    {{ $tLms['my_journals_month'] ?? 0 }} <span class="text-[11px] font-semibold text-slate-400">jurnal Anda bulan ini</span>
                </div>
            </div>
            <div class="flex flex-wrap gap-2 pt-2 border-t border-slate-100 dark:border-slate-800">
                <a href="{{ route('lms.journals.index') }}" class="px-3 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold transition">Isi Jurnal LMS →</a>
                <a href="{{ route('cbt.index') }}" class="px-3 py-1.5 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 text-xs font-bold transition">Ujian CBT</a>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-900 p-4 sm:p-5 rounded-2xl sm:rounded-3xl border border-cyan-200/80 dark:border-cyan-900/60 shadow-xs flex flex-col justify-between gap-3">
            <div>
                <div class="flex items-center justify-between">
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-cyan-100 text-cyan-800 dark:bg-cyan-950 dark:text-cyan-300">UMPAN BALIK</span>
                    <span class="text-base">💬</span>
                </div>
                <h3 class="text-sm font-extrabold text-slate-900 dark:text-white mt-2">Refleksi &amp; Penilaian Siswa atas Guru</h3>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">Siswa memberikan ulasan pemahaman pembelajaran secara langsung pada kelas LMS Anda.</p>
                <div class="text-lg font-black text-cyan-600 dark:text-cyan-400 mt-2 tabular-num">
                    {{ $tLms['my_reflections_count'] ?? 0 }} <span class="text-[11px] font-semibold text-slate-400">ulasan • rata-rata {{ number_format($tLms['my_reflections_avg'] ?? 0, 1) }}/5</span>
                </div>
            </div>
            <div class="flex flex-wrap gap-2 pt-2 border-t border-slate-100 dark:border-slate-800">
                <a href="{{ route('lms.index') }}" class="px-3 py-1.5 rounded-xl bg-cyan-600 hover:bg-cyan-500 text-white text-xs font-bold transition">Lihat Refleksi di LMS →</a>
                <a href="{{ route('rapor_kurnas.index') }}" class="px-3 py-1.5 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 text-xs font-bold transition">Rapor Kurnas</a>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-900 p-4 sm:p-5 rounded-2xl sm:rounded-3xl border border-emerald-200/80 dark:border-emerald-900/60 shadow-xs flex flex-col justify-between gap-3">
            <div>
                <div class="flex items-center justify-between">
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300">TADARUS &amp; WEB</span>
                    <span class="text-base">🕌</span>
                </div>
                <h3 class="text-sm font-extrabold text-slate-900 dark:text-white mt-2">Tadarus Al-Qur'an &amp; Berita Web</h3>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">Capaian ayat sah Anda bulan ini serta publikasi berita resmi sekolah.</p>
                <div class="text-lg font-black text-emerald-600 dark:text-emerald-400 mt-2 tabular-num">
                    {{ number_format($tTadarus['personal_month_ayahs'] ?? 0) }} <span class="text-[11px] font-semibold text-slate-400">ayat bln ini ({{ $tTadarus['personal_today_ayahs'] ?? 0 }} hari ini)</span>
                </div>
            </div>
            <div class="flex flex-wrap gap-2 pt-2 border-t border-slate-100 dark:border-slate-800">
                <a href="{{ route('quran.tadarus.index') }}" class="px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold transition">Tadarus Saya</a>
                <a href="{{ route('quran.tadarus.ranking') }}" class="px-3 py-1.5 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 text-xs font-bold transition">Ranking</a>
                @if(Auth::user()->canAccessInActiveRole('website_content'))
                    <a href="{{ route('master.website_content') }}" class="px-3 py-1.5 rounded-xl bg-sky-600 hover:bg-sky-500 text-white text-xs font-bold transition">Berita Web</a>
                @endif
            </div>
        </div>
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-6">
        <div class="bg-white dark:bg-slate-900 p-4 sm:p-6 rounded-2xl sm:rounded-3xl border border-slate-200 dark:border-slate-800 shadow-xs">
            <div class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase">Siswa Hadir Hari Ini</div>
            <div class="text-2xl sm:text-3xl font-black text-slate-900 dark:text-white mt-2">{{ $todayPresentCount }}</div>
            <p class="text-xs text-slate-400 dark:text-slate-500 mt-1">Presensi di seluruh sistem SMAN 1 Lengkong</p>
        </div>
        <div class="bg-white dark:bg-slate-900 p-4 sm:p-6 rounded-2xl sm:rounded-3xl border border-slate-200 dark:border-slate-800 shadow-xs">
            <div class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase">Prestasi Menunggu Verifikasi</div>
            <div class="text-2xl sm:text-3xl font-black text-amber-600 dark:text-amber-400 mt-2">{{ $pendingAchievements }}</div>
            <a href="{{ route('achievements.index', ['status' => 'MENUNGGU_VERIFIKASI']) }}" class="text-xs font-bold text-indigo-600 dark:text-indigo-400 hover:underline mt-1 inline-block">Buka Antrean Verifikasi →</a>
        </div>
        <div class="bg-white dark:bg-slate-900 p-4 sm:p-6 rounded-2xl sm:rounded-3xl border border-slate-200 dark:border-slate-800 shadow-xs">
            <div class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase">Pelanggaran Menunggu Verifikasi</div>
            <div class="text-2xl sm:text-3xl font-black text-rose-600 dark:text-rose-400 mt-2">{{ $pendingViolations }}</div>
            <a href="{{ route('violations.index', ['status' => 'MENUNGGU_VERIFIKASI']) }}" class="text-xs font-bold text-indigo-600 dark:text-indigo-400 hover:underline mt-1 inline-block">Buka Antrean Verifikasi →</a>
        </div>
    </div>

    <!-- Sesi Presensi QR Hari Ini & Shortcut Form -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 sm:gap-6">
        <div class="lg:col-span-2 bg-white dark:bg-slate-900 p-4 sm:p-6 rounded-2xl sm:rounded-3xl border border-slate-200 dark:border-slate-800 shadow-xs">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-base font-bold text-slate-900 dark:text-white">Sesi Presensi QR Aktif Hari Ini</h3>
                <a href="{{ route('attendance.qr.session') }}" class="text-xs font-bold text-indigo-600 dark:text-indigo-400 hover:underline">+ Buat Sesi Baru</a>
            </div>

            <div class="space-y-3">
                @forelse($activeSessions as $session)
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between p-3.5 sm:p-4 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 gap-3">
                        <div class="min-w-0">
                            <span class="px-2 py-0.5 rounded-md bg-indigo-100 dark:bg-indigo-950/80 text-indigo-700 dark:text-indigo-300 text-xs font-bold">
                                Kelas {{ $session->schoolClass?->name ?? 'Semua' }}
                            </span>
                            <h4 class="text-sm font-bold text-slate-800 dark:text-white mt-1 truncate">{{ $session->subject_or_activity }}</h4>
                            <p class="text-xs text-slate-400 dark:text-slate-500 mt-0.5 font-mono">Waktu: {{ substr($session->start_time, 0, 5) }} - {{ substr($session->end_time, 0, 5) }} WIB</p>
                        </div>
                        <a href="{{ route('attendance.qr.session', ['session_id' => $session->id]) }}" class="w-full sm:w-auto text-center px-4 py-2 bg-slate-900 hover:bg-slate-800 dark:bg-indigo-600 dark:hover:bg-indigo-500 text-white rounded-xl text-xs font-bold transition">
                            Tampilkan Proyektor QR
                        </a>
                    </div>
                @empty
                    <div class="text-center py-8 text-slate-400 dark:text-slate-500 text-xs">
                        Belum ada sesi presensi QR untuk hari ini.
                    </div>
                @endforelse
            </div>
        </div>

        <div class="bg-white dark:bg-slate-900 p-4 sm:p-6 rounded-2xl sm:rounded-3xl border border-slate-200 dark:border-slate-800 shadow-xs space-y-3 sm:space-y-4">
            <h3 class="text-base font-bold text-slate-900 dark:text-white">Aksi Cepat Pendidik</h3>
            <a href="{{ route('achievements.create') }}" class="w-full min-h-[44px] py-3 px-4 bg-amber-500 hover:bg-amber-600 text-white font-bold rounded-2xl text-xs flex items-center justify-center gap-2 shadow-xs transition">
                <span>+</span> Input Capaian Prestasi Siswa
            </a>
            <a href="{{ route('violations.create') }}" class="w-full min-h-[44px] py-3 px-4 bg-rose-600 hover:bg-rose-700 text-white font-bold rounded-2xl text-xs flex items-center justify-center gap-2 shadow-xs transition">
                <span>+</span> Catat Pelanggaran Tata Tertib
            </a>
            <a href="{{ route('attendance.history') }}" class="w-full min-h-[44px] py-3 px-4 bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 font-bold rounded-2xl text-xs flex items-center justify-center gap-2 transition">
                Lihat Rekapitulasi Presensi
            </a>
        </div>
    </div>

    <!-- Ringkasan LMS Pembelajaran & Perpustakaan Digital Guru -->
    @include('dashboards.partials.lms_library_summary')

    <!-- Agenda KBM & Kalender Sekolah Terupdate -->
    @include('dashboards.partials.school_agendas_summary')

    <!-- Ringkasan Ibadah Bersama & Tahfidz Al-Qur'an (Khusus Koordinator Keagamaan) -->
    @if(Auth::user()->hasRole('koordinator_keagamaan'))
        @include('dashboards.partials.worship_tahfidz_summary')
    @endif
</div>
@endsection
