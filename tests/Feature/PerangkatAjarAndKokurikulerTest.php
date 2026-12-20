<?php

use App\Models\AcademicYear;
use App\Models\AchievementCategory;
use App\Models\CourseClass;
use App\Models\CurriculumGeneratorDocument;
use App\Models\Extracurricular;
use App\Models\Habit;
use App\Models\KurnasCocurricularProject;
use App\Models\LearningObjective;
use App\Models\LearningOutcome;
use App\Models\LessonPlan;
use App\Models\QuestionBank;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Services\Ai\AiCurriculumManager;
use App\Services\RegulationDocumentParserService;
use Illuminate\Http\UploadedFile;

function ensureTestSubject(): Subject
{
    return Subject::firstOrCreate(
        ['code' => 'INF-X'],
        [
            'name' => 'Informatika',
            'grade' => 'X',
            'group' => 'Mata Pelajaran Wajib',
            'kkm' => 75,
            'is_active' => true,
        ]
    );
}

function mockTeachingKitAiFallback(): void
{
    app()->bind(AiCurriculumManager::class, function () {
        $mock = Mockery::mock(AiCurriculumManager::class);
        $mock->shouldReceive('generateDraft')->andReturn([
            'content' => '',
            'used_fallback' => true,
            'model' => 'test-fallback',
        ]);

        return $mock;
    });
}

test('perangkat ajar & asesmen is unified inside LMS planning and standalone sidebar menu is removed', function () {
    $admin = User::where('role', 'admin')->firstOrFail();
    $guru = User::where('role', 'guru')->firstOrFail();
    $wali = User::where('role', 'wali_kelas')->firstOrFail();
    $siswa = User::where('role', 'siswa')->firstOrFail();
    $ortu = User::where('role', 'orang_tua')->firstOrFail();

    foreach ([$admin, $guru, $wali] as $actor) {
        $this->actingAs($actor)
            ->get(route('lms.planning.index', ['tab' => 'perangkat_kit']))
            ->assertStatus(200)
            ->assertSee('Generator Perangkat Ajar (8 Modul)')
            ->assertSee('Analisis CP &amp; TP', false)
            ->assertSee('Asesmen &amp; Bank Soal AI+CBT (3 Modul)', false);

        $this->actingAs($actor)
            ->get(route('lms.planning.index', ['tab' => 'asesmen_kit']))
            ->assertStatus(200)
            ->assertSee('Bank Soal, Kisi-Kisi &amp; Kartu Soal', false)
            ->assertDontSee('Kisi-Kisi Penulisan Soal')
            ->assertDontSee('Kartu Soal Penilaian');

        // URL lama otomatis diarahkan ke LMS Perencanaan & Perangkat Ajar
        $this->actingAs($actor)
            ->get(route('perangkat_ajar.index'))
            ->assertRedirect(route('lms.planning.index', ['tab' => 'perangkat_kit']));

        $this->actingAs($actor)
            ->get(route('kesiswaan.kokurikuler.index'))
            ->assertStatus(200)
            ->assertSee('Kokurikuler Kesiswaan');
    }

    // Sidebar terpisah "Perangkat Ajar" sudah dihilangkan karena menyatu dengan LMS Pembelajaran
    $dash = $this->actingAs($guru)->get(route('dashboard'));
    $dash->assertStatus(200)
        ->assertDontSee('href="'.route('perangkat_ajar.index').'"', false)
        ->assertSee(route('lms.index'), false)
        ->assertSee(route('kesiswaan.kokurikuler.index'), false);

    foreach ([$siswa, $ortu] as $restricted) {
        $this->actingAs($restricted)->get(route('lms.planning.index', ['tab' => 'perangkat_kit']))->assertStatus(403);
        $this->actingAs($restricted)->get(route('perangkat_ajar.index'))->assertStatus(403);
        $this->actingAs($restricted)->get(route('kesiswaan.kokurikuler.index'))->assertStatus(403);
    }
});

test('teacher can generate non-ai cover administrasi and export print and word inside LMS planning', function () {
    $guru = User::where('role', 'guru')->firstOrFail();
    $subject = ensureTestSubject();

    $response = $this->actingAs($guru)->post(route('lms.planning.generator.generate'), [
        'doc_type' => 'cover',
        'subject_id' => $subject->id,
        'grade' => 'XI',
        'fase' => 'F',
        'cover_title' => 'BUKU KERJA GURU 1',
        'cover_subtitle' => 'KURIKULUM MERDEKA & DEEP LEARNING',
    ]);

    $doc = CurriculumGeneratorDocument::where('doc_type', 'cover')->latest('id')->first();
    expect($doc)->not->toBeNull();
    expect($doc->fase)->toBe('F');
    expect($doc->used_fallback)->toBeFalse();
    expect($doc->provider_model)->toBe('template-engine');

    $response->assertRedirect(route('lms.planning.index', ['tab' => 'cover', 'doc' => $doc->id]));

    $this->actingAs($guru)
        ->get(route('lms.planning.generator.print', $doc))
        ->assertStatus(200)
        ->assertSee('BUKU KERJA GURU 1')
        ->assertSee($subject->name)
        ->assertSee(route('lms.planning.index', ['tab' => 'cover', 'doc' => $doc->id]));

    $wordResp = $this->actingAs($guru)->get(route('lms.planning.generator.word', $doc));
    $wordResp->assertStatus(200);
    expect((string) $wordResp->headers->get('Content-Type'))->toContain('application/msword');
    expect($wordResp->getContent())->toContain('BUKU KERJA GURU 1');
});

