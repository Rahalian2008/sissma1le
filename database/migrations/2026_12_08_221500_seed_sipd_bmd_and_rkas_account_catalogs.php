<?php

use Database\Seeders\RkasAccountCodeSeeder;
use Database\Seeders\SipdBmdCatalogSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        (new SipdBmdCatalogSeeder)->run();
        (new RkasAccountCodeSeeder)->run();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Pertahankan katalog standar agar integritas kode aset & transaksi tetap terjaga
    }
};
