<?php

namespace App\Services;

use App\Models\RkasAccountCode;
use Database\Seeders\RkasAccountCodeSeeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class AccountCodeService
{
    public const CATALOG_CACHE_KEY = 'rkas_account_codes_catalog_v1';

    /**
     * Hapus cache katalog kode rekening RKAS & BOS.
     */
    public static function clearCatalogCache(): void
    {
        Cache::forget(self::CATALOG_CACHE_KEY);
    }

    /**
     * Pastikan tabel database rkas_account_codes terisi apabila masih kosong.
     */
    public static function ensureCatalogPopulated(): void
    {
        if (! Schema::hasTable('rkas_account_codes')) {
            return;
        }

        if (RkasAccountCode::count() === 0) {
            (new RkasAccountCodeSeeder)->run();
        }
    }

    /**
     * Katalog Resmi Kode Rekening Belanja BOS/BOSP, Program (8 SNP), & Kegiatan RKAS/ARKAS 4.x.
     * Mengacu Permendikdasmen No. 8 Tahun 2025 & Kepmendagri No. 900.1.15.5-1317/3406.
     *
     * @return array<int, array{
     *     id?: int,
     *     code: string,
     *     account_name: string,
     *     expenditure_type: string,
     *     program: string,
     *     snp_category: string,
     *     category: string,
     *     activity_code: ?string,
     *     activity: string,
     *     bosp_component: ?string,
     *     description: string,
     *     is_bos_eligible: bool,
     *     is_custom?: bool
     * }>
     */
    public static function all(): array
    {
        if (Schema::hasTable('rkas_account_codes')) {
            self::ensureCatalogPopulated();

            return Cache::remember(self::CATALOG_CACHE_KEY, 3600, function (): array {
                $rows = RkasAccountCode::active()
                    ->orderBy('sort_order')
                    ->orderBy('code')
                    ->get();

                return $rows->map(static function (RkasAccountCode $row): array {
                    return [
                        'id' => $row->id,
                        'code' => $row->code,
                        'account_name' => $row->account_name,
                        'expenditure_type' => $row->expenditure_type,
                        'program' => $row->program_name,
                        'snp_category' => $row->snp_category,
                        'category' => $row->snp_category,
                        'activity_code' => $row->activity_code,
                        'activity' => $row->activity_name,
                        'bosp_component' => $row->bosp_component,
                        'description' => (string) ($row->description ?? ''),
                        'is_bos_eligible' => (bool) $row->is_bos_eligible,
                        'is_custom' => (bool) $row->is_custom,
                    ];
                })->values()->all();
            });
        }

        return self::loadStaticFallbackCodes();
    }

    /**
     * Simpan entri kode rekening / kegiatan RKAS baru langsung ke database.
     *
     * @param  array{
     *     code: string,
     *     account_name: string,
     *     expenditure_type?: string,
     *     snp_category: string,
     *     program_name: string,
     *     activity_code?: ?string,
     *     activity_name: string,
     *     bosp_component?: ?string,
     *     description?: ?string,
     *     is_bos_eligible?: bool
     * }  $data
     */
    public static function storeCustomCode(array $data): RkasAccountCode
    {
        $code = trim($data['code']);
        $snpCategory = trim($data['snp_category']);
        $activityName = trim($data['activity_name']);
        $expenditureType = trim((string) ($data['expenditure_type'] ?? ''));

        if ($expenditureType === '') {
            $expenditureType = str_starts_with($code, '5.2') ? 'Belanja Modal' : 'Belanja Operasi';
        }

        $maxOrder = (int) RkasAccountCode::max('sort_order');

        $record = RkasAccountCode::updateOrCreate(
            ['catalog_key' => md5($code.'|'.$snpCategory.'|'.$activityName)],
            [
                'code' => $code,
                'account_name' => trim($data['account_name']),
                'expenditure_type' => $expenditureType,
                'snp_category' => $snpCategory,
                'program_name' => trim($data['program_name']),
                'activity_code' => isset($data['activity_code']) && trim((string) $data['activity_code']) !== '' ? trim((string) $data['activity_code']) : null,
                'activity_name' => $activityName,
                'bosp_component' => isset($data['bosp_component']) && trim((string) $data['bosp_component']) !== '' ? trim((string) $data['bosp_component']) : null,
                'description' => isset($data['description']) ? trim((string) $data['description']) : null,
                'is_bos_eligible' => (bool) ($data['is_bos_eligible'] ?? true),
                'is_custom' => true,
                'is_active' => true,
                'sort_order' => $maxOrder + 1,
            ]
        );

        self::clearCatalogCache();

        return $record;
    }

    /**
     * Cari Kode Rekening berdasarkan kata kunci multi-kata, kategori SNP, dan/atau jenis belanja.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function search(?string $keyword = null, ?string $category = null, ?string $expenditureType = null): array
    {
        $all = self::all();
        $cleanKeyword = strtolower(trim((string) $keyword));
        $tokens = $cleanKeyword !== '' ? (preg_split('/\s+/', $cleanKeyword) ?: []) : [];

        return array_values(array_filter($all, function (array $item) use ($tokens, $category, $expenditureType): bool {
            if ($category && $category !== 'ALL' && ($item['category'] ?? '') !== $category) {
                return false;
            }

            if ($expenditureType && $expenditureType !== 'ALL' && ($item['expenditure_type'] ?? '') !== $expenditureType) {
                return false;
            }

            if (! empty($tokens)) {
                $haystack = strtolower(
                    ($item['code'] ?? '').' '.
                    ($item['account_name'] ?? '').' '.
                    ($item['expenditure_type'] ?? '').' '.
                    ($item['program'] ?? '').' '.
                    ($item['activity_code'] ?? '').' '.
                    ($item['activity'] ?? '').' '.
                    ($item['bosp_component'] ?? '').' '.
                    ($item['description'] ?? '').' '.
                    ($item['category'] ?? '')
                );

                foreach ($tokens as $token) {
                    if ($token !== '' && ! str_contains($haystack, $token)) {
                        return false;
                    }
                }
            }

            return true;
        }));
    }

    /**
     * Daftar Kategori 8 Standar Nasional Pendidikan (SNP).
     *
     * @return array<string, string>
     */
    public static function categories(): array
    {
        return [
            'SKL' => '1. Standar Kompetensi Lulusan',
            'Standar Isi' => '2. Standar Isi',
            'Standar Proses' => '3. Standar Proses',
            'Standar Penilaian' => '4. Standar Penilaian',
            'Standar PTK' => '5. Standar Pendidik & Tenaga Kependidikan',
            'Standar Sarpras' => '6. Standar Sarana & Prasarana',
            'Standar Pengelolaan' => '7. Standar Pengelolaan',
            'Standar Pembiayaan' => '8. Standar Pembiayaan',
        ];
    }

    /**
     * Ringkasan ketentuan & pagu aturan terbaru Juknis BOSP (Permendikdasmen No. 8 Tahun 2025).
     *
     * @return array<int, array{title: string, rule: string, detail: string, tone: string}>
     */
    public static function getBospRegulationHighlights(): array
    {
        return [
            [
                'title' => 'Penyediaan Buku (Teks & Nonteks)',
                'rule' => 'Minimal 10% Pagu BOSP Reguler',
                'detail' => 'Pengadaan buku teks utama/pendamping Kurikulum Merdeka, buku panduan guru, dan buku nonteks literasi perpustakaan.',
                'tone' => 'emerald',
            ],
            [
                'title' => 'Pemeliharaan Sarpras Sekolah',
                'rule' => 'Maksimal 20% Pagu BOSP Reguler',
                'detail' => 'Perbaikan ringan ruang kelas, pengecatan, sanitasi/toilet, kelistrikan, serta servis komputer/AC agar aman nyaman.',
                'tone' => 'amber',
            ],
            [
                'title' => 'Honorarium Pendidik & Tendik Non-ASN',
                'rule' => 'Maksimal 20% BOSP (SMA Negeri)',
                'detail' => 'Khusus guru/tendik non-ASN yang tercatat aktif di Dapodik, memiliki NUPTK, dan belum menerima TPG.',
                'tone' => 'rose',
            ],
            [
                'title' => 'Nomenklatur Akun Kepmendagri 900.1.15.5',
                'rule' => '5.1.02 Operasi & 5.2 Modal',
                'detail' => 'Terintegrasi dengan Kode Kegiatan ARKAS 4.x (SPMB, KSP, Kokurikuler/P5, ANBK/TKA, Sulingjar, Daya & Jasa).',
                'tone' => 'indigo',
            ],
        ];
    }

    /**
     * Fallback pembacaan file statis bila tabel database belum termigrasi.
     *
     * @return array<int, array<string, mixed>>
     */
    protected static function loadStaticFallbackCodes(): array
    {
        $path = database_path('seeders/data/rkas_account_codes.php');
        if (! file_exists($path)) {
            return [];
        }

        /** @var array<int, array<string, mixed>> $raw */
        $raw = require $path;

        return array_map(static function (array $item): array {
            $code = (string) ($item['code'] ?? '');
            $snp = (string) ($item['snp_category'] ?? $item['category'] ?? 'Standar Pengelolaan');

            return [
                'code' => $code,
                'account_name' => (string) ($item['account_name'] ?? $item['activity'] ?? ''),
                'expenditure_type' => (string) ($item['expenditure_type'] ?? (str_starts_with($code, '5.2') ? 'Belanja Modal' : 'Belanja Operasi')),
                'program' => (string) ($item['program'] ?? $snp),
                'snp_category' => $snp,
                'category' => $snp,
                'activity_code' => $item['activity_code'] ?? null,
                'activity' => (string) ($item['activity'] ?? ''),
                'bosp_component' => $item['bosp_component'] ?? null,
                'description' => (string) ($item['description'] ?? ''),
                'is_bos_eligible' => (bool) ($item['is_bos_eligible'] ?? true),
            ];
        }, $raw);
    }
}