test('all perangkat ajar and asesmen document types generate, persist, print, export and appear in LMS documents', function (string $docType) {
    mockTeachingKitAiFallback();

    $guru = User::where('role', 'guru')->firstOrFail();
    $subject = ensureTestSubject();

    $payload = [
        'doc_type' => $docType,
        'subject_id' => $subject->id,
        'grade' => 'X',
        'semester' => '1',
        'topic' => 'Pemecahan Masalah & Algoritma',
        'tp' => 'Peserta didik mampu merancang solusi algoritmik terstruktur.',
        'target_dimensions' => ['Penalaran Kritis', 'Kreativitas'],
    ];

    if ($docType === 'bank_soal') {
        $payload['composition'] = [
            ['type' => 'Pilihan Ganda', 'count' => 3],
            ['type' => 'Uraian / Essay', 'count' => 2],
        ];
        $payload['pg_options_count'] = 4;
        $payload['taksonomi'] = 'C4 - Menganalisis';
        $payload['karakter'] = 'HOTS';
    }

    if ($docType === 'kisi_kisi') {
        $payload['jumlah_soal'] = 6;
    }

    $response = $this->actingAs($guru)->post(route('lms.planning.generator.generate'), $payload);
    $doc = CurriculumGeneratorDocument::where('doc_type', $docType)->latest('id')->first();

    expect($doc)->not->toBeNull();
    expect($doc->fase)->toBe('E');
    $response->assertRedirect(route('lms.planning.index', ['tab' => $docType, 'doc' => $doc->id]));

    $this->actingAs($guru)
        ->get(route('lms.planning.index', ['tab' => $docType, 'doc' => $doc->id]))
        ->assertStatus(200)
        ->assertSee($doc->docTypeLabel());

    $this->actingAs($guru)
        ->get(route('lms.planning.generator.print', $doc))
        ->assertStatus(200);

    $wordResp = $this->actingAs($guru)->get(route('lms.planning.generator.word', $doc));
    $wordResp->assertStatus(200);
    expect((string) $wordResp->headers->get('Content-Type'))->toContain('application/msword');

    // Arsip & Cetak Dokumen LMS juga langsung menampilkan dokumen hasil Generator
    $this->actingAs($guru)
        ->get(route('lms.documents.index'))
        ->assertStatus(200)
        ->assertSee($doc->title);
})->with([
    'prota',
    'promes',
    'atp',
    'modul_ajar',
    'bahan_ajar',
    'lkpd',
    'program_asesmen',
    'kktp',
    'bank_soal',
    'kisi_kisi',
]);

test('bank soal parsed from Gemini JSON imports exact questions into SIS-SMA1LE QuestionBank', function () {
    $aiJson = json_encode([
        'identitas' => [
            'mapel' => 'Informatika',
            'fase' => 'E',
            'kelas' => 'X',
            'tahun' => '2026/2027',
            'penyusun' => 'Guru Uji',
            'taksonomi' => 'C4 - Menganalisis',
            'karakter' => 'HOTS',
        ],
        'kisi_kisi' => [
            ['no' => 1, 'tp' => 'TP-1', 'materi' => 'Algoritma', 'indikator' => 'Analisis flowchart', 'level' => 'L3', 'bentuk' => 'Pilihan Ganda', 'no_soal' => '1'],
        ],
        'petunjuk_umum' => ['Baca soal dengan teliti.'],
        'parts' => [
            [
                'jenis' => 'Pilihan Ganda',
                'instruksi' => 'Pilih satu jawaban benar',
                'soal' => [
                    [
                        'nomor' => 1,
                        'stimulus' => 'Perhatikan pseudocode berikut.',
                        'pertanyaan' => 'Apa keluaran dari blok perulangan tersebut?',
                        'opsi' => ['A. 10', 'B. 20', 'C. 30', 'D. 40'],
                        'kunci' => 'B',
                        'pembahasan' => 'Nilai bertambah 10 dua kali.',
                        'level' => 'L3',
                        'indikator' => 'Menghitung keluaran loop',
                    ],
                ],
            ],
            [
                'jenis' => 'Uraian / Essay',
                'instruksi' => 'Jawab singkat dan tepat',
                'soal' => [
                    [
                        'nomor' => 2,
                        'pertanyaan' => 'Jelaskan perbedaan perulangan for dan while!',
                        'opsi' => [],
                        'kunci' => 'for untuk jumlah iterasi pasti; while berbasis kondisi.',
                        'pembahasan' => 'Iterasi deterministik vs kondisional.',
                        'level' => 'L2',
                        'indikator' => 'Membandingkan struktur kontrol',
                    ],
                ],
            ],
        ],
        'kartu_soal' => [
            ['no_soal' => '1', 'materi' => 'Algoritma', 'indikator' => 'Menghitung keluaran loop', 'level' => 'L3', 'bentuk' => 'Pilihan Ganda', 'kunci' => 'B', 'uraian_soal' => 'Apa keluaran blok perulangan?'],
        ],
    ]);

    app()->bind(AiCurriculumManager::class, function () use ($aiJson) {
        $mock = Mockery::mock(AiCurriculumManager::class);
        $mock->shouldReceive('generateDraft')->andReturn([
            'content' => $aiJson,
            'used_fallback' => false,
            'model' => 'gemini-test',
        ]);

        return $mock;
    });

    $guru = User::where('role', 'guru')->firstOrFail();
    $subject = ensureTestSubject();

    $this->actingAs($guru)->post(route('lms.planning.generator.generate'), [
        'doc_type' => 'bank_soal',
        'subject_id' => $subject->id,
        'grade' => 'X',
        'topic' => 'Struktur Kontrol & Perulangan',
        'composition' => [
            ['type' => 'Pilihan Ganda', 'count' => 1],
            ['type' => 'Uraian / Essay', 'count' => 1],
        ],
    ]);

    $doc = CurriculumGeneratorDocument::where('doc_type', 'bank_soal')->latest('id')->firstOrFail();
    expect($doc->used_fallback)->toBeFalse();
    expect($doc->provider_model)->toBe('gemini-test');

    $this->actingAs($guru)
        ->get(route('lms.planning.generator.print', $doc))
        ->assertStatus(200)
        ->assertSee('BAGIAN IV: KARTU SOAL PENILAIAN')
        ->assertSee('Apa keluaran dari blok perulangan tersebut?');

    $beforeCount = QuestionBank::count();

    $pushResp = $this->actingAs($guru)->post(route('lms.planning.generator.push_bank_soal', $doc), [
        'subject_id' => $subject->id,
    ]);

    $pushResp->assertRedirect(route('lms.planning.index', ['tab' => 'bank_soal', 'doc' => $doc->id]));
    expect(QuestionBank::count())->toBe($beforeCount + 2);
});

