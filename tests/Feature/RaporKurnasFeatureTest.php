<?php

use App\Models\AcademicYear;
use App\Models\CourseClass;
use App\Models\KurnasCocurricularProject;
use App\Models\KurnasCocurricularScore;
use App\Models\KurnasCourseScore;
use App\Models\KurnasHomeroomRecord;
use App\Models\KurnasLearningGoal;
use App\Models\KurnasSetting;
use App\Models\KurnasSubjectGroup;
use App\Models\KurnasTranscript;
use App\Models\LearningObjective;
use App\Models\LearningOutcome;
use App\Models\ParentGuardian;
use App\Models\SchoolClass;
use App\Models\SchoolIdentity;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->user = User::factory()->create([
        'role' => 'admin',
        'roles' => ['admin', 'super_admin'],
    ]);

    $this->academicYear = AcademicYear::firstOrCreate(
        ['name' => '2025/2026'],
        ['semester' => '1', 'is_active' => true]
    );

    $this->setting = KurnasSetting::firstOrCreate(
        ['is_active' => true],
        [
            'academic_year_id' => $this->academicYear->id,
            'semester' => '1',
            'is_locked' => false,
            'report_date' => Carbon::now()->addWeeks(2)->toDateString(),
            'report_place' => 'Lengkong',
            'headmaster_name' => 'H. Jajang Sutisna, M.Pd.',
            'headmaster_nip' => '196805141994121001',
        ]
    );
});

test('user dapat mengakses dashboard rapor kurnas', function () {
    $response = $this->actingAs($this->user)->get(route('rapor_kurnas.index'));

    $response->assertStatus(200);
    $response->assertSee('Aplikasi Rapor Kurnas SMA', false);
    $response->assertSee('e-Rapor SMA Standar Resmi Kemendikdasmen 2025', false);
    $response->assertSee('Tujuan Pembelajaran (TP)', false);
});

test('guru atau admin dapat membuat tujuan pembelajaran baru', function () {
    $subject = Subject::first() ?? Subject::create([
        'code' => 'MAT-TEST',
        'name' => 'Matematika Tingkat Lanjut',
        'grade' => 'X',
        'group' => 'B',
        'kkm' => 75,
        'color' => 'blue',
        'icon' => 'calculator',
        'is_active' => true,
    ]);

    $response = $this->actingAs($this->user)->post(route('rapor_kurnas.learning_goals.store'), [
        'subject_id' => $subject->id,
        'fase' => 'E',
        'grade' => 'X',
        'semester' => '1',
        'code' => 'TP 99',
        'description' => 'memahami sifat fungsi eksponensial dalam pemodelan data',
    ]);

    $response->assertRedirect();
    $this->assertDatabaseHas('kurnas_learning_goals', [
        'subject_id' => $subject->id,
        'code' => 'TP 99',
        'fase' => 'E',
    ]);
});

test('guru dapat menyimpan nilai akhir rapor dan deskripsi capaian otomatis', function () {
    $class = SchoolClass::firstOrCreate(
        ['name' => 'X-1 Merdeka'],
        ['grade' => 'X', 'academic_year_id' => $this->academicYear->id]
    );

    $subject = Subject::firstOrCreate(
        ['code' => 'FIS-X'],
        ['name' => 'Fisika', 'grade' => 'X', 'group' => 'A', 'kkm' => 75, 'color' => 'indigo', 'icon' => 'atom', 'is_active' => true]
    );

    $teacher = Teacher::firstOrCreate(
        ['name' => 'Budi Permana, M.Pd.'],
        ['nip' => '197501012000031001']
    );

    $courseClass = CourseClass::firstOrCreate(
        ['subject_id' => $subject->id, 'class_id' => $class->id],
        [
            'teacher_id' => $teacher->id,
            'academic_year_id' => $this->academicYear->id,
            'is_active' => true,
        ]
    );

    $student = Student::first() ?? Student::create([
        'name' => 'Ahmad Santoso',
        'nisn' => '0051234567',
        'nis' => '242510001',
        'gender' => 'L',
        'class_id' => $class->id,
        'academic_year_id' => $this->academicYear->id,
        'is_active' => true,
    ]);

    $tp = KurnasLearningGoal::firstOrCreate(
        ['subject_id' => $subject->id, 'code' => 'TP 1'],
        [
            'fase' => 'E',
            'grade' => 'X',
            'semester' => '1',
            'description' => 'menganalisis struktur kebahasaan secara mendalam',
            'is_active' => true,
        ]
    );

    $response = $this->actingAs($this->user)->post(route('rapor_kurnas.scores.store'), [
        'course_class_id' => $courseClass->id,
        'scores' => [
            [
                'student_id' => $student->id,
                'score' => 88.5,
                'optimal_tp' => [$tp->id],
                'improvement_tp' => [],
                'full_description' => '',
            ],
        ],
    ]);

    $response->assertRedirect();
    $this->assertDatabaseHas('kurnas_course_scores', [
        'course_class_id' => $courseClass->id,
        'student_id' => $student->id,
        'score' => 88.5,
    ]);
});

test('wali kelas dapat menyimpan kehadiran, catatan walas, dan kenaikan kelas', function () {
    $class = SchoolClass::firstOrCreate(
        ['name' => 'X-1 Merdeka'],
        ['grade' => 'X', 'academic_year_id' => $this->academicYear->id]
    );

    $student = Student::firstOrCreate(
        ['nisn' => '0051234567'],
        [
            'name' => 'Ahmad Santoso',
            'nis' => '242510001',
            'gender' => 'L',
            'class_id' => $class->id,
            'academic_year_id' => $this->academicYear->id,
            'is_active' => true,
        ]
    );

    $response = $this->actingAs($this->user)->post(route('rapor_kurnas.homeroom.store', $class->id), [
        'records' => [
            [
                'student_id' => $student->id,
                'sick' => 2,
                'permission' => 1,
                'absent' => 0,
                'note' => 'Pertahankan prestasi akademik dan keaktifan berorganisasi.',
                'status_promotion' => 'NAIK',
                'promotion_target_grade' => 'XI',
            ],
        ],
    ]);

    $response->assertRedirect();
    $this->assertDatabaseHas('kurnas_homeroom_records', [
        'student_id' => $student->id,
        'sick' => 2,
        'permission' => 1,
        'absent' => 0,
        'status_promotion' => 'NAIK',
    ]);
});

test('lembar cetak rapor akademik resmi menampilkan tanda tangan kepala sekolah di sebelah kiri', function () {
    $class = SchoolClass::firstOrCreate(
        ['name' => 'X-1 Merdeka'],
        ['grade' => 'X', 'academic_year_id' => $this->academicYear->id]
    );

    $student = Student::firstOrCreate(
        ['nisn' => '0051234567'],
        [
            'name' => 'Ahmad Santoso',
            'nis' => '242510001',
            'gender' => 'L',
            'class_id' => $class->id,
            'academic_year_id' => $this->academicYear->id,
            'is_active' => true,
        ]
    );

    $response = $this->actingAs($this->user)->get(route('rapor_kurnas.print_academic', $student->id));

    $response->assertStatus(200);
    $response->assertSee('LAPORAN HASIL BELAJAR (RAPOR)', false);
    $response->assertSee('SMA NEGERI 1 LENGKONG', false);
    // Verifikasi posisi tanda tangan Kepala Sekolah di KIRI
    $response->assertSee('Mengetahui,', false);
    $response->assertSee('Kepala Sekolah,', false);
    $response->assertSee($this->setting->headmaster_name, false);
});

test('pusat cetak rapor dan seluruh format dokumen dapat dibuka dengan status 200', function () {
    $class = SchoolClass::firstOrCreate(
        ['name' => 'X-1 Merdeka'],
        ['grade' => 'X', 'academic_year_id' => $this->academicYear->id]
    );

    $student = Student::firstOrCreate(
        ['nisn' => '0051234567'],
        [
            'name' => 'Ahmad Santoso',
            'nis' => '242510001',
            'gender' => 'L',
            'class_id' => $class->id,
            'academic_year_id' => $this->academicYear->id,
            'is_active' => true,
        ]
    );

    // 1. Pusat Cetak Hub
    $this->actingAs($this->user)->get(route('rapor_kurnas.print_hub'))->assertStatus(200);

    // 2. Sampul Rapor
    $this->actingAs($this->user)->get(route('rapor_kurnas.print_cover', $student->id))->assertStatus(200);

    // 3. Identitas Siswa
    $this->actingAs($this->user)->get(route('rapor_kurnas.print_identity', $student->id))->assertStatus(200);

    // 4. Rapor Kokurikuler P5
    $this->actingAs($this->user)->get(route('rapor_kurnas.print_cocurricular', $student->id))->assertStatus(200);

    // 5. Leger Nilai Kelas
    $this->actingAs($this->user)->get(route('rapor_kurnas.print_leger', $class->id))->assertStatus(200);

    // 6. Rapor Lengkap 1 Paket
    $this->actingAs($this->user)->get(route('rapor_kurnas.print_full', $student->id))->assertStatus(200);
});

test('admin dapat mengunci dan membuka kembali input nilai rapor', function () {
    $this->setting->update(['is_locked' => false]);

    // Kunci
    $this->actingAs($this->user)->post(route('rapor_kurnas.toggle_lock'))->assertRedirect();
    expect($this->setting->fresh()->is_locked)->toBeTrue();

    // Buka kembali
    $this->actingAs($this->user)->post(route('rapor_kurnas.toggle_lock'))->assertRedirect();
    expect($this->setting->fresh()->is_locked)->toBeFalse();
});

test('user dapat mengakses status monitoring dan audit live progres rapor', function () {
    $response = $this->actingAs($this->user)->get(route('rapor_kurnas.monitoring'));

    $response->assertStatus(200);
    $response->assertSee('Status Penilaian & Audit Monitoring', false);
    $response->assertSee('Status Guru Mata Pelajaran', false);
    $response->assertSee('Status Wali Kelas', false);
    $response->assertSee('Status Kokurikuler (P5)', false);
});

