<?php

use App\Http\Controllers\LibraryController;
use App\Models\CourseClass;
use App\Models\LibraryCategory;
use App\Models\LmsCourseTeacherReflection;
use App\Models\QuranTadarusLog;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeachingJournal;
use App\Models\User;

test('library DDC 000 replaces legacy Informatika & Literasi Digital with Karya Umum, Ilmu Komputer dan Informasi', function () {
    $admin = User::factory()->create([
        'role' => 'admin',
        'roles' => ['admin'],
    ]);

    // Simulasikan kondisi DB produksi yang masih memakai nama lama pada DDC 000
    LibraryCategory::create([
        'ddc_code' => '000',
        'name' => 'Informatika & Literasi Digital',
        'description' => 'Data lama sebelum pembaruan.',
        'color' => 'cyan',
        'icon' => 'cpu',
    ]);

    $response = $this->actingAs($admin)->get(route('library.index'));
    $response->assertStatus(200)
        ->assertSee('Karya Umum, Ilmu Komputer dan Informasi')
        ->assertDontSee('Informatika &amp; Literasi Digital', false)
        ->assertDontSee('Informatika & Literasi Digital', false);

    $this->assertDatabaseHas('library_categories', [
        'ddc_code' => '000',
        'name' => 'Karya Umum, Ilmu Komputer dan Informasi',
    ]);

    // Jalankan migration pembaruan juga untuk memverifikasi idempotensi
    $migration = require database_path('migrations/2026_12_04_000003_update_ddc_000_library_category_name.php');
    $migration->up();

    expect(LibraryCategory::where('ddc_code', '000')->first()?->name)
        ->toBe('Karya Umum, Ilmu Komputer dan Informasi');
});

test('library default seeder helper creates DDC 000 as Karya Umum, Ilmu Komputer dan Informasi on fresh DB', function () {
    expect(LibraryCategory::count())->toBe(0);

    LibraryController::ensureDefaultCategories();

    expect(LibraryCategory::where('ddc_code', '000')->value('name'))
        ->toBe('Karya Umum, Ilmu Komputer dan Informasi');

    $kiosk = $this->get(route('kiosk.index'));
    $kiosk->assertStatus(200)
        ->assertSee('Karya Umum, Ilmu Komputer dan Informasi');
});

