@extends('layouts.app')

@section('title', 'Input Nilai Akhir Rapor - Rapor Kurnas')

@section('content')
@php
    $totalStudentsCount = count($students ?? []);
    $filledRaporCount = collect($existingScores ?? [])->whereNotNull('score')->count();
    $filledDescCount = collect($existingScores ?? [])->filter(fn ($s) => filled($s->full_description))->count();
@endphp
<div class="space-y-2.5">
    <!-- Sub-Navigasi Horizontal Rapor Kurnas -->
    @include('rapor_kurnas.partials.nav')

    <!-- Unified Compact Toolbar: Judul, Pilih Rombel Mapel, Info KSP & Aksi -->
    <div class="bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-2xl p-3 sm:px-4 sm:py-3 shadow-xs space-y-2.5">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-2.5">
            <div class="flex flex-wrap items-center gap-2 min-w-0">
                <h1 class="text-base sm:text-lg font-black text-slate-800 dark:text-white flex items-center gap-2">
                    <span>📝</span>
                    <span>Input Nilai Akhir Rapor &amp; TP</span>
                </h1>
                <button type="button" onclick="document.getElementById('kspInfoNote').classList.toggle('hidden')" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-indigo-50 dark:bg-indigo-950/60 border border-indigo-200/80 dark:border-indigo-800/70 text-[10px] font-bold text-indigo-700 dark:text-indigo-300 hover:bg-indigo-100 cursor-pointer transition" title="Asal Sumber Mata Pelajaran Per Kelas (Otomatisasi Kurikulum Merdeka / KSP)">
                    <span>ℹ️</span>
                    <span>Sumber KSP</span>
                </button>
            </div>

            <div class="flex flex-wrap items-center gap-2 min-w-0">
                <form method="GET" action="{{ route('rapor_kurnas.scores') }}" class="flex items-center gap-1.5 min-w-0 flex-1 sm:flex-initial">
                    <label class="text-[11px] font-bold text-slate-500 shrink-0 hidden sm:inline">Kelas Mapel:</label>
                    <select name="course_class_id" onchange="this.form.submit()" class="w-full sm:w-auto max-w-full sm:max-w-xs lg:max-w-sm rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-800 dark:text-white text-xs px-2.5 py-1.5 font-semibold truncate">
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
                    <form method="POST" action="{{ route('rapor_kurnas.sync_course_classes') }}" class="inline shrink-0">
                        @csrf
                        <button type="submit" class="px-2.5 py-1.5 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 hover:bg-indigo-100 dark:hover:bg-indigo-900 border border-indigo-200 dark:border-indigo-800 text-indigo-700 dark:text-indigo-300 font-bold text-xs flex items-center gap-1.5 transition cursor-pointer" title="Sinkronisasi otomatis semua rombel mapel dari Kurikulum Sekolah">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                            <span>Sinkron Mapel</span>
                        </button>
                    </form>
                @endif
            </div>
        </div>

        <!-- Ringkasan Info KSP (Tersembunyi default agar tampilan muat 1 layar) -->
        <div id="kspInfoNote" class="hidden px-3 py-2 rounded-xl bg-indigo-50/70 dark:bg-indigo-950/30 border border-indigo-100 dark:border-indigo-900/50 text-indigo-950 dark:text-indigo-200 text-[11px] leading-relaxed">
            <strong>Asal Sumber Mata Pelajaran Per Kelas (Otomatisasi KSP):</strong> Mapel per kelas dipetakan otomatis dari Kurikulum Satuan Pendidikan (Fase E: Kelas X; Fase F: Kelas XI &amp; XII) beserta guru pengampunya.
        </div>

        @if($selectedCourse)
            @php
                $isCompleteSent = $totalStudentsCount > 0 && $filledRaporCount >= $totalStudentsCount && $filledDescCount >= $totalStudentsCount;
            @endphp
            <div class="pt-2 border-t border-slate-100 dark:border-slate-800/80 flex flex-wrap items-center justify-between gap-2 text-xs">
                <!-- Info Mapel, Rombel, Guru & Status dalam 1 baris ringkas -->
                <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
                    <span class="px-2 py-0.5 rounded-lg bg-indigo-50 dark:bg-indigo-950/60 text-indigo-800 dark:text-indigo-300 font-extrabold border border-indigo-200/70 dark:border-indigo-800/60">
                        {{ $selectedCourse->subject->name ?? '-' }}
                    </span>
                    <span class="px-2 py-0.5 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 font-bold">
                        {{ $selectedCourse->schoolClass->name ?? '-' }}
                    </span>
                    <span class="hidden sm:inline text-slate-500 dark:text-slate-400 font-medium">
                        • {{ $selectedCourse->teacher->name ?? '-' }}
                    </span>
                    <span class="px-2 py-0.5 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 font-bold">
                        {{ $totalStudentsCount }} Siswa
                    </span>
                    <span class="px-2 py-0.5 rounded-lg bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 font-bold">
                        Nilai: {{ $filledRaporCount }}/{{ $totalStudentsCount }}
                    </span>
                    <span class="px-2 py-0.5 rounded-lg bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 font-bold">
                        Deskripsi: {{ $filledDescCount }}/{{ $totalStudentsCount }}
                    </span>
                    <span class="px-2 py-0.5 rounded-full font-black text-[10px] {{ $isCompleteSent ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/60 dark:text-emerald-300' : ($filledRaporCount > 0 ? 'bg-amber-100 text-amber-700 dark:bg-amber-900/60 dark:text-amber-300' : 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400') }}">
                        {{ $isCompleteSent ? '✅ Lengkap' : ($filledRaporCount > 0 ? '⏳ Sebagian' : 'Belum Dikirim') }}
                    </span>
                </div>

                <!-- Import / Export Excel & Auto Generate Actions -->
                <div class="flex flex-wrap items-center gap-1.5 shrink-0">
                    <a href="{{ route('rapor_kurnas.scores.template', ['courseClass' => $selectedCourse->id]) }}" class="px-2.5 py-1 rounded-lg bg-emerald-50 dark:bg-emerald-950/60 hover:bg-emerald-100 dark:hover:bg-emerald-900 border border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300 font-bold text-[11px] transition inline-flex items-center gap-1">
                        <span>📥</span>
                        <span>Format Excel (.xlsx)</span>
                    </a>

                    <button type="button" onclick="document.getElementById('modalImportExcel').classList.remove('hidden')" class="px-2.5 py-1 rounded-lg bg-indigo-50 dark:bg-indigo-950/60 hover:bg-indigo-100 dark:hover:bg-indigo-900 border border-indigo-200 dark:border-indigo-800 text-indigo-700 dark:text-indigo-300 font-bold text-[11px] transition inline-flex items-center gap-1 cursor-pointer">
                        <span>📤</span>
                        <span>Import Excel</span>
                    </button>

                    <a href="{{ route('rapor_kurnas.scores.export', ['courseClass' => $selectedCourse->id]) }}" title="Cetak / unduh rekap nilai kelas jadi format Excel (.xlsx)" class="px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[11px] shadow-xs transition inline-flex items-center gap-1">
                        <span>📊</span>
                        <span>Cetak Nilai Excel (.xlsx)</span>
                    </a>

                    <button type="button" onclick="autoGenerateAllDescriptions()" class="px-2.5 py-1 rounded-lg bg-amber-500 hover:bg-amber-400 text-slate-950 font-black text-[11px] shadow-xs transition inline-flex items-center gap-1 cursor-pointer">
                        <span>⚡</span>
                        <span>Generate Otomatis</span>
                    </button>

                    <a href="{{ route('rapor_kurnas.saved_scores', ['course_class_id' => $selectedCourse->id]) }}" class="px-2.5 py-1 rounded-lg bg-emerald-50 dark:bg-emerald-950/60 hover:bg-emerald-100 border border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300 font-bold text-[11px] transition inline-flex items-center gap-1">
                        <span>✅</span>
                        <span>Nilai Tersimpan</span>
                    </a>

                    <button type="button" id="btnToggleScoreViewport" onclick="toggleScoreViewportMode()" class="hidden lg:inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 font-bold text-[11px] transition cursor-pointer" title="Ubah antara mode muat 1 layar atau tampilkan seluruh tabel">
                        <span>⛶</span>
                        <span id="labelToggleScoreViewport">Bentangkan</span>
                    </button>
                </div>
            </div>
        @endif
    </div>

    @if($selectedCourse)
        @if($learningGoals->isEmpty())
            <div class="px-3.5 py-2.5 rounded-2xl bg-amber-50 dark:bg-amber-950/40 border border-amber-300 dark:border-amber-800 text-amber-900 dark:text-amber-300 text-xs flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <span>⚠️</span>
                    <span>Belum ada Tujuan Pembelajaran (TP) untuk <strong>{{ $selectedCourse->subject->name }}</strong> semester ini.</span>
                </div>
                <div class="flex flex-wrap items-center gap-1.5 shrink-0">
                    @if($isCurriculum)
                        <form method="POST" action="{{ route('rapor_kurnas.backup_restore.direct_sync_from_erapor') }}" class="inline">
                            @csrf
                            <button type="submit" onclick="return confirm('Tarik nilai, TP, dan deskripsi terbaru dari {{ $setting->resolvedEraporWebUrl() }}?')"
                                    class="px-2.5 py-1 rounded-lg bg-teal-600 hover:bg-teal-700 text-white font-bold text-[11px] whitespace-nowrap cursor-pointer">
                                ⚡ Tarik Nilai &amp; TP e-Rapor
                            </button>
                        </form>
                    @endif
                    <a href="{{ route('rapor_kurnas.learning_goals', ['subject_id' => $selectedCourse->subject_id, 'grade' => $selectedCourse->schoolClass->grade ?? 'X', 'semester' => $setting->semester]) }}" class="px-2.5 py-1 rounded-lg bg-amber-600 hover:bg-amber-700 text-white font-bold text-[11px] whitespace-nowrap">
                        + Tambah / Impor TP
                    </a>
                </div>
            </div>
        @endif

        <!-- Form Input Nilai Masal (Fleksibel & Muat 1 Layar) -->
        <form action="{{ route('rapor_kurnas.scores.store') }}" method="POST">
            @csrf
            <input type="hidden" name="course_class_id" value="{{ $selectedCourse->id }}">

            <div class="bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-2xl shadow-xs overflow-hidden">
                @if($learningGoals->isNotEmpty())
                    <!-- Referensi TP Ringkas (Cukup tampil 1x di atas tabel agar baris siswa tidak memanjang) -->
                    <div class="px-3 py-2 bg-slate-50/90 dark:bg-slate-800/50 border-b border-slate-200/80 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2 text-[11px]">
                        <div id="tpReferenceList" class="flex flex-wrap items-center gap-x-3 gap-y-1 min-w-0 flex-1">
                            <span class="font-black text-slate-500 dark:text-slate-400 uppercase text-[10px] shrink-0">Referensi TP:</span>
                            @foreach($learningGoals as $goal)
                                <span class="inline-flex items-center gap-1 min-w-0 max-w-full sm:max-w-[260px]" title="{{ $goal->code }}: {{ $goal->description }}">
                                    <span class="px-1.5 py-0.5 rounded bg-indigo-100 dark:bg-indigo-950 text-indigo-700 dark:text-indigo-300 font-mono font-bold text-[10px] shrink-0">{{ $goal->code }}</span>
                                    <span class="truncate text-slate-600 dark:text-slate-300">{{ $goal->description }}</span>
                                </span>
                            @endforeach
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <button type="button" onclick="document.getElementById('tpReferenceList').classList.toggle('hidden')" class="text-[10px] font-bold text-slate-500 hover:text-slate-700 dark:hover:text-slate-200 cursor-pointer">
                                Sembunyikan/Lihat TP
                            </button>
                            <a href="{{ route('rapor_kurnas.learning_goals', ['subject_id' => $selectedCourse->subject_id]) }}" class="text-[10px] font-bold text-indigo-600 dark:text-indigo-400 hover:underline">
                                Kelola TP
                            </a>
                        </div>
                    </div>
                @endif

                <!-- Quick Actions Mobile/Tablet (< lg) -->
                <div class="lg:hidden px-3 py-2 bg-slate-50 dark:bg-slate-800/40 border-b border-slate-200/80 dark:border-slate-800 flex flex-wrap items-center justify-between gap-1.5 text-[11px]">
                    <button type="button" onclick="promptQuickFillScore()" class="px-2 py-1 rounded-lg bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 font-bold cursor-pointer">
                        ⚡ Nilai Seragam
                    </button>
                    <div class="flex items-center gap-1.5">
                        <button type="button" onclick="checkAllOptimalFirstTP()" class="px-2 py-1 rounded-lg bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 font-bold cursor-pointer">
                            ✨ Pilih TP 1
                        </button>
                        <button type="button" onclick="uncheckAllOptimal()" class="px-2 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 font-semibold cursor-pointer">
                            Reset Optimal
                        </button>
                        <button type="button" onclick="uncheckAllImprovement()" class="px-2 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 font-semibold cursor-pointer">
                            Reset Kurang
                        </button>
                    </div>
                </div>

                <div id="scoreTableScrollWrapper" class="lg:max-h-[calc(100dvh-18.5rem)] overflow-y-auto overflow-x-hidden">
                    <table class="w-full block lg:table lg:table-fixed text-left text-xs">
                        <thead class="hidden lg:table-header-group sticky top-0 z-10 bg-slate-50 dark:bg-slate-800 text-slate-500 dark:text-slate-400 font-bold uppercase tracking-wider text-[10px] border-b border-slate-200/80 dark:border-slate-700 shadow-2xs">
                            <tr>
                                <th class="px-2 py-2.5 w-10 text-center">No</th>
                                <th class="px-2.5 py-2.5 w-[21%]">Siswa / NISN</th>
                                <th class="px-2 py-2.5 w-[88px] text-center">
                                    <div class="font-bold text-slate-700 dark:text-slate-200">Nilai</div>
                                    <button type="button" onclick="promptQuickFillScore()" class="text-[10px] text-indigo-600 dark:text-indigo-400 hover:underline cursor-pointer font-semibold capitalize">
                                        ⚡ seragam
                                    </button>
                                </th>
                                <th class="px-2 py-2.5 w-[17%]">
                                    <div class="flex items-center justify-between gap-1">
                                        <span class="text-emerald-700 dark:text-emerald-400 font-bold truncate">✨ Optimal</span>
                                        <span class="text-[9.5px] font-semibold shrink-0 normal-case">
                                            <button type="button" onclick="checkAllOptimalFirstTP()" class="text-emerald-600 dark:text-emerald-400 hover:underline cursor-pointer">TP 1</button>
                                            <span>•</span>
                                            <button type="button" onclick="uncheckAllOptimal()" class="text-slate-400 hover:underline cursor-pointer">Reset</button>
                                        </span>
                                    </div>
                                </th>
                                <th class="px-2 py-2.5 w-[17%]">
                                    <div class="flex items-center justify-between gap-1">
                                        <span class="text-rose-700 dark:text-rose-400 font-bold truncate">⚠️ Peningkatan</span>
                                        <button type="button" onclick="uncheckAllImprovement()" class="text-[9.5px] text-slate-400 hover:underline cursor-pointer font-semibold shrink-0 normal-case">Reset</button>
                                    </div>
                                </th>
                                <th class="px-2.5 py-2.5">
                                    <div class="flex items-center justify-between gap-1">
                                        <span class="font-bold text-slate-700 dark:text-slate-200 truncate">Deskripsi Capaian Rapor</span>
                                        <button type="button" onclick="autoGenerateAllDescriptions()" class="text-[10px] text-indigo-600 dark:text-indigo-400 font-bold hover:underline cursor-pointer whitespace-nowrap shrink-0 normal-case">
                                            ⚡ Generate
                                        </button>
                                    </div>
                                </th>
                            </tr>
                        </thead>
                        <tbody class="block lg:table-row-group divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach($students as $index => $student)
                                @php
                                    $scoreData = $existingScores->get($student->id);
                                    $optimalIds = array_map('intval', (array) ($scoreData?->optimal_tp_ids ?? []));
                                    $improvementIds = array_map('intval', (array) ($scoreData?->improvement_tp_ids ?? []));
                                @endphp
                                <tr class="student-row grid grid-cols-[minmax(0,1fr)_5.25rem] lg:table-row gap-2 px-3 py-2.5 lg:p-0 hover:bg-slate-50/70 dark:hover:bg-slate-800/30 transition align-middle" data-student-id="{{ $student->id }}">
                                    <td class="hidden lg:table-cell px-2 py-1.5 text-center text-slate-400 font-mono text-[11px]">
                                        {{ $index + 1 }}
                                    </td>
                                    <td class="min-w-0 lg:table-cell lg:px-2.5 lg:py-1.5">
                                        <input type="hidden" name="scores[{{ $index }}][student_id]" value="{{ $student->id }}">
                                        <div class="font-bold text-slate-800 dark:text-white text-xs leading-tight truncate" title="{{ $student->name }}">
                                            <span class="lg:hidden text-slate-400 font-mono mr-1">{{ $index + 1 }}.</span>{{ $student->name }}
                                        </div>
                                        <div class="text-[10px] text-slate-400 font-mono truncate">NISN: {{ $student->nisn ?? '-' }}</div>
                                    </td>
                                    <td class="lg:table-cell lg:px-2 lg:py-1.5 text-right lg:text-center">
                                        <input type="number"
                                               step="0.01"
                                               min="0"
                                               max="100"
                                               name="scores[{{ $index }}][score]"
                                               id="score_input_{{ $index }}"
                                               value="{{ $scoreData?->score }}"
                                               placeholder="0-100"
                                               oninput="handleScoreChange({{ $index }}, this.value)"
                                               class="w-full max-w-[76px] text-center font-black rounded-lg border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-800 dark:text-white text-xs px-1.5 py-1 focus:border-indigo-500 focus:bg-white score-input transition">
                                    </td>
                                    <td class="col-span-2 lg:col-span-1 lg:table-cell lg:px-2 lg:py-1.5">
                                        <div class="lg:hidden text-[10px] font-bold text-emerald-700 dark:text-emerald-400 mb-1">✨ Capaian Optimal:</div>
                                        <div class="flex flex-wrap gap-1">
                                            @forelse($learningGoals as $goal)
                                                <label title="{{ $goal->code }}: {{ $goal->description }}" class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-md border border-emerald-200 dark:border-emerald-800/80 bg-emerald-50/70 dark:bg-emerald-950/40 hover:bg-emerald-100 dark:hover:bg-emerald-900/60 cursor-pointer select-none transition has-checked:bg-emerald-600 has-checked:border-emerald-600 has-checked:text-white text-emerald-800 dark:text-emerald-300">
                                                    <input type="checkbox"
                                                           name="scores[{{ $index }}][optimal_tp][]"
                                                           value="{{ $goal->id }}"
                                                           data-desc="{{ $goal->description }}"
                                                           class="w-3 h-3 rounded border-emerald-400 text-emerald-600 focus:ring-0 tp-optimal-check shrink-0 cursor-pointer accent-emerald-600"
                                                           onchange="handleTpCheckboxToggle({{ $index }}, this)"
                                                           {{ in_array((int) $goal->id, $optimalIds, true) ? 'checked' : '' }}>
                                                    <span class="font-mono font-bold text-[10px] leading-none whitespace-nowrap">{{ $goal->code }}</span>
                                                </label>
                                            @empty
                                                <span class="text-[10px] text-slate-400 dark:text-slate-500 italic">Belum ada TP</span>
                                            @endforelse
                                        </div>
                                    </td>
                                    <td class="col-span-2 lg:col-span-1 lg:table-cell lg:px-2 lg:py-1.5">
                                        <div class="lg:hidden text-[10px] font-bold text-rose-700 dark:text-rose-400 mb-1">⚠️ Perlu Peningkatan:</div>
                                        <div class="flex flex-wrap gap-1">
                                            @forelse($learningGoals as $goal)
                                                <label title="{{ $goal->code }}: {{ $goal->description }}" class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-md border border-rose-200 dark:border-rose-800/80 bg-rose-50/70 dark:bg-rose-950/40 hover:bg-rose-100 dark:hover:bg-rose-900/60 cursor-pointer select-none transition has-checked:bg-rose-600 has-checked:border-rose-600 has-checked:text-white text-rose-800 dark:text-rose-300">
                                                    <input type="checkbox"
                                                           name="scores[{{ $index }}][improvement_tp][]"
                                                           value="{{ $goal->id }}"
                                                           data-desc="{{ $goal->description }}"
                                                           class="w-3 h-3 rounded border-rose-400 text-rose-600 focus:ring-0 tp-improvement-check shrink-0 cursor-pointer accent-rose-600"
                                                           onchange="handleTpCheckboxToggle({{ $index }}, this)"
                                                           {{ in_array((int) $goal->id, $improvementIds, true) ? 'checked' : '' }}>
                                                    <span class="font-mono font-bold text-[10px] leading-none whitespace-nowrap">{{ $goal->code }}</span>
                                                </label>
                                            @empty
                                                <span class="text-[10px] text-slate-400 dark:text-slate-500 italic">Belum ada TP</span>
                                            @endforelse
                                        </div>
                                    </td>
                                    <td class="col-span-2 lg:col-span-1 lg:table-cell lg:px-2.5 lg:py-1.5">
                                        <textarea name="scores[{{ $index }}][full_description]"
                                                  id="desc_{{ $index }}"
                                                  rows="2"
                                                  placeholder="Deskripsi capaian otomatis terisi saat TP dipilih..."
                                                  class="w-full min-w-0 rounded-lg border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-800 dark:text-white text-[11px] px-2 py-1 leading-snug font-sans focus:border-indigo-500 resize-y">{{ $scoreData?->full_description }}</textarea>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="px-3.5 py-2.5 bg-slate-50 dark:bg-slate-800/60 border-t border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2">
                    <p class="text-[11px] text-slate-500">
                        Cek nilai dan deskripsi capaian sebelum menyimpan.
                    </p>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs shadow-md shadow-indigo-600/25 transition cursor-pointer flex items-center gap-1.5 ml-auto">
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
                <li>Sistem otomatis mencocokkan siswa berdasarkan <strong>NISN / NIS / Nama Siswa</strong> serta mengenali kolom <strong>Nilai Akhir Rapor</strong>, <strong>Nilai</strong>, atau <strong>Skor</strong> dan <strong>Deskripsi Capaian</strong>.</li>
            </ul>
        </div>

        <form action="{{ route('rapor_kurnas.scores.import', $selectedCourse->id) }}" method="POST" enctype="multipart/form-data" class="space-y-4 text-xs">
            @csrf
            <input type="hidden" name="import_target" value="rapor">
            <div class="space-y-1.5">
                <label class="block font-bold text-slate-700 dark:text-slate-300">
                    Pilih File Excel (.xlsx / .xls) <span class="text-rose-500">*</span>
                </label>
                <input type="file" name="excel_file" accept=".xlsx,.xls,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/vnd.ms-excel" required class="w-full text-xs rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 p-2 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-indigo-50 dark:file:bg-indigo-950 file:text-indigo-700 dark:file:text-indigo-300 hover:file:bg-indigo-100 cursor-pointer">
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
function syncTpMutualExclusion(rowIndex) {
    const row = document.querySelectorAll('.student-row')[rowIndex];
    if (!row) return;

    row.querySelectorAll('.tp-optimal-check').forEach(opt => {
        const pair = row.querySelector(`.tp-improvement-check[value="${opt.value}"]`);
        if (pair) {
            pair.disabled = opt.checked;
            if (opt.checked) pair.checked = false;
        }
    });

    row.querySelectorAll('.tp-improvement-check').forEach(imp => {
        const pair = row.querySelector(`.tp-optimal-check[value="${imp.value}"]`);
        if (pair) {
            pair.disabled = imp.checked;
            if (imp.checked) pair.checked = false;
        }
    });
}

