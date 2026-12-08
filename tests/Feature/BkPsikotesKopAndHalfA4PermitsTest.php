<?php

use App\Models\AiSetting;
use App\Models\Attendance;
use App\Models\BkPsychologicalTest;
use App\Models\BkPsychologicalTestQuestion;
use App\Models\CourseClass;
use App\Models\EarlyLeaveRequest;
use App\Models\KurnasCourseScore;
use App\Models\SchoolClass;
use App\Models\SchoolExitPermit;
use App\Models\SchoolSetting;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Services\BkPsychologicalTestService;
use Database\Seeders\BkPsychologicalTestSeeder;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    $this->seed(BkPsychologicalTestSeeder::class);

    SchoolSetting::set('gemini_api_key', '');
    config(['services.gemini.api_key' => '']);
    $aiSetting = AiSetting::current();
    $aiSetting->update([
        'provider' => 'local_heuristic',
        'model' => 'local_heuristic',
        'api_key' => null,
        'is_active' => false,
    ]);

    $this->schoolClass = SchoolClass::firstOrCreate(
        ['name' => 'XI-F-1'],
        ['grade' => 'XI']
    );

    $this->counselor = User::where('role', 'guru_bk')->first()
        ?? User::factory()->create(['role' => 'guru_bk']);

    $this->guruPiket = User::where('role', 'guru')->first()
        ?? User::factory()->create(['role' => 'guru']);

    $this->studentUser = User::factory()->create(['role' => 'siswa']);
    $this->student1 = Student::create([
        'user_id' => $this->studentUser->id,
        'nis' => '260001',
        'nisn' => '0092600001',
        'name' => 'Nadia Putri Pratama',
        'class_id' => $this->schoolClass->id,
        'gender' => 'P',
        'is_active' => true,
    ]);

    $this->studentUser2 = User::factory()->create(['role' => 'siswa']);
    $this->student2 = Student::create([
        'user_id' => $this->studentUser2->id,
        'nis' => '260002',
        'nisn' => '0092600002',
        'name' => 'Rafi Ahmad Fauzan',
        'class_id' => $this->schoolClass->id,
        'gender' => 'L',
        'is_active' => true,
    ]);
});

test('psikotes deterministic engine yields dimension-specific recommendations grounded in real items without fabricating missing data', function () {
    AiSetting::query()->update(['is_active' => false]);

    $riasecTest = BkPsychologicalTest::where('slug', 'riasec')->firstOrFail();
    $service = app(BkPsychologicalTestService::class);

    // 1. Dominan Investigative (I)
    $answersI = [];
    foreach ($riasecTest->questions as $q) {
        $answersI[$q->id] = $q->dimension === 'I' ? 4 : 1;
    }
    $resultI = $service->evaluateTest($riasecTest, $this->student1, $answersI);

    expect($resultI->dominant_dimension)->toBe('I');
    expect($resultI->ai_report['ringkasan_eksekutif'])->toContain('100%');
    $majorsI = collect($resultI->ai_report['rekomendasi_perguruan_tinggi_dan_karir']['program_studi'])->pluck('jurusan')->implode(' | ');
    expect($majorsI)->toContain('Ilmu Komputer');

    // 2. Dominan Artistic (A) pada siswa kedua menghasilkan rekomendasi berbeda (bukan sama rata)
    $answersA = [];
    foreach ($riasecTest->questions as $q) {
        $answersA[$q->id] = $q->dimension === 'A' ? 4 : 1;
    }
    $resultA = $service->evaluateTest($riasecTest, $this->student2, $answersA);

    expect($resultA->dominant_dimension)->toBe('A');
    $majorsA = collect($resultA->ai_report['rekomendasi_perguruan_tinggi_dan_karir']['program_studi'])->pluck('jurusan')->implode(' | ');
    expect($majorsA)->toContain('Desain Komunikasi Visual');
    expect($majorsA)->not->toBe($majorsI);

    // Pastikan butir pernyataan nyata tercatat di kekuatan utama
    expect(implode(' ', $resultI->ai_report['kekuatan_dan_area_pengembangan']['kekuatan_utama']))
        ->toContain('Skor 4/4');
});

