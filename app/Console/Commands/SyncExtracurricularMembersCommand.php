<?php

namespace App\Console\Commands;

use App\Services\ExtracurricularSyncService;
use Illuminate\Console\Command;

class SyncExtracurricularMembersCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:sync-extracurricular-members';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sinkronisasi 558 Anggota Ekstrakurikuler Aktif Terverifikasi Dapodik ke Database SMAN 1 Lengkong';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Memulai sinkronisasi data peserta ekstrakurikuler aktif terverifikasi Dapodik...');
        $result = ExtracurricularSyncService::syncAll();

        $this->info("Total Peserta Input: {$result['total_input']}");
        $this->info("Total Peserta Berhasil Dimasukkan: {$result['total_matched']}");

        $tableData = [];
        foreach ($result['summary'] as $name => $s) {
            $tableData[] = [
                'Ekstrakurikuler' => $name,
                'Jumlah Siswa Aktif' => $s['matched'],
            ];
        }

        $this->table(['Ekstrakurikuler', 'Jumlah Siswa Aktif'], $tableData);

        return self::SUCCESS;
    }
}
