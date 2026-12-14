<?php

use App\Models\AcademicYear;
use App\Models\AuditLog;
use App\Models\CbtExam;
use App\Models\CbtSession;
use App\Models\CourseClass;
use App\Models\LmsAssignment;
use App\Models\LmsAssignmentSubmission;
use App\Models\SchoolClass;
use App\Models\SchoolSetting;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Services\AuditTrailService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;

uses(RefreshDatabase::class);

beforeEach(function () {
    SchoolSetting::updateOrCreate(['id' => 1], [
        'school_name' => 'SMA Negeri 1 Lengkong',
        'school_address' => 'Jalan Raya Tegalega, Kec. Lengkong',
        'school_city' => 'Sukabumi',
        'headmaster_name' => 'Dr. H. Juanda, M.Pd.',
        'headmaster_nip' => '197001011995121001',
    ]);
});

test('menghitung frekuensi login 2FA, recovery, dan remember tanpa menghitung login atau logout sebagai aktivitas kerja', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $guru = User::factory()->create(['name' => 'Guru Matematika Akurat', 'role' => 'guru']);

    AuditLog::create(['user_id' => $guru->id, 'action' => 'LOGIN', 'ip_address' => '10.0.0.1']);
    AuditLog::create(['user_id' => $guru->id, 'action' => 'LOGIN_2FA', 'ip_address' => '10.0.0.1']);
    AuditLog::create(['user_id' => $guru->id, 'action' => 'LOGIN_2FA_RECOVERY', 'ip_address' => '10.0.0.1']);
    AuditLog::create(['user_id' => $guru->id, 'action' => 'LOGIN_REMEMBER', 'ip_address' => '10.0.0.1']);
    AuditLog::create(['user_id' => $guru->id, 'action' => 'LOGOUT', 'ip_address' => '10.0.0.1']);
    AuditLog::create(['user_id' => $guru->id, 'action' => 'LMS_MATERIAL_CREATED', 'auditable_type' => 'LmsMaterial', 'auditable_id' => 11, 'ip_address' => '10.0.0.1']);
    AuditLog::create(['user_id' => $guru->id, 'action' => 'CURRICULUM_TP_CREATED', 'auditable_type' => 'LearningObjective', 'auditable_id' => 22, 'ip_address' => '10.0.0.1']);

    $response = $this->actingAs($admin)->get(route('reports.user_activity', ['role' => 'guru', 'search' => 'Guru Matematika Akurat']));

    $response->assertOk()
        ->assertSee('Guru Matematika Akurat')
        ->assertSee('4 Kali')
        ->assertSee('2 Aksi Kerja')
        ->assertSee('LMS')
        ->assertSee('Kurikulum');

    expect($guru->lastLoginAudit?->action)->toBe('LOGIN_REMEMBER');
});

test('middleware TrackAuthenticatedSession mencatat LOGIN_REMEMBER sekali per sesi saat kembali via remember cookie', function () {
    $studentUser = User::factory()->create(['name' => 'Siswa Remember Cookie', 'role' => 'siswa']);
    Auth::shouldReceive('check')->andReturn(true);
    Auth::shouldReceive('user')->andReturn($studentUser);
    Auth::shouldReceive('viaRemember')->andReturn(true);
    Auth::shouldReceive('id')->andReturn($studentUser->id);

    $this->get(route('login'));
    $this->get(route('login'));

    $rememberLogs = AuditLog::where('user_id', $studentUser->id)
        ->where('action', 'LOGIN_REMEMBER')
        ->get();

    expect($rememberLogs)->toHaveCount(1);
});

