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
    expect($mcQuestion['normalized_options'])->toHaveCount(4)
        ->and(array_column($mcQuestion['normalized_options'], 'display_key'))->toBe(['A', 'B', 'C', 'D']);

    expect($html)->toContain('opt.display_key || String.fromCharCode(65 + idx)');
});

test('acak opsi pilihan ganda hanya mengacak posisi isi jawaban dengan label A-B-C-D tetap urut normal serta koreksi nilai akurat', function () {
    $exam = CbtExam::create([
        'title' => 'TKA Uji Acak Posisi Jawaban',
        'exam_code' => 'TKA-SHUFFLE-01',
        'exam_type' => 'tka_sma',
        'subject_id' => $this->subject->id,
        'teacher_id' => $this->teacher->id,
        'duration_minutes' => 60,
        'require_token' => false,
        'enable_geofence' => false,
        'enable_camera' => false,
        'enable_attendance_signature' => false,
        'randomize_questions' => true,
        'randomize_options' => true,
        'status' => 'published',
        'start_time' => now()->subMinute(),
        'end_time' => now()->addHours(2),
        'created_by' => $this->teacherUser->id,
    ]);
    $exam->classes()->attach($this->class->id);

    $qMc = CbtExamQuestion::create([
        'cbt_exam_id' => $exam->id,
        'question_number' => 1,
        'question_type' => 'multiple_choice',
        'question_text' => 'Ibu kota Provinsi Jawa Timur adalah ...',
        'options' => [
            'A' => 'Surabaya',
            'B' => 'Bandung',
            'C' => 'Semarang',
            'D' => 'Serang',
        ],
        'correct_answer' => 'A',
        'score_weight' => 10,
    ]);

    $this->actingAs($this->studentUser)
        ->post(route('cbt.student.start', $exam->id))
        ->assertRedirect(route('cbt.student.take', $exam->id));

    $takeHtml = $this->actingAs($this->studentUser)
        ->get(route('cbt.student.take', $exam->id))
        ->assertOk()
        ->getContent();

    preg_match('/<script id="cbt-player-payload" type="application\/json">(.*?)<\/script>/s', $takeHtml, $m);
    $payload = json_decode($m[1], true);
    $opts = $payload['questions'][0]['normalized_options'];

    // Label huruf visual dari atas ke bawah wajib tetap A, B, C, D secara berurutan
    expect(array_column($opts, 'display_key'))->toBe(['A', 'B', 'C', 'D']);

    // Cari opsi "Surabaya" di layar siswa & kirimkan canonical key-nya ('A') saat siswa memilih posisi tampilannya
    $surabayaOption = collect($opts)->firstWhere('text', 'Surabaya');
    expect($surabayaOption)->not->toBeNull()
        ->and($surabayaOption['key'])->toBe('A');

    $session = CbtSession::where('cbt_exam_id', $exam->id)
        ->where('student_id', $this->student->id)
        ->firstOrFail();

    $this->actingAs($this->studentUser)
        ->postJson(route('cbt.student.save_answer', $exam->id), [
            'question_id' => $qMc->id,
            'answer' => $surabayaOption['key'],
            'is_doubtful' => false,
        ])
        ->assertOk();

    app(CbtGradingService::class)->recalculateSession($session->fresh());
    expect((float) $session->fresh()->final_grade)->toBe(100.0);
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

test('signaling WebRTC live video antara siswa dan pengawas serta throttling frame CCTV bekerja dengan aman', function () {
    Storage::fake('local');

    $exam = CbtExam::create([
        'title' => 'TKA Live Video CCTV',
        'exam_code' => 'TKA-VID-01',
        'exam_type' => 'tka_sma',
        'subject_id' => $this->subject->id,
        'teacher_id' => $this->teacher->id,
        'duration_minutes' => 90,
        'available_rooms' => ['Ruang Live Video'],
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

    $this->actingAs($this->studentUser)
        ->post(route('cbt.student.start', $exam->id))
        ->assertRedirect(route('cbt.student.take', $exam->id));

    $session = CbtSession::where('cbt_exam_id', $exam->id)
        ->where('student_id', $this->student->id)
        ->firstOrFail();

    // Siswa tidak boleh mengakses endpoint signaling pengawas
    $this->actingAs($this->studentUser)
        ->postJson(route('cbt.webrtc.proctor_sync'), [
            'viewer_id' => 'view_hack',
            'watch_session_ids' => [$session->id],
        ])
        ->assertForbidden();

    // 1. Pengawas mulai menonton & mengirim WebRTC Offer + ICE
    $this->actingAs($this->admin)
        ->postJson(route('cbt.webrtc.proctor_sync'), [
            'viewer_id' => 'view_proctor_1',
            'watch_session_ids' => [$session->id],
            'offers' => [
                $session->id => [
                    'offer_id' => 'off_1001',
                    'type' => 'offer',
                    'sdp' => 'v=0-fake-offer-sdp',
                ],
            ],
            'ice_candidates' => [
                $session->id => [
                    ['candidate' => 'candidate:1 1 udp 2122260223 192.168.1.10 50000 typ host', 'sdpMid' => '0', 'sdpMLineIndex' => 0],
                ],
            ],
        ])
        ->assertOk()
        ->assertJsonPath('success', true);

    // 2. Siswa mengambil offer via student-sync & membalas dengan answer + ICE siswa
    $studentPull = $this->actingAs($this->studentUser)
        ->postJson(route('cbt.student.webrtc_sync', $exam->id), [
            'boot_id' => 'boot_stu_99',
        ])
        ->assertOk()
        ->json();

    expect($studentPull['watch_active'])->toBeTrue()
        ->and($studentPull['watchers_count'])->toBe(1)
        ->and($studentPull['offers'])->toHaveCount(1)
        ->and($studentPull['offers'][0]['offer_id'])->toBe('off_1001')
        ->and($studentPull['offers'][0]['sdp'])->toBe('v=0-fake-offer-sdp');

    $this->actingAs($this->studentUser)
        ->postJson(route('cbt.student.webrtc_sync', $exam->id), [
            'boot_id' => 'boot_stu_99',
            'answers' => [
                'view_proctor_1' => [
                    'offer_id' => 'off_1001',
                    'type' => 'answer',
                    'sdp' => 'v=0-fake-answer-sdp',
                ],
            ],
            'ice_candidates' => [
                'view_proctor_1' => [
                    ['candidate' => 'candidate:2 1 udp 2122260223 192.168.1.25 51000 typ host', 'sdpMid' => '0', 'sdpMLineIndex' => 0],
                ],
            ],
        ])
        ->assertOk();

    // 3. Pengawas menerima answer & ICE siswa dalam batch proctor-sync
    $proctorPoll = $this->actingAs($this->admin)
        ->postJson(route('cbt.webrtc.proctor_sync'), [
            'viewer_id' => 'view_proctor_1',
            'watch_session_ids' => [$session->id],
        ])
        ->assertOk()
        ->json();

    $sessSync = $proctorPoll['sessions'][$session->id] ?? null;
    expect($sessSync)->not->toBeNull()
        ->and($sessSync['student_boot_id'])->toBe('boot_stu_99')
        ->and($sessSync['answer']['sdp'])->toBe('v=0-fake-answer-sdp')
        ->and($sessSync['ice_candidates'])->toHaveCount(1);

    // 4. Mode live stream frame cepat melaporkan watch_active & memperbarui file serta frame_ts
    $fakeJpeg = "\xFF\xD8\xFF\xE0".str_repeat('V', 200);
    $snapRes = $this->actingAs($this->studentUser)
        ->postJson(route('cbt.student.camera_snapshot', $exam->id), [
            'camera_status' => 'active',
            'is_live_frame' => 1,
            'image_data' => 'data:image/jpeg;base64,'.base64_encode($fakeJpeg),
        ])
        ->assertOk()
        ->json();

    expect($snapRes['watch_active'])->toBeTrue()
        ->and($snapRes['frame_ts'])->toBeGreaterThan(0);

    // 4b. Pengawas membuka Modal Zoom untuk sesi ini -> student mendapat zoom_active = true, dan WebP + ETag 304 bekerja
    $this->actingAs($this->admin)
        ->postJson(route('cbt.webrtc.proctor_sync'), [
            'viewer_id' => 'view_proctor_1',
            'watch_session_ids' => [$session->id],
            'zoom_session_id' => $session->id,
        ])
        ->assertOk();

    $zoomCheck = $this->actingAs($this->studentUser)
        ->postJson(route('cbt.student.webrtc_sync', $exam->id), [
            'boot_id' => 'boot_stu_99',
        ])
        ->assertOk()
        ->json();

    expect($zoomCheck['zoom_active'])->toBeTrue();

    $fakeWebp = "RIFF\x00\x00\x00\x00WEBPVP8 ".str_repeat('W', 160);
    $webpSnap = $this->actingAs($this->studentUser)
        ->postJson(route('cbt.student.camera_snapshot', $exam->id), [
            'camera_status' => 'active',
            'is_live_frame' => 1,
            'image_data' => 'data:image/webp;base64,'.base64_encode($fakeWebp),
        ])
        ->assertOk()
        ->json();

    $feedFirst = $this->actingAs($this->admin)
        ->get(route('cbt.exams.camera_feed', [$exam->id, $session->id]))
        ->assertOk()
        ->assertHeader('Content-Type', 'image/webp');

    $etag = $feedFirst->headers->get('ETag');
    expect($etag)->not->toBeEmpty()
        ->and($webpSnap['zoom_active'])->toBeTrue();

    $this->actingAs($this->admin)
        ->withHeaders(['If-None-Match' => $etag])
        ->get(route('cbt.exams.camera_feed', [$exam->id, $session->id]))
        ->assertStatus(304);

    // Tutup Zoom
    $this->actingAs($this->admin)
        ->postJson(route('cbt.webrtc.proctor_sync'), [
            'viewer_id' => 'view_proctor_1',
            'watch_session_ids' => [$session->id],
            'zoom_session_id' => 0,
        ])
        ->assertOk();

    $afterZoomClose = $this->actingAs($this->studentUser)
        ->postJson(route('cbt.student.webrtc_sync', $exam->id), [
            'boot_id' => 'boot_stu_99',
        ])
        ->assertOk()
        ->json();

    expect($afterZoomClose['zoom_active'])->toBeFalse();

    // 5. Pengawas berhenti menonton -> status pantauan siswa kembali idle (hemat server)
    $this->actingAs($this->admin)
        ->postJson(route('cbt.webrtc.proctor_sync'), [
            'viewer_id' => 'view_proctor_1',
            'watch_session_ids' => [],
            'stop_session_ids' => [$session->id],
        ])
        ->assertOk();

    $afterStop = $this->actingAs($this->studentUser)
        ->postJson(route('cbt.student.webrtc_sync', $exam->id), [
            'boot_id' => 'boot_stu_99',
        ])
        ->assertOk()
        ->json();

    expect($afterStop['watch_active'])->toBeFalse()
        ->and($afterStop['watchers_count'])->toBe(0);

    // 6. Halaman player dan kedua halaman monitor memuat modul live video & elemen <video>/<canvas>
    $takeHtml = $this->actingAs($this->studentUser)->get(route('cbt.student.take', $exam->id))->assertOk()->getContent();
    $roomMonitorHtml = $this->actingAs($this->admin)->get(route('cbt.rooms.monitor'))->assertOk()->getContent();
    $examMonitorHtml = $this->actingAs($this->admin)->get(route('cbt.exams.monitor', $exam->id))->assertOk()->getContent();

    expect($takeHtml)->toContain('js/cbt-live-video.js')
        ->and($takeHtml)->toContain('webrtcSyncUrl')
        ->and($roomMonitorHtml)->toContain('js/cbt-live-video.js')
        ->and($roomMonitorHtml)->toContain('data-live-video')
        ->and($roomMonitorHtml)->toContain('data-zoom-live-video')
        ->and($examMonitorHtml)->toContain('js/cbt-live-video.js')
        ->and($examMonitorHtml)->toContain('data-live-video')
        ->and($examMonitorHtml)->toContain('data-zoom-live-video');
});
