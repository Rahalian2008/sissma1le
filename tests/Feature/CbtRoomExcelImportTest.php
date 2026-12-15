<?php

use App\Models\CbtRoom;
use App\Models\Teacher;
use App\Models\User;
use App\Services\CbtRoomExcelService;
use App\Services\KurnasScoreExcelService;
use App\Support\PurePhpZip;
use Database\Seeders\CbtDefaultRoomsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::factory()->create(['role' => 'admin', 'roles' => ['admin']]);
    $this->teacherUser = User::factory()->create(['role' => 'guru', 'roles' => ['guru']]);
    $this->teacher = Teacher::create([
        'user_id' => $this->teacherUser->id,
        'nip' => '198608179999011051',
        'name' => 'Drs. Wahyu Santoso, M.Pd.',
        'gender' => 'L',
        'is_active' => true,
    ]);
    $this->studentUser = User::factory()->create(['role' => 'siswa', 'roles' => ['siswa']]);
});

test('admin dapat mengunduh template Excel (.xlsx) berisi 22 ruang siap edit lalu mengimpor sekaligus ke master ruang CBT', function () {
    // 1. Halaman Master Ruang menampilkan tombol & modal Import Excel fleksibel di @stack('modals')
    $indexHtml = $this->actingAs($this->admin)
        ->get(route('cbt.rooms.index'))
        ->assertOk()
        ->getContent();

    expect($indexHtml)->toContain('Import Excel (22+ Ruang)')
        ->and($indexHtml)->toContain('id="roomImportModal"')
        ->and($indexHtml)->toContain(route('cbt.rooms.import_template'));

    // 2. Unduh Template Excel (.xlsx)
    $downloadRes = $this->actingAs($this->admin)
        ->get(route('cbt.rooms.import_template'))
        ->assertOk();

    $xlsxBytes = $downloadRes->getContent();
    expect(substr($xlsxBytes, 0, 2))->toBe('PK')
        ->and($downloadRes->headers->get('content-disposition'))->toContain('Template_Import_Ruang_CBT_SIS_SMA1LE.xlsx');

    $tmpXlsx = tempnam(sys_get_temp_dir(), 'cbt_rooms_tpl_').'.xlsx';
    file_put_contents($tmpXlsx, $xlsxBytes);

    $zipEntries = PurePhpZip::readEntriesFromFile($tmpXlsx);
    expect($zipEntries)->toHaveKeys(['xl/workbook.xml', 'xl/sharedStrings.xml', 'xl/worksheets/sheet1.xml', 'xl/worksheets/sheet2.xml']);

    $parsedSheets = app(KurnasScoreExcelService::class)->parseSpreadsheetSheets($tmpXlsx, 'template.xlsx');
    expect(count($parsedSheets))->toBe(2)
        ->and(count($parsedSheets[0]))->toBeGreaterThanOrEqual(25); // 3 header rows + minimal 22 ruang

    // 3. Upload & Impor langsung file template 22 ruang tersebut ke sistem
    $uploaded = new UploadedFile(
        $tmpXlsx,
        'Template_Import_Ruang_CBT.xlsx',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        null,
        true
    );

    $this->actingAs($this->admin)
        ->post(route('cbt.rooms.import'), ['import_file' => $uploaded])
        ->assertRedirect()
        ->assertSessionHas('success');

    @unlink($tmpXlsx);

    expect(CbtRoom::count())->toBe(22)
        ->and(CbtRoom::where('code', 'R01')->first()?->name)->toBe('Ruang 01')
        ->and(CbtRoom::where('code', 'R01')->first()?->location)->toBeNull()
        ->and(CbtRoom::where('code', 'R01')->first()?->proctor_name)->toBeNull()
        ->and(CbtRoom::where('code', 'R22')->first()?->name)->toBe('Ruang 22')
        ->and(CbtRoom::where('code', 'R22')->first()?->location)->toBeNull()
        ->and(CbtRoom::where('code', 'R22')->first()?->proctor_name)->toBeNull()
        ->and(CbtRoom::where('code', 'R22')->first()?->capacity)->toBe(36)
        ->and(CbtRoom::where('code', 'R22')->first()?->is_active)->toBeTrue();
});

