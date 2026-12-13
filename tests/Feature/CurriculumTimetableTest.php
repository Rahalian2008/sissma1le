<?php

use App\Models\AcademicYear;
use App\Models\CourseClass;
use App\Models\CurriculumTimetable;
use App\Models\CurriculumTimetableAllocation;
use App\Models\CurriculumTimetableEntry;
use App\Models\CurriculumTimetablePeriod;
use App\Models\LmsSubjectAttendance;
use App\Models\ParentGuardian;
use App\Models\Room;
use App\Models\SchoolBell;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Services\CurriculumTimetableService;
use App\Support\RolePermissionMatrix;

beforeEach(function () {
    $this->academicYear = AcademicYear::where('is_active', true)->first()
        ?? AcademicYear::create([
            'name' => '2025/2026',
            'semester' => '1',
            'is_active' => true,
            'start_date' => '2025-07-14',
            'end_date' => '2026-06-26',
        ]);

    $this->wakasek = User::factory()->create([
        'role' => 'wakasek_kurikulum',
        'roles' => ['wakasek_kurikulum'],
    ]);
    $this->teacherUser = User::factory()->create([
        'role' => 'guru',
        'roles' => ['guru'],
    ]);
    $this->studentUser = User::factory()->create([
        'role' => 'siswa',
        'roles' => ['siswa'],
    ]);
});

test('menu kurikulum jadwal pembelajaran muncul untuk semua peran sesuai kapasitas otorisasi masing-masing', function () {
    expect(RolePermissionMatrix::canAccess($this->wakasek, 'curriculum_schedules', 'wakasek_kurikulum'))->toBeTrue();
    expect(RolePermissionMatrix::canAccess($this->teacherUser, 'curriculum_schedules', 'guru'))->toBeTrue();
    expect(RolePermissionMatrix::canAccess($this->studentUser, 'curriculum_schedules', 'siswa'))->toBeTrue();

    $parentUser = User::factory()->create(['role' => 'orang_tua', 'roles' => ['orang_tua']]);
    $pengawasUser = User::factory()->create(['role' => 'pengawas_pembina', 'roles' => ['pengawas_pembina']]);
    $tuUser = User::factory()->create(['role' => 'tu', 'roles' => ['tu']]);

    expect(RolePermissionMatrix::canAccess($parentUser, 'curriculum_schedules', 'orang_tua'))->toBeTrue();
    expect(RolePermissionMatrix::canAccess($pengawasUser, 'curriculum_schedules', 'pengawas_pembina'))->toBeTrue();
    expect(RolePermissionMatrix::canAccess($tuUser, 'curriculum_schedules', 'tu'))->toBeTrue();

    $this->actingAs($this->wakasek)->get(route('curriculum_schedules.index'))
        ->assertOk()
        ->assertSee('Jadwal Pembelajaran (Jadwal KBM)', false)
        ->assertSee('sidebar-label font-semibold">Jadwal KBM</span>', false)
        ->assertSeeInOrder(['Rapor Kurnas', 'Jadwal KBM', 'LMS Pembelajaran', 'Ujian Online (CBT)']);

    // Siswa, Orang Tua, Pengawas, dan TU dapat membuka halaman sesuai kapasitasnya (baca saja)
    $this->actingAs($this->studentUser)->get(route('curriculum_schedules.index'))
        ->assertOk()
        ->assertSee('Jadwal KBM Kelas')
        ->assertDontSee('Buat Draf Jadwal Baru');

    $this->actingAs($parentUser)->get(route('curriculum_schedules.index'))
        ->assertOk()
        ->assertSee('Pemantau Jadwal KBM Kelas Putra/Putri')
        ->assertDontSee('Buat Draf Jadwal Baru');

    $this->actingAs($pengawasUser)->get(route('curriculum_schedules.index'))
        ->assertOk()
        ->assertSee('Monitoring Jadwal KBM')
        ->assertDontSee('Generate Anti-Bentrok');

    $this->actingAs($tuUser)->get(route('curriculum_schedules.index'))
        ->assertOk()
        ->assertSee('Jadwal KBM Sekolah')
        ->assertDontSee('Buat Draf Jadwal Baru');

    // Mutasi jadwal tetap 403 bagi non-kurikulum (Guru, Siswa, TU, Orang Tua)
    foreach ([$this->teacherUser, $this->studentUser, $parentUser, $tuUser] as $nonManager) {
        $this->actingAs($nonManager)->post(route('curriculum_schedules.store'), [
            'name' => 'Unauthorized',
            'academic_year_id' => $this->academicYear->id,
            'semester' => '1',
            'preset_key' => 'sman1_47jp',
        ])->assertForbidden();
    }
});

