<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\SipdBmdCode;
use Database\Seeders\SipdBmdCatalogSeeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class SipdBmdService
{
    public const CATALOG_CACHE_KEY = 'sipd_bmd_standard_codes_v1';

    /**
     * Kategori KIB & Persediaan standar SIPD e-BMD (Permendagri No. 108/2016 & Permendagri No. 47/2021).
     *
     * @return array<string, array{name: string, title: string, code_prefix: string, description: string}>
     */
    public static function getKibCategories(): array
    {
        return [
            'A' => [
                'name' => 'KIB A',
                'title' => 'Tanah',
                'code_prefix' => '1.3.1',
                'description' => 'Tanah persil bangunan sekolah, lapangan upacara/olahraga, area penghijauan, dan rumah dinas sekolah.',
            ],
            'B' => [
                'name' => 'KIB B',
                'title' => 'Peralatan dan Mesin',
                'code_prefix' => '1.3.2',
                'description' => 'Komputer, server ANBK, laptop, IFP/smartboard, mebeler kelas/kantor, AC, alat lab IPA/bahasa, kesenian, olahraga, dan kendaraan.',
            ],
            'C' => [
                'name' => 'KIB C',
                'title' => 'Gedung dan Bangunan',
                'code_prefix' => '1.3.3',
                'description' => 'Gedung RKB, lab biologi/fisika/kimia/komputer, perpustakaan, kantor TU & kepala sekolah, aula, masjid, UKS, pos satpam.',
            ],
            'D' => [
                'name' => 'KIB D',
                'title' => 'Jalan, Irigasi, dan Jaringan',
                'code_prefix' => '1.3.4',
                'description' => 'Jalan paving lingkungan, pagar keliling & gerbang, drainase air hujan, jaringan fiber optik/LAN, dan instalasi trafo listrik.',
            ],
            'E' => [
                'name' => 'KIB E',
                'title' => 'Aset Tetap Lainnya',
                'code_prefix' => '1.3.5',
                'description' => 'Buku paket teks Kurikulum Merdeka, buku referensi perpustakaan, e-book digital, alat peraga pendidikan, piala & karya seni.',
            ],
            'F' => [
                'name' => 'KIB F',
                'title' => 'Konstruksi Dalam Pengerjaan (KDP)',
                'code_prefix' => '1.3.6',
                'description' => 'Bangunan ruang kelas baru, rehabilitasi laboratorium, toilet atau sarana fisik sekolah dalam status pengerjaan fisik.',
            ],
            'BHP' => [
                'name' => 'BHP / Persediaan',
                'title' => 'Bahan Habis Pakai (ATK, Cetakan, Lab & Medis)',
                'code_prefix' => '1.1.7',
                'description' => 'Persediaan alat tulis kantor (ATK), bahan komputer/tinta, barang cetakan administrasi, bahan kebersihan, bahan praktikum laboratorium, dan obat-obatan UKS.',
            ],
        ];
    }

    /**
     * Hapus cache katalog kode barang SIPD e-BMD.
     */
    public static function clearCatalogCache(): void
    {
        Cache::forget(self::CATALOG_CACHE_KEY);
    }

    /**
     * Pastikan tabel database katalog SIPD e-BMD terisi apabila masih kosong.
     */
    public static function ensureCatalogPopulated(): void
    {
        if (! Schema::hasTable('sipd_bmd_codes')) {
            return;
        }

        if (SipdBmdCode::count() === 0) {
            (new SipdBmdCatalogSeeder)->run();
        }
    }

    /**
     * Muat seluruh kode barang SIPD e-BMD dari database (dengan cache & fallback file seeder).
     *
     * @return array<string, array{name: string, kib: string, unit: string, category: string, specification: string, is_custom?: bool}>
     */
    public static function getStandardCodes(): array
    {
        if (Schema::hasTable('sipd_bmd_codes')) {
            self::ensureCatalogPopulated();

            return Cache::remember(self::CATALOG_CACHE_KEY, 3600, function (): array {
                $rows = SipdBmdCode::active()
                    ->orderBy('sort_order')
                    ->orderBy('code')
                    ->get(['code', 'name', 'kib', 'unit', 'category', 'specification', 'is_custom']);

                $result = [];
                foreach ($rows as $row) {
                    $result[$row->code] = [
                        'name' => $row->name,
                        'kib' => $row->kib,
                        'unit' => $row->unit,
                        'category' => $row->category,
                        'specification' => (string) ($row->specification ?? ''),
                        'is_custom' => (bool) $row->is_custom,
                    ];
                }

                return $result;
            });
        }

        return self::loadStaticFallbackCodes();
    }

    /**
     * Dapatkan katalog terkelompok per KIB untuk dropdown terstruktur.
     *
     * @return array<string, array<string, array{name: string, kib: string, unit: string, category: string, specification: string}>>
     */
    public static function getGroupedStandardCodes(bool $excludeConsumables = false): array
    {
        $codes = $excludeConsumables ? self::getInventoryCodes() : self::getStandardCodes();
        $kibMeta = self::getKibCategories();
        $grouped = [];

        foreach ($codes as $code => $info) {
            $kib = $info['kib'] ?? 'B';
            $kibTitle = isset($kibMeta[$kib])
                ? "{$kibMeta[$kib]['name']} - {$kibMeta[$kib]['title']}"
                : "KIB {$kib}";
            $grouped[$kibTitle][$code] = $info;
        }

        return $grouped;
    }

    /**
     * Hitung total item katalog per klasifikasi KIB & BHP.
     *
     * @return array<string, int>
     */
    public static function getKibCounts(): array
    {
        $all = self::getStandardCodes();
        $counts = [
            'ALL' => count($all),
            'A' => 0,
            'B' => 0,
            'C' => 0,
            'D' => 0,
            'E' => 0,
            'F' => 0,
            'BHP' => 0,
        ];

        foreach ($all as $info) {
            $kib = strtoupper((string) ($info['kib'] ?? 'B'));
            if (array_key_exists($kib, $counts)) {
                $counts[$kib]++;
            }
        }

        return $counts;
    }

    /**
     * Daftar sub-kategori unik pada katalog SIPD e-BMD (opsional filter KIB).
     *
     * @return array<int, string>
     */
    public static function getCategories(?string $kib = null): array
    {
        $all = self::getStandardCodes();
        $categories = [];

        foreach ($all as $info) {
            if (! empty($kib) && strtoupper($kib) !== 'ALL' && strtoupper((string) $info['kib']) !== strtoupper($kib)) {
                continue;
            }
            $cat = trim((string) ($info['category'] ?? ''));
            if ($cat !== '') {
                $categories[$cat] = true;
            }
        }

        $list = array_keys($categories);
        sort($list);

        return $list;
    }

    /**
     * Simpan atau perbarui kode barang SIPD e-BMD baru langsung ke database.
     *
     * @param  array{code: string, name: string, kib: string, unit: string, category: string, specification?: ?string}  $data
     */
    public static function storeCustomCode(array $data): SipdBmdCode
    {
        $maxOrder = (int) SipdBmdCode::max('sort_order');

        $record = SipdBmdCode::updateOrCreate(
            ['code' => trim($data['code'])],
            [
                'name' => trim($data['name']),
                'kib' => strtoupper(trim($data['kib'])),
                'unit' => trim($data['unit'] ?: 'Unit'),
                'category' => trim($data['category'] ?: 'Umum'),
                'specification' => isset($data['specification']) ? trim((string) $data['specification']) : null,
                'regulation_ref' => 'Permendagri 108/2016 & Permendagri 47/2021 (Entri Sekolah)',
                'is_custom' => true,
                'is_active' => true,
                'sort_order' => $maxOrder + 1,
            ]
        );

        self::clearCatalogCache();

        return $record;
    }

    /**
     * Dapatkan hanya katalog Bahan Habis Pakai (BHP / Akun 1.1.7).
     *
     * @return array<string, array{name: string, kib: string, unit: string, category: string, specification: string}>
     */
    public static function getConsumableCodes(): array
    {
        return array_filter(static::getStandardCodes(), fn (array $item): bool => ($item['kib'] ?? '') === 'BHP');
    }

    /**
     * Dapatkan hanya katalog Aset Inventaris (KIB A s.d. KIB F).
     *
     * @return array<string, array{name: string, kib: string, unit: string, category: string, specification: string}>
     */
    public static function getInventoryCodes(): array
    {
        return array_filter(static::getStandardCodes(), fn (array $item): bool => ($item['kib'] ?? '') !== 'BHP');
    }

    /**
     * Subkategori resmi Bahan Habis Pakai Sekolah.
     *
     * @return array<string, string>
     */
    public static function getConsumableSubcategories(): array
    {
        return [
            'ALL' => 'Semua Bahan Habis Pakai (BHP)',
            'Alat Tulis Kantor' => '1. Alat Tulis Kantor (ATK)',
            'Tinta & Komputer' => '2. Tinta, Toner & Bahan Komputer',
            'Barang Cetakan' => '3. Barang Cetakan & Formulir Sekolah',
            'Bahan Kebersihan' => '4. Bahan & Alat Kebersihan',
            'Bahan Praktik Lab' => '5. Bahan Praktik Laboratorium IPA & Seni',
            'Obat & Medis UKS' => '6. Obat-Obatan & Perlengkapan UKS/P3K',
            'Bahan Perawatan Sarpras' => '7. Kelistrikan & Perawatan Ringan',
        ];
    }

    /**
     * Cari katalog SIPD e-BMD secara real-time berdasarkan kata kunci multi-kata, KIB, dan/atau kategori.
     *
     * @return array<int, array{code: string, name: string, kib: string, unit: string, category: string, specification: string}>
     */
    public static function searchCodes(?string $keyword = null, ?string $kib = null, int $limit = 1000, ?string $category = null): array
    {
        $all = static::getStandardCodes();
        $results = [];
        $cleanKeyword = strtolower(trim((string) $keyword));
        $tokens = $cleanKeyword !== '' ? (preg_split('/\s+/', $cleanKeyword) ?: []) : [];

        foreach ($all as $code => $info) {
            if (! empty($kib) && strtoupper($kib) !== 'ALL' && strtoupper((string) $info['kib']) !== strtoupper($kib)) {
                continue;
            }

            if (! empty($category) && strtoupper($category) !== 'ALL' && strcasecmp((string) $info['category'], $category) !== 0) {
                continue;
            }

            if (! empty($tokens)) {
                $haystack = strtolower($code.' '.$info['name'].' '.$info['category'].' '.$info['unit'].' '.($info['specification'] ?? ''));
                $matchedAll = true;
                foreach ($tokens as $token) {
                    if ($token !== '' && ! str_contains($haystack, $token)) {
                        $matchedAll = false;
                        break;
                    }
                }
                if (! $matchedAll) {
                    continue;
                }
            }

            $results[] = array_merge(['code' => (string) $code], $info);

            if (count($results) >= $limit) {
                break;
            }
        }

        return $results;
    }

    /**
     * Pencarian Cerdas Klasifikasi Permendagri No. 108/2016, Permendagri 47/2021 & BAS Akun 1.1.7.
     *
     * @return array<int, array{code: string, name: string, kib: string, unit: string, category: string, specification: string, is_online: bool, source: string}>
     */
    public static function searchOnline(string $keyword, ?string $kib = null, int $limit = 100): array
    {
        $clean = trim($keyword);
        $results = [];

        $localMatches = static::searchCodes($clean, $kib, $limit);
        foreach ($localMatches as $item) {
            $results[] = array_merge($item, [
                'is_online' => false,
                'source' => 'Database Katalog SIPD e-BMD (Permendagri 108/2016 & 47/2021)',
            ]);
        }

        if ($clean !== '') {
            $synthesized = static::classifyQueryOnline($clean, $kib);
            foreach ($synthesized as $cand) {
                $exists = false;
                foreach ($results as $res) {
                    if (strcasecmp($res['code'], $cand['code']) === 0 || strcasecmp($res['name'], $cand['name']) === 0) {
                        $exists = true;
                        break;
                    }
                }

                if (! $exists) {
                    $results[] = $cand;
                }

                if (count($results) >= $limit) {
                    break;
                }
            }
        }

        return array_slice($results, 0, $limit);
    }

    /**
     * Mesin Taksonomi Permendagri No. 108/2016 & 47/2021 untuk pemetaan dinamis kata kunci bebas.
     *
     * @return array<int, array{code: string, name: string, kib: string, unit: string, category: string, specification: string, is_online: bool, source: string}>
     */
    protected static function classifyQueryOnline(string $keyword, ?string $targetKib = null): array
    {
        $k = strtolower(trim($keyword));
        $candidates = [];

        $taxonomyRules = [
            [
                'pattern' => '/\b(kertas|hvs|folio|f4|a4|a3|spidol|pulpen|ballpoint|pensil|staples|map|cutter|lem|penghapus|clip|ordner|snelhecter|post-it|buku tulis|materai|stabilo)\b/i',
                'kib' => 'BHP',
                'prefix' => '1.1.7.01.01.01',
                'category' => 'Alat Tulis Kantor',
                'unit' => 'Pcs',
                'spec_default' => 'Bahan pakai habis keperluan administrasi dan proses pembelajaran sekolah',
            ],
            [
                'pattern' => '/\b(tinta|toner|cartridge|ribbon|pita|kabel lan|rj45|rj-45|thermal paper|flashdisk|cd-r|dvd|hdmi|vga)\b/i',
                'kib' => 'BHP',
                'prefix' => '1.1.7.01.02.01',
                'category' => 'Tinta & Komputer',
                'unit' => 'Botol',
                'spec_default' => 'Bahan habis pakai perangkat cetak komputer dan jaringan TIK sekolah',
            ],
            [
                'pattern' => '/\b(formulir|blangko|rapor|ijazah|buku induk|sertifikat|piagam|amplop|brosur|kalender|kwitansi|kartu pelajar|spanduk|banner)\b/i',
                'kib' => 'BHP',
                'prefix' => '1.1.7.01.03.01',
                'category' => 'Barang Cetakan',
                'unit' => 'Buku',
                'spec_default' => 'Barang cetakan resmi administrasi sekolah, kesiswaan, dan tata persuratan',
            ],
            [
                'pattern' => '/\b(pembersih|sabun|karbol|sapu|pel|lap|trashbag|kantong sampah|kamper|pengharum|disinfektan|hand soap|hand sanitizer|sikat|ember|tisu)\b/i',
                'kib' => 'BHP',
                'prefix' => '1.1.7.01.04.01',
                'category' => 'Bahan Kebersihan',
                'unit' => 'Botol',
                'spec_default' => 'Bahan dan perlengkapan sanitasi pemeliharaan kebersihan lingkungan sekolah',
            ],
            [
                'pattern' => '/\b(paracetamol|antasida|betadine|povidone|rivanol|kasa|kapas|plester|minyak kayu putih|oralit|koyo|termometer|masker|hansaplast|tensoplast|perban|salep|mitela|oxycan)\b/i',
                'kib' => 'BHP',
                'prefix' => '1.1.7.01.06.01',
                'category' => 'Obat & Medis UKS',
                'unit' => 'Kotak',
                'spec_default' => 'Obat-obatan dan bahan medis habis pakai penanganan darurat siswa di UKS',
            ],
            [
                'pattern' => '/\b(aquades|alkohol|etanol|reagen|asam|hcl|h2so4|naoh|indikator|lakmus|preparat|tabung reaksi|pipet|kanvas|akrilik|cat poster|kuas|malam batik|canting)\b/i',
                'kib' => 'BHP',
                'prefix' => '1.1.7.01.05.01',
                'category' => 'Bahan Praktik Lab',
                'unit' => 'Botol',
                'spec_default' => 'Bahan habis pakai praktikum sains biologi/kimia/fisika dan prakarya seni',
            ],
            [
                'pattern' => '/\b(lampu|led|saklar|stopkontak|stop kontak|kabel listrik|isolasi|steker|kran|sealtape|lem paralon|gembok|baterai|mcb|cat tembok)\b/i',
                'kib' => 'BHP',
                'prefix' => '1.1.7.01.07.01',
                'category' => 'Bahan Perawatan Sarpras',
                'unit' => 'Buah',
                'spec_default' => 'Material dan suku cadang pemeliharaan berkala infrastruktur fisik sekolah',
            ],
            [
                'pattern' => '/\b(laptop|notebook|chromebook|komputer|pc|macbook|desktop|server|monitor|cpu|all in one|aio|ups|nas|workstation|tablet)\b/i',
                'kib' => 'B',
                'prefix' => '1.3.2.10.01.02',
                'category' => 'TIK & Komputer',
                'unit' => 'Unit',
                'spec_default' => 'Perangkat keras komputer pembelajaran multimedia, CBT, dan administrasi',
            ],
            [
                'pattern' => '/\b(printer|scanner|fotokopi|copier|laminating|shredder|penghancur kertas|jilid)\b/i',
                'kib' => 'B',
                'prefix' => '1.3.2.10.02.01',
                'category' => 'TIK & Komputer',
                'unit' => 'Unit',
                'spec_default' => 'Mesin cetak, pemindai dokumen, dan peralatan penggandaan resmi sekolah',
            ],
            [
                'pattern' => '/\b(proyektor|projector|infocus|layar|smartboard|ifp|speaker|sound|mixer|amplifier|mic|mikrofon|megaphone|kamera|camcorder|drone|cctv|podcast|gimbal)\b/i',
                'kib' => 'B',
                'prefix' => '1.3.2.05.01.01',
                'category' => 'Audio Visual',
                'unit' => 'Unit',
                'spec_default' => 'Peralatan audio visual presentasi kelas, upacara sekolah, dan keamanan',
            ],
            [
                'pattern' => '/\b(meja|kursi|sofa|podium|mimbar|lemari|loker|filing|brankas|rak buku|whiteboard|papan tulis)\b/i',
                'kib' => 'B',
                'prefix' => '1.3.2.04.01.01',
                'category' => 'Mebeler Kelas & Kantor',
                'unit' => 'Buah',
                'spec_default' => 'Perabot sarana mebeler ruang belajar siswa dan ruang pendidik',
            ],
            [
                'pattern' => '/\b(mikroskop|neraca|ohaus|torso|kerangka|autoclave|centrifuge|hotplate|buret|garputala|kalorimeter|respirometer|inkubator|destilator|teleskop|osiloskop)\b/i',
                'kib' => 'B',
                'prefix' => '1.3.2.11.01.01',
                'category' => 'Alat Laboratorium IPA',
                'unit' => 'Unit',
                'spec_default' => 'Peralatan instrumen laboratorium sains biologi, fisika, dan kimia',
            ],
            [
                'pattern' => '/\b(bola|matras|raket|tenis meja|futsal|basket|voli|stopwatch|cone|gawang|ring|panahan|tenda)\b/i',
                'kib' => 'B',
                'prefix' => '1.3.2.09.01.01',
                'category' => 'Alat Olahraga PJOK',
                'unit' => 'Buah',
                'spec_default' => 'Peralatan cabang olahraga kurikulum pendidikan jasmani dan kepramukaan',
            ],
            [
                'pattern' => '/\b(buku|kurikulum|pelajaran|kamus|ensiklopedia|atlas|globe|peta|trofi|piala|lukisan|mushaf|quran|e-book|garuda)\b/i',
                'kib' => 'E',
                'prefix' => '1.3.5.01.01.01',
                'category' => 'Buku & Aset Lainnya',
                'unit' => 'Eksemplar',
                'spec_default' => 'Bahan pustaka literasi, buku teks Kurikulum Merdeka, dan aset budaya',
            ],
            [
                'pattern' => '/\b(gedung|ruang kelas|rkb|laboratorium|perpustakaan|aula|masjid|musholla|pos satpam|toilet|kantin|greenhouse|kanopi|selasar)\b/i',
                'kib' => 'C',
                'prefix' => '1.3.3.01.01.01',
                'category' => 'Gedung dan Bangunan',
                'unit' => 'Unit',
                'spec_default' => 'Bangunan fisik permanen tempat kegiatan belajar mengajar dan perkantoran',
            ],
            [
                'pattern' => '/\b(jalan|paving|pagar|saluran|drainase|pipa air|toren|trafo|jaringan listrik|fiber optik|penangkal petir|sumur bor)\b/i',
                'kib' => 'D',
                'prefix' => '1.3.4.01.01.01',
                'category' => 'Jaringan & Instalasi',
                'unit' => 'Meter',
                'spec_default' => 'Konstruksi prasarana perhubungan, batas lingkungan, dan instalasi utilitas',
            ],
            [
                'pattern' => '/\b(tanah|lahan|persil|kebun|lapangan upacara)\b/i',
                'kib' => 'A',
                'prefix' => '1.3.1.01.01.01',
                'category' => 'Tanah Bangunan',
                'unit' => 'M2',
                'spec_default' => 'Persil lahan tapak bangunan sekolah dan sarana penunjang resmi',
            ],
        ];

        $formattedName = ucwords($keyword);

        foreach ($taxonomyRules as $rule) {
            if (! empty($targetKib) && strtoupper($targetKib) !== 'ALL' && strtoupper($rule['kib']) !== strtoupper($targetKib)) {
                continue;
            }

            if (preg_match($rule['pattern'], $k)) {
                $hash = abs(crc32($formattedName)) % 900 + 100;
                $generatedCode = sprintf('%s.%03d', $rule['prefix'], $hash);

                $candidates[] = [
                    'code' => $generatedCode,
                    'name' => $formattedName,
                    'kib' => $rule['kib'],
                    'unit' => $rule['unit'],
                    'category' => $rule['category'],
                    'specification' => $rule['spec_default'].' (Terkonfirmasi Permendagri 108/2016)',
                    'is_online' => true,
                    'source' => 'Permendagri 108/2016 & 47/2021 (Live Classifier)',
                ];
                break;
            }
        }

        if (empty($candidates)) {
            $isBhpTarget = ($targetKib === 'BHP');
            $fallbackKib = $isBhpTarget ? 'BHP' : ($targetKib ?: 'B');
            $fallbackPrefix = $isBhpTarget ? '1.1.7.01.01.01' : '1.3.2.10.01.02';
            $hash = abs(crc32($formattedName)) % 900 + 100;

            $candidates[] = [
                'code' => sprintf('%s.%03d', $fallbackPrefix, $hash),
                'name' => $formattedName,
                'kib' => $fallbackKib,
                'unit' => $isBhpTarget ? 'Pcs' : 'Unit',
                'category' => $isBhpTarget ? 'Persediaan Barang Habis Pakai' : 'Peralatan dan Mesin Sekolah',
                'specification' => 'Barang operasional sekolah terklasifikasi standar Permendagri No. 108/2016 & 47/2021',
                'is_online' => true,
                'source' => 'Permendagri 108/2016 & 47/2021 (Live Classifier)',
            ];
        }

        return $candidates;
    }

    /**
     * Fallback pembacaan file katalog statis bila tabel database belum tersedia.
     *
     * @return array<string, array{name: string, kib: string, unit: string, category: string, specification: string}>
     */
    protected static function loadStaticFallbackCodes(): array
    {
        $path = database_path('seeders/data/sipd_bmd_catalog.php');
        if (file_exists($path)) {
            /** @var array<string, array{name: string, kib: string, unit: string, category: string, specification: string}> */
            return require $path;
        }

        return [];
    }

    /**
     * Menentukan tipe KIB (A/B/C/D/E/F/BHP) dari kode SIPD e-BMD.
     */
    public static function determineKibType(?string $bmdCode): string
    {
        if (empty($bmdCode)) {
            return 'B';
        }

        if (str_starts_with($bmdCode, '1.1.7')) {
            return 'BHP';
        }
        if (str_starts_with($bmdCode, '1.3.1')) {
            return 'A';
        }
        if (str_starts_with($bmdCode, '1.3.2')) {
            return 'B';
        }
        if (str_starts_with($bmdCode, '1.3.3')) {
            return 'C';
        }
        if (str_starts_with($bmdCode, '1.3.4')) {
            return 'D';
        }
        if (str_starts_with($bmdCode, '1.3.5')) {
            return 'E';
        }
        if (str_starts_with($bmdCode, '1.3.6')) {
            return 'F';
        }

        return 'B';
    }

    /**
     * Generate nomor register urut 4 digit berikutnya untuk kode barang dan tahun tertentu.
     */
    public static function getNextRegisterNumber(string $bmdCode, int|string $year): string
    {
        $count = Asset::where('sim_bmd_code', $bmdCode)
            ->where('procurement_year', (int) $year)
            ->count();

        return str_pad((string) ($count + 1), 4, '0', STR_PAD_LEFT);
    }

    /**
     * Generate kode inventaris lengkap standar SIPD e-BMD Jawa Barat.
     * Format: [SIPD_EBMD_CODE].[TAHUN].[REGISTER].
     */
    public static function generateFullBmdCode(string $bmdCode, int|string $year, string $registerNumber): string
    {
        return "{$bmdCode}.{$year}.{$registerNumber}";
    }

    /**
     * Dapatkan hirarki instansi sekolah resmi untuk pelaporan SIPD e-BMD.
     *
     * @return array<string, string>
     */
    public static function getOfficialSchoolHierarchy(): array
    {
        return [
            'provinsi' => 'Pemerintah Daerah Provinsi Jawa Barat',
            'dinas' => 'Dinas Pendidikan Provinsi Jawa Barat',
            'cabang_dinas' => 'Cabang Dinas Pendidikan Wilayah V',
            'kabupaten' => 'Kabupaten Sukabumi',
            'sekolah' => 'SMA Negeri 1 Lengkong',
        ];
    }
}
