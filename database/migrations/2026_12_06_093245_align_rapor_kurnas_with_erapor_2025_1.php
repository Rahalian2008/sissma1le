<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menyelaraskan skema tabel Rapor Kurnas dengan struktur e-Rapor SMA v2025.1 (PPA 2025).
     */
    public function up(): void
    {
        if (Schema::hasTable('kurnas_settings')) {
            Schema::table('kurnas_settings', function (Blueprint $table): void {
                if (! Schema::hasColumn('kurnas_settings', 'print_paper_size')) {
                    $table->string('print_paper_size', 20)->default('A4')->after('show_signature_image');
                }
                if (! Schema::hasColumn('kurnas_settings', 'print_margin_top')) {
                    $table->unsignedSmallInteger('print_margin_top')->default(15)->after('print_paper_size');
                }
                if (! Schema::hasColumn('kurnas_settings', 'print_margin_right')) {
                    $table->unsignedSmallInteger('print_margin_right')->default(15)->after('print_margin_top');
                }
                if (! Schema::hasColumn('kurnas_settings', 'print_margin_bottom')) {
                    $table->unsignedSmallInteger('print_margin_bottom')->default(15)->after('print_margin_right');
                }
                if (! Schema::hasColumn('kurnas_settings', 'print_margin_left')) {
                    $table->unsignedSmallInteger('print_margin_left')->default(15)->after('print_margin_bottom');
                }
                if (! Schema::hasColumn('kurnas_settings', 'print_first_page')) {
                    $table->unsignedSmallInteger('print_first_page')->default(1)->after('print_margin_left');
                }
                if (! Schema::hasColumn('kurnas_settings', 'headmaster_label')) {
                    $table->string('headmaster_label', 100)->default('Kepala Sekolah,')->after('print_first_page');
                }
                if (! Schema::hasColumn('kurnas_settings', 'nip_label')) {
                    $table->string('nip_label', 30)->default('NIP.')->after('headmaster_label');
                }
                if (! Schema::hasColumn('kurnas_settings', 'headmaster_signature_position')) {
                    $table->string('headmaster_signature_position', 30)->default('left_parallel')->after('nip_label');
                }
                if (! Schema::hasColumn('kurnas_settings', 'show_homeroom_name')) {
                    $table->boolean('show_homeroom_name')->default(true)->after('headmaster_signature_position');
                }
                if (! Schema::hasColumn('kurnas_settings', 'cocurricular_mode')) {
                    $table->string('cocurricular_mode', 30)->default('kokurikuler_2025')->after('show_homeroom_name');
                }
                if (! Schema::hasColumn('kurnas_settings', 'skl_number_prefix')) {
                    $table->string('skl_number_prefix', 120)->nullable()->after('cocurricular_mode');
                }
                if (! Schema::hasColumn('kurnas_settings', 'skl_opening_text')) {
                    $table->text('skl_opening_text')->nullable()->after('skl_number_prefix');
                }
                if (! Schema::hasColumn('kurnas_settings', 'skl_closing_text')) {
                    $table->text('skl_closing_text')->nullable()->after('skl_opening_text');
                }
            });
        }

        if (Schema::hasTable('kurnas_subject_groups')) {
            Schema::table('kurnas_subject_groups', function (Blueprint $table): void {
                if (! Schema::hasColumn('kurnas_subject_groups', 'short_name')) {
                    $table->string('short_name', 50)->nullable()->after('display_name');
                }
                if (! Schema::hasColumn('kurnas_subject_groups', 'is_transcript')) {
                    $table->boolean('is_transcript')->default(true)->after('combine_parent_code');
                }
                if (! Schema::hasColumn('kurnas_subject_groups', 'is_active')) {
                    $table->boolean('is_active')->default(true)->after('is_transcript');
                }
            });
        }

        if (Schema::hasTable('kurnas_cocurricular_projects')) {
            Schema::table('kurnas_cocurricular_projects', function (Blueprint $table): void {
                if (! Schema::hasColumn('kurnas_cocurricular_projects', 'final_goal')) {
                    $table->text('final_goal')->nullable()->after('description');
                }
                if (! Schema::hasColumn('kurnas_cocurricular_projects', 'dimension_subdimensions')) {
                    $table->json('dimension_subdimensions')->nullable()->after('target_dimensions');
                }
                if (! Schema::hasColumn('kurnas_cocurricular_projects', 'group_name')) {
                    $table->string('group_name', 100)->nullable()->after('fase');
                }
                if (! Schema::hasColumn('kurnas_cocurricular_projects', 'school_class_id')) {
                    $table->foreignId('school_class_id')->nullable()->after('group_name')->constrained('school_classes')->nullOnDelete();
                }
            });
        }

        if (Schema::hasTable('kurnas_cocurricular_scores')) {
            Schema::table('kurnas_cocurricular_scores', function (Blueprint $table): void {
                if (! Schema::hasColumn('kurnas_cocurricular_scores', 'subdimension_scores')) {
                    $table->json('subdimension_scores')->nullable()->after('dimension_scores');
                }
            });
        }

        if (Schema::hasTable('kurnas_homeroom_records')) {
            Schema::table('kurnas_homeroom_records', function (Blueprint $table): void {
                if (! Schema::hasColumn('kurnas_homeroom_records', 'parent_response')) {
                    $table->text('parent_response')->nullable()->after('attitude_description');
                }
            });
        }

        if (Schema::hasTable('kurnas_transcripts')) {
            Schema::table('kurnas_transcripts', function (Blueprint $table): void {
                if (! Schema::hasColumn('kurnas_transcripts', 'skl_number')) {
                    $table->string('skl_number', 120)->nullable()->after('student_id');
                }
            });
        }
    }

    /**
     * Mengembalikan perubahan kolom jika di-rollback.
     */
    public function down(): void
    {
        if (Schema::hasTable('kurnas_transcripts') && Schema::hasColumn('kurnas_transcripts', 'skl_number')) {
            Schema::table('kurnas_transcripts', function (Blueprint $table): void {
                $table->dropColumn('skl_number');
            });
        }

        if (Schema::hasTable('kurnas_homeroom_records') && Schema::hasColumn('kurnas_homeroom_records', 'parent_response')) {
            Schema::table('kurnas_homeroom_records', function (Blueprint $table): void {
                $table->dropColumn('parent_response');
            });
        }

        if (Schema::hasTable('kurnas_cocurricular_scores') && Schema::hasColumn('kurnas_cocurricular_scores', 'subdimension_scores')) {
            Schema::table('kurnas_cocurricular_scores', function (Blueprint $table): void {
                $table->dropColumn('subdimension_scores');
            });
        }

        if (Schema::hasTable('kurnas_cocurricular_projects')) {
            Schema::table('kurnas_cocurricular_projects', function (Blueprint $table): void {
                if (Schema::hasColumn('kurnas_cocurricular_projects', 'school_class_id')) {
                    $table->dropConstrainedForeignId('school_class_id');
                }
                foreach (['final_goal', 'dimension_subdimensions', 'group_name'] as $col) {
                    if (Schema::hasColumn('kurnas_cocurricular_projects', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('kurnas_subject_groups')) {
            Schema::table('kurnas_subject_groups', function (Blueprint $table): void {
                foreach (['short_name', 'is_transcript', 'is_active'] as $col) {
                    if (Schema::hasColumn('kurnas_subject_groups', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('kurnas_settings')) {
            Schema::table('kurnas_settings', function (Blueprint $table): void {
                foreach ([
                    'print_paper_size',
                    'print_margin_top',
                    'print_margin_right',
                    'print_margin_bottom',
                    'print_margin_left',
                    'print_first_page',
                    'headmaster_label',
                    'nip_label',
                    'headmaster_signature_position',
                    'show_homeroom_name',
                    'cocurricular_mode',
                    'skl_number_prefix',
                    'skl_opening_text',
                    'skl_closing_text',
                ] as $col) {
                    if (Schema::hasColumn('kurnas_settings', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
