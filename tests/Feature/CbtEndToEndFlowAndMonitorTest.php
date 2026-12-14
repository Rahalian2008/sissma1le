<?php

use App\Models\AcademicYear;
use App\Models\CbtExam;
use App\Models\CbtExamQuestion;
use App\Models\CbtSession;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Services\CbtGradingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->academicYear = AcademicYear::where('is_active', true)->first()
        ?? AcademicYear::create([
            'name' => '2026/2027',
            'semester' => '1',
            'is_active' => true,
            'start_date' => '2026-07-13',
            'end_date' => '2027-06-25',
        ]);

    $this->admin = User::factory()->create(['role' => 'admin', 'roles' => ['admin']]);
    $this->teacherUser = User::factory()->create(['role' => 'guru', 'roles' => ['guru']]);
    $this->teacher = Teacher::create([
        'user_id' => $this->teacherUser->id,
        'nip' => '198801012015011001',
        'name' => 'Guru CBT Lengkap',
        'gender' => 'L',
        'is_active' => true,
    ]);

    $this->class = SchoolClass::create([
        'name' => "XII IPA 'A'",
        'grade' => 'XII',
        'academic_year_id' => $this->academicYear->id,
    ]);

    $this->studentUser = User::factory()->create(['name' => 'Siswa CBT Uji', 'role' => 'siswa', 'roles' => ['siswa']]);
    $this->student = Student::create([
        'user_id' => $this->studentUser->id,
        'class_id' => $this->class->id,
        'nis' => '20269901',
        'nisn' => '0099887701',
        'name' => 'Siswa CBT Uji',
        'gender' => 'L',
        'academic_year_id' => $this->academicYear->id,
        'is_active' => true,
    ]);

    $this->subject = Subject::create([
        'code' => 'BIO-CBT',
        'name' => 'Biologi TKA',
        'grade' => 'XII',
        'group' => 'Umum',
        'kkm' => 75,
        'is_active' => true,
    ]);
});

test('lembar soal CBT mengirim seluruh butir soal aman dalam JSON script walau berisi rumus LaTeX dan tanda kutip kelas', function () {
    $exam = CbtExam::create([
        'title' => 'Simulasi TKA "Biologi & Sains"',
        'exam_code' => 'TKA-BIO-99',
        'exam_type' => 'TKA',
        'subject_id' => $this->subject->id,
        'teacher_id' => $this->teacher->id,
        'duration_minutes' => 60,
        'require_token' => false,
        'enable_geofence' => false,
        'enable_camera' => true,
        'enable_attendance_signature' => true,
        'randomize_questions' => true,
        'randomize_options' => true,
        'status' => 'published',
        'start_time' => now()->subMinute(),
        'end_time' => now()->addHours(2),
        'created_by' => $this->teacherUser->id,
    ]);
    $exam->classes()->attach($this->class->id);

    CbtExamQuestion::create([
        'cbt_exam_id' => $exam->id,
        'question_number' => 1,
        'question_type' => 'multiple_choice',
        'stimulus' => 'Reaksi fotosintesis $\\ce{6CO2 + 6H2O -> C6H12O6 + 6O2}$ berlangsung di "kloroplas".',
        'question_text' => 'Berapakah hasil dari $\\frac{1}{2} + \\frac{1}{2}$?',
        'options' => ['A' => '1', 'B' => '2', 'C' => '3', 'D' => '4', 'E' => ''],
        'correct_answer' => 'A',
        'score_weight' => 10,
    ]);

    CbtExamQuestion::create([
        'cbt_exam_id' => $exam->id,
        'question_number' => 2,
        'question_type' => 'true_false',
        'question_text' => 'Tentukan benar atau salah pernyataan sel berikut:',
        'options' => [
            ['id' => 'S1', 'statement' => 'Mitokondria menghasilkan ATP'],
            ['id' => 'S2', 'statement' => 'Ribosom berfungsi sebagai dinding sel'],
        ],
        'correct_answer' => [
            ['id' => 'S1', 'is_true' => true],
            ['id' => 'S2', 'is_true' => false],
        ],
        'score_weight' => 10,
    ]);

    $sig = 'data:image/png;base64,'.base64_encode(str_repeat('A', 64));

    $this->actingAs($this->studentUser)
        ->post(route('cbt.student.start', $exam->id), [
            'attendance_signature' => $sig,
            'attendance_signature_required' => '1',
        ])
        ->assertRedirect(route('cbt.student.take', $exam->id));

    $takeRes = $this->actingAs($this->studentUser)
        ->get(route('cbt.student.take', $exam->id))
        ->assertOk();

    $html = $takeRes->getContent();
    expect($html)->toContain('id="cbt-player-payload"')
        ->and($html)->toContain('x-data="cbtPlayer()"')
        ->and($html)->not->toContain('JSON.parse(\'[{');

    preg_match('/<script id="cbt-player-payload" type="application\/json">(.*?)<\/script>/s', $html, $matches);
    expect($matches)->toHaveCount(2);

    $payload = json_decode($matches[1], true);
    expect($payload['questions'])->toHaveCount(2)
        ->and($payload['enableCamera'])->toBeTrue()
        ->and($payload['studentClassName'])->toBe("XII IPA 'A'");

    $mcQuestion = collect($payload['questions'])->firstWhere('question_type', 'multiple_choice');
    expect($mcQuestion['normalized_options'])->toHaveCount(4);
});

