@extends('layouts.app')

@section('title', 'Kokurikuler Kesiswaan — ' . ($school->name ?: 'SMAN 1 Lengkong'))

@section('content')
@php
    use App\Models\CurriculumGeneratorDocument;

    $habits = $kesiswaanContext['habits'] ?? collect();
    $extracurriculars = $kesiswaanContext['extracurriculars'] ?? collect();
    $kurnasProjects = $kesiswaanContext['kurnas_projects'] ?? collect();
    $kurnasThemes = $kesiswaanContext['kurnas_themes'] ?? collect();
    $achievementCats = $kesiswaanContext['achievement_categories'] ?? collect();
    $subjects = $kesiswaanContext['subjects'] ?? collect();
    $spiritualSummary = $kesiswaanContext['spiritual_summary'] ?? [];

    $defaultGrade = $activeDocument?->grade ?? 'X';
    $defaultFase = $activeDocument?->fase ?? ($defaultGrade === 'X' ? 'E' : 'F');
    $defaultSemester = $activeDocument?->semester ?? ($kurnasSetting?->semester ?? $activeYear?->semester ?? '1');
    $defaultYearName = $activeDocument?->input_payload['academic_year_name'] ?? $activeYear?->name ?? date('Y').'/'.((int) date('Y') + 1);
    $selectedModel = old('model_kokurikuler', $activeDocument?->input_payload['model_kokurikuler'] ?? 'Gerakan 7KAIH');
    $selectedTheme = old('theme', $activeDocument?->input_payload['theme'] ?? ($kurnasThemes->first()['name'] ?? 'Program Unggulan Keagamaan'));
    $selectedTopic = old('topic', $activeDocument?->input_payload['topic'] ?? '');
    $selectedDims = (array) old('target_dimensions', $activeDocument?->input_payload['target_dimensions'] ?? ['Keimanan & Akhlak Mulia', 'Kolaborasi', 'Kemandirian']);
@endphp

