<?php

use App\Models\AcademicYear;
use App\Models\BkAkpd;
use App\Models\BkAkpdResponse;
use App\Models\BkCaseConference;
use App\Models\BkConsultation;
use App\Models\BkCounselingSession;
use App\Models\BkHomeVisit;
use App\Models\BkParentCall;
use App\Models\BkPsychologicalTest;
use App\Models\BkPsychologicalTestResult;
use App\Models\BkReferral;
use App\Models\BkRpl;
use App\Models\BkSociometry;
use App\Models\BkTracerAlumnus;
use App\Models\SchoolClass;
use App\Models\SchoolIdentity;
use App\Models\Student;
use App\Models\StudentMutation;
use App\Models\User;
use Database\Seeders\BkRegulatoryDataSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->seed(BkRegulatoryDataSeeder::class);

    SchoolIdentity::firstOrCreate(
        ['id' => 1],
        [
            'name' => 'SMA NEGERI 1 LENGKONG',
            'npsn' => '20202265',
            'address' => 'Jl. Raya Lengkong No. 45 Sukabumi',
            'phone' => '0266-123456',
            'email' => 'info@sman1lengkong.sch.id',
            'headmaster_name' => 'H. Jajang Sutisna, M.Pd.',
            'headmaster_nip' => '196805141994121001',
        ]
    );

    $this->year = AcademicYear::firstOrCreate(
        ['is_active' => true],
        ['name' => '2026/2027', 'semester' => '1', 'start_date' => '2026-07-15', 'end_date' => '2027-06-25']
    );

    $this->classX = SchoolClass::firstOrCreate(
        ['name' => 'X Merdeka 1'],
        ['grade' => 'X', 'major' => 'Umum', 'academic_year_id' => $this->year->id, 'is_active' => true]
    );

    $this->classXI = SchoolClass::firstOrCreate(
        ['name' => 'XI Merdeka 2'],
        ['grade' => 'XI', 'major' => 'Umum', 'academic_year_id' => $this->year->id, 'is_active' => true]
    );

    $this->studentX = Student::create([
        'name' => 'Siswa Kelas X Uji Pantau',
        'nis' => '26270001',
        'nisn' => '0099000101',
        'gender' => 'L',
        'class_id' => $this->classX->id,
        'academic_year_id' => $this->year->id,
        'is_active' => true,
        'status' => 'Aktif',
    ]);

    $this->studentXI = Student::create([
        'name' => 'Siswa Kelas XI Uji Pantau',
        'nis' => '26270002',
        'nisn' => '0099000102',
        'gender' => 'P',
        'class_id' => $this->classXI->id,
        'academic_year_id' => $this->year->id,
        'is_active' => true,
        'status' => 'Aktif',
    ]);

    $this->counselor = User::factory()->create([
        'name' => 'Koordinator BK Pembina',
        'role' => 'koordinator_bk',
        'roles' => ['guru', 'koordinator_bk', 'bk'],
        'is_active' => true,
    ]);

    $this->wakasek = User::factory()->create([
        'name' => 'Wakasek Kesiswaan Pantau',
        'role' => 'wakasek_kesiswaan',
        'roles' => ['guru', 'wali_kelas', 'wakasek_kesiswaan'],
        'is_active' => true,
    ]);

    $this->session = BkCounselingSession::create([
        'student_id' => $this->studentXI->id,
        'counselor_id' => $this->counselor->id,
        'session_code' => 'KSL-202612-001',
        'session_type' => 'INDIVIDUAL',
        'field_of_service' => 'PRIBADI',
        'service_category' => 'LAYANAN_RESPONSIF',
        'date' => now()->toDateString(),
        'topic' => 'Konseling Kedisiplinan XI Merdeka 2',
        'problem_description' => 'Pembinaan manajemen waktu belajar siswa.',
        'status' => 'SELESAI',
    ]);

    $this->visit = BkHomeVisit::create([
        'student_id' => $this->studentXI->id,
        'counselor_id' => $this->counselor->id,
        'visit_code' => 'HV-202612-001',
        'visit_date' => now()->toDateString(),
        'parent_name' => 'Bapak Ahmad',
        'case_background' => 'Koordinasi kehadiran dengan keluarga.',
        'status' => 'TERLAKSANA',
    ]);

    $this->parentCall = BkParentCall::create([
        'student_id' => $this->studentX->id,
        'counselor_id' => $this->counselor->id,
        'call_code' => 'PGL-202612-001',
        'letter_number' => '421.3/001-BK/SMA1LE/XII/2026',
        'call_date' => now()->toDateString(),
        'call_time' => '09:00 WIB',
        'place' => 'Ruang BK',
        'reason' => 'Musyawarah pendampingan akademik',
        'status' => 'SURAT_DIKIRIM',
    ]);

    $this->sociometry = BkSociometry::create([
        'class_id' => $this->classX->id,
        'counselor_id' => $this->counselor->id,
        'title' => 'Pemetaan Relasi X Merdeka 1',
        'date' => now()->toDateString(),
        'theme' => 'Kelompok Belajar Nyaman',
        'status' => 'AKTIF',
    ]);

    $this->akpd = BkAkpd::first();
    $this->akpdResponse = BkAkpdResponse::create([
        'akpd_id' => $this->akpd->id,
        'student_id' => $this->studentX->id,
        'selected_question_ids' => [],
        'score_per_field' => [
            'PRIBADI' => ['count' => 1, 'total_field' => 5, 'percentage' => 20],
            'SOSIAL' => ['count' => 0, 'total_field' => 5, 'percentage' => 0],
            'BELAJAR' => ['count' => 2, 'total_field' => 5, 'percentage' => 40],
            'KARIER' => ['count' => 1, 'total_field' => 5, 'percentage' => 20],
        ],
        'highest_need_field' => 'BELAJAR',
        'submitted_at' => now(),
    ]);

    \App\Http\Controllers\BkPsychologicalTestController::ensureDefaultTests();

    $this->psychTest = BkPsychologicalTest::where('slug', 'vak')->first()
        ?? BkPsychologicalTest::create([
            'slug' => 'vak',
            'name' => 'Gaya Belajar VAK',
            'category' => 'Gaya Belajar',
            'short_desc' => 'Asesmen VAK',
            'instructions' => 'Pilih opsi jawaban yang paling sesuai dengan kebiasaan belajar Anda.',
            'duration_minutes' => 15,
            'total_questions' => 30,
            'is_active' => true,
        ]);

    $this->psychResult = BkPsychologicalTestResult::create([
        'test_id' => $this->psychTest->id,
        'student_id' => $this->studentX->id,
        'taken_at' => now(),
        'answers' => [],
        'dimension_scores' => ['VISUAL' => 80, 'AUDITORI' => 60, 'KINESTETIK' => 50],
        'dominant_dimension' => 'VISUAL',
        'profile_label' => 'Tipe Visual Dominan',
        'analysis_summary' => 'Belajar efektif dengan diagram dan warna.',
        'study_recommendations' => 'Gunakan mind map dan catatan visual.',
        'action_plan' => ['step_1' => 'Buat ringkasan visual'],
        'scientific_sources' => ['Fleming VAK Model'],
        'ai_report' => [
            'prioritas_keputusan' => [
                'level' => 'PRIORITAS_1',
                'label' => 'PENGEMBANGAN POTENSI',
                'deskripsi' => 'Profil belajar visual unggul.',
                'alasan' => 'Skor visual konsisten tinggi.',
            ],
        ],
        'status' => 'SUBMITTED',
    ]);

    $this->rpl = BkRpl::first() ?? BkRpl::create([
        'rpl_code' => 'RPL-BK-2026-001',
        'counselor_id' => $this->counselor->id,
        'topic' => 'Manajemen Stres Akademik',
        'service_component' => 'LAYANAN_DASAR',
        'service_type' => 'KLASIKAL',
        'field_of_service' => 'PRIBADI',
        'grade_target' => 'Kelas X',
        'semester' => '1',
        'time_allocation' => '1 x 45 Menit',
        'learning_objectives' => 'Siswa mampu mengelola stres belajar.',
        'status' => 'DISETUJUI',
    ]);

    $this->caseConference = BkCaseConference::create([
        'conference_code' => 'KK-BK-2026-001',
        'student_id' => $this->studentXI->id,
        'counselor_id' => $this->counselor->id,
        'case_title' => 'Konferensi Kasus Presensi',
        'conference_date' => now()->toDateString(),
        'place' => 'Ruang Rapat BK',
        'leader_name' => 'Kepala Sekolah',
        'case_background' => 'Kehadiran menurun.',
        'facts_and_findings' => 'Faktor jarak tempuh rumah.',
        'agreed_decisions' => 'Pendampingan intensif wali kelas dan BK.',
        'follow_up_commitments' => 'Evaluasi mingguan.',
        'status' => 'TERLAKSANA',
        'attendees' => [['name' => 'Koordinator BK', 'role' => 'Konselor', 'notes' => 'Hadir']],
    ]);

    $this->referral = BkReferral::create([
        'referral_code' => 'REF-BK-2026-001',
        'student_id' => $this->studentXI->id,
        'counselor_id' => $this->counselor->id,
        'referral_date' => now()->toDateString(),
        'target_expert_name' => 'Dr. Siti Psikolog',
        'target_institution' => 'RSUD Sekarwangi',
        'expert_category' => 'PSIKOLOG_KLINIS',
        'problem_description' => 'Memerlukan asesmen psikolog klinis lanjutan.',
        'previous_interventions' => 'Sudah dilakukan 3 kali konseling individual.',
        'referral_reason' => 'Di luar kewenangan konselor sekolah.',
        'expected_support' => 'Rekomendasi terapi suportif.',
        'headmaster_approval' => 'DISETUJUI',
        'status' => 'SEDANG_DIRUJUK',
    ]);

    $this->tracer = BkTracerAlumnus::create([
        'student_id' => $this->studentXI->id,
        'full_name' => 'Alumni Uji Tracer BK',
        'nisn' => '0051122334',
        'nis' => '2324001',
        'gender' => 'L',
        'graduation_year' => '2026',
        'last_class' => 'XII IPA 1',
        'phone' => '081234567899',
        'activity_status' => 'KULIAH',
        'campus_name' => 'ITB',
        'study_program' => 'Teknik Informatika',
    ]);

    $this->consultation = BkConsultation::create([
        'consultation_code' => 'CRH-202612-001',
        'student_id' => $this->studentX->id,
        'assigned_counselor_id' => $this->counselor->id,
        'topic' => 'Konsultasi Peminatan Kelas XI',
        'category' => 'BELAJAR',
        'status' => 'OPEN',
        'unread_counselor_count' => 2,
        'unread_student_count' => 0,
        'last_message_at' => now(),
        'last_message_preview' => 'Mohon arahan pemilihan mapel pilihan.',
    ]);

    $this->mutation = StudentMutation::create([
        'student_id' => $this->studentXI->id,
        'mutation_type' => 'Pindah Sekolah',
        'document_number' => '421.3/010-SMA1LE/MUT/2026',
        'mutation_date' => now()->toDateString(),
        'school_target_or_origin' => 'SMAN 1 Cianjur',
        'reason' => 'Kepindahan orang tua',
        'status' => 'Disetujui',
        'approved_by' => $this->counselor->id,
    ]);
});

