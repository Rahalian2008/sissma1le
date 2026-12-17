@extends('layouts.app')

@section('title', 'Ijazah & Transkrip Kelulusan - Rapor Kurnas')

@section('content')
@php
    $u = auth()->user();
    $canEditSklTemplate = $u && ($u->can('manage-users') || in_array(strtolower((string) $u->role), ['admin', 'superadmin', 'super_admin', 'kurikulum', 'wakasek_kurikulum', 'waka_kurikulum'], true));
    $diplomaTab = request()->query('tab', 'numbers');
    if (! in_array($diplomaTab, ['numbers', 'exam_scores', 'skl_settings'], true)) {
        $diplomaTab = 'numbers';
    }
    if ($diplomaTab === 'skl_settings' && ! $canEditSklTemplate) {
        $diplomaTab = 'numbers';
    }
    $orderedSubjects = ($subjectGroups ?? collect())->map(fn ($sg) => $sg->subject)->filter();
    if ($orderedSubjects->isEmpty()) {
        $orderedSubjects = $subjects ?? collect();
    }
    $avgRaporByStudent = $students->isNotEmpty()
        ? \App\Models\KurnasCourseScore::whereIn('student_id', $students->pluck('id'))
            ->selectRaw('student_id, AVG(score) as avg_score')
            ->groupBy('student_id')
            ->pluck('avg_score', 'student_id')
        : collect();
