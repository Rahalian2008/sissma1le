<?php

namespace Database\Seeders;

use App\Models\RkasAccountCode;
use App\Services\AccountCodeService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class RkasAccountCodeSeeder extends Seeder
{
    /**
     * Sinkronisasi katalog Kode Rekening Belanja BOS, Program 8 SNP, & Kegiatan RKAS ke database.
     */
    public function run(): void
    {
        if (! Schema::hasTable('rkas_account_codes')) {
            return;
        }

        $dataPath = database_path('seeders/data/rkas_account_codes.php');
        if (! file_exists($dataPath)) {
            return;
        }

        /** @var array<int, array<string, mixed>> $items */
        $items = require $dataPath;
        $now = now();
        $rows = [];
        $order = 1;

        foreach ($items as $info) {
            $code = (string) $info['code'];
            $snpCategory = (string) ($info['snp_category'] ?? $info['category'] ?? 'Standar Pengelolaan');
            $activityName = (string) $info['activity'];

            $rows[] = [
                'catalog_key' => md5($code.'|'.$snpCategory.'|'.$activityName),
                'code' => $code,
                'account_name' => (string) ($info['account_name'] ?? $activityName),
                'expenditure_type' => (string) ($info['expenditure_type'] ?? (str_starts_with($code, '5.2') ? 'Belanja Modal' : 'Belanja Operasi')),
                'snp_category' => $snpCategory,
                'program_name' => (string) $info['program'],
                'activity_code' => $info['activity_code'] ?? null,
                'activity_name' => $activityName,
                'bosp_component' => $info['bosp_component'] ?? null,
                'description' => $info['description'] ?? null,
                'is_bos_eligible' => (bool) ($info['is_bos_eligible'] ?? true),
                'is_custom' => false,
                'is_active' => true,
                'sort_order' => $order++,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        foreach (array_chunk($rows, 50) as $chunk) {
            RkasAccountCode::upsert(
                $chunk,
                ['catalog_key'],
                [
                    'code',
                    'account_name',
                    'expenditure_type',
                    'snp_category',
                    'program_name',
                    'activity_code',
                    'activity_name',
                    'bosp_component',
                    'description',
                    'is_bos_eligible',
                    'is_active',
                    'sort_order',
                    'updated_at',
                ]
            );
        }

        AccountCodeService::clearCatalogCache();
    }
}