test('menjelaskan penyebab nol login ketika aksi berasal dari quick switch admin atau login sebelum filter tanggal', function () {
    $superAdmin = User::factory()->create(['name' => 'Super Admin Utama', 'role' => 'super_admin']);
    $staffUser = User::factory()->create(['name' => 'Staf Simulasi', 'role' => 'tenaga_administrasi']);
    $studentUser = User::factory()->create(['name' => 'Siswa Pra Filter', 'role' => 'siswa']);

    $this->actingAs($superAdmin)->post(route('quick.switch'), ['role' => 'tenaga_administrasi']);

    $auditAfterSwitch = AuditLog::where('user_id', $staffUser->id)
        ->where('action', 'QUICK_ROLE_SWITCH')
        ->first();

    expect($auditAfterSwitch)->not->toBeNull();
    expect($auditAfterSwitch->actor_id)->toBe($superAdmin->id);

    $priorLogin = AuditLog::create([
        'user_id' => $studentUser->id,
        'action' => 'LOGIN',
    ]);
    $priorLogin->forceFill(['created_at' => now()->subDays(5), 'updated_at' => now()->subDays(5)])->saveQuietly();
    AuditLog::create([
        'user_id' => $studentUser->id,
        'action' => 'LMS_ASSIGNMENT_SUBMITTED',
        'auditable_type' => 'LmsAssignmentSubmission',
        'auditable_id' => 99,
        'new_values' => ['assignment' => 'Tugas Aljabar Linear', 'is_late' => false, 'has_file' => true],
        'created_at' => now(),
    ]);

    Auth::login($superAdmin);

    $switchReport = $this->actingAs($superAdmin)->get(route('reports.user_activity', [
        'search' => 'Staf Simulasi',
        'activity_status' => 'no_login_with_actions',
    ]));

    $switchReport->assertOk()
        ->assertSee('Staf Simulasi')
        ->assertSee('Aksi via Switch Role Admin');

    $dateFilteredReport = $this->actingAs($superAdmin)->get(route('reports.user_activity', [
        'search' => 'Siswa Pra Filter',
        'start_date' => now()->toDateString(),
        'end_date' => now()->toDateString(),
    ]));

    $dateFilteredReport->assertOk()
        ->assertSee('Siswa Pra Filter')
        ->assertSee('Login sebelum filter tanggal');

    $detailPage = $this->actingAs($superAdmin)->get(route('reports.user_activity_detail', [
        'user' => $studentUser->id,
        'start_date' => now()->toDateString(),
        'end_date' => now()->toDateString(),
    ]));

    $detailPage->assertOk()
        ->assertSee('Penjelasan Mengapa Login Tercatat 0 Kali Meski Ada Aktivitas Sistem')
        ->assertSee('Tugas Aljabar Linear');
});

