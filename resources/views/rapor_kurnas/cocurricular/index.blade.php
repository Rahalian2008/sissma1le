@extends('layouts.app')

@section('title', 'Kokurikuler (PPA 2025 / P5) - Rapor Kurnas')

@section('content')
@php
    $canManage = $isCurriculum ?? false;
    $u = auth()->user();
    $isOwnerOrAdmin = $selectedProject && ($canManage || ! $selectedProject->coordinator_teacher_id || $selectedProject->coordinator_teacher_id === $u?->teacher?->id);
    $dimsList = array_keys($graduateDimensions);
@endphp
<div class="space-y-6" x-data="{ activeTab: @json(request()->query('tab', 'scores')) }">
    @include('rapor_kurnas.partials.nav')

    <!-- Header Section -->
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-2xl p-5 shadow-xs">
        <div>
            <h1 class="text-xl sm:text-2xl font-black text-slate-800 dark:text-white flex items-center gap-2.5">
                <span>💡</span>
                <span>Penilaian Kokurikuler ({{ $setting->usesKokurikuler2025() ? '8 Dimensi Profil Lulusan — PPA 2025' : 'Projek P5' }})</span>
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-1">
                Kelola Tema, Kegiatan &amp; Tujuan Akhir Kokurikuler, Kelompok Kokurikuler per Kelas, serta Capaian 8 Dimensi Profil Lulusan ({{ $setting->usesKokurikuler2025() ? '1 = Berkembang, 2 = Cakap, 3 = Mahir' : 'MB, SB, BSH, SAB' }}). Khusukan pengisian oleh Wakasek Kurikulum &amp; Admin.
            </p>
        </div>

        <button type="button" onclick="document.getElementById('modalAddProject').classList.remove('hidden')" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-md shadow-indigo-600/30 transition cursor-pointer shrink-0">
            <span>+ Tambah Tema &amp; Kegiatan Kokurikuler</span>
        </button>
    </div>

    <!-- Tab Bar Standar e-Rapor SMA 2025.1 (Kokurikuler) -->
    <div class="flex flex-wrap items-center gap-2 bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-2xl p-2 shadow-xs">
        <button type="button" @click="activeTab = 'scores'" :class="activeTab === 'scores' ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800'" class="px-4 py-2 rounded-xl text-xs font-bold transition flex items-center gap-2 cursor-pointer">
            <span>📝</span>
            <span>Input Nilai Kokurikuler</span>
        </button>
        <button type="button" @click="activeTab = 'themes'" :class="activeTab === 'themes' ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800'" class="px-4 py-2 rounded-xl text-xs font-bold transition flex items-center gap-2 cursor-pointer">
            <span>🏷️</span>
            <span>Daftar Tema ({{ count($cocurricularThemeRows ?? []) }})</span>
        </button>
        <button type="button" @click="activeTab = 'groups'" :class="activeTab === 'groups' ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800'" class="px-4 py-2 rounded-xl text-xs font-bold transition flex items-center gap-2 cursor-pointer">
            <span>👥</span>
            <span>Daftar Kelompok &amp; Kegiatan ({{ ($allProjectsInSemester ?? collect())->count() }})</span>
        </button>
    </div>

    @if($setting->is_locked && ! $canManage)
        <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300 text-xs font-bold">
            🔒 Periode input nilai saat ini sedang dikunci oleh Administrator Kurikulum.
        </div>
    @endif

    <!-- TAB 1: Input Nilai Kokurikuler -->
    <div x-show="activeTab === 'scores'" class="space-y-6">
    <!-- Selector Bar (Kelas / Kelompok & Kegiatan) -->
    <form method="GET" action="{{ route('rapor_kurnas.cocurricular') }}" class="bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-2xl p-4 shadow-xs">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
            <div>
                <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1">Pilih Kelas / Kelompok Kokurikuler</label>
                <select name="class_id" onchange="this.form.submit()" class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-800 dark:text-white text-xs px-3 py-2 font-semibold">
                    @foreach($classes as $cls)
                        <option value="{{ $cls->id }}" {{ $selectedClassId == $cls->id ? 'selected' : '' }}>
                            {{ $cls->name }} (Tingkat {{ $cls->grade }} / Fase {{ $cls->grade === 'X' ? 'E' : 'F' }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1">Pilih Kegiatan Kokurikuler</label>
                <select name="project_id" onchange="this.form.submit()" class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-800 dark:text-white text-xs px-3 py-2 font-semibold">
                    @forelse($projects as $p)
                        <option value="{{ $p->id }}" {{ $selectedProjectId == $p->id ? 'selected' : '' }}>
                            [{{ $p->theme }}] {{ $p->title }} @if($p->group_name) — {{ $p->group_name }} @endif
                        </option>
                    @empty
                        <option value="">Belum ada kegiatan kokurikuler di tingkat ini</option>
                    @endforelse
                </select>
            </div>
        </div>
    </form>

    @if($selectedProject && $selectedClass)
        <!-- Project Detail Card -->
        <div class="bg-indigo-50/70 dark:bg-indigo-950/40 border border-indigo-200 dark:border-indigo-800/60 rounded-2xl p-5 text-xs text-indigo-900 dark:text-indigo-300 space-y-2.5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-2.5 py-1 rounded-full bg-indigo-200 dark:bg-indigo-900 text-indigo-800 dark:text-indigo-200 font-extrabold text-[11px] uppercase">
                        Tema: {{ $selectedProject->theme }}
                    </span>
                    <span class="px-2.5 py-1 rounded-full bg-purple-100 dark:bg-purple-900/50 text-purple-800 dark:text-purple-200 font-bold text-[11px]">
                        Fase {{ $selectedProject->fase }} (Kelas {{ $selectedProject->grade }})
                    </span>
                    @if($selectedProject->group_name || $selectedProject->schoolClass)
                        <span class="px-2.5 py-1 rounded-full bg-emerald-100 dark:bg-emerald-900/50 text-emerald-800 dark:text-emerald-200 font-bold text-[11px]">
                            Kelompok: {{ $selectedProject->group_name ?: $selectedProject->schoolClass?->name }}
                        </span>
                    @endif
                </div>
                <span class="text-slate-600 dark:text-slate-300">
                    Koordinator: <strong>{{ $selectedProject->coordinator->name ?? 'Tim Koordinator Kokurikuler' }}</strong>
                </span>
            </div>
            <h2 class="text-base font-bold text-indigo-950 dark:text-white">{{ $selectedProject->title }}</h2>
            <p class="text-slate-600 dark:text-slate-300 leading-relaxed">{{ $selectedProject->description }}</p>
            @if($selectedProject->final_goal && $selectedProject->final_goal !== $selectedProject->description)
                <div class="p-2.5 rounded-xl bg-white/80 dark:bg-slate-900/60 border border-indigo-200/80 dark:border-indigo-800">
                    <span class="font-bold text-indigo-700 dark:text-indigo-300">Tujuan Akhir Kegiatan:</span>
                    <span class="text-slate-700 dark:text-slate-300">{{ $selectedProject->final_goal }}</span>
                </div>
            @endif

            <div class="pt-1 flex flex-wrap items-center justify-between gap-2">
                <div class="flex flex-wrap items-center gap-1.5">
                    <span class="font-bold text-[11px] text-slate-500 mr-1">Dimensi Profil Lulusan:</span>
                    @foreach($selectedProject->target_dimensions ?? [] as $dim)
                        <span class="px-2 py-0.5 rounded-lg bg-white dark:bg-slate-800 border border-indigo-300 dark:border-indigo-700 text-[10px] font-bold text-indigo-700 dark:text-indigo-300">
                            ✓ {{ $dim }}
                        </span>
                    @endforeach
                </div>
                @if($isOwnerOrAdmin)
                    <div class="flex items-center gap-2">
                        <button type="button"
                                onclick='openEditProjectModal(@json($selectedProject))'
                                class="px-3 py-1.5 rounded-xl text-amber-700 dark:text-amber-300 bg-amber-100 dark:bg-amber-950/60 hover:bg-amber-200 font-bold text-xs border border-amber-300 dark:border-amber-700 transition flex items-center gap-1 cursor-pointer">
                            <span>✏️ Edit Kegiatan</span>
                        </button>
                        <form action="{{ route('rapor_kurnas.cocurricular.destroy_project', $selectedProject->id) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus kegiatan kokurikuler ini beserta seluruh lembar nilai yang telah diisi?')" class="inline">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="px-3 py-1.5 rounded-xl text-rose-700 dark:text-rose-300 bg-rose-100 dark:bg-rose-950/60 hover:bg-rose-200 font-bold text-xs border border-rose-300 dark:border-rose-700 transition flex items-center gap-1 cursor-pointer">
                                <span>🗑️ Hapus</span>
                            </button>
                        </form>
                    </div>
                @endif
            </div>
        </div>

        <!-- Toolbar Aksi Kokurikuler (Template Excel, Impor, Generate Deskripsi Otomatis) -->
        <div class="bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-2xl p-4 shadow-xs flex flex-wrap items-center justify-between gap-3">
            <div class="text-xs text-slate-600 dark:text-slate-300">
                <strong>Alat Bantu Penilaian Kokurikuler:</strong> Unduh template Excel, impor nilai, atau buat narasi rapor otomatis sesuai capaian dimensi.
            </div>
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <a href="{{ route('rapor_kurnas.cocurricular.template', ['project' => $selectedProject->id, 'class_id' => $selectedClass->id]) }}"
                   class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs transition inline-flex items-center gap-1.5">
                    <span>⬇️</span>
                    <span>Template Excel Kokurikuler</span>
                </a>
                <button type="button" onclick="document.getElementById('modalImportCocurricular').classList.remove('hidden')"
                        class="px-3.5 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 text-xs font-black shadow-xs transition inline-flex items-center gap-1.5 cursor-pointer">
                    <span>📤</span>
                    <span>Import Excel</span>
                </button>
                <form action="{{ route('rapor_kurnas.cocurricular.generate_descriptions', $selectedProject->id) }}" method="POST" class="inline">
                    @csrf
                    <button type="submit" class="px-3.5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-xs transition inline-flex items-center gap-1.5 cursor-pointer">
                        <span>⚡</span>
                        <span>Generate Deskripsi Otomatis</span>
                    </button>
                </form>
            </div>
        </div>

        <!-- Form Penilaian Kokurikuler Siswa -->
        <form action="{{ route('rapor_kurnas.cocurricular.store_scores', $selectedProject->id) }}" method="POST">
            @csrf

            <div class="bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-2xl shadow-xs overflow-hidden">
                <div class="p-4 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-sm font-bold text-slate-800 dark:text-white">
                        Lembar Penilaian Kokurikuler: {{ $selectedClass->name }} ({{ count($students) }} Siswa)
                    </h2>
                    <div class="text-[11px] text-slate-500 dark:text-slate-400 flex flex-wrap items-center gap-2">
                        @foreach($predicateLabels as $code => $label)
                            <span><strong>{{ $code }}</strong>: {{ $label }}</span>
                        @endforeach
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 dark:bg-slate-800/60 text-slate-500 dark:text-slate-400 font-bold uppercase tracking-wider text-[11px] border-b border-slate-200/80 dark:border-slate-800">
                            <tr>
                                <th class="p-3 w-12 text-center">No</th>
                                <th class="p-3 w-48">Nama Siswa</th>
                                @foreach($selectedProject->target_dimensions ?? [] as $dim)
                                    <th class="p-3 min-w-[160px] text-center text-[10px]">{{ $dim }}</th>
                                @endforeach
                                <th class="p-3 min-w-[260px]">Deskripsi / Narasi Rapor Kokurikuler</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @php $is2025Mode = $setting->usesKokurikuler2025(); @endphp
                            @foreach($students as $index => $student)
                                @php
                                    $scoreData = $existingScores->get($student->id);
                                    $dimScores = $scoreData?->dimension_scores ?? [];
                                    $subScores = $scoreData?->subdimension_scores ?? [];
                                    $targetSubMap = $selectedProject->dimension_subdimensions ?? [];
                                @endphp
                                <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/30 transition align-top">
                                    <td class="p-3 text-center text-slate-400 font-mono">
                                        {{ $index + 1 }}
                                        <input type="hidden" name="scores[{{ $index }}][student_id]" value="{{ $student->id }}">
                                    </td>
                                    <td class="p-3 font-bold text-slate-800 dark:text-white">
                                        {{ $student->name }}
                                        <div class="text-[10px] text-slate-400 font-mono">{{ $student->nisn ?? '-' }}</div>
                                    </td>
                                    @foreach($selectedProject->target_dimensions ?? [] as $dim)
                                        @php
                                            $rawDimVal = $dimScores[$dim] ?? ($is2025Mode ? 'Cakap' : 'BSH');
                                            $val = \App\Models\KurnasCocurricularProject::normalizePredicate((string) $rawDimVal, $is2025Mode);
                                            $subList = $targetSubMap[$dim] ?? [];
                                        @endphp
                                        <td class="p-3 text-center space-y-1.5">
                                            <select name="scores[{{ $index }}][dimensions][{{ $dim }}]" class="w-full text-center rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-[11px] py-1.5 font-bold {{ in_array($val, ['Mahir', 'SAB'], true) ? 'text-emerald-600' : (in_array($val, ['Cakap', 'BSH'], true) ? 'text-indigo-600' : 'text-amber-600') }}">
                                                @foreach($predicateLabels as $code => $label)
                                                    <option value="{{ $code }}" {{ $val == $code ? 'selected' : '' }}>{{ $label }}</option>
                                                @endforeach
                                            </select>
                                            @if(! empty($subList))
                                                <div class="space-y-1 pt-1 border-t border-slate-100 dark:border-slate-800 text-left">
                                                    @foreach($subList as $subName)
                                                        @php
                                                            $rawSub = $subScores[$dim][$subName] ?? $val;
                                                            $subVal = \App\Models\KurnasCocurricularProject::normalizePredicate((string) $rawSub, $is2025Mode);
                                                        @endphp
                                                        <div class="flex items-center justify-between gap-1 text-[10px]">
                                                            <span class="text-slate-500 dark:text-slate-400 truncate max-w-[100px]" title="{{ $subName }}">{{ $subName }}</span>
                                                            <select name="scores[{{ $index }}][subdimensions][{{ $dim }}][{{ $subName }}]" class="rounded border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-[10px] px-1 py-0.5 font-bold">
                                                                @foreach($predicateLabels as $code => $label)
                                                                    <option value="{{ $code }}" {{ $subVal == $code ? 'selected' : '' }}>{{ $label }}</option>
                                                                @endforeach
                                                            </select>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </td>
                                    @endforeach
                                    <td class="p-3">
                                        <textarea name="scores[{{ $index }}][generated_description]"
                                                  rows="2"
                                                  placeholder="Biarkan kosong untuk terisi otomatis sesuai narasi e-Rapor 2025 saat disimpan..."
                                                  class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-800 dark:text-white text-xs px-3 py-1.5 focus:border-indigo-500">{{ $scoreData?->generated_description ?: ($scoreData?->process_notes ?: '') }}</textarea>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="p-4 bg-slate-50 dark:bg-slate-800/60 border-t border-slate-100 dark:border-slate-800 flex items-center justify-end">
                    <button type="submit" class="px-6 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs shadow-md transition cursor-pointer flex items-center gap-2">
                        <span>💾</span>
                        <span>Simpan Capaian Kokurikuler</span>
                    </button>
                </div>
            </div>
        </form>
    @else
        <div class="p-12 text-center bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-3xl text-slate-400">
            <span class="text-4xl block mb-3">💡</span>
            <p>Silakan buat tema dan kegiatan kokurikuler terlebih dahulu dengan menekan tombol <strong>+ Tambah Tema &amp; Kegiatan Kokurikuler</strong> di atas.</p>
        </div>
    @endif
    </div>

    <!-- TAB 2: Daftar Tema Kokurikuler (e-Rapor /tema_kokurikuler) -->
    <div x-show="activeTab === 'themes'" x-cloak class="bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-2xl shadow-xs overflow-hidden">
        <div class="p-4 sm:p-5 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-bold text-slate-800 dark:text-white">Master Tema Kokurikuler &amp; Status Aktif</h2>
                <p class="text-xs text-slate-400">Sesuai menu Tema Kokurikuler pada e-Rapor SMA Versi 2025.1.</p>
            </div>
            @if($canManage)
                <button type="button" onclick="addCocurricularThemeRow()" class="px-3.5 py-2 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 hover:bg-indigo-100 text-indigo-700 dark:text-indigo-300 font-bold text-xs border border-indigo-200 dark:border-indigo-800 transition cursor-pointer">
                    + Tambah Baris Tema
                </button>
            @endif
        </div>

        @if($canManage)
            <form action="{{ route('rapor_kurnas.cocurricular.themes.store') }}" method="POST">
                @csrf
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 dark:bg-slate-800/60 text-slate-500 dark:text-slate-400 font-bold uppercase text-[11px] border-b border-slate-200/80 dark:border-slate-800">
                            <tr>
                                <th class="p-3 w-12 text-center">No</th>
                                <th class="p-3">Nama Tema Kokurikuler</th>
                                <th class="p-3 w-40 text-center">Status Aktif</th>
                            </tr>
                        </thead>
                        <tbody id="themeRowsBody" class="divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach(($cocurricularThemeRows ?? []) as $tIdx => $tRow)
                                <tr>
                                    <td class="p-3 text-center font-mono text-slate-400">{{ $tIdx + 1 }}</td>
                                    <td class="p-3">
                                        <input type="text" name="themes[{{ $tIdx }}][name]" value="{{ $tRow['name'] }}" class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs px-3 py-1.5 font-semibold">
                                    </td>
                                    <td class="p-3 text-center">
                                        <input type="hidden" name="themes[{{ $tIdx }}][active]" value="0">
                                        <label class="inline-flex items-center gap-2 font-bold text-emerald-700 dark:text-emerald-300 cursor-pointer">
                                            <input type="checkbox" name="themes[{{ $tIdx }}][active]" value="1" {{ ($tRow['active'] ?? true) ? 'checked' : '' }} class="rounded text-indigo-600">
                                            <span>Aktif</span>
                                        </label>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="p-4 border-t border-slate-100 dark:border-slate-800 flex justify-end">
                    <button type="submit" class="px-5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs shadow-sm transition cursor-pointer">
                        💾 Simpan Daftar Tema
                    </button>
                </div>
            </form>
        @else
            <div class="p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 text-xs">
                @foreach(($cocurricularThemeRows ?? []) as $tRow)
                    <div class="p-3 rounded-xl border border-slate-200 dark:border-slate-800 flex items-center justify-between">
                        <span class="font-bold text-slate-700 dark:text-slate-200">{{ $tRow['name'] }}</span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ ($tRow['active'] ?? true) ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                            {{ ($tRow['active'] ?? true) ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <!-- TAB 3: Daftar Kelompok & Kegiatan Kokurikuler Semester Ini -->
    <div x-show="activeTab === 'groups'" x-cloak class="bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-2xl shadow-xs overflow-hidden">
        <div class="p-4 sm:p-5 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-bold text-slate-800 dark:text-white">Daftar Kelompok &amp; Kegiatan Kokurikuler (Semester {{ $setting->semester }})</h2>
                <p class="text-xs text-slate-400">Seluruh kegiatan, tema, tujuan akhir, kelompok rombel, dan koordinator pelaksana pada semester berjalan.</p>
            </div>
            <button type="button" onclick="document.getElementById('modalAddProject').classList.remove('hidden')" class="px-3.5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs shadow-xs transition cursor-pointer">
                + Tambah Kegiatan / Kelompok
            </button>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 dark:bg-slate-800/60 text-slate-500 dark:text-slate-400 font-bold uppercase text-[11px] border-b border-slate-200/80 dark:border-slate-800">
                    <tr>
                        <th class="p-3 w-12 text-center">No</th>
                        <th class="p-3">Tingkat / Kelompok</th>
                        <th class="p-3">Tema &amp; Judul Kegiatan</th>
                        <th class="p-3">Koordinator</th>
                        <th class="p-3">Dimensi Profil Lulusan</th>
                        <th class="p-3 text-center w-44">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse(($allProjectsInSemester ?? collect()) as $pIdx => $proj)
                        @php
                            $projCanManage = $canManage || !$proj->coordinator_teacher_id || $proj->coordinator_teacher_id === $u?->teacher?->id;
                        @endphp
                        <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/30 transition">
                            <td class="p-3 text-center font-mono text-slate-400">{{ $pIdx + 1 }}</td>
                            <td class="p-3">
                                <span class="px-2 py-0.5 rounded-lg bg-purple-100 dark:bg-purple-900/50 text-purple-700 dark:text-purple-200 font-bold text-[10px]">Kelas {{ $proj->grade }} / Fase {{ $proj->fase }}</span>
                                <div class="font-bold text-slate-800 dark:text-white mt-1">{{ $proj->group_name ?: ($proj->schoolClass?->name ?? 'Semua Kelas') }}</div>
                            </td>
                            <td class="p-3">
                                <span class="text-[10px] font-extrabold text-indigo-600 uppercase block">{{ $proj->theme }}</span>
                                <span class="font-bold text-slate-800 dark:text-white">{{ $proj->title }}</span>
                            </td>
                            <td class="p-3 text-slate-600 dark:text-slate-300">{{ $proj->coordinator?->name ?? 'Tim Koordinator' }}</td>
                            <td class="p-3">
                                <div class="flex flex-wrap gap-1">
                                    @foreach($proj->target_dimensions ?? [] as $d)
                                        <span class="px-1.5 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-[10px] font-semibold">{{ $d }}</span>
                                    @endforeach
                                </div>
                            </td>
                            <td class="p-3 text-center">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('rapor_kurnas.cocurricular', ['class_id' => $proj->school_class_id ?: $selectedClassId, 'project_id' => $proj->id]) }}" class="px-2.5 py-1 rounded-lg bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 font-bold text-[11px]">
                                        Input Nilai
                                    </a>
                                    @if($projCanManage)
                                        <button type="button" onclick='openEditProjectModal(@json($proj))' class="px-2 py-1 rounded-lg bg-amber-100 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 font-bold text-[11px] cursor-pointer">Edit</button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="p-8 text-center text-slate-400">Belum ada kegiatan kokurikuler terdaftar pada semester ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Tambah Tema & Kegiatan Kokurikuler -->
<div id="modalAddProject" class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/60 backdrop-blur-xs p-2 sm:p-4 overflow-y-auto hidden">
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-t-3xl sm:rounded-3xl max-w-2xl w-full p-4 sm:p-6 shadow-2xl text-slate-800 dark:text-white space-y-4 max-h-[92dvh] my-auto overflow-y-auto">
        <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-3">
            <h3 class="text-base font-black">Tambah Kegiatan Kokurikuler (PPA 2025)</h3>
            <button type="button" onclick="document.getElementById('modalAddProject').classList.add('hidden')" class="text-slate-400 hover:text-slate-600 font-bold text-lg cursor-pointer">&times;</button>
        </div>

        <form action="{{ route('rapor_kurnas.cocurricular.store_project') }}" method="POST" class="space-y-4 text-xs">
            @csrf

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold mb-1">Tingkat Kelas</label>
                    <select name="grade" class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 font-semibold">
                        <option value="X" {{ ($selectedClass->grade ?? 'X') === 'X' ? 'selected' : '' }}>Kelas X (Fase E)</option>
                        <option value="XI" {{ ($selectedClass->grade ?? '') === 'XI' ? 'selected' : '' }}>Kelas XI (Fase F)</option>
                        <option value="XII" {{ ($selectedClass->grade ?? '') === 'XII' ? 'selected' : '' }}>Kelas XII (Fase F)</option>
                    </select>
                </div>

                <div>
                    <label class="block font-bold mb-1">Kelompok / Rombel (Opsional)</label>
                    <select name="school_class_id" class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2">
                        <option value="">-- Semua Kelas Tingkat Ini --</option>
                        @foreach($classes as $cls)
                            <option value="{{ $cls->id }}">{{ $cls->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block font-bold mb-1">Nama Kelompok Kokurikuler</label>
                    <input type="text" name="group_name" placeholder="Contoh: Kelompok A / Kelas X.1" class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold mb-1">Tema Kokurikuler *</label>
                    <select onchange="if (this.value) { document.getElementById('addProjThemeInput').value = this.value; }" class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-1.5 text-[11px] font-semibold mb-1.5">
                        <option value="">-- Pilih cepat dari Daftar Tema Aktif --</option>
                        @foreach($cocurricularThemes as $themeOption)
                            <option value="{{ $themeOption }}">{{ $themeOption }}</option>
                        @endforeach
                    </select>
                    <input type="text" id="addProjThemeInput" name="theme" list="cocurricularThemeList" required placeholder="Pilih di atas atau ketik tema kokurikuler..." class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2">
                    <datalist id="cocurricularThemeList">
                        @foreach($cocurricularThemes as $themeOption)
                            <option value="{{ $themeOption }}"></option>
                        @endforeach
                    </datalist>
                </div>

                <div>
                    <label class="block font-bold mb-1">Koordinator Kegiatan</label>
                    <select name="coordinator_teacher_id" class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2">
                        <option value="">-- Koordinator Default --</option>
                        @foreach($teachers as $t)
                            <option value="{{ $t->id }}">{{ $t->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label class="block font-bold mb-1">Nama / Judul Kegiatan Kokurikuler *</label>
                <input type="text" name="title" required placeholder="Contoh: Pembiasaan Ibadah & Akhlak Mulia / Gaya Hidup Berkelanjutan..." class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold mb-1">Deskripsi Singkat Kegiatan *</label>
                    <textarea name="description" rows="2" required placeholder="Ringkasan pelaksanaan kegiatan kokurikuler..." class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 p-2.5"></textarea>
                </div>
                <div>
                    <label class="block font-bold mb-1">Tujuan Akhir Kegiatan</label>
                    <textarea name="final_goal" rows="2" placeholder="Rumusan tujuan akhir pembelajaran kokurikuler (ditampilkan di rapor)..." class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 p-2.5"></textarea>
                </div>
            </div>

            <div>
                <label class="block font-bold mb-1.5">Pilih Dimensi Profil Lulusan &amp; Subdimensi (Minimal 1) *</label>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 max-h-56 overflow-y-auto p-2 rounded-2xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700">
                    @foreach($graduateDimensions as $dimName => $subDims)
                        <div class="p-2.5 rounded-xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-700 space-y-1.5">
                            <label class="flex items-start gap-2 font-bold text-indigo-700 dark:text-indigo-300 cursor-pointer">
                                <input type="checkbox" name="target_dimensions[]" value="{{ $dimName }}" class="rounded text-indigo-600 mt-0.5">
                                <span>{{ $dimName }}</span>
                            </label>
                            <div class="pl-5 space-y-1">
                                @foreach($subDims as $sub)
                                    <label class="flex items-center gap-1.5 text-[11px] text-slate-600 dark:text-slate-300 cursor-pointer">
                                        <input type="checkbox" name="dimension_subdimensions[{{ $dimName }}][]" value="{{ $sub }}" class="rounded text-emerald-600">
                                        <span>{{ $sub }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="pt-3 flex items-center justify-end gap-2">
                <button type="button" onclick="document.getElementById('modalAddProject').classList.add('hidden')" class="px-4 py-2 rounded-xl text-slate-500 hover:bg-slate-100 font-bold text-xs cursor-pointer">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 font-bold text-xs text-white shadow-md cursor-pointer">Simpan Kegiatan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Tema & Kegiatan Kokurikuler -->
<div id="modalEditProject" class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/60 backdrop-blur-xs p-2 sm:p-4 overflow-y-auto hidden">
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-t-3xl sm:rounded-3xl max-w-2xl w-full p-4 sm:p-6 shadow-2xl text-slate-800 dark:text-white space-y-4 max-h-[92dvh] my-auto overflow-y-auto">
        <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-3">
            <h3 class="text-base font-black">Edit Kegiatan Kokurikuler</h3>
            <button type="button" onclick="document.getElementById('modalEditProject').classList.add('hidden')" class="text-slate-400 hover:text-slate-600 font-bold text-lg cursor-pointer">&times;</button>
        </div>

        <form id="formEditProject" method="POST" class="space-y-4 text-xs">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold mb-1">Tingkat Kelas</label>
                    <select name="grade" id="editProjGrade" class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 font-semibold">
                        <option value="X">Kelas X (Fase E)</option>
                        <option value="XI">Kelas XI (Fase F)</option>
                        <option value="XII">Kelas XII (Fase F)</option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold mb-1">Kelompok / Rombel</label>
                    <select name="school_class_id" id="editProjClass" class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2">
                        <option value="">-- Semua Kelas Tingkat Ini --</option>
                        @foreach($classes as $cls)
                            <option value="{{ $cls->id }}">{{ $cls->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-bold mb-1">Nama Kelompok</label>
                    <input type="text" name="group_name" id="editProjGroup" class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold mb-1">Tema Kokurikuler *</label>
                    <select id="editProjThemeSelect" onchange="if (this.value) { document.getElementById('editProjTheme').value = this.value; }" class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-1.5 text-[11px] font-semibold mb-1.5">
                        <option value="">-- Pilih cepat dari Daftar Tema Aktif --</option>
                        @foreach($cocurricularThemes as $themeOption)
                            <option value="{{ $themeOption }}">{{ $themeOption }}</option>
                        @endforeach
                    </select>
                    <input type="text" name="theme" id="editProjTheme" list="cocurricularThemeList" required class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2">
                </div>
                <div>
                    <label class="block font-bold mb-1">Koordinator Kegiatan</label>
                    <select name="coordinator_teacher_id" id="editProjCoordinator" class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2">
                        <option value="">-- Koordinator Default --</option>
                        @foreach($teachers as $t)
                            <option value="{{ $t->id }}">{{ $t->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label class="block font-bold mb-1">Nama / Judul Kegiatan Kokurikuler *</label>
                <input type="text" name="title" id="editProjTitle" required class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold mb-1">Deskripsi Singkat Kegiatan *</label>
                    <textarea name="description" id="editProjDesc" rows="2" required class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 p-2.5"></textarea>
                </div>
                <div>
                    <label class="block font-bold mb-1">Tujuan Akhir Kegiatan</label>
                    <textarea name="final_goal" id="editProjFinalGoal" rows="2" class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 p-2.5"></textarea>
                </div>
            </div>

            <div>
                <label class="block font-bold mb-1.5">Dimensi Profil Lulusan &amp; Subdimensi (Minimal 1) *</label>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 max-h-56 overflow-y-auto p-2 rounded-2xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700">
                    @foreach($graduateDimensions as $dimName => $subDims)
                        <div class="p-2.5 rounded-xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-700 space-y-1.5">
                            <label class="flex items-start gap-2 font-bold text-indigo-700 dark:text-indigo-300 cursor-pointer">
                                <input type="checkbox" name="target_dimensions[]" value="{{ $dimName }}" class="edit-proj-dim rounded text-indigo-600 mt-0.5">
                                <span>{{ $dimName }}</span>
                            </label>
                            <div class="pl-5 space-y-1">
                                @foreach($subDims as $sub)
                                    <label class="flex items-center gap-1.5 text-[11px] text-slate-600 dark:text-slate-300 cursor-pointer">
                                        <input type="checkbox" name="dimension_subdimensions[{{ $dimName }}][]" value="{{ $sub }}" data-dim="{{ $dimName }}" class="edit-proj-subdim rounded text-emerald-600">
                                        <span>{{ $sub }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="pt-3 flex items-center justify-end gap-2">
                <button type="button" onclick="document.getElementById('modalEditProject').classList.add('hidden')" class="px-4 py-2 rounded-xl text-slate-500 hover:bg-slate-100 font-bold text-xs cursor-pointer">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 font-bold text-xs text-white shadow-md cursor-pointer">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditProjectModal(project) {
    document.getElementById('formEditProject').action = `{{ url('rapor-kurnas/cocurricular/project') }}/${project.id}`;
    document.getElementById('editProjTitle').value = project.title || '';
    document.getElementById('editProjTheme').value = project.theme || '';
    document.getElementById('editProjGrade').value = project.grade || 'X';
    document.getElementById('editProjClass').value = project.school_class_id || '';
    document.getElementById('editProjGroup').value = project.group_name || '';
    document.getElementById('editProjDesc').value = project.description || '';
    document.getElementById('editProjFinalGoal').value = project.final_goal || project.description || '';
    document.getElementById('editProjCoordinator').value = project.coordinator_teacher_id || '';

    const dims = Array.isArray(project.target_dimensions) ? project.target_dimensions : [];
    const subMap = project.dimension_subdimensions || {};

    document.querySelectorAll('.edit-proj-dim').forEach(cb => {
        cb.checked = dims.includes(cb.value);
    });
    document.querySelectorAll('.edit-proj-subdim').forEach(cb => {
        const d = cb.getAttribute('data-dim');
        const list = Array.isArray(subMap[d]) ? subMap[d] : [];
        cb.checked = list.includes(cb.value);
    });

    document.getElementById('modalEditProject').classList.remove('hidden');
}

function addCocurricularThemeRow() {
    const tbody = document.getElementById('themeRowsBody');
    if (!tbody) return;
    const idx = tbody.querySelectorAll('tr').length;
    const tr = document.createElement('tr');
    tr.innerHTML = `<td class="p-3 text-center font-mono text-slate-400">${idx + 1}</td>
        <td class="p-3"><input type="text" name="themes[${idx}][name]" placeholder="Nama tema kokurikuler baru..." class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs px-3 py-1.5 font-semibold"></td>
        <td class="p-3 text-center"><input type="hidden" name="themes[${idx}][active]" value="0"><label class="inline-flex items-center gap-2 font-bold text-emerald-700 dark:text-emerald-300 cursor-pointer"><input type="checkbox" name="themes[${idx}][active]" value="1" checked class="rounded text-indigo-600"><span>Aktif</span></label></td>`;
    tbody.appendChild(tr);
}
</script>

@if($selectedProject && $selectedClass)
<div id="modalImportCocurricular" class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/60 backdrop-blur-xs p-2 sm:p-4 overflow-y-auto hidden">
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-t-3xl sm:rounded-3xl max-w-lg w-full max-h-[92dvh] my-auto flex flex-col overflow-hidden shadow-2xl text-slate-800 dark:text-white">
        <div class="flex items-center justify-between p-4 sm:p-6 pb-3 border-b border-slate-100 dark:border-slate-800 shrink-0">
            <h3 class="text-base font-bold flex items-center gap-2">
                <span>📤</span>
                <span>Import Nilai Kokurikuler (.xlsx / .csv)</span>
            </h3>
            <button type="button" onclick="document.getElementById('modalImportCocurricular').classList.add('hidden')" class="text-slate-400 hover:text-slate-600 text-lg p-1 cursor-pointer">✕</button>
        </div>

        <form action="{{ route('rapor_kurnas.cocurricular.import', $selectedProject->id) }}" method="POST" enctype="multipart/form-data" class="p-4 sm:p-6 space-y-4 text-xs">
            @csrf
            <input type="hidden" name="class_id" value="{{ $selectedClass->id }}">
            <p class="text-[11px] text-slate-500">Gunakan tombol <strong>Template Excel Kokurikuler</strong> lalu isi predikat dimensi (<code>Berkembang</code>/<code>Cakap</code>/<code>Mahir</code> atau <code>1/2/3</code>).</p>
            <input type="file" name="excel_file" required accept=".xlsx,.xls,.csv,.txt" class="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
            <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100 dark:border-slate-800">
                <button type="button" onclick="document.getElementById('modalImportCocurricular').classList.add('hidden')" class="px-4 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 font-bold text-xs">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 font-bold text-xs text-white shadow-md">Proses Import Nilai</button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection
