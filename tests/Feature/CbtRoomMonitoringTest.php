<?php

use App\Models\AcademicYear;
use App\Models\CbtExam;
use App\Models\CbtExamQuestion;
use App\Models\CbtRoom;
use App\Models\CbtRoomStudent;
use App\Models\CbtSession;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Support\PurePhpZip;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->academicYear = AcademicYear::where('is_active', true)->first()
        ?? AcademicYear::create([
            'name' => '2026/2027',
            'semester' => '1',
            'is_active' => true,
            'start_date' => '2026-07-13',
            'end_date' => '2027-06-25',
        ]);

    $this->superAdmin = User::factory()->create([
        'role' => 'super_admin',
        'roles' => ['super_admin'],
    ]);

    $this->adminUser = User::factory()->create([
        'role' => 'admin',
        'roles' => ['admin'],
    ]);

    $this->wakasek = User::factory()->create([
        'role' => 'wakasek_kurikulum',
        'roles' => ['wakasek_kurikulum', 'guru'],
    ]);

    $this->teacherUser = User::factory()->create([
        'role' => 'guru',
        'roles' => ['guru'],
    ]);

    $this->teacher = Teacher::create([
        'user_id' => $this->teacherUser->id,
        'nip' => '199001012020011001',
        'name' => 'Guru Pengampu Uji',
        'gender' => 'L',
        'is_active' => true,
    ]);

    $this->classX = SchoolClass::create([
        'name' => 'X-UJI-1',
        'grade' => 'X',
        'academic_year_id' => $this->academicYear->id,
    ]);

    $this->classXI = SchoolClass::create([
        'name' => 'XI-UJI-1',
        'grade' => 'XI',
        'academic_year_id' => $this->academicYear->id,
    ]);

    $this->createStudent = function (string $name, string $nis, SchoolClass $class) {
        $user = User::factory()->create([
            'role' => 'siswa',
            'roles' => ['siswa'],
        ]);

        return Student::create([
            'user_id' => $user->id,
            'nis' => $nis,
            'nisn' => '00'.$nis,
            'name' => $name,
            'gender' => 'L',
            'class_id' => $class->id,
            'academic_year_id' => $this->academicYear->id,
            'is_active' => true,
        ]);
    };

    $this->studentX1 = ($this->createStudent)('Siswa Kelas X Satu', '20261001', $this->classX);
    $this->studentX2 = ($this->createStudent)('Siswa Kelas X Dua', '20261002', $this->classX);
    $this->studentXI1 = ($this->createStudent)('Siswa Kelas XI Satu', '20261101', $this->classXI);
    $this->studentXI2 = ($this->createStudent)('Siswa Kelas XI Dua', '20261102', $this->classXI);

    $this->subjectMath = Subject::create([
        'code' => 'MAT-UJI',
        'name' => 'Matematika Uji',
        'grade' => 'X',
        'group' => 'Umum',
        'kkm' => 75,
        'is_active' => true,
    ]);

    $this->subjectPhysics = Subject::create([
        'code' => 'FIS-UJI',
        'name' => 'Fisika Uji',
        'grade' => 'XI',
        'group' => 'Pilihan',
        'kkm' => 75,
        'is_active' => true,
    ]);
});