test('AuditTrailService menyimpan module dan description lalu tampil manusiawi serta menampilkan capaian kerja nyata pada detail aktivitas', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $studentUser = User::factory()->create(['name' => 'Siswa Detail Lengkap', 'role' => 'siswa']);
    $schoolClass = SchoolClass::create(['name' => 'XI IPA 1', 'grade' => 11]);
    $student = Student::create([
        'user_id' => $studentUser->id,
        'class_id' => $schoolClass->id,
        'nis' => '20260001',
        'nisn' => '0099887766',
        'name' => 'Siswa Detail Lengkap',
        'gender' => 'L',
    ]);

    $teacherUser = User::factory()->create(['name' => 'Guru Pengampu', 'role' => 'guru']);
    $teacher = Teacher::create(['user_id' => $teacherUser->id, 'name' => 'Guru Pengampu', 'nip' => '198001012005011002']);
    $ay = AcademicYear::create(['name' => '2026/2027', 'semester' => 'ganjil', 'is_active' => true]);
    $subject = Subject::create(['code' => 'MAT-11', 'name' => 'Matematika Lanjut', 'kkm' => 75]);

    $courseClass = CourseClass::create([
        'subject_id' => $subject->id,
        'class_id' => $schoolClass->id,
        'teacher_id' => $teacher->id,
        'academic_year_id' => $ay->id,
        'is_active' => true,
    ]);

    $assignment = LmsAssignment::create([
        'course_class_id' => $courseClass->id,
        'title' => 'Proyek Fungsi Kuadrat',
        'instructions' => 'Kerjakan soal proyek dan unggah berkas pembahasan.',
        'submission_type' => 'both',
        'due_date' => now()->addDays(7),
        'max_score' => 100,
        'is_published' => true,
    ]);

    LmsAssignmentSubmission::create([
        'assignment_id' => $assignment->id,
        'student_id' => $student->id,
        'submitted_at' => now(),
        'score' => 92,
    ]);

    $exam = CbtExam::create([
        'title' => 'Sumatif Tengah Semester Matematika',
        'exam_code' => 'STS-MAT-11',
        'exam_type' => 'STS',
        'subject_id' => $subject->id,
        'teacher_id' => $teacher->id,
        'academic_year_id' => $ay->id,
        'duration_minutes' => 90,
        'token' => 'ABC123',
        'status' => 'published',
        'created_by' => $teacherUser->id,
    ]);

    CbtSession::create([
        'cbt_exam_id' => $exam->id,
        'student_id' => $student->id,
        'status' => 'submitted',
        'final_grade' => 88,
        'started_at' => now()->subMinutes(40),
        'finished_at' => now(),
    ]);

    $this->actingAs($studentUser);
    AuditTrailService::log('print', 'akpd', 'Mencetak Laporan AKPD Individu Siswa Detail Lengkap');
    AuditLog::log('LMS_ASSIGNMENT_SUBMITTED', 'LmsAssignmentSubmission', 1, null, [
        'assignment' => 'Proyek Fungsi Kuadrat',
        'is_late' => false,
        'has_file' => true,
    ]);

    $this->assertDatabaseHas('audit_logs', [
        'user_id' => $studentUser->id,
        'module' => 'bk',
        'description' => 'Mencetak Laporan AKPD Individu Siswa Detail Lengkap',
    ]);

    $detailRes = $this->actingAs($admin)->get(route('reports.user_activity_detail', $studentUser->id));

    $detailRes->assertOk()
        ->assertSee('Detail Aktivitas: Siswa Detail Lengkap')
        ->assertSeeText('Ringkasan Pekerjaan & Hasil Nyata di Aplikasi')
        ->assertSee('Tugas LMS Dikumpulkan')
        ->assertSee('Proyek Fungsi Kuadrat (Nilai: 92)')
        ->assertSee('Ujian Online (CBT) Diikuti')
        ->assertSee('Sumatif Tengah Semester Matematika')
        ->assertSee('Mencetak Laporan AKPD Individu Siswa Detail Lengkap')
        ->assertSee('Mengumpulkan tugas LMS');

    $filteredLmsRes = $this->actingAs($admin)->get(route('reports.user_activity_detail', [
        'user' => $studentUser->id,
        'dimension' => 'lms',
    ]));

    $filteredLmsRes->assertOk()
        ->assertSee('Mengumpulkan tugas LMS')
        ->assertDontSee('Mencetak Laporan AKPD Individu');

    $this->actingAs($studentUser)->get(route('reports.user_activity'))->assertForbidden();
});

test('cetak laporan aktivitas menampilkan dimensi modul dan posisi tanda tangan kepala sekolah di sebelah kiri', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $guru = User::factory()->create(['name' => 'Guru Cetak Resmi', 'role' => 'guru']);

    AuditLog::create(['user_id' => $guru->id, 'action' => 'LOGIN']);
    AuditLog::create(['user_id' => $guru->id, 'action' => 'LMS_QUIZ_CREATED', 'auditable_type' => 'LmsQuiz', 'auditable_id' => 5]);

    $printRes = $this->actingAs($admin)->get(route('reports.print_user_activity', ['role' => 'guru']));

    $printRes->assertOk()
        ->assertSee('REKAPITULASI FREKUENSI AKSES')
        ->assertSee('Guru Cetak Resmi')
        ->assertSee('1 Kali')
        ->assertSee('1 Aksi Kerja')
        ->assertSee('LMS: 1')
        ->assertSee('Kepala Sekolah');
});