test('user dapat melihat perkembangan nilai siswa dan mengupdate status eligibilitas snbp', function () {
    $class = SchoolClass::firstOrCreate(
        ['name' => 'XII-MIPA-1'],
        ['grade' => 'XII', 'academic_year_id' => $this->academicYear->id]
    );

    $student = Student::firstOrCreate(
        ['nisn' => '0069998881'],
        [
            'name' => 'Dewi Anggraini',
            'nis' => '232412001',
            'gender' => 'P',
            'class_id' => $class->id,
            'academic_year_id' => $this->academicYear->id,
            'is_active' => true,
        ]
    );

    $response = $this->actingAs($this->user)->get(route('rapor_kurnas.growth', [
        'class_id' => $class->id,
        'student_id' => $student->id,
    ]));

    $response->assertStatus(200);
    $response->assertSee('Perkembangan Nilai Siswa & SNBP Tracker', false);
    $response->assertSee('Dewi Anggraini', false);

    // Update status eligibilitas SNBP
    $postResponse = $this->actingAs($this->user)->post(route('rapor_kurnas.growth.update_snbp', $student->id), [
        'is_eligible_snbp' => '1',
        'cohort_rank' => 3,
        'notes' => 'Rekomendasi Teknik Informatika ITB',
    ]);

    $postResponse->assertRedirect();
    $this->assertDatabaseHas('kurnas_transcripts', [
        'student_id' => $student->id,
        'is_eligible_snbp' => 1,
        'cohort_rank' => 3,
    ]);
});

test('user dapat mengelola mapel gabungan ipa dan ips fase e', function () {
    $fisika = Subject::firstOrCreate(['code' => 'FIS-COMB'], ['name' => 'Fisika Test', 'grade' => 'X', 'group' => 'A', 'is_active' => true]);
    $kimia = Subject::firstOrCreate(['code' => 'KIM-COMB'], ['name' => 'Kimia Test', 'grade' => 'X', 'group' => 'A', 'is_active' => true]);

    $response = $this->actingAs($this->user)->get(route('rapor_kurnas.combined_subjects'));
    $response->assertStatus(200);
    $response->assertSee('Mata Pelajaran Gabungan (IPA & IPS Fase E Kelas X)', false);

    // Tambah mapel gabungan baru
    $storeResponse = $this->actingAs($this->user)->post(route('rapor_kurnas.combined_subjects.store'), [
        'grade' => 'X',
        'combined_name' => 'Ilmu Pengetahuan Alam Terpadu (IPA)',
        'combined_code' => 'IPA-COMB-TEST',
        'source_subject_ids' => [$fisika->id, $kimia->id],
        'order_number' => 5,
        'is_active' => '1',
    ]);

    $storeResponse->assertRedirect();
    $this->assertDatabaseHas('kurnas_subject_combines', [
        'combined_code' => 'IPA-COMB-TEST',
        'grade' => 'X',
    ]);
});

test('user dapat mengelola nomor ijazah dan status kelulusan kelas xii', function () {
    $class = SchoolClass::firstOrCreate(
        ['name' => 'XII-IPA-2'],
        ['grade' => 'XII', 'academic_year_id' => $this->academicYear->id]
    );

    $student = Student::firstOrCreate(
        ['nisn' => '0061122334'],
        [
            'name' => 'Bambang Pamungkas',
            'nis' => '232412002',
            'gender' => 'L',
            'class_id' => $class->id,
            'academic_year_id' => $this->academicYear->id,
            'is_active' => true,
        ]
    );

    $response = $this->actingAs($this->user)->get(route('rapor_kurnas.diploma', ['class_id' => $class->id]));
    $response->assertStatus(200);
    $response->assertSee('Pengelolaan Ijazah & Transkrip Nilai Kelulusan', false);

    // Simpan data ijazah
    $storeResponse = $this->actingAs($this->user)->post(route('rapor_kurnas.diploma.store'), [
        'transcripts' => [
            [
                'student_id' => $student->id,
                'diploma_number' => 'DN-02/SMA/KURNAS/2025/000999',
                'transcript_number' => '421.3/TR-999/SMA1LE/2025',
                'graduation_date' => '2025-05-05',
                'average_score' => 88.75,
                'status_graduation' => 'LULUS',
            ],
        ],
    ]);

    $storeResponse->assertRedirect();
    $this->assertDatabaseHas('kurnas_transcripts', [
        'student_id' => $student->id,
        'diploma_number' => 'DN-02/SMA/KURNAS/2025/000999',
        'status_graduation' => 'LULUS',
    ]);

    // Download format CSV
    $csvResponse = $this->actingAs($this->user)->get(route('rapor_kurnas.diploma.template', ['class_id' => $class->id]));
    $csvResponse->assertStatus(200);
});

test('user dapat mencetak transkrip nilai ijazah dan lembar buku induk siswa', function () {
    $class = SchoolClass::firstOrCreate(
        ['name' => 'XII-IPS-1'],
        ['grade' => 'XII', 'academic_year_id' => $this->academicYear->id]
    );

    $student = Student::firstOrCreate(
        ['nisn' => '0065544332'],
        [
            'name' => 'Citra Lestari',
            'nis' => '232412003',
            'gender' => 'P',
            'class_id' => $class->id,
            'academic_year_id' => $this->academicYear->id,
            'is_active' => true,
        ]
    );

    // 1. Cetak Transkrip Ijazah
    $diplomaPrint = $this->actingAs($this->user)->get(route('rapor_kurnas.print_diploma', $student->id));
    $diplomaPrint->assertStatus(200);
    $diplomaPrint->assertSee('TRANSKRIP NILAI IJAZAH SMA', false);
    $diplomaPrint->assertSee('SMA NEGERI 1 LENGKONG', false);
    $diplomaPrint->assertSee('Citra Lestari', false);

    // 2. Cetak Lembar Buku Induk
    $bukuIndukPrint = $this->actingAs($this->user)->get(route('rapor_kurnas.print_buku_induk', $student->id));
    $bukuIndukPrint->assertStatus(200);
    $bukuIndukPrint->assertSee('LEMBAR BUKU INDUK PESERTA DIDIK', false);
    $bukuIndukPrint->assertSee('SMA NEGERI 1 LENGKONG', false);
});

test('siswa atau user dapat mengakses portal rapor mandiri', function () {
    $this->setting->update(['is_published_to_students' => true]);

    $response = $this->actingAs($this->user)->get(route('rapor_kurnas.my_report'));
    $response->assertStatus(200);
    $response->assertSee('Rapor Saya', false);
});

test('admin dapat memperbarui pengaturan rapor dan toggle fitur lanjutan', function () {
    $response = $this->actingAs($this->user)->post(route('rapor_kurnas.settings.update'), [
        'academic_year_id' => $this->academicYear->id,
        'semester' => '2',
        'report_date' => '2025-06-20',
        'report_place' => 'Lengkong Sukabumi',
        'headmaster_name' => 'H. Jajang Sutisna, M.Pd.',
        'headmaster_nip' => '196805141994121001',
        'combine_science_social' => '1',
        'is_published_to_students' => '1',
        'show_signature_image' => '1',
    ]);

    $response->assertRedirect();
    $setting = $this->setting->fresh();
    expect($setting->semester)->toBe('2');
    expect($setting->report_place)->toBe('Lengkong Sukabumi');
    expect($setting->combine_science_social)->toBeTrue();
    expect($setting->is_published_to_students)->toBeTrue();
    expect($setting->show_signature_image)->toBeTrue();
});

test('siswa diarahkan langsung ke rapor saya ketika mengakses dashboard rapor kurnas', function () {
    $studentUser = User::factory()->create([
        'role' => 'siswa',
        'roles' => ['siswa'],
    ]);

    $student = Student::create([
        'user_id' => $studentUser->id,
        'nisn' => '0099887766',
        'name' => 'Ahmad Siswa',
        'nis' => '242510099',
        'gender' => 'L',
        'academic_year_id' => $this->academicYear->id,
        'is_active' => true,
    ]);

    $response = $this->actingAs($studentUser)->get(route('rapor_kurnas.index'));
    $response->assertRedirect(route('rapor_kurnas.my_report'));
});

test('guru mata pelajaran murni tidak dapat mengakses pengaturan rapor atau mapel gabungan', function () {
    $teacherUser = User::factory()->create([
        'role' => 'guru',
        'roles' => ['guru'],
    ]);

    $teacher = Teacher::create([
        'user_id' => $teacherUser->id,
        'name' => 'Pak Guru Mapel',
        'nip' => '198501012010011005',
        'is_active' => true,
    ]);

    // Akses ke menu pengaturan -> dilarang (403)
    $settingsResponse = $this->actingAs($teacherUser)->get(route('rapor_kurnas.settings'));
    $settingsResponse->assertStatus(403);

    // Akses ke menu mapel gabungan -> dilarang (403)
    $combinedResponse = $this->actingAs($teacherUser)->get(route('rapor_kurnas.combined_subjects'));
    $combinedResponse->assertStatus(403);

    // Toggle kunci nilai -> dilarang (403)
    $toggleResponse = $this->actingAs($teacherUser)->post(route('rapor_kurnas.toggle_lock'));
    $toggleResponse->assertStatus(403);
});

test('guru mata pelajaran yang bukan wali kelas dilarang mengakses menu wali kelas', function () {
    $teacherUser = User::factory()->create([
        'role' => 'guru',
        'roles' => ['guru'],
    ]);

    $teacher = Teacher::create([
        'user_id' => $teacherUser->id,
        'name' => 'Pak Guru Bukan Walas',
        'nip' => '198801012015011009',
        'is_active' => true,
    ]);

    $response = $this->actingAs($teacherUser)->get(route('rapor_kurnas.homeroom'));
    $response->assertStatus(403);
});