test('admin dan wakasek kurikulum dapat membuat ruang ujian serta membagikan siswa lintas kelas secara zig-zag dan manual', function () {
    $this->actingAs($this->wakasek)
        ->post(route('cbt.rooms.store'), [
            'name' => 'Ruang 01',
            'code' => 'R01',
            'location' => 'Gedung A Lt 1',
            'capacity' => 2,
            'proctor_name' => 'Pengawas Satu',
        ])
        ->assertRedirect();

    $this->actingAs($this->adminUser)
        ->post(route('cbt.rooms.store'), [
            'name' => 'Ruang 02',
            'code' => 'R02',
            'location' => 'Gedung A Lt 1',
            'capacity' => 2,
            'proctor_name' => 'Pengawas Dua',
        ])
        ->assertRedirect();

    $room1 = CbtRoom::where('name', 'Ruang 01')->firstOrFail();
    $room2 = CbtRoom::where('name', 'Ruang 02')->firstOrFail();

    // Zig-zag cross-grade distribution across Class X + Class XI
    $this->actingAs($this->wakasek)
        ->post(route('cbt.rooms.auto_distribute'), [
            'class_ids' => [$this->classX->id, $this->classXI->id],
            'room_ids' => [$room1->id, $room2->id],
            'create_room_count' => 0,
            'capacity' => 2,
            'mode' => 'zigzag',
        ])
        ->assertRedirect();

    $room1Students = CbtRoomStudent::with('student')
        ->where('cbt_room_id', $room1->id)
        ->get()
        ->pluck('student.class_id')
        ->all();

    $room2Students = CbtRoomStudent::with('student')
        ->where('cbt_room_id', $room2->id)
        ->get()
        ->pluck('student.class_id')
        ->all();

    // Each room mixes Grade X and Grade XI students
    expect($room1Students)->toHaveCount(2)
        ->and($room1Students)->toContain($this->classX->id, $this->classXI->id)
        ->and($room2Students)->toHaveCount(2)
        ->and($room2Students)->toContain($this->classX->id, $this->classXI->id);

    // Manual assign moves studentXI2 to Ruang 01 when synced
    $this->actingAs($this->adminUser)
        ->post(route('cbt.rooms.assign_students', $room1->id), [
            'student_ids' => [$this->studentX1->id, $this->studentXI1->id, $this->studentXI2->id],
            'sync_room' => 1,
        ])
        ->assertRedirect();

    expect(CbtRoomStudent::where('cbt_room_id', $room1->id)->count())->toBe(3)
        ->and(CbtRoomStudent::where('student_id', $this->studentXI2->id)->first()?->cbt_room_id)->toBe($room1->id);

    // Ensure rooms index view compiles & renders cleanly when populated with rooms and students
    $this->actingAs($this->adminUser)
        ->get(route('cbt.rooms.index'))
        ->assertOk()
        ->assertSee('Ruang 01', false)
        ->assertSee('Ruang 02', false);

    // Remove single student from Ruang 01
    $this->actingAs($this->adminUser)
        ->delete(route('cbt.rooms.remove_student', [$room1->id, $this->studentXI2->id]))
        ->assertRedirect();

    expect(CbtRoomStudent::where('student_id', $this->studentXI2->id)->exists())->toBeFalse();
});

test('siswa yang memulai ujian otomatis mewarisi ruang master dan ditolak mengakses menu ruang admin', function () {
    $room1 = CbtRoom::create([
        'name' => 'Ruang 01',
        'code' => 'R01',
        'capacity' => 36,
        'is_active' => true,
        'created_by' => $this->adminUser->id,
    ]);

    CbtRoomStudent::create([
        'cbt_room_id' => $room1->id,
        'student_id' => $this->studentX1->id,
        'seat_number' => 'R01-01',
        'assigned_by' => $this->adminUser->id,
    ]);

    $exam = CbtExam::create([
        'title' => 'SAS Matematika Uji',
        'exam_code' => 'SAS-MAT-01',
        'exam_type' => 'SAS',
        'subject_id' => $this->subjectMath->id,
        'teacher_id' => $this->teacher->id,
        'duration_minutes' => 60,
        'require_token' => false,
        'enable_geofence' => false,
        'enable_camera' => true,
        'status' => 'published',
        'start_time' => now()->subHour(),
        'end_time' => now()->addHours(2),
        'created_by' => $this->teacherUser->id,
    ]);
    $exam->classes()->attach($this->classX->id);

    CbtExamQuestion::create([
        'cbt_exam_id' => $exam->id,
        'question_number' => 1,
        'question_type' => 'multiple_choice',
        'question_text' => 'Berapa 2 + 2?',
        'options' => [
            ['label' => 'A', 'text' => '3'],
            ['label' => 'B', 'text' => '4'],
        ],
        'correct_answer' => 'B',
        'score_weight' => 10,
    ]);

    $studentUser = User::findOrFail($this->studentX1->user_id);

    // Student cannot open proctor/admin CBT Room endpoints
    $this->actingAs($studentUser)->get(route('cbt.rooms.index'))->assertForbidden();
    $this->actingAs($studentUser)->get(route('cbt.rooms.monitor'))->assertForbidden();
    $this->actingAs($studentUser)->get(route('cbt.rooms.monitor_feed'))->assertForbidden();

    // Student dashboard shows master room badge and starting exam inherits room_name
    $this->actingAs($studentUser)
        ->get(route('cbt.student.index'))
        ->assertOk()
        ->assertSee('Ruang 01', false);

    $this->actingAs($studentUser)
        ->post(route('cbt.student.start', $exam->id))
        ->assertRedirect(route('cbt.student.take', $exam->id));

    $session = CbtSession::where('cbt_exam_id', $exam->id)
        ->where('student_id', $this->studentX1->id)
        ->firstOrFail();

    expect($session->room_name)->toBe('Ruang 01');
});