test('psikotes online Gemini AI sends grounded student school records and locks true numeric test scores against hallucination', function () {
    AiSetting::query()->delete();
    AiSetting::create([
        'provider' => 'gemini',
        'model' => 'gemini-flash-lite-latest',
        'api_key' => 'test-fake-gemini-key',
        'temperature' => 0.15,
        'max_tokens' => 4096,
        'is_active' => true,
    ]);

    // Tambahkan catatan presensi & nilai akademik nyata untuk siswa
    Attendance::create([
        'student_id' => $this->student1->id,
        'nis' => $this->student1->nis,
        'nisn' => $this->student1->nisn,
        'student_name' => $this->student1->name,
        'class_id' => $this->schoolClass->id,
        'date' => now()->toDateString(),
        'time' => '07:00:00',
        'method' => 'RFID',
        'status' => 'HADIR',
    ]);

    $teacher = Teacher::first() ?? Teacher::create([
        'name' => 'Guru Uji Mapel',
        'nip' => '198501012010011001',
        'is_active' => true,
    ]);
    $subject = Subject::first() ?? Subject::create([
        'name' => 'Biologi Eksperimental',
        'code' => 'BIO-TEST',
    ]);
    $courseClass = CourseClass::create([
        'subject_id' => $subject->id,
        'class_id' => $this->schoolClass->id,
        'teacher_id' => $teacher->id,
    ]);
    KurnasCourseScore::create([
        'course_class_id' => $courseClass->id,
        'student_id' => $this->student1->id,
        'semester' => '1',
        'score' => 91.50,
    ]);

    // Gemini mencoba mengubah skor menjadi 99.9% & skor 99 — backend harus mengunci ulang ke matematika asli!
    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [
                [
                    'content' => [
                        'parts' => [
                            [
                                'text' => json_encode([
                                    'ringkasan_eksekutif' => 'Berdasarkan asesmen VAK, Nadia menunjukkan dominansi Auditori (100%) selaras dengan catatan kehadiran 100% dan nilai Biologi Eksperimental 91.5.',
                                    'hasil_penilaian_keseluruhan' => [
                                        [
                                            'dimensi' => 'AUDITORI',
                                            'nama_dimensi' => 'PALSU',
                                            'skor' => 999,
                                            'persentase' => 99.9,
                                            'kategori' => 'Ngawur',
                                            'interpretasi' => 'Menyerap penjelasan verbal secara efektif.',
                                        ],
                                    ],
                                    'prioritas_keputusan' => [
                                        'level' => 'PRIORITAS_1',
                                        'label' => 'PENGEMBANGAN POTENSI',
                                        'deskripsi' => 'Konsisten tinggi pada aspek auditori.',
                                        'alasan' => 'Skor 100% empiris.',
                                    ],
                                ]),
                            ],
                        ],
                    ],
                ],
            ],
        ], 200),
    ]);

    $vakTest = BkPsychologicalTest::where('slug', 'vak')->firstOrFail();
    $answers = [];
    foreach ($vakTest->questions as $q) {
        $answers[$q->id] = $q->dimension === 'AUDITORI' ? 4 : 1;
    }

    $result = app(BkPsychologicalTestService::class)->evaluateTest($vakTest, $this->student1, $answers);

    Http::assertSent(function ($request): bool {
        $body = $request->data();
        $promptText = $body['contents'][0]['parts'][0]['text'] ?? '';

        return ($body['generationConfig']['temperature'] ?? null) === 0.15
            && ! empty($body['systemInstruction']['parts'][0]['text'])
            && str_contains($promptText, 'Biologi Eksperimental')
            && str_contains($promptText, '91.5');
    });

    expect($result->ai_provider)->toContain('Google Gemini AI Grounded');
    $auditoriRow = collect($result->ai_report['hasil_penilaian_keseluruhan'])->firstWhere('dimensi', 'AUDITORI');
    expect($auditoriRow['skor'])->toBe(32);
    expect((float) $auditoriRow['persentase'])->toBe(100.0);
    expect($auditoriRow['interpretasi'])->toBe('Menyerap penjelasan verbal secara efektif.');
});