test('wali kelas resmi dapat mengakses menu wali kelas dan otomatis terpilih kelasnya', function () {
    $walasUser = User::factory()->create([
        'role' => 'wali_kelas',
        'roles' => ['wali_kelas', 'guru'],
    ]);

    $walasTeacher = Teacher::create([
        'user_id' => $walasUser->id,
        'name' => 'Ibu Walas X-A',
        'nip' => '198205052008012003',
        'is_active' => true,
    ]);

    $homeroomClass = SchoolClass::create([
        'name' => 'X-A Unggulan',
        'grade' => 'X',
        'academic_year_id' => $this->academicYear->id,
        'homeroom_teacher_id' => $walasTeacher->id,
        'is_active' => true,
    ]);

    $response = $this->actingAs($walasUser)->get(route('rapor_kurnas.homeroom'));
    $response->assertStatus(200);
    $response->assertSee('X-A Unggulan', false);
    $response->assertSee('Ibu Walas X-A', false);
});

test('guru mata pelajaran hanya dapat menginput nilai untuk kelas yang diampunya', function () {
    $teacherUser = User::factory()->create([
        'role' => 'guru',
        'roles' => ['guru'],
    ]);

    $teacher = Teacher::create([
        'user_id' => $teacherUser->id,
        'name' => 'Guru Biologi',
        'nip' => '198901012016011002',
        'is_active' => true,
    ]);

    $otherTeacher = Teacher::create([
        'name' => 'Guru Lain',
        'nip' => '198901012016011003',
        'is_active' => true,
    ]);

    $class = SchoolClass::firstOrCreate(
        ['name' => 'XI-MIPA-1'],
        ['grade' => 'XI', 'academic_year_id' => $this->academicYear->id]
    );

    $subject1 = Subject::create([
        'code' => 'BIO-XI',
        'name' => 'Biologi XI',
        'grade' => 'XI',
        'group' => 'A',
        'kkm' => 75,
        'color' => 'emerald',
        'icon' => 'leaf',
        'is_active' => true,
    ]);

    $subject2 = Subject::create([
        'code' => 'KIM-XI',
        'name' => 'Kimia XI',
        'grade' => 'XI',
        'group' => 'A',
        'kkm' => 75,
        'color' => 'amber',
        'icon' => 'flask',
        'is_active' => true,
    ]);

    // Course 1 diampu oleh Guru Biologi
    $myCourse = CourseClass::create([
        'subject_id' => $subject1->id,
        'class_id' => $class->id,
        'teacher_id' => $teacher->id,
        'academic_year_id' => $this->academicYear->id,
        'is_active' => true,
    ]);

    // Course 2 diampu oleh Guru Lain
    $otherCourse = CourseClass::create([
        'subject_id' => $subject2->id,
        'class_id' => $class->id,
        'teacher_id' => $otherTeacher->id,
        'academic_year_id' => $this->academicYear->id,
        'is_active' => true,
    ]);

    // 1. Mengakses form input nilai kelas sendiri -> Sukses 200
    $successResponse = $this->actingAs($teacherUser)->get(route('rapor_kurnas.scores', ['course_class_id' => $myCourse->id]));
    $successResponse->assertStatus(200);
    $successResponse->assertSee('Biologi XI', false);

    // 2. Mengakses form input nilai kelas orang lain -> Dilarang 403
    $forbiddenResponse = $this->actingAs($teacherUser)->get(route('rapor_kurnas.scores', ['course_class_id' => $otherCourse->id]));
    $forbiddenResponse->assertStatus(403);
});

test('guru bk dapat mengakses perkembangan snbp dan buku induk', function () {
    $bkUser = User::factory()->create([
        'role' => 'bk',
        'roles' => ['bk', 'guru'],
    ]);

    $bkTeacher = Teacher::create([
        'user_id' => $bkUser->id,
        'name' => 'Guru BK Konselor',
        'nip' => '198701012014012004',
        'is_active' => true,
    ]);

    // Akses SNBP Tracker -> 200
    $growthResponse = $this->actingAs($bkUser)->get(route('rapor_kurnas.growth'));
    $growthResponse->assertStatus(200);
    $growthResponse->assertSee('Perkembangan Nilai Siswa', false);

    // Akses Buku Induk & Leger -> 200
    $transcriptsResponse = $this->actingAs($bkUser)->get(route('rapor_kurnas.transcripts'));
    $transcriptsResponse->assertStatus(200);
    $transcriptsResponse->assertSee('Buku Induk', false);
});

test('sync from master data courses memetakan guru pengampu resmi tanpa error missing teacher_id', function () {
    $response = $this->actingAs($this->user)->post(route('rapor_kurnas.references.sync_master'), [
        'target' => 'courses',
    ]);

    $response->assertSessionHasNoErrors();
    $response->assertRedirect();
    $response->assertSessionHas('success');

    $courses = CourseClass::all();
    expect($courses->count())->toBeGreaterThan(0);
    foreach ($courses as $c) {
        expect($c->teacher_id)->not->toBeNull();
    }
});

test('reset and sync kbm membersihkan mapping lama dan membuat mapping resmi baru', function () {
    $class = SchoolClass::firstOrCreate([
        'name' => 'X Merdeka 1',
        'grade' => 'X',
    ]);
    $subject = Subject::firstOrCreate([
        'name' => 'Fisika',
        'code' => 'FIS-SMA',
        'group' => 'Mata Pelajaran',
    ]);
    $teacher = Teacher::firstOrCreate([
        'name' => 'Guru Dummy',
        'gender' => 'L',
    ]);

    CourseClass::create([
        'class_id' => $class->id,
        'subject_id' => $subject->id,
        'teacher_id' => $teacher->id,
        'academic_year_id' => $this->academicYear->id,
        'is_active' => true,
    ]);

    $response = $this->actingAs($this->user)->post(route('rapor_kurnas.references.reset_and_sync_kbm'));

    $response->assertSessionHasNoErrors();
    $response->assertRedirect();
    $response->assertSessionHas('success');

    expect(CourseClass::count())->toBeGreaterThan(0);
});

test('course class boots fallback teacher_id if missing on create', function () {
    $class = SchoolClass::firstOrCreate([
        'name' => 'X Merdeka 1',
        'grade' => 'X',
    ]);
    $subject = Subject::firstOrCreate([
        'name' => 'Fisika',
        'code' => 'FIS-SMA',
        'group' => 'Mata Pelajaran',
    ]);
    $teacher = Teacher::firstOrCreate([
        'name' => 'Guru Pengampu Fallback',
        'gender' => 'L',
        'is_active' => true,
    ]);

    $course = CourseClass::create([
        'class_id' => $class->id,
        'subject_id' => $subject->id,
        'academic_year_id' => $this->academicYear->id,
        'is_active' => true,
    ]);

    expect($course->teacher_id)->not->toBeNull();
    expect($course->teacher_id)->toBe(Teacher::where('is_active', true)->first()->id);
});

test('kokurikuler 2025 menyimpan 8 dimensi subdimensi fase otomatis dan dapat dicetak', function () {
    $class = SchoolClass::create([
        'name' => 'XI Merdeka 2',
        'grade' => 'XI',
        'academic_year_id' => $this->academicYear->id,
        'is_active' => true,
    ]);

    $student = Student::create([
        'name' => 'Nadia Kusuma',
        'nisn' => '0077112233',
        'nis' => '242511002',
        'gender' => 'P',
        'class_id' => $class->id,
        'academic_year_id' => $this->academicYear->id,
        'is_active' => true,
    ]);

    $dim1 = 'Keimanan dan Ketakwaan terhadap Tuhan Yang Maha Esa';
    $dim2 = 'Kemandirian';

    $storeProjectResp = $this->actingAs($this->user)->post(route('rapor_kurnas.cocurricular.store_project'), [
        'grade' => 'XI',
        'school_class_id' => $class->id,
        'group_name' => 'Kelompok XI Merdeka 2',
        'theme' => 'Program Unggulan Keagamaan',
        'title' => 'Pembiasaan Akhlak & Ibadah Harian',
        'description' => 'Pembinaan karakter religius dan kemandirian siswa.',
        'final_goal' => 'Peserta didik membiasakan ibadah rutin dan sikap tanggung jawab sosial.',
        'target_dimensions' => [$dim1, $dim2],
        'dimension_subdimensions' => [
            $dim1 => ['Hubungan dengan Tuhan Yang Maha Esa'],
            $dim2 => ['Bertanggung Jawab'],
        ],
    ]);

    $storeProjectResp->assertRedirect();
    $storeProjectResp->assertSessionHasNoErrors();

    $project = KurnasCocurricularProject::where('title', 'Pembiasaan Akhlak & Ibadah Harian')->first();
    expect($project)->not->toBeNull();
    expect($project->fase)->toBe('F');
    expect($project->group_name)->toBe('Kelompok XI Merdeka 2');
    expect($project->dimension_subdimensions[$dim1])->toContain('Hubungan dengan Tuhan Yang Maha Esa');

    $storeScoreResp = $this->actingAs($this->user)->post(route('rapor_kurnas.cocurricular.store_scores', $project->id), [
        'scores' => [
            [
                'student_id' => $student->id,
                'dimensions' => [
                    $dim1 => 'SAB',
                    $dim2 => 'BSH',
                ],
                'subdimensions' => [
                    $dim1 => ['Hubungan dengan Tuhan Yang Maha Esa' => 'SAB'],
                    $dim2 => ['Bertanggung Jawab' => 'BSH'],
                ],
                'process_notes' => 'Sangat konsisten dalam pembiasaan ibadah dan tanggung jawab.',
            ],
        ],
    ]);

    $storeScoreResp->assertRedirect();
    $score = KurnasCocurricularScore::where('project_id', $project->id)->where('student_id', $student->id)->first();
    expect($score)->not->toBeNull();
    expect($score->subdimension_scores[$dim1]['Hubungan dengan Tuhan Yang Maha Esa'])->toBe('SAB');
    expect($score->summary_predicate)->toBe('Sangat Berkembang');

    $printResp = $this->actingAs($this->user)->get(route('rapor_kurnas.print_cocurricular', $student->id));
    $printResp->assertStatus(200);
    $printResp->assertSee('LAPORAN HASIL CAPAIAN KOKURIKULER', false);
    $printResp->assertSee('Program Unggulan Keagamaan', false);
    $printResp->assertSee('Tujuan Akhir:', false);
    $printResp->assertSee('Hubungan dengan Tuhan Yang Maha Esa', false);
});

