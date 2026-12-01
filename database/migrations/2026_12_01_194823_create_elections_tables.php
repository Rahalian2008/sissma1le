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
        Schema::create('elections', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('category', 30); // osis, mpk, ekstrakurikuler
            $table->foreignId('extracurricular_id')->nullable()->constrained('extracurriculars')->nullOnDelete();
            $table->foreignId('academic_year_id')->nullable()->constrained('academic_years')->nullOnDelete();
            $table->string('period_label', 50)->default('2026/2027');
            $table->text('description')->nullable();
            $table->string('status', 20)->default('draft'); // draft, active, paused, closed
            $table->string('voter_scope', 30)->default('all_students'); // all_students, extracurricular_members, grade_x, grade_xi, grade_xii
            $table->boolean('allow_public_quick_count')->default(true);
            $table->boolean('enable_booth_mode')->default(true);
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('ends_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedBigInteger('winner_candidate_id')->nullable()->index();
            $table->timestamps();

            $table->index(['category', 'status']);
            $table->index(['starts_at', 'ends_at']);
        });

        Schema::create('election_candidates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('election_id')->constrained('elections')->cascadeOnDelete();
            $table->unsignedSmallInteger('candidate_number');
            $table->foreignId('primary_student_id')->nullable()->constrained('students')->nullOnDelete();
            $table->string('primary_name');
            $table->string('primary_class', 60)->nullable();
            $table->foreignId('secondary_student_id')->nullable()->constrained('students')->nullOnDelete();
            $table->string('secondary_name')->nullable();
            $table->string('secondary_class', 60)->nullable();
            $table->string('photo_path')->nullable();
            $table->string('tagline')->nullable();
            $table->text('vision')->nullable();
            $table->text('mission')->nullable();
            $table->text('programs')->nullable();
            $table->string('video_url')->nullable();
            $table->timestamps();

            $table->unique(['election_id', 'candidate_number']);
        });

        Schema::create('election_participations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('election_id')->constrained('elections')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('cast_method', 20)->default('online'); // online, booth_rfid, booth_nisn
            $table->string('receipt_code', 40)->unique();
            $table->string('ip_address', 45)->nullable();
            $table->dateTime('voted_at');
            $table->timestamps();

            $table->unique(['election_id', 'student_id']);
            $table->index(['election_id', 'voted_at']);
        });

        Schema::create('election_votes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('election_id')->constrained('elections')->cascadeOnDelete();
            $table->foreignId('candidate_id')->constrained('election_candidates')->cascadeOnDelete();
            $table->unsignedBigInteger('voter_class_id')->nullable();
            $table->string('voter_class_level', 10)->nullable();
            $table->string('voter_gender', 5)->nullable();
            $table->string('cast_method', 20)->default('online');
            $table->string('ballot_signature', 64);
            $table->timestamp('created_at')->useCurrent();

            $table->index(['election_id', 'candidate_id']);
            $table->index(['election_id', 'voter_class_id']);
            $table->index(['election_id', 'voter_class_level']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('election_votes');
        Schema::dropIfExists('election_participations');
        Schema::dropIfExists('election_candidates');
        Schema::dropIfExists('elections');
    }
};
