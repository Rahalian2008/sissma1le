<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\AuditLog;
use App\Models\CourseClass;
use App\Models\CurriculumGeneratorDocument;
use App\Models\KurnasCocurricularProject;
use App\Models\KurnasSetting;
use App\Models\LearningOutcome;
use App\Models\SchoolClass;
use App\Models\SchoolIdentity;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Services\CurriculumDocumentGeneratorService;
use App\Services\RegulationDocumentParserService;
use App\Support\RolePermissionMatrix;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CurriculumTeachingKitController extends Controller
{
    /** @var array<int, string> */
    public const CURRICULUM_DOC_TYPES = [
        'cover',
        'analisis_cp_tp',
        'prota',
        'promes',
        'atp',
        'modul_ajar',
        'bahan_ajar',
        'lkpd',
        'program_asesmen',
        'kktp',
        'bank_soal',
        'kisi_kisi',
        'kartu_soal',
    ];

    public function __construct(
        protected CurriculumDocumentGeneratorService $generator,
        protected RegulationDocumentParserService $regulationParser
    ) {}

    /**
     * Redirect akses URL lama /perangkat-ajar langsung ke tab terpadu di LMS Perencanaan & Perangkat Ajar.
     */
    public function index(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        abort_unless(RolePermissionMatrix::canAccess($user, 'perangkat_ajar'), 403);

        $docId = $request->integer('doc');
        if ($docId > 0) {
            $activeDocument = CurriculumGeneratorDocument::find($docId);
            if ($activeDocument) {
                $this->authorizeDocumentView($user, $activeDocument);
            }
        }

        $requestedTab = (string) $request->query('tab', '');
        $query = array_filter([
            'tab' => in_array($requestedTab, self::CURRICULUM_DOC_TYPES, true) ? $requestedTab : 'perangkat_kit',
            'doc' => $docId > 0 ? $docId : null,
            'q' => trim((string) $request->query('q', '')) ?: null,
            'new' => $request->boolean('new') ? '1' : null,
        ], fn (mixed $v): bool => $v !== null);

        return redirect()->route('lms.planning.index', $query);
    }

    /**
     * Generate dan simpan dokumen Perangkat Ajar atau Asesmen baru.
     */
    public function generate(Request $request): RedirectResponse|JsonResponse
    {
        /** @var User $user */
        $user = Auth::user();
        abort_unless(RolePermissionMatrix::canAccess($user, 'perangkat_ajar'), 403);

        if (function_exists('set_time_limit')) {
            @set_time_limit(300);
        }

        $validated = $request->validate([
            'doc_type' => ['required', 'string', 'in:'.implode(',', self::CURRICULUM_DOC_TYPES)],
            'subject_id' => ['nullable', 'integer', 'exists:subjects,id'],
            'subject_name' => ['nullable', 'string', 'max:150'],
            'school_class_id' => ['nullable', 'integer', 'exists:school_classes,id'],
            'jenjang' => ['nullable', 'string', 'max:20'],
            'grade' => ['nullable', 'string', 'max:20'],
            'fase' => ['nullable', 'string', 'max:10'],
            'semester' => ['nullable', 'string', 'max:10'],
            'academic_year_name' => ['nullable', 'string', 'max:40'],
            'author_name' => ['nullable', 'string', 'max:150'],
            'author_nip' => ['nullable', 'string', 'max:50'],
            'topic' => ['nullable', 'string', 'max:500'],
            'cp' => ['nullable', 'string', 'max:3500'],
            'tp' => ['nullable', 'string', 'max:3500'],
            'alokasi' => ['nullable', 'string', 'max:120'],
            'model_pembelajaran' => ['nullable', 'string', 'max:120'],
            'cover_title' => ['nullable', 'string', 'max:150'],
            'cover_custom_title' => ['nullable', 'string', 'max:150'],
            'cover_subtitle' => ['nullable', 'string', 'max:200'],
            'target_dimensions' => ['nullable', 'array'],
            'target_dimensions.*' => ['string', 'max:120'],
            'total_jp' => ['nullable', 'integer', 'min:1', 'max:400'],
            'pekan_efektif' => ['nullable', 'integer', 'min:1', 'max:45'],
            'jp_per_pekan' => ['nullable', 'integer', 'min:1', 'max:20'],
            'urutan_atp' => ['nullable', 'string', 'max:120'],
            'kompetensi_awal' => ['nullable', 'string', 'max:1000'],
            'sarana_media' => ['nullable', 'string', 'max:500'],
            'gaya_penyajian' => ['nullable', 'string', 'max:120'],
            'jenis_aktivitas_lkpd' => ['nullable', 'string', 'max:120'],
            'cakupan_asesmen' => ['nullable', 'string', 'max:120'],
            'pendekatan_kktp' => ['nullable', 'string', 'max:120'],
            'batas_tuntas' => ['nullable', 'integer', 'min:40', 'max:95'],
            'taksonomi' => ['nullable', 'string', 'max:80'],
            'karakter' => ['nullable', 'string', 'max:40'],
            'pg_options_count' => ['nullable', 'integer', 'min:3', 'max:5'],
            'jumlah_soal' => ['nullable', 'integer', 'min:1', 'max:50'],
            'composition' => ['nullable', 'array'],
            'composition.*.type' => ['required_with:composition', 'string', 'max:80'],
            'composition.*.count' => ['required_with:composition', 'integer', 'min:1', 'max:30'],
            'source_document_id' => ['nullable', 'integer', 'exists:curriculum_generator_documents,id'],
            'regulation_file' => ['nullable', 'file', 'mimes:pdf,docx,txt,md', 'max:102400'],
            'regulation_text' => ['nullable', 'string', 'max:100000'],
            'sync_cp_tp_to_lms' => ['nullable', 'boolean'],
            'auto_generate_derivatives' => ['nullable', 'boolean'],
            'use_question_bank_db' => ['nullable', 'boolean'],
        ], [
            'regulation_file.max' => 'Ukuran berkas peraturan Kementerian maksimal 100 MB (102.400 KB). Apabila berkas PDF sangat besar, ekstrak halaman mata pelajaran terkait terlebih dahulu atau tempel langsung teks CP di kolom Regulasi.',
            'regulation_file.mimes' => 'Format berkas peraturan harus berupa PDF, DOCX, TXT, atau MD.',
            'regulation_file.uploaded' => 'Berkas gagal diunggah (kemungkinan melebihi batas unggah PHP server). Kecilkan ukuran PDF dengan mengekstrak halaman mapel terkait atau tempel langsung teks regulasi/CP di bawah.',
        ]);

        $docType = (string) $validated['doc_type'];
        if (in_array($docType, ['cover', 'analisis_cp_tp', 'prota', 'atp'], true)) {
            $validated['semester'] = '1';
        }

        if (! empty($validated['source_document_id'])) {
            $sourceDoc = CurriculumGeneratorDocument::find((int) $validated['source_document_id']);
            if ($sourceDoc) {
                $this->authorizeDocumentView($user, $sourceDoc);
                foreach (['subject_id', 'subject_name', 'school_class_id', 'grade', 'fase', 'semester'] as $inheritKey) {
                    if (empty($validated[$inheritKey]) && ! empty($sourceDoc->{$inheritKey})) {
                        $validated[$inheritKey] = $sourceDoc->{$inheritKey};
                    }
                }
                foreach (['academic_year_name', 'author_name', 'author_nip', 'topic', 'cp', 'tp'] as $inKey) {
                    if (empty($validated[$inKey]) && ! empty($sourceDoc->input_payload[$inKey])) {
                        $validated[$inKey] = $sourceDoc->input_payload[$inKey];
                    }
                }
                if (empty($validated['topic']) && $sourceDoc->doc_type === 'analisis_cp_tp') {
                    $firstTopics = collect((array) ($sourceDoc->output_payload['daftar_tp'] ?? []))
                        ->pluck('materi_inti')
                        ->filter()
                        ->unique()
                        ->take(3)
                        ->implode(', ');
                    if ($firstTopics !== '') {
                        $validated['topic'] = Str::limit($firstTopics, 240);
                    }
                }
            }
        }

        $subject = ! empty($validated['subject_id']) ? Subject::find((int) $validated['subject_id']) : null;
        $schoolClass = ! empty($validated['school_class_id']) ? SchoolClass::find((int) $validated['school_class_id']) : null;

        if ($schoolClass && empty($validated['grade'])) {
            $validated['grade'] = (string) $schoolClass->grade;
        }
        if ($subject && empty($validated['subject_name'])) {
            $validated['subject_name'] = $subject->name;
        }

        $grade = trim((string) ($validated['grade'] ?? 'X')) ?: 'X';
        $fase = trim((string) ($validated['fase'] ?? $this->inferFase($grade))) ?: 'E';
        $subjectName = trim((string) ($validated['subject_name'] ?? $subject?->name ?? 'Informatika')) ?: 'Informatika';

        if ($docType === 'analisis_cp_tp') {
            $uploadedFile = $request->file('regulation_file');
            $rawRegText = trim((string) ($validated['regulation_text'] ?? ''));
            $rawCp = trim((string) ($validated['cp'] ?? ''));
            $hasDbOutcome = $subject
                ? LearningOutcome::where('subject_id', $subject->id)->where('is_active', true)->exists()
                : false;

            if (! $uploadedFile && $rawRegText === '' && $rawCp === '' && ! $hasDbOutcome) {
                return back()->withInput()->withErrors([
                    'regulation_file' => 'Unggah dokumen peraturan Kementerian (.pdf/.docx/.txt) atau tempel kutipan CP resmi agar analisis CP & TP bersumber dari regulasi nyata, bukan karangan.',
                ]);
            }

            if ($uploadedFile) {
                $parsedFile = $this->regulationParser->parseUploadedFile($uploadedFile, $subjectName, $fase, $grade);
                $validated['source_file_name'] = $parsedFile['file_name'];
                $validated['extraction_method'] = $parsedFile['method'];
                $validated['regulation_header'] = $parsedFile['header_excerpt'];
                $validated['regulation_excerpt'] = $parsedFile['relevant_excerpt'];
                if (! empty($parsedFile['inline_pdf_base64'])) {
                    $validated['_inline_pdf_base64'] = $parsedFile['inline_pdf_base64'];
                } elseif (trim((string) $parsedFile['relevant_excerpt']) === '' && $rawRegText !== '') {
                    $validated['regulation_excerpt'] = $this->regulationParser->extractRelevantSections($rawRegText, $subjectName, $fase, $grade);
                }
            } elseif ($rawRegText !== '') {
                $validated['source_file_name'] = 'Teks Regulasi Terlampir';
                $validated['regulation_excerpt'] = $this->regulationParser->extractRelevantSections($rawRegText, $subjectName, $fase, $grade);
            } elseif ($rawCp === '' && $hasDbOutcome && $subject) {
                $dbOutcomes = LearningOutcome::where('subject_id', $subject->id)
                    ->where('is_active', true)
                    ->get();
                $validated['source_file_name'] = 'Bank Capaian Pembelajaran Resmi LMS';
                $validated['regulation_excerpt'] = $dbOutcomes
                    ->map(fn ($o): string => 'Elemen '.($o->element ?: 'Utama').": {$o->description}")
                    ->implode("\n\n");
            }
        }

        unset($validated['regulation_file']);
        $generated = $this->generator->generate($docType, $validated, $user);

        if ($docType === 'analisis_cp_tp') {
            $outCp = (array) ($generated['output']['elemen_cp'] ?? []);
            $outTp = (array) ($generated['output']['daftar_tp'] ?? []);
            if (empty($outCp) && empty($outTp)) {
                return back()->withInput()->withErrors([
                    'regulation_file' => 'Berkas PDF belum menghasilkan rumusan CP/TP yang dapat dibaca (kemungkinan PDF hasil scan, font khusus CID, atau koneksi Gemini AI sedang tidak tersedia). Silakan tempel langsung teks CP/TP mata pelajaran pada kolom "Atau Tempel Teks Regulasi / CP Resmi" di bawah.',
                ]);
            }
        }

        unset(
            $validated['_inline_pdf_base64'],
            $validated['regulation_excerpt'],
            $validated['regulation_text']
        );

        $doc = $this->persistGeneratedDocument($user, $docType, $validated, $generated, $subject, $schoolClass);

        $extraMsg = '';
        if ($docType === 'analisis_cp_tp') {
            if ($request->boolean('sync_cp_tp_to_lms', true)) {
                $synced = $this->generator->syncAnalisisCpTpToLms($doc, $user);
                if ($synced['outcomes_count'] > 0 || $synced['objectives_count'] > 0) {
                    $extraMsg .= " ({$synced['outcomes_count']} CP & {$synced['objectives_count']} TP tersimpan ke Bank CP/TP LMS)";
                }
            }

            if ($request->boolean('auto_generate_derivatives', true)) {
                $generatedChildren = $this->generateDerivativePackage(
                    $doc,
                    $user,
                    CurriculumGeneratorDocument::AUTO_DERIVATIVE_TYPES,
                    $subject,
                    $schoolClass
                );

                if (! empty($generatedChildren)) {
                    $autoMap = [];
                    $labels = [];
                    foreach ($generatedChildren as $childDoc) {
                        $mapKey = $childDoc->doc_type === 'promes'
                            ? 'promes_'.$childDoc->semester
                            : $childDoc->doc_type;
                        $autoMap[$mapKey] = $childDoc->id;
                        $baseLabel = CurriculumGeneratorDocument::DOC_TYPE_LABELS[$childDoc->doc_type] ?? $childDoc->doc_type;
                        $labels[] = $childDoc->doc_type === 'promes'
                            ? "Promes Smt {$childDoc->semester}"
                            : $baseLabel;
                    }
                    $payload = (array) ($doc->input_payload ?? []);
                    $payload['auto_generated_docs'] = $autoMap;
                    $doc->update(['input_payload' => $payload]);

                    $extraMsg .= ' & otomatis membuat '.count($generatedChildren).' dokumen turunan: '.implode(', ', $labels).'.';
                }
            }
        }

        $redirectUrl = route('lms.planning.index', ['tab' => $docType, 'doc' => $doc->id]);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'document' => $doc,
                'redirect_url' => $redirectUrl,
            ], 201);
        }

        $docLabel = CurriculumGeneratorDocument::DOC_TYPE_LABELS[$docType] ?? strtoupper($docType);
        $statusMsg = $doc->used_fallback && $docType !== 'cover'
            ? "{$docLabel} berhasil disusun terstruktur dan tersimpan di arsip{$extraMsg}"
            : "{$docLabel} berhasil digenerate dan tersimpan di arsip{$extraMsg}";

        return redirect($redirectUrl)->with('success', $statusMsg);
    }

    /**
     * Sinkronkan ulang CP & TP dari dokumen Analisis CP & TP ke database CP/TP LMS.
     */
    public function syncCpTpToLms(CurriculumGeneratorDocument $document): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $this->authorizeDocumentModify($user, $document);
        abort_unless($document->doc_type === 'analisis_cp_tp', 422);

        $synced = $this->generator->syncAnalisisCpTpToLms($document, $user);

        return redirect()->route('lms.planning.index', ['tab' => 'analisis_cp_tp', 'doc' => $document->id])
            ->with('success', "Berhasil menyinkronkan {$synced['outcomes_count']} CP dan {$synced['objectives_count']} TP ke Bank CP/TP LMS.");
    }

    /**
     * Perbarui atau hapus butir elemen CP & daftar TP di dokumen Analisis CP & TP.
     */
    public function updateAnalisisCpTp(Request $request, CurriculumGeneratorDocument $document): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $this->authorizeDocumentModify($user, $document);
        abort_unless($document->doc_type === 'analisis_cp_tp', 422);

        $validated = $request->validate([
            'elemen_cp' => ['nullable', 'array'],
            'elemen_cp.*.elemen' => ['nullable', 'string', 'max:150'],
            'elemen_cp.*.cp_regulasi' => ['nullable', 'string', 'max:4000'],
            'elemen_cp.*.kompetensi' => ['nullable', 'string', 'max:500'],
            'elemen_cp.*.lingkup_materi' => ['nullable', 'string', 'max:500'],
            'daftar_tp' => ['nullable', 'array'],
            'daftar_tp.*.kode_tp' => ['nullable', 'string', 'max:30'],
            'daftar_tp.*.elemen' => ['nullable', 'string', 'max:150'],
            'daftar_tp.*.tujuan_pembelajaran' => ['nullable', 'string', 'max:2500'],
            'daftar_tp.*.materi_inti' => ['nullable', 'string', 'max:500'],
            'daftar_tp.*.kompetensi' => ['nullable', 'string', 'max:500'],
            'daftar_tp.*.semester' => ['nullable', 'string', 'in:1,2'],
            'daftar_tp.*.alokasi_jp' => ['nullable', 'string', 'max:30'],
            'sync_cp_tp_to_lms' => ['nullable', 'boolean'],
            'auto_generate_derivatives' => ['nullable', 'boolean'],
        ]);

        $cleanElements = [];
        foreach ((array) ($validated['elemen_cp'] ?? []) as $idx => $el) {
            $desc = trim((string) ($el['cp_regulasi'] ?? ''));
            if ($desc === '') {
                continue;
            }
            $cleanElements[] = [
                'elemen' => trim((string) ($el['elemen'] ?? '')) ?: 'Elemen '.($idx + 1),
                'cp_regulasi' => $desc,
                'kompetensi' => trim((string) ($el['kompetensi'] ?? '')) ?: 'Memahami & Menerapkan',
                'lingkup_materi' => trim((string) ($el['lingkup_materi'] ?? '')) ?: $document->subject_name,
            ];
        }

        $cleanTps = [];
        foreach ((array) ($validated['daftar_tp'] ?? []) as $idx => $tpRow) {
            $tpText = trim((string) ($tpRow['tujuan_pembelajaran'] ?? ''));
            if ($tpText === '') {
                continue;
            }
            $cleanTps[] = [
                'kode_tp' => trim((string) ($tpRow['kode_tp'] ?? '')) ?: 'TP-'.($idx + 1),
                'elemen' => trim((string) ($tpRow['elemen'] ?? '')) ?: ($cleanElements[0]['elemen'] ?? $document->subject_name),
                'tujuan_pembelajaran' => $tpText,
                'materi_inti' => trim((string) ($tpRow['materi_inti'] ?? '')) ?: Str::limit($tpText, 80),
                'kompetensi' => trim((string) ($tpRow['kompetensi'] ?? '')) ?: 'Memahami & Menerapkan',
                'semester' => (($tpRow['semester'] ?? '1') === '2') ? '2' : '1',
                'alokasi_jp' => trim((string) ($tpRow['alokasi_jp'] ?? '')) ?: '6 JP',
            ];
        }

        $outPayload = (array) ($document->output_payload ?? []);
        $outPayload['elemen_cp'] = $cleanElements;
        $outPayload['daftar_tp'] = $cleanTps;

        $inPayload = (array) ($document->input_payload ?? []);
        $inPayload['cp'] = collect($cleanElements)
            ->map(fn (array $el): string => "{$el['elemen']}: {$el['cp_regulasi']}")
            ->implode("\n");
        $inPayload['tp'] = collect($cleanTps)
            ->map(fn (array $t): string => "[{$t['kode_tp']} Smt {$t['semester']}] {$t['tujuan_pembelajaran']}")
            ->implode("\n");

        $document->update([
            'input_payload' => $inPayload,
            'output_payload' => $outPayload,
        ]);

        $extraMsg = '';
        if ($request->boolean('sync_cp_tp_to_lms', true)) {
            $synced = $this->generator->syncAnalisisCpTpToLms($document, $user);
            $extraMsg .= " ({$synced['outcomes_count']} CP & {$synced['objectives_count']} TP diperbarui di Bank CP/TP LMS)";
        }

        if ($request->boolean('auto_generate_derivatives', false)) {
            $subject = $document->subject_id ? Subject::find($document->subject_id) : null;
            $schoolClass = $document->school_class_id ? SchoolClass::find($document->school_class_id) : null;
            $generatedChildren = $this->generateDerivativePackage(
                $document,
                $user,
                CurriculumGeneratorDocument::AUTO_DERIVATIVE_TYPES,
                $subject,
                $schoolClass
            );
            if (! empty($generatedChildren)) {
                $autoMap = [];
                foreach ($generatedChildren as $childDoc) {
                    $mapKey = $childDoc->doc_type === 'promes' ? 'promes_'.$childDoc->semester : $childDoc->doc_type;
                    $autoMap[$mapKey] = $childDoc->id;
                }
                $inPayload['auto_generated_docs'] = $autoMap;
                $document->update(['input_payload' => $inPayload]);
                $extraMsg .= ' & '.count($generatedChildren).' perangkat turunan disusun ulang.';
            }
        }

        AuditLog::log('CURRICULUM_CP_TP_DOCUMENT_UPDATED', 'CurriculumGeneratorDocument', $document->id, null, [
            'cp_count' => count($cleanElements),
            'tp_count' => count($cleanTps),
        ]);

        return redirect()->route('lms.planning.index', ['tab' => 'analisis_cp_tp', 'doc' => $document->id])
            ->with('success', 'Daftar CP ('.count($cleanElements).' elemen) & TP ('.count($cleanTps)." butir) berhasil diperbarui{$extraMsg}.");
    }

    /**
     * Turunkan berantai dari dokumen induk (Analisis CP & TP / Prota / dll.) ke seluruh modul turunan secara berurutan.
     */
    public function cascade(Request $request, CurriculumGeneratorDocument $document): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $this->authorizeDocumentView($user, $document);

        $allowedTargets = array_values(array_diff(CurriculumGeneratorDocument::CASCADE_CHAIN_ORDER, ['analisis_cp_tp']));
        $validated = $request->validate([
            'targets' => ['nullable', 'array'],
            'targets.*' => ['string', 'in:'.implode(',', $allowedTargets)],
        ]);

        $requestedTargets = ! empty($validated['targets']) ? $validated['targets'] : null;
        if ($requestedTargets === null) {
            $pos = array_search($document->doc_type, CurriculumGeneratorDocument::CASCADE_CHAIN_ORDER, true);
            $requestedTargets = $pos !== false
                ? array_slice(CurriculumGeneratorDocument::CASCADE_CHAIN_ORDER, $pos + 1)
                : $allowedTargets;
        }

        // Urutkan persis mengikuti rantai Prota -> Promes -> ATP -> Modul -> Bahan Ajar -> LKPD -> Asesmen -> KKTP -> Bank Soal -> Kisi-Kisi -> Kartu Soal
        $orderedTargets = array_values(array_filter(
            CurriculumGeneratorDocument::CASCADE_CHAIN_ORDER,
            fn (string $step): bool => in_array($step, $requestedTargets, true) && in_array($step, $allowedTargets, true)
        ));

        if (empty($orderedTargets)) {
            return redirect()->route('lms.planning.index', ['tab' => $document->doc_type, 'doc' => $document->id])
                ->with('error', 'Pilih minimal satu modul turunan yang ingin diturunkan.');
        }

        $subject = $document->subject_id ? Subject::find($document->subject_id) : null;
        $schoolClass = $document->school_class_id ? SchoolClass::find($document->school_class_id) : null;

        $children = $this->generateDerivativePackage($document, $user, $orderedTargets, $subject, $schoolClass);
        $lastDoc = ! empty($children) ? end($children) : $document;
        $createdLabels = array_map(
            fn (CurriculumGeneratorDocument $d): string => CurriculumGeneratorDocument::DOC_TYPE_LABELS[$d->doc_type] ?? $d->doc_type,
            $children
        );

        $summary = count($createdLabels).' modul turunan berhasil disusun: '.implode(' -> ', $createdLabels);

        return redirect()->route('lms.planning.index', ['tab' => $lastDoc->doc_type, 'doc' => $lastDoc->id])
            ->with('success', $summary);
    }

    /**
     * Hasilkan paket dokumen turunan secara berurutan dari satu dokumen induk (CP & TP).
     *
     * @param  array<int, string>  $orderedTargets
     * @return array<int, CurriculumGeneratorDocument>
     */
    protected function generateDerivativePackage(
        CurriculumGeneratorDocument $rootDoc,
        User $user,
        array $orderedTargets,
        ?Subject $subject,
        ?SchoolClass $schoolClass
    ): array {
        if (function_exists('set_time_limit')) {
            @set_time_limit(240);
        }

        $chainDocIds = [$rootDoc->id];
        $lastDoc = $rootDoc;
        $createdDocs = [];

        $defaultTopic = (string) ($rootDoc->input_payload['topic'] ?? '');
        if ($defaultTopic === '' && $rootDoc->doc_type === 'analisis_cp_tp') {
            $firstTopics = collect((array) ($rootDoc->output_payload['daftar_tp'] ?? []))
                ->pluck('materi_inti')
                ->filter()
                ->unique()
                ->take(3)
                ->implode(', ');
            if ($firstTopics !== '') {
                $defaultTopic = Str::limit($firstTopics, 240);
            }
        }

        $isAnnualRoot = in_array($rootDoc->doc_type, ['analisis_cp_tp', 'prota'], true);

        foreach ($orderedTargets as $targetType) {
            $semestersForStep = ($targetType === 'promes' && $isAnnualRoot)
                ? ['1', '2']
                : [(string) ($rootDoc->semester ?: '1')];

            foreach ($semestersForStep as $stepSemester) {
                $stepInput = [
                    'doc_type' => $targetType,
                    'subject_id' => $rootDoc->subject_id,
                    'subject_name' => $rootDoc->subject_name,
                    'school_class_id' => $rootDoc->school_class_id,
                    'jenjang' => $rootDoc->jenjang,
                    'grade' => $rootDoc->grade,
                    'fase' => $rootDoc->fase,
                    'semester' => $stepSemester,
                    'academic_year_name' => $rootDoc->input_payload['academic_year_name'] ?? null,
                    'author_name' => $rootDoc->input_payload['author_name'] ?? null,
                    'author_nip' => $rootDoc->input_payload['author_nip'] ?? null,
                    'topic' => $defaultTopic,
                    'cp' => $rootDoc->input_payload['cp'] ?? '',
                    'tp' => $rootDoc->input_payload['tp'] ?? '',
                    'target_dimensions' => $rootDoc->input_payload['target_dimensions'] ?? [],
                    'source_document_id' => $rootDoc->id,
                    'chain_docs' => $chainDocIds,
                ];

                $generated = $this->generator->generate($targetType, $stepInput, $user);
                unset($stepInput['chain_docs']);
                $childDoc = $this->persistGeneratedDocument($user, $targetType, $stepInput, $generated, $subject, $schoolClass);

                $chainDocIds[] = $childDoc->id;
                $createdDocs[] = $childDoc;
            }
        }

        return $createdDocs;
    }

    /**
     * Simpan entitas dokumen hasil generator ke arsip database.
     *
     * @param  array<string, mixed>  $validated
     * @param  array{output: array<string, mixed>, used_fallback: bool, provider_model: string}  $generated
     */
    protected function persistGeneratedDocument(
        User $user,
        string $docType,
        array $validated,
        array $generated,
        ?Subject $subject,
        ?SchoolClass $schoolClass
    ): CurriculumGeneratorDocument {
        $activeYear = AcademicYear::active() ?? AcademicYear::latest('id')->first();
        $setting = KurnasSetting::where('is_active', true)->first();

        $grade = trim((string) ($validated['grade'] ?? 'X')) ?: 'X';
        $fase = trim((string) ($validated['fase'] ?? $this->inferFase($grade))) ?: 'E';
        $subjectName = trim((string) ($validated['subject_name'] ?? $subject?->name ?? 'Informatika')) ?: 'Informatika';
        $semester = trim((string) ($validated['semester'] ?? $setting?->semester ?? $activeYear?->semester ?? '1')) ?: '1';

        $docLabel = CurriculumGeneratorDocument::DOC_TYPE_LABELS[$docType] ?? strtoupper($docType);
        $topicSnippet = trim((string) ($validated['topic'] ?? ''));
        if ($docType === 'cover') {
            $title = trim((string) (($validated['cover_custom_title'] ?? '') ?: ($validated['cover_title'] ?? 'PERANGKAT PEMBELAJARAN'))).' — '.$subjectName." (Kelas {$grade})";
        } elseif ($docType === 'promes') {
            $semText = $semester === '2' ? 'Semester 2 (Genap)' : 'Semester 1 (Ganjil)';
            $title = "Program Semester (Promes) {$semText} — {$subjectName} Kelas {$grade}".($topicSnippet !== '' ? ' · '.Str::limit($topicSnippet, 55) : '');
        } else {
            $title = "{$docLabel} — {$subjectName} Kelas {$grade}".($topicSnippet !== '' ? ' · '.Str::limit($topicSnippet, 65) : '');
        }

        return CurriculumGeneratorDocument::create([
            'category' => CurriculumGeneratorDocument::CATEGORY_BY_DOC_TYPE[$docType] ?? CurriculumGeneratorDocument::CATEGORY_PERANGKAT_AJAR,
            'doc_type' => $docType,
            'title' => Str::limit($title, 240),
            'user_id' => $user->id,
            'teacher_id' => $user->teacher?->id,
            'subject_id' => $subject?->id,
            'school_class_id' => $schoolClass?->id,
            'academic_year_id' => $activeYear?->id ?? $setting?->academic_year_id,
            'semester' => $semester,
            'jenjang' => trim((string) ($validated['jenjang'] ?? 'SMA')) ?: 'SMA',
            'grade' => $grade,
            'fase' => $fase,
            'subject_name' => $subjectName,
            'input_payload' => $validated,
            'output_payload' => $generated['output'],
            'used_fallback' => $generated['used_fallback'],
            'provider_model' => $generated['provider_model'],
        ]);
    }

    /**
     * Halaman utama Generator Dokumen Kokurikuler Terintegrasi Kegiatan Kesiswaan (Menu Kesiswaan).
     */
    public function kesiswaanIndex(Request $request): View
    {
        /** @var User $user */
        $user = Auth::user();
        abort_unless(RolePermissionMatrix::canAccess($user, 'kokurikuler_kesiswaan'), 403);

        $teacher = $user->teacher;
        $isSupervisor = $this->canSuperviseKesiswaan($user);
        $canSyncToKurnas = $this->canSyncKokurikulerToKurnas($user);
        $school = SchoolIdentity::current();
        $activeYear = AcademicYear::active() ?? AcademicYear::latest('id')->first();
        $kurnasSetting = KurnasSetting::where('is_active', true)->first();

        $contextData = $this->generator->getKesiswaanContextData();
        $classes = SchoolClass::orderBy('grade')->orderBy('name')->get(['id', 'name', 'grade', 'major']);

        $archivesQuery = CurriculumGeneratorDocument::with(['user:id,name'])
            ->where('category', CurriculumGeneratorDocument::CATEGORY_KOKURIKULER)
            ->latest('id');

        if (! $isSupervisor) {
            $archivesQuery->where('user_id', $user->id);
        }

        $archives = $archivesQuery->limit(40)->get();

        $activeDocument = null;
        $docId = $request->integer('doc');
        if ($docId > 0) {
            $candidate = CurriculumGeneratorDocument::find($docId);
            if ($candidate) {
                abort_unless($candidate->category === CurriculumGeneratorDocument::CATEGORY_KOKURIKULER, 404);
                $this->authorizeDocumentView($user, $candidate);
                $activeDocument = $candidate;
            }
        } elseif (! $request->boolean('new')) {
            $activeDocument = $archives->first();
        }

        return view('kesiswaan.kokurikuler.index', [
            'kesiswaanContext' => $contextData,
            'classes' => $classes,
            'school' => $school,
            'activeYear' => $activeYear,
            'kurnasSetting' => $kurnasSetting,
            'defaultAuthorName' => $this->resolveTeacherDisplayName($teacher, $user),
            'defaultAuthorNip' => $teacher?->nip ?: '-',
            'archives' => $archives,
            'activeDocument' => $activeDocument,
            'isSupervisor' => $isSupervisor,
            'canSyncToKurnas' => $canSyncToKurnas,
        ]);
    }

    /**
     * Generate dokumen Kokurikuler dari kegiatan nyata Kesiswaan SIS-SMA1LE.
     */
    public function kesiswaanGenerate(Request $request): RedirectResponse|JsonResponse
    {
        /** @var User $user */
        $user = Auth::user();
        abort_unless(RolePermissionMatrix::canAccess($user, 'kokurikuler_kesiswaan'), 403);

        $validated = $request->validate([
            'model_kokurikuler' => ['required', 'string', 'max:120'],
            'custom_model' => ['nullable', 'string', 'max:200'],
            'theme' => ['required', 'string', 'max:250'],
            'topic' => ['required', 'string', 'max:500'],
            'jenjang' => ['nullable', 'string', 'max:20'],
            'grade' => ['nullable', 'string', 'max:20'],
            'fase' => ['nullable', 'string', 'max:10'],
            'semester' => ['nullable', 'string', 'max:10'],
            'academic_year_name' => ['nullable', 'string', 'max:40'],
            'author_name' => ['nullable', 'string', 'max:150'],
            'author_nip' => ['nullable', 'string', 'max:50'],
            'related_subjects' => ['nullable', 'string', 'max:500'],
            'related_subject_ids' => ['nullable', 'array'],
            'related_subject_ids.*' => ['integer', 'exists:subjects,id'],
            'habit_ids' => ['nullable', 'array'],
            'habit_ids.*' => ['integer'],
            'extracurricular_ids' => ['nullable', 'array'],
            'extracurricular_ids.*' => ['integer'],
            'kurnas_project_ids' => ['nullable', 'array'],
            'kurnas_project_ids.*' => ['integer'],
            'achievement_category_ids' => ['nullable', 'array'],
            'achievement_category_ids.*' => ['integer'],
            'spiritual_programs' => ['nullable', 'array'],
            'spiritual_programs.*' => ['string', 'max:250'],
            'extra_notes' => ['nullable', 'string', 'max:1500'],
            'target_dimensions' => ['nullable', 'array'],
            'target_dimensions.*' => ['string', 'max:120'],
        ]);

        $contextData = $this->generator->getKesiswaanContextData();
        $selectedActivityNames = [];

        $habitIds = array_map('intval', (array) ($validated['habit_ids'] ?? []));
        if (! empty($habitIds)) {
            $habitNames = $contextData['habits']->whereIn('id', $habitIds)->pluck('name')->all();
            foreach ($habitNames as $name) {
                $selectedActivityNames[] = "7 KAIH: {$name}";
            }
        }

        $ekstraIds = array_map('intval', (array) ($validated['extracurricular_ids'] ?? []));
        if (! empty($ekstraIds)) {
            $ekstraNames = $contextData['extracurriculars']->whereIn('id', $ekstraIds)->pluck('name')->all();
            foreach ($ekstraNames as $name) {
                $selectedActivityNames[] = "Ekstrakurikuler: {$name}";
            }
        }

        $projectIds = array_map('intval', (array) ($validated['kurnas_project_ids'] ?? []));
        if (! empty($projectIds)) {
            $projects = $contextData['kurnas_projects']->whereIn('id', $projectIds);
            foreach ($projects as $proj) {
                $selectedActivityNames[] = "Projek Kurnas: {$proj->title} ({$proj->theme})";
            }
        }

        $catIds = array_map('intval', (array) ($validated['achievement_category_ids'] ?? []));
        if (! empty($catIds)) {
            $cats = $contextData['achievement_categories']->whereIn('id', $catIds);
            foreach ($cats as $cat) {
                $selectedActivityNames[] = "Pembinaan Prestasi ({$cat->code}): {$cat->name}";
            }
        }

        foreach ((array) ($validated['spiritual_programs'] ?? []) as $prog) {
            $cleanProg = trim((string) $prog);
            if ($cleanProg !== '') {
                $selectedActivityNames[] = $cleanProg;
            }
        }

        if (! empty($validated['extra_notes'])) {
            $selectedActivityNames[] = trim((string) $validated['extra_notes']);
        }

        $subjectIds = array_map('intval', (array) ($validated['related_subject_ids'] ?? []));
        $subjectNamesList = [];
        if (! empty($subjectIds)) {
            $subjectNamesList = $contextData['subjects']->whereIn('id', $subjectIds)->pluck('name')->all();
        }
        $manualSubjects = trim((string) ($validated['related_subjects'] ?? ''));
        if ($manualSubjects !== '') {
            $subjectNamesList[] = $manualSubjects;
        }
        $combinedSubjects = implode(', ', array_unique(array_filter($subjectNamesList)));

        $payload = array_merge($validated, [
            'related_subjects' => $combinedSubjects !== '' ? $combinedSubjects : 'Lintas Mata Pelajaran (PAI, PPKn, Bahasa Indonesia, Informatika, PJOK)',
            'subject_name' => $combinedSubjects !== '' ? $combinedSubjects : 'Lintas Mata Pelajaran',
            'kesiswaan_activity_names' => $selectedActivityNames,
            'kesiswaan_activities_text' => implode('; ', $selectedActivityNames),
        ]);

        $generated = $this->generator->generate('kokurikuler', $payload, $user);
        $activeYear = AcademicYear::active() ?? AcademicYear::latest('id')->first();
        $setting = KurnasSetting::where('is_active', true)->first();

        $grade = trim((string) ($validated['grade'] ?? 'X')) ?: 'X';
        $fase = trim((string) ($validated['fase'] ?? $this->inferFase($grade))) ?: 'E';
        $semester = trim((string) ($validated['semester'] ?? $setting?->semester ?? $activeYear?->semester ?? '1')) ?: '1';

        $docTitle = "Kokurikuler ({$validated['model_kokurikuler']}) — {$validated['theme']}: ".Str::limit($validated['topic'], 60);

        $doc = CurriculumGeneratorDocument::create([
            'category' => CurriculumGeneratorDocument::CATEGORY_KOKURIKULER,
            'doc_type' => 'kokurikuler',
            'title' => Str::limit($docTitle, 240),
            'user_id' => $user->id,
            'teacher_id' => $user->teacher?->id,
            'subject_id' => ! empty($subjectIds) ? $subjectIds[0] : null,
            'school_class_id' => null,
            'academic_year_id' => $activeYear?->id ?? $setting?->academic_year_id,
            'semester' => $semester,
            'jenjang' => trim((string) ($validated['jenjang'] ?? 'SMA')) ?: 'SMA',
            'grade' => $grade,
            'fase' => $fase,
            'subject_name' => Str::limit($payload['related_subjects'], 180),
            'input_payload' => $payload,
            'output_payload' => $generated['output'],
            'used_fallback' => $generated['used_fallback'],
            'provider_model' => $generated['provider_model'],
        ]);

        $redirectUrl = route('kesiswaan.kokurikuler.index', ['doc' => $doc->id]);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'document' => $doc,
                'redirect_url' => $redirectUrl,
            ], 201);
        }

        return redirect($redirectUrl)->with('success', 'Dokumen Kegiatan Kokurikuler terintegrasi Kesiswaan berhasil dibuat dan disimpan ke arsip.');
    }

    /**
     * Daftarkan dokumen Kokurikuler Kesiswaan menjadi Projek/Tema resmi Rapor Kurnas (khusus Admin & Wakasek Kurikulum).
     */
    public function syncKokurikulerToKurnas(CurriculumGeneratorDocument $document): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        abort_unless($document->doc_type === 'kokurikuler', 404);
        abort_unless($this->canSyncKokurikulerToKurnas($user), 403);

        $activeYear = AcademicYear::active() ?? AcademicYear::latest('id')->first();
        $yearId = $document->academic_year_id ?: $activeYear?->id;
        if (! $yearId) {
            return redirect()->back()->with('error', 'Tahun ajaran aktif belum tersedia.');
        }

        $info = (array) ($document->output_payload['informasi_umum'] ?? []);
        $desc = (array) ($document->output_payload['deskripsi'] ?? []);
        $tujuan = (array) ($document->output_payload['tujuan'] ?? []);
        $capaian = (array) ($document->output_payload['capaian'] ?? []);

        $theme = trim((string) ($document->input_payload['theme'] ?? 'Program Unggulan Keagamaan'));
        $title = trim((string) ($info['nama_kegiatan'] ?? $document->input_payload['topic'] ?? $document->title));
        $grade = in_array(strtoupper((string) $document->grade), ['X', 'XI', 'XII'], true)
            ? strtoupper((string) $document->grade)
            : 'X';
        $fase = $grade === 'X' ? 'E' : 'F';
        $semester = (string) ($document->semester ?: '1');

        $rawDims = (array) ($document->input_payload['target_dimensions'] ?? []);
        $mappedDims = array_values(array_map(function (string $d): string {
            return $d === 'Keimanan & Akhlak Mulia'
                ? 'Keimanan dan Ketakwaan terhadap Tuhan Yang Maha Esa'
                : $d;
        }, $rawDims));

        $descriptionText = trim((string) ($desc['latar_belakang'] ?? $document->output_payload['bentuk_kegiatan'] ?? $document->input_payload['kesiswaan_activities_text'] ?? $title));
        $finalGoal = trim((string) ($capaian[0] ?? $tujuan[0] ?? $info['profil_lulusan'] ?? $title));

        $project = KurnasCocurricularProject::firstOrCreate(
            [
                'academic_year_id' => $yearId,
                'semester' => $semester,
                'grade' => $grade,
                'title' => Str::limit($title, 200),
            ],
            [
                'fase' => $fase,
                'theme' => Str::limit($theme, 180),
                'description' => $descriptionText,
                'final_goal' => $finalGoal,
                'target_dimensions' => $mappedDims,
                'coordinator_teacher_id' => $document->teacher_id ?: $user->teacher?->id,
            ]
        );

        $msg = $project->wasRecentlyCreated
            ? "Kegiatan \"{$project->title}\" berhasil didaftarkan ke Rapor Kurnas untuk dinilai oleh Wali Kelas {$grade}."
            : "Kegiatan \"{$project->title}\" sudah terdaftar di Rapor Kurnas Kelas {$grade}.";

        return redirect()->route('kesiswaan.kokurikuler.index', ['doc' => $document->id])->with('success', $msg);
    }

    /**
     * Tampilan cetak / PDF A4 untuk semua jenis dokumen.
     */
    public function print(CurriculumGeneratorDocument $document): View
    {
        /** @var User $user */
        $user = Auth::user();
        $this->authorizeDocumentView($user, $document);

        return view('perangkat_ajar.print', [
            'document' => $document,
            'school' => SchoolIdentity::current(),
            'setting' => KurnasSetting::where('is_active', true)->first(),
        ]);
    }

    /**
     * Unduh file Microsoft Word (.doc) terformat A4 lengkap dengan Kop Surat SMAN 1 Lengkong.
     */
    public function word(CurriculumGeneratorDocument $document): Response
    {
        /** @var User $user */
        $user = Auth::user();
        $this->authorizeDocumentView($user, $document);

        $html = $this->generator->renderWordDocumentHtml($document);
        $slugBase = Str::slug($document->doc_type.'-'.$document->subject_name.'-'.$document->grade.'-'.$document->id, '_');
        $filename = ($slugBase !== '' ? $slugBase : 'dokumen_kurikulum').'.doc';

        return response($html, 200, [
            'Content-Type' => 'application/msword; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    /**
     * Kirim butir Bank Soal AI langsung ke master Bank Soal SIS-SMA1LE.
     */
    public function pushToQuestionBank(Request $request, CurriculumGeneratorDocument $document): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $this->authorizeDocumentModify($user, $document);
        abort_unless($document->doc_type === 'bank_soal', 422);

        $validated = $request->validate([
            'subject_id' => ['nullable', 'integer', 'exists:subjects,id'],
        ]);

        $importedCount = $this->generator->importBankSoalToQuestionBank(
            $document,
            $user,
            ! empty($validated['subject_id']) ? (int) $validated['subject_id'] : null
        );

        $redirectParams = ['tab' => 'bank_soal', 'doc' => $document->id];
        if ($importedCount > 0) {
            return redirect()->route('lms.planning.index', $redirectParams)
                ->with('success', "Berhasil mengirim {$importedCount} butir soal ke Bank Soal CBT / LMS SIS-SMA1LE.");
        }

        return redirect()->route('lms.planning.index', $redirectParams)
            ->with('error', 'Tidak ada butir soal valid yang dapat diimpor atau mata pelajaran belum cocok.');
    }

    /**
     * Sinkronkan hasil Generator Modul Ajar ke daftar Modul Ajar / RPP Digital LMS.
     */
    public function pushModulAjarToLessonPlan(Request $request, CurriculumGeneratorDocument $document): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $this->authorizeDocumentModify($user, $document);
        abort_unless($document->doc_type === 'modul_ajar', 422);

        $validated = $request->validate([
            'course_class_id' => ['required', 'integer', 'exists:course_classes,id'],
            'meeting_number' => ['nullable', 'integer', 'min:1', 'max:50'],
            'semester' => ['nullable', 'string', 'in:GANJIL,GENAP'],
        ]);

        $courseClass = CourseClass::with(['subject', 'schoolClass'])->findOrFail((int) $validated['course_class_id']);

        if (! $this->canSuperviseCurriculum($user)) {
            abort_unless($user->teacher && $courseClass->teacher_id === $user->teacher->id, 403);
        }

        $plan = $this->generator->importModulAjarToLessonPlan(
            $document,
            $user,
            $courseClass,
            (int) ($validated['meeting_number'] ?? 1),
            $validated['semester'] ?? null
        );

        if (! $plan) {
            return redirect()->route('lms.planning.index', ['tab' => 'modul_ajar', 'doc' => $document->id])
                ->with('error', 'Gagal menyinkronkan Modul Ajar ke daftar RPP Digital LMS.');
        }

        return redirect()->route('lms.planning.index', ['tab' => 'lesson_plans'])
            ->with('success', "Modul Ajar '{$plan->title}' berhasil disinkronkan ke RPP Digital LMS dan siap diajukan ke Wakasek Kurikulum.");
    }

    /**
     * Hapus dokumen arsip.
     */
    public function destroy(CurriculumGeneratorDocument $document): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $this->authorizeDocumentModify($user, $document);

        $isKokurikuler = $document->category === CurriculumGeneratorDocument::CATEGORY_KOKURIKULER;
        $docType = $document->doc_type;
        $document->delete();

        if ($isKokurikuler) {
            return redirect()->route('kesiswaan.kokurikuler.index')
                ->with('success', 'Arsip dokumen Kokurikuler berhasil dihapus.');
        }

        return redirect()->route('lms.planning.index', ['tab' => $docType])
            ->with('success', 'Arsip dokumen perangkat ajar berhasil dihapus.');
    }

    protected function authorizeDocumentView(User $user, CurriculumGeneratorDocument $document): void
    {
        if ($document->user_id === $user->id) {
            return;
        }

        if ($document->category === CurriculumGeneratorDocument::CATEGORY_KOKURIKULER) {
            abort_unless(
                RolePermissionMatrix::canAccess($user, 'kokurikuler_kesiswaan') && $this->canSuperviseKesiswaan($user),
                403
            );

            return;
        }

        abort_unless(
            RolePermissionMatrix::canAccess($user, 'perangkat_ajar') && $this->canSuperviseCurriculum($user),
            403
        );
    }

    protected function authorizeDocumentModify(User $user, CurriculumGeneratorDocument $document): void
    {
        if ($document->user_id === $user->id) {
            return;
        }

        if ($document->category === CurriculumGeneratorDocument::CATEGORY_KOKURIKULER) {
            abort_unless(
                $user->hasAnyRole(['super_admin', 'admin', 'wakasek_kesiswaan', 'kesiswaan', 'wakasek_kurikulum', 'kurikulum']),
                403
            );

            return;
        }

        abort_unless(
            $user->hasAnyRole(['super_admin', 'admin', 'wakasek_kurikulum', 'kurikulum']),
            403
        );
    }

    protected function canSuperviseCurriculum(User $user): bool
    {
        return $user->hasAnyRole(['super_admin', 'admin', 'kepala_sekolah', 'wakasek_kurikulum', 'kurikulum']);
    }

    protected function canSuperviseKesiswaan(User $user): bool
    {
        return $user->hasAnyRole([
            'super_admin',
            'admin',
            'kepala_sekolah',
            'wakasek_kesiswaan',
            'kesiswaan',
            'wakasek_kurikulum',
            'kurikulum',
        ]);
    }

    protected function canSyncKokurikulerToKurnas(User $user): bool
    {
        return $user->hasAnyRole(['super_admin', 'admin', 'wakasek_kurikulum', 'kurikulum']);
    }

    protected function resolveTeacherDisplayName(?Teacher $teacher, User $user): string
    {
        if ($teacher) {
            $composed = trim(collect([
                $teacher->title_prefix,
                $teacher->name,
                $teacher->title_suffix,
            ])->filter()->implode(' '));

            if ($composed !== '') {
                return $composed;
            }
        }

        return (string) ($user->name ?: 'Guru Mata Pelajaran');
    }

    protected function inferFase(string $grade): string
    {
        $g = strtoupper(trim($grade));

        if (in_array($g, ['X', '10'], true)) {
            return 'E';
        }

        if (in_array($g, ['XI', 'XII', '11', '12'], true)) {
            return 'F';
        }

        return 'E';
    }
}
