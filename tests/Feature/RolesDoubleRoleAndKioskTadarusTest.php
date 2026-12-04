<?php

use App\Models\AttendanceSession;
use App\Models\Employee;
use App\Models\ParentGuardian;
use App\Models\QuranTadarusLog;
use App\Models\QuranTahfidzRecord;
use App\Models\Role;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;

test('individual role dashboards display latest SIS-SMA1LE features cleanly without errors', function () {
    $class = SchoolClass::create(['name' => 'XI IPA 1', 'grade' => 'XI']);
    $teacherUser = User::factory()->create([
        'name' => 'Budi Pendidik, S.Pd.',
        'role' => 'guru',
        'roles' => ['guru'],
    ]);
    $teacher = Teacher::create([
        'user_id' => $teacherUser->id,
        'name' => 'Budi Pendidik, S.Pd.',
        'nip' => '198801012015011001',
        'gender' => 'L',
        'is_active' => true,
    ]);
    $class->update(['homeroom_teacher_id' => $teacher->id]);

    // 1. Guru
    $guruRes = $this->actingAs($teacherUser)->withSession(['active_role' => 'guru'])->get(route('dashboard'));
    $guruRes->assertStatus(200)
        ->assertViewIs('dashboards.teacher')
        ->assertSee(route('lms.journals.index'), false)
        ->assertSee(route('cbt.index'), false)
        ->assertSee(route('quran.tadarus.index'), false)
        ->assertSee(route('master.website_content'), false)
        ->assertSee('Refleksi', false);

    // 2. Wali Kelas
    $waliUser = User::factory()->create([
        'name' => 'Siti Walas, S.Pd.',
        'role' => 'wali_kelas',
        'roles' => ['wali_kelas', 'guru'],
    ]);
    $waliTeacher = Teacher::create([
        'user_id' => $waliUser->id,
        'name' => 'Siti Walas, S.Pd.',
        'nip' => '198902022015012002',
        'gender' => 'P',
        'is_active' => true,
    ]);
    $class->update(['homeroom_teacher_id' => $waliTeacher->id]);

    $waliRes = $this->actingAs($waliUser)->withSession(['active_role' => 'wali_kelas'])->get(route('dashboard'));
    $waliRes->assertStatus(200)
        ->assertViewIs('dashboards.homeroom')
        ->assertSee('Tadarus Kelas Binaan')
        ->assertSee(route('lms.journals.index'), false)
        ->assertSee(route('rapor_kurnas.index'), false)
        ->assertSee(route('master.website_content'), false);

    // 3. Wakasek Kurikulum
    $kurikulum = User::factory()->create(['role' => 'wakasek_kurikulum', 'roles' => ['guru', 'wakasek_kurikulum']]);
    $this->actingAs($kurikulum)->withSession(['active_role' => 'wakasek_kurikulum'])->get(route('dashboard'))
        ->assertStatus(200)
        ->assertViewIs('dashboards.wakasek_kurikulum')
        ->assertSee(route('lms.journals.index'), false)
        ->assertSee(route('cbt.index'), false)
        ->assertSee(route('rapor_kurnas.index'), false)
        ->assertSee(route('quran.tadarus.report'), false)
        ->assertSee(route('master.website_content'), false);

    // 4. Wakasek Kesiswaan
    $kesiswaan = User::factory()->create(['role' => 'wakasek_kesiswaan', 'roles' => ['guru', 'wakasek_kesiswaan']]);
    $this->actingAs($kesiswaan)->withSession(['active_role' => 'wakasek_kesiswaan'])->get(route('dashboard'))
        ->assertStatus(200)
        ->assertViewIs('dashboards.kesiswaan')
        ->assertSee(route('elections.index'), false)
        ->assertSee(route('quran.tadarus.report'), false)
        ->assertSee(route('students.scholarships.index'), false)
        ->assertSee(route('master.website_content'), false);

    // 5. Wakasek Humas
    $humas = User::factory()->create(['role' => 'wakasek_humas', 'roles' => ['guru', 'wakasek_humas']]);
    $this->actingAs($humas)->withSession(['active_role' => 'wakasek_humas'])->get(route('dashboard'))
        ->assertStatus(200)
        ->assertViewIs('dashboards.wakasek_humas')
        ->assertSee(route('master.website_content'), false)
        ->assertSee(route('guests.index'), false)
        ->assertSee(route('complaints.admin.index'), false)
        ->assertSee(route('parent.portal'), false);

    // 6. Wakasek Sarpras
    $sarpras = User::factory()->create(['role' => 'wakasek_sarpras', 'roles' => ['guru', 'wakasek_sarpras']]);
    $this->actingAs($sarpras)->withSession(['active_role' => 'wakasek_sarpras'])->get(route('dashboard'))
        ->assertStatus(200)
        ->assertViewIs('dashboards.wakasek_sarpras')
        ->assertSee(route('tu.sarpras.index'), false)
        ->assertSee(route('sarpras.assets.index'), false)
        ->assertSee(route('school_bell.index'), false)
        ->assertSee(route('master.website_content'), false);

    // 7. Guru BK / Koordinator BK
    $bk = User::factory()->create(['role' => 'koordinator_bk', 'roles' => ['guru', 'koordinator_bk']]);
    $this->actingAs($bk)->withSession(['active_role' => 'koordinator_bk'])->get(route('dashboard'))
        ->assertStatus(200)
        ->assertViewIs('dashboards.counselor')
        ->assertSee(route('bk.curhat.index'), false)
        ->assertSee(route('bk.akpd.index'), false)
        ->assertSee(route('quran.tadarus.report'), false)
        ->assertSee(route('master.website_content'), false);

    // 8. Staf Tata Usaha (TU)
    $tu = User::factory()->create(['role' => 'tu', 'roles' => ['tu']]);
    $this->actingAs($tu)->withSession(['active_role' => 'tu'])->followingRedirects()->get(route('dashboard'))
        ->assertStatus(200)
        ->assertSee(route('quran.tadarus.index'), false)
        ->assertSee(route('master.website_content'), false);

    // 9. Siswa & Siswa Pengelola Konten Web (adm_web)
    $studentUser = User::factory()->create(['role' => 'siswa', 'roles' => ['siswa']]);
    $student = Student::create([
        'user_id' => $studentUser->id,
        'nis' => '26279901',
        'nisn' => '0099112233',
        'name' => 'Raka Pelajar',
        'gender' => 'L',
        'class_id' => $class->id,
        'is_active' => true,
    ]);
    $this->actingAs($studentUser)->withSession(['active_role' => 'siswa'])->get(route('dashboard'))
        ->assertStatus(200)
        ->assertViewIs('dashboards.student')
        ->assertSee(route('cbt.index'), false)
        ->assertSee(route('quran.tadarus.index'), false)
        ->assertSee('Refleksi Guru', false)
        ->assertSee(route('elections.index'), false);

    // 10. Orang Tua
    $parentUser = User::factory()->create(['role' => 'orang_tua', 'roles' => ['orang_tua']]);
    ParentGuardian::create([
        'user_id' => $parentUser->id,
        'student_id' => $student->id,
        'name' => 'Wali Raka',
        'relationship' => 'Ayah',
        'phone' => '081234567890',
    ]);
    $this->actingAs($parentUser)->withSession(['active_role' => 'orang_tua'])->get(route('dashboard'))
        ->assertStatus(200)
        ->assertViewIs('dashboards.parent')
        ->assertSee('Laporan Tadarus Al-Qur\'an', false)
        ->assertSee(route('parent.portal'), false)
        ->assertSee(route('quran.tadarus.index'), false);

    // 11. Super Admin switcher updated without stale Rapor AI label
    $superAdmin = User::factory()->create(['role' => 'super_admin', 'roles' => ['super_admin']]);
    $this->actingAs($superAdmin)->withSession(['active_role' => 'super_admin'])->get(route('dashboard'))
        ->assertStatus(200)
        ->assertViewIs('dashboards.admin')
        ->assertDontSee('Rapor AI')
        ->assertSee('Pengawas Pembina')
        ->assertSee('Bendahara BOSP')
        ->assertSee(route('lms.journals.index'), false)
        ->assertSee(route('quran.tadarus.report'), false);
});

