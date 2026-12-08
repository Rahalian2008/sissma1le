<?php

use App\Models\Asset;
use App\Models\Budget;
use App\Models\BudgetItem;
use App\Models\CashTransaction;
use App\Models\RkasAccountCode;
use App\Models\SipdBmdCode;
use App\Models\User;
use App\Services\AccountCodeService;
use App\Services\SipdBmdService;

function actingTuAdmin(): User
{
    $user = User::where('role', 'admin')->first()
        ?? User::where('role', 'super_admin')->first()
        ?? User::factory()->create(['role' => 'super_admin']);

    return $user;
}

test('sipd bmd and rkas account catalogs are seeded automatically in database', function () {
    SipdBmdService::clearCatalogCache();
    AccountCodeService::clearCatalogCache();

    expect(SipdBmdCode::count())->toBeGreaterThanOrEqual(400);
    foreach (['A', 'B', 'C', 'D', 'E', 'F', 'BHP'] as $kib) {
        expect(SipdBmdCode::where('kib', $kib)->count())->toBeGreaterThan(0);
    }

    expect(RkasAccountCode::count())->toBeGreaterThanOrEqual(75);
    expect(RkasAccountCode::where('expenditure_type', 'Belanja Operasi')->count())->toBeGreaterThan(0);
    expect(RkasAccountCode::where('expenditure_type', 'Belanja Modal')->count())->toBeGreaterThan(0);

    foreach (array_keys(AccountCodeService::categories()) as $snpCategory) {
        expect(RkasAccountCode::where('snp_category', $snpCategory)->count())->toBeGreaterThan(0);
    }
});

test('sarpras sipd bmd catalog page, multi-word search, online search, and database store work end to end', function () {
    $admin = actingTuAdmin();

    $indexResponse = $this->actingAs($admin)->get(route('sarpras.sipd-bmd.index'));
    $indexResponse->assertStatus(200)
        ->assertSee('Katalog Kodefikasi Barang SIPD e-BMD')
        ->assertSee('Permendagri No. 108/2016');

    $searchResponse = $this->actingAs($admin)->getJson(route('sarpras.sipd-bmd.search', [
        'q' => 'laptop',
        'kib' => 'B',
    ]));
    $searchResponse->assertStatus(200)
        ->assertJsonPath('status', 'success');
    expect($searchResponse->json('total'))->toBeGreaterThan(0);

    $onlineResponse = $this->actingAs($admin)->getJson(route('sarpras.sipd-bmd.online-search', [
        'q' => 'proyektor',
    ]));
    $onlineResponse->assertStatus(200)
        ->assertJsonPath('status', 'success');
    expect($onlineResponse->json('total'))->toBeGreaterThan(0);

    $customCode = '1.3.2.10.02.99.0001';
    $storeResponse = $this->actingAs($admin)->postJson(route('sarpras.sipd-bmd.store'), [
        'code' => $customCode,
        'name' => 'Perangkat Smartboard Interactive Lab Bahasa Uji',
        'kib' => 'B',
        'unit' => 'Unit',
        'category' => 'Peralatan TIK & Multimedia Sekolah',
        'specification' => '86 inch 4K touchscreen panel khusus uji fitur',
    ]);
    $storeResponse->assertStatus(200)
        ->assertJsonPath('status', 'success')
        ->assertJsonPath('data.code', $customCode);

    expect(SipdBmdCode::where('code', $customCode)->where('is_custom', true)->exists())->toBeTrue();

    $afterSearch = SipdBmdService::searchCodes('Smartboard Interactive Lab Bahasa Uji', 'B');
    expect(collect($afterSearch)->pluck('code')->all())->toContain($customCode);
});