test('wakasek kesiswaan sees complete bk menu in sidebar and all 14 bk navigation items without write permissions', function () {
    session(['active_role' => 'wakasek_kesiswaan']);

    expect($this->wakasek->canAccessInActiveRole('bk'))->toBeTrue()
        ->and($this->wakasek->canManageBk())->toBeFalse()
        ->and($this->wakasek->canDeleteBkRecords())->toBeFalse()
        ->and($this->wakasek->isBkReadOnlyViewer())->toBeTrue()
        ->and($this->wakasek->isBkHomeroomScoped())->toBeFalse();

    $dashboardRes = $this->actingAs($this->wakasek)
        ->withSession(['active_role' => 'wakasek_kesiswaan'])
        ->get(route('dashboard'));

    $dashboardRes->assertOk()
        ->assertSee(route('bk.dashboard'), false)
        ->assertSee('Bimbingan Konseling', false);

    $bkDashboardRes = $this->actingAs($this->wakasek)
        ->withSession(['active_role' => 'wakasek_kesiswaan'])
        ->get(route('bk.dashboard'));

    $bkDashboardRes->assertOk()
        ->assertSee('Mode Pantau (Baca-Saja)', false)
        ->assertSee(route('bk.students.index'), false)
        ->assertSee(route('bk.curhat.index'), false)
        ->assertSee(route('bk.psychological.index'), false)
        ->assertSee(route('bk.akpd.index'), false)
        ->assertSee(route('bk.sociometry.index'), false)
        ->assertSee(route('bk.counseling.index'), false)
        ->assertSee(route('bk.parent-call.index'), false)
        ->assertSee(route('bk.home-visit.index'), false)
        ->assertSee(route('bk.psychological.class-report'), false)
        ->assertSee(route('bk.rpl.index'), false)
        ->assertSee(route('bk.case-conference.index'), false)
        ->assertSee(route('bk.referral.index'), false)
        ->assertSee(route('bk.tracer.index'), false)
        ->assertSee(route('bk.mutations.index'), false)
        ->assertDontSee(route('bk.counseling.create'), false);
});