test('mesin generator menyusun jadwal multi kelas tanpa bentrok guru, kelas, ruangan, atau jam istirahat', function () {
    $class1 = SchoolClass::create(['name' => 'X-Timetable-1', 'grade' => 'X', 'academic_year_id' => $this->academicYear->id]);
    $class2 = SchoolClass::create(['name' => 'X-Timetable-2', 'grade' => 'X', 'academic_year_id' => $this->academicYear->id]);

    $subMath = Subject::firstOrCreate(['code' => 'MAT-TT'], ['name' => 'Matematika', 'grade' => 'X', 'group' => 'A', 'kkm' => 75, 'is_active' => true]);
    $subInfo = Subject::firstOrCreate(['code' => 'INF-TT'], ['name' => 'Informatika', 'grade' => 'X', 'group' => 'A', 'kkm' => 75, 'is_active' => true]);
    $subIndo = Subject::firstOrCreate(['code' => 'IND-TT'], ['name' => 'Bahasa Indonesia', 'grade' => 'X', 'group' => 'A', 'kkm' => 75, 'is_active' => true]);

    $teacherA = Teacher::create(['name' => 'Guru Matematika Bersama', 'gender' => 'L', 'is_active' => true]);
    $teacherB = Teacher::create(['name' => 'Guru Informatika Lab', 'gender' => 'P', 'is_active' => true]);
    $teacherC = Teacher::create(['user_id' => $this->teacherUser->id, 'name' => 'Guru Bahasa Indonesia', 'gender' => 'P', 'is_active' => true]);

    $labRoom = Room::create(['code' => 'LAB-KOMP-TT', 'name' => 'Lab Komputer 1', 'capacity' => 36]);

    // Guru A mengajar 2 kelas sekaligus (4 JP per kelas); Guru B menggunakan 1 ruangan Lab Komputer untuk 2 kelas (4 JP per kelas)
    $this->actingAs($this->wakasek)->post(route('curriculum_schedules.store'), [
        'name' => 'Jadwal Uji Anti-Bentrok 2025',
        'academic_year_id' => $this->academicYear->id,
        'semester' => '1',
        'preset_key' => 'sman1_47jp',
        'auto_sync_master' => '0',
    ])->assertRedirect();

    $timetable = CurriculumTimetable::where('name', 'Jadwal Uji Anti-Bentrok 2025')->firstOrFail();

    foreach ([$class1, $class2] as $cls) {
        $this->actingAs($this->wakasek)->post(route('curriculum_schedules.allocations.store', $timetable->id), [
            'school_class_id' => $cls->id,
            'subject_id' => $subMath->id,
            'teacher_id' => $teacherA->id,
            'weekly_jp' => 4,
            'max_jp_per_day' => 2,
            'blocked_days' => ['Jumat'],
        ])->assertRedirect();

        $this->actingAs($this->wakasek)->post(route('curriculum_schedules.allocations.store', $timetable->id), [
            'school_class_id' => $cls->id,
            'subject_id' => $subInfo->id,
            'teacher_id' => $teacherB->id,
            'room_id' => $labRoom->id,
            'weekly_jp' => 4,
            'max_jp_per_day' => 2,
        ])->assertRedirect();

        $this->actingAs($this->wakasek)->post(route('curriculum_schedules.allocations.store', $timetable->id), [
            'school_class_id' => $cls->id,
            'subject_id' => $subIndo->id,
            'teacher_id' => $teacherC->id,
            'weekly_jp' => 3,
            'max_jp_per_day' => 2,
        ])->assertRedirect();
    }

    $genResp = $this->actingAs($this->wakasek)->post(route('curriculum_schedules.generate', $timetable->id), [
        'preserve_locked' => '1',
    ]);
    $genResp->assertRedirect()->assertSessionHas('success');

    $timetable->refresh();
    expect($timetable->generation_summary['placed_jp'])->toBe(22);
    expect($timetable->generation_summary['target_jp'])->toBe(22);
    expect($timetable->generation_summary['conflicts_count'])->toBe(0);

    // Pastikan tidak ada jadwal Matematika milik Guru A jatuh pada hari Jumat (diblokir)
    expect(CurriculumTimetableEntry::where('timetable_id', $timetable->id)->where('teacher_id', $teacherA->id)->where('day', 'Jumat')->count())->toBe(0);

    // Audit ketat seluruh pasangan (day, period_number) tidak bentrok guru, kelas, ataupun Lab Komputer
    $audit = app(CurriculumTimetableService::class)->auditConflicts($timetable);
    expect($audit['total_conflicts'])->toBe(0);

    // Pastikan tidak ada entri menimpa slot non-KBM (break/ceremony/ishoma)
    $nonKbmIds = CurriculumTimetablePeriod::where('timetable_id', $timetable->id)->where('is_kbm_slot', false)->pluck('id');
    expect(CurriculumTimetableEntry::where('timetable_id', $timetable->id)->whereIn('period_id', $nonKbmIds)->count())->toBe(0);
});

