@extends('layouts.app')

@section('title', "Monitoring Tadarus Al-Qur'an - Pengawas Pembina")

@section('content')
<div class="w-full max-w-7xl mx-auto space-y-6 pb-12">
    @include('pengawas.partials.header', [
        'pageTitle' => "Monitoring Program Tadarus & Tahfidz Al-Qur'an",
        'pageSubtitle' => 'Pantauan kepatuhan tadarus harian & bulanan seluruh unsur (Siswa, Guru, Kepala Sekolah, TU), antrean verifikasi/audit bacaan, peringkat rombel, serta capaian Tahfidz Juz 30.',
    ])

    <div class="flex flex-wrap gap-2">
        <a href="{{ route('quran.tadarus.report') }}" class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition">📊 Laporan Pimpinan Tadarus</a>
        <a href="{{ route('quran.tadarus.ranking') }}" class="px-3.5 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold transition">🏆 Ranking &amp; Piagam Tadarus</a>
        <a href="{{ route('tahfidz.report') }}" class="px-3.5 py-2 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-xs font-bold transition">📖 Laporan Tahfidz Juz 30</a>
    </div>

    <!-- KPI Tadarus & Tahfidz -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
        <div class="p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800">
            <div class="text-[11px] font-bold text-emerald-700 dark:text-emerald-300 uppercase">Ayat Sah Hari Ini</div>
            <div class="text-2xl font-black text-emerald-800 dark:text-emerald-200 mt-1">{{ number_format($tadarusSummary['today_ayahs']) }}</div>
            <div class="text-[10.5px] text-emerald-600">{{ number_format($tadarusSummary['today_sessions']) }} sesi</div>
        </div>
        <div class="p-4 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xs">
            <div class="text-[11px] font-bold text-slate-400 uppercase">Ayat Bulan Ini</div>
            <div class="text-2xl font-black text-slate-900 dark:text-white mt-1">{{ number_format($tadarusSummary['month_ayahs']) }}</div>
            <div class="text-[10.5px] text-slate-500">{{ number_format($tadarusSummary['month_sessions']) }} sesi sah</div>
        </div>
        <div class="p-4 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xs">
            <div class="text-[11px] font-bold text-slate-400 uppercase">Terverifikasi Sistem</div>
            <div class="text-2xl font-black text-indigo-600 dark:text-indigo-400 mt-1">{{ number_format($tadarusSummary['verified_count']) }}</div>
        </div>
        <div class="p-4 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xs">
            <div class="text-[11px] font-bold text-slate-400 uppercase">Disetujui Pimpinan</div>
            <div class="text-2xl font-black text-teal-600 dark:text-teal-400 mt-1">{{ number_format($tadarusSummary['approved_count']) }}</div>
        </div>
        <div class="p-4 rounded-2xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800">
            <div class="text-[11px] font-bold text-amber-700 dark:text-amber-300 uppercase">Anomali / Pending</div>
            <div class="text-2xl font-black text-amber-800 dark:text-amber-200 mt-1">{{ number_format($tadarusSummary['flagged_count'] + $tadarusSummary['pending_manual_count']) }}</div>
        </div>
        <div class="p-4 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xs">
            <div class="text-[11px] font-bold text-slate-400 uppercase">Setoran Tahfidz Lulus</div>
            <div class="text-2xl font-black text-slate-900 dark:text-white mt-1">{{ number_format($tahfidzSummary['passed_deposits']) }}/{{ number_format($tahfidzSummary['total_deposits']) }}</div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Capaian Per Unsur Bulan Ini -->
        <div class="bg-white dark:bg-slate-900 rounded-3xl p-5 border border-slate-200 dark:border-slate-800 shadow-xs space-y-3">
            <h2 class="text-sm font-extrabold text-slate-900 dark:text-white">👥 Partisipasi Tadarus Per Unsur Warga Sekolah (Bulan Ini)</h2>
            <div class="space-y-2.5 text-xs">
                @forelse($groupStats as $gs)
                    <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 flex items-center justify-between gap-2">
                        <div>
                            <div class="font-bold text-slate-900 dark:text-white">{{ $gs['label'] }}</div>
                            <div class="text-[11px] text-slate-500">{{ number_format($gs['participants']) }} peserta aktif • {{ number_format($gs['sessions']) }} sesi sah</div>
                        </div>
                        <span class="px-3 py-1 rounded-xl bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 font-black">
                            {{ number_format($gs['ayahs']) }} ayat
                        </span>
                    </div>
                @empty
                    <p class="text-xs text-slate-400">Belum ada data partisipasi tadarus.</p>
                @endforelse
            </div>
        </div>

        <!-- Top Rombel Tadarus Bulan Ini -->
        <div class="bg-white dark:bg-slate-900 rounded-3xl p-5 border border-slate-200 dark:border-slate-800 shadow-xs space-y-3">
            <h2 class="text-sm font-extrabold text-slate-900 dark:text-white">🏫 Rombel Siswa Paling Aktif Tadarus (Bulan Ini)</h2>
            <div class="overflow-x-auto max-h-72">
                <table class="w-full text-xs text-left">
                    <thead class="text-[11px] uppercase text-slate-400 border-b border-slate-100 dark:border-slate-800">
                        <tr>
                            <th class="py-2 pr-3">Rombel</th>
                            <th class="py-2 px-2 text-center">Siswa Aktif</th>
                            <th class="py-2 px-2 text-center">Sesi</th>
                            <th class="py-2 pl-2 text-right">Total Ayat</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($classLeaderboard as $cl)
                            <tr>
                                <td class="py-2.5 pr-3 font-bold text-slate-900 dark:text-white">{{ $cl['class_name'] }}</td>
                                <td class="py-2.5 px-2 text-center">{{ number_format($cl['students_count']) }}</td>
                                <td class="py-2.5 px-2 text-center">{{ number_format($cl['sessions']) }}</td>
                                <td class="py-2.5 pl-2 text-right font-black text-emerald-600 dark:text-emerald-400">{{ number_format($cl['ayahs']) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="py-8 text-center text-slate-400">Belum ada data rombel tadarus bulan ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Riwayat Aktivitas Tadarus Terbaru -->
    <div class="bg-white dark:bg-slate-900 rounded-3xl p-5 border border-slate-200 dark:border-slate-800 shadow-xs space-y-3">
        <h2 class="text-sm font-extrabold text-slate-900 dark:text-white">🕌 Log Bacaan Tadarus Terkini</h2>
        <div class="space-y-2 max-h-72 overflow-y-auto">
            @forelse($recentLogs as $log)
                <div class="p-3 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 text-xs flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <div class="font-bold text-slate-900 dark:text-white">
                            {{ $log->user->name ?? 'Warga Sekolah' }}
                            <span class="text-slate-500 font-normal">({{ $log->schoolClass->name ?? strtoupper((string) $log->participant_group) }})</span>
                        </div>
                        <div class="text-[11px] text-slate-500">
                            QS. {{ $log->surah_name }} ({{ $log->ayah_start }}–{{ $log->ayah_end }}, {{ $log->total_ayahs }} ayat) • {{ $log->reading_date?->translatedFormat('d M Y') }}
                        </div>
                    </div>
                    <span class="px-2.5 py-0.5 rounded-lg text-[10.5px] font-bold bg-slate-200 dark:bg-slate-700 text-slate-700 dark:text-slate-200 shrink-0">
                        {{ $log->verification_status }}
                    </span>
                </div>
            @empty
                <p class="text-xs text-slate-400">Belum ada log bacaan tadarus.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
