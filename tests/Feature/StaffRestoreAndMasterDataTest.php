<?php

use App\Models\AcademicYear;
use App\Models\SchoolIdentity;
use App\Models\Teacher;
use App\Models\User;
use App\Services\StaffMasterService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);

    SchoolIdentity::firstOrCreate(['id' => 1], [
        'name' => 'SMA NEGERI 1 LENGKONG',
        'npsn' => '20202211',
        'address' => 'Jl. Raya Lengkong No. 45 Sukabumi',
        'phone' => '0266-123456',
        'email' => 'info@sman1lengkong.sch.id',
    ]);

    $this->academicYear = AcademicYear::firstOrCreate(
        ['is_active' => true],
        ['name' => '2026/2027', 'semester' => 'Ganjil', 'start_date' => '2026-07-15', 'end_date' => '2027-06-25']
    );

    $this->admin = User::factory()->create([
        'role' => 'admin',
        'roles' => ['admin'],
    ]);
});

test('StaffMasterService populates TU and Satpam completely into teachers, users, and employees', function () {
    $result = StaffMasterService::seedOrRestoreStaff();

    expect($result['tu_count'])->toBe(9);
    expect($result['satpam_count'])->toBe(3);
    expect($result['total'])->toBe(12);

    // Verify Kaur TU
    $rachmat = Teacher::where('nip', '198112282025211059')->first();
    expect($rachmat)->not->toBeNull();
    expect($rachmat->name)->toBe('Rachmat Sugiarto, A.Md.');
    expect($rachmat->employment_type)->toBe('Tenaga Kependidikan');
    expect($rachmat->user)->not->toBeNull();
    expect($rachmat->user->role)->toBe('kepala_administrasi');

    // Verify Bendahara
    $rian = Teacher::where('nip', '199501172025211109')->first();
    expect($rian)->not->toBeNull();
    expect($rian->name)->toBe('Rian Hadiansyah, S.Pd.');
    expect($rian->employment_type)->toBe('Tenaga Kependidikan');

    // Verify Herdiansyah & Ahmad Fauji
    $herdiansyah = Teacher::where('name', 'Herdiansyah')->first();
    expect($herdiansyah)->not->toBeNull();
    expect($herdiansyah->user->avatar)->toBe('images/website/staff/tu_1795717572_xRoU_1795758995.jpg');

    $ahmadFauji = Teacher::where('name', 'Ahmad Fauji')->first();
    expect($ahmadFauji)->not->toBeNull();
    expect($ahmadFauji->user->avatar)->toBe('images/website/staff/tu_1795758978_fNcF.jpg');

    // Verify Satpam (Anjas, Deni Abdul Malik, Deden Apriansyah)
    $anjas = Teacher::where('name', 'Anjas')->first();
    expect($anjas)->not->toBeNull();
    expect($anjas->employment_type)->toBe('Tenaga Keamanan');
    expect($anjas->user->role)->toBe('satpam');

    $deden = Teacher::where('name', 'Deden Apriansyah')->first();
    expect($deden)->not->toBeNull();
    expect($deden->user->avatar)->toBe('images/website/staff/satpam_1795717076_gwGc_1795758790.jpg');

    // Dummy satpams should not exist
    expect(Teacher::where('name', 'Asep Saepudin')->exists())->toBeFalse();
    expect(Teacher::where('name', 'Bambang Sudibyo')->exists())->toBeFalse();
});

test('admin can access master teachers page with categories and restore staff action', function () {
    // Restore TU & Satpam
    $postRes = $this->actingAs($this->admin)->post(route('master.teachers.restore_staff'));
    $postRes->assertRedirect(route('master.teachers'));
    $postRes->assertSessionHas('success');

    // View All PTK
    $resAll = $this->actingAs($this->admin)->get(route('master.teachers'));
    $resAll->assertStatus(200);
    $resAll->assertSee('Semua PTK');
    $resAll->assertSee('Tenaga Pendidik (Guru)');
    $resAll->assertSee('Tenaga Kependidikan (TU) (9)');
    $resAll->assertSee('Satpam / Keamanan (3)');
    $resAll->assertSee('Rachmat Sugiarto, A.Md.');
    $resAll->assertSee('Deden Apriansyah');

    // Filter Tendik
    $resTendik = $this->actingAs($this->admin)->get(route('master.teachers', ['type' => 'tendik']));
    $resTendik->assertStatus(200);
    $resTendik->assertSee('Rachmat Sugiarto, A.Md.');
    $resTendik->assertSee('Rian Hadiansyah, S.Pd.');
    $resTendik->assertSee('Herdiansyah');
    $resTendik->assertSee('Ahmad Fauji');
    $resTendik->assertDontSee('Deden Apriansyah');

    // Filter Satpam
    $resSatpam = $this->actingAs($this->admin)->get(route('master.teachers', ['type' => 'satpam']));
    $resSatpam->assertStatus(200);
    $resSatpam->assertSee('Anjas');
    $resSatpam->assertSee('Deden Apriansyah');
    $resSatpam->assertDontSee('Rachmat Sugiarto, A.Md.');

    // Filter Guru
    $resGuru = $this->actingAs($this->admin)->get(route('master.teachers', ['type' => 'guru']));
    $resGuru->assertStatus(200);
    $resGuru->assertSee('Pian Sopian');
    $resGuru->assertDontSee('Deden Apriansyah');
});
