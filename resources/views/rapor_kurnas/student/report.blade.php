@extends('layouts.app')

@section('title', 'Rapor Saya - Rapor Kurnas')

@section('content')
<div class="space-y-6">
    <!-- Sub-Navigasi Horizontal Rapor Kurnas -->
    @include('rapor_kurnas.partials.nav')

    @if(!$setting->is_published_to_students)
        <!-- Belum Dipublikasikan -->
        <div class="bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-3xl p-8 sm:p-12 text-center max-w-2xl mx-auto shadow-sm space-y-4">
            <div class="w-16 h-16 rounded-3xl bg-amber-50 dark:bg-amber-950/40 text-amber-600 dark:text-amber-400 flex items-center justify-center text-3xl mx-auto">
                ⏳
            </div>
            <h2 class="text-xl font-black text-slate-800 dark:text-white">Rapor Kurnas Belum Ditampilkan</h2>
            <p class="text-sm text-slate-500 dark:text-slate-400">
                Laporan Hasil Belajar (Rapor Kurnas) untuk Tahun Pelajaran {{ $setting->academicYear->name ?? '2025/2026' }} Semester {{ $setting->semester == '1' ? '1 (Ganjil)' : '2 (Genap)' }} saat ini sedang dalam proses finalisasi dan belum ditampilkan untuk akun siswa maupun portal orang tua oleh Admin Kurikulum.
            </p>
            <div class="p-4 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/80 dark:border-slate-700 text-xs text-slate-600 dark:text-slate-300">
                Jadwal resmi pembagian rapor: <strong>{{ Carbon\Carbon::parse($setting->report_date)->translatedFormat('d F Y') }}</strong> di {{ $setting->report_place }}.
            </div>
        </div>
    @elseif(!$student)
        <div class="bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-3xl p-12 text-center max-w-xl mx-auto shadow-sm text-slate-400">
            Data profil peserta didik tidak terhubung dengan akun ini. Silakan hubungi admin sekolah.
        </div>
    @else
        <!-- Header Siswa & Download Bar -->
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-2xl p-5 shadow-xs">
            <div class="flex items-center gap-4">
                <div class="w-14 h-14 rounded-2xl bg-indigo-600 text-white flex items-center justify-center text-2xl font-black shadow-md">
                    {{ strtoupper(substr($student->name, 0, 1)) }}
                </div>
                <div>
                    <h1 class="text-lg sm:text-xl font-black text-slate-800 dark:text-white">
                        {{ $student->name }}
                    </h1>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        Kelas: <strong>{{ $student->schoolClass->name ?? '-' }}</strong> | NIS: {{ $student->nis ?? '-' }} | NISN: {{ $student->nisn ?? '-' }}
                    </p>
                </div>
            </div>

            <!-- Tombol Cetak Dokumen Rapor Mandiri -->
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('rapor_kurnas.print_academic', $student) }}" target="_blank" class="px-3.5 py-2 rounded-xl bg-indigo-50 hover:bg-indigo-100 dark:bg-indigo-950/40 text-indigo-600 dark:text-indigo-400 font-bold text-xs flex items-center gap-1.5 transition">
                    <span>🖨️ Rapor Akademik</span>
                </a>
                <a href="{{ route('rapor_kurnas.print_cocurricular', $student) }}" target="_blank" class="px-3.5 py-2 rounded-xl bg-amber-50 hover:bg-amber-100 dark:bg-amber-950/40 text-amber-700 dark:text-amber-400 font-bold text-xs flex items-center gap-1.5 transition">
                    <span>💡 Rapor Kokurikuler</span>
                </a>
                <a href="{{ route('rapor_kurnas.print_transcript_rapor', $student) }}" target="_blank" class="px-3.5 py-2 rounded-xl bg-teal-50 hover:bg-teal-100 dark:bg-teal-950/40 text-teal-700 dark:text-teal-300 font-bold text-xs flex items-center gap-1.5 transition">
                    <span>📜 Transkrip Rapor</span>
                </a>
                <a href="{{ route('rapor_kurnas.print_full', $student) }}" target="_blank" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs shadow-xs flex items-center gap-1.5 transition">
                    <span>📑 Rapor Lengkap (PDF)</span>
                </a>
            </div>
        </div>

        <!-- Tabs e-Rapor Siswa (File Rapor, Perkembangan Nilai, Perkembangan Deskripsi) -->
        <div x-data="{ studentTab: 'current' }" class="space-y-6">
            <div class="flex flex-wrap items-center gap-2 bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-2xl p-2 shadow-xs">
                <button type="button" @click="studentTab = 'current'" :class="studentTab === 'current' ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800'" class="px-4 py-2 rounded-xl text-xs font-bold transition flex items-center gap-2 cursor-pointer">
                    <span>📄</span>
                    <span>File Rapor Semester Ini</span>
                </button>
                <button type="button" @click="studentTab = 'growth_scores'" :class="studentTab === 'growth_scores' ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800'" class="px-4 py-2 rounded-xl text-xs font-bold transition flex items-center gap-2 cursor-pointer">
                    <span>📈</span>
                    <span>Perkembangan Nilai (Smt 1–6)</span>
                </button>
                <button type="button" @click="studentTab = 'growth_descriptions'" :class="studentTab === 'growth_descriptions' ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800'" class="px-4 py-2 rounded-xl text-xs font-bold transition flex items-center gap-2 cursor-pointer">
                    <span>📝</span>
                    <span>Perkembangan Deskripsi</span>
                </button>
            </div>

            <!-- TAB 1: File Rapor Semester Ini -->
            <div x-show="studentTab === 'current'" class="space-y-6">

        <!-- Ringkasan Kehadiran & Catatan Wali Kelas -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Card Presensi -->
            <div class="bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-2xl p-5 shadow-xs">
                <h3 class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-3">Rekapitulasi Kehadiran Semester Ini</h3>
                <div class="grid grid-cols-1 xs:grid-cols-3 gap-2 text-center">
                    <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/80 dark:border-slate-700">
                        <span class="text-[10px] text-slate-400 uppercase font-bold block">Sakit</span>
                        <span class="text-xl font-black text-amber-600 dark:text-amber-400 mt-1 block">{{ $homeroom->sick ?? 0 }}</span>
                        <span class="text-[9px] text-slate-400">Hari</span>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/80 dark:border-slate-700">
                        <span class="text-[10px] text-slate-400 uppercase font-bold block">Izin</span>
                        <span class="text-xl font-black text-blue-600 dark:text-blue-400 mt-1 block">{{ $homeroom->permission ?? 0 }}</span>
                        <span class="text-[9px] text-slate-400">Hari</span>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/80 dark:border-slate-700">
                        <span class="text-[10px] text-slate-400 uppercase font-bold block">Alpa</span>
                        <span class="text-xl font-black text-rose-600 dark:text-rose-400 mt-1 block">{{ $homeroom->absent ?? 0 }}</span>
                        <span class="text-[9px] text-slate-400">Hari</span>
                    </div>
                </div>
            </div>

            <!-- Card Catatan Wali Kelas -->
            <div class="lg:col-span-2 bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-2xl p-5 shadow-xs">
                <h3 class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Catatan Wali Kelas</h3>
                <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/80 dark:border-slate-700 text-xs text-slate-700 dark:text-slate-300 italic leading-relaxed">
                    {{ $homeroom?->note ?: 'Belum ada catatan wali kelas untuk semester ini.' }}
                </div>
                <div class="mt-2 text-[11px] text-slate-400 text-right">
                    Wali Kelas: <strong>{{ $student->schoolClass->homeroomTeacher->name ?? '-' }}</strong>
                </div>
            </div>
        </div>

        <!-- Tabel Nilai & Capaian Kompetensi -->
        <div class="bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-2xl shadow-xs overflow-hidden">
            <div class="p-4 border-b border-slate-100 dark:border-slate-800">
                <h2 class="text-sm font-bold text-slate-800 dark:text-white">A. Nilai Akademik &amp; Capaian Kompetensi</h2>
                <p class="text-xs text-slate-400">Susunan kelompok &amp; urutan mata pelajaran mengikuti standar cetak resmi e-Rapor SMA {{ $setting->academicYear->name ?? '' }} Semester {{ $setting->semester }}.</p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 dark:bg-slate-800/60 text-slate-500 dark:text-slate-400 font-bold uppercase tracking-wider text-[11px] border-b border-slate-200/80 dark:border-slate-800">
                        <tr>
                            <th class="p-3.5 w-12 text-center">No</th>
                            <th class="p-3.5 w-64">Mata Pelajaran</th>
                            <th class="p-3.5 w-24 text-center">Nilai Akhir</th>
                            <th class="p-3.5">Capaian Kompetensi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse(($academicSections ?? []) as $section)
                            <tr class="bg-slate-100/90 dark:bg-slate-800/80">
                                <td colspan="4" class="px-3.5 py-2.5 font-black text-indigo-700 dark:text-indigo-300 text-[11px] uppercase tracking-wide">
                                    {{ $section['group_name'] }}
                                </td>
                            </tr>
                            @foreach($section['rows'] as $row)
                                <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/30 transition">
                                    <td class="p-3.5 text-center font-bold text-slate-400 align-top">{{ $row['no'] }}</td>
                                    <td class="p-3.5 font-bold text-slate-800 dark:text-white align-top">
                                        {{ $row['name'] }}
                                        <span class="block text-[10px] font-normal text-slate-400">Pengampu: {{ $row['teacher_name'] }}</span>
                                    </td>
                                    <td class="p-3.5 text-center align-top">
                                        <span class="text-base font-black px-3 py-1 rounded-xl bg-indigo-50 dark:bg-indigo-950/40 text-indigo-600 dark:text-indigo-400 border border-indigo-200 dark:border-indigo-800 inline-block">
                                            {{ $row['score'] !== null ? number_format((float) $row['score'], 0) : '-' }}
                                        </span>
                                    </td>
                                    <td class="p-3.5 text-slate-700 dark:text-slate-300 leading-relaxed text-[11px] text-justify align-top">
                                        {!! nl2br(e($row['description'] ?? '-')) !!}
                                    </td>
                                </tr>
                            @endforeach
                        @empty
                            @forelse($scores as $idx => $sc)
                                <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/30 transition">
                                    <td class="p-3.5 text-center font-bold text-slate-400">{{ $idx + 1 }}</td>
                                    <td class="p-3.5 font-bold text-slate-800 dark:text-white">
                                        {{ $sc->courseClass->subject->name ?? '-' }}
                                        <span class="block text-[10px] font-normal text-slate-400">Pengampu: {{ $sc->courseClass->teacher->name ?? '-' }}</span>
                                    </td>
                                    <td class="p-3.5 text-center">
                                        <span class="text-base font-black px-3 py-1 rounded-xl bg-indigo-50 dark:bg-indigo-950/40 text-indigo-600 dark:text-indigo-400 border border-indigo-200 dark:border-indigo-800 inline-block">
                                            {{ number_format((float) $sc->score, 0) }}
                                        </span>
                                    </td>
                                    <td class="p-3.5 text-slate-700 dark:text-slate-300 leading-relaxed text-[11px]">
                                        {{ $sc->full_description ?: '-' }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="p-8 text-center text-slate-400">
                                        Belum ada data nilai tersimpan untuk semester ini.
                                    </td>
                                </tr>
                            @endforelse
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Kokurikuler, Ekstrakurikuler & Tanggapan Orang Tua -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Kokurikuler (PPA 2025 / P5) -->
            <div class="bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-2xl p-5 shadow-xs">
                <h3 class="text-sm font-bold text-slate-800 dark:text-white mb-3">
                    B. Kokurikuler ({{ $setting->usesKokurikuler2025() ? 'Dimensi Profil Lulusan — PPA 2025' : 'P5' }})
                </h3>
                <div class="space-y-2.5">
                    @forelse(($cocurricularItems ?? collect()) as $cItem)
                        <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/80 dark:border-slate-700 space-y-2">
                            <div>
                                <span class="text-[10px] font-bold text-indigo-600 uppercase">{{ $cItem['theme'] }}</span>
                                <h4 class="font-bold text-slate-800 dark:text-white text-xs mt-0.5">{{ $cItem['title'] }}</h4>
                                @if(! empty($cItem['goal']))
                                    <p class="text-[10px] text-slate-500 mt-0.5">Tujuan: {{ $cItem['goal'] }}</p>
                                @endif
                            </div>
                            <div class="text-[11px] text-slate-600 dark:text-slate-300 leading-relaxed">
                                @if(! empty($cItem['narrative']))
                                    {{ $cItem['narrative'] }}
                                @elseif(! empty($cItem['summary_predicate']))
                                    Capaian: <strong class="text-emerald-600">{{ $cItem['summary_predicate'] }}</strong>
                                @else
                                    <span class="text-slate-400">Belum dinilai</span>
                                @endif
                            </div>
                            @if(! empty($cItem['dimension_scores']))
                                <div class="flex flex-wrap gap-1.5 pt-1 border-t border-slate-200/70 dark:border-slate-700">
                                    @foreach($cItem['dimension_scores'] as $dimName => $predVal)
                                        @php $predCode = \App\Models\KurnasCocurricularProject::normalizePredicate((string) $predVal, true); @endphp
                                        <span class="px-2 py-0.5 rounded-md bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 text-[10px] font-semibold">
                                            {{ $dimName }}: <strong>{{ $predCode }}</strong>
                                        </span>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @empty
                        <p class="text-xs text-slate-400 text-center py-4">Belum ada kegiatan kokurikuler tercatat pada semester ini.</p>
                    @endforelse
                </div>
            </div>

            <!-- Ekstrakurikuler & Tanggapan Orang Tua -->
            <div class="bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-2xl p-5 shadow-xs space-y-4">
                <div>
                    <h3 class="text-sm font-bold text-slate-800 dark:text-white mb-3">
                        {{ $setting->usesKokurikuler2025() ? 'C.' : 'B.' }} Ekstrakurikuler
                    </h3>
                    <div class="space-y-2">
                        @forelse($extracurriculars as $ex)
                            <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/80 dark:border-slate-700 flex items-center justify-between gap-2">
                                <div>
                                    <h4 class="font-bold text-slate-800 dark:text-white text-xs">{{ $ex->extracurricular->name ?? '-' }}</h4>
                                    <p class="text-[11px] text-slate-500 mt-0.5">{{ $ex->description ?: '-' }}</p>
                                </div>
                                <span class="px-2.5 py-1 rounded-lg font-black text-xs bg-indigo-100 text-indigo-700 dark:bg-indigo-900/60 dark:text-indigo-300 shrink-0">
                                    Predikat {{ $ex->predicate }}
                                </span>
                            </div>
                        @empty
                            <p class="text-xs text-slate-400 text-center py-4">Belum ada kegiatan ekstrakurikuler tercatat.</p>
                        @endforelse
                    </div>
                </div>

                @if(! empty($homeroom?->parent_response))
                    <div class="pt-3 border-t border-slate-100 dark:border-slate-800">
                        <h4 class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Tanggapan Orang Tua / Wali Murid</h4>
                        <div class="p-3 rounded-xl bg-amber-50/70 dark:bg-amber-950/30 border border-amber-200/80 dark:border-amber-800/60 text-xs text-slate-700 dark:text-amber-200">
                            {{ $homeroom->parent_response }}
                        </div>
                    </div>
                @endif
            </div>
        </div>
            </div>

            <!-- TAB 2: Perkembangan Nilai Smt 1-6 (e-Rapor /perkembangan_nilai) -->
            <div x-show="studentTab === 'growth_scores'" x-cloak class="bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-2xl shadow-xs overflow-hidden">
                <div class="p-4 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-sm font-bold text-slate-800 dark:text-white">Rekap Perkembangan Nilai Rapor (Semester 1 s.d. 6)</h2>
                        <p class="text-xs text-slate-400">Riwayat capaian nilai akademik lintas semester sesuai format e-Rapor SMA.</p>
                    </div>
                    <a href="{{ route('rapor_kurnas.print_transcript_rapor', $student) }}" target="_blank" class="px-3 py-1.5 rounded-xl bg-teal-600 hover:bg-teal-700 text-white font-bold text-xs transition">
                        🖨️ Cetak Transkrip Nilai Rapor
                    </a>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 dark:bg-slate-800/60 text-slate-500 dark:text-slate-400 font-bold uppercase text-[11px] border-b border-slate-200/80 dark:border-slate-800">
                            <tr>
                                <th class="p-3 w-12 text-center">No</th>
                                <th class="p-3">Mata Pelajaran</th>
                                @for($sem = 1; $sem <= 6; $sem++)
                                    <th class="p-3 w-16 text-center">Smt {{ $sem }}</th>
                                @endfor
                                <th class="p-3 w-24 text-center">Rata-Rata</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @php
                                $multiGroups = ($multiData['subjectGroups'] ?? collect())->groupBy('group_type');
                                $semScoreMap = $multiData['scoresBySubjectSemester'] ?? [];
                                $subjAvgMap = $multiData['scoresBySubject'] ?? [];
                            @endphp
                            @forelse($multiGroups as $gType => $groups)
                                <tr class="bg-slate-100/80 dark:bg-slate-800/80">
                                    <td colspan="9" class="px-3 py-2 font-black text-indigo-700 dark:text-indigo-300 text-[11px] uppercase">
                                        {{ $setting->subjectGroupName((string) $gType) }}
                                    </td>
                                </tr>
                                @foreach($groups as $mIdx => $grp)
                                    @php
                                        $sid = $grp->subject_id;
                                        $rowScores = $semScoreMap[$sid] ?? [];
                                        $avgVal = $subjAvgMap[$sid]['report_average'] ?? null;
                                    @endphp
                                    <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/30 transition">
                                        <td class="p-3 text-center font-mono text-slate-400">{{ $mIdx + 1 }}</td>
                                        <td class="p-3 font-bold text-slate-800 dark:text-white">{{ $grp->resolvedName() }}</td>
                                        @for($sem = 1; $sem <= 6; $sem++)
                                            @php $val = $rowScores[$sem] ?? null; @endphp
                                            <td class="p-3 text-center font-mono {{ $val !== null ? 'font-bold text-slate-800 dark:text-slate-100' : 'text-slate-400' }}">
                                                {{ $val !== null ? number_format((float) $val, 0) : '-' }}
                                            </td>
                                        @endfor
                                        <td class="p-3 text-center font-black text-indigo-600 dark:text-indigo-400">
                                            {{ $avgVal !== null ? number_format((float) $avgVal, 2) : '-' }}
                                        </td>
                                    </tr>
                                @endforeach
                            @empty
                                <tr>
                                    <td colspan="9" class="p-8 text-center text-slate-400">Belum ada riwayat nilai lintas semester.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- TAB 3: Perkembangan Deskripsi Kompetensi (e-Rapor /perkembangan_deskripsi) -->
            <div x-show="studentTab === 'growth_descriptions'" x-cloak class="space-y-4">
                <div class="bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-2xl p-4 shadow-xs">
                    <h2 class="text-sm font-bold text-slate-800 dark:text-white">Riwayat Deskripsi Capaian Kompetensi (Semester 1 s.d. 6)</h2>
                    <p class="text-xs text-slate-400">Menampilkan catatan capaian kompetensi per mata pelajaran dan semester.</p>
                </div>

                @forelse(($multiData['subjectGroups'] ?? collect()) as $grp)
                    @php
                        $sid = $grp->subject_id;
                        $descBySem = $descriptionsBySubjectSemester[$sid] ?? [];
                        $scoreBySem = $semScoreMap[$sid] ?? [];
                        $hasAnySem = collect($descBySem)->filter()->isNotEmpty() || collect($scoreBySem)->filter(fn ($v) => $v !== null)->isNotEmpty();
                    @endphp
                    @if($hasAnySem)
                        <div class="bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-2xl p-4 shadow-xs space-y-2.5">
                            <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-2">
                                <h3 class="text-xs sm:text-sm font-bold text-slate-800 dark:text-white">{{ $grp->resolvedName() }}</h3>
                                <span class="text-[11px] font-semibold text-indigo-600 dark:text-indigo-300">{{ $setting->subjectGroupName((string) $grp->group_type) }}</span>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-2.5 text-xs">
                                @for($sem = 1; $sem <= 6; $sem++)
                                    @if(! empty($descBySem[$sem]) || ($scoreBySem[$sem] ?? null) !== null)
                                        <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/70 dark:border-slate-700 space-y-1">
                                            <div class="flex items-center justify-between">
                                                <span class="font-bold text-slate-700 dark:text-slate-200">Semester {{ $sem }}</span>
                                                <span class="px-2 py-0.5 rounded-full bg-indigo-100 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 font-black text-[10px]">
                                                    Nilai: {{ ($scoreBySem[$sem] ?? null) !== null ? number_format((float) $scoreBySem[$sem], 0) : '-' }}
                                                </span>
                                            </div>
                                            <p class="text-[11px] leading-relaxed {{ ! empty($descBySem[$sem]) ? 'text-slate-600 dark:text-slate-300' : 'text-slate-400 italic' }}">
                                                {{ $descBySem[$sem] ?? 'Deskripsi kompetensi belum tersedia pada semester ini.' }}
                                            </p>
                                        </div>
                                    @endif
                                @endfor
                            </div>
                        </div>
                    @endif
                @empty
                    <div class="p-8 text-center text-xs text-slate-400 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/80 dark:border-slate-800">
                        Belum ada data deskripsi kompetensi lintas semester.
                    </div>
                @endforelse
            </div>
        </div>
    @endif
</div>
@endsection