test('sinkronisasi tp dari lms dan penyimpanan nilai menghasilkan format deskripsi resmi erapor 2025', function () {
    $subject = Subject::firstOrCreate(
        ['code' => 'INF-SMA'],
        ['name' => 'Informatika', 'group' => 'Umum', 'kkm' => 75, 'is_active' => true]
    );

    $class = SchoolClass::create([
        'name' => 'X Merdeka 2',
        'grade' => 'X',
        'academic_year_id' => $this->academicYear->id,
        'is_active' => true,
    ]);

    $teacher = Teacher::create([
        'user_id' => $this->user->id,
        'name' => 'Guru Informatika',
        'gender' => 'L',
        'is_active' => true,
    ]);

    $course = CourseClass::create([
        'class_id' => $class->id,
        'subject_id' => $subject->id,
        'teacher_id' => $teacher->id,
        'academic_year_id' => $this->academicYear->id,
        'kktp' => 75,
        'is_active' => true,
    ]);

    $student = Student::create([
        'name' => 'Bagas Pratama',
        'nisn' => '0088112233',
        'nis' => '242510881',
        'gender' => 'L',
        'class_id' => $class->id,
        'academic_year_id' => $this->academicYear->id,
        'is_active' => true,
    ]);

    $outcome = LearningOutcome::create([
        'subject_id' => $subject->id,
        'phase' => 'E',
        'grade_level' => 'X',
        'code' => 'CP-INF-01',
        'element' => 'Algoritma Pemrograman',
        'description' => 'Memahami konsep dasar algoritma',
        'created_by' => $this->user->id,
        'is_active' => true,
    ]);

    LearningObjective::create([
        'learning_outcome_id' => $outcome->id,
        'subject_id' => $subject->id,
        'teacher_id' => $teacher->id,
        'tp_code' => 'TP-INF-1',
        'title' => 'Struktur Algoritma',
        'description' => 'Peserta didik mampu menganalisis struktur algoritma percabangan',
        'target_semester' => '1',
        'is_active' => true,
    ]);

    LearningObjective::create([
        'learning_outcome_id' => $outcome->id,
        'subject_id' => $subject->id,
        'teacher_id' => $teacher->id,
        'tp_code' => 'TP-INF-2',
        'title' => 'Perulangan',
        'description' => 'Peserta didik dapat merancang program perulangan efisien',
        'target_semester' => '1',
        'is_active' => true,
    ]);

    $syncResp = $this->actingAs($this->user)->post(route('rapor_kurnas.learning_goals.sync_from_lms'), [
        'subject_id' => $subject->id,
        'grade' => 'X',
        'semester' => '1',
    ]);

    $syncResp->assertRedirect();
    $tp1 = KurnasLearningGoal::where('subject_id', $subject->id)->where('code', 'TP-INF-1')->first();
    $tp2 = KurnasLearningGoal::where('subject_id', $subject->id)->where('code', 'TP-INF-2')->first();

    expect($tp1)->not->toBeNull();
    expect($tp2)->not->toBeNull();
    expect($tp1->description)->toBe('menganalisis struktur algoritma percabangan');
    expect($tp2->description)->toBe('merancang program perulangan efisien');

    $scoreResp = $this->actingAs($this->user)->post(route('rapor_kurnas.scores.store'), [
        'course_class_id' => $course->id,
        'scores' => [
            [
                'student_id' => $student->id,
                'score' => 88,
                'optimal_tp' => [$tp1->id],
                'improvement_tp' => [$tp2->id],
            ],
        ],
    ]);

    $scoreResp->assertRedirect();
    $savedScore = KurnasCourseScore::where('course_class_id', $course->id)->where('student_id', $student->id)->first();
    expect($savedScore)->not->toBeNull();
    expect($savedScore->full_description)->toContain('Mencapai Kompetensi dengan sangat baik dalam hal menganalisis struktur algoritma percabangan.');
    expect($savedScore->full_description)->toContain('Perlu peningkatan dalam hal merancang program perulangan efisien.');

    $monResp = $this->actingAs($this->user)->get(route('rapor_kurnas.monitoring'));
    $monResp->assertStatus(200);
    $monResp->assertSee('Statistik Nilai Rapor', false);
    $monResp->assertSee('Nilai Tertinggi', false);

    $growthResp = $this->actingAs($this->user)->get(route('rapor_kurnas.growth', ['class_id' => $class->id, 'student_id' => $student->id]));
    $growthResp->assertStatus(200);
    $growthResp->assertSee('Cek Deskripsi', false);
});

test('pengaturan cetak struktur mapel titimangsa parsial referensi master skL dan ekspor leger csv berjalan lengkap', function () {
    $identity = SchoolIdentity::current();
    $subject = Subject::firstOrCreate(
        ['code' => 'MAT-SMA'],
        ['name' => 'Matematika', 'group' => 'Umum', 'kkm' => 75, 'is_active' => true]
    );

    // 1. Sinkronkan mapel master & update short_name + is_transcript
    $this->actingAs($this->user)->post(route('rapor_kurnas.references.sync_subjects'))
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $subjectGroup = KurnasSubjectGroup::where('subject_id', $subject->id)->first();
    expect($subjectGroup)->not->toBeNull();

    $this->actingAs($this->user)->post(route('rapor_kurnas.settings.update_groups'), [
        'mappings' => [
            [
                'id' => $subjectGroup->id,
                'group_type' => 'A',
                'order_number' => 1,
                'display_name' => 'Matematika Wajib',
                'short_name' => 'MTK',
                'is_transcript' => '1',
                'is_active' => '1',
            ],
        ],
    ])->assertRedirect()->assertSessionHasNoErrors();

    expect($subjectGroup->fresh()->short_name)->toBe('MTK');
    expect($subjectGroup->fresh()->is_transcript)->toBeTrue();

    // 2. Update setting hasil cetak penuh & titimangsa parsial
    $this->actingAs($this->user)->post(route('rapor_kurnas.settings.update'), [
        'academic_year_id' => $this->academicYear->id,
        'semester' => '1',
        'report_date' => '2026-12-19',
        'report_place' => 'Sukabumi',
        'headmaster_name' => 'Dr. H. Jajang Sutisna, M.Pd.',
        'print_paper_size' => 'F4',
        'print_margin_top' => 20,
        'cocurricular_mode' => 'kokurikuler_2025',
        'skl_number_prefix' => '421.3/SKL/SMAN1L/',
    ])->assertRedirect()->assertSessionHasNoErrors();

    expect($this->setting->fresh()->print_paper_size)->toBe('F4');
    expect($this->setting->fresh()->print_margin_top)->toBe(20);

    $this->actingAs($this->user)->post(route('rapor_kurnas.settings.update'), [
        '_partial_titimangsa' => '1',
        'report_place' => 'Lengkong',
        'report_date' => '2026-12-20',
    ])->assertRedirect()->assertSessionHasNoErrors();

    expect($this->setting->fresh()->report_place)->toBe('Lengkong');
    expect($this->setting->fresh()->print_paper_size)->toBe('F4');

    // 3. Update kepala sekolah & sekolah dari referensi
    $this->actingAs($this->user)->post(route('rapor_kurnas.references.update_headmaster'), [
        'name' => 'SMA NEGERI 1 LENGKONG',
        'npsn' => '20202255',
        'city' => 'Kabupaten Sukabumi',
        'province' => 'Jawa Barat',
        'headmaster_name' => 'H. Jajang Sutisna, M.Pd.',
        'headmaster_nip' => '196805141994121001',
    ])->assertRedirect()->assertSessionHasNoErrors();

    expect(SchoolIdentity::current()->npsn)->toBe('20202255');

    // 4. Pelengkap siswa + Export Leger CSV + Cetak SKL
    $class = SchoolClass::create([
        'name' => 'XII IPA 1',
        'grade' => 'XII',
        'academic_year_id' => $this->academicYear->id,
        'is_active' => true,
    ]);
    $teacher = Teacher::create([
        'name' => 'Wali Kelas XII',
        'gender' => 'P',
        'is_active' => true,
    ]);
    $course = CourseClass::create([
        'class_id' => $class->id,
        'subject_id' => $subject->id,
        'teacher_id' => $teacher->id,
        'academic_year_id' => $this->academicYear->id,
        'is_active' => true,
    ]);
    $student = Student::create([
        'name' => 'Siti Aminah',
        'nisn' => '0061239876',
        'nis' => '232412001',
        'gender' => 'P',
        'class_id' => $class->id,
        'academic_year_id' => $this->academicYear->id,
        'is_active' => true,
    ]);

    KurnasCourseScore::create([
        'academic_year_id' => $this->academicYear->id,
        'semester' => '1',
        'course_class_id' => $course->id,
        'student_id' => $student->id,
        'score' => 91,
    ]);

    $this->actingAs($this->user)->post(route('rapor_kurnas.references.update_student_complement', $student->id), [
        'admission_date' => '2023-07-17',
        'admission_class' => 'X',
        'living_with' => 'Anak Kandung',
        'child_order' => 2,
        'father_name' => 'Ahmad Ayah',
        'father_occupation' => 'Wiraswasta',
        'mother_name' => 'Siti Ibu',
        'guardian_name' => 'Budi Wali',
        'guardian_phone' => '08123456789',
    ])->assertRedirect()->assertSessionHasNoErrors();

    expect($student->fresh()->admission_class)->toBe('X');
    expect($student->fresh()->child_order)->toBe(2);
    expect(ParentGuardian::where('student_id', $student->id)->where('relation_type', 'AYAH')->first()?->occupation)->toBe('Wiraswasta');
    expect(ParentGuardian::where('student_id', $student->id)->where('relation_type', 'WALI')->first()?->name)->toBe('Budi Wali');

    $csvResp = $this->actingAs($this->user)->get(route('rapor_kurnas.print_leger.export', $class->id));
    $csvResp->assertStatus(200);
    $csvContent = $csvResp->streamedContent();
    expect($csvContent)->toContain('MTK');
    expect($csvContent)->toContain('Siti Aminah');
    expect($csvContent)->toContain('91');

    KurnasTranscript::create([
        'student_id' => $student->id,
        'skl_number' => '421.3/SKL/SMAN1L/2026/001',
        'status_graduation' => 'LULUS',
    ]);

    $sklResp = $this->actingAs($this->user)->get(route('rapor_kurnas.print_skl', $student->id));
    $sklResp->assertStatus(200);
    $sklResp->assertSee('SURAT KETERANGAN LULUS', false);
    $sklResp->assertSee('421.3/SKL/SMAN1L/2026/001', false);
    $sklResp->assertSee('SITI AMINAH', false);
    $sklResp->assertSee('Matematika Wajib', false);
});

