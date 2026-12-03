<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quran_tadarus_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('participant_group', 32)->index(); // siswa | guru | kepala_sekolah | tu
            $table->foreignId('school_class_id')->nullable()->constrained('school_classes')->nullOnDelete();
            $table->unsignedSmallInteger('surah_number');
            $table->string('surah_name', 100);
            $table->unsignedTinyInteger('juz_number')->default(1);
            $table->unsignedSmallInteger('ayah_start')->default(1);
            $table->unsignedSmallInteger('ayah_end');
            $table->unsignedSmallInteger('total_ayahs')->default(1);
            $table->string('reading_mode', 24)->default('mushaf_digital'); // mushaf_digital | mushaf_cetak
            $table->timestamp('started_at');
            $table->timestamp('last_heartbeat_at')->nullable();
            $table->timestamp('completed_at')->nullable()->index();
            $table->date('reading_date')->nullable()->index();
            $table->unsignedInteger('active_seconds')->default(0);
            $table->unsignedInteger('audio_seconds')->default(0);
            $table->unsignedInteger('min_expected_seconds')->default(0);
            $table->unsignedSmallInteger('max_scrolled_ayah')->default(0);
            $table->unsignedTinyInteger('scroll_coverage_pct')->default(0);
            $table->unsignedSmallInteger('checkpoint_ayah')->nullable();
            $table->text('checkpoint_question')->nullable();
            $table->boolean('checkpoint_passed')->nullable();
            $table->text('reflection_note')->nullable();
            $table->string('witness_name', 120)->nullable();
            $table->unsignedTinyInteger('validity_score')->default(0);
            $table->string('verification_status', 24)->default('in_progress')->index(); // in_progress | verified | flagged | pending_manual | approved | rejected
            $table->string('flag_reason', 255)->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('review_note', 255)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamps();

            $table->index(['reading_date', 'participant_group']);
            $table->index(['user_id', 'reading_date']);
            $table->index(['verification_status', 'reading_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quran_tadarus_logs');
    }
};
