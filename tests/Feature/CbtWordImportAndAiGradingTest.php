<?php

use App\Models\AcademicYear;
use App\Models\CbtAnswer;
use App\Models\CbtExam;
use App\Models\CbtExamQuestion;
use App\Models\CbtSession;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Services\CbtWordQuestionService;
use App\Support\PurePhpZip;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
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
        'nip' => '198705052014021009',
        'name' => 'Guru Word AI CBT',
        'gender' => 'L',
        'is_active' => true,
    ]);

    $this->class = SchoolClass::create([
        'name' => 'XI SAINS 1',
        'grade' => 'XI',
        'academic_year_id' => $this->academicYear->id,
    ]);

    $this->studentUser = User::factory()->create([
        'name' => 'Siswa Uji AI',
        'role' => 'siswa',
        'roles' => ['siswa'],
    ]);
    $this->student = Student::create([
        'user_id' => $this->studentUser->id,
        'class_id' => $this->class->id,
        'nis' => '20268801',
        'nisn' => '0088776601',
        'name' => 'Siswa Uji AI',
        'gender' => 'L',
        'academic_year_id' => $this->academicYear->id,
        'is_active' => true,
    ]);

    $this->subject = Subject::create([
        'code' => 'PAI-MAT',
        'name' => 'PAI & Matematika Terpadu',
        'grade' => 'XI',
        'group' => 'Umum',
        'kkm' => 75,
        'is_active' => true,
    ]);
});

/**
 * Bangun dokumen Word (.docx) minimal berisi gambar, OMML equation, dan teks Arab/tabel.
 *
 * @param  array<string, string>  $extraEntries
 */
function buildCustomTestDocxBinary(string $documentBodyXml, array $extraEntries = []): string
{
    $pngBase64 = 'iVBORw0KGgoAAAANSUhEUgAAAAIAAAACCAIAAAD91JpzAAAADklEQVR4nGP4z8DwHwAFAAH/iZk9HQAAAABJRU5ErkJggg==';

    $entries = [
        '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Default Extension="png" ContentType="image/png"/>'
            .'<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
            .'</Types>',
        '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>'
            .'</Relationships>',
        'word/_rels/document.xml.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rIdImg1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="media/soal_custom.png"/>'
            .'</Relationships>',
        'word/media/soal_custom.png' => base64_decode($pngBase64),
        'word/document.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"'
            .' xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"'
            .' xmlns:wp="http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing"'
            .' xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main"'
            .' xmlns:pic="http://schemas.openxmlformats.org/drawingml/2006/picture"'
            .' xmlns:mc="http://schemas.openxmlformats.org/markup-compatibility/2006"'
            .' xmlns:m="http://schemas.openxmlformats.org/officeDocument/2006/math">'
            .'<w:body>'.$documentBodyXml.'<w:sectPr/></w:body></w:document>',
    ];

    foreach ($extraEntries as $name => $content) {
        $entries[$name] = $content;
    }

    return PurePhpZip::buildBinary($entries);
}