test('keamanan akses lintas siswa orang tua tanpa tautan dan kunci periode rapor berlaku ketat', function () {
    $class = SchoolClass::create([
        'name' => 'X Merdeka 3',
        'grade' => 'X',
        'academic_year_id' => $this->academicYear->id,
        'is_active' => true,
    ]);

    $studentUser1 = User::factory()->create(['role' => 'siswa', 'is_active' => true]);
    $student1 = Student::create([
        'user_id' => $studentUser1->id,
        'name' => 'Siswa Satu',
        'nisn' => '0051110001',
        'nis' => '242510111',
        'gender' => 'L',
        'class_id' => $class->id,
        'academic_year_id' => $this->academicYear->id,
        'is_active' => true,
    ]);

    $student2 = Student::create([
        'name' => 'Siswa Rahasia Dua',
        'nisn' => '0051110002',
        'nis' => '242510112',
        'gender' => 'P',
        'class_id' => $class->id,
        'academic_year_id' => $this->academicYear->id,
        'is_active' => true,
    ]);

    // Siswa 1 tidak bisa akses endpoint admin/guru maupun cetak rapor/SKL milik Siswa 2
    $this->actingAs($studentUser1)->post(route('rapor_kurnas.cocurricular.store_project'), [])->assertStatus(403);
    $this->actingAs($studentUser1)->get(route('rapor_kurnas.diploma.template'))->assertStatus(403);
    $this->actingAs($studentUser1)->post(route('rapor_kurnas.growth.update_snbp', $student2->id), [])->assertStatus(403);
    $this->actingAs($studentUser1)->get(route('rapor_kurnas.print_academic', $student2->id))->assertStatus(403);
    $this->actingAs($studentUser1)->get(route('rapor_kurnas.print_skl', $student2->id))->assertStatus(403);

    // Siswa 1 boleh mencetak rapor miliknya sendiri
    $this->actingAs($studentUser1)->get(route('rapor_kurnas.print_academic', $student1->id))->assertStatus(200);

    // Orang tua tanpa tautan siswa tidak boleh bocor melihat data siswa lain saat rapor dipublikasikan
    $this->setting->update(['is_published_to_students' => true]);
    $unlinkedParent = User::factory()->create(['role' => 'orang_tua', 'is_active' => true]);
    $myReportResp = $this->actingAs($unlinkedParent)->get(route('rapor_kurnas.my_report'));
    $myReportResp->assertStatus(200);
    $myReportResp->assertSee('Data profil peserta didik tidak terhubung', false);
    $myReportResp->assertDontSee('Siswa Satu', false);

    // Penguncian periode rapor memblokir wali kelas menyimpan perubahan
    $walasUser = User::factory()->create(['role' => 'guru', 'is_active' => true]);
    $walasTeacher = Teacher::create([
        'user_id' => $walasUser->id,
        'name' => 'Walas Terkunci',
        'gender' => 'L',
        'is_active' => true,
    ]);
    $class->update(['homeroom_teacher_id' => $walasTeacher->id]);

    $this->setting->update(['is_locked' => true]);
    $lockedResp = $this->actingAs($walasUser)->post(route('rapor_kurnas.homeroom.store', $class->id), [
        'records' => [
            ['student_id' => $student1->id, 'note' => 'Percobaan saat terkunci'],
        ],
    ]);
    $lockedResp->assertRedirect();
    $lockedResp->assertSessionHas('error');
    expect(KurnasHomeroomRecord::where('student_id', $student1->id)->first())->toBeNull();
});

test('semua tab data referensi dan halaman menu rapor kurnas merender dengan status 200 tanpa parse error', function () {
    $class = SchoolClass::create([
        'name' => 'X Merdeka 4',
        'grade' => 'X',
        'academic_year_id' => $this->academicYear->id,
        'is_active' => true,
    ]);
    Student::create([
        'name' => 'Siswa Referensi Uji',
        'nisn' => '0059990001',
        'nis' => '242599001',
        'gender' => 'L',
        'class_id' => $class->id,
        'academic_year_id' => $this->academicYear->id,
        'is_active' => true,
    ]);

    $tabs = ['sekolah', 'guru', 'siswa', 'kelas', 'mapel', 'pembelajaran', 'ekskul', 'kelompok', 'mapping', 'fotosiswa', 'titimangsa', 'logottd'];
    foreach ($tabs as $tab) {
        $resp = $this->actingAs($this->user)->get(route('rapor_kurnas.references', ['tab' => $tab]));
        $resp->assertStatus(200);
        $resp->assertSee('Rapor &amp; Nilai', false);
        $resp->assertSee('Referensi &amp; Admin', false);
    }

    $pages = [
        route('rapor_kurnas.index'),
        route('rapor_kurnas.learning_goals'),
        route('rapor_kurnas.scores'),
        route('rapor_kurnas.cocurricular'),
        route('rapor_kurnas.extracurriculars'),
        route('rapor_kurnas.homeroom'),
        route('rapor_kurnas.print_hub'),
        route('rapor_kurnas.monitoring'),
        route('rapor_kurnas.growth'),
        route('rapor_kurnas.users'),
        route('rapor_kurnas.settings'),
        route('rapor_kurnas.backup_restore'),
    ];

    foreach ($pages as $url) {
        $this->actingAs($this->user)->get($url)->assertStatus(200);
    }
});

