<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('cbt_sessions')) {
            Schema::table('cbt_sessions', function (Blueprint $table): void {
                if (! Schema::hasIndex('cbt_sessions', 'idx_cbt_sessions_exam_student')) {
                    $table->index(['cbt_exam_id', 'student_id'], 'idx_cbt_sessions_exam_student');
                }
                if (! Schema::hasIndex('cbt_sessions', 'idx_cbt_sessions_student_status_cam')) {
                    $table->index(['student_id', 'status', 'last_camera_at'], 'idx_cbt_sessions_student_status_cam');
                }
            });
        }

        if (Schema::hasTable('cbt_answers')) {
            Schema::table('cbt_answers', function (Blueprint $table): void {
                if (! Schema::hasIndex('cbt_answers', 'idx_cbt_answers_session_question')) {
                    $table->index(['cbt_session_id', 'cbt_exam_question_id'], 'idx_cbt_answers_session_question');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('cbt_sessions')) {
            Schema::table('cbt_sessions', function (Blueprint $table): void {
                if (Schema::hasIndex('cbt_sessions', 'idx_cbt_sessions_exam_student')) {
                    $table->dropIndex('idx_cbt_sessions_exam_student');
                }
                if (Schema::hasIndex('cbt_sessions', 'idx_cbt_sessions_student_status_cam')) {
                    $table->dropIndex('idx_cbt_sessions_student_status_cam');
                }
            });
        }

        if (Schema::hasTable('cbt_answers')) {
            Schema::table('cbt_answers', function (Blueprint $table): void {
                if (Schema::hasIndex('cbt_answers', 'idx_cbt_answers_session_question')) {
                    $table->dropIndex('idx_cbt_answers_session_question');
                }
            });
        }
    }
};
