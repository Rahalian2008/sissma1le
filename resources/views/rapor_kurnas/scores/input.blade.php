@extends('layouts.app')

@section('title', 'Input Nilai Akhir Rapor - Rapor Kurnas')

@section('content')
@php
    $isPtsMode = request()->query('mode') === 'pts';
    $totalStudentsCount = count($students ?? []);
    $filledRaporCount = collect($existingScores ?? [])->whereNotNull('score')->count();
    $filledPtsCount = collect($existingScores ?? [])->whereNotNull('mid_term_score')->count();
    $filledDescCount = collect($existingScores ?? [])->filter(fn ($s) => filled($s->full_description))->count();
@endphp
<div class="space-y-6">
    <!-- Sub-Navigasi Horizontal Rapor Kurnas -->
    @include('rapor_kurnas.partials.nav')

    <!-- Top Action & Selector Header -->
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 bg-white dark:bg-slate-900 border {{ $isPtsMode ? 'border-cyan-300 dark:border-cyan-800' : 'border-slate-200/80 dark:border-slate-800' }} rounded-2xl p-5 shadow-xs">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="text-xl sm:text-2xl font-black text-slate-800 dark:text-white flex items-center gap-2.5">
                    <span>{{ $isPtsMode ? '⏱️' : '📝' }}</span>
                    <span>{{ $isPtsMode ? 'Input Nilai Tengah Semester (PTS / STS)' : 'Penilaian Mata Pelajaran & Capaian TP' }}</span>
                </h1>
                @if($isPtsMode)
                    <span class="px-2.5 py-0.5 rounded-full bg-cyan-100 dark:bg-cyan-950 text-cyan-700 dark:text-cyan-300 text-[11px] font-black uppercase">Mode PTS</span>
                @endif
            </div>
            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-1">
                {{ $isPtsMode ? 'Fokus pengisian Nilai Tengah Semester (PTS/STS) sesuai menu Input Nilai PTS pada e-Rapor SMA.' : 'Input Nilai Akhir Rapor (0-100), tandai TP optimal & TP perlu bimbingan, lalu generate deskripsi capaian otomatis standar e-Rapor 2025.' }}
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <div class="inline-flex rounded-xl bg-slate-100 dark:bg-slate-800 p-1 text-xs font-bold">
                <a href="{{ route('rapor_kurnas.scores', ['course_class_id' => $selectedCourseClassId]) }}" class="px-3 py-1.5 rounded-lg transition {{ ! $isPtsMode ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-600 dark:text-slate-300 hover:text-indigo-600' }}">
                    Rapor Akhir
                </a>
                <a href="{{ route('rapor_kurnas.scores', ['course_class_id' => $selectedCourseClassId, 'mode' => 'pts']) }}" class="px-3 py-1.5 rounded-lg transition {{ $isPtsMode ? 'bg-cyan-600 text-white shadow-xs' : 'text-slate-600 dark:text-slate-300 hover:text-cyan-600' }}">
                    Nilai PTS/STS
                </a>
            </div>

            <form method="GET" action="{{ route('rapor_kurnas.scores') }}" class="flex items-center gap-2">
                @if($isPtsMode)
                    <input type="hidden" name="mode" value="pts">
                @endif
                <label class="text-xs font-bold text-slate-500 shrink-0">Pilih Kelas Mapel:</label>
                <select name="course_class_id" onchange="this.form.submit()" class="rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-800 dark:text-white text-xs px-3 py-2 font-semibold">
                    @forelse($courseClasses as $cc)
                        <option value="{{ $cc->id }}" {{ $selectedCourseClassId == $cc->id ? 'selected' : '' }}>
                            {{ $cc->subject->name ?? 'Mapel' }} — {{ $cc->schoolClass->name ?? 'Kelas' }} ({{ $cc->teacher->name ?? 'Guru' }})
                        </option>
                    @empty
                        <option value="">-- Belum ada rombel mapel --</option>
                    @endforelse
                </select>
            </form>

            @if($isCurriculum)
                <form method="POST" action="{{ route('rapor_kurnas.sync_course_classes') }}" class="inline">
                    @csrf
                    <button type="submit" class="px-3 py-2 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 hover:bg-indigo-100 dark:hover:bg-indigo-900 border border-indigo-200 dark:border-indigo-800 text-indigo-700 dark:text-indigo-300 font-bold text-xs flex items-center gap-1.5 transition cursor-pointer" title="Sinkronisasi otomatis semua rombel mapel dari Kurikulum Sekolah">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                        <span>Sinkron Mapel Kelas</span>
                    </button>
                </form>
            @endif
        </div>
    </div>

    <!-- Info Kurikulum Merdeka: Asal Sumber Mapel per Kelas -->
    <div class="p-4 rounded-2xl bg-indigo-50/70 dark:bg-indigo-950/30 border border-indigo-100 dark:border-indigo-900/50 text-indigo-950 dark:text-indigo-200 text-xs flex items-start gap-3">
        <div class="w-6 h-6 rounded-lg bg-indigo-600 text-white shrink-0 flex items-center justify-center font-bold text-xs">i</div>
        <div class="space-y-0.5 leading-relaxed">
            <div class="font-bold">Asal Sumber Mata Pelajaran Per Kelas (Otomatisasi Kurikulum Merdeka):</div>
            <p class="text-indigo-900/80 dark:text-indigo-300/80">
                Mata pelajaran per kelas diambil secara otomatis dari <strong>Kurikulum Satuan Pendidikan (KSP)</strong> yang memetakan setiap Rombongan Belajar (Fase E: Kelas X-1 s/d X-7; Fase F: Kelas XI & XII) dengan Mata Pelajaran Kurikulum dan Guru Pengampu masing-masing. Guru mapel dapat langsung memilih rombel yang diampunya untuk menginput nilai dan tujuan pembelajaran (TP).
            </p>
        </div>
    </div>

    @if($selectedCourse)
        <!-- Course Info Card -->
        <div class="bg-gradient-to-r from-indigo-900/10 via-indigo-600/5 to-transparent border border-indigo-200/60 dark:border-indigo-800/60 rounded-2xl p-4 flex flex-wrap items-center justify-between gap-4">
            <div class="flex flex-wrap items-center gap-4 text-xs">
                <div>
                    <span class="text-slate-400 block text-[11px]">Mata Pelajaran:</span>
                    <strong class="text-indigo-900 dark:text-indigo-300 font-extrabold text-sm">{{ $selectedCourse->subject->name ?? '-' }}</strong>
                </div>
                <div class="h-6 w-px bg-slate-200 dark:bg-slate-800 hidden sm:block"></div>
                <div>
                    <span class="text-slate-400 block text-[11px]">Rombongan Belajar:</span>
                    <strong class="text-slate-800 dark:text-white font-bold text-sm">{{ $selectedCourse->schoolClass->name ?? '-' }} (Tingkat {{ $selectedCourse->schoolClass->grade ?? '-' }})</strong>
                </div>
                <div class="h-6 w-px bg-slate-200 dark:bg-slate-800 hidden sm:block"></div>
                <div>
                    <span class="text-slate-400 block text-[11px]">Guru Pengampu:</span>
                    <strong class="text-slate-800 dark:text-white font-bold text-sm">{{ $selectedCourse->teacher->name ?? '-' }}</strong>
                </div>
                <div class="h-6 w-px bg-slate-200 dark:bg-slate-800 hidden sm:block"></div>
                <div>
                    <span class="text-slate-400 block text-[11px]">Jumlah Siswa:</span>
                    <span class="px-2 py-0.5 rounded-full bg-indigo-100 dark:bg-indigo-950 text-indigo-700 dark:text-indigo-300 font-black text-xs">{{ count($students) }} Siswa</span>
                </div>
            </div>

            <!-- Import / Export Excel Actions -->
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <a href="{{ route('rapor_kurnas.scores.template', ['courseClass' => $selectedCourse->id, 'mode' => $isPtsMode ? 'pts' : 'rapor']) }}" class="px-3 py-1.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 hover:bg-emerald-100 dark:hover:bg-emerald-900 border border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300 font-bold text-xs transition inline-flex items-center gap-1.5">
                    <span>📥</span>
                    <span>Format Excel (.xlsx)</span>
                </a>

                <button type="button" onclick="document.getElementById('modalImportExcel').classList.remove('hidden')" class="px-3 py-1.5 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 hover:bg-indigo-100 dark:hover:bg-indigo-900 border border-indigo-200 dark:border-indigo-800 text-indigo-700 dark:text-indigo-300 font-bold text-xs transition inline-flex items-center gap-1.5 cursor-pointer">
                    <span>📤</span>
                    <span>Import Excel</span>
                </button>

                <button type="button" onclick="autoGenerateAllDescriptions()" class="px-3 py-1.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-black text-xs shadow-xs transition inline-flex items-center gap-1.5 cursor-pointer">
                    <span>⚡</span>
                    <span>Generate Otomatis Semua</span>
                </button>
            </div>
        </div>

        <!-- Status Nilai Terkirim (e-Rapor SMA /nilaiterkirim) -->
        <div class="bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-2xl px-4 py-3 flex flex-wrap items-center justify-between gap-3 text-xs shadow-xs">
            <div class="flex flex-wrap items-center gap-3">
                <span class="font-bold text-slate-700 dark:text-slate-200">📤 Status Nilai Terkirim:</span>
                <span class="px-2.5 py-1 rounded-lg bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 font-bold">
                    Nilai Rapor: {{ $filledRaporCount }}/{{ $totalStudentsCount }}
                </span>
                <span class="px-2.5 py-1 rounded-lg bg-cyan-50 dark:bg-cyan-950/60 text-cyan-700 dark:text-cyan-300 font-bold">
                    Nilai PTS: {{ $filledPtsCount }}/{{ $totalStudentsCount }}
                </span>
                <span class="px-2.5 py-1 rounded-lg bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 font-bold">
                    Deskripsi: {{ $filledDescCount }}/{{ $totalStudentsCount }}
                </span>
            </div>
            @php
                $isCompleteSent = $totalStudentsCount > 0 && $filledRaporCount >= $totalStudentsCount && $filledDescCount >= $totalStudentsCount;
            @endphp
            <span class="px-3 py-1 rounded-full font-black text-[11px] {{ $isCompleteSent ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/60 dark:text-emerald-300' : ($filledRaporCount > 0 || $filledPtsCount > 0 ? 'bg-amber-100 text-amber-700 dark:bg-amber-900/60 dark:text-amber-300' : 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400') }}">
                {{ $isCompleteSent ? '✅ Terkirim Lengkap' : ($filledRaporCount > 0 || $filledPtsCount > 0 ? '⏳ Terkirim Sebagian' : 'Belum Dikirim') }}
            </span>
        </div>

        @if($learningGoals->isEmpty())
            <div class="p-4 rounded-2xl bg-amber-50 dark:bg-amber-950/40 border border-amber-300 dark:border-amber-800 text-amber-900 dark:text-amber-300 text-xs flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-2 max-w-2xl">
                    <span class="text-lg">⚠️</span>
                    <span>Belum ada Tujuan Pembelajaran (TP) untuk mapel <strong>{{ $selectedCourse->subject->name }}</strong> di semester ini. Anda dapat meng-generate TP Standar secara instan atau menambahkan secara mandiri agar deskripsi capaian rapor terisi otomatis.</span>
                </div>
                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <form action="{{ route('rapor_kurnas.learning_goals.sync_from_lms') }}" method="POST">
                        @csrf
                        <input type="hidden" name="subject_id" value="{{ $selectedCourse->subject_id }}">
                        <input type="hidden" name="grade" value="{{ $selectedCourse->schoolClass->grade ?? 'X' }}">
                        <input type="hidden" name="semester" value="{{ $setting->semester }}">
                        <input type="hidden" name="redirect_course" value="{{ $selectedCourse->id }}">
                        <button type="submit" class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold whitespace-nowrap flex items-center gap-1.5 shadow-xs cursor-pointer">
                            <span>🔄</span>
                            <span>Tarik TP dari LMS</span>
                        </button>
                    </form>
                    <form action="{{ route('rapor_kurnas.learning_goals.generate_default') }}" method="POST">
                        @csrf
                        <input type="hidden" name="subject_id" value="{{ $selectedCourse->subject_id }}">
                        <input type="hidden" name="grade" value="{{ $selectedCourse->schoolClass->grade ?? 'X' }}">
                        <input type="hidden" name="semester" value="{{ $setting->semester }}">
                        <input type="hidden" name="redirect_course" value="{{ $selectedCourse->id }}">
                        <button type="submit" class="px-3.5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold whitespace-nowrap flex items-center gap-1.5 shadow-xs cursor-pointer">
                            <span>⚡</span>
                            <span>Generate TP Standar</span>
                        </button>
                    </form>
                    <a href="{{ route('rapor_kurnas.learning_goals', ['subject_id' => $selectedCourse->subject_id]) }}" class="px-3.5 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white font-bold whitespace-nowrap">
                        + Tambah TP Mandiri
                    </a>
                </div>
            </div>
        @endif

        <!-- Form Input Nilai Masal -->
        <form action="{{ route('rapor_kurnas.scores.store') }}" method="POST">
            @csrf
            <input type="hidden" name="course_class_id" value="{{ $selectedCourse->id }}">

            <div class="bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-2xl shadow-xs overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs min-w-[1180px]">
                        <thead class="bg-slate-50 dark:bg-slate-800/60 text-slate-500 dark:text-slate-400 font-bold uppercase tracking-wider text-[11px] border-b border-slate-200/80 dark:border-slate-800">
                            <tr>
                                <th class="p-3 w-12 text-center shrink-0">No</th>
                                <th class="p-3 w-52 shrink-0">Nama Siswa / NISN</th>
                                <th class="p-3 w-32 text-center shrink-0">
                                    <div class="font-bold text-slate-700 dark:text-slate-200">Nilai Akhir Rapor</div>
                                    <button type="button" onclick="promptQuickFillScore()" class="text-[10px] text-indigo-600 dark:text-indigo-400 hover:underline cursor-pointer font-semibold capitalize">
                                        ⚡ isi seragam
                                    </button>
                                </th>
                                <th class="p-3 w-28 text-center shrink-0 {{ $isPtsMode ? 'bg-cyan-100/80 dark:bg-cyan-950/60' : '' }}">
                                    <div class="font-bold {{ $isPtsMode ? 'text-cyan-800 dark:text-cyan-200' : 'text-slate-700 dark:text-slate-200' }}">Nilai PTS/STS</div>
                                    <button type="button" onclick="promptQuickFillPts()" class="text-[10px] text-cyan-600 dark:text-cyan-400 hover:underline cursor-pointer font-semibold capitalize">
                                        ⚡ isi seragam
                                    </button>
                                </th>
                                <th class="p-3 w-72 min-w-[280px]">
                                    <div class="flex items-center justify-between gap-1">
                                        <span class="text-emerald-700 dark:text-emerald-400 font-bold whitespace-nowrap">✨ Capaian Tertinggi (Optimal)</span>
                                        <div class="flex items-center gap-1.5 text-[10px] font-medium">
                                            <button type="button" onclick="checkAllOptimalFirstTP()" class="text-emerald-600 dark:text-emerald-400 hover:underline cursor-pointer" title="Centang TP 1 untuk semua siswa">Pilih TP 1</button>
                                            <span>•</span>
                                            <button type="button" onclick="uncheckAllOptimal()" class="text-slate-400 hover:underline cursor-pointer">Reset</button>
                                        </div>
                                    </div>
                                </th>
                                <th class="p-3 w-72 min-w-[280px]">
                                    <div class="flex items-center justify-between gap-1">
                                        <span class="text-rose-700 dark:text-rose-400 font-bold whitespace-nowrap">⚠️ Perlu Peningkatan</span>
                                        <button type="button" onclick="uncheckAllImprovement()" class="text-[10px] text-slate-400 hover:underline cursor-pointer font-medium">Reset</button>
                                    </div>
                                </th>
                                <th class="p-3 min-w-[340px]">
                                    <div class="flex items-center justify-between gap-1">
                                        <span class="font-bold text-slate-700 dark:text-slate-200 whitespace-nowrap">Deskripsi Capaian Rapor (Otomatis / Edit Manual)</span>
                                        <button type="button" onclick="autoGenerateAllDescriptions()" class="text-[10px] text-indigo-600 dark:text-indigo-400 font-bold hover:underline cursor-pointer whitespace-nowrap">
                                            ⚡ Generate Semua
                                        </button>
                                    </div>
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach($students as $index => $student)
                                @php
                                    $scoreData = $existingScores->get($student->id);
                                    $optimalIds = $scoreData?->optimal_tp_ids ?? [];
                                    $improvementIds = $scoreData?->improvement_tp_ids ?? [];
                                @endphp
                                <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/30 transition student-row" data-student-id="{{ $student->id }}">
                                    <td class="p-3 text-center text-slate-400 font-mono">
                                        {{ $index + 1 }}
                                        <input type="hidden" name="scores[{{ $index }}][student_id]" value="{{ $student->id }}">
                                    </td>
                                    <td class="p-3">
                                        <div class="font-bold text-slate-800 dark:text-white">{{ $student->name }}</div>
                                        <div class="text-[10px] text-slate-400 font-mono">NISN: {{ $student->nisn ?? '-' }}</div>
                                    </td>
                                    <td class="p-3 text-center">
                                        <input type="number" 
                                               step="0.01" 
                                               min="0" 
                                               max="100" 
                                               name="scores[{{ $index }}][score]" 
                                               id="score_input_{{ $index }}"
                                               value="{{ $scoreData?->score }}" 
                                               placeholder="0-100" 
                                               oninput="handleScoreChange({{ $index }}, this.value)"
                                               class="w-20 text-center font-black rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-800 dark:text-white text-xs px-2 py-1.5 focus:border-indigo-500 focus:bg-white score-input transition">
                                    </td>
                                    <td class="p-3 text-center">
                                        <input type="number" 
                                               step="0.01" 
                                               min="0" 
                                               max="100" 
                                               name="scores[{{ $index }}][mid_term_score]" 
                                               id="pts_input_{{ $index }}"
                                               value="{{ $scoreData?->mid_term_score }}" 
                                               placeholder="0-100" 
                                               class="w-20 text-center font-black rounded-xl border {{ $isPtsMode ? 'border-cyan-400 ring-2 ring-cyan-400/40 bg-cyan-50 dark:bg-cyan-950/50' : 'border-cyan-200 dark:border-cyan-800 bg-cyan-50/50 dark:bg-cyan-950/30' }} text-cyan-800 dark:text-cyan-200 text-xs px-2 py-1.5 focus:border-cyan-500 pts-input transition">
                                    </td>
                                    <td class="p-3">
                                        <div class="space-y-1.5 max-h-28 overflow-y-auto pr-1 scrollbar-thin">
                                            @forelse($learningGoals as $goal)
                                                <label class="flex items-center gap-1.5 py-1 px-1.5 rounded-lg hover:bg-emerald-50 dark:hover:bg-emerald-950/40 text-[11px] text-slate-700 dark:text-slate-300 cursor-pointer transition select-none min-w-0">
                                                    <input type="checkbox" 
                                                           name="scores[{{ $index }}][optimal_tp][]" 
                                                           value="{{ $goal->id }}" 
                                                           data-desc="{{ $goal->description }}" 
                                                           class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500 tp-optimal-check shrink-0 cursor-pointer" 
                                                           onchange="updateRowDescription({{ $index }})"
                                                           {{ in_array($goal->id, $optimalIds) ? 'checked' : '' }}>
                                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold font-mono shrink-0 whitespace-nowrap bg-emerald-100 text-emerald-800 dark:bg-emerald-950/80 dark:text-emerald-300 border border-emerald-300/80 dark:border-emerald-700/60">
                                                        {{ $goal->code }}
                                                    </span>
                                                    <span class="truncate text-[10px] text-slate-500 dark:text-slate-400 min-w-0" title="{{ $goal->description }}">{{ $goal->description }}</span>
                                                </label>
                                            @empty
                                                <span class="text-[10px] text-slate-400 dark:text-slate-500 italic block py-1">Belum ada TP terdaftar</span>
                                            @endforelse
                                        </div>
                                    </td>
                                    <td class="p-3">
                                        <div class="space-y-1.5 max-h-28 overflow-y-auto pr-1 scrollbar-thin">
                                            @forelse($learningGoals as $goal)
                                                <label class="flex items-center gap-1.5 py-1 px-1.5 rounded-lg hover:bg-rose-50 dark:hover:bg-rose-950/40 text-[11px] text-slate-700 dark:text-slate-300 cursor-pointer transition select-none min-w-0">
                                                    <input type="checkbox" 
                                                           name="scores[{{ $index }}][improvement_tp][]" 
                                                           value="{{ $goal->id }}" 
                                                           data-desc="{{ $goal->description }}" 
                                                           class="rounded border-slate-300 text-rose-600 focus:ring-rose-500 tp-improvement-check shrink-0 cursor-pointer" 
                                                           onchange="updateRowDescription({{ $index }})"
                                                           {{ in_array($goal->id, $improvementIds) ? 'checked' : '' }}>
                                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold font-mono shrink-0 whitespace-nowrap bg-rose-100 text-rose-800 dark:bg-rose-950/80 dark:text-rose-300 border border-rose-300/80 dark:border-rose-700/60">
                                                        {{ $goal->code }}
                                                    </span>
                                                    <span class="truncate text-[10px] text-slate-500 dark:text-slate-400 min-w-0" title="{{ $goal->description }}">{{ $goal->description }}</span>
                                                </label>
                                            @empty
                                                <span class="text-[10px] text-slate-400 dark:text-slate-500 italic block py-1">Belum ada TP terdaftar</span>
                                            @endforelse
                                        </div>
                                    </td>
                                    <td class="p-3">
                                        <textarea name="scores[{{ $index }}][full_description]" 
                                                  id="desc_{{ $index }}" 
                                                  rows="2" 
                                                  placeholder="Deskripsi capaian rapor akan otomatis terisi saat TP dicentang..." 
                                                  class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-800 dark:text-white text-[11px] p-2 leading-relaxed font-sans focus:border-indigo-500 min-w-[320px]">{{ $scoreData?->full_description }}</textarea>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="p-4 bg-slate-50 dark:bg-slate-800/60 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between">
                    <p class="text-xs text-slate-500">
                        Pastikan memeriksa seluruh nilai dan deskripsi sebelum menekan tombol simpan.
                    </p>
                    <button type="submit" class="px-6 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs shadow-md shadow-indigo-600/30 transition cursor-pointer flex items-center gap-2">
                        <span>💾</span>
                        <span>Simpan Seluruh Nilai Rapor</span>
                    </button>
                </div>
            </div>
        </form>
    @else
        <div class="p-12 text-center bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-3xl text-slate-400">
            <span class="text-4xl block mb-3">📚</span>
            <h3 class="text-base font-bold text-slate-700 dark:text-slate-300">Belum ada kelas mapel yang dipilih</h3>
            <p class="text-xs text-slate-400 mt-1">Silakan pilih kelas mata pelajaran pada menu di atas untuk mulai menginput nilai.</p>
        </div>
    @endif