test('guru dapat mengunduh template Word (.docx) lalu mengimpor seluruh 6 tipe soal beserta gambar, rumus matematika, teks Al-Quran, dan kunci guru', function () {
    Storage::fake('public');

    $exam = CbtExam::create([
        'title' => 'Ujian Impor Word Multi Format',
        'exam_code' => 'WORD-IMP-01',
        'exam_type' => 'sumatif_tengah_semester',
        'subject_id' => $this->subject->id,
        'teacher_id' => $this->teacher->id,
        'duration_minutes' => 90,
        'ai_score_scale' => '1_10',
        'require_token' => false,
        'enable_geofence' => false,
        'enable_camera' => false,
        'enable_attendance_signature' => false,
        'status' => 'published',
        'start_time' => now()->subMinute(),
        'end_time' => now()->addHours(3),
        'created_by' => $this->teacherUser->id,
    ]);
    $exam->classes()->attach($this->class->id);

    // 1. Unduh template Word (.docx)
    $downloadRes = $this->actingAs($this->teacherUser)
        ->get(route('cbt.exams.download_word_template'))
        ->assertOk();

    $docxBytes = $downloadRes->getContent();
    expect(substr($docxBytes, 0, 2))->toBe('PK')
        ->and($downloadRes->headers->get('content-disposition'))->toContain('Template_Import_Soal_CBT_SIS_SMA1LE.docx');

    $tmpDocx = tempnam(sys_get_temp_dir(), 'tpl_cbt_').'.docx';
    file_put_contents($tmpDocx, $docxBytes);
    $zipEntries = PurePhpZip::readEntriesFromFile($tmpDocx);

    expect($zipEntries)->toHaveKeys(['[Content_Types].xml', 'word/document.xml', 'word/_rels/document.xml.rels', 'word/media/contoh_grafik.png'])
        ->and($zipEntries['word/document.xml'])->toContain('<m:oMath>')
        ->and($zipEntries['word/document.xml'])->toContain('إِنَّا أَعْطَيْنَاكَ')
        ->and($zipEntries['word/document.xml'])->toContain('JAWABAN_GURU:');

    // 2. Unggah & impor ulang file Word template ke ujian CBT
    $uploadedWord = new UploadedFile(
        $tmpDocx,
        'template_lengkap.docx',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        null,
        true
    );

    $this->actingAs($this->teacherUser)
        ->post(route('cbt.exams.import', $exam->id), ['import_file' => $uploadedWord])
        ->assertRedirect();

    @unlink($tmpDocx);

    $questions = $exam->questions()->orderBy('question_number')->get();
    expect($questions)->toHaveCount(6)
        ->and($questions->pluck('question_type')->all())->toBe([
            'multiple_choice',
            'complex_multiple_choice',
            'true_false',
            'matching',
            'short_answer',
            'essay',
        ]);

    // Soal #1 memiliki gambar yang otomatis terekstrak ke storage/public + rumus LaTeX dari OMML Word
    $q1 = $questions[0];
    expect($q1->media_path)->not->toBeNull();
    Storage::disk('public')->assertExists($q1->media_path);
    expect($q1->question_text)->toContain('\\frac{1}{2}')
        ->and($q1->question_text)->toContain('{v}^{2}');

    // Soal #2 PGK memuat persamaan kuadrat LaTeX dan lebih dari satu kunci (A, C)
    $q2 = $questions[1];
    expect($q2->question_text)->toContain('x^2 - 5x + 6 = 0')
        ->and($q2->correct_answer)->toContain('A')
        ->and($q2->correct_answer)->toContain('C');

    // Soal #3 Benar/Salah & Soal #4 Menjodohkan
    expect($questions[2]->options)->toBeArray()->not->toBeEmpty()
        ->and($questions[3]->options)->toBeArray()->not->toBeEmpty();

    // Soal #5 Isian Singkat (teks Al-Qur'an di stimulus) & Soal #6 Esai (ayat QS. Al-Ashr) wajib menyimpan jawaban guru
    expect($questions[4]->question_type)->toBe('short_answer')
        ->and($questions[4]->stimulus)->toContain('إِنَّا أَعْطَيْنَاكَ الْكَوْثَرَ')
        ->and($questions[4]->correct_answer)->toContain('Al-Kautsar')
        ->and($questions[5]->question_type)->toBe('essay')
        ->and($questions[5]->question_text)->toContain('وَالْعَصْرِ')
        ->and($questions[5]->correct_answer)->not->toBeEmpty();

    // 3. Halaman guru, kartu soal, dan layar siswa merender gambar, rumus, dan teks Arab dengan aman
    $showHtml = $this->actingAs($this->teacherUser)->get(route('cbt.exams.show', $exam->id))->assertOk()->getContent();
    $kartuHtml = $this->actingAs($this->teacherUser)->get(route('cbt.documents.kartu_soal', $exam->id))->assertOk()->getContent();

    expect($showHtml)->toContain($q1->media_path)
        ->and($showHtml)->toContain('cbt-arabic-text')
        ->and($showHtml)->toContain('إِنَّا أَعْطَيْنَاكَ')
        ->and($kartuHtml)->toContain($q1->media_path);

    $this->actingAs($this->studentUser)->post(route('cbt.student.start', $exam->id))->assertRedirect(route('cbt.student.take', $exam->id));
    $takeHtml = $this->actingAs($this->studentUser)->get(route('cbt.student.take', $exam->id))->assertOk()->getContent();

    preg_match('/<script id="cbt-player-payload" type="application\/json">(.*?)<\/script>/s', $takeHtml, $payloadMatches);
    expect($payloadMatches)->toHaveCount(2);
    $playerPayload = json_decode($payloadMatches[1], true);
    $playerQuestions = collect($playerPayload['questions'] ?? []);
    $playerQ1 = $playerQuestions->firstWhere('id', $q1->id);
    $playerQ5 = $playerQuestions->firstWhere('id', $questions[4]->id);

    expect($takeHtml)->toContain('renderRichContent')
        ->and($takeHtml)->toContain('cbt-arabic-text')
        ->and($playerQ1)->not->toBeNull()
        ->and($playerQ1['media_path'])->toBe($q1->media_path)
        ->and($playerQ1['question_text'])->toContain('\\frac{1}{2}')
        ->and($playerQ5)->not->toBeNull()
        ->and($playerQ5['stimulus'])->toContain('إِنَّا أَعْطَيْنَاكَ الْكَوْثَرَ');
});

