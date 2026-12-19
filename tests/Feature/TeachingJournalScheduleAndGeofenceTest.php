<?php

use App\Models\AuditLog;
use App\Models\ClassLearningAgenda;
use App\Models\CourseClass;
use App\Models\SchoolClass;
use App\Models\SchoolSetting;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeachingJournal;
use App\Models\User;
use Carbon\Carbon;

function createScheduledCourseForTeacher(array $schedules = [
    ['day' => 'Senin', 'start_time' => '08:00', 'end_time' => '09:30'],
]): array
{
    $teacherUser = User::factory()->create(['role' => 'guru', 'roles' => ['guru']]);
    $teacher = Teacher::create([
        'user_id' => $teacherUser->id,
        'name' => 'Rina Kusuma, S.Pd.',
        'nip' => fake()->unique()->numerify('19890412##########'),
        'is_active' => true,
    ]);

    $subject = Subject::first() ?? Subject::create([
        'code' => 'MAT-X-GEO',
        'name' => 'Matematika',
        'grade' => 'X',
        'group' => 'Wajib',
        'kkm' => 75,
    ]);

    $schoolClass = SchoolClass::first() ?? SchoolClass::create([
        'name' => 'X Merdeka 1',
        'grade' => 'X',
        'academic_year' => '2026/2027',
    ]);

    $firstSlot = $schedules[0] ?? null;

    $courseClass = CourseClass::create([
        'subject_id' => $subject->id,
        'class_id' => $schoolClass->id,
        'teacher_id' => $teacher->id,
        'day_of_week' => $firstSlot['day'] ?? null,
        'start_time' => $firstSlot['start_time'] ?? null,
        'end_time' => $firstSlot['end_time'] ?? null,
        'schedules' => empty($schedules) ? null : $schedules,
        'is_active' => true,
    ]);

    return [$teacherUser, $teacher, $courseClass];
}

function journalPayload(CourseClass $courseClass, array $overrides = []): array
{
    $nowWib = Carbon::now('Asia/Jakarta');

    return array_merge([
        'course_class_id' => $courseClass->id,
        'date' => $nowWib->toDateString(),
        'meeting_number' => 2,
        'time_slot' => '08:00 - 09:30 WIB',
        'topic' => 'Persamaan Linear Dua Variabel',
        'teaching_activities' => 'Penjelasan konsep, diskusi LKPD, dan latihan soal mandiri.',
        'hadir_count' => 34,
        'sakit_count' => 1,
        'izin_count' => 0,
        'alfa_count' => 0,
        'learning_achievement_status' => 'TERCAPAI',
        'latitude' => -7.56845,
        'longitude' => 112.04612,
    ], $overrides);
}

afterEach(function () {
    Carbon::setTestNow();
});

test('teacher can submit teaching journal in LMS during active course schedule and inside school geofence', function () {
    SchoolSetting::set('enable_geofence_radius', '1');
    Carbon::setTestNow(Carbon::parse('2026-10-19 08:30:00', 'Asia/Jakarta')); // Senin

    [$teacherUser, $teacher, $courseClass] = createScheduledCourseForTeacher([
        ['day' => 'Senin', 'start_time' => '08:00', 'end_time' => '09:30'],
    ]);

    $response = $this->actingAs($teacherUser)->post(route('lms.journals.store'), journalPayload($courseClass, [
        // Sengaja kirim time_slot berbeda untuk memastikan server mengunci ke slot jadwal aktif
        'time_slot' => '13:00 - 14:30 WIB',
    ]));

    $response->assertRedirect(route('lms.journals.index'));
    $response->assertSessionHas('success');

    $journal = TeachingJournal::where('course_class_id', $courseClass->id)->first();
    expect($journal)->not->toBeNull()
        ->and($journal->teacher_id)->toBe($teacher->id)
        ->and($journal->date->toDateString())->toBe('2026-10-19')
        ->and($journal->time_slot)->toBe('08:00 - 09:30 WIB')
        ->and($journal->latitude)->toEqualWithDelta(-7.56845, 0.0001)
        ->and($journal->longitude)->toEqualWithDelta(112.04612, 0.0001)
        ->and($journal->distance_meters)->toBeLessThanOrEqual(1.0);

    $agenda = ClassLearningAgenda::where('subject', $courseClass->subject->name)
        ->where('learning_topic', 'Persamaan Linear Dua Variabel')
        ->first();
    expect($agenda)->not->toBeNull()
        ->and($agenda->time_slot)->toBe('08:00 - 09:30 WIB');
});