test('penempatan manual dan tukar slot menjaga validasi anti bentrok serta mempertahankan slot terkunci', function () {
    $class1 = SchoolClass::create(['name' => 'XI-Swap-1', 'grade' => 'XI', 'academic_year_id' => $this->academicYear->id]);
    $class2 = SchoolClass::create(['name' => 'XI-Swap-2', 'grade' => 'XI', 'academic_year_id' => $this->academicYear->id]);
    $sub1 = Subject::firstOrCreate(['code' => 'FIS-SW'], ['name' => 'Fisika', 'grade' => 'XI', 'group' => 'B', 'kkm' => 75, 'is_active' => true]);
    $sub2 = Subject::firstOrCreate(['code' => 'KIM-SW'], ['name' => 'Kimia', 'grade' => 'XI', 'group' => 'B', 'kkm' => 75, 'is_active' => true]);
    $t1 = Teacher::create(['name' => 'Guru Fisika', 'gender' => 'L', 'is_active' => true]);
    $t2 = Teacher::create(['name' => 'Guru Kimia', 'gender' => 'P', 'is_active' => true]);

    $timetable = CurriculumTimetable::create([
        'name' => 'Jadwal Manual Guard',
        'academic_year_id' => $this->academicYear->id,
        'semester' => '1',
        'preset_key' => 'sman1_47jp',
    ]);
    app(CurriculumTimetableService::class)->seedPresetPeriods($timetable, 'sman1_47jp');

    $senin1 = CurriculumTimetablePeriod::where('timetable_id', $timetable->id)->where('day', 'Senin')->where('period_number', 1)->firstOrFail();
    $senin2 = CurriculumTimetablePeriod::where('timetable_id', $timetable->id)->where('day', 'Senin')->where('period_number', 2)->firstOrFail();
    $istirahat = CurriculumTimetablePeriod::where('timetable_id', $timetable->id)->where('day', 'Senin')->where('slot_type', 'break')->firstOrFail();

    // 1. Ditolak menempatkan pada slot istirahat
    $this->actingAs($this->wakasek)->post(route('curriculum_schedules.entries.store', $timetable->id), [
        'period_id' => $istirahat->id,
        'school_class_id' => $class1->id,
        'subject_id' => $sub1->id,
        'teacher_id' => $t1->id,
    ])->assertRedirect()->assertSessionHas('error');

    // 2. Tempatkan Guru Fisika di Kelas 1 Senin Jam 1 (kunci slot)
    $this->actingAs($this->wakasek)->post(route('curriculum_schedules.entries.store', $timetable->id), [
        'period_id' => $senin1->id,
        'school_class_id' => $class1->id,
        'subject_id' => $sub1->id,
        'teacher_id' => $t1->id,
        'is_locked' => '1',
    ])->assertRedirect()->assertSessionHas('success');

    // 3. Ditolak menempatkan Guru Fisika yang sama di Kelas 2 pada Senin Jam 1 (Bentrok Guru!)
    $this->actingAs($this->wakasek)->post(route('curriculum_schedules.entries.store', $timetable->id), [
        'period_id' => $senin1->id,
        'school_class_id' => $class2->id,
        'subject_id' => $sub1->id,
        'teacher_id' => $t1->id,
    ])->assertRedirect()->assertSessionHas('error');

    // 4. Tempatkan Guru Kimia di Kelas 1 Senin Jam 2, lalu tukar aman Jam 1 <-> Jam 2
    $this->actingAs($this->wakasek)->post(route('curriculum_schedules.entries.store', $timetable->id), [
        'period_id' => $senin2->id,
        'school_class_id' => $class1->id,
        'subject_id' => $sub2->id,
        'teacher_id' => $t2->id,
    ])->assertRedirect()->assertSessionHas('success');

    $entryFis = CurriculumTimetableEntry::where('timetable_id', $timetable->id)->where('period_id', $senin1->id)->firstOrFail();
    $this->actingAs($this->wakasek)->post(route('curriculum_schedules.entries.move', [$timetable->id, $entryFis->id]), [
        'target_period_id' => $senin2->id,
        'allow_swap' => '1',
    ])->assertRedirect()->assertSessionHas('success');

    expect($entryFis->fresh()->period_number)->toBe(2);
    expect(CurriculumTimetableEntry::where('timetable_id', $timetable->id)->where('period_id', $senin1->id)->value('subject_id'))->toBe($sub2->id);
});