test('generated modul ajar syncs cleanly into LMS LessonPlan and generator picker pulls LMS TP references', function () {
    mockTeachingKitAiFallback();

    $guru = User::where('role', 'guru')->firstOrFail();
    $teacher = $guru->teacher ?: Teacher::where('user_id', $guru->id)->first();
    $subject = ensureTestSubject();
    $activeYear = AcademicYear::firstOrCreate(
        ['is_active' => true],
        ['name' => '2026/2027', 'semester' => '1', 'start_date' => '2026-07-13', 'end_date' => '2027-06-20']
    );
    $schoolClass = SchoolClass::first() ?? SchoolClass::create([
        'name' => 'X Merdeka Test',
        'grade' => 'X',
        'major' => 'UMUM',
        'academic_year_id' => $activeYear->id,
    ]);

    $courseClass = CourseClass::firstOrCreate(
        [
            'subject_id' => $subject->id,
            'class_id' => $schoolClass->id,
            'teacher_id' => $teacher->id,
        ],
        [
            'academic_year_id' => $activeYear->id,
            'is_active' => true,
        ]
    );

    $lmsTp = LearningObjective::create([
        'subject_id' => $subject->id,
        'teacher_id' => $teacher->id,
        'tp_code' => 'INF.X.99',
        'title' => 'TP Sinkronisasi LMS',
        'description' => 'Menerapkan logika pemrograman terstruktur dalam proyek LMS.',
        'hours_allocation' => 4,
        'target_semester' => 'GANJIL',
        'is_active' => true,
    ]);

    $this->actingAs($guru)
        ->get(route('lms.planning.index', ['tab' => 'modul_ajar']))
        ->assertStatus(200)
        ->assertSee('TP Sinkronisasi LMS');

    $this->actingAs($guru)->post(route('lms.planning.generator.generate'), [
        'doc_type' => 'modul_ajar',
        'subject_id' => $subject->id,
        'grade' => 'X',
        'semester' => '1',
        'topic' => 'Pemrograman Modular Sinkron',
        'tp' => $lmsTp->description,
    ]);

    $doc = CurriculumGeneratorDocument::where('doc_type', 'modul_ajar')->latest('id')->firstOrFail();

    $beforePlans = LessonPlan::count();

    $syncResp = $this->actingAs($guru)->post(route('lms.planning.generator.push_modul_ajar', $doc), [
        'course_class_id' => $courseClass->id,
        'meeting_number' => 2,
    ]);

    $syncResp->assertRedirect(route('lms.planning.index', ['tab' => 'lesson_plans']));
    expect(LessonPlan::count())->toBe($beforePlans + 1);

    $syncedPlan = LessonPlan::latest('id')->firstOrFail();
    expect($syncedPlan->title)->toBe('Pemrograman Modular Sinkron');
    expect($syncedPlan->meeting_number)->toBe(2);
    expect($syncedPlan->status)->toBe('DRAFT');
    expect($syncedPlan->objectives()->pluck('learning_objectives.id')->all())->toContain($lmsTp->id);
});

test('teachers cannot access or delete another teachers documents while admin supervises', function () {
    mockTeachingKitAiFallback();

    $teacherA = User::where('role', 'guru')->firstOrFail();
    $teacherB = User::factory()->create([
        'name' => 'Guru Lain Test',
        'username' => 'guru.lain.test',
        'role' => 'guru',
        'is_active' => true,
    ]);
    $admin = User::where('role', 'admin')->firstOrFail();
    $subject = ensureTestSubject();

    $this->actingAs($teacherA)->post(route('lms.planning.generator.generate'), [
        'doc_type' => 'modul_ajar',
        'subject_id' => $subject->id,
        'grade' => 'X',
        'topic' => 'Privasi Dokumen Guru A',
    ]);

    $doc = CurriculumGeneratorDocument::where('user_id', $teacherA->id)->latest('id')->firstOrFail();

    $this->actingAs($teacherB)->get(route('lms.planning.index', ['doc' => $doc->id]))->assertStatus(403);
    $this->actingAs($teacherB)->get(route('lms.planning.generator.print', $doc))->assertStatus(403);
    $this->actingAs($teacherB)->get(route('lms.planning.generator.word', $doc))->assertStatus(403);
    $this->actingAs($teacherB)->delete(route('lms.planning.generator.destroy', $doc))->assertStatus(403);

    $this->actingAs($admin)->get(route('lms.planning.generator.print', $doc))->assertStatus(200);

    $this->actingAs($teacherA)->delete(route('lms.planning.generator.destroy', $doc))
        ->assertRedirect(route('lms.planning.index', ['tab' => 'modul_ajar']));
    expect(CurriculumGeneratorDocument::find($doc->id))->toBeNull();
});

test('kesiswaan kokurikuler integrates live school activities and enforces sync role restrictions', function () {
    mockTeachingKitAiFallback();

    AcademicYear::firstOrCreate(
        ['is_active' => true],
        ['name' => '2026/2027', 'semester' => '1', 'start_date' => '2026-07-13', 'end_date' => '2027-06-20']
    );

    $habit = Habit::orderBy('order_number')->first() ?: Habit::create([
        'order_number' => 1,
        'name' => 'Bangun Pagi Penuh Semangat',
        'tagline' => 'Disiplin Waktu',
        'target_time' => '05:00',
    ]);

    $ekstra = Extracurricular::firstOrCreate(
        ['code' => 'EKS-TEST-KOKU'],
        [
            'name' => 'PRAMUKA GARDA LENGKONG',
            'category' => 'Wajib / Karakter',
            'schedule_day' => 'Sabtu',
            'is_active' => true,
        ]
    );

    AchievementCategory::firstOrCreate(
        ['code' => 'R1'],
        [
            'name' => 'Kepemimpinan & Keteladanan',
            'is_active' => true,
        ]
    );

    $wakaKesiswaan = User::factory()->create([
        'name' => 'Wakasek Kesiswaan Test',
        'username' => 'waka.kesiswaan.test',
        'role' => 'wakasek_kesiswaan',
        'is_active' => true,
    ]);

    $wakaKurikulum = User::factory()->create([
        'name' => 'Wakasek Kurikulum Test',
        'username' => 'waka.kurikulum.test',
        'role' => 'wakasek_kurikulum',
        'is_active' => true,
    ]);

    $this->actingAs($wakaKesiswaan)
        ->get(route('kesiswaan.kokurikuler.index'))
        ->assertStatus(200)
        ->assertSee($habit->name)
        ->assertSee($ekstra->name);

    $genResp = $this->actingAs($wakaKesiswaan)->post(route('kesiswaan.kokurikuler.generate'), [
        'model_kokurikuler' => 'Gerakan 7KAIH',
        'theme' => 'Bangunlah Jiwa dan Raganya',
        'topic' => 'Kemah Karakter & Pembiasaan 7 KAIH',
        'grade' => 'X',
        'semester' => '1',
        'habit_ids' => [$habit->id],
        'extracurricular_ids' => [$ekstra->id],
        'spiritual_programs' => ['Pembiasaan Shalat Dhuha Pagi Berjamaah'],
        'target_dimensions' => ['Keimanan & Akhlak Mulia', 'Kolaborasi'],
    ]);

    $doc = CurriculumGeneratorDocument::where('category', CurriculumGeneratorDocument::CATEGORY_KOKURIKULER)->latest('id')->firstOrFail();
    $genResp->assertRedirect(route('kesiswaan.kokurikuler.index', ['doc' => $doc->id]));

    expect((string) ($doc->input_payload['kesiswaan_activities_text'] ?? ''))
        ->toContain($habit->name)
        ->toContain('PRAMUKA GARDA LENGKONG');

    $this->actingAs($wakaKesiswaan)
        ->get(route('perangkat_ajar.print', $doc))
        ->assertStatus(200)
        ->assertSee('A. INFORMASI UMUM KEGIATAN KOKURIKULER')
        ->assertSee('PRAMUKA GARDA LENGKONG');

    // Wakasek Kesiswaan tidak boleh mendaftarkan objek proyek Rapor Kurnas secara langsung
    $this->actingAs($wakaKesiswaan)
        ->post(route('kesiswaan.kokurikuler.sync_kurnas', $doc))
        ->assertStatus(403);

    // Wakasek Kurikulum berhak menyinkronkan ke Rapor Kurnas
    $beforeKurnasCount = KurnasCocurricularProject::count();
    $this->actingAs($wakaKurikulum)
        ->post(route('kesiswaan.kokurikuler.sync_kurnas', $doc))
        ->assertRedirect(route('kesiswaan.kokurikuler.index', ['doc' => $doc->id]));

    expect(KurnasCocurricularProject::count())->toBe($beforeKurnasCount + 1);
});