</div>

<!-- Modal Import Excel -->
@if($selectedCourse)
<div id="modalImportExcel" class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/60 backdrop-blur-xs p-2 sm:p-4 overflow-y-auto hidden">
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-t-3xl sm:rounded-3xl max-w-lg w-full max-h-[92dvh] my-auto overflow-y-auto p-4 sm:p-6 shadow-2xl text-slate-800 dark:text-white space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
            <h3 class="text-base font-bold flex items-center gap-2">
                <span>📊</span>
                <span>Import Nilai Guru dari File Excel</span>
            </h3>
            <button type="button" onclick="document.getElementById('modalImportExcel').classList.add('hidden')" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 text-lg cursor-pointer">✕</button>
        </div>

        <div class="p-3.5 rounded-2xl bg-emerald-50/80 dark:bg-emerald-950/30 border border-emerald-200/80 dark:border-emerald-800/60 text-[11px] text-emerald-950 dark:text-emerald-200 space-y-1.5 leading-relaxed">
            <p class="font-bold">✨ Bisa Langsung Impor File Excel yang Sudah Jadi</p>
            <ul class="list-disc pl-4 space-y-0.5 text-emerald-900/90 dark:text-emerald-300/90">
                <li>Mendukung <strong>Format Excel (.xlsx)</strong> resmi dari tombol <em>Format Excel (.xlsx)</em> maupun <strong>file Excel milik guru sendiri / ekspor Buku Nilai LMS</strong> (<code>.xlsx</code> atau <code>.xls</code>).</li>
                <li>Sistem otomatis mencocokkan siswa berdasarkan <strong>NISN / NIS / Nama Siswa</strong> serta mengenali kolom <strong>Nilai Akhir Rapor</strong>, <strong>Nilai PTS/STS</strong>, atau <strong>Nilai</strong>.</li>
            </ul>
        </div>

        <form action="{{ route('rapor_kurnas.scores.import', $selectedCourse->id) }}" method="POST" enctype="multipart/form-data" class="space-y-4 text-xs">
            @csrf
            <div class="space-y-1.5">
                <label class="block font-bold text-slate-700 dark:text-slate-300">
                    Pilih File Excel (.xlsx / .xls) <span class="text-rose-500">*</span>
                </label>
                <input type="file" name="excel_file" accept=".xlsx,.xls,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/vnd.ms-excel" required class="w-full text-xs rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 p-2 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-indigo-50 dark:file:bg-indigo-950 file:text-indigo-700 dark:file:text-indigo-300 hover:file:bg-indigo-100 cursor-pointer">
            </div>

            <div class="space-y-1.5">
                <label class="block font-bold text-slate-700 dark:text-slate-300">
                    Pemetaan Kolom &ldquo;Nilai&rdquo; Tunggal
                </label>
                <select name="import_target" class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-800 dark:text-white text-xs px-3 py-2 font-semibold">
                    <option value="auto" {{ ! $isPtsMode ? 'selected' : '' }}>Otomatis (Kolom Rapor &rarr; Nilai Rapor; Kolom PTS &rarr; Nilai PTS/STS)</option>
                    <option value="rapor">Simpan kolom &ldquo;Nilai / Skor&rdquo; ke Nilai Akhir Rapor</option>
                    <option value="pts" {{ $isPtsMode ? 'selected' : '' }}>Simpan kolom &ldquo;Nilai / Skor&rdquo; ke Nilai PTS / STS</option>
                </select>
            </div>

            <label class="flex items-start gap-2.5 p-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/80 dark:border-slate-700/60 cursor-pointer select-none">
                <input type="hidden" name="auto_generate_description" value="0">
                <input type="checkbox" name="auto_generate_description" value="1" checked class="mt-0.5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                <span class="text-[11px] text-slate-600 dark:text-slate-300 leading-relaxed">
                    <strong>Otomatis lengkapi Deskripsi Capaian dari TP</strong> apabila file Excel belum memuat kolom deskripsi.
                </span>
            </label>

            <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100 dark:border-slate-800">
                <button type="button" onclick="document.getElementById('modalImportExcel').classList.add('hidden')" class="px-4 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 font-bold text-xs cursor-pointer">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 font-bold text-xs text-white shadow-md cursor-pointer">Upload &amp; Import Excel</button>
            </div>
        </form>
    </div>
