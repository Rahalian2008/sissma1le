<?php

use App\Models\AcademicYear;
use App\Models\BkCounselingSession;
use App\Models\CbtExam;
use App\Models\CourseClass;
use App\Models\KurnasCourseScore;
use App\Models\LibraryBook;
use App\Models\LmsCourseTeacherReflection;
use App\Models\LmsQuiz;
use App\Models\QuranTadarusLog;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Carbon\Carbon;

afterEach(function (): void {
    Carbon::setTestNow();
});

test('student can submit teacher reflection in LMS course and teacher can view and respond while respecting anonymity', function () {
    Carbon::setTestNow(Carbon::parse('2026-10-19 08:15:00', 'Asia/Jakarta')); // Senin dalam jadwal 07:30 - 09:00

    $teacherUser = User::factory()->create(['role' => 'guru', 'roles' => ['guru'], 'name' => 'Budi Santoso, S.Pd.']);
    $teacher = Teacher::create([
        'user_id' => $teacherUser->id,
        'name' => 'Budi Santoso, S.Pd.',
        'nip' => fake()->unique()->numerify('19880101##########'),
        'is_active' => true,
    ]);

    $schoolClass = SchoolClass::create([
        'name' => 'X Merdeka Test',
        'grade' => 'X',
        'academic_year' => '2026/2027',
    ]);
    $otherClass = SchoolClass::create([
        'name' => 'XI Merdeka Test',
        'grade' => 'XI',
        'academic_year' => '2026/2027',
    ]);

    $subject = Subject::first() ?? Subject::create([
        'code' => 'FIS-REF',
        'name' => 'Fisika Terapan',
        'grade' => 'X',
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

    $studentUser = User::factory()->create(['role' => 'siswa', 'roles' => ['siswa'], 'name' => 'Alya Putri']);
    $student = Student::create([
        'user_id' => $studentUser->id,
        'nis' => fake()->unique()->numerify('2610####'),
        'nisn' => fake()->unique()->numerify('008812####'),
        'name' => 'Alya Putri',
        'gender' => 'P',
        'class_id' => $schoolClass->id,
        'is_active' => true,
    ]);

    $outsiderUser = User::factory()->create(['role' => 'siswa', 'roles' => ['siswa'], 'name' => 'Siswa Kelas Lain']);
    Student::create([
        'user_id' => $outsiderUser->id,
        'nis' => fake()->unique()->numerify('2611####'),
        'nisn' => fake()->unique()->numerify('008813####'),
        'name' => 'Siswa Kelas Lain',
        'gender' => 'L',
        'class_id' => $otherClass->id,
        'is_active' => true,
    ]);

    // 1. Siswa luar kelas dilarang mengirim refleksi ke kelas ini
    $this->actingAs($outsiderUser)->post(route('lms.student_reflections.store', $courseClass->id), [
        'clarity_rating' => 5,
        'interaction_rating' => 5,
        'mastery_rating' => 5,
        'feedback_rating' => 5,
        'understanding_level' => 'SANGAT_PAHAM',
        'reflection_text' => 'Mencoba menilai kelas lain yang tidak diikuti.',
    ])->assertStatus(403);

    // 2. Siswa kelas membuka tab Refleksi & Penilaian Guru dan mengirim refleksi anonim sesuai jadwal aktif
    $this->actingAs($studentUser)
        ->get(route('lms.course', ['courseClass' => $courseClass->id, 'tab' => 'refleksi_guru']))
        ->assertStatus(200)
        ->assertSee('Refleksi & Penilaian Siswa Terhadap Pembelajaran Guru')
        ->assertSee('Senin, 19 Oktober 2026', false)
        ->assertSee('07:30 - 09:00 WIB', false);

    $storeResp = $this->actingAs($studentUser)->post(route('lms.student_reflections.store', $courseClass->id), [
        'reflection_date' => '2026-10-19',
        'schedule_slot' => '07:30 - 09:00 WIB',
        'topic_or_meeting' => 'Hukum Newton Tentang Gerak',
        'clarity_rating' => 5,
        'interaction_rating' => 4,
        'mastery_rating' => 5,
        'feedback_rating' => 5,
        'understanding_level' => 'SANGAT_PAHAM',
        'reflection_text' => 'Penjelasan guru sangat mudah dipahami dengan contoh percobaan langsung di kelas.',
        'constructive_suggestion' => 'Mohon diperbanyak contoh latihan soal HOTS.',
        'is_anonymous' => 1,
    ]);

    $storeResp->assertRedirect(route('lms.course', ['courseClass' => $courseClass->id, 'tab' => 'refleksi_guru']));
    $storeResp->assertSessionHas('success');

    $reflection = LmsCourseTeacherReflection::where('course_class_id', $courseClass->id)->first();
    expect($reflection)->not->toBeNull()
        ->and($reflection->reflection_date->toDateString())->toBe('2026-10-19')
        ->and($reflection->schedule_day)->toBe('Senin')
        ->and($reflection->schedule_slot)->toBe('07:30 - 09:00 WIB')
        ->and($reflection->is_anonymous)->toBeTrue()
        ->and($reflection->averageRating())->toBe(4.8);

    // 3. Guru melihat analisis & uraian refleksi tanpa nama siswa karena anonim, lalu membalas
    $teacherCourseView = $this->actingAs($teacherUser)
        ->get(route('lms.course', ['courseClass' => $courseClass->id, 'tab' => 'refleksi_guru']));
    $teacherCourseView->assertStatus(200)
        ->assertSee('Penjelasan guru sangat mudah dipahami')
        ->assertSee('Siswa Kelas (Anonim)')
        ->assertDontSee('Alya Putri');

    $respondResp = $this->actingAs($teacherUser)->post(
        route('lms.student_reflections.respond', ['courseClass' => $courseClass->id, 'reflection' => $reflection->id]),
        ['teacher_response' => 'Terima kasih atas masukannya, minggu depan kita bahas latihan soal HOTS bersama.']
    );
    $respondResp->assertRedirect(route('lms.course', ['courseClass' => $courseClass->id, 'tab' => 'refleksi_guru']));
    expect($reflection->fresh()->teacher_response)->toContain('latihan soal HOTS bersama');
});

test('AI generate controls and endpoints are removed from LMS materials, assignments, and CBT quizzes', function () {
    $teacherUser = User::factory()->create(['role' => 'guru', 'roles' => ['guru']]);
    $teacher = Teacher::create([
        'user_id' => $teacherUser->id,
        'name' => 'Guru LMS Test',
        'nip' => fake()->unique()->numerify('19890202##########'),
        'is_active' => true,
    ]);
    $schoolClass = SchoolClass::first() ?? SchoolClass::create(['name' => 'X-AI-Off', 'grade' => 'X']);
    $subject = Subject::first() ?? Subject::create([
        'code' => 'KIM-AIOFF',
        'name' => 'Kimia Terapan',
        'grade' => 'X',
        'group' => 'Wajib',
        'kkm' => 75,
    ]);
    $courseClass = CourseClass::create([
        'subject_id' => $subject->id,
        'class_id' => $schoolClass->id,
        'teacher_id' => $teacher->id,
        'is_active' => true,
    ]);
    $quiz = LmsQuiz::create([
        'course_class_id' => $courseClass->id,
        'title' => 'Kuis Formatif Uji',
        'quiz_type' => 'formatif',
        'duration_minutes' => 30,
        'passing_score' => 75,
        'is_published' => true,
    ]);

    foreach (['materi', 'tugas', 'kuis'] as $tab) {
        $resp = $this->actingAs($teacherUser)->get(route('lms.course', ['courseClass' => $courseClass->id, 'tab' => $tab]));
        $resp->assertStatus(200)
            ->assertDontSee('Generate Modul Interaktif AI')
            ->assertDontSee('Generate Tugas & PR AI')
            ->assertDontSee('Generate Paket CBT AI');
    }

    $quizShow = $this->actingAs($teacherUser)->get(route('lms.quizzes.show', ['courseClass' => $courseClass->id, 'quiz' => $quiz->id]));
    $quizShow->assertStatus(200)
        ->assertDontSee('Generate Soal HOTS AI')
        ->assertDontSee('modal-ai-generate-questions');

    $this->actingAs($teacherUser)->post(route('lms.quizzes.questions.ai_generate', ['courseClass' => $courseClass->id, 'quiz' => $quiz->id]), [
        'topic' => 'Uji',
        'count' => 3,
    ])->assertStatus(403);
});

test('unauthenticated parent portal displays student tadarus Al-Quran summary and reading history by NISN', function () {
    $schoolClass = SchoolClass::first() ?? SchoolClass::create(['name' => 'X Portal 1', 'grade' => 'X']);
    $studentUser = User::factory()->create(['role' => 'siswa', 'roles' => ['siswa'], 'name' => 'Naufal Hakim']);
    $nisn = fake()->unique()->numerify('009911####');
    Student::create([
        'user_id' => $studentUser->id,
        'nis' => fake()->unique()->numerify('2620####'),
        'nisn' => $nisn,
        'name' => 'Naufal Hakim',
        'gender' => 'L',
        'class_id' => $schoolClass->id,
        'is_active' => true,
    ]);

    $today = now('Asia/Jakarta')->toDateString();
    QuranTadarusLog::create([
        'user_id' => $studentUser->id,
        'participant_group' => QuranTadarusLog::GROUP_SISWA,
        'school_class_id' => $schoolClass->id,
        'surah_number' => 78,
        'surah_name' => 'An-Naba',
        'juz_number' => 30,
        'ayah_start' => 1,
        'ayah_end' => 25,
        'total_ayahs' => 25,
        'reading_mode' => QuranTadarusLog::MODE_DIGITAL,
        'started_at' => now('Asia/Jakarta')->subMinutes(8),
        'last_heartbeat_at' => now('Asia/Jakarta'),
        'completed_at' => now('Asia/Jakarta'),
        'reading_date' => $today,
        'active_seconds' => 420,
        'min_expected_seconds' => 120,
        'max_scrolled_ayah' => 25,
        'scroll_coverage_pct' => 100,
        'validity_score' => 96,
        'verification_status' => QuranTadarusLog::STATUS_VERIFIED,
    ]);

    $response = $this->post('/portal-ortu', ['nisn' => $nisn]);
    $response->assertStatus(200)
        ->assertSee("Laporan Tadarus Al-Qur'an Ananda", false)
        ->assertSee('Sudah Tadarus Hari Ini (25 Ayat)')
        ->assertSee('QS. An-Naba')
        ->assertSee('Ayat')
        ->assertSee('25 Ayat');
});

test('pengawas pembina can monitor all six school domains read-only while teachers and students are forbidden', function () {
    $pengawas = User::factory()->create([
        'role' => 'pengawas_pembina',
        'roles' => ['pengawas_pembina'],
        'name' => 'Drs. H. Ahmad Supardi, M.Pd.',
    ]);
    $teacher = User::factory()->create(['role' => 'guru', 'roles' => ['guru']]);

    // Data sampel untuk memastikan view lintas bidang ter-render lengkap
    $ay = AcademicYear::first() ?? AcademicYear::create([
        'name' => '2026/2027',
        'semester' => '1',
        'is_active' => true,
        'start_date' => '2026-07-01',
        'end_date' => '2026-12-31',
    ]);
    $class = SchoolClass::first() ?? SchoolClass::create(['name' => 'X-Mon-01', 'grade' => 'X', 'academic_year_id' => $ay->id]);
    $subject = Subject::first() ?? Subject::create([
        'code' => 'MTK-MON',
        'name' => 'Matematika Umum',
        'grade' => 'X',
        'group' => 'Wajib',
        'kkm' => 75,
    ]);
    $cc = CourseClass::create([
        'subject_id' => $subject->id,
        'class_id' => $class->id,
        'is_active' => true,
    ]);
    $student = Student::create([
        'nis' => fake()->unique()->numerify('2630####'),
        'nisn' => fake()->unique()->numerify('009922####'),
        'name' => 'Siswa Supervisi',
        'gender' => 'L',
        'class_id' => $class->id,
        'is_active' => true,
    ]);

    CbtExam::create([
        'title' => 'PAS Matematika Terpadu',
        'exam_code' => 'PAS-MTK-01',
        'exam_type' => 'sas',
        'subject_id' => $subject->id,
        'academic_year_id' => $ay?->id,
        'duration_minutes' => 90,
        'status' => 'published',
        'created_by' => $pengawas->id,
    ]);

    KurnasCourseScore::create([
        'course_class_id' => $cc->id,
        'student_id' => $student->id,
        'academic_year_id' => $ay?->id ?? 1,
        'semester' => '1',
        'score' => 86,
    ]);

    BkCounselingSession::create([
        'student_id' => $student->id,
        'session_code' => 'BK-MON-001',
        'session_type' => 'INDIVIDUAL',
        'field_of_service' => 'BELAJAR',
        'date' => now()->toDateString(),
        'topic' => 'Topik Sangat Rahasia',
        'problem_description' => 'Kendala konsentrasi belajar yang bersifat rahasia.',
        'status' => 'SELESAI',
        'is_confidential' => true,
    ]);

    LibraryBook::create([
        'book_code' => 'LIB-001',
        'title' => 'Matematika Sains SMA',
        'slug' => 'matematika-sains-sma-'.uniqid(),
        'author' => 'Tim Penulis',
        'total_copies' => 10,
        'available_copies' => 8,
        'is_active' => true,
    ]);

    $routes = [
        'dashboard',
        'pengawas.kesiswaan',
        'pengawas.kurikulum.ujian',
        'pengawas.kurikulum.lms',
        'pengawas.kurikulum.rapor',
        'pengawas.bk',
        'pengawas.perpustakaan',
        'pengawas.tadarus',
        'pengawas.tu',
    ];

    foreach ($routes as $routeName) {
        $resp = $this->actingAs($pengawas)->get(route($routeName));
        $resp->assertStatus(200);
    }

    // Pastikan kerahasiaan topik sesi BK rahasia tetap terjaga
    $bkView = $this->actingAs($pengawas)->get(route('pengawas.bk'));
    $bkView->assertSee('Sesi Rahasia')
        ->assertDontSee('Topik Sangat Rahasia');

    // Pastikan role non-pengawas/non-pimpinan (guru) ditolak pada endpoint /pengawas/*
    $this->actingAs($teacher)->get(route('pengawas.kesiswaan'))->assertStatus(403);
    $this->actingAs($teacher)->get(route('pengawas.tu'))->assertStatus(403);
});

test('student teacher reflection displays date and activates on every scheduled lesson slot of the class', function () {
    $teacherUser = User::factory()->create(['role' => 'guru', 'roles' => ['guru'], 'name' => 'Dra. Siti Jadwal, M.Pd.']);
    $teacher = Teacher::create([
        'user_id' => $teacherUser->id,
        'name' => 'Dra. Siti Jadwal, M.Pd.',
        'nip' => fake()->unique()->numerify('19860505##########'),
        'is_active' => true,
    ]);

    $schoolClass = SchoolClass::create([
        'name' => 'XI IPA Jadwal',
        'grade' => 'XI',
        'academic_year' => '2026/2027',
    ]);

    $subject = Subject::first() ?? Subject::create([
        'code' => 'BIO-JWL',
        'name' => 'Biologi Lanjut',
        'grade' => 'XI',
        'group' => 'Pilihan',
        'kkm' => 75,
    ]);

    $courseClass = CourseClass::create([
        'subject_id' => $subject->id,
        'class_id' => $schoolClass->id,
        'teacher_id' => $teacher->id,
        'academic_year_id' => AcademicYear::where('is_active', true)->first()?->id ?? AcademicYear::first()?->id,
        'day_of_week' => 'Senin, Kamis',
        'start_time' => '07:30',
        'end_time' => '09:00',
        'schedules' => [
            ['day' => 'Senin', 'start_time' => '07:30', 'end_time' => '09:00'],
            ['day' => 'Senin', 'start_time' => '13:00', 'end_time' => '14:30'],
            ['day' => 'Kamis', 'start_time' => '09:00', 'end_time' => '10:30'],
        ],
        'is_active' => true,
    ]);

    $studentUser = User::factory()->create(['role' => 'siswa', 'roles' => ['siswa'], 'name' => 'Rafi Pratama']);
    $student = Student::create([
        'user_id' => $studentUser->id,
        'nis' => fake()->unique()->numerify('2611####'),
        'nisn' => fake()->unique()->numerify('008814####'),
        'name' => 'Rafi Pratama',
        'gender' => 'L',
        'class_id' => $schoolClass->id,
        'is_active' => true,
    ]);

    // 1. Di luar jadwal (Senin 07:00 WIB sebelum pelajaran mulai): form terkunci & POST ditolak
    Carbon::setTestNow(Carbon::parse('2026-10-19 07:00:00', 'Asia/Jakarta'));
    $this->actingAs($studentUser)
        ->get(route('lms.course', ['courseClass' => $courseClass->id, 'tab' => 'refleksi_guru']))
        ->assertStatus(200)
        ->assertSee('Di Luar Jam Jadwal Pelajaran Kelas', false)
        ->assertSee('Senin, 19 Oktober 2026', false);

    $blockedEarly = $this->actingAs($studentUser)->post(route('lms.student_reflections.store', $courseClass->id), [
        'reflection_date' => '2026-10-19',
        'clarity_rating' => 5,
        'interaction_rating' => 5,
        'mastery_rating' => 5,
        'feedback_rating' => 5,
        'understanding_level' => 'PAHAM',
        'reflection_text' => 'Mencoba mengisi sebelum jadwal pelajaran dimulai.',
    ]);
    $blockedEarly->assertSessionHas('error');
    expect(LmsCourseTeacherReflection::where('course_class_id', $courseClass->id)->count())->toBe(0);

    // 2. Di dalam jadwal Senin Sesi 1 (08:00 WIB): dashboard LMS & tab refleksi aktif + tampil tanggal
    Carbon::setTestNow(Carbon::parse('2026-10-19 08:00:00', 'Asia/Jakarta'));
    $this->actingAs($studentUser)->get(route('lms.index'))
        ->assertStatus(200)
        ->assertSee('Senin, 19 Oktober 2026', false)
        ->assertSee('Isi Refleksi &amp; Nilai Guru', false);

    $this->actingAs($studentUser)
        ->get(route('lms.course', ['courseClass' => $courseClass->id, 'tab' => 'refleksi_guru']))
        ->assertStatus(200)
        ->assertSee('Senin, 19 Oktober 2026', false)
        ->assertSee('07:30 - 09:00 WIB', false)
        ->assertSee('name="reflection_date" value="2026-10-19"', false);

    // Mencoba spoof tanggal kemarin harus ditolak
    $this->actingAs($studentUser)->post(route('lms.student_reflections.store', $courseClass->id), [
        'reflection_date' => '2026-10-18',
        'clarity_rating' => 5,
        'interaction_rating' => 5,
        'mastery_rating' => 5,
        'feedback_rating' => 5,
        'understanding_level' => 'PAHAM',
        'reflection_text' => 'Mencoba mengisi untuk tanggal kemarin.',
    ])->assertSessionHas('error');

    // Kirim refleksi Sesi 1 Senin
    $this->actingAs($studentUser)->post(route('lms.student_reflections.store', $courseClass->id), [
        'reflection_date' => '2026-10-19',
        'topic_or_meeting' => 'Sel & Jaringan (Sesi Pagi)',
        'clarity_rating' => 5,
        'interaction_rating' => 5,
        'mastery_rating' => 5,
        'feedback_rating' => 5,
        'understanding_level' => 'SANGAT_PAHAM',
        'reflection_text' => 'Penjelasan guru pada sesi pagi sangat runtut dan jelas.',
    ])->assertSessionHas('success');

    // Mengirim kedua kali pada jadwal & sesi yang sama harus dicegah agar tidak ganda
    $this->actingAs($studentUser)->post(route('lms.student_reflections.store', $courseClass->id), [
        'reflection_date' => '2026-10-19',
        'topic_or_meeting' => 'Duplikat Sesi Pagi',
        'clarity_rating' => 4,
        'interaction_rating' => 4,
        'mastery_rating' => 4,
        'feedback_rating' => 4,
        'understanding_level' => 'PAHAM',
        'reflection_text' => 'Percobaan kirim ulang pada sesi jadwal yang sama.',
    ])->assertSessionHas('error');

    $this->actingAs($studentUser)
        ->get(route('lms.course', ['courseClass' => $courseClass->id, 'tab' => 'refleksi_guru']))
        ->assertSee('Refleksi &amp; Penilaian Jadwal Hari Ini Sudah Terkirim', false);

    // 3. Saat jadwal Senin Sesi 2 (13:30 WIB, 13:00 - 14:30 WIB) aktif kembali -> siswa dapat menulis lagi!
    Carbon::setTestNow(Carbon::parse('2026-10-19 13:30:00', 'Asia/Jakarta'));
    $this->actingAs($studentUser)
        ->get(route('lms.course', ['courseClass' => $courseClass->id, 'tab' => 'refleksi_guru']))
        ->assertStatus(200)
        ->assertSee('13:00 - 14:30 WIB', false)
        ->assertSee('Tulis Refleksi &amp; Penilaian untuk Guru Pengampu', false);

    $this->actingAs($studentUser)->post(route('lms.student_reflections.store', $courseClass->id), [
        'reflection_date' => '2026-10-19',
        'topic_or_meeting' => 'Praktikum Mikroskop (Sesi Siang)',
        'clarity_rating' => 5,
        'interaction_rating' => 4,
        'mastery_rating' => 5,
        'feedback_rating' => 5,
        'understanding_level' => 'SANGAT_PAHAM',
        'reflection_text' => 'Praktikum biologi sesi siang membuat materi cepat dipahami.',
    ])->assertSessionHas('success');

    // 4. Pada jadwal hari berikutnya (Kamis, 22 Oktober 2026, 09:30 WIB) -> aktif lagi & tercatat tanggal baru!
    Carbon::setTestNow(Carbon::parse('2026-10-22 09:30:00', 'Asia/Jakarta'));
    $this->actingAs($studentUser)
        ->get(route('lms.course', ['courseClass' => $courseClass->id, 'tab' => 'refleksi_guru']))
        ->assertStatus(200)
        ->assertSee('Kamis, 22 Oktober 2026', false)
        ->assertSee('09:00 - 10:30 WIB', false)
        ->assertSee('Tulis Refleksi &amp; Penilaian untuk Guru Pengampu', false);

    $this->actingAs($studentUser)->post(route('lms.student_reflections.store', $courseClass->id), [
        'reflection_date' => '2026-10-22',
        'topic_or_meeting' => 'Transport Membran',
        'clarity_rating' => 4,
        'interaction_rating' => 5,
        'mastery_rating' => 5,
        'feedback_rating' => 4,
        'understanding_level' => 'PAHAM',
        'reflection_text' => 'Diskusi studi kasus osmosis di hari Kamis sangat membantu pemahaman saya.',
    ])->assertSessionHas('success');

    $reflections = LmsCourseTeacherReflection::where('course_class_id', $courseClass->id)
        ->where('student_id', $student->id)
        ->orderBy('id')
        ->get();

    expect($reflections)->toHaveCount(3)
        ->and($reflections[0]->reflection_date->toDateString())->toBe('2026-10-19')
        ->and($reflections[0]->schedule_slot)->toBe('07:30 - 09:00 WIB')
        ->and($reflections[1]->reflection_date->toDateString())->toBe('2026-10-19')
        ->and($reflections[1]->schedule_slot)->toBe('13:00 - 14:30 WIB')
        ->and($reflections[2]->reflection_date->toDateString())->toBe('2026-10-22')
        ->and($reflections[2]->schedule_slot)->toBe('09:00 - 10:30 WIB');
});
