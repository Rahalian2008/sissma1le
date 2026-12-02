<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('election_additional_voters')) {
            Schema::create('election_additional_voters', function (Blueprint $table) {
                $table->id();
                $table->foreignId('election_id')->constrained('elections')->cascadeOnDelete();
                $table->string('voter_category', 30); // siswa | guru | tu | pihak_luar
                $table->string('full_name', 150);
                $table->string('identity_number', 60); // NISN / NIP / NIK / No. Identitas resmi
                $table->string('unit_or_origin', 150); // Kelas / Jabatan / Unit / Instansi asal
                $table->string('gender', 1); // L | P
                $table->string('phone', 30)->nullable();
                $table->string('reason', 255); // Dasar keputusan panitia memberikan hak pilih
                $table->text('notes')->nullable();
                $table->string('voter_code', 32)->unique(); // Kode akses bilik suara DPTb (contoh: DPTB-01-4829)
                $table->foreignId('registered_by')->nullable()->constrained('users')->nullOnDelete();
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->unique(['election_id', 'identity_number'], 'election_dptb_unique_identity');
                $table->index(['election_id', 'voter_category', 'is_active'], 'election_dptb_cat_active_idx');
            });
        }

        if (Schema::hasTable('election_participations') && ! Schema::hasColumn('election_participations', 'additional_voter_id')) {
            Schema::table('election_participations', function (Blueprint $table) {
                $table->foreignId('additional_voter_id')
                    ->nullable()
                    ->after('user_id')
                    ->constrained('election_additional_voters')
                    ->nullOnDelete();

                $table->unique(['election_id', 'additional_voter_id'], 'election_part_unique_additional');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('election_participations') && Schema::hasColumn('election_participations', 'additional_voter_id')) {
            Schema::table('election_participations', function (Blueprint $table) {
                $table->dropForeign(['additional_voter_id']);
                $table->dropUnique('election_part_unique_additional');
                $table->dropColumn('additional_voter_id');
            });
        }

        Schema::dropIfExists('election_additional_voters');
    }
};