test('monitoring kamera berbasis ruang melacak siswa online meninggalkan dan tidak online lintas mata pelajaran dalam satu ruang', function () {
    $room1 = CbtRoom::create([
        'name' => 'Ruang 01',
        'code' => 'R01',
        'location' => 'Lab Komputer 1',
        'capacity' => 36,
        'is_active' => true,
        'created_by' => $this->adminUser->id,
    ]);

    $room2 = CbtRoom::create([
        'name' => 'Ruang 02',
        'code' => 'R02',
        'location' => 'Lab Komputer 2',
        'capacity' => 36,
        'is_active' => true,
        'created_by' => $this->adminUser->id,
    ]);

    // Mix Grade X and Grade XI inside Ruang 01 + 1 student in Ruang 02
    CbtRoomStudent::create(['cbt_room_id' => $room1->id, 'student_id' => $this->studentX1->id, 'seat_number' => 'R01-01']);
    CbtRoomStudent::create(['cbt_room_id' => $room1->id, 'student_id' => $this->studentXI1->id, 'seat_number' => 'R01-02']);
    CbtRoomStudent::create(['cbt_room_id' => $room1->id, 'student_id' => $this->studentX2->id, 'seat_number' => 'R01-03']);
    CbtRoomStudent::create(['cbt_room_id' => $room2->id, 'student_id' => $this->studentXI2->id, 'seat_number' => 'R02-01']);

    $examMath = CbtExam::create([
        'title' => 'SAS Matematika Kelas X',
        'exam_code' => 'SAS-MATH-X',
        'exam_type' => 'SAS',
        'subject_id' => $this->subjectMath->id,
        'teacher_id' => $this->teacher->id,
        'duration_minutes' => 60,
        'enable_camera' => true,
        'status' => 'published',
        'start_time' => now()->subHour(),
        'end_time' => now()->addHours(2),
        'created_by' => $this->teacherUser->id,
    ]);
    $examMath->classes()->attach($this->classX->id);

    $examPhysics = CbtExam::create([
        'title' => 'SAS Fisika Kelas XI',
        'exam_code' => 'SAS-PHYS-XI',
        'exam_type' => 'SAS',
        'subject_id' => $this->subjectPhysics->id,
        'teacher_id' => $this->teacher->id,
        'duration_minutes' => 60,
        'enable_camera' => true,
        'status' => 'published',
        'start_time' => now()->subHour(),
        'end_time' => now()->addHours(2),
        'created_by' => $this->teacherUser->id,
    ]);
    $examPhysics->classes()->attach($this->classXI->id);

    // 1. studentX1 in Ruang 01 taking Math -> ONLINE with active recent camera
    CbtSession::create([
        'cbt_exam_id' => $examMath->id,
        'student_id' => $this->studentX1->id,
        'session_token' => Str::random(40),
        'room_name' => 'Ruang 01',
        'status' => 'in_progress',
        'camera_status' => 'active',
        'last_camera_snapshot_path' => 'cbt/snapshots/x1.jpg',
        'last_camera_at' => now(),
        'started_at' => now()->subMinutes(5),
        'remaining_seconds' => 3300,
    ]);

    // 2. studentXI1 in Ruang 01 taking Physics -> AWAY (camera denied / blocked)
    CbtSession::create([
        'cbt_exam_id' => $examPhysics->id,
        'student_id' => $this->studentXI1->id,
        'session_token' => Str::random(40),
        'room_name' => 'Ruang 01',
        'status' => 'in_progress',
        'camera_status' => 'denied',
        'is_blocked' => true,
        'violation_count' => 2,
        'started_at' => now()->subMinutes(10),
        'remaining_seconds' => 3000,
    ]);

    // 3. studentX2 in Ruang 01 has no session -> OFFLINE

    // 4. studentXI2 in Ruang 02 taking Physics -> ONLINE inside Ruang 02
    CbtSession::create([
        'cbt_exam_id' => $examPhysics->id,
        'student_id' => $this->studentXI2->id,
        'session_token' => Str::random(40),
        'room_name' => 'Ruang 02',
        'status' => 'in_progress',
        'camera_status' => 'active',
        'last_camera_snapshot_path' => 'cbt/snapshots/xi2.jpg',
        'last_camera_at' => now(),
        'started_at' => now()->subMinutes(3),
        'remaining_seconds' => 3420,
    ]);

    // Sync published exams with rooms
    $this->actingAs($this->superAdmin)
        ->post(route('cbt.rooms.sync_exams'))
        ->assertRedirect();

    expect($examMath->fresh()->available_rooms)->toContain('Ruang 01', 'Ruang 02');

    // Super Admin, Admin, Wakasek Kurikulum can access monitor page & JSON feed
    foreach ([$this->superAdmin, $this->adminUser, $this->wakasek] as $actor) {
        $this->actingAs($actor)
            ->get(route('cbt.rooms.monitor', ['room_id' => $room1->id]))
            ->assertOk()
            ->assertSee('Monitoring Kamera Wajah Siswa per Ruang Ujian', false)
            ->assertSee('Menu Ruang Ujian', false)
            ->assertSee('Monitoring Kamera per Ruang', false)
            ->assertDontSee('Monitor Kamera Ruang', false);
    }

    // Filter feed by Ruang 01
    $resRoom1 = $this->actingAs($this->wakasek)
        ->getJson(route('cbt.rooms.monitor_feed', ['room_id' => $room1->id]))
        ->assertOk()
        ->json();

    expect($resRoom1['stats'])->toMatchArray([
        'total' => 3,
        'online' => 1,
        'away' => 1,
        'submitted' => 0,
        'offline' => 1,
    ]);

    $byStudentRoom1 = collect($resRoom1['students'])->keyBy('student_id');
    expect($byStudentRoom1[$this->studentX1->id]['presence_state'])->toBe('online')
        ->and($byStudentRoom1[$this->studentX1->id]['subject_name'])->toBe('Matematika Uji')
        ->and($byStudentRoom1[$this->studentXI1->id]['presence_state'])->toBe('away')
        ->and($byStudentRoom1[$this->studentXI1->id]['subject_name'])->toBe('Fisika Uji')
        ->and($byStudentRoom1[$this->studentX2->id]['presence_state'])->toBe('offline')
        ->and($byStudentRoom1->has($this->studentXI2->id))->toBeFalse();

    // Filter feed by Ruang 02 shows only Ruang 02 student
    $resRoom2 = $this->actingAs($this->adminUser)
        ->getJson(route('cbt.rooms.monitor_feed', ['room_id' => $room2->id]))
        ->assertOk()
        ->json();

    expect($resRoom2['stats'])->toMatchArray([
        'total' => 1,
        'online' => 1,
        'away' => 0,
        'submitted' => 0,
        'offline' => 0,
    ]);
    expect($resRoom2['students'][0]['student_id'])->toBe($this->studentXI2->id);
});

