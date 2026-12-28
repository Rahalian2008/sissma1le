@extends('layouts.app')

@section('title', 'Nilai Tersimpan & Cek Deskripsi Rapor - Kurnas')

@section('content')
<div class="space-y-6">
    @include('rapor_kurnas.partials.nav')

    @if(session('success'))
        <div class="p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200 text-xs font-bold">
            {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/60 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-200 text-xs font-bold">
            {{ session('error') }}
        </div>
    @endif

    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-2xl p-5 shadow-xs">
        <div>
            <h1 class="text-xl sm:text-2xl font-black text-slate-800 dark:text-white flex items-center gap-2.5">
                <span>✅</span>
                <span>Nilai Tersimpan (Cek Nilai &amp; Deskripsi Rapor)</span>
            </h1>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                Periksa nilai rapor dan deskripsi capaian kompetensi yang sudah tersimpan pada Semester {{ $setting->semester }}, atau hapus entri apabila perlu perbaikan.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if($selectedCourseClass)
                <a href="{{ route('rapor_kurnas.scores.export', ['courseClass' => $selectedCourseClass->id]) }}" title="Cetak / unduh rekap nilai jadi format Excel (.xlsx)" class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition inline-flex items-center gap-1.5 shadow-xs">
                    <span>📊</span>
                    <span>Cetak Nilai Excel (.xlsx)</span>
                </a>
                <a href="{{ route('rapor_kurnas.scores', ['course_class_id' => $selectedCourseClass->id]) }}" class="px-3.5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold transition">
                    ← Kembali ke Input Nilai
                </a>
            @endif
        </div>
    </div>

    <div class="bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-2xl p-4 shadow-xs flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <form method="GET" action="{{ route('rapor_kurnas.saved_scores') }}" class="flex-1 flex flex-wrap items-center gap-2 text-xs">
            <input type="hidden" name="tab" value="{{ $activeTab }}">
            <label class="font-bold text-slate-700 dark:text-slate-300 shrink-0">Kelas &amp; Mapel:</label>
            <select name="course_class_id" onchange="this.form.submit()" class="flex-1 min-w-[240px] rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-800 dark:text-white px-3 py-2 text-xs">
                @forelse($courseClasses as $cc)
                    <option value="{{ $cc->id }}" {{ (int) $selectedCourseClassId === (int) $cc->id ? 'selected' : '' }}>
                        {{ $cc->schoolClass?->name ?? '-' }} — {{ $cc->subject?->name ?? '-' }} ({{ $cc->teacher?->name ?? 'Guru' }})
                    </option>
                @empty
                    <option value="">Belum ada kelas pembelajaran</option>
                @endforelse
            </select>
        </form>

        <div class="inline-flex rounded-xl bg-slate-100 dark:bg-slate-800 p-1 text-xs font-bold shrink-0">
            <a href="{{ route('rapor_kurnas.saved_scores', ['course_class_id' => $selectedCourseClassId, 'tab' => 'scores']) }}"
               class="px-3 py-1.5 rounded-lg transition {{ $activeTab === 'scores' ? 'bg-white dark:bg-slate-700 text-indigo-600 dark:text-white shadow-xs' : 'text-slate-600 dark:text-slate-300' }}">
                Cek Nilai Rapor
            </a>
            <a href="{{ route('rapor_kurnas.saved_scores', ['course_class_id' => $selectedCourseClassId, 'tab' => 'descriptions']) }}"
               class="px-3 py-1.5 rounded-lg transition {{ $activeTab === 'descriptions' ? 'bg-white dark:bg-slate-700 text-indigo-600 dark:text-white shadow-xs' : 'text-slate-600 dark:text-slate-300' }}">
                Cek Deskripsi Rapor
            </a>
        </div>
    </div>

    <div class="bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-2xl shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50 dark:bg-slate-800/80 border-b border-slate-200 dark:border-slate-700 text-[11px] font-black uppercase text-slate-500 dark:text-slate-400">
                        <th class="px-4 py-3 w-12">No</th>
                        <th class="px-4 py-3">NIS / NISN</th>
                        <th class="px-4 py-3">Nama Peserta Didik</th>
                        @if($activeTab === 'scores')
                            <th class="px-4 py-3 text-center w-28">Nilai Akhir</th>
                            <th class="px-4 py-3 text-center w-28">Status KKTP ({{ $selectedCourseClass?->kktp ?? 75 }})</th>
                        @endif
                        <th class="px-4 py-3">Deskripsi Capaian Kompetensi</th>
                        <th class="px-4 py-3 text-center w-24">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse($savedScores as $idx => $item)
                        @php
                            $kktp = (float) ($selectedCourseClass?->kktp ?? 75);
                            $val = $item->score !== null ? (float) $item->score : null;
                            $descText = $item->full_description ?: trim(implode(' ', array_filter([$item->optimal_description, $item->improvement_description])));
                        @endphp
                        <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40">
                            <td class="px-4 py-3 font-bold text-slate-500">{{ $idx + 1 }}</td>
                            <td class="px-4 py-3 font-mono text-[11px] text-slate-500">{{ $item->student?->nis ?? '-' }} / {{ $item->student?->nisn ?? '-' }}</td>
                            <td class="px-4 py-3 font-bold text-slate-800 dark:text-white">{{ $item->student?->name ?? '-' }}</td>
                            @if($activeTab === 'scores')
                                <td class="px-4 py-3 text-center font-black text-sm {{ $val !== null && $val >= $kktp ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600' }}">
                                    {{ $val !== null ? round($val) : '-' }}
                                </td>
                                <td class="px-4 py-3 text-center">
                                    @if($val !== null && $val >= $kktp)
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Tuntas</span>
                                    @elseif($val !== null)
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">Perlu Pembinaan</span>
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                            @endif
                            <td class="px-4 py-3 text-slate-600 dark:text-slate-300 leading-relaxed max-w-xl">
                                {{ $descText !== '' ? $descText : 'Belum ada deskripsi tersimpan.' }}
                            </td>
                            <td class="px-4 py-3 text-center">
                                <form action="{{ route('rapor_kurnas.scores.destroy', $item->id) }}" method="POST" onsubmit="return confirm('Hapus nilai dan deskripsi rapor untuk {{ addslashes($item->student?->name ?? 'siswa ini') }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-[11px] font-bold transition cursor-pointer">
                                        Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-10 text-center text-slate-400">
                                Belum ada nilai rapor yang tersimpan untuk rombel pembelajaran ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
