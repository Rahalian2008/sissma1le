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
        Schema::create('curriculum_generator_documents', function (Blueprint $table): void {
            $table->id();
            $table->string('category', 30);
            $table->string('doc_type', 40);
            $table->string('title', 255);
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('teacher_id')->nullable()->constrained('teachers')->nullOnDelete();
            $table->foreignId('subject_id')->nullable()->constrained('subjects')->nullOnDelete();
            $table->foreignId('school_class_id')->nullable()->constrained('school_classes')->nullOnDelete();
            $table->foreignId('academic_year_id')->nullable()->constrained('academic_years')->nullOnDelete();
            $table->string('semester', 10)->nullable()->default('1');
            $table->string('jenjang', 20)->default('SMA');
            $table->string('grade', 20)->default('X');
            $table->string('fase', 10)->nullable()->default('E');
            $table->string('subject_name', 150)->nullable();
            $table->json('input_payload')->nullable();
            $table->json('output_payload')->nullable();
            $table->boolean('used_fallback')->default(false);
            $table->string('provider_model', 100)->nullable();
            $table->timestamps();

            $table->index(['category', 'doc_type'], 'idx_cgd_cat_type');
            $table->index(['user_id', 'category'], 'idx_cgd_user_cat');
            $table->index(['academic_year_id', 'semester'], 'idx_cgd_year_sem');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('curriculum_generator_documents');
    }
};
