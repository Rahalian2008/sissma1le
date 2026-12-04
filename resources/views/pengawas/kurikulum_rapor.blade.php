@extends('layouts.app')

@section('title', 'Monitoring Kurikulum: Rapor Kurnas - Pengawas Pembina')

@section('content')
<div class="w-full max-w-7xl mx-auto space-y-6 pb-12">
    @include('pengawas.partials.header', [
        'pageTitle' => 'Monitoring Kurikulum: Keterisian Nilai & Rapor Kurikulum Nasional',
        'pageSubtitle' => 'Pemantauan progres pengisian nilai rapor oleh guru mapel & wali kelas, ketuntasan KKTP, proyek kokurikuler P5, dan ekstrakurikuler.',
    ])

    <!-- Filter Tahun Ajaran & Semester -->
    <form method="GET" action="{{ route('pengawas.kurikulum.rapor') }}" class="bg-white dark:bg-slate-900 p-4 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xs flex flex-wrap items-center gap-3">
        <select name="academic_year_id" onchange="this.form.submit()" class="text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-slate-900 dark:text-white">
            @foreach($academicYears as $ay)
                <option value="{{ $ay->id }}" {{ (string) $selectedYearId === (string) $ay->id ? 'selected' : '' }}>TA {{ $ay->name }}</option>
            @endforeach
        </select>
        <select name="semester" onchange="this.form.submit()" class="text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-slate-900 dark:text-white">
            <option value="1" {{ $selectedSemester === '1' ? 'selected' : '' }}>Semester Ganjil (1)</option>
            <option value="2" {{ $selectedSemester === '2' ? 'selected' : '' }}>Semester Genap (2)</option>
        </select>
    </form>

    <!-- KPI Rapor -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
        <div class="p-4 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xs">
            <div class="text-[11px] font-bold text-slate-400 uppercase">Entri Nilai Mapel</div>
            <div class="text-2xl font-black text-slate-900 dark:text-white mt-1">{{ number_format($raporStats['total_scores']) }}</div>
        </div>
        <div class="p-4 rounded-2xl bg-indigo-50 dark:bg-indigo-950/30 border border-indigo-200 dark:border-indigo-800">
            <div class="text-[11px] font-bold text-indigo-700 dark:text-indigo-300 uppercase">Rerata Nilai Rapor</div>
            <div class="text-2xl font-black text-indigo-800 dark:text-indigo-200 mt-1">{{ $raporStats['avg_score'] }}</div>
        </div>
        <div class="p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800">
            <div class="text-[11px] font-bold text-emerald-700 dark:text-emerald-300 uppercase">Catatan Wali Kelas</div>
            <div class="text-2xl font-black text-emerald-800 dark:text-emerald-200 mt-1">{{ number_format($raporStats['homeroom_records']) }}</div>
        </div>
        <div class="p-4 rounded-2xl bg-violet-50 dark:bg-violet-950/30 border border-violet-200 dark:border-violet-800">
            <div class="text-[11px] font-bold text-violet-700 dark:text-violet-300 uppercase">Proyek &amp; Nilai P5</div>
            <div class="text-2xl font-black text-violet-800 dark:text-purple-200 mt-1">{{ number_format($raporStats['p5_scores']) }} <span class="text-xs font-bold">({{ $raporStats['p5_projects'] }} prj)</span></div>
        </div>
        <div class="p-4 rounded-2xl bg-sky-50 dark:bg-sky-950/30 border border-sky-200 dark:border-sky-800">
            <div class="text-[11px] font-bold text-sky-700 dark:text-sky-300 uppercase">Nilai Ekstrakurikuler</div>
            <div class="text-2xl font-black text-sky-800 dark:text-sky-200 mt-1">{{ number_format($raporStats['extra_scores']) }}</div>
        </div>
        <div class="p-4 rounded-2xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800">
            <div class="text-[11px] font-bold text-amber-700 dark:text-amber-300 uppercase">Deskripsi Capaian</div>
            <div class="text-2xl font-black text-amber-800 dark:text-amber-200 mt-1">{{ number_format($raporStats['completed_descriptions']) }}</div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Progres Rapor Wali Kelas Per Rombel -->
        <div class="bg-white dark:bg-slate-900 rounded-3xl p-5 border border-slate-200 dark:border-slate-800 shadow-xs space-y-4">
            <h2 class="text-sm sm:text-base font-extrabold text-slate-900 dark:text-white">🏫 Keterisian Rapor Wali Kelas Per Rombel</h2>
            <div class="space-y-2.5 max-h-80 overflow-y-auto pr-1">
                @forelse($classProgress as $cp)
                    <div class="space-y-1">
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-bold text-slate-800 dark:text-slate-200">{{ $cp['class_name'] }}</span>
                            <span class="font-bold text-indigo-600 dark:text-indigo-400">{{ $cp['homeroom_filled'] }}/{{ $cp['total_students'] }} siswa ({{ $cp['completion_pct'] }}%)</span>
                        </div>
                        <div class="w-full h-2 rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                            <div class="h-full rounded-full bg-indigo-600" style="width: {{ $cp['completion_pct'] }}%"></div>
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-slate-400">Belum ada data catatan wali kelas pada periode ini.</p>
                @endforelse
            </div>
        </div>

        <!-- Rekap Nilai Per Mapel & Kelas -->
        <div class="bg-white dark:bg-slate-900 rounded-3xl p-5 border border-slate-200 dark:border-slate-800 shadow-xs space-y-4">
            <h2 class="text-sm sm:text-base font-extrabold text-slate-900 dark:text-white">📊 Rekap Nilai &amp; Ketuntasan KKTP Per Mapel</h2>
            <div class="overflow-x-auto max-h-80">
                <table class="w-full text-xs text-left">
                    <thead class="text-[11px] uppercase text-slate-400 border-b border-slate-100 dark:border-slate-800">
                        <tr>
                            <th class="py-2 pr-3">Mapel &amp; Kelas</th>
                            <th class="py-2 px-2">Guru</th>
                            <th class="py-2 px-2 text-center">Siswa</th>
                            <th class="py-2 px-2 text-center">Rerata</th>
                            <th class="py-2 pl-2 text-right">&lt; KKTP</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($subjectStats as $st)
                            <tr>
                                <td class="py-2.5 pr-3 font-bold text-slate-900 dark:text-white">{{ $st['subject'] }} ({{ $st['class_name'] }})</td>
                                <td class="py-2.5 px-2 text-slate-600 dark:text-slate-300">{{ $st['teacher_name'] }}</td>
                                <td class="py-2.5 px-2 text-center font-bold">{{ $st['entries'] }}</td>
                                <td class="py-2.5 px-2 text-center font-black text-indigo-600">{{ $st['avg_score'] }}</td>
                                <td class="py-2.5 pl-2 text-right font-bold {{ $st['below_kktp'] > 0 ? 'text-rose-600' : 'text-emerald-600' }}">{{ $st['below_kktp'] }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-8 text-center text-slate-400">Belum ada entri nilai rapor pada periode ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