test('optimasi skala 1000 siswa mendukung upload kamera binary blob ambang sinyal 75 detik dan sinkronisasi timer ringan', function () {
    Storage::fake('local');

    $room1 = CbtRoom::create([
        'name' => 'Ruang Skala 01',
        'code' => 'RS01',
        'capacity' => 36,
        'is_active' => true,
        'created_by' => $this->adminUser->id,
    ]);
    CbtRoomStudent::create(['cbt_room_id' => $room1->id, 'student_id' => $this->studentX1->id, 'seat_number' => 'RS01-01']);

    $exam = CbtExam::create([
        'title' => 'SAS Matematika Skala Besar',
        'exam_code' => 'SAS-SCALE-01',
        'exam_type' => 'SAS',
        'subject_id' => $this->subjectMath->id,
        'teacher_id' => $this->teacher->id,
        'duration_minutes' => 90,
        'require_token' => false,
        'enable_geofence' => false,
        'enable_camera' => true,
        'status' => 'published',
        'start_time' => now()->subHour(),
        'end_time' => now()->addHours(2),
        'created_by' => $this->teacherUser->id,
    ]);
    $exam->classes()->attach($this->classX->id);

    CbtExamQuestion::create([
        'cbt_exam_id' => $exam->id,
        'question_number' => 1,
        'question_type' => 'multiple_choice',
        'question_text' => 'Berapa 5 x 5?',
        'options' => [
            ['label' => 'A', 'text' => '25'],
            ['label' => 'B', 'text' => '20'],
        ],
        'correct_answer' => 'A',
        'score_weight' => 10,
    ]);

    $studentUser = User::findOrFail($this->studentX1->user_id);

    $this->actingAs($studentUser)
        ->post(route('cbt.student.start', $exam->id))
        ->assertRedirect(route('cbt.student.take', $exam->id));

    // Player renders scale optimizations (240x180 canvas, Blob upload, 25s + jitter)
    $this->actingAs($studentUser)
        ->get(route('cbt.student.take', $exam->id))
        ->assertOk()
        ->assertSee('width="240" height="180"', false)
        ->assertSee('scheduleNextCameraSnapshot', false);

    // Binary Blob upload succeeds and saves file + active status
    $blobFile = UploadedFile::fake()->create('cam.jpg', 4, 'image/jpeg');
    $this->actingAs($studentUser)
        ->post(route('cbt.student.camera_snapshot', $exam->id), [
            'camera_status' => 'active',
            'snapshot' => $blobFile,
        ])
        ->assertOk()
        ->assertJson([
            'success' => true,
            'camera_status' => 'active',
        ]);

    $session = CbtSession::where('cbt_exam_id', $exam->id)
        ->where('student_id', $this->studentX1->id)
        ->firstOrFail();

    Storage::disk('local')->assertExists($session->last_camera_snapshot_path);

    // Lightweight timer-only ping updates remaining_seconds without creating bogus answers
    $this->actingAs($studentUser)
        ->postJson(route('cbt.student.save_answer', $exam->id), [
            'question_id' => 0,
            'remaining_seconds' => 4200,
            'timer_only' => 1,
        ])
        ->assertOk()
        ->assertJson([
            'success' => true,
            'timer_synced' => true,
        ]);

    expect($session->fresh()->remaining_seconds)->toBe(4200);

    // Snapshot 50s ago stays ONLINE (within 75s threshold for 25-30s jitter cadence)
    $session->update(['last_camera_at' => now()->subSeconds(50)]);
    $feedFresh = $this->actingAs($this->wakasek)
        ->getJson(route('cbt.rooms.monitor_feed', ['room_id' => $room1->id]))
        ->assertOk()
        ->json();
    expect($feedFresh['students'][0]['presence_state'])->toBe('online');

    // Snapshot 80s ago switches to AWAY
    $session->update(['last_camera_at' => now()->subSeconds(80)]);
    $feedStale = $this->actingAs($this->wakasek)
        ->getJson(route('cbt.rooms.monitor_feed', ['room_id' => $room1->id]))
        ->assertOk()
        ->json();
    expect($feedStale['students'][0]['presence_state'])->toBe('away');

    // Monitor view exposes 12s auto-sync & pagination controls
    $this->actingAs($this->wakasek)
        ->get(route('cbt.rooms.monitor', ['room_id' => $room1->id]))
        ->assertOk()
        ->assertSee('Auto-Sync 12 dtk: AKTIF', false)
        ->assertSee('ROOM_MONITOR_PAGE_SIZE = 36', false);
});

