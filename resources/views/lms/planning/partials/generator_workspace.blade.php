@php
    use App\Models\CurriculumGeneratorDocument;

    $perangkatModules = [
        'cover' => ['label' => 'Cover Administrasi', 'badge' => 'Template', 'desc' => 'Halaman sampul resmi perangkat pembelajaran tanpa AI.'],
        'analisis_cp_tp' => ['label' => 'Analisis CP & TP', 'badge' => 'Upload Regulasi', 'desc' => 'Unggah dokumen peraturan Kementerian, analisis CP & turunkan TP sesuai kelas X/XI/XII.'],
        'prota' => ['label' => 'Program Tahunan (Prota)', 'badge' => 'Turunan CP-TP', 'desc' => 'Distribusi TP & total alokasi JP dalam 1 tahun ajaran (Semester 1 & Semester 2).'],
        'promes' => ['label' => 'Program Semester (Promes)', 'badge' => 'Turunan Prota', 'desc' => 'Jadwal pekanan & pembagian bulan efektif dalam 1 semester (Ganjil Juli–Des / Genap Jan–Jun).'],
        'atp' => ['label' => 'Alur Tujuan Pembelajaran (ATP)', 'badge' => 'Turunan Promes', 'desc' => 'Pengurutan logis CP, elemen, TP, dimensi profil Lulusan & alokasi JP lintas semester.'],
        'modul_ajar' => ['label' => 'Modul Ajar / RPM Deep Learning', 'badge' => 'Turunan ATP', 'desc' => 'Skenario pertemuan Deep Learning, kompetensi awal, LKPD, asesmen & rubrik lengkap.'],
        'bahan_ajar' => ['label' => 'Bahan Ajar', 'badge' => 'Turunan Modul', 'desc' => 'Peta konsep, uraian materi terstruktur/kontekstual, rangkuman & latihan siswa.'],
        'lkpd' => ['label' => 'Lembar Kerja (LKPD)', 'badge' => 'Turunan Bahan', 'desc' => 'Panduan aktivitas kerja kelompok/eksperimen, studi kasus & lembar refleksi peserta didik.'],
    ];

    $asesmenModules = [
        'program_asesmen' => ['label' => 'Program Asesmen', 'badge' => 'Turunan CP-TP', 'desc' => 'Peta rencana asesmen diagnostik, formatif, sumatif & mekanisme pengolahan nilai rapor.'],
        'kktp' => ['label' => 'KKTP (Kriteria)', 'badge' => 'Otomatis / Terstruktur', 'desc' => 'Penetapan pendekatan KKTP, batas minimal ketuntasan & interval nilai 4 skala.'],
        'bank_soal' => ['label' => 'Bank Soal, Kisi-Kisi & Kartu Soal', 'badge' => 'AI + CBT', 'desc' => 'Paket menyatu: Naskah 7 tipe soal, Kisi-Kisi, Kunci, Kartu Soal resmi BSKAP, serta kirim ke Bank Soal CBT.'],
    ];

    $allModules = array_merge($perangkatModules, $asesmenModules);
    $currentMeta = $allModules[$activeDocType] ?? $perangkatModules['modul_ajar'];
    $defaultGrade = $activeDocument?->grade ?? 'X';
    $defaultFase = $activeDocument?->fase ?? ($defaultGrade === 'X' ? 'E' : 'F');
    $defaultSemester = $activeDocument?->semester ?? ($kurnasSetting?->semester ?? $activeYear?->semester ?? '1');
    $defaultYearName = $activeDocument?->input_payload['academic_year_name'] ?? $activeYear?->name ?? date('Y').'/'.((int) date('Y') + 1);
    $defaultSubjectId = old('subject_id', $activeDocument?->subject_id ?? ($mySubjectIds[0] ?? $allSubjects->first()?->id));
    $selectedSourceDocId = old('source_document_id', $activeDocument?->input_payload['source_document_id'] ?? request()->query('source_doc'));

    $isAnnualDoc = in_array($activeDocType, ['cover', 'analisis_cp_tp', 'prota', 'atp'], true);
    $showCpField = in_array($activeDocType, ['prota', 'promes', 'atp', 'modul_ajar', 'bahan_ajar', 'program_asesmen', 'bank_soal'], true);
    $showTpField = in_array($activeDocType, ['prota', 'promes', 'atp', 'modul_ajar', 'bahan_ajar', 'lkpd', 'program_asesmen', 'kktp', 'bank_soal'], true);
    $showDimensionsField = in_array($activeDocType, ['analisis_cp_tp', 'atp', 'modul_ajar', 'bahan_ajar', 'lkpd', 'kktp'], true);

    $formMeta = match ($activeDocType) {
        'cover' => [
            'topic_label' => 'Judul / Fokus (Opsional)',
            'topic_placeholder' => '',
            'submit_label' => 'Susun Cover Administrasi',
        ],
        'analisis_cp_tp' => [
            'topic_label' => 'Fokus Elemen / Materi Prioritas (Opsional)',
            'topic_placeholder' => 'Kosongkan agar AI memetakan seluruh materi regulasi otomatis ke Smt 1 & Smt 2',
            'submit_label' => 'Analisis CP/TP & Buat 7 Perangkat Otomatis',
        ],
        'prota' => [
            'topic_label' => 'Ruang Lingkup Materi Pokok (1 Tahun)',
            'topic_placeholder' => 'Contoh: Algoritma, Analisis Data, Dampak Sosial Informatika',
            'submit_label' => 'Generate Program Tahunan (Prota)',
        ],
        'promes' => [
            'topic_label' => 'Fokus Materi Semester Dipilih',
            'topic_placeholder' => 'Contoh: Berpikir Komputasional & Literasi Digital (Semester Ganjil/Genap)',
            'submit_label' => 'Generate Program Semester (Promes)',
        ],
        'atp' => [
            'topic_label' => 'Ruang Lingkup Materi Lintas Fase',
            'topic_placeholder' => 'Contoh: Alur Fondasi Konsep hingga Pengembangan Proyek',
            'submit_label' => 'Generate Alur Tujuan Pembelajaran (ATP)',
        ],
        'modul_ajar' => [
            'topic_label' => 'Judul Topik / Materi Pertemuan',
            'topic_placeholder' => 'Contoh: Pemecahan Masalah Algoritmik dengan Pemrograman Modular',
            'submit_label' => 'Generate Modul Ajar Deep Learning',
        ],
        'bahan_ajar' => [
            'topic_label' => 'Judul Bahan Ajar / Bab Pembahasan',
            'topic_placeholder' => 'Contoh: Panduan Belajar Praktis Struktur Data & Logika',
            'submit_label' => 'Generate Bahan Ajar Siswa',
        ],
        'lkpd' => [
            'topic_label' => 'Judul Aktivitas / Praktik LKPD',
            'topic_placeholder' => 'Contoh: Eksplorasi & Studi Kasus Penerapan Konsep di Sekolah',
            'submit_label' => 'Generate Lembar Kerja (LKPD)',
        ],
        'program_asesmen' => [
            'topic_label' => 'Lingkup Materi Penilaian',
            'topic_placeholder' => 'Contoh: Unit Kompetensi Utama Semester Berjalan',
            'submit_label' => 'Generate Program Asesmen',
        ],
        'kktp' => [
            'topic_label' => 'Topik / Lingkup TP untuk KKTP',
            'topic_placeholder' => 'Contoh: Ketercapaian Kompetensi Inti Mata Pelajaran',
            'submit_label' => 'Generate KKTP & Interval Ketuntasan',
        ],
        'bank_soal' => [
            'topic_label' => 'Lingkup Materi Naskah Soal',
            'topic_placeholder' => 'Contoh: Ujian Akhir Semester — Seluruh Materi Pokok',
            'submit_label' => 'Generate Bank Soal, Kisi-Kisi & Kartu Soal',
        ],
        default => [
            'topic_label' => 'Topik / Materi Pokok',
            'topic_placeholder' => 'Masukkan topik materi pokok...',
            'submit_label' => 'Generate & Simpan Dokumen',
        ],
    };

    $refsPayload = [
        'outcomes' => $learningOutcomesRef->map(fn ($o) => [
            'id' => $o->id,
            'subject_id' => $o->subject_id,
            'subject_name' => $o->subject?->name ?? '',
            'phase' => $o->phase,
            'element' => $o->element,
            'description' => $o->description,
        ])->values(),
        'lms_objectives' => $lmsObjectivesRef->map(fn ($tp) => [
            'id' => $tp->id,
            'subject_id' => $tp->subject_id,
            'subject_name' => $tp->subject?->name ?? '',
            'code' => $tp->tp_code,
            'title' => $tp->title,
            'description' => trim(($tp->title ? $tp->title.': ' : '').($tp->description ?? '')),
        ])->values(),
        'goals' => $learningGoals->map(fn ($g) => [
            'id' => $g->id,
            'subject_id' => $g->subject_id,
            'subject_name' => $g->subject?->name ?? '',
            'grade' => $g->grade,
            'code' => $g->code,
            'description' => $g->description,
        ])->values(),
    ];

    $chainOrder = CurriculumGeneratorDocument::CASCADE_CHAIN_ORDER;
    $activeChainPos = $activeDocument ? array_search($activeDocument->doc_type, $chainOrder, true) : false;
    $nextChainType = ($activeChainPos !== false && isset($chainOrder[$activeChainPos + 1])) ? $chainOrder[$activeChainPos + 1] : null;
    $remainingChainTypes = ($activeChainPos !== false) ? array_slice($chainOrder, $activeChainPos + 1) : [];
