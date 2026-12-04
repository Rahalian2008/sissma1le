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
        if (Schema::hasTable('lms_course_teacher_reflections')) {
            Schema::table('lms_course_teacher_reflections', function (Blueprint $table): void {
                if (! Schema::hasColumn('lms_course_teacher_reflections', 'schedule_day')) {
                    $table->string('schedule_day', 30)->nullable()->after('reflection_date');
                }
                if (! Schema::hasColumn('lms_course_teacher_reflections', 'schedule_slot')) {
                    $table->string('schedule_slot', 60)->nullable()->after('schedule_day');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('lms_course_teacher_reflections')) {
            Schema::table('lms_course_teacher_reflections', function (Blueprint $table): void {
                if (Schema::hasColumn('lms_course_teacher_reflections', 'schedule_slot')) {
                    $table->dropColumn('schedule_slot');
                }
                if (Schema::hasColumn('lms_course_teacher_reflections', 'schedule_day')) {
                    $table->dropColumn('schedule_day');
                }
            });
        }
    }
};
