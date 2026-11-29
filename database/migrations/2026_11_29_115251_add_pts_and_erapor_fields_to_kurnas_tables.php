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
        // 1. Tambahan kolom Penilaian PTS di kurnas_course_scores
        Schema::table('kurnas_course_scores', function (Blueprint $table) {
            if (! Schema::hasColumn('kurnas_course_scores', 'mid_term_score')) {
                $table->decimal('mid_term_score', 5, 2)->nullable()->after('score');
            }
            if (! Schema::hasColumn('kurnas_course_scores', 'mid_term_description')) {
                $table->text('mid_term_description')->nullable()->after('mid_term_score');
            }
        });

        // 2. Tambahan tanggal rapor PTS di kurnas_settings
        Schema::table('kurnas_settings', function (Blueprint $table) {
            if (! Schema::hasColumn('kurnas_settings', 'mid_term_report_date')) {
                $table->date('mid_term_report_date')->nullable()->after('report_date');
            }
        });

        // 3. Tambahan deskripsi sikap wali kelas di kurnas_homeroom_records (identik e-Rapor tabel_cat_wali)
        Schema::table('kurnas_homeroom_records', function (Blueprint $table) {
            if (! Schema::hasColumn('kurnas_homeroom_records', 'attitude_description')) {
                $table->text('attitude_description')->nullable()->after('note');
            }
        });

        // 4. Tambahan ringkasan kompetensi TP di kurnas_learning_goals (identik e-Rapor ringkasan_kompetensi)
        Schema::table('kurnas_learning_goals', function (Blueprint $table) {
            if (! Schema::hasColumn('kurnas_learning_goals', 'competency_summary')) {
                $table->string('competency_summary', 255)->nullable()->after('description');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('kurnas_learning_goals', function (Blueprint $table) {
            if (Schema::hasColumn('kurnas_learning_goals', 'competency_summary')) {
                $table->dropColumn('competency_summary');
            }
        });

        Schema::table('kurnas_homeroom_records', function (Blueprint $table) {
            if (Schema::hasColumn('kurnas_homeroom_records', 'attitude_description')) {
                $table->dropColumn('attitude_description');
            }
        });

        Schema::table('kurnas_settings', function (Blueprint $table) {
            if (Schema::hasColumn('kurnas_settings', 'mid_term_report_date')) {
                $table->dropColumn('mid_term_report_date');
            }
        });

        Schema::table('kurnas_course_scores', function (Blueprint $table) {
            $cols = [];
            if (Schema::hasColumn('kurnas_course_scores', 'mid_term_score')) {
                $cols[] = 'mid_term_score';
            }
            if (Schema::hasColumn('kurnas_course_scores', 'mid_term_description')) {
                $cols[] = 'mid_term_description';
            }
            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
