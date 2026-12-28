<?php

use App\Models\AcademicYear;
use App\Models\CourseClass;
use App\Models\Extracurricular;
use App\Models\KurnasCocurricularProject;
use App\Models\KurnasCocurricularScore;
use App\Models\KurnasCourseScore;
use App\Models\KurnasExtracurricularScore;
use App\Models\KurnasHomeroomRecord;
use App\Models\KurnasLearningGoal;
use App\Models\KurnasSetting;
use App\Models\KurnasSubjectGroup;
use App\Models\KurnasTranscript;
use App\Models\ParentGuardian;
use App\Models\SchoolClass;
use App\Models\SchoolIdentity;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Services\EraporWebSyncService;
use App\Services\KurnasScoreExcelService;
use App\Support\PurePhpZip;
use Carbon\Carbon;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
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

    $response = $this->actingAs($this->user)->post(route('rapor_kurnas.references.sync_master'), [
        'target' => 'courses',
    ]);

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

    $walasUser = User::factory()->create(['role' => 'teacher', 'roles' => ['teacher', 'wali_kelas']]);
    $walasTeacher = Teacher::create(['user_id' => $walasUser->id, 'name' => 'Walas XI Merdeka 2', 'is_active' => true]);
    $class->update(['homeroom_teacher_id' => $walasTeacher->id]);

    // Admin murni hanya mengelola Tema/Kegiatan/Kelompok, tidak mengisi nilai kokurikuler siswa
    $this->actingAs($this->user)->post(route('rapor_kurnas.cocurricular.store_scores', $project->id), [
        'scores' => [
            [
                'student_id' => $student->id,
                'dimensions' => [
                    $dim1 => 'SAB',
                    $dim2 => 'BSH',
                ],
            ],
        ],
    ])->assertForbidden();

    $storeScoreResp = $this->actingAs($walasUser)->post(route('rapor_kurnas.cocurricular.store_scores', $project->id), [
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
    expect($score->subdimension_scores[$dim1]['Hubungan dengan Tuhan Yang Maha Esa'])->toBe('Mahir');
    expect($score->summary_predicate)->toBe('Mahir');

    $printResp = $this->actingAs($this->user)->get(route('rapor_kurnas.print_cocurricular', $student->id));
    $printResp->assertStatus(200);
    $printResp->assertSee('LAPORAN HASIL CAPAIAN KOKURIKULER', false);
    $printResp->assertSee('Program Unggulan Keagamaan', false);
    $printResp->assertSee('Tujuan Akhir:', false);
    $printResp->assertSee('Hubungan dengan Tuhan Yang Maha Esa', false);
    $printResp->assertSee('Berkembang', false);
    $printResp->assertSee('Cakap', false);
    $printResp->assertSee('Mahir', false);
});