test('analisis cp tp rejects missing regulation source and automatically creates prota, promes, atp, modul ajar, bahan ajar, and kktp', function () {
    mockTeachingKitAiFallback();

    $guru = User::where('role', 'guru')->firstOrFail();
    $subject = ensureTestSubject();

    // Tanpa unggah dokumen, teks regulasi, ataupun CP database, analisis ditolak (anti-karangan)
    $this->actingAs($guru)
        ->from(route('lms.planning.index', ['tab' => 'analisis_cp_tp']))
        ->post(route('lms.planning.generator.generate'), [
            'doc_type' => 'analisis_cp_tp',
            'subject_id' => $subject->id,
            'grade' => 'XI',
            'fase' => 'F',
        ])
        ->assertSessionHasErrors('regulation_file');

    $regContent = <<<'TXT'
SALINAN KEPUTUSAN KEPALA BSKAP NOMOR 032/H/KR/2024
TENTANG CAPAIAN PEMBELAJARAN PADA PENDIDIKAN ANAK USIA DINI, JENJANG PENDIDIKAN DASAR, DAN JENJANG PENDIDIKAN MENENGAH PADA KURIKULUM MERDEKA

MATA PELAJARAN INFORMATIKA FASE F (KELAS XI DAN XII SMA)
Elemen: Berpikir Komputasional
Peserta didik mampu menganalisis beberapa strategi algoritmik secara kritis dalam menghasilkan banyak alternatif solusi untuk satu persoalan dengan memberikan justifikasi efisiensi dan kelayakan.
Elemen: Teknologi Informasi dan Komunikasi
Peserta didik mampu memanfaatkan aplikasi perkantoran terintegrasi secara mahir serta mengorganisasikan konten digital terstruktur untuk publikasi ilmiah.
TXT;

    $file = UploadedFile::fake()->createWithContent('BSKAP_032_Informatika_FaseF.txt', $regContent);

    $beforeCpCount = LearningOutcome::count();
    $beforeTpCount = LearningObjective::count();

    // Cukup generate Analisis CP & TP: sistem otomatis membuat Prota, Promes, ATP, Modul Ajar, Bahan Ajar, dan KKTP
    $analyzeResp = $this->actingAs($guru)->post(route('lms.planning.generator.generate'), [
        'doc_type' => 'analisis_cp_tp',
        'subject_id' => $subject->id,
        'grade' => 'XI',
        'fase' => 'F',
        'semester' => '1',
        'regulation_file' => $file,
        'sync_cp_tp_to_lms' => '1',
        'auto_generate_derivatives' => '1',
    ]);

    $analisisDoc = CurriculumGeneratorDocument::where('doc_type', 'analisis_cp_tp')->latest('id')->firstOrFail();
    $analyzeResp->assertRedirect(route('lms.planning.index', ['tab' => 'analisis_cp_tp', 'doc' => $analisisDoc->id]));

    expect($analisisDoc->grade)->toBe('XI');
    expect($analisisDoc->fase)->toBe('F');
    expect($analisisDoc->input_payload['source_file_name'] ?? null)->toBe('BSKAP_032_Informatika_FaseF.txt');
    expect(collect($analisisDoc->output_payload['elemen_cp'] ?? []))->not->toBeEmpty();
    expect(collect($analisisDoc->output_payload['daftar_tp'] ?? []))->not->toBeEmpty();

    // Otomatis tersinkron ke tabel LearningOutcome & LearningObjective LMS
    expect(LearningOutcome::count())->toBeGreaterThan($beforeCpCount);
    expect(LearningObjective::count())->toBeGreaterThan($beforeTpCount);

    // Otomatis terbentuk 7 dokumen turunan langsung (Prota, Promes Smt 1, Promes Smt 2, ATP, Modul Ajar, Bahan Ajar, KKTP) tanpa klik kedua
    $autoMap = (array) ($analisisDoc->input_payload['auto_generated_docs'] ?? []);
    expect(array_keys($autoMap))->toBe(['prota', 'promes_1', 'promes_2', 'atp', 'modul_ajar', 'bahan_ajar', 'kktp']);

    $expectedTypes = [
        'prota' => ['doc_type' => 'prota', 'semester' => '1'],
        'promes_1' => ['doc_type' => 'promes', 'semester' => '1'],
        'promes_2' => ['doc_type' => 'promes', 'semester' => '2'],
        'atp' => ['doc_type' => 'atp', 'semester' => '1'],
        'modul_ajar' => ['doc_type' => 'modul_ajar', 'semester' => '1'],
        'bahan_ajar' => ['doc_type' => 'bahan_ajar', 'semester' => '1'],
        'kktp' => ['doc_type' => 'kktp', 'semester' => '1'],
    ];

    foreach ($expectedTypes as $mapKey => $expectedMeta) {
        $child = CurriculumGeneratorDocument::find($autoMap[$mapKey] ?? 0);
        expect($child)->not->toBeNull();
        expect($child->doc_type)->toBe($expectedMeta['doc_type']);
        expect($child->semester)->toBe($expectedMeta['semester']);
        expect($child->grade)->toBe('XI');
        expect((int) ($child->input_payload['source_document_id'] ?? 0))->toBe($analisisDoc->id);
    }

    $promesSmt1 = CurriculumGeneratorDocument::findOrFail($autoMap['promes_1']);
    $promesSmt2 = CurriculumGeneratorDocument::findOrFail($autoMap['promes_2']);
    expect($promesSmt1->title)->toContain('Semester 1 (Ganjil)');
    expect($promesSmt2->title)->toContain('Semester 2 (Genap)');

    // Bahan ajar & Modul ajar otomatis memuat materi nyata dari dokumen BSKAP yang dianalisis
    $bahanAjar = CurriculumGeneratorDocument::findOrFail($autoMap['bahan_ajar']);
    expect(json_encode($bahanAjar->output_payload))->toContain('Berpikir Komputasional');

    // UI Analisis CP & TP menampilkan tautan 7 perangkat otomatis + kedua Promes (Smt 1 & Smt 2) + cetak A4 & Word berfungsi
    $this->actingAs($guru)
        ->get(route('lms.planning.index', ['tab' => 'analisis_cp_tp', 'doc' => $analisisDoc->id]))
        ->assertStatus(200)
        ->assertSee('Perangkat Otomatis Tersusun dari Analisis CP &amp; TP Ini (7 Dokumen Siap Cetak / Word)', false)
        ->assertSee('Smt 1 (Ganjil)')
        ->assertSee('Smt 2 (Genap)');

    $this->actingAs($guru)
        ->get(route('lms.planning.generator.print', $analisisDoc))
        ->assertStatus(200)
        ->assertSee('A. ANALISIS CAPAIAN PEMBELAJARAN (CP) PER ELEMEN REGULASI')
        ->assertSee('Berpikir Komputasional')
        ->assertSee('KELAS XI');

    $wordResp = $this->actingAs($guru)->get(route('lms.planning.generator.word', $analisisDoc));
    $wordResp->assertStatus(200);
    expect((string) $wordResp->headers->get('Content-Type'))->toContain('application/msword');
});