test('teacher is blocked from submitting teaching journal outside configured course schedule hours or day', function () {
    SchoolSetting::set('enable_geofence_radius', '1');

    [$teacherUser, $teacher, $courseClass] = createScheduledCourseForTeacher([
        ['day' => 'Senin', 'start_time' => '08:00', 'end_time' => '09:30'],
    ]);

    // 1. Hari sama (Senin) tetapi sebelum jam masuk (07:45 WIB)
    Carbon::setTestNow(Carbon::parse('2026-10-19 07:45:00', 'Asia/Jakarta'));
    $beforeResp = $this->actingAs($teacherUser)->post(route('lms.journals.store'), journalPayload($courseClass));
    $beforeResp->assertRedirect();
    $beforeResp->assertSessionHas('error');
    expect(TeachingJournal::count())->toBe(0);

    // 2. Hari sama (Senin) tetapi sesudah jam berakhir (09:45 WIB)
    Carbon::setTestNow(Carbon::parse('2026-10-19 09:45:00', 'Asia/Jakarta'));
    $afterResp = $this->actingAs($teacherUser)->post(route('lms.journals.store'), journalPayload($courseClass));
    $afterResp->assertRedirect();
    $afterResp->assertSessionHas('error');
    expect(TeachingJournal::count())->toBe(0);

    // 3. Hari berbeda (Selasa) pada jam yang sama (08:30 WIB)
    Carbon::setTestNow(Carbon::parse('2026-10-20 08:30:00', 'Asia/Jakarta'));
    $wrongDayResp = $this->actingAs($teacherUser)->post(route('lms.journals.store'), journalPayload($courseClass));
    $wrongDayResp->assertRedirect();
    $wrongDayResp->assertSessionHas('error');
    expect(TeachingJournal::count())->toBe(0);

    expect(AuditLog::where('action', 'TEACHING_JOURNAL_OUTSIDE_SCHEDULE')->count())->toBe(3);
});

test('teacher is blocked when course class has no explicit schedule or date is backdated', function () {
    SchoolSetting::set('enable_geofence_radius', '1');
    Carbon::setTestNow(Carbon::parse('2026-10-19 08:30:00', 'Asia/Jakarta')); // Senin

    // 1. Kelas belum punya jadwal sama sekali
    [$teacherUser, $teacher, $unscheduledCourse] = createScheduledCourseForTeacher([]);
    $unscheduledResp = $this->actingAs($teacherUser)->post(route('lms.journals.store'), journalPayload($unscheduledCourse));
    $unscheduledResp->assertRedirect();
    $unscheduledResp->assertSessionHas('error');
    expect(TeachingJournal::count())->toBe(0);

    // 2. Mencoba backdate tanggal kemarin meski di dalam jam aktif
    [$teacherUser2, $teacher2, $scheduledCourse] = createScheduledCourseForTeacher([
        ['day' => 'Senin', 'start_time' => '08:00', 'end_time' => '09:30'],
    ]);
    $backdateResp = $this->actingAs($teacherUser2)->post(route('lms.journals.store'), journalPayload($scheduledCourse, [
        'date' => '2026-10-18',
    ]));
    $backdateResp->assertRedirect();
    $backdateResp->assertSessionHas('error');
    expect(TeachingJournal::count())->toBe(0);
});

test('teacher is blocked when GPS is missing or outside school geofence radius even during active schedule', function () {
    SchoolSetting::set('enable_geofence_radius', '1');
    Carbon::setTestNow(Carbon::parse('2026-10-19 08:30:00', 'Asia/Jakarta')); // Senin dalam jadwal

    [$teacherUser, $teacher, $courseClass] = createScheduledCourseForTeacher([
        ['day' => 'Senin', 'start_time' => '08:00', 'end_time' => '09:30'],
    ]);

    // 1. Tanpa koordinat GPS
    $missingGpsResp = $this->actingAs($teacherUser)->post(route('lms.journals.store'), journalPayload($courseClass, [
        'latitude' => null,
        'longitude' => null,
    ]));
    $missingGpsResp->assertRedirect();
    $missingGpsResp->assertSessionHas('error');
    expect(TeachingJournal::count())->toBe(0);

    // 2. Di luar radius sekolah (Jakarta ~500km dari titik sekolah)
    $outsideRadiusResp = $this->actingAs($teacherUser)->post(route('lms.journals.store'), journalPayload($courseClass, [
        'latitude' => -6.2088,
        'longitude' => 106.8456,
    ]));
    $outsideRadiusResp->assertRedirect();
    $outsideRadiusResp->assertSessionHas('error');
    expect(session('error'))->toContain('luar area');
    expect(TeachingJournal::count())->toBe(0);
    expect(AuditLog::where('action', 'TEACHING_JOURNAL_OUT_OF_GEOFENCE')->count())->toBe(1);
});