test('tanda tangan digital siswa saat masuk ujian otomatis tervalidasi ke daftar hadir ruang kelas mapel serta export nilai excel xlsx', function () {
    $room1 = CbtRoom::create([
        'name' => 'Ruang VIP 01',
        'code' => 'RVP01',
        'location' => 'Gedung Utama Lt 2',
        'capacity' => 30,
        'proctor_name' => 'Pengawas Ruang VIP',
        'is_active' => true,
        'created_by' => $this->adminUser->id,
    ]);

    // Mix Grade X and Grade XI inside Ruang VIP 01
    CbtRoomStudent::create(['cbt_room_id' => $room1->id, 'student_id' => $this->studentX1->id, 'seat_number' => '01']);
    CbtRoomStudent::create(['cbt_room_id' => $room1->id, 'student_id' => $this->studentXI1->id, 'seat_number' => '02']);

    // Check exam creation UI exposes attendance signature option
    $this->actingAs($this->wakasek)
        ->get(route('cbt.exams.create'))
        ->assertOk()
        ->assertSee('Wajib Tanda Tangan Daftar Hadir Digital', false);

    // Create published exam for Class X (Matematika Uji)
    $this->actingAs($this->wakasek)
        ->post(route('cbt.exams.store'), [
            'title' => 'SAS Matematika Signature Uji',
            'exam_code' => 'SAS-SIG-01',
            'exam_type' => 'SAS',
            'subject_id' => $this->subjectMath->id,
            'teacher_id' => $this->teacher->id,
            'duration_minutes' => 90,
            'class_ids' => [$this->classX->id],
            'require_token' => '0',
            'enable_geofence' => '0',
            'enable_attendance_signature' => '1',
        ])
        ->assertRedirect();

    $examMath = CbtExam::where('exam_code', 'SAS-SIG-01')->firstOrFail();
    expect((bool) $examMath->enable_attendance_signature)->toBeTrue();

    $question = CbtExamQuestion::create([
        'cbt_exam_id' => $examMath->id,
        'question_number' => 1,
        'question_type' => 'multiple_choice',
        'question_text' => 'Ibu kota Jawa Barat adalah?',
        'options' => [
            ['label' => 'A', 'text' => 'Bandung'],
            ['label' => 'B', 'text' => 'Surabaya'],
        ],
        'correct_answer' => 'A',
        'score_weight' => 10,
    ]);

    $examPhysics = CbtExam::create([
        'title' => 'SAS Fisika Signature Uji',
        'exam_code' => 'SAS-SIG-02',
        'exam_type' => 'SAS',
        'subject_id' => $this->subjectPhysics->id,
        'teacher_id' => $this->teacher->id,
        'duration_minutes' => 90,
        'require_token' => false,
        'enable_geofence' => false,
        'enable_attendance_signature' => true,
        'status' => 'published',
        'start_time' => now()->subHour(),
        'end_time' => now()->addHours(2),
        'created_by' => $this->teacherUser->id,
    ]);
    $examPhysics->classes()->attach($this->classXI->id);

    $studentUserX1 = User::findOrFail($this->studentX1->user_id);
    $studentUserXI1 = User::findOrFail($this->studentXI1->user_id);

    // Reject if signature pad marked required in UI form but omitted
    $this->actingAs($studentUserX1)
        ->post(route('cbt.student.start', $examMath->id), [
            'attendance_signature_required' => '1',
            'attendance_signature' => '',
        ])
        ->assertRedirect()
        ->assertSessionHas('error');

    // Submit valid PNG canvas signature when entering exam
    $sampleSig = 'data:image/png;base64,'.base64_encode(str_repeat('PNGSIGDATA', 6));
    $this->actingAs($studentUserX1)
        ->post(route('cbt.student.start', $examMath->id), [
            'attendance_signature_required' => '1',
            'attendance_signature' => $sampleSig,
        ])
        ->assertRedirect(route('cbt.student.take', $examMath->id));

    $sessX1 = CbtSession::where('cbt_exam_id', $examMath->id)
        ->where('student_id', $this->studentX1->id)
        ->firstOrFail();

    expect((bool) $sessX1->attendance_validated)->toBeTrue()
        ->and($sessX1->attendance_signature_data)->toBe($sampleSig)
        ->and($sessX1->attendance_signed_at)->not->toBeNull()
        ->and($sessX1->room_name)->toBe('Ruang VIP 01');

    // Student camera workspace has dedicated non-overlapping dock container (no fixed overlay covering questions)
    $this->actingAs($studentUserX1)
        ->get(route('cbt.student.take', $examMath->id))
        ->assertOk()
        ->assertSee('Ruang Kamera Pengawasan Siswa', false)
        ->assertDontSee('fixed bottom-16 right-3', false);

    // Student submits answer and finishes so score is TUNTAS (100)
    $this->actingAs($studentUserX1)
        ->postJson(route('cbt.student.save_answer', $examMath->id), [
            'question_id' => $question->id,
            'answer' => 'A',
            'remaining_seconds' => 5000,
        ])
        ->assertOk();

    $this->actingAs($studentUserX1)
        ->postJson(route('cbt.student.finish', $examMath->id))
        ->assertOk();

    // Student XI-1 in same room stays unsigned/not entered
    // Verify Part 1: Daftar Hadir & Berita Acara PER RUANGAN (mix Grade X + XI)
    $this->actingAs($this->wakasek)
        ->get(route('cbt.rooms.daftar_hadir', ['room_id' => $room1->id]))
        ->assertOk()
        ->assertSee('Ruang VIP 01', false)
        ->assertSee($this->studentX1->name, false)
        ->assertSee($this->studentXI1->name, false)
        ->assertSee('TERVALIDASI', false)
        ->assertSee($sampleSig, false)
        ->assertSee('X-UJI-1:', false)
        ->assertSee('XI-UJI-1:', false);

    $this->actingAs($this->wakasek)
        ->get(route('cbt.rooms.berita_acara', ['room_id' => $room1->id]))
        ->assertOk()
        ->assertSee('BERITA ACARA PELAKSANAAN ASESMEN UJIAN ONLINE (CBT) — PER RUANGAN', false)
        ->assertSee('X-UJI-1', false)
        ->assertSee('XI-UJI-1', false)
        ->assertSee($this->studentXI1->name, false);

    // Blank manual format for room
    $this->actingAs($this->wakasek)
        ->get(route('cbt.rooms.daftar_hadir', ['room_id' => $room1->id, 'is_manual' => 1]))
        ->assertOk()
        ->assertSee('Format Blanko Manual Tulis Tangan', false);

    // Verify Part 2: Daftar Hadir & Berita Acara PER MATA PELAJARAN & PER KELAS
    $this->actingAs($this->wakasek)
        ->get(route('cbt.documents.daftar_hadir', ['exam' => $examMath->id, 'class_id' => $this->classX->id]))
        ->assertOk()
        ->assertSee($this->studentX1->name, false)
        ->assertSee('TERVALIDASI', false)
        ->assertSee($sampleSig, false)
        ->assertSee('X-UJI-1:', false);

    $this->actingAs($this->wakasek)
        ->get(route('cbt.documents.berita_acara', ['exam' => $examMath->id, 'class_id' => $this->classX->id]))
        ->assertOk()
        ->assertSee('Rekapitulasi Kehadiran Tervalidasi Per Kelas:', false)
        ->assertSee('X-UJI-1', false);

    // Student cannot access room documents or Excel score export
    $this->actingAs($studentUserX1)->get(route('cbt.rooms.daftar_hadir'))->assertForbidden();
    $this->actingAs($studentUserX1)->get(route('cbt.rooms.berita_acara'))->assertForbidden();
    $this->actingAs($studentUserX1)->get(route('cbt.exams.export_excel', $examMath->id))->assertForbidden();

    // Export Nilai PDF print report & Excel (.xlsx) verification
    $this->actingAs($studentUserX1)->get(route('cbt.exams.print_results', $examMath->id))->assertForbidden();

    $this->actingAs($this->wakasek)
        ->get(route('cbt.exams.print_results', $examMath->id))
        ->assertOk()
        ->assertSee('DAFTAR NILAI HASIL KEGIATAN ASESMEN UJIAN ONLINE (CBT)', false)
        ->assertSee($this->studentX1->name, false)
        ->assertSee('TUNTAS', false);

    // Export Nilai Excel (.xlsx) verification via PurePhpZip inspection
    $excelResp = $this->actingAs($this->wakasek)
        ->get(route('cbt.exams.export_excel', $examMath->id))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

    $entries = PurePhpZip::readEntriesFromBinary($excelResp->getContent());
    expect($entries['[Content_Types].xml'])
        ->toContain('application/vnd.openxmlformats-package.relationships+xml')
        ->not->toContain('officedocument.relationships+xml');
    expect($entries)->toHaveKeys([
        '[Content_Types].xml',
        '_rels/.rels',
        'xl/workbook.xml',
        'xl/_rels/workbook.xml.rels',
        'xl/styles.xml',
        'xl/sharedStrings.xml',
        'xl/worksheets/sheet1.xml',
        'xl/worksheets/sheet2.xml',
        'xl/worksheets/sheet3.xml',
    ]);

    expect($entries['xl/workbook.xml'])
        ->toContain('Rekap Nilai Ujian')
        ->toContain('Rekap Per Kelas')
        ->toContain('Analisis Butir Soal');

    expect($entries['xl/sharedStrings.xml'])
        ->toContain($this->studentX1->name)
        ->toContain('Ruang VIP 01')
        ->toContain('TERVALIDASI (TTD)')
        ->toContain('TUNTAS');
});