test('kepala sekolah dashboard, sidebar, LMS supervision, reflections, and all 6 domain monitoring routes are synced with latest SIS-SMA1LE features', function () {
    // Akun Kepala Sekolah murni tanpa baris Teacher terpasang
    $kepsek = User::factory()->create([
        'role' => 'kepala_sekolah',
        'roles' => ['kepala_sekolah'],
        'name' => 'Dr. Pian Sopian, M.Pd.',
    ]);

    $teacherUser = User::factory()->create(['role' => 'guru', 'roles' => ['guru'], 'name' => 'Rina Kartika, S.Pd.']);
    $teacher = Teacher::create([
        'user_id' => $teacherUser->id,
        'name' => 'Rina Kartika, S.Pd.',
        'nip' => fake()->unique()->numerify('19870303##########'),
        'is_active' => true,
    ]);

    $schoolClass = SchoolClass::first() ?? SchoolClass::create(['name' => 'XI-Kepsek-Test', 'grade' => 'XI']);
    $subject = Subject::first() ?? Subject::create([
        'code' => 'BIO-KPS',
        'name' => 'Biologi Lanjut',
        'grade' => 'XI',
        'group' => 'Wajib',
        'kkm' => 75,
    ]);

    $courseClass = CourseClass::create([
        'subject_id' => $subject->id,
        'class_id' => $schoolClass->id,
        'teacher_id' => $teacher->id,
        'day_of_week' => 'Senin',
        'start_time' => '07:30',
        'end_time' => '09:00',
        'schedules' => [['day' => 'Senin', 'start_time' => '07:30', 'end_time' => '09:00']],
        'is_active' => true,
    ]);

    $studentUser = User::factory()->create(['role' => 'siswa', 'roles' => ['siswa'], 'name' => 'Dinda Rahmawati']);
    $student = Student::create([
        'user_id' => $studentUser->id,
        'nis' => fake()->unique()->numerify('2640####'),
        'nisn' => fake()->unique()->numerify('009944####'),
        'name' => 'Dinda Rahmawati',
        'gender' => 'P',
        'class_id' => $schoolClass->id,
        'is_active' => true,
    ]);

    TeachingJournal::create([
        'course_class_id' => $courseClass->id,
        'teacher_id' => $teacher->id,
        'date' => now('Asia/Jakarta')->toDateString(),
        'meeting_number' => 1,
        'time_slot' => '07:30 - 09:00',
        'topic' => 'Metabolisme Sel & Enzim',
        'teaching_activities' => 'Diskusi dan praktikum enzim katalase.',
        'student_attendance_summary' => ['hadir' => 32, 'total' => 32],
        'learning_achievement_status' => 'TERCAPAI',
        'latitude' => -7.123456,
        'longitude' => 106.654321,
        'distance_meters' => 18.5,
    ]);

    $reflection = LmsCourseTeacherReflection::create([
        'course_class_id' => $courseClass->id,
        'student_id' => $student->id,
        'teacher_id' => $teacher->id,
        'reflection_date' => now('Asia/Jakarta')->toDateString(),
        'topic_or_meeting' => 'Metabolisme Sel & Enzim',
        'clarity_rating' => 5,
        'interaction_rating' => 5,
        'mastery_rating' => 5,
        'feedback_rating' => 4,
        'understanding_level' => 'SANGAT_PAHAM',
        'reflection_text' => 'Penjelasan guru runtut dan mudah dipahami.',
        'constructive_suggestion' => 'Tambah kuis singkat di akhir sesi.',
        'is_anonymous' => true,
    ]);

    QuranTadarusLog::create([
        'user_id' => $studentUser->id,
        'participant_group' => QuranTadarusLog::GROUP_SISWA,
        'school_class_id' => $schoolClass->id,
        'surah_number' => 67,
        'surah_name' => 'Al-Mulk',
        'juz_number' => 29,
        'ayah_start' => 1,
        'ayah_end' => 15,
        'total_ayahs' => 15,
        'reading_mode' => QuranTadarusLog::MODE_DIGITAL,
        'started_at' => now('Asia/Jakarta')->subMinutes(6),
        'last_heartbeat_at' => now('Asia/Jakarta'),
        'completed_at' => now('Asia/Jakarta'),
        'reading_date' => now('Asia/Jakarta')->toDateString(),
        'active_seconds' => 300,
        'min_expected_seconds' => 90,
        'max_scrolled_ayah' => 15,
        'scroll_coverage_pct' => 100,
        'validity_score' => 95,
        'verification_status' => QuranTadarusLog::STATUS_VERIFIED,
    ]);

    // 1. Dashboard Kepala Sekolah memuat spotlight fitur terbaru, 8 pilar kontroling & link supervisi 6 bidang
    $dashResp = $this->actingAs($kepsek)->get(route('dashboard'));
    $dashResp->assertStatus(200)
        ->assertViewIs('dashboards.principal')
        ->assertSee('Ekosistem Fitur Terbaru')
        ->assertSee('Supervisi 6 Bidang')
        ->assertSee('Presensi Utama')
        ->assertSee('Tata Tertib')
        ->assertSee('Shalat Dzuhur')
        ->assertSee('Shalat Dhuha')
        ->assertSee('Keputrian')
        ->assertSee('Ekstrakurikuler')
        ->assertSee('Hafalan Juz 30')
        ->assertSee('7 KAIH')
        ->assertSee('Siswa Sering Alpa')
        ->assertSee('Siswa Ambang Batas Pembinaan')
        ->assertSee(route('reports.print.combined'))
        ->assertSee(route('pengawas.kesiswaan'))
        ->assertSee(route('pengawas.kurikulum.lms'))
        ->assertSee(route('pengawas.kurikulum.ujian'))
        ->assertSee(route('pengawas.kurikulum.rapor'))
        ->assertSee(route('pengawas.bk'))
        ->assertSee(route('pengawas.perpustakaan'))
        ->assertSee(route('pengawas.tadarus'))
        ->assertSee(route('pengawas.tu'))
        ->assertSee(route('quran.tadarus.ranking'))
        ->assertSee(route('quran.tadarus.report'))
        ->assertSee(route('lms.journals.index'))
        ->assertSee(route('master.website_content'))
        ->assertSee('15 ayat')
        ->assertDontSee('Raport Digital')
        ->assertDontSee('Ekspor CSV (Semua)')
        ->assertDontSee('reports.export.csv')
        ->assertDontSee('Agenda KBM (Jurnal)');

    // 2. Kepala Sekolah tanpa baris Teacher tetap bisa memantau LMS & tab refleksi siswa (anonim terjaga)
    $this->actingAs($kepsek)->get(route('lms.index'))->assertStatus(200);
    $this->actingAs($kepsek)->get(route('lms.journals.index'))->assertStatus(200);

    $courseReflectionResp = $this->actingAs($kepsek)->get(route('lms.course', [
        'courseClass' => $courseClass->id,
        'tab' => 'refleksi_guru',
    ]));
    $courseReflectionResp->assertStatus(200)
        ->assertSee('Penjelasan guru runtut dan mudah dipahami.')
        ->assertSee('Siswa Kelas (Anonim)')
        ->assertDontSee('Dinda Rahmawati');

    // Kepala Sekolah dapat memberi catatan/tanggapan pembinaan atas refleksi
    $this->actingAs($kepsek)->post(route('lms.student_reflections.respond', [
        'courseClass' => $courseClass->id,
        'reflection' => $reflection->id,
    ]), [
        'teacher_response' => 'Terima kasih atas masukannya, praktik baik ini akan dipertahankan.',
    ])->assertRedirect(route('lms.course', ['courseClass' => $courseClass->id, 'tab' => 'refleksi_guru']));

    // 3. Kepala Sekolah dapat mengakses seluruh 8 halaman monitoring 6 bidang + Kelola Konten Web (semua tab)
    foreach ([
        'pengawas.kesiswaan',
        'pengawas.kurikulum.ujian',
        'pengawas.kurikulum.lms',
        'pengawas.kurikulum.rapor',
        'pengawas.bk',
        'pengawas.perpustakaan',
        'pengawas.tadarus',
        'pengawas.tu',
    ] as $routeName) {
        $this->actingAs($kepsek)->get(route($routeName))->assertStatus(200);
    }

    $this->actingAs($kepsek)->get(route('master.website_content', ['tab' => 'hero']))->assertStatus(200);
    $this->actingAs($kepsek)->get(route('master.website_content', ['tab' => 'facilities']))->assertStatus(200);
});
