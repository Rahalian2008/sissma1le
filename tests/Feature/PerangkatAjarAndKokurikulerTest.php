<?php

use App\Models\AcademicYear;
use App\Models\AchievementCategory;
use App\Models\CurriculumGeneratorDocument;
use App\Models\Extracurricular;
use App\Models\Habit;
use App\Models\KurnasCocurricularProject;
use App\Models\QuestionBank;
use App\Models\Subject;
use App\Models\User;
use App\Services\Ai\AiCurriculumManager;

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

test('authorized staff can access perangkat ajar and kokurikuler menus while students and parents are blocked', function () {
    $admin = User::where('role', 'admin')->firstOrFail();
    $guru = User::where('role', 'guru')->firstOrFail();
    $wali = User::where('role', 'wali_kelas')->firstOrFail();
    $siswa = User::where('role', 'siswa')->firstOrFail();
    $ortu = User::where('role', 'orang_tua')->firstOrFail();

    foreach ([$admin, $guru, $wali] as $actor) {
        $this->actingAs($actor)
            ->get(route('perangkat_ajar.index'))
            ->assertStatus(200)
            ->assertSee('Perangkat Ajar')
            ->assertSee('Asesmen');

        $this->actingAs($actor)
            ->get(route('kesiswaan.kokurikuler.index'))
            ->assertStatus(200)
            ->assertSee('Kokurikuler Kesiswaan');
    }

    $dash = $this->actingAs($guru)->get(route('dashboard'));
    $dash->assertStatus(200)
        ->assertSee(route('perangkat_ajar.index'), false)
        ->assertSee(route('kesiswaan.kokurikuler.index'), false);

    foreach ([$siswa, $ortu] as $restricted) {
        $this->actingAs($restricted)->get(route('perangkat_ajar.index'))->assertStatus(403);
        $this->actingAs($restricted)->get(route('kesiswaan.kokurikuler.index'))->assertStatus(403);
    }
});

test('teacher can generate non-ai cover administrasi and export print and word', function () {
    $guru = User::where('role', 'guru')->firstOrFail();
    $subject = ensureTestSubject();

    $response = $this->actingAs($guru)->post(route('perangkat_ajar.generate'), [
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

    $response->assertRedirect(route('perangkat_ajar.index', ['tab' => 'cover', 'doc' => $doc->id]));

    $this->actingAs($guru)
        ->get(route('perangkat_ajar.print', $doc))
        ->assertStatus(200)
        ->assertSee('BUKU KERJA GURU 1')
        ->assertSee($subject->name);

    $wordResp = $this->actingAs($guru)->get(route('perangkat_ajar.word', $doc));
    $wordResp->assertStatus(200);
    expect((string) $wordResp->headers->get('Content-Type'))->toContain('application/msword');
    expect($wordResp->getContent())->toContain('BUKU KERJA GURU 1');
});

test('all perangkat ajar and asesmen document types generate, persist, print and export cleanly', function (string $docType) {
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

    $response = $this->actingAs($guru)->post(route('perangkat_ajar.generate'), $payload);
    $doc = CurriculumGeneratorDocument::where('doc_type', $docType)->latest('id')->first();

    expect($doc)->not->toBeNull();
    expect($doc->fase)->toBe('E');
    $response->assertRedirect(route('perangkat_ajar.index', ['tab' => $docType, 'doc' => $doc->id]));

    $this->actingAs($guru)
        ->get(route('perangkat_ajar.index', ['tab' => $docType, 'doc' => $doc->id]))
        ->assertStatus(200)
        ->assertSee($doc->docTypeLabel());

    $this->actingAs($guru)
        ->get(route('perangkat_ajar.print', $doc))
        ->assertStatus(200);

    $wordResp = $this->actingAs($guru)->get(route('perangkat_ajar.word', $doc));
    $wordResp->assertStatus(200);
    expect((string) $wordResp->headers->get('Content-Type'))->toContain('application/msword');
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

    $this->actingAs($guru)->post(route('perangkat_ajar.generate'), [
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
        ->get(route('perangkat_ajar.print', $doc))
        ->assertStatus(200)
        ->assertSee('BAGIAN IV: KARTU SOAL PENILAIAN')
        ->assertSee('Apa keluaran dari blok perulangan tersebut?');

    $beforeCount = QuestionBank::count();

    $pushResp = $this->actingAs($guru)->post(route('perangkat_ajar.push_bank_soal', $doc), [
        'subject_id' => $subject->id,
    ]);

    $pushResp->assertRedirect(route('perangkat_ajar.index', ['tab' => 'bank_soal', 'doc' => $doc->id]));
    expect(QuestionBank::count())->toBe($beforeCount + 2);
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

    $this->actingAs($teacherA)->post(route('perangkat_ajar.generate'), [
        'doc_type' => 'modul_ajar',
        'subject_id' => $subject->id,
        'grade' => 'X',
        'topic' => 'Privasi Dokumen Guru A',
    ]);

    $doc = CurriculumGeneratorDocument::where('user_id', $teacherA->id)->latest('id')->firstOrFail();

    $this->actingAs($teacherB)->get(route('perangkat_ajar.index', ['doc' => $doc->id]))->assertStatus(403);
    $this->actingAs($teacherB)->get(route('perangkat_ajar.print', $doc))->assertStatus(403);
    $this->actingAs($teacherB)->get(route('perangkat_ajar.word', $doc))->assertStatus(403);
    $this->actingAs($teacherB)->delete(route('perangkat_ajar.destroy', $doc))->assertStatus(403);

    $this->actingAs($admin)->get(route('perangkat_ajar.print', $doc))->assertStatus(200);

    $this->actingAs($teacherA)->delete(route('perangkat_ajar.destroy', $doc))
        ->assertRedirect(route('perangkat_ajar.index', ['tab' => 'modul_ajar']));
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
