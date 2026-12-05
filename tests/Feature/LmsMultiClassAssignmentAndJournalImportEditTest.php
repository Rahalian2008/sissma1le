<?php

use App\Models\AcademicYear;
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

afterEach(function (): void {
    Carbon::setTestNow();
});

test('teacher and admin can assign a subject to multiple classes at once in LMS', function () {
    $teacherUser = User::factory()->create(['role' => 'guru', 'roles' => ['guru']]);
    $teacher = Teacher::create([
        'user_id' => $teacherUser->id,
        'name' => 'Rahmat Hidayat, S.Kom.',
        'nip' => fake()->unique()->numerify('19830324##########'),
        'is_active' => true,
    ]);

    $academicYear = AcademicYear::create([
        'name' => '2026/2027',
        'semester' => 'Ganjil',
        'is_active' => true,
        'start_date' => '2026-07-01',
        'end_date' => '2026-12-31',
    ]);

    $subject = Subject::create([
        'code' => 'INFL-SMA',
        'name' => 'Informatika Tingkat Lanjut',
        'grade' => 'Fase F (Kelas XII)',
        'group' => 'Mata Pelajaran Pilihan',
        'kkm' => 75,
    ]);

    $class1 = SchoolClass::create(['name' => 'XII Merdeka 1', 'grade' => 'XII', 'academic_year' => '2026/2027', 'academic_year_id' => $academicYear->id]);
    $class2 = SchoolClass::create(['name' => 'XII Merdeka 2', 'grade' => 'XII', 'academic_year' => '2026/2027', 'academic_year_id' => $academicYear->id]);
    $class3 = SchoolClass::create(['name' => 'XII Merdeka 3', 'grade' => 'XII', 'academic_year' => '2026/2027', 'academic_year_id' => $academicYear->id]);

    // 1. UI shows multi-select checkboxes on /lms/master/subjects
    $this->actingAs($teacherUser)->get(route('lms.master.subjects'))
        ->assertOk()
        ->assertSee('name="class_ids[]"', false)
        ->assertSee('Pilih Rombel / Kelas (Bisa Pilih Lebih dari 1)', false)
        ->assertSee('Pilih Semua', false)
        ->assertSee('XII Merdeka 1')
        ->assertSee('XII Merdeka 3');

    // 2. Submitting empty class_ids fails validation
    $emptyResp = $this->actingAs($teacherUser)->post(route('lms.master.course_classes.store'), [
        'subject_id' => $subject->id,
        'academic_year_id' => $academicYear->id,
        'schedule_days' => ['Senin'],
        'schedule_starts' => ['07:30'],
        'schedule_ends' => ['09:00'],
    ]);
    $emptyResp->assertSessionHasErrors();

    // 3. Submitting 3 classes creates 3 CourseClass assignments owned by the teacher
    $resp = $this->actingAs($teacherUser)->post(route('lms.master.course_classes.store'), [
        'subject_id' => $subject->id,
        'class_ids' => [$class1->id, $class2->id, $class3->id],
        'academic_year_id' => $academicYear->id,
        'schedule_days' => ['Senin', 'Rabu'],
        'schedule_starts' => ['07:30', '10:00'],
        'schedule_ends' => ['09:00', '11:30'],
        'description' => 'Kelas Paralel Informatika',
    ]);

    $resp->assertRedirect();
    $resp->assertSessionHas('success');
    expect(session('success'))->toContain('3 kelas');

    $assigned = CourseClass::where('subject_id', $subject->id)
        ->where('teacher_id', $teacher->id)
        ->get();

    expect($assigned)->toHaveCount(3)
        ->and($assigned->pluck('class_id')->sort()->values()->all())
        ->toBe([$class1->id, $class2->id, $class3->id]);

    foreach ($assigned as $course) {
        expect($course->schedules)->toHaveCount(2)
            ->and($course->day_of_week)->toBe('Senin, Rabu')
            ->and($course->description)->toBe('Kelas Paralel Informatika');
    }
});