test('publikasi jadwal otomatis memperbarui jadwal lms, formulir pembuatan kelas lms, dan jadwal bel sekolah', function () {
    $class = SchoolClass::create(['name' => 'XII-Sync-LMS', 'grade' => 'XII', 'academic_year_id' => $this->academicYear->id]);
    $subject = Subject::firstOrCreate(['code' => 'BIO-LMS'], ['name' => 'Biologi', 'grade' => 'XII', 'group' => 'B', 'kkm' => 75, 'is_active' => true]);
    $teacher = Teacher::create(['name' => 'Guru Biologi Resmi', 'gender' => 'P', 'is_active' => true]);

    $timetable = CurriculumTimetable::create([
        'name' => 'Jadwal Resmi Sinkron LMS & Bel',
        'academic_year_id' => $this->academicYear->id,
        'semester' => '1',
        'preset_key' => 'sman1_47jp',
    ]);
    $service = app(CurriculumTimetableService::class);
    $service->seedPresetPeriods($timetable, 'sman1_47jp');

    // Tempatkan Biologi 2 JP berurutan (Senin Jam 1 07:15-08:00 & Jam 2 08:00-08:45)
    $senin1 = CurriculumTimetablePeriod::where('timetable_id', $timetable->id)->where('day', 'Senin')->where('period_number', 1)->firstOrFail();
    $senin2 = CurriculumTimetablePeriod::where('timetable_id', $timetable->id)->where('day', 'Senin')->where('period_number', 2)->firstOrFail();

    foreach ([$senin1, $senin2] as $p) {
        CurriculumTimetableEntry::create([
            'timetable_id' => $timetable->id,
            'period_id' => $p->id,
            'school_class_id' => $class->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'day' => $p->day,
            'period_number' => $p->period_number,
            'start_time' => $p->start_time,
            'end_time' => $p->end_time,
        ]);
    }

    // Buat sesi presensi berulang otomatis di LMS sebelum sinkronisasi untuk memverifikasi sinkronisasi presensi
    $existingCourse = CourseClass::create([
        'subject_id' => $subject->id,
        'class_id' => $class->id,
        'teacher_id' => $teacher->id,
        'academic_year_id' => $this->academicYear->id,
        'day_of_week' => 'Rabu',
        'start_time' => '10:00',
        'end_time' => '11:00',
        'is_active' => true,
    ]);
    $att = LmsSubjectAttendance::create([
        'course_class_id' => $existingCourse->id,
        'meeting_number' => 1,
        'title' => 'Presensi Otomatis',
        'meeting_date' => now()->toDateString(),
        'is_open' => true,
        'is_recurring' => true,
        'schedule_type' => 'auto',
        'created_by' => $existingCourse->teacher_id,
    ]);

    // 1. Publikasikan & sinkronkan sekaligus ke LMS + Bel Sekolah
    $this->actingAs($this->wakasek)->post(route('curriculum_schedules.publish_sync', $timetable->id), [
        'sync_lms' => '1',
        'sync_bells' => '1',
    ])->assertRedirect()->assertSessionHas('success');

    expect($timetable->fresh()->is_active)->toBeTrue();

    // LMS CourseClass ter-update dengan rentang jam gabungan 07:15 - 08:45 pada Senin
    $existingCourse->refresh();
    expect($existingCourse->source_timetable_id)->toBe($timetable->id);
    expect($existingCourse->day_of_week)->toBe('Senin');
    expect($existingCourse->start_time)->toBe('07:15');
    expect($existingCourse->end_time)->toBe('08:45');
    expect($existingCourse->schedules)->toHaveCount(1);
    expect($existingCourse->schedules[0])->toMatchArray(['day' => 'Senin', 'start_time' => '07:15', 'end_time' => '08:45']);
    expect($att->fresh()->start_time)->toBe('07:15');
    expect($att->fresh()->end_time)->toBe('08:45');

    // Bel Sekolah tersinkron dengan source_timetable_id dari jadwal kurikulum ini
    expect(SchoolBell::where('source_timetable_id', $timetable->id)->count())->toBeGreaterThan(10);
    expect(SchoolBell::where('source_timetable_id', $timetable->id)->where('time', '07:15')->exists())->toBeTrue();

    // 2. Endpoint API rekomendasi LMS & pembuatan course baru di LMS langsung menarik jadwal resmi
    $this->actingAs($this->wakasek)->getJson(route('curriculum_schedules.api.lms_recommended', [
        'subject_id' => $subject->id,
        'class_id' => $class->id,
    ]))->assertOk()->assertJsonPath('found', true)->assertJsonPath('data.schedules.0.start_time', '07:15');

    $existingCourse->delete();
    $this->actingAs($this->wakasek)->post(route('lms.master.course_classes.store'), [
        'subject_id' => $subject->id,
        'class_ids' => [$class->id],
        'teacher_id' => $teacher->id,
        'academic_year_id' => $this->academicYear->id,
        'use_curriculum_schedule' => '1',
        'schedule_days' => ['Kamis'],
        'schedule_starts' => ['13:00'],
        'schedule_ends' => ['14:00'],
    ])->assertRedirect()->assertSessionHas('success');

    $recreated = CourseClass::where('subject_id', $subject->id)->where('class_id', $class->id)->firstOrFail();
    expect($recreated->start_time)->toBe('07:15');
    expect($recreated->end_time)->toBe('08:45');
    expect($recreated->source_timetable_id)->toBe($timetable->id);

    // 3. Tombol Tarik Jam Bel di modul Bel Sekolah juga bekerja menarik dari jadwal aktif
    SchoolBell::query()->delete();
    $this->actingAs($this->wakasek)->post(route('school_bell.sync_from_timetable'))
        ->assertRedirect()->assertSessionHas('success');
    expect(SchoolBell::where('source_timetable_id', $timetable->id)->count())->toBeGreaterThan(10);

    // 4. Cetak resmi & export CSV jadwal
    $this->actingAs($this->wakasek)->get(route('curriculum_schedules.print', ['timetable' => $timetable->id, 'mode' => 'class', 'class_id' => $class->id]))
        ->assertOk()
        ->assertSee('JADWAL PEMBELAJARAN (JADWAL KBM)', false)
        ->assertSee('Biologi', false);

    $this->actingAs($this->wakasek)->get(route('curriculum_schedules.export_csv', $timetable->id))
        ->assertOk()
        ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
});