test('parser docx menolak mc:Fallback duplikat dan mewajibkan jawaban guru untuk isian singkat dan esai', function () {
    Storage::fake('public');

    $exam = CbtExam::create([
        'title' => 'Uji Validasi Word & Fallback',
        'exam_code' => 'WORD-VAL-02',
        'exam_type' => 'sumatif_akhir_semester',
        'subject_id' => $this->subject->id,
        'teacher_id' => $this->teacher->id,
        'duration_minutes' => 60,
        'ai_score_scale' => '1_100',
        'status' => 'draft',
        'created_by' => $this->teacherUser->id,
    ]);

    // Gambar dibungkus mc:AlternateContent (Choice + Fallback): hanya boleh terekstrak 1 kali
    $docXml = '<w:p><w:r><w:t>TIPE: PG</w:t></w:r></w:p>'
        .'<w:p><w:r><w:t>SOAL: Perhatikan gambar berikut dan hitung </w:t></w:r>'
        .'<m:oMath><m:f><m:num><m:r><m:t>3</m:t></m:r></m:num><m:den><m:r><m:t>4</m:t></m:r></m:den></m:f></m:oMath>'
        .'</w:p>'
        .'<w:p><w:r><mc:AlternateContent><mc:Choice Requires="wps"><w:drawing><wp:inline><a:graphic><a:graphicData><pic:pic><pic:blipFill><a:blip r:embed="rIdImg1"/></pic:blipFill></pic:pic></a:graphicData></a:graphic></wp:inline></w:drawing></mc:Choice>'
        .'<mc:Fallback><w:drawing><wp:inline><a:graphic><a:graphicData><pic:pic><pic:blipFill><a:blip r:embed="rIdImg1"/></pic:blipFill></pic:pic></a:graphicData></a:graphic></wp:inline></w:drawing></mc:Fallback></mc:AlternateContent></w:r></w:p>'
        .'<w:p><w:r><w:t>A. 0,75</w:t></w:r></w:p>'
        .'<w:p><w:r><w:t>B. 0,50</w:t></w:r></w:p>'
        .'<w:p><w:r><w:t>KUNCI: A</w:t></w:r></w:p>'
        // Esai tanpa JAWABAN_GURU wajib menghasilkan error validasi
        .'<w:p><w:r><w:t>---</w:t></w:r></w:p>'
        .'<w:p><w:r><w:t>TIPE: ESAI</w:t></w:r></w:p>'
        .'<w:p><w:r><w:t>SOAL: Jelaskan makna surat Al-Fatihah!</w:t></w:r></w:p>';

    $tmpCustom = tempnam(sys_get_temp_dir(), 'custom_cbt_').'.docx';
    file_put_contents($tmpCustom, buildCustomTestDocxBinary($docXml));

    $parsed = app(CbtWordQuestionService::class)->parseDocxUpload($tmpCustom, $exam->id);
    @unlink($tmpCustom);

    expect($parsed['stats']['images'])->toBe(1)
        ->and($parsed['questions'])->toHaveCount(1)
        ->and($parsed['questions'][0]['question_text'])->toContain('\\frac{3}{4}')
        ->and($parsed['errors'])->not->toBeEmpty()
        ->and(implode(' ', $parsed['errors']))->toContain('wajib diisi Jawaban / Pedoman Guru');

    // Input manual soal isian singkat dan esai tanpa kunci guru juga wajib ditolak
    $this->actingAs($this->teacherUser)
        ->post(route('cbt.exams.questions.store', $exam->id), [
            'question_type' => 'short_answer',
            'question_text' => 'Ibu kota Indonesia yang baru adalah ...',
            'short_correct_answer' => '',
            'score_weight' => 10,
        ])
        ->assertSessionHasErrors('short_correct_answer');

    $this->actingAs($this->teacherUser)
        ->post(route('cbt.exams.questions.store', $exam->id), [
            'question_type' => 'essay',
            'question_text' => 'Jelaskan mekanisme fotosintesis!',
            'essay_rubric' => '',
            'score_weight' => 20,
        ])
        ->assertSessionHasErrors('essay_rubric');
});