</div>
@endif

<script>
function updateRowDescription(rowIndex) {
    const row = document.querySelectorAll('.student-row')[rowIndex];
    if (!row) return;

    const optimalChecks = row.querySelectorAll('.tp-optimal-check:checked');
    const improveChecks = row.querySelectorAll('.tp-improvement-check:checked');

    const optimalDescs = Array.from(optimalChecks).map(c => c.getAttribute('data-desc')).filter(Boolean);
    const improveDescs = Array.from(improveChecks).map(c => c.getAttribute('data-desc')).filter(Boolean);

    let parts = [];
    if (optimalDescs.length > 0) {
        parts.push(`Mencapai Kompetensi dengan sangat baik dalam hal ${optimalDescs.join(', ')}.`);
    }
    if (improveDescs.length > 0) {
        parts.push(`Perlu peningkatan dalam hal ${improveDescs.join(', ')}.`);
    }

    const descField = document.getElementById(`desc_${rowIndex}`);
    if (descField) {
        descField.value = parts.join(' ');
    }
}

function handleScoreChange(rowIndex, scoreVal) {
    if (!scoreVal || isNaN(scoreVal)) return;
    const val = parseFloat(scoreVal);
    const row = document.querySelectorAll('.student-row')[rowIndex];
    if (!row) return;

    const optimalChecks = row.querySelectorAll('.tp-optimal-check');
    const improveChecks = row.querySelectorAll('.tp-improvement-check');
    if (optimalChecks.length === 0) return;

    // Cek apakah siswa sudah punya centang manual
    const anyChecked = row.querySelector('.tp-optimal-check:checked') || row.querySelector('.tp-improvement-check:checked');

    if (!anyChecked) {
        if (val >= 75) {
            // Lulus / Memenuhi KKTP: otomatis centang TP 1 dan TP 2 sebagai capaian optimal
            if (optimalChecks[0]) optimalChecks[0].checked = true;
            if (optimalChecks[1] && val >= 82) optimalChecks[1].checked = true;
            updateRowDescription(rowIndex);
        } else {
            // Belum memenuhi KKTP: capaian optimal TP 1 dan perlu peningkatan pada TP terakhir
            if (optimalChecks[0]) optimalChecks[0].checked = true;
            const lastImprove = improveChecks[improveChecks.length - 1];
            if (lastImprove) lastImprove.checked = true;
            updateRowDescription(rowIndex);
        }
    }
}