function handleTpCheckboxToggle(rowIndex, changedEl) {
    const row = document.querySelectorAll('.student-row')[rowIndex];
    if (row && changedEl) {
        const isOptimal = changedEl.classList.contains('tp-optimal-check');
        const targetClass = isOptimal ? '.tp-improvement-check' : '.tp-optimal-check';
        const counterpart = row.querySelector(`${targetClass}[value="${changedEl.value}"]`);
        if (counterpart) {
            if (changedEl.checked) {
                counterpart.checked = false;
                counterpart.disabled = true;
            } else {
                counterpart.disabled = false;
            }
        }
    }
    updateRowDescription(rowIndex);
}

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

function toggleScoreViewportMode(forceExpanded = null) {
    const wrapper = document.getElementById('scoreTableScrollWrapper');
    const label = document.getElementById('labelToggleScoreViewport');
    if (!wrapper) return;

    const isCurrentlyFit = wrapper.classList.contains('lg:max-h-[calc(100dvh-18.5rem)]');
    const shouldExpand = forceExpanded !== null ? forceExpanded : isCurrentlyFit;

    if (shouldExpand) {
        wrapper.classList.remove('lg:max-h-[calc(100dvh-18.5rem)]', 'overflow-y-auto');
        if (label) label.textContent = 'Mode 1 Layar';
        localStorage.setItem('kurnas_score_fit_screen', 'expanded');
    } else {
        wrapper.classList.add('lg:max-h-[calc(100dvh-18.5rem)]', 'overflow-y-auto');
        if (label) label.textContent = 'Bentangkan';
        localStorage.setItem('kurnas_score_fit_screen', 'fit');
    }
}

document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.student-row').forEach((_, idx) => syncTpMutualExclusion(idx));
    if (localStorage.getItem('kurnas_score_fit_screen') === 'expanded') {
        toggleScoreViewportMode(true);
    }
});
</script>
@endsection