test('paritas e-rapor sma 2025.1: tema kokurikuler, sampul, 17 butir pelengkap, kokurikuler terintegrasi, us skl dan transkrip rapor', function () {
    $class = SchoolClass::create([
        'name' => 'XII Merdeka 1',
        'grade' => 'XII',
        'academic_year_id' => $this->academicYear->id,
        'is_active' => true,
    ]);

    $teacher = Teacher::create([
        'name' => 'Budi Santoso, M.Pd.',
        'nip' => '198201012010011002',
        'gender' => 'L',
        'is_active' => true,
    ]);
    $class->update(['homeroom_teacher_id' => $teacher->id]);

    $subject = Subject::create([
        'name' => 'Fisika',
        'code' => 'FIS',
        'is_active' => true,
    ]);

    KurnasSubjectGroup::create([
        'subject_id' => $subject->id,
        'group_type' => 'B',
        'order_number' => 1,
        'is_transcript' => true,
        'is_active' => true,
    ]);

    $courseClass = CourseClass::create([
        'subject_id' => $subject->id,
        'class_id' => $class->id,
        'teacher_id' => $teacher->id,
        'academic_year_id' => $this->academicYear->id,
        'is_active' => true,
    ]);

    $student = Student::create([
        'name' => 'Ahmad Fauzan',
        'nisn' => '0061234567',
        'nis' => '232410099',
        'gender' => 'L',
        'birth_place' => 'Sukabumi',
        'birth_date' => '2007-08-17',
        'religion' => 'Islam',
        'address' => 'Jl. Raya Lengkong No. 10',
        'school_origin' => 'SMPN 1 Lengkong',
        'class_id' => $class->id,
        'academic_year_id' => $this->academicYear->id,
        'is_active' => true,
    ]);

    KurnasCourseScore::create([
        'student_id' => $student->id,
        'course_class_id' => $courseClass->id,
        'semester' => '1',
        'score' => 91,
        'full_description' => 'Menunjukkan penguasaan yang sangat baik dalam menganalisis hukum Newton.',
    ]);

    // 1. Kelola Daftar Tema Kokurikuler
    $themeResp = $this->actingAs($this->user)->post(route('rapor_kurnas.cocurricular.themes.store'), [
        'themes' => [
            ['name' => 'Kesehatan Jasmani dan Mental', 'active' => '1'],
            ['name' => 'Kewirausahaan Sosial', 'active' => '0'],
        ],
    ]);
    $themeResp->assertRedirect();
    expect($this->setting->fresh()->cocurricular_themes)->toHaveCount(2);

    $project = KurnasCocurricularProject::create([
        'theme' => 'Kesehatan Jasmani dan Mental',
        'title' => 'Senam Pagi & Gizi Seimbang',
        'description' => 'Pembiasaan pola hidup sehat warga sekolah.',
        'final_goal' => 'Peserta didik membiasakan gaya hidup sehat dan bugar.',
        'grade' => 'XII',
        'school_class_id' => $class->id,
        'group_name' => 'Kelompok XII-1',
        'semester' => '1',
        'coordinator_teacher_id' => $teacher->id,
        'target_dimensions' => ['Kesehatan'],
        'dimension_subdimensions' => ['Kesehatan' => ['Hidup bersih dan sehat']],
    ]);

    KurnasCocurricularScore::create([
        'student_id' => $student->id,
        'project_id' => $project->id,
        'dimension_scores' => ['Kesehatan' => 'SAB'],
        'subdimension_scores' => ['Kesehatan' => ['Hidup bersih dan sehat' => 'SAB']],
        'process_notes' => 'Sangat konsisten mengikuti senam kebugaran.',
    ]);

    // 2. Dashboard 20-step checklist tampil utuh
    $dashResp = $this->actingAs($this->user)->get(route('rapor_kurnas.index'));
    $dashResp->assertStatus(200);
    $dashResp->assertSee('Status Kerja Administrator', false);

    // 3. Cek Sampul, Identitas 17 Butir, Rapor Terintegrasi Kokurikuler PPA 2025, Paket Lengkap, Transkrip Rapor
    $coverResp = $this->actingAs($this->user)->get(route('rapor_kurnas.print_cover', $student->id));
    $coverResp->assertStatus(200);
    $coverResp->assertSee('SEKOLAH MENENGAH ATAS', false);
    $coverResp->assertSee('KEMENTERIAN PENDIDIKAN DASAR DAN MENENGAH', false);
    $coverResp->assertSee('Ahmad Fauzan', false);

    $identityResp = $this->actingAs($this->user)->get(route('rapor_kurnas.print_identity', $student->id));
    $identityResp->assertStatus(200);
    $identityResp->assertSee('IDENTITAS SEKOLAH', false);
    $identityResp->assertSee('KETERANGAN TENTANG DIRI PESERTA DIDIK', false);
    $identityResp->assertSee('17. Pekerjaan Wali Peserta Didik', false);

    $academicResp = $this->actingAs($this->user)->get(route('rapor_kurnas.print_academic', $student->id));
    $academicResp->assertStatus(200);
    $academicResp->assertSee('B. Kokurikuler', false);
    $academicResp->assertSee('Senam Pagi &amp; Gizi Seimbang', false);
    $academicResp->assertSee('Mata Pelajaran Pilihan', false);
    $academicResp->assertSee('Tanggapan Orang Tua / Wali Murid', false);
    $academicResp->assertDontSee('Pramuka Wajib', false);

    $fullResp = $this->actingAs($this->user)->get(route('rapor_kurnas.print_full', $student->id));
    $fullResp->assertStatus(200);
    $fullResp->assertSee('KETERANGAN PINDAH SEKOLAH', false);
    $fullResp->assertSee('MASUK', false);

    $trRaporResp = $this->actingAs($this->user)->get(route('rapor_kurnas.print_transcript_rapor', $student->id));
    $trRaporResp->assertStatus(200);
    $trRaporResp->assertSee('TRANSKRIP NILAI RAPOR PESERTA DIDIK', false);
    $trRaporResp->assertSee('Fisika', false);

    // 4. Input Nilai US Ijazah & Setting Template SKL + Print SKL
    $usResp = $this->actingAs($this->user)->post(route('rapor_kurnas.diploma.store_exam_scores'), [
        'subject_id' => $subject->id,
        'scores' => [
            ['student_id' => $student->id, 'exam_score' => 89],
        ],
    ]);
    $usResp->assertRedirect();

    $sklSettingResp = $this->actingAs($this->user)->post(route('rapor_kurnas.settings.update_skl_template'), [
        'skl_announcement_number' => '400.3/999/SMAN1L/2026',
        'skl_score_column_title' => 'Nilai Akhir US',
        'skl_score_decimals' => 1,
        'skl_average_decimals' => 2,
        'skl_student_name_format' => 'upper',
        'skl_kop_percentage' => 100,
        'skl_show_average_row' => 1,
        'skl_show_photo' => 1,
        'skl_show_curriculum_col' => 0,
    ]);
    $sklSettingResp->assertRedirect();

    $sklResp = $this->actingAs($this->user)->get(route('rapor_kurnas.print_skl', $student->id));
    $sklResp->assertStatus(200);
    $sklResp->assertSee('400.3/999/SMAN1L/2026', false);
    $sklResp->assertSee('Nilai Akhir US', false);
    $sklResp->assertSee('89,0', false);
    $sklResp->assertSee('AHMAD FAUZAN', false);

    // 5. Unduh CSV Pelengkap Siswa & Upload Foto Siswa / Logo TTD
    $tplResp = $this->actingAs($this->user)->get(route('rapor_kurnas.references.student_complement.template', ['class_id' => $class->id]));
    $tplResp->assertStatus(200);

    Storage::fake('public');
    $fakeImg = UploadedFile::fake()->image('ttd.png', 200, 120);
    $uploadResp = $this->actingAs($this->user)->post(route('rapor_kurnas.references.upload_logo_ttd'), [
        'asset_type' => 'teacher_signature',
        'teacher_id' => $teacher->id,
        'file' => $fakeImg,
    ]);
    $uploadResp->assertRedirect();
    expect($teacher->fresh()->signature_path)->not->toBeNull();
});

test('halaman nilai guru menampilkan opsi format dan impor excel tanpa impor csv', function () {
    $class = SchoolClass::firstOrCreate(
        ['name' => 'X-Excel-UI'],
        ['grade' => 'X', 'academic_year_id' => $this->academicYear->id]
    );
    $subject = Subject::firstOrCreate(
        ['code' => 'BIN-X-UI'],
        ['name' => 'Bahasa Indonesia UI', 'grade' => 'X', 'group' => 'A', 'kkm' => 75, 'color' => 'indigo', 'icon' => 'book', 'is_active' => true]
    );
    $teacher = Teacher::firstOrCreate(
        ['name' => 'Guru Excel UI'],
        ['nip' => '198001012005011009']
    );
    $courseClass = CourseClass::firstOrCreate(
        ['subject_id' => $subject->id, 'class_id' => $class->id],
        ['teacher_id' => $teacher->id, 'academic_year_id' => $this->academicYear->id, 'is_active' => true]
    );

    $response = $this->actingAs($this->user)->get(route('rapor_kurnas.scores', ['course_class_id' => $courseClass->id]));

    $response->assertOk()
        ->assertSee('Format Excel (.xlsx)', false)
        ->assertSee('Import Excel', false)
        ->assertSee('Import Nilai Guru dari File Excel', false)
        ->assertSee('name="excel_file"', false)
        ->assertDontSee('Format CSV', false)
        ->assertDontSee('Import CSV', false);
});

test('guru dapat mengunduh template excel xlsx asli dan mengimpor kembali file excel tersebut', function () {
    $class = SchoolClass::firstOrCreate(
        ['name' => 'XI-Excel-Tpl'],
        ['grade' => 'XI', 'academic_year_id' => $this->academicYear->id]
    );
    $subject = Subject::firstOrCreate(
        ['code' => 'KIM-XI-TPL'],
        ['name' => 'Kimia Lanjut', 'grade' => 'XI', 'group' => 'A', 'kkm' => 75, 'color' => 'emerald', 'icon' => 'flask', 'is_active' => true]
    );
    $teacherUser = User::factory()->create(['role' => 'teacher', 'roles' => ['teacher']]);
    $teacher = Teacher::create([
        'user_id' => $teacherUser->id,
        'name' => 'Drs. Kimiawati',
        'nip' => '197902022006042001',
        'is_active' => true,
    ]);
    $courseClass = CourseClass::create([
        'subject_id' => $subject->id,
        'class_id' => $class->id,
        'teacher_id' => $teacher->id,
        'academic_year_id' => $this->academicYear->id,
        'kktp' => 75,
        'is_active' => true,
    ]);
    $student = Student::create([
        'name' => 'Nasyhra & Co',
        'nisn' => '0085450382',
        'nis' => '242510099',
        'gender' => 'P',
        'class_id' => $class->id,
        'academic_year_id' => $this->academicYear->id,
        'is_active' => true,
    ]);
    KurnasLearningGoal::create([
        'subject_id' => $subject->id,
        'fase' => 'F',
        'grade' => 'XI',
        'semester' => '1',
        'code' => 'TP 1',
        'description' => 'menganalisis konsep stoikiometri larutan secara akurat',
        'is_active' => true,
    ]);

    $downloadResponse = $this->actingAs($teacherUser)->get(route('rapor_kurnas.scores.template', $courseClass->id));

    $downloadResponse->assertOk()
        ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

    $disposition = (string) $downloadResponse->headers->get('Content-Disposition');
    expect($disposition)->toContain('.xlsx');

    $xlsxBytes = $downloadResponse->streamedContent();
    expect(substr($xlsxBytes, 0, 2))->toBe('PK');

    // Modifikasi isi XML sheet1 pada workbook template (simulasi guru mengisi nilai di Excel lalu menyimpan)
    $tmpXlsx = tempnam(sys_get_temp_dir(), 'test_tpl_').'.xlsx';
    file_put_contents($tmpXlsx, $xlsxBytes);

    $zip = new ZipArchive;
    expect($zip->open($tmpXlsx))->toBeTrue();
    expect($zip->locateName('xl/workbook.xml'))->not->toBeFalse();
    expect($zip->locateName('xl/styles.xml'))->not->toBeFalse();
    expect($zip->locateName('xl/sharedStrings.xml'))->not->toBeFalse();
    expect($zip->locateName('xl/worksheets/sheet2.xml'))->not->toBeFalse();

    $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
    $sharedXml = $zip->getFromName('xl/sharedStrings.xml');
    expect($sharedXml)->toContain('0085450382')
        ->toContain('Nasyhra &amp; Co')
        ->toContain('NILAI_AKHIR_RAPOR')
        ->not->toContain('NILAI_PTS_STS');

    $sheetXml = str_replace('<c r="E7" s="8"/>', '<c r="E7" s="8"><v>91.5</v></c>', $sheetXml);
    $zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);
    $zip->close();

    $uploaded = new UploadedFile($tmpXlsx, 'Format_Nilai_Kimia_Lanjut.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

    $importResponse = $this->actingAs($teacherUser)->post(route('rapor_kurnas.scores.import', $courseClass->id), [
        'excel_file' => $uploaded,
        'auto_generate_description' => '1',
    ]);

    @unlink($tmpXlsx);

    $importResponse->assertRedirect()
        ->assertSessionHasNoErrors()
        ->assertSessionMissing('error')
        ->assertSessionHas('success');

    $saved = KurnasCourseScore::where('course_class_id', $courseClass->id)
        ->where('student_id', $student->id)
        ->first();

    expect($saved)->not->toBeNull();
    expect((float) $saved->score)->toBe(91.5);
    expect($saved->full_description)->toContain('menganalisis konsep stoikiometri larutan secara akurat');
});

