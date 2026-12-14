<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('cbt_exams') && ! Schema::hasColumn('cbt_exams', 'ai_score_scale')) {
            Schema::table('cbt_exams', function (Blueprint $table) {
                $table->string('ai_score_scale', 16)->default('1_10')->after('pass_percentage');
            });
        }

        if (Schema::hasTable('cbt_answers')) {
            Schema::table('cbt_answers', function (Blueprint $table) {
                if (! Schema::hasColumn('cbt_answers', 'ai_raw_score')) {
                    $table->decimal('ai_raw_score', 6, 2)->nullable()->after('score_earned');
                }
                if (! Schema::hasColumn('cbt_answers', 'ai_score_min')) {
                    $table->unsignedSmallInteger('ai_score_min')->nullable()->after('ai_raw_score');
                }
                if (! Schema::hasColumn('cbt_answers', 'ai_score_max')) {
                    $table->unsignedSmallInteger('ai_score_max')->nullable()->after('ai_score_min');
                }
                if (! Schema::hasColumn('cbt_answers', 'ai_analysis')) {
                    $table->text('ai_analysis')->nullable()->after('teacher_feedback');
                }
                if (! Schema::hasColumn('cbt_answers', 'graded_by_ai')) {
                    $table->boolean('graded_by_ai')->default(false)->after('ai_analysis');
                }
                if (! Schema::hasColumn('cbt_answers', 'ai_graded_at')) {
                    $table->timestamp('ai_graded_at')->nullable()->after('graded_by_ai');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('cbt_exams') && Schema::hasColumn('cbt_exams', 'ai_score_scale')) {
            Schema::table('cbt_exams', function (Blueprint $table) {
                $table->dropColumn('ai_score_scale');
            });
        }

        if (Schema::hasTable('cbt_answers')) {
            $cols = array_filter(
                ['ai_raw_score', 'ai_score_min', 'ai_score_max', 'ai_analysis', 'graded_by_ai', 'ai_graded_at'],
                fn (string $c): bool => Schema::hasColumn('cbt_answers', $c)
            );
            if ($cols !== []) {
                Schema::table('cbt_answers', function (Blueprint $table) use ($cols) {
                    $table->dropColumn(array_values($cols));
                });
            }
        }
    }
};
