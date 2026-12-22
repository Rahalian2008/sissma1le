<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('subjects') || ! Schema::hasTable('kurnas_subject_groups') || ! Schema::hasTable('course_classes')) {
            return;
        }

        $subjects = DB::table('subjects')->orderBy('id')->get();
        $canonical = $subjects->firstWhere('code', 'SNB-SMA')
            ?? $subjects->first(fn ($s): bool => mb_strtolower(trim((string) $s->name)) === 'seni dan budaya');
        $duplicate = $subjects->firstWhere('code', 'SENI-BUD')
            ?? $subjects->first(fn ($s): bool => mb_strtolower(trim((string) $s->name)) === 'seni budaya');

        if (! $canonical || ! $duplicate || $canonical->id === $duplicate->id) {
            return;
        }

        DB::transaction(function () use ($canonical, $duplicate): void {
            // 1. Pastikan mapping Rapor Kurnas memakai "Seni dan Budaya" (Kelompok A) dan menonaktifkan duplikat "Seni Budaya"
            DB::table('kurnas_subject_groups')
                ->where('subject_id', $canonical->id)
                ->update([
                    'is_active' => true,
                    'is_transcript' => true,
                    'updated_at' => now(),
                ]);

            DB::table('kurnas_subject_groups')
                ->where('subject_id', $duplicate->id)
                ->update([
                    'is_active' => false,
                    'is_transcript' => false,
                    'updated_at' => now(),
                ]);

            // 2. Migrasikan Tujuan Pembelajaran (jika ada yang terlanjur tercatat pada Seni Budaya duplikat)
            if (Schema::hasTable('kurnas_learning_goals')) {
                $dupGoals = DB::table('kurnas_learning_goals')->where('subject_id', $duplicate->id)->get();
                foreach ($dupGoals as $dg) {
                    $existingGoal = DB::table('kurnas_learning_goals')
                        ->where('subject_id', $canonical->id)
                        ->where('fase', $dg->fase)
                        ->where('grade', $dg->grade)
                        ->where('semester', $dg->semester)
                        ->where('code', $dg->code)
                        ->first();

                    if ($existingGoal) {
                        DB::table('kurnas_learning_goals')->where('id', $dg->id)->delete();
                    } else {
                        DB::table('kurnas_learning_goals')->where('id', $dg->id)->update([
                            'subject_id' => $canonical->id,
                            'updated_at' => now(),
                        ]);
                    }
                }
            }

            // 3. Migrasikan nilai rapor (kurnas_course_scores) dari CourseClass duplikat ke "Seni dan Budaya"
            if (Schema::hasTable('kurnas_course_scores')) {
                $dupCourses = DB::table('course_classes')->where('subject_id', $duplicate->id)->get();
                foreach ($dupCourses as $dupCc) {
                    $srcScores = DB::table('kurnas_course_scores')->where('course_class_id', $dupCc->id)->get();
                    if ($srcScores->isEmpty()) {
                        continue;
                    }

                    $targetCc = DB::table('course_classes')
                        ->where('class_id', $dupCc->class_id)
                        ->where('subject_id', $canonical->id)
                        ->orderByRaw('CASE WHEN academic_year_id = ? THEN 0 ELSE 1 END', [$dupCc->academic_year_id])
                        ->orderByDesc('is_active')
                        ->orderByDesc('id')
                        ->first();

                    if (! $targetCc) {
                        $newId = DB::table('course_classes')->insertGetId([
                            'subject_id' => $canonical->id,
                            'class_id' => $dupCc->class_id,
                            'teacher_id' => $dupCc->teacher_id,
                            'academic_year_id' => $dupCc->academic_year_id,
                            'kktp' => $dupCc->kktp ?? 75,
                            'is_active' => true,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                        $targetCcId = $newId;
                    } else {
                        $targetCcId = $targetCc->id;
                    }

                    foreach ($srcScores as $src) {
                        $existing = DB::table('kurnas_course_scores')
                            ->where('course_class_id', $targetCcId)
                            ->where('student_id', $src->student_id)
                            ->where('semester', $src->semester)
                            ->first();

                        if ($existing) {
                            $updates = [];
                            $existingScore = $existing->score !== null ? (float) $existing->score : null;
                            $srcScore = $src->score !== null ? (float) $src->score : null;
                            if (($existingScore === null || $existingScore == 0.0) && $srcScore !== null && $srcScore > 0.0) {
                                $updates['score'] = $src->score;
                            }
                            foreach (['optimal_description', 'improvement_description', 'full_description', 'mid_term_description'] as $col) {
                                if (trim((string) ($existing->{$col} ?? '')) === '' && trim((string) ($src->{$col} ?? '')) !== '') {
                                    $updates[$col] = $src->{$col};
                                }
                            }
                            if ($existing->optimal_tp_ids === null && $src->optimal_tp_ids !== null) {
                                $updates['optimal_tp_ids'] = $src->optimal_tp_ids;
                            }
                            if ($existing->improvement_tp_ids === null && $src->improvement_tp_ids !== null) {
                                $updates['improvement_tp_ids'] = $src->improvement_tp_ids;
                            }
                            if (! empty($updates)) {
                                $updates['updated_at'] = now();
                                DB::table('kurnas_course_scores')->where('id', $existing->id)->update($updates);
                            }
                            DB::table('kurnas_course_scores')->where('id', $src->id)->delete();
                        } else {
                            DB::table('kurnas_course_scores')->where('id', $src->id)->update([
                                'course_class_id' => $targetCcId,
                                'updated_at' => now(),
                            ]);
                        }
                    }
                }
            }
        });
    }

    public function down(): void
    {
        // Idempotent data consolidation; nothing destructive to reverse.
    }
};