test('alur resmi menyusun beban jp guru multi kelas, master jam kbm, generate jadi, lalu diambil lms sebagai hilir', function () {
    $c1 = SchoolClass::create(['name' => 'X-Master-1', 'grade' => 'X', 'academic_year_id' => $this->academicYear->id]);
    $c2 = SchoolClass::create(['name' => 'X-Master-2', 'grade' => 'X', 'academic_year_id' => $this->academicYear->id]);
    $subject = Subject::firstOrCreate(['code' => 'SEJ-MASTER'], ['name' => 'Sejarah', 'grade' => 'X', 'group' => 'A', 'kkm' => 75, 'is_active' => true]);
    $teacher = Teacher::create(['name' => 'Guru Sejarah Master', 'gender' => 'L', 'is_active' => true]);

    // Meskipun ada CourseClass lama di LMS, pembuatan jadwal baru TIDAK menarik pembagian dari LMS
    CourseClass::create([
        'subject_id' => $subject->id,
        'class_id' => $c1->id,
        'teacher_id' => $teacher->id,
        'academic_year_id' => $this->academicYear->id,
        'day_of_week' => 'Senin',
        'start_time' => '07:15',
        'end_time' => '08:00',
        'is_active' => true,
    ]);

    $createResp = $this->actingAs($this->wakasek)->post(route('curriculum_schedules.store'), [
        'name' => 'Jadwal Master Kurikulum 2026',
        'academic_year_id' => $this->academicYear->id,
        'semester' => '2',
        'preset_key' => 'sman1_47jp',
    ]);
    $timetable = CurriculumTimetable::where('name', 'Jadwal Master Kurikulum 2026')->firstOrFail();
    $createResp->assertRedirect(route('curriculum_schedules.index', ['timetable_id' => $timetable->id, 'tab' => 'allocations']));
    expect($timetable->allocations()->count())->toBe(0);

    // Halaman utama menampilkan urutan 4 langkah resmi tanpa opsi tarik otomatis dari Master LMS
    $this->actingAs($this->wakasek)->get(route('curriculum_schedules.index', ['timetable_id' => $timetable->id, 'tab' => 'allocations']))
        ->assertOk()
        ->assertSee('1️⃣ Beban Jam Pelajaran Guru', false)
        ->assertSee('2️⃣ Master Jam KBM', false)
        ->assertSee('Generate &amp; Matriks Jadwal', false)
        ->assertSee('4️⃣ Master untuk LMS &amp; Bel Sekolah', false)
        ->assertDontSee('Tarik otomatis pembagian guru &amp; rombel dari Master LMS', false);

    // Langkah 1: Input Beban JP Guru (Nama Guru -> Mapel -> Multi-Kelas sekaligus)
    $this->actingAs($this->wakasek)->post(route('curriculum_schedules.allocations.store', $timetable->id), [
        'teacher_id' => $teacher->id,
        'subject_id' => $subject->id,
        'school_class_ids' => [$c1->id, $c2->id],
        'weekly_jp' => 2,
        'max_jp_per_day' => 2,
        'block_pattern_text' => '2',
    ])->assertRedirect();
    expect($timetable->allocations()->count())->toBe(2);

    // Langkah 3: Generate jadwal jadi
    $this->actingAs($this->wakasek)->post(route('curriculum_schedules.generate', $timetable->id), [
        'preserve_locked' => '1',
    ])->assertRedirect()->assertSessionHas('success');
    expect($timetable->entries()->count())->toBe(4);

    // Langkah 4: Publikasikan Jadwal sebagai Master, lalu LMS mengambil dari Master Jadwal Kurikulum
    CourseClass::whereIn('class_id', [$c1->id, $c2->id])->delete();
    $this->actingAs($this->wakasek)->post(route('curriculum_schedules.publish_sync', $timetable->id), [
        'sync_lms' => '0',
        'sync_bells' => '1',
    ])->assertRedirect()->assertSessionHas('success');

    // Dari halaman LMS, tarik kelas & jadwal langsung dari Master Jadwal Kurikulum aktif
    $this->actingAs($this->wakasek)->post(route('lms.master.course_classes.pull_timetable'))
        ->assertRedirect()->assertSessionHas('success');

    expect(CourseClass::where('class_id', $c1->id)->where('subject_id', $subject->id)->where('source_timetable_id', $timetable->id)->exists())->toBeTrue();
    expect(CourseClass::where('class_id', $c2->id)->where('subject_id', $subject->id)->where('source_timetable_id', $timetable->id)->exists())->toBeTrue();
});