<div class="space-y-6">
    {{-- HEADER KOKURIKULER KESISWAAN --}}
    <div class="rounded-2xl bg-gradient-to-r from-slate-900 via-slate-800 to-slate-900 border border-amber-500/30 p-6 shadow-lg text-white">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="space-y-1.5">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-amber-500/20 border border-amber-400/30 text-amber-200 text-xs font-semibold">
                    <span>BIDANG KESISWAAN &bull; KOKURIKULER TERINTEGRASI</span>
                </div>
                <h1 class="text-2xl font-bold tracking-tight">Dokumen Kegiatan Kokurikuler Kesiswaan</h1>
                <p class="text-sm text-slate-300 max-w-3xl">
                    Susun modul & panduan resmi kegiatan Kokurikuler (Bagian A&ndash;K) dengan menarik langsung program nyata Kesiswaan SIS-SMA1LE: 7 KAIH, Ekstrakurikuler Aktif, Ibadah & Tahfidz Al-Qur'an, Pembinaan Prestasi, hingga integrasi Rapor Kurnas.
                </p>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 shrink-0 text-center">
                <div class="rounded-xl bg-slate-900/70 border border-slate-700 px-3 py-2">
                    <div class="text-lg font-extrabold text-amber-300">{{ $habits->count() }}</div>
                    <div class="text-[11px] text-slate-300">7 KAIH</div>
                </div>
                <div class="rounded-xl bg-slate-900/70 border border-slate-700 px-3 py-2">
                    <div class="text-lg font-extrabold text-emerald-300">{{ $extracurriculars->count() }}</div>
                    <div class="text-[11px] text-slate-300">Ekskul Aktif</div>
                </div>
                <div class="rounded-xl bg-slate-900/70 border border-slate-700 px-3 py-2">
                    <div class="text-lg font-extrabold text-sky-300">{{ $kurnasProjects->count() }}</div>
                    <div class="text-[11px] text-slate-300">Projek Kurnas</div>
                </div>
                <div class="rounded-xl bg-slate-900/70 border border-slate-700 px-3 py-2">
                    <div class="text-lg font-extrabold text-teal-300">{{ number_format((int) ($spiritualSummary['tahfidz_records'] ?? 0)) }}</div>
                    <div class="text-[11px] text-slate-300">Log Tahfidz</div>
                </div>
            </div>
        </div>
    </div>

    {{-- FLASH ALERTS --}}
    @if(session('success'))
        <div class="rounded-xl bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-700/60 px-4 py-3 text-sm text-emerald-800 dark:text-emerald-200">
            {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="rounded-xl bg-rose-50 dark:bg-rose-950/60 border border-rose-200 dark:border-rose-700/60 px-4 py-3 text-sm text-rose-800 dark:text-rose-200">
            {{ session('error') }}
        </div>
    @endif
    @if($errors->any())
        <div class="rounded-xl bg-rose-50 dark:bg-rose-950/60 border border-rose-200 dark:border-rose-700/60 px-4 py-3 text-sm text-rose-800 dark:text-rose-200">
            <ul class="list-disc list-inside space-y-0.5">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        {{-- KOLOM KIRI: FORM PILIH DATA NYATA KESISWAAN & PARAMETER --}}
        <div class="lg:col-span-5 space-y-6">
            <form action="{{ route('kesiswaan.kokurikuler.generate') }}" method="POST" id="koku-form"
                  class="bg-white dark:bg-slate-800/90 border border-slate-200 dark:border-slate-700/70 rounded-2xl p-5 shadow-xs space-y-4">
                @csrf
                <input type="hidden" name="jenjang" value="SMA">

                <div class="border-b border-slate-200 dark:border-slate-700/70 pb-3">
                    <h2 class="text-base font-bold text-slate-900 dark:text-white">Susun Dokumen Kokurikuler Baru</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Centang kegiatan nyata Kesiswaan agar modul otomatis merujuk data riil sekolah.</p>
                </div>

                {{-- 1. MODEL & IDENTITAS --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="sm:col-span-2">
                        <label for="koku-model" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Model Pelaksanaan Kokurikuler</label>
                        <select name="model_kokurikuler" id="koku-model"
                                class="w-full rounded-xl border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-slate-900 dark:text-white text-sm px-3 py-2">
                            @foreach(CurriculumGeneratorDocument::KOKURIKULER_MODELS as $mKey => $mLabel)
                                <option value="{{ $mKey }}" {{ $selectedModel === $mKey ? 'selected' : '' }}>{{ $mLabel }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="sm:col-span-2 {{ $selectedModel === 'Cara Lainnya' ? '' : 'hidden' }}" id="koku-custom-model-wrap">
                        <label for="koku-custom-model" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Sebutkan Model Lainnya</label>
                        <input type="text" name="custom_model" id="koku-custom-model"
                               value="{{ old('custom_model', $activeDocument?->input_payload['custom_model'] ?? '') }}"
                               placeholder="Misal: Pesantren Kilat / Leadership Camp OSIS"
                               class="w-full rounded-xl border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-slate-900 dark:text-white text-sm px-3 py-2">
                    </div>

                    <div class="sm:col-span-2">
                        <label for="koku-theme" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Tema Kegiatan Kokurikuler</label>
                        <input type="text" name="theme" id="koku-theme" value="{{ $selectedTheme }}" required
                               placeholder="Pilih tema cepat di bawah atau ketik tema..."
                               class="w-full rounded-xl border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-slate-900 dark:text-white text-sm px-3 py-2">
                        @if($kurnasThemes->isNotEmpty())
                            <div class="flex flex-wrap gap-1.5 mt-1.5">
                                @foreach($kurnasThemes->take(6) as $th)
                                    <button type="button" data-theme="{{ $th['name'] }}"
                                            class="koku-theme-chip px-2 py-0.5 rounded-full bg-amber-100 hover:bg-amber-200 dark:bg-amber-900/40 dark:hover:bg-amber-800/60 text-amber-800 dark:text-amber-200 text-[11px] font-medium cursor-pointer">
                                        {{ $th['name'] }}
                                    </button>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <div class="sm:col-span-2">
                        <label for="koku-topic" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Judul / Topik Kegiatan Spesifik</label>
                        <input type="text" name="topic" id="koku-topic" value="{{ $selectedTopic }}" required
                               placeholder="Misal: Pembiasaan Selasa Bersih & Gerakan 7 KAIH SMAN 1 Lengkong"
                               class="w-full rounded-xl border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-slate-900 dark:text-white text-sm px-3 py-2">
                    </div>

                    <div>
                        <label for="koku-grade" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Tingkat Sasaran</label>
                        <select name="grade" id="koku-grade"
                                class="w-full rounded-xl border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-slate-900 dark:text-white text-sm px-3 py-2">
                            @foreach(['X', 'XI', 'XII'] as $g)
                                <option value="{{ $g }}" {{ $defaultGrade === $g ? 'selected' : '' }}>Kelas {{ $g }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="koku-fase" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Fase</label>
                        <select name="fase" id="koku-fase"
                                class="w-full rounded-xl border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-slate-900 dark:text-white text-sm px-3 py-2">
                            <option value="E" {{ $defaultFase === 'E' ? 'selected' : '' }}>Fase E</option>
                            <option value="F" {{ $defaultFase === 'F' ? 'selected' : '' }}>Fase F</option>
                        </select>
                    </div>

                    <div>
                        <label for="koku-semester" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Semester</label>
                        <select name="semester" id="koku-semester"
                                class="w-full rounded-xl border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-slate-900 dark:text-white text-sm px-3 py-2">
                            <option value="1" {{ $defaultSemester == '1' ? 'selected' : '' }}>1 (Ganjil)</option>
                            <option value="2" {{ $defaultSemester == '2' ? 'selected' : '' }}>2 (Genap)</option>
                        </select>
                    </div>

                    <div>
                        <label for="koku-year" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Tahun Pelajaran</label>
                        <input type="text" name="academic_year_name" id="koku-year" value="{{ $defaultYearName }}"
                               class="w-full rounded-xl border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-slate-900 dark:text-white text-sm px-3 py-2">
                    </div>

                    <div>
                        <label for="koku-author" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Penyusun / Pembina</label>
                        <input type="text" name="author_name" id="koku-author" value="{{ old('author_name', $defaultAuthorName) }}"
                               class="w-full rounded-xl border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-slate-900 dark:text-white text-sm px-3 py-2">
                    </div>

                    <div>
                        <label for="koku-nip" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">NIP</label>
                        <input type="text" name="author_nip" id="koku-nip" value="{{ old('author_nip', $defaultAuthorNip) }}"
                               class="w-full rounded-xl border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-slate-900 dark:text-white text-sm px-3 py-2">
                    </div>
                </div>

                {{-- 2. DATA RIIL KESISWAAN SIS-SMA1LE --}}
                <div class="space-y-3 border-t border-slate-200 dark:border-slate-700/70 pt-3">
                    <div class="text-xs font-bold uppercase tracking-wider text-amber-600 dark:text-amber-400">
                        Integrasi Kegiatan Nyata Kesiswaan
                    </div>

                    @if($habits->isNotEmpty())
                        <div>
                            <span class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Gerakan 7 Kebiasaan Anak Indonesia Hebat (7 KAIH)</span>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-1.5 max-h-36 overflow-y-auto pr-1">
                                @foreach($habits as $hb)
                                    <label class="flex items-start gap-2 rounded-lg border border-slate-200 dark:border-slate-700 px-2.5 py-1.5 text-xs text-slate-700 dark:text-slate-200 cursor-pointer hover:bg-slate-50 dark:hover:bg-slate-900/60">
                                        <input type="checkbox" name="habit_ids[]" value="{{ $hb->id }}" class="mt-0.5 rounded border-slate-300 text-amber-600">
                                        <span class="leading-tight">{{ $hb->order_number }}. {{ $hb->name }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if($extracurriculars->isNotEmpty())
                        <div>
                            <span class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Ekstrakurikuler Aktif ({{ $extracurriculars->count() }})</span>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-1.5 max-h-40 overflow-y-auto pr-1">
                                @foreach($extracurriculars as $ek)
                                    <label class="flex items-start gap-2 rounded-lg border border-slate-200 dark:border-slate-700 px-2.5 py-1.5 text-xs text-slate-700 dark:text-slate-200 cursor-pointer hover:bg-slate-50 dark:hover:bg-slate-900/60">
                                        <input type="checkbox" name="extracurricular_ids[]" value="{{ $ek->id }}" class="mt-0.5 rounded border-slate-300 text-amber-600">
                                        <span class="leading-tight">
                                            <strong class="block">{{ $ek->name }}</strong>
                                            <span class="text-[10px] text-slate-500 dark:text-slate-400">{{ $ek->schedule_day ?: 'Terjadwal' }} &bull; {{ $ek->students_count ?? 0 }} anggota</span>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if(! empty($spiritualSummary['programs']))
                        <div>
                            <span class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Program Ibadah & Tahfidz Al-Qur'an</span>
                            <div class="space-y-1 max-h-36 overflow-y-auto pr-1">
                                @foreach($spiritualSummary['programs'] as $prog)
                                    <label class="flex items-center gap-2 rounded-lg border border-slate-200 dark:border-slate-700 px-2.5 py-1.5 text-xs text-slate-700 dark:text-slate-200 cursor-pointer">
                                        <input type="checkbox" name="spiritual_programs[]" value="{{ $prog }}" class="rounded border-slate-300 text-emerald-600">
                                        <span>{{ $prog }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if($kurnasProjects->isNotEmpty())
                        <div>
                            <span class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Projek Kokurikuler Rapor Kurnas Aktif</span>
                            <div class="space-y-1 max-h-32 overflow-y-auto pr-1">
                                @foreach($kurnasProjects as $kp)
                                    <label class="flex items-start gap-2 rounded-lg border border-slate-200 dark:border-slate-700 px-2.5 py-1.5 text-xs text-slate-700 dark:text-slate-200 cursor-pointer">
                                        <input type="checkbox" name="kurnas_project_ids[]" value="{{ $kp->id }}" class="mt-0.5 rounded border-slate-300 text-indigo-600">
                                        <span><strong>Kelas {{ $kp->grade }}:</strong> {{ $kp->title }} ({{ $kp->theme }})</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if($achievementCats->isNotEmpty())
                        <div>
                            <span class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Kategori Pembinaan Prestasi & Karakter</span>
                            <div class="grid grid-cols-2 gap-1.5 max-h-28 overflow-y-auto pr-1">
                                @foreach($achievementCats as $ac)
                                    <label class="flex items-center gap-1.5 rounded-lg border border-slate-200 dark:border-slate-700 px-2 py-1 text-[11px] text-slate-700 dark:text-slate-200 cursor-pointer">
                                        <input type="checkbox" name="achievement_category_ids[]" value="{{ $ac->id }}" class="rounded border-slate-300 text-indigo-600">
                                        <span class="truncate">{{ $ac->code }}: {{ $ac->name }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if($subjects->isNotEmpty())
                        <div>
                            <span class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Kolaborasi Lintas Mata Pelajaran</span>
                            <div class="grid grid-cols-2 gap-1.5 max-h-28 overflow-y-auto pr-1 mb-2">
                                @foreach($subjects as $subj)
                                    <label class="flex items-center gap-1.5 rounded-lg border border-slate-200 dark:border-slate-700 px-2 py-1 text-[11px] text-slate-700 dark:text-slate-200 cursor-pointer">
                                        <input type="checkbox" name="related_subject_ids[]" value="{{ $subj->id }}" class="rounded border-slate-300 text-sky-600">
                                        <span class="truncate">{{ $subj->name }}</span>
                                    </label>
                                @endforeach
                            </div>
                            <input type="text" name="related_subjects" value="{{ old('related_subjects') }}"
                                   placeholder="Tambahan keterangan mapel lintas ilmu (opsional)"
                                   class="w-full rounded-xl border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-slate-900 dark:text-white text-xs px-3 py-2">
                        </div>
                    @endif

                    <div>
                        <label for="koku-notes" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Catatan Tambahan / Target Spesifik (Opsional)</label>
                        <textarea name="extra_notes" id="koku-notes" rows="2" placeholder="Misal: Dilaksanakan setiap Selasa pagi pukul 07.00 bersama wali kelas & OSIS"
                                  class="w-full rounded-xl border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-slate-900 dark:text-white text-xs px-3 py-2">{{ old('extra_notes') }}</textarea>
                    </div>

                    <div>
                        <span class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Dimensi Profil Lulusan Sasaran</span>
                        <div class="grid grid-cols-2 gap-1.5">
                            @foreach(CurriculumGeneratorDocument::GRADUATE_DIMENSIONS as $dim)
                                <label class="flex items-center gap-1.5 rounded-lg border border-slate-200 dark:border-slate-700 px-2.5 py-1.5 text-xs text-slate-700 dark:text-slate-200 cursor-pointer">
                                    <input type="checkbox" name="target_dimensions[]" value="{{ $dim }}"
                                           class="rounded border-slate-300 text-amber-600"
                                           {{ in_array($dim, $selectedDims, true) ? 'checked' : '' }}>
                                    <span class="truncate">{{ $dim }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                </div>

                <button type="submit" id="koku-submit-btn"
                        class="w-full py-2.5 px-4 rounded-xl bg-amber-600 hover:bg-amber-500 text-white text-sm font-bold shadow-xs transition cursor-pointer">
                    Generate Dokumen Kokurikuler (A&ndash;K)
                </button>
            </form>

            {{-- ARSIP KOKURIKULER --}}
            <div class="bg-white dark:bg-slate-800/90 border border-slate-200 dark:border-slate-700/70 rounded-2xl p-4 shadow-xs space-y-2.5">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white">Arsip Dokumen Kokurikuler</h3>
                    <span class="text-xs text-slate-500 dark:text-slate-400">{{ $archives->count() }} dokumen</span>
                </div>
                <div class="space-y-2 max-h-80 overflow-y-auto pr-1">
                    @forelse($archives as $arc)
                        @php $isCurr = $activeDocument && $activeDocument->id === $arc->id; @endphp
                        <a href="{{ route('kesiswaan.kokurikuler.index', ['doc' => $arc->id]) }}"
                           class="block rounded-xl border p-2.5 transition {{ $isCurr ? 'bg-amber-50 dark:bg-amber-950/40 border-amber-400' : 'border-slate-200 dark:border-slate-700 hover:border-amber-400' }}">
                            <div class="flex items-center justify-between text-[10px] text-slate-500 dark:text-slate-400 mb-0.5">
                                <span class="font-bold text-amber-700 dark:text-amber-300">KELAS {{ $arc->grade }} / SMT {{ $arc->semester }}</span>
                                <span>{{ $arc->created_at?->diffForHumans() }}</span>
                            </div>
                            <div class="text-xs font-semibold text-slate-900 dark:text-white">{{ $arc->title }}</div>
                        </a>
                    @empty
                        <p class="text-xs text-slate-500 dark:text-slate-400 text-center py-4">Belum ada dokumen Kokurikuler tersimpan.</p>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- KOLOM KANAN: PREVIEW A4 + EXPORT + SINKRON KE RAPOR KURNAS --}}
        <div class="lg:col-span-7 space-y-4">
            @if($activeDocument)
                <div class="bg-white dark:bg-slate-800/90 border border-slate-200 dark:border-slate-700/70 rounded-2xl p-4 shadow-xs space-y-3">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800 dark:bg-amber-900/60 dark:text-amber-300">
                                    Dokumen Kokurikuler (Bagian A&ndash;K)
                                </span>
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $activeDocument->used_fallback ? 'bg-slate-100 text-slate-700 dark:bg-slate-700 dark:text-slate-200' : 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/50 dark:text-emerald-300' }}">
                                    {{ $activeDocument->used_fallback ? 'Template Standar' : 'Gemini AI' }}
                                </span>
                            </div>
                            <h3 class="text-sm font-bold text-slate-900 dark:text-white mt-1 truncate">{{ $activeDocument->title }}</h3>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            <a href="{{ route('perangkat_ajar.word', $activeDocument) }}"
                               class="px-3 py-2 rounded-xl bg-blue-600 hover:bg-blue-500 text-white text-xs font-bold shadow-xs transition">
                                Unduh Word (.doc)
                            </a>
                            <a href="{{ route('perangkat_ajar.print', $activeDocument) }}" target="_blank"
                               class="px-3 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold shadow-xs transition">
                                Cetak / PDF A4
                            </a>
                            <form action="{{ route('perangkat_ajar.destroy', $activeDocument) }}" method="POST"
                                  onsubmit="return confirm('Hapus dokumen Kokurikuler ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-3 py-2 rounded-xl bg-rose-600 hover:bg-rose-500 text-white text-xs font-bold cursor-pointer">
                                    Hapus
                                </button>
                            </form>
                        </div>
                    </div>

                    @if($canSyncToKurnas)
                        <div class="rounded-xl bg-indigo-50 dark:bg-indigo-950/40 border border-indigo-200 dark:border-indigo-700/60 p-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="text-xs text-indigo-900 dark:text-indigo-200">
                                <strong>Integrasi Rapor Kurnas:</strong> Daftarkan kegiatan ini sebagai Projek/Tema Kokurikuler resmi agar siap dinilai oleh Wali Kelas {{ $activeDocument->grade }}.
                            </div>
                            <form action="{{ route('kesiswaan.kokurikuler.sync_kurnas', $activeDocument) }}" method="POST" class="shrink-0">
                                @csrf
                                <button type="submit" class="px-3 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold cursor-pointer">
                                    Daftarkan ke Rapor Kurnas
                                </button>
                            </form>
                        </div>
                    @else
                        <div class="rounded-xl bg-slate-50 dark:bg-slate-900/60 border border-slate-200 dark:border-slate-700 px-3 py-2 text-xs text-slate-600 dark:text-slate-300">
                            Catatan: Sesuai aturan Rapor Kurnas SMA, pendaftaran tema menjadi objek nilai rapor dikelola oleh Admin atau Wakasek Kurikulum.
                        </div>
                    @endif
                </div>

                <div class="rounded-2xl bg-slate-200/80 dark:bg-slate-900/80 p-3 sm:p-5 border border-slate-300 dark:border-slate-700 overflow-x-auto">
                    <div class="bg-white rounded-lg shadow-lg p-5 sm:p-8 min-w-[640px] max-w-[210mm] mx-auto">
                        @include('perangkat_ajar.partials.document_sheet', [
                            'document' => $activeDocument,
                            'school' => $school,
                            'setting' => $kurnasSetting,
                            'forWord' => false,
                        ])
                    </div>
                </div>
            @else
                <div class="bg-white dark:bg-slate-800/90 border border-slate-200 dark:border-slate-700/70 rounded-2xl p-10 text-center space-y-3">
                    <div class="w-14 h-14 mx-auto rounded-2xl bg-amber-100 dark:bg-amber-900/50 text-amber-600 dark:text-amber-300 flex items-center justify-center text-2xl font-bold">
                        K
                    </div>
                    <h3 class="text-lg font-bold text-slate-900 dark:text-white">Siap Menyusun Dokumen Kokurikuler Kesiswaan</h3>
                    <p class="text-sm text-slate-500 dark:text-slate-400 max-w-md mx-auto">
                        Pilih program nyata dari 7 KAIH, Ekstrakurikuler Aktif, Ibadah & Tahfidz, atau Pembinaan Prestasi di panel kiri, lalu generate dokumen resmi A&ndash;K siap cetak Word/PDF.
                    </p>
                </div>
            @endif
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const modelSel = document.getElementById('koku-model');
    const customWrap = document.getElementById('koku-custom-model-wrap');
    const gradeSel = document.getElementById('koku-grade');
    const faseSel = document.getElementById('koku-fase');
    const themeInput = document.getElementById('koku-theme');
    const form = document.getElementById('koku-form');
    const submitBtn = document.getElementById('koku-submit-btn');

    if (modelSel && customWrap) {
        modelSel.addEventListener('change', function () {
            if (modelSel.value === 'Cara Lainnya') {
                customWrap.classList.remove('hidden');
            } else {
                customWrap.classList.add('hidden');
            }
        });
    }

    if (gradeSel && faseSel) {
        gradeSel.addEventListener('change', function () {
            faseSel.value = gradeSel.value === 'X' ? 'E' : 'F';
        });
    }

    document.querySelectorAll('.koku-theme-chip').forEach(btn => {
        btn.addEventListener('click', function () {
            if (themeInput) {
                themeInput.value = btn.getAttribute('data-theme') || '';
            }
        });
    });

    if (form && submitBtn) {
        form.addEventListener('submit', function () {
            submitBtn.disabled = true;
            submitBtn.classList.add('opacity-70');
            submitBtn.textContent = 'Sedang Menyusun Dokumen Kokurikuler...';
        });
    }
});
</script>
@endsection
