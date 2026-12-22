<?php

namespace App\Services;

use App\Models\CourseClass;
use App\Models\KurnasCocurricularProject;
use App\Models\KurnasCocurricularScore;
use App\Models\KurnasCourseScore;
use App\Models\KurnasExtracurricularScore;
use App\Models\KurnasHomeroomRecord;
use App\Models\KurnasSetting;
use App\Models\KurnasSubjectCombine;
use App\Models\KurnasSubjectGroup;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use Illuminate\Support\Collection;

/**
 * Layanan terpusat untuk menyusun payload Rapor Kurnas siswa agar
 * cetakan resmi, Rapor Saya (siswa/ortu login), dan Portal Orang Tua
 * menampilkan kelompok mapel, urutan, nilai, serta capaian yang seragam.
 */
class KurnasReportDataService
{
    /**
     * Ambil daftar struktur kelompok mata pelajaran aktif terurut (A -> B -> C, lalu order_number).
     *
     * @return Collection<int, KurnasSubjectGroup>
     */
    public function getOrderedSubjectGroups(bool $transcriptOnly = false): Collection
    {
        $query = KurnasSubjectGroup::with('subject')->where('is_active', true);
        if ($transcriptOnly) {
            $query->where('is_transcript', true);
        }
        $groups = $query->orderBy('group_type')->orderBy('order_number')->get();

        if ($groups->isEmpty()) {
            $groups = KurnasSubjectGroup::with('subject')->orderBy('group_type')->orderBy('order_number')->get();
        }

        return $groups;
    }

    /**
     * Ambil proyek & capaian kokurikuler siswa untuk semester aktif.
     *
     * @return array{projects: Collection<int, KurnasCocurricularProject>, scores: Collection<int, KurnasCocurricularScore>}
     */
    public function buildStudentCocurricularData(Student $student, ?SchoolClass $schoolClass, KurnasSetting $setting): array
    {
        $grade = $schoolClass->grade ?? 'X';
        $projectsQuery = KurnasCocurricularProject::with('coordinator')
            ->where('grade', $grade)
            ->where('semester', $setting->semester)
            ->where(function ($q) use ($schoolClass): void {
                $q->whereNull('school_class_id');
                if ($schoolClass) {
                    $q->orWhere('school_class_id', $schoolClass->id);
                }
            });

        if ($setting->academic_year_id && (clone $projectsQuery)->where('academic_year_id', $setting->academic_year_id)->exists()) {
            $projectsQuery->where('academic_year_id', $setting->academic_year_id);
        }

        $projects = $projectsQuery->get();
        $scores = KurnasCocurricularScore::where('student_id', $student->id)
            ->get()
            ->keyBy('project_id');

        return [
            'projects' => $projects,
            'scores' => $scores,
        ];
    }

