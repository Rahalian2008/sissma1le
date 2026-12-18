<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\CurriculumGeneratorDocument;
use App\Models\KurnasCocurricularProject;
use App\Models\KurnasSetting;
use App\Models\SchoolClass;
use App\Models\SchoolIdentity;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Services\CurriculumDocumentGeneratorService;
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
    ];

    public function __construct(
        protected CurriculumDocumentGeneratorService $generator
    ) {}

    /**
     * Halaman utama Generator & Arsip Perangkat Ajar dan Asesmen (Menu Kurikulum).
     */
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = Auth::user();
        abort_unless(RolePermissionMatrix::canAccess($user, 'perangkat_ajar'), 403);

        $teacher = $user->teacher;
        $isSupervisor = $this->canSuperviseCurriculum($user);
        $school = SchoolIdentity::current();
        $activeYear = AcademicYear::active() ?? AcademicYear::latest('id')->first();
        $kurnasSetting = KurnasSetting::where('is_active', true)->first();

        $requestedTab = (string) $request->query('tab', 'modul_ajar');
        $activeDocType = in_array($requestedTab, self::CURRICULUM_DOC_TYPES, true) ? $requestedTab : 'modul_ajar';

        $docId = $request->integer('doc');
        $activeDocument = null;
        if ($docId > 0) {
            $activeDocument = CurriculumGeneratorDocument::find($docId);
            if ($activeDocument) {
                $this->authorizeDocumentView($user, $activeDocument);
                if (! $request->filled('tab') && in_array($activeDocument->doc_type, self::CURRICULUM_DOC_TYPES, true)) {
                    $activeDocType = $activeDocument->doc_type;
                }
            }
        }

        $subjects = Subject::where('is_active', true)->orderBy('name')->get(['id', 'code', 'name', 'grade', 'group']);
        $classes = SchoolClass::orderBy('grade')->orderBy('name')->get(['id', 'name', 'grade', 'major']);

        $mySubjectIds = $teacher
            ? $teacher->courseClasses()->pluck('subject_id')->unique()->filter()->values()->all()
            : [];

        $refs = $this->generator->getExistingCurriculumReferences(null, null);

        $archivesQuery = CurriculumGeneratorDocument::with(['subject:id,name', 'user:id,name'])
            ->whereIn('category', [
                CurriculumGeneratorDocument::CATEGORY_PERANGKAT_AJAR,
                CurriculumGeneratorDocument::CATEGORY_ASESMEN,
            ])
            ->latest('id');

        if (! $isSupervisor) {
            $archivesQuery->where('user_id', $user->id);
        }

        $search = trim((string) $request->query('q', ''));
        if ($search !== '') {
            $archivesQuery->where(function ($q) use ($search): void {
                $q->where('title', 'like', '%'.$search.'%')
                    ->orWhere('subject_name', 'like', '%'.$search.'%');
            });
        }

        $archives = $archivesQuery->limit(40)->get();

        if (! $activeDocument && ! $request->boolean('new')) {
            $activeDocument = $archives->firstWhere('doc_type', $activeDocType);
        }

        $defaultAuthorName = $this->resolveTeacherDisplayName($teacher, $user);
        $defaultAuthorNip = $teacher?->nip ?: '-';

        return view('perangkat_ajar.index', [
            'activeDocType' => $activeDocType,
            'activeDocument' => $activeDocument,
            'archives' => $archives,
            'subjects' => $subjects,
            'classes' => $classes,
            'mySubjectIds' => $mySubjectIds,
            'learningGoals' => $refs['learning_goals'],
            'learningOutcomes' => $refs['learning_outcomes'],
            'school' => $school,
            'activeYear' => $activeYear,
            'kurnasSetting' => $kurnasSetting,
            'defaultAuthorName' => $defaultAuthorName,
            'defaultAuthorNip' => $defaultAuthorNip,
            'isSupervisor' => $isSupervisor,
            'search' => $search,
        ]);
    }

    /**
     * Generate dan simpan dokumen Perangkat Ajar atau Asesmen baru.
     */
    public function generate(Request $request): RedirectResponse|JsonResponse
    {
        /** @var User $user */
        $user = Auth::user();
        abort_unless(RolePermissionMatrix::canAccess($user, 'perangkat_ajar'), 403);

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
            'taksonomi' => ['nullable', 'string', 'max:80'],
            'karakter' => ['nullable', 'string', 'max:40'],
            'pg_options_count' => ['nullable', 'integer', 'min:3', 'max:5'],
            'jumlah_soal' => ['nullable', 'integer', 'min:1', 'max:50'],
            'composition' => ['nullable', 'array'],
            'composition.*.type' => ['required_with:composition', 'string', 'max:80'],
            'composition.*.count' => ['required_with:composition', 'integer', 'min:1', 'max:30'],
        ]);

        $docType = (string) $validated['doc_type'];
        $subject = ! empty($validated['subject_id']) ? Subject::find((int) $validated['subject_id']) : null;
        $schoolClass = ! empty($validated['school_class_id']) ? SchoolClass::find((int) $validated['school_class_id']) : null;

        if ($schoolClass && empty($validated['grade'])) {
            $validated['grade'] = (string) $schoolClass->grade;
        }
        if ($subject && empty($validated['subject_name'])) {
            $validated['subject_name'] = $subject->name;
        }

        $generated = $this->generator->generate($docType, $validated, $user);
        $activeYear = AcademicYear::active() ?? AcademicYear::latest('id')->first();
        $setting = KurnasSetting::where('is_active', true)->first();

        $grade = trim((string) ($validated['grade'] ?? 'X')) ?: 'X';
        $fase = trim((string) ($validated['fase'] ?? $this->inferFase($grade))) ?: 'E';
        $subjectName = trim((string) ($validated['subject_name'] ?? $subject?->name ?? 'Informatika')) ?: 'Informatika';
        $semester = trim((string) ($validated['semester'] ?? $setting?->semester ?? $activeYear?->semester ?? '1')) ?: '1';

        $docLabel = CurriculumGeneratorDocument::DOC_TYPE_LABELS[$docType] ?? strtoupper($docType);
        $topicSnippet = trim((string) ($validated['topic'] ?? ''));
        $title = $docType === 'cover'
            ? trim((string) (($validated['cover_custom_title'] ?? '') ?: ($validated['cover_title'] ?? 'PERANGKAT PEMBELAJARAN'))).' — '.$subjectName." (Kelas {$grade})"
            : "{$docLabel} — {$subjectName} Kelas {$grade}".($topicSnippet !== '' ? ' · '.Str::limit($topicSnippet, 65) : '');

        $doc = CurriculumGeneratorDocument::create([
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

        $redirectUrl = route('perangkat_ajar.index', ['tab' => $docType, 'doc' => $doc->id]);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'document' => $doc,
                'redirect_url' => $redirectUrl,
            ], 201);
        }

        $statusMsg = $doc->used_fallback && $docType !== 'cover'
            ? "{$docLabel} berhasil disusun menggunakan template standar Kurikulum Merdeka SMA dan tersimpan di arsip."
            : "{$docLabel} berhasil digenerate dan tersimpan di arsip.";

        return redirect($redirectUrl)->with('success', $statusMsg);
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
            return redirect()->route('perangkat_ajar.index', $redirectParams)
                ->with('success', "Berhasil mengirim {$importedCount} butir soal ke Bank Soal CBT / LMS SIS-SMA1LE.");
        }

        return redirect()->route('perangkat_ajar.index', $redirectParams)
            ->with('error', 'Tidak ada butir soal valid yang dapat diimpor atau mata pelajaran belum cocok.');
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

        return redirect()->route('perangkat_ajar.index', ['tab' => $docType])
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