test('sarpras asset create/edit and warehouse catalog pages render expanded database catalogs', function () {
    $admin = actingTuAdmin();

    $asset = Asset::create([
        'code' => 'AST-TEST-BMD-01',
        'name' => 'Laptop Laboratorium Komputer Uji',
        'kib_type' => 'B',
        'sim_bmd_code' => '1.3.2.10.01.02.0002',
        'unit' => 'Unit',
        'condition' => 'Baik',
        'price' => 12500000,
    ]);

    $this->actingAs($admin)->get(route('sarpras.assets.create'))
        ->assertStatus(200)
        ->assertSee('id="preset-sim-bmd"', false)
        ->assertSee('Permendagri 108/2016');

    $this->actingAs($admin)->get(route('sarpras.assets.edit', $asset))
        ->assertStatus(200)
        ->assertSee('id="field-edit-kib"', false)
        ->assertSee('id="field-edit-unit"', false);

    $this->actingAs($admin)->get(route('warehouse.receipts.index'))
        ->assertStatus(200)
        ->assertSee('id="preset-sim-bmd"', false);

    $bhpCount = count(SipdBmdService::getConsumableCodes());
    $this->actingAs($admin)->get(route('warehouse.goods.index'))
        ->assertStatus(200)
        ->assertSee((string) $bhpCount);
});

test('finance account code catalog, search filtering, and database store follow permendikdasmen 8/2025', function () {
    $admin = actingTuAdmin();

    $this->actingAs($admin)->get(route('finance.account-codes.index'))
        ->assertStatus(200)
        ->assertSee('Katalog Kode Rekening BOS, Program 8 SNP')
        ->assertSee('Permendikdasmen No. 8 Tahun 2025');

    $modalSearch = $this->actingAs($admin)->getJson(route('finance.account-codes.search', [
        'expenditure_type' => 'Belanja Modal',
        'category' => 'Standar Sarpras',
    ]));
    $modalSearch->assertStatus(200)
        ->assertJsonPath('status', 'success');

    $modalItems = collect($modalSearch->json('data'));
    expect($modalItems->count())->toBeGreaterThan(0);
    expect($modalItems->every(fn (array $row): bool => ($row['expenditure_type'] ?? '') === 'Belanja Modal'))->toBeTrue();
    expect($modalItems->every(fn (array $row): bool => ($row['snp_category'] ?? '') === 'Standar Sarpras'))->toBeTrue();

    $storeResponse = $this->actingAs($admin)->postJson(route('finance.account-codes.store'), [
        'code' => '5.1.02.01.01.9999',
        'account_name' => 'Belanja Bahan Praktik Uji Laboratorium IPA',
        'expenditure_type' => 'Belanja Operasi',
        'snp_category' => 'Standar Proses',
        'program_name' => 'Program Pengembangan Standar Proses',
        'activity_code' => '03.05.99',
        'activity_name' => 'Kegiatan Praktikum Uji Sains Terpadu',
        'bosp_component' => 'Pelaksanaan Kegiatan Pembelajaran dan Bermain',
        'description' => 'Pengujian entri kode rekening custom RKAS BOS',
    ]);
    $storeResponse->assertStatus(200)
        ->assertJsonPath('status', 'success')
        ->assertJsonPath('data.code', '5.1.02.01.01.9999');

    expect(RkasAccountCode::where('code', '5.1.02.01.01.9999')->where('is_custom', true)->exists())->toBeTrue();
    expect(collect(AccountCodeService::all())->pluck('code')->all())->toContain('5.1.02.01.01.9999');
});