test('unified bank soal package includes kisi-kisi and formal kartu soal from real QuestionBank items', function () {
    $guru = User::where('role', 'guru')->firstOrFail();
    $teacher = $guru->teacher ?: Teacher::where('user_id', $guru->id)->first();
    $subject = ensureTestSubject();

    QuestionBank::create([
        'subject_id' => $subject->id,
        'teacher_id' => $teacher->id,
        'grade_level' => 'XII',
        'topic' => 'Keamanan Siber & Enkripsi',
        'question_text' => 'Protokol apa yang mengenkripsi lalu lintas HTTP di internet menggunakan TLS?',
        'stimulus' => 'Perhatikan arsitektur komunikasi web aman berikut.',
        'question_type' => 'multiple_choice',
        'cognitive_level' => 'L2',
        'indicator' => 'Mengidentifikasi protokol komunikasi aman pada web',
        'options' => ['A' => 'HTTP', 'B' => 'HTTPS', 'C' => 'FTP', 'D' => 'Telnet'],
        'correct_answer' => 'B',
        'explanation' => 'HTTPS membungkus HTTP di atas lapisan enkripsi TLS/SSL.',
        'score_weight' => 5,
        'is_active' => true,
    ]);

    $resp = $this->actingAs($guru)->post(route('lms.planning.generator.generate'), [
        'doc_type' => 'bank_soal',
        'subject_id' => $subject->id,
        'grade' => 'XII',
        'fase' => 'F',
        'use_question_bank_db' => '1',
    ]);

    $doc = CurriculumGeneratorDocument::where('doc_type', 'bank_soal')->latest('id')->firstOrFail();
    $resp->assertRedirect(route('lms.planning.index', ['tab' => 'bank_soal', 'doc' => $doc->id]));

    expect($doc->provider_model)->toBe('grounded-question-mapper');
    expect($doc->used_fallback)->toBeFalse();

    $this->actingAs($guru)
        ->get(route('lms.planning.generator.print', $doc))
        ->assertStatus(200)
        ->assertSee('BAGIAN I: KISI-KISI PENULISAN SOAL')
        ->assertSee('BAGIAN II: NASKAH SOAL PESERTA DIDIK')
        ->assertSee('BAGIAN III: KUNCI JAWABAN & PEMBAHASAN', false)
        ->assertSee('BAGIAN IV: KARTU SOAL PENILAIAN')
        ->assertSee('KARTU SOAL NO. 1')
        ->assertSee('Protokol apa yang mengenkripsi lalu lintas HTTP di internet menggunakan TLS?')
        ->assertSee('Mengidentifikasi protokol komunikasi aman pada web')
        ->assertSee('HTTPS membungkus HTTP di atas lapisan enkripsi TLS/SSL.');
});

test('regulation file allows PDFs above 20MB up to 100MB and rejects files above 100MB with clear message', function () {
    mockTeachingKitAiFallback();

    $guru = User::where('role', 'guru')->firstOrFail();
    $subject = ensureTestSubject();

    // 25 MB (25600 KB) tidak lagi ditolak rule max:20480 dan berhasil diproses bersama teks CP
    $pdf25Mb = UploadedFile::fake()->create('SK_BSKAP_032_Full.pdf', 25600, 'application/pdf');
    $okResp = $this->actingAs($guru)->post(route('lms.planning.generator.generate'), [
        'doc_type' => 'analisis_cp_tp',
        'subject_id' => $subject->id,
        'grade' => 'X',
        'fase' => 'E',
        'regulation_file' => $pdf25Mb,
        'regulation_text' => "Elemen: Berpikir Komputasional\nPeserta didik mampu memahami algoritma pencarian dan pengurutan dasar.",
        'sync_cp_tp_to_lms' => '0',
        'auto_generate_derivatives' => '0',
    ]);

    $okResp->assertSessionHasNoErrors();

    // > 100 MB (105000 KB) ditolak dengan pesan Bahasa Indonesia yang jelas
    $pdfTooBig = UploadedFile::fake()->create('SK_BSKAP_Overlimit.pdf', 105000, 'application/pdf');
    $failResp = $this->actingAs($guru)
        ->from(route('lms.planning.index', ['tab' => 'analisis_cp_tp', 'new' => 1]))
        ->post(route('lms.planning.generator.generate'), [
            'doc_type' => 'analisis_cp_tp',
            'subject_id' => $subject->id,
            'grade' => 'X',
            'fase' => 'E',
            'regulation_file' => $pdfTooBig,
        ]);

    $failResp->assertSessionHasErrors('regulation_file');
    $errors = session('errors')->get('regulation_file');
    expect(implode(' ', $errors))->toContain('maksimal 100 MB');
});

