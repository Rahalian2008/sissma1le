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
        if (Schema::hasTable('student_mutations') && Schema::hasColumn('student_mutations', 'mutation_type')) {
            Schema::table('student_mutations', function (Blueprint $table) {
                $table->string('mutation_type', 50)->default('Keluar')->change();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Penyesuaian lebar kolom string(50) aman dipertahankan.
    }
};