test('guru dapat mengatur hari dan jam berhalangan spesifik serta dipatuhi penuh saat generate dan edit manual', function () {
    $c1 = SchoolClass::create(['name' => 'XI-Blk-1', 'grade' => 'XI', 'academic_year_id' => $this->academicYear->id]);
    $c2 = SchoolClass::create(['name' => 'XI-Blk-2', 'grade' => 'XI', 'academic_year_id' => $this->academicYear->id]);
    $sub = Subject::firstOrCreate(['code' => 'EKO-BLK'], ['name' => 'Ekonomi', 'grade' => 'XI', 'group' => 'B', 'kkm' => 75, 'is_active' => true]);
    $teacher = Teacher::create(['name' => 'Guru Ekonomi Berhalangan', 'gender' => 'P', 'is_active' => true]);

    $this->actingAs($this->wakasek)->post(route('curriculum_schedules.store'), [
        'name' => 'Jadwal Uji Jam Berhalangan',
        'academic_year_id' => $this->academicYear->id,
        'semester' => '1',
        'preset_key' => 'sman1_47jp',
    ])->assertRedirect();

    $timetable = CurriculumTimetable::where('name', 'Jadwal Uji Jam Berhalangan')->firstOrFail();

    // Guru berhalangan Senin Jam Ke-1 & Ke-2, Selasa 07:20-09:20, serta Jumat penuh
    $this->actingAs($this->wakasek)->post(route('curriculum_schedules.allocations.store', $timetable->id), [
        'teacher_id' => $teacher->id,
        'subject_id' => $sub->id,
        'school_class_ids' => [$c1->id, $c2->id],
        'weekly_jp' => 4,
        'max_jp_per_day' => 2,
        'block_pattern_text' => '2,2',
        'blocked_days' => ['Jumat'],
        'blocked_slots' => ['Senin:1', 'Senin:2'],
        'blocked_time_days' => ['Selasa'],
        'blocked_time_starts' => ['07:20'],
        'blocked_time_ends' => ['09:20'],
    ])->assertRedirect()->assertSessionHas('success');

    $allocs = CurriculumTimetableAllocation::where('timetable_id', $timetable->id)
        ->where('teacher_id', $teacher->id)
        ->get();
    expect($allocs)->toHaveCount(2);
    expect($allocs[0]->blocked_slots)->toContain('Jumat:*')
        ->toContain('Senin:1')
        ->toContain('Senin:2')
        ->toContain('Selasa@07:20-09:20');

    // Generate jadwal dan pastikan slot berhalangan (Senin Jam 1-2, Selasa 07:20-09:20, Jumat) kosong dari guru ini
    $this->actingAs($this->wakasek)->post(route('curriculum_schedules.generate', $timetable->id), [
        'preserve_locked' => '1',
    ])->assertRedirect()->assertSessionHas('success');

    $entries = CurriculumTimetableEntry::where('timetable_id', $timetable->id)->where('teacher_id', $teacher->id)->get();
    expect($entries)->toHaveCount(8);
    expect($entries->where('day', 'Jumat'))->toHaveCount(0);
    expect($entries->where('day', 'Senin')->whereIn('period_number', [1, 2]))->toHaveCount(0);
    expect($entries->where('day', 'Selasa')->filter(fn ($e): bool => $e->start_time < '09:20' && $e->end_time > '07:20'))->toHaveCount(0);

    // Edit baris alokasi inline (tanpa input blocked_days) harus mempertahankan blocked_slots yang sudah tersimpan
    $this->actingAs($this->wakasek)->put(route('curriculum_schedules.allocations.update', [$timetable->id, $allocs[0]->id]), [
        'teacher_id' => $teacher->id,
        'weekly_jp' => 4,
        'max_jp_per_day' => 2,
        'block_pattern_text' => '2,2',
    ])->assertRedirect();
    expect($allocs[0]->fresh()->blocked_slots)->toContain('Senin:1');

    // Penempatan manual ke Senin Jam 1 ditolak karena guru berhalangan
    $senin1 = CurriculumTimetablePeriod::where('timetable_id', $timetable->id)->where('day', 'Senin')->where('period_number', 1)->firstOrFail();
    $this->actingAs($this->wakasek)->post(route('curriculum_schedules.entries.store', $timetable->id), [
        'period_id' => $senin1->id,
        'school_class_id' => $c1->id,
        'subject_id' => $sub->id,
        'teacher_id' => $teacher->id,
    ])->assertRedirect()->assertSessionHas('error');

    // Update khusus hari & jam berhalangan untuk semua kelas guru tersebut sekaligus
    $this->actingAs($this->wakasek)->put(route('curriculum_schedules.allocations.blocked_slots', [$timetable->id, $allocs[0]->id]), [
        'blocked_slots' => ['Rabu:1', 'Rabu:2'],
        'apply_to_teacher' => '1',
    ])->assertRedirect()->assertSessionHas('success');

    expect($allocs[0]->fresh()->blocked_slots)->toBe(['Rabu:1', 'Rabu:2']);
    expect($allocs[1]->fresh()->blocked_slots)->toBe(['Rabu:1', 'Rabu:2']);
});

