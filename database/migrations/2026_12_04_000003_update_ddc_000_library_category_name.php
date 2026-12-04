<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('library_categories')) {
            return;
        }

        $targetName = 'Karya Umum, Ilmu Komputer dan Informasi';
        $targetDescription = 'Karya umum, ilmu komputer, sistem informasi, ensiklopedia, jurnalisme, dan pustaka umum.';

        DB::table('library_categories')
            ->where('ddc_code', '000')
            ->orWhereIn('name', [
                'Informatika & Literasi Digital',
                'Informatika dan Literasi Digital',
                'Karya Umum, Komputer & Informasi',
                'Karya Umum & Komputer',
            ])
            ->update([
                'name' => $targetName,
                'description' => $targetDescription,
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        // Pertahankan nama klasifikasi DDC 000 standar Perpusnas
    }
};