test('wakasek kesiswaan can access and view every bk page, detail, report, and print view across all classes without input/edit actions', function () {
    $sessionActing = ['active_role' => 'wakasek_kesiswaan'];

    // Data Siswa & Buku Induk (melihat siswa lintas kelas X dan XI)
    $this->actingAs($this->wakasek)->withSession($sessionActing)
        ->get(route('bk.students.index'))
        ->assertOk()
        ->assertSee($this->studentX->name, false)
        ->assertSee($this->studentXI->name, false)
        ->assertDontSee(route('bk.counseling.create'), false);

    $this->actingAs($this->wakasek)->withSession($sessionActing)
        ->get(route('bk.student.profile360', $this->studentXI))
        ->assertOk()
        ->assertDontSee(route('bk.counseling.create', ['student_id' => $this->studentXI->id]), false)
        ->assertDontSee(route('bk.parent-call.create', ['student_id' => $this->studentXI->id]), false)
        ->assertDontSee(route('bk.home-visit.create', ['student_id' => $this->studentXI->id]), false);

    $this->actingAs($this->wakasek)->withSession($sessionActing)
        ->get(route('bk.students.buku-induk.show', $this->studentXI))
        ->assertOk();

    $this->actingAs($this->wakasek)->withSession($sessionActing)
        ->get(route('bk.students.buku-induk.print', $this->studentXI))
        ->assertOk();

    // Ruang Curhat BK (dapat melihat daftar & pesan, tetapi tidak menghapus unread count maupun menampilkan form kirim)
    $this->actingAs($this->wakasek)->withSession($sessionActing)
        ->get(route('bk.curhat.index', ['c' => $this->consultation->id]))
        ->assertOk()
        ->assertSee($this->consultation->topic, false)
        ->assertSee('Mode Pantau Baca-Saja', false)
        ->assertDontSee('id="chat-input-form"', false)
        ->assertDontSee('id="modal-new-chat"', false)
        ->assertDontSee('Mulai Topik Curhat Baru', false)
        ->assertDontSee(route('bk.curhat.resolve', $this->consultation), false);

    $this->actingAs($this->wakasek)->withSession($sessionActing)
        ->getJson(route('bk.curhat.fetch-messages', $this->consultation))
        ->assertOk()
        ->assertJson(['success' => true]);

    expect($this->consultation->fresh()->unread_counselor_count)->toBe(2);

    // Layanan Konseling
    $this->actingAs($this->wakasek)->withSession($sessionActing)
        ->get(route('bk.counseling.index'))
        ->assertOk()
        ->assertSee($this->session->topic, false)
        ->assertDontSee(route('bk.counseling.create'), false)
        ->assertDontSee(route('bk.counseling.edit', $this->session), false);

    $this->actingAs($this->wakasek)->withSession($sessionActing)
        ->get(route('bk.counseling.show', $this->session))
        ->assertOk()
        ->assertDontSee(route('bk.counseling.edit', $this->session), false);

    $this->actingAs($this->wakasek)->withSession($sessionActing)
        ->get(route('bk.counseling.print', $this->session))
        ->assertOk();

    $this->actingAs($this->wakasek)->withSession($sessionActing)
        ->get(route('bk.counseling.recap.print'))
        ->assertOk();

    // Home Visit
    $this->actingAs($this->wakasek)->withSession($sessionActing)
        ->get(route('bk.home-visit.index'))
        ->assertOk()
        ->assertDontSee(route('bk.home-visit.create'), false);

    $this->actingAs($this->wakasek)->withSession($sessionActing)
        ->get(route('bk.home-visit.show', $this->visit))
        ->assertOk()
        ->assertDontSee(route('bk.home-visit.edit', $this->visit), false);

    $this->actingAs($this->wakasek)->withSession($sessionActing)
        ->get(route('bk.home-visit.print', $this->visit))
        ->assertOk();

    // Panggilan Orang Tua
    $this->actingAs($this->wakasek)->withSession($sessionActing)
        ->get(route('bk.parent-call.index'))
        ->assertOk()
        ->assertDontSee(route('bk.parent-call.create'), false)
        ->assertDontSee(route('bk.parent-call.edit', $this->parentCall), false)
        ->assertDontSee('action="'.route('bk.parent-call.destroy', $this->parentCall).'"', false)
        ->assertDontSee('title="Hapus Data"', false);

    $this->actingAs($this->wakasek)->withSession($sessionActing)
        ->get(route('bk.parent-call.show', $this->parentCall))
        ->assertOk()
        ->assertDontSee(route('bk.parent-call.edit', $this->parentCall), false);

    $this->actingAs($this->wakasek)->withSession($sessionActing)
        ->get(route('bk.parent-call.print-letter', $this->parentCall))
        ->assertOk();

    $this->actingAs($this->wakasek)->withSession($sessionActing)
        ->get(route('bk.parent-call.print-berita-acara', $this->parentCall))
        ->assertOk();

    // Sosiometri
    $this->actingAs($this->wakasek)->withSession($sessionActing)
        ->get(route('bk.sociometry.index'))
        ->assertOk()
        ->assertDontSee(route('bk.sociometry.create'), false);

    $this->actingAs($this->wakasek)->withSession($sessionActing)
        ->get(route('bk.sociometry.show', $this->sociometry))
        ->assertOk()
        ->assertDontSee('id="form-input-respon"', false)
        ->assertDontSee(route('bk.sociometry.response', $this->sociometry), false);

    $this->actingAs($this->wakasek)->withSession($sessionActing)
        ->get(route('bk.sociometry.print', $this->sociometry))
        ->assertOk();

    // Psikotes & Peta Profil Kelas & Holistik 360
    $this->actingAs($this->wakasek)->withSession($sessionActing)
        ->get(route('bk.psychological.index'))
        ->assertOk()
        ->assertDontSee(route('bk.psychological.demo-seed'), false)
        ->assertDontSee(url('/bk/psikotes/hasil/'.$this->psychResult->id.'/ai-analysis'), false);

    $this->actingAs($this->wakasek)->withSession($sessionActing)
        ->get(route('bk.psychological.result', $this->psychResult))
        ->assertOk()
        ->assertDontSee(route('bk.psychological.generate-ai', $this->psychResult), false);

    $this->actingAs($this->wakasek)->withSession($sessionActing)
        ->get(route('bk.psychological.print', $this->psychResult))
        ->assertOk();

    $this->actingAs($this->wakasek)->withSession($sessionActing)
        ->get(route('bk.psychological.holistic', $this->studentX))
        ->assertOk();

    $this->actingAs($this->wakasek)->withSession($sessionActing)
        ->get(route('bk.psychological.holistic.print', $this->studentX))
        ->assertOk();

    $this->actingAs($this->wakasek)->withSession($sessionActing)
        ->get(route('bk.psychological.class-report'))
        ->assertOk()
        ->assertDontSee(route('bk.counseling.create', ['student_id' => $this->studentX->id]), false);

    // AKPD Diagnostik
    $this->actingAs($this->wakasek)->withSession($sessionActing)
        ->get(route('bk.akpd.index'))
        ->assertOk();

    $this->actingAs($this->wakasek)->withSession($sessionActing)
        ->get(route('bk.akpd.show', $this->akpd))
        ->assertOk()
        ->assertDontSee(route('bk.akpd.take', $this->akpd), false)
        ->assertDontSee('response/'.$this->akpdResponse->id, false);

    $this->actingAs($this->wakasek)->withSession($sessionActing)
        ->get(route('bk.akpd.individual', [$this->akpd, $this->studentX]))
        ->assertOk();

    $this->actingAs($this->wakasek)->withSession($sessionActing)
        ->get(route('bk.akpd.print-individual', [$this->akpd, $this->studentX]))
        ->assertOk();

    $this->actingAs($this->wakasek)->withSession($sessionActing)
        ->get(route('bk.akpd.class-report', $this->akpd))
        ->assertOk();

    $this->actingAs($this->wakasek)->withSession($sessionActing)
        ->get(route('bk.akpd.print-class', $this->akpd))
        ->assertOk();

    $this->actingAs($this->wakasek)->withSession($sessionActing)
        ->get(route('bk.akpd.print-analysis', $this->akpd))
        ->assertOk();

    // RPL BK 1 Lembar
    $this->actingAs($this->wakasek)->withSession($sessionActing)
        ->get(route('bk.rpl.index'))
        ->assertOk()
        ->assertDontSee(route('bk.rpl.create'), false);

    $this->actingAs($this->wakasek)->withSession($sessionActing)
        ->get(route('bk.rpl.show', $this->rpl))
        ->assertOk()
        ->assertDontSee(route('bk.rpl.edit', $this->rpl), false);

    $this->actingAs($this->wakasek)->withSession($sessionActing)
        ->get(route('bk.rpl.print', $this->rpl))
        ->assertOk();

    // Konferensi Kasus
    $this->actingAs($this->wakasek)->withSession($sessionActing)
        ->get(route('bk.case-conference.index'))
        ->assertOk()
        ->assertDontSee(route('bk.case-conference.create'), false);

    $this->actingAs($this->wakasek)->withSession($sessionActing)
        ->get(route('bk.case-conference.show', $this->caseConference))
        ->assertOk()
        ->assertDontSee(route('bk.case-conference.edit', $this->caseConference), false);

    $this->actingAs($this->wakasek)->withSession($sessionActing)
        ->get(route('bk.case-conference.print', $this->caseConference))
        ->assertOk();

    // Alih Tangan Kasus
    $this->actingAs($this->wakasek)->withSession($sessionActing)
        ->get(route('bk.referral.index'))
        ->assertOk()
        ->assertDontSee(route('bk.referral.create'), false);

    $this->actingAs($this->wakasek)->withSession($sessionActing)
        ->get(route('bk.referral.show', $this->referral))
        ->assertOk()
        ->assertDontSee(route('bk.referral.edit', $this->referral), false);

    $this->actingAs($this->wakasek)->withSession($sessionActing)
        ->get(route('bk.referral.print', $this->referral))
        ->assertOk();

    // Tracer Alumni
    $this->actingAs($this->wakasek)->withSession($sessionActing)
        ->get(route('bk.tracer.index'))
        ->assertOk()
        ->assertSee($this->tracer->full_name, false)
        ->assertDontSee(route('bk.tracer.edit', $this->tracer), false)
        ->assertDontSee('action="'.route('bk.tracer.destroy', $this->tracer).'"', false)
        ->assertDontSee('title="Hapus Data"', false);

    $this->actingAs($this->wakasek)->withSession($sessionActing)
        ->get(route('bk.tracer.show', $this->tracer))
        ->assertOk()
        ->assertDontSee(route('bk.tracer.edit', $this->tracer), false);

    $this->actingAs($this->wakasek)->withSession($sessionActing)
        ->get(route('bk.tracer.print'))
        ->assertOk();

    // Buku Mutasi Siswa di BK (Mode Baca-Saja)
    $this->actingAs($this->wakasek)->withSession($sessionActing)
        ->get(route('bk.mutations.index'))
        ->assertOk()
        ->assertSee('Mode Pantau (Baca-Saja)', false)
        ->assertSee($this->mutation->document_number, false)
        ->assertDontSee('Catat Mutasi Siswa', false)
        ->assertDontSee('id="modal-mutation"', false)
        ->assertDontSee('action="'.route('bk.mutations.destroy', $this->mutation).'"', false)
        ->assertDontSee('title="Hapus Mutasi"', false);

    $this->actingAs($this->wakasek)->withSession($sessionActing)
        ->get(route('bk.mutations.print-book'))
        ->assertOk();

    $this->actingAs($this->wakasek)->withSession($sessionActing)
        ->get(route('bk.mutations.print-letter', $this->mutation))
        ->assertOk();
});