test('AI menganalisa jawaban esai dan isian singkat dengan skala 1-10 dan 1-100 serta memastikan jawaban 100 persen salah tetap bernilai 1', function () {
    $exam10 = CbtExam::create([
        'title' => 'Uji Analisa AI Skala 1-10',
        'exam_code' => 'AI-SCALE-10',
        'exam_type' => 'sumatif_tengah_semester',
        'subject_id' => $this->subject->id,
        'teacher_id' => $this->teacher->id,
        'duration_minutes' => 60,
        'ai_score_scale' => '1_10',
        'require_token' => false,
        'enable_geofence' => false,
        'enable_camera' => false,
        'enable_attendance_signature' => false,
        'status' => 'published',
        'start_time' => now()->subMinute(),
        'end_time' => now()->addHours(2),
        'created_by' => $this->teacherUser->id,
    ]);
    $exam10->classes()->attach($this->class->id);

    // Soal #1: Isian singkat berbahasa Arab (uji kesamaan Arab tanpa harakat)
    $qShortCorrect = CbtExamQuestion::create([
        'cbt_exam_id' => $exam10->id,
        'question_number' => 1,
        'question_type' => 'short_answer',
        'question_text' => 'Tuliskan kata pertama dari QS. Al-Kautsar!',
        'correct_answer' => 'إِنَّا',
        'score_weight' => 20,
    ]);

    // Soal #2: Esai dengan jawaban siswa 100% salah / tidak relevan
    $qEssayWrong = CbtExamQuestion::create([
        'cbt_exam_id' => $exam10->id,
        'question_number' => 2,
        'question_type' => 'essay',
        'question_text' => 'Jelaskan konsep hukum Newton kedua!',
        'correct_answer' => 'Percepatan sebuah benda berbanding lurus dengan gaya total yang bekerja padanya dan berbanding terbalik dengan massanya.',
        'score_weight' => 40,
    ]);

    // Soal #3: Esai tidak dijawab sama sekali (kosong)
    $qEssayBlank = CbtExamQuestion::create([
        'cbt_exam_id' => $exam10->id,
        'question_number' => 3,
        'question_type' => 'essay',
        'question_text' => 'Sebutkan hikmah pelaksanaan shalat berjamaah!',
        'correct_answer' => 'Mempererat ukhuwah islamiyah, melatih kedisiplinan, dan memperoleh pahala dua puluh tujuh derajat.',
        'score_weight' => 40,
    ]);

    $this->actingAs($this->studentUser)
        ->post(route('cbt.student.start', $exam10->id))
        ->assertRedirect(route('cbt.student.take', $exam10->id));

    $this->actingAs($this->studentUser)
        ->postJson(route('cbt.student.save_answer', $exam10->id), [
            'question_id' => $qShortCorrect->id,
            'answer' => 'انا',
        ])
        ->assertOk();

    $this->actingAs($this->studentUser)
        ->postJson(route('cbt.student.save_answer', $exam10->id), [
            'question_id' => $qEssayWrong->id,
            'answer' => 'saya membeli bakso goreng di kantin sekolah kemarin siang',
        ])
        ->assertOk();

    // Saat siswa selesai mengerjakan, AI (fallback offline selama test) langsung menilai skala 1-10
    $this->actingAs($this->studentUser)
        ->postJson(route('cbt.student.finish', $exam10->id))
        ->assertOk();

    $session = CbtSession::where('cbt_exam_id', $exam10->id)
        ->where('student_id', $this->student->id)
        ->firstOrFail();

    $ansShort = CbtAnswer::where('cbt_session_id', $session->id)->where('cbt_exam_question_id', $qShortCorrect->id)->firstOrFail();
    $ansWrong = CbtAnswer::where('cbt_session_id', $session->id)->where('cbt_exam_question_id', $qEssayWrong->id)->firstOrFail();
    $ansBlank = CbtAnswer::where('cbt_session_id', $session->id)->where('cbt_exam_question_id', $qEssayBlank->id)->firstOrFail();

    // Jawaban benar mendapat 10/10 -> bobot penuh 20; jawaban 100% salah & kosong tetap WAJIB minimal 1/10!
    expect((float) $ansShort->ai_raw_score)->toBe(10.0)
        ->and((float) $ansShort->score_earned)->toBe(20.0)
        ->and((float) $ansWrong->ai_raw_score)->toBe(1.0)
        ->and($ansWrong->ai_score_min)->toBe(1)
        ->and($ansWrong->ai_score_max)->toBe(10)
        ->and((float) $ansWrong->score_earned)->toBe(4.0)
        ->and($ansWrong->ai_analysis)->not->toBeEmpty()
        ->and((float) $ansBlank->ai_raw_score)->toBe(1.0)
        ->and((float) $ansBlank->score_earned)->toBe(4.0)
        ->and((float) $session->fresh()->final_grade)->toBe(28.0);

    // Sekarang uji peralihan skala ke 1-100 + respon Gemini AI via Http::fake (termasuk skor 0 yang harus diklem menjadi 1!)
    config(['services.gemini.api_key' => 'fake-test-gemini-key']);
    Http::fake([
        '*generativelanguage.googleapis.com*' => Http::response([
            'candidates' => [[
                'content' => [
                    'parts' => [[
                        'text' => json_encode([
                            'evaluations' => [
                                [
                                    'answer_id' => $ansShort->id,
                                    'score' => 100,
                                    'analysis' => 'Tepat sesuai teks Al-Quran kunci guru.',
                                ],
                                [
                                    'answer_id' => $ansWrong->id,
                                    'score' => 0,
                                    'analysis' => 'Jawaban menyimpang 100% dari konsep fisika hukum Newton kedua, sehingga diberi nilai minimum 1.',
                                ],
                                [
                                    'answer_id' => $ansBlank->id,
                                    'score' => 0,
                                    'analysis' => 'Siswa mengosongkan jawaban sehingga mendapat nilai dasar 1.',
                                ],
                            ],
                        ]),
                    ]],
                ],
            ]],
        ], 200),
    ]);

    $this->actingAs($this->teacherUser)
        ->post(route('cbt.exams.ai_grade', $exam10->id), [
            'ai_score_scale' => '1_100',
            'force_regrade' => 1,
        ])
        ->assertRedirect();

    expect($exam10->fresh()->ai_score_scale)->toBe('1_100');

    $ansShort->refresh();
    $ansWrong->refresh();
    $ansBlank->refresh();

    // Meskipun Gemini mencoba mengembalikan score 0, sistem meng-clamp ketat ke 1 (1/100 * 40 = 0.40)
    expect((float) $ansShort->ai_raw_score)->toBe(100.0)
        ->and((float) $ansShort->score_earned)->toBe(20.0)
        ->and((float) $ansWrong->ai_raw_score)->toBe(1.0)
        ->and($ansWrong->ai_score_min)->toBe(1)
        ->and($ansWrong->ai_score_max)->toBe(100)
        ->and((float) $ansWrong->score_earned)->toBe(0.4)
        ->and($ansWrong->graded_by_ai)->toBeTrue()
        ->and((float) $ansBlank->ai_raw_score)->toBe(1.0)
        ->and((float) $ansBlank->score_earned)->toBe(0.4)
        ->and((float) $session->fresh()->final_grade)->toBe(20.8);

    // Halaman hasil guru menampilkan badge skala 1-100, analisis AI, dan kunci guru
    $resultsHtml = $this->actingAs($this->teacherUser)
        ->get(route('cbt.exams.results', $exam10->id))
        ->assertOk()
        ->getContent();

    expect($resultsHtml)->toContain('Skor AI')
        ->and($resultsHtml)->toContain('Analisa AI')
        ->and($resultsHtml)->toContain('1 / 100')
        ->and($resultsHtml)->toContain('Tepat sesuai teks Al-Quran kunci guru.');

    // Guru juga dapat menyesuaikan skor manual pada skala 1-100 melalui modal koreksi
    $this->actingAs($this->teacherUser)
        ->post(route('cbt.exams.grade_essay', [$exam10->id, $session->id]), [
            'essay_scores' => [
                $ansWrong->id => 1,
            ],
            'ai_scale_scores' => [
                $ansWrong->id => 50,
            ],
            'essay_feedbacks' => [
                $ansWrong->id => 'Diperbarui guru menjadi 50/100',
            ],
        ])
        ->assertRedirect();

    $ansWrong->refresh();
    expect((float) $ansWrong->ai_raw_score)->toBe(50.0)
        ->and((float) $ansWrong->score_earned)->toBe(20.0)
        ->and($ansWrong->graded_by_ai)->toBeFalse()
        ->and((float) $session->fresh()->final_grade)->toBe(40.4);
});