test('holistic 360 does not invent dummy vak riasec gardner percentages when subtests are missing', function () {
    AiSetting::query()->update(['is_active' => false]);

    $vakTest = BkPsychologicalTest::where('slug', 'vak')->firstOrFail();
    $answers = [];
    foreach ($vakTest->questions as $q) {
        $answers[$q->id] = $q->dimension === 'AUDITORI' ? 4 : 1;
    }
    app(BkPsychologicalTestService::class)->evaluateTest($vakTest, $this->student1, $answers);

    // RIASEC & Gardner belum dikerjakan siswa1
    $holisticRes = $this->actingAs($this->counselor)->get(route('bk.psychological.holistic', $this->student1));
    $holisticRes->assertOk()
        ->assertSee('AUDITORI')
        ->assertSee('Belum Dilaksanakan')
        ->assertDontSee('65.6%')
        ->assertDontSee('66.7%')
        ->assertDontSee('Kode: SEC');

    $printRes = $this->actingAs($this->counselor)->get(route('bk.psychological.holistic.print', $this->student1));
    $printRes->assertOk()
        ->assertSee('Belum Dilaksanakan')
        ->assertDontSee('65.6%')
        ->assertDontSee('Kode: SEC')
        ->assertDontSee('43.8%');
});

test('bk psychological print and holistic print enlarge school kop instead of 68px thumbnail', function () {
    AiSetting::query()->update(['is_active' => false]);

    $vakTest = BkPsychologicalTest::where('slug', 'vak')->firstOrFail();
    $firstQ = BkPsychologicalTestQuestion::where('test_id', $vakTest->id)->first();
    $result = app(BkPsychologicalTestService::class)->evaluateTest($vakTest, $this->student1, $firstQ ? [$firstQ->id => 4] : []);

    $printSingle = $this->actingAs($this->counselor)->get(route('bk.psychological.print', $result));
    $printSingle->assertOk()
        ->assertSee('max-height: 145px !important;', false)
        ->assertDontSee('max-height: 68px !important;', false);

    $printHolistic = $this->actingAs($this->counselor)->get(route('bk.psychological.holistic.print', $this->student1));
    $printHolistic->assertOk()
        ->assertSee('max-height: 145px !important;', false)
        ->assertDontSee('max-height: 68px !important;', false);
});