test('finance budgets, tu keuangan hub, bku ledger, print, and csv integrate updated bos codes and rkas activities', function () {
    $admin = actingTuAdmin();

    $month = date('m');
    $year = date('Y');

    $budget = Budget::create([
        'fiscal_year' => (int) $year,
        'funding_source' => 'BOSP Reguler',
        'total_allocation' => 50000000,
        'description' => 'RKAS Uji Permendikdasmen 8/2025',
    ]);

    $modalBudgetItem = BudgetItem::create([
        'budget_id' => $budget->id,
        'account_code' => '5.2.02.10.01.0002',
        'program_name' => 'Program Pengembangan Sarana dan Prasarana Sekolah',
        'activity_name' => 'Pengadaan Laptop Multimedia Uji',
        'allocated_amount' => 20000000,
        'realized_amount' => 15000000,
    ]);

    $opBudgetItem = BudgetItem::create([
        'budget_id' => $budget->id,
        'account_code' => '5.1.02.01.01.0024',
        'program_name' => 'Program Pengembangan Standar Pengelolaan',
        'activity_name' => 'Pengadaan ATK Kertas HVS Uji',
        'allocated_amount' => 5000000,
        'realized_amount' => 1200000,
    ]);

    CashTransaction::create([
        'evidence_number' => 'BKK-TEST-OP-001',
        'transaction_date' => "{$year}-{$month}-05",
        'type' => 'Pengeluaran',
        'funding_source' => 'BOSP Reguler',
        'budget_item_id' => $opBudgetItem->id,
        'account_code' => '5.1.02.01.01.0024',
        'description' => 'Pembelian Kertas HVS A4 Uji',
        'recipient_or_payer' => 'Toko ATK Sejahtera',
        'debit' => 0,
        'credit' => 1200000,
        'running_balance' => -1200000,
        'payment_method' => 'Transfer Bank',
    ]);

    CashTransaction::create([
        'evidence_number' => 'BKK-TEST-MD-002',
        'transaction_date' => "{$year}-{$month}-10",
        'type' => 'Pengeluaran',
        'funding_source' => 'BOSP Reguler',
        'budget_item_id' => $modalBudgetItem->id,
        'account_code' => '5.2.02.10.01.0002',
        'description' => 'Pengadaan Laptop TIK Uji',
        'recipient_or_payer' => 'CV Teknologi Nusantara',
        'debit' => 0,
        'credit' => 15000000,
        'running_balance' => -16200000,
        'payment_method' => 'Transfer Bank',
    ]);

    $this->actingAs($admin)->get(route('tu.keuangan.index'))
        ->assertStatus(200)
        ->assertSee(route('finance.account-codes.index'), false);

    $this->actingAs($admin)->get(route('finance.budgets.index'))
        ->assertStatus(200)
        ->assertSee(route('finance.account-codes.index'), false)
        ->assertSee('Permendikdasmen 8/2025');

    $this->actingAs($admin)->get(route('finance.bku.index', ['month' => $month, 'year' => $year]))
        ->assertStatus(200)
        ->assertSee('5.1.02.01.01.0024')
        ->assertSee('5.2.02.10.01.0002')
        ->assertSee('Program Pengembangan Sarana dan Prasarana Sekolah')
        ->assertSee('Pengadaan Laptop Multimedia Uji');

    $this->actingAs($admin)->get(route('finance.bku.index', [
        'month' => $month,
        'year' => $year,
        'expenditure_type' => 'modal',
    ]))
        ->assertStatus(200)
        ->assertSee('5.2.02.10.01.0002')
        ->assertDontSee('5.1.02.01.01.0024');

    $this->actingAs($admin)->get(route('finance.bku.index', [
        'month' => $month,
        'year' => $year,
        'q' => 'Kertas HVS',
    ]))
        ->assertStatus(200)
        ->assertSee('5.1.02.01.01.0024')
        ->assertDontSee('5.2.02.10.01.0002');

    $this->actingAs($admin)->get(route('finance.bku.print', ['month' => $month, 'year' => $year]))
        ->assertStatus(200)
        ->assertSee('Kode Rekening')
        ->assertSee('5.2.02.10.01.0002');

    $csvResponse = $this->actingAs($admin)->get(route('finance.bku.export-csv', ['month' => $month, 'year' => $year]));
    $csvResponse->assertStatus(200);
    $csvContent = $csvResponse->streamedContent();
    expect($csvContent)->toContain('Kode Rekening');
    expect($csvContent)->toContain('Program RKAS (8 SNP)');
    expect($csvContent)->toContain('5.2.02.10.01.0002');
});