function promptQuickFillScore() {
    const val = prompt('Masukkan nilai akhir rapor seragam untuk seluruh siswa yang belum terisi (0 - 100):', '85');
    if (val === null || val.trim() === '') return;
    const num = parseFloat(val);
    if (isNaN(num) || num < 0 || num > 100) {
        alert('Nilai harus berupa angka valid antara 0 sampai 100.');
        return;
    }
    const inputs = document.querySelectorAll('.score-input');
    inputs.forEach((input, idx) => {
        if (!input.value || input.value.trim() === '') {
            input.value = num;
            handleScoreChange(idx, num);
        }
    });
}

function promptQuickFillPts() {
    const val = prompt('Masukkan nilai PTS/STS seragam untuk seluruh siswa yang belum terisi (0 - 100):', '80');
    if (val === null || val.trim() === '') return;
    const num = parseFloat(val);
    if (isNaN(num) || num < 0 || num > 100) {
        alert('Nilai harus berupa angka valid antara 0 sampai 100.');
        return;
    }
    const inputs = document.querySelectorAll('.pts-input');
    inputs.forEach((input) => {
        if (!input.value || input.value.trim() === '') {
            input.value = num;
        }
    });
}

function checkAllOptimalFirstTP() {
    const rows = document.querySelectorAll('.student-row');
    rows.forEach((row, idx) => {
        const firstOpt = row.querySelector('.tp-optimal-check');
        if (firstOpt) {
            firstOpt.checked = true;
            updateRowDescription(idx);
        }
    });
}