test('siswa melihat dashboard terorganisir beserta jadwal kbm kelas sendiri tanpa kebocoran draf atau kelas lain', function () {
    $myClass = SchoolClass::create(['name' => 'X-Siswa-1', 'grade' => 'X', 'academic_year_id' => $this->academicYear->id]);
    $otherClass = SchoolClass::create(['name' => 'X-Rahasia-2', 'grade' => 'X', 'academic_year_id' => $this->academicYear->id]);

    $student = Student::create([
        'user_id' => $this->studentUser->id,
        'nis' => '20250011',
        'nisn' => '0099112233',
        'name' => 'Siswa Jadwal Teruji',
        'gender' => 'L',
        'class_id' => $myClass->id,
        'academic_year_id' => $this->academicYear->id,
        'is_active' => true,
    ]);

    $subMine = Subject::firstOrCreate(['code' => 'MAT-OWN'], ['name' => 'Matematika Kelas Sendiri', 'grade' => 'X', 'group' => 'A', 'kkm' => 75, 'is_active' => true]);
    $subOther = Subject::firstOrCreate(['code' => 'FIS-OTH'], ['name' => 'Fisika Kelas Lain', 'grade' => 'X', 'group' => 'B', 'kkm' => 75, 'is_active' => true]);
    $teacher = Teacher::create(['name' => 'Guru Kelas Resmi', 'gender' => 'L', 'is_active' => true]);
    $teacherOther = Teacher::create(['name' => 'Guru Kelas Lain', 'gender' => 'P', 'is_active' => true]);

    $draft = CurriculumTimetable::create([
        'name' => 'Draf Rahasia Kurikulum',
        'academic_year_id' => $this->academicYear->id,
        'semester' => '1',
        'preset_key' => 'sman1_47jp',
        'status' => 'draft',
        'is_active' => false,
    ]);

    $published = CurriculumTimetable::create([
        'name' => 'Jadwal KBM Aktif Siswa',
        'academic_year_id' => $this->academicYear->id,
        'semester' => '1',
        'preset_key' => 'sman1_47jp',
        'status' => 'published',
        'is_active' => true,
        'published_at' => now(),
    ]);
    app(CurriculumTimetableService::class)->seedPresetPeriods($published, 'sman1_47jp');
    $senin1 = CurriculumTimetablePeriod::where('timetable_id', $published->id)->where('day', 'Senin')->where('period_number', 1)->firstOrFail();

    CurriculumTimetableEntry::create([
        'timetable_id' => $published->id,
        'period_id' => $senin1->id,
        'school_class_id' => $myClass->id,
        'subject_id' => $subMine->id,
        'teacher_id' => $teacher->id,
        'day' => 'Senin',
        'period_number' => 1,
        'start_time' => $senin1->start_time,
        'end_time' => $senin1->end_time,
    ]);
    CurriculumTimetableEntry::create([
        'timetable_id' => $published->id,
        'period_id' => $senin1->id,
        'school_class_id' => $otherClass->id,
        'subject_id' => $subOther->id,
        'teacher_id' => $teacherOther->id,
        'day' => 'Senin',
        'period_number' => 1,
        'start_time' => $senin1->start_time,
        'end_time' => $senin1->end_time,
    ]);

    // Dashboard siswa rapi dikelompokkan dan menyertakan menu Jadwal KBM Kelas
    $this->actingAs($this->studentUser)->get('/dashboard')
        ->assertOk()
        ->assertSee('Menu Siswa Terpadu')
        ->assertSee('Jadwal KBM Kelas Hari Ini')
        ->assertSee('Belajar &amp; Ujian', false)
        ->assertSee("Ibadah &amp; Al-Qur'an", false);

    // Menu Jadwal KBM hanya menampilkan jadwal kelas sendiri yang dipublikasikan, bukan draf atau kelas lain
    $this->actingAs($this->studentUser)->get(route('curriculum_schedules.index', [
        'timetable_id' => $draft->id,
        'class_id' => $otherClass->id,
        'matrix_mode' => 'master',
    ]))
        ->assertOk()
        ->assertSee($myClass->name)
        ->assertSee('Matematika Kelas Sendiri')
        ->assertDontSee('Draf Rahasia Kurikulum')
        ->assertDontSee($otherClass->name)
        ->assertDontSee('Fisika Kelas Lain')
        ->assertDontSee('Export CSV/Excel');

    // Cetak kelas sendiri diizinkan, cetak kelas lain / mode guru / export CSV diblokir 403
    $this->actingAs($this->studentUser)->get(route('curriculum_schedules.print', $published->id))
        ->assertOk()
        ->assertSee(strtoupper($myClass->name))
        ->assertSee('Matematika Kelas Sendiri');
    $this->actingAs($this->studentUser)->get(route('curriculum_schedules.print', ['timetable' => $published->id, 'class_id' => $otherClass->id]))
        ->assertForbidden();
    $this->actingAs($this->studentUser)->get(route('curriculum_schedules.export_csv', $published->id))
        ->assertForbidden();

    // Orang tua melihat khusus kelas anak tertaut
    $parentUser = User::factory()->create(['role' => 'orang_tua', 'roles' => ['orang_tua']]);
    ParentGuardian::create([
        'user_id' => $parentUser->id,
        'student_id' => $student->id,
        'relation_type' => 'AYAH',
        'name' => 'Wali Siswa Test',
    ]);

    $this->actingAs($parentUser)->get(route('curriculum_schedules.index', ['class_id' => $otherClass->id]))
        ->assertOk()
        ->assertSee($myClass->name)
        ->assertSee('Matematika Kelas Sendiri')
        ->assertDontSee('Fisika Kelas Lain');
});