    /**
     * Susun data akademik inti siswa (identik dengan format cetak Rapor Resmi e-Rapor SMA 2025.1).
     *
     * @return array<string, mixed>
     */
    public function buildStudentAcademicData(
        Student $student,
        ?SchoolClass $schoolClass,
        KurnasSetting $setting,
        bool $includeUnmappedScoredSubjects = false
    ): array {
        $subjectGroups = $this->getOrderedSubjectGroups();

        $scores = KurnasCourseScore::with(['courseClass.subject', 'courseClass.teacher'])
            ->where('student_id', $student->id)
            ->where('semester', $setting->semester)
            ->when($setting->academic_year_id, function ($q, $ayId) use ($student, $setting): void {
                if (KurnasCourseScore::where('student_id', $student->id)
                    ->where('semester', $setting->semester)
                    ->where('academic_year_id', $ayId)
                    ->exists()) {
                    $q->where('academic_year_id', $ayId);
                }
            })
            ->get();

        $hasScoreValue = static fn ($sc): bool => $sc->score !== null || trim((string) $sc->full_description) !== '';
        $scoredSubjectIds = $scores
            ->filter($hasScoreValue)
            ->map(fn ($sc) => $sc->courseClass->subject_id ?? null)
            ->filter()
            ->unique()
            ->values();

        $classScoredSubjectIds = collect();
        $classSubjectIds = collect();
        if ($schoolClass) {
            $allClassCourses = CourseClass::where('class_id', $schoolClass->id)->get(['id', 'subject_id', 'is_active']);
            $classSubjectIds = $allClassCourses->where('is_active', true)->pluck('subject_id')->unique()->values();

            $allClassCourseIds = $allClassCourses->pluck('id');
            if ($allClassCourseIds->isNotEmpty()) {
                $classScoreQuery = KurnasCourseScore::whereIn('course_class_id', $allClassCourseIds)
                    ->where('semester', $setting->semester)
                    ->where(function ($q): void {
                        $q->whereNotNull('score')->orWhere(function ($sq): void {
                            $sq->whereNotNull('full_description')->where('full_description', '!=', '');
                        });
                    });
                if ($setting->academic_year_id && (clone $classScoreQuery)->where('academic_year_id', $setting->academic_year_id)->exists()) {
                    $classScoreQuery->where('academic_year_id', $setting->academic_year_id);
                }
                $scoredCcIds = $classScoreQuery->distinct()->pluck('course_class_id');
                if ($scoredCcIds->isNotEmpty()) {
                    $classScoredSubjectIds = $allClassCourses->whereIn('id', $scoredCcIds)->pluck('subject_id')->unique()->values();
                }
            }
        }

        // Ikuti e-Rapor SMA: tampilkan hanya mapel bernilai/bercapaian siswa,
        // fallback ke mapel bernilai milik kelas -> mapel aktif kelas bila input kelas masih kosong.
        $allowedSubjectIds = match (true) {
            $scoredSubjectIds->isNotEmpty() => $scoredSubjectIds,
            $classScoredSubjectIds->isNotEmpty() => $classScoredSubjectIds,
            default => $classSubjectIds,
        };

        if ($allowedSubjectIds->isNotEmpty()) {
            $filtered = $subjectGroups->filter(fn ($sg): bool => $allowedSubjectIds->contains($sg->subject_id))->values();
            if ($filtered->isNotEmpty()) {
                $subjectGroups = $filtered;
            }
        }

        if ($includeUnmappedScoredSubjects && $scoredSubjectIds->isNotEmpty()) {
            $subjectGroups = $this->appendMissingScoredSubjectGroups($subjectGroups, $scores);
        }

        $orderIndex = [];
        foreach ($subjectGroups->values() as $idx => $sg) {
            $orderIndex[(int) $sg->subject_id] = $idx;
        }
        $scores = $scores
            ->filter($hasScoreValue)
            ->sortBy([
                fn ($sc): int => $orderIndex[(int) ($sc->courseClass?->subject_id ?? 0)] ?? 9999,
                fn ($sc): int => $sc->score !== null ? 0 : 1,
            ])
            ->unique(fn ($sc) => $sc->courseClass?->subject_id ?? $sc->id)
            ->values();

        $combinedSubjects = collect();
        if ($setting->combine_science_social && ($schoolClass->grade ?? 'X') === 'X') {
            $combinedSubjects = KurnasSubjectCombine::where('grade', 'X')->where('is_active', true)->get();
        }

        $extracurriculars = KurnasExtracurricularScore::with('extracurricular')
            ->where('student_id', $student->id)
            ->where('semester', $setting->semester)
            ->get();

        $homeroom = KurnasHomeroomRecord::where('student_id', $student->id)
            ->where('semester', $setting->semester)
            ->first();

        return compact('subjectGroups', 'scores', 'combinedSubjects', 'extracurriculars', 'homeroom');
    }

