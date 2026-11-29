<?php

namespace App\Console\Commands;

use App\Services\StaffMasterService;
use Illuminate\Console\Command;

class RestoreStaffCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'master:restore-staff';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Memulihkan dan menyinkronkan data Tenaga Kependidikan (TU) dan Satpam / Keamanan ke Master Data (teachers, users, employees).';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('====================================================================');
        $this->info(' PEMULIHAN & SINKRONISASI DATA STAF TATA USAHA & SATPAM SMAN 1 LENGKONG');
        $this->info('====================================================================');

        $result = StaffMasterService::seedOrRestoreStaff();

        foreach ($result['details'] as $line) {
            $this->line(" [✓] {$line}");
        }

        $this->newLine();
        $this->info("Berhasil memulihkan {$result['tu_count']} Tenaga Kependidikan (TU) dan {$result['satpam_count']} Petugas Satpam / Keamanan (Total: {$result['total']} pegawai).");
        $this->info('Data telah sinkron di Master Data Guru & PTK, Akun Pengguna, Website Sekolah, dan Kios Digital.');

        return Command::SUCCESS;
    }
}
