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
    protected $description = 'Sinkronisasi 11 Ekstrakurikuler dan Pesertanya dari Dokumen 2025 ke Database SMAN 1 Lengkong';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Memulai sinkronisasi data peserta ekstrakurikuler tahun 2025...');
        $result = ExtracurricularSyncService::syncAll();

        $this->info("Total Peserta Input: {$result['total_input']}");
        $this->info("Total Peserta Berhasil Dicocokkan & Dimasukkan: {$result['total_matched']}");

        $tableData = [];
        foreach ($result['summary'] as $name => $s) {
            $tableData[] = [
                'Ekstrakurikuler' => $name,
                'Input' => $s['total_input'],
                'Cocok' => $s['matched'],
                'Belum (Alumni/Lulus)' => $s['unmatched'],
            ];
        }

        $this->table(['Ekstrakurikuler', 'Input', 'Cocok', 'Belum (Alumni/Lulus)'], $tableData);

        return self::SUCCESS;
    }
}