    /**
     * Bangun struktur seksi rapor siap-tampil untuk Portal Siswa dan Portal Orang Tua
     * agar kelompok (Wajib, Pilihan, Muatan Lokal) dan penomorannya persis sama dengan lembar cetak.
     *
     * @return array<string, mixed>
     */
    public function buildStudentPortalPayload(Student $student, ?KurnasSetting $setting = null): array
    {
        $setting = $setting ?: (KurnasSetting::where('is_active', true)->first() ?? KurnasSetting::latest('id')->first());
        $schoolClass = $student->schoolClass;

        $hasPersistedSetting = (bool) $setting;
        $setting = $setting ?: new KurnasSetting([
            'semester' => '1',
            'cocurricular_mode' => 'kokurikuler_2025',
            'is_published_to_students' => true,
        ]);

        $academic = $this->buildStudentAcademicData($student, $schoolClass, $setting, true);
        if (! $hasPersistedSetting && ! $academic['homeroom']) {
            $academic['homeroom'] = KurnasHomeroomRecord::where('student_id', $student->id)
                ->latest('id')
                ->first();
        }
        $academicSections = $this->buildAcademicDisplaySections(
            $academic['subjectGroups'],
            $academic['scores'],
            $academic['combinedSubjects'],
            $setting
        );

        $coco = $this->buildStudentCocurricularData($student, $schoolClass, $setting);
        $cocurricularItems = collect();
        foreach ($coco['projects'] as $proj) {
            /** @var KurnasCocurricularScore|null $cScore */
            $cScore = $coco['scores']->get($proj->id);
            if (! $cScore) {
                continue;
            }
            $scoped = $cScore->scopedDimensionsFor($proj);
            $cocurricularItems->push([
                'project' => $proj,
                'score_model' => $cScore,
                'theme' => $proj->theme ?: 'Kokurikuler',
                'title' => $proj->title ?: ($proj->theme ?: 'Kegiatan Kokurikuler'),
                'goal' => $proj->final_goal ?: $proj->description,
                'narrative' => $cScore->resolveDisplayNarrative($proj),
                'dimension_scores' => $scoped['dimension_scores'],
                'subdimension_scores' => $scoped['subdimension_scores'],
                'summary_predicate' => $cScore->summary_predicate,
            ]);
        }

        $numericScores = $academic['scores']->pluck('score')->filter(fn ($v): bool => $v !== null);
        $averageScore = $numericScores->isNotEmpty()
            ? round((float) $numericScores->avg(), 1)
            : null;

        return [
            'subjectGroups' => $academic['subjectGroups'],
            'academicSections' => $academicSections,
            'scores' => $academic['scores'],
            'combinedSubjects' => $academic['combinedSubjects'],
            'extracurriculars' => $academic['extracurriculars'],
            'homeroom' => $academic['homeroom'],
            'cocurricularItems' => $cocurricularItems,
            'averageScore' => $averageScore,
        ];
    }

    /**
     * Susun baris nilai dikelompokkan per `group_type` dengan nomor urut berkelanjutan 1..N.
     *
     * @param  Collection<int, KurnasSubjectGroup>  $subjectGroups
     * @param  Collection<int, KurnasCourseScore>  $scores
     * @param  Collection<int, KurnasSubjectCombine>  $combinedSubjects
     * @return array<int, array{group_type: string, group_name: string, rows: array<int, array<string, mixed>>}>
     */
    public function buildAcademicDisplaySections(
        Collection $subjectGroups,
        Collection $scores,
        Collection $combinedSubjects,
        KurnasSetting $setting
    ): array {
        $scoreMap = $scores
            ->filter(fn ($sc) => $sc->courseClass?->subject_id)
            ->sortBy(fn ($sc): int => $sc->score !== null ? 1 : 0)
            ->keyBy(fn ($sc) => $sc->courseClass->subject_id);

        $combinedSourceIds = $combinedSubjects
            ->flatMap(fn ($cb) => is_array($cb->source_subject_ids) ? $cb->source_subject_ids : [])
            ->unique()
            ->values();

        $groupedSubjects = $subjectGroups->groupBy('group_type');
        $sections = [];
        $no = 1;
        $renderedCombined = false;

        foreach ($groupedSubjects as $groupType => $groups) {
            $hasNonCombinedRow = $groups->contains(fn ($sg): bool => ! $combinedSourceIds->contains($sg->subject_id));
            $includeCombinedHere = ! $renderedCombined && $combinedSubjects->isNotEmpty();

            if (! $hasNonCombinedRow && ! $includeCombinedHere) {
                continue;
            }

            $rows = [];
            if ($includeCombinedHere) {
                $renderedCombined = true;
                foreach ($combinedSubjects as $cb) {
                    $srcIds = is_array($cb->source_subject_ids) ? $cb->source_subject_ids : [];
                    $cbScores = $scores->filter(fn ($sc): bool => in_array($sc->courseClass->subject_id ?? 0, $srcIds, true));
                    $validNumeric = $cbScores->whereNotNull('score');
                    $cbAvg = $validNumeric->isNotEmpty() ? round((float) $validNumeric->avg('score')) : null;
                    $cbDesc = $cbScores
                        ->filter(fn ($sc): bool => filled($sc->full_description))
                        ->map(fn ($sc): string => ($sc->courseClass->subject->name ?? '').': '.$sc->full_description)
                        ->implode("\n");

                    $rows[] = [
                        'no' => $no++,
                        'subject_id' => 0,
                        'name' => $cb->combined_name,
                        'teacher_name' => 'Tim Mapel Terpadu',
                        'score' => $cbAvg,
                        'description' => $cbDesc ?: '-',
                        'is_combined' => true,
                    ];
                }
            }

            foreach ($groups as $sg) {
                if ($combinedSourceIds->contains($sg->subject_id)) {
                    continue;
                }
                /** @var KurnasCourseScore|null $sc */
                $sc = $scoreMap->get($sg->subject_id);
                if (! $sc || ($sc->score === null && trim((string) $sc->full_description) === '')) {
                    continue;
                }

                $rows[] = [
                    'no' => $no++,
                    'subject_id' => (int) $sg->subject_id,
                    'name' => $sg->resolvedName(),
                    'teacher_name' => $sc->courseClass?->teacher?->name ?? 'Guru Pengampu',
                    'score' => $sc->score !== null ? (float) $sc->score : null,
                    'description' => trim((string) ($sc->full_description ?: ($sc->optimal_description ?: ($sc->improvement_description ?: '')))) ?: '-',
                    'is_combined' => false,
                ];
            }

            if (! empty($rows)) {
                $sections[] = [
                    'group_type' => (string) $groupType,
                    'group_name' => $setting->subjectGroupName((string) $groupType),
                    'rows' => $rows,
                ];
            }
        }

        return $sections;
    }

