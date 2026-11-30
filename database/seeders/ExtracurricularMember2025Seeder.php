<?php

namespace Database\Seeders;

use App\Services\ExtracurricularSyncService;
use Illuminate\Database\Seeder;

class ExtracurricularMember2025Seeder extends Seeder
{
    /**
     * Seed seluruh 11 Ekstrakurikuler dan Pesertanya dari Dokumen 2025
     */
    public function run(): void
    {
        $result = ExtracurricularSyncService::syncAll();

        $this->command?->info("Sinkronisasi Ekstrakurikuler selesai: {$result['total_matched']} / {$result['total_input']} peserta berhasil dicocokkan.");
    }
}