test('combined multi role dashboard renders all assigned double-role panels cleanly without missing qr route', function () {
    $class = SchoolClass::create(['name' => 'XII Merdeka 2', 'grade' => 'XII']);

    // Multi-role Pendidik Struktural (Guru + Wali Kelas + Wakasek Kurikulum + Wakasek Humas + Bendahara BOSP)
    $multiUser = User::factory()->create([
        'name' => 'Dra. Dewi Multiperan, M.Pd.',
        'role' => 'guru',
        'roles' => ['guru', 'wali_kelas', 'wakasek_kurikulum', 'wakasek_humas', 'bendahara_bosp', 'koordinator_keagamaan'],
        'is_active' => true,
    ]);
    $teacher = Teacher::create([
        'user_id' => $multiUser->id,
        'name' => 'Dra. Dewi Multiperan, M.Pd.',
        'nip' => '198005052009012003',
        'gender' => 'P',
        'is_active' => true,
    ]);
    $class->update(['homeroom_teacher_id' => $teacher->id]);

    // Active attendance QR session today to ensure combined_multi_role does NOT fail on old attendance.qr.display route
    AttendanceSession::create([
        'class_id' => $class->id,
        'teacher_id' => $teacher->id,
        'subject_or_activity' => 'Matematika Lanjut',
        'date' => now('Asia/Jakarta')->toDateString(),
        'start_time' => '07:00',
        'end_time' => '08:30',
        'qr_code_token' => 'test-token-12345',
    ]);

    $res = $this->actingAs($multiUser)
        ->withSession(['active_role' => 'all_roles'])
        ->get(route('dashboard'));

    $res->assertStatus(200)
        ->assertViewIs('dashboards.combined_multi_role')
        ->assertSee('Mode Terpadu Multi-Peran')
        ->assertSee('Matematika Lanjut')
        ->assertSee(route('attendance.qr.session'), false)
        ->assertSee('Tugas Wakasek Kurikulum (LMS GPS, CBT &amp; Rapor)', false)
        ->assertSee('Tugas Bidang Humas, Konten Web &amp; Tamu SIKATAS', false)
        ->assertSee('Tugas Adm. Ketatausahaan (TU / Bendahara / Operator)', false)
        ->assertSee(route('tu.keuangan.index'), false)
        ->assertSee(route('lms.journals.index'), false)
        ->assertSee(route('quran.tadarus.report'), false)
        ->assertSee(route('master.website_content'), false);

    // Multi-role Tendik + Perpustakaan + TA Kesiswaan
    $tendikMulti = User::factory()->create([
        'name' => 'Ahmad Tendik Pustaka',
        'role' => 'staff',
        'roles' => ['staff', 'ta_kesiswaan', 'kepala_perpustakaan'],
    ]);

    $resTendik = $this->actingAs($tendikMulti)
        ->withSession(['active_role' => 'all_roles'])
        ->get(route('dashboard'));

    $resTendik->assertStatus(200)
        ->assertViewIs('dashboards.combined_multi_role')
        ->assertSee(route('tu.kesiswaan.index'), false)
        ->assertSee(route('library.loans.index'), false)
        ->assertSee(route('quran.tadarus.index'), false);
});