    /**
     * Tambahkan mapping sementara untuk mapel bernilai yang belum terdaftar di kurnas_subject_groups
     * (menjaga kompatibilitas data uji/minimal tanpa mengaktifkan duplikat Seni Budaya).
     *
     * @param  Collection<int, KurnasSubjectGroup>  $subjectGroups
     * @param  Collection<int, KurnasCourseScore>  $scores
     * @return Collection<int, KurnasSubjectGroup>
     */
    protected function appendMissingScoredSubjectGroups(Collection $subjectGroups, Collection $scores): Collection
    {
        $presentIds = $subjectGroups->pluck('subject_id')->map(fn ($id): int => (int) $id)->all();
        $hasCanonicalSeni = $subjectGroups->contains(
            fn (KurnasSubjectGroup $sg): bool => mb_strtolower(trim((string) ($sg->subject?->name ?? $sg->display_name ?? ''))) === 'seni dan budaya'
        );

        $extra = [];
        $offset = 900;
        foreach ($scores as $sc) {
            $sub = $sc->courseClass?->subject;
            if (! ($sub instanceof Subject) || in_array((int) $sub->id, $presentIds, true)) {
                continue;
            }
            if ($hasCanonicalSeni && mb_strtolower(trim((string) $sub->name)) === 'seni budaya') {
                continue;
            }
            if ($sc->score === null && trim((string) $sc->full_description) === '') {
                continue;
            }

            $presentIds[] = (int) $sub->id;
            $rawGroup = strtolower(trim((string) $sub->group));
            $groupType = match (true) {
                $rawGroup === 'b' || str_contains($rawGroup, 'pilihan') => 'B',
                $rawGroup === 'c' || $rawGroup === 'f' || str_contains($rawGroup, 'lokal') || str_contains($rawGroup, 'muatan') => 'C',
                default => 'A',
            };

            $synthetic = new KurnasSubjectGroup([
                'subject_id' => $sub->id,
                'group_type' => $groupType,
                'display_name' => $sub->name,
                'short_name' => $sub->code,
                'order_number' => $offset++,
                'is_transcript' => true,
                'is_active' => true,
            ]);
            $synthetic->setRelation('subject', $sub);
            $extra[] = $synthetic;
        }

        if (empty($extra)) {
            return $subjectGroups;
        }

        return $subjectGroups
            ->concat($extra)
            ->sortBy(fn (KurnasSubjectGroup $sg): array => [
                (string) $sg->group_type,
                (int) $sg->order_number,
                (int) $sg->subject_id,
            ])
            ->values();
    }
}
