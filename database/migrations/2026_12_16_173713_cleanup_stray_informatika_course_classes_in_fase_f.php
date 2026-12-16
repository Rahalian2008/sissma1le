<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel relasi selain kurnas_course_scores yang mereferensikan course_class_id.
     *
     * @var array<int, string>
     */
    private const COURSE_CLASS_CHILD_TABLES = [
        'academic_supervisions',
        'annual_programs',
        'curriculum_timetable_allocations',
        'lesson_plans',
        'lms_assignments',
        'lms_course_teacher_reflections',
        'lms_discussions',
        'lms_materials',
        'lms_quizzes',
        'lms_student_security_blocks',
        'lms_subject_attendances',
        'lms_zoom_meetings',
        'remediation_enrichment_plans',
        'student_portfolios',
        'teacher_reflections',
        'teaching_journals',
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('course_classes')
            || ! Schema::hasTable('subjects')
            || ! Schema::hasTable('school_classes')
            || ! Schema::hasTable('teachers')) {
            return;
        }

        DB::transaction(function (): void {
            $subjectsById = DB::table('subjects')->get()->keyBy('id');
            $subjectsActiveOrdered = DB::table('subjects')
                ->where('is_active', true)
                ->orderBy('name')
                ->get()
                ->values();

            $teachersById = DB::table('teachers')->get()->keyBy('id');
            $teachersActive = DB::table('teachers')
                ->where('is_active', true)
                ->orderBy('id')
                ->get()
                ->values();

            $informatikaSubject = $subjectsById->first(
                fn (object $s): bool => $this->normName((string) $s->name) === 'informatika'
            );
            $inflSubject = $subjectsById->first(
                fn (object $s): bool => $this->normName((string) $s->name) === 'informatika tingkat lanjut'
            );

            $childTables = array_values(array_filter(
                self::COURSE_CLASS_CHILD_TABLES,
                fn (string $table): bool => Schema::hasTable($table) && Schema::hasColumn($table, 'course_class_id')
            ));
            $hasScoresTable = Schema::hasTable('kurnas_course_scores');

            // 1. Rapikan Informatika -> Informatika Tingkat Lanjut untuk Kelas XI & XII
            if ($informatikaSubject && $inflSubject) {
                $faseFClassIds = DB::table('school_classes')
                    ->get(['id', 'grade'])
                    ->filter(fn (object $c): bool => in_array(strtoupper(trim((string) $c->grade)), ['XI', 'XII'], true))
                    ->pluck('id')
                    ->all();

                $faseFCourses = DB::table('course_classes')
                    ->whereIn('class_id', $faseFClassIds)
                    ->whereIn('subject_id', [$informatikaSubject->id, $inflSubject->id])
                    ->orderBy('id')
                    ->get()
                    ->groupBy(fn (object $c): string => $c->class_id.'|'.$c->academic_year_id);

                foreach ($faseFCourses as $group) {
                    $winner = $this->pickFaseFInformatikaWinner(
                        $group,
                        (int) $inflSubject->id,
                        $teachersById,
                        $childTables
                    );

                    if (! $winner) {
                        continue;
                    }

                    // Pindahkan nilai & hapus/nonaktifkan duplikat terlebih dahulu
                    foreach ($group as $candidate) {
                        if ((int) $candidate->id === (int) $winner->id) {
                            continue;
                        }
                        $this->mergeAndRemoveCourseClass(
                            (int) $candidate->id,
                            (int) $winner->id,
                            $hasScoresTable,
                            $childTables
                        );
                    }

                    if ((int) $winner->subject_id !== (int) $inflSubject->id) {
                        DB::table('course_classes')
                            ->where('id', $winner->id)
                            ->update([
                                'subject_id' => $inflSubject->id,
                                'is_active' => true,
                                'updated_at' => now(),
                            ]);

                        if (Schema::hasTable('curriculum_timetable_allocations')) {
                            DB::table('curriculum_timetable_allocations')
                                ->where('course_class_id', $winner->id)
                                ->where('subject_id', $informatikaSubject->id)
                                ->update([
                                    'subject_id' => $inflSubject->id,
                                    'updated_at' => now(),
                                ]);
                        }

                        if (Schema::hasTable('curriculum_timetable_entries')) {
                            DB::table('curriculum_timetable_entries')
                                ->where('school_class_id', $winner->class_id)
                                ->where('teacher_id', $winner->teacher_id)
                                ->where('subject_id', $informatikaSubject->id)
                                ->update([
                                    'subject_id' => $inflSubject->id,
                                    'updated_at' => now(),
                                ]);
                        }
                    }
                }

                $this->migrateFaseFLearningGoals(
                    (int) $informatikaSubject->id,
                    (int) $inflSubject->id,
                    $teachersById
                );
            }

            // 2. Bersihkan mapel rombel round-robin kosong hasil tombol Sinkron Mapel sebelumnya
            if ($teachersActive->isNotEmpty() && $subjectsActiveOrdered->isNotEmpty()) {
                $roundRobinTeacherBySubject = [];
                foreach ($subjectsActiveOrdered as $idx => $sub) {
                    $roundRobinTeacherBySubject[$sub->id] = (int) $teachersActive[$idx % $teachersActive->count()]->id;
                }

                $allCourses = DB::table('course_classes')->get();
                foreach ($allCourses as $cc) {
                    $expectedRrTeacher = $roundRobinTeacherBySubject[$cc->subject_id] ?? null;
                    if (! $expectedRrTeacher || (int) $cc->teacher_id !== $expectedRrTeacher) {
                        continue;
                    }

                    $teacher = $teachersById->get($cc->teacher_id);
                    $subject = $subjectsById->get($cc->subject_id);
                    if (! $teacher || ! $subject) {
                        continue;
                    }

                    $teachingSubject = trim((string) ($teacher->teaching_subject ?? ''));
                    if ($teachingSubject === '' || $this->teacherMatchesSubjectName($teachingSubject, (string) $subject->name)) {
                        continue;
                    }

                    if ($this->hasNonScoreReferences((int) $cc->id, $childTables)) {
                        continue;
                    }

                    $scoreCount = $hasScoresTable
                        ? DB::table('kurnas_course_scores')->where('course_class_id', $cc->id)->count()
                        : 0;

                    if ($scoreCount === 0) {
                        DB::table('course_classes')->where('id', $cc->id)->delete();
                    }
                }
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Pembersihan data duplikat/inkonsisten bersifat searah.
    }

    /**
     * @param  Collection<int, object>  $group
     * @param  Collection<int|string, object>  $teachersById
     * @param  array<int, string>  $childTables
     */
    private function pickFaseFInformatikaWinner(
        $group,
        int $inflSubjectId,
        $teachersById,
        array $childTables
    ): ?object {
        return $group->sortBy(function (object $cc) use ($inflSubjectId, $teachersById, $childTables): int {
            $teacher = $teachersById->get($cc->teacher_id);
            $isItTeacher = $teacher && $this->teacherMatchesSubjectName((string) ($teacher->teaching_subject ?? ''), 'Informatika');
            $isAlreadyInfl = (int) $cc->subject_id === $inflSubjectId;
            $hasUsage = $this->hasNonScoreReferences((int) $cc->id, $childTables);

            if ($isAlreadyInfl && $isItTeacher) {
                return 0;
            }
            if ($isItTeacher && $hasUsage) {
                return 1;
            }
            if ($isItTeacher) {
                return 2;
            }
            if ($isAlreadyInfl && $hasUsage) {
                return 3;
            }
            if ($hasUsage) {
                return 4;
            }
            if ($isAlreadyInfl) {
                return 5;
            }

            return 6;
        })->first();
    }

    /**
     * @param  array<int, string>  $childTables
     */
    private function mergeAndRemoveCourseClass(
        int $sourceCcId,
        int $targetCcId,
        bool $hasScoresTable,
        array $childTables
    ): void {
        if ($hasScoresTable) {
            $sourceScores = DB::table('kurnas_course_scores')->where('course_class_id', $sourceCcId)->get();
            foreach ($sourceScores as $src) {
                $existing = DB::table('kurnas_course_scores')
                    ->where('course_class_id', $targetCcId)
                    ->where('student_id', $src->student_id)
                    ->where('semester', $src->semester)
                    ->first();

                if ($existing) {
                    $updates = [];
                    if (($existing->score === null || (float) $existing->score <= 0.0) && $src->score !== null && (float) $src->score > 0.0) {
                        $updates['score'] = $src->score;
                    }
                    if ($existing->mid_term_score === null && $src->mid_term_score !== null) {
                        $updates['mid_term_score'] = $src->mid_term_score;
                    }
                    foreach (['optimal_description', 'improvement_description', 'full_description', 'mid_term_description'] as $textCol) {
                        if (trim((string) ($existing->{$textCol} ?? '')) === '' && trim((string) ($src->{$textCol} ?? '')) !== '') {
                            $updates[$textCol] = $src->{$textCol};
                        }
                    }
                    foreach (['optimal_tp_ids', 'improvement_tp_ids'] as $jsonCol) {
                        if ((empty($existing->{$jsonCol}) || $existing->{$jsonCol} === '[]') && ! empty($src->{$jsonCol}) && $src->{$jsonCol} !== '[]') {
                            $updates[$jsonCol] = $src->{$jsonCol};
                        }
                    }
                    if (! empty($updates)) {
                        $updates['updated_at'] = now();
                        DB::table('kurnas_course_scores')->where('id', $existing->id)->update($updates);
                    }
                    DB::table('kurnas_course_scores')->where('id', $src->id)->delete();
                } else {
                    DB::table('kurnas_course_scores')
                        ->where('id', $src->id)
                        ->update([
                            'course_class_id' => $targetCcId,
                            'updated_at' => now(),
                        ]);
                }
            }
        }

        if ($this->hasNonScoreReferences($sourceCcId, $childTables)) {
            DB::table('course_classes')
                ->where('id', $sourceCcId)
                ->update(['is_active' => false, 'updated_at' => now()]);

            return;
        }

        DB::table('course_classes')->where('id', $sourceCcId)->delete();
    }

    /**
     * @param  Collection<int|string, object>  $teachersById
     */
    private function migrateFaseFLearningGoals(int $informatikaId, int $inflId, $teachersById): void
    {
        if (! Schema::hasTable('kurnas_learning_goals')) {
            return;
        }

        $wrongGoals = DB::table('kurnas_learning_goals')
            ->where('subject_id', $informatikaId)
            ->get()
            ->filter(fn (object $g): bool => in_array(strtoupper(trim((string) $g->grade)), ['XI', 'XII'], true));

        foreach ($wrongGoals as $goal) {
            $duplicate = DB::table('kurnas_learning_goals')
                ->where('subject_id', $inflId)
                ->where('fase', $goal->fase)
                ->where('grade', $goal->grade)
                ->where('semester', $goal->semester)
                ->where('code', $goal->code)
                ->exists();

            if ($duplicate) {
                DB::table('kurnas_learning_goals')->where('id', $goal->id)->delete();
            } else {
                DB::table('kurnas_learning_goals')
                    ->where('id', $goal->id)
                    ->update(['subject_id' => $inflId, 'updated_at' => now()]);
            }
        }

        // Pastikan teacher_id TP Informatika Tingkat Lanjut merujuk ke guru Informatika asli di tingkat terkait
        foreach (['XI', 'XII'] as $grade) {
            $classIds = DB::table('school_classes')
                ->get(['id', 'grade'])
                ->filter(fn (object $c): bool => strtoupper(trim((string) $c->grade)) === $grade)
                ->pluck('id')
                ->all();

            if (empty($classIds)) {
                continue;
            }

            $realTeacherId = DB::table('course_classes')
                ->where('subject_id', $inflId)
                ->where('is_active', true)
                ->whereIn('class_id', $classIds)
                ->get(['teacher_id'])
                ->first(function (object $cc) use ($teachersById): bool {
                    $t = $teachersById->get($cc->teacher_id);

                    return $t && $this->teacherMatchesSubjectName((string) ($t->teaching_subject ?? ''), 'Informatika');
                })?->teacher_id;

            if ($realTeacherId) {
                DB::table('kurnas_learning_goals')
                    ->where('subject_id', $inflId)
                    ->where('grade', $grade)
                    ->update(['teacher_id' => $realTeacherId, 'updated_at' => now()]);
            }
        }
    }

    /**
     * @param  array<int, string>  $childTables
     */
    private function hasNonScoreReferences(int $courseClassId, array $childTables): bool
    {
        foreach ($childTables as $table) {
            if (DB::table($table)->where('course_class_id', $courseClassId)->exists()) {
                return true;
            }
        }

        return false;
    }

    private function teacherMatchesSubjectName(string $teachingSubject, string $subjectName): bool
    {
        $teachNorm = $this->normName($teachingSubject);
        $subjNorm = $this->normName($subjectName);

        if ($teachNorm === '' || $subjNorm === '') {
            return false;
        }

        if ($teachNorm === $subjNorm) {
            return true;
        }

        if ($subjNorm === 'informatika tingkat lanjut' && $teachNorm === 'informatika') {
            return true;
        }

        $teachAdv = str_contains($teachNorm, 'tingkat lanjut');
        $subjAdv = str_contains($subjNorm, 'tingkat lanjut');
        if ($teachAdv !== $subjAdv) {
            return false;
        }

        return str_contains($subjNorm, $teachNorm) || str_contains($teachNorm, $subjNorm);
    }

    private function normName(string $name): string
    {
        return trim((string) preg_replace('/\s+/', ' ', (string) preg_replace('/[^a-z0-9\s]/', ' ', strtolower($name))));
    }
};
