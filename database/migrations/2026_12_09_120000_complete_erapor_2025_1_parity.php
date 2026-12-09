<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Melengkapi kolom e-Rapor SMA Versi 2025.1 (Logo Pemda, Kop Sekolah, Setting SKL/Transkrip,
     * Daftar Tema Kokurikuler, Kelompok Mapel, dan Tanda Tangan Digital Wali Kelas).
     */
    public function up(): void
    {
        if (Schema::hasTable('kurnas_settings')) {
            Schema::table('kurnas_settings', function (Blueprint $table): void {
                if (! Schema::hasColumn('kurnas_settings', 'pemda_logo')) {
                    $table->string('pemda_logo', 255)->nullable()->after('provincial_logo');
                }
                if (! Schema::hasColumn('kurnas_settings', 'kop_image')) {
                    $table->string('kop_image', 255)->nullable()->after('pemda_logo');
                }
                if (! Schema::hasColumn('kurnas_settings', 'semester_ordinal')) {
                    $table->unsignedTinyInteger('semester_ordinal')->nullable()->after('semester');
                }
                if (! Schema::hasColumn('kurnas_settings', 'walas_empty_page_signature')) {
                    $table->boolean('walas_empty_page_signature')->default(false)->after('show_homeroom_name');
                }
                if (! Schema::hasColumn('kurnas_settings', 'skl_announcement_number')) {
                    $table->string('skl_announcement_number', 120)->nullable()->after('skl_number_prefix');
                }
                if (! Schema::hasColumn('kurnas_settings', 'skl_score_column_title')) {
                    $table->string('skl_score_column_title', 60)->default('Nilai US')->after('skl_closing_text');
                }
                if (! Schema::hasColumn('kurnas_settings', 'skl_score_decimals')) {
                    $table->unsignedTinyInteger('skl_score_decimals')->default(2)->after('skl_score_column_title');
                }
                if (! Schema::hasColumn('kurnas_settings', 'skl_average_decimals')) {
                    $table->unsignedTinyInteger('skl_average_decimals')->default(2)->after('skl_score_decimals');
                }
                if (! Schema::hasColumn('kurnas_settings', 'skl_show_average_row')) {
                    $table->boolean('skl_show_average_row')->default(true)->after('skl_average_decimals');
                }
                if (! Schema::hasColumn('kurnas_settings', 'skl_show_photo')) {
                    $table->boolean('skl_show_photo')->default(true)->after('skl_show_average_row');
                }
                if (! Schema::hasColumn('kurnas_settings', 'skl_student_name_format')) {
                    $table->string('skl_student_name_format', 20)->default('upper')->after('skl_show_photo');
                }
                if (! Schema::hasColumn('kurnas_settings', 'skl_show_curriculum_col')) {
                    $table->boolean('skl_show_curriculum_col')->default(false)->after('skl_student_name_format');
                }
                if (! Schema::hasColumn('kurnas_settings', 'skl_kop_percentage')) {
                    $table->unsignedSmallInteger('skl_kop_percentage')->default(90)->after('skl_show_curriculum_col');
                }
                if (! Schema::hasColumn('kurnas_settings', 'cocurricular_themes')) {
                    $table->json('cocurricular_themes')->nullable()->after('cocurricular_mode');
                }
                if (! Schema::hasColumn('kurnas_settings', 'subject_group_labels')) {
                    $table->json('subject_group_labels')->nullable()->after('cocurricular_themes');
                }
            });
        }

        if (Schema::hasTable('teachers')) {
            Schema::table('teachers', function (Blueprint $table): void {
                if (! Schema::hasColumn('teachers', 'signature_path')) {
                    $table->string('signature_path', 255)->nullable()->after('is_active');
                }
            });
        }
    }

    /**
     * Mengembalikan kolom jika migrasi dibatalkan.
     */
    public function down(): void
    {
        if (Schema::hasTable('teachers') && Schema::hasColumn('teachers', 'signature_path')) {
            Schema::table('teachers', function (Blueprint $table): void {
                $table->dropColumn('signature_path');
            });
        }

        if (Schema::hasTable('kurnas_settings')) {
            Schema::table('kurnas_settings', function (Blueprint $table): void {
                $columns = [
                    'pemda_logo',
                    'kop_image',
                    'semester_ordinal',
                    'walas_empty_page_signature',
                    'skl_announcement_number',
                    'skl_score_column_title',
                    'skl_score_decimals',
                    'skl_average_decimals',
                    'skl_show_average_row',
                    'skl_show_photo',
                    'skl_student_name_format',
                    'skl_show_curriculum_col',
                    'skl_kop_percentage',
                    'cocurricular_themes',
                    'subject_group_labels',
                ];

                foreach ($columns as $column) {
                    if (Schema::hasColumn('kurnas_settings', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }
    }
};
