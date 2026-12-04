@extends('layouts.app')

@section('title', 'Monitoring Kesiswaan - Pengawas Pembina')

@section('content')
<div class="w-full max-w-7xl mx-auto space-y-6 pb-12">
    @include('pengawas.partials.header', [
        'pageTitle' => 'Monitoring Bidang Kesiswaan & Karakter',
        'pageSubtitle' => 'Pantauan kehadiran peserta didik harian, prestasi, pelanggaran & pembinaan SP, 7 KAIH, perizinan siswa, ekstrakurikuler, serta direktori laporan kesiswaan.',
    ])

    <!-- Filter Kelas & Ringkasan Harian -->
    <div class="bg-white dark:bg-slate-900 rounded-2xl p-4 border border-slate-200 dark:border-slate-800 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <form method="GET" action="{{ route('pengawas.kesiswaan') }}" class="flex flex-wrap items-center gap-2">
            <select name="class_id" onchange="this.form.submit()" class="text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-slate-900 dark:text-white">
                <option value="">-- Semua Rombel ({{ number_format($totalStudents) }} Siswa) --</option>
                @foreach($classes as $cls)
                    <option value="{{ $cls->id }}" {{ (string) $selectedClassId === (string) $cls->id ? 'selected' : '' }}>
                        {{ $cls->name }} ({{ $cls->students_count }} siswa)
                    </option>
                @endforeach
            </select>
        </form>
        <div class="flex flex-wrap gap-2 text-xs">
            <a href="{{ route('reports.print.attendance') }}" class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 font-bold transition">🖨️ Cetak Kehadiran</a>
            <a href="{{ route('discipline.report') }}" class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 font-bold transition">⚖️ Laporan Disiplin</a>
            <a href="{{ route('reports.print.habits') }}" class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 font-bold transition">🌟 Cetak 7 KAIH</a>
            <a href="{{ route('reports.print.class_recap') }}" class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 font-bold transition">🏫 Rekap Rombel</a>
        </div>
    </div>

    <!-- KPI Kehadiran & Perizinan -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
        <div class="p-4 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xs">
            <div class="text-[11px] font-bold text-slate-400 uppercase">Siswa Aktif</div>
            <div class="text-2xl font-black text-slate-900 dark:text-white mt-1">{{ number_format($totalStudents) }}</div>
        </div>
        <div class="p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800">
            <div class="text-[11px] font-bold text-emerald-700 dark:text-emerald-300 uppercase">Hadir + Terlambat</div>
            <div class="text-2xl font-black text-emerald-800 dark:text-emerald-200 mt-1">{{ number_format($attendanceStats['hadir'] + $attendanceStats['terlambat']) }}</div>
        </div>
        <div class="p-4 rounded-2xl bg-sky-50 dark:bg-sky-950/30 border border-sky-200 dark:border-sky-800">
            <div class="text-[11px] font-bold text-sky-700 dark:text-sky-300 uppercase">Izin / Sakit</div>
            <div class="text-2xl font-black text-sky-800 dark:text-sky-200 mt-1">{{ number_format($attendanceStats['izin'] + $attendanceStats['sakit']) }}</div>
        </div>
        <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800">
            <div class="text-[11px] font-bold text-rose-700 dark:text-rose-300 uppercase">Alpa Hari Ini</div>
            <div class="text-2xl font-black text-rose-800 dark:text-rose-200 mt-1">{{ number_format($attendanceStats['alpa']) }}</div>
        </div>
        <div class="p-4 rounded-2xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800">
            <div class="text-[11px] font-bold text-amber-700 dark:text-amber-300 uppercase">Pulang Cepat (Bln)</div>
            <div class="text-2xl font-black text-amber-800 dark:text-amber-200 mt-1">{{ number_format($earlyLeavesMonth) }}</div>
        </div>
        <div class="p-4 rounded-2xl bg-indigo-50 dark:bg-indigo-950/30 border border-indigo-200 dark:border-indigo-800">
            <div class="text-[11px] font-bold text-indigo-700 dark:text-indigo-300 uppercase">Izin Keluar (Bln)</div>
            <div class="text-2xl font-black text-indigo-800 dark:text-indigo-200 mt-1">{{ number_format($exitPermitsMonth) }}</div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Kehadiran Per Rombel -->
        <div class="bg-white dark:bg-slate-900 rounded-3xl p-5 border border-slate-200 dark:border-slate-800 shadow-xs space-y-4">
            <h2 class="text-sm sm:text-base font-extrabold text-slate-900 dark:text-white">📋 Rekap Kehadiran Siswa Per Rombel (Hari Ini)</h2>
            <div class="overflow-x-auto max-h-80">
                <table class="w-full text-xs text-left">
                    <thead class="text-[11px] uppercase text-slate-400 border-b border-slate-100 dark:border-slate-800">
                        <tr>
                            <th class="py-2 pr-3">Rombel</th>
                            <th class="py-2 px-2 text-center">Siswa</th>
                            <th class="py-2 px-2 text-center">Hadir</th>
                            <th class="py-2 px-2 text-center">S/I/A</th>
                            <th class="py-2 pl-2 text-right">Capaian</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($classAttendanceSummary as $row)
                            <tr>
                                <td class="py-2 pr-3 font-bold text-slate-800 dark:text-slate-200">{{ $row['name'] }}</td>
                                <td class="py-2 px-2 text-center text-slate-600 dark:text-slate-400">{{ $row['total_students'] }}</td>
                                <td class="py-2 px-2 text-center font-bold text-emerald-600 dark:text-emerald-400">{{ $row['present'] }}</td>
                                <td class="py-2 px-2 text-center text-slate-600 dark:text-slate-400">{{ $row['absent'] }}</td>
                                <td class="py-2 pl-2 text-right font-black text-indigo-600 dark:text-indigo-400">{{ $row['rate'] }}%</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-6 text-center text-slate-400">Belum ada data rombel.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- 7 Kebiasaan Anak Indonesia Hebat -->
        <div class="bg-white dark:bg-slate-900 rounded-3xl p-5 border border-slate-200 dark:border-slate-800 shadow-xs space-y-4">
            <h2 class="text-sm sm:text-base font-extrabold text-slate-900 dark:text-white">🌟 Capaian 7 Kebiasaan Anak Indonesia Hebat (Hari Ini)</h2>
            <div class="space-y-3">
                @forelse($habitProgress as $hp)
                    <div class="space-y-1">
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-bold text-slate-700 dark:text-slate-200">{{ $hp['name'] }}</span>
                            <span class="font-black text-emerald-600 dark:text-emerald-400">{{ $hp['completed'] }} siswa ({{ $hp['rate'] }}%)</span>
                        </div>
                        <div class="w-full h-2 rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                            <div class="h-full rounded-full bg-emerald-500" style="width: {{ $hp['rate'] }}%"></div>
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-slate-400">Belum ada master data 7 kebiasaan.</p>
                @endforelse
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Prestasi Terbaru -->
        <div class="bg-white dark:bg-slate-900 rounded-3xl p-5 border border-slate-200 dark:border-slate-800 shadow-xs space-y-3">
            <h2 class="text-sm font-extrabold text-slate-900 dark:text-white">🏆 Prestasi Terverifikasi Terbaru</h2>
            <div class="space-y-2 max-h-72 overflow-y-auto">
                @forelse($recentAchievements as $ach)
                    <div class="p-3 rounded-2xl bg-emerald-50/70 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800 text-xs">
                        <div class="font-bold text-slate-900 dark:text-white">{{ $ach->student->name ?? 'Siswa' }} <span class="text-slate-500 font-normal">({{ $ach->student->schoolClass->name ?? '-' }})</span></div>
                        <div class="text-[11px] text-emerald-700 dark:text-emerald-300 mt-0.5">{{ $ach->item->name ?? ($ach->title ?? 'Prestasi') }} • +{{ $ach->points }} poin</div>
                    </div>
                @empty
                    <p class="text-xs text-slate-400">Belum ada prestasi terverifikasi.</p>
                @endforelse
            </div>
        </div>

        <!-- Pelanggaran Terbaru -->
        <div class="bg-white dark:bg-slate-900 rounded-3xl p-5 border border-slate-200 dark:border-slate-800 shadow-xs space-y-3">
            <h2 class="text-sm font-extrabold text-slate-900 dark:text-white">⚠️ Pelanggaran Tata Tertib Terbaru</h2>
            <div class="space-y-2 max-h-72 overflow-y-auto">
                @forelse($recentViolations as $vio)
                    <div class="p-3 rounded-2xl bg-amber-50/70 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800 text-xs">
                        <div class="font-bold text-slate-900 dark:text-white">{{ $vio->student->name ?? 'Siswa' }} <span class="text-slate-500 font-normal">({{ $vio->student->schoolClass->name ?? '-' }})</span></div>
                        <div class="text-[11px] text-amber-800 dark:text-amber-300 mt-0.5">{{ $vio->item->name ?? ($vio->title ?? 'Pelanggaran') }} • {{ $vio->points }} poin</div>
                    </div>
                @empty
                    <p class="text-xs text-slate-400">Belum ada pelanggaran terverifikasi.</p>
                @endforelse
            </div>
        </div>

        <!-- Pembinaan SP & Ekstrakurikuler -->
        <div class="bg-white dark:bg-slate-900 rounded-3xl p-5 border border-slate-200 dark:border-slate-800 shadow-xs space-y-3">
            <h2 class="text-sm font-extrabold text-slate-900 dark:text-white">🧭 Pembinaan SP & Ekstrakurikuler</h2>
            <div class="space-y-2 max-h-40 overflow-y-auto">
                @forelse($activeGuidanceCases as $gd)
                    <div class="p-2.5 rounded-xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800 text-xs">
                        <div class="font-bold text-rose-900 dark:text-rose-200">{{ $gd->student->name ?? 'Siswa' }} ({{ $gd->student->schoolClass->name ?? '-' }})</div>
                        <div class="text-[11px] text-rose-700 dark:text-rose-300">Tindak Lanjut: {{ $gd->follow_up_type ?? $gd->status }}</div>
                    </div>
                @empty
                    <p class="text-xs text-slate-400">Tidak ada kasus pembinaan SP aktif.</p>
                @endforelse
            </div>
            <div class="pt-2 border-t border-slate-100 dark:border-slate-800">
                <div class="text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">Ekstrakurikuler Aktif ({{ $extracurriculars->count() }})</div>
                <div class="flex flex-wrap gap-1.5">
                    @foreach($extracurriculars->take(8) as $eks)
                        <span class="px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 text-[11px] font-semibold">
                            {{ $eks->name }} ({{ $eks->students_count }})
                        </span>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <!-- Ringkasan E-Voting & Pusat Direktori Laporan Kesiswaan -->
    <div class="bg-white dark:bg-slate-900 rounded-3xl p-5 border border-slate-200 dark:border-slate-800 shadow-xs space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h2 class="text-sm sm:text-base font-extrabold text-slate-900 dark:text-white">🗳️ Demokrasi Sekolah (E-Voting) & Laporan Siap Cetak</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">Seluruh dokumen kesiswaan dapat dipantau dan dicetak langsung dalam mode read-only.</p>
            </div>
            <a href="{{ route('elections.index') }}" class="px-3.5 py-2 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-xs font-bold transition shrink-0">Monitor E-Voting &rarr;</a>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            @foreach($latestElections as $el)
                <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 text-xs">
                    <div class="font-bold text-slate-900 dark:text-white truncate">{{ $el->title }}</div>
                    <div class="text-[11px] text-slate-500 mt-1">Kandidat: {{ $el->candidates_count }} • Pemilih: {{ $el->participations_count }}</div>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