test('impor excel mendukung pembaruan ruang yang sudah ada tanpa duplikat serta penambahan ruang ke-23 dst termasuk status NONAKTIF dan normalisasi nama guru pengawas', function () {
    CbtRoom::create([
        'name' => 'Ruang 01',
        'code' => 'R01',
        'location' => 'Lama',
        'capacity' => 20,
        'proctor_name' => 'Pengawas Lama',
        'sort_order' => 1,
        'is_active' => true,
    ]);

    // Buat 24 baris Excel menggunakan builder template lalu bangun ulang dengan data kustom (R01 update + R02..R24 baru)
    $existing = collect();
    for ($i = 1; $i <= 24; $i++) {
        $pad = sprintf('%02d', $i);
        $existing->push(new CbtRoom([
            'name' => $i === 1 ? 'Ruang 01 Utama' : "Ruang {$pad}",
            'code' => "R{$pad}",
            'location' => "Gedung B Lantai {$i}",
            'capacity' => $i === 24 ? 40 : 32,
            'proctor_name' => $i === 1 ? 'drs. wahyu santoso, m.pd.' : "Pengawas Ruang {$pad}",
            'notes' => "Catatan {$pad}",
            'is_active' => $i !== 24,
        ]));
    }

    $xlsxBytes = app(CbtRoomExcelService::class)->generateRoomImportTemplateXlsx($existing, collect([$this->teacher]));
    $tmpCustom = tempnam(sys_get_temp_dir(), 'cbt_rooms_24_').'.xlsx';
    file_put_contents($tmpCustom, $xlsxBytes);

    $uploaded = new UploadedFile(
        $tmpCustom,
        'daftar_24_ruang.xlsx',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        null,
        true
    );

    $this->actingAs($this->admin)
        ->post(route('cbt.rooms.import'), ['import_file' => $uploaded])
        ->assertRedirect()
        ->assertSessionHas('success');

    @unlink($tmpCustom);

    // Total tepat 24 ruang (R01 diperbarui tanpa duplikat + 23 ruang baru)
    expect(CbtRoom::count())->toBe(24);

    $r1 = CbtRoom::where('code', 'R01')->firstOrFail();
    $r24 = CbtRoom::where('code', 'R24')->firstOrFail();

    expect($r1->name)->toBe('Ruang 01 Utama')
        ->and($r1->location)->toBe('Gedung B Lantai 1')
        ->and($r1->capacity)->toBe(32)
        // Nama guru dinormalisasi otomatis mengikuti ejaan resmi di master teachers
        ->and($r1->proctor_name)->toBe('Drs. Wahyu Santoso, M.Pd.')
        ->and($r24->name)->toBe('Ruang 24')
        ->and($r24->capacity)->toBe(40)
        ->and($r24->is_active)->toBeFalse();
});

test('impor ruang CBT mendukung format CSV ekspor Excel serta memblokir akses siswa dan berkas kosong', function () {
    // Siswa dilarang unduh maupun impor
    $this->actingAs($this->studentUser)->get(route('cbt.rooms.import_template'))->assertForbidden();
    $this->actingAs($this->studentUser)->post(route('cbt.rooms.import'))->assertForbidden();

    // Uji impor CSV hasil ekspor Microsoft Excel (22 baris)
    $csvLines = ['No,Nama Ruang,Kode Ruang,Lokasi / Gedung,Kapasitas,Nama Pengawas Ruang,Catatan Ruang,Status'];
    for ($i = 1; $i <= 22; $i++) {
        $pad = sprintf('%02d', $i);
        $csvLines[] = "{$i},Lab CBT {$pad},LAB{$pad},Gedung TIK,30,Pengawas {$pad},Sesi 1,AKTIF";
    }
    $tmpCsv = tempnam(sys_get_temp_dir(), 'cbt_rooms_csv_').'.csv';
    file_put_contents($tmpCsv, implode("\n", $csvLines));

    $csvUpload = new UploadedFile($tmpCsv, 'ruang_excel.csv', 'text/csv', null, true);

    $this->actingAs($this->admin)
        ->post(route('cbt.rooms.import'), ['import_file' => $csvUpload])
        ->assertRedirect()
        ->assertSessionHas('success');

    @unlink($tmpCsv);

    expect(CbtRoom::count())->toBe(22)
        ->and(CbtRoom::where('code', 'LAB22')->first()?->name)->toBe('Lab CBT 22');

    // Berkas Excel/CSV tanpa data valid menghasilkan pesan error tanpa crash
    $tmpEmpty = tempnam(sys_get_temp_dir(), 'cbt_empty_').'.csv';
    file_put_contents($tmpEmpty, "No,Nama Ruang\n,\n");
    $emptyUpload = new UploadedFile($tmpEmpty, 'kosong.csv', 'text/csv', null, true);

    $this->actingAs($this->admin)
        ->post(route('cbt.rooms.import'), ['import_file' => $emptyUpload])
        ->assertRedirect()
        ->assertSessionHas('error');

    @unlink($tmpEmpty);
});

