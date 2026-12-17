<?php

use App\Models\AcademicYear;
use App\Models\SchoolClass;
use App\Models\SchoolIdentity;
use App\Models\Student;
use App\Models\StudentMutation;
use App\Models\User;

beforeEach(function () {
    SchoolIdentity::firstOrCreate(
        ['id' => 1],
        [
            'name' => 'SMA Negeri 1 Lengkong',
            'npsn' => '20202265',
            'headmaster_name' => 'H. Jajang Sutisna, M.Pd.',
            'headmaster_nip' => '196805141994121001',
        ]
    );

    $year = AcademicYear::firstOrCreate(
        ['name' => '2026/2027'],
        ['semester' => '1', 'is_active' => true]
    );

    $this->schoolClass = SchoolClass::firstOrCreate(
        ['name' => 'XI Merdeka 1'],
        ['grade' => 'XI', 'academic_year_id' => $year->id, 'is_active' => true]
    );

    $this->student = Student::create([
        'name' => 'Siswa Uji Mutasi',
        'nisn' => '0098887771',
        'nis' => '242510777',
        'gender' => 'L',
        'class_id' => $this->schoolClass->id,
        'academic_year_id' => $year->id,
        'is_active' => true,
        'status' => 'Aktif',
    ]);
});

test('koordinator bk, guru bk, dan tu kesiswaan dapat mengakses dan mengelola buku mutasi dalam satu kesatuan aplikasi', function () {
    $koordinatorBk = User::factory()->create([
        'name' => 'Koordinator BK Hebat',
        'role' => 'guru',
        'roles' => ['guru', 'koordinator_bk'],
        'is_active' => true,
    ]);

    $guruBk = User::factory()->create([
        'name' => 'Guru BK Teladan',
        'role' => 'guru_bk',
        'roles' => ['guru_bk', 'bk'],
        'is_active' => true,
    ]);

    $tuKesiswaan = User::factory()->create([
        'name' => 'Staf TU Kesiswaan',
        'role' => 'ta_kesiswaan',
        'roles' => ['staff', 'ta_kesiswaan'],
        'is_active' => true,
    ]);

    // 1. Koordinator BK melihat menu Buku Mutasi Siswa di dashboard & navigasi BK lalu mencatat mutasi pindah sekolah
    $this->actingAs($koordinatorBk)
        ->withSession(['active_role' => 'koordinator_bk'])
        ->get(route('bk.dashboard'))
        ->assertOk()
        ->assertSee('Buku Mutasi Siswa', false);

    $this->actingAs($koordinatorBk)
        ->withSession(['active_role' => 'koordinator_bk'])
        ->get(route('bk.mutations.index'))
        ->assertOk()
        ->assertSee('Buku Mutasi Peserta Didik', false)
        ->assertSee('Terintegrasi: Bimbingan Konseling', false)
        ->assertDontSee('Pusat Kendali TU', false);

    $this->actingAs($koordinatorBk)
        ->withSession(['active_role' => 'koordinator_bk'])
        ->post(route('bk.mutations.store'), [
            'student_id' => $this->student->id,
            'mutation_type' => 'Pindah Sekolah',
            'mutation_date' => '2026-12-17',
            'school_target_or_origin' => 'SMAN 1 Sukabumi',
            'reason' => 'Mengikuti tugas orang tua',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $mutation = StudentMutation::where('student_id', $this->student->id)->first();
    expect($mutation)->not->toBeNull();
    expect((int) $mutation->approved_by)->toBe($koordinatorBk->id);
    expect($this->student->fresh()->status)->toBe('Mutasi Keluar');

    // 2. TU Kesiswaan membuka Buku Mutasi di Adm. Ketatausahaan dan melihat catatan yang sama dari Koordinator BK
    $this->actingAs($tuKesiswaan)
        ->withSession(['active_role' => 'ta_kesiswaan'])
        ->get(route('mutations.index'))
        ->assertOk()
        ->assertSee('Pusat Kendali TU', false)
        ->assertSee('Siswa Uji Mutasi', false)
        ->assertSee('SMAN 1 Sukabumi', false)
        ->assertSee('Koordinator BK Hebat', false);

    // 3. TU Kesiswaan memperbarui data mutasi tersebut; perubahan langsung terlihat dari sisi Guru BK
    $this->actingAs($tuKesiswaan)
        ->withSession(['active_role' => 'ta_kesiswaan'])
        ->put(route('mutations.update', $mutation), [
            'mutation_type' => 'Siswa Masuk',
            'mutation_date' => '2026-12-17',
            'document_number' => '421.3/099-SMA1LE/MUT/2026',
            'school_target_or_origin' => 'SMAN 2 Cianjur',
            'reason' => 'Ralat mutasi pindahan masuk terverifikasi TU',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($this->student->fresh()->status)->toBe('Aktif');

    $this->actingAs($guruBk)
        ->withSession(['active_role' => 'guru_bk'])
        ->get(route('bk.mutations.index'))
        ->assertOk()
        ->assertSee('421.3/099-SMA1LE/MUT/2026', false)
        ->assertSee('SMAN 2 Cianjur', false);

    // 4. Guru BK dan TU Kesiswaan sama-sama dapat mencetak Buku Mutasi & Surat Pindah, lalu menghapus catatan
    $this->actingAs($guruBk)
        ->withSession(['active_role' => 'guru_bk'])
        ->get(route('bk.mutations.print-book'))
        ->assertOk()
        ->assertSee('BUKU CATATAN MUTASI PESERTA DIDIK', false);

    $this->actingAs($guruBk)
        ->withSession(['active_role' => 'guru_bk'])
        ->get(route('bk.mutations.print-letter', $mutation))
        ->assertOk()
        ->assertSee('Siswa Uji Mutasi', false);

    $this->actingAs($tuKesiswaan)
        ->withSession(['active_role' => 'ta_kesiswaan'])
        ->get(route('mutations.print-book'))
        ->assertOk();

    $this->actingAs($guruBk)
        ->withSession(['active_role' => 'guru_bk'])
        ->delete(route('bk.mutations.destroy', $mutation))
        ->assertRedirect()
        ->assertSessionHas('success');

    expect(StudentMutation::find($mutation->id))->toBeNull();
});

test('peran selain koordinator bk, guru bk, dan tu kesiswaan ditolak mengakses buku mutasi', function () {
    $pureTeacher = User::factory()->create(['role' => 'guru', 'roles' => ['guru'], 'is_active' => true]);
    $waliKelas = User::factory()->create(['role' => 'wali_kelas', 'roles' => ['guru', 'wali_kelas'], 'is_active' => true]);
    $studentUser = User::factory()->create(['role' => 'siswa', 'roles' => ['siswa'], 'is_active' => true]);
    $pengawas = User::factory()->create(['role' => 'pengawas_pembina', 'roles' => ['pengawas_pembina'], 'is_active' => true]);

    foreach ([$pureTeacher, $waliKelas, $studentUser, $pengawas] as $unauthorized) {
        $this->actingAs($unauthorized)->get(route('bk.mutations.index'))->assertStatus(403);
        $this->actingAs($unauthorized)->get(route('mutations.index'))->assertStatus(403);
        $this->actingAs($unauthorized)->post(route('bk.mutations.store'), [
            'student_id' => $this->student->id,
            'mutation_type' => 'Pindah Sekolah',
            'mutation_date' => '2026-12-17',
        ])->assertStatus(403);
    }

    // Wali kelas tidak melihat tombol Buku Mutasi Siswa di dashboard BK binaannya
    $this->actingAs($waliKelas)
        ->withSession(['active_role' => 'wali_kelas'])
        ->get(route('bk.dashboard'))
        ->assertOk()
        ->assertDontSee('Buku Mutasi Siswa', false);
});