test('wakasek kesiswaan receives 403 forbidden on every bk input, edit, update, delete, submit, ai, and curhat write endpoint', function () {
    $sessionActing = ['active_role' => 'wakasek_kesiswaan'];

    $getCreateOrEditUrls = [
        route('bk.counseling.create'),
        route('bk.counseling.edit', $this->session),
        route('bk.home-visit.create'),
        route('bk.home-visit.edit', $this->visit),
        route('bk.parent-call.create'),
        route('bk.parent-call.edit', $this->parentCall),
        route('bk.sociometry.create'),
        route('bk.rpl.create'),
        route('bk.rpl.edit', $this->rpl),
        route('bk.case-conference.create'),
        route('bk.case-conference.edit', $this->caseConference),
        route('bk.referral.create'),
        route('bk.referral.edit', $this->referral),
        route('bk.tracer.edit', $this->tracer),
        route('bk.psychological.take', $this->psychTest->slug),
        route('bk.akpd.take', $this->akpd),
    ];

    foreach ($getCreateOrEditUrls as $url) {
        $this->actingAs($this->wakasek)
            ->withSession($sessionActing)
            ->get($url)
            ->assertStatus(403);
    }

    // POST endpoints
    $this->actingAs($this->wakasek)->withSession($sessionActing)
        ->post(route('bk.counseling.store'), ['student_id' => $this->studentX->id])
        ->assertStatus(403);

    $this->actingAs($this->wakasek)->withSession($sessionActing)
        ->post(route('bk.home-visit.store'), ['student_id' => $this->studentX->id])
        ->assertStatus(403);

    $this->actingAs($this->wakasek)->withSession($sessionActing)
        ->post(route('bk.parent-call.store'), ['student_id' => $this->studentX->id])
        ->assertStatus(403);

    $this->actingAs($this->wakasek)->withSession($sessionActing)
        ->post(route('bk.sociometry.store'), ['class_id' => $this->classX->id])
        ->assertStatus(403);

    $this->actingAs($this->wakasek)->withSession($sessionActing)
        ->post(route('bk.sociometry.response', $this->sociometry), ['student_id' => $this->studentX->id])
        ->assertStatus(403);

    $this->actingAs($this->wakasek)->withSession($sessionActing)
        ->post(route('bk.psychological.submit', $this->psychTest->slug), ['answers' => [1 => 3]])
        ->assertStatus(403);

    $this->actingAs($this->wakasek)->withSession($sessionActing)
        ->post(route('bk.psychological.generate-ai', $this->psychResult))
        ->assertStatus(403);

    $this->actingAs($this->wakasek)->withSession($sessionActing)
        ->post(route('bk.psychological.demo-seed'), ['slug' => 'vak'])
        ->assertStatus(403);

    $this->actingAs($this->wakasek)->withSession($sessionActing)
        ->post(route('bk.akpd.submit', $this->akpd), ['student_id' => $this->studentX->id])
        ->assertStatus(403);

    $this->actingAs($this->wakasek)->withSession($sessionActing)
        ->post(route('bk.rpl.store'), ['topic' => 'Uji Ilegal'])
        ->assertStatus(403);

    $this->actingAs($this->wakasek)->withSession($sessionActing)
        ->post(route('bk.case-conference.store'), ['student_id' => $this->studentX->id])
        ->assertStatus(403);

    $this->actingAs($this->wakasek)->withSession($sessionActing)
        ->post(route('bk.referral.store'), ['student_id' => $this->studentX->id])
        ->assertStatus(403);

    $this->actingAs($this->wakasek)->withSession($sessionActing)
        ->post(route('bk.curhat.store'), ['student_id' => $this->studentX->id, 'topic' => 'Test'])
        ->assertStatus(403);

    $this->actingAs($this->wakasek)->withSession($sessionActing)
        ->postJson(route('bk.curhat.message', $this->consultation), ['message' => 'Pesan ilegal'])
        ->assertStatus(403);

    $this->actingAs($this->wakasek)->withSession($sessionActing)
        ->post(route('bk.curhat.resolve', $this->consultation))
        ->assertStatus(403);

    $this->actingAs($this->wakasek)->withSession($sessionActing)
        ->post(route('bk.mutations.store'), [
            'student_id' => $this->studentX->id,
            'mutation_type' => 'Pindah Sekolah',
            'mutation_date' => now()->toDateString(),
        ])
        ->assertStatus(403);

    // PUT endpoints
    $putUrls = [
        route('bk.counseling.update', $this->session),
        route('bk.home-visit.update', $this->visit),
        route('bk.parent-call.update', $this->parentCall),
        route('bk.rpl.update', $this->rpl),
        route('bk.case-conference.update', $this->caseConference),
        route('bk.referral.update', $this->referral),
        route('bk.tracer.update', $this->tracer),
        route('bk.mutations.update', $this->mutation),
    ];

    foreach ($putUrls as $url) {
        $this->actingAs($this->wakasek)
            ->withSession($sessionActing)
            ->put($url, [])
            ->assertStatus(403);
    }

    // DELETE endpoints
    $deleteUrls = [
        route('bk.counseling.destroy', $this->session),
        route('bk.home-visit.destroy', $this->visit),
        route('bk.parent-call.destroy', $this->parentCall),
        route('bk.sociometry.destroy', $this->sociometry),
        route('bk.psychological.destroy', $this->psychResult),
        route('bk.akpd.response.destroy', [$this->akpd, $this->akpdResponse]),
        route('bk.rpl.destroy', $this->rpl),
        route('bk.case-conference.destroy', $this->caseConference),
        route('bk.referral.destroy', $this->referral),
        route('bk.tracer.destroy', $this->tracer),
        route('bk.curhat.destroy', $this->consultation),
        route('bk.mutations.destroy', $this->mutation),
    ];

    foreach ($deleteUrls as $url) {
        $this->actingAs($this->wakasek)
            ->withSession($sessionActing)
            ->delete($url)
            ->assertStatus(403);
    }
});