test('opsi hapus semua ruang lama sebelum impor dan CbtDefaultRoomsSeeder menghasilkan 22 ruang bersih berkapasitas 36 tanpa lokasi maupun pengawas', function () {
    CbtRoom::create([
        'name' => 'Ruang Eksisting A',
        'code' => 'EXA',
        'location' => 'Gedung Lama',
        'capacity' => 18,
        'proctor_name' => 'Pengawas Lama',
        'is_active' => true,
    ]);
    CbtRoom::create([
        'name' => 'Ruang Eksisting B',
        'code' => 'EXB',
        'location' => 'Gedung B',
        'capacity' => 25,
        'proctor_name' => 'Pengawas B',
        'is_active' => true,
    ]);

    // 1. Uji impor Excel dengan replace_existing = 1 mengganti bersih 2 ruang lama -> 3 ruang baru
    $csvContent = implode("\n", [
        'No,Nama Ruang *,Kode Ruang,Lokasi / Gedung,Kapasitas,Nama Pengawas Ruang,Catatan Ruang,Status',
        '1,Ruang Baru 01,RB01,,36,,,AKTIF',
        '2,Ruang Baru 02,RB02,,36,,,AKTIF',
        '3,Ruang Baru 03,RB03,,36,,,AKTIF',
    ]);
    $tmpReplace = tempnam(sys_get_temp_dir(), 'cbt_replace_').'.csv';
    file_put_contents($tmpReplace, $csvContent);
    $replaceUpload = new UploadedFile($tmpReplace, 'ganti_ruang.csv', 'text/csv', null, true);

    $this->actingAs($this->admin)
        ->post(route('cbt.rooms.import'), [
            'import_file' => $replaceUpload,
            'replace_existing' => '1',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    @unlink($tmpReplace);

    expect(CbtRoom::count())->toBe(3)
        ->and(CbtRoom::where('code', 'EXA')->exists())->toBeFalse()
        ->and(CbtRoom::where('code', 'RB01')->first()?->location)->toBeNull()
        ->and(CbtRoom::where('code', 'RB01')->first()?->proctor_name)->toBeNull();

    // 2. Uji CbtDefaultRoomsSeeder menghapus 3 ruang sebelumnya lalu membuat tepat 22 ruang berkapasitas 36 tanpa lokasi & pengawas
    $this->seed(CbtDefaultRoomsSeeder::class);

    expect(CbtRoom::count())->toBe(22)
        ->and(CbtRoom::where('code', 'RB01')->exists())->toBeFalse()
        ->and(CbtRoom::where('capacity', 36)->count())->toBe(22)
        ->and(CbtRoom::whereNull('location')->count())->toBe(22)
        ->and(CbtRoom::whereNull('proctor_name')->count())->toBe(22)
        ->and(CbtRoom::orderBy('sort_order')->first()?->name)->toBe('Ruang 01')
        ->and(CbtRoom::orderByDesc('sort_order')->first()?->name)->toBe('Ruang 22');
});