@endphp

<div class="space-y-6">
    {{-- NAVIGASI MODUL GENERATOR (8 PERANGKAT AJAR + 5 ASESMEN) --}}
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-xs space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-slate-200 dark:border-slate-800 pb-3">
            <div>
                <h2 class="text-base font-bold text-slate-900 dark:text-white">
                    Generator Terpadu Analisis CP/TP, Perangkat Ajar &amp; Asesmen (Word .doc &amp; PDF A4)
                </h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    Unggah regulasi Kementerian pada <strong>Analisis CP &amp; TP</strong> maka otomatis tersusun <strong>Prota, Promes Smt 1 &amp; Smt 2, ATP, Modul Ajar, Bahan Ajar &amp; KKTP</strong>; serta paket menyatu <strong>Bank Soal, Kisi-Kisi &amp; Kartu Soal (AI + CBT)</strong>.
                </p>
            </div>
            <span class="px-3 py-1 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 border border-indigo-200 dark:border-indigo-800 text-xs font-bold text-indigo-700 dark:text-indigo-300 shrink-0">
                Arsip Generator: {{ $totalGeneratorArchives }} Dokumen
            </span>
        </div>

        <div>
            <div class="text-xs font-bold uppercase tracking-wider {{ $activeTab === 'perangkat_kit' ? 'text-indigo-600 dark:text-indigo-400' : 'text-slate-500 dark:text-slate-400' }} mb-2">
                1. Perangkat Ajar &amp; Analisis Regulasi (8 Modul)
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-4 gap-2">
                @foreach($perangkatModules as $key => $meta)
                    @php $isActive = $activeDocType === $key; @endphp
                    <a href="{{ route('lms.planning.index', ['tab' => $key, 'new' => 1]) }}"
                       class="rounded-xl p-3 border text-left transition {{ $isActive ? 'bg-indigo-600 border-indigo-500 text-white shadow-sm' : 'bg-slate-50 dark:bg-slate-900/60 border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:border-indigo-400' }}">
                        <div class="text-[10px] font-bold uppercase {{ $isActive ? 'text-indigo-100' : 'text-indigo-600 dark:text-indigo-400' }}">
                            {{ $meta['badge'] }}
                        </div>
                        <div class="text-xs font-bold mt-0.5 leading-snug">{{ $meta['label'] }}</div>
                    </a>
                @endforeach
            </div>
        </div>

        <div>
            <div class="text-xs font-bold uppercase tracking-wider {{ $activeTab === 'asesmen_kit' ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-500 dark:text-slate-400' }} mb-2">
                2. Asesmen &amp; Bank Soal Terpadu (3 Modul)
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 lg:grid-cols-3 gap-2">
                @foreach($asesmenModules as $key => $meta)
                    @php $isActive = $activeDocType === $key; @endphp
                    <a href="{{ route('lms.planning.index', ['tab' => $key, 'new' => 1]) }}"
                       class="rounded-xl p-3 border text-left transition {{ $isActive ? 'bg-emerald-600 border-emerald-500 text-white shadow-sm' : 'bg-slate-50 dark:bg-slate-900/60 border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:border-emerald-400' }}">
                        <div class="text-[10px] font-bold uppercase {{ $isActive ? 'text-emerald-100' : 'text-emerald-600 dark:text-emerald-400' }}">
                            {{ $meta['badge'] }}
                        </div>
                        <div class="text-xs font-bold mt-0.5 leading-snug">{{ $meta['label'] }}</div>
                    </a>
                @endforeach
            </div>
        </div>
    </div>

    {{-- WORKSPACE 2 KOLOM: FORM & ARSIP (KIRI) + PREVIEW A4 (KANAN) --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        {{-- KOLOM KIRI --}}
        <div class="lg:col-span-5 space-y-5">
            <form action="{{ route('lms.planning.generator.generate') }}" method="POST" enctype="multipart/form-data" id="kit-generator-form"
                  class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-xs space-y-4">
                @csrf
                <input type="hidden" name="doc_type" value="{{ $activeDocType }}">
                <input type="hidden" name="jenjang" value="SMA">

                <div class="flex items-start justify-between gap-2 border-b border-slate-200 dark:border-slate-800 pb-3">
                    <div>
                        <h2 class="text-base font-bold text-slate-900 dark:text-white">{{ $currentMeta['label'] }}</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">{{ $currentMeta['desc'] }}</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-lg bg-indigo-100 dark:bg-indigo-900/60 text-indigo-700 dark:text-indigo-300 text-xs font-bold shrink-0">
                        {{ $currentMeta['badge'] }}
                    </span>
                </div>

                {{-- IDENTITAS UMUM --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="sm:col-span-2">
                        <label for="kit-subject-id" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">
                            Mata Pelajaran (Master Data SIS-SMA1LE)
                        </label>
                        <select name="subject_id" id="kit-subject-id"
                                class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm px-3 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            <option value="">-- Pilih / Ketik Manual di Bawah --</option>
                            @foreach($allSubjects as $subj)
                                @php $isMine = in_array($subj->id, $mySubjectIds, true); @endphp
                                <option value="{{ $subj->id }}"
                                        data-name="{{ $subj->name }}"
                                        {{ (string) $defaultSubjectId === (string) $subj->id ? 'selected' : '' }}>
                                    {{ $isMine ? '★ ' : '' }}{{ $subj->name }} ({{ $subj->code }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="sm:col-span-2">
                        <label for="kit-subject-name" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">
                            Label Nama Mata Pelajaran Tercetak
                        </label>
                        <input type="text" name="subject_name" id="kit-subject-name"
                               value="{{ old('subject_name', $allSubjects->firstWhere('id', $defaultSubjectId)?->name ?? $activeDocument?->subject_name ?? 'Informatika') }}"
                               placeholder="Contoh: Informatika Tingkat Lanjut"
                               class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm px-3 py-2">
                    </div>

                    <div>
                        <label for="kit-class-id" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">
                            Rombel Spesifik (Opsional)
                        </label>
                        <select name="school_class_id" id="kit-class-id"
                                class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm px-3 py-2">
                            <option value="">-- Semua Rombel Tingkat --</option>
                            @foreach($classes as $cls)
                                <option value="{{ $cls->id }}" data-grade="{{ $cls->grade }}"
                                        {{ (string) old('school_class_id', $activeDocument?->school_class_id) === (string) $cls->id ? 'selected' : '' }}>
                                    {{ $cls->name }} (Kelas {{ $cls->grade }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label for="kit-grade" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Tingkat</label>
                            <select name="grade" id="kit-grade"
                                    class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm px-2.5 py-2">
                                @foreach(['X', 'XI', 'XII'] as $g)
                                    <option value="{{ $g }}" {{ old('grade', $defaultGrade) === $g ? 'selected' : '' }}>Kelas {{ $g }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="kit-fase" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Fase</label>
                            <select name="fase" id="kit-fase"
                                    class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm px-2.5 py-2">
                                <option value="E" {{ old('fase', $defaultFase) === 'E' ? 'selected' : '' }}>Fase E</option>
                                <option value="F" {{ old('fase', $defaultFase) === 'F' ? 'selected' : '' }}>Fase F</option>
                            </select>
                        </div>
                    </div>

                    @if($isAnnualDoc)
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Cakupan Semester</label>
                            <input type="hidden" name="semester" value="1">
                            <div class="w-full rounded-xl border border-indigo-200 dark:border-indigo-700/60 bg-indigo-50/70 dark:bg-indigo-950/40 text-indigo-800 dark:text-indigo-200 text-xs font-bold px-3 py-2.5">
                                {{ match($activeDocType) {
                                    'analisis_cp_tp' => 'Otomatis: Semester 1 (Ganjil) & Semester 2 (Genap)',
                                    'prota' => '1 Tahun Pelajaran (Semester 1 & 2)',
                                    'atp' => 'Alur Lintas Semester (Fase E / F)',
                                    default => 'Perangkat 1 Tahun / Multi-Semester',
                                } }}
                            </div>
                        </div>
                    @else
                        <div>
                            <label for="kit-semester" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Semester</label>
                            <select name="semester" id="kit-semester"
                                    class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm px-3 py-2">
                                <option value="1" {{ old('semester', $defaultSemester) == '1' ? 'selected' : '' }}>1 (Ganjil)</option>
                                <option value="2" {{ old('semester', $defaultSemester) == '2' ? 'selected' : '' }}>2 (Genap)</option>
                            </select>
                        </div>
                    @endif

                    <div>
                        <label for="kit-year" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Tahun Pelajaran</label>
                        <input type="text" name="academic_year_name" id="kit-year" value="{{ old('academic_year_name', $defaultYearName) }}"
                               class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm px-3 py-2">
                    </div>

                    <div>
                        <label for="kit-author" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Guru Penyusun</label>
                        <input type="text" name="author_name" id="kit-author" value="{{ old('author_name', $defaultAuthorName) }}"
                               class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm px-3 py-2">
                    </div>

                    <div>
                        <label for="kit-nip" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">NIP / NUPTK</label>
                        <input type="text" name="author_nip" id="kit-nip" value="{{ old('author_nip', $defaultAuthorNip) }}"
                               class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm px-3 py-2">
                    </div>
                </div>

                @if($activeDocType === 'cover')
                    <div class="space-y-3 border-t border-slate-200 dark:border-slate-800 pt-3">
                        <div>
                            <label for="kit-cover-title" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Jenis Cover Resmi</label>
                            <select name="cover_title" id="kit-cover-title"
                                    class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm px-3 py-2">
                                @foreach(CurriculumGeneratorDocument::COVER_TITLES as $ct)
                                    <option value="{{ $ct }}">{{ $ct }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="kit-cover-custom" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Judul Custom (Opsional)</label>
                            <input type="text" name="cover_custom_title" id="kit-cover-custom" placeholder="Kosongkan jika memakai pilihan jenis cover"
                                   class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm px-3 py-2">
                        </div>
                        <div>
                            <label for="kit-cover-sub" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Subjudul Cover</label>
                            <input type="text" name="cover_subtitle" id="kit-cover-sub" value="KURIKULUM MERDEKA & DEEP LEARNING"
                                   class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm px-3 py-2">
                        </div>
                    </div>
                @elseif($activeDocType === 'analisis_cp_tp')
                    {{-- UPLOAD DOKUMEN REGULASI KEMENTERIAN --}}
                    <div class="rounded-xl bg-sky-50/80 dark:bg-sky-950/30 border border-sky-200 dark:border-sky-800/60 p-3.5 space-y-3">
                        <div>
                            <label for="kit-regulation-file" class="block text-xs font-bold text-sky-900 dark:text-sky-200 mb-1">
                                Unggah Dokumen Peraturan Kementerian (.pdf / .docx / .txt — Maks 100 MB)
                            </label>
                            <input type="file" name="regulation_file" id="kit-regulation-file" accept=".pdf,.docx,.txt,.md"
                                   class="w-full rounded-lg border border-sky-300 dark:border-sky-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-200 px-2.5 py-2">
                            <p class="text-[11px] text-sky-700 dark:text-sky-300 mt-1">
                                Mendukung SK BSKAP / Permendikdasmen ukuran besar s.d. 100 MB. Bila unggahan terbatasi oleh konfigurasi server web atau ukuran file melebihi batas hosting, Anda dapat langsung menempel kutipan teks CP mata pelajaran pada kolom di bawah ini.
                            </p>
                        </div>

                        <div>
                            <label for="kit-regulation-text" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">
                                Atau Tempel Teks Regulasi / CP Resmi Kementerian
                            </label>
                            <textarea name="regulation_text" id="kit-regulation-text" rows="4"
                                      placeholder="Tempel kutipan resmi Capaian Pembelajaran dari peraturan Kemendikdasmen/BSKAP di sini apabila tidak mengunggah berkas..."
                                      class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-xs px-3 py-2">{{ old('regulation_text') }}</textarea>
                        </div>

                        <label class="flex items-center gap-2 text-xs font-semibold text-slate-800 dark:text-slate-200 cursor-pointer">
                            <input type="checkbox" name="sync_cp_tp_to_lms" value="1" checked class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                            <span>Otomatis simpan CP &amp; TP hasil analisis ke Bank CP/TP LMS sesuai Kelas dipilih</span>
                        </label>

                        <label class="flex items-start gap-2 text-xs font-bold text-indigo-900 dark:text-indigo-200 cursor-pointer">
                            <input type="checkbox" name="auto_generate_derivatives" value="1" checked class="mt-0.5 rounded border-indigo-400 text-indigo-600 focus:ring-indigo-500">
                            <span>Otomatis langsung buat Prota, Promes Semester 1 (Ganjil), Promes Semester 2 (Genap), ATP, Modul Ajar, Bahan Ajar, dan KKTP</span>
                        </label>
                    </div>

                    <div class="space-y-3 border-t border-slate-200 dark:border-slate-800 pt-3">
                        <div>
                            <label for="kit-topic" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">{{ $formMeta['topic_label'] }}</label>
                            <input type="text" name="topic" id="kit-topic"
                                   value="{{ old('topic', $activeDocument?->input_payload['topic'] ?? '') }}"
                                   placeholder="{{ $formMeta['topic_placeholder'] }}"
                                   class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm px-3 py-2">
                        </div>
                        <div>
                            <label for="kit-cp" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Catatan CP Tambahan (Opsional)</label>
                            <textarea name="cp" id="kit-cp" rows="2" placeholder="Opsional — jika kosong akan diekstrak dari dokumen/CP LMS"
                                      class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-xs px-3 py-2">{{ old('cp', $activeDocument?->input_payload['cp'] ?? '') }}</textarea>
                        </div>
                        <div>
                            <span class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Dimensi Profil Lulusan Sasaran (Turun ke Perangkat Otomatis)</span>
                            @php
                                $selectedDims = (array) old('target_dimensions', $activeDocument?->input_payload['target_dimensions'] ?? ['Penalaran Kritis', 'Kemandirian', 'Kolaborasi']);
                            @endphp
                            <div class="grid grid-cols-2 gap-1.5">
                                @foreach(CurriculumGeneratorDocument::GRADUATE_DIMENSIONS as $dim)
                                    <label class="flex items-center gap-1.5 rounded-lg border border-slate-200 dark:border-slate-700 px-2.5 py-1.5 text-xs text-slate-700 dark:text-slate-200 cursor-pointer hover:bg-slate-50 dark:hover:bg-slate-800/60">
                                        <input type="checkbox" name="target_dimensions[]" value="{{ $dim }}"
                                               class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                                               {{ in_array($dim, $selectedDims, true) ? 'checked' : '' }}>
                                        <span class="truncate">{{ $dim }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @else
                    {{-- HUBUNGKAN KE DOKUMEN INDUK (ANALISIS CP-TP / PROTA / BANK SOAL) --}}
                    @if(isset($chainDocuments) && $chainDocuments->isNotEmpty())
                        <div class="rounded-xl bg-emerald-50/70 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-700/60 p-3 space-y-2">
                            <label for="kit-source-doc" class="block text-xs font-bold text-emerald-900 dark:text-emerald-200">
                                Sumber Rujukan Dokumen Induk (Anti-Karangan)
                            </label>
                            <select name="source_document_id" id="kit-source-doc"
                                    class="w-full rounded-lg border border-emerald-300 dark:border-emerald-700 bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-100 text-xs px-2.5 py-2">
                                <option value="">-- Tidak menggunakan dokumen induk / isi manual di bawah --</option>
                                @foreach($chainDocuments as $cDoc)
                                    @if($cDoc->id !== $activeDocument?->id)
                                        <option value="{{ $cDoc->id }}" {{ (string) $selectedSourceDocId === (string) $cDoc->id ? 'selected' : '' }}>
                                            [{{ $cDoc->docTypeLabel() }}] {{ Str::limit($cDoc->title, 75) }}
                                        </option>
                                    @endif
                                @endforeach
                            </select>
                            <p class="text-[11px] text-emerald-700 dark:text-emerald-300">
                                Pilih <strong>Analisis CP &amp; TP</strong> atau dokumen hulu (seperti Bank Soal/Kisi-Kisi) agar isi dokumen diturunkan langsung secara konsisten.
                            </p>
                        </div>
                    @endif

                    @if($activeDocType === 'bank_soal')
                        <div class="rounded-xl bg-amber-50/70 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-700/60 p-3 space-y-2">
                            <label class="flex items-start gap-2 text-xs font-semibold text-amber-900 dark:text-amber-200 cursor-pointer">
                                <input type="checkbox" name="use_question_bank_db" value="1" {{ old('use_question_bank_db') ? 'checked' : '' }}
                                       class="mt-0.5 rounded border-amber-400 text-amber-600 focus:ring-amber-500">
                                <span>
                                    Susun paket lengkap (Bank Soal, Kisi-Kisi &amp; Kartu Soal) langsung dari butir soal nyata di <strong>Bank Soal Master LMS ({{ $questionBankCount ?? 0 }} soal)</strong> tanpa mengarang soal baru.
                                </span>
                            </label>
                        </div>
                    @endif

                    {{-- PICKER CP & TP DARI DATABASE LMS + RAPOR KURNAS --}}
                    <div class="rounded-xl bg-indigo-50/70 dark:bg-indigo-950/30 border border-indigo-200/80 dark:border-indigo-700/50 p-3 space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-bold text-indigo-800 dark:text-indigo-200">Tarik CP / TP dari LMS &amp; Rapor Kurnas</span>
                            <span class="text-[11px] text-indigo-600 dark:text-indigo-300" id="kit-ref-count"></span>
                        </div>
                        <div class="flex flex-col sm:flex-row gap-2">
                            <select id="kit-ref-picker"
                                    class="flex-1 min-w-0 rounded-lg border border-indigo-300 dark:border-indigo-700 bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-100 text-xs px-2.5 py-2">
                                <option value="">-- Pilih Capaian / Tujuan Pembelajaran tersimpan --</option>
                            </select>
                            <button type="button" id="kit-ref-apply-btn"
                                    class="px-3 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-semibold shrink-0 cursor-pointer">
                                Tempel
                            </button>
                        </div>
                    </div>

                    <div class="space-y-3 border-t border-slate-200 dark:border-slate-800 pt-3">
                        {{-- PARAMETER KHUSUS PER MODUL --}}
                        @if($activeDocType === 'prota')
                            <div class="rounded-xl bg-indigo-50/70 dark:bg-indigo-950/30 border border-indigo-200 dark:border-indigo-700/60 p-3 grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label for="kit-total-jp" class="block text-xs font-semibold text-indigo-900 dark:text-indigo-200 mb-1">Total JP Setahun</label>
                                    <input type="number" name="total_jp" id="kit-total-jp" min="12" max="400"
                                           value="{{ old('total_jp', $activeDocument?->input_payload['total_jp'] ?? 72) }}"
                                           class="w-full rounded-xl border border-indigo-300 dark:border-indigo-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm px-3 py-2">
                                </div>
                                <div>
                                    <label for="kit-pekan-prota" class="block text-xs font-semibold text-indigo-900 dark:text-indigo-200 mb-1">Pekan Efektif / Tahun</label>
                                    <input type="number" name="pekan_efektif" id="kit-pekan-prota" min="12" max="45"
                                           value="{{ old('pekan_efektif', $activeDocument?->input_payload['pekan_efektif'] ?? 36) }}"
                                           class="w-full rounded-xl border border-indigo-300 dark:border-indigo-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm px-3 py-2">
                                </div>
                            </div>
                        @elseif($activeDocType === 'promes')
                            <div class="rounded-xl bg-sky-50/80 dark:bg-sky-950/30 border border-sky-200 dark:border-sky-800/60 p-3 grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label for="kit-jp-pekan" class="block text-xs font-semibold text-sky-900 dark:text-sky-200 mb-1">JP per Pekan</label>
                                    <input type="number" name="jp_per_pekan" id="kit-jp-pekan" min="1" max="16"
                                           value="{{ old('jp_per_pekan', $activeDocument?->input_payload['jp_per_pekan'] ?? 2) }}"
                                           class="w-full rounded-xl border border-sky-300 dark:border-sky-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm px-3 py-2">
                                </div>
                                <div>
                                    <label for="kit-pekan-promes" class="block text-xs font-semibold text-sky-900 dark:text-sky-200 mb-1">Pekan Efektif Semester</label>
                                    <input type="number" name="pekan_efektif" id="kit-pekan-promes" min="6" max="24"
                                           value="{{ old('pekan_efektif', $activeDocument?->input_payload['pekan_efektif'] ?? 18) }}"
                                           class="w-full rounded-xl border border-sky-300 dark:border-sky-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm px-3 py-2">
                                </div>
                            </div>
                        @elseif($activeDocType === 'atp')
                            <div class="rounded-xl bg-indigo-50/70 dark:bg-indigo-950/30 border border-indigo-200 dark:border-indigo-700/60 p-3">
                                <label for="kit-urutan-atp" class="block text-xs font-semibold text-indigo-900 dark:text-indigo-200 mb-1">Pola Pengurutan Alur Tujuan Pembelajaran</label>
                                <select name="urutan_atp" id="kit-urutan-atp"
                                        class="w-full rounded-xl border border-indigo-300 dark:border-indigo-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm px-3 py-2">
                                    @foreach([
                                        'Dari Prasyarat ke Kompleks (Konkret ke Abstrak)',
                                        'Mengikuti Urutan Elemen CP Kementerian',
                                        'Berbasis Proyek Kontekstual',
                                    ] as $optUrutan)
                                        <option value="{{ $optUrutan }}" {{ old('urutan_atp', $activeDocument?->input_payload['urutan_atp'] ?? '') === $optUrutan ? 'selected' : '' }}>{{ $optUrutan }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @elseif($activeDocType === 'modul_ajar')
                            <div class="rounded-xl bg-indigo-50/70 dark:bg-indigo-950/30 border border-indigo-200 dark:border-indigo-700/60 p-3 space-y-2.5">
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div>
                                        <label for="kit-alokasi" class="block text-xs font-semibold text-indigo-900 dark:text-indigo-200 mb-1">Alokasi Waktu Pertemuan</label>
                                        <input type="text" name="alokasi" id="kit-alokasi"
                                               value="{{ old('alokasi', $activeDocument?->input_payload['alokasi'] ?? '2 x 45 Menit (1 Pertemuan)') }}"
                                               class="w-full rounded-xl border border-indigo-300 dark:border-indigo-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm px-3 py-2">
                                    </div>
                                    <div>
                                        <label for="kit-model-pembelajaran" class="block text-xs font-semibold text-indigo-900 dark:text-indigo-200 mb-1">Model Pembelajaran</label>
                                        <select name="model_pembelajaran" id="kit-model-pembelajaran"
                                                class="w-full rounded-xl border border-indigo-300 dark:border-indigo-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm px-3 py-2">
                                            @foreach(CurriculumGeneratorDocument::LEARNING_MODELS as $lm)
                                                <option value="{{ $lm }}" {{ old('model_pembelajaran', $activeDocument?->input_payload['model_pembelajaran'] ?? '') === $lm ? 'selected' : '' }}>{{ $lm }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div>
                                    <label for="kit-kompetensi-awal" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Kompetensi Awal Prasyarat (Opsional)</label>
                                    <input type="text" name="kompetensi_awal" id="kit-kompetensi-awal"
                                           value="{{ old('kompetensi_awal', $activeDocument?->input_payload['kompetensi_awal'] ?? '') }}"
                                           placeholder="Pengetahuan/keterampilan prasyarat sebelum mempelajari materi ini"
                                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-xs px-3 py-2">
                                </div>
                                <div>
                                    <label for="kit-sarana-media" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Sarana, Prasarana &amp; Media (Opsional)</label>
                                    <input type="text" name="sarana_media" id="kit-sarana-media"
                                           value="{{ old('sarana_media', $activeDocument?->input_payload['sarana_media'] ?? '') }}"
                                           placeholder="Contoh: Proyektor, Laptop, LKPD Digital LMS, Ruang Lab"
                                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-xs px-3 py-2">
                                </div>
                            </div>
                        @elseif($activeDocType === 'bahan_ajar')
                            <div class="rounded-xl bg-amber-50/70 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-700/60 p-3">
                                <label for="kit-gaya-penyajian" class="block text-xs font-semibold text-amber-900 dark:text-amber-200 mb-1">Gaya Penyajian Bahan Ajar</label>
                                <select name="gaya_penyajian" id="kit-gaya-penyajian"
                                        class="w-full rounded-xl border border-amber-300 dark:border-amber-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm px-3 py-2">
                                    @foreach([
                                        'Uraian Naratif + Studi Kasus Nyata',
                                        'Ringkas Terstruktur + Peta Konsep',
                                        'Eksplorasi Mendalam + Latihan HOTS',
                                    ] as $optGaya)
                                        <option value="{{ $optGaya }}" {{ old('gaya_penyajian', $activeDocument?->input_payload['gaya_penyajian'] ?? '') === $optGaya ? 'selected' : '' }}>{{ $optGaya }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @elseif($activeDocType === 'lkpd')
                            <div class="rounded-xl bg-sky-50/80 dark:bg-sky-950/30 border border-sky-200 dark:border-sky-800/60 p-3 space-y-2.5">
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div>
                                        <label for="kit-alokasi" class="block text-xs font-semibold text-sky-900 dark:text-sky-200 mb-1">Alokasi Pengerjaan</label>
                                        <input type="text" name="alokasi" id="kit-alokasi"
                                               value="{{ old('alokasi', $activeDocument?->input_payload['alokasi'] ?? '2 x 45 Menit') }}"
                                               class="w-full rounded-xl border border-sky-300 dark:border-sky-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm px-3 py-2">
                                    </div>
                                    <div>
                                        <label for="kit-model-pembelajaran" class="block text-xs font-semibold text-sky-900 dark:text-sky-200 mb-1">Pendekatan Aktivitas</label>
                                        <select name="model_pembelajaran" id="kit-model-pembelajaran"
                                                class="w-full rounded-xl border border-sky-300 dark:border-sky-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm px-3 py-2">
                                            @foreach(CurriculumGeneratorDocument::LEARNING_MODELS as $lm)
                                                <option value="{{ $lm }}" {{ old('model_pembelajaran', $activeDocument?->input_payload['model_pembelajaran'] ?? '') === $lm ? 'selected' : '' }}>{{ $lm }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div>
                                    <label for="kit-jenis-lkpd" class="block text-xs font-semibold text-sky-900 dark:text-sky-200 mb-1">Jenis Aktivitas LKPD</label>
                                    <select name="jenis_aktivitas_lkpd" id="kit-jenis-lkpd"
                                            class="w-full rounded-xl border border-sky-300 dark:border-sky-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm px-3 py-2">
                                        @foreach([
                                            'Studi Kasus & Diskusi Kelompok',
                                            'Eksperimen / Observasi Lapangan',
                                            'Proyek Pemecahan Masalah (PjBL)',
                                            'Analisis Data & Artikel Kontekstual',
                                        ] as $optLkpd)
                                            <option value="{{ $optLkpd }}" {{ old('jenis_aktivitas_lkpd', $activeDocument?->input_payload['jenis_aktivitas_lkpd'] ?? '') === $optLkpd ? 'selected' : '' }}>{{ $optLkpd }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        @elseif($activeDocType === 'program_asesmen')
                            <div class="rounded-xl bg-emerald-50/70 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-700/60 p-3">
                                <label for="kit-cakupan-asesmen" class="block text-xs font-semibold text-emerald-900 dark:text-emerald-200 mb-1">Cakupan Program Asesmen</label>
                                <select name="cakupan_asesmen" id="kit-cakupan-asesmen"
                                        class="w-full rounded-xl border border-emerald-300 dark:border-emerald-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm px-3 py-2">
                                    @foreach([
                                        'Lengkap 1 Semester (Diagnostik, Formatif, Sumatif)',
                                        'Fokus Asesmen Sumatif Lingkup Materi',
                                        'Fokus Penilaian Proyek & Unjuk Kerja',
                                    ] as $optCakupan)
                                        <option value="{{ $optCakupan }}" {{ old('cakupan_asesmen', $activeDocument?->input_payload['cakupan_asesmen'] ?? '') === $optCakupan ? 'selected' : '' }}>{{ $optCakupan }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @elseif($activeDocType === 'kktp')
                            <div class="rounded-xl bg-emerald-50/70 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-700/60 p-3 grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label for="kit-pendekatan-kktp" class="block text-xs font-semibold text-emerald-900 dark:text-emerald-200 mb-1">Pendekatan KKTP</label>
                                    <select name="pendekatan_kktp" id="kit-pendekatan-kktp"
                                            class="w-full rounded-xl border border-emerald-300 dark:border-emerald-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm px-3 py-2">
                                        @foreach([
                                            'Interval Nilai 4 Skala',
                                            'Deskripsi Kriteria Ketercapaian',
                                            'Rubrik Aspek (Pengetahuan, Keterampilan, Sikap)',
                                        ] as $optKktp)
                                            <option value="{{ $optKktp }}" {{ old('pendekatan_kktp', $activeDocument?->input_payload['pendekatan_kktp'] ?? '') === $optKktp ? 'selected' : '' }}>{{ $optKktp }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label for="kit-batas-tuntas" class="block text-xs font-semibold text-emerald-900 dark:text-emerald-200 mb-1">Batas Minimal Tuntas (Nilai ≥)</label>
                                    <input type="number" name="batas_tuntas" id="kit-batas-tuntas" min="50" max="90"
                                           value="{{ old('batas_tuntas', $activeDocument?->input_payload['batas_tuntas'] ?? 76) }}"
                                           class="w-full rounded-xl border border-emerald-300 dark:border-emerald-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm px-3 py-2">
                                </div>
                            </div>
                        @endif

                        <div>
                            <label for="kit-topic" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">{{ $formMeta['topic_label'] }}</label>
                            <input type="text" name="topic" id="kit-topic"
                                   value="{{ old('topic', $activeDocument?->input_payload['topic'] ?? '') }}"
                                   placeholder="{{ $formMeta['topic_placeholder'] }}"
                                   class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm px-3 py-2">
                        </div>

                        @if($showCpField)
                            <div>
                                <label for="kit-cp" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Capaian Pembelajaran (CP)</label>
                                <textarea name="cp" id="kit-cp" rows="2" placeholder="Otomatis terisi bila diturunkan dari Analisis CP & TP atau tempel dari LMS"
                                          class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-xs px-3 py-2">{{ old('cp', $activeDocument?->input_payload['cp'] ?? '') }}</textarea>
                            </div>
                        @endif

                        @if($showTpField)
                            <div>
                                <label for="kit-tp" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">
                                    {{ $activeDocType === 'lkpd' ? 'Tujuan Pembelajaran yang Dilatihkan (TP)' : ($activeDocType === 'kktp' ? 'Tujuan Pembelajaran Target Ketuntasan (TP)' : 'Tujuan Pembelajaran (TP)') }}
                                </label>
                                <textarea name="tp" id="kit-tp" rows="2" placeholder="Otomatis terisi bila diturunkan dari Analisis CP & TP atau tempel dari LMS"
                                          class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-xs px-3 py-2">{{ old('tp', $activeDocument?->input_payload['tp'] ?? '') }}</textarea>
                            </div>
                        @endif

                        @if(in_array($activeDocType, ['kisi_kisi', 'kartu_soal'], true))
                            <div>
                                <label for="kit-jumlah-soal" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Target Jumlah Baris / Kartu Soal</label>
                                <input type="number" name="jumlah_soal" id="kit-jumlah-soal" min="3" max="50"
                                       value="{{ old('jumlah_soal', $activeDocument?->input_payload['jumlah_soal'] ?? 10) }}"
                                       class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm px-3 py-2">
                            </div>
                        @endif

                        @if($activeDocType === 'bank_soal')
                            <div class="rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 p-3 space-y-3">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-bold text-slate-800 dark:text-slate-100">Komposisi Bagian Soal Dinamis (7 Tipe)</span>
                                    <button type="button" id="kit-add-comp-btn"
                                            class="px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-semibold cursor-pointer">
                                        + Tambah Bagian
                                    </button>
                                </div>

                                <div id="kit-composition-rows" class="space-y-2">
                                    @php
                                        $existingComp = (array) old('composition', $activeDocument?->input_payload['composition'] ?? [
                                            ['type' => 'Pilihan Ganda', 'count' => 5],
                                            ['type' => 'Uraian / Essay', 'count' => 2],
                                        ]);
                                    @endphp
                                    @foreach($existingComp as $idx => $compRow)
                                        <div class="kit-comp-row flex items-center gap-2">
                                            <select name="composition[{{ $idx }}][type]"
                                                    class="flex-1 min-w-0 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-slate-900 dark:text-white text-xs px-2.5 py-2">
                                                @foreach(CurriculumGeneratorDocument::QUESTION_TYPES as $qKey => $qLabel)
                                                    <option value="{{ $qKey }}" {{ ($compRow['type'] ?? '') === $qKey ? 'selected' : '' }}>{{ $qLabel }}</option>
                                                @endforeach
                                            </select>
                                            <input type="number" name="composition[{{ $idx }}][count]" min="1" max="30"
                                                   value="{{ (int) ($compRow['count'] ?? 5) }}"
                                                   class="w-20 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-slate-900 dark:text-white text-xs px-2.5 py-2 text-center">
                                            <button type="button" class="kit-remove-comp px-2 py-2 rounded-lg text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950 text-xs font-bold cursor-pointer">✕</button>
                                        </div>
                                    @endforeach
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 pt-1">
                                    <div>
                                        <label for="kit-taksonomi" class="block text-[11px] font-semibold text-slate-600 dark:text-slate-300 mb-1">Taksonomi Bloom</label>
                                        <select name="taksonomi" id="kit-taksonomi"
                                                class="w-full rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-slate-900 dark:text-white text-xs px-2 py-1.5">
                                            @foreach(CurriculumGeneratorDocument::BLOOM_LEVELS as $bl)
                                                <option value="{{ $bl }}" {{ old('taksonomi', $activeDocument?->input_payload['taksonomi'] ?? 'C4 - Menganalisis') === $bl ? 'selected' : '' }}>{{ $bl }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label for="kit-karakter" class="block text-[11px] font-semibold text-slate-600 dark:text-slate-300 mb-1">Karakter</label>
                                        <select name="karakter" id="kit-karakter"
                                                class="w-full rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-slate-900 dark:text-white text-xs px-2 py-1.5">
                                            @foreach(CurriculumGeneratorDocument::QUESTION_CHARACTERS as $kc)
                                                <option value="{{ $kc }}" {{ old('karakter', $activeDocument?->input_payload['karakter'] ?? 'HOTS') === $kc ? 'selected' : '' }}>{{ $kc }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label for="kit-pg-opt" class="block text-[11px] font-semibold text-slate-600 dark:text-slate-300 mb-1">Opsi PG</label>
                                        <select name="pg_options_count" id="kit-pg-opt"
                                                class="w-full rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-slate-900 dark:text-white text-xs px-2 py-1.5">
                                            @foreach([3, 4, 5] as $optCnt)
                                                <option value="{{ $optCnt }}" {{ (int) old('pg_options_count', $activeDocument?->input_payload['pg_options_count'] ?? 4) === $optCnt ? 'selected' : '' }}>{{ $optCnt }} Opsi</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </div>
                        @endif

                        {{-- 8 DIMENSI PROFIL LULUSAN --}}
                        @if($showDimensionsField)
                            <div>
                                <span class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Dimensi Profil Lulusan Fokus</span>
                                @php
                                    $selectedDims = (array) old('target_dimensions', $activeDocument?->input_payload['target_dimensions'] ?? ['Penalaran Kritis', 'Kemandirian', 'Kolaborasi']);
                                @endphp
                                <div class="grid grid-cols-2 gap-1.5">
                                    @foreach(CurriculumGeneratorDocument::GRADUATE_DIMENSIONS as $dim)
                                        <label class="flex items-center gap-1.5 rounded-lg border border-slate-200 dark:border-slate-700 px-2.5 py-1.5 text-xs text-slate-700 dark:text-slate-200 cursor-pointer hover:bg-slate-50 dark:hover:bg-slate-800/60">
                                            <input type="checkbox" name="target_dimensions[]" value="{{ $dim }}"
                                                   class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                                                   {{ in_array($dim, $selectedDims, true) ? 'checked' : '' }}>
                                            <span class="truncate">{{ $dim }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                @endif

                <button type="submit" id="kit-submit-btn"
                        class="w-full py-2.5 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-sm font-bold shadow-xs transition flex items-center justify-center gap-2 cursor-pointer">
                    <span>{{ $formMeta['submit_label'] }}</span>
                </button>
            </form>

            {{-- PANEL ARSIP DOKUMEN GENERATOR --}}
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-xs space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white">Arsip Tersimpan</h3>
                    <span class="text-xs text-slate-500 dark:text-slate-400">{{ $generatorArchives->count() }} item</span>
                </div>
                <form method="GET" action="{{ route('lms.planning.index') }}" class="flex gap-2">
                    <input type="hidden" name="tab" value="{{ $activeDocType }}">
                    <input type="text" name="q" value="{{ $kitSearch }}" placeholder="Cari judul atau mapel..."
                           class="flex-1 min-w-0 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-xs px-2.5 py-1.5">
                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-slate-700 hover:bg-slate-600 text-white text-xs font-semibold cursor-pointer">Cari</button>
                </form>

                <div class="space-y-2 max-h-96 overflow-y-auto pr-1">
                    @forelse($generatorArchives as $arc)
                        @php $isCurrent = $activeDocument && $activeDocument->id === $arc->id; @endphp
                        <a href="{{ route('lms.planning.index', ['tab' => $arc->doc_type, 'doc' => $arc->id]) }}"
                           class="block rounded-xl border p-2.5 transition {{ $isCurrent ? 'bg-indigo-50 dark:bg-indigo-950/50 border-indigo-400 dark:border-indigo-500' : 'border-slate-200 dark:border-slate-700 hover:border-indigo-300 dark:hover:border-indigo-600' }}">
                            <div class="flex items-center justify-between gap-2 mb-1">
                                <span class="px-2 py-0.5 rounded-md text-[10px] font-bold uppercase {{ $arc->category === 'asesmen' ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/60 dark:text-emerald-300' : 'bg-indigo-100 text-indigo-700 dark:bg-indigo-900/60 dark:text-indigo-300' }}">
                                    {{ strtoupper(str_replace('_', ' ', $arc->doc_type)) }}
                                </span>
                                <span class="text-[10px] text-slate-500 dark:text-slate-400">{{ $arc->created_at?->diffForHumans() }}</span>
                            </div>
                            <div class="text-xs font-semibold text-slate-800 dark:text-slate-100 line-clamp-2">{{ $arc->title }}</div>
                            <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">
                                Kelas {{ $arc->grade }} &bull; {{ $arc->user?->name ?? 'Guru' }}
                            </div>
                        </a>
                    @empty
                        <p class="text-xs text-slate-500 dark:text-slate-400 text-center py-4">Belum ada arsip perangkat ajar tersimpan.</p>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- KOLOM KANAN: PREVIEW A4, WORD, PDF, & PENURUNAN BERANTAI --}}
        <div class="lg:col-span-7 space-y-4">
            @if($activeDocument)
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-xs space-y-3">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-indigo-100 text-indigo-700 dark:bg-indigo-900/60 dark:text-indigo-300">
                                    {{ $activeDocument->docTypeLabel() }}
                                </span>
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $activeDocument->used_fallback ? 'bg-amber-100 text-amber-800 dark:bg-amber-900/50 dark:text-amber-300' : 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/50 dark:text-emerald-300' }}">
                                    {{ $activeDocument->doc_type === 'cover' ? 'Template Resmi' : ($activeDocument->used_fallback ? 'Ekstraksi / Terstruktur' : 'Gemini AI Tervalidasi') }}
                                </span>
                            </div>
                            <h3 class="text-sm font-bold text-slate-900 dark:text-white mt-1 truncate">{{ $activeDocument->title }}</h3>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            <a href="{{ route('lms.planning.generator.word', $activeDocument) }}"
                               class="px-3 py-2 rounded-xl bg-blue-600 hover:bg-blue-500 text-white text-xs font-bold shadow-xs transition">
                                Unduh Word (.doc)
                            </a>
                            <a href="{{ route('lms.planning.generator.print', $activeDocument) }}" target="_blank"
                               class="px-3 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold shadow-xs transition">
                                Cetak / PDF A4
                            </a>
                            <form action="{{ route('lms.planning.generator.destroy', $activeDocument) }}" method="POST"
                                  onsubmit="return confirm('Hapus dokumen arsip ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-3 py-2 rounded-xl bg-rose-600 hover:bg-rose-500 text-white text-xs font-bold cursor-pointer">
                                    Hapus
                                </button>
                            </form>
                        </div>
                    </div>

                    @if($activeDocument->doc_type === 'analisis_cp_tp')
                        <form action="{{ route('lms.planning.generator.sync_cp_tp', $activeDocument) }}" method="POST"
                              class="rounded-xl bg-sky-50 dark:bg-sky-950/40 border border-sky-200 dark:border-sky-800/60 p-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            @csrf
                            <div class="text-xs text-sky-900 dark:text-sky-200">
                                <strong>Sinkronisasi Bank CP &amp; TP LMS:</strong> Simpan/perbarui rumusan CP &amp; daftar TP Kelas {{ $activeDocument->grade }} ini ke menu Tab <em>Tujuan Pembelajaran</em> &amp; <em>Capaian Pembelajaran</em> LMS.
                            </div>
                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-sky-600 hover:bg-sky-500 text-white text-xs font-bold shrink-0 cursor-pointer">
                                Simpan ke Bank CP/TP LMS
                            </button>
                        </form>

                        {{-- EDIT / HAPUS BUTIR CP & TP HASIL ANALISIS --}}
                        <details class="rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 p-3">
                            <summary class="text-xs font-bold text-slate-800 dark:text-slate-100 cursor-pointer flex items-center justify-between gap-2">
                                <span>Edit / Hapus Butir CP &amp; TP Hasil Analisis ({{ count((array) ($activeDocument->output_payload['elemen_cp'] ?? [])) }} Elemen CP, {{ count((array) ($activeDocument->output_payload['daftar_tp'] ?? [])) }} Butir TP)</span>
                                <span class="text-[11px] font-semibold text-indigo-600 dark:text-indigo-400">Klik untuk buka editor</span>
                            </summary>

                            <form action="{{ route('lms.planning.generator.update_cp_tp', $activeDocument) }}" method="POST" class="mt-3 space-y-4">
                                @csrf
                                @method('PUT')

                                <div class="space-y-2">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-xs font-bold text-slate-700 dark:text-slate-200">A. Elemen Capaian Pembelajaran (CP)</span>
                                        <button type="button" id="kit-add-doc-cp" class="px-2.5 py-1 rounded-lg bg-indigo-600 hover:bg-indigo-500 text-white text-[11px] font-bold cursor-pointer">+ Tambah Elemen CP</button>
                                    </div>
                                    <div id="kit-doc-cp-list" class="space-y-2">
                                        @foreach((array) ($activeDocument->output_payload['elemen_cp'] ?? []) as $elIdx => $elRow)
                                            <div class="kit-doc-cp-row rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 p-2.5 space-y-2">
                                                <div class="flex items-center gap-2">
                                                    <input type="text" name="elemen_cp[{{ $elIdx }}][elemen]" value="{{ $elRow['elemen'] ?? '' }}" placeholder="Nama Elemen CP"
                                                           class="flex-1 min-w-0 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-xs px-2.5 py-1.5 font-semibold">
                                                    <button type="button" class="kit-remove-doc-cp px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300 text-[11px] font-bold cursor-pointer">Hapus</button>
                                                </div>
                                                <textarea name="elemen_cp[{{ $elIdx }}][cp_regulasi]" rows="2" placeholder="Rumusan CP Resmi..."
                                                          class="w-full rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-xs px-2.5 py-1.5">{{ $elRow['cp_regulasi'] ?? '' }}</textarea>
                                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                                    <input type="text" name="elemen_cp[{{ $elIdx }}][kompetensi]" value="{{ $elRow['kompetensi'] ?? '' }}" placeholder="Kompetensi"
                                                           class="rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-xs px-2.5 py-1.5">
                                                    <input type="text" name="elemen_cp[{{ $elIdx }}][lingkup_materi]" value="{{ $elRow['lingkup_materi'] ?? '' }}" placeholder="Lingkup Materi"
                                                           class="rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-xs px-2.5 py-1.5">
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>

                                <div class="space-y-2 border-t border-slate-200 dark:border-slate-700 pt-3">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-xs font-bold text-slate-700 dark:text-slate-200">B. Daftar Tujuan Pembelajaran (TP)</span>
                                        <button type="button" id="kit-add-doc-tp" class="px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white text-[11px] font-bold cursor-pointer">+ Tambah Baris TP</button>
                                    </div>
                                    <div id="kit-doc-tp-list" class="space-y-2">
                                        @foreach((array) ($activeDocument->output_payload['daftar_tp'] ?? []) as $tpIdx => $tpRow)
                                            <div class="kit-doc-tp-row rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 p-2.5 space-y-2">
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <input type="text" name="daftar_tp[{{ $tpIdx }}][kode_tp]" value="{{ $tpRow['kode_tp'] ?? '' }}" placeholder="Kode TP"
                                                           class="w-20 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-xs px-2 py-1.5 font-bold">
                                                    <input type="text" name="daftar_tp[{{ $tpIdx }}][elemen]" value="{{ $tpRow['elemen'] ?? '' }}" placeholder="Elemen"
                                                           class="flex-1 min-w-0 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-xs px-2 py-1.5">
                                                    <select name="daftar_tp[{{ $tpIdx }}][semester]"
                                                            class="w-24 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-xs px-2 py-1.5">
                                                        <option value="1" {{ ((string) ($tpRow['semester'] ?? '1')) !== '2' ? 'selected' : '' }}>Smt 1</option>
                                                        <option value="2" {{ ((string) ($tpRow['semester'] ?? '1')) === '2' ? 'selected' : '' }}>Smt 2</option>
                                                    </select>
                                                    <input type="text" name="daftar_tp[{{ $tpIdx }}][alokasi_jp]" value="{{ $tpRow['alokasi_jp'] ?? '6 JP' }}" placeholder="6 JP"
                                                           class="w-20 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-xs px-2 py-1.5 text-center">
                                                    <button type="button" class="kit-remove-doc-tp px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300 text-[11px] font-bold cursor-pointer">Hapus</button>
                                                </div>
                                                <textarea name="daftar_tp[{{ $tpIdx }}][tujuan_pembelajaran]" rows="2" placeholder="Rumusan Tujuan Pembelajaran..."
                                                          class="w-full rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-xs px-2.5 py-1.5">{{ $tpRow['tujuan_pembelajaran'] ?? '' }}</textarea>
                                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                                    <input type="text" name="daftar_tp[{{ $tpIdx }}][materi_inti]" value="{{ $tpRow['materi_inti'] ?? '' }}" placeholder="Materi Inti"
                                                           class="rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-xs px-2.5 py-1.5">
                                                    <input type="text" name="daftar_tp[{{ $tpIdx }}][kompetensi]" value="{{ $tpRow['kompetensi'] ?? '' }}" placeholder="Kompetensi"
                                                           class="rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-xs px-2.5 py-1.5">
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>

                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-t border-slate-200 dark:border-slate-700 pt-3">
                                    <div class="space-y-1.5">
                                        <label class="flex items-center gap-2 text-xs font-semibold text-slate-700 dark:text-slate-200 cursor-pointer">
                                            <input type="checkbox" name="sync_cp_tp_to_lms" value="1" checked class="rounded border-slate-300 text-indigo-600">
                                            <span>Sekalian perbarui Bank CP &amp; TP LMS</span>
                                        </label>
                                        <label class="flex items-center gap-2 text-xs font-semibold text-indigo-700 dark:text-indigo-300 cursor-pointer">
                                            <input type="checkbox" name="auto_generate_derivatives" value="1" class="rounded border-slate-300 text-indigo-600">
                                            <span>Susun ulang 7 dokumen turunan (Prota, Promes 1 &amp; 2, ATP, Modul, Bahan Ajar, KKTP)</span>
                                        </label>
                                    </div>
                                    <button type="submit" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold shadow-xs shrink-0 cursor-pointer">
                                        Simpan Perubahan CP &amp; TP
                                    </button>
                                </div>
                            </form>
                        </details>

                        @if(isset($autoGeneratedChildren) && $autoGeneratedChildren->isNotEmpty())
                            <div class="rounded-xl bg-emerald-50/80 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-700/60 p-3.5 space-y-2.5">
                                <div class="text-xs font-bold text-emerald-900 dark:text-emerald-200">
                                    Perangkat Otomatis Tersusun dari Analisis CP &amp; TP Ini ({{ $autoGeneratedChildren->count() }} Dokumen Siap Cetak / Word):
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2">
                                    @foreach($autoGeneratedChildren as $childDoc)
                                        <div class="rounded-xl border border-emerald-200 dark:border-emerald-800 bg-white dark:bg-slate-900 p-2.5 flex flex-col justify-between gap-2">
                                            <div class="text-xs font-bold text-slate-900 dark:text-white leading-snug">
                                                {{ $childDoc->docTypeLabel() }}
                                                @if($childDoc->doc_type === 'promes')
                                                    <span class="text-emerald-700 dark:text-emerald-300">
                                                        — Smt {{ $childDoc->semester }} ({{ $childDoc->semester === '2' ? 'Genap' : 'Ganjil' }})
                                                    </span>
                                                @endif
                                            </div>
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                <a href="{{ route('lms.planning.index', ['tab' => $childDoc->doc_type, 'doc' => $childDoc->id]) }}"
                                                   class="px-2 py-1 rounded-lg bg-indigo-600 hover:bg-indigo-500 text-white text-[11px] font-bold">
                                                    Buka
                                                </a>
                                                <a href="{{ route('lms.planning.generator.word', $childDoc) }}"
                                                   class="px-2 py-1 rounded-lg bg-blue-600 hover:bg-blue-500 text-white text-[11px] font-bold">
                                                    Word
                                                </a>
                                                <a href="{{ route('lms.planning.generator.print', $childDoc) }}" target="_blank"
                                                   class="px-2 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white text-[11px] font-bold">
                                                    Cetak A4
                                                </a>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    @endif

                    @if($activeDocument->doc_type === 'bank_soal')
                        <form action="{{ route('lms.planning.generator.push_bank_soal', $activeDocument) }}" method="POST"
                              class="rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-700/60 p-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            @csrf
                            <div class="text-xs text-emerald-900 dark:text-emerald-200">
                                <strong>Integrasi CBT &amp; LMS:</strong> Kirim seluruh butir soal yang dihasilkan langsung ke Bank Soal master SIS-SMA1LE.
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                <select name="subject_id" class="rounded-lg border border-emerald-300 dark:border-emerald-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-white text-xs px-2.5 py-1.5">
                                    @foreach($allSubjects as $subj)
                                        <option value="{{ $subj->id }}" {{ (string) $activeDocument->subject_id === (string) $subj->id ? 'selected' : '' }}>
                                            {{ $subj->name }}
                                        </option>
                                    @endforeach
                                </select>
                                <button type="submit" class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold cursor-pointer">
                                    Kirim ke Bank Soal
                                </button>
                            </div>
                        </form>
                    @endif

                    @if($activeDocument->doc_type === 'modul_ajar')
                        @if($myClasses->isNotEmpty())
                            <form action="{{ route('lms.planning.generator.push_modul_ajar', $activeDocument) }}" method="POST"
                                  class="rounded-xl bg-indigo-50 dark:bg-indigo-950/40 border border-indigo-200 dark:border-indigo-700/60 p-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                @csrf
                                <div class="text-xs text-indigo-900 dark:text-indigo-200">
                                    <strong>Integrasi Modul Ajar LMS:</strong> Simpan ke daftar RPP Digital agar dapat diajukan &amp; disetujui Wakasek Kurikulum serta dipakai di Jurnal KBM.
                                </div>
                                <div class="flex flex-wrap items-center gap-2 shrink-0">
                                    <select name="course_class_id" class="rounded-lg border border-indigo-300 dark:border-indigo-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-white text-xs px-2.5 py-1.5">
                                        @foreach($myClasses as $cc)
                                            <option value="{{ $cc->id }}" {{ (string) $activeDocument->subject_id === (string) $cc->subject_id ? 'selected' : '' }}>
                                                {{ $cc->subject->name ?? 'Mapel' }} - {{ $cc->schoolClass->name ?? '' }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <input type="number" name="meeting_number" min="1" max="50" value="1" title="Pertemuan Ke-"
                                           class="w-16 rounded-lg border border-indigo-300 dark:border-indigo-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-white text-xs px-2 py-1.5 text-center">
                                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold cursor-pointer">
                                        Simpan ke RPP Digital LMS
                                    </button>
                                </div>
                            </form>
                        @endif
                    @endif
                </div>

                {{-- PREVIEW LEMBAR A4 --}}
                <div class="rounded-2xl bg-slate-200/80 dark:bg-slate-950 p-3 sm:p-5 border border-slate-300 dark:border-slate-800 overflow-x-auto">
                    <div class="bg-white text-slate-900 mx-auto shadow-lg rounded-md p-6 sm:p-10 max-w-4xl">
                        @include('perangkat_ajar.partials.document_sheet', [
                            'document' => $activeDocument,
                            'school' => $school,
                            'setting' => $kurnasSetting,
                            'forWord' => false,
                        ])
                    </div>
                </div>
            @else
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-10 text-center space-y-2">
                    <div class="text-sm font-bold text-slate-800 dark:text-white">
                        Siap Menyusun {{ $currentMeta['label'] }}
                    </div>
                    <p class="text-xs text-slate-500 dark:text-slate-400 max-w-md mx-auto">
                        @if($activeDocType === 'analisis_cp_tp')
                            Unggah dokumen peraturan Kementerian (.pdf, .docx, atau .txt) di panel kiri, pilih Mata Pelajaran &amp; Kelas (X/XI/XII), lalu klik Analisis untuk mendapatkan rumusan CP &amp; TP resmi yang siap diturunkan berantai.
                        @else
                            Lengkapi parameter di panel kiri atau hubungkan ke dokumen <strong>Analisis CP &amp; TP</strong> / Bank Soal, lalu klik Generate untuk menghasilkan dokumen A4 siap ekspor Word (.doc) &amp; cetak PDF.
                        @endif
                    </p>
                </div>
            @endif
        </div>
    </div>
</div>

<script type="application/json" id="kit-curriculum-refs">{!! json_encode($refsPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) !!}</script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const subjectSelect = document.getElementById('kit-subject-id');
    const subjectNameInput = document.getElementById('kit-subject-name');
    const classSelect = document.getElementById('kit-class-id');
    const gradeSelect = document.getElementById('kit-grade');
    const faseSelect = document.getElementById('kit-fase');
    const refPicker = document.getElementById('kit-ref-picker');
    const refCount = document.getElementById('kit-ref-count');
    const refApplyBtn = document.getElementById('kit-ref-apply-btn');
    const cpInput = document.getElementById('kit-cp');
    const tpInput = document.getElementById('kit-tp');
    const form = document.getElementById('kit-generator-form');
    const submitBtn = document.getElementById('kit-submit-btn');

    let refsData = { outcomes: [], lms_objectives: [], goals: [] };
    try {
        const raw = document.getElementById('kit-curriculum-refs');
        if (raw && raw.textContent) {
            refsData = JSON.parse(raw.textContent);
        }
    } catch (e) {}

    function syncFaseFromGrade() {
        if (!gradeSelect || !faseSelect) return;
        faseSelect.value = gradeSelect.value === 'X' ? 'E' : 'F';
    }

    function refreshRefs() {
        if (!refPicker) return;
        const selectedSubjId = subjectSelect ? subjectSelect.value : '';
        const optionsHtml = ['<option value="">-- Pilih CP / TP dari LMS & Rapor Kurnas --</option>'];

        const filteredOutcomes = (refsData.outcomes || []).filter(o => !selectedSubjId || String(o.subject_id) === String(selectedSubjId));
        const filteredLmsTps = (refsData.lms_objectives || []).filter(t => !selectedSubjId || String(t.subject_id) === String(selectedSubjId));
        const filteredGoals = (refsData.goals || []).filter(g => !selectedSubjId || String(g.subject_id) === String(selectedSubjId));

        filteredOutcomes.forEach(o => {
            const label = `[CP LMS Fase ${o.phase || ''}] ${o.subject_name}: ${(o.description || '').slice(0, 90)}`;
            optionsHtml.push(`<option value="${encodeURIComponent(o.description || '')}" data-kind="cp">${label.replace(/</g, '&lt;')}</option>`);
        });

        filteredLmsTps.forEach(t => {
            const label = `[TP LMS ${t.code || ''}] ${t.subject_name}: ${(t.description || '').slice(0, 90)}`;
            optionsHtml.push(`<option value="${encodeURIComponent(t.description || '')}" data-kind="tp">${label.replace(/</g, '&lt;')}</option>`);
        });

        filteredGoals.forEach(g => {
            const label = `[TP Kurnas ${g.grade || ''} - ${g.code || ''}] ${g.subject_name}: ${(g.description || '').slice(0, 90)}`;
            optionsHtml.push(`<option value="${encodeURIComponent(g.description || '')}" data-kind="tp">${label.replace(/</g, '&lt;')}</option>`);
        });

        refPicker.innerHTML = optionsHtml.join('');
        if (refCount) {
            refCount.textContent = `${filteredOutcomes.length} CP, ${filteredLmsTps.length + filteredGoals.length} TP`;
        }
    }

    if (subjectSelect && subjectNameInput) {
        subjectSelect.addEventListener('change', function () {
            const opt = subjectSelect.options[subjectSelect.selectedIndex];
            const name = opt ? opt.getAttribute('data-name') : '';
            if (name) {
                subjectNameInput.value = name;
            }
            refreshRefs();
        });
    }

    if (classSelect && gradeSelect) {
        classSelect.addEventListener('change', function () {
            const opt = classSelect.options[classSelect.selectedIndex];
            const g = opt ? opt.getAttribute('data-grade') : '';
            if (g && ['X', 'XI', 'XII'].includes(g)) {
                gradeSelect.value = g;
                syncFaseFromGrade();
            }
        });
    }

    if (gradeSelect) {
        gradeSelect.addEventListener('change', syncFaseFromGrade);
    }

    if (refApplyBtn && refPicker) {
        refApplyBtn.addEventListener('click', function () {
            const opt = refPicker.options[refPicker.selectedIndex];
            if (!opt || !opt.value) return;
            const text = decodeURIComponent(opt.value);
            const kind = opt.getAttribute('data-kind');
            if (kind === 'cp' && cpInput) {
                cpInput.value = text;
            } else if (tpInput) {
                tpInput.value = tpInput.value.trim() ? tpInput.value.trim() + '\n' + text : text;
            }
        });
    }

    const compContainer = document.getElementById('kit-composition-rows');
    const addCompBtn = document.getElementById('kit-add-comp-btn');
    if (compContainer && addCompBtn) {
        const typeOptions = `{!! collect(\App\Models\CurriculumGeneratorDocument::QUESTION_TYPES)->map(fn ($label, $key) => '<option value="'.e($key).'">'.e($label).'</option>')->implode('') !!}`;

        function reindexRows() {
            compContainer.querySelectorAll('.kit-comp-row').forEach((row, idx) => {
                const sel = row.querySelector('select');
                const num = row.querySelector('input[type="number"]');
                if (sel) sel.name = `composition[${idx}][type]`;
                if (num) num.name = `composition[${idx}][count]`;
            });
        }

        addCompBtn.addEventListener('click', function () {
            const idx = compContainer.querySelectorAll('.kit-comp-row').length;
            const row = document.createElement('div');
            row.className = 'kit-comp-row flex items-center gap-2';
            row.innerHTML = `<select name="composition[${idx}][type]" class="flex-1 min-w-0 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-slate-900 dark:text-white text-xs px-2.5 py-2">${typeOptions}</select><input type="number" name="composition[${idx}][count]" min="1" max="30" value="5" class="w-20 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-slate-900 dark:text-white text-xs px-2.5 py-2 text-center"><button type="button" class="kit-remove-comp px-2 py-2 rounded-lg text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950 text-xs font-bold cursor-pointer">✕</button>`;
            compContainer.appendChild(row);
        });

        compContainer.addEventListener('click', function (e) {
            if (e.target && e.target.classList.contains('kit-remove-comp')) {
                if (compContainer.querySelectorAll('.kit-comp-row').length > 1) {
                    e.target.closest('.kit-comp-row').remove();
                    reindexRows();
                }
            }
        });
    }

    const docCpList = document.getElementById('kit-doc-cp-list');
    const addDocCpBtn = document.getElementById('kit-add-doc-cp');
    if (docCpList && addDocCpBtn) {
        function reindexDocCpRows() {
            docCpList.querySelectorAll('.kit-doc-cp-row').forEach((row, idx) => {
                row.querySelectorAll('[name^="elemen_cp["]').forEach(el => {
                    el.name = el.name.replace(/elemen_cp\[\d+\]/, `elemen_cp[${idx}]`);
                });
            });
        }
        addDocCpBtn.addEventListener('click', function () {
            const idx = docCpList.querySelectorAll('.kit-doc-cp-row').length;
            const div = document.createElement('div');
            div.className = 'kit-doc-cp-row rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 p-2.5 space-y-2';
            div.innerHTML = `<div class="flex items-center gap-2"><input type="text" name="elemen_cp[${idx}][elemen]" placeholder="Nama Elemen CP" class="flex-1 min-w-0 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-xs px-2.5 py-1.5 font-semibold"><button type="button" class="kit-remove-doc-cp px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300 text-[11px] font-bold cursor-pointer">Hapus</button></div><textarea name="elemen_cp[${idx}][cp_regulasi]" rows="2" placeholder="Rumusan CP Resmi..." class="w-full rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-xs px-2.5 py-1.5"></textarea><div class="grid grid-cols-1 sm:grid-cols-2 gap-2"><input type="text" name="elemen_cp[${idx}][kompetensi]" placeholder="Kompetensi" class="rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-xs px-2.5 py-1.5"><input type="text" name="elemen_cp[${idx}][lingkup_materi]" placeholder="Lingkup Materi" class="rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-xs px-2.5 py-1.5"></div>`;
            docCpList.appendChild(div);
        });
        docCpList.addEventListener('click', function (e) {
            if (e.target && e.target.classList.contains('kit-remove-doc-cp')) {
                e.target.closest('.kit-doc-cp-row').remove();
                reindexDocCpRows();
            }
        });
    }

    const docTpList = document.getElementById('kit-doc-tp-list');
    const addDocTpBtn = document.getElementById('kit-add-doc-tp');
    if (docTpList && addDocTpBtn) {
        function reindexDocTpRows() {
            docTpList.querySelectorAll('.kit-doc-tp-row').forEach((row, idx) => {
                row.querySelectorAll('[name^="daftar_tp["]').forEach(el => {
                    el.name = el.name.replace(/daftar_tp\[\d+\]/, `daftar_tp[${idx}]`);
                });
            });
        }
        addDocTpBtn.addEventListener('click', function () {
            const idx = docTpList.querySelectorAll('.kit-doc-tp-row').length;
            const div = document.createElement('div');
            div.className = 'kit-doc-tp-row rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 p-2.5 space-y-2';
            div.innerHTML = `<div class="flex flex-wrap items-center gap-2"><input type="text" name="daftar_tp[${idx}][kode_tp]" placeholder="Kode TP" class="w-20 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-xs px-2 py-1.5 font-bold"><input type="text" name="daftar_tp[${idx}][elemen]" placeholder="Elemen" class="flex-1 min-w-0 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-xs px-2 py-1.5"><select name="daftar_tp[${idx}][semester]" class="w-24 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-xs px-2 py-1.5"><option value="1">Smt 1</option><option value="2">Smt 2</option></select><input type="text" name="daftar_tp[${idx}][alokasi_jp]" value="6 JP" placeholder="6 JP" class="w-20 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-xs px-2 py-1.5 text-center"><button type="button" class="kit-remove-doc-tp px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300 text-[11px] font-bold cursor-pointer">Hapus</button></div><textarea name="daftar_tp[${idx}][tujuan_pembelajaran]" rows="2" placeholder="Rumusan Tujuan Pembelajaran..." class="w-full rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-xs px-2.5 py-1.5"></textarea><div class="grid grid-cols-1 sm:grid-cols-2 gap-2"><input type="text" name="daftar_tp[${idx}][materi_inti]" placeholder="Materi Inti" class="rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-xs px-2.5 py-1.5"><input type="text" name="daftar_tp[${idx}][kompetensi]" placeholder="Kompetensi" class="rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-xs px-2.5 py-1.5"></div>`;
            docTpList.appendChild(div);
        });
        docTpList.addEventListener('click', function (e) {
            if (e.target && e.target.classList.contains('kit-remove-doc-tp')) {
                e.target.closest('.kit-doc-tp-row').remove();
                reindexDocTpRows();
            }
        });
    }

    if (form && submitBtn) {
        form.addEventListener('submit', function () {
            submitBtn.disabled = true;
            submitBtn.classList.add('opacity-70');
            submitBtn.innerHTML = '<span>Sedang Menyusun Dokumen...</span>';
        });
    }

    refreshRefs();
});
</script>