test('guru dapat mengimpor file excel jadi buatan guru dan format xls buku nilai lms serta menolak kelas lain', function () {
    $classA = SchoolClass::firstOrCreate(
        ['name' => 'XII-Excel-A'],
        ['grade' => 'XII', 'academic_year_id' => $this->academicYear->id]
    );
    $classB = SchoolClass::firstOrCreate(
        ['name' => 'XII-Excel-B'],
        ['grade' => 'XII', 'academic_year_id' => $this->academicYear->id]
    );
    $subject = Subject::firstOrCreate(
        ['code' => 'EKO-XII-XLS'],
        ['name' => 'Ekonomi', 'grade' => 'XII', 'group' => 'B', 'kkm' => 75, 'color' => 'blue', 'icon' => 'chart', 'is_active' => true]
    );
    $ownerUser = User::factory()->create(['role' => 'teacher', 'roles' => ['teacher']]);
    $ownerTeacher = Teacher::create(['user_id' => $ownerUser->id, 'name' => 'Guru Pemilik', 'is_active' => true]);
    $otherUser = User::factory()->create(['role' => 'teacher', 'roles' => ['teacher']]);
    Teacher::create(['user_id' => $otherUser->id, 'name' => 'Guru Lain', 'is_active' => true]);

    $courseClass = CourseClass::create([
        'subject_id' => $subject->id,
        'class_id' => $classA->id,
        'teacher_id' => $ownerTeacher->id,
        'academic_year_id' => $this->academicYear->id,
        'kktp' => 75,
        'is_active' => true,
    ]);

    $s1 = Student::create([
        'name' => 'Rafi Pratama',
        'nisn' => '0076543210',
        'nis' => '242510701',
        'gender' => 'L',
        'class_id' => $classA->id,
        'academic_year_id' => $this->academicYear->id,
        'is_active' => true,
    ]);
    $s2 = Student::create([
        'name' => 'Siti Marlina',
        'nisn' => '0076543211',
        'nis' => '242510702',
        'gender' => 'P',
        'class_id' => $classA->id,
        'academic_year_id' => $this->academicYear->id,
        'is_active' => true,
    ]);
    $outsider = Student::create([
        'name' => 'Siswa Kelas Lain',
        'nisn' => '0079999999',
        'nis' => '242510999',
        'gender' => 'L',
        'class_id' => $classB->id,
        'academic_year_id' => $this->academicYear->id,
        'is_active' => true,
    ]);

    // 1. Otorisasi: guru non-pengampu dilarang akses
    $this->actingAs($otherUser)->get(route('rapor_kurnas.scores.template', $courseClass->id))->assertForbidden();

    // 2. Buat file .xlsx custom (kop judul 3 baris, header row 4, NISN tanpa 0 depan, formula cached <v>, desimal koma "87,5", nama siswa & ID kelas lain)
    $customXlsx = tempnam(sys_get_temp_dir(), 'custom_').'.xlsx';
    $z = new ZipArchive;
    $z->open($customXlsx, ZipArchive::OVERWRITE | ZipArchive::CREATE);
    $z->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/></Types>');
    $z->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
    $z->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Daftar Nilai" sheetId="1" r:id="rId1"/></sheets></workbook>');
    $z->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/></Relationships>');
    $z->addFromString('xl/worksheets/sheet1.xml', '<?xml version="1.0" encoding="UTF-8"?>
<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
  <sheetData>
    <row r="1"><c r="A1" t="inlineStr"><is><t>DAFTAR NILAI GURU EKONOMI</t></is></c></row>
    <row r="2"><c r="A2" t="inlineStr"><is><t>KELAS XII-Excel-A</t></is></c></row>
    <row r="4">
      <c r="A4" t="inlineStr"><is><t>No</t></is></c>
      <c r="B4" t="inlineStr"><is><t>NISN</t></is></c>
      <c r="C4" t="inlineStr"><is><t>Nama Peserta Didik</t></is></c>
      <c r="D4" t="inlineStr"><is><t>Nilai</t></is></c>
      <c r="E4" t="inlineStr"><is><t>Catatan</t></is></c>
    </row>
    <row r="5">
      <c r="A5"><v>1</v></c>
      <c r="B5" t="inlineStr"><is><t>76543210</t></is></c>
      <c r="C5" t="inlineStr"><is><t>Rafi Pratama</t></is></c>
      <c r="D5"><f>AVERAGE(85,90)</f><v>87.5</v></c>
      <c r="E5" t="inlineStr"><is><t>Aktif berdiskusi ekonomi makro.</t></is></c>
    </row>
    <row r="6">
      <c r="A6"><v>2</v></c>
      <c r="B6" t="inlineStr"><is><t></t></is></c>
      <c r="C6" t="inlineStr"><is><t>Siti Marlina</t></is></c>
      <c r="D6" t="inlineStr"><is><t>89,25</t></is></c>
      <c r="E6" t="inlineStr"><is><t></t></is></c>
    </row>
    <row r="7">
      <c r="A7"><v>3</v></c>
      <c r="B7" t="inlineStr"><is><t>0079999999</t></is></c>
      <c r="C7" t="inlineStr"><is><t>Siswa Kelas Lain</t></is></c>
      <c r="D7"><v>99</v></c>
    </row>
  </sheetData>
</worksheet>');
    $z->close();

    $customUpload = new UploadedFile($customXlsx, 'nilai_jadi_guru.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
    $respCustom = $this->actingAs($ownerUser)->post(route('rapor_kurnas.scores.import', $courseClass->id), [
        'excel_file' => $customUpload,
        'import_target' => 'rapor',
    ]);
    @unlink($customXlsx);

    $respCustom->assertRedirect()
        ->assertSessionHasNoErrors()
        ->assertSessionMissing('error')
        ->assertSessionHas('success');
    expect((float) KurnasCourseScore::where('course_class_id', $courseClass->id)->where('student_id', $s1->id)->value('score'))->toBe(87.5);
    expect(KurnasCourseScore::where('course_class_id', $courseClass->id)->where('student_id', $s1->id)->value('full_description'))->toBe('Aktif berdiskusi ekonomi makro.');
    expect((float) KurnasCourseScore::where('course_class_id', $courseClass->id)->where('student_id', $s2->id)->value('score'))->toBe(89.25);
    expect(KurnasCourseScore::where('course_class_id', $courseClass->id)->where('student_id', $outsider->id)->exists())->toBeFalse();

    // 3. Uji impor file Excel LMS Buku_Nilai (.xls berbasis HTML table) ke Nilai Akhir Rapor tanpa menimpa Deskripsi yang sudah ada
    $lmsHtmlXls = tempnam(sys_get_temp_dir(), 'lms_').'.xls';
    file_put_contents($lmsHtmlXls, '<html xmlns:x="urn:schemas-microsoft-com:office:excel"><body>
        <table><tr><td colspan="5">BUKU REKAPITULASI NILAI</td></tr></table>
        <table class="excel-table">
            <thead><tr><th>No</th><th>NISN</th><th>Nama Lengkap Siswa</th><th>Nilai Akhir</th><th>Predikat</th></tr></thead>
            <tbody>
                <tr><td>1</td><td>0076543210</td><td>Rafi Pratama</td><td>84.5</td><td>B</td></tr>
                <tr><td>2</td><td>0076543211</td><td>Siti Marlina</td><td>90</td><td>A</td></tr>
            </tbody>
        </table>
        <table><tr><td colspan="5">Mengetahui, Kepala Sekolah</td></tr></table>
    </body></html>');

    $lmsUpload = new UploadedFile($lmsHtmlXls, 'Buku_Nilai_Ekonomi.xls', 'application/vnd.ms-excel', null, true);
    $respLms = $this->actingAs($ownerUser)->post(route('rapor_kurnas.scores.import', $courseClass->id), [
        'excel_file' => $lmsUpload,
    ]);
    @unlink($lmsHtmlXls);

    $respLms->assertRedirect()->assertSessionHas('success');
    $s1Updated = KurnasCourseScore::where('course_class_id', $courseClass->id)->where('student_id', $s1->id)->first();
    $s2Updated = KurnasCourseScore::where('course_class_id', $courseClass->id)->where('student_id', $s2->id)->first();
    expect((float) $s1Updated->score)->toBe(84.5);
    expect((float) $s2Updated->score)->toBe(90.0);
    expect($s1Updated->full_description)->toBe('Aktif berdiskusi ekonomi makro.');

    // 4. Uji penolakan file bukan Excel (mis. file gambar PNG)
    $badUpload = UploadedFile::fake()->image('bukan_excel.png');
    $badResp = $this->actingAs($ownerUser)->post(route('rapor_kurnas.scores.import', $courseClass->id), [
        'excel_file' => $badUpload,
    ]);
    $badResp->assertSessionHasErrors('excel_file');
});

test('impor nilai mendukung format xls spreadsheetml 2003 biff8 biner serta menghormati status kunci input', function () {
    $class = SchoolClass::firstOrCreate(
        ['name' => 'X-BIFF8-XML'],
        ['grade' => 'X', 'academic_year_id' => $this->academicYear->id]
    );
    $subject = Subject::firstOrCreate(
        ['code' => 'SEJ-X-XLS'],
        ['name' => 'Sejarah Indonesia', 'grade' => 'X', 'group' => 'A', 'kkm' => 75, 'color' => 'amber', 'icon' => 'landmark', 'is_active' => true]
    );
    $teacherUser = User::factory()->create(['role' => 'teacher', 'roles' => ['teacher']]);
    $teacher = Teacher::create(['user_id' => $teacherUser->id, 'name' => 'Guru Sejarah', 'is_active' => true]);
    $courseClass = CourseClass::create([
        'subject_id' => $subject->id,
        'class_id' => $class->id,
        'teacher_id' => $teacher->id,
        'academic_year_id' => $this->academicYear->id,
        'kktp' => 75,
        'is_active' => true,
    ]);
    $student = Student::create([
        'name' => 'Bima Sakti',
        'nisn' => '0081112223',
        'nis' => '242510888',
        'gender' => 'L',
        'class_id' => $class->id,
        'academic_year_id' => $this->academicYear->id,
        'is_active' => true,
    ]);

    // 1. Uji Excel 2003 XML Spreadsheet (.xls) dengan ss:Index sparse column
    $xmlXlsPath = tempnam(sys_get_temp_dir(), 'xmlxls_').'.xls';
    file_put_contents($xmlXlsPath, '<?xml version="1.0"?>
<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet" xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">
  <Worksheet ss:Name="Nilai">
    <Table>
      <Row><Cell><Data ss:Type="String">No</Data></Cell><Cell><Data ss:Type="String">Nama Siswa</Data></Cell><Cell ss:Index="4"><Data ss:Type="String">Nilai Akhir</Data></Cell></Row>
      <Row><Cell><Data ss:Type="Number">1</Data></Cell><Cell><Data ss:Type="String">Bima Sakti</Data></Cell><Cell ss:Index="4"><Data ss:Type="Number">86</Data></Cell></Row>
    </Table>
  </Worksheet>
</Workbook>');

    $xmlUpload = new UploadedFile($xmlXlsPath, 'sejarah_xml.xls', 'application/xml', null, true);
    $xmlResp = $this->actingAs($teacherUser)->post(route('rapor_kurnas.scores.import', $courseClass->id), [
        'excel_file' => $xmlUpload,
    ]);
    @unlink($xmlXlsPath);

    $xmlResp->assertRedirect()->assertSessionHasNoErrors()->assertSessionHas('success');
    expect((float) KurnasCourseScore::where('course_class_id', $courseClass->id)->where('student_id', $student->id)->value('score'))->toBe(86.0);

    // 2. Uji OLE2 BIFF8 Binary Excel 97-2003 (.xls)
    $rec = static fn (int $type, string $body): string => pack('vv', $type, strlen($body)).$body;
    $sstStr = static fn (string $s): string => pack('vC', strlen($s), 0).$s;
    $wb = $rec(0x0809, pack('vvvv', 0x0600, 0x0005, 0, 0).str_repeat("\x00", 8))
        .$rec(0x00FC, pack('VV', 3, 3).$sstStr('Nama Siswa').$sstStr('Nilai').$sstStr('Bima Sakti'))
        .$rec(0x000A, '')
        .$rec(0x0809, pack('vvvv', 0x0600, 0x0010, 0, 0).str_repeat("\x00", 8))
        .$rec(0x00FD, pack('vvvV', 0, 0, 0, 0))
        .$rec(0x00FD, pack('vvvV', 0, 1, 0, 1))
        .$rec(0x00FD, pack('vvvV', 1, 0, 0, 2))
        .$rec(0x027E, pack('vvvV', 1, 1, 0, (93 << 2) | 0x02))
        .$rec(0x000A, '');
    $wbSize = 4096;
    $wbPadded = str_pad($wb, $wbSize, "\x00");

    $oleHeader = "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1"
        .str_repeat("\x00", 16)
        .pack('vvvvvv', 0x003E, 0x0003, 0xFFFE, 9, 6, 0)
        .str_repeat("\x00", 8)
        .pack('VVVVVVVV', 1, 1, 0, 4096, 0xFFFFFFFE, 0, 0xFFFFFFFE, 0)
        .pack('V', 0)
        .str_repeat("\xFF", 108 * 4);

    $fatSec = pack('VVVVVVVVVV', 0xFFFFFFFD, 0xFFFFFFFE, 3, 4, 5, 6, 7, 8, 9, 0xFFFFFFFE)
        .str_repeat("\xFF", 118 * 4);

    $dirEntry = static function (string $utf8Name, int $type, int $startSec, int $size): string {
        $u16 = mb_convert_encoding($utf8Name."\x00", 'UTF-16LE', 'UTF-8');

        return str_pad($u16, 64, "\x00")
            .pack('vCC', strlen($u16), $type, 1)
            .pack('VVV', 0xFFFFFFFF, 0xFFFFFFFF, $type === 5 ? 1 : 0xFFFFFFFF)
            .str_repeat("\x00", 16)
            .pack('V', 0)
            .str_repeat("\x00", 16)
            .pack('VV', $startSec, $size)
            .pack('V', 0);
    };
    $dirSec = str_pad($dirEntry('Root Entry', 5, 0xFFFFFFFE, 0).$dirEntry('Workbook', 2, 2, $wbSize), 512, "\x00");

    $biffPath = tempnam(sys_get_temp_dir(), 'biff8_').'.xls';
    file_put_contents($biffPath, $oleHeader.$fatSec.$dirSec.$wbPadded);

    $biffUpload = new UploadedFile($biffPath, 'nilai_excel97.xls', 'application/vnd.ms-excel', null, true);
    $biffResp = $this->actingAs($teacherUser)->post(route('rapor_kurnas.scores.import', $courseClass->id), [
        'excel_file' => $biffUpload,
    ]);
    @unlink($biffPath);

    $biffResp->assertRedirect()->assertSessionHasNoErrors()->assertSessionHas('success');
    expect((float) KurnasCourseScore::where('course_class_id', $courseClass->id)->where('student_id', $student->id)->value('score'))->toBe(93.0);

    // 3. Saat status setting dikunci, guru biasa ditolak mengimpor Excel
    $this->setting->update(['is_locked' => true]);
    $lockedXls = tempnam(sys_get_temp_dir(), 'locked_').'.xls';
    file_put_contents($lockedXls, '<table><tr><th>Nama</th><th>Nilai</th></tr><tr><td>Bima Sakti</td><td>70</td></tr></table>');
    $lockedResp = $this->actingAs($teacherUser)->post(route('rapor_kurnas.scores.import', $courseClass->id), [
        'excel_file' => new UploadedFile($lockedXls, 'locked.xls', 'application/vnd.ms-excel', null, true),
    ]);
    @unlink($lockedXls);

    $lockedResp->assertRedirect()->assertSessionHas('error', 'Input nilai rapor sedang dikunci.');
    expect((float) KurnasCourseScore::where('course_class_id', $courseClass->id)->where('student_id', $student->id)->value('score'))->toBe(93.0);
});

test('menu dan rute nilai pts telah dihapus dari rapor kurnas sesuai e-rapor sma', function () {
    $class = SchoolClass::firstOrCreate(
        ['name' => 'XII-NO-PTS'],
        ['grade' => 'XII', 'academic_year_id' => $this->academicYear->id]
    );
    $subject = Subject::firstOrCreate(
        ['code' => 'MAT-NO-PTS'],
        ['name' => 'Matematika Lanjut', 'grade' => 'XII', 'group' => 'B', 'kkm' => 75, 'color' => 'indigo', 'icon' => 'calculator', 'is_active' => true]
    );
    $teacherUser = User::factory()->create(['role' => 'teacher', 'roles' => ['teacher']]);
    $teacher = Teacher::create(['user_id' => $teacherUser->id, 'name' => 'Guru Matematika', 'is_active' => true]);
    $courseClass = CourseClass::create([
        'subject_id' => $subject->id,
        'class_id' => $class->id,
        'teacher_id' => $teacher->id,
        'academic_year_id' => $this->academicYear->id,
        'kktp' => 75,
        'is_active' => true,
    ]);
    $student = Student::create([
        'name' => 'Dewi Lestari',
        'nisn' => '0081234567',
        'nis' => '242510901',
        'gender' => 'P',
        'class_id' => $class->id,
        'academic_year_id' => $this->academicYear->id,
        'is_active' => true,
    ]);

    $scoresPage = $this->actingAs($teacherUser)->get(route('rapor_kurnas.scores', ['course_class_id' => $courseClass->id]));
    $scoresPage->assertOk()
        ->assertDontSee('Input Nilai PTS', false)
        ->assertDontSee('Nilai PTS/STS', false)
        ->assertDontSee('Mode PTS', false)
        ->assertDontSee('min-w-[1180px]', false)
        ->assertDontSee('min-w-[320px]', false)
        ->assertSee('lg:table-fixed', false)
        ->assertSee('scoreTableScrollWrapper', false);

    $printPage = $this->actingAs($this->user)->get(route('rapor_kurnas.print_hub', ['class_id' => $class->id]));
    $printPage->assertOk()
        ->assertDontSee('Leger PTS', false)
        ->assertDontSee('Rapor PTS', false);

    $referencesPage = $this->actingAs($this->user)->get(route('rapor_kurnas.references'));
    $referencesPage->assertOk()
        ->assertDontSee('mid_term_report_date', false);

    expect(Route::has('rapor_kurnas.print_pts'))->toBeFalse();
    expect(Route::has('rapor_kurnas.print_leger_pts'))->toBeFalse();

    $this->actingAs($this->user)->get("/rapor-kurnas/print/pts/{$student->id}")->assertNotFound();
    $this->actingAs($this->user)->get("/rapor-kurnas/print/leger-pts/{$class->id}")->assertNotFound();
});
