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

    expect($result['tu_count'])->toBe(7);
    expect($result['satpam_count'])->toBe(3);
    expect($result['total'])->toBe(10);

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

    // Verify Satpam
    $asep = Teacher::where('nip', '20202265004')->first();
    expect($asep)->not->toBeNull();
    expect($asep->name)->toBe('Asep Saepudin');
    expect($asep->employment_type)->toBe('Tenaga Keamanan');
    expect($asep->employment_status)->toBe('Satpam/Keamanan');
    expect($asep->user->role)->toBe('satpam');

    $bambang = Teacher::where('nip', '20202265006')->first();
    expect($bambang)->not->toBeNull();
    expect($bambang->name)->toBe('Bambang Sudibyo');
    expect($bambang->position)->toBe('Komandan Regu (Danru) Satpam');
});

test('admin can access master teachers page with categories and restore staff action', function () {
    // Create 1 teacher
    Teacher::create([
        'name' => 'Guru Matematika Test',
        'nip' => '198001012005011001',
        'employment_type' => 'Guru',
        'employment_status' => 'PNS',
        'title' => 'Guru Matematika',
        'position' => 'Guru Mata Pelajaran',
        'gender' => 'L',
        'is_active' => true,
    ]);

    // Restore TU & Satpam
    $postRes = $this->actingAs($this->admin)->post(route('master.teachers.restore_staff'));
    $postRes->assertRedirect(route('master.teachers'));
    $postRes->assertSessionHas('success');

    // View All PTK
    $resAll = $this->actingAs($this->admin)->get(route('master.teachers'));
    $resAll->assertStatus(200);
    $resAll->assertSee('Semua PTK');
    $resAll->assertSee('Tenaga Pendidik (Guru)');
    $resAll->assertSee('Tenaga Kependidikan (TU) (7)');
    $resAll->assertSee('Satpam / Keamanan (3)');
    $resAll->assertSee('Rachmat Sugiarto, A.Md.');
    $resAll->assertSee('Asep Saepudin');

    // Filter Tendik
    $resTendik = $this->actingAs($this->admin)->get(route('master.teachers', ['type' => 'tendik']));
    $resTendik->assertStatus(200);
    $resTendik->assertSee('Rachmat Sugiarto, A.Md.');
    $resTendik->assertSee('Rian Hadiansyah, S.Pd.');
    $resTendik->assertDontSee('Asep Saepudin');
    $resTendik->assertDontSee('Guru Matematika Test');

    // Filter Satpam
    $resSatpam = $this->actingAs($this->admin)->get(route('master.teachers', ['type' => 'satpam']));
    $resSatpam->assertStatus(200);
    $resSatpam->assertSee('Asep Saepudin');
    $resSatpam->assertSee('Bambang Sudibyo');
    $resSatpam->assertDontSee('Rachmat Sugiarto, A.Md.');
    $resSatpam->assertDontSee('Guru Matematika Test');

    // Filter Guru
    $resGuru = $this->actingAs($this->admin)->get(route('master.teachers', ['type' => 'guru']));
    $resGuru->assertStatus(200);
    $resGuru->assertSee('Guru Matematika Test');
    $resGuru->assertDontSee('Rachmat Sugiarto, A.Md.');
    $resGuru->assertDontSee('Asep Saepudin');
});
