<?php

namespace App\Console\Commands;

use App\Models\AcademicYear;
use App\Services\KbmScheduleService;
use Illuminate\Console\Command;

class ResetAndSyncKbmCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'kurnas:reset-kbm {--force : Lewati konfirmasi penghapusan data lama}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Hapus semua data pembelajaran lama dan sinkronkan bersih dengan Jadwal KBM Resmi SMAN 1 Lengkong 2026/2027';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('=== RESET & SYNC JADWAL KBM RESMI SMAN 1 LENGKONG 2026/2027 ===');

        if (! $this->option('force') && ! $this->confirm('Apakah Anda yakin ingin MENGHAPUS SEMUA data mapping pembelajaran lama dan menggantikannya bersih dengan jadwal KBM resmi 2026/2027?')) {
            $this->warn('Operasi dibatalkan.');

            return 0;
        }

        $this->info('1. Mengambil Tahun Ajaran aktif...');
        $ay = AcademicYear::where('is_active', true)->first() ?: AcademicYear::first();
        if ($ay) {
            $this->line("   Tahun Ajaran: {$ay->name}");
        }

        $this->info('2. Membersihkan data lama & memetakan jadwal resmi SMAN 1 Lengkong...');
        $res = KbmScheduleService::syncOfficialSchedule($ay, true);

        $this->newLine();
        $this->info('✅ BERHASIL!');
        $this->line("   - {$res['created']} data pembelajaran baru berhasil dibuat");
        $this->line("   - {$res['total_classes']} rombel kelas tervalidasi");
        $this->line("   - {$res['total_teachers']} guru pengampu resmi terpetakan");

        return Command::SUCCESS;
    }
}