test('kiosk tv adds tadarus slide right after prestasi with guru tu and siswa rankings and keeps upward scrolling hafalan feed', function () {
    Role::firstOrCreate(['name' => 'guru'], ['display_name' => 'Guru', 'level' => 30]);
    Role::firstOrCreate(['name' => 'tu'], ['display_name' => 'Staf TU', 'level' => 25]);
    Role::firstOrCreate(['name' => 'siswa'], ['display_name' => 'Siswa', 'level' => 10]);

    $class = SchoolClass::create(['name' => 'X Merdeka 3', 'grade' => 'X']);

    $guruUser = User::factory()->create(['name' => 'Ustadz Ahmad, S.Ag.', 'role' => 'guru', 'roles' => ['guru']]);
    Teacher::create(['user_id' => $guruUser->id, 'name' => 'Ustadz Ahmad', 'title' => 'S.Ag.', 'employment_type' => 'Guru', 'is_active' => true]);

    $tuUser = User::factory()->create(['name' => 'Dedi Staf TU', 'role' => 'tu', 'roles' => ['tu']]);
    Employee::create(['user_id' => $tuUser->id, 'name' => 'Dedi Staf TU', 'position' => 'Staf Administrasi', 'employment_type' => 'Tenaga Kependidikan', 'is_active' => true]);

    $siswaUser = User::factory()->create(['name' => 'Alya Siswa Tadarus', 'role' => 'siswa', 'roles' => ['siswa']]);
    $student = Student::create(['user_id' => $siswaUser->id, 'name' => 'Alya Siswa Tadarus', 'nis' => '26279988', 'nisn' => '0088776611', 'gender' => 'P', 'class_id' => $class->id, 'is_active' => true]);

    $baseLog = [
        'surah_number' => 78,
        'surah_name' => 'An-Naba',
        'juz_number' => 30,
        'ayah_start' => 1,
        'ayah_end' => 40,
        'reading_mode' => QuranTadarusLog::MODE_DIGITAL,
        'started_at' => now()->subMinutes(8),
        'last_heartbeat_at' => now(),
        'completed_at' => now(),
        'reading_date' => now('Asia/Jakarta')->toDateString(),
        'active_seconds' => 300,
        'min_expected_seconds' => 120,
        'scroll_coverage_pct' => 100,
        'checkpoint_passed' => true,
        'validity_score' => 98,
        'verification_status' => QuranTadarusLog::STATUS_VERIFIED,
    ];

    QuranTadarusLog::create(array_merge($baseLog, [
        'user_id' => $guruUser->id,
        'participant_group' => QuranTadarusLog::GROUP_GURU,
        'total_ayahs' => 40,
    ]));

    QuranTadarusLog::create(array_merge($baseLog, [
        'user_id' => $tuUser->id,
        'participant_group' => QuranTadarusLog::GROUP_TU,
        'total_ayahs' => 32,
        'ayah_end' => 32,
    ]));

    QuranTadarusLog::create(array_merge($baseLog, [
        'user_id' => $siswaUser->id,
        'participant_group' => QuranTadarusLog::GROUP_SISWA,
        'school_class_id' => $class->id,
        'total_ayahs' => 25,
        'ayah_end' => 25,
    ]));

    // Flagged log MUST NOT enter ranking
    $flaggedStudent = User::factory()->create(['name' => 'Siswa Flagged Anomali', 'role' => 'siswa', 'roles' => ['siswa']]);
    QuranTadarusLog::create(array_merge($baseLog, [
        'user_id' => $flaggedStudent->id,
        'participant_group' => QuranTadarusLog::GROUP_SISWA,
        'total_ayahs' => 200,
        'validity_score' => 20,
        'verification_status' => QuranTadarusLog::STATUS_FLAGGED,
    ]));

    // Yesterday's tahfidz record so today has 0 deposits (testing upward ticker feed fallback)
    QuranTahfidzRecord::create([
        'student_id' => $student->id,
        'class_id' => $class->id,
        'juz' => 30,
        'surah_number' => 112,
        'surah_name' => 'Al-Ikhlas',
        'ayat_range' => 'Ayat 1-4',
        'ayat_count' => 4,
        'makhraj' => 'Baik',
        'tajwid' => 'Sangat Baik',
        'kelancaran' => 'Sangat Baik',
        'overall_grade' => 'Lulus',
        'deposit_date' => now('Asia/Jakarta')->subDay()->toDateString(),
        'deposit_time' => '09:15',
        'examiner_name' => 'Ustadz Ahmad',
    ]);

    // Check API JSON payload
    $dataRes = $this->get(route('kiosk.data'));
    $dataRes->assertStatus(200);
    $json = $dataRes->json();

    expect($json)->toHaveKey('tadarus')
        ->and($json['tadarus']['rankings']['guru'][0]['name'])->toContain('Ustadz Ahmad')
        ->and($json['tadarus']['rankings']['guru'][0]['total_ayahs'])->toBe(40)
        ->and(strtoupper($json['tadarus']['rankings']['tu'][0]['name']))->toContain('DEDI STAF TU')
        ->and($json['tadarus']['rankings']['tu'][0]['total_ayahs'])->toBe(32)
        ->and($json['tadarus']['rankings']['siswa'][0]['name'])->toContain('Alya Siswa Tadarus')
        ->and($json['tadarus']['rankings']['siswa'][0]['total_ayahs'])->toBe(25)
        ->and(collect($json['tadarus']['rankings']['siswa'])->pluck('name')->implode(','))->not->toContain('Siswa Flagged Anomali')
        ->and($json['tahfidz']['recent'])->toBe([])
        ->and($json['tahfidz']['feed'])->toHaveCount(1)
        ->and($json['tahfidz']['feed'][0]['surah'])->toContain('Al-Ikhlas');

    // Check HTML rendering order & upward ticker classes
    $viewRes = $this->get(route('kiosk.index'));
    $viewRes->assertStatus(200)
        ->assertSee('10. Prestasi', false)
        ->assertSee('11. Tadarus', false)
        ->assertSee('12. Piket', false)
        ->assertSee('const TOTAL_SLIDES = 17;', false)
        ->assertSee('Tadarus Al-Qur\'an Terverifikasi: Ranking Guru, Staf TU &amp; Siswa', false)
        ->assertSee('Ustadz Ahmad', false)
        ->assertSee('DEDI STAF TU', false)
        ->assertSee('Alya Siswa Tadarus', false)
        ->assertDontSee('Siswa Flagged Anomali', false)
        ->assertSee('Setoran Hafalan Terbaru', false)
        ->assertSee('Al-Ikhlas (Ayat 1-4)', false);

    $html = $viewRes->getContent();
    $posPrestasi = strpos($html, 'id="slide-9"');
    $posTadarus = strpos($html, 'id="slide-10"');
    $posPiket = strpos($html, 'id="slide-11"');
    expect($posPrestasi)->toBeInt()
        ->and($posTadarus)->toBeGreaterThan($posPrestasi)
        ->and($posPiket)->toBeGreaterThan($posTadarus);
});