test('siswa aktif yang belum dipetakan di Menu Ruang tetap tampil dengan foto kamera live di Monitor Ruang dan endpoint camera-feed', function () {
    Storage::fake('local');

    $exam = CbtExam::create([
        'title' => 'SAS IPA Terpadu',
        'exam_code' => 'SAS-IPA-88',
        'exam_type' => 'SAS',
        'subject_id' => $this->subject->id,
        'teacher_id' => $this->teacher->id,
        'duration_minutes' => 90,
        'available_rooms' => ['Ruang Live 01'],
        'require_token' => false,
        'enable_geofence' => false,
        'enable_camera' => true,
        'enable_attendance_signature' => false,
        'status' => 'published',
        'start_time' => now()->subMinute(),
        'end_time' => now()->addHours(2),
        'created_by' => $this->teacherUser->id,
    ]);
    $exam->classes()->attach($this->class->id);

    $qTf = CbtExamQuestion::create([
        'cbt_exam_id' => $exam->id,
        'question_number' => 1,
        'question_type' => 'true_false',
        'question_text' => 'Evaluasi pernyataan berikut:',
        'options' => [
            ['id' => 'S1', 'statement' => 'DNA terdapat di nukleus'],
            ['id' => 'S2', 'statement' => 'Eritrosit dewasa berinti banyak'],
        ],
        'correct_answer' => [
            ['id' => 'S1', 'is_true' => true],
            ['id' => 'S2', 'is_true' => false],
        ],
        'score_weight' => 50,
    ]);

    $qMatch = CbtExamQuestion::create([
        'cbt_exam_id' => $exam->id,
        'question_number' => 2,
        'question_type' => 'matching',
        'question_text' => 'Pasangkan organel dengan fungsinya:',
        'options' => [
            'premises' => [
                ['id' => 1, 'text' => 'Mitokondria'],
                ['id' => 2, 'text' => 'Ribosom'],
            ],
            'responses' => [
                ['id' => 'A', 'text' => 'Respirasi sel'],
                ['id' => 'B', 'text' => 'Sintesis protein'],
            ],
        ],
        'correct_answer' => [
            ['premise_id' => 1, 'response_id' => 'A'],
            ['premise_id' => 2, 'response_id' => 'B'],
        ],
        'score_weight' => 50,
    ]);

    $this->actingAs($this->studentUser)
        ->post(route('cbt.student.start', $exam->id))
        ->assertRedirect(route('cbt.student.take', $exam->id));

    $session = CbtSession::where('cbt_exam_id', $exam->id)
        ->where('student_id', $this->student->id)
        ->firstOrFail();

    expect($session->room_name)->toBe('Ruang Live 01');

    // Simulasi upload foto snapshot kamera base64 seperti player JS
    $fakeJpeg = "\xFF\xD8\xFF\xE0".str_repeat('J', 200);
    $snapRes = $this->actingAs($this->studentUser)
        ->postJson(route('cbt.student.camera_snapshot', $exam->id), [
            'camera_status' => 'active',
            'image_data' => 'data:image/jpeg;base64,'.base64_encode($fakeJpeg),
        ]);

    $snapRes->assertOk()
        ->assertJson([
            'success' => true,
            'camera_status' => 'active',
            'has_snapshot' => true,
        ]);

    // Pengawas membuka Monitor Kamera Ruang tanpa harus mengisi cbt_room_students manual
    $this->actingAs($this->admin)
        ->get(route('cbt.rooms.monitor'))
        ->assertOk()
        ->assertSee('Ruang Live 01');

    $feedJson = $this->actingAs($this->admin)
        ->getJson(route('cbt.rooms.monitor_feed'))
        ->assertOk()
        ->json();

    expect($feedJson['stats']['online'])->toBe(1)
        ->and($feedJson['students'])->toHaveCount(1)
        ->and($feedJson['students'][0]['student_id'])->toBe($this->student->id)
        ->and($feedJson['students'][0]['has_snapshot'])->toBeTrue()
        ->and($feedJson['students'][0]['camera_feed_url'])->toStartWith('/cbt/exams/'.$exam->id.'/sessions/'.$session->id.'/camera-feed');

    // Ambil gambar kamera langsung
    $imgRes = $this->actingAs($this->admin)
        ->get($feedJson['students'][0]['camera_feed_url']);

    $imgRes->assertOk()
        ->assertHeader('Content-Type', 'image/jpeg');

    // Simpan jawaban true_false dan matching sesuai format UI player
    $this->actingAs($this->studentUser)
        ->postJson(route('cbt.student.save_answer', $exam->id), [
            'question_id' => $qTf->id,
            'answer' => ['0' => 'true', '1' => 'false'],
            'is_doubtful' => false,
            'remaining_seconds' => 3000,
        ])
        ->assertOk()
        ->assertJson(['success' => true]);

    $this->actingAs($this->studentUser)
        ->postJson(route('cbt.student.save_answer', $exam->id), [
            'question_id' => $qMatch->id,
            'answer' => ['0' => 'Respirasi sel', '1' => 'Sintesis protein'],
            'is_doubtful' => false,
            'remaining_seconds' => 2950,
        ])
        ->assertOk()
        ->assertJson(['success' => true]);

    $this->actingAs($this->studentUser)
        ->postJson(route('cbt.student.finish', $exam->id), ['auto_submit' => false])
        ->assertOk()
        ->assertJson(['success' => true]);

    app(CbtGradingService::class)->recalculateSession($session->fresh());

    expect((float) $session->fresh()->final_grade)->toBe(100.0);
});