test('multi-role user holding both koordinator_bk and wakasek_kesiswaan switches cleanly between full write mode and read-only mode', function () {
    $dualRoleUser = User::factory()->create([
        'name' => 'Pejabat Ganda BK Kesiswaan',
        'role' => 'wakasek_kesiswaan',
        'roles' => ['guru', 'koordinator_bk', 'wakasek_kesiswaan'],
        'is_active' => true,
    ]);

    // Mode aktif Wakasek Kesiswaan -> baca-saja pada BK
    $this->actingAs($dualRoleUser)
        ->withSession(['active_role' => 'wakasek_kesiswaan'])
        ->get(route('bk.counseling.create'))
        ->assertStatus(403);

    $this->actingAs($dualRoleUser)
        ->withSession(['active_role' => 'wakasek_kesiswaan'])
        ->get(route('bk.counseling.index'))
        ->assertOk()
        ->assertDontSee(route('bk.counseling.create'), false);

    // Mode aktif Koordinator BK -> kelola penuh BK
    $this->actingAs($dualRoleUser)
        ->withSession(['active_role' => 'koordinator_bk'])
        ->get(route('bk.counseling.create'))
        ->assertOk();

    $this->actingAs($dualRoleUser)
        ->withSession(['active_role' => 'koordinator_bk'])
        ->get(route('bk.counseling.index'))
        ->assertOk()
        ->assertSee(route('bk.counseling.create'), false);
});