test('every generator tab renders tailored module-specific form fields and smart semester scope', function () {
    mockTeachingKitAiFallback();

    $guru = User::where('role', 'guru')->firstOrFail();
    $subject = ensureTestSubject();

    // Dokumen cakupan tahunan (Analisis CP/TP, Prota, ATP, Cover) tidak menampilkan dropdown pilih semester 1/2
    $this->actingAs($guru)
        ->get(route('lms.planning.index', ['tab' => 'analisis_cp_tp', 'new' => 1]))
        ->assertStatus(200)
        ->assertDontSee('id="kit-semester"', false)
        ->assertSee('Otomatis: Semester 1 (Ganjil) &amp; Semester 2 (Genap)', false)
        ->assertSee('Analisis CP/TP &amp; Buat 7 Perangkat Otomatis', false);

    $this->actingAs($guru)
        ->get(route('lms.planning.index', ['tab' => 'prota', 'new' => 1]))
        ->assertStatus(200)
        ->assertDontSee('id="kit-semester"', false)
        ->assertSee('id="kit-total-jp"', false)
        ->assertSee('id="kit-pekan-prota"', false)
        ->assertSee('Generate Program Tahunan (Prota)')
        ->assertDontSee('Dimensi Profil Lulusan Fokus');

    $this->actingAs($guru)
        ->get(route('lms.planning.index', ['tab' => 'promes', 'new' => 1]))
        ->assertStatus(200)
        ->assertSee('id="kit-semester"', false)
        ->assertSee('id="kit-jp-pekan"', false)
        ->assertSee('id="kit-pekan-promes"', false)
        ->assertSee('Generate Program Semester (Promes)');

    $this->actingAs($guru)
        ->get(route('lms.planning.index', ['tab' => 'atp', 'new' => 1]))
        ->assertStatus(200)
        ->assertDontSee('id="kit-semester"', false)
        ->assertSee('id="kit-urutan-atp"', false)
        ->assertSee('Generate Alur Tujuan Pembelajaran (ATP)');

    $this->actingAs($guru)
        ->get(route('lms.planning.index', ['tab' => 'modul_ajar', 'new' => 1]))
        ->assertStatus(200)
        ->assertSee('id="kit-semester"', false)
        ->assertSee('id="kit-kompetensi-awal"', false)
        ->assertSee('id="kit-sarana-media"', false)
        ->assertSee('Generate Modul Ajar Deep Learning');

    $this->actingAs($guru)
        ->get(route('lms.planning.index', ['tab' => 'bahan_ajar', 'new' => 1]))
        ->assertStatus(200)
        ->assertSee('id="kit-gaya-penyajian"', false)
        ->assertSee('Generate Bahan Ajar Siswa');

    $this->actingAs($guru)
        ->get(route('lms.planning.index', ['tab' => 'lkpd', 'new' => 1]))
        ->assertStatus(200)
        ->assertSee('id="kit-jenis-lkpd"', false)
        ->assertSee('Generate Lembar Kerja (LKPD)');

    $this->actingAs($guru)
        ->get(route('lms.planning.index', ['tab' => 'program_asesmen', 'new' => 1]))
        ->assertStatus(200)
        ->assertSee('id="kit-cakupan-asesmen"', false)
        ->assertSee('Generate Program Asesmen');

    $this->actingAs($guru)
        ->get(route('lms.planning.index', ['tab' => 'kktp', 'new' => 1]))
        ->assertStatus(200)
        ->assertSee('id="kit-pendekatan-kktp"', false)
        ->assertSee('id="kit-batas-tuntas"', false)
        ->assertSee('Generate KKTP &amp; Interval Ketuntasan', false);

    // Parameter khusus modul KKTP (batas_tuntas = 75) benar-benar memengaruhi rentang nilai KKTP yang dihasilkan
    $this->actingAs($guru)->post(route('lms.planning.generator.generate'), [
        'doc_type' => 'kktp',
        'subject_id' => $subject->id,
        'grade' => 'X',
        'semester' => '1',
        'topic' => 'Algoritma Pemrograman',
        'pendekatan_kktp' => 'Interval Nilai 4 Skala',
        'batas_tuntas' => 75,
    ])->assertRedirect();

    $kktpDoc = CurriculumGeneratorDocument::where('doc_type', 'kktp')->latest('id')->firstOrFail();
    expect($kktpDoc->output_payload['kriteria_ketuntasan'] ?? '')->toContain('75');
    expect($kktpDoc->output_payload['interval_nilai'][1]['rentang'] ?? '')->toBe('75 - 90');
    expect($kktpDoc->output_payload['interval_nilai'][2]['rentang'] ?? '')->toBe('60 - 74');
});

test('regulation parser handles long documents matching near tail without mb_strpos ValueError', function () {
    $parser = app(RegulationDocumentParserService::class);

    // Simulasikan dokumen peraturan >25.000 karakter dengan kecocokan mapel berada tepat di 150 karakter terakhir
    $padding = str_repeat("Lampiran regulasi mata pelajaran lain di Indonesia beserta ketentuan umum.\n", 420);
    $tailSubject = "\nMATA PELAJARAN INFORMATIKA FASE E\nElemen: Berpikir Komputasional\nPeserta didik mampu memahami konsep algoritma.\n";
    $hugeText = $padding.$tailSubject."\xFF\xFE";

    $extracted = $parser->extractRelevantSections($hugeText, 'Informatika', 'E', 'X');

    expect($extracted)->toContain('MATA PELAJARAN INFORMATIKA FASE E');
    expect($extracted)->toContain('Berpikir Komputasional');
});

