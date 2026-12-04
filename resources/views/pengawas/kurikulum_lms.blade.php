@extends('layouts.app')

@section('title', 'Monitoring Kurikulum: LMS & Pembelajaran - Pengawas Pembina')

@section('content')
<div class="w-full max-w-7xl mx-auto space-y-6 pb-12">
    @include('pengawas.partials.header', [
        'pageTitle' => 'Monitoring Kurikulum: LMS, Jurnal Mengajar & Refleksi Siswa',
        'pageSubtitle' => 'Pemantauan keaktifan kelas LMS, ketersediaan materi/tugas/asesmen, kedisiplinan jurnal mengajar (terverifikasi GPS & jadwal), serta penilaian siswa terhadap guru.',
    ])

    <!-- KPI LMS -->
    <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-8 gap-3">
        <div class="p-3.5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xs">
            <div class="text-[10.5px] font-bold text-slate-400 uppercase">Kelas LMS</div>
            <div class="text-xl font-black text-slate-900 dark:text-white mt-1">{{ number_format($lmsStats['total_courses']) }}</div>
        </div>
        <div class="p-3.5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xs">
            <div class="text-[10.5px] font-bold text-slate-400 uppercase">Materi Ajar</div>
            <div class="text-xl font-black text-indigo-600 dark:text-indigo-400 mt-1">{{ number_format($lmsStats['total_materials']) }}</div>
        </div>
        <div class="p-3.5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xs">
            <div class="text-[10.5px] font-bold text-slate-400 uppercase">Tugas & PR</div>
            <div class="text-xl font-black text-amber-600 dark:text-amber-400 mt-1">{{ number_format($lmsStats['total_assignments']) }}</div>
        </div>
        <div class="p-3.5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xs">
            <div class="text-[10.5px] font-bold text-slate-400 uppercase">Asesmen LMS</div>
            <div class="text-xl font-black text-purple-600 dark:text-purple-400 mt-1">{{ number_format($lmsStats['total_quizzes']) }}</div>
        </div>
        <div class="p-3.5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xs">
            <div class="text-[10.5px] font-bold text-slate-400 uppercase">Modul Disahkan</div>
            <div class="text-xl font-black text-sky-600 dark:text-sky-400 mt-1">{{ number_format($lmsStats['lesson_plans_approved']) }}/{{ number_format($lmsStats['lesson_plans_total']) }}</div>
        </div>
        <div class="p-3.5 rounded-2xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800">
            <div class="text-[10.5px] font-bold text-emerald-700 dark:text-emerald-300 uppercase">Jurnal (Bulan Ini)</div>
            <div class="text-xl font-black text-emerald-800 dark:text-emerald-200 mt-1">{{ number_format($lmsStats['journals_month']) }}</div>
        </div>
        <div class="p-3.5 rounded-2xl bg-teal-50 dark:bg-teal-950/30 border border-teal-200 dark:border-teal-800">
            <div class="text-[10.5px] font-bold text-teal-700 dark:text-teal-300 uppercase">Supervisi Akademik</div>
            <div class="text-xl font-black text-teal-800 dark:text-teal-200 mt-1">{{ number_format($lmsStats['supervisions_count']) }} <span class="text-xs font-bold">({{ $lmsStats['supervisions_avg'] }})</span></div>
        </div>
        <div class="p-3.5 rounded-2xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800">
            <div class="text-[10.5px] font-bold text-amber-700 dark:text-amber-300 uppercase">Refleksi Siswa</div>
            <div class="text-xl font-black text-amber-800 dark:text-amber-200 mt-1">{{ number_format($lmsStats['student_reflections_count']) }}</div>
        </div>
    </div>

    <!-- Filter -->
    <form method="GET" action="{{ route('pengawas.kurikulum.lms') }}" class="bg-white dark:bg-slate-900 p-4 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xs flex flex-wrap items-center gap-3">
        <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama mapel atau guru..." class="text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-slate-900 dark:text-white flex-1 w-full sm:w-64">
        <select name="class_id" onchange="this.form.submit()" class="text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-slate-900 dark:text-white">
            <option value="">-- Semua Rombel --</option>
            @foreach($classes as $cls)
                <option value="{{ $cls->id }}" {{ (string) $classFilter === (string) $cls->id ? 'selected' : '' }}>{{ $cls->name }}</option>
            @endforeach
        </select>
        <button type="submit" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold transition">Filter</button>
    </form>

    <!-- Tabel Kelas Pembelajaran LMS -->
    <div class="bg-white dark:bg-slate-900 rounded-3xl p-5 border border-slate-200 dark:border-slate-800 shadow-xs space-y-4">
        <h2 class="text-sm sm:text-base font-extrabold text-slate-900 dark:text-white">Matriks Aktivitas Kelas Mapel LMS & Umpan Balik Siswa</h2>
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="text-[11px] uppercase text-slate-400 border-b border-slate-100 dark:border-slate-800">
                    <tr>
                        <th class="py-2.5 pr-3">Mata Pelajaran &amp; Rombel</th>
                        <th class="py-2.5 px-2">Guru Pengampu</th>
                        <th class="py-2.5 px-2 text-center">Materi / Tugas / CBT</th>
                        <th class="py-2.5 px-2 text-center">Jurnal (GPS)</th>
                        <th class="py-2.5 pl-2 text-right">Penilaian Siswa</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse($courseRows as $row)
                        @php $cc = $row['course']; @endphp
                        <tr>
                            <td class="py-3 pr-3">
                                <div class="font-bold text-slate-900 dark:text-white">{{ $cc->subject->name ?? '-' }} ({{ $cc->schoolClass->name ?? '-' }})</div>
                                <div class="text-[11px] text-slate-500">{{ $cc->schedule_text }}</div>
                            </td>
                            <td class="py-3 px-2 font-semibold text-slate-700 dark:text-slate-300">{{ $cc->teacher->name ?? '-' }}</td>
                            <td class="py-3 px-2 text-center">
                                <span class="px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 font-bold">{{ $cc->materials_count }}M</span>
                                <span class="px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 font-bold">{{ $cc->assignments_count }}T</span>
                                <span class="px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 font-bold">{{ $cc->quizzes_count }}K</span>
                            </td>
                            <td class="py-3 px-2 text-center">
                                <span class="font-bold text-emerald-600 dark:text-emerald-400">{{ $row['journals_total'] }}</span>
                                <span class="text-[11px] text-slate-400">({{ $row['journals_gps'] }} GPS)</span>
                            </td>
                            <td class="py-3 pl-2 text-right">
                                @if($row['reflections_count'] > 0)
                                    <span class="px-2.5 py-1 rounded-lg bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300 font-bold">
                                        ⭐ {{ number_format($row['reflections_avg'], 1) }} ({{ $row['reflections_count'] }})
                                    </span>
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-8 text-center text-slate-400">Belum ada kelas LMS aktif.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Jurnal Mengajar Terbaru -->
        <div class="bg-white dark:bg-slate-900 rounded-3xl p-5 border border-slate-200 dark:border-slate-800 shadow-xs space-y-3">
            <h2 class="text-sm font-extrabold text-slate-900 dark:text-white">📖 Jurnal Mengajar Guru Terbaru</h2>
            <div class="space-y-2.5 max-h-80 overflow-y-auto">
                @forelse($recentJournals as $jrn)
                    <div class="p-3 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 text-xs">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-bold text-slate-900 dark:text-white">{{ $jrn->courseClass->subject->name ?? '-' }} ({{ $jrn->courseClass->schoolClass->name ?? '-' }})</span>
                            <span class="text-[10.5px] font-bold {{ $jrn->latitude ? 'text-emerald-600' : 'text-slate-400' }}">
                                {{ $jrn->latitude ? '📍 GPS OK' : 'Non-GPS' }}
                            </span>
                        </div>
                        <div class="text-[11px] text-slate-600 dark:text-slate-300 mt-0.5">{{ $jrn->topic }}</div>
                        <div class="text-[10.5px] text-slate-400 mt-0.5">{{ $jrn->teacher->name ?? '-' }} • {{ $jrn->date?->translatedFormat('d M Y') }} • {{ $jrn->time_slot }}</div>
                    </div>
                @empty
                    <p class="text-xs text-slate-400">Belum ada jurnal mengajar.</p>
                @endforelse
            </div>
        </div>

        <!-- Refleksi Penilaian Siswa Terbaru -->
        <div class="bg-white dark:bg-slate-900 rounded-3xl p-5 border border-slate-200 dark:border-slate-800 shadow-xs space-y-3">
            <h2 class="text-sm font-extrabold text-slate-900 dark:text-white">💬 Refleksi &amp; Penilaian Siswa Terhadap Guru</h2>
            <div class="space-y-2.5 max-h-80 overflow-y-auto">
                @forelse($recentStudentReflections as $ref)
                    <div class="p-3 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 text-xs space-y-1">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-bold text-slate-900 dark:text-white">{{ $ref->teacher->name ?? 'Guru' }} — {{ $ref->courseClass->subject->name ?? '-' }}</span>
                            <span class="px-2 py-0.5 rounded bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300 font-black">⭐ {{ number_format($ref->averageRating(), 1) }}</span>
                        </div>
                        <p class="text-[11px] text-slate-700 dark:text-slate-300">"{{ \Illuminate\Support\Str::limit($ref->reflection_text, 140) }}"</p>
                        <div class="text-[10px] text-slate-400">
                            Oleh: {{ $ref->is_anonymous ? 'Siswa Anonim' : ($ref->student->name ?? 'Siswa') }} • {{ $ref->understanding_label }} • {{ $ref->reflection_date?->translatedFormat('d M Y') }}
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-slate-400">Belum ada refleksi siswa terhadap guru.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
