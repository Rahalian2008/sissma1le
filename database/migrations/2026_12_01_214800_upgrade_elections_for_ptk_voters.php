<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('elections', function (Blueprint $table) {
            if (! Schema::hasColumn('elections', 'include_ptk')) {
                $table->boolean('include_ptk')->default(false)->after('voter_scope');
            }
        });

        // Aktifkan hak pilih Kepala Sekolah, Guru & TU untuk agenda OSIS dan MPK yang sudah ada
        DB::table('elections')
            ->whereIn('category', ['osis', 'mpk'])
            ->update(['include_ptk' => true]);

        // Pada election_participations: dukung pemilih Siswa maupun GTK (Kepala Sekolah, Guru, TU)
        Schema::table('election_participations', function (Blueprint $table) {
            if (! Schema::hasColumn('election_participations', 'voter_type')) {
                $table->string('voter_type', 20)->default('student')->after('election_id');
            }
            if (! Schema::hasColumn('election_participations', 'teacher_id')) {
                $table->foreignId('teacher_id')->nullable()->after('student_id')->constrained('teachers')->nullOnDelete();
            }
        });

        // Jadikan student_id nullable agar GTK (non-siswa) dapat tercatat hak pilihnya
        $driver = DB::getDriverName();
        if ($driver === 'mysql') {
            DB::statement('ALTER TABLE `election_participations` MODIFY `student_id` BIGINT UNSIGNED NULL');
        } else {
            Schema::table('election_participations', function (Blueprint $table) {
                $table->unsignedBigInteger('student_id')->nullable()->change();
            });
        }

        Schema::table('election_participations', function (Blueprint $table) {
            $table->unique(['election_id', 'teacher_id'], 'election_participations_election_teacher_unique');
            $table->unique(['election_id', 'user_id'], 'election_participations_election_user_unique');
            $table->index(['election_id', 'voter_type'], 'election_participations_election_voter_type_index');
        });

        Schema::table('election_votes', function (Blueprint $table) {
            if (! Schema::hasColumn('election_votes', 'voter_group')) {
                $table->string('voter_group', 25)->default('siswa')->after('candidate_id');
                $table->index(['election_id', 'voter_group'], 'election_votes_election_voter_group_index');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('election_votes', function (Blueprint $table) {
            if (Schema::hasColumn('election_votes', 'voter_group')) {
                $table->dropIndex('election_votes_election_voter_group_index');
                $table->dropColumn('voter_group');
            }
        });

        Schema::table('election_participations', function (Blueprint $table) {
            $table->dropIndex('election_participations_election_voter_type_index');
            $table->dropUnique('election_participations_election_user_unique');
            $table->dropUnique('election_participations_election_teacher_unique');
            if (Schema::hasColumn('election_participations', 'teacher_id')) {
                $table->dropConstrainedForeignId('teacher_id');
            }
            if (Schema::hasColumn('election_participations', 'voter_type')) {
                $table->dropColumn('voter_type');
            }
        });

        Schema::table('elections', function (Blueprint $table) {
            if (Schema::hasColumn('elections', 'include_ptk')) {
                $table->dropColumn('include_ptk');
            }
        });
    }
};
