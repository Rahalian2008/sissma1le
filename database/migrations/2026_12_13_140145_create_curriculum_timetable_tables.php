<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('curriculum_timetables', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 180);
            $table->foreignId('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
            $table->string('semester', 10)->default('1');
            $table->string('preset_key', 50)->default('sman1_47jp');
            $table->string('status', 20)->default('draft');
            $table->boolean('is_active')->default(false);
            $table->text('notes')->nullable();
            $table->json('generation_summary')->nullable();
            $table->timestamp('last_generated_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['academic_year_id', 'semester', 'is_active'], 'idx_tt_year_sem_active');
        });

        Schema::create('curriculum_timetable_periods', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('timetable_id')->constrained('curriculum_timetables')->cascadeOnDelete();
            $table->string('day', 20);
            $table->unsignedSmallInteger('period_number')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(1);
            $table->string('slot_type', 30)->default('lesson');
            $table->string('label', 120);
            $table->string('start_time', 5);
            $table->string('end_time', 5);
            $table->boolean('is_kbm_slot')->default(true);
            $table->string('bell_title', 255)->nullable();
            $table->string('sound_type', 30)->default('chime');
            $table->string('voice_text', 500)->nullable();
            $table->json('surah_numbers')->nullable();
            $table->json('anthem_ids')->nullable();
            $table->unsignedInteger('bell_duration_seconds')->default(15);
            $table->timestamps();

            $table->index(['timetable_id', 'day', 'sort_order'], 'idx_tt_periods_day_sort');
        });

        Schema::create('curriculum_timetable_allocations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('timetable_id')->constrained('curriculum_timetables')->cascadeOnDelete();
            $table->foreignId('school_class_id')->constrained('school_classes')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
            $table->foreignId('teacher_id')->constrained('teachers')->cascadeOnDelete();
            $table->foreignId('course_class_id')->nullable()->constrained('course_classes')->nullOnDelete();
            $table->foreignId('room_id')->nullable()->constrained('rooms')->nullOnDelete();
            $table->unsignedSmallInteger('weekly_jp')->default(2);
            $table->json('block_pattern')->nullable();
            $table->unsignedSmallInteger('max_jp_per_day')->default(2);
            $table->json('preferred_days')->nullable();
            $table->json('blocked_slots')->nullable();
            $table->boolean('requires_contiguous')->default(true);
            $table->unsignedSmallInteger('priority')->default(100);
            $table->timestamps();

            $table->unique(
                ['timetable_id', 'school_class_id', 'subject_id', 'teacher_id'],
                'uq_tt_alloc_cls_sub_tch'
            );
        });

        Schema::create('curriculum_timetable_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('timetable_id')->constrained('curriculum_timetables')->cascadeOnDelete();
            $table->foreignId('allocation_id')->nullable()->constrained('curriculum_timetable_allocations')->nullOnDelete();
            $table->foreignId('period_id')->constrained('curriculum_timetable_periods')->cascadeOnDelete();
            $table->foreignId('school_class_id')->constrained('school_classes')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
            $table->foreignId('teacher_id')->constrained('teachers')->cascadeOnDelete();
            $table->foreignId('room_id')->nullable()->constrained('rooms')->nullOnDelete();
            $table->string('day', 20);
            $table->unsignedSmallInteger('period_number');
            $table->string('start_time', 5);
            $table->string('end_time', 5);
            $table->string('block_group', 40)->nullable();
            $table->boolean('is_locked')->default(false);
            $table->timestamps();

            // Jaminan anti-bentrok pada level basis data
            $table->unique(['timetable_id', 'day', 'period_number', 'school_class_id'], 'uq_tt_entry_class_slot');
            $table->unique(['timetable_id', 'day', 'period_number', 'teacher_id'], 'uq_tt_entry_teacher_slot');
            $table->index(['timetable_id', 'day', 'period_number', 'room_id'], 'idx_tt_entry_room_slot');
        });

        if (Schema::hasTable('school_bells') && ! Schema::hasColumn('school_bells', 'source_timetable_id')) {
            Schema::table('school_bells', function (Blueprint $table): void {
                $table->foreignId('source_timetable_id')
                    ->nullable()
                    ->after('order')
                    ->constrained('curriculum_timetables')
                    ->nullOnDelete();
            });
        }

        if (Schema::hasTable('course_classes') && ! Schema::hasColumn('course_classes', 'source_timetable_id')) {
            Schema::table('course_classes', function (Blueprint $table): void {
                $table->foreignId('source_timetable_id')
                    ->nullable()
                    ->after('academic_year_id')
                    ->constrained('curriculum_timetables')
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('course_classes') && Schema::hasColumn('course_classes', 'source_timetable_id')) {
            Schema::table('course_classes', function (Blueprint $table): void {
                $table->dropForeign(['source_timetable_id']);
                $table->dropColumn('source_timetable_id');
            });
        }

        if (Schema::hasTable('school_bells') && Schema::hasColumn('school_bells', 'source_timetable_id')) {
            Schema::table('school_bells', function (Blueprint $table): void {
                $table->dropForeign(['source_timetable_id']);
                $table->dropColumn('source_timetable_id');
            });
        }

        Schema::dropIfExists('curriculum_timetable_entries');
        Schema::dropIfExists('curriculum_timetable_allocations');
        Schema::dropIfExists('curriculum_timetable_periods');
        Schema::dropIfExists('curriculum_timetables');
    }
};