test('early leave and school pass print letters use half-A4 slip sizing and support two letters on one A4 sheet', function () {
    $el1 = EarlyLeaveRequest::create([
        'letter_number' => '421.3/SKPC/HALF-001',
        'student_id' => $this->student1->id,
        'date' => now()->toDateString(),
        'leave_time' => '10:30',
        'reason_category' => 'Sakit di Sekolah',
        'reason' => 'Pusing saat pelajaran berlangsung.',
        'pickup_name' => 'Bapak Pratama',
        'status' => 'APPROVED',
        'created_by' => $this->guruPiket->id,
        'approved_by' => $this->guruPiket->id,
    ]);

    $el2 = EarlyLeaveRequest::create([
        'letter_number' => '421.3/SKPC/HALF-002',
        'student_id' => $this->student2->id,
        'date' => now()->toDateString(),
        'leave_time' => '11:15',
        'reason_category' => 'Urusan Keluarga',
        'reason' => 'Mengikuti acara keluarga mendesak.',
        'pickup_name' => 'Ibu Fauzan',
        'status' => 'APPROVED',
        'created_by' => $this->guruPiket->id,
        'approved_by' => $this->guruPiket->id,
    ]);

    // 1. Early Leave single (half A4)
    $elSingle = $this->actingAs($this->guruPiket)->get(route('attendance.early-leave.print', $el1->id));
    $elSingle->assertOk()
        ->assertSee('overflow: visible;', false)
        ->assertSee('max-height: 108px !important;', false)
        ->assertDontSee('overflow: hidden;', false)
        ->assertDontSee("flex-direction: column;\n            justify-content: space-between;", false)
        ->assertSee('SURAT IZIN PULANG CEPAT')
        ->assertSee(strtoupper($this->student1->name))
        ->assertDontSee(strtoupper($this->student2->name));
    expect($elSingle->getContent())->not->toContain("width: 100%;\n            height: 138mm;");
    expect(substr_count($elSingle->getContent(), 'class="permit-slip-half-a4"'))->toBe(1);

    // 2. Early Leave combined 2 letters on 1 A4 sheet
    $elPair = $this->actingAs($this->guruPiket)->get(route('attendance.early-leave.print', ['earlyLeave' => $el1->id, 'second_id' => $el2->id]));
    $elPair->assertOk()
        ->assertSee(strtoupper($this->student1->name))
        ->assertSee(strtoupper($this->student2->name));
    expect(substr_count($elPair->getContent(), 'class="permit-slip-half-a4"'))->toBe(2);

    // 3. School Exit Permit single (half A4) and 2-up (second_id)
    $sp1 = SchoolExitPermit::create([
        'permit_number' => '421.3/SIK-LS/HALF-001',
        'date' => now()->toDateString(),
        'out_time' => '09:00',
        'expected_back_time' => '10:30',
        'purpose' => 'Lomba Akademik',
        'destination' => 'SMAN 1 Sukabumi',
        'reason' => 'Mengikuti seleksi tingkat kabupaten.',
        'status' => 'APPROVED',
        'created_by' => $this->guruPiket->id,
        'approved_by' => $this->guruPiket->id,
    ]);
    $sp1->students()->attach([$this->student1->id]);

    $sp2 = SchoolExitPermit::create([
        'permit_number' => '421.3/SIK-LS/HALF-002',
        'date' => now()->toDateString(),
        'out_time' => '09:45',
        'expected_back_time' => '11:30',
        'purpose' => 'Keperluan Administrasi',
        'destination' => 'Bank BJB Lengkong',
        'reason' => 'Pencairan dokumen resmi siswa.',
        'status' => 'APPROVED',
        'created_by' => $this->guruPiket->id,
        'approved_by' => $this->guruPiket->id,
    ]);
    $sp2->students()->attach([$this->student2->id]);

    $spSingle = $this->actingAs($this->guruPiket)->get(route('attendance.school-pass.print', $sp1->id));
    $spSingle->assertOk()
        ->assertSee('overflow: visible;', false)
        ->assertSee('max-height: 96px !important;', false)
        ->assertDontSee('overflow: hidden;', false)
        ->assertDontSee("flex-direction: column;\n            justify-content: space-between;", false)
        ->assertSee('SURAT IZIN KELUAR LINGKUNGAN SEKOLAH (SEMENTARA)')
        ->assertSee('09:00 WIB')
        ->assertSee('(Kembali: 10:30 WIB)')
        ->assertSee('LEMBAR KONTROL POS PENJAGAAN SATPAM / GERBANG SEKOLAH:')
        ->assertSee(strtoupper($this->student1->name))
        ->assertDontSee(strtoupper($this->student2->name));
    expect($spSingle->getContent())->not->toContain("width: 100%;\n            height: 138mm;");
    expect(substr_count($spSingle->getContent(), 'class="permit-slip-half-a4"'))->toBe(1);

    $spPair = $this->actingAs($this->guruPiket)->get(route('attendance.school-pass.print', ['permit' => $sp1->id, 'second_id' => $sp2->id]));
    $spPair->assertOk()
        ->assertSee(strtoupper($this->student1->name))
        ->assertSee(strtoupper($this->student2->name));
    expect(substr_count($spPair->getContent(), 'class="permit-slip-half-a4"'))->toBe(2);

    // 4. Index pages expose pair-print checkbox controls cleanly
    $this->actingAs($this->guruPiket)->get(route('attendance.early-leave.index'))
        ->assertOk()
        ->assertSee('print-pair-el-checkbox', false);

    $this->actingAs($this->guruPiket)->get(route('attendance.school-pass.index'))
        ->assertOk()
        ->assertSee('print-pair-sp-checkbox', false);
});