test('schedule lock remains enforced even when admin disables school geofence toggle', function () {
    SchoolSetting::set('enable_geofence_radius', '0');

    [$teacherUser, $teacher, $courseClass] = createScheduledCourseForTeacher([
        ['day' => 'Senin', 'start_time' => '08:00', 'end_time' => '09:30'],
    ]);

    // Di luar jam tetap ditolak meskipun geofence dimatikan
    Carbon::setTestNow(Carbon::parse('2026-10-19 10:30:00', 'Asia/Jakarta'));
    $outsideTimeResp = $this->actingAs($teacherUser)->post(route('lms.journals.store'), journalPayload($courseClass, [
        'latitude' => -6.2088,
        'longitude' => 106.8456,
    ]));
    $outsideTimeResp->assertSessionHas('error');
    expect(TeachingJournal::count())->toBe(0);

    // Di dalam jam diizinkan walau di luar radius karena enable_geofence_radius = 0
    Carbon::setTestNow(Carbon::parse('2026-10-19 08:30:00', 'Asia/Jakarta'));
    $insideTimeResp = $this->actingAs($teacherUser)->post(route('lms.journals.store'), journalPayload($courseClass, [
        'latitude' => -6.2088,
        'longitude' => 106.8456,
    ]));
    $insideTimeResp->assertRedirect(route('lms.journals.index'));
    $insideTimeResp->assertSessionHas('success');
    expect(TeachingJournal::count())->toBe(1);
});

test('teacher cannot bypass LMS journal rules via non-LMS learning agenda form', function () {
    $pureTeacherUser = User::factory()->create(['role' => 'guru', 'roles' => ['guru']]);
    $this->actingAs($pureTeacherUser)->get(route('students.learning-agendas.index'))->assertStatus(403);
    $this->actingAs($pureTeacherUser)->post(route('students.learning-agendas.store'), [
        'rombel' => 'X Merdeka 1',
        'date' => '2026-10-19',
        'time_slot' => '08:00 - 09:30',
        'subject' => 'Matematika',
        'learning_topic' => 'Bypass Luar LMS Guru',
    ])->assertStatus(403);

    $teacherWithTuRole = User::factory()->create([
        'role' => 'ta_kesiswaan',
        'roles' => ['ta_kesiswaan', 'guru'],
    ]);

    $indexResp = $this->actingAs($teacherWithTuRole)->get(route('students.learning-agendas.index'));
    $indexResp->assertStatus(200);
    $indexResp->assertSee('Isi Jurnal Guru di LMS');
    $indexResp->assertDontSee('+ Tambah Jurnal KBM');

    $storeResp = $this->actingAs($teacherWithTuRole)->post(route('students.learning-agendas.store'), [
        'rombel' => 'X Merdeka 1',
        'date' => '2026-10-19',
        'time_slot' => '08:00 - 09:30',
        'subject' => 'Matematika',
        'learning_topic' => 'Bypass Luar LMS',
    ]);

    $storeResp->assertRedirect(route('lms.journals.index'));
    $storeResp->assertSessionHas('error');
    expect(ClassLearningAgenda::where('learning_topic', 'Bypass Luar LMS')->count())->toBe(0);
    expect(ClassLearningAgenda::where('learning_topic', 'Bypass Luar LMS Guru')->count())->toBe(0);
});

test('lms journals page displays schedule status and active school geofence configuration', function () {
    SchoolSetting::set('enable_geofence_radius', '1');
    Carbon::setTestNow(Carbon::parse('2026-10-19 08:30:00', 'Asia/Jakarta')); // Senin

    [$teacherUser, $teacher, $courseClass] = createScheduledCourseForTeacher([
        ['day' => 'Senin', 'start_time' => '08:00', 'end_time' => '09:30'],
    ]);

    $response = $this->actingAs($teacherUser)->get(route('lms.journals.index'));
    $response->assertStatus(200);
    $response->assertSee('Ketentuan Pengisian Jurnal Mengajar LMS');
    $response->assertSee('Geofence Aktif:');
    $response->assertSee('08:00 - 09:30 WIB');
    $response->assertSee('Verifikasi Lokasi Sekolah');
});

