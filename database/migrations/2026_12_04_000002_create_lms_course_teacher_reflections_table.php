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
        if (! Schema::hasTable('lms_course_teacher_reflections')) {
            Schema::create('lms_course_teacher_reflections', function (Blueprint $table) {
                $table->id();
                $table->foreignId('course_class_id')->constrained('course_classes')->cascadeOnDelete();
                $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
                $table->foreignId('teacher_id')->nullable()->constrained('teachers')->nullOnDelete();
                $table->date('reflection_date')->index();
                $table->string('topic_or_meeting', 255)->nullable();
                $table->unsignedTinyInteger('clarity_rating')->default(5);
                $table->unsignedTinyInteger('interaction_rating')->default(5);
                $table->unsignedTinyInteger('mastery_rating')->default(5);
                $table->unsignedTinyInteger('feedback_rating')->default(5);
                $table->string('understanding_level', 40)->default('PAHAM');
                $table->text('reflection_text');
                $table->text('constructive_suggestion')->nullable();
                $table->boolean('is_anonymous')->default(false);
                $table->text('teacher_response')->nullable();
                $table->foreignId('responded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('responded_at')->nullable();
                $table->timestamps();

                $table->index(['course_class_id', 'reflection_date'], 'lms_reflections_course_date_idx');
                $table->index(['student_id', 'course_class_id'], 'lms_reflections_student_course_idx');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lms_course_teacher_reflections');
    }
};
