<?php

namespace Database\Seeders;

use App\Models\SipdBmdCode;
use App\Services\SipdBmdService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class SipdBmdCatalogSeeder extends Seeder
{
    /**
     * Sinkronisasi penuh katalog kodefikasi barang SIPD e-BMD & BHP ke database.
     */
    public function run(): void
    {
        if (! Schema::hasTable('sipd_bmd_codes')) {
            return;
        }

        $dataPath = database_path('seeders/data/sipd_bmd_catalog.php');
        if (! file_exists($dataPath)) {
            return;
        }

        /** @var array<string, array{name: string, kib: string, unit: string, category: string, specification?: string}> $items */
        $items = require $dataPath;
        $now = now();
        $rows = [];
        $order = 1;

        foreach ($items as $code => $info) {
            $rows[] = [
                'code' => (string) $code,
                'name' => $info['name'],
                'kib' => $info['kib'],
                'unit' => $info['unit'] ?? 'Unit',
                'category' => $info['category'] ?? 'Umum',
                'specification' => $info['specification'] ?? null,
                'regulation_ref' => 'Permendagri 108/2016 & Permendagri 47/2021',
                'is_custom' => false,
                'is_active' => true,
                'sort_order' => $order++,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        foreach (array_chunk($rows, 100) as $chunk) {
            SipdBmdCode::upsert(
                $chunk,
                ['code'],
                ['name', 'kib', 'unit', 'category', 'specification', 'regulation_ref', 'is_active', 'sort_order', 'updated_at']
            );
        }

        SipdBmdService::clearCatalogCache();
    }
}