function uncheckAllOptimal() {
    const rows = document.querySelectorAll('.student-row');
    rows.forEach((row, idx) => {
        row.querySelectorAll('.tp-optimal-check').forEach(c => c.checked = false);
        updateRowDescription(idx);
    });
}

function uncheckAllImprovement() {
    const rows = document.querySelectorAll('.student-row');
    rows.forEach((row, idx) => {
        row.querySelectorAll('.tp-improvement-check').forEach(c => c.checked = false);
        updateRowDescription(idx);
    });
}

function autoGenerateAllDescriptions() {
    const rows = document.querySelectorAll('.student-row');
    if (rows.length === 0) return;

    let anyCheckedCount = 0;
    rows.forEach(r => {
        if (r.querySelector('.tp-optimal-check:checked') || r.querySelector('.tp-improvement-check:checked')) {
            anyCheckedCount++;
        }
    });

    // Jika belum ada TP yang dicentang sama sekali, jalankan auto-setup cerdas
    if (anyCheckedCount === 0) {
        const autoSetup = confirm(
            'Belum ada Tujuan Pembelajaran (TP) yang dicentang.\n\n' +
            'Apakah Anda ingin sistem mencentang TP Capaian Optimal secara otomatis untuk seluruh siswa dan langsung mengisikan Deskripsi Capaian Rapor resmi?'
        );
        if (autoSetup) {
            rows.forEach((row, idx) => {
                const scoreInp = row.querySelector('.score-input');
                if (!scoreInp.value || scoreInp.value.trim() === '') {
                    scoreInp.value = 85; // Set default nilai jika masih kosong
                }
                const val = parseFloat(scoreInp.value) || 85;
                const opts = row.querySelectorAll('.tp-optimal-check');
                const imps = row.querySelectorAll('.tp-improvement-check');

                if (val >= 75) {
                    if (opts[0]) opts[0].checked = true;
                    if (opts[1]) opts[1].checked = true;
                } else {
                    if (opts[0]) opts[0].checked = true;
                    if (imps[imps.length - 1]) imps[imps.length - 1].checked = true;
                }
                updateRowDescription(idx);
            });
            alert('✨ Berhasil mengotomatiskan TP dan men-generate seluruh Deskripsi Capaian Rapor!');
            return;
        }
    }

    // Refresh seluruh deskripsi dari centangan yang ada
    rows.forEach((row, idx) => {
        updateRowDescription(idx);
    });
    alert('Deskripsi capaian rapor seluruh siswa berhasil diperbarui sesuai TP yang dicentang!');
}
</script>
@endsection