test('ujian berstatus ongoing tetap aktif di portal siswa, monitor ruang, dan menyertakan CSS/feed relatif', function () {
    $exam = CbtExam::create([
        'title' => 'Asesmen Ongoing TKA Matematika',
        'exam_code' => 'TKA-ONG-01',
        'exam_type' => 'tka_sma',
        'subject_id' => $this->subject->id,
        'teacher_id' => $this->teacher->id,
        'duration_minutes' => 90,
        'available_rooms' => ['Ruang Ongoing 01'],
        'require_token' => false,
        'enable_geofence' => false,
        'enable_camera' => true,
        'enable_attendance_signature' => false,
        'status' => 'ongoing',
        'start_time' => now()->subMinutes(10),
        'end_time' => now()->addHours(2),
        'created_by' => $this->teacherUser->id,
    ]);
    $exam->classes()->attach($this->class->id);

    CbtExamQuestion::create([
        'cbt_exam_id' => $exam->id,
        'question_number' => 1,
        'question_type' => 'multiple_choice',
        'question_text' => 'Hasil dari 6 x 7 adalah ...',
        'options' => ['A' => '36', 'B' => '42', 'C' => '48', 'D' => '49'],
        'correct_answer' => 'B',
        'score_weight' => 10,
    ]);

    expect($exam->isActiveNow())->toBeTrue();

    $portalRes = $this->actingAs($this->studentUser)
        ->get(route('cbt.student.index'))
        ->assertOk()
        ->assertSee('Asesmen Ongoing TKA Matematika');

    expect($portalRes->getContent())->toContain('background-color: #1d4f91');

    $this->actingAs($this->studentUser)
        ->post(route('cbt.student.start', $exam->id))
        ->assertRedirect(route('cbt.student.take', $exam->id));

    $takeHtml = $this->actingAs($this->studentUser)
        ->get(route('cbt.student.take', $exam->id))
        ->assertOk()
        ->getContent();

    expect($takeHtml)->toContain('.z-\[65\]')
        ->and($takeHtml)->toContain('.bg-\[\#1d4f91\]');

    $roomMonitorHtml = $this->actingAs($this->admin)
        ->get(route('cbt.rooms.monitor'))
        ->assertOk()
        ->getContent();

    expect($roomMonitorHtml)->toContain('.cursor-zoom-in')
        ->and($roomMonitorHtml)->toContain('Ruang Ongoing 01');

    $examMonitorHtml = $this->actingAs($this->admin)
        ->get(route('cbt.exams.monitor', $exam->id))
        ->assertOk()
        ->getContent();

    expect($examMonitorHtml)->toContain('.bg-indigo-950\/85')
        ->and($examMonitorHtml)->toContain("'/cbt/exams/{$exam->id}/monitor-feed'");
});