test('teacher can edit and delete generated CP and TP in LMS tabs and in analisis document editor', function () {
    mockTeachingKitAiFallback();

    $guru = User::where('role', 'guru')->firstOrFail();
    $siswa = User::where('role', 'siswa')->firstOrFail();
    $otherGuru = User::factory()->create(['role' => 'guru']);
    $otherTeacher = Teacher::create(['user_id' => $otherGuru->id, 'name' => 'Guru Lain Non Pengampu']);
    $subject = ensureTestSubject();

    // Generate Analisis CP & TP agar CP & TP tersinkron otomatis ke LMS
    $regText = "ELEMEN: Berpikir Komputasional\nPeserta didik mampu memahami konsep algoritma.\n\nELEMEN: Literasi Digital\nPeserta didik mampu menerapkan keamanan digital dasar.";

    $this->actingAs($guru)->post(route('lms.planning.generator.generate'), [
        'doc_type' => 'analisis_cp_tp',
        'subject_id' => $subject->id,
        'grade' => 'X',
        'fase' => 'E',
        'regulation_text' => $regText,
        'sync_cp_tp_to_lms' => '1',
        'auto_generate_derivatives' => '0',
    ])->assertRedirect();

    $analisisDoc = CurriculumGeneratorDocument::where('doc_type', 'analisis_cp_tp')->latest('id')->firstOrFail();
    $outcome = LearningOutcome::where('subject_id', $subject->id)->latest('id')->firstOrFail();
    $objective = LearningObjective::where('subject_id', $subject->id)->latest('id')->firstOrFail();

    // Tab TP & CP menampilkan tombol Edit dan Hapus
    $this->actingAs($guru)
        ->get(route('lms.planning.index', ['tab' => 'objectives']))
        ->assertStatus(200)
        ->assertSee(route('lms.planning.objectives.update', $objective), false)
        ->assertSee(route('lms.planning.objectives.destroy', $objective), false)
        ->assertSee('openEditObjectiveModal', false);

    $this->actingAs($guru)
        ->get(route('lms.planning.index', ['tab' => 'outcomes']))
        ->assertStatus(200)
        ->assertSee(route('lms.planning.outcomes.update', $outcome), false)
        ->assertSee(route('lms.planning.outcomes.destroy', $outcome), false)
        ->assertSee('openEditOutcomeModal', false);

    // Otorisasi menolak siswa dan guru lain bukan pembuat/pengampu
    $this->actingAs($siswa)->put(route('lms.planning.objectives.update', $objective), [
        'subject_id' => $subject->id,
        'tp_code' => '10.99',
        'title' => 'Disusupi',
        'description' => 'Tidak boleh',
        'hours_allocation' => 4,
        'target_semester' => 'GANJIL',
    ])->assertStatus(403);

    $this->actingAs($otherGuru)->delete(route('lms.planning.outcomes.destroy', $outcome))->assertStatus(403);

    // Guru mengedit CP di tab Outcomes
    $this->actingAs($guru)->put(route('lms.planning.outcomes.update', $outcome), [
        'subject_id' => $subject->id,
        'phase' => 'E',
        'grade_level' => 'X',
        'code' => 'CP-INF-EDITED',
        'element' => 'Berpikir Komputasional Terpadu',
        'description' => 'Capaian pembelajaran yang sudah disempurnakan oleh guru.',
    ])->assertRedirect(route('lms.planning.index', ['tab' => 'outcomes']));

    expect($outcome->fresh()->code)->toBe('CP-INF-EDITED');
    expect($outcome->fresh()->element)->toBe('Berpikir Komputasional Terpadu');

    // Guru mengedit TP di tab Objectives
    $this->actingAs($guru)->put(route('lms.planning.objectives.update', $objective), [
        'subject_id' => $subject->id,
        'learning_outcome_id' => $outcome->id,
        'tp_code' => '10.EDIT',
        'title' => 'Judul TP Terbarui',
        'description' => 'Deskripsi TP yang telah diedit secara mandiri.',
        'competency' => 'Mengevaluasi',
        'scope_material' => 'Struktur Algoritma',
        'hours_allocation' => 8,
        'target_semester' => 'GENAP',
    ])->assertRedirect(route('lms.planning.index', ['tab' => 'objectives']));

    $freshTp = $objective->fresh();
    expect($freshTp->tp_code)->toBe('10.EDIT');
    expect($freshTp->target_semester)->toBe('GENAP');
    expect($freshTp->hours_allocation)->toBe(8);

    // Edit & hapus butir CP/TP langsung di dokumen Analisis CP & TP (sisa 1 elemen CP & 1 butir TP)
    $this->actingAs($guru)
        ->get(route('lms.planning.index', ['tab' => 'analisis_cp_tp', 'doc' => $analisisDoc->id]))
        ->assertStatus(200)
        ->assertSee(route('lms.planning.generator.update_cp_tp', $analisisDoc), false)
        ->assertSee('Edit / Hapus Butir CP &amp; TP Hasil Analisis', false);

    $this->actingAs($guru)->put(route('lms.planning.generator.update_cp_tp', $analisisDoc), [
        'elemen_cp' => [
            [
                'elemen' => 'Algoritma Terpilih',
                'cp_regulasi' => 'Peserta didik mampu merancang solusi algoritmik tervalidasi.',
                'kompetensi' => 'Merancang',
                'lingkup_materi' => 'Algoritma',
            ],
        ],
        'daftar_tp' => [
            [
                'kode_tp' => '10.A',
                'elemen' => 'Algoritma Terpilih',
                'tujuan_pembelajaran' => 'Merancang pseudocode penyelesaian masalah nyata secara tepat.',
                'materi_inti' => 'Pseudocode',
                'kompetensi' => 'Merancang',
                'semester' => '2',
                'alokasi_jp' => '6 JP',
            ],
        ],
        'sync_cp_tp_to_lms' => '1',
    ])->assertRedirect(route('lms.planning.index', ['tab' => 'analisis_cp_tp', 'doc' => $analisisDoc->id]));

    $freshDoc = $analisisDoc->fresh();
    expect(count($freshDoc->output_payload['elemen_cp'] ?? []))->toBe(1);
    expect(count($freshDoc->output_payload['daftar_tp'] ?? []))->toBe(1);
    expect($freshDoc->output_payload['daftar_tp'][0]['kode_tp'] ?? null)->toBe('10.A');

    // Hapus TP dan hapus CP di Bank CP/TP LMS
    $this->actingAs($guru)
        ->delete(route('lms.planning.objectives.destroy', $objective))
        ->assertRedirect(route('lms.planning.index', ['tab' => 'objectives']));
    expect(LearningObjective::find($objective->id))->toBeNull();

    $this->actingAs($guru)
        ->delete(route('lms.planning.outcomes.destroy', $outcome))
        ->assertRedirect(route('lms.planning.index', ['tab' => 'outcomes']));
    expect(LearningOutcome::find($outcome->id))->toBeNull();
});

