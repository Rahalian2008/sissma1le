<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\AchievementCategory;
use App\Models\AuditLog;
use App\Models\CourseClass;
use App\Models\CurriculumGeneratorDocument;
use App\Models\Extracurricular;
use App\Models\Habit;
use App\Models\KurnasCocurricularProject;
use App\Models\KurnasLearningGoal;
use App\Models\KurnasSetting;
use App\Models\LearningObjective;
use App\Models\LearningOutcome;
use App\Models\LessonPlan;
use App\Models\QuestionBank;
use App\Models\QuranTadarusLog;
use App\Models\QuranTahfidzRecord;
use App\Models\SchoolClass;
use App\Models\SchoolIdentity;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Models\WorshipAttendance;
use App\Services\Ai\AiCurriculumManager;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class CurriculumDocumentGeneratorService
{
    public function __construct(
        protected AiCurriculumManager $aiManager,
        protected RegulationDocumentParserService $regulationParser
    ) {}

    /**
     * Ambil seluruh data kegiatan nyata dari modul Kesiswaan & Rapor Kurnas untuk Kokurikuler.
     *
     * @return array<string, mixed>
     */
    public function getKesiswaanContextData(): array
    {
        $habits = collect();
        $extracurriculars = collect();
        $kurnasProjects = collect();
        $kurnasThemes = collect();
        $achievementCategories = collect();
        $subjects = collect();
        $spiritualSummary = [
            'tahfidz_records' => 0,
            'tadarus_sessions' => 0,
            'worship_attendance_logs' => 0,
            'programs' => [
                'Pembiasaan Shalat Dhuha Pagi Berjamaah',
                'Shalat Dzuhur / Jum\'at Berjamaah di Masjid Sekolah',
                'Pembinaan Keputrian (Jum\'at Siang)',
                'Program Tahfidz Al-Qur\'an Juz 30 (An-Naba s.d. An-Nas)',
                'Tadarus Al-Qur\'an Harian Terverifikasi',
            ],
        ];

        if (Schema::hasTable('habits')) {
            try {
                $habits = Habit::orderBy('order_number')->get(['id', 'order_number', 'name', 'tagline', 'description', 'default_activity', 'target_time']);
            } catch (Throwable) {
                try {
                    $habits = Habit::orderBy('order_number')->get(['id', 'order_number', 'name', 'tagline', 'description', 'target_time']);
                } catch (Throwable) {
                }
            }
        }
        if (Schema::hasTable('extracurriculars')) {
            try {
                $extracurriculars = Extracurricular::where('is_active', true)
                    ->select(['id', 'name', 'category', 'schedule_day', 'description', 'teacher_id'])
                    ->withCount('students')
                    ->with('teacher:id,name')
                    ->orderBy('name')
                    ->get();
            } catch (Throwable) {
                try {
                    $extracurriculars = Extracurricular::where('is_active', true)
                        ->orderBy('name')
                        ->get(['id', 'name', 'category', 'schedule_day', 'description', 'teacher_id']);
                } catch (Throwable) {
                }
            }
        }
        if (Schema::hasTable('kurnas_cocurricular_projects')) {
            try {
                $kurnasProjects = KurnasCocurricularProject::orderBy('grade')->orderBy('theme')->get(['id', 'grade', 'fase', 'theme', 'title', 'description', 'final_goal', 'target_dimensions']);
            } catch (Throwable) {
            }
        }
        if (Schema::hasTable('kurnas_settings')) {
            try {
                $setting = KurnasSetting::where('is_active', true)->first();
                if ($setting) {
                    $kurnasThemes = collect($setting->resolvedCocurricularThemes())->where('active', true)->values();
                }
            } catch (Throwable) {
            }
        }
        if (Schema::hasTable('achievement_categories')) {
            try {
                $achievementCategories = AchievementCategory::where('is_active', true)->orderBy('code')->get(['id', 'code', 'name', 'description']);
            } catch (Throwable) {
            }
        }
        if (Schema::hasTable('subjects')) {
            try {
                $subjects = Subject::orderBy('name')->get(['id', 'name', 'code', 'group']);
            } catch (Throwable) {
            }
        }
        if (Schema::hasTable('quran_tahfidz_records')) {
            try {
                $spiritualSummary['tahfidz_records'] = QuranTahfidzRecord::count();
            } catch (Throwable) {
            }
        }
        if (Schema::hasTable('quran_tadarus_logs')) {
            try {
                $spiritualSummary['tadarus_sessions'] = QuranTadarusLog::count();
            } catch (Throwable) {
            }
        }
        if (Schema::hasTable('worship_attendances')) {
            try {
                $spiritualSummary['worship_attendance_logs'] = WorshipAttendance::count();
            } catch (Throwable) {
            }
        }

        return [
            'habits' => $habits,
            'extracurriculars' => $extracurriculars,
            'kurnas_projects' => $kurnasProjects,
            'kurnas_themes' => $kurnasThemes,
            'achievement_categories' => $achievementCategories,
            'subjects' => $subjects,
            'spiritual_summary' => $spiritualSummary,
        ];
    }

    /**
     * Ambil daftar Tujuan Pembelajaran (TP) dan Capaian Pembelajaran (CP) dari Rapor Kurnas & LMS.
     *
     * @return array{learning_goals: Collection<int, mixed>, lms_objectives: Collection<int, mixed>, learning_outcomes: Collection<int, mixed>}
     */
    public function getExistingCurriculumReferences(?int $subjectId = null, ?string $grade = null): array
    {
        $learningGoals = collect();
        $lmsObjectives = collect();
        $learningOutcomes = collect();

        try {
            if (Schema::hasTable('kurnas_learning_goals')) {
                $query = KurnasLearningGoal::with('subject:id,name')->where('is_active', true);
                if ($subjectId) {
                    $query->where('subject_id', $subjectId);
                }
                if ($grade) {
                    $query->where('grade', $grade);
                }
                $learningGoals = $query->orderBy('grade')->orderBy('code')->orderBy('id')->limit(100)->get();
            }

            if (Schema::hasTable('learning_objectives')) {
                $tpQuery = LearningObjective::with('subject:id,name')->where('is_active', true);
                if ($subjectId) {
                    $tpQuery->where('subject_id', $subjectId);
                }
                $lmsObjectives = $tpQuery->orderBy('tp_code')->orderBy('id')->limit(120)->get();
            }

            if (Schema::hasTable('learning_outcomes')) {
                $loQuery = LearningOutcome::with('subject:id,name');
                if ($subjectId) {
                    $loQuery->where('subject_id', $subjectId);
                }
                $learningOutcomes = $loQuery->orderBy('phase')->orderBy('id')->limit(50)->get();
            }
        } catch (Throwable) {
        }

        return [
            'learning_goals' => $learningGoals,
            'lms_objectives' => $lmsObjectives,
            'learning_outcomes' => $learningOutcomes,
        ];
    }

    /**
     * Siapkan data arsip dan referensi untuk workspace Generator Perangkat Ajar & Asesmen di LMS.
     *
     * @return array<string, mixed>
     */
    public function buildPlanningGeneratorWorkspace(
        User $user,
        bool $isSupervisor,
        string $requestedDocType = 'modul_ajar',
        ?int $docId = null,
        string $search = '',
        bool $isNew = false
    ): array {
        $teacher = $user->teacher;
        $school = SchoolIdentity::current();
        $activeYear = AcademicYear::active() ?? AcademicYear::latest('id')->first();
        $kurnasSetting = KurnasSetting::where('is_active', true)->first();

        $allDocTypes = array_keys(CurriculumGeneratorDocument::CATEGORY_BY_DOC_TYPE);
        $activeDocType = in_array($requestedDocType, $allDocTypes, true) ? $requestedDocType : 'modul_ajar';

        $activeDocument = null;
        if ($docId && $docId > 0) {
            $activeDocument = CurriculumGeneratorDocument::find($docId);
            if ($activeDocument && $activeDocument->category === CurriculumGeneratorDocument::CATEGORY_KOKURIKULER) {
                $activeDocument = null;
            }
            if ($activeDocument && ! $isSupervisor && $activeDocument->user_id !== $user->id) {
                abort(403);
            }
            if ($activeDocument && in_array($activeDocument->doc_type, $allDocTypes, true)) {
                $activeDocType = $activeDocument->doc_type;
            }
        }

        $subjects = Subject::where('is_active', true)->orderBy('name')->get(['id', 'code', 'name', 'grade', 'group']);
        $classes = SchoolClass::orderBy('grade')->orderBy('name')->get(['id', 'name', 'grade', 'major']);
        $mySubjectIds = $teacher
            ? $teacher->courseClasses()->pluck('subject_id')->unique()->filter()->values()->all()
            : [];

        $refs = $this->getExistingCurriculumReferences(null, null);

        $archivesQuery = CurriculumGeneratorDocument::with(['subject:id,name', 'user:id,name'])
            ->whereIn('category', [
                CurriculumGeneratorDocument::CATEGORY_PERANGKAT_AJAR,
                CurriculumGeneratorDocument::CATEGORY_ASESMEN,
            ])
            ->latest('id');

        if (! $isSupervisor) {
            $archivesQuery->where('user_id', $user->id);
        }

        $cleanSearch = trim($search);
        if ($cleanSearch !== '') {
            $archivesQuery->where(function ($q) use ($cleanSearch): void {
                $q->where('title', 'like', '%'.$cleanSearch.'%')
                    ->orWhere('subject_name', 'like', '%'.$cleanSearch.'%');
            });
        }

        $archives = $archivesQuery->limit(40)->get();

        if (! $activeDocument && ! $isNew) {
            $activeDocument = $archives->firstWhere('doc_type', $activeDocType);
        }

        $authorName = $user->name ?: 'Guru Mata Pelajaran';
        if ($teacher) {
            $composed = trim(collect([$teacher->title_prefix, $teacher->name, $teacher->title_suffix])->filter()->implode(' '));
            if ($composed !== '') {
                $authorName = $composed;
            }
        }

        $totalArchivesCount = CurriculumGeneratorDocument::whereIn('category', [
            CurriculumGeneratorDocument::CATEGORY_PERANGKAT_AJAR,
            CurriculumGeneratorDocument::CATEGORY_ASESMEN,
        ])->when(! $isSupervisor, fn ($q) => $q->where('user_id', $user->id))->count();

        $chainDocuments = CurriculumGeneratorDocument::with(['subject:id,name', 'user:id,name'])
            ->whereIn('doc_type', CurriculumGeneratorDocument::CASCADE_CHAIN_ORDER)
            ->when(! $isSupervisor, fn ($q) => $q->where('user_id', $user->id))
            ->latest('id')
            ->limit(60)
            ->get();

        $questionBankCount = Schema::hasTable('question_banks') ? QuestionBank::where('is_active', true)->count() : 0;

        $autoGeneratedChildren = collect();
        if ($activeDocument && $activeDocument->doc_type === 'analisis_cp_tp') {
            $childMap = (array) ($activeDocument->input_payload['auto_generated_docs'] ?? []);
            $childIds = array_values(array_filter(array_map('intval', $childMap)));
            if (! empty($childIds)) {
                $autoGeneratedChildren = CurriculumGeneratorDocument::whereIn('id', $childIds)
                    ->get()
                    ->sortBy(function (CurriculumGeneratorDocument $d): int {
                        $pos = array_search($d->doc_type, CurriculumGeneratorDocument::AUTO_DERIVATIVE_TYPES, true);
                        $base = $pos === false ? 99 : (int) $pos;

                        return ($base * 10) + (int) ($d->semester ?: 1);
                    })
                    ->values();
            }
        }

        return [
            'activeDocType' => $activeDocType,
            'activeDocument' => $activeDocument,
            'generatorArchives' => $archives,
            'totalGeneratorArchives' => $totalArchivesCount,
            'chainDocuments' => $chainDocuments,
            'autoGeneratedChildren' => $autoGeneratedChildren,
            'questionBankCount' => $questionBankCount,
            'allSubjects' => $subjects,
            'classes' => $classes,
            'mySubjectIds' => $mySubjectIds,
            'learningGoals' => $refs['learning_goals'],
            'lmsObjectivesRef' => $refs['lms_objectives'],
            'learningOutcomesRef' => $refs['learning_outcomes'],
            'school' => $school,
            'activeYear' => $activeYear,
            'kurnasSetting' => $kurnasSetting,
            'defaultAuthorName' => $authorName,
            'defaultAuthorNip' => $teacher?->nip ?: '-',
            'kitSearch' => $cleanSearch,
        ];
    }

    /**
     * Bangun dan jalankan generasi dokumen Perangkat Ajar, Asesmen, atau Kokurikuler Kesiswaan.
     *
     * @param  array<string, mixed>  $input
     * @return array{output: array<string, mixed>, used_fallback: bool, provider_model: string}
     */
    public function generate(string $docType, array $input, ?User $user = null): array
    {
        $school = SchoolIdentity::current();
        $teacher = $user?->teacher;
        $setting = KurnasSetting::where('is_active', true)->first();

        $normalizedInput = $this->normalizeInput($docType, $input, $school, $teacher, $setting);
        $normalizedInput = $this->resolveUpstreamGrounding($normalizedInput, $user, $docType);

        if ($docType === 'cover') {
            return [
                'output' => $this->buildCoverOutput($normalizedInput, $school),
                'used_fallback' => false,
                'provider_model' => 'template-engine',
            ];
        }

        $groundedQuestions = (array) ($normalizedInput['_grounded']['questions'] ?? []);
        if ($docType === 'kartu_soal' && ! empty($groundedQuestions)) {
            return [
                'output' => $this->buildKartuSoalFromGroundedQuestions($normalizedInput, $groundedQuestions),
                'used_fallback' => false,
                'provider_model' => 'grounded-question-mapper',
            ];
        }

        if ($docType === 'bank_soal' && ! empty($normalizedInput['use_question_bank_db']) && ! empty($groundedQuestions)) {
            return [
                'output' => $this->buildBankSoalPackageFromGroundedQuestions($normalizedInput, $groundedQuestions),
                'used_fallback' => false,
                'provider_model' => 'grounded-question-mapper',
            ];
        }

        $prompt = $this->buildPromptForType($docType, $normalizedInput, $school);
        $aiContext = [
            'task' => "generator_{$docType}",
            'json_mode' => true,
            'timeout' => 75,
            'temperature' => $docType === 'analisis_cp_tp' ? 0.2 : 0.35,
        ];

        if (! empty($normalizedInput['_inline_pdf_base64'])) {
            $aiContext['inline_parts'] = [
                [
                    'inline_data' => [
                        'mime_type' => 'application/pdf',
                        'data' => (string) $normalizedInput['_inline_pdf_base64'],
                    ],
                ],
            ];
        }

        $aiResult = $this->aiManager->generateDraft($prompt, $aiContext);

        $decoded = null;
        if (! empty($aiResult['content'])) {
            $decoded = $this->extractJsonFromAiResponse((string) $aiResult['content']);
        }

        if (is_array($decoded) && $this->hasValidStructure($docType, $decoded)) {
            $merged = $this->mergeWithIdentityDefaults($docType, $decoded, $normalizedInput, $school);

            return [
                'output' => $merged,
                'used_fallback' => (bool) ($aiResult['used_fallback'] ?? false),
                'provider_model' => (string) ($aiResult['model'] ?? 'gemini'),
            ];
        }

        return [
            'output' => $this->buildFallbackForType($docType, $normalizedInput, $school),
            'used_fallback' => true,
            'provider_model' => $docType === 'analisis_cp_tp' ? 'regulation-parser' : 'template-fallback',
        ];
    }

    /**
     * Sinkronkan hasil Analisis CP & TP (elemen CP & daftar TP per kelas) ke Bank CP & TP LMS SIS-SMA1LE.
     *
     * @return array{outcomes_count: int, objectives_count: int}
     */
    public function syncAnalisisCpTpToLms(CurriculumGeneratorDocument $doc, User $user): array
    {
        if ($doc->doc_type !== 'analisis_cp_tp') {
            return ['outcomes_count' => 0, 'objectives_count' => 0];
        }

        $subjectId = $doc->subject_id;
        if (! $subjectId && $doc->subject_name) {
            $subjectId = Subject::where('name', 'like', '%'.trim((string) $doc->subject_name).'%')->value('id');
        }
        if (! $subjectId) {
            return ['outcomes_count' => 0, 'objectives_count' => 0];
        }

        $out = (array) ($doc->output_payload ?? []);
        $grade = in_array($doc->grade, ['X', 'XI', 'XII'], true) ? $doc->grade : $this->gradeToRoman($doc->grade);
        $fase = in_array($doc->fase, ['E', 'F'], true) ? $doc->fase : ($grade === 'X' ? 'E' : 'F');
        $teacherId = $doc->teacher_id ?: $user->teacher?->id;

        $outcomesMap = [];
        $outcomesCount = 0;

        foreach ((array) ($out['elemen_cp'] ?? []) as $idx => $el) {
            if (! is_array($el)) {
                continue;
            }
            $elemenName = Str::limit(trim((string) ($el['elemen'] ?? 'Elemen '.($idx + 1))), 95);
            $cpDesc = trim((string) ($el['cp_regulasi'] ?? ''));
            if ($cpDesc === '') {
                continue;
            }

            $code = Str::upper(Str::limit('CP-'.$fase.'-'.($idx + 1).'-'.Str::slug($doc->subject_name ?: 'MAPEL', ''), 45));
            $outcome = LearningOutcome::updateOrCreate(
                [
                    'subject_id' => $subjectId,
                    'phase' => $fase,
                    'grade_level' => $grade,
                    'element' => $elemenName,
                ],
                [
                    'code' => $code,
                    'description' => $cpDesc,
                    'created_by' => $user->id,
                    'is_active' => true,
                ]
            );
            $outcomesMap[mb_strtolower($elemenName)] = $outcome->id;
            $outcomesCount++;
        }

        $defaultOutcomeId = ! empty($outcomesMap) ? reset($outcomesMap) : null;
        $objectivesCount = 0;

        foreach ((array) ($out['daftar_tp'] ?? []) as $idx => $tpItem) {
            if (! is_array($tpItem)) {
                continue;
            }
            $tpText = trim((string) ($tpItem['tujuan_pembelajaran'] ?? ''));
            if ($tpText === '') {
                continue;
            }

            $rawCode = trim((string) ($tpItem['kode_tp'] ?? ''));
            if ($rawCode === '') {
                $prefix = match ($grade) {
                    'XI' => '11',
                    'XII' => '12',
                    default => '10',
                };
                $rawCode = $prefix.'.'.($idx + 1);
            }

            $rawHours = (string) ($tpItem['alokasi_jp'] ?? '6');
            preg_match('/(\d+)/', $rawHours, $hm);
            $hours = isset($hm[1]) ? min(20, max(1, (int) $hm[1])) : 6;

            $rawSem = strtoupper(trim((string) ($tpItem['semester'] ?? $doc->semester ?? '1')));
            $targetSem = in_array($rawSem, ['2', 'GENAP'], true) ? 'GENAP' : 'GANJIL';

            $elemKey = mb_strtolower(Str::limit(trim((string) ($tpItem['elemen'] ?? '')), 95));
            $outcomeId = $outcomesMap[$elemKey] ?? $defaultOutcomeId;

            $materiInti = trim((string) ($tpItem['materi_inti'] ?? ''));
            $title = $materiInti !== '' ? Str::limit($materiInti, 180) : Str::limit($tpText, 180);

            LearningObjective::updateOrCreate(
                [
                    'subject_id' => $subjectId,
                    'tp_code' => Str::limit($rawCode, 30),
                ],
                [
                    'learning_outcome_id' => $outcomeId,
                    'teacher_id' => $teacherId,
                    'title' => $title,
                    'description' => $tpText,
                    'competency' => Str::limit(trim((string) ($tpItem['kompetensi'] ?? '')), 240) ?: null,
                    'scope_material' => $materiInti !== '' ? Str::limit($materiInti, 240) : null,
                    'hours_allocation' => $hours,
                    'target_semester' => $targetSem,
                    'is_active' => true,
                ]
            );
            $objectivesCount++;
        }

        if ($outcomesCount > 0 || $objectivesCount > 0) {
            AuditLog::log('CURRICULUM_CP_TP_ANALYZED_SYNCED', 'CurriculumGeneratorDocument', $doc->id, null, [
                'outcomes' => $outcomesCount,
                'objectives' => $objectivesCount,
            ]);
        }

        return [
            'outcomes_count' => $outcomesCount,
            'objectives_count' => $objectivesCount,
        ];
    }

    /**
     * Impor hasil Bank Soal AI ke tabel Bank Soal SIS-SMA1LE.
     */
    public function importBankSoalToQuestionBank(CurriculumGeneratorDocument $doc, User $user, ?int $overrideSubjectId = null): int
    {
        if ($doc->doc_type !== 'bank_soal') {
            return 0;
        }

        $subjectId = $overrideSubjectId ?: $doc->subject_id;
        if (! $subjectId && $doc->subject_name) {
            $subjectId = Subject::where('name', 'like', '%'.trim((string) $doc->subject_name).'%')->value('id');
        }
        if (! $subjectId) {
            $subjectId = Subject::value('id');
        }
        if (! $subjectId) {
            return 0;
        }

        $teacherId = $doc->teacher_id ?: $user->teacher?->id ?: Teacher::value('id');
        $gradeLevel = in_array($doc->grade, ['X', 'XI', 'XII'], true) ? $doc->grade : $this->gradeToRoman($doc->grade);
        $topic = trim((string) ($doc->input_payload['topic'] ?? $doc->title ?: 'Bank Soal AI'));
        $parts = (array) ($doc->output_payload['parts'] ?? []);
        $imported = 0;

        foreach ($parts as $part) {
            if (! is_array($part)) {
                continue;
            }
            $partType = $this->mapQuestionType((string) ($part['jenis'] ?? 'Pilihan Ganda'));
            foreach ((array) ($part['soal'] ?? []) as $item) {
                if (! is_array($item)) {
                    continue;
                }
                $questionText = trim((string) ($item['pertanyaan'] ?? $item['soal'] ?? ''));
                if ($questionText === '') {
                    continue;
                }

                $rawOptions = (array) ($item['opsi'] ?? $item['pilihan'] ?? []);
                $options = $this->normalizeOptionsArray($rawOptions);

                QuestionBank::create([
                    'subject_id' => $subjectId,
                    'teacher_id' => $teacherId,
                    'grade_level' => $gradeLevel,
                    'topic' => mb_substr($topic, 0, 180),
                    'question_text' => $questionText,
                    'stimulus' => $item['stimulus'] ?? null,
                    'question_type' => $partType,
                    'cognitive_level' => $this->mapCognitiveLevel((string) ($item['level'] ?? $doc->input_payload['taksonomi'] ?? 'L2')),
                    'indicator' => $item['indikator'] ?? null,
                    'options' => $options,
                    'correct_answer' => trim((string) ($item['kunci'] ?? $item['jawaban'] ?? 'A')),
                    'explanation' => $item['pembahasan'] ?? null,
                    'score_weight' => $partType === 'essay' ? 10 : 2,
                    'is_active' => true,
                ]);
                $imported++;
            }
        }

        return $imported;
    }

    /**
     * Sinkronkan dokumen Modul Ajar hasil Generator langsung ke tabel Modul Ajar Digital (LessonPlan) LMS.
     */
    public function importModulAjarToLessonPlan(
        CurriculumGeneratorDocument $doc,
        User $user,
        CourseClass $courseClass,
        int $meetingNumber = 1,
        ?string $semesterOverride = null
    ): ?LessonPlan {
        if ($doc->doc_type !== 'modul_ajar') {
            return null;
        }

        $info = (array) ($doc->output_payload['informasi_umum'] ?? []);
        $core = (array) ($doc->output_payload['komponen_inti'] ?? []);
        $attachment = (array) ($doc->output_payload['lampiran'] ?? []);

        $activities = (array) ($core['kegiatan_pembelajaran'] ?? []);
        $introParts = [];
        $coreParts = [];
        $closingParts = [];

        foreach ($activities as $step) {
            if (! is_array($step)) {
                continue;
            }
            $stage = (string) ($step['tahapan'] ?? '');
            $alloc = trim((string) ($step['alokasi'] ?? ''));
            $desc = trim((string) ($step['deskripsi'] ?? ''));
            $formatted = trim(($stage !== '' ? $stage : 'Tahap').($alloc !== '' ? " ({$alloc})" : '').': '.$desc);
            $lower = mb_strtolower($stage);

            if (str_contains($lower, 'pendahuluan') || str_contains($lower, 'awal')) {
                $introParts[] = $formatted;
            } elseif (str_contains($lower, 'penutup') || str_contains($lower, 'refleksi') || str_contains($lower, 'akhir')) {
                $closingParts[] = $formatted;
            } else {
                $coreParts[] = $formatted;
            }
        }

        $topic = trim((string) ($doc->input_payload['topic'] ?? ''));
        $title = $topic !== '' ? $topic : trim((string) $doc->title);

        $rawAlloc = (string) ($info['alokasi'] ?? ($doc->input_payload['alokasi'] ?? '90'));
        $minutes = 90;
        if (preg_match('/(\d+)\s*[x×]\s*(\d+)/i', $rawAlloc, $m)) {
            $minutes = min(240, max(30, ((int) $m[1]) * ((int) $m[2])));
        } elseif (preg_match('/(\d+)/', $rawAlloc, $m)) {
            $minutes = min(240, max(30, (int) $m[1]));
        }

        $rawGrade = strtoupper(trim((string) ($courseClass->schoolClass?->grade ?? $doc->grade ?? 'X')));
        $gradeLevel = match ($rawGrade) {
            '10', 'X' => 'X',
            '11', 'XI' => 'XI',
            '12', 'XII' => 'XII',
            default => 'X',
        };

        $rawSem = strtoupper(trim((string) ($semesterOverride ?: $doc->semester ?: '1')));
        $semester = in_array($rawSem, ['2', 'GENAP'], true) ? 'GENAP' : 'GANJIL';

        $asesmen = (array) ($core['asesmen'] ?? []);
        $lkpd = (array) ($attachment['lkpd'] ?? []);
        $lkpdLines = array_filter([
            ! empty($lkpd['judul']) ? (string) $lkpd['judul'] : null,
            ! empty($lkpd['tujuan']) ? 'Tujuan: '.(string) $lkpd['tujuan'] : null,
            ! empty($lkpd['alat_bahan']) ? 'Alat/Bahan: '.(string) $lkpd['alat_bahan'] : null,
            ! empty($lkpd['langkah']) && is_array($lkpd['langkah']) ? "Langkah:\n- ".implode("\n- ", $lkpd['langkah']) : null,
            ! empty($lkpd['studi_kasus']) ? 'Studi Kasus: '.(string) $lkpd['studi_kasus'] : null,
        ]);

        $dimensions = array_values(array_filter(array_map('strval', (array) ($doc->input_payload['target_dimensions'] ?? []))));
        if (empty($dimensions)) {
            $dimensions = ['Penalaran Kritis', 'Kemandirian'];
        }

        $plan = LessonPlan::create([
            'course_class_id' => $courseClass->id,
            'teacher_id' => $courseClass->teacher_id ?: $user->teacher?->id,
            'title' => mb_substr($title !== '' ? $title : 'Modul Ajar Terpadu', 0, 250),
            'meeting_number' => max(1, $meetingNumber),
            'time_allocation_minutes' => $minutes,
            'grade_level' => $gradeLevel,
            'semester' => $semester,
            'target_profile' => $dimensions,
            'learning_model' => mb_substr((string) ($info['model_pembelajaran'] ?? ($doc->input_payload['model_pembelajaran'] ?? 'Problem-Based Learning (PBL)')), 0, 100),
            'learning_methods' => ['Diskusi', 'Inquiry', 'Kolaborasi'],
            'media_and_resources' => (string) ($info['sarana'] ?? 'Buku Sumber & Portal LMS SIS-SMA1LE'),
            'learning_steps' => [
                'introduction' => ! empty($introParts) ? implode("\n", $introParts) : "Guru membuka pembelajaran dengan salam, doa, apersepsi, dan penyampaian tujuan terkait {$title}.",
                'core' => ! empty($coreParts) ? implode("\n\n", $coreParts) : "Peserta didik mengeksplorasi, mendiskusikan studi kasus, dan mempresentasikan pemahaman tentang {$title}.",
                'closing' => ! empty($closingParts) ? implode("\n", $closingParts) : 'Guru dan peserta didik menyimpulkan materi, melakukan refleksi bermakna, dan menutup pembelajaran.',
            ],
            'assessment_plan' => [
                'diagnostic' => $asesmen['diagnostik'] ?? 'Pertanyaan pemantik awal lisan.',
                'formative' => $asesmen['formatif'] ?? 'Observasi diskusi dan penilaian LKPD.',
                'summative' => $asesmen['sumatif'] ?? 'Tes pemahaman akhir dan rubrik presentasi.',
            ],
            'lkpd_content' => ! empty($lkpdLines) ? implode("\n\n", $lkpdLines) : null,
            'status' => 'DRAFT',
            'is_published' => false,
            'version' => 1,
        ]);

        if ($courseClass->subject_id) {
            $matchingTpIds = LearningObjective::where('subject_id', $courseClass->subject_id)
                ->where('is_active', true)
                ->orderBy('tp_code')
                ->limit(3)
                ->pluck('id')
                ->all();
            if (! empty($matchingTpIds)) {
                $plan->objectives()->syncWithoutDetaching($matchingTpIds);
            }
        }

        AuditLog::log('LESSON_PLAN_SYNCED_FROM_GENERATOR', 'LessonPlan', $plan->id, null, [
            'generator_doc_id' => $doc->id,
            'title' => $plan->title,
        ]);

        return $plan;
    }

    /**
     * Hasilkan HTML siap unduh Microsoft Word (.doc) untuk dokumen apapun.
     */
    public function renderWordDocumentHtml(CurriculumGeneratorDocument $document): string
    {
        $school = SchoolIdentity::current();
        $setting = KurnasSetting::where('is_active', true)->first();
        $kopDataUri = $this->resolveImageDataUri($school->header_image_path ?: ($setting?->kop_image ?? null));
        $logoDataUri = $this->resolveImageDataUri($school->logo_path ?: ($setting?->school_logo ?? 'images/logo-sma1.png'));

        $bodyHtml = view('perangkat_ajar.partials.document_sheet', [
            'document' => $document,
            'school' => $school,
            'setting' => $setting,
            'forWord' => true,
            'kopDataUri' => $kopDataUri,
            'logoDataUri' => $logoDataUri,
        ])->render();

        $title = e($document->title ?: $document->docTypeLabel());

        return <<<HTML
<html xmlns:o="urn:schemas-microsoft-com:office:office"
      xmlns:w="urn:schemas-microsoft-com:office:word"
      xmlns="http://www.w3.org/TR/REC-html40">
<head>
    <meta charset="utf-8">
    <title>{$title}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 18mm 18mm 18mm 20mm;
        }
        body {
            font-family: 'Times New Roman', Times, serif;
            font-size: 11pt;
            color: #111827;
            line-height: 1.45;
        }
        table {
            border-collapse: collapse;
            width: 100%;
        }
        .doc-table th, .doc-table td {
            border: 1px solid #000000;
            padding: 5px 7px;
            vertical-align: top;
            font-size: 10pt;
        }
        .doc-table th {
            background-color: #f1f5f9;
            font-weight: bold;
        }
        .section-banner {
            background-color: #e2e8f0;
            border: 1px solid #000000;
            padding: 4px 8px;
            font-weight: bold;
            text-transform: uppercase;
            margin-top: 12px;
            margin-bottom: 6px;
            font-size: 10.5pt;
        }
    </style>
</head>
<body>
{$bodyHtml}
</body>
</html>
HTML;
    }

    /**
     * Normalisasi parameter input dan tarik default akurat dari Master Data SIS-SMA1LE.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    protected function normalizeInput(
        string $docType,
        array $input,
        SchoolIdentity $school,
        ?Teacher $teacher,
        ?KurnasSetting $setting
    ): array {
        $activeYear = AcademicYear::where('is_active', true)->first();
        $defaultYear = $activeYear?->name ?? date('Y').'/'.((int) date('Y') + 1);
        $defaultSemester = (string) ($setting?->semester ?? $activeYear?->semester ?? '1');

        $subjectId = ! empty($input['subject_id']) ? (int) $input['subject_id'] : null;
        $subjectObj = $subjectId ? Subject::find($subjectId) : null;
        $subjectName = trim((string) ($input['subject_name'] ?? $subjectObj?->name ?? ''));
        if ($subjectName === '' && $docType !== 'kokurikuler') {
            $subjectName = 'Informatika';
        }

        $jenjang = trim((string) ($input['jenjang'] ?? 'SMA')) ?: 'SMA';
        $grade = trim((string) ($input['grade'] ?? 'X')) ?: 'X';
        $fase = trim((string) ($input['fase'] ?? $this->inferFaseFromGrade($grade, $jenjang)));
        $semester = trim((string) ($input['semester'] ?? $defaultSemester)) ?: '1';
        $academicYearName = trim((string) ($input['academic_year_name'] ?? $defaultYear)) ?: $defaultYear;

        $teacherName = trim((string) ($input['author_name'] ?? $teacher?->full_name ?? $teacher?->name ?? auth()->user()?->name ?? 'Guru Mata Pelajaran'));
        $teacherNip = trim((string) ($input['author_nip'] ?? $teacher?->nip ?? '-')) ?: '-';

        $headmasterName = trim((string) ($setting?->headmaster_name ?? $school->headmaster_name ?? 'Pian Sopian, S.Pd., M.M.Pd'));
        $headmasterNip = trim((string) ($setting?->headmaster_nip ?? $school->headmaster_nip ?? '198009132008011005'));

        $dimensions = array_values(array_filter(array_map('strval', (array) ($input['target_dimensions'] ?? []))));
        if (empty($dimensions)) {
            $dimensions = ['Penalaran Kritis', 'Kemandirian', 'Kolaborasi'];
        }

        $kesiswaanContextText = trim((string) ($input['kesiswaan_activities_text'] ?? ''));
        $selectedActivityNames = array_values(array_filter(array_map('strval', (array) ($input['kesiswaan_activity_names'] ?? []))));
        if (! empty($selectedActivityNames) && $kesiswaanContextText === '') {
            $kesiswaanContextText = implode(', ', $selectedActivityNames);
        }

        return array_merge($input, [
            'subject_id' => $subjectId,
            'subject_name' => $subjectName,
            'jenjang' => $jenjang,
            'grade' => $grade,
            'fase' => $fase,
            'semester' => $semester,
            'academic_year_id' => $activeYear?->id ?? $setting?->academic_year_id,
            'academic_year_name' => $academicYearName,
            'author_name' => $teacherName,
            'author_nip' => $teacherNip,
            'headmaster_name' => $headmasterName,
            'headmaster_nip' => $headmasterNip,
            'school_name' => $school->name ?: 'SMA Negeri 1 Lengkong',
            'school_address' => $school->address ?: 'Jl. Raya Lengkong Kec. Lengkong Kab. Sukabumi',
            'school_branch' => $school->branch_office ?: 'DINAS PENDIDIKAN PROVINSI JAWA BARAT',
            'report_place' => $setting?->report_place ?? ($school->district ? str_replace('Kecamatan ', '', $school->district) : 'Lengkong'),
            'target_dimensions' => $dimensions,
            'kesiswaan_activity_names' => $selectedActivityNames,
            'kesiswaan_activities_text' => $kesiswaanContextText,
        ]);
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    protected function buildCoverOutput(array $input, SchoolIdentity $school): array
    {
        $customTitle = trim((string) ($input['cover_custom_title'] ?? ''));
        $coverTitle = $customTitle !== '' ? $customTitle : trim((string) ($input['cover_title'] ?? 'PERANGKAT PEMBELAJARAN'));

        return [
            'judul' => mb_strtoupper($coverTitle),
            'sub_judul' => trim((string) ($input['cover_subtitle'] ?? 'KURIKULUM MERDEKA & DEEP LEARNING')),
            'dinas' => mb_strtoupper((string) ($input['school_branch'] ?? 'DINAS PENDIDIKAN PROVINSI JAWA BARAT')),
            'sekolah' => mb_strtoupper($school->name ?: 'SMA NEGERI 1 LENGKONG'),
            'alamat' => $school->address ?: 'Jl. Raya Lengkong Kec. Lengkong Kab. Sukabumi',
            'mapel' => $input['subject_name'] ?: '-',
            'kelas' => $input['grade'],
            'fase' => $input['fase'],
            'jenjang' => $input['jenjang'],
            'tahun' => $input['academic_year_name'],
            'penyusun' => $input['author_name'],
            'nip' => $input['author_nip'],
        ];
    }

    /**
     * Bangun prompt terstruktur berbasis Kurikulum Merdeka, Deep Learning, & Profil Lulusan 8 Dimensi.
     *
     * @param  array<string, mixed>  $in
     */
    protected function buildPromptForType(string $docType, array $in, SchoolIdentity $school): string
    {
        $dims = implode(', ', $in['target_dimensions']);
        $headerContext = <<<CTX
Anda adalah Pakar Pengembang Kurikulum SMA Indonesia (Kurikulum Merdeka Kemendikdasmen & Pendekatan Deep Learning).
Identitas Sekolah & Guru:
- Sekolah: {$school->name}
- Jenjang / Kelas / Fase: {$in['jenjang']} / Kelas {$in['grade']} / Fase {$in['fase']}
- Mata Pelajaran: {$in['subject_name']}
- Tahun Pelajaran / Semester: {$in['academic_year_name']} / Semester {$in['semester']}
- Guru Penyusun: {$in['author_name']} (NIP. {$in['author_nip']})
- Dimensi Profil Lulusan Fokus: {$dims}
- Capaian Pembelajaran (CP): {$this->cleanInputText($in['cp'] ?? '')}
- Tujuan Pembelajaran (TP): {$this->cleanInputText($in['tp'] ?? '')}
- Topik / Materi Pokok: {$this->cleanInputText($in['topic'] ?? '')}
{$this->formatGroundedPromptBlock($in, $docType)}

INSTRUKSI WAJIB:
Keluarkan HANYA objek JSON murni yang valid tanpa teks pengantar dan tanpa blok markdown. Semua isi wajib berbahasa Indonesia baku dan siap dicetak. DILARANG mengarang peraturan, kompetensi, atau materi yang tidak selaras dengan data regulasi/CP/TP terlampir.
CTX;

        return match ($docType) {
            'analisis_cp_tp' => $this->buildAnalisisCpTpPrompt($headerContext, $in),

            'prota' => $headerContext
                ."\n- Target Total JP Setahun: ".($in['total_jp'] ?? 72).' JP'
                ."\n- Pekan Efektif Setahun: ".($in['pekan_efektif'] ?? 36).' Pekan'
                ."\n\nSusun PROGRAM TAHUNAN (Prota) yang diturunkan LANGSUNG dari CP & TP terlampir dengan skema JSON persis:\n"
                .'{"identitas":{"mapel":"","kelas":"","fase":"","tahun":"","guru":"","cp_analisis":"Ringkasan analisis CP regulasi dan fokus Kelas '.$in['grade'].'"},"semester1":[{"no":1,"tujuan_pembelajaran":"","materi_pokok":"","alokasi_waktu":"8 JP","keterangan":""}],"semester2":[{"no":1,"tujuan_pembelajaran":"","materi_pokok":"","alokasi_waktu":"8 JP","keterangan":""}]}'
                ."\nPetakan TP Semester 1 dan Semester 2 sesuai hasil Analisis CP & TP secara operasional dan realistis untuk Kelas {$in['grade']}.",

            'promes' => $headerContext
                ."\n- Target JP per Pekan: ".($in['jp_per_pekan'] ?? 2).' JP'
                ."\n- Pekan Efektif Semester {$in['semester']}: ".($in['pekan_efektif'] ?? 18).' Pekan'
                ."\n\nSusun PROGRAM SEMESTER (Promes) Semester {$in['semester']} yang diturunkan LANGSUNG dari Prota / Analisis CP & TP dengan skema JSON persis:\n"
                .'{"identitas":{"mapel":"","kelas":"","fase":"","semester":"","tahun":"","guru":"","analisis_cp":"Fokus CP & TP semester ini"},"list":[{"no":1,"materi":"","alokasi":"6 JP","ket":"Bulan & Minggu ke-"}]}'
                ."\nRinci distribusi TP/materi beserta jadwal pekanan (Juli–Desember untuk Ganjil, Januari–Juni untuk Genap) persis selaras dengan Prota Semester {$in['semester']}.",

            'atp' => $headerContext
                ."\n- Pola Pengurutan Alur TP: ".($in['urutan_atp'] ?? 'Dari Prasyarat ke Kompleks (Konkret ke Abstrak)')
                ."\n\nSusun ALUR TUJUAN PEMBELAJARAN (ATP) yang diturunkan LANGSUNG dari Analisis CP & TP serta Prota/Promes. Skema JSON persis:\n"
                .'{"identitas":{"mapel":"","fase":"","kelas":"","tahun":"","guru":""},"list":[{"alur":"ATP 1","elemen":"Nama Elemen CP","cp_elemen":"Rumusan CP Elemen regulasi","tp":"Rumusan Tujuan Pembelajaran operasional","p3":"Dimensi Profil Lulusan","alokasi":"6 JP"}]}'
                ."\nSusun alur berurutan dari prasyarat ke tingkat lanjut sesuai elemen CP regulasi Kelas {$in['grade']}.",

            'modul_ajar' => $headerContext
                ."\n- Alokasi Waktu: ".($in['alokasi'] ?? '2 x 45 Menit (1 Pertemuan)')
                ."\n- Model Pembelajaran: ".($in['model_pembelajaran'] ?? 'PBL + Deep Learning')
                .(! empty($in['kompetensi_awal']) ? "\n- Kompetensi Awal Prasyarat: ".$this->cleanInputText($in['kompetensi_awal']) : '')
                .(! empty($in['sarana_media']) ? "\n- Sarana & Media: ".$this->cleanInputText($in['sarana_media']) : '')
                ."\n\nSusun MODUL AJAR / RPM DEEP LEARNING LENGKAP dengan skema JSON persis:\n"
                .'{"informasi_umum":{"penyusun":"","institusi":"","tahun":"","jenjang":"","kelas_fase":"","mapel":"","alokasi":"","kompetensi_awal":"","profil_lulusan":"Narasi 8 dimensi profil lulusan sesuai pilihan","sarana":"","target_peserta":"Peserta didik reguler / umum SMA","model_pembelajaran":""},'
                .'"komponen_inti":{"tujuan_pembelajaran":["..."],"iktp":["..."],"asesmen":{"diagnostik":"...","formatif":"...","sumatif":"..."},"pemahaman_bermakna":"...","pertanyaan_pemantik":["..."],"kegiatan_pembelajaran":[{"tahapan":"Pendahuluan (Mindful & Joyful)","deskripsi":"...","alokasi":"15 Menit"},{"tahapan":"Inti — Eksplorasi & Konstruktivisme","deskripsi":"...","alokasi":"30 Menit"},{"tahapan":"Inti — Kolaborasi & Inquiry Deep Learning","deskripsi":"...","alokasi":"30 Menit"},{"tahapan":"Penutup — Refleksi & Penguatan","deskripsi":"...","alokasi":"15 Menit"}],"refleksi_guru":"...","refleksi_siswa":"..."},'
                .'"lampiran":{"lkpd":{"judul":"","tujuan":"","alat_bahan":"","langkah":["..."],"studi_kasus":"...","pertanyaan":["..."],"kesimpulan":""},"kunci_penskoran":"...","rubrik_penilaian":[{"aspek":"","sangat_baik":"","baik":"","cukup":"","perlu_bimbingan":""}],"pengayaan_remedial":{"pengayaan":"","remedial":""},"bahan_bacaan":"...","media_pembelajaran":"...","glosarium":["Istilah: arti"],"daftar_pustaka":["..."]}}',

            'bahan_ajar' => $headerContext
                ."\n- Gaya Penyajian Bahan Ajar: ".($in['gaya_penyajian'] ?? 'Uraian Naratif + Studi Kasus Nyata')
                ."\n\nSusun BAHAN AJAR / MATERI PELAJARAN SMA yang mendalam dan mudah dipahami siswa dengan skema JSON persis:\n"
                .'{"judul":"Judul Bahan Ajar","identitas":{"mapel":"","kelas":"","fase":"","tahun":"","guru":""},"pendahuluan":"Pengantar kontekstual dan manfaat materi","peta_konsep":["Konsep utama 1","Konsep utama 2"],"uraian_materi":[{"sub_judul":"1. Subtopik","isi":"Penjelasan mendalam, contoh nyata, dan aplikasi"}],"rangkuman":"Intisari materi pembelajaran","latihan":["Soal latihan berpikir kritis 1","Soal 2","Soal 3"]}',

            'lkpd' => $headerContext
                ."\n- Alokasi Pengerjaan: ".($in['alokasi'] ?? '2 x 45 Menit')
                ."\n- Model Pembelajaran: ".($in['model_pembelajaran'] ?? 'CTL + Deep Learning')
                ."\n- Jenis Aktivitas LKPD: ".($in['jenis_aktivitas_lkpd'] ?? 'Studi Kasus & Diskusi Kelompok')
                ."\n\nSusun LEMBAR KERJA PESERTA DIDIK (LKPD) berbasis Deep Learning & CTL dengan skema JSON persis:\n"
                .'{"judul":"Judul Aktivitas LKPD","identitas":{"mapel":"","kelas":"","fase":"","alokasi":"2 x 45 Menit","tahun":"","guru":""},"petunjuk_belajar":["Langkah persiapan 1","..."],"deskripsi_materi":"Ringkasan konsep inti pendukung aktivitas","aktivitas_pembelajaran":{"awal":"Pertanyaan/pemantik aktivitas awal","inti":[{"judul_kegiatan":"Tahap 1: Observasi / Eksperimen","deskripsi":"Instruksi rinci kerja kelompok/individu"}],"refleksi_pembelajaran":"Panduan menyimpulkan makna belajar"},"tugas_pertanyaan":[{"jenis":"Analisis Kasus","soal":"..."},{"jenis":"Pemecahan Masalah","soal":"..."}],"refleksi_siswa":["Apa hal baru yang paling bermakna hari ini?","Bagian mana yang masih perlu diperdalam?"],"penilaian_guru":[{"aspek":"Pemahaman Konsep","teknik":"Penilaian Tertulis / Rubrik","keterkaitan":"Mengukur TP terkait"}]}',

            'program_asesmen' => $headerContext
                ."\n- Cakupan Program Asesmen: ".($in['cakupan_asesmen'] ?? 'Lengkap 1 Semester (Diagnostik, Formatif, Sumatif)')
                ."\n\nSusun PROGRAM ASESMEN PEMBELAJARAN berprinsip Deep Learning (Joyful, Meaningful, Mindful) dengan skema JSON persis:\n"
                .'{"identitas":{"jenjang":"","fase_kelas":"","mapel":"","semester":"","tahun":"","kurikulum":"Kurikulum Merdeka (Deep Learning)","guru":""},'
                .'"tujuan_prinsip":{"tujuan":"...","prinsip_joyful":"...","prinsip_meaningful":"...","prinsip_mindful":"..."},'
                .'"jenis_teknik":{"diagnostik":"...","formatif":"...","sumatif":"...","teknik":["Tes Tertulis","Observasi","Unjuk Kerja","Penugasan Proyek","Portofolio"],"instrumen":["Soal PG & Uraian","Rubrik Penilaian","Lembar Observasi"]},'
                .'"kktp_mekanisme":{"kktp":"Kriteria interval dan deskripsi ketercapaian","pengolahan_nilai":"Formula pengolahan nilai formatif-sumatif sesuai panduan PPA 2025"},'
                .'"pelaporan_tindak_lanjut":{"pelaporan":"Format rapor kuantitatif dan deskriptif","remedial":"...","pengayaan":"..."},'
                .'"tabel_program":[{"no":1,"materi":"Lingkup Materi 1","jenis":"Formatif / Sumatif","teknik":"Tes Tertulis / Proyek","instrumen":"Rubrik / Soal","waktu":"Minggu ke-"}]}',

            'kktp' => $headerContext
                ."\n- Pendekatan KKTP: ".($in['pendekatan_kktp'] ?? 'Interval Nilai 4 Skala')
                ."\n- Batas Minimal Tuntas (Kategori Baik): ≥ ".($in['batas_tuntas'] ?? 76)
                ."\n\nSusun DOKUMEN KRITERIA KETERCAPAIAN TUJUAN PEMBELAJARAN (KKTP) dengan skema JSON persis:\n"
                .'{"identitas":{"mapel":"","kelas_semester":"","fase":"","tahun":"","materi":"","tp":"","guru":""},'
                .'"deskripsi_umum":"...","kriteria_ketuntasan":"Pernyataan kualitatif kriteria tuntas","indikator_aspek":{"pengetahuan":"...","keterampilan":"...","sikap":"..."},'
                .'"interval_nilai":[{"level":"Sangat Baik","rentang":"91 - 100","deskripsi":"Tuntas dan sangat melampaui capaian, siap pengayaan"},{"level":"Baik","rentang":"76 - 90","deskripsi":"Tuntas dan mencapai seluruh indikator TP secara mandiri"},{"level":"Cukup","rentang":"60 - 75","deskripsi":"Cukup memahami namun memerlukan bimbingan di beberapa bagian"},{"level":"Perlu Bimbingan","rentang":"< 60","deskripsi":"Belum mencapai ketuntasan TP, wajib mengikuti remedial"}],'
                .'"teknik_pembuktian":["Tes Tertulis","Observasi Kinerja","Produk / Proyek","Refleksi Tertulis"],"tindak_lanjut":{"remedial":"...","pengayaan":"..."}}',

            'bank_soal' => $this->buildBankSoalPrompt($headerContext, $in),

            'kisi_kisi' => $headerContext."\n- Jumlah Soal Target: ".($in['jumlah_soal'] ?? 10)
                ."\n\nSusun KISI-KISI PENULISAN SOAL SMA resmi (".($in['jumlah_soal'] ?? 10)." baris) dengan skema JSON persis:\n"
                .'{"identitas":{"mapel":"","kelas":"","fase":"","semester":"","jumlah_soal":"","topik":"","tahun":"","guru":""},'
                .'"tabel":[{"no":1,"kd_tp":"Rumusan TP","materi":"Subtopik materi","indikator":"Disajikan konteks..., peserta didik dapat...","level":"L1 / L2 / L3","bentuk":"Pilihan Ganda / Uraian","no_soal":"1"}]}',

            'kartu_soal' => $this->buildKartuSoalPrompt($headerContext, $in),

            'kokurikuler' => $this->buildKokurikulerPrompt($in, $school, $dims),

            default => $headerContext,
        };
    }

    /**
     * @param  array<string, mixed>  $in
     */
    protected function buildBankSoalPrompt(string $headerContext, array $in): string
    {
        $sections = (array) ($in['composition'] ?? [['type' => 'Pilihan Ganda', 'count' => 5], ['type' => 'Uraian / Essay', 'count' => 2]]);
        $compLines = [];
        foreach ($sections as $idx => $sec) {
            $t = $sec['type'] ?? 'Pilihan Ganda';
            $c = max(1, (int) ($sec['count'] ?? 5));
            $compLines[] = 'Bagian '.($idx + 1).": {$t} sebanyak {$c} butir";
        }
        $compStr = implode('; ', $compLines);
        $taksonomi = $in['taksonomi'] ?? 'C4 - Menganalisis';
        $karakter = $in['karakter'] ?? 'HOTS';
        $pgCount = (int) ($in['pg_options_count'] ?? 4);

        return $headerContext."\nParameter Soal:\n- Komposisi Soal: {$compStr}\n- Taksonomi Bloom: {$taksonomi}\n- Karakter Soal: {$karakter}\n- Jumlah Opsi PG: {$pgCount} Opsi"
            ."\n\nSusun PAKET LENGKAP BANK SOAL, KISI-KISI, KUNCI PEMBAHASAN, DAN KARTU SOAL RESMI KEMENDIKDASMEN dalam satu skema JSON persis:\n"
            .'{"identitas":{"mapel":"","fase":"","kelas":"","tahun":"","penyusun":"","taksonomi":"","karakter":""},'
            .'"kisi_kisi":[{"no":1,"tp":"...","materi":"...","indikator":"Disajikan stimulus..., siswa mampu...","level":"L2/L3","bentuk":"Pilihan Ganda","no_soal":"1"}],'
            .'"petunjuk_umum":["Berdoalah sebelum mengerjakan soal.","Bacalah setiap stimulus dengan saksama."],'
            .'"parts":[{"jenis":"Pilihan Ganda","instruksi":"Pilihlah satu jawaban yang paling benar!","soal":[{"nomor":1,"stimulus":"Teks/kasus singkat jika HOTS","pertanyaan":"...","opsi":["A. ...","B. ..."],"kunci":"A","pembahasan":"Penjelasan logis kunci jawaban","level":"L3","indikator":"...","bentuk":"Pilihan Ganda"}]}],'
            .'"kartu_soal":[{"no_soal":"1","elemen_cp":"Nama Elemen CP","cp_tp":"Rumusan TP terkait","materi":"...","indikator":"...","level":"L3","bentuk":"Pilihan Ganda","stimulus":"Stimulus soal jika ada","uraian_soal":"Rumusan butir soal lengkap","opsi":["A. ...","B. ..."],"kunci":"A","pembahasan":"Pedoman penskoran / penjelasan kunci","skor_maks":2,"sumber_materi":"Analisis CP/TP & Modul Ajar"}]}'
            ."\nPastikan jumlah butir soal per bagian PERSIS sesuai Komposisi Soal yang diminta, Pilihan Ganda memuat {$pgCount} opsi jawaban, dan setiap soal terpetakan ke Kartu Soal lengkap.";
    }

    /**
     * @param  array<string, mixed>  $in
     */
    protected function buildKokurikulerPrompt(array $in, SchoolIdentity $school, string $dims): string
    {
        $model = ($in['model_kokurikuler'] ?? 'Gerakan 7KAIH') === 'Cara Lainnya'
            ? trim((string) ($in['custom_model'] ?? 'Model Pembiasaan Kokurikuler'))
            : ($in['model_kokurikuler'] ?? 'Gerakan 7KAIH');

        $kegiatanKesiswaan = $in['kesiswaan_activities_text'] ?: 'Program Pembiasaan Siswa SMA Negeri 1 Lengkong';

        return <<<PROMPT
Anda adalah Pengembang Kurikulum & Pembina Kesiswaan SMA Profesional (Kurikulum Merdeka Kemendikdasmen 2025).
Susun DOKUMEN KEGIATAN KOKURIKULER lengkap dan terintegrasi langsung dengan kegiatan nyata Kesiswaan di sekolah:
- Institusi / Sekolah: {$school->name}
- Penyusun: {$in['author_name']} (NIP. {$in['author_nip']})
- Jenjang / Kelas / Fase: {$in['jenjang']} / Kelas {$in['grade']} / Fase {$in['fase']}
- Tahun Pelajaran / Semester: {$in['academic_year_name']} / Semester {$in['semester']}
- Model Kokurikuler: {$model}
- Kegiatan Kesiswaan Terpilih (Data Riil Sekolah): {$kegiatanKesiswaan}
- Keterkaitan Mata Pelajaran: {$this->cleanInputText($in['related_subjects'] ?? $in['subject_name'] ?? 'Lintas Mata Pelajaran')}
- Tema Kegiatan: {$this->cleanInputText($in['theme'] ?? 'Pembinaan Karakter & Kebiasaan Hebat')}
- Topik Spesifik: {$this->cleanInputText($in['topic'] ?? 'Aktualisasi Karakter Siswa SMA')}
- Profil Lulusan Sasaran (8 Dimensi): {$dims}

Integrasikan pendekatan Deep Learning (Mindful, Meaningful, Joyful), Contextual Teaching & Learning (CTL), dan nilai kepedulian/keteladanan.
Keluarkan HANYA JSON valid tanpa markdown dengan skema persis:
{"informasi_umum":{"nama_kegiatan":"","penyusun":"","institusi":"","tahun":"","jenjang":"","kelas_fase":"","waktu":"Dilaksanakan terstruktur di luar jam intrakurikuler","keterkaitan_mapel":"","model_kokurikuler":"","sumber_kesiswaan":"","profil_lulusan":"","tema_cinta":"Nilai keteladanan & kepedulian","nilai_karakter":"","target_peserta":"","sarana":""},
"deskripsi":{"latar_belakang":"","keterkaitan_pembelajaran":"","relevansi_kehidupan":""},
"tujuan":["Tujuan 1 (Sikap/Nilai)","Tujuan 2 (Keterampilan Kolaboratif)","Tujuan 3 (Deep Learning)"],
"capaian":["Capaian perilaku nyata 1","Capaian sikap terukur 2"],
"bentuk_kegiatan":"Uraian operasional bentuk dan metode kegiatan di lingkungan SMA...",
"alur_kegiatan":[{"tahap":"Persiapan (Orientasi Nilai)","deskripsi":"...","waktu":"..."},{"tahap":"Pelaksanaan (Aksi Nyata)","deskripsi":"...","waktu":"..."},{"tahap":"Refleksi (Deep Thinking)","deskripsi":"...","waktu":"..."},{"tahap":"Tindak Lanjut (Pembiasaan)","deskripsi":"...","waktu":"..."}],
"asesmen":["Observasi Sikap & Keaktifan","Jurnal Refleksi Siswa","Penilaian Teman Sejawat / Produk"],
"indikator_keberhasilan":["Indikator terukur 1","Indikator terukur 2"],
"refleksi":{"siswa":["Pertanyaan refleksi siswa 1","Pertanyaan refleksi siswa 2"],"guru":["Pertanyaan refleksi pendidik/pembina 1","Pertanyaan refleksi pendidik/pembina 2"]},
"tindak_lanjut_dok":"Penjelasan pendokumentasian portofolio & pelaporan pada Rapor Kokurikuler...",
"daftar_pustaka":["Kemendikdasmen. 2025. Panduan Pembelajaran dan Asesmen serta Kokurikuler Jenjang SMA."]}
PROMPT;
    }

    /**
     * Ekstrak array JSON dari output teks Gemini.
     *
     * @return array<string, mixed>|null
     */
    protected function extractJsonFromAiResponse(string $raw): ?array
    {
        $trimmed = trim($raw);
        if (str_starts_with($trimmed, '```')) {
            $trimmed = preg_replace('/^```(?:json)?\s*|\s*```$/m', '', $trimmed) ?? $trimmed;
        }

        $decoded = json_decode(trim($trimmed), true);
        if (is_array($decoded)) {
            return array_is_list($decoded) && isset($decoded[0]) && is_array($decoded[0]) ? $decoded[0] : $decoded;
        }

        if (preg_match('/\{.*\}/s', $trimmed, $m)) {
            $decoded = json_decode($m[0], true);
            if (is_array($decoded)) {
                return array_is_list($decoded) && isset($decoded[0]) && is_array($decoded[0]) ? $decoded[0] : $decoded;
            }
        }

        return null;
    }

    /**
     * Validasi minimum struktur JSON per jenis dokumen.
     *
     * @param  array<string, mixed>  $data
     */
    protected function hasValidStructure(string $docType, array $data): bool
    {
        return match ($docType) {
            'analisis_cp_tp' => ! empty($data['elemen_cp']) && ! empty($data['daftar_tp']),
            'prota' => ! empty($data['semester1']) || ! empty($data['semester2']),
            'promes' => ! empty($data['list']),
            'atp' => ! empty($data['list']),
            'modul_ajar' => ! empty($data['informasi_umum']) && ! empty($data['komponen_inti']),
            'bahan_ajar' => ! empty($data['uraian_materi']),
            'lkpd' => ! empty($data['aktivitas_pembelajaran']) || ! empty($data['tugas_pertanyaan']),
            'program_asesmen' => ! empty($data['tujuan_prinsip']) && ! empty($data['tabel_program']),
            'kktp' => ! empty($data['interval_nilai']),
            'bank_soal' => ! empty($data['parts']),
            'kisi_kisi' => ! empty($data['tabel']),
            'kartu_soal' => ! empty($data['kartu']),
            'kokurikuler' => ! empty($data['informasi_umum']) && ! empty($data['alur_kegiatan']),
            default => true,
        };
    }

    /**
     * Lengkapi identitas dokumen AI dengan Master Data SIS-SMA1LE agar selalu akurat.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $in
     * @return array<string, mixed>
     */
    protected function mergeWithIdentityDefaults(string $docType, array $data, array $in, SchoolIdentity $school): array
    {
        $schoolName = $school->name ?: 'SMA Negeri 1 Lengkong';

        if (isset($data['identitas']) && is_array($data['identitas'])) {
            $data['identitas']['mapel'] = $in['subject_name'] ?: ($data['identitas']['mapel'] ?? '-');
            $data['identitas']['kelas'] = $in['grade'];
            $data['identitas']['fase'] = $in['fase'];
            $data['identitas']['tahun'] = $in['academic_year_name'];
            $data['identitas']['guru'] = $in['author_name'];
            $data['identitas']['penyusun'] = $in['author_name'];
            $data['identitas']['semester'] = $in['semester'];
        }

        if ($docType === 'modul_ajar' && isset($data['informasi_umum']) && is_array($data['informasi_umum'])) {
            $data['informasi_umum']['penyusun'] = $in['author_name'];
            $data['informasi_umum']['institusi'] = $schoolName;
            $data['informasi_umum']['tahun'] = $in['academic_year_name'];
            $data['informasi_umum']['jenjang'] = $in['jenjang'];
            $data['informasi_umum']['kelas_fase'] = "Kelas {$in['grade']} / Fase {$in['fase']}";
            $data['informasi_umum']['mapel'] = $in['subject_name'];
        }

        if ($docType === 'kokurikuler' && isset($data['informasi_umum']) && is_array($data['informasi_umum'])) {
            $data['informasi_umum']['penyusun'] = $in['author_name'];
            $data['informasi_umum']['institusi'] = $schoolName;
            $data['informasi_umum']['tahun'] = $in['academic_year_name'];
            $data['informasi_umum']['jenjang'] = $in['jenjang'];
            $data['informasi_umum']['kelas_fase'] = "Kelas {$in['grade']} / Fase {$in['fase']}";
            if (! empty($in['kesiswaan_activities_text'])) {
                $data['informasi_umum']['sumber_kesiswaan'] = $in['kesiswaan_activities_text'];
            }
        }

        return $data;
    }

    /**
     * Fallback terstruktur akurat jika koneksi AI eksternal sedang nonaktif atau mode offline/test.
     *
     * @param  array<string, mixed>  $in
     * @return array<string, mixed>
     */
    protected function buildFallbackForType(string $docType, array $in, SchoolIdentity $school): array
    {
        $mapel = $in['subject_name'] ?: 'Mata Pelajaran';
        $topic = trim((string) ($in['topic'] ?? '')) ?: "Materi Esensial {$mapel}";
        $tp = trim((string) ($in['tp'] ?? '')) ?: "Peserta didik mampu menganalisis dan menerapkan konsep {$topic} secara mendalam dan kontekstual.";
        $cp = trim((string) ($in['cp'] ?? '')) ?: "Pada akhir Fase {$in['fase']}, peserta didik memiliki pemahaman utuh dan keterampilan bernalar kritis terkait {$mapel}.";
        $dimsStr = implode(', ', $in['target_dimensions']);
        $schoolName = $school->name ?: 'SMA Negeri 1 Lengkong';

        return match ($docType) {
            'analisis_cp_tp' => $this->buildAnalisisCpTpFallback($in, $mapel),

            'prota' => $this->buildProtaFallback($in, $mapel, $topic, $tp, $cp),

            'promes' => $this->buildPromesFallback($in, $mapel, $topic, $tp, $cp),

            'atp' => $this->buildAtpFallback($in, $mapel, $topic, $tp, $cp, $dimsStr),

            'modul_ajar' => $this->buildModulAjarFallback($in, $mapel, $topic, $tp, $cp, $dimsStr, $schoolName),

            'bahan_ajar' => $this->buildBahanAjarFallback($in, $mapel, $topic, $tp, $dimsStr, $schoolName),

            'lkpd' => [
                'judul' => 'Lembar Kerja ('.trim((string) ($in['jenis_aktivitas_lkpd'] ?? 'Studi Kasus & Diskusi Kelompok'))."): {$topic}",
                'identitas' => [
                    'mapel' => $mapel,
                    'kelas' => $in['grade'],
                    'fase' => $in['fase'],
                    'alokasi' => trim((string) ($in['alokasi'] ?? '2 x 45 Menit')),
                    'tahun' => $in['academic_year_name'],
                    'guru' => $in['author_name'],
                ],
                'petunjuk_belajar' => [
                    'Awali kegiatan dengan berdoa dan membaca tujuan pembelajaran secara cermat.',
                    'Diskusikan setiap pertanyaan dalam kelompok secara aktif dan saling menghargai pendapat.',
                    'Tuliskan jawaban berdasarkan analisis sumber belajar yang sahih.',
                ],
                'deskripsi_materi' => "Materi {$topic} berorientasi pada ketercapaian tujuan: {$tp}",
                'aktivitas_pembelajaran' => [
                    'awal' => "Amati fenomena atau permasalahan nyata mengenai {$topic} melalui pendekatan ".trim((string) ($in['model_pembelajaran'] ?? 'CTL + Deep Learning')).'.',
                    'inti' => [
                        ['judul_kegiatan' => 'Aktivitas 1: '.trim((string) ($in['jenis_aktivitas_lkpd'] ?? 'Identifikasi Masalah & Pengumpulan Data')), 'deskripsi' => "Catat fakta penting dan hubungkan dengan konsep inti {$topic}."],
                        ['judul_kegiatan' => 'Aktivitas 2: Analisis Solusi Berkelompok', 'deskripsi' => "Susun alternatif solusi beserta argumentasi berbasis konsep {$mapel}."],
                    ],
                    'refleksi_pembelajaran' => "Rumuskan kesimpulan utama mengenai pentingnya memahami {$topic} dengan tepat.",
                ],
                'tugas_pertanyaan' => [
                    ['jenis' => 'Pemahaman Konsep', 'soal' => "Uraikan hubungan antara elemen kunci pada topik {$topic}!"],
                    ['jenis' => 'Analisis HOTS', 'soal' => "Bagaimana strategi penyelesaian terbaik apabila ditemukan permasalahan terkait {$topic} di sekolah?"],
                ],
                'refleksi_siswa' => [
                    'Hal baru apa yang berhasil saya kuasai hari ini?',
                    'Bagian mana dari kegiatan ini yang paling menantang dan menarik?',
                ],
                'penilaian_guru' => [
                    ['aspek' => 'Ketepatan Analisis & Konsep', 'teknik' => 'Penilaian Kinerja & Tertulis', 'keterkaitan' => $tp],
                    ['aspek' => 'Kerja Sama & Tanggung Jawab', 'teknik' => 'Observasi Guru', 'keterkaitan' => $dimsStr],
                ],
            ],

            'program_asesmen' => [
                'identitas' => [
                    'jenjang' => $in['jenjang'],
                    'fase_kelas' => "Fase {$in['fase']} / Kelas {$in['grade']}",
                    'mapel' => $mapel,
                    'semester' => $in['semester'],
                    'tahun' => $in['academic_year_name'],
                    'kurikulum' => 'Kurikulum Merdeka (Deep Learning) — '.trim((string) ($in['cakupan_asesmen'] ?? 'Lengkap 1 Semester')),
                    'guru' => $in['author_name'],
                ],
                'tujuan_prinsip' => [
                    'tujuan' => "Memantau progres belajar, memberi umpan balik konstruktif, dan mengukur ketercapaian kompetensi {$mapel} Fase {$in['fase']}.",
                    'prinsip_joyful' => 'Asesmen dirancang tidak menegangkan, memberi ruang kreativitas, dan menumbuhkan motivasi intrinsik siswa.',
                    'prinsip_meaningful' => 'Instrumen asesmen menguji penerapan nyata dan pemahaman mendalam alih-alih hafalan semata.',
                    'prinsip_mindful' => 'Menumbuhkan kesadaran diri siswa terhadap capaian serta area perbaikan belajarnya secara reflektif.',
                ],
                'jenis_teknik' => [
                    'diagnostik' => "Asesmen awal kognitif dan non-kognitif sebelum memulai unit {$topic}.",
                    'formatif' => 'Penilaian proses harian selama KBM (observasi, kuis, LKPD, presentasi, dan umpan balik).',
                    'sumatif' => 'Asesmen akhir lingkup materi, tengah/akhir semester sebagai bahan pengolahan nilai rapor.',
                    'teknik' => ['Tes Tertulis', 'Tes Lisan', 'Penugasan Proyek', 'Unjuk Kerja / Praktik', 'Observasi Sikap', 'Portofolio Karya'],
                    'instrumen' => ['Soal Pilihan Ganda & Uraian HOTS', 'Rubrik Penilaian Kinerja', 'Lembar Ceklist & Catatan Anekdot', 'Jurnal Refleksi Siswa'],
                ],
                'kktp_mekanisme' => [
                    'kktp' => 'Ketuntasan ditentukan melalui deskripsi kriteria atau interval nilai (0–59 Perlu Bimbingan, 60–75 Cukup, 76–90 Baik, 91–100 Sangat Baik).',
                    'pengolahan_nilai' => 'Nilai akhir rapor dihitung secara proporsional dari seluruh asesmen sumatif lingkup materi serta asesmen akhir semester sesuai panduan e-Rapor SMA 2025.',
                ],
                'pelaporan_tindak_lanjut' => [
                    'pelaporan' => 'Dilaporkan melalui Rapor Kurnas dalam bentuk nilai kuantitatif (0–100) disertai deskripsi capaian TP optimal dan TP yang perlu peningkatan.',
                    'remedial' => 'Pemberian bimbingan ulang terfokus dan asesmen ulang bagi peserta didik yang belum mencapai KKTP.',
                    'pengayaan' => 'Pemberian tantangan eksplorasi proyek dan literasi tingkat lanjut bagi peserta didik di atas ketuntasan.',
                ],
                'tabel_program' => [
                    ['no' => 1, 'materi' => "Asesmen Awal Kesiapan {$mapel}", 'jenis' => 'Diagnostik', 'teknik' => 'Tes Lisan / Kuis Cepat', 'instrumen' => 'Daftar Pertanyaan Pemantik', 'waktu' => 'Awal Unit'],
                    ['no' => 2, 'materi' => $topic, 'jenis' => 'Formatif', 'teknik' => 'Observasi & LKPD', 'instrumen' => 'Rubrik Kinerja 4 Skala', 'waktu' => 'Saat Proses KBM'],
                    ['no' => 3, 'materi' => "Sumatif Lingkup Materi: {$topic}", 'jenis' => 'Sumatif', 'teknik' => 'Tes Tertulis / CBT / Proyek', 'instrumen' => 'Naskah Soal & Kisi-Kisi', 'waktu' => 'Akhir Lingkup Materi'],
                    ['no' => 4, 'materi' => "Asesmen Sumatif Akhir Semester {$in['semester']}", 'jenis' => 'Sumatif', 'teknik' => 'Ujian CBT Terpadu', 'instrumen' => 'Bank Soal & Rubrik', 'waktu' => 'Akhir Semester'],
                ],
            ],

            'kktp' => $this->buildKktpFallback($in, $mapel, $topic, $tp, $dimsStr),

            'bank_soal' => $this->buildBankSoalFallback($in, $mapel, $topic, $tp),

            'kisi_kisi' => $this->buildKisiKisiFallback($in, $mapel, $topic, $tp),

            'kartu_soal' => $this->buildKartuSoalFallback($in, $mapel, $topic, $tp),

            'kokurikuler' => $this->buildKokurikulerFallback($in, $schoolName, $dimsStr),

            default => [],
        };
    }

    /**
     * Kumpulkan konteks tervalidasi dari dokumen hulu (Analisis CP-TP -> Prota -> Promes -> ATP -> Bank Soal -> DB Soal) agar bebas karangan.
     *
     * @param  array<string, mixed>  $in
     * @return array<string, mixed>
     */
    protected function resolveUpstreamGrounding(array $in, ?User $user, string $targetDocType): array
    {
        $sourceId = ! empty($in['source_document_id']) ? (int) $in['source_document_id'] : null;
        $chainDocIds = array_values(array_filter(array_map('intval', (array) ($in['chain_docs'] ?? []))));
        if ($sourceId) {
            array_unshift($chainDocIds, $sourceId);
        }

        $chainDocs = [];
        $visited = [];
        foreach (array_unique($chainDocIds) as $id) {
            $cursor = CurriculumGeneratorDocument::find($id);
            $hops = 0;
            while ($cursor && ! in_array($cursor->id, $visited, true) && $hops < 8) {
                $visited[] = $cursor->id;
                if ($user && $cursor->user_id !== $user->id && ! $user->hasAnyRole(['super_admin', 'admin', 'kepala_sekolah', 'wakasek_kurikulum', 'kurikulum'])) {
                    break;
                }
                $chainDocs[$cursor->doc_type] ??= $cursor;
                $parentId = ! empty($cursor->input_payload['source_document_id']) ? (int) $cursor->input_payload['source_document_id'] : 0;
                $cursor = $parentId > 0 ? CurriculumGeneratorDocument::find($parentId) : null;
                $hops++;
            }
        }

        $grounded = [
            'regulasi' => '',
            'elemen_cp' => [],
            'tp_list' => [],
            'prota_rows' => [],
            'promes_rows' => [],
            'atp_rows' => [],
            'kisi_kisi_rows' => [],
            'questions' => [],
        ];

        $analisisDoc = $chainDocs['analisis_cp_tp'] ?? null;
        if ($analisisDoc instanceof CurriculumGeneratorDocument) {
            $out = (array) ($analisisDoc->output_payload ?? []);
            $grounded['regulasi'] = (string) ($out['identitas']['dasar_hukum'] ?? $analisisDoc->input_payload['source_file_name'] ?? $analisisDoc->title);
            $grounded['elemen_cp'] = (array) ($out['elemen_cp'] ?? []);
            $grounded['tp_list'] = (array) ($out['daftar_tp'] ?? []);

            if (empty($in['cp']) && ! empty($grounded['elemen_cp'])) {
                $cpSummary = collect($grounded['elemen_cp'])
                    ->map(fn ($e): string => ($e['elemen'] ?? 'Elemen').': '.($e['cp_regulasi'] ?? ''))
                    ->filter()
                    ->implode(' | ');
                $in['cp'] = Str::limit($cpSummary, 3200);
            }

            if (empty($in['tp']) && ! empty($grounded['tp_list'])) {
                $tpSummary = collect($grounded['tp_list'])
                    ->take(6)
                    ->map(fn ($t): string => '['.($t['kode_tp'] ?? 'TP').'] '.($t['tujuan_pembelajaran'] ?? ''))
                    ->filter()
                    ->implode("\n");
                $in['tp'] = Str::limit($tpSummary, 3200);
            }

            if (empty($in['topic']) && ! empty($grounded['tp_list'])) {
                $topics = collect($grounded['tp_list'])
                    ->pluck('materi_inti')
                    ->filter()
                    ->unique()
                    ->take(4)
                    ->implode(', ');
                if ($topics !== '') {
                    $in['topic'] = Str::limit($topics, 450);
                }
            }
        }

        if (isset($chainDocs['prota'])) {
            $pOut = (array) ($chainDocs['prota']->output_payload ?? []);
            $grounded['prota_rows'] = array_merge((array) ($pOut['semester1'] ?? []), (array) ($pOut['semester2'] ?? []));
        }
        if (isset($chainDocs['promes'])) {
            $grounded['promes_rows'] = (array) ($chainDocs['promes']->output_payload['list'] ?? []);
        }
        if (isset($chainDocs['atp'])) {
            $grounded['atp_rows'] = (array) ($chainDocs['atp']->output_payload['list'] ?? []);
        }
        if (isset($chainDocs['kisi_kisi'])) {
            $grounded['kisi_kisi_rows'] = (array) ($chainDocs['kisi_kisi']->output_payload['tabel'] ?? []);
        }

        $bankDoc = $chainDocs['bank_soal'] ?? null;
        if ($bankDoc instanceof CurriculumGeneratorDocument) {
            $bOut = (array) ($bankDoc->output_payload ?? []);
            if (empty($grounded['kisi_kisi_rows']) && ! empty($bOut['kisi_kisi'])) {
                $grounded['kisi_kisi_rows'] = (array) $bOut['kisi_kisi'];
            }
            $flat = [];
            foreach ((array) ($bOut['parts'] ?? []) as $part) {
                if (! is_array($part)) {
                    continue;
                }
                $jenis = (string) ($part['jenis'] ?? 'Pilihan Ganda');
                foreach ((array) ($part['soal'] ?? []) as $s) {
                    if (! is_array($s)) {
                        continue;
                    }
                    $flat[] = array_merge($s, ['jenis' => $s['bentuk'] ?? $jenis]);
                }
            }
            $grounded['questions'] = $flat;
        }

        if (in_array($targetDocType, ['kartu_soal', 'bank_soal'], true) && empty($grounded['questions']) && ! empty($in['use_question_bank_db']) && ! empty($in['subject_id'])) {
            $dbQuestions = QuestionBank::with('learningObjective')
                ->where('subject_id', (int) $in['subject_id'])
                ->where('is_active', true)
                ->when(! empty($in['grade']), fn ($q) => $q->where('grade_level', $this->gradeToRoman((string) $in['grade'])))
                ->orderBy('id')
                ->limit(max(5, min(30, (int) ($in['jumlah_soal'] ?? 15))))
                ->get();

            foreach ($dbQuestions as $idx => $qb) {
                $opts = [];
                if (is_array($qb->options)) {
                    foreach ($qb->options as $k => $v) {
                        $opts[] = "{$k}. {$v}";
                    }
                }
                $grounded['questions'][] = [
                    'nomor' => $idx + 1,
                    'jenis' => $qb->question_type === 'essay' ? 'Uraian / Essay' : 'Pilihan Ganda',
                    'materi' => $qb->topic ?: ($in['topic'] ?? $in['subject_name']),
                    'tp' => $qb->learningObjective ? "[{$qb->learningObjective->tp_code}] {$qb->learningObjective->description}" : ($in['tp'] ?? ''),
                    'indikator' => $qb->indicator ?: "Menyelesaikan soal terkait {$qb->topic}",
                    'level' => $qb->cognitive_level ?: 'L2',
                    'stimulus' => $qb->stimulus ?? '',
                    'pertanyaan' => $qb->question_text,
                    'opsi' => $opts,
                    'kunci' => $qb->correct_answer ?: '-',
                    'pembahasan' => $qb->explanation ?: 'Mengacu kunci jawaban standar mata pelajaran.',
                    'skor_maks' => $qb->score_weight ?: ($qb->question_type === 'essay' ? 10 : 2),
                ];
            }
        }

        $in['_grounded'] = $grounded;

        return $in;
    }

    /**
     * Bangun blok konteks regulasi & dokumen hulu untuk disuntikkan ke prompt AI.
     *
     * @param  array<string, mixed>  $in
     */
    protected function formatGroundedPromptBlock(array $in, string $docType): string
    {
        $g = (array) ($in['_grounded'] ?? []);
        $lines = [];

        if (! empty($g['regulasi'])) {
            $lines[] = '- Dasar Regulasi (Analisis CP & TP): '.$g['regulasi'];
        }

        if (! empty($g['elemen_cp']) && in_array($docType, ['prota', 'promes', 'atp', 'modul_ajar', 'program_asesmen', 'kisi_kisi', 'kartu_soal'], true)) {
            $elText = collect($g['elemen_cp'])
                ->take(6)
                ->map(fn ($e): string => '  * '.($e['elemen'] ?? 'Elemen').': '.Str::limit((string) ($e['cp_regulasi'] ?? ''), 260))
                ->implode("\n");
            $lines[] = "Rujukan Elemen CP Resmi:\n{$elText}";
        }

        if (! empty($g['tp_list']) && in_array($docType, ['prota', 'promes', 'atp', 'modul_ajar', 'bahan_ajar', 'lkpd', 'program_asesmen', 'kktp', 'bank_soal', 'kisi_kisi', 'kartu_soal'], true)) {
            $tpText = collect($g['tp_list'])
                ->take(10)
                ->map(fn ($t): string => '  * '.($t['kode_tp'] ?? 'TP').' (Smt '.($t['semester'] ?? '1').', '.($t['alokasi_jp'] ?? '6 JP').' | Materi: '.($t['materi_inti'] ?? '-').'): '.($t['tujuan_pembelajaran'] ?? ''))
                ->implode("\n");
            $lines[] = "Daftar TP Tervalidasi untuk Kelas {$in['grade']} (WAJIB DIPAKAI LANGSUNG):\n{$tpText}";
        }

        if (! empty($g['kisi_kisi_rows']) && in_array($docType, ['bank_soal', 'kartu_soal'], true)) {
            $kkText = collect($g['kisi_kisi_rows'])
                ->take(12)
                ->map(fn ($k): string => '  * Soal '.($k['no_soal'] ?? $k['no'] ?? '-').' ['.($k['level'] ?? 'L2').' | '.($k['bentuk'] ?? 'PG').']: '.($k['indikator'] ?? ''))
                ->implode("\n");
            $lines[] = "Rujukan Indikator Kisi-Kisi:\n{$kkText}";
        }

        return empty($lines) ? '' : "\nDATA RUJUKAN TERVALIDASI (SUMBER NYATA, BUKAN KARANGAN):\n".implode("\n", $lines);
    }

    /**
     * @param  array<string, mixed>  $in
     */
    protected function buildAnalisisCpTpPrompt(string $headerContext, array $in): string
    {
        $sourceLabel = trim((string) ($in['source_file_name'] ?? 'Teks Regulasi Resmi'));
        $excerpt = trim((string) ($in['regulation_excerpt'] ?? ($in['regulation_text'] ?? '')));
        if ($excerpt === '' && ! empty($in['cp'])) {
            $excerpt = (string) $in['cp'];
        }
        $clippedExcerpt = Str::limit($excerpt, 22000);

        return $headerContext."\nSumber Dokumen Regulasi Terlampir: {$sourceLabel}"
            .($clippedExcerpt !== '' ? "\n\nKUTIPAN ISI DOKUMEN REGULASI:\n\"\"\"\n{$clippedExcerpt}\n\"\"\"\n" : "\n\nDokumen PDF regulasi dilampirkan secara multimodal. Ekstrak bagian resmi untuk mata pelajaran {$in['subject_name']} Fase {$in['fase']}.\n")
            ."\nTUGAS KHUSUS ANALISIS CP & TP KEMENDIKDASMEN (WAJIB AKURAT, BUKAN KARANGAN):\n"
            ."1. Identifikasi Dasar Hukum / Nomor Keputusan BSKAP / Permendikdasmen persis dari dokumen.\n"
            ."2. Ekstrak Elemen & Rumusan Capaian Pembelajaran (CP) resmi untuk {$in['subject_name']} Fase {$in['fase']} sesuai kutipan dokumen.\n"
            ."3. Turunkan menjadi 6–8 butir Tujuan Pembelajaran (TP) operasional yang DISESUAIKAN SPESIFIK UNTUK KELAS {$in['grade']} (pisahkan porsi bertahap apabila Fase F mencakup Kelas XI dan XII), lengkap dengan Kompetensi, Materi Inti, Semester (1 atau 2), dan Alokasi JP realistis.\n\n"
            ."Keluarkan JSON persis dengan skema:\n"
            .'{"identitas":{"mapel":"","kelas":"","fase":"","tahun":"","guru":"","dasar_hukum":"Nama & nomor peraturan dari dokumen","sumber_dokumen":"'.$sourceLabel.'","rasional_fokus":"Ringkasan fokus materi dan pendekatan Deep Learning untuk Kelas '.$in['grade'].'"},'
            .'"elemen_cp":[{"elemen":"Nama Elemen","cp_regulasi":"Rumusan CP resmi dari dokumen","kompetensi":"Kata kerja kompetensi utama","lingkup_materi":"Cakupan materi resmi"}],'
            .'"daftar_tp":[{"kode_tp":"10.1","elemen":"Nama Elemen","tujuan_pembelajaran":"Peserta didik mampu...","kompetensi":"Menganalisis/Menerapkan","materi_inti":"Materi spesifik kelas '.$in['grade'].'","kelas":"'.$in['grade'].'","semester":"1","alokasi_jp":"6 JP","sumber_cp":"Rujukan elemen CP"}]}';
    }

    /**
     * @param  array<string, mixed>  $in
     */
    protected function buildKartuSoalPrompt(string $headerContext, array $in): string
    {
        $qty = max(3, min(25, (int) ($in['jumlah_soal'] ?? 8)));

        return $headerContext."\n- Jumlah Kartu Soal: {$qty} Butir"
            ."\n\nSusun KARTU SOAL PENILAIAN FORMAL (standar Kemendikdasmen) sejumlah {$qty} kartu yang terhubung langsung ke TP, Indikator Kisi-Kisi, dan Materi di atas. Skema JSON persis:\n"
            .'{"identitas":{"mapel":"","kelas":"","fase":"","semester":"","tahun":"","kurikulum":"Kurikulum Merdeka","penyusun":"","sumber_referensi":"Analisis CP/TP & Kisi-Kisi Resmi"},'
            .'"kartu":[{"nomor_soal":1,"elemen_cp":"Nama Elemen CP","cp_tp":"Rumusan CP / TP","materi":"Materi pokok","indikator_soal":"Disajikan stimulus..., peserta didik mampu...","level_kognitif":"L3 (C4 - Menganalisis)","bentuk_soal":"Pilihan Ganda","stimulus":"Teks/data pemantik jika relevan","rumusan_soal":"Pertanyaan lengkap siap diujikan","opsi":["A. ...","B. ...","C. ...","D. ..."],"kunci_jawaban":"B","pedoman_penskoran":"Penjelasan kunci jawaban / rubrik skor uraian","skor_maks":2,"sumber_materi":"Modul/Regulasi Terkait"}]}';
    }

    /**
     * Konversi langsung soal-soal nyata (dari Bank Soal atau DB QuestionBank) menjadi Kartu Soal tanpa karangan.
     *
     * @param  array<string, mixed>  $in
     * @param  array<int, array<string, mixed>>  $questions
     * @return array<string, mixed>
     */
    protected function buildKartuSoalFromGroundedQuestions(array $in, array $questions): array
    {
        $mapel = $in['subject_name'] ?: 'Mata Pelajaran';
        $tpFallback = trim((string) ($in['tp'] ?? '')) ?: "Mencapai Tujuan Pembelajaran {$mapel} Kelas {$in['grade']} (Fase {$in['fase']}).";
        $regulasi = trim((string) ($in['_grounded']['regulasi'] ?? '')) ?: "Bank Soal & Kurikulum {$mapel} Kelas {$in['grade']}";
        $elemenList = (array) ($in['_grounded']['elemen_cp'] ?? []);
        $defaultElemen = ! empty($elemenList[0]['elemen']) ? (string) $elemenList[0]['elemen'] : "Pemahaman & Penalaran {$mapel}";

        $cards = [];
        foreach ($questions as $idx => $q) {
            $no = $q['nomor'] ?? ($idx + 1);
            $materi = trim((string) ($q['materi'] ?? '')) ?: ($in['topic'] ?? $mapel);
            $cards[] = [
                'nomor_soal' => $no,
                'elemen_cp' => $defaultElemen,
                'cp_tp' => trim((string) ($q['tp'] ?? '')) ?: $tpFallback,
                'materi' => $materi,
                'indikator_soal' => trim((string) ($q['indikator'] ?? '')) ?: "Menjawab soal mengenai {$materi}",
                'level_kognitif' => (string) ($q['level'] ?? 'L2'),
                'bentuk_soal' => (string) ($q['jenis'] ?? $q['bentuk'] ?? 'Pilihan Ganda'),
                'stimulus' => (string) ($q['stimulus'] ?? ''),
                'rumusan_soal' => (string) ($q['pertanyaan'] ?? $q['uraian_soal'] ?? '-'),
                'opsi' => array_values((array) ($q['opsi'] ?? [])),
                'kunci_jawaban' => (string) ($q['kunci'] ?? '-'),
                'pedoman_penskoran' => (string) ($q['pembahasan'] ?? 'Skor penuh bila jawaban benar dan tepat.'),
                'skor_maks' => (int) ($q['skor_maks'] ?? (str_contains((string) ($q['jenis'] ?? ''), 'Uraian') ? 10 : 2)),
                'sumber_materi' => Str::limit($regulasi.' — '.$materi, 140),
            ];
        }

        return [
            'identitas' => [
                'mapel' => $in['subject_name'] ?: '-',
                'kelas' => $in['grade'],
                'fase' => $in['fase'],
                'semester' => $in['semester'],
                'tahun' => $in['academic_year_name'],
                'kurikulum' => 'Kurikulum Merdeka (Kemendikdasmen)',
                'penyusun' => $in['author_name'],
                'sumber_referensi' => $regulasi,
            ],
            'kartu' => $cards,
        ];
    }

    /**
     * @param  array<string, mixed>  $in
     * @return array<string, mixed>
     */
    protected function buildAnalisisCpTpFallback(array $in, string $mapel): array
    {
        $sourceLabel = trim((string) ($in['source_file_name'] ?? 'Dokumen / Teks CP Kurikulum Merdeka'));
        $rawSource = trim((string) ($in['regulation_excerpt'] ?? ($in['regulation_text'] ?? ($in['cp'] ?? ''))));

        $parsed = $this->regulationParser->parseCpTpDeterministically(
            $rawSource,
            $mapel,
            (string) $in['fase'],
            (string) $in['grade'],
            $sourceLabel
        );

        return [
            'identitas' => [
                'mapel' => $mapel,
                'kelas' => $in['grade'],
                'fase' => $in['fase'],
                'tahun' => $in['academic_year_name'],
                'guru' => $in['author_name'],
                'dasar_hukum' => $parsed['dasar_hukum'],
                'sumber_dokumen' => $sourceLabel,
                'rasional_fokus' => "Hasil ekstraksi regulasi {$sourceLabel} yang dipetakan operasional untuk mata pelajaran {$mapel} Kelas {$in['grade']} (Fase {$in['fase']}).",
            ],
            'elemen_cp' => $parsed['elemen_cp'],
            'daftar_tp' => $parsed['daftar_tp'],
        ];
    }

    /**
     * @param  array<string, mixed>  $in
     * @return array<string, mixed>
     */
    protected function buildProtaFallback(array $in, string $mapel, string $topic, string $tp, string $cp): array
    {
        $groundedTps = (array) ($in['_grounded']['tp_list'] ?? []);
        $sem1 = [];
        $sem2 = [];

        if (! empty($groundedTps)) {
            $n1 = 1;
            $n2 = 1;
            foreach ($groundedTps as $idx => $t) {
                $row = [
                    'no' => 1,
                    'tujuan_pembelajaran' => '['.($t['kode_tp'] ?? 'TP').'] '.($t['tujuan_pembelajaran'] ?? $tp),
                    'materi_pokok' => (string) ($t['materi_inti'] ?? $topic),
                    'alokasi_waktu' => (string) ($t['alokasi_jp'] ?? '6 JP'),
                    'keterangan' => ($t['elemen'] ?? 'CP Regulasi').' — Deep Learning',
                ];
                $sem = (string) ($t['semester'] ?? (($idx % 2 === 0) ? '1' : '2'));
                if ($sem === '2' || strtoupper($sem) === 'GENAP') {
                    $row['no'] = $n2++;
                    $sem2[] = $row;
                } else {
                    $row['no'] = $n1++;
                    $sem1[] = $row;
                }
            }
        }

        $totalJpTahun = max(12, min(400, (int) ($in['total_jp'] ?? 72)));
        $pekanTahun = max(12, min(45, (int) ($in['pekan_efektif'] ?? 36)));

        if (empty($sem1)) {
            $jpS1 = max(2, (int) round(($totalJpTahun / 2) / 4));
            $sem1 = [
                ['no' => 1, 'tujuan_pembelajaran' => "Memahami konsep dasar dan konteks {$topic}", 'materi_pokok' => "Pengantar & Konsep Inti {$mapel}", 'alokasi_waktu' => $jpS1.' JP', 'keterangan' => 'Deep Learning: Mindful'],
                ['no' => 2, 'tujuan_pembelajaran' => $tp, 'materi_pokok' => $topic, 'alokasi_waktu' => $jpS1.' JP', 'keterangan' => 'Eksplorasi & Studi Kasus'],
                ['no' => 3, 'tujuan_pembelajaran' => "Menganalisis penerapan {$topic} dalam kehidupan sehari-hari", 'materi_pokok' => "Aplikasi Kontekstual {$topic}", 'alokasi_waktu' => $jpS1.' JP', 'keterangan' => 'Diskusi Kolaboratif'],
                ['no' => 4, 'tujuan_pembelajaran' => "Menyajikan hasil proyek pemecahan masalah berbasis {$mapel}", 'materi_pokok' => 'Proyek Tengah/Akhir Semester Ganjil', 'alokasi_waktu' => max(2, (int) floor($totalJpTahun / 2) - ($jpS1 * 3)).' JP', 'keterangan' => 'Sumatif Semester 1'],
            ];
        }
        if (empty($sem2)) {
            $jpS2 = max(2, (int) round(($totalJpTahun / 2) / 4));
            $sem2 = [
                ['no' => 1, 'tujuan_pembelajaran' => "Mengembangkan pemodelan dan penalaran lanjutan pada {$mapel}", 'materi_pokok' => "Pengembangan Lanjut {$topic}", 'alokasi_waktu' => $jpS2.' JP', 'keterangan' => 'Deep Learning: Meaningful'],
                ['no' => 2, 'tujuan_pembelajaran' => "Mengevaluasi solusi inovatif permasalahan {$mapel}", 'materi_pokok' => 'Evaluasi & Pemecahan Masalah', 'alokasi_waktu' => $jpS2.' JP', 'keterangan' => 'Inquiry & Modeling'],
                ['no' => 3, 'tujuan_pembelajaran' => "Mengomunikasikan laporan karya ilmiah/praktik {$mapel}", 'materi_pokok' => 'Presentasi Karya & Refleksi', 'alokasi_waktu' => $jpS2.' JP', 'keterangan' => 'Deep Learning: Joyful'],
                ['no' => 4, 'tujuan_pembelajaran' => "Mengintegrasikan konsep lintas topik pada asesmen akhir fase {$in['fase']}", 'materi_pokok' => 'Penguatan & Asesmen Akhir Tahun', 'alokasi_waktu' => max(2, (int) ceil($totalJpTahun / 2) - ($jpS2 * 3)).' JP', 'keterangan' => 'Sumatif Semester 2'],
            ];
        }

        return [
            'identitas' => [
                'mapel' => $mapel,
                'kelas' => $in['grade'],
                'fase' => $in['fase'],
                'tahun' => $in['academic_year_name']." ({$totalJpTahun} JP / {$pekanTahun} Pekan Efektif)",
                'guru' => $in['author_name'],
                'cp_analisis' => $cp,
            ],
            'semester1' => $sem1,
            'semester2' => $sem2,
        ];
    }

    /**
     * @param  array<string, mixed>  $in
     * @return array<string, mixed>
     */
    protected function buildPromesFallback(array $in, string $mapel, string $topic, string $tp, string $cp): array
    {
        $groundedTps = (array) ($in['_grounded']['tp_list'] ?? []);
        $isGenap = (string) $in['semester'] === '2';
        $slots = $isGenap
            ? ['Januari Minggu 1–3', 'Februari Minggu 1–3', 'Maret Minggu 1–3', 'April Minggu 1–3', 'Mei Minggu 1–3', 'Juni Minggu 1–2']
            : ['Juli Minggu 3–4', 'Agustus Minggu 1–3', 'September Minggu 1–3', 'Oktober Minggu 1–3', 'November Minggu 1–3', 'Desember Minggu 1–2'];

        $list = [];
        if (! empty($groundedTps)) {
            $filtered = collect($groundedTps)->filter(fn ($t): bool => (string) ($t['semester'] ?? '1') === (string) $in['semester'])->values();
            if ($filtered->isEmpty()) {
                $filtered = collect($groundedTps)->values();
            }
            foreach ($filtered as $idx => $t) {
                $list[] = [
                    'no' => $idx + 1,
                    'materi' => '['.($t['kode_tp'] ?? 'TP').'] '.($t['materi_inti'] ?? $topic).' — '.Str::limit((string) ($t['tujuan_pembelajaran'] ?? ''), 95),
                    'alokasi' => (string) ($t['alokasi_jp'] ?? '6 JP'),
                    'ket' => $slots[$idx % count($slots)],
                ];
            }
        }

        $jpPerPekan = max(1, min(16, (int) ($in['jp_per_pekan'] ?? 2)));
        $pekanSem = max(6, min(24, (int) ($in['pekan_efektif'] ?? 18)));

        if (empty($list)) {
            $unitJp = max(2, $jpPerPekan * 3).' JP';
            $midJp = max(2, $jpPerPekan * 2).' JP';
            $list = [
                ['no' => 1, 'materi' => "Orientasi Fase {$in['fase']} & Konsep Fondasi {$topic}", 'alokasi' => $unitJp, 'ket' => $slots[0]],
                ['no' => 2, 'materi' => "Eksplorasi Mendalam {$topic}", 'alokasi' => $unitJp, 'ket' => $slots[1]],
                ['no' => 3, 'materi' => "Praktik & Proyek Kolaboratif {$mapel}", 'alokasi' => $unitJp, 'ket' => $slots[2]],
                ['no' => 4, 'materi' => 'Asesmen Sumatif Tengah Semester & Refleksi', 'alokasi' => $midJp, 'ket' => $slots[3]],
                ['no' => 5, 'materi' => "Pengembangan Aplikasi Lanjutan & Studi Kasus {$topic}", 'alokasi' => $unitJp, 'ket' => $slots[4]],
                ['no' => 6, 'materi' => 'Asesmen Sumatif Akhir Semester, Remedial & Pengayaan', 'alokasi' => $midJp, 'ket' => $slots[5]],
            ];
        }

        return [
            'identitas' => [
                'mapel' => $mapel,
                'kelas' => $in['grade'],
                'fase' => $in['fase'],
                'semester' => $in['semester'],
                'tahun' => $in['academic_year_name']." ({$jpPerPekan} JP/pekan × {$pekanSem} pekan efektif)",
                'guru' => $in['author_name'],
                'analisis_cp' => $cp,
            ],
            'list' => $list,
        ];
    }

    /**
     * @param  array<string, mixed>  $in
     * @return array<string, mixed>
     */
    protected function buildAtpFallback(array $in, string $mapel, string $topic, string $tp, string $cp, string $dimsStr): array
    {
        $groundedTps = (array) ($in['_grounded']['tp_list'] ?? []);
        $list = [];
        if (! empty($groundedTps)) {
            foreach ($groundedTps as $idx => $t) {
                $list[] = [
                    'alur' => 'ATP '.($idx + 1).' ('.($t['kode_tp'] ?? ($idx + 1)).')',
                    'elemen' => (string) ($t['elemen'] ?? "Elemen {$mapel}"),
                    'cp_elemen' => (string) ($t['sumber_cp'] ?? Str::limit($cp, 180)),
                    'tp' => (string) ($t['tujuan_pembelajaran'] ?? $tp),
                    'p3' => $dimsStr,
                    'alokasi' => (string) ($t['alokasi_jp'] ?? '6 JP'),
                ];
            }
        }

        if (empty($list)) {
            $list = [
                ['alur' => 'ATP 1', 'elemen' => "Pemahaman Konsep {$mapel}", 'cp_elemen' => $cp, 'tp' => "Mengidentifikasi dan menjelaskan konsep dasar {$topic} dengan bahasa sendiri.", 'p3' => $dimsStr, 'alokasi' => '4 JP'],
                ['alur' => 'ATP 2', 'elemen' => 'Penalaran & Analisis', 'cp_elemen' => $cp, 'tp' => $tp, 'p3' => $dimsStr, 'alokasi' => '6 JP'],
                ['alur' => 'ATP 3', 'elemen' => 'Penerapan Kontekstual', 'cp_elemen' => $cp, 'tp' => "Menerapkan prinsip {$topic} untuk memecahkan masalah nyata di lingkungan sekitar.", 'p3' => $dimsStr, 'alokasi' => '6 JP'],
                ['alur' => 'ATP 4', 'elemen' => 'Kreasi & Komunikasi', 'cp_elemen' => $cp, 'tp' => "Merancang dan mempresentasikan produk/laporan hasil penyelidikan {$topic} secara kolaboratif.", 'p3' => $dimsStr, 'alokasi' => '6 JP'],
            ];
        }

        $urutanAtp = trim((string) ($in['urutan_atp'] ?? 'Dari Prasyarat ke Kompleks (Konkret ke Abstrak)'));

        return [
            'identitas' => [
                'mapel' => $mapel,
                'fase' => $in['fase'],
                'kelas' => $in['grade'],
                'tahun' => $in['academic_year_name']." ({$urutanAtp})",
                'guru' => $in['author_name'],
            ],
            'list' => $list,
        ];
    }

    /**
     * @param  array<string, mixed>  $in
     * @return array<string, mixed>
     */
    protected function buildModulAjarFallback(
        array $in,
        string $mapel,
        string $topic,
        string $tp,
        string $cp,
        string $dimsStr,
        string $schoolName
    ): array {
        $groundedTps = (array) ($in['_grounded']['tp_list'] ?? []);
        $tpList = [];
        $iktpList = [];

        foreach (array_slice($groundedTps, 0, 6) as $t) {
            if (! is_array($t)) {
                continue;
            }
            $code = trim((string) ($t['kode_tp'] ?? 'TP'));
            $desc = trim((string) ($t['tujuan_pembelajaran'] ?? ''));
            $materi = trim((string) ($t['materi_inti'] ?? $topic));
            $komp = trim((string) ($t['kompetensi'] ?? 'Menganalisis & Menerapkan'));
            if ($desc !== '') {
                $tpList[] = "[{$code}] {$desc}";
                $iktpList[] = "{$komp} {$materi} secara akurat sesuai capaian {$code}.";
            }
        }

        if (empty($tpList)) {
            $tpList = [$tp];
        }
        if (empty($iktpList)) {
            $iktpList = [
                "Menjelaskan konsep pokok {$topic} secara tepat.",
                "Menganalisis permasalahan kontekstual yang berkaitan dengan {$topic}.",
                'Menyajikan hasil diskusi dan refleksi pembelajaran secara runtut.',
            ];
        }

        $regRef = trim((string) ($in['_grounded']['regulasi'] ?? ''));
        $pustaka = [];
        if ($regRef !== '') {
            $pustaka[] = "Dokumen Regulasi Acuan: {$regRef}.";
        }
        $pustaka[] = 'Kementerian Pendidikan Dasar dan Menengah. 2025. Panduan Pembelajaran dan Asesmen Kurikulum Merdeka Jenjang SMA.';
        $pustaka[] = "Tim Penyusun Buku Teks {$mapel} SMA Kelas {$in['grade']}. Jakarta: Pusat Perbukuan Kemendikbudristek.";

        return [
            'informasi_umum' => [
                'penyusun' => $in['author_name'],
                'institusi' => $schoolName,
                'tahun' => $in['academic_year_name'],
                'jenjang' => $in['jenjang'],
                'kelas_fase' => "Kelas {$in['grade']} / Fase {$in['fase']}",
                'mapel' => $mapel,
                'alokasi' => trim((string) ($in['alokasi'] ?? '2 x 45 Menit (1 Pertemuan)')) ?: '2 x 45 Menit (1 Pertemuan)',
                'kompetensi_awal' => trim((string) ($in['kompetensi_awal'] ?? '')) ?: "Menguasai prasyarat capaian pembelajaran {$mapel}: ".Str::limit($cp, 180),
                'profil_lulusan' => "Membentuk peserta didik yang unggul dalam dimensi {$dimsStr} melalui pembelajaran mendalam dan kolaboratif.",
                'sarana' => trim((string) ($in['sarana_media'] ?? '')) ?: 'Laptop/Proyektor, LKPD, Sumber Belajar Digital SIS-SMA1LE, dan alat tulis pendukung.',
                'target_peserta' => "Peserta didik reguler Kelas {$in['grade']} {$schoolName}",
                'model_pembelajaran' => $in['model_pembelajaran'] ?? 'CTL + Deep Learning',
            ],
            'komponen_inti' => [
                'tujuan_pembelajaran' => $tpList,
                'iktp' => $iktpList,
                'asesmen' => [
                    'diagnostik' => "Pertanyaan pemantik awal lisan/kuis singkat untuk memetakan kesiapan belajar siswa pada topik {$topic}.",
                    'formatif' => 'Observasi diskusi kelompok, keaktifan tanya-jawab, dan penilaian proses pengisian LKPD.',
                    'sumatif' => 'Tes pemahaman akhir / presentasi produk penyelesaian masalah dan rubrik ketercapaian TP.',
                ],
                'pemahaman_bermakna' => "Pemahaman mendalam tentang {$topic} melatih kemampuan berpikir kritis dan pengambilan keputusan tepat dalam kehidupan bermasyarakat.",
                'pertanyaan_pemantik' => [
                    "Mengapa pemahaman mengenai {$topic} penting dalam kehidupan sehari-hari?",
                    "Bagaimana cara paling efektif memecahkan persoalan nyata menggunakan prinsip {$topic}?",
                ],
                'kegiatan_pembelajaran' => [
                    ['tahapan' => 'Pendahuluan (Mindful & Joyful)', 'deskripsi' => "Guru membuka dengan salam, doa, cek kehadiran, apersepsi kontekstual, pertanyaan pemantik, dan penyampaian tujuan pembelajaran {$topic}.", 'alokasi' => '15 Menit'],
                    ['tahapan' => 'Inti — Konstruktivisme & Inquiry', 'deskripsi' => "Siswa mengamati fenomena nyata terkait {$topic}, merumuskan pertanyaan investigasi, dan mengumpulkan data melalui diskusi kelompok.", 'alokasi' => '35 Menit'],
                    ['tahapan' => 'Inti — Modeling & Kolaborasi Deep Learning', 'deskripsi' => 'Kelompok menyusun solusi pada LKPD, mempresentasikan temuan di depan kelas, dan saling memberi umpan balik konstruktif.', 'alokasi' => '25 Menit'],
                    ['tahapan' => 'Penutup — Refleksi & Penguatan', 'deskripsi' => 'Siswa bersama guru menyimpulkan pembelajaran, melakukan refleksi bermakna, asesmen formatif singkat, serta informasi materi berikutnya.', 'alokasi' => '15 Menit'],
                ],
                'refleksi_guru' => 'Apakah seluruh peserta didik terlibat aktif dan mencapai indikator tujuan pembelajaran hari ini? Bagian mana yang perlu penyesuaian pada pertemuan berikutnya?',
                'refleksi_siswa' => 'Apa pemahaman paling bermakna yang kamu peroleh hari ini dan bagaimana cara menerapkannya dalam keseharian?',
            ],
            'lampiran' => [
                'lkpd' => [
                    'judul' => "LKPD Eksplorasi Mendalam: {$topic}",
                    'tujuan' => implode(' ', array_slice($tpList, 0, 2)),
                    'alat_bahan' => 'Alat tulis, perangkat digital/buku sumber, dan lembar studi kasus.',
                    'langkah' => [
                        'Bentuk kelompok kolaboratif beranggotakan 3–4 peserta didik.',
                        'Bacalah studi kasus dengan cermat dan identifikasi inti permasalahannya.',
                        "Gunakan konsep {$topic} untuk merumuskan analisis serta solusi.",
                        'Tuliskan kesimpulan dan siapkan presentasi singkat.',
                    ],
                    'studi_kasus' => "Di lingkungan sekolah dan masyarakat ditemukan persoalan nyata yang memerlukan penerapan konsep {$topic} secara akurat dan bertanggung jawab.",
                    'pertanyaan' => [
                        "Identifikasi faktor utama yang memengaruhi persoalan pada studi kasus {$topic} tersebut!",
                        "Rancang langkah solusi paling realistis dan jelaskan alasan ilmiahnya berdasarkan konsep {$mapel}!",
                    ],
                    'kesimpulan' => "Tuliskan simpulan akhir kelompok mengenai penerapan {$topic}: ..........................................................",
                ],
                'kunci_penskoran' => 'Skor maksimal = 100. Penilaian mencakup ketepatan konsep (40%), kedalaman analisis studi kasus (35%), serta kejelasan komunikasi & kerja sama kelompok (25%).',
                'rubrik_penilaian' => [
                    ['aspek' => 'Ketepatan Konsep', 'sangat_baik' => 'Sangat tepat dan lengkap tanpa miskonsepsi', 'baik' => 'Tepat pada konsep inti', 'cukup' => 'Sebagian tepat, perlu pendampingan', 'perlu_bimbingan' => 'Belum memahami konsep dasar'],
                    ['aspek' => 'Penalaran & Analisis', 'sangat_baik' => 'Analisis tajam dengan argumen logis dan bukti nyata', 'baik' => 'Analisis cukup logis dan runtut', 'cukup' => 'Analisis masih bersifat umum', 'perlu_bimbingan' => 'Belum mampu mengaitkan fakta dengan konsep'],
                    ['aspek' => 'Kolaborasi & Komunikasi', 'sangat_baik' => 'Aktif berkontribusi dan menyajikan gagasan secara persuasif', 'baik' => 'Bekerja sama dengan baik dalam tim', 'cukup' => 'Cukup terlibat saat diarahkan', 'perlu_bimbingan' => 'Pasif dan perlu motivasi guru'],
                ],
                'pengayaan_remedial' => [
                    'pengayaan' => "Peserta didik yang melampaui ketuntasan diberikan proyek tantangan analisis tingkat lanjut terkait {$topic}.",
                    'remedial' => 'Pembimbingan khusus per kelompok kecil pada indikator yang belum tuntas dilanjutkan latihan soal terarah.',
                ],
                'bahan_bacaan' => "Buku Teks Resmi Kemendikdasmen {$mapel} Kelas {$in['grade']} (Fase {$in['fase']}) dan modul digital LMS SIS-SMA1LE.",
                'media_pembelajaran' => 'Slide presentasi interaktif, video kontekstual, papan tulis, dan platform LMS SIS-SMA1LE.',
                'glosarium' => [
                    'Deep Learning: Pendekatan pembelajaran bermakna, sadar (mindful), dan menggembirakan (joyful) untuk penguasaan konsep mendalam.',
                    'IKTP: Indikator Ketercapaian Tujuan Pembelajaran sebagai ukuran ketercapaian kompetensi siswa.',
                ],
                'daftar_pustaka' => $pustaka,
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $in
     * @return array<string, mixed>
     */
    protected function buildBahanAjarFallback(
        array $in,
        string $mapel,
        string $topic,
        string $tp,
        string $dimsStr,
        string $schoolName
    ): array {
        $groundedTps = (array) ($in['_grounded']['tp_list'] ?? []);
        $petaKonsep = [];
        $uraian = [];
        $latihan = [];

        foreach (array_slice($groundedTps, 0, 6) as $idx => $t) {
            if (! is_array($t)) {
                continue;
            }
            $code = trim((string) ($t['kode_tp'] ?? 'TP'));
            $materi = trim((string) ($t['materi_inti'] ?? $topic));
            $desc = trim((string) ($t['tujuan_pembelajaran'] ?? ''));
            $elemen = trim((string) ($t['elemen'] ?? $mapel));
            $petaKonsep[] = "{$materi} ({$elemen})";
            $uraian[] = [
                'sub_judul' => ($idx + 1).". {$materi} [{$code}]",
                'isi' => "Bagian ini membekali peserta didik Kelas {$in['grade']} pada elemen {$elemen}. Target capaian operasional: {$desc} Penekanan materi mencakup penguasaan konsep esensial {$materi}, penalaran berbasis bukti, serta penerapan kontekstual.",
            ];
            $latihan[] = "[{$code}] Jelaskan dan terapkan konsep {$materi} untuk menyelesaikan studi kasus nyata sesuai tujuan: ".Str::limit($desc, 110);
        }

        if (empty($petaKonsep)) {
            $petaKonsep = [
                "Pengertian dan ruang lingkup {$topic}",
                "Prinsip, komponen, serta hubungan antarkonsep dalam {$topic}",
                "Penerapan praktis {$topic} dalam pemecahan masalah sehari-hari",
            ];
        }
        if (empty($uraian)) {
            $uraian = [
                ['sub_judul' => "1. Konsep Dasar {$topic}", 'isi' => "{$topic} merupakan bagian esensial dari mata pelajaran {$mapel} yang memfokuskan pada penguasaan prinsip ilmiah, ketelitian analisis, serta kebermanfaatan praktis."],
                ['sub_judul' => "2. Analisis & Aplikasi Nyata {$topic}", 'isi' => "Dalam konteks pembelajaran mendalam (Deep Learning), siswa didorong tidak sekadar menghafal definisi {$topic}, tetapi menguji penerapannya pada kasus nyata di sekolah dan masyarakat."],
            ];
        }
        if (empty($latihan)) {
            $latihan = [
                "Jelaskan dengan kata-katamu sendiri inti konsep dari {$topic}!",
                "Berikan satu contoh penerapan {$topic} di lingkungan sekitar dan uraikan manfaatnya!",
                'Analisislah kendala yang mungkin terjadi saat konsep tersebut diterapkan serta solusinya!',
            ];
        }

        $gayaPenyajian = trim((string) ($in['gaya_penyajian'] ?? 'Uraian Naratif + Studi Kasus Nyata'));

        return [
            'judul' => $topic,
            'identitas' => [
                'mapel' => $mapel,
                'kelas' => $in['grade'],
                'fase' => $in['fase'],
                'tahun' => $in['academic_year_name'],
                'guru' => $in['author_name'],
            ],
            'pendahuluan' => "Bahan ajar {$mapel} topik {$topic} ini disusun dengan gaya {$gayaPenyajian} untuk peserta didik Kelas {$in['grade']} (Fase {$in['fase']}) {$schoolName} agar mampu mencapai Tujuan Pembelajaran resmi secara mendalam dan mengaitkannya dengan kehidupan nyata.",
            'peta_konsep' => array_values(array_unique($petaKonsep)),
            'uraian_materi' => $uraian,
            'rangkuman' => "Penguasaan topik {$topic} membantu peserta didik mengembangkan dimensi {$dimsStr} secara seimbang menuju ketercapaian tujuan pembelajaran regulasi Kelas {$in['grade']}.",
            'latihan' => $latihan,
        ];
    }

    /**
     * @param  array<string, mixed>  $in
     * @return array<string, mixed>
     */
    protected function buildKktpFallback(
        array $in,
        string $mapel,
        string $topic,
        string $tp,
        string $dimsStr
    ): array {
        $groundedTps = (array) ($in['_grounded']['tp_list'] ?? []);
        $tpSummary = ! empty($groundedTps)
            ? collect($groundedTps)->take(5)->map(fn ($t): string => '['.($t['kode_tp'] ?? 'TP').'] '.($t['tujuan_pembelajaran'] ?? ''))->implode(' | ')
            : $tp;
        $materiList = ! empty($groundedTps)
            ? collect($groundedTps)->pluck('materi_inti')->filter()->unique()->take(4)->implode(', ')
            : $topic;

        $batasTuntas = max(50, min(90, (int) ($in['batas_tuntas'] ?? 76)));
        $pendekatanKktp = trim((string) ($in['pendekatan_kktp'] ?? 'Interval Nilai 4 Skala'));
        $cukupMax = max(60, $batasTuntas - 1);

        return [
            'identitas' => [
                'mapel' => $mapel,
                'kelas_semester' => "Kelas {$in['grade']} / Semester {$in['semester']}",
                'fase' => $in['fase'],
                'tahun' => $in['academic_year_name'],
                'materi' => $materiList ?: $topic,
                'tp' => $tpSummary,
                'guru' => $in['author_name'],
            ],
            'deskripsi_umum' => "Kriteria Ketercapaian Tujuan Pembelajaran (KKTP) {$mapel} Kelas {$in['grade']} disusun mengacu langsung pada hasil Analisis CP & TP dengan pendekatan {$pendekatanKktp}.",
            'kriteria_ketuntasan' => "Peserta didik dinyatakan tuntas mencapai TP ({$materiList}) apabila berada minimal pada kategori Baik (interval nilai ≥ {$batasTuntas}) serta mampu membuktikan penguasaan kompetensi secara mandiri.",
            'indikator_aspek' => [
                'pengetahuan' => "Mampu menjelaskan prinsip inti {$materiList} dan menganalisis hubungan antarkonsep secara logis.",
                'keterampilan' => "Terampil menyajikan hasil pemecahan masalah atau produk praktik {$materiList} secara runtut.",
                'sikap' => "Menunjukkan sikap aktif sesuai dimensi {$dimsStr} selama proses pembelajaran.",
            ],
            'interval_nilai' => [
                ['level' => 'Sangat Baik', 'rentang' => '91 - 100', 'deskripsi' => "Sudah mencapai ketuntasan secara optimal pada {$materiList} dan mampu mengembangkan gagasan lanjutan."],
                ['level' => 'Baik', 'rentang' => "{$batasTuntas} - 90", 'deskripsi' => "Sudah mencapai seluruh indikator ketercapaian {$materiList} secara mandiri dan konsisten tanpa remedial."],
                ['level' => 'Cukup', 'rentang' => "60 - {$cukupMax}", 'deskripsi' => "Sudah memahami konsep dasar {$materiList}, namun masih memerlukan penguatan pada bagian tertentu sebelum lanjut."],
                ['level' => 'Perlu Bimbingan', 'rentang' => '< 60', 'deskripsi' => "Belum mencapai ketuntasan indikator {$materiList} sehingga wajib mengikuti program remedial terstruktur."],
            ],
            'teknik_pembuktian' => ['Tes Tertulis', 'Observasi Kinerja', 'Proyek', 'Jurnal Refleksi'],
            'tindak_lanjut' => [
                'remedial' => "Bimbingan ulang materi inti {$materiList}, latihan terpandu, dan asesmen ulang terbatas pada indikator yang belum tercapai.",
                'pengayaan' => "Tugas proyek HOTS / eksplorasi studi kasus lanjutan yang relevan dengan {$materiList}.",
            ],
        ];
    }

    /**
     * Susun paket lengkap Bank Soal + Kisi-Kisi + Kartu Soal langsung dari butir nyata Bank Soal DB/hulu tanpa karangan.
     *
     * @param  array<string, mixed>  $in
     * @param  array<int, array<string, mixed>>  $questions
     * @return array<string, mixed>
     */
    protected function buildBankSoalPackageFromGroundedQuestions(array $in, array $questions): array
    {
        $kartuData = $this->buildKartuSoalFromGroundedQuestions($in, $questions);
        $kisiRows = [];
        $grouped = [];

        foreach ($questions as $idx => $q) {
            $no = $q['nomor'] ?? ($idx + 1);
            $jenis = (string) ($q['jenis'] ?? $q['bentuk'] ?? 'Pilihan Ganda');
            $materi = trim((string) ($q['materi'] ?? '')) ?: ($in['topic'] ?? $in['subject_name']);
            $tpText = trim((string) ($q['tp'] ?? '')) ?: $this->cleanInputText($in['tp'] ?? '');
            $indikator = trim((string) ($q['indikator'] ?? '')) ?: "Menyelesaikan soal {$materi}";
            $level = (string) ($q['level'] ?? 'L2');

            $kisiRows[] = [
                'no' => $idx + 1,
                'tp' => $tpText,
                'materi' => $materi,
                'indikator' => $indikator,
                'level' => $level,
                'bentuk' => $jenis,
                'no_soal' => (string) $no,
            ];

            $grouped[$jenis][] = [
                'nomor' => $no,
                'stimulus' => $q['stimulus'] ?? null,
                'pertanyaan' => (string) ($q['pertanyaan'] ?? $q['uraian_soal'] ?? '-'),
                'opsi' => array_values((array) ($q['opsi'] ?? [])),
                'kunci' => (string) ($q['kunci'] ?? '-'),
                'pembahasan' => (string) ($q['pembahasan'] ?? 'Mengacu kunci jawaban standar mata pelajaran.'),
                'level' => $level,
                'indikator' => $indikator,
                'bentuk' => $jenis,
            ];
        }

        $parts = [];
        foreach ($grouped as $jenis => $soalList) {
            $parts[] = [
                'jenis' => $jenis,
                'instruksi' => str_contains($jenis, 'Uraian') ? 'Jawablah pertanyaan berikut secara jelas dan tepat!' : 'Pilihlah jawaban yang paling tepat!',
                'soal' => $soalList,
            ];
        }

        $formattedCards = [];
        foreach ((array) ($kartuData['kartu'] ?? []) as $card) {
            $formattedCards[] = [
                'no_soal' => (string) ($card['nomor_soal'] ?? '-'),
                'elemen_cp' => $card['elemen_cp'] ?? '-',
                'cp_tp' => $card['cp_tp'] ?? '-',
                'materi' => $card['materi'] ?? '-',
                'indikator' => $card['indikator_soal'] ?? '-',
                'level' => $card['level_kognitif'] ?? 'L2',
                'bentuk' => $card['bentuk_soal'] ?? 'Pilihan Ganda',
                'stimulus' => $card['stimulus'] ?? '',
                'uraian_soal' => $card['rumusan_soal'] ?? '-',
                'opsi' => $card['opsi'] ?? [],
                'kunci' => $card['kunci_jawaban'] ?? '-',
                'pembahasan' => $card['pedoman_penskoran'] ?? '-',
                'skor_maks' => $card['skor_maks'] ?? 2,
                'sumber_materi' => $card['sumber_materi'] ?? '-',
            ];
        }

        return [
            'identitas' => [
                'mapel' => $in['subject_name'] ?: '-',
                'fase' => $in['fase'],
                'kelas' => $in['grade'],
                'tahun' => $in['academic_year_name'],
                'penyusun' => $in['author_name'],
                'taksonomi' => $in['taksonomi'] ?? 'Campuran (LOTS, MOTS, HOTS)',
                'karakter' => $in['karakter'] ?? 'HOTS',
            ],
            'kisi_kisi' => $kisiRows,
            'petunjuk_umum' => [
                'Berdoalah sebelum mengerjakan soal ujian.',
                'Periksa kelengkapan nomor soal dan bacalah setiap stimulus secara saksama.',
            ],
            'parts' => $parts,
            'kartu_soal' => $formattedCards,
        ];
    }

    /**
     * @param  array<string, mixed>  $in
     * @return array<string, mixed>
     */
    protected function buildKartuSoalFallback(array $in, string $mapel, string $topic, string $tp): array
    {
        $groundedQuestions = (array) ($in['_grounded']['questions'] ?? []);
        if (! empty($groundedQuestions)) {
            return $this->buildKartuSoalFromGroundedQuestions($in, $groundedQuestions);
        }

        $kisiRows = (array) ($in['_grounded']['kisi_kisi_rows'] ?? []);
        $groundedTps = (array) ($in['_grounded']['tp_list'] ?? []);
        $cards = [];

        if (! empty($kisiRows)) {
            foreach ($kisiRows as $idx => $kr) {
                $bentuk = (string) ($kr['bentuk'] ?? 'Pilihan Ganda');
                $isEssay = str_contains($bentuk, 'Uraian') || str_contains($bentuk, 'Essay');
                $cards[] = [
                    'nomor_soal' => $kr['no_soal'] ?? ($idx + 1),
                    'elemen_cp' => "Elemen {$mapel}",
                    'cp_tp' => (string) ($kr['kd_tp'] ?? $kr['tp'] ?? $tp),
                    'materi' => (string) ($kr['materi'] ?? $topic),
                    'indikator_soal' => (string) ($kr['indikator'] ?? "Menyelesaikan soal terkait {$topic}"),
                    'level_kognitif' => (string) ($kr['level'] ?? 'L2'),
                    'bentuk_soal' => $bentuk,
                    'stimulus' => "Perhatikan konteks pembelajaran {$mapel} tentang ".($kr['materi'] ?? $topic).'.',
                    'rumusan_soal' => "Berdasarkan indikator '".Str::limit((string) ($kr['indikator'] ?? $topic), 120)."', tentukan analisis penyelesaian yang paling tepat!",
                    'opsi' => $isEssay ? [] : [
                        'A. Mengidentifikasi konsep utama sesuai prinsip ilmiah',
                        'B. Mengabaikan variabel penguji utama',
                        'C. Menggunakan prosedur tidak terstruktur',
                        'D. Menolak data empiris hasil pengamatan',
                    ],
                    'kunci_jawaban' => $isEssay ? 'Jawaban memuat prinsip inti, alasan logis, dan simpulan tepat sesuai TP.' : 'A',
                    'pedoman_penskoran' => $isEssay ? 'Skor 0–10: ketepatan konsep (5), argumentasi (3), kesimpulan (2).' : 'Skor 2 jika jawaban benar, 0 jika salah.',
                    'skor_maks' => $isEssay ? 10 : 2,
                    'sumber_materi' => "Kisi-Kisi & Analisis CP/TP {$mapel} Kelas {$in['grade']}",
                ];
            }
        } elseif (! empty($groundedTps)) {
            foreach (array_slice($groundedTps, 0, 6) as $idx => $t) {
                $isEssay = $idx >= 4;
                $materi = (string) ($t['materi_inti'] ?? $topic);
                $cards[] = [
                    'nomor_soal' => $idx + 1,
                    'elemen_cp' => (string) ($t['elemen'] ?? "Elemen {$mapel}"),
                    'cp_tp' => '['.($t['kode_tp'] ?? 'TP').'] '.($t['tujuan_pembelajaran'] ?? $tp),
                    'materi' => $materi,
                    'indikator_soal' => "Peserta didik mampu menunjukkan pencapaian TP {$materi}.",
                    'level_kognitif' => $idx % 2 === 0 ? 'L2' : 'L3',
                    'bentuk_soal' => $isEssay ? 'Uraian / Essay' : 'Pilihan Ganda',
                    'stimulus' => '',
                    'rumusan_soal' => "Analisislah penerapan konsep {$materi} sesuai rumusan tujuan pembelajaran {$t['tujuan_pembelajaran']}!",
                    'opsi' => $isEssay ? [] : [
                        "A. Penerapan konsep {$materi} sesuai kaidah ilmiah dan TP",
                        'B. Kesimpulan tanpa dasar konseptual',
                        'C. Prosedur tidak selaras dengan tujuan pembelajaran',
                        'D. Pendekatan parsial tanpa verifikasi',
                    ],
                    'kunci_jawaban' => $isEssay ? "Uraian wajib mencantumkan konsep inti {$materi} dan langkah penerapan terukur." : 'A',
                    'pedoman_penskoran' => $isEssay ? 'Skor maksimal 10 berdasarkan rubrik ketercapaian TP.' : 'Skor 2 untuk jawaban tepat.',
                    'skor_maks' => $isEssay ? 10 : 2,
                    'sumber_materi' => (string) ($in['_grounded']['regulasi'] ?: "Analisis CP & TP {$mapel} Kelas {$in['grade']}"),
                ];
            }
        } else {
            for ($i = 1; $i <= 5; $i++) {
                $isEssay = $i > 3;
                $cards[] = [
                    'nomor_soal' => $i,
                    'elemen_cp' => "Elemen {$mapel}",
                    'cp_tp' => $tp,
                    'materi' => "{$topic} (Bagian {$i})",
                    'indikator_soal' => "Disajikan persoalan kontekstual mengenai {$topic}, peserta didik mampu menyelesaikannya secara tepat.",
                    'level_kognitif' => $i >= 4 ? 'L3' : ($i >= 2 ? 'L2' : 'L1'),
                    'bentuk_soal' => $isEssay ? 'Uraian / Essay' : 'Pilihan Ganda',
                    'stimulus' => "Perhatikan kasus nyata terkait {$topic} berikut.",
                    'rumusan_soal' => $isEssay ? "Jelaskan solusi komprehensif terhadap persoalan {$topic} tersebut!" : "Langkah yang paling tepat dalam menganalisis {$topic} bagian {$i} adalah...",
                    'opsi' => $isEssay ? [] : [
                        "A. Mengidentifikasi akar masalah dan menerapkan konsep {$topic}",
                        'B. Mengambil kesimpulan tanpa analisis data',
                        'C. Mengabaikan kriteria evaluasi',
                        'D. Menggunakan metode acak tanpa perencanaan',
                    ],
                    'kunci_jawaban' => $isEssay ? "Jawaban menjelaskan tahapan penyelesaian berbasis konsep {$topic} secara logis." : 'A',
                    'pedoman_penskoran' => $isEssay ? 'Skor 0–10 sesuai rubrik ketuntasan indikator.' : 'Skor 2 untuk jawaban benar.',
                    'skor_maks' => $isEssay ? 10 : 2,
                    'sumber_materi' => "Modul {$mapel} Kelas {$in['grade']} (Fase {$in['fase']})",
                ];
            }
        }

        return [
            'identitas' => [
                'mapel' => $mapel,
                'kelas' => $in['grade'],
                'fase' => $in['fase'],
                'semester' => $in['semester'],
                'tahun' => $in['academic_year_name'],
                'kurikulum' => 'Kurikulum Merdeka (Kemendikdasmen)',
                'penyusun' => $in['author_name'],
                'sumber_referensi' => (string) ($in['_grounded']['regulasi'] ?: "Perangkat Ajar {$mapel} Kelas {$in['grade']}"),
            ],
            'kartu' => $cards,
        ];
    }

    /**
     * @param  array<string, mixed>  $in
     * @return array<string, mixed>
     */
    protected function buildBankSoalFallback(array $in, string $mapel, string $topic, string $tp): array
    {
        $sections = (array) ($in['composition'] ?? [['type' => 'Pilihan Ganda', 'count' => 5], ['type' => 'Uraian / Essay', 'count' => 2]]);
        $pgCount = max(3, min(5, (int) ($in['pg_options_count'] ?? 4)));
        $letters = ['A', 'B', 'C', 'D', 'E'];
        $taksonomi = $in['taksonomi'] ?? 'C4 - Menganalisis';
        $karakter = $in['karakter'] ?? 'HOTS';

        $kisi = [];
        $parts = [];
        $kartu = [];
        $globalNo = 1;

        $groundedTps = (array) ($in['_grounded']['tp_list'] ?? []);
        $tpCount = count($groundedTps);

        foreach ($sections as $sec) {
            $type = (string) ($sec['type'] ?? 'Pilihan Ganda');
            $count = max(1, min(20, (int) ($sec['count'] ?? 3)));
            $soalList = [];

            for ($i = 1; $i <= $count; $i++) {
                $tpRow = $tpCount > 0 ? $groundedTps[($globalNo - 1) % $tpCount] : null;
                $rowMateri = trim((string) ($tpRow['materi_inti'] ?? '')) ?: $topic;
                $rowTp = $tpRow ? '['.($tpRow['kode_tp'] ?? 'TP').'] '.($tpRow['tujuan_pembelajaran'] ?? $tp) : $tp;
                $indikator = "Disajikan konteks kasus mengenai {$rowMateri}, peserta didik mampu menganalisis dan menentukan penyelesaian yang tepat (Butir {$globalNo}).";
                $level = ($globalNo % 3 === 0) ? 'L3' : 'L2';
                $options = [];
                $kunci = 'A';

                if (str_contains($type, 'Pilihan Ganda')) {
                    for ($o = 0; $o < $pgCount; $o++) {
                        $options[] = $letters[$o].". Pilihan analisis {$letters[$o]} terkait {$rowMateri}";
                    }
                    $kunci = str_contains($type, 'Kompleks') ? 'A, C' : 'A';
                } elseif (str_contains($type, 'Benar/Salah')) {
                    $options = ['Benar', 'Salah'];
                    $kunci = 'Benar';
                } elseif (str_contains($type, 'Menjodohkan')) {
                    $options = ['Pernyataan A -> Pasangan 1', 'Pernyataan B -> Pasangan 2'];
                    $kunci = 'A-1, B-2';
                } else {
                    $kunci = "Jawaban lengkap analisis {$rowMateri} sesuai {$rowTp}.";
                }

                $qText = "Berdasarkan prinsip {$rowMateri} pada mata pelajaran {$mapel}, tentukan simpulan atau langkah paling tepat untuk menyelesaikan permasalahan studi kasus ke-{$i}!";

                $kisi[] = [
                    'no' => $globalNo,
                    'tp' => $rowTp,
                    'materi' => $rowMateri,
                    'indikator' => $indikator,
                    'level' => $level,
                    'bentuk' => $type,
                    'no_soal' => (string) $globalNo,
                ];

                $soalList[] = [
                    'nomor' => $globalNo,
                    'stimulus' => $karakter === 'HOTS' ? "Perhatikan konteks pembelajaran {$rowMateri} di lingkungan SMA Negeri 1 Lengkong berikut." : null,
                    'pertanyaan' => $qText,
                    'opsi' => $options,
                    'kunci' => $kunci,
                    'pembahasan' => "Kunci jawaban {$kunci} dipilih karena selaras dengan {$rowTp} serta indikator {$taksonomi}.",
                    'level' => $level,
                    'indikator' => $indikator,
                    'bentuk' => $type,
                ];

                $kartu[] = [
                    'no_soal' => (string) $globalNo,
                    'elemen_cp' => (string) ($tpRow['elemen'] ?? "Elemen {$mapel}"),
                    'cp_tp' => $rowTp,
                    'materi' => $rowMateri,
                    'indikator' => $indikator,
                    'level' => $level,
                    'bentuk' => $type,
                    'stimulus' => $karakter === 'HOTS' ? "Perhatikan konteks pembelajaran {$rowMateri} di lingkungan SMA Negeri 1 Lengkong berikut." : '',
                    'uraian_soal' => $qText,
                    'opsi' => $options,
                    'kunci' => $kunci,
                    'pembahasan' => "Kunci jawaban {$kunci} dipilih karena selaras dengan {$rowTp} serta indikator {$taksonomi}.",
                    'skor_maks' => str_contains($type, 'Uraian') ? 10 : 2,
                    'sumber_materi' => (string) ($in['_grounded']['regulasi'] ?: "Analisis CP/TP & Modul Ajar {$mapel} Kelas {$in['grade']}"),
                ];

                $globalNo++;
            }

            $parts[] = [
                'jenis' => $type,
                'instruksi' => match (true) {
                    str_contains($type, 'Pilihan Ganda Kompleks') => 'Pilihlah lebih dari satu jawaban yang paling benar!',
                    str_contains($type, 'Pilihan Ganda') => 'Pilihlah satu jawaban yang paling tepat (A, B, C, ...)!',
                    str_contains($type, 'Benar/Salah') => 'Tentukan apakah pernyataan berikut Benar atau Salah!',
                    str_contains($type, 'Menjodohkan') => 'Pasangkan premis di sebelah kiri dengan pasangan yang tepat!',
                    default => 'Jawablah pertanyaan berikut secara jelas, analitis, dan sistematis!',
                },
                'soal' => $soalList,
            ];
        }

        return [
            'identitas' => [
                'mapel' => $mapel,
                'fase' => $in['fase'],
                'kelas' => $in['grade'],
                'tahun' => $in['academic_year_name'],
                'penyusun' => $in['author_name'],
                'taksonomi' => $taksonomi,
                'karakter' => $karakter,
            ],
            'kisi_kisi' => $kisi,
            'petunjuk_umum' => [
                'Berdoalah sebelum mulai mengerjakan naskah soal.',
                'Periksa kelengkapan nomor soal dan bacalah setiap stimulus secara teliti.',
                'Kerjakan soal yang paling dikuasai terlebih dahulu secara jujur dan mandiri.',
            ],
            'parts' => $parts,
            'kartu_soal' => $kartu,
        ];
    }

    /**
     * @param  array<string, mixed>  $in
     * @return array<string, mixed>
     */
    protected function buildKisiKisiFallback(array $in, string $mapel, string $topic, string $tp): array
    {
        $existingKisi = (array) ($in['_grounded']['kisi_kisi_rows'] ?? []);
        $groundedTps = (array) ($in['_grounded']['tp_list'] ?? []);
        $rows = [];

        if (! empty($existingKisi)) {
            foreach ($existingKisi as $idx => $kr) {
                $rows[] = [
                    'no' => $kr['no'] ?? ($idx + 1),
                    'kd_tp' => (string) ($kr['kd_tp'] ?? $kr['tp'] ?? $tp),
                    'materi' => (string) ($kr['materi'] ?? $topic),
                    'indikator' => (string) ($kr['indikator'] ?? "Menyelesaikan soal terkait {$topic}."),
                    'level' => (string) ($kr['level'] ?? 'L2'),
                    'bentuk' => (string) ($kr['bentuk'] ?? 'Pilihan Ganda'),
                    'no_soal' => (string) ($kr['no_soal'] ?? ($idx + 1)),
                ];
            }
            $qty = count($rows);
        } else {
            $qty = max(3, min(30, (int) ($in['jumlah_soal'] ?? 10)));
            $tpCount = count($groundedTps);
            for ($i = 1; $i <= $qty; $i++) {
                $tpRow = $tpCount > 0 ? $groundedTps[($i - 1) % $tpCount] : null;
                $rowMateri = trim((string) ($tpRow['materi_inti'] ?? '')) ?: "{$topic} (Submateri {$i})";
                $rowTp = $tpRow ? '['.($tpRow['kode_tp'] ?? 'TP').'] '.($tpRow['tujuan_pembelajaran'] ?? $tp) : $tp;
                $isEssay = $i > (int) floor($qty * 0.7);
                $rows[] = [
                    'no' => $i,
                    'kd_tp' => $rowTp,
                    'materi' => $rowMateri,
                    'indikator' => "Disajikan stimulus/permasalahan kontekstual terkait {$rowMateri}, peserta didik mampu menyelesaikannya secara tepat.",
                    'level' => $i % 3 === 0 ? 'L3' : ($i % 2 === 0 ? 'L2' : 'L1'),
                    'bentuk' => $isEssay ? 'Uraian' : 'Pilihan Ganda',
                    'no_soal' => (string) $i,
                ];
            }
        }

        return [
            'identitas' => [
                'mapel' => $mapel,
                'kelas' => $in['grade'],
                'fase' => $in['fase'],
                'semester' => $in['semester'],
                'jumlah_soal' => (string) $qty,
                'topik' => $topic,
                'tahun' => $in['academic_year_name'],
                'guru' => $in['author_name'],
            ],
            'tabel' => $rows,
        ];
    }

    /**
     * @param  array<string, mixed>  $in
     * @return array<string, mixed>
     */
    protected function buildKokurikulerFallback(array $in, string $schoolName, string $dimsStr): array
    {
        $model = ($in['model_kokurikuler'] ?? 'Gerakan 7KAIH') === 'Cara Lainnya'
            ? trim((string) ($in['custom_model'] ?? 'Pembinaan Karakter Sekolah'))
            : ($in['model_kokurikuler'] ?? 'Gerakan 7KAIH');
        $theme = trim((string) ($in['theme'] ?? 'Pembiasaan Karakter & Kebiasaan Hebat'));
        $topic = trim((string) ($in['topic'] ?? 'Aktualisasi Siswa Aktif & Berakhlak Mulia'));
        $kegiatanSumber = $in['kesiswaan_activities_text'] ?: 'Program Pembiasaan Siswa Kesiswaan (7 KAIH, Ekstrakurikuler, & Pembinaan Karakter)';
        $mapelTerkait = trim((string) ($in['related_subjects'] ?? $in['subject_name'] ?? 'Lintas Mata Pelajaran (PAI, PPKn, Bahasa Indonesia, Informatika, PJOK)'));

        return [
            'informasi_umum' => [
                'nama_kegiatan' => "{$theme}: {$topic}",
                'penyusun' => $in['author_name'],
                'institusi' => $schoolName,
                'tahun' => $in['academic_year_name'],
                'jenjang' => $in['jenjang'],
                'kelas_fase' => "Kelas {$in['grade']} / Fase {$in['fase']}",
                'waktu' => "Dilaksanakan terstruktur di luar jam intrakurikuler Semester {$in['semester']}",
                'keterkaitan_mapel' => $mapelTerkait,
                'model_kokurikuler' => $model,
                'sumber_kesiswaan' => $kegiatanSumber,
                'profil_lulusan' => "Penguatan karakter bermakna pada dimensi: {$dimsStr}.",
                'tema_cinta' => 'Cinta Allah, Cinta Sesama, dan Kepedulian Lingkungan Sekolah',
                'nilai_karakter' => 'Religius, Disiplin, Peduli, Kolaboratif, dan Bertanggung Jawab',
                'target_peserta' => "Peserta didik Kelas {$in['grade']} {$schoolName}",
                'sarana' => 'Jurnal kegiatan kesiswaan SIS-SMA1LE, lembar observasi pembina/wali kelas, serta sarana pembiasaan sekolah.',
            ],
            'deskripsi' => [
                'latar_belakang' => "Kegiatan kokurikuler \"{$topic}\" bertema \"{$theme}\" dirancang terintegrasi langsung dengan agenda nyata Bidang Kesiswaan {$schoolName} ({$kegiatanSumber}) guna memperkuat pengamalan karakter nyata siswa di luar pembelajaran tatap muka di kelas.",
                'keterkaitan_pembelajaran' => "Mengintegrasikan kompetensi lintas mata pelajaran ({$mapelTerkait}) ke dalam praktik nyata pembiasaan sekolah yang selaras dengan asesmen Kokurikuler Rapor Kurnas.",
                'relevansi_kehidupan' => 'Siswa mengalami langsung makna kepedulian sosial, kemandirian, kesehatan fisik/rohani, serta kolaborasi nyata sebagai bekal kecakapan hidup.',
            ],
            'tujuan' => [
                "Membiasakan peserta didik mengamalkan kegiatan {$kegiatanSumber} secara sadar, konsisten, dan bertanggung jawab.",
                "Mengembangkan dimensi {$dimsStr} melalui aksi nyata terstruktur berbasis Deep Learning.",
                'Meningkatkan sinergi pembinaan antara Kesiswaan, Pembina Ekstrakurikuler, Guru Mapel, dan Wali Kelas.',
            ],
            'capaian' => [
                'Peserta didik aktif berpartisipasi dalam agenda kesiswaan yang terjadwal dan terekam pada jurnal/presensi SIS-SMA1LE.',
                "Menunjukkan perilaku positif minimal pada kategori Cakap hingga Mahir untuk dimensi {$dimsStr}.",
            ],
            'bentuk_kegiatan' => "Dilaksanakan melalui model {$model} yang memadukan orientasi nilai, aksi pembiasaan lapangan berbasis kegiatan ({$kegiatanSumber}), serta refleksi jurnal dan portofolio di aplikasi SIS-SMA1LE.",
            'alur_kegiatan' => [
                ['tahap' => 'Persiapan (Orientasi Nilai)', 'deskripsi' => "Sosialisasi jadwal, pembagian kelompok/pendamping, dan penetapan target dimensi {$dimsStr} bersama Wali Kelas & Tim Kesiswaan.", 'waktu' => 'Minggu 1'],
                ['tahap' => 'Pelaksanaan (Aksi Nyata)', 'deskripsi' => "Pelaksanaan aktif agenda {$kegiatanSumber} dan dokumentasi bukti keikutsertaan siswa melalui SIS-SMA1LE.", 'waktu' => 'Terjadwal Rutin / Pekan Aktif'],
                ['tahap' => 'Refleksi (Deep Thinking)', 'deskripsi' => 'Siswa menuliskan pengalaman bermakna, tantangan, dan perubahan diri; pembina/wali kelas memberikan umpan balik reflektif.', 'waktu' => 'Akhir Bulan / Pertengahan Semester'],
                ['tahap' => 'Tindak Lanjut (Pembiasaan)', 'deskripsi' => 'Rekap capaian diselaraskan ke lembar Penilaian Kokurikuler Rapor Kurnas (Berkembang / Cakap / Mahir) oleh Wali Kelas.', 'waktu' => 'Akhir Semester'],
            ],
            'asesmen' => [
                'Observasi Sikap & Konsistensi Partisipasi Kegiatan Kesiswaan',
                'Rekap Kehadiran / Jurnal Kebiasaan / Laporan Pembina pada SIS-SMA1LE',
                'Jurnal Refleksi Diri & Penilaian Antarteman',
            ],
            'indikator_keberhasilan' => [
                'Minimal 85% peserta didik mengikuti kegiatan secara konsisten dan mengisi refleksi.',
                'Terlihat peningkatan disiplin, akhlak, serta keaktifan siswa dalam kegiatan sekolah.',
            ],
            'refleksi' => [
                'siswa' => [
                    "Perubahan kebiasaan positif apa yang paling terasa setelah mengikuti {$topic}?",
                    'Bagaimana komitmen saya untuk terus menjaga pembiasaan ini di rumah dan sekolah?',
                ],
                'guru' => [
                    'Sejauh mana koordinasi kegiatan Kesiswaan mendukung pembentukan Profil Lulusan siswa?',
                    'Pendampingan lanjutan apa yang perlu ditingkatkan bagi siswa kategori Berkembang?',
                ],
            ],
            'tindak_lanjut_dok' => 'Hasil rekap kegiatan Kesiswaan dan rubrik penilaian dimasukkan ke dokumentasi portofolio kelas serta menjadi dasar pengisian capaian Kokurikuler Rapor Kurnas.',
            'daftar_pustaka' => [
                'Kementerian Pendidikan Dasar dan Menengah. 2025. Panduan Kokurikuler & Penguatan Profil Lulusan Jenjang SMA.',
                "Tim Kesiswaan & Kurikulum {$schoolName}. {$in['academic_year_name']}. Program Pembinaan Karakter Siswa.",
            ],
        ];
    }

    protected function inferFaseFromGrade(string $grade, string $jenjang): string
    {
        $g = strtoupper(trim($grade));
        if (in_array($g, ['X', '10'], true)) {
            return 'E';
        }
        if (in_array($g, ['XI', 'XII', '11', '12', '13'], true)) {
            return 'F';
        }
        if (in_array($g, ['7', '8', '9', 'VII', 'VIII', 'IX'], true)) {
            return 'D';
        }
        if (in_array($g, ['5', '6'], true)) {
            return 'C';
        }
        if (in_array($g, ['3', '4'], true)) {
            return 'B';
        }
        if (in_array($g, ['1', '2'], true)) {
            return 'A';
        }

        return strtoupper($jenjang) === 'SMA' ? 'E' : 'F';
    }

    protected function gradeToRoman(string $grade): string
    {
        return match (trim($grade)) {
            '10' => 'X',
            '11' => 'XI',
            '12' => 'XII',
            default => in_array(strtoupper(trim($grade)), ['X', 'XI', 'XII'], true) ? strtoupper(trim($grade)) : 'X',
        };
    }

    protected function mapQuestionType(string $rawType): string
    {
        return str_contains($rawType, 'Uraian') || str_contains($rawType, 'Essay') ? 'essay' : 'multiple_choice';
    }

    protected function mapCognitiveLevel(string $rawLevel): string
    {
        $u = strtoupper($rawLevel);
        if (str_contains($u, 'L3') || str_contains($u, 'C4') || str_contains($u, 'C5') || str_contains($u, 'C6') || str_contains($u, 'HOTS')) {
            return 'L3';
        }
        if (str_contains($u, 'L1') || str_contains($u, 'C1') || str_contains($u, 'C2') || str_contains($u, 'LOTS')) {
            return 'L1';
        }

        return 'L2';
    }

    /**
     * @param  array<int|string, mixed>  $rawOptions
     * @return array<string, string>|null
     */
    protected function normalizeOptionsArray(array $rawOptions): ?array
    {
        if (empty($rawOptions)) {
            return null;
        }

        $letters = ['A', 'B', 'C', 'D', 'E'];
        $mapped = [];
        $idx = 0;

        foreach ($rawOptions as $k => $v) {
            $text = trim((string) $v);
            if ($text === '') {
                continue;
            }
            if (is_string($k) && in_array(strtoupper($k), $letters, true)) {
                $mapped[strtoupper($k)] = preg_replace('/^[A-Ea-e][.)]\s*/', '', $text) ?? $text;
            } elseif (isset($letters[$idx])) {
                $mapped[$letters[$idx]] = preg_replace('/^[A-Ea-e][.)]\s*/', '', $text) ?? $text;
                $idx++;
            }
        }

        return ! empty($mapped) ? $mapped : null;
    }

    protected function cleanInputText(mixed $val): string
    {
        $text = trim((string) $val);

        return $text !== '' ? $text : '(Sesuaikan standar Kurikulum Merdeka SMA yang relevan)';
    }

    protected function resolveImageDataUri(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        $clean = ltrim($path, '/');
        $candidates = [
            Storage::disk('public')->exists($clean) ? Storage::disk('public')->path($clean) : null,
            file_exists(public_path('storage/'.$clean)) ? public_path('storage/'.$clean) : null,
            file_exists(public_path($clean)) ? public_path($clean) : null,
        ];

        foreach ($candidates as $file) {
            if ($file && is_file($file)) {
                $mime = @mime_content_type($file) ?: 'image/png';
                $raw = @file_get_contents($file);
                if ($raw !== false) {
                    return 'data:'.$mime.';base64,'.base64_encode($raw);
                }
            }
        }

        return null;
    }
}
