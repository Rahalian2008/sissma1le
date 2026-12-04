@extends('layouts.app')

@section('title', 'Monitoring Kurikulum: Ujian CBT - Pengawas Pembina')

@section('content')
<div class="w-full max-w-7xl mx-auto space-y-6 pb-12">
    @include('pengawas.partials.header', [
        'pageTitle' => 'Monitoring Kurikulum: Pelaksanaan Ujian (CBT)',
        'pageSubtitle' => 'Pengawasan daftar ujian daring, partisipasi peserta, skor rata-rata, ketuntasan KKTP, serta deteksi pelanggaran keamanan ujian.',
    ])

    <!-- KPI Ujian CBT -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
        <div class="p-4 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xs">
            <div class="text-[11px] font-bold text-slate-400 uppercase">Total Paket Ujian</div>
            <div class="text-2xl font-black text-slate-900 dark:text-white mt-1">{{ number_format($examStats['total_exams']) }}</div>
        </div>
        <div class="p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800">
            <div class="text-[11px] font-bold text-emerald-700 dark:text-emerald-300 uppercase">Aktif / Rilis</div>
            <div class="text-2xl font-black text-emerald-800 dark:text-emerald-200 mt-1">{{ number_format($examStats['active_or_published']) }}</div>
        </div>
        <div class="p-4 rounded-2xl bg-indigo-50 dark:bg-indigo-950/30 border border-indigo-200 dark:border-indigo-800">
            <div class="text-[11px] font-bold text-indigo-700 dark:text-indigo-300 uppercase">Total Sesi Peserta</div>
            <div class="text-2xl font-black text-indigo-800 dark:text-indigo-200 mt-1">{{ number_format($examStats['total_sessions']) }}</div>
        </div>
        <div class="p-4 rounded-2xl bg-sky-50 dark:bg-sky-950/30 border border-sky-200 dark:border-sky-800">
            <div class="text-[11px] font-bold text-sky-700 dark:text-sky-300 uppercase">Selesai Mengerjakan</div>
            <div class="text-2xl font-black text-sky-800 dark:text-sky-200 mt-1">{{ number_format($examStats['finished_sessions']) }}</div>
        </div>
        <div class="p-4 rounded-2xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800">
            <div class="text-[11px] font-bold text-amber-700 dark:text-amber-300 uppercase">Rerata Nilai CBT</div>
            <div class="text-2xl font-black text-amber-800 dark:text-amber-200 mt-1">{{ $examStats['avg_grade'] }}</div>
        </div>
        <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800">
            <div class="text-[11px] font-bold text-rose-700 dark:text-rose-300 uppercase">Blokir / Anomali</div>
            <div class="text-2xl font-black text-rose-800 dark:text-rose-200 mt-1">{{ number_format($examStats['blocked_sessions']) }} <span class="text-xs font-bold">({{ $examStats['total_violations'] }} log)</span></div>
        </div>
    </div>

    <!-- Filter -->
    <form method="GET" action="{{ route('pengawas.kurikulum.ujian') }}" class="bg-white dark:bg-slate-900 p-4 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xs flex flex-wrap items-center gap-3">
        <input type="text" name="q" value="{{ $search }}" placeholder="Cari judul atau kode ujian..." class="text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-slate-900 dark:text-white flex-1 w-full sm:w-64">
        <select name="status" onchange="this.form.submit()" class="text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-slate-900 dark:text-white">
            <option value="all" {{ $statusFilter === 'all' ? 'selected' : '' }}>Semua Status</option>
            <option value="published" {{ $statusFilter === 'published' ? 'selected' : '' }}>Published</option>
            <option value="active" {{ $statusFilter === 'active' ? 'selected' : '' }}>Active</option>
            <option value="finished" {{ $statusFilter === 'finished' ? 'selected' : '' }}>Finished</option>
            <option value="draft" {{ $statusFilter === 'draft' ? 'selected' : '' }}>Draft</option>
        </select>
        <button type="submit" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold transition">Filter</button>
    </form>

    <!-- Tabel Monitoring Ujian -->
    <div class="bg-white dark:bg-slate-900 rounded-3xl p-5 border border-slate-200 dark:border-slate-800 shadow-xs space-y-4">
        <h2 class="text-sm sm:text-base font-extrabold text-slate-900 dark:text-white">Daftar Paket Ujian Sekolah & Evaluasi Hasil</h2>
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="text-[11px] uppercase text-slate-400 border-b border-slate-100 dark:border-slate-800">
                    <tr>
                        <th class="py-2.5 pr-3">Ujian & Kode</th>
                        <th class="py-2.5 px-2">Mapel / Guru</th>
                        <th class="py-2.5 px-2 text-center">Butir</th>
                        <th class="py-2.5 px-2 text-center">Peserta (Selesai)</th>
                        <th class="py-2.5 px-2 text-center">Rerata Nilai</th>
                        <th class="py-2.5 px-2 text-center">Diblokir</th>
                        <th class="py-2.5 pl-2 text-right">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse($exams as $exam)
                        <tr>
                            <td class="py-3 pr-3">
                                <div class="font-bold text-slate-900 dark:text-white">{{ $exam->title }}</div>
                                <div class="text-[11px] text-slate-500">Kode: {{ $exam->exam_code }} • {{ $exam->duration_minutes }} menit • KKTP: {{ $exam->pass_percentage ?? 75 }}</div>
                            </td>
                            <td class="py-3 px-2">
                                <div class="font-semibold text-slate-800 dark:text-slate-200">{{ $exam->subject->name ?? '-' }}</div>
                                <div class="text-[11px] text-slate-500">{{ $exam->teacher->name ?? '-' }}</div>
                            </td>
                            <td class="py-3 px-2 text-center font-bold">{{ $exam->questions_count }}</td>
                            <td class="py-3 px-2 text-center">
                                <span class="font-bold text-indigo-600 dark:text-indigo-400">{{ $exam->sessions_count }}</span>
                                <span class="text-slate-400">({{ $exam->finished_count }})</span>
                            </td>
                            <td class="py-3 px-2 text-center font-black">{{ $exam->avg_score !== null ? $exam->avg_score : '-' }}</td>
                            <td class="py-3 px-2 text-center font-bold text-rose-600">{{ $exam->blocked_count }}</td>
                            <td class="py-3 pl-2 text-right">
                                <span class="px-2.5 py-1 rounded-lg text-[10px] font-bold uppercase bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200">
                                    {{ $exam->status }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-8 text-center text-slate-400">Belum ada data ujian CBT.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Log Pelanggaran Keamanan Ujian Terbaru -->
    <div class="bg-white dark:bg-slate-900 rounded-3xl p-5 border border-slate-200 dark:border-slate-800 shadow-xs space-y-3">
        <h2 class="text-sm font-extrabold text-slate-900 dark:text-white">🛡️ Log Aktivitas Keamanan Ujian Terbaru</h2>
        <div class="space-y-2 max-h-64 overflow-y-auto">
            @forelse($recentViolations as $v)
                <div class="p-3 rounded-2xl bg-rose-50/70 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800 text-xs flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <span class="font-bold text-slate-900 dark:text-white">{{ $v->session->student->name ?? 'Siswa' }}</span>
                        <span class="text-slate-500">({{ $v->session->student->schoolClass->name ?? '-' }})</span>
                        — <span class="text-rose-700 dark:text-rose-300 font-semibold">{{ $v->violation_type }}</span>
                        <div class="text-[11px] text-slate-500">{{ $v->session->exam->title ?? '-' }} • {{ $v->description }}</div>
                    </div>
                    <span class="text-[11px] text-slate-400 shrink-0">{{ $v->violation_time ? \Carbon\Carbon::parse($v->violation_time)->format('d M Y H:i') : '-' }}</span>
                </div>
            @empty
                <p class="text-xs text-slate-400">Tidak ada log pelanggaran keamanan ujian tercatat.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