@endphp
<div class="space-y-6" x-data="{ activeTab: '{{ $diplomaTab }}' }">
    <!-- Sub-Navigasi Horizontal Rapor Kurnas -->
    @include('rapor_kurnas.partials.nav')

    <!-- Header Section -->
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-2xl p-5 shadow-xs">
        <div>
            <h1 class="text-xl sm:text-2xl font-black text-slate-800 dark:text-white flex items-center gap-2.5">
                <span>🎓</span>
                <span>Pengelolaan Ijazah & Transkrip Nilai Kelulusan</span>
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-1">
                Kelola nomor ijazah nasional, nilai Ujian Sekolah (US), template SKL &amp; Transkrip resmi Kelas XII (Standar e-Rapor SMA 2025.1).
            </p>
        </div>

        <!-- Filter Kelas & Tombol Aksi -->
        <div class="flex flex-wrap items-center gap-2">
            <form method="GET" action="{{ route('rapor_kurnas.diploma') }}">
                <input type="hidden" name="tab" :value="activeTab">
                <input type="hidden" name="subject_id" value="{{ $selectedSubjectId }}">
                <select name="class_id" onchange="this.form.submit()" class="rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-800 dark:text-white text-xs px-3 py-2 font-bold">
                    @foreach($classes as $c)
                        <option value="{{ $c->id }}" {{ $selectedClassId == $c->id ? 'selected' : '' }}>
                            Kelas {{ $c->name }} ({{ $c->grade }})
                        </option>
                    @endforeach
                </select>
            </form>

            <a href="{{ route('rapor_kurnas.diploma.template', ['class_id' => $selectedClassId]) }}" class="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 text-slate-700 dark:text-slate-300 font-bold text-xs flex items-center gap-1.5 transition">
                <span>📥 Unduh Format CSV</span>
            </a>

            <button type="button" onclick="document.getElementById('importDiplomaModal').classList.remove('hidden')" class="px-3.5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs shadow-xs flex items-center gap-1.5 transition cursor-pointer">
                <span>📤 Impor Data CSV</span>
            </button>
        </div>
    </div>

    <!-- Tab Bar Standar e-Rapor SMA 2025.1 (Ijazah, Nilai US & Setting SKL) -->
    <div class="flex flex-wrap items-center gap-2 bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-2xl p-2 shadow-xs">
        <button type="button" @click="activeTab = 'numbers'" :class="activeTab === 'numbers' ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800'" class="px-4 py-2 rounded-xl text-xs font-bold transition flex items-center gap-2 cursor-pointer">
            <span>🎓</span>
            <span>Nomor Ijazah &amp; Kelulusan</span>
        </button>
        <button type="button" @click="activeTab = 'exam_scores'" :class="activeTab === 'exam_scores' ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800'" class="px-4 py-2 rounded-xl text-xs font-bold transition flex items-center gap-2 cursor-pointer">
            <span>📝</span>
            <span>Input Nilai Transkrip / US</span>
        </button>
        @if($canEditSklTemplate)
            <button type="button" @click="activeTab = 'skl_settings'" :class="activeTab === 'skl_settings' ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800'" class="px-4 py-2 rounded-xl text-xs font-bold transition flex items-center gap-2 cursor-pointer">
                <span>⚙️</span>
                <span>Setting SKL &amp; Transkrip</span>
            </button>
        @endif
    </div>

    <!-- Modal Impor Data CSV -->
    <div id="importDiplomaModal" class="hidden fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-end sm:items-center justify-center p-2 sm:p-4 overflow-y-auto">
        <div class="bg-white dark:bg-slate-900 rounded-t-3xl sm:rounded-2xl max-w-md w-full p-4 sm:p-6 border border-slate-200 dark:border-slate-800 shadow-xl space-y-4 max-h-[92dvh] my-auto overflow-y-auto">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                <h3 class="text-base font-bold text-slate-800 dark:text-white">Impor Nomor Ijazah & Transkrip</h3>
                <button type="button" onclick="document.getElementById('importDiplomaModal').classList.add('hidden')" class="text-slate-400 hover:text-slate-600 text-lg">✕</button>
            </div>

            <form action="{{ route('rapor_kurnas.diploma.import') }}" method="POST" enctype="multipart/form-data" class="space-y-4 text-xs">
                @csrf
                <div>
                    <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1">Pilih Berkas CSV Terisi</label>
                    <input type="file" name="csv_file" accept=".csv,text/csv" required class="w-full text-slate-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                    <p class="text-[10px] text-slate-400 mt-1">Gunakan template yang diunduh dari tombol "Unduh Format CSV".</p>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" onclick="document.getElementById('importDiplomaModal').classList.add('hidden')" class="px-4 py-2 rounded-xl text-slate-500 font-bold hover:bg-slate-100 dark:hover:bg-slate-800">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold shadow-xs">Unggah & Terapkan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Tabel Kelola Nomor Ijazah & Kelulusan -->
    <div x-show="activeTab === 'numbers'" class="bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-2xl shadow-xs overflow-hidden">
        <form action="{{ route('rapor_kurnas.diploma.store') }}" method="POST">
            @csrf

            <div class="p-4 border-b border-slate-100 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="text-sm font-bold text-slate-800 dark:text-white">
                        Daftar Peserta Didik Kelas {{ $selectedClass->name ?? '-' }} ({{ $students->count() }} Siswa)
                    </h2>
                    <p class="text-xs text-slate-400">
                        Isi Nomor Ijazah Nasional, Nomor Transkrip, Tanggal Kelulusan, dan Status Kelulusan.
                    </p>
                </div>

                @if($students->isNotEmpty())
                    <button type="submit" class="px-5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs shadow-xs transition">
                        💾 Simpan Perubahan Data
                    </button>
                @endif
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 dark:bg-slate-800/60 text-slate-500 dark:text-slate-400 font-bold uppercase tracking-wider text-[11px] border-b border-slate-200/80 dark:border-slate-800">
                        <tr>
                            <th class="p-3 w-10 text-center">No</th>
                            <th class="p-3">Nama Siswa / NISN</th>
                            <th class="p-3 w-48">Nomor Ijazah Nasional</th>
                            <th class="p-3 w-44">Nomor Transkrip Sekolah</th>
                            <th class="p-3 w-44">Nomor Surat SKL</th>
                            <th class="p-3 w-36">Tanggal Kelulusan</th>
                            <th class="p-3 w-28 text-center">Rata2 Ijazah</th>
                            <th class="p-3 w-32">Status Kelulusan</th>
                            <th class="p-3 text-center w-44">Cetak Dokumen</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($students as $idx => $st)
                            @php $tr = $st->kurnasTranscript; @endphp
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/30 transition">
                                <td class="p-3 text-center font-bold text-slate-400">{{ $idx + 1 }}</td>
                                <td class="p-3">
                                    <input type="hidden" name="transcripts[{{ $idx }}][student_id]" value="{{ $st->id }}">
                                    <span class="font-bold text-slate-800 dark:text-white block">{{ $st->name }}</span>
                                    <span class="text-[10px] text-slate-400">NIS: {{ $st->nis ?? '-' }} | NISN: {{ $st->nisn ?? '-' }}</span>
                                </td>
                                <td class="p-3">
                                    <input type="text" name="transcripts[{{ $idx }}][diploma_number]" value="{{ $tr?->diploma_number }}" placeholder="DN-02/SMA/KURNAS/2025/..." class="w-full rounded-lg border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs px-2.5 py-1 font-mono">
                                </td>
                                <td class="p-3">
                                    <input type="text" name="transcripts[{{ $idx }}][transcript_number]" value="{{ $tr?->transcript_number }}" placeholder="421.3/TR-..." class="w-full rounded-lg border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs px-2.5 py-1 font-mono">
                                </td>
                                <td class="p-3">
                                    <input type="text" name="transcripts[{{ $idx }}][skl_number]" value="{{ $tr?->skl_number }}" placeholder="{{ ($setting->skl_number_prefix ?? '421.3/   /SMAN1L/').date('Y') }}" class="w-full rounded-lg border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs px-2.5 py-1 font-mono">
                                </td>
                                <td class="p-3">
                                    <input type="date" name="transcripts[{{ $idx }}][graduation_date]" value="{{ $tr?->graduation_date ? $tr->graduation_date->format('Y-m-d') : date('Y-05-05') }}" class="w-full rounded-lg border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs px-2 py-1">
                                </td>
                                <td class="p-3 text-center">
                                    <input type="number" step="0.01" min="0" max="100" name="transcripts[{{ $idx }}][average_score]" value="{{ $tr?->average_score }}" placeholder="85.5" class="w-20 text-center rounded-lg border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs py-1 font-bold">
                                </td>
                                <td class="p-3">
                                    <select name="transcripts[{{ $idx }}][status_graduation]" class="w-full rounded-lg border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs px-2 py-1 font-bold {{ ($tr?->status_graduation ?? 'LULUS') === 'LULUS' ? 'text-emerald-600' : 'text-rose-600' }}">
                                        <option value="LULUS" {{ ($tr?->status_graduation ?? 'LULUS') === 'LULUS' ? 'selected' : '' }}>LULUS</option>
                                        <option value="TIDAK LULUS" {{ ($tr?->status_graduation ?? '') === 'TIDAK LULUS' ? 'selected' : '' }}>TIDAK LULUS</option>
                                    </select>
                                </td>
                                <td class="p-3 text-center">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a href="{{ route('rapor_kurnas.print_skl', $st) }}" target="_blank" class="px-2.5 py-1 rounded-lg bg-indigo-50 dark:bg-indigo-950/40 text-indigo-700 dark:text-indigo-300 font-bold hover:bg-indigo-100 text-[11px] inline-flex items-center gap-1 transition">
                                            <span>📜 SKL</span>
                                        </a>
                                        <a href="{{ route('rapor_kurnas.print_diploma', $st) }}" target="_blank" class="px-2.5 py-1 rounded-lg bg-teal-50 dark:bg-teal-950/40 text-teal-700 dark:text-teal-400 font-bold hover:bg-teal-100 text-[11px] inline-flex items-center gap-1 transition">
                                            <span>🖨️ Transkrip Ijazah</span>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="p-8 text-center text-slate-400">
                                    Belum ada data siswa di kelas ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($students->isNotEmpty())
                <div class="p-4 border-t border-slate-100 dark:border-slate-800 flex justify-end">
                    <button type="submit" class="px-6 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs shadow-md transition">
                        💾 Simpan Seluruh Perubahan Ijazah
                    </button>
                </div>
            @endif
        </form>
    </div>

    <!-- TAB 2: Input Nilai Transkrip / Ujian Sekolah (e-Rapor /input_nilaiijazah) -->
    <div x-show="activeTab === 'exam_scores'" x-cloak class="bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-2xl shadow-xs overflow-hidden">
        <div class="p-4 border-b border-slate-100 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-bold text-slate-800 dark:text-white">Input Nilai Ujian Sekolah / Transkrip Ijazah</h2>
                <p class="text-xs text-slate-400">Nilai yang diisi di sini tampil pada kolom "{{ $setting->skl_score_column_title ?? 'Nilai US' }}" di dokumen SKL dan Transkrip Ijazah.</p>
            </div>

            <form method="GET" action="{{ route('rapor_kurnas.diploma') }}" class="flex items-center gap-2">
                <input type="hidden" name="class_id" value="{{ $selectedClassId }}">
                <input type="hidden" name="tab" value="exam_scores">
                <label class="text-xs font-bold text-slate-500">Pilih Mata Pelajaran:</label>
                <select name="subject_id" onchange="this.form.submit()" class="rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs px-3 py-2 font-bold">
                    @foreach($orderedSubjects as $subj)
                        <option value="{{ $subj->id }}" {{ (int) $selectedSubjectId === (int) $subj->id ? 'selected' : '' }}>
                            {{ $subj->name }}
                        </option>
                    @endforeach
                </select>
            </form>
        </div>

        @if($selectedSubjectId && $students->isNotEmpty())
            <form action="{{ route('rapor_kurnas.diploma.store_exam_scores') }}" method="POST">
                @csrf
                <input type="hidden" name="subject_id" value="{{ $selectedSubjectId }}">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 dark:bg-slate-800/60 text-slate-500 dark:text-slate-400 font-bold uppercase text-[11px] border-b border-slate-200/80 dark:border-slate-800">
                            <tr>
                                <th class="p-3 w-12 text-center">No</th>
                                <th class="p-3">Nama Peserta Didik / NISN</th>
                                <th class="p-3 w-44 text-center">Rata-Rata Rapor (Ref)</th>
                                <th class="p-3 w-48 text-center">{{ $setting->skl_score_column_title ?? 'Nilai US' }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach($students as $idx => $st)
                                @php
                                    $tr = $st->kurnasTranscript;
                                    $existingExam = $tr?->school_exam_scores[$selectedSubjectId] ?? ($tr?->school_exam_scores[(string) $selectedSubjectId] ?? null);
                                    $refAvg = $avgRaporByStudent->get($st->id);
                                @endphp
                                <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/30 transition">
                                    <td class="p-3 text-center font-mono text-slate-400">{{ $idx + 1 }}</td>
                                    <td class="p-3">
                                        <input type="hidden" name="scores[{{ $idx }}][student_id]" value="{{ $st->id }}">
                                        <span class="font-bold text-slate-800 dark:text-white block">{{ $st->name }}</span>
                                        <span class="text-[10px] text-slate-400 font-mono">NIS: {{ $st->nis ?? '-' }} | NISN: {{ $st->nisn ?? '-' }}</span>
                                    </td>
                                    <td class="p-3 text-center font-bold text-slate-500">
                                        {{ $refAvg !== null ? number_format((float) $refAvg, 2) : '-' }}
                                    </td>
                                    <td class="p-3 text-center">
                                        <input type="number" step="0.01" min="0" max="100" name="scores[{{ $idx }}][exam_score]" value="{{ $existingExam }}" placeholder="0 - 100" class="w-28 text-center rounded-lg border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs py-1.5 font-black text-indigo-700 dark:text-indigo-300">
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="p-4 border-t border-slate-100 dark:border-slate-800 flex justify-end">
                    <button type="submit" class="px-6 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs shadow-md transition cursor-pointer">
                        💾 Simpan Nilai Ujian Sekolah
                    </button>
                </div>
            </form>
        @else
            <div class="p-8 text-center text-xs text-slate-400">Pilih kelas XII dan mata pelajaran terlebih dahulu.</div>
        @endif
    </div>

    <!-- TAB 3: Setting SKL & Transkrip Nilai (e-Rapor /tampilan_skl & Data_skl) -->
    @if($canEditSklTemplate)
        <div x-show="activeTab === 'skl_settings'" x-cloak class="bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-2xl shadow-xs overflow-hidden">
            <div class="p-4 sm:p-5 border-b border-slate-100 dark:border-slate-800">
                <h2 class="text-sm font-bold text-slate-800 dark:text-white">Pengaturan Tampilan Surat Keterangan Lulus (SKL) &amp; Transkrip Nilai</h2>
                <p class="text-xs text-slate-400">Sesuaikan nomor surat pengumuman, redaksi pembuka/penutup, judul kolom nilai, angka desimal, format nama siswa, dan visibilitas foto.</p>
            </div>

            <form action="{{ route('rapor_kurnas.settings.update_skl_template') }}" method="POST" class="p-5 space-y-4 text-xs">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1">Awalan Nomor Surat SKL</label>
                        <input type="text" name="skl_number_prefix" value="{{ $setting->skl_number_prefix ?? '421.3/   /SMAN1L/' }}" class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 font-mono">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1">Nomor Surat SKL / Pengumuman Default</label>
                        <input type="text" name="skl_announcement_number" value="{{ $setting->skl_announcement_number }}" placeholder="400.3.8/125/SMAN1L/2026" class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 font-mono">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1">Judul Kolom Nilai Tabel SKL</label>
                        <input type="text" name="skl_score_column_title" value="{{ $setting->skl_score_column_title ?? 'Nilai US' }}" placeholder="Nilai US / Nilai Akhir" class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 font-bold">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div>
                        <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1">Desimal Nilai Mapel</label>
                        <select name="skl_score_decimals" class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 font-bold">
                            <option value="0" {{ (int) ($setting->skl_score_decimals ?? 0) === 0 ? 'selected' : '' }}>0 angka di belakang koma (88)</option>
                            <option value="1" {{ (int) ($setting->skl_score_decimals ?? 0) === 1 ? 'selected' : '' }}>1 angka di belakang koma (88,0)</option>
                            <option value="2" {{ (int) ($setting->skl_score_decimals ?? 0) === 2 ? 'selected' : '' }}>2 angka di belakang koma (88,00)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1">Desimal Baris Rata-Rata</label>
                        <select name="skl_average_decimals" class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 font-bold">
                            <option value="0" {{ (int) ($setting->skl_average_decimals ?? 2) === 0 ? 'selected' : '' }}>0 angka (88)</option>
                            <option value="1" {{ (int) ($setting->skl_average_decimals ?? 2) === 1 ? 'selected' : '' }}>1 angka (88,5)</option>
                            <option value="2" {{ (int) ($setting->skl_average_decimals ?? 2) === 2 ? 'selected' : '' }}>2 angka (88,54)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1">Format Nama Siswa</label>
                        <select name="skl_student_name_format" class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 font-bold">
                            <option value="upper" {{ ($setting->skl_student_name_format ?? 'upper') === 'upper' ? 'selected' : '' }}>HURUF KAPITAL SEMUA</option>
                            <option value="title" {{ ($setting->skl_student_name_format ?? '') === 'title' ? 'selected' : '' }}>Huruf Awal Kapital</option>
                            <option value="original" {{ ($setting->skl_student_name_format ?? '') === 'original' ? 'selected' : '' }}>Sesuai Master Data</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1">Persentase Lebar Kop (%)</label>
                        <input type="number" name="skl_kop_percentage" min="40" max="100" value="{{ $setting->skl_kop_percentage ?? 100 }}" class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 font-bold">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1">Redaksi Pembuka SKL (Teks 1)</label>
                        <textarea name="skl_opening_text" rows="3" placeholder="Kosongkan untuk menggunakan redaksi resmi default..." class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 p-3">{{ $setting->skl_opening_text }}</textarea>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1">Redaksi Penutup SKL (Teks 4)</label>
                        <textarea name="skl_closing_text" rows="3" placeholder="Kosongkan untuk menggunakan redaksi penutup resmi default..." class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 p-3">{{ $setting->skl_closing_text }}</textarea>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-6 pt-1">
                    <input type="hidden" name="skl_show_average_row" value="0">
                    <label class="inline-flex items-center gap-2 font-bold text-slate-700 dark:text-slate-300 cursor-pointer">
                        <input type="checkbox" name="skl_show_average_row" value="1" {{ ($setting->skl_show_average_row ?? true) ? 'checked' : '' }} class="rounded text-indigo-600">
                        <span>Tampilkan Baris Rata-Rata Nilai</span>
                    </label>
                    <input type="hidden" name="skl_show_photo" value="0">
                    <label class="inline-flex items-center gap-2 font-bold text-slate-700 dark:text-slate-300 cursor-pointer">
                        <input type="checkbox" name="skl_show_photo" value="1" {{ ($setting->skl_show_photo ?? true) ? 'checked' : '' }} class="rounded text-indigo-600">
                        <span>Tampilkan Pas Foto 3×4 Siswa</span>
                    </label>
                    <input type="hidden" name="skl_show_curriculum_col" value="0">
                    <label class="inline-flex items-center gap-2 font-bold text-slate-700 dark:text-slate-300 cursor-pointer">
                        <input type="checkbox" name="skl_show_curriculum_col" value="1" {{ ($setting->skl_show_curriculum_col ?? false) ? 'checked' : '' }} class="rounded text-indigo-600">
                        <span>Tampilkan Kolom Keterangan Kurikulum</span>
                    </label>
                </div>

                <div class="pt-3 border-t border-slate-100 dark:border-slate-800 flex justify-end">
                    <button type="submit" class="px-6 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs shadow-md transition cursor-pointer">
                        💾 Simpan Template SKL &amp; Transkrip
                    </button>
                </div>
            </form>
        </div>
    @endif
</div>
@endsection