test('input tp batch dan penyimpanan nilai menghasilkan format deskripsi resmi erapor 2025', function () {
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

    $batchResp = $this->actingAs($this->user)->post(route('rapor_kurnas.learning_goals.batch'), [
        'subject_id' => $subject->id,
        'fase' => 'E',
        'grade' => 'X',
        'semester' => '1',
        'goals' => [
            ['code' => 'TP-INF-1', 'description' => 'Menganalisis struktur algoritma percabangan'],
            ['code' => 'TP-INF-2', 'description' => 'Merancang program perulangan efisien'],
        ],
    ]);

    $batchResp->assertRedirect();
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

    $excelResp = $this->actingAs($this->user)->get(route('rapor_kurnas.print_leger.export', $class->id));
    $excelResp->assertStatus(200)
        ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    $excelBytes = $excelResp->streamedContent();
    expect(substr($excelBytes, 0, 2))->toBe('PK');
    $legerEntries = PurePhpZip::readEntriesFromBinary($excelBytes);
    expect($legerEntries['xl/sharedStrings.xml'] ?? '')->toContain('MTK')->toContain('Siti Aminah');
    expect($legerEntries['xl/worksheets/sheet1.xml'] ?? '')->toContain('>91<');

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
        $resp->assertSee('Admin Kurikulum', false);
        $resp->assertSee('Data Kokurikuler (Tema)', false);
        $resp->assertSee('Data Referensi', false);
        $resp->assertDontSee('Input Nilai Rapor', false);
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

    $entries = PurePhpZip::readEntriesFromBinary($xlsxBytes);
    expect(isset($entries['xl/workbook.xml']))->toBeTrue();
    expect(isset($entries['xl/styles.xml']))->toBeTrue();
    expect(isset($entries['xl/sharedStrings.xml']))->toBeTrue();
    expect(isset($entries['xl/worksheets/sheet2.xml']))->toBeTrue();

    $sheetXml = $entries['xl/worksheets/sheet1.xml'];
    $sharedXml = $entries['xl/sharedStrings.xml'];
    expect($sharedXml)->toContain('0085450382')
        ->toContain('Nasyhra &amp; Co')
        ->toContain('NILAI_AKHIR_RAPOR')
        ->not->toContain('NILAI_PTS_STS');

    $entries['xl/worksheets/sheet1.xml'] = str_replace('<c r="E7" s="8"/>', '<c r="E7" s="8"><v>91.5</v></c>', $sheetXml);
    $tmpXlsx = tempnam(sys_get_temp_dir(), 'test_tpl_').'.xlsx';
    PurePhpZip::writeToFile($tmpXlsx, $entries);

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
    PurePhpZip::writeToFile($customXlsx, [
        '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/></Types>',
        '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>',
        'xl/workbook.xml' => '<?xml version="1.0" encoding="UTF-8"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Daftar Nilai" sheetId="1" r:id="rId1"/></sheets></workbook>',
        'xl/_rels/workbook.xml.rels' => '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/></Relationships>',
        'xl/worksheets/sheet1.xml' => '<?xml version="1.0" encoding="UTF-8"?>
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
</worksheet>',
    ]);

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

test('penilaian ekstrakurikuler hanya boleh diisi oleh guru pembina ekstra terkait', function () {
    $class = SchoolClass::create([
        'name' => 'XI-Ekstra',
        'grade' => 'XI',
        'academic_year_id' => $this->academicYear->id,
        'is_active' => true,
    ]);
    $student = Student::create([
        'name' => 'Andi Pramuka',
        'nisn' => '0081110001',
        'nis' => '242520001',
        'gender' => 'L',
        'class_id' => $class->id,
        'academic_year_id' => $this->academicYear->id,
        'is_active' => true,
    ]);

    $coachUserA = User::factory()->create(['role' => 'teacher', 'roles' => ['teacher']]);
    $coachA = Teacher::create(['user_id' => $coachUserA->id, 'name' => 'Pembina Pramuka', 'is_active' => true]);

    $coachUserB = User::factory()->create(['role' => 'teacher', 'roles' => ['teacher']]);
    $coachB = Teacher::create(['user_id' => $coachUserB->id, 'name' => 'Pembina Futsal', 'is_active' => true]);

    $regularUser = User::factory()->create(['role' => 'teacher', 'roles' => ['teacher']]);
    Teacher::create(['user_id' => $regularUser->id, 'name' => 'Guru Biasa', 'is_active' => true]);

    $extraA = Extracurricular::create(['code' => 'EKS-PRM-KHS', 'name' => 'Pramuka Khusus', 'teacher_id' => $coachA->id, 'is_active' => true]);
    $extraB = Extracurricular::create(['code' => 'EKS-FTS-PTR', 'name' => 'Futsal Putra', 'is_active' => true]);
    $extraB->teachers()->sync([$coachB->id]);
    $extraA->students()->sync([$student->id]);
    $extraB->students()->sync([$student->id]);

    $viewA = $this->actingAs($coachUserA)->get(route('rapor_kurnas.extracurriculars'));
    $viewA->assertOk()->assertSee('Pramuka Khusus')->assertDontSee('Futsal Putra');

    $this->actingAs($coachUserB)->get(route('rapor_kurnas.extracurriculars', ['extra_id' => $extraA->id]))->assertForbidden();
    $this->actingAs($coachUserB)->post(route('rapor_kurnas.extracurriculars.store'), [
        'extracurricular_id' => $extraA->id,
        'scores' => [['student_id' => $student->id, 'predicate' => 'Baik']],
    ])->assertForbidden();

    $this->actingAs($regularUser)->post(route('rapor_kurnas.extracurriculars.store'), [
        'extracurricular_id' => $extraA->id,
        'scores' => [['student_id' => $student->id, 'predicate' => 'Baik']],
    ])->assertForbidden();
    $this->actingAs($this->user)->post(route('rapor_kurnas.extracurriculars.store'), [
        'extracurricular_id' => $extraA->id,
        'scores' => [['student_id' => $student->id, 'predicate' => 'Baik']],
    ])->assertForbidden();

    $this->actingAs($coachUserA)->post(route('rapor_kurnas.extracurriculars.store'), [
        'extracurricular_id' => $extraA->id,
        'scores' => [['student_id' => $student->id, 'predicate' => 'Sangat Baik', 'description' => 'Aktif sekali.']],
    ])->assertRedirect()->assertSessionHas('success');

    $this->actingAs($coachUserB)->post(route('rapor_kurnas.extracurriculars.store'), [
        'extracurricular_id' => $extraB->id,
        'scores' => [['student_id' => $student->id, 'predicate' => 'Baik', 'description' => 'Rajin latihan.']],
    ])->assertRedirect()->assertSessionHas('success');

    expect(KurnasExtracurricularScore::where('extracurricular_id', $extraA->id)->where('student_id', $student->id)->value('predicate'))->toBe('Sangat Baik');
    expect(KurnasExtracurricularScore::where('extracurricular_id', $extraB->id)->where('student_id', $student->id)->value('predicate'))->toBe('Baik');
});

test('pemisahan peran kokurikuler e-rapor sma: admin & wakasek mengelola tema/kegiatan, wali kelas & koordinator menilai predikat berkembang cakap mahir', function () {
    $class = SchoolClass::create(['name' => 'X-Koku', 'grade' => 'X', 'academic_year_id' => $this->academicYear->id, 'is_active' => true]);
    $otherClass = SchoolClass::create(['name' => 'X-Koku-2', 'grade' => 'X', 'academic_year_id' => $this->academicYear->id, 'is_active' => true]);
    $student = Student::create([
        'name' => 'Sari Kokurikuler',
        'nisn' => '0082220001',
        'nis' => '242520002',
        'gender' => 'P',
        'class_id' => $class->id,
        'academic_year_id' => $this->academicYear->id,
        'is_active' => true,
    ]);
    $otherStudent = Student::create([
        'name' => 'Rudi Kelas Sebelah',
        'nisn' => '0082220099',
        'nis' => '242520099',
        'gender' => 'L',
        'class_id' => $otherClass->id,
        'academic_year_id' => $this->academicYear->id,
        'is_active' => true,
    ]);

    $wakasekUser = User::factory()->create(['role' => 'wakasek_kurikulum', 'roles' => ['wakasek_kurikulum']]);
    $kepsekUser = User::factory()->create(['role' => 'kepala_sekolah', 'roles' => ['kepala_sekolah']]);
    $operatorUser = User::factory()->create(['role' => 'operator', 'roles' => ['operator']]);

    $regularGuruUser = User::factory()->create(['role' => 'teacher', 'roles' => ['teacher']]);
    Teacher::create(['user_id' => $regularGuruUser->id, 'name' => 'Guru Biasa Non Walas', 'is_active' => true]);

    $walasUser = User::factory()->create(['role' => 'teacher', 'roles' => ['teacher', 'wali_kelas']]);
    $walasTeacher = Teacher::create(['user_id' => $walasUser->id, 'name' => 'Guru Walas X-Koku', 'is_active' => true]);
    $class->update(['homeroom_teacher_id' => $walasTeacher->id]);

    $coordUser = User::factory()->create(['role' => 'teacher', 'roles' => ['teacher']]);
    $coordTeacher = Teacher::create(['user_id' => $coordUser->id, 'name' => 'Koordinator Proyek X', 'is_active' => true]);

    // Guru non-walas/non-koordinator, Kepala Sekolah, dan Operator tidak memiliki akses modul Kokurikuler
    $this->actingAs($regularGuruUser)->get(route('rapor_kurnas.cocurricular'))->assertForbidden();
    $this->actingAs($kepsekUser)->get(route('rapor_kurnas.cocurricular'))->assertForbidden();
    $this->actingAs($operatorUser)->get(route('rapor_kurnas.cocurricular'))->assertForbidden();

    // Wakasek Kurikulum & Admin mengelola Tema & Kegiatan/Kelompok Kokurikuler
    $this->actingAs($wakasekUser)->post(route('rapor_kurnas.cocurricular.themes.store'), [
        'title' => 'Hidup Sehat & Berkelanjutan',
        'description' => 'Tema kokurikuler baru',
    ])->assertRedirect();

    $this->actingAs($wakasekUser)->post(route('rapor_kurnas.cocurricular.store_project'), [
        'grade' => 'X',
        'school_class_id' => $class->id,
        'coordinator_teacher_id' => $coordTeacher->id,
        'theme' => 'Gaya Hidup Berkelanjutan',
        'title' => 'Pengelolaan Sampah Organik',
        'description' => 'Mengolah kompos sekolah.',
        'target_dimensions' => ['Penalaran Kritis'],
        'dimension_subdimensions' => ['Penalaran Kritis' => ['Penyelesaian Masalah']],
    ])->assertRedirect();

    $project = KurnasCocurricularProject::where('title', 'Pengelolaan Sampah Organik')->firstOrFail();

    // Wakasek Kurikulum murni & Admin murni DILARANG menginput nilai/import/generate deskripsi siswa (mode pantau read-only)
    $this->actingAs($wakasekUser)->get(route('rapor_kurnas.cocurricular', ['tab' => 'scores']))
        ->assertOk()
        ->assertSee('Mode Pantau (Read-Only)', false);

    $this->actingAs($wakasekUser)->post(route('rapor_kurnas.cocurricular.store_scores', $project->id), [
        'scores' => [['student_id' => $student->id, 'dimensions' => ['Penalaran Kritis' => 'Mahir']]],
    ])->assertForbidden();
    $this->actingAs($wakasekUser)->post(route('rapor_kurnas.cocurricular.generate_descriptions', $project->id))
        ->assertForbidden();
    $this->actingAs($wakasekUser)->get(route('rapor_kurnas.cocurricular.template', $project->id))
        ->assertForbidden();

    // Wali Kelas melihat menu Nilai Kokurikuler dan mendapat akses penuh penilaian kelasnya, namun dilarang ubah Tema/Kegiatan
    $this->actingAs($walasUser)->get(route('rapor_kurnas.cocurricular'))
        ->assertOk()
        ->assertSee('Nilai Kokurikuler', false);

    $this->actingAs($walasUser)->post(route('rapor_kurnas.cocurricular.themes.store'), [
        'title' => 'Tema Ilegal Walas',
    ])->assertForbidden();

    $this->actingAs($walasUser)->post(route('rapor_kurnas.cocurricular.store_project'), [
        'grade' => 'X',
        'theme' => 'Gaya Hidup Berkelanjutan',
        'title' => 'Proyek Ilegal Walas',
        'target_dimensions' => ['Penalaran Kritis'],
    ])->assertForbidden();

    // Wali Kelas dilarang menilai siswa kelas lain yang bukan binaannya
    $this->actingAs($walasUser)->post(route('rapor_kurnas.cocurricular.store_scores', $project->id), [
        'scores' => [['student_id' => $otherStudent->id, 'dimensions' => ['Penalaran Kritis' => 'Cakap']]],
    ])->assertForbidden();

    // Wali Kelas berhasil menginput & menyimpan penilaian Kokurikuler kelasnya + generate deskripsi otomatis
    $this->actingAs($walasUser)->post(route('rapor_kurnas.cocurricular.store_scores', $project->id), [
        'scores' => [[
            'student_id' => $student->id,
            'dimensions' => ['Penalaran Kritis' => 'Mahir'],
            'subdimensions' => ['Penalaran Kritis' => ['Penyelesaian Masalah' => 'Mahir']],
        ]],
    ])->assertRedirect();

    $this->actingAs($walasUser)->post(route('rapor_kurnas.cocurricular.generate_descriptions', $project->id), [
        'class_id' => $class->id,
    ])->assertRedirect();

    $this->actingAs($walasUser)->get(route('rapor_kurnas.cocurricular.template', $project->id))
        ->assertOk();

    // Koordinator Kelompok Kokurikuler yang ditunjuk Admin/Wakasek juga dapat mengakses penilaian proyeknya
    $this->actingAs($coordUser)->get(route('rapor_kurnas.cocurricular', ['project_id' => $project->id]))
        ->assertOk();

    $saved = KurnasCocurricularScore::where('project_id', $project->id)->where('student_id', $student->id)->firstOrFail();
    expect($saved->generated_description)->toContain('penguatan profil lulusan')
        ->toContain('Pengelolaan Sampah Organik')
        ->toContain('mahir dalam subdimensi Penyelesaian Masalah');
});

test('rute lms tp dan jadwal kbm dihapus sementara snbp tracker, tanggapan ortu, nilai tersimpan, dan leger semua semester tetap aktif', function () {
    expect(Route::has('rapor_kurnas.learning_goals.sync_from_lms'))->toBeFalse();
    expect(Route::has('rapor_kurnas.learning_goals.generate_default'))->toBeFalse();
    expect(Route::has('rapor_kurnas.references.sync_kbm'))->toBeFalse();
    expect(Route::has('rapor_kurnas.references.reset_and_sync_kbm'))->toBeFalse();
    expect(Route::has('rapor_kurnas.references.upload_kbm'))->toBeFalse();

    expect($this->actingAs($this->user)->post('/rapor-kurnas/learning-goals/sync-from-lms')->status())->toBeIn([404, 405]);
    expect($this->actingAs($this->user)->post('/rapor-kurnas/references/sync-kbm')->status())->toBeIn([404, 405]);

    $class = SchoolClass::create(['name' => 'XII-Paritas', 'grade' => 'XII', 'academic_year_id' => $this->academicYear->id, 'is_active' => true]);
    $subject = Subject::firstOrCreate(['code' => 'BIO-SMA'], ['name' => 'Biologi', 'group' => 'B', 'kkm' => 75, 'is_active' => true]);
    $teacher = Teacher::firstOrCreate(['name' => 'Guru Biologi'], ['gender' => 'P', 'is_active' => true]);
    $course = CourseClass::create([
        'subject_id' => $subject->id,
        'class_id' => $class->id,
        'teacher_id' => $teacher->id,
        'academic_year_id' => $this->academicYear->id,
        'kktp' => 75,
        'is_active' => true,
    ]);
    $student = Student::create([
        'name' => 'Nadia SNBP',
        'nisn' => '0083330001',
        'nis' => '242520003',
        'gender' => 'P',
        'class_id' => $class->id,
        'academic_year_id' => $this->academicYear->id,
        'is_active' => true,
    ]);

    $this->actingAs($this->user)->get(route('rapor_kurnas.growth', ['class_id' => $class->id, 'student_id' => $student->id]))
        ->assertOk()
        ->assertSee('SNBP', false);

    $this->actingAs($this->user)->post(route('rapor_kurnas.homeroom.store', $class->id), [
        'records' => [[
            'student_id' => $student->id,
            'sick' => 1,
            'permission' => 0,
            'absent' => 0,
            'note' => 'Terus berkarya.',
            'parent_response' => 'Terima kasih atas bimbingan wali kelas.',
        ]],
    ])->assertRedirect();

    $this->actingAs($this->user)->get(route('rapor_kurnas.print_academic', $student->id))
        ->assertOk()
        ->assertSee('Terima kasih atas bimbingan wali kelas.', false);

    $score = KurnasCourseScore::create([
        'course_class_id' => $course->id,
        'student_id' => $student->id,
        'academic_year_id' => $this->academicYear->id,
        'semester' => $this->setting->semester,
        'score' => 92,
        'full_description' => 'Sangat baik dalam biologi molekuler.',
    ]);
    $this->actingAs($this->user)->get(route('rapor_kurnas.saved_scores', ['course_class_id' => $course->id]))
        ->assertOk()
        ->assertSee('Nadia SNBP')
        ->assertSee('92');

    $this->actingAs($this->user)->delete(route('rapor_kurnas.scores.destroy', $score->id))->assertRedirect();
    expect(KurnasCourseScore::find($score->id))->toBeNull();

    $allSemResp = $this->actingAs($this->user)->get(route('rapor_kurnas.print_leger.export_all', $class->id))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    $allSemBytes = $allSemResp->streamedContent();
    expect(substr($allSemBytes, 0, 2))->toBe('PK');
    $allSemEntries = PurePhpZip::readEntriesFromBinary($allSemBytes);
    expect($allSemEntries)->toHaveKeys([
        'xl/workbook.xml',
        'xl/styles.xml',
        'xl/sharedStrings.xml',
        'xl/worksheets/sheet1.xml',
        'xl/worksheets/sheet2.xml',
    ]);
});

test('konfigurasi kredensial terenkripsi dan sinkronisasi web erapor menarik seluruh nilai mapel, kokurikuler, ekstra, dan walas ke master data', function () {
    $class = SchoolClass::create(['name' => 'X-Sync-1', 'grade' => 'X', 'academic_year_id' => $this->academicYear->id, 'is_active' => true]);
    $subject = Subject::firstOrCreate(['code' => 'MAT-SYNC'], ['name' => 'Matematika', 'group' => 'A', 'kkm' => 75, 'is_active' => true]);
    $extra = Extracurricular::firstOrCreate(['name' => 'Pramuka'], ['code' => 'EKS-PRAMUKA-TST', 'is_active' => true]);
    $student = Student::create([
        'name' => 'Zahra Sinkron',
        'nisn' => '0084440001',
        'nis' => '242520004',
        'gender' => 'P',
        'class_id' => $class->id,
        'academic_year_id' => $this->academicYear->id,
        'is_active' => true,
    ]);

    $this->actingAs($this->user)->post(route('rapor_kurnas.backup_restore.web_config'), [
        'erapor_web_url' => 'https://erapor.sman1lengkong.school',
        'erapor_web_username' => 'admin_baru',
        'erapor_web_password' => 'rahasia_super_2026',
        'erapor_web_semester' => '20242',
        'erapor_web_beban' => 'SP',
    ])->assertRedirect()->assertSessionHas('success');

    $freshSetting = $this->setting->fresh();
    expect($freshSetting->erapor_web_username)->toBe('admin_baru');
    expect($freshSetting->erapor_web_password)->not->toBe('rahasia_super_2026');
    expect(Crypt::decryptString($freshSetting->erapor_web_password))->toBe('rahasia_super_2026');

    $this->actingAs($this->user)->get(route('rapor_kurnas.backup_restore'))
        ->assertOk()
        ->assertSee('admin_baru')
        ->assertDontSee('rahasia_super_2026');

    $innerJson = json_encode([
        ['tabel' => 'public.tabel_siswa', 'data' => [
            ['peserta_didik_id' => 'pd-111', 'nisn' => '0084440001', 'nis' => '242520004', 'nm_siswa' => 'Zahra Sinkron'],
        ]],
        ['tabel' => 'public.tabel_kelas', 'data' => [
            ['id_kelas' => 'kls-1', 'nm_kelas' => 'X-Sync-1'],
        ]],
        ['tabel' => 'public.tabel_mapel', 'data' => [
            ['mata_pelajaran_id' => 'mpl-1', 'nm_mapel' => 'Matematika (Umum)'],
        ]],
        ['tabel' => 'public.tabel_nilaiakhir', 'data' => [
            ['peserta_didik_id' => 'pd-111', 'mata_pelajaran_id' => 'mpl-1', 'nilai_peng' => 91],
        ]],
        ['tabel' => 'public.tabel_deskripsi', 'data' => [
            ['peserta_didik_id' => 'pd-111', 'mata_pelajaran_id' => 'mpl-1', 'deskripsi_peng_m' => 'Mencapai kompetensi dengan sangat baik dalam aljabar linear'],
        ]],
        ['tabel' => 'public.tabel_kelas_ekskul', 'data' => [
            ['id_kelas_ekskul' => 'ke-1', 'nm_ekskul' => 'Pramuka'],
        ]],
        ['tabel' => 'public.tabel_nilai_ekstra', 'data' => [
            ['peserta_didik_id' => 'pd-111', 'id_kelas_ekskul' => 'ke-1', 'nilai_ekstra' => '4', 'deskripsi' => 'Sangat aktif memimpin regu'],
        ]],
        ['tabel' => 'projec.profil_tema', 'data' => [
            ['id_tema' => 't-1', 'nama_tema' => 'Kearifan Lokal'],
        ]],
        ['tabel' => 'projec.profil_project', 'data' => [
            ['id_project' => 'p-1', 'id_tema' => 't-1', 'id_kelas' => 'kls-1', 'nama_project' => 'Budaya Sunda Digital', 'deskripsi' => 'Pelestarian aksara daerah.'],
        ]],
        ['tabel' => 'projec.refprofil_dimensi', 'data' => [
            ['id_dimensi' => 'd-1', 'dimensi' => 'Kreativitas'],
        ]],
        ['tabel' => 'projec.nilai_profil_projek', 'data' => [
            ['id_project' => 'p-1', 'peserta_didik_id' => 'pd-111', 'id_dimensi' => 'd-1', 'nilai' => '4'],
        ]],
        ['tabel' => 'projec.nilai_catatanprojek', 'data' => [
            ['id_project' => 'p-1', 'peserta_didik_id' => 'pd-111', 'catatan' => 'Sangat inovatif membuat media aksara.'],
        ]],
        ['tabel' => 'public.tabel_kehadiran', 'data' => [
            ['peserta_didik_id' => 'pd-111', 'sakit' => 2, 'izin' => 1, 'alpa' => 0],
        ]],
        ['tabel' => 'public.tabel_cat_wali', 'data' => [
            ['peserta_didik_id' => 'pd-111', 'catatan' => '"Pertahankan semangat belajarmu."'],
        ]],
        ['tabel' => 'public.tabel_kenaikan', 'data' => [
            ['peserta_didik_id' => 'pd-111', 'status' => '1'],
        ]],
    ]);

    $innerZip = PurePhpZip::buildBinary(['data_rapor_1.json' => $innerJson]);
    $outerFbr = PurePhpZip::buildBinary(['file_raporsp.fbr' => $innerZip]);

    Http::fake([
        'https://erapor.sman1lengkong.school/login/login' => Http::response('<select id="semester"><option value="20242">2024/2025 Genap</option></select>', 200),
        'https://erapor.sman1lengkong.school/login/process' => Http::response(json_encode(['type' => 'success', 'message' => 'OK']), 200, ['Set-Cookie' => 'ci_session=abc123; path=/']),
        'https://erapor.sman1lengkong.school/home/pilih_sekolah' => Http::response('<a href="home/akses/token123">Masuk</a>', 200),
        'https://erapor.sman1lengkong.school/home/akses/token123' => Http::response('<b>SMA Negeri 1 Lengkong</b>', 200),
        'https://erapor.sman1lengkong.school/backup_file/backup_prefill' => Http::response('backup/RSMA_test.fbr', 200),
        'https://erapor.sman1lengkong.school/backup/RSMA_test.fbr' => Http::response($outerFbr, 200),
    ]);

    $syncResp = $this->actingAs($this->user)->post(route('rapor_kurnas.backup_restore.direct_sync_from_erapor'));
    $syncResp->assertRedirect()->assertSessionHas('success');

    $courseScore = KurnasCourseScore::where('student_id', $student->id)->first();
    expect($courseScore)->not->toBeNull();
    expect((float) $courseScore->score)->toBe(91.0);
    expect($courseScore->full_description)->toContain('aljabar linear');

    $extraScore = KurnasExtracurricularScore::where('student_id', $student->id)->where('extracurricular_id', $extra->id)->first();
    expect($extraScore?->predicate)->toBe('Sangat Baik');

    $kokuScore = KurnasCocurricularScore::where('student_id', $student->id)->first();
    expect($kokuScore?->dimension_scores['Kreativitas'] ?? null)->toBe('Mahir');
    expect($kokuScore?->generated_description)->toContain('inovatif');

    $homeroom = KurnasHomeroomRecord::where('student_id', $student->id)->first();
    expect($homeroom?->sick)->toBe(2);
    expect($homeroom?->permission)->toBe(1);
    expect($homeroom?->absent)->toBe(0);
    expect($homeroom?->note)->toBe('Pertahankan semangat belajarmu.');
    expect($homeroom?->status_promotion)->toBe('NAIK');

    expect(Student::where('nisn', '0084440001')->count())->toBe(1);
});

test('sinkronisasi web e-Rapor v2025.1 mendukung CSRF, cekuser, normalisasi URL, Leger XLSX, dan pesan NXDOMAIN', function () {
    $class = SchoolClass::create(['name' => 'X Merdeka 1', 'grade' => 'X', 'academic_year_id' => $this->academicYear->id, 'is_active' => true]);
    $subjectPai = Subject::firstOrCreate(['code' => 'PAI-2025'], ['name' => 'Pendidikan Agama Islam dan Budi Pekerti', 'group' => 'A', 'kkm' => 75, 'is_active' => true]);
    $subjectEng = Subject::firstOrCreate(['code' => 'BING-2025'], ['name' => 'Bahasa Inggris', 'group' => 'A', 'kkm' => 75, 'is_active' => true]);
    $teacherCustom = Teacher::firstOrCreate(['name' => 'Guru Asli Sissma1le'], ['gender' => 'L', 'is_active' => true]);
    $existingCoursePai = CourseClass::create([
        'subject_id' => $subjectPai->id,
        'class_id' => $class->id,
        'teacher_id' => $teacherCustom->id,
        'academic_year_id' => $this->academicYear->id,
        'kktp' => 75,
        'is_active' => true,
    ]);
    $studentUser = User::factory()->create(['name' => 'Raka Prtama Typo']);
    $student = Student::create([
        'name' => 'Raka Prtama Typo',
        'user_id' => $studentUser->id,
        'nisn' => '0109998877',
        'nis' => '252610001',
        'gender' => 'L',
        'class_id' => $class->id,
        'academic_year_id' => $this->academicYear->id,
        'is_active' => true,
    ]);

    // 1. Uji normalisasi URL tanpa skema https:// -> https://erapor.sman1lengkong.school + password administrator1
    $this->actingAs($this->user)->post(route('rapor_kurnas.backup_restore.web_config'), [
        'erapor_web_url' => 'erapor.sman1lengkong.school',
        'erapor_web_username' => 'administrator',
        'erapor_web_password' => 'administrator1',
        'erapor_web_semester' => '20261',
        'erapor_web_beban' => 'SP',
    ])->assertRedirect()->assertSessionHas('success');

    $fresh = $this->setting->fresh();
    expect($fresh->erapor_web_url)->toBe('https://erapor.sman1lengkong.school');
    expect($fresh->getDecryptedEraporWebPassword())->toBe('administrator1');

    // 2. Uji pesan error DNS / NXDOMAIN yang jelas saat host tidak terselesaikan
    $fresh->update(['erapor_web_url' => 'https://erapor-offline.sman1lengkong.test']);
    Http::preventStrayRequests();
    Http::fake([
        'https://erapor-offline.sman1lengkong.test/*' => function () {
            throw new ConnectionException('cURL error 6: Could not resolve host: erapor-offline.sman1lengkong.test');
        },
    ]);

    $this->actingAs($this->user)->post(route('rapor_kurnas.backup_restore.web_test'))
        ->assertRedirect()
        ->assertSessionHas('error', fn (string $msg): bool => str_contains($msg, 'NXDOMAIN'));

    // 3. Uji login & tarik Leger XLSX e-Rapor SMA v2025.1
    $fresh->update(['erapor_web_url' => 'https://erapor.sman1lengkong.school']);

    $sharedStringsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        .'<sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" count="12" uniqueCount="12">'
        .'<si><t>NO</t></si><si><t>NAMA SISWA</t></si><si><t>NISN</t></si><si><t>NIS</t></si>'
        .'<si><t>MATA PELAJARAN</t></si><si><t>Ketidakhadiran</t></si>'
        .'<si><t>PAIDBP</t></si><si><t>BI</t></si>'
        .'<si><t>Raka Pratama</t></si><si><t>0109998877</t></si><si><t>252610001</t></si><si><t>1</t></si>'
        .'</sst>';
    $sheet1Xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>'
        .'<row r="4"><c r="A4" t="s"><v>0</v></c><c r="B4" t="s"><v>1</v></c><c r="C4" t="s"><v>2</v></c><c r="D4" t="s"><v>3</v></c><c r="E4" t="s"><v>4</v></c><c r="H4" t="s"><v>5</v></c></row>'
        .'<row r="5"><c r="E5" t="s"><v>6</v></c><c r="F5" t="s"><v>7</v></c><c r="G5" t="s"><v>7</v></c></row>'
        .'<row r="8"><c r="A8" t="s"><v>11</v></c><c r="B8" t="s"><v>8</v></c><c r="C8" t="s"><v>9</v></c><c r="D8" t="s"><v>10</v></c>'
        .'<c r="E8"><v>88</v></c><c r="G8"><v>93</v></c><c r="H8"><v>1</v></c><c r="I8"><v>2</v></c><c r="J8"><v>0</v></c></row>'
        .'</sheetData></worksheet>';
    $legerXlsx = PurePhpZip::buildBinary([
        'xl/sharedStrings.xml' => $sharedStringsXml,
        'xl/worksheets/sheet1.xml' => $sheet1Xml,
    ]);

    $loginHtmlV2025 = '<form action="login/cekuser">'
        .'<input type="hidden" name="csrf_test_name" value="tok_csrf_2025">'
        .'<select id="sekolahid"><option value="sek-uuid"> SMAN 1 LENGKONG </option></select>'
        .'<select id="semester"><option value="20261">2026/2027 Ganjil</option></select>'
        .'</form>';

    Http::fake([
        'https://erapor.sman1lengkong.school/login/login' => Http::response('Not Found', 404),
        'https://erapor.sman1lengkong.school/' => Http::response($loginHtmlV2025, 200, ['Set-Cookie' => 'csrf_cookie_name=tok_csrf_2025; path=/']),
        'https://erapor.sman1lengkong.school/login/cekuser' => function (Request $request) {
            expect($request->data()['csrf_test_name'] ?? null)->toBe('tok_csrf_2025');
            expect($request->data()['sekolahid'] ?? null)->toBe('sek-uuid');
            expect($request->data()['password'] ?? null)->toBe(hash('sha512', 'administrator1'));

            return Http::response(json_encode(['type' => 'success', 'title' => 'Sukses', 'message' => 'Login Sukses']), 200, ['Set-Cookie' => 'ci_session=ses_v2025; path=/']);
        },
        'https://erapor.sman1lengkong.school/dashboard/admin' => Http::response('<a href="logout">Keluar</a><title>e-Rapor SMA 2025.1</title>', 200),
        'https://erapor.sman1lengkong.school/data_siswa' => Http::response(
            '<table><tbody><tr><td>1</td><td>Raka Pratama Resmi</td><td>252610001</td><td>0109998877</td><td>L</td></tr></tbody></table>',
            200
        ),
        'https://erapor.sman1lengkong.school/data_sekolah' => Http::response(
            '<div>Nama Kepala Sekolah Pian Sopian, S.Pd., M.M.Pd NIP. Kepala Sekolah 198009132008011005</div>',
            200
        ),
        'https://erapor.sman1lengkong.school/tanggal_rapor' => Http::response(
            '<div>Semester : 2026/2027 Ganjil Tanggal Rapor : 23-12-2026 Tempat : KABUPATEN SUKABUMI Semester Ke : 1</div>',
            200
        ),
        'https://erapor.sman1lengkong.school/data_kokurikuler' => Http::response(
            '<select id="tema"><option value="tm-1">Selasa Bersih</option></select><select id="fase"><option value="E">E</option></select>',
            200
        ),
        'https://erapor.sman1lengkong.school/buka_kegiatanko' => Http::response(
            '<table><tbody><tr><td>1</td><td>Selasa Bersih</td><td>Menjadikan kebersihan budaya mingguan.</td><td>kemandirian : Bertanggung Jawab</td><td>Opsi</td></tr></tbody></table>',
            200
        ),
        'https://erapor.sman1lengkong.school/map_mapel' => Http::response('', 200),
        'https://erapor.sman1lengkong.school/liststatusnilai_kelas' => Http::response('', 200),
        'https://erapor.sman1lengkong.school/data_mapel' => Http::response('<table><tbody>'
            .'<tr><td>1</td><td>Pendidikan Agama Islam dan Budi Pekerti</td><td>PAIDBP</td></tr>'
            .'<tr><td>2</td><td>Bahasa Indonesia</td><td>BI</td></tr>'
            .'<tr><td>3</td><td>Bahasa Inggris</td><td>BI</td></tr>'
            .'</tbody></table>', 200),
        'https://erapor.sman1lengkong.school/leger_kelas' => Http::response('<select id="kelas"><option value="kls-uuid-1"> X Merdeka 1 </option></select>', 200),
        'https://erapor.sman1lengkong.school/download_leger' => Http::response('excel/Leger/f_leger_X Merdeka 1.xlsx', 200),
        'https://erapor.sman1lengkong.school/excel/Leger/f_leger_X%20Merdeka%201.xlsx' => Http::response($legerXlsx, 200),
        'https://erapor.sman1lengkong.school/buat_rapor_merdeka25' => Http::response('', 404),
    ]);

    $this->actingAs($this->user)->post(route('rapor_kurnas.backup_restore.web_test'))
        ->assertRedirect()
        ->assertSessionHas('success', fn (string $msg): bool => str_contains($msg, '2025.1'));

    $studentCountBeforeSync = Student::count();

    $this->actingAs($this->user)->post(route('rapor_kurnas.backup_restore.direct_sync_from_erapor'))
        ->assertRedirect()
        ->assertSessionHas('success');

    $paiScore = KurnasCourseScore::where('student_id', $student->id)->whereHas('courseClass', fn ($q) => $q->where('subject_id', $subjectPai->id))->first();
    $engScore = KurnasCourseScore::where('student_id', $student->id)->whereHas('courseClass', fn ($q) => $q->where('subject_id', $subjectEng->id))->first();
    expect((float) ($paiScore?->score ?? 0))->toBe(88.0);
    expect((float) ($engScore?->score ?? 0))->toBe(93.0);

    // Pastikan nama siswa + user selaras ke nama e-Rapor, tetapi master pengampu guru & jumlah siswa tetap SISSMA1LE
    expect($student->fresh()->name)->toBe('Raka Pratama Resmi');
    expect($studentUser->fresh()->name)->toBe('Raka Pratama Resmi');
    expect($existingCoursePai->fresh()->teacher_id)->toBe($teacherCustom->id);
    expect(Student::count())->toBe($studentCountBeforeSync);

    // Pastikan metadata Rapor Kurnas & Kegiatan Kokurikuler ikut tertarik
    expect($fresh->fresh()->report_place)->toBe('KABUPATEN SUKABUMI');
    expect(optional($fresh->fresh()->report_date)->format('Y-m-d'))->toBe('2026-12-23');
    expect(KurnasCocurricularProject::where('title', 'Selasa Bersih')->where('fase', 'E')->exists())->toBeTrue();

    $homeroom = KurnasHomeroomRecord::where('student_id', $student->id)->first();
    expect($homeroom?->sick)->toBe(1);
    expect($homeroom?->permission)->toBe(2);
    expect($homeroom?->absent)->toBe(0);
});

test('sinkronisasi nilai e-Rapor memakai CourseClass dan guru pengampu asli SISSMA1LE, menyinkronkan TP & deskripsi penuh, dan memangkas TP dummy', function () {
    $class = SchoolClass::create(['name' => 'XII Merdeka 2', 'grade' => 'XII', 'academic_year_id' => $this->academicYear->id, 'is_active' => true]);
    $teacherReal = Teacher::firstOrCreate(['name' => 'Rahmat Hidayat, S.Kom.'], ['gender' => 'L', 'is_active' => true]);
    $subjectInfUmum = Subject::firstOrCreate(['code' => 'INF-TST'], ['name' => 'Informatika', 'group' => 'B', 'kkm' => 75, 'is_active' => true]);
    $subjectInfLanjut = Subject::firstOrCreate(['code' => 'IFL-TST'], ['name' => 'Informatika Tingkat Lanjut', 'group' => 'C', 'kkm' => 75, 'is_active' => true]);
    $subjectDummy = Subject::firstOrCreate(['code' => 'SEJ-TST-D'], ['name' => 'Sejarah Dummy', 'group' => 'A', 'kkm' => 75, 'is_active' => true]);

    KurnasLearningGoal::create([
        'subject_id' => $subjectDummy->id,
        'teacher_id' => $teacherReal->id,
        'fase' => 'E',
        'grade' => 'X',
        'semester' => '1',
        'code' => 'TP-DUMMY',
        'description' => 'tujuan pembelajaran dummy yang bukan dari erapor',
        'is_active' => true,
    ]);

    KurnasSubjectGroup::updateOrCreate(
        ['subject_id' => $subjectInfUmum->id],
        ['group_type' => 'A', 'display_name' => 'Informatika', 'short_name' => 'INF', 'order_number' => 99, 'is_active' => false]
    );

    $realCourse = CourseClass::create([
        'subject_id' => $subjectInfLanjut->id,
        'class_id' => $class->id,
        'teacher_id' => $teacherReal->id,
        'academic_year_id' => $this->academicYear->id,
        'kktp' => 75,
        'is_active' => true,
    ]);
    $student1 = Student::create([
        'name' => 'Siswa XII Satu',
        'nisn' => '0089990001',
        'nis' => '242510999',
        'gender' => 'L',
        'class_id' => $class->id,
        'academic_year_id' => $this->academicYear->id,
        'is_active' => true,
    ]);
    $student2 = Student::create([
        'name' => 'Siswa XII Dua',
        'nisn' => '0089990002',
        'nis' => '242510998',
        'gender' => 'P',
        'class_id' => $class->id,
        'academic_year_id' => $this->academicYear->id,
        'is_active' => true,
    ]);

    $this->setting->update([
        'erapor_web_url' => 'https://erapor.sman1lengkong.school',
        'erapor_web_username' => 'administrator',
    ]);
    $this->setting->setEncryptedEraporWebPassword('administrator1');
    $this->setting->save();

    $sharedStringsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        .'<sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" count="12" uniqueCount="12">'
        .'<si><t>NO</t></si><si><t>NAMA SISWA</t></si><si><t>NISN</t></si><si><t>NIS</t></si>'
        .'<si><t>MATA PELAJARAN</t></si><si><t>I</t></si>'
        .'<si><t>Siswa XII Satu</t></si><si><t>0089990001</t></si><si><t>242510999</t></si>'
        .'<si><t>Siswa XII Dua</t></si><si><t>0089990002</t></si><si><t>242510998</t></si>'
        .'</sst>';
    $sheet1Xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>'
        .'<row r="4"><c r="A4" t="s"><v>0</v></c><c r="B4" t="s"><v>1</v></c><c r="C4" t="s"><v>2</v></c><c r="D4" t="s"><v>3</v></c><c r="E4" t="s"><v>4</v></c></row>'
        .'<row r="5"><c r="E5" t="s"><v>5</v></c></row>'
        .'<row r="8"><c r="A8"><v>1</v></c><c r="B8" t="s"><v>6</v></c><c r="C8" t="s"><v>7</v></c><c r="D8" t="s"><v>8</v></c><c r="E8"><v>87</v></c></row>'
        .'<row r="9"><c r="A9"><v>2</v></c><c r="B9" t="s"><v>9</v></c><c r="C9" t="s"><v>10</v></c><c r="D9" t="s"><v>11</v></c><c r="E9"><v>91</v></c></row>'
        .'</sheetData></worksheet>';
    $legerXlsx = PurePhpZip::buildBinary([
        'xl/sharedStrings.xml' => $sharedStringsXml,
        'xl/worksheets/sheet1.xml' => $sheet1Xml,
    ]);

    $descHtml1 = '<table><tbody><tr><td>1</td><td>Informatika</td><td></td><td></td><td></td><td></td>'
        .'<td>Mencapai Kompetensi dengan sangat baik dalam hal memahami konsep strategi algoritmik. Perlu peningkatan dalam hal mengembangkan program komputer terstruktur, mengembangkan, melakukan pemeliharaan dan penyempurnaan algoritma standar ke dalam kode sumber program.</td>'
        .'<td></td></tr></tbody></table>';
    $descHtml2 = '<table><tbody><tr><td>1</td><td>Informatika</td><td></td><td></td><td></td><td></td>'
        .'<td>Mencapai Kompetensi dengan sangat baik dalam hal memahami konsep strategi algoritmik, mengembangkan program komputer terstruktur. Perlu peningkatan dalam hal mengembangkan, melakukan pemeliharaan dan penyempurnaan algoritma standar ke dalam kode sumber program.</td>'
        .'<td></td></tr></tbody></table>';

    Http::preventStrayRequests();
    Http::fake([
        'https://erapor.sman1lengkong.school/login/login' => Http::response('Not Found', 404),
        'https://erapor.sman1lengkong.school/' => Http::response('<form action="login/cekuser"><input type="hidden" name="csrf_test_name" value="t1"><select id="semester"><option value="20261">2026/2027</option></select></form>', 200),
        'https://erapor.sman1lengkong.school/login/cekuser' => Http::response(json_encode(['type' => 'success']), 200),
        'https://erapor.sman1lengkong.school/dashboard/admin' => Http::response('<a href="logout">Keluar</a>', 200),
        'https://erapor.sman1lengkong.school/data_siswa' => Http::response('', 200),
        'https://erapor.sman1lengkong.school/data_sekolah' => Http::response('', 200),
        'https://erapor.sman1lengkong.school/tanggal_rapor' => Http::response('', 200),
        'https://erapor.sman1lengkong.school/data_kokurikuler' => Http::response(
            '<select id="tema"><option value="tm-1">Hafalan Juz 30</option></select><select id="fase"><option value="F">F</option></select>',
            200
        ),
        'https://erapor.sman1lengkong.school/buka_kegiatanko' => Http::response(
            '<table><tbody><tr><td>1</td><td>Hafalan Juz 30</td><td>Menumbuhkan kebiasaan murojaah.</td><td>komunikasi : Berbicara</td><td>Opsi</td></tr></tbody></table>',
            200
        ),
        'https://erapor.sman1lengkong.school/map_mapel' => Http::response('<select id="kurikulum"><option value="10311">Merdeka</option></select>', 200),
        'https://erapor.sman1lengkong.school/listmapping' => Http::response(
            '<table><tr><th>No</th><th>Mapel</th><th>Lokal</th><th>Kel</th><th>Urut</th></tr>'
            .'<tr><td>1</td><td>Informatika</td><td>Informatika</td><td><select><option selected>Mata Pelajaran Pilihan</option></select></td><td><input value="8"></td></tr></table>',
            200
        ),
        'https://erapor.sman1lengkong.school/data_mapel' => Http::response('<table><tbody><tr><td>1</td><td>Informatika</td><td>I</td></tr></tbody></table>', 200),
        'https://erapor.sman1lengkong.school/leger_kelas' => Http::response('<select id="kelas"><option value="k2">XII Merdeka 2</option></select>', 200),
        'https://erapor.sman1lengkong.school/liststatusnilai_kelas' => Http::response('<table><tr><th>No</th><th>Nama Mapel</th></tr><tr><td>1</td><td>Informatika</td><td>XII Merdeka 2</td><td>2 Data</td><td>2 Data</td></tr></table>', 200),
        'https://erapor.sman1lengkong.school/list_perkemb_rapor' => Http::response(
            '<table><tbody>'
            .'<tr><td>1</td><td>Siswa XII Satu</td><td>0089990001</td><td>242510999</td><td>XII Merdeka 2</td><td><button OnClick="cek_riwayatdeskripsi(\'pd-1\',\'12\',\'20261\')"></button></td></tr>'
            .'<tr><td>2</td><td>Siswa XII Dua</td><td>0089990002</td><td>242510998</td><td>XII Merdeka 2</td><td><button OnClick="cek_riwayatdeskripsi(\'pd-2\',\'12\',\'20261\')"></button></td></tr>'
            .'</tbody></table>',
            200
        ),
        'https://erapor.sman1lengkong.school/cek_fulldeskripsirapor6smt' => function (Request $req) use ($descHtml1, $descHtml2) {
            return ($req->data()['pdid'] ?? '') === 'pd-1'
                ? Http::response($descHtml1, 200)
                : Http::response($descHtml2, 200);
        },
        'https://erapor.sman1lengkong.school/download_leger' => Http::response('excel/Leger/f_leger_XII Merdeka 2.xlsx', 200),
        'https://erapor.sman1lengkong.school/excel/Leger/f_leger_XII%20Merdeka%202.xlsx' => Http::response($legerXlsx, 200),
        'https://erapor.sman1lengkong.school/buat_rapor_merdeka25' => Http::response('', 404),
    ]);

    $courseCountBeforeSync = CourseClass::count();

    $this->actingAs($this->user)->post(route('rapor_kurnas.backup_restore.direct_sync_from_erapor'))
        ->assertRedirect()
        ->assertSessionHas('success');

    expect(CourseClass::count())->toBe($courseCountBeforeSync);

    // 1. TP dummy dipangkas & hanya tersisa 3 TP resmi Informatika Tingkat Lanjut (XII, Rahmat Hidayat)
    expect(KurnasLearningGoal::where('code', 'TP-DUMMY')->exists())->toBeFalse();
    $syncedGoals = KurnasLearningGoal::orderBy('code')->get();
    expect($syncedGoals->count())->toBe(3);
    expect($syncedGoals->every(fn ($g) => $g->subject_id === $subjectInfLanjut->id && $g->teacher_id === $teacherReal->id))->toBeTrue();
    expect($syncedGoals->pluck('description')->all())->toContain(
        'mengembangkan, melakukan pemeliharaan dan penyempurnaan algoritma standar ke dalam kode sumber program'
    );

    // 2. Skor & full_description + optimal_tp_ids terisi tepat pada CourseClass asli
    $savedScore = KurnasCourseScore::where('student_id', $student1->id)->first();
    expect($savedScore?->course_class_id)->toBe($realCourse->id);
    expect((float) ($savedScore?->score ?? 0))->toBe(87.0);
    expect($savedScore?->full_description)->toContain('memahami konsep strategi algoritmik');
    expect($savedScore?->optimal_tp_ids)->not->toBeEmpty();
    expect($savedScore?->improvement_tp_ids)->not->toBeEmpty();

    // 3. Mapping kelompok mapel & proyek Kokurikuler Fase F (XI & XII) tersinkron
    expect(KurnasSubjectGroup::where('subject_id', $subjectInfUmum->id)->value('is_active'))->toBeTruthy();
    expect(KurnasCocurricularProject::where('title', 'Hafalan Juz 30')->where('grade', 'XI')->exists())->toBeTrue();
    expect(KurnasCocurricularProject::where('title', 'Hafalan Juz 30')->where('grade', 'XII')->exists())->toBeTrue();

    // 4. Halaman TP otomatis menampilkan mapel yang memiliki TP tersinkron dari e-Rapor
    $this->actingAs($this->user)->get(route('rapor_kurnas.learning_goals'))
        ->assertOk()
        ->assertSee('memahami konsep strategi algoritmik');

    // 5. Halaman Input Nilai Guru menampilkan seluruh TP, checkbox optimal/peningkatan tercentang, dan deskripsi
    //    bahkan bila score lama hanya menyimpan full_description tanpa optimal_tp_ids
    $savedScore->update(['optimal_tp_ids' => null, 'improvement_tp_ids' => null]);

    $this->actingAs($this->user)->get(route('rapor_kurnas.scores', ['course_class_id' => $realCourse->id]))
        ->assertOk()
        ->assertSee('Referensi TP:')
        ->assertSee('memahami konsep strategi algoritmik')
        ->assertSee('checked')
        ->assertSee('Mencapai Kompetensi dengan sangat baik dalam hal memahami konsep strategi algoritmik');
});

test('sinkronisasi e-rapor memetakan mapel informatika kelas XI dan XII ke informatika tingkat lanjut serta mengabaikan mapel nyasar guru lain', function () {
    $classX = SchoolClass::create(['name' => 'X Merdeka 1', 'grade' => 'X', 'academic_year_id' => $this->academicYear->id, 'is_active' => true]);
    $classXi = SchoolClass::create(['name' => 'XI Merdeka 1', 'grade' => 'XI', 'academic_year_id' => $this->academicYear->id, 'is_active' => true]);
    $classXii = SchoolClass::create(['name' => 'XII Merdeka 2', 'grade' => 'XII', 'academic_year_id' => $this->academicYear->id, 'is_active' => true]);

    $teacherStray = Teacher::firstOrCreate(['name' => 'Rani Ramayanti, S.Pd.'], ['gender' => 'P', 'teaching_subject' => 'Bahasa Inggris', 'is_active' => true]);
    $teacherX = Teacher::firstOrCreate(['name' => 'Burhanudin Yusuf, S.Kom.'], ['gender' => 'L', 'teaching_subject' => 'Informatika', 'is_active' => true]);
    $teacherXi = Teacher::firstOrCreate(['name' => 'Din Puji Abdu Jihad, S.Kom.'], ['gender' => 'L', 'teaching_subject' => 'Informatika', 'is_active' => true]);
    $teacherXii = Teacher::firstOrCreate(['name' => 'Rahmat Hidayat, S.Kom.'], ['gender' => 'L', 'teaching_subject' => 'Informatika', 'is_active' => true]);

    $subjectInfUmum = Subject::firstOrCreate(['name' => 'Informatika'], ['code' => 'INF-SMA', 'grade' => 'Fase E (Kelas X)', 'group' => 'Mata Pelajaran Wajib', 'kkm' => 75, 'is_active' => true]);
    $subjectInfLanjut = Subject::firstOrCreate(['name' => 'Informatika Tingkat Lanjut'], ['code' => 'INFL-SMA', 'grade' => 'Fase F (Kelas XI-XII)', 'group' => 'Mata Pelajaran Pilihan', 'kkm' => 75, 'is_active' => true]);

    // Simulasikan CourseClass nyasar hasil Sinkron Mapel sebelumnya (Rani Ramayanti mengajar Informatika di XI & XII)
    $strayXi = CourseClass::create(['subject_id' => $subjectInfUmum->id, 'class_id' => $classXi->id, 'teacher_id' => $teacherStray->id, 'academic_year_id' => $this->academicYear->id, 'kktp' => 75, 'is_active' => true]);
    $strayXii = CourseClass::create(['subject_id' => $subjectInfUmum->id, 'class_id' => $classXii->id, 'teacher_id' => $teacherStray->id, 'academic_year_id' => $this->academicYear->id, 'kktp' => 75, 'is_active' => true]);

    $realX = CourseClass::create(['subject_id' => $subjectInfUmum->id, 'class_id' => $classX->id, 'teacher_id' => $teacherX->id, 'academic_year_id' => $this->academicYear->id, 'kktp' => 75, 'is_active' => true]);
    $realXi = CourseClass::create(['subject_id' => $subjectInfLanjut->id, 'class_id' => $classXi->id, 'teacher_id' => $teacherXi->id, 'academic_year_id' => $this->academicYear->id, 'kktp' => 75, 'is_active' => true]);
    $realXii = CourseClass::create(['subject_id' => $subjectInfLanjut->id, 'class_id' => $classXii->id, 'teacher_id' => $teacherXii->id, 'academic_year_id' => $this->academicYear->id, 'kktp' => 75, 'is_active' => true]);

    $studentX = Student::create(['name' => 'Siswa Kelas Sepuluh', 'nisn' => '0091000001', 'nis' => '252610001', 'gender' => 'L', 'class_id' => $classX->id, 'academic_year_id' => $this->academicYear->id, 'is_active' => true]);
    $studentXi = Student::create(['name' => 'Siswa Kelas Sebelas', 'nisn' => '0091000002', 'nis' => '242510002', 'gender' => 'P', 'class_id' => $classXi->id, 'academic_year_id' => $this->academicYear->id, 'is_active' => true]);
    $studentXii = Student::create(['name' => 'Siswa Kelas Duabelas', 'nisn' => '0091000003', 'nis' => '232410003', 'gender' => 'L', 'class_id' => $classXii->id, 'academic_year_id' => $this->academicYear->id, 'is_active' => true]);

    $this->setting->update([
        'erapor_web_url' => 'https://erapor.sman1lengkong.school',
        'erapor_web_username' => 'administrator',
    ]);
    $this->setting->setEncryptedEraporWebPassword('administrator1');
    $this->setting->save();

    $buildLeger = static function (string $nama, string $nisn, string $nis, int $score): string {
        $ss = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" count="9" uniqueCount="9">'
            .'<si><t>NO</t></si><si><t>NAMA SISWA</t></si><si><t>NISN</t></si><si><t>NIS</t></si>'
            .'<si><t>MATA PELAJARAN</t></si><si><t>I</t></si>'
            .'<si><t>'.$nama.'</t></si><si><t>'.$nisn.'</t></si><si><t>'.$nis.'</t></si>'
            .'</sst>';
        $sh = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>'
            .'<row r="4"><c r="A4" t="s"><v>0</v></c><c r="B4" t="s"><v>1</v></c><c r="C4" t="s"><v>2</v></c><c r="D4" t="s"><v>3</v></c><c r="E4" t="s"><v>4</v></c></row>'
            .'<row r="5"><c r="E5" t="s"><v>5</v></c></row>'
            .'<row r="8"><c r="A8"><v>1</v></c><c r="B8" t="s"><v>6</v></c><c r="C8" t="s"><v>7</v></c><c r="D8" t="s"><v>8</v></c><c r="E8"><v>'.$score.'</v></c></row>'
            .'</sheetData></worksheet>';

        return PurePhpZip::buildBinary(['xl/sharedStrings.xml' => $ss, 'xl/worksheets/sheet1.xml' => $sh]);
    };

    $legerX = $buildLeger('Siswa Kelas Sepuluh', '0091000001', '252610001', 83);
    $legerXi = $buildLeger('Siswa Kelas Sebelas', '0091000002', '242510002', 88);
    $legerXii = $buildLeger('Siswa Kelas Duabelas', '0091000003', '232410003', 92);

    $descHtmlByPd = [
        'pd-x' => '<table><tbody><tr><td>1</td><td>Informatika</td><td></td><td></td><td></td><td></td>'
            .'<td>Mencapai Kompetensi dengan sangat baik dalam hal menerapkan berpikir komputasional dasar.</td>'
            .'<td></td></tr></tbody></table>',
        'pd-xi' => '<table><tbody><tr><td>1</td><td>Informatika</td><td></td><td></td><td></td><td></td>'
            .'<td>Mencapai Kompetensi dengan sangat baik dalam hal merancang algoritma tingkat lanjut.</td>'
            .'<td></td></tr></tbody></table>',
        'pd-xii' => '<table><tbody><tr><td>1</td><td>Informatika</td><td></td><td></td><td></td><td></td>'
            .'<td>Mencapai Kompetensi dengan sangat baik dalam hal memelihara struktur data program.</td>'
            .'<td></td></tr></tbody></table>',
    ];

    Http::preventStrayRequests();
    Http::fake([
        'https://erapor.sman1lengkong.school/login/login' => Http::response('Not Found', 404),
        'https://erapor.sman1lengkong.school/' => Http::response('<form action="login/cekuser"><input type="hidden" name="csrf_test_name" value="t2"><select id="semester"><option value="20261">2026/2027</option></select></form>', 200),
        'https://erapor.sman1lengkong.school/login/cekuser' => Http::response(json_encode(['type' => 'success']), 200),
        'https://erapor.sman1lengkong.school/dashboard/admin' => Http::response('<a href="logout">Keluar</a>', 200),
        'https://erapor.sman1lengkong.school/data_siswa' => Http::response('', 200),
        'https://erapor.sman1lengkong.school/data_sekolah' => Http::response('', 200),
        'https://erapor.sman1lengkong.school/tanggal_rapor' => Http::response('', 200),
        'https://erapor.sman1lengkong.school/data_kokurikuler' => Http::response('', 200),
        'https://erapor.sman1lengkong.school/map_mapel' => Http::response('', 200),
        'https://erapor.sman1lengkong.school/data_mapel' => Http::response('<table><tbody><tr><td>1</td><td>Informatika</td><td>I</td></tr></tbody></table>', 200),
        'https://erapor.sman1lengkong.school/leger_kelas' => Http::response('<select id="kelas"><option value="kx">X Merdeka 1</option><option value="kxi">XI Merdeka 1</option><option value="kxii">XII Merdeka 2</option></select>', 200),
        'https://erapor.sman1lengkong.school/liststatusnilai_kelas' => function (Request $req) {
            $label = match ($req->data()['kls'] ?? '') {
                'kx' => 'X Merdeka 1',
                'kxi' => 'XI Merdeka 1',
                default => 'XII Merdeka 2',
            };

            return Http::response('<table><tr><th>No</th><th>Nama Mapel</th></tr><tr><td>1</td><td>Informatika</td><td>'.$label.'</td><td>1 Data</td><td>1 Data</td></tr></table>', 200);
        },
        'https://erapor.sman1lengkong.school/list_perkemb_rapor' => function (Request $req) {
            return match ($req->data()['kls'] ?? '') {
                'kx' => Http::response('<table><tbody><tr><td>1</td><td>Siswa Kelas Sepuluh</td><td>0091000001</td><td>252610001</td><td>X Merdeka 1</td><td><button OnClick="cek_riwayatdeskripsi(\'pd-x\',\'10\',\'20261\')"></button></td></tr></tbody></table>', 200),
                'kxi' => Http::response('<table><tbody><tr><td>1</td><td>Siswa Kelas Sebelas</td><td>0091000002</td><td>242510002</td><td>XI Merdeka 1</td><td><button OnClick="cek_riwayatdeskripsi(\'pd-xi\',\'11\',\'20261\')"></button></td></tr></tbody></table>', 200),
                default => Http::response('<table><tbody><tr><td>1</td><td>Siswa Kelas Duabelas</td><td>0091000003</td><td>232410003</td><td>XII Merdeka 2</td><td><button OnClick="cek_riwayatdeskripsi(\'pd-xii\',\'12\',\'20261\')"></button></td></tr></tbody></table>', 200),
            };
        },
        'https://erapor.sman1lengkong.school/cek_fulldeskripsirapor6smt' => function (Request $req) use ($descHtmlByPd) {
            $pd = (string) ($req->data()['pdid'] ?? 'pd-xii');

            return Http::response($descHtmlByPd[$pd] ?? $descHtmlByPd['pd-xii'], 200);
        },
        'https://erapor.sman1lengkong.school/download_leger' => function (Request $req) {
            return match ($req->data()['idkelas'] ?? '') {
                'kx' => Http::response('excel/Leger/kx.xlsx', 200),
                'kxi' => Http::response('excel/Leger/kxi.xlsx', 200),
                default => Http::response('excel/Leger/kxii.xlsx', 200),
            };
        },
        'https://erapor.sman1lengkong.school/excel/Leger/kx.xlsx' => Http::response($legerX, 200),
        'https://erapor.sman1lengkong.school/excel/Leger/kxi.xlsx' => Http::response($legerXi, 200),
        'https://erapor.sman1lengkong.school/excel/Leger/kxii.xlsx' => Http::response($legerXii, 200),
        'https://erapor.sman1lengkong.school/buat_rapor_merdeka25' => Http::response('', 404),
    ]);

    $this->actingAs($this->user)->post(route('rapor_kurnas.backup_restore.direct_sync_from_erapor'))
        ->assertRedirect()
        ->assertSessionHas('success');

    // Nilai Informatika dari e-Rapor masuk ke Informatika (X) untuk Kelas X, dan Informatika Tingkat Lanjut untuk XI & XII
    expect(KurnasCourseScore::where('student_id', $studentX->id)->value('course_class_id'))->toBe($realX->id);
    expect(KurnasCourseScore::where('student_id', $studentXi->id)->value('course_class_id'))->toBe($realXi->id);
    expect(KurnasCourseScore::where('student_id', $studentXii->id)->value('course_class_id'))->toBe($realXii->id);

    // CourseClass nyasar (Rani Ramayanti mengajar Informatika di XI & XII) tidak menerima nilai sama sekali
    expect(KurnasCourseScore::whereIn('course_class_id', [$strayXi->id, $strayXii->id])->count())->toBe(0);

    // Tujuan Pembelajaran untuk XI dan XII menggunakan Informatika Tingkat Lanjut & guru Informatika, X tetap Informatika
    expect(KurnasLearningGoal::where('grade', 'XI')->where('subject_id', $subjectInfUmum->id)->exists())->toBeFalse();
    expect(KurnasLearningGoal::where('grade', 'XII')->where('subject_id', $subjectInfUmum->id)->exists())->toBeFalse();
    expect(KurnasLearningGoal::where('grade', 'XI')->where('subject_id', $subjectInfLanjut->id)->value('teacher_id'))->toBe($teacherXi->id);
    expect(KurnasLearningGoal::where('grade', 'XII')->where('subject_id', $subjectInfLanjut->id)->value('teacher_id'))->toBe($teacherXii->id);
    expect(KurnasLearningGoal::where('grade', 'X')->where('subject_id', $subjectInfUmum->id)->value('teacher_id'))->toBe($teacherX->id);
});

test('sinkron mapel membaca teaching_subject, memisahkan Informatika X vs XI/XII, dan tidak mengacak guru secara round-robin jika master sudah ada', function () {
    $classX = SchoolClass::create(['name' => 'X Merdeka 8', 'grade' => 'X', 'academic_year_id' => $this->academicYear->id, 'is_active' => true]);
    $classXi = SchoolClass::create(['name' => 'XI Merdeka 8', 'grade' => 'XI', 'academic_year_id' => $this->academicYear->id, 'is_active' => true]);
    $classXii = SchoolClass::create(['name' => 'XII Merdeka 8', 'grade' => 'XII', 'academic_year_id' => $this->academicYear->id, 'is_active' => true]);

    $teacherInggris = Teacher::firstOrCreate(['name' => 'Rani Ramayanti, S.Pd.'], ['gender' => 'P', 'teaching_subject' => 'Bahasa Inggris', 'is_active' => true]);
    $teacherInf = Teacher::firstOrCreate(['name' => 'Burhanudin Yusuf, S.Kom.'], ['gender' => 'L', 'teaching_subject' => 'Informatika', 'is_active' => true]);

    $subInf = Subject::firstOrCreate(['name' => 'Informatika'], ['code' => 'INF-SMA', 'grade' => 'Fase E (Kelas X)', 'group' => 'Mata Pelajaran Wajib', 'kkm' => 75, 'is_active' => true]);
    $subInfl = Subject::firstOrCreate(['name' => 'Informatika Tingkat Lanjut'], ['code' => 'INFL-SMA', 'grade' => 'Fase F (Kelas XI-XII)', 'group' => 'Mata Pelajaran Pilihan', 'kkm' => 75, 'is_active' => true]);
    $subAntrop = Subject::firstOrCreate(['name' => 'Antropologi'], ['code' => 'ANT-SMA', 'grade' => 'Fase F (Kelas XI-XII)', 'group' => 'Mata Pelajaran Pilihan', 'kkm' => 75, 'is_active' => true]);

    // Master kelas sudah terisi sebagian
    CourseClass::create(['subject_id' => $subInfl->id, 'class_id' => $classXii->id, 'teacher_id' => $teacherInf->id, 'academic_year_id' => $this->academicYear->id, 'kktp' => 75, 'is_active' => true]);

    $this->actingAs($this->user)->post(route('rapor_kurnas.sync_course_classes'))
        ->assertRedirect()
        ->assertSessionHas('success');

    // Kelas XI & XII tidak boleh dibuatkan mapel Informatika (khusus X)
    expect(CourseClass::whereIn('class_id', [$classXi->id, $classXii->id])->where('subject_id', $subInf->id)->exists())->toBeFalse();

    // Kelas X tidak boleh dibuatkan Informatika Tingkat Lanjut
    expect(CourseClass::where('class_id', $classX->id)->where('subject_id', $subInfl->id)->exists())->toBeFalse();

    // Kelas X mendapat Informatika dengan guru sesuai teaching_subject (Burhanudin, bukan Rani Ramayanti)
    expect(CourseClass::where('class_id', $classX->id)->where('subject_id', $subInf->id)->value('teacher_id'))->toBe($teacherInf->id);
    expect(CourseClass::where('class_id', $classXi->id)->where('subject_id', $subInfl->id)->value('teacher_id'))->toBe($teacherInf->id);

    // Mapel yang tidak punya guru pengampu di SISSMA1LE (Antropologi) tidak boleh asal diisi guru round-robin
    expect(CourseClass::where('subject_id', $subAntrop->id)->where('teacher_id', $teacherInggris->id)->exists())->toBeFalse();
});

test('migrasi pembersihan fase f menggabungkan nilai duplikat dari course nyasar ke informatika tingkat lanjut tanpa galat kolom', function () {
    $classXi = SchoolClass::create(['name' => 'XI Merdeka 2', 'grade' => 'XI', 'academic_year_id' => $this->academicYear->id, 'is_active' => true]);
    $classXii = SchoolClass::create(['name' => 'XII Merdeka 2', 'grade' => 'XII', 'academic_year_id' => $this->academicYear->id, 'is_active' => true]);

    $teacherStray = Teacher::firstOrCreate(['name' => 'Rani Ramayanti, S.Pd.'], ['gender' => 'P', 'teaching_subject' => 'Bahasa Inggris', 'is_active' => true]);
    $teacherXi = Teacher::firstOrCreate(['name' => 'Din Puji Abdu Jihad, S.Kom.'], ['gender' => 'L', 'teaching_subject' => 'Informatika', 'is_active' => true]);
    $teacherXii = Teacher::firstOrCreate(['name' => 'Rahmat Hidayat, S.Kom.'], ['gender' => 'L', 'teaching_subject' => 'Informatika', 'is_active' => true]);

    $subInf = Subject::firstOrCreate(['name' => 'Informatika'], ['code' => 'INF-SMA', 'grade' => 'Fase E (Kelas X)', 'group' => 'Mata Pelajaran Wajib', 'kkm' => 75, 'is_active' => true]);
    $subInfl = Subject::firstOrCreate(['name' => 'Informatika Tingkat Lanjut'], ['code' => 'INFL-SMA', 'grade' => 'Fase F (Kelas XI-XII)', 'group' => 'Mata Pelajaran Pilihan', 'kkm' => 75, 'is_active' => true]);

    $realXii = CourseClass::create(['subject_id' => $subInfl->id, 'class_id' => $classXii->id, 'teacher_id' => $teacherXii->id, 'academic_year_id' => $this->academicYear->id, 'kktp' => 75, 'is_active' => true]);
    $strayXii = CourseClass::create(['subject_id' => $subInf->id, 'class_id' => $classXii->id, 'teacher_id' => $teacherStray->id, 'academic_year_id' => $this->academicYear->id, 'kktp' => 75, 'is_active' => true]);

    $realXiAsInf = CourseClass::create(['subject_id' => $subInf->id, 'class_id' => $classXi->id, 'teacher_id' => $teacherXi->id, 'academic_year_id' => $this->academicYear->id, 'kktp' => 75, 'is_active' => true]);
    $strayXiInfl = CourseClass::create(['subject_id' => $subInfl->id, 'class_id' => $classXi->id, 'teacher_id' => $teacherStray->id, 'academic_year_id' => $this->academicYear->id, 'kktp' => 75, 'is_active' => true]);

    $studentXii = Student::create(['name' => 'Siswa XII Duplikat', 'nisn' => '0081110001', 'nis' => '232410101', 'gender' => 'L', 'class_id' => $classXii->id, 'academic_year_id' => $this->academicYear->id, 'is_active' => true]);
    $studentXi = Student::create(['name' => 'Siswa XI Pindah', 'nisn' => '0081110002', 'nis' => '242510102', 'gender' => 'P', 'class_id' => $classXi->id, 'academic_year_id' => $this->academicYear->id, 'is_active' => true]);

    // Simulasikan kondisi Hostinger: score placeholder/parsial sudah ada pada realXii sekaligus pada strayXii
    KurnasCourseScore::create([
        'course_class_id' => $realXii->id,
        'student_id' => $studentXii->id,
        'academic_year_id' => $this->academicYear->id,
        'semester' => '1',
        'score' => 0,
        'full_description' => null,
    ]);
    KurnasCourseScore::create([
        'course_class_id' => $strayXii->id,
        'student_id' => $studentXii->id,
        'academic_year_id' => $this->academicYear->id,
        'semester' => '1',
        'score' => 89,
        'full_description' => 'Mencapai Kompetensi dengan sangat baik dalam hal analisis data.',
        'optimal_tp_ids' => [1],
        'improvement_tp_ids' => [2],
    ]);
    KurnasCourseScore::create([
        'course_class_id' => $strayXiInfl->id,
        'student_id' => $studentXi->id,
        'academic_year_id' => $this->academicYear->id,
        'semester' => '1',
        'score' => 90,
        'full_description' => 'Mencapai Kompetensi dalam pemrograman.',
    ]);

    $migration = require database_path('migrations/2026_12_16_173713_cleanup_stray_informatika_course_classes_in_fase_f.php');
    $migration->up();

    expect(CourseClass::find($strayXii->id))->toBeNull();
    expect(CourseClass::find($strayXiInfl->id))->toBeNull();

    $mergedXii = KurnasCourseScore::where('course_class_id', $realXii->id)->where('student_id', $studentXii->id)->first();
    expect((float) ($mergedXii?->score ?? 0))->toBe(89.0);
    expect($mergedXii?->full_description)->toContain('analisis data');
    expect($mergedXii?->optimal_tp_ids)->toBe([1]);
    expect($mergedXii?->improvement_tp_ids)->toBe([2]);

    expect($realXiAsInf->fresh()->subject_id)->toBe($subInfl->id);
    expect(KurnasCourseScore::where('course_class_id', $realXiAsInf->id)->where('student_id', $studentXi->id)->value('score'))->toEqual('90.00');
});

test('status monitoring menampilkan jumlah rombel pada filter tingkat serta memfilter data per kelas rombel tertentu', function () {
    $classXi = SchoolClass::firstOrCreate(['name' => 'XI Merdeka Test 1'], ['grade' => 'XI', 'academic_year_id' => $this->academicYear->id, 'is_active' => true]);
    $classXii1 = SchoolClass::firstOrCreate(['name' => 'XII Merdeka Test 1'], ['grade' => 'XII', 'academic_year_id' => $this->academicYear->id, 'is_active' => true]);
    $classXii2 = SchoolClass::firstOrCreate(['name' => 'XII Merdeka Test 2'], ['grade' => 'XII', 'academic_year_id' => $this->academicYear->id, 'is_active' => true]);

    $teacher = Teacher::firstOrCreate(['name' => 'Rahmat Hidayat, S.Kom.'], ['gender' => 'L', 'teaching_subject' => 'Informatika', 'is_active' => true]);
    $subject = Subject::firstOrCreate(['name' => 'Informatika Tingkat Lanjut'], ['code' => 'INFL-SMA', 'grade' => 'Fase F (Kelas XI-XII)', 'group' => 'Mata Pelajaran Pilihan', 'kkm' => 75, 'is_active' => true]);

    CourseClass::create(['subject_id' => $subject->id, 'class_id' => $classXi->id, 'teacher_id' => $teacher->id, 'academic_year_id' => $this->academicYear->id, 'kktp' => 75, 'is_active' => true]);
    CourseClass::create(['subject_id' => $subject->id, 'class_id' => $classXii1->id, 'teacher_id' => $teacher->id, 'academic_year_id' => $this->academicYear->id, 'kktp' => 75, 'is_active' => true]);
    CourseClass::create(['subject_id' => $subject->id, 'class_id' => $classXii2->id, 'teacher_id' => $teacher->id, 'academic_year_id' => $this->academicYear->id, 'kktp' => 75, 'is_active' => true]);

    Student::create(['name' => 'Siswa XII Satu', 'nisn' => '0082220001', 'nis' => '232410201', 'gender' => 'L', 'class_id' => $classXii1->id, 'academic_year_id' => $this->academicYear->id, 'is_active' => true]);
    Student::create(['name' => 'Siswa XII Dua A', 'nisn' => '0082220002', 'nis' => '232410202', 'gender' => 'P', 'class_id' => $classXii2->id, 'academic_year_id' => $this->academicYear->id, 'is_active' => true]);
    Student::create(['name' => 'Siswa XII Dua B', 'nisn' => '0082220003', 'nis' => '232410203', 'gender' => 'L', 'class_id' => $classXii2->id, 'academic_year_id' => $this->academicYear->id, 'is_active' => true]);

    $totalAll = SchoolClass::count();
    $xiCount = SchoolClass::where('grade', 'XI')->count();
    $xiiCount = SchoolClass::where('grade', 'XII')->count();

    // 1. Default semua tingkat: menampilkan jumlah rombel per tingkat & opsi semua rombel
    $allResp = $this->actingAs($this->user)->get(route('rapor_kurnas.monitoring'));
    $allResp->assertOk()
        ->assertSee("Semua Tingkat ({$totalAll} Rombel)", false)
        ->assertSee("Tingkat XI (Fase F) — {$xiCount} Rombel", false)
        ->assertSee("Tingkat XII (Fase F) — {$xiiCount} Rombel", false)
        ->assertSee("Semua Rombel ({$totalAll} Kelas)", false)
        ->assertSee('XII Merdeka Test 2 (2 Siswa)', false);

    // 2. Filter tingkat XII + rombel XII Merdeka Test 2: hanya 1 rombel & course class milik kelas tersebut
    $filteredResp = $this->actingAs($this->user)->get(route('rapor_kurnas.monitoring', [
        'grade' => 'XII',
        'class_id' => $classXii2->id,
    ]));
    $filteredResp->assertOk()
        ->assertSee("Semua Rombel ({$xiiCount} Kelas)", false)
        ->assertViewHas('selectedClassId', $classXii2->id)
        ->assertViewHas('totalCourseClasses', CourseClass::where('class_id', $classXii2->id)->where('is_active', true)->count());

    $homeroomRows = $filteredResp->viewData('homeroomMonitoring');
    expect(count($homeroomRows))->toBe(1);
    expect($homeroomRows[0]['class']->id)->toBe($classXii2->id);
    expect($homeroomRows[0]['total_students'])->toBe(2);

    // 3. Jika pindah ke tingkat XI sambil membawa class_id milik XII, filter rombel otomatis reset ke all
    $xiClassIds = SchoolClass::where('grade', 'XI')->pluck('id');
    $switchGradeResp = $this->actingAs($this->user)->get(route('rapor_kurnas.monitoring', [
        'grade' => 'XI',
        'class_id' => $classXii2->id,
    ]));
    $switchGradeResp->assertOk()
        ->assertViewHas('selectedClassId', 'all')
        ->assertViewHas('totalCourseClasses', CourseClass::whereIn('class_id', $xiClassIds)->where('is_active', true)->count());
});

test('sinkronisasi bertahap web e-rapor (prepare -> chunk -> finalize) berjalan per kelas tanpa memotong tp kelas lain', function () {
    $classXi = SchoolClass::create(['name' => 'XI Chunk 1', 'grade' => 'XI', 'academic_year_id' => $this->academicYear->id, 'is_active' => true]);
    $classXii = SchoolClass::create(['name' => 'XII Chunk 2', 'grade' => 'XII', 'academic_year_id' => $this->academicYear->id, 'is_active' => true]);

    $teacher = Teacher::firstOrCreate(['name' => 'Rahmat Hidayat, S.Kom.'], ['gender' => 'L', 'teaching_subject' => 'Informatika', 'is_active' => true]);
    $subInfl = Subject::firstOrCreate(['name' => 'Informatika Tingkat Lanjut'], ['code' => 'INFL-SMA', 'grade' => 'Fase F (Kelas XI-XII)', 'group' => 'Mata Pelajaran Pilihan', 'kkm' => 75, 'is_active' => true]);
    $subDummy = Subject::firstOrCreate(['name' => 'Mapel Stale'], ['code' => 'STL-TST', 'grade' => 'XII', 'group' => 'B', 'kkm' => 75, 'is_active' => true]);

    $staleGoal = KurnasLearningGoal::create([
        'subject_id' => $subDummy->id,
        'teacher_id' => $teacher->id,
        'fase' => 'F',
        'grade' => 'XII',
        'semester' => '1',
        'code' => 'TP-STALE',
        'description' => 'tp usang yang harus dipangkas saat finalize',
        'is_active' => true,
    ]);

    $courseXi = CourseClass::create(['subject_id' => $subInfl->id, 'class_id' => $classXi->id, 'teacher_id' => $teacher->id, 'academic_year_id' => $this->academicYear->id, 'kktp' => 75, 'is_active' => true]);
    $courseXii = CourseClass::create(['subject_id' => $subInfl->id, 'class_id' => $classXii->id, 'teacher_id' => $teacher->id, 'academic_year_id' => $this->academicYear->id, 'kktp' => 75, 'is_active' => true]);

    $studentXi = Student::create(['name' => 'Siswa Chunk XI', 'nisn' => '0093330001', 'nis' => '242510301', 'gender' => 'P', 'class_id' => $classXi->id, 'academic_year_id' => $this->academicYear->id, 'is_active' => true]);
    $studentXii = Student::create(['name' => 'Siswa Chunk XII', 'nisn' => '0093330002', 'nis' => '232410302', 'gender' => 'L', 'class_id' => $classXii->id, 'academic_year_id' => $this->academicYear->id, 'is_active' => true]);

    $this->setting->update([
        'erapor_web_url' => 'https://erapor.sman1lengkong.school',
        'erapor_web_username' => 'administrator',
    ]);
    $this->setting->setEncryptedEraporWebPassword('administrator1');
    $this->setting->save();

    $buildLeger = static function (string $nama, string $nisn, string $nis, int $score): string {
        $ss = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" count="9" uniqueCount="9">'
            .'<si><t>NO</t></si><si><t>NAMA SISWA</t></si><si><t>NISN</t></si><si><t>NIS</t></si>'
            .'<si><t>MATA PELAJARAN</t></si><si><t>I</t></si>'
            .'<si><t>'.$nama.'</t></si><si><t>'.$nisn.'</t></si><si><t>'.$nis.'</t></si>'
            .'</sst>';
        $sh = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>'
            .'<row r="4"><c r="A4" t="s"><v>0</v></c><c r="B4" t="s"><v>1</v></c><c r="C4" t="s"><v>2</v></c><c r="D4" t="s"><v>3</v></c><c r="E4" t="s"><v>4</v></c></row>'
            .'<row r="5"><c r="E5" t="s"><v>5</v></c></row>'
            .'<row r="8"><c r="A8"><v>1</v></c><c r="B8" t="s"><v>6</v></c><c r="C8" t="s"><v>7</v></c><c r="D8" t="s"><v>8</v></c><c r="E8"><v>'.$score.'</v></c></row>'
            .'</sheetData></worksheet>';

        return PurePhpZip::buildBinary(['xl/sharedStrings.xml' => $ss, 'xl/worksheets/sheet1.xml' => $sh]);
    };

    $legerXi = $buildLeger('Siswa Chunk XI', '0093330001', '242510301', 86);
    $legerXii = $buildLeger('Siswa Chunk XII', '0093330002', '232410302', 93);

    Http::preventStrayRequests();
    Http::fake([
        'https://erapor.sman1lengkong.school/login/login' => Http::response('Not Found', 404),
        'https://erapor.sman1lengkong.school/' => Http::response('<form action="login/cekuser"><input type="hidden" name="csrf_test_name" value="tc"><select id="semester"><option value="20261">2026/2027</option></select></form>', 200),
        'https://erapor.sman1lengkong.school/login/cekuser' => Http::response(json_encode(['type' => 'success']), 200),
        'https://erapor.sman1lengkong.school/dashboard/admin' => Http::response('<a href="logout">Keluar</a>', 200),
        'https://erapor.sman1lengkong.school/data_siswa' => Http::response('', 200),
        'https://erapor.sman1lengkong.school/data_sekolah' => Http::response('', 200),
        'https://erapor.sman1lengkong.school/tanggal_rapor' => Http::response('', 200),
        'https://erapor.sman1lengkong.school/data_kokurikuler' => Http::response('', 200),
        'https://erapor.sman1lengkong.school/map_mapel' => Http::response('', 200),
        'https://erapor.sman1lengkong.school/data_mapel' => Http::response('<table><tbody><tr><td>1</td><td>Informatika</td><td>I</td></tr></tbody></table>', 200),
        'https://erapor.sman1lengkong.school/leger_kelas' => Http::response('<select id="kelas"><option value="cxi">XI Chunk 1</option><option value="cxii">XII Chunk 2</option></select>', 200),
        'https://erapor.sman1lengkong.school/liststatusnilai_kelas' => function (Request $req) {
            $lbl = ($req->data()['kls'] ?? '') === 'cxi' ? 'XI Chunk 1' : 'XII Chunk 2';

            return Http::response('<table><tr><th>No</th><th>Nama Mapel</th></tr><tr><td>1</td><td>Informatika</td><td>'.$lbl.'</td><td>1 Data</td><td>1 Data</td></tr></table>', 200);
        },
        'https://erapor.sman1lengkong.school/list_perkemb_rapor' => function (Request $req) {
            if (($req->data()['kls'] ?? '') === 'cxi') {
                return Http::response('<table><tbody><tr><td>1</td><td>Siswa Chunk XI</td><td>0093330001</td><td>242510301</td><td>XI Chunk 1</td><td><button OnClick="cek_riwayatdeskripsi(\'pd-c1\',\'11\',\'20261\')"></button></td></tr></tbody></table>', 200);
            }

            return Http::response('<table><tbody><tr><td>1</td><td>Siswa Chunk XII</td><td>0093330002</td><td>232410302</td><td>XII Chunk 2</td><td><button OnClick="cek_riwayatdeskripsi(\'pd-c2\',\'12\',\'20261\')"></button></td></tr></tbody></table>', 200);
        },
        'https://erapor.sman1lengkong.school/cek_fulldeskripsirapor6smt' => function (Request $req) {
            if (($req->data()['pdid'] ?? '') === 'pd-c1') {
                return Http::response('<table><tbody><tr><td>1</td><td>Informatika</td><td></td><td></td><td></td><td></td><td>Mencapai Kompetensi dengan sangat baik dalam hal menyusun algoritma dasar kelas XI.</td><td></td></tr></tbody></table>', 200);
            }

            return Http::response('<table><tbody><tr><td>1</td><td>Informatika</td><td></td><td></td><td></td><td></td><td>Mencapai Kompetensi dengan sangat baik dalam hal merancang program kompleks kelas XII.</td><td></td></tr></tbody></table>', 200);
        },
        'https://erapor.sman1lengkong.school/download_leger' => function (Request $req) {
            return ($req->data()['idkelas'] ?? '') === 'cxi'
                ? Http::response('excel/Leger/cxi.xlsx', 200)
                : Http::response('excel/Leger/cxii.xlsx', 200);
        },
        'https://erapor.sman1lengkong.school/excel/Leger/cxi.xlsx' => Http::response($legerXi, 200),
        'https://erapor.sman1lengkong.school/excel/Leger/cxii.xlsx' => Http::response($legerXii, 200),
        'https://erapor.sman1lengkong.school/buat_rapor_merdeka25' => Http::response('', 404),
    ]);

    // Tahap 1: Prepare
    $prepResp = $this->actingAs($this->user)->postJson(route('rapor_kurnas.backup_restore.web_sync.prepare'), [
        'sync_all' => 1,
    ]);
    $prepResp->assertOk()->assertJsonPath('ok', true)->assertJsonPath('mode', 'chunked');
    $syncToken = $prepResp->json('sync_token');
    $classesQueue = $prepResp->json('classes');
    expect($syncToken)->toHaveLength(32);
    expect(count($classesQueue))->toBe(2);

    // Tahap 2a: Batch Kelas XI Chunk 1 (belum boleh menghapus TP usang atau TP lain)
    $this->actingAs($this->user)->postJson(route('rapor_kurnas.backup_restore.web_sync.chunk'), [
        'sync_token' => $syncToken,
        'kelas_uuids' => ['cxi'],
    ])->assertOk()->assertJsonPath('ok', true);

    expect(KurnasLearningGoal::where('grade', 'XI')->where('subject_id', $subInfl->id)->exists())->toBeTrue();
    expect(KurnasLearningGoal::find($staleGoal->id))->not->toBeNull();

    // Tahap 2b: Batch Kelas XII Chunk 2 (TP kelas XI tetap terjaga!)
    $this->actingAs($this->user)->postJson(route('rapor_kurnas.backup_restore.web_sync.chunk'), [
        'sync_token' => $syncToken,
        'kelas_uuids' => ['cxii'],
    ])->assertOk()->assertJsonPath('ok', true);

    expect(KurnasLearningGoal::where('grade', 'XI')->where('subject_id', $subInfl->id)->exists())->toBeTrue();
    expect(KurnasLearningGoal::where('grade', 'XII')->where('subject_id', $subInfl->id)->exists())->toBeTrue();

    // Tahap 3: Finalize (baru pangkas TP stale, perbarui checklist TP, flash summary)
    $finResp = $this->actingAs($this->user)->postJson(route('rapor_kurnas.backup_restore.web_sync.finalize'), [
        'sync_token' => $syncToken,
    ]);
    $finResp->assertOk()
        ->assertJsonPath('ok', true)
        ->assertJsonPath('summary.scores_synced', 2)
        ->assertJsonPath('summary.learning_goals_synced', 2)
        ->assertSessionHas('success');

    expect(KurnasLearningGoal::find($staleGoal->id))->toBeNull();
    expect(KurnasCourseScore::where('student_id', $studentXi->id)->where('course_class_id', $courseXi->id)->value('score'))->toEqual('86.00');
    expect(KurnasCourseScore::where('student_id', $studentXii->id)->where('course_class_id', $courseXii->id)->value('score'))->toEqual('93.00');
});

test('paritas e-rapor sma 2025.1: toggle publikasi rapor siswa hanya untuk admin dan wakasek kurikulum', function () {
    $guruUser = User::factory()->create(['role' => 'teacher', 'roles' => ['teacher']]);

    $this->actingAs($guruUser)
        ->post(route('rapor_kurnas.toggle_publish'))
        ->assertForbidden();

    expect((bool) KurnasSetting::firstOrFail()->is_published_to_students)->toBeTrue();

    $this->actingAs($this->user)
        ->post(route('rapor_kurnas.toggle_publish'))
        ->assertRedirect();

    expect((bool) KurnasSetting::firstOrFail()->is_published_to_students)->toBeFalse();

    $this->actingAs($this->user)
        ->post(route('rapor_kurnas.toggle_publish'))
        ->assertRedirect();

    expect((bool) KurnasSetting::firstOrFail()->is_published_to_students)->toBeTrue();
});

test('paritas e-rapor sma 2025.1: wali kelas mengakses update data siswa dan foto siswa kelas binaannya saja', function () {
    $classA = SchoolClass::create(['name' => 'XI Merdeka A', 'grade' => 'XI', 'academic_year_id' => $this->academicYear->id, 'is_active' => true]);
    $classB = SchoolClass::create(['name' => 'XI Merdeka B', 'grade' => 'XI', 'academic_year_id' => $this->academicYear->id, 'is_active' => true]);

    $walasUser = User::factory()->create(['role' => 'teacher', 'roles' => ['teacher', 'wali_kelas']]);
    $walasTeacher = Teacher::create(['user_id' => $walasUser->id, 'name' => 'Walas Kelas A', 'is_active' => true]);
    $classA->update(['homeroom_teacher_id' => $walasTeacher->id]);

    $studentA = Student::create([
        'name' => 'Siswa Binaan Kelas A',
        'nisn' => '0089000001',
        'nis' => '242590001',
        'gender' => 'P',
        'class_id' => $classA->id,
        'academic_year_id' => $this->academicYear->id,
        'is_active' => true,
    ]);
    $studentB = Student::create([
        'name' => 'Siswa Kelas B Lainnya',
        'nisn' => '0089000002',
        'nis' => '242590002',
        'gender' => 'L',
        'class_id' => $classB->id,
        'academic_year_id' => $this->academicYear->id,
        'is_active' => true,
    ]);

    $this->actingAs($walasUser)->get(route('rapor_kurnas.references', ['tab' => 'siswa']))
        ->assertOk()
        ->assertSee('Update Data Siswa', false)
        ->assertSee($studentA->name, false)
        ->assertDontSee($studentB->name, false);

    $this->actingAs($walasUser)->get(route('rapor_kurnas.references', ['tab' => 'fotosiswa']))
        ->assertOk()
        ->assertSee($studentA->name, false)
        ->assertDontSee($studentB->name, false);

    $this->actingAs($walasUser)->get(route('rapor_kurnas.references.student_complement.template'))
        ->assertOk();

    // Tab master Admin tetap diblokir untuk Wali Kelas
    $this->actingAs($walasUser)->get(route('rapor_kurnas.references', ['tab' => 'sekolah']))->assertForbidden();
    $this->actingAs($walasUser)->get(route('rapor_kurnas.references', ['tab' => 'guru']))->assertForbidden();
});

test('paritas e-rapor sma 2025.1: status penilaian menyaring data sesuai peran guru mapel dan wali kelas', function () {
    $classA = SchoolClass::create(['name' => 'X Status A', 'grade' => 'X', 'academic_year_id' => $this->academicYear->id, 'is_active' => true]);
    $classB = SchoolClass::create(['name' => 'X Status B', 'grade' => 'X', 'academic_year_id' => $this->academicYear->id, 'is_active' => true]);
    $subject = Subject::create(['name' => 'Kimia Status', 'code' => 'KIMST', 'category' => 'umum', 'is_active' => true]);

    $pureGuruUser = User::factory()->create(['role' => 'teacher', 'roles' => ['teacher']]);
    $pureTeacher = Teacher::create(['user_id' => $pureGuruUser->id, 'name' => 'Guru Kimia Murni', 'is_active' => true]);

    $walasUser = User::factory()->create(['role' => 'teacher', 'roles' => ['teacher', 'wali_kelas']]);
    $walasTeacher = Teacher::create(['user_id' => $walasUser->id, 'name' => 'Walas Status A', 'is_active' => true]);
    $classA->update(['homeroom_teacher_id' => $walasTeacher->id]);

    CourseClass::create([
        'subject_id' => $subject->id,
        'class_id' => $classA->id,
        'teacher_id' => $pureTeacher->id,
        'academic_year_id' => $this->academicYear->id,
        'is_active' => true,
    ]);

    // Guru mapel murni hanya melihat tab guru mapel tanpa tab walas/kokurikuler
    $this->actingAs($pureGuruUser)->get(route('rapor_kurnas.monitoring'))
        ->assertOk()
        ->assertSee('Status Guru Mata Pelajaran', false)
        ->assertDontSee('Status Wali Kelas', false)
        ->assertDontSee('Status Kokurikuler', false);

    // Wali kelas melihat monitoring kelas binaannya saja (tab walas & kokurikuler kelas tampil, filter tingkat disembunyikan)
    $this->actingAs($walasUser)->get(route('rapor_kurnas.monitoring'))
        ->assertOk()
        ->assertSee('Status Wali Kelas', false)
        ->assertSee('X Status A', false)
        ->assertDontSee('Filter Tingkat:', false);
});

test('paritas e-rapor sma 2025.1: tp optimal dan peningkatan saling eksklusif pada satu tp yang sama', function () {
    $class = SchoolClass::create(['name' => 'XI Eksklusif', 'grade' => 'XI', 'academic_year_id' => $this->academicYear->id, 'is_active' => true]);
    $subject = Subject::create(['name' => 'Fisika Eksklusif', 'code' => 'FISEK', 'category' => 'pilihan', 'is_active' => true]);
    $teacherUser = User::factory()->create(['role' => 'teacher', 'roles' => ['teacher']]);
    $teacher = Teacher::create(['user_id' => $teacherUser->id, 'name' => 'Guru Fisika', 'is_active' => true]);

    $student = Student::create([
        'name' => 'Bima Fisika',
        'nisn' => '0085550001',
        'nis' => '242555001',
        'gender' => 'L',
        'class_id' => $class->id,
        'academic_year_id' => $this->academicYear->id,
        'is_active' => true,
    ]);

    $course = CourseClass::create([
        'subject_id' => $subject->id,
        'class_id' => $class->id,
        'teacher_id' => $teacher->id,
        'academic_year_id' => $this->academicYear->id,
        'is_active' => true,
    ]);

    $tp1 = KurnasLearningGoal::create([
        'academic_year_id' => $this->academicYear->id,
        'semester' => 1,
        'subject_id' => $subject->id,
        'grade' => 'XI',
        'description' => 'Menganalisis kinematika gerak lurus.',
        'order' => 1,
        'is_active' => true,
    ]);
    $tp2 = KurnasLearningGoal::create([
        'academic_year_id' => $this->academicYear->id,
        'semester' => 1,
        'subject_id' => $subject->id,
        'grade' => 'XI',
        'description' => 'Menerapkan hukum dinamika Newton.',
        'order' => 2,
        'is_active' => true,
    ]);

    // Kirim TP1 secara bersamaan di optimal_tp dan improvement_tp; server harus menjadikannya eksklusif (TP1 hanya di optimal)
    $this->actingAs($teacherUser)->post(route('rapor_kurnas.scores.store'), [
        'course_class_id' => $course->id,
        'scores' => [
            [
                'student_id' => $student->id,
                'score' => 88,
                'optimal_tp' => [$tp1->id],
                'improvement_tp' => [$tp1->id, $tp2->id],
            ],
        ],
    ])->assertRedirect();

    $saved = KurnasCourseScore::where('course_class_id', $course->id)
        ->where('student_id', $student->id)
        ->firstOrFail();

    expect($saved->optimal_tp_ids)->toBe([$tp1->id]);
    expect($saved->improvement_tp_ids)->toBe([$tp2->id]);
});

test('tab kokurikuler dan diploma merender x-data valid serta panel daftar tema, kelompok, dan input nilai wali kelas berfungsi normal', function () {
    $class = SchoolClass::create(['name' => 'X Koku UI', 'grade' => 'X', 'academic_year_id' => $this->academicYear->id, 'is_active' => true]);
    $classXii = SchoolClass::create(['name' => 'XII Koku UI', 'grade' => 'XII', 'academic_year_id' => $this->academicYear->id, 'is_active' => true]);
    $walasUser = User::factory()->create(['role' => 'guru', 'roles' => ['guru', 'wali_kelas']]);
    $walasTeacher = Teacher::create(['user_id' => $walasUser->id, 'name' => 'Walas X Koku UI', 'is_active' => true]);
    $class->update(['homeroom_teacher_id' => $walasTeacher->id]);

    Student::create([
        'name' => 'Raka Kokurikuler',
        'nisn' => '0089112201',
        'nis' => '2425112201',
        'gender' => 'L',
        'class_id' => $class->id,
        'academic_year_id' => $this->academicYear->id,
        'is_active' => true,
    ]);

    $this->setting->update([
        'is_locked' => false,
        'cocurricular_themes' => [['name' => 'Selasa Bersih UI', 'active' => true]],
    ]);

    KurnasCocurricularProject::create([
        'academic_year_id' => $this->academicYear->id,
        'semester' => 1,
        'grade' => 'X',
        'fase' => 'E',
        'theme' => 'Selasa Bersih UI',
        'title' => 'Gerakan Selasa Bersih',
        'description' => 'Membiasakan kebersihan lingkungan.',
        'target_dimensions' => ['Kemandirian'],
    ]);

    // 1. Admin membuka tab themes: tidak boleh ada broken x-data="{ activeTab: "themes" }" maupun x-cloak yang mengunci panel
    $adminResp = $this->actingAs($this->user)->get(route('rapor_kurnas.cocurricular', ['tab' => 'themes']));
    $adminResp->assertOk()
        ->assertSee("x-data=\"{ activeTab: 'themes' }\"", false)
        ->assertDontSee('x-data="{ activeTab: "', false)
        ->assertDontSee('id="panel-cocurricular-themes" :class="{ \'hidden\': activeTab !== \'themes\' }" class="bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-2xl shadow-xs overflow-hidden hidden"', false)
        ->assertSee('window.switchCocurricularTab', false)
        ->assertSee('Selasa Bersih UI', false)
        ->assertSee('Gerakan Selasa Bersih', false);

    // 2. Wali Kelas dapat melihat Daftar Tema, Kegiatan & Kelompok Kokurikuler, serta tombol Simpan Capaian Kokurikuler
    $walasResp = $this->actingAs($walasUser)->get(route('rapor_kurnas.cocurricular'));
    $walasResp->assertOk()
        ->assertSee("x-data=\"{ activeTab: 'scores' }\"", false)
        ->assertDontSee('x-data="{ activeTab: "', false)
        ->assertSee('window.switchCocurricularTab', false)
        ->assertSee('Selasa Bersih UI', false)
        ->assertSee('Gerakan Selasa Bersih', false)
        ->assertSee('Simpan Capaian Kokurikuler', false);

    // 3. Halaman SKL & Ijazah juga merender x-data valid single-quoted
    $this->actingAs($this->user)->get(route('rapor_kurnas.diploma', ['class_id' => $classXii->id]))
        ->assertOk()
        ->assertSee("x-data=\"{ activeTab: 'numbers' }\"", false)
        ->assertDontSee('x-data="{ activeTab: "', false);
});

test('admin dapat memilih tampilkan atau jangan tampilkan rapor kurnas bagi akun siswa, orang tua login, dan portal orang tua tanpa login', function () {
    $class = SchoolClass::create(['name' => 'XI Publikasi', 'grade' => 'XI', 'academic_year_id' => $this->academicYear->id, 'is_active' => true]);
    $subject = Subject::create(['name' => 'Matematika Lanjut Pub', 'code' => 'MTKPUB', 'category' => 'pilihan', 'is_active' => true]);

    $teacherUser = User::factory()->create(['role' => 'guru', 'roles' => ['guru', 'wali_kelas']]);
    $teacher = Teacher::create(['user_id' => $teacherUser->id, 'name' => 'Walas Publikasi', 'is_active' => true]);
    $class->update(['homeroom_teacher_id' => $teacher->id]);

    $studentUser = User::factory()->create(['role' => 'siswa', 'roles' => ['siswa']]);
    $student = Student::create([
        'user_id' => $studentUser->id,
        'name' => 'Rani Siswi Uji',
        'nisn' => '0087771122',
        'nis' => '242577112',
        'gender' => 'P',
        'class_id' => $class->id,
        'academic_year_id' => $this->academicYear->id,
        'is_active' => true,
    ]);

    $parentUser = User::factory()->create(['role' => 'orang_tua', 'roles' => ['orang_tua']]);
    ParentGuardian::create([
        'user_id' => $parentUser->id,
        'student_id' => $student->id,
        'name' => 'Orang Tua Rani',
        'relationship' => 'Ibu',
    ]);

    $course = CourseClass::create([
        'subject_id' => $subject->id,
        'class_id' => $class->id,
        'teacher_id' => $teacher->id,
        'academic_year_id' => $this->academicYear->id,
        'is_active' => true,
    ]);

    KurnasCourseScore::create([
        'course_class_id' => $course->id,
        'student_id' => $student->id,
        'academic_year_id' => $this->academicYear->id,
        'semester' => 1,
        'score' => 91,
        'predicate' => 'A',
        'optimal_description' => 'Sangat menguasai kalkulus diferensial rahasia.',
    ]);

    KurnasHomeroomRecord::create([
        'student_id' => $student->id,
        'school_class_id' => $class->id,
        'academic_year_id' => $this->academicYear->id,
        'semester' => 1,
        'sick' => 1,
        'permission' => 0,
        'absent' => 0,
        'note' => 'Catatan rahasia wali kelas sebelum publikasi.',
    ]);

    KurnasTranscript::create([
        'student_id' => $student->id,
        'is_eligible_snbp' => true,
        'status_graduation' => 'Lulus',
    ]);

    // 1. Admin memilih "Jangan Tampilkan" via toggle_publish (published=0)
    $this->actingAs($this->user)->post(route('rapor_kurnas.toggle_publish'), ['published' => '0'])->assertRedirect();
    expect(KurnasSetting::isPublishedToStudents())->toBeFalse();

    // Siswa login tidak melihat menu/nilai & ditolak pada route cetak langsung
    $this->actingAs($studentUser)->get(route('dashboard'))
        ->assertOk()
        ->assertDontSee(route('rapor_kurnas.my_report'), false);

    $this->actingAs($studentUser)->get(route('rapor_kurnas.my_report'))
        ->assertOk()
        ->assertSee('Rapor Kurnas Belum Ditampilkan', false)
        ->assertDontSee('Matematika Lanjut Pub', false)
        ->assertDontSee('Sangat menguasai kalkulus diferensial rahasia.', false);

    $this->actingAs($studentUser)->get(route('rapor_kurnas.print_academic', $student->id))->assertForbidden();
    $this->actingAs($studentUser)->get(route('rapor_kurnas.print_full', $student->id))->assertForbidden();
    $this->actingAs($studentUser)->get(route('rapor_kurnas.print_cocurricular', $student->id))->assertForbidden();

    // Orang tua login tidak melihat kartu rapor & ditolak cetak langsung
    $this->actingAs($parentUser)->get(route('dashboard'))
        ->assertOk()
        ->assertDontSee(route('rapor_kurnas.my_report'), false);

    $this->actingAs($parentUser)->get(route('rapor_kurnas.my_report'))
        ->assertOk()
        ->assertSee('Rapor Kurnas Belum Ditampilkan', false)
        ->assertDontSee('Matematika Lanjut Pub', false);

    $this->actingAs($parentUser)->get(route('rapor_kurnas.print_academic', $student->id))->assertForbidden();

    // Portal Orang Tua Tanpa Login (/portal-ortu) juga menyembunyikan Rapor Kurnas
    $this->get(route('parent.portal', ['nisn' => $student->nisn, 'tab' => 'kurnas']))
        ->assertOk()
        ->assertSee('Rapor Kurnas Belum Ditampilkan', false)
        ->assertDontSee('Sangat menguasai kalkulus diferensial rahasia.', false)
        ->assertDontSee('91.0', false)
        ->assertDontSee('Catatan rahasia wali kelas sebelum publikasi.', false)
        ->assertDontSee('ELIGIBLE SNBP', false)
        ->assertDontSee('data-portal-tab-btn="kurnas"', false);

    // Admin dan Wali Kelas tetap bisa mencetak rapor siswa kapan saja
    $this->actingAs($this->user)->get(route('rapor_kurnas.print_academic', $student->id))->assertOk();
    $this->actingAs($teacherUser)->get(route('rapor_kurnas.print_academic', $student->id))->assertOk();

    // 2. Admin memilih "Tampilkan" via Pengaturan atau toggle_publish (published=1)
    $this->actingAs($this->user)->post(route('rapor_kurnas.toggle_publish'), ['published' => '1'])->assertRedirect();
    expect(KurnasSetting::isPublishedToStudents())->toBeTrue();

    // Siswa, Orang Tua Login, & Portal Orang Tua Tanpa Login langsung dapat melihat kembali Rapor Kurnas
    $this->actingAs($studentUser)->get(route('dashboard'))
        ->assertOk()
        ->assertSee(route('rapor_kurnas.my_report'), false);

    $this->actingAs($studentUser)->get(route('rapor_kurnas.my_report'))
        ->assertOk()
        ->assertSee('Matematika Lanjut Pub', false);

    $this->actingAs($studentUser)->get(route('rapor_kurnas.print_academic', $student->id))->assertOk();

    $this->actingAs($parentUser)->get(route('dashboard'))
        ->assertOk()
        ->assertSee(route('rapor_kurnas.my_report'), false);

    $this->get(route('parent.portal', ['nisn' => $student->nisn, 'tab' => 'kurnas']))
        ->assertOk()
        ->assertSee('data-portal-tab-btn="kurnas"', false)
        ->assertSee('Matematika Lanjut Pub', false)
        ->assertSee('ELIGIBLE SNBP', false);
});

test('tarik web e-rapor 2025.1 menyelaraskan catatan wali kelas, ketidakhadiran, ekskul alias, kokurikuler pdf, membersihkan data usang, dan bebas teks mengarang', function () {
    $class = SchoolClass::create(['name' => 'XI Merdeka 9', 'grade' => 'XI', 'academic_year_id' => $this->academicYear->id, 'is_active' => true]);

    $extraVolly = Extracurricular::firstOrCreate(['name' => 'Volley Ball']);
    $extraBand = Extracurricular::firstOrCreate(['name' => 'Band']);
    $extraFutsal = Extracurricular::firstOrCreate(['name' => 'Futsal']);

    $teacherPdf = Teacher::firstOrCreate(['name' => 'Dewi Anggraini, S.Pd.'], ['gender' => 'P', 'is_active' => true]);
    $subjPdf = Subject::firstOrCreate(['code' => 'BIN-PDF'], ['name' => 'Bahasa Indonesia', 'group' => 'A', 'kkm' => 75, 'is_active' => true]);
    $coursePdf = CourseClass::create([
        'subject_id' => $subjPdf->id,
        'class_id' => $class->id,
        'teacher_id' => $teacherPdf->id,
        'academic_year_id' => $this->academicYear->id,
        'kktp' => 75,
        'is_active' => true,
    ]);

    $projSelasa = KurnasCocurricularProject::create([
        'academic_year_id' => $this->academicYear->id,
        'semester' => '1',
        'grade' => 'XI',
        'fase' => 'F',
        'title' => 'Selasa Bersih',
        'theme' => 'Selasa Bersih',
        'target_dimensions' => ['Kemandirian', 'Kesehatan'],
    ]);

    $student1 = Student::create([
        'name' => 'Bima Santoso',
        'nisn' => '0108880011',
        'nis' => '252610011',
        'gender' => 'L',
        'class_id' => $class->id,
        'academic_year_id' => $this->academicYear->id,
        'is_active' => true,
    ]);
    $userStudent2 = User::factory()->create(['name' => 'Citra Lestari', 'role' => 'student', 'roles' => ['student']]);
    $student2 = Student::create([
        'name' => 'Citra Lestari',
        'user_id' => $userStudent2->id,
        'nisn' => '0108880012',
        'nis' => '252610012',
        'gender' => 'P',
        'class_id' => $class->id,
        'academic_year_id' => $this->academicYear->id,
        'is_active' => true,
    ]);

    // Data usang / mengarang pada siswa 2 sebelum sync ulang dari e-Rapor
    KurnasHomeroomRecord::create([
        'school_class_id' => $class->id,
        'student_id' => $student2->id,
        'academic_year_id' => $this->academicYear->id,
        'semester' => '1',
        'sick' => 9,
        'permission' => 4,
        'absent' => 2,
        'note' => 'Catatan wali kelas lama yang harus dibersihkan.',
    ]);
    KurnasExtracurricularScore::create([
        'extracurricular_id' => $extraFutsal->id,
        'student_id' => $student2->id,
        'academic_year_id' => $this->academicYear->id,
        'semester' => '1',
        'predicate' => 'Sangat Baik',
        'description' => 'Ekskul lama sebelum keluar.',
    ]);
    KurnasCocurricularScore::create([
        'project_id' => $projSelasa->id,
        'student_id' => $student2->id,
        'dimension_scores' => ['Kemandirian' => 'Cakap'],
        'generated_description' => 'Deskripsi kokurikuler lama sebelum dikosongkan.',
    ]);

    $this->setting->update([
        'erapor_web_url' => 'https://erapor.sman1lengkong.school',
        'erapor_web_username' => 'administrator',
        'is_published_to_students' => true,
    ]);
    $this->setting->setEncryptedEraporWebPassword('administrator1');
    $this->setting->save();

    // Bangun FPDF PDF sintetis identik struktur koordinat e-Rapor SMA 2025.1
    $pdfItem = static fn (float $x, float $y, string $txt): string => sprintf(
        "%.2f %.2f Td (%s) Tj\n",
        $x,
        $y,
        strtr($txt, ['\\' => '\\\\', '(' => '\\(', ')' => '\\)', "\t" => '\\t'])
    );
    $wrapStream = static function (string $content): string {
        $comp = gzcompress($content);

        return "1 0 obj\n<< /Length ".strlen($comp)." >>\nstream\n{$comp}\nendstream\nendobj\n";
    };

    // Halaman Siswa 1 (Bima Santoso) - terisi penuh Kokurikuler, Ekskul, Absen, & Catatan Wali Kelas
    $page1Content = "BT\n"
        .$pdfItem(31.2, 803.5, 'Nama Murid').$pdfItem(141.7, 803.5, 'Bima Santoso').$pdfItem(513.1, 803.5, 'XI Merdeka 9')
        .$pdfItem(31.2, 789.3, 'NIS/NISN').$pdfItem(141.7, 789.3, '252610011 / 0108880011').$pdfItem(513.1, 789.3, 'F')
        .$pdfItem(31.2, 725.5, 'No').$pdfItem(75.2, 725.5, 'Mata Pelajaran').$pdfItem(172.0, 725.5, 'Nilai Akhir').$pdfItem(344.8, 725.5, 'Capaian Kompetensi')
        .$pdfItem(40.0, 650.0, '1').$pdfItem(59.5, 650.0, 'Bahasa Indonesia').$pdfItem(193.3, 650.0, '89')
        .$pdfItem(229.6, 655.0, 'Mencapai Kompetensi dengan sangat baik dalam hal menyusun laporan observasi')
        .$pdfItem(229.6, 645.0, 'kritis dan efektif.')
        .$pdfItem(268.1, 490.2, 'Kokurikuler')
        .$pdfItem(36.9, 464.3, 'Pada semester ini, ananda menunjukkan capaian yang sangat baik dalam penguatan profil lulusan, yang ditunjukkan melalui')
        .$pdfItem(36.9, 454.4, 'kegiatan kokurikuler Selasa Bersih.')
        .$pdfItem(36.9, 444.5, 'Pada dimensi kemandirian, ananda mahir dalam subdimensi bertanggung jawab.')
        .$pdfItem(36.9, 434.5, 'Pada dimensi kesehatan, ananda cakap dalam subdimensi hidup bersih dan sehat.')
        .$pdfItem(32.8, 349.9, 'No').$pdfItem(82.8, 349.9, 'Ekstrakurikuler').$pdfItem(348.6, 349.9, 'Keterangan')
        .$pdfItem(37.1, 325.4, '1').$pdfItem(53.9, 327.5, 'Volly').$pdfItem(195.6, 332.5, 'Kurang Aktif mengikuti latihan').$pdfItem(195.6, 322.6, 'pada hari sabtu.')
        .$pdfItem(37.1, 298.4, '2').$pdfItem(53.9, 300.5, 'Seni Musik Band').$pdfItem(195.6, 300.5, 'Sangat baik dalam ansambel musik.')
        .$pdfItem(64.5, 257.6, 'Ketidakhadiran')
        .$pdfItem(31.2, 236.6, 'Sakit').$pdfItem(121.9, 236.6, ': 3 hari')
        .$pdfItem(31.2, 216.8, 'Izin').$pdfItem(121.9, 216.8, ': 1 hari')
        .$pdfItem(31.2, 196.9, 'Tanpa Keterangan').$pdfItem(121.9, 196.9, ': hari')
        .$pdfItem(331.9, 257.6, 'Catatan Wali Kelas')
        .$pdfItem(195.6, 236.0, "Terus berproses\t(semangat)!")
        .$pdfItem(195.6, 223.0, 'Pertahankan prestasi akademikmu.')
        .$pdfItem(2837.5, 223.0, 'Teks measurement tersembunyi tidak boleh masuk')
        .$pdfItem(212.5, 174.0, 'Tanggapan Orang Tua/Wali Murid')
        ."ET\n";

    // Halaman Siswa 2 (Citra Lestari) - Kokurikuler kosong, Ekskul kosong, Absen blank, Catatan Wali Kelas kosong
    $page2Content = "BT\n"
        .$pdfItem(31.2, 803.5, 'Nama Murid').$pdfItem(141.7, 803.5, 'Citra Lestari').$pdfItem(513.1, 803.5, 'XI Merdeka 9')
        .$pdfItem(31.2, 789.3, 'NIS/NISN').$pdfItem(141.7, 789.3, '252610012 / 0108880012').$pdfItem(513.1, 789.3, 'F')
        .$pdfItem(268.1, 490.2, 'Kokurikuler')
        .$pdfItem(32.8, 349.9, 'No').$pdfItem(82.8, 349.9, 'Ekstrakurikuler').$pdfItem(348.6, 349.9, 'Keterangan')
        .$pdfItem(36.8, 325.4, '1')
        .$pdfItem(64.5, 257.6, 'Ketidakhadiran')
        .$pdfItem(31.2, 236.6, 'Sakit').$pdfItem(121.9, 236.6, ':      hari')
        .$pdfItem(31.2, 216.8, 'Izin').$pdfItem(121.9, 216.8, ':      hari')
        .$pdfItem(31.2, 196.9, 'Tanpa Keterangan').$pdfItem(121.9, 196.9, ':      hari')
        .$pdfItem(331.9, 257.6, 'Catatan Wali Kelas')
        .$pdfItem(212.5, 174.0, 'Tanggapan Orang Tua/Wali Murid')
        ."ET\n";

    $fakePdf = "%PDF-1.4\n".$wrapStream($page1Content).$wrapStream($page2Content).'%%EOF';

    $ss = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        .'<sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" count="9" uniqueCount="9">'
        .'<si><t>NO</t></si><si><t>NAMA SISWA</t></si><si><t>NISN</t></si><si><t>NIS</t></si>'
        .'<si><t>MATA PELAJARAN</t></si><si><t>I</t></si>'
        .'<si><t>Bima Santoso</t></si><si><t>0108880011</t></si><si><t>252610011</t></si>'
        .'</sst>';
    $sh = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>'
        .'<row r="4"><c r="A4" t="s"><v>0</v></c><c r="B4" t="s"><v>1</v></c><c r="C4" t="s"><v>2</v></c><c r="D4" t="s"><v>3</v></c><c r="E4" t="s"><v>4</v></c></row>'
        .'<row r="5"><c r="E5" t="s"><v>5</v></c></row>'
        .'<row r="8"><c r="A8"><v>1</v></c><c r="B8" t="s"><v>6</v></c><c r="C8" t="s"><v>7</v></c><c r="D8" t="s"><v>8</v></c><c r="E8"><v>90</v></c></row>'
        .'</sheetData></worksheet>';
    $legerXlsx = PurePhpZip::buildBinary(['xl/sharedStrings.xml' => $ss, 'xl/worksheets/sheet1.xml' => $sh]);

    $cekAttempts = 0;
    Http::preventStrayRequests();
    Http::fake([
        'https://erapor.sman1lengkong.school/login/login' => Http::response('Not Found', 404),
        'https://erapor.sman1lengkong.school/' => Http::response('<form action="login/cekuser"><input type="hidden" name="csrf_test_name" value="t-pdf"><select id="semester"><option value="20261">2026/2027</option></select></form>', 200),
        'https://erapor.sman1lengkong.school/login/cekuser' => function () use (&$cekAttempts) {
            $cekAttempts++;
            if ($cekAttempts === 1) {
                throw new ConnectionException('cURL error 28: Connection timed out after 10008 milliseconds');
            }

            return Http::response(json_encode(['type' => 'success']), 200);
        },
        'https://erapor.sman1lengkong.school/dashboard/admin' => Http::response('<a href="logout">Keluar</a>', 200),
        'https://erapor.sman1lengkong.school/data_siswa' => Http::response(
            '<table><tbody>'
            .'<tr><td>1</td><td>Bima Santoso</td><td>252610011</td><td>0108880011</td><td>L</td></tr>'
            .'<tr><td>2</td><td>Citra Lestari</td><td>252610012</td><td>0108880012</td><td>P</td></tr>'
            .'</tbody></table>',
            200
        ),
        'https://erapor.sman1lengkong.school/data_sekolah' => Http::response('', 200),
        'https://erapor.sman1lengkong.school/tanggal_rapor' => Http::response('', 200),
        'https://erapor.sman1lengkong.school/data_kokurikuler' => Http::response(
            '<select id="tema"><option value="tm-1">Selasa Bersih</option></select><select id="fase"><option value="F">F</option></select>',
            200
        ),
        'https://erapor.sman1lengkong.school/buka_kegiatanko' => Http::response(
            '<table><tbody><tr><td>1</td><td>Selasa Bersih</td><td>Membangun budaya bersih.</td><td>kemandirian : Bertanggung Jawab; kesehatan : Hidup Bersih</td><td>Opsi</td></tr></tbody></table>',
            200
        ),
        'https://erapor.sman1lengkong.school/map_mapel' => Http::response('', 200),
        'https://erapor.sman1lengkong.school/data_mapel' => Http::response('<table><tbody><tr><td>1</td><td>Informatika</td><td>I</td></tr></tbody></table>', 200),
        'https://erapor.sman1lengkong.school/leger_kelas' => Http::response('<select id="kelas"><option value="k-xi9">XI Merdeka 9</option></select>', 200),
        'https://erapor.sman1lengkong.school/liststatusnilai_kelas' => Http::response('<table><tr><th>No</th><th>Nama Mapel</th></tr><tr><td>1</td><td>Informatika</td><td>XI Merdeka 9</td><td>1 Data</td><td>1 Data</td></tr></table>', 200),
        'https://erapor.sman1lengkong.school/list_perkemb_rapor' => Http::response('', 200),
        'https://erapor.sman1lengkong.school/download_leger' => Http::response('excel/Leger/xi9.xlsx', 200),
        'https://erapor.sman1lengkong.school/excel/Leger/xi9.xlsx' => Http::response($legerXlsx, 200),
        'https://erapor.sman1lengkong.school/buat_rapor_merdeka25' => Http::response(json_encode([
            'type' => 'success',
            'download' => 'https://erapor.sman1lengkong.school/pdf/20261/R_XIMerdeka9/Rapor.pdf',
        ]), 200),
        'https://erapor.sman1lengkong.school/pdf/20261/R_XIMerdeka9/Rapor.pdf' => Http::response($fakePdf, 200),
    ]);

    // Jalankan chunked web sync lengkap + retry transient timeout pada login/cekuser
    $prep = $this->actingAs($this->user)->postJson(route('rapor_kurnas.backup_restore.web_sync.prepare'), [
        'sync_all' => 1,
    ]);
    $prep->assertOk()->assertJsonPath('mode', 'chunked');
    $token = $prep->json('sync_token');
    expect($cekAttempts)->toBe(2);

    $this->actingAs($this->user)->postJson(route('rapor_kurnas.backup_restore.web_sync.chunk'), [
        'sync_token' => $token,
        'kelas_uuids' => ['k-xi9'],
    ])->assertOk();

    $this->actingAs($this->user)->postJson(route('rapor_kurnas.backup_restore.web_sync.finalize'), [
        'sync_token' => $token,
    ])->assertOk();

    $scorePdf1 = KurnasCourseScore::where('student_id', $student1->id)->where('course_class_id', $coursePdf->id)->first();
    expect((float) ($scorePdf1?->score ?? 0))->toBe(89.0);
    expect($scorePdf1?->full_description)->toContain('menyusun laporan observasi kritis dan efektif');
    expect(KurnasLearningGoal::where('subject_id', $subjPdf->id)->where('grade', 'XI')->pluck('description')->all())
        ->toContain('menyusun laporan observasi kritis dan efektif');

    // Siswa 1: Catatan Wali Kelas identik, Ekskul alias cocok & multi-baris, Kokurikuler terisi verbatim
    $hr1 = KurnasHomeroomRecord::where('student_id', $student1->id)->first();
    expect($hr1?->sick)->toBe(3);
    expect($hr1?->permission)->toBe(1);
    expect($hr1?->absent)->toBe(0);
    expect($hr1?->note)->toBe('Terus berproses (semangat)! Pertahankan prestasi akademikmu.');
    expect($hr1?->note)->not->toContain('Teks measurement tersembunyi');

    $exVolly1 = KurnasExtracurricularScore::where('student_id', $student1->id)->where('extracurricular_id', $extraVolly->id)->first();
    $exBand1 = KurnasExtracurricularScore::where('student_id', $student1->id)->where('extracurricular_id', $extraBand->id)->first();
    expect($exVolly1?->predicate)->toBe('Kurang');
    expect($exVolly1?->description)->toBe('Kurang Aktif mengikuti latihan pada hari sabtu.');
    expect($exBand1?->predicate)->toBe('Sangat Baik');
    expect($exBand1?->description)->toBe('Sangat baik dalam ansambel musik.');

    $koku1 = KurnasCocurricularScore::where('student_id', $student1->id)->where('project_id', $projSelasa->id)->first();
    expect($koku1)->not->toBeNull();
    expect($koku1->dimension_scores['Kemandirian'] ?? null)->toBe('Mahir');
    expect($koku1->dimension_scores['Kesehatan'] ?? null)->toBe('Cakap');
    expect($koku1->generated_description)->toContain('kegiatan kokurikuler Selasa Bersih.');

    // Siswa 2: Catatan usang dibersihkan jadi null, absensi jadi 0, ekskul & kokurikuler usang terhapus!
    $hr2 = KurnasHomeroomRecord::where('student_id', $student2->id)->first();
    expect($hr2?->sick)->toBe(0);
    expect($hr2?->permission)->toBe(0);
    expect($hr2?->absent)->toBe(0);
    expect($hr2?->note)->toBeNull();
    expect(KurnasExtracurricularScore::where('student_id', $student2->id)->count())->toBe(0);
    expect(KurnasCocurricularScore::where('student_id', $student2->id)->count())->toBe(0);

    // Tampilan & cetak rapor untuk Siswa 2 tidak boleh memunculkan teks mengarang / centang palsu
    $this->actingAs($this->user)->get(route('rapor_kurnas.homeroom', ['class_id' => $class->id]))
        ->assertOk()
        ->assertDontSee('Pertahankan semangat belajarmu', false);

    $this->actingAs($this->user)->get(route('rapor_kurnas.print_academic', $student2->id))
        ->assertOk()
        ->assertDontSee('Pertahankan prestasi dan tingkatkan terus semangat belajar', false)
        ->assertDontSee('Aktif mengikuti kegiatan ekstrakurikuler.', false);

    $this->actingAs($this->user)->get(route('rapor_kurnas.print_cocurricular', $student2->id))
        ->assertOk()
        ->assertDontSee('Peserta didik aktif mengikuti kegiatan kokurikuler sesuai tema dan tujuan akhir yang ditetapkan.', false);

    $this->actingAs($userStudent2)->get(route('rapor_kurnas.my_report'))
        ->assertOk()
        ->assertDontSee('Pertahankan prestasi belajar dan terus aktif dalam kegiatan pengembangan karakter di sekolah.', false);
});

test('pusat cetak rapor kurnas menampilkan header dan toolbar tombol responsif tanpa overflow atau kontras putih', function () {
    $class = SchoolClass::create(['name' => 'X Layout Test', 'grade' => 'X', 'academic_year_id' => $this->academicYear->id, 'is_active' => true]);
    Student::create([
        'name' => 'Siswa Layout',
        'nisn' => '0107770001',
        'nis' => '262710001',
        'gender' => 'L',
        'class_id' => $class->id,
        'academic_year_id' => $this->academicYear->id,
        'is_active' => true,
    ]);

    $response = $this->actingAs($this->user)->get(route('rapor_kurnas.print_hub', ['class_id' => $class->id]));

    $response->assertOk()
        ->assertSee('Pusat Cetak e-Rapor SMA Kurikulum Nasional 2025', false)
        ->assertSee('Leger Semua Semester', false)
        ->assertSee('bg-indigo-600 hover:bg-indigo-700 text-white', false)
        ->assertDontSee('bg-teal-700', false)
        ->assertDontSee('sm:min-w-[220px]', false)
        ->assertDontSee('flex-col lg:flex-row lg:items-center justify-between gap-4 bg-white', false);
});

test('cetak rapor dan sinkronisasi kokurikuler memisahkan capaian dimensi serta narasi per kegiatan tanpa saling tercampur', function () {
    $this->setting->update(['cocurricular_mode' => 'kokurikuler_2025']);

    $class = SchoolClass::create(['name' => 'X Merdeka 1', 'grade' => 'X', 'academic_year_id' => $this->academicYear->id, 'is_active' => true]);
    $student = Student::create([
        'name' => 'Ahmad Kokurikuler',
        'nisn' => '0109990001',
        'nis' => '262799001',
        'gender' => 'L',
        'class_id' => $class->id,
        'academic_year_id' => $this->academicYear->id,
        'is_active' => true,
    ]);

    $selasaBersih = KurnasCocurricularProject::create([
        'academic_year_id' => $this->academicYear->id,
        'semester' => $this->setting->semester,
        'grade' => 'X',
        'fase' => 'E',
        'theme' => 'Selasa Bersih',
        'title' => 'Selasa Bersih',
        'description' => 'Membangun semangat gotong royong merawat lingkungan bersama.',
        'target_dimensions' => ['Kemandirian', 'Kesehatan'],
    ]);

    $hafalanJuz30 = KurnasCocurricularProject::create([
        'academic_year_id' => $this->academicYear->id,
        'semester' => $this->setting->semester,
        'grade' => 'X',
        'fase' => 'E',
        'theme' => 'Hafalan Juz 30',
        'title' => 'Hafalan Juz 30',
        'description' => 'Menumbuhkan kebiasaan murojaah secara konsisten dan mandiri.',
        'target_dimensions' => ['Keimanan dan Ketakwaan terhadap Tuhan Yang Maha Esa', 'Kemandirian', 'Komunikasi'],
    ]);

    $combinedNarrative = 'Pada semester ini, ananda menunjukkan capaian yang baik dalam penguatan profil lulusan, '
        .'yang ditunjukkan melalui kegiatan kokurikuler Selasa Bersih, Hafalan Juz 30. '
        .'Pada dimensi keimanan dan ketakwaan terhadap Tuhan Yang Maha Esa, ananda cakap dalam subdimensi hubungan dengan tuhan yang maha esa. '
        .'Pada dimensi kemandirian, ananda cakap dalam subdimensi bertanggung jawab, pengembangan diri. '
        .'Pada dimensi komunikasi, ananda cakap dalam subdimensi berbicara. '
        .'Pada dimensi kesehatan, ananda cakap dalam subdimensi hidup bersih dan sehat, kebugaran, kesehatan fisik, dan kesehatan mental, kesehatan lingkungan.';

    $allDims = [
        'Keimanan dan Ketakwaan terhadap Tuhan Yang Maha Esa' => 'Cakap',
        'Kemandirian' => 'Cakap',
        'Komunikasi' => 'Cakap',
        'Kesehatan' => 'Cakap',
    ];

    // Simulasikan data lama di DB yang terlanjur tersimpan gabungan pada kedua kegiatan
    KurnasCocurricularScore::create([
        'project_id' => $selasaBersih->id,
        'student_id' => $student->id,
        'dimension_scores' => $allDims,
        'subdimension_scores' => [],
        'process_notes' => $combinedNarrative,
        'generated_description' => $combinedNarrative,
    ]);

    KurnasCocurricularScore::create([
        'project_id' => $hafalanJuz30->id,
        'student_id' => $student->id,
        'dimension_scores' => $allDims,
        'subdimension_scores' => [],
        'process_notes' => $combinedNarrative,
        'generated_description' => $combinedNarrative,
    ]);

    $html = $this->actingAs($this->user)
        ->get(route('rapor_kurnas.print_academic', $student->id))
        ->assertOk()
        ->getContent();

    // Narasi gabungan tidak pernah tercetak utuh pada baris mana pun
    expect($html)->not->toContain('kegiatan kokurikuler Selasa Bersih, Hafalan Juz 30');

    // Pisahkan potongan baris Kokurikuler 1 (Selasa Bersih) dan 2 (Hafalan Juz 30)
    $row1Start = strpos($html, 'Selasa Bersih');
    $row2Start = strpos($html, 'Hafalan Juz 30');
    expect($row1Start)->not->toBeFalse();
    expect($row2Start)->not->toBeFalse();

    $row1Html = substr($html, $row1Start, $row2Start - $row1Start);
    $row2Html = substr($html, $row2Start);

    expect($row1Html)->toContain('kegiatan kokurikuler Selasa Bersih.');
    expect($row1Html)->toContain('dimensi kemandirian');
    expect($row1Html)->toContain('dimensi kesehatan');
    expect($row1Html)->not->toContain('Hafalan Juz 30');
    expect($row1Html)->not->toContain('dimensi keimanan');
    expect($row1Html)->not->toContain('dimensi komunikasi');

    expect($row2Html)->toContain('kegiatan kokurikuler Hafalan Juz 30.');
    expect($row2Html)->toContain('dimensi keimanan dan ketakwaan terhadap Tuhan Yang Maha Esa');
    expect($row2Html)->toContain('dimensi kemandirian');
    expect($row2Html)->toContain('dimensi komunikasi');
    expect($row2Html)->not->toContain('Selasa Bersih');
    expect($row2Html)->not->toContain('dimensi kesehatan');

    // Uji penyaringan langsung dari EraporWebSyncService saat import tabel_pdf_kokurikuler
    $syncService = app(EraporWebSyncService::class);
    $refl = new ReflectionMethod($syncService, 'importCocurricularData');
    $summary = ['cocurricular_projects_synced' => 0, 'cocurricular_scores_synced' => 0];
    $tables = [
        'tabel_pdf_kokurikuler' => [[
            'peserta_didik_id' => 'PD-KOKU-01',
            'grade' => 'X',
            'fase' => 'E',
            'activities' => ['Selasa Bersih', 'Hafalan Juz 30'],
            'dims' => $allDims,
            'subs' => [
                'Keimanan dan Ketakwaan terhadap Tuhan Yang Maha Esa' => ['Hubungan dengan Tuhan Yang Maha Esa' => 'Cakap'],
                'Kemandirian' => ['Bertanggung Jawab' => 'Cakap'],
                'Komunikasi' => ['Berbicara' => 'Cakap'],
                'Kesehatan' => ['Hidup bersih dan sehat' => 'Cakap'],
            ],
            'text' => $combinedNarrative,
        ]],
        '_pdf_koku_checked_pd_ids' => ['PD-KOKU-01' => true],
    ];

    $refl->invokeArgs($syncService, [
        $tables,
        ['PD-KOKU-01' => $student->id],
        collect([$student->id => $student->load('schoolClass')]),
        $this->setting,
        $this->academicYear->id,
        $this->setting->semester,
        &$summary,
    ]);

    $savedSelasa = KurnasCocurricularScore::where('project_id', $selasaBersih->id)->where('student_id', $student->id)->firstOrFail();
    $savedHafalan = KurnasCocurricularScore::where('project_id', $hafalanJuz30->id)->where('student_id', $student->id)->firstOrFail();

    expect(array_keys($savedSelasa->dimension_scores ?? []))->toBe(['Kemandirian', 'Kesehatan']);
    expect($savedSelasa->generated_description)->not->toContain('Hafalan Juz 30');
    expect($savedSelasa->generated_description)->not->toContain('dimensi keimanan');

    expect(array_keys($savedHafalan->dimension_scores ?? []))->toBe(['Keimanan dan Ketakwaan terhadap Tuhan Yang Maha Esa', 'Kemandirian', 'Komunikasi']);
    expect($savedHafalan->generated_description)->not->toContain('Selasa Bersih');
    expect($savedHafalan->generated_description)->not->toContain('dimensi kesehatan');
});

test('cetak rapor, leger, skL, buku induk, status monitoring, dan portal ortu menghilangkan sosiologi nyasar serta mengonsolidasikan duplikat seni budaya', function () {
    $this->setting->update(['is_published_to_students' => true]);

    $classXii7 = SchoolClass::create(['name' => 'XII Merdeka 7', 'grade' => 'XII', 'academic_year_id' => $this->academicYear->id, 'is_active' => true]);
    $teacher = Teacher::firstOrCreate(['name' => 'Fajar Wahid Kurniawan, S.Pd.'], ['gender' => 'L', 'is_active' => true]);
    $teacherSos = Teacher::firstOrCreate(['name' => 'Danti Sudianti, S.Pd.'], ['gender' => 'P', 'is_active' => true]);

    $subSeniResmi = Subject::firstOrCreate(
        ['code' => 'SNB-SMA'],
        ['name' => 'Seni dan Budaya', 'grade' => 'Semua Tingkat', 'group' => 'Mata Pelajaran Wajib', 'kkm' => 75, 'is_active' => true]
    );
    $subSeniDup = Subject::firstOrCreate(
        ['code' => 'SENI-BUD'],
        ['name' => 'Seni Budaya', 'grade' => 'Semua Tingkat', 'group' => 'Mata Pelajaran Pilihan', 'kkm' => 75, 'is_active' => true]
    );
    $subSosiologi = Subject::firstOrCreate(
        ['code' => 'SOS-SMA'],
        ['name' => 'Sosiologi', 'grade' => 'Fase F (Kelas XI-XII)', 'group' => 'Mata Pelajaran Pilihan', 'kkm' => 75, 'is_active' => true]
    );
    $subEkonomi = Subject::firstOrCreate(
        ['code' => 'EKO-SMA'],
        ['name' => 'Ekonomi', 'grade' => 'Fase F (Kelas XI-XII)', 'group' => 'Mata Pelajaran Pilihan', 'kkm' => 75, 'is_active' => true]
    );

    KurnasSubjectGroup::updateOrCreate(
        ['subject_id' => $subSeniResmi->id],
        ['group_type' => 'A', 'order_number' => 8, 'display_name' => 'Seni dan Budaya', 'short_name' => 'SNB-SMA', 'is_transcript' => true, 'is_active' => true]
    );
    KurnasSubjectGroup::updateOrCreate(
        ['subject_id' => $subSeniDup->id],
        ['group_type' => 'B', 'order_number' => 51, 'display_name' => 'Seni Budaya', 'short_name' => 'SENI-BUD', 'is_transcript' => true, 'is_active' => true]
    );
    KurnasSubjectGroup::updateOrCreate(
        ['subject_id' => $subSosiologi->id],
        ['group_type' => 'B', 'order_number' => 6, 'display_name' => 'Sosiologi', 'short_name' => 'SOS-SMA', 'is_transcript' => true, 'is_active' => true]
    );
    KurnasSubjectGroup::updateOrCreate(
        ['subject_id' => $subEkonomi->id],
        ['group_type' => 'B', 'order_number' => 7, 'display_name' => 'Ekonomi', 'short_name' => 'EKO-SMA', 'is_transcript' => true, 'is_active' => true]
    );

    $ccSeniResmi = CourseClass::create(['subject_id' => $subSeniResmi->id, 'class_id' => $classXii7->id, 'teacher_id' => $teacher->id, 'academic_year_id' => $this->academicYear->id, 'kktp' => 75, 'is_active' => true]);
    $ccSeniDup = CourseClass::create(['subject_id' => $subSeniDup->id, 'class_id' => $classXii7->id, 'teacher_id' => $teacher->id, 'academic_year_id' => $this->academicYear->id, 'kktp' => 75, 'is_active' => true]);
    CourseClass::create(['subject_id' => $subSosiologi->id, 'class_id' => $classXii7->id, 'teacher_id' => $teacherSos->id, 'academic_year_id' => $this->academicYear->id, 'kktp' => 75, 'is_active' => true]);
    $ccEkonomi = CourseClass::create(['subject_id' => $subEkonomi->id, 'class_id' => $classXii7->id, 'teacher_id' => $teacherSos->id, 'academic_year_id' => $this->academicYear->id, 'kktp' => 75, 'is_active' => true]);
    // Duplikat CourseClass Ekonomi tanpa nilai untuk verifikasi deduplikasi status monitoring & leger
    CourseClass::create(['subject_id' => $subEkonomi->id, 'class_id' => $classXii7->id, 'teacher_id' => $teacher->id, 'academic_year_id' => $this->academicYear->id, 'kktp' => 75, 'is_active' => true]);

    $studentUser = User::factory()->create(['name' => 'AGUNG FAHRI', 'role' => 'student', 'roles' => ['student']]);
    $student = Student::create([
        'name' => 'AGUNG FAHRI',
        'user_id' => $studentUser->id,
        'nisn' => '0081072819',
        'nis' => '242510068',
        'gender' => 'L',
        'class_id' => $classXii7->id,
        'academic_year_id' => $this->academicYear->id,
        'is_active' => true,
    ]);

    // Nilai tersimpan sementara pada course dup "Seni Budaya" harus ikut termigrasi ke "Seni dan Budaya"
    KurnasCourseScore::create([
        'course_class_id' => $ccSeniDup->id,
        'student_id' => $student->id,
        'academic_year_id' => $this->academicYear->id,
        'semester' => '1',
        'score' => 80,
        'full_description' => 'Mencapai Kompetensi dengan sangat baik dalam hal mengidentifikasi unsur musik.',
    ]);
    KurnasCourseScore::create([
        'course_class_id' => $ccEkonomi->id,
        'student_id' => $student->id,
        'academic_year_id' => $this->academicYear->id,
        'semester' => '1',
        'score' => 83,
        'full_description' => 'Mencapai Kompetensi dengan sangat baik dalam hal memahami perdagangan internasional.',
    ]);

    $migration = require database_path('migrations/2026_12_22_150000_consolidate_seni_budaya_and_verify_kurnas_groups.php');
    $migration->up();

    // Verifikasi migrasi mengonsolidasikan Seni Budaya -> Seni dan Budaya
    expect(KurnasSubjectGroup::where('subject_id', $subSeniDup->id)->value('is_active'))->toBeFalsy();
    expect(KurnasSubjectGroup::where('subject_id', $subSeniResmi->id)->value('is_active'))->toBeTruthy();
    expect((float) KurnasCourseScore::where('course_class_id', $ccSeniResmi->id)->where('student_id', $student->id)->value('score'))->toBe(80.0);

    // 1. Cetak rapor akademik tidak memunculkan Sosiologi maupun baris Seni Budaya kosong
    $academicHtml = $this->actingAs($this->user)->get(route('rapor_kurnas.print_academic', $student->id))->assertOk()->getContent();
    expect($academicHtml)->toContain('Seni dan Budaya')->toContain('80')->toContain('Ekonomi')->toContain('83');
    expect($academicHtml)->not->toContain('Sosiologi');
    expect($academicHtml)->not->toContain('>Seni Budaya<');

    // 2. Leger Nilai Kelas (HTML & Excel Semester & Semua Semester)
    $legerHtml = $this->actingAs($this->user)->get(route('rapor_kurnas.print_leger', $classXii7->id))->assertOk()->getContent();
    expect($legerHtml)->toContain('SNB-SMA')->toContain('EKO-SMA');
    expect($legerHtml)->not->toContain('SOS-SMA')->not->toContain('SENI-BUD');

    $xlsxSingle = $this->actingAs($this->user)->get(route('rapor_kurnas.print_leger.export', $classXii7->id))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
        ->streamedContent();
    expect(substr($xlsxSingle, 0, 2))->toBe('PK');
    $singleEntries = PurePhpZip::readEntriesFromBinary($xlsxSingle);
    expect($singleEntries['xl/sharedStrings.xml'] ?? '')->toContain('SNB-SMA')->toContain('EKO-SMA')->not->toContain('SOS-SMA')->not->toContain('SENI-BUD');

    $xlsxAll = $this->actingAs($this->user)->get(route('rapor_kurnas.print_leger.export_all', $classXii7->id))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
        ->streamedContent();
    expect(substr($xlsxAll, 0, 2))->toBe('PK');
    $allEntries = PurePhpZip::readEntriesFromBinary($xlsxAll);
    expect($allEntries['xl/sharedStrings.xml'] ?? '')->toContain('SNB-SMA')->toContain('EKO-SMA')->not->toContain('SOS-SMA')->not->toContain('SENI-BUD');

    // 3. SKL, Buku Induk, Transkrip Ijazah, Portal Siswa & Orang Tua Tanpa Login
    $sklHtml = $this->actingAs($this->user)->get(route('rapor_kurnas.print_skl', $student->id))->assertOk()->getContent();
    expect($sklHtml)->toContain('Seni dan Budaya')->toContain('Ekonomi')->not->toContain('Sosiologi');

    $bukuIndukHtml = $this->actingAs($this->user)->get(route('rapor_kurnas.print_buku_induk', $student->id))->assertOk()->getContent();
    expect($bukuIndukHtml)->toContain('Seni dan Budaya')->not->toContain('Sosiologi');

    $myReportHtml = $this->actingAs($studentUser)->get(route('rapor_kurnas.my_report'))->assertOk()->getContent();
    expect($myReportHtml)->toContain('Seni dan Budaya')->toContain('80')->not->toContain('Sosiologi');

    $portalHtml = $this->get(route('parent.portal', ['nisn' => $student->nisn, 'tab' => 'kurnas']))->assertOk()->getContent();
    $kurnasStart = strpos($portalHtml, 'id="tab-pane-kurnas"');
    $kurnasEnd = strpos($portalHtml, 'id="tab-pane-counseling"');
    expect($kurnasStart)->not->toBeFalse();
    expect($kurnasEnd)->not->toBeFalse();
    $kurnasPaneHtml = substr($portalHtml, $kurnasStart, $kurnasEnd - $kurnasStart);
    expect($kurnasPaneHtml)->toContain('Seni dan Budaya')->toContain('perdagangan internasional')->not->toContain('Sosiologi');

    // 4. Status Monitoring menyembunyikan duplikat CourseClass & Seni Budaya nonaktif
    $monHtml = $this->actingAs($this->user)->get(route('rapor_kurnas.monitoring', ['class_id' => $classXii7->id]))->assertOk()->getContent();
    expect($monHtml)->toContain('Seni dan Budaya');
    expect(substr_count($monHtml, '>Ekonomi<'))->toBeLessThanOrEqual(2);
});

test('sinkronisasi e-rapor 2025.1 menjaga batas kotak sel pdf biologi-ekonomi, menonaktifkan duplikat seni budaya, dan memangkas nilai mapel nyasar', function () {
    $class = SchoolClass::create(['name' => 'XII Merdeka 7', 'grade' => 'XII', 'academic_year_id' => $this->academicYear->id, 'is_active' => true]);
    $teacherBio = Teacher::firstOrCreate(['name' => 'Anne Listiyani, S.Si., M.Pd.'], ['gender' => 'P', 'teaching_subject' => 'Biologi', 'is_active' => true]);
    $teacherEko = Teacher::firstOrCreate(['name' => 'Eni Rahayu, S.Pd.'], ['gender' => 'P', 'teaching_subject' => 'Ekonomi', 'is_active' => true]);
    $teacherSeni = Teacher::firstOrCreate(['name' => 'Fajar Wahid Kurniawan, S.Pd.'], ['gender' => 'L', 'teaching_subject' => 'Seni dan Budaya', 'is_active' => true]);

    $subBio = Subject::firstOrCreate(['code' => 'BIO-SMA'], ['name' => 'Biologi', 'grade' => 'Fase F (Kelas XI-XII)', 'group' => 'Mata Pelajaran Pilihan', 'kkm' => 75, 'is_active' => true]);
    $subEko = Subject::firstOrCreate(['code' => 'EKO-SMA'], ['name' => 'Ekonomi', 'grade' => 'Fase F (Kelas XI-XII)', 'group' => 'Mata Pelajaran Pilihan', 'kkm' => 75, 'is_active' => true]);
    $subSos = Subject::firstOrCreate(['code' => 'SOS-SMA'], ['name' => 'Sosiologi', 'grade' => 'Fase F (Kelas XI-XII)', 'group' => 'Mata Pelajaran Pilihan', 'kkm' => 75, 'is_active' => true]);
    $subSeni = Subject::firstOrCreate(['code' => 'SNB-SMA'], ['name' => 'Seni dan Budaya', 'grade' => 'Semua Tingkat', 'group' => 'Mata Pelajaran Wajib', 'kkm' => 75, 'is_active' => true]);
    $subSeniDup = Subject::firstOrCreate(['code' => 'SENI-BUD'], ['name' => 'Seni Budaya', 'grade' => 'Semua Tingkat', 'group' => 'Mata Pelajaran Pilihan', 'kkm' => 75, 'is_active' => true]);

    KurnasSubjectGroup::updateOrCreate(['subject_id' => $subSeniDup->id], ['group_type' => 'B', 'order_number' => 51, 'display_name' => 'Seni Budaya', 'is_active' => true, 'is_transcript' => true]);

    $ccBio = CourseClass::create(['subject_id' => $subBio->id, 'class_id' => $class->id, 'teacher_id' => $teacherBio->id, 'academic_year_id' => $this->academicYear->id, 'is_active' => true]);
    $ccEko = CourseClass::create(['subject_id' => $subEko->id, 'class_id' => $class->id, 'teacher_id' => $teacherEko->id, 'academic_year_id' => $this->academicYear->id, 'is_active' => true]);
    $ccSos = CourseClass::create(['subject_id' => $subSos->id, 'class_id' => $class->id, 'teacher_id' => $teacherEko->id, 'academic_year_id' => $this->academicYear->id, 'is_active' => true]);
    $ccSeni = CourseClass::create(['subject_id' => $subSeni->id, 'class_id' => $class->id, 'teacher_id' => $teacherSeni->id, 'academic_year_id' => $this->academicYear->id, 'is_active' => true]);

    $student = Student::create([
        'name' => 'AGUNG FAHRI',
        'nisn' => '0081072819',
        'nis' => '242510068',
        'gender' => 'L',
        'class_id' => $class->id,
        'academic_year_id' => $this->academicYear->id,
        'is_active' => true,
    ]);

    // Nilai lama Sosiologi yang harus dipangkas saat e-Rapor 2025.1 sync otoritatif
    KurnasCourseScore::create([
        'course_class_id' => $ccSos->id,
        'student_id' => $student->id,
        'academic_year_id' => $this->academicYear->id,
        'semester' => '1',
        'score' => 79,
        'full_description' => 'Nilai sosiologi lama yang tidak ada di e-Rapor.',
    ]);

    $this->setting->update([
        'erapor_web_url' => 'https://erapor.sman1lengkong.school',
        'erapor_web_username' => 'administrator',
    ]);
    $this->setting->setEncryptedEraporWebPassword('administrator1');
    $this->setting->save();

    $ss = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        .'<sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" count="10" uniqueCount="10">'
        .'<si><t>NO</t></si><si><t>NAMA SISWA</t></si><si><t>NISN</t></si><si><t>NIS</t></si>'
        .'<si><t>MATA PELAJARAN</t></si><si><t>SDB</t></si><si><t>B</t></si><si><t>E</t></si>'
        .'<si><t>AGUNG FAHRI</t></si><si><t>0081072819</t></si>'
        .'</sst>';
    $sh = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>'
        .'<row r="4"><c r="A4" t="s"><v>0</v></c><c r="B4" t="s"><v>1</v></c><c r="C4" t="s"><v>2</v></c><c r="D4" t="s"><v>3</v></c><c r="E4" t="s"><v>4</v></c></row>'
        .'<row r="5"><c r="E5" t="s"><v>5</v></c><c r="F5" t="s"><v>6</v></c><c r="G5" t="s"><v>7</v></c></row>'
        .'<row r="8"><c r="A8"><v>1</v></c><c r="B8" t="s"><v>8</v></c><c r="C8" t="s"><v>9</v></c><c r="D8"><v>242510068</v></c><c r="E8"><v>80</v></c><c r="F8"><v>88</v></c><c r="G8"><v>83</v></c></row>'
        .'</sheetData></worksheet>';
    $legerXlsx = PurePhpZip::buildBinary(['xl/sharedStrings.xml' => $ss, 'xl/worksheets/sheet1.xml' => $sh]);

    $pdfItem = static fn (float $x, float $y, string $txt): string => sprintf(
        "%.2f %.2f Td (%s) Tj\n",
        $x,
        $y,
        strtr($txt, ['\\' => '\\\\', '(' => '\\(', ')' => '\\)', "\t" => '\\t'])
    );
    // Simulasikan sel pendek Biologi di atas sel tinggi Ekonomi (baris pertama Ekonomi di atas midpoint 555.7!)
    $pageContent = "BT\n"
        .$pdfItem(31.2, 803.5, 'Nama Murid').$pdfItem(141.7, 803.5, 'AGUNG FAHRI').$pdfItem(513.1, 803.5, 'XII Merdeka 7')
        .$pdfItem(31.2, 789.3, 'NIS/NISN').$pdfItem(141.7, 789.3, '242510068 / 0081072819').$pdfItem(513.1, 789.3, 'F')
        .$pdfItem(31.2, 725.5, 'No').$pdfItem(75.2, 725.5, 'Mata Pelajaran').$pdfItem(172.0, 725.5, 'Nilai Akhir').$pdfItem(344.8, 725.5, 'Capaian Kompetensi')
        ."ET\n"
        ."226.77 700.00 340.16 -45.00 re S\n226.77 637.80 340.16 -68.03 re S\n226.77 569.76 340.16 -124.72 re S\n"
        ."BT\n"
        .$pdfItem(40.0, 678.0, '1').$pdfItem(59.5, 678.0, 'Seni dan Budaya').$pdfItem(193.3, 678.0, '80')
        .$pdfItem(229.6, 682.0, 'Mencapai Kompetensi dengan sangat baik dalam hal mengidentifikasi unsur musik.')
        .$pdfItem(40.0, 601.1, '2').$pdfItem(59.5, 603.9, 'Biologi').$pdfItem(193.3, 601.1, '88')
        .$pdfItem(229.6, 627.3, 'Mencapai Kompetensi dengan sangat baik dalam hal mendeskripsikan pertumbuhan.')
        .$pdfItem(229.6, 597.5, 'Perlu peningkatan dalam hal menjelaskan struktur kromosom.')
        .$pdfItem(229.6, 559.3, 'Mencapai Kompetensi dengan sangat baik dalam hal memahami hambatan')
        .$pdfItem(229.6, 549.4, 'perdagangan internasional dan dampaknya terhadap perekonomian nasional.')
        .$pdfItem(40.0, 504.7, '3').$pdfItem(59.5, 507.5, 'Ekonomi').$pdfItem(193.3, 504.7, '83')
        .$pdfItem(229.6, 489.8, 'Perlu peningkatan dalam hal mengevaluasi kebijakan fiskal.')
        ."ET\n";
    $comp = gzcompress($pageContent);
    $pdfBytes = "%PDF-1.3\n1 0 obj\n<< /Length ".strlen($comp)." >>\nstream\n{$comp}\nendstream\nendobj\n%%EOF";

    Http::preventStrayRequests();
    Http::fake([
        'https://erapor.sman1lengkong.school/login/login' => Http::response('Not Found', 404),
        'https://erapor.sman1lengkong.school/' => Http::response('<form action="login/cekuser"><input type="hidden" name="csrf_test_name" value="t1"><select id="semester"><option value="20261">2026/2027</option></select></form>', 200),
        'https://erapor.sman1lengkong.school/login/cekuser' => Http::response(json_encode(['type' => 'success']), 200),
        'https://erapor.sman1lengkong.school/dashboard/admin' => Http::response('<a href="logout">Keluar</a>', 200),
        'https://erapor.sman1lengkong.school/data_siswa' => Http::response('', 200),
        'https://erapor.sman1lengkong.school/data_sekolah' => Http::response('', 200),
        'https://erapor.sman1lengkong.school/tanggal_rapor' => Http::response('', 200),
        'https://erapor.sman1lengkong.school/data_kokurikuler' => Http::response('', 200),
        'https://erapor.sman1lengkong.school/data_mapel' => Http::response(
            '<table><tbody><tr><td>1</td><td>Seni dan Budaya</td><td>SDB</td></tr><tr><td>2</td><td>Biologi</td><td>B</td></tr><tr><td>3</td><td>Ekonomi</td><td>E</td></tr></tbody></table>',
            200
        ),
        'https://erapor.sman1lengkong.school/map_mapel' => Http::response(
            '<select id="kurikulum"><option value="kur-merdeka">Kurikulum Merdeka</option></select>',
            200
        ),
        'https://erapor.sman1lengkong.school/listmapping' => Http::response(
            '<table><tbody>'
            .'<tr><th>No</th><th>Mapel</th><th>Ringkas</th><th>Kel</th><th>Urut</th></tr>'
            .'<tr><td>1</td><td>Seni dan Budaya</td><td>SDB</td><td><select name="kel[]"><option value="A" selected>Mata Pelajaran Wajib</option></select></td><td><input name="urut[]" value="8"></td></tr>'
            .'</tbody></table>',
            200
        ),
        'https://erapor.sman1lengkong.school/leger_kelas' => Http::response('<select id="kelas"><option value="k7">XII Merdeka 7</option></select>', 200),
        'https://erapor.sman1lengkong.school/liststatusnilai_kelas' => Http::response('<table><tr><th>No</th><th>Nama Mapel</th></tr><tr><td>1</td><td>Seni dan Budaya</td><td>XII Merdeka 7</td><td>1 Data</td><td>1 Data</td></tr></table>', 200),
        'https://erapor.sman1lengkong.school/cetak_rapor' => Http::response('<select id="kelas"><option value="k7">XII Merdeka 7</option></select>', 200),
        'https://erapor.sman1lengkong.school/list_siswarapor' => Http::response('', 200),
        'https://erapor.sman1lengkong.school/buat_rapor_merdeka25' => Http::response(json_encode([
            'type' => 'success',
            'download' => 'https://erapor.sman1lengkong.school/pdf/20261/R_XIIMerdeka7/Rapor.pdf',
        ]), 200),
        'https://erapor.sman1lengkong.school/pdf/20261/R_XIIMerdeka7/Rapor.pdf' => Http::response($pdfBytes, 200),
        'https://erapor.sman1lengkong.school/download_leger/k7*' => Http::response($legerXlsx, 200),
        'https://erapor.sman1lengkong.school/download_leger*' => Http::response($legerXlsx, 200),
        'https://erapor.sman1lengkong.school/list_perkemb_rapor' => Http::response('', 200),
    ]);

    app(EraporWebSyncService::class)->syncFromWeb($this->setting, [
        'school_class_id' => $class->id,
        'remote_semester' => '20261',
        'sync_scores' => true,
        'sync_learning_goals' => false,
        'sync_cocurricular' => false,
        'sync_extracurriculars' => false,
        'sync_homeroom' => false,
    ]);

    $bioScore = KurnasCourseScore::where('course_class_id', $ccBio->id)->where('student_id', $student->id)->firstOrFail();
    $ekoScore = KurnasCourseScore::where('course_class_id', $ccEko->id)->where('student_id', $student->id)->firstOrFail();
    $seniScore = KurnasCourseScore::where('course_class_id', $ccSeni->id)->where('student_id', $student->id)->firstOrFail();

    expect($bioScore->full_description)->not->toContain('memahami hambatan');
    expect($ekoScore->full_description)->toStartWith('Mencapai Kompetensi dengan sangat baik dalam hal memahami hambatan');
    expect($ekoScore->optimal_description)->toContain('memahami hambatan perdagangan internasional');
    expect($ekoScore->improvement_description)->toContain('mengevaluasi kebijakan fiskal');
    expect((float) $seniScore->score)->toBe(80.0);
    expect(KurnasSubjectGroup::where('subject_id', $subSeniDup->id)->value('is_active'))->toBeFalsy();
    expect(KurnasCourseScore::where('course_class_id', $ccSos->id)->where('student_id', $student->id)->exists())->toBeFalse();

    // Uji fallback pemisahan klausul "Mencapai Kompetensi..." jika stream PDF tidak menyertakan kotak `re S`
    $pageNoBoxes = "BT\n"
        .$pdfItem(31.2, 803.5, 'Nama Murid').$pdfItem(141.7, 803.5, 'AGUNG FAHRI').$pdfItem(513.1, 803.5, 'XII Merdeka 7')
        .$pdfItem(31.2, 725.5, 'No').$pdfItem(75.2, 725.5, 'Mata Pelajaran').$pdfItem(172.0, 725.5, 'Nilai Akhir').$pdfItem(344.8, 725.5, 'Capaian Kompetensi')
        .$pdfItem(40.0, 601.1, '1').$pdfItem(59.5, 603.9, 'Biologi').$pdfItem(193.3, 601.1, '88')
        .$pdfItem(229.6, 627.3, 'Mencapai Kompetensi dengan sangat baik dalam hal mendeskripsikan pertumbuhan.')
        .$pdfItem(229.6, 559.3, 'Mencapai Kompetensi dengan sangat baik dalam hal memahami hambatan perdagangan.')
        .$pdfItem(40.0, 504.7, '2').$pdfItem(59.5, 507.5, 'Ekonomi').$pdfItem(193.3, 504.7, '83')
        ."ET\n";
    $compNoBoxes = gzcompress($pageNoBoxes);
    $pdfNoBoxes = "%PDF-1.3\n1 0 obj\n<< /Length ".strlen($compNoBoxes)." >>\nstream\n{$compNoBoxes}\nendstream\nendobj\n%%EOF";

    $tablesNoBoxes = [
        'tabel_siswa' => [],
        'tabel_mapel' => [],
        'tabel_nilaiakhir' => [],
        'tabel_deskripsi' => [],
        'tabel_tp' => [],
        'tabel_kehadiran' => [],
        'tabel_cat_wali' => [],
        'tabel_kenaikan' => [],
        'tabel_kelas_ekskul' => [],
        'tabel_nilai_ekstra' => [],
        'kegiatan_kokurikuler' => [],
        'tabel_pdf_kokurikuler' => [],
        '_pdf_ekskul_pd_ids' => [],
        '_pdf_koku_checked_pd_ids' => [],
    ];
    $regNb = [];
    $seenNb = [];
    $reflParse = new ReflectionMethod(EraporWebSyncService::class, 'parseOfficialRaporPdfIntoTables');
    $reflParse->invokeArgs(app(EraporWebSyncService::class), [$pdfNoBoxes, 'XII Merdeka 7', [], &$tablesNoBoxes, &$regNb, &$seenNb]);
    $descBySubj = collect($tablesNoBoxes['tabel_deskripsi'])->pluck('deskripsi', 'nm_mapel');
    expect($descBySubj->get('Biologi'))->not->toContain('memahami hambatan');
    expect($descBySubj->get('Ekonomi'))->toStartWith('Mencapai Kompetensi dengan sangat baik dalam hal memahami hambatan');
});

test('portal siswa dan portal orang tua tanpa login menampilkan pengelompokan dan urutan mapel rapor identik dengan lembar cetak e-rapor', function () {
    $this->setting->update([
        'is_published_to_students' => true,
        'cocurricular_mode' => 'kokurikuler_2025',
    ]);

    $class = SchoolClass::create(['name' => 'XII Merdeka 7', 'grade' => 'XII', 'academic_year_id' => $this->academicYear->id, 'is_active' => true]);
    $teacher = Teacher::firstOrCreate(['name' => 'Guru Rapor Terurut'], ['gender' => 'L', 'is_active' => true]);

    $subSunda = Subject::firstOrCreate(['code' => 'SND-SMA'], ['name' => 'Bahasa dan Sastra Sunda', 'grade' => 'Semua Tingkat', 'group' => 'Muatan Lokal', 'kkm' => 75, 'is_active' => true]);
    $subInfl = Subject::firstOrCreate(['code' => 'INFL-SMA'], ['name' => 'Informatika Tingkat Lanjut', 'grade' => 'Fase F (Kelas XI-XII)', 'group' => 'Mata Pelajaran Pilihan', 'kkm' => 75, 'is_active' => true]);
    $subEko = Subject::firstOrCreate(['code' => 'EKO-SMA'], ['name' => 'Ekonomi', 'grade' => 'Fase F (Kelas XI-XII)', 'group' => 'Mata Pelajaran Pilihan', 'kkm' => 75, 'is_active' => true]);
    $subSeni = Subject::firstOrCreate(['code' => 'SNB-SMA'], ['name' => 'Seni dan Budaya', 'grade' => 'Semua Tingkat', 'group' => 'Mata Pelajaran Wajib', 'kkm' => 75, 'is_active' => true]);
    $subPai = Subject::firstOrCreate(['code' => 'PAI-SMA'], ['name' => 'Pendidikan Agama Islam dan Budi Pekerti', 'grade' => 'Semua Tingkat', 'group' => 'Mata Pelajaran Wajib', 'kkm' => 75, 'is_active' => true]);

    // Mapping urutan resmi e-Rapor: A (PAI=1, Seni=8), B (Ekonomi=7, Informatika=9), C (Sunda=1)
    KurnasSubjectGroup::updateOrCreate(['subject_id' => $subPai->id], ['group_type' => 'A', 'order_number' => 1, 'display_name' => 'Pendidikan Agama Islam dan Budi Pekerti', 'is_active' => true, 'is_transcript' => true]);
    KurnasSubjectGroup::updateOrCreate(['subject_id' => $subSeni->id], ['group_type' => 'A', 'order_number' => 8, 'display_name' => 'Seni dan Budaya', 'is_active' => true, 'is_transcript' => true]);
    KurnasSubjectGroup::updateOrCreate(['subject_id' => $subEko->id], ['group_type' => 'B', 'order_number' => 7, 'display_name' => 'Ekonomi', 'is_active' => true, 'is_transcript' => true]);
    KurnasSubjectGroup::updateOrCreate(['subject_id' => $subInfl->id], ['group_type' => 'B', 'order_number' => 9, 'display_name' => 'Informatika', 'is_active' => true, 'is_transcript' => true]);
    KurnasSubjectGroup::updateOrCreate(['subject_id' => $subSunda->id], ['group_type' => 'C', 'order_number' => 1, 'display_name' => 'Bahasa Sunda', 'is_active' => true, 'is_transcript' => true]);

    $studentUser = User::factory()->create(['name' => 'Siswa Portal Terurut', 'role' => 'student', 'roles' => ['student']]);
    $student = Student::create([
        'name' => 'Siswa Portal Terurut',
        'user_id' => $studentUser->id,
        'nisn' => '0073151154',
        'nis' => '242510777',
        'gender' => 'P',
        'class_id' => $class->id,
        'academic_year_id' => $this->academicYear->id,
        'is_active' => true,
    ]);

    // Sengaja buat & masukkan nilai secara terbalik (C -> B -> A) untuk menguji pengurutan ulang sesuai print out
    foreach ([
        [$subSunda, 93, 'Sangat baik dalam carita wayang.'],
        [$subInfl, 90, 'Sangat baik dalam algoritma pemrograman.'],
        [$subEko, 89, 'Sangat baik dalam perdagangan internasional.'],
        [$subSeni, 93, 'Sangat baik dalam apresiasi musik dan drama.'],
        [$subPai, 86, 'Sangat baik dalam iman, islam, dan ihsan.'],
    ] as [$subj, $val, $desc]) {
        $cc = CourseClass::create([
            'subject_id' => $subj->id,
            'class_id' => $class->id,
            'teacher_id' => $teacher->id,
            'academic_year_id' => $this->academicYear->id,
            'is_active' => true,
        ]);
        KurnasCourseScore::create([
            'course_class_id' => $cc->id,
            'student_id' => $student->id,
            'academic_year_id' => $this->academicYear->id,
            'semester' => '1',
            'score' => $val,
            'full_description' => 'Mencapai Kompetensi dengan sangat baik dalam hal '.$desc,
        ]);
    }

    $cocoProject = KurnasCocurricularProject::create([
        'academic_year_id' => $this->academicYear->id,
        'semester' => '1',
        'grade' => 'XII',
        'fase' => 'F',
        'theme' => 'Hafalan Juz 30',
        'title' => 'Hafalan Juz 30',
        'description' => 'Pembiasaan murojaah konsisten.',
        'target_dimensions' => ['Kemandirian', 'Komunikasi'],
    ]);
    KurnasCocurricularScore::create([
        'project_id' => $cocoProject->id,
        'student_id' => $student->id,
        'dimension_scores' => ['Kemandirian' => 'Mahir', 'Komunikasi' => 'Cakap'],
        'generated_description' => 'Pada semester ini, ananda menunjukkan capaian yang baik melalui kegiatan kokurikuler Hafalan Juz 30.',
    ]);

    $assertAlignedReportLayout = static function (string $sectionHtml): void {
        $posWajib = strpos($sectionHtml, 'Mata Pelajaran Wajib');
        $posPilihan = strpos($sectionHtml, 'Mata Pelajaran Pilihan');
        $posMulok = strpos($sectionHtml, 'Muatan Lokal');
        expect($posWajib)->not->toBeFalse();
        expect($posPilihan)->not->toBeFalse();
        expect($posMulok)->not->toBeFalse();
        expect($posWajib)->toBeLessThan($posPilihan);
        expect($posPilihan)->toBeLessThan($posMulok);

        $posPai = strpos($sectionHtml, 'Pendidikan Agama Islam dan Budi Pekerti');
        $posSeni = strpos($sectionHtml, 'Seni dan Budaya');
        $posEko = strpos($sectionHtml, 'Ekonomi');
        $posInf = strpos($sectionHtml, 'Informatika');
        $posSunda = strpos($sectionHtml, 'Bahasa Sunda');

        expect($posPai)->toBeGreaterThan($posWajib);
        expect($posPai)->toBeLessThan($posSeni);
        expect($posSeni)->toBeLessThan($posPilihan);
        expect($posPilihan)->toBeLessThan($posEko);
        expect($posEko)->toBeLessThan($posInf);
        expect($posInf)->toBeLessThan($posMulok);
        expect($posMulok)->toBeLessThan($posSunda);
    };

    // 1. Verifikasi Portal Akun Siswa (/rapor-kurnas/my-report)
    $myReportHtml = $this->actingAs($studentUser)->get(route('rapor_kurnas.my_report'))->assertOk()->getContent();
    $myTab1Start = strpos($myReportHtml, 'Nilai Akademik');
    $myTab2Start = strpos($myReportHtml, 'Rekap Perkembangan Nilai Rapor');
    expect($myTab1Start)->not->toBeFalse();
    expect($myTab2Start)->not->toBeFalse();
    $assertAlignedReportLayout(substr($myReportHtml, $myTab1Start, $myTab2Start - $myTab1Start));
    expect($myReportHtml)->toContain('Kemandirian:')->toContain('Mahir');

    // 2. Verifikasi Portal Orang Tua Tanpa Login (/portal-ortu)
    $portalHtml = $this->get(route('parent.portal', ['nisn' => $student->nisn, 'tab' => 'kurnas']))->assertOk()->getContent();
    $kurnasStart = strpos($portalHtml, 'id="tab-pane-kurnas"');
    $kurnasEnd = strpos($portalHtml, 'id="tab-pane-counseling"');
    expect($kurnasStart)->not->toBeFalse();
    expect($kurnasEnd)->not->toBeFalse();
    $portalKurnasHtml = substr($portalHtml, $kurnasStart, $kurnasEnd - $kurnasStart);
    $assertAlignedReportLayout($portalKurnasHtml);
    expect($portalKurnasHtml)->toContain('Capaian Kompetensi')->toContain('Kemandirian:')->toContain('Mahir');
});

test('pusat cetak merender seluruh pilihan kelas tanpa clipping terurut natural serta tombol leger xlsx', function () {
    $c12 = SchoolClass::create(['name' => 'XII Merdeka 1', 'grade' => 'XII', 'academic_year_id' => $this->academicYear->id, 'is_active' => true]);
    $c10_10 = SchoolClass::create(['name' => 'X Merdeka 10', 'grade' => 'X', 'academic_year_id' => $this->academicYear->id, 'is_active' => true]);
    $c10_2 = SchoolClass::create(['name' => 'X Merdeka 2', 'grade' => 'X', 'academic_year_id' => $this->academicYear->id, 'is_active' => true]);
    $c11_1 = SchoolClass::create(['name' => 'XI Merdeka 1', 'grade' => 'XI', 'academic_year_id' => $this->academicYear->id, 'is_active' => true]);

    $resp = $this->actingAs($this->user)->get(route('rapor_kurnas.print_hub', ['class_id' => $c10_2->id]))->assertOk();
    $html = $resp->getContent();

    expect($html)
        ->toContain('data-searchable="true"')
        ->toContain('Cari nama kelas')
        ->toContain('Leger Semester (.xlsx)')
        ->toContain('Leger Semua Semester (.xlsx)')
        ->not->toContain('bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-2xl p-5 shadow-xs overflow-hidden');

    $posX2 = strpos($html, 'X Merdeka 2 (');
    $posX10 = strpos($html, 'X Merdeka 10 (');
    $posXI1 = strpos($html, 'XI Merdeka 1 (');
    $posXII1 = strpos($html, 'XII Merdeka 1 (');

    expect($posX2)->not->toBeFalse();
    expect($posX10)->not->toBeFalse();
    expect($posXI1)->not->toBeFalse();
    expect($posXII1)->not->toBeFalse();
    expect($posX2)->toBeLessThan($posX10);
    expect($posX10)->toBeLessThan($posXI1);
    expect($posXI1)->toBeLessThan($posXII1);

    $jsContent = file_get_contents(public_path('js/searchable-select.js'));
    expect($jsContent)
        ->toContain("dropdown.style.setProperty('position', 'fixed', 'important')")
        ->toContain('document.body.appendChild(dropdown)')
        ->toContain('!dropdown.contains(e.target)');
});

test('leger semua semester mengekspor file excel xlsx lengkap dengan nilai lintas periode dan rata-rata kumulatif', function () {
    $prevYear = AcademicYear::create([
        'name' => '2024/2025',
        'start_date' => '2024-07-15',
        'end_date' => '2025-06-30',
        'is_active' => false,
    ]);
    $class = SchoolClass::create(['name' => 'XI Multi Sem', 'grade' => 'XI', 'academic_year_id' => $this->academicYear->id, 'is_active' => true]);
    $student = Student::create([
        'name' => 'Nadia Multi Semester',
        'nis' => '24259001',
        'nisn' => '0089990001',
        'gender' => 'P',
        'class_id' => $class->id,
        'academic_year_id' => $this->academicYear->id,
        'is_active' => true,
    ]);
    $subject = Subject::firstOrCreate(['code' => 'MTK-MULTI'], ['name' => 'Matematika Lintas', 'group' => 'A', 'kkm' => 75, 'is_active' => true]);
    KurnasSubjectGroup::firstOrCreate(['subject_id' => $subject->id], [
        'group_key' => 'wajib',
        'group_name' => 'Mata Pelajaran Wajib',
        'display_name' => 'Matematika Lintas',
        'short_name' => 'MTK-M',
        'sort_order' => 1,
        'is_active' => true,
    ]);
    $multiTeacherUser = User::factory()->create(['role' => 'guru']);
    $multiTeacher = Teacher::create([
        'user_id' => $multiTeacherUser->id,
        'nip' => '199301012021011097',
        'name' => 'Guru Multi Sem',
        'gender' => 'L',
        'is_active' => true,
    ]);
    $ccPrev = CourseClass::create(['subject_id' => $subject->id, 'class_id' => $class->id, 'teacher_id' => $multiTeacher->id, 'academic_year_id' => $prevYear->id, 'is_active' => true]);
    $ccCurr = CourseClass::create(['subject_id' => $subject->id, 'class_id' => $class->id, 'teacher_id' => $multiTeacher->id, 'academic_year_id' => $this->academicYear->id, 'is_active' => true]);

    KurnasCourseScore::create([
        'course_class_id' => $ccPrev->id,
        'student_id' => $student->id,
        'academic_year_id' => $prevYear->id,
        'semester' => '2',
        'score' => 84.5,
    ]);
    KurnasCourseScore::create([
        'course_class_id' => $ccCurr->id,
        'student_id' => $student->id,
        'academic_year_id' => $this->academicYear->id,
        'semester' => '1',
        'score' => 91,
    ]);

    $resp = $this->actingAs($this->user)->get(route('rapor_kurnas.print_leger.export_all', $class->id));
    $resp->assertOk()
        ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    expect((string) $resp->headers->get('Content-Disposition'))->toContain('.xlsx');

    $binary = $resp->streamedContent();
    expect(substr($binary, 0, 2))->toBe('PK');

    $tmpPath = tempnam(sys_get_temp_dir(), 'leger_all_').'.xlsx';
    file_put_contents($tmpPath, $binary);
    $sheets = app(KurnasScoreExcelService::class)->parseSpreadsheetSheets($tmpPath, 'leger.xlsx');
    @unlink($tmpPath);

    expect(count($sheets))->toBeGreaterThanOrEqual(2);
    $sheet1Text = collect($sheets[0] ?? [])->flatten()->implode(' | ');
    expect($sheet1Text)
        ->toContain('LEGER NILAI SEMUA SEMESTER')
        ->toContain('MTK-M')
        ->toContain('Nadia Multi Semester')
        ->toContain('84.5')
        ->toContain('91')
        ->toContain('87.75')
        ->toContain('RATA-RATA KUMULATIF');
});

test('guru dapat mencetak nilai per kelas menjadi file excel xlsx jadi dari input nilai maupun nilai tersimpan dan guru lain ditolak', function () {
    $teacherUser = User::factory()->create(['role' => 'guru']);
    $teacherModel = Teacher::create([
        'user_id' => $teacherUser->id,
        'nip' => '199105052020011099',
        'name' => 'Pak Guru Kimia',
        'gender' => 'L',
        'is_active' => true,
    ]);
    $otherTeacherUser = User::factory()->create(['role' => 'guru']);
    Teacher::create([
        'user_id' => $otherTeacherUser->id,
        'nip' => '199206062020011098',
        'name' => 'Guru Lain',
        'gender' => 'L',
        'is_active' => true,
    ]);

    $class = SchoolClass::create(['name' => 'XI Saintek 2', 'grade' => 'XI', 'academic_year_id' => $this->academicYear->id, 'is_active' => true]);
    $subject = Subject::firstOrCreate(['code' => 'KIM-EXP'], ['name' => 'Kimia Lanjut', 'group' => 'B', 'kkm' => 75, 'is_active' => true]);
    $courseClass = CourseClass::create([
        'subject_id' => $subject->id,
        'class_id' => $class->id,
        'teacher_id' => $teacherModel->id,
        'academic_year_id' => $this->academicYear->id,
        'kktp' => 75,
        'is_active' => true,
    ]);
    $student = Student::create([
        'name' => 'Rafi Pratama',
        'nis' => '24257777',
        'nisn' => '0087777777',
        'gender' => 'L',
        'class_id' => $class->id,
        'academic_year_id' => $this->academicYear->id,
        'is_active' => true,
    ]);
    KurnasLearningGoal::create([
        'subject_id' => $subject->id,
        'teacher_id' => $teacherModel->id,
        'fase' => 'F',
        'grade' => 'XI',
        'semester' => $this->setting->semester,
        'code' => 'TP.1',
        'description' => 'menganalisis ikatan kimia dan kepolaran molekul',
        'is_active' => true,
    ]);
    KurnasCourseScore::create([
        'course_class_id' => $courseClass->id,
        'student_id' => $student->id,
        'academic_year_id' => $this->academicYear->id,
        'semester' => $this->setting->semester,
        'score' => 88,
        'full_description' => 'Mencapai kompetensi dalam menganalisis ikatan kimia.',
    ]);

    $exportUrl = route('rapor_kurnas.scores.export', ['courseClass' => $courseClass->id]);

    // Tombol export tampil pada halaman input nilai & nilai tersimpan guru pengampu
    $this->actingAs($teacherUser)->get(route('rapor_kurnas.scores', ['course_class_id' => $courseClass->id]))
        ->assertOk()
        ->assertSee($exportUrl, false);
    $this->actingAs($teacherUser)->get(route('rapor_kurnas.saved_scores', ['course_class_id' => $courseClass->id]))
        ->assertOk()
        ->assertSee($exportUrl, false);

    // Guru pengampu dapat mengunduh rekap nilai jadi (.xlsx)
    $resp = $this->actingAs($teacherUser)->get($exportUrl);
    $resp->assertOk()
        ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    expect((string) $resp->headers->get('Content-Disposition'))->toContain('.xlsx');

    $binary = $resp->streamedContent();
    expect(substr($binary, 0, 2))->toBe('PK');

    $tmpPath = tempnam(sys_get_temp_dir(), 'teacher_scores_').'.xlsx';
    file_put_contents($tmpPath, $binary);
    $sheets = app(KurnasScoreExcelService::class)->parseSpreadsheetSheets($tmpPath, 'nilai.xlsx');
    @unlink($tmpPath);

    expect(count($sheets))->toBeGreaterThanOrEqual(2);
    $sheet1Text = collect($sheets[0] ?? [])->flatten()->implode(' | ');
    $sheet2Text = collect($sheets[1] ?? [])->flatten()->implode(' | ');
    expect($sheet1Text)
        ->toContain('DAFTAR NILAI AKHIR HASIL BELAJAR PESERTA DIDIK')
        ->toContain('Kimia Lanjut')
        ->toContain('XI Saintek 2')
        ->toContain('Rafi Pratama')
        ->toContain('88')
        ->toContain('Tuntas KKTP')
        ->toContain('Mencapai kompetensi dalam menganalisis ikatan kimia.')
        ->toContain('RATA-RATA NILAI KELAS');
    expect($sheet2Text)->toContain('TP.1')->toContain('menganalisis ikatan kimia dan kepolaran molekul');

    // Guru lain yang tidak mengampu rombel ditolak (403)
    $this->actingAs($otherTeacherUser)->get($exportUrl)->assertForbidden();

    // Admin kurikulum tetap diizinkan
    $this->actingAs($this->user)->get($exportUrl)->assertOk();
});