test('regulation parser filters out cover page copyright pengarah and TOC boilerplate in BSKAP Panduan files', function () {
    $parser = app(RegulationDocumentParserService::class);

    $frontCover = "BADAN STANDAR, KURIKULUM, DAN ASESMEN PENDIDIKAN KEMENDIKDASMEN SMP/MTS SMA/MA/SMK/MAK PANDUAN Mata Pelajaran Informatika Fase D - F\n"
        ."Pengarah Prof. Dr. Toni Toharudin, M.Sc. Penanggung Jawab Kepala Pusat Kurikulum dan Pembelajaran Dr. Laksmi Dewi, M.Pd.\n"
        ."Kata Pengantar ........ 1\nDaftar Isi ........ 3\n"
        .str_repeat("Panduan Mata Pelajaran Informatika halaman pengantar dan latar belakang umum penyusunan kurikulum nasional.\n", 260);

    $realChapter = "\nBAB III CAPAIAN PEMBELAJARAN DAN TUJUAN PEMBELAJARAN INFORMATIKA FASE F\n"
        .'Pada akhir Fase F, peserta didik mampu menerapkan strategi algoritmik tingkat lanjut untuk menyelesaikan persoalan komputasi kompleks. '
        ."Peserta didik mampu merancang aplikasi basis data dan keamanan jaringan informasi secara kolaboratif dan bertanggung jawab.\n";

    $excerpt = $parser->extractRelevantSections($frontCover.$realChapter, 'Informatika Tingkat Lanjut', 'F', 'XII');

    expect($excerpt)->toContain('strategi algoritmik tingkat lanjut');
    expect($excerpt)->not->toContain('Pengarah Prof. Dr. Toni');

    $parsed = $parser->parseCpTpDeterministically($excerpt, 'Informatika Tingkat Lanjut', 'F', 'XII', 'Panduan_Informatika_DF.pdf');
    $combinedJson = json_encode($parsed);

    expect($combinedJson)->toContain('strategi algoritmik tingkat lanjut');
    expect($combinedJson)->not->toContain('BADAN STANDAR');
    expect($combinedJson)->not->toContain('bADAN STANDAR');
    expect($combinedJson)->not->toContain('Pengarah Prof');
});

test('regulation parser strips recurring PDF page footers, supports murid wording, and attaches multimodal PDF or rejects cover-only PDFs cleanly', function () {
    mockTeachingKitAiFallback();

    $parser = app(RegulationDocumentParserService::class);
    $footer = "BADAN STANDAR, KURIKULUM, DAN ASESMEN PENDIDIKAN KEMENDIKDASMEN SMP/MTS SMA/MA/SMK/MAK 14 Panduan Mata Pelajaran Informatika\n";
    $pagedDoc = str_repeat($footer."Pengantar kebijakan umum pembelajaran.\n", 280)
        .$footer
        ."Pada akhir Fase F, murid mampu mengembangkan algoritma kecerdasan artifisial dan sistem komputasi berbasis data secara bertanggung jawab.\n";

    $excerpt = $parser->extractRelevantSections($pagedDoc, 'Informatika Tingkat Lanjut', 'F', 'XII');
    expect($excerpt)->toContain('algoritma kecerdasan artifisial');
    expect($excerpt)->not->toContain('BADAN STANDAR, KURIKULUM');

    $parsed = $parser->parseCpTpDeterministically($excerpt, 'Informatika Tingkat Lanjut', 'F', 'XII', 'Panduan_2025.pdf');
    expect(json_encode($parsed))->toContain('algoritma kecerdasan artifisial');
    expect(json_encode($parsed))->not->toContain('BADAN STANDAR');

    // Simulasikan PDF yang hanya berisi teks sampul/hak cipta tanpa kalimat CP/TP
    $coverOnlyStream = gzcompress('BT /F1 12 Tf (BADAN STANDAR, KURIKULUM, DAN ASESMEN PENDIDIKAN PANDUAN Mata Pelajaran Informatika Fase D - F Pengarah Prof. Dr. Toni) Tj ET');
    $fakePdfBinary = "%PDF-1.4\n1 0 obj << /Length ".strlen($coverOnlyStream)." /Filter /FlateDecode >>\nstream\n".$coverOnlyStream."\nendstream\nendobj\n%%EOF";
    $coverPdf = UploadedFile::fake()->createWithContent('cover_only_noise.pdf', $fakePdfBinary);

    $parsedPdf = $parser->parseUploadedFile($coverPdf, 'Informatika Tingkat Lanjut', 'F', 'XII');
    expect($parsedPdf['inline_pdf_base64'])->not->toBeNull();
    expect($parsedPdf['relevant_excerpt'])->toBe('');

    // Saat Gemini fallback aktif dan PDF hanya memuat sampul tanpa CP/TP terbaca, sistem menolak menyimpan TP sampah
    $guru = User::where('role', 'guru')->firstOrFail();
    $subject = ensureTestSubject();
    $beforeTpCount = LearningObjective::count();

    $resp = $this->actingAs($guru)
        ->from(route('lms.planning.index', ['tab' => 'analisis_cp_tp', 'new' => 1]))
        ->post(route('lms.planning.generator.generate'), [
            'doc_type' => 'analisis_cp_tp',
            'subject_id' => $subject->id,
            'grade' => 'XII',
            'fase' => 'F',
            'regulation_file' => $coverPdf,
        ]);

    $resp->assertSessionHasErrors('regulation_file');
    expect(LearningObjective::count())->toBe($beforeTpCount);
});

test('regulation parser decodes TJ kerning word spaces and isolates target Fase F from Fase D in combined PDFs', function () {
    $parser = app(RegulationDocumentParserService::class);

    // Uji array TJ dengan kerning negatif pemisah kata
    $tjStream = gzcompress('BT /F1 12 Tf [(Pada) -260 (akhir) -260 (Fase) -260 (F,) -260 (peserta) -260 (didik) -260 (mampu) -260 (merancang) -260 (algoritma) -260 (kompleks.)] TJ ET');
    $extractedTj = $parser->extractPdfTextPurePhp("%PDF-1.4\nstream\n".$tjStream."\nendstream\n%%EOF");
    expect($extractedTj)->toContain('Pada akhir Fase F, peserta didik mampu merancang algoritma kompleks.');

    // Uji pemisahan Fase D vs Fase F: ketika target Fase F, kalimat Fase D tidak boleh terambil lebih dulu
    $combinedFaseDoc = "Pada akhir Fase D, peserta didik mampu mengoperasikan aplikasi pengolah angka dasar SMP. \n"
        .'Pada akhir Fase F, peserta didik mampu mengembangkan model kecerdasan artifisial dan analisis big data tingkat SMA.';
    $parsedFaseF = $parser->parseCpTpDeterministically($combinedFaseDoc, 'Informatika Tingkat Lanjut', 'F', 'XII', 'Panduan.pdf');
    $jsonF = json_encode($parsedFaseF);

    expect($jsonF)->toContain('kecerdasan artifisial dan analisis big data');
    expect($jsonF)->not->toContain('pengolah angka dasar SMP');
});