test('wakasek kurikulum (tunggal maupun multi-peran guru + wakasek_kurikulum) dapat mengakses penuh fitur rekap agenda KBM tanpa membuka modul TU umum', function () {
    // 1. Akun guru merangkap wakasek_kurikulum (seperti role=guru, roles=['guru', 'wakasek_kurikulum']) dalam mode Semua Peran
    $multiKurikulum = User::factory()->create([
        'name' => 'Anne Listiyani, S.Si., M.Pd.',
        'role' => 'guru',
        'roles' => ['guru', 'wakasek_kurikulum'],
        'is_active' => true,
    ]);

    // Tombol Rekap Agenda KBM & Semua Agenda KBM tampil di dashboard multi-peran & sidebar Kurikulum
    $this->actingAs($multiKurikulum)
        ->withSession(['active_role' => 'all_roles'])
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee(route('students.learning-agendas.index'), false)
        ->assertSee('Rekap Agenda KBM', false);

    // Dapat mengakses halaman Rekap Agenda KBM, Cetak, Sinkron LMS, serta Simpan & Perbarui
    $this->actingAs($multiKurikulum)
        ->withSession(['active_role' => 'all_roles'])
        ->get(route('students.learning-agendas.index'))
        ->assertOk()
        ->assertSee('Agenda & Jurnal Pembelajaran Kelas', false)
        ->assertSee('+ Tambah Jurnal KBM');

    $this->actingAs($multiKurikulum)
        ->withSession(['active_role' => 'wakasek_kurikulum'])
        ->get(route('students.learning-agendas.index'))
        ->assertOk()
        ->assertSee('+ Tambah Jurnal KBM');

    $this->actingAs($multiKurikulum)
        ->withSession(['active_role' => 'wakasek_kurikulum'])
        ->get(route('students.learning-agendas.print', ['rombel' => 'X Merdeka 1']))
        ->assertOk();

    $this->actingAs($multiKurikulum)
        ->withSession(['active_role' => 'wakasek_kurikulum'])
        ->post(route('students.learning-agendas.sync'), ['rombel' => 'X Merdeka 1'])
        ->assertRedirect();

    $this->actingAs($multiKurikulum)
        ->withSession(['active_role' => 'wakasek_kurikulum'])
        ->post(route('students.learning-agendas.store'), [
            'rombel' => 'X Merdeka 1',
            'date' => '2026-10-19',
            'time_slot' => '1 - 2',
            'subject' => 'Matematika Wajib',
            'teacher_name' => 'Anne Listiyani, S.Si., M.Pd.',
            'learning_topic' => 'Supervisi Rekap Agenda KBM Wakasek Kurikulum',
            'students_present' => 36,
        ])
        ->assertRedirect();

    expect(ClassLearningAgenda::where('learning_topic', 'Supervisi Rekap Agenda KBM Wakasek Kurikulum')->exists())->toBeTrue();

    // Modul Adm. Ketatausahaan umum (/tu) tetap terlindungi bagi role dasar guru
    $this->actingAs($multiKurikulum)
        ->withSession(['active_role' => 'all_roles'])
        ->get(route('tu.dashboard'))
        ->assertStatus(403);

    // 2. Saat beralih eksplisit ke peran aktif 'guru', tetap tidak bisa bypass form manual
    $this->actingAs($multiKurikulum)
        ->withSession(['active_role' => 'guru'])
        ->post(route('students.learning-agendas.store'), [
            'rombel' => 'X Merdeka 1',
            'date' => '2026-10-19',
            'time_slot' => '3 - 4',
            'subject' => 'Matematika Wajib',
            'learning_topic' => 'Bypass Saat Mode Guru',
        ])
        ->assertRedirect(route('lms.journals.index'));

    // 3. Akun tunggal wakasek_kurikulum juga tampil dashboard & akses penuh Rekap Agenda KBM
    session()->forget('active_role');
    $standaloneKurikulum = User::factory()->create([
        'role' => 'wakasek_kurikulum',
        'roles' => ['wakasek_kurikulum'],
        'is_active' => true,
    ]);

    $this->actingAs($standaloneKurikulum)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertViewIs('dashboards.wakasek_kurikulum')
        ->assertSee(route('students.learning-agendas.index'), false)
        ->assertSee('Rekap Agenda KBM', false);

    $this->actingAs($standaloneKurikulum)
        ->get(route('students.learning-agendas.index'))
        ->assertOk()
        ->assertSee('+ Tambah Jurnal KBM');
});