test('teacher can import teaching journal content from another class and edit saved teaching journals', function () {
    SchoolSetting::set('enable_geofence_radius', '1');
    Carbon::setTestNow(Carbon::parse('2026-10-19 08:30:00', 'Asia/Jakarta')); // Senin

    $teacherUser = User::factory()->create(['role' => 'guru', 'roles' => ['guru']]);
    $teacher = Teacher::create([
        'user_id' => $teacherUser->id,
        'name' => 'Rina Kusuma, S.Pd.',
        'nip' => fake()->unique()->numerify('19890412##########'),
        'is_active' => true,
    ]);

    $otherTeacherUser = User::factory()->create(['role' => 'guru', 'roles' => ['guru']]);
    $otherTeacher = Teacher::create([
        'user_id' => $otherTeacherUser->id,
        'name' => 'Guru Lain, S.Pd.',
        'nip' => fake()->unique()->numerify('19880101##########'),
        'is_active' => true,
    ]);

    $subject = Subject::create([
        'code' => 'MAT-IMP',
        'name' => 'Matematika',
        'grade' => 'XI',
        'group' => 'Wajib',
        'kkm' => 75,
    ]);
    $unrelatedSubject = Subject::create([
        'code' => 'BIO-IMP',
        'name' => 'Biologi',
        'grade' => 'XI',
        'group' => 'Pilihan',
        'kkm' => 75,
    ]);

    $classA = SchoolClass::create(['name' => 'XI Merdeka 1', 'grade' => 'XI', 'academic_year' => '2026/2027']);
    $classB = SchoolClass::create(['name' => 'XI Merdeka 2', 'grade' => 'XI', 'academic_year' => '2026/2027']);
    $classC = SchoolClass::create(['name' => 'XI Merdeka 3', 'grade' => 'XI', 'academic_year' => '2026/2027']);

    $courseA = CourseClass::create([
        'subject_id' => $subject->id,
        'class_id' => $classA->id,
        'teacher_id' => $teacher->id,
        'day_of_week' => 'Senin',
        'start_time' => '07:00',
        'end_time' => '08:00',
        'schedules' => [['day' => 'Senin', 'start_time' => '07:00', 'end_time' => '08:00']],
        'is_active' => true,
    ]);
    $courseB = CourseClass::create([
        'subject_id' => $subject->id,
        'class_id' => $classB->id,
        'teacher_id' => $teacher->id,
        'day_of_week' => 'Senin',
        'start_time' => '08:00',
        'end_time' => '09:30',
        'schedules' => [['day' => 'Senin', 'start_time' => '08:00', 'end_time' => '09:30']],
        'is_active' => true,
    ]);
    $unrelatedCourse = CourseClass::create([
        'subject_id' => $unrelatedSubject->id,
        'class_id' => $classC->id,
        'teacher_id' => $otherTeacher->id,
        'day_of_week' => 'Senin',
        'start_time' => '08:00',
        'end_time' => '09:30',
        'schedules' => [['day' => 'Senin', 'start_time' => '08:00', 'end_time' => '09:30']],
        'is_active' => true,
    ]);

    $sourceJournal = TeachingJournal::create([
        'course_class_id' => $courseA->id,
        'teacher_id' => $teacher->id,
        'date' => '2026-10-19',
        'meeting_number' => 3,
        'time_slot' => '07:00 - 08:00 WIB',
        'topic' => 'Matriks dan Determinan Ordo 2x2',
        'teaching_activities' => 'Penjelasan konsep determinan, contoh soal, dan diskusi kelompok.',
        'student_attendance_summary' => ['hadir' => 34, 'sakit' => 1, 'izin' => 0, 'alfa' => 0],
        'learning_achievement_status' => 'TERCAPAI',
        'classroom_dynamics_notes' => 'Diskusi berjalan aktif.',
        'follow_up_action' => 'Lanjut ke invers matriks.',
        'latitude' => -7.56845,
        'longitude' => 112.04612,
        'distance_meters' => 0.0,
    ]);

    $unrelatedJournal = TeachingJournal::create([
        'course_class_id' => $unrelatedCourse->id,
        'teacher_id' => $otherTeacher->id,
        'date' => '2026-10-19',
        'meeting_number' => 1,
        'time_slot' => '08:00 - 09:30 WIB',
        'topic' => 'Sistem Pernapasan',
        'teaching_activities' => 'Praktikum biologi.',
        'learning_achievement_status' => 'TERCAPAI',
    ]);

    // 1. Index renders import source dropdown & Edit modal UI
    $indexResp = $this->actingAs($teacherUser)->get(route('lms.journals.index'));
    $indexResp->assertOk()
        ->assertSee('journal-import-source', false)
        ->assertSee('openImportJournalToNew', false)
        ->assertSee('openEditJournalModal', false)
        ->assertSee('modalEditJournal', false)
        ->assertSee('Matriks dan Determinan Ordo 2x2', false);

    // 2. Teacher imports journal from Class A into Class B (active slot 08:00 - 09:30 WIB, within school geofence)
    // and overrides topic + notes cleanly before saving
    $importStoreResp = $this->actingAs($teacherUser)->post(route('lms.journals.store'), [
        'course_class_id' => $courseB->id,
        'imported_from_journal_id' => $sourceJournal->id,
        'date' => '2026-10-19',
        'meeting_number' => 3,
        'topic' => 'Matriks dan Determinan Ordo 2x2 (Penyesuaian Kelas XI Merdeka 2)',
        'teaching_activities' => 'Penjelasan konsep determinan, contoh soal, dan pendalaman soal HOTS.',
        'hadir_count' => 32,
        'sakit_count' => 0,
        'izin_count' => 2,
        'alfa_count' => 1,
        'learning_achievement_status' => 'SEBAGIAN_TERCAPAI',
        'classroom_dynamics_notes' => 'Sebagian siswa masih perlu latihan determinan.',
        'follow_up_action' => 'Berikan 3 soal tambahan di awal pertemuan berikutnya.',
        'latitude' => -7.56845,
        'longitude' => 112.04612,
    ]);

    $importStoreResp->assertRedirect(route('lms.journals.index'));
    $importStoreResp->assertSessionHas('success');

    $importedJournal = TeachingJournal::where('course_class_id', $courseB->id)->first();
    expect($importedJournal)->not->toBeNull()
        ->and($importedJournal->topic)->toBe('Matriks dan Determinan Ordo 2x2 (Penyesuaian Kelas XI Merdeka 2)')
        ->and($importedJournal->time_slot)->toBe('08:00 - 09:30 WIB')
        ->and($importedJournal->learning_achievement_status)->toBe('SEBAGIAN_TERCAPAI')
        ->and($importedJournal->student_attendance_summary['hadir'])->toBe(32);

    $createAudit = AuditLog::where('action', 'TEACHING_JOURNAL_CREATED')
        ->where('auditable_id', $importedJournal->id)
        ->first();
    expect($createAudit)->not->toBeNull()
        ->and($createAudit->new_values['imported_from_journal_id'] ?? null)->toBe($sourceJournal->id);

    // 2b. Importing with omitted topic/activities merges directly from sourceJournal while binding to target class schedule/GPS
    $this->actingAs($teacherUser)->post(route('lms.journals.store'), [
        'course_class_id' => $courseB->id,
        'imported_from_journal_id' => $sourceJournal->id,
        'date' => '2026-10-19',
        'meeting_number' => 5,
        'latitude' => -7.56845,
        'longitude' => 112.04612,
    ])->assertRedirect(route('lms.journals.index'));

    $fallbackImported = TeachingJournal::where('course_class_id', $courseB->id)
        ->where('meeting_number', 5)
        ->first();
    expect($fallbackImported)->not->toBeNull()
        ->and($fallbackImported->topic)->toBe('Matriks dan Determinan Ordo 2x2')
        ->and($fallbackImported->teaching_activities)->toBe('Penjelasan konsep determinan, contoh soal, dan diskusi kelompok.')
        ->and($fallbackImported->time_slot)->toBe('08:00 - 09:30 WIB');

    // 3. Teacher cannot import unrelated teacher/subject journal
    $this->actingAs($teacherUser)->post(route('lms.journals.store'), [
        'course_class_id' => $courseB->id,
        'imported_from_journal_id' => $unrelatedJournal->id,
        'date' => '2026-10-19',
        'meeting_number' => 4,
        'latitude' => -7.56845,
        'longitude' => 112.04612,
    ])->assertForbidden();

    // 4. Owner teacher can edit/update saved journal anytime without altering original date/time_slot/GPS
    Carbon::setTestNow(Carbon::parse('2026-10-20 19:00:00', 'Asia/Jakarta')); // Next evening
    $updateResp = $this->actingAs($teacherUser)->put(route('lms.journals.update', $importedJournal), [
        'meeting_number' => 4,
        'topic' => 'Matriks, Determinan, dan Pengantar Invers',
        'teaching_activities' => 'Revisi uraian aktivitas setelah evaluasi kelas XI Merdeka 2.',
        'hadir_count' => 33,
        'sakit_count' => 1,
        'izin_count' => 1,
        'alfa_count' => 0,
        'learning_achievement_status' => 'TERCAPAI',
        'classroom_dynamics_notes' => 'Semua kelompok menyelesaikan tugas dengan baik.',
        'follow_up_action' => 'Siapkan kuis formatif minggu depan.',
    ]);

    $updateResp->assertRedirect();
    $updateResp->assertSessionHas('success');

    $importedJournal->refresh();
    expect($importedJournal->meeting_number)->toBe(4)
        ->and($importedJournal->topic)->toBe('Matriks, Determinan, dan Pengantar Invers')
        ->and($importedJournal->teaching_activities)->toBe('Revisi uraian aktivitas setelah evaluasi kelas XI Merdeka 2.')
        ->and($importedJournal->learning_achievement_status)->toBe('TERCAPAI')
        ->and($importedJournal->student_attendance_summary['hadir'])->toBe(33)
        ->and($importedJournal->date->toDateString())->toBe('2026-10-19')
        ->and($importedJournal->time_slot)->toBe('08:00 - 09:30 WIB')
        ->and($importedJournal->latitude)->toEqualWithDelta(-7.56845, 0.0001);

    $syncedAgenda = ClassLearningAgenda::where('rombel', 'XI Merdeka 2')
        ->where('learning_topic', 'Matriks, Determinan, dan Pengantar Invers')
        ->first();
    expect($syncedAgenda)->not->toBeNull();

    expect(AuditLog::where('action', 'TEACHING_JOURNAL_UPDATED')->where('auditable_id', $importedJournal->id)->exists())->toBeTrue();

    // 5. Other unrelated teacher cannot edit this journal
    $this->actingAs($otherTeacherUser)->put(route('lms.journals.update', $importedJournal), [
        'meeting_number' => 4,
        'topic' => 'Diubah pihak lain',
        'teaching_activities' => 'Tidak sah',
        'learning_achievement_status' => 'BELUM_TERCAPAI',
    ])->assertForbidden();
});
