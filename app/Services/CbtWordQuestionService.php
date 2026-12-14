<?php

namespace App\Services;

use App\Support\PurePhpZip;
use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class CbtWordQuestionService
{
    private const W_NS = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';

    private const M_NS = 'http://schemas.openxmlformats.org/officeDocument/2006/math';

    private const A_NS = 'http://schemas.openxmlformats.org/drawingml/2006/main';

    private const R_NS = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';

    private const MC_NS = 'http://schemas.openxmlformats.org/markup-compatibility/2006';

    private const V_NS = 'urn:schemas-microsoft-com:vml';

    /**
     * Hasilkan binary file Microsoft Word (.docx) template lengkap untuk semua tipe soal,
     * mencakup gambar tertanam, rumus OMML Word Equation, LaTeX, serta teks Arab / Al-Qur'an.
     */
    public function generateWordTemplateBinary(): string
    {
        $samplePng = $this->createSampleDiagramPng();

        $relsXml = <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>
</Relationships>
XML;

        $contentTypesXml = <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
  <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
  <Default Extension="xml" ContentType="application/xml"/>
  <Default Extension="png" ContentType="image/png"/>
  <Default Extension="jpg" ContentType="image/jpeg"/>
  <Default Extension="jpeg" ContentType="image/jpeg"/>
  <Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>
  <Override PartName="/word/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.styles+xml"/>
</Types>
XML;

        $docRelsXml = <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rIdStyles" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>
  <Relationship Id="rIdSampleImg" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="media/contoh_grafik.png"/>
</Relationships>
XML;

        $stylesXml = <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<w:styles xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">
  <w:docDefaults>
    <w:rPrDefault>
      <w:rPr>
        <w:rFonts w:ascii="Calibri" w:hAnsi="Calibri" w:cs="Amiri"/>
        <w:sz w:val="22"/>
        <w:szCs w:val="26"/>
      </w:rPr>
    </w:rPrDefault>
  </w:docDefaults>
  <w:style w:type="paragraph" w:default="1" w:styleId="Normal">
    <w:name w:val="Normal"/>
  </w:style>
</w:styles>
XML;

        $p = fn (string $text, bool $bold = false, string $color = '1E293B', int $sizeHalfPt = 22, bool $rtl = false): string => $this->makeWordParagraphXml($text, $bold, $color, $sizeHalfPt, $rtl);

        $equationSampleXml = '<w:p>'
            .'<w:r><w:t xml:space="preserve">Gunakan rumus energi kinetik berikut: </w:t></w:r>'
            .'<m:oMath>'
            .'<m:r><m:t>E</m:t></m:r><m:r><m:t>=</m:t></m:r>'
            .'<m:f><m:num><m:r><m:t>1</m:t></m:r></m:num><m:den><m:r><m:t>2</m:t></m:r></m:den></m:f>'
            .'<m:r><m:t>m</m:t></m:r>'
            .'<m:sSup><m:e><m:r><m:t>v</m:t></m:r></m:e><m:sup><m:r><m:t>2</m:t></m:r></m:sup></m:sSup>'
            .'</m:oMath>'
            .'<w:r><w:t xml:space="preserve"> dengan massa m = 4 kg dan kecepatan v = 5 m/s.</w:t></w:r>'
            .'</w:p>';

        $imageDrawingXml = '<w:p><w:r><w:drawing>'
            .'<wp:inline distT="0" distB="0" distL="0" distR="0" xmlns:wp="http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing">'
            .'<wp:extent cx="3429000" cy="1714500"/>'
            .'<wp:docPr id="1" name="Contoh Diagram CBT"/>'
            .'<a:graphic xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main">'
            .'<a:graphicData uri="http://schemas.openxmlformats.org/drawingml/2006/picture">'
            .'<pic:pic xmlns:pic="http://schemas.openxmlformats.org/drawingml/2006/picture">'
            .'<pic:nvPicPr><pic:cNvPr id="1" name="contoh_grafik.png"/><pic:cNvPicPr/></pic:nvPicPr>'
            .'<pic:blipFill><a:blip r:embed="rIdSampleImg"/><a:stretch><a:fillRect/></a:stretch></pic:blipFill>'
            .'<pic:spPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="3429000" cy="1714500"/></a:xfrm><a:prstGeom prst="rect"><a:avLst/></a:prstGeom></pic:spPr>'
            .'</pic:pic></a:graphicData></a:graphic></wp:inline></w:drawing></w:r></w:p>';

        $arabicQuranParagraph = $this->makeWordParagraphXml(
            'Bacalah firman Allah SWT berikut: ﴿إِنَّا أَعْطَيْنَاكَ الْكَوْثَرَ ۝ فَصَلِّ لِرَبِّكَ وَانْحَرْ﴾',
            false,
            '0F172A',
            24,
            false
        );

        $bodyParts = [
            $p('TEMPLATE IMPORT SOAL UJIAN ONLINE CBT (MICROSOFT WORD)', true, '1D4F91', 28),
            $p('Panduan Singkat Pengisian di Microsoft Word:', true, '334155', 22),
            $p('1. Setiap soal diawali baris === SOAL 1 ===, === SOAL 2 ===, dst. Anda bebas menambah atau menyalin blok ini.', false, '475569', 20),
            $p('2. TIPE soal yang didukung: PG (Pilihan Ganda), PGK (Pilihan Ganda Kompleks), BENAR_SALAH, MENJODOHKAN, ISIAN_SINGKAT, ESAI.', false, '475569', 20),
            $p('3. Gambar dapat ditempel/insert langsung di dalam STIMULUS, PERTANYAAN, atau opsi A–E di dokumen Word ini.', false, '475569', 20),
            $p('4. Rumus matematika/kimia mendukung Equation bawaan Word (Insert > Equation) maupun tanda LaTeX $...$. Tulisan Arab / Al-Qur\'an langsung diketik/ditempel.', false, '475569', 20),
            $p('5. KHUSUS SOAL ISIAN_SINGKAT dan ESAI: Guru WAJIB mengisi baris JAWABAN_GURU: / KUNCI: sebagai pedoman analisis & penilaian AI.', true, 'B91C1C', 20),
            $p(''),

            $p('=== SOAL 1 ===', true, '1D4F91', 24),
            $p('TIPE: PG'),
            $p('TINGKAT: L2 | KESULITAN: sedang | BOBOT: 2'),
            $p('CP: Menganalisis konsep usaha dan energi mekanik dalam kehidupan sehari-hari'),
            $p('INDIKATOR: Disajikan grafik hubungan kecepatan dan waktu, peserta didik dapat menghitung energi kinetik benda.'),
            $p('STIMULUS:'),
            $p('Perhatikan grafik ilustrasi gerakan benda berikut:'),
            $imageDrawingXml,
            $p('PERTANYAAN:'),
            $equationSampleXml,
            $p('A. 25 Joule'),
            $p('B. 50 Joule'),
            $p('C. 75 Joule'),
            $p('D. 100 Joule'),
            $p('E. 125 Joule'),
            $p('KUNCI: B'),
            $p('PEMBAHASAN: E = 1/2 x 4 x 5^2 = 50 Joule.'),
            $p(''),

            $p('=== SOAL 2 ===', true, '1D4F91', 24),
            $p('TIPE: PGK'),
            $p('TINGKAT: L3 | KESULITAN: sukar | BOBOT: 2'),
            $p('PERTANYAAN:'),
            $p('Manakah akar-akar atau pernyataan yang bernilai benar untuk persamaan $x^2 - 5x + 6 = 0$? (Pilih lebih dari satu)'),
            $p('A. Nilai x = 2 merupakan salah satu akar persamaan'),
            $p('B. Nilai x = -2 merupakan salah satu akar persamaan'),
            $p('C. Nilai x = 3 merupakan salah satu akar persamaan'),
            $p('D. Hasil kali kedua akar persamaan tersebut adalah -6'),
            $p('KUNCI: A, C'),
            $p('PEMBAHASAN: Pemfaktoran $(x - 2)(x - 3) = 0$ menghasilkan $x = 2$ dan $x = 3$.'),
            $p(''),

            $p('=== SOAL 3 ===', true, '1D4F91', 24),
            $p('TIPE: BENAR_SALAH'),
            $p('TINGKAT: L1 | KESULITAN: mudah | BOBOT: 2'),
            $p('PERTANYAAN:'),
            $p('Tentukan Benar atau Salah untuk setiap pernyataan berikut mengenai bilangan bulat dan geometri:'),
            $p('S1. Jumlah sudut dalam segitiga datar selalu $180^\\circ$ | BENAR'),
            $p('S2. Bilangan 15 merupakan bilangan prima | SALAH'),
            $p('S3. Nilai $\\sqrt{144} = 12$ | BENAR'),
            $p('PEMBAHASAN: Segitiga berjumlah 180 derajat, 15 habis dibagi 3 dan 5, dan akar 144 adalah 12.'),
            $p(''),

            $p('=== SOAL 4 ===', true, '1D4F91', 24),
            $p('TIPE: MENJODOHKAN'),
            $p('TINGKAT: L2 | KESULITAN: sedang | BOBOT: 2'),
            $p('PERTANYAAN:'),
            $p('Pasangkan istilah reaksi kimia berikut dengan pengertiannya yang tepat:'),
            $p('1. Oksidasi => Pelepasan elektron atau kenaikan bilangan oksidasi'),
            $p('2. Reduksi => Penangkapan elektron atau penurunan bilangan oksidasi'),
            $p('3. Katalis => Zat yang mempercepat laju reaksi tanpa ikut habis bereaksi'),
            $p('PEMBAHASAN: Sesuai konsep reaksi redoks dan kinetika kimia.'),
            $p(''),

            $p('=== SOAL 5 ===', true, '1D4F91', 24),
            $p('TIPE: ISIAN_SINGKAT'),
            $p('TINGKAT: L1 | KESULITAN: mudah | BOBOT: 2'),
            $p('STIMULUS:'),
            $arabicQuranParagraph,
            $p('PERTANYAAN:'),
            $p('Tuliskan nama surah dalam Al-Qur\'an yang memuat ayat pada bacaan di atas!'),
            $p('JAWABAN_GURU: Al-Kautsar'),
            $p('PEMBAHASAN: Surah Al-Kautsar ayat 1-2 berbunyi Inna a\'thainakal kautsar, fashalli lirabbika wanhar.'),
            $p(''),

            $p('=== SOAL 6 ===', true, '1D4F91', 24),
            $p('TIPE: ESAI'),
            $p('TINGKAT: L3 | KESULITAN: sukar | BOBOT: 4'),
            $p('PERTANYAAN:'),
            $p('Jelaskan isi pokok kandungan ayat QS. Al-Ashr: ﴿وَالْعَصْرِ ۝ إِنَّ الْإِنسَانَ لَفِي خُسْرٍ﴾ serta bagaimana penerapannya dalam kedisiplinan pelajar!'),
            $p('JAWABAN_GURU: Allah bersumpah demi waktu bahwa manusia berada dalam kerugian kecuali orang yang beriman, beramal saleh, serta saling menasihati dalam kebenaran dan kesabaran. Penerapannya bagi pelajar adalah menghargai waktu belajar, menaati tata tertib, jujur saat ujian, dan mengingatkan teman dalam kebaikan.'),
            $p('PEMBAHASAN: Jawaban dinilai berdasarkan ketepatan makna QS. Al-Ashr dan relevansi contoh kedisiplinan siswa.'),
        ];

        $documentXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main" '
            .'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships" '
            .'xmlns:m="http://schemas.openxmlformats.org/officeDocument/2006/math" '
            .'xmlns:wp="http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing" '
            .'xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" '
            .'xmlns:pic="http://schemas.openxmlformats.org/drawingml/2006/picture">'
            .'<w:body>'.implode('', $bodyParts).'<w:sectPr/></w:body></w:document>';

        return PurePhpZip::buildBinary([
            '[Content_Types].xml' => $contentTypesXml,
            '_rels/.rels' => $relsXml,
            'word/_rels/document.xml.rels' => $docRelsXml,
            'word/styles.xml' => $stylesXml,
            'word/document.xml' => $documentXml,
            'word/media/contoh_grafik.png' => $samplePng,
        ]);
    }

    /**
     * Urai dokumen Microsoft Word (.docx) menjadi daftar soal terstruktur lengkap dengan gambar, rumus OMML/LaTeX, dan teks Arab.
     *
     * @return array{
     *     questions: array<int, array<string, mixed>>,
     *     errors: array<int, string>,
     *     stats: array{images: int, formulas: int, arabic_blocks: int}
     * }
     */
    public function parseDocxUpload(string $filePath, int $examId): array
    {
        $entries = PurePhpZip::readEntriesFromFile($filePath);
        if (! isset($entries['word/document.xml'])) {
            throw new RuntimeException('File Word (.docx) tidak valid atau tidak memuat word/document.xml.');
        }

        $relMap = $this->parseRelationships($entries['word/_rels/document.xml.rels'] ?? '');

        $dom = new DOMDocument('1.0', 'UTF-8');
        $prevUseErrors = libxml_use_internal_errors(true);
        $loaded = $dom->loadXML($entries['word/document.xml']);
        libxml_clear_errors();
        libxml_use_internal_errors($prevUseErrors);

        if (! $loaded) {
            throw new RuntimeException('Struktur XML dokumen Word tidak dapat dibaca.');
        }

        $xpath = new DOMXPath($dom);
        $xpath->registerNamespace('w', self::W_NS);
        $xpath->registerNamespace('m', self::M_NS);
        $xpath->registerNamespace('a', self::A_NS);
        $xpath->registerNamespace('r', self::R_NS);
        $xpath->registerNamespace('mc', self::MC_NS);
        $xpath->registerNamespace('v', self::V_NS);

        $stats = ['images' => 0, 'formulas' => 0, 'arabic_blocks' => 0];
        $savedRelImages = [];

        $resolveImageToken = function (string $relId) use ($entries, $relMap, $examId, &$savedRelImages, &$stats): ?string {
            if ($relId === '' || ! isset($relMap[$relId])) {
                return null;
            }
            if (isset($savedRelImages[$relId])) {
                return $savedRelImages[$relId];
            }

            $entryPath = $relMap[$relId];
            $binary = $entries[$entryPath] ?? null;
            if (! is_string($binary) || strlen($binary) < 20) {
                return null;
            }

            $ext = strtolower(pathinfo($entryPath, PATHINFO_EXTENSION));
            if ($ext === 'jpeg') {
                $ext = 'jpg';
            }
            if (! in_array($ext, ['png', 'jpg', 'gif', 'webp'], true)) {
                $detected = $this->detectImageExtension($binary);
                if ($detected === null) {
                    return null;
                }
                $ext = $detected;
            }

            $fileName = 'word_'.Str::random(14).'.'.$ext;
            $relativePublicPath = "cbt_questions/exam_{$examId}/{$fileName}";
            Storage::disk('public')->makeDirectory("cbt_questions/exam_{$examId}");
            if (! Storage::disk('public')->put($relativePublicPath, $binary)) {
                return null;
            }

            if (! app()->runningUnitTests() && is_dir(public_path('storage')) && ! is_link(public_path('storage'))) {
                $mirrorDir = public_path("storage/cbt_questions/exam_{$examId}");
                if (! is_dir($mirrorDir)) {
                    @mkdir($mirrorDir, 0755, true);
                }
                @file_put_contents(public_path('storage/'.$relativePublicPath), $binary);
            }

            $stats['images']++;
            $token = '[IMG:/storage/'.$relativePublicPath.']';
            $savedRelImages[$relId] = $token;

            return $token;
        };

        $numberingFormats = $this->parseNumberingFormats($entries['word/numbering.xml'] ?? '');
        $numCounters = [];

        $lines = [];
        $bodyNodes = $xpath->query('/w:document/w:body/*');
        if ($bodyNodes !== false) {
            foreach ($bodyNodes as $node) {
                if (! $node instanceof DOMElement) {
                    continue;
                }
                if ($node->localName === 'p') {
                    $line = trim($this->extractParagraphText($node, $resolveImageToken, $stats));
                    $line = $this->applyWordAutoNumbering($node, $line, $numberingFormats, $numCounters);
                    $lines[] = $line;
                } elseif ($node->localName === 'tbl') {
                    $tableLines = $this->extractTableLines($node, $resolveImageToken, $stats);
                    foreach ($tableLines as $tLine) {
                        $lines[] = $tLine;
                    }
                }
            }
        }

        return $this->parseLinesIntoQuestions($lines, $stats);
    }

    /**
     * Urai daftar baris teks yang sudah diekstrak menjadi array soal siap simpan.
     *
     * @param  array<int, string>  $lines
     * @param  array{images: int, formulas: int, arabic_blocks: int}  $stats
     * @return array{
     *     questions: array<int, array<string, mixed>>,
     *     errors: array<int, string>,
     *     stats: array{images: int, formulas: int, arabic_blocks: int}
     * }
     */
    protected function parseLinesIntoQuestions(array $lines, array $stats): array
    {
        $blocks = $this->splitIntoQuestionBlocks($lines);
        $questions = [];
        $errors = [];

        foreach ($blocks as $blockIdx => $blockLines) {
            $parsed = $this->parseSingleBlock($blockLines, $blockIdx + 1);
            if ($parsed['error'] !== null) {
                $errors[] = $parsed['error'];

                continue;
            }
            if ($parsed['question'] !== null) {
                $q = $parsed['question'];
                $combinedText = ($q['stimulus'] ?? '').' '.($q['question_text'] ?? '');
                if (preg_match('/[\x{0600}-\x{06FF}\x{FB50}-\x{FDFF}\x{FE70}-\x{FEFF}]/u', $combinedText)) {
                    $stats['arabic_blocks']++;
                }
                $questions[] = $q;
            }
        }

        return [
            'questions' => $questions,
            'errors' => $errors,
            'stats' => $stats,
        ];
    }

    /**
     * Pecah baris dokumen menjadi blok per soal.
     *
     * @param  array<int, string>  $lines
     * @return array<int, array<int, string>>
     */
    protected function splitIntoQuestionBlocks(array $lines): array
    {
        $blocks = [];
        $current = [];
        $foundExplicitHeader = false;

        foreach ($lines as $line) {
            if (preg_match('/^\s*(?:={2,}\s*SOAL(?:\s+\d+)?\s*={2,}|\[SOAL(?:\s+\d+)?\]|-{3,}\s*SOAL(?:\s+\d+)?(?:\s*-{3,})?)\s*$/iu', $line)) {
                if ($foundExplicitHeader && ! empty($current)) {
                    $blocks[] = $current;
                }
                $foundExplicitHeader = true;
                $current = [];

                continue;
            }
            if ($foundExplicitHeader || trim($line) !== '') {
                $current[] = $line;
            }
        }

        if (! empty($current) && $foundExplicitHeader) {
            $blocks[] = $current;
        }

        if ($foundExplicitHeader) {
            return array_values(array_filter($blocks, fn (array $b): bool => count(array_filter($b, fn ($l) => trim($l) !== '')) > 0));
        }

        // Fallback jika guru menulis langsung nomor 1. ... 2. ... atau pemisah "---" / "TIPE:" tanpa === SOAL ===
        $fallbackBlocks = [];
        $cur = [];
        $inMatchingBlock = false;
        $curHasMarker = false;
        foreach ($lines as $line) {
            $trimmed = trim($line);
            if (preg_match('/^-{3,}$/u', $trimmed)) {
                if (! empty($cur)) {
                    $fallbackBlocks[] = $cur;
                }
                $cur = [];
                $inMatchingBlock = false;
                $curHasMarker = false;

                continue;
            }

            if ($curHasMarker && preg_match('/^TIPE\s*:/iu', $trimmed)) {
                if (! empty($cur)) {
                    $fallbackBlocks[] = $cur;
                }
                $cur = [$line];
                $inMatchingBlock = preg_match('/^TIPE\s*:\s*MENJODOHKAN/iu', $trimmed) === 1;
                $curHasMarker = true;

                continue;
            }

            if (preg_match('/^TIPE\s*:\s*MENJODOHKAN/iu', $trimmed)) {
                $inMatchingBlock = true;
            }
            if (preg_match('/^(?:TIPE|PERTANYAAN|SOAL)\s*:/iu', $trimmed)) {
                $curHasMarker = true;
            }
            if (preg_match('/^(?:KUNCI|JAWABAN_GURU|PEMBAHASAN)\s*:/iu', $trimmed)) {
                $inMatchingBlock = false;
            }

            if (! $inMatchingBlock && preg_match('/^(?:SOAL\s+)?(\d{1,3})\s*[\.\)]\s+(.+)$/u', $trimmed, $m) && ! str_contains($trimmed, '=>')) {
                if (! empty($cur)) {
                    $fallbackBlocks[] = $cur;
                }
                $cur = ['PERTANYAAN:', $m[2]];
                $curHasMarker = true;

                continue;
            }

            if ($trimmed !== '' || ! empty($cur)) {
                $cur[] = $line;
            }
        }
        if (! empty($cur)) {
            $fallbackBlocks[] = $cur;
        }

        return $fallbackBlocks;
    }

    /**
     * Urai satu blok soal ke format database `cbt_exam_questions`.
     *
     * @param  array<int, string>  $blockLines
     * @return array{question: ?array<string, mixed>, error: ?string}
     */
    protected function parseSingleBlock(array $blockLines, int $humanIndex): array
    {
        $type = 'multiple_choice';
        $cognitive = 'L2';
        $difficulty = 'sedang';
        $weight = 1.0;
        $cp = null;
        $indicator = null;
        $stimulusLines = [];
        $questionLines = [];
        $optionItems = [];
        $tfItems = [];
        $matchingItems = [];
        $explanationLines = [];
        $correctAnswerRaw = '';

        $section = 'question';

        foreach ($blockLines as $rawLine) {
            $line = trim($rawLine);
            if ($line === '') {
                if ($section === 'stimulus' && ! empty($stimulusLines)) {
                    $stimulusLines[] = '';
                } elseif ($section === 'question' && ! empty($questionLines)) {
                    $questionLines[] = '';
                } elseif ($section === 'teacher_key' && $correctAnswerRaw !== '') {
                    $correctAnswerRaw .= "\n";
                }

                continue;
            }

            if (preg_match('/^TIPE\s*:\s*(.+)$/iu', $line, $m)) {
                $type = $this->normalizeQuestionType($m[1]);

                continue;
            }

            if (preg_match('/^(?:TINGKAT|KOGNITIF)\s*:/iu', $line)) {
                if (preg_match('/TINGKAT\s*:\s*(L[123])/iu', $line, $tm)) {
                    $cognitive = strtoupper($tm[1]);
                } elseif (preg_match('/KOGNITIF\s*:\s*(L[123])/iu', $line, $tm)) {
                    $cognitive = strtoupper($tm[1]);
                }
                if (preg_match('/KESULITAN\s*:\s*(mudah|sedang|sukar)/iu', $line, $dm)) {
                    $difficulty = strtolower($dm[1]);
                }
                if (preg_match('/(?:BOBOT|SKOR)\s*:\s*([0-9]+(?:[.,][0-9]+)?)/iu', $line, $wm)) {
                    $weight = max(0.1, (float) str_replace(',', '.', $wm[1]));
                }

                continue;
            }

            if (preg_match('/^(?:BOBOT|SKOR)\s*:\s*([0-9]+(?:[.,][0-9]+)?)/iu', $line, $m)) {
                $weight = max(0.1, (float) str_replace(',', '.', $m[1]));

                continue;
            }
            if (preg_match('/^KESULITAN\s*:\s*(mudah|sedang|sukar)/iu', $line, $m)) {
                $difficulty = strtolower($m[1]);

                continue;
            }
            if (preg_match('/^(?:CP|TUJUAN)\s*:\s*(.+)$/iu', $line, $m)) {
                $cp = trim($m[1]);

                continue;
            }
            if (preg_match('/^INDIKATOR\s*:\s*(.+)$/iu', $line, $m)) {
                $indicator = trim($m[1]);

                continue;
            }

            if (preg_match('/^(?:STIMULUS|WACANA)\s*:\s*(.*)$/iu', $line, $m)) {
                $section = 'stimulus';
                if (trim($m[1]) !== '') {
                    $stimulusLines[] = trim($m[1]);
                }

                continue;
            }

            if (preg_match('/^(?:PERTANYAAN|SOAL)\s*:\s*(.*)$/iu', $line, $m)) {
                $section = 'question';
                if (trim($m[1]) !== '') {
                    $questionLines[] = trim($m[1]);
                }

                continue;
            }

            if (preg_match('/^(?:KUNCI|JAWABAN_GURU|JAWABAN|RUBRIK)\s*:\s*(.*)$/iu', $line, $m)) {
                $section = 'teacher_key';
                $val = trim($m[1]);
                if ($val !== '') {
                    $correctAnswerRaw = $correctAnswerRaw === '' ? $val : ($correctAnswerRaw."\n".$val);
                }

                continue;
            }

            if (preg_match('/^(?:PEMBAHASAN|PENJELASAN)\s*:\s*(.*)$/iu', $line, $m)) {
                $section = 'explanation';
                if (trim($m[1]) !== '') {
                    $explanationLines[] = trim($m[1]);
                }

                continue;
            }

            // Opsi Benar/Salah: S1. Pernyataan | BENAR atau tabel | 1 | Pernyataan | BENAR |
            if ($type === 'true_false' && (
                preg_match('/^(?:S\s*\d+|\d+)\s*[\.\)]\s*(.+?)\s*\|\s*(BENAR|SALAH|TRUE|FALSE|B|S)\s*$/iu', $line, $m)
                || preg_match('/^(?:\d+\s*\|\s*)?(.+?)\s*\|\s*(BENAR|SALAH|TRUE|FALSE)\s*$/iu', $line, $m)
            )) {
                $stmtText = trim($m[1]);
                $flag = strtoupper(trim($m[2]));
                $tfItems[] = [
                    'statement' => $stmtText,
                    'is_true' => in_array($flag, ['BENAR', 'TRUE', 'B'], true),
                ];
                $section = 'options';

                continue;
            }

            // Opsi Menjodohkan: 1. Premis kiri => Respon kanan atau Premis | Respon
            if ($type === 'matching' && (
                preg_match('/^(?:P?\d+\s*[\.\)]\s*)?(.+?)\s*(?:=>|->|↔|\|)\s*(.+)$/u', $line, $m)
            )) {
                $matchingItems[] = [
                    'premise' => trim($m[1]),
                    'response' => trim($m[2]),
                ];
                $section = 'options';

                continue;
            }

            // Opsi Pilihan Ganda / PGK: A. Teks / A) Teks / (A) Teks
            if (in_array($type, ['multiple_choice', 'complex_multiple_choice'], true)
                && preg_match('/^\(?([A-E])\)?[\.\)]\s*(.+)$/u', $line, $m)) {
                $key = strtoupper($m[1]);
                $optionItems[$key] = trim($m[2]);
                $section = 'options';

                continue;
            }

            if ($section === 'stimulus') {
                $stimulusLines[] = $line;
            } elseif ($section === 'teacher_key') {
                $correctAnswerRaw = trim($correctAnswerRaw."\n".$line);
            } elseif ($section === 'explanation') {
                $explanationLines[] = $line;
            } elseif ($section === 'options' && ! empty($optionItems)) {
                $lastKey = array_key_last($optionItems);
                if ($lastKey !== null) {
                    $optionItems[$lastKey] = trim($optionItems[$lastKey]."\n".$line);
                }
            } else {
                $questionLines[] = $line;
            }
        }

        $stimulus = trim(implode("\n", $stimulusLines));
        $questionText = trim(implode("\n", $questionLines));
        $explanation = trim(implode("\n", $explanationLines));
        $correctAnswerRaw = trim($correctAnswerRaw);

        if ($questionText === '' && $stimulus !== '') {
            $questionText = $stimulus;
            $stimulus = '';
        }

        if ($questionText === '') {
            return ['question' => null, 'error' => null];
        }

        $options = null;
        $correctAnswer = null;

        switch ($type) {
            case 'multiple_choice':
                $options = $optionItems;
                $cleanKey = strtoupper(preg_replace('/[^A-E]/i', '', $correctAnswerRaw));
                $correctAnswer = $cleanKey !== '' ? substr($cleanKey, 0, 1) : 'A';
                break;

            case 'complex_multiple_choice':
                $options = $optionItems;
                $parts = preg_split('/[\s,;]+/', strtoupper($correctAnswerRaw)) ?: [];
                $correctAnswer = array_values(array_filter(array_map(
                    fn ($v) => preg_replace('/[^A-E]/', '', trim($v)),
                    $parts
                )));
                if (empty($correctAnswer) && ! empty($options)) {
                    $correctAnswer = [array_key_first($options)];
                }
                break;

            case 'true_false':
                $options = [];
                $correctAnswer = [];
                foreach (array_values($tfItems) as $idx => $item) {
                    $sid = 'S'.($idx + 1);
                    $options[] = ['id' => $sid, 'statement' => $item['statement']];
                    $correctAnswer[] = ['id' => $sid, 'is_true' => (bool) $item['is_true']];
                }
                break;

            case 'matching':
                $premises = [];
                $responses = [];
                $correctAnswer = [];
                foreach (array_values($matchingItems) as $idx => $item) {
                    $pid = $idx + 1;
                    $rid = chr(65 + $idx);
                    $premises[] = ['id' => $pid, 'text' => $item['premise']];
                    $responses[] = ['id' => $rid, 'text' => $item['response']];
                    $correctAnswer[] = ['premise_id' => $pid, 'response_id' => $rid];
                }
                $options = ['premises' => $premises, 'responses' => $responses];
                break;

            case 'short_answer':
                $options = null;
                $correctAnswer = $correctAnswerRaw;
                if ($correctAnswer === '') {
                    return [
                        'question' => null,
                        'error' => "Soal #{$humanIndex} (Isian Singkat) wajib diisi Jawaban Guru (KUNCI: / JAWABAN_GURU:) sebagai acuan analisis penilaian AI.",
                    ];
                }
                break;

            case 'essay':
                $options = null;
                $correctAnswer = $correctAnswerRaw;
                if ($correctAnswer === '') {
                    return [
                        'question' => null,
                        'error' => "Soal #{$humanIndex} (Esai / Uraian) wajib diisi Jawaban / Pedoman Guru (JAWABAN_GURU: / KUNCI:) sebagai acuan analisis penilaian AI.",
                    ];
                }
                break;
        }

        // Optimasi penempatan gambar: jika ada tepat 1 gambar di stimulus/soal dan tidak ada di opsi, pindahkan ke media_path
        $mediaPath = null;
        $imgPattern = '/\[IMG:\/storage\/(cbt_questions\/[a-zA-Z0-9_\/\.-]+\.(?:png|jpe?g|gif|webp))\]/i';
        preg_match_all($imgPattern, $stimulus."\n".$questionText, $allMatches);
        $optHasImgs = false;
        if (is_array($options)) {
            $optJson = json_encode($options, JSON_UNESCAPED_UNICODE);
            $optHasImgs = is_string($optJson) && preg_match($imgPattern, $optJson) === 1;
        }

        if (! $optHasImgs && ! empty($allMatches[1]) && count($allMatches[1]) === 1) {
            $mediaPath = $allMatches[1][0];
            $stimulus = trim((string) preg_replace($imgPattern, '', $stimulus));
            $questionText = trim((string) preg_replace($imgPattern, '', $questionText));
        }

        return [
            'error' => null,
            'question' => [
                'question_type' => $type,
                'stimulus' => $stimulus !== '' ? $stimulus : null,
                'media_path' => $mediaPath,
                'question_text' => $questionText !== '' ? $questionText : 'Perhatikan gambar/stimulus berikut.',
                'options' => $options,
                'correct_answer' => $correctAnswer,
                'explanation' => $explanation !== '' ? $explanation : null,
                'score_weight' => $weight,
                'learning_objective' => $cp,
                'indicator' => $indicator,
                'cognitive_level' => $cognitive,
                'difficulty_level' => $difficulty,
            ],
        ];
    }

    /**
     * Ekstrak teks paragraf Word secara berurutan, mencakup rumus OMML (<m:oMath>) dan gambar tertanam.
     *
     * @param  callable(string): ?string  $resolveImageToken
     * @param  array{images: int, formulas: int, arabic_blocks: int}  $stats
     */
    protected function extractParagraphText(DOMNode $node, callable $resolveImageToken, array &$stats): string
    {
        $buffer = '';

        foreach ($node->childNodes as $child) {
            if (! $child instanceof DOMElement) {
                continue;
            }

            $ns = $child->namespaceURI ?? '';
            $local = $child->localName;

            if ($ns === self::MC_NS && $local === 'AlternateContent') {
                foreach ($child->childNodes as $altChild) {
                    if ($altChild instanceof DOMElement && $altChild->localName === 'Choice') {
                        $buffer .= $this->extractParagraphText($altChild, $resolveImageToken, $stats);
                        break;
                    }
                }

                continue;
            }

            if ($ns === self::MC_NS && $local === 'Fallback') {
                continue;
            }

            if ($ns === self::M_NS && $local === 'oMathPara') {
                $inner = [];
                foreach ($child->childNodes as $mathChild) {
                    if ($mathChild instanceof DOMElement && $mathChild->localName === 'oMath') {
                        $latex = trim($this->convertOmmlNode($mathChild));
                        if ($latex !== '') {
                            $inner[] = $latex;
                        }
                    }
                }
                if ($inner !== []) {
                    $stats['formulas']++;
                    $buffer .= ' $'.implode(' ', $inner).'$ ';
                }

                continue;
            }

            if ($ns === self::M_NS && $local === 'oMath') {
                $latex = trim($this->convertOmmlNode($child));
                if ($latex !== '') {
                    $stats['formulas']++;
                    $buffer .= ' $'.$latex.'$ ';
                }

                continue;
            }

            if ($ns === self::W_NS && $local === 'r') {
                $buffer .= $this->extractRunContent($child, $resolveImageToken, $stats);

                continue;
            }

            if ($local === 'hyperlink' || $local === 'sdt' || $local === 'sdtContent' || $local === 'smartTag' || $local === 'ins') {
                $buffer .= $this->extractParagraphText($child, $resolveImageToken, $stats);
            }
        }

        return preg_replace('/[ \t]{2,}/', ' ', trim($buffer)) ?? trim($buffer);
    }

    /**
     * Ekstrak isi run (<w:r>) termasuk teks, simbol, garis baru, gambar <a:blip>/<v:imagedata>, dan pangkat/subskrip.
     *
     * @param  callable(string): ?string  $resolveImageToken
     * @param  array{images: int, formulas: int, arabic_blocks: int}  $stats
     */
    protected function extractRunContent(DOMElement $run, callable $resolveImageToken, array &$stats): string
    {
        $vertAlign = null;
        $text = '';

        foreach ($run->childNodes as $child) {
            if (! $child instanceof DOMElement) {
                continue;
            }
            $local = $child->localName;
            $ns = $child->namespaceURI ?? '';

            if ($local === 'rPr') {
                foreach ($child->childNodes as $pr) {
                    if ($pr instanceof DOMElement && $pr->localName === 'vertAlign') {
                        $vertAlign = strtolower((string) $pr->getAttributeNS(self::W_NS, 'val'));
                        if ($vertAlign === '') {
                            $vertAlign = strtolower((string) $pr->getAttribute('w:val'));
                        }
                    }
                }
            } elseif ($ns === self::MC_NS && $local === 'AlternateContent') {
                foreach ($child->childNodes as $altChild) {
                    if ($altChild instanceof DOMElement && $altChild->localName === 'Choice') {
                        $text .= $this->extractRunContent($altChild, $resolveImageToken, $stats);
                        break;
                    }
                }
            } elseif ($local === 't' || $local === 'delText') {
                $text .= $child->textContent;
            } elseif ($local === 'br' || $local === 'cr') {
                $text .= "\n";
            } elseif ($local === 'tab') {
                $text .= ' ';
            } elseif ($local === 'drawing' || $local === 'pict') {
                $relIds = $this->findEmbeddedImageIds($child);
                foreach ($relIds as $rid) {
                    $token = $resolveImageToken($rid);
                    if ($token !== null) {
                        $text .= "\n".$token."\n";
                    }
                }
            }
        }

        if ($text !== '' && ($vertAlign === 'superscript' || $vertAlign === 'subscript') && mb_strlen(trim($text)) <= 10) {
            $trimmed = trim($text);
            if ($vertAlign === 'superscript') {
                return '$^{'.$trimmed.'}$';
            }

            return '$_{'.$trimmed.'}$';
        }

        return $text;
    }

    /**
     * Cari seluruh ID relasi gambar di dalam node drawing atau VML Word.
     *
     * @return array<int, string>
     */
    protected function findEmbeddedImageIds(DOMElement $node): array
    {
        $ids = [];
        $stack = [$node];
        while ($stack !== []) {
            $el = array_pop($stack);
            if (! $el instanceof DOMElement) {
                continue;
            }
            if ($el->localName === 'blip') {
                $rid = $el->getAttributeNS(self::R_NS, 'embed') ?: $el->getAttribute('r:embed');
                if ($rid !== '') {
                    $ids[] = $rid;
                }
            } elseif ($el->localName === 'imagedata') {
                $rid = $el->getAttributeNS(self::R_NS, 'id') ?: $el->getAttribute('r:id');
                if ($rid !== '') {
                    $ids[] = $rid;
                }
            }
            foreach ($el->childNodes as $child) {
                if ($child instanceof DOMElement) {
                    if ($child->namespaceURI === self::MC_NS && $child->localName === 'Fallback') {
                        continue;
                    }
                    $stack[] = $child;
                }
            }
        }

        return array_values(array_unique($ids));
    }

    /**
     * Ekstrak baris-baris tabel Word (<w:tbl>) dengan pemisah kolom '|'.
     *
     * @param  callable(string): ?string  $resolveImageToken
     * @param  array{images: int, formulas: int, arabic_blocks: int}  $stats
     * @return array<int, string>
     */
    protected function extractTableLines(DOMElement $table, callable $resolveImageToken, array &$stats): array
    {
        $lines = [];
        foreach ($table->childNodes as $tr) {
            if (! $tr instanceof DOMElement || $tr->localName !== 'tr') {
                continue;
            }
            $cells = [];
            foreach ($tr->childNodes as $tc) {
                if (! $tc instanceof DOMElement || $tc->localName !== 'tc') {
                    continue;
                }
                $cellParts = [];
                foreach ($tc->childNodes as $cellChild) {
                    if ($cellChild instanceof DOMElement && $cellChild->localName === 'p') {
                        $txt = $this->extractParagraphText($cellChild, $resolveImageToken, $stats);
                        if ($txt !== '') {
                            $cellParts[] = $txt;
                        }
                    }
                }
                $cells[] = implode(' ', $cellParts);
            }
            $joined = trim(implode(' | ', array_filter($cells, fn ($c) => $c !== '')));
            if ($joined !== '') {
                $lines[] = $joined;
            }
        }

        return $lines;
    }

    /**
     * Konversi rekursif node Office Math Markup Language (OMML) dari Microsoft Word Equation ke sintaks LaTeX KaTeX.
     */
    protected function convertOmmlNode(DOMNode $node): string
    {
        if (! $node instanceof DOMElement) {
            return '';
        }

        $local = $node->localName;

        if ($local === 'r') {
            $out = '';
            foreach ($node->childNodes as $c) {
                if ($c instanceof DOMElement && $c->localName === 't') {
                    $out .= $this->normalizeMathSymbols($c->textContent);
                }
            }

            return $out;
        }

        if ($local === 'f') {
            $type = $this->findOmmlPrVal($node, 'fPr', 'type');
            $num = $this->convertOmmlChild($node, 'num');
            $den = $this->convertOmmlChild($node, 'den');

            return $type === 'noBar' ? "\\binom{{$num}}{{$den}}" : "\\frac{{$num}}{{$den}}";
        }

        if ($local === 'sSup') {
            return '{'.$this->convertOmmlChild($node, 'e').'}^{'.$this->convertOmmlChild($node, 'sup').'}';
        }

        if ($local === 'sSub') {
            return '{'.$this->convertOmmlChild($node, 'e').'}_{'.$this->convertOmmlChild($node, 'sub').'}';
        }

        if ($local === 'sSubSup') {
            return '{'.$this->convertOmmlChild($node, 'e').'}_{'.$this->convertOmmlChild($node, 'sub').'}^{'.$this->convertOmmlChild($node, 'sup').'}';
        }

        if ($local === 'sPre') {
            return '{}_{'.$this->convertOmmlChild($node, 'sub').'}^{'.$this->convertOmmlChild($node, 'sup').'}{'.$this->convertOmmlChild($node, 'e').'}';
        }

        if ($local === 'rad') {
            $deg = trim($this->convertOmmlChild($node, 'deg'));
            $e = $this->convertOmmlChild($node, 'e');

            return $deg !== '' ? "\\sqrt[{$deg}]{{$e}}" : "\\sqrt{{$e}}";
        }

        if ($local === 'nary') {
            $chr = $this->findOmmlPrVal($node, 'naryPr', 'chr') ?: '∫';
            $op = match ($chr) {
                '∑', 'Σ' => '\\sum',
                '∏', 'Π' => '\\prod',
                '∬' => '\\iint',
                '∭' => '\\iiint',
                '∮' => '\\oint',
                '⋃' => '\\bigcup',
                '⋂' => '\\bigcap',
                default => '\\int',
            };
            $sub = trim($this->convertOmmlChild($node, 'sub'));
            $sup = trim($this->convertOmmlChild($node, 'sup'));
            $e = $this->convertOmmlChild($node, 'e');

            return $op.($sub !== '' ? "_{{$sub}}" : '').($sup !== '' ? "^{{$sup}}" : '').' '.$e;
        }

        if ($local === 'd') {
            $beg = $this->findOmmlPrVal($node, 'dPr', 'begChr') ?: '(';
            $end = $this->findOmmlPrVal($node, 'dPr', 'endChr') ?: ')';
            $sep = $this->findOmmlPrVal($node, 'dPr', 'sepChr') ?: '|';
            $begTex = in_array($beg, ['{', '}'], true) ? '\\'.$beg : $beg;
            $endTex = in_array($end, ['{', '}'], true) ? '\\'.$end : $end;

            $parts = [];
            foreach ($node->childNodes as $c) {
                if ($c instanceof DOMElement && $c->localName === 'e') {
                    $parts[] = $this->convertOmmlContainer($c);
                }
            }

            return '\\left'.$begTex.' '.implode(" {$sep} ", $parts).' \\right'.$endTex;
        }

        if ($local === 'func') {
            $fn = trim($this->convertOmmlChild($node, 'fName'));
            $e = $this->convertOmmlChild($node, 'e');
            $known = ['sin', 'cos', 'tan', 'cot', 'sec', 'csc', 'log', 'ln', 'lim', 'max', 'min', 'exp'];
            $fnTex = in_array(strtolower($fn), $known, true) ? '\\'.strtolower($fn) : "\\operatorname{{$fn}}";

            return "{$fnTex} {$e}";
        }

        if ($local === 'limLow') {
            $e = trim($this->convertOmmlChild($node, 'e'));
            $lim = $this->convertOmmlChild($node, 'lim');
            if (strtolower($e) === 'lim') {
                return "\\lim_{{$lim}}";
            }

            return "\\underset{{$lim}}{{$e}}";
        }

        if ($local === 'limUpp') {
            return '\\overset{'.$this->convertOmmlChild($node, 'lim').'}{'.$this->convertOmmlChild($node, 'e').'}';
        }

        if ($local === 'bar') {
            $pos = $this->findOmmlPrVal($node, 'barPr', 'pos') ?: 'top';
            $e = $this->convertOmmlChild($node, 'e');

            return $pos === 'bot' ? "\\underline{{$e}}" : "\\overline{{$e}}";
        }

        if ($local === 'acc') {
            $chr = $this->findOmmlPrVal($node, 'accPr', 'chr');
            $e = $this->convertOmmlChild($node, 'e');

            return match ($chr) {
                '^', "\u{0302}" => "\\hat{{$e}}",
                '¯', "\u{0304}" => "\\bar{{$e}}",
                '˙', "\u{0307}" => "\\dot{{$e}}",
                default => "\\vec{{$e}}",
            };
        }

        if ($local === 'm') {
            $rows = [];
            foreach ($node->childNodes as $mr) {
                if ($mr instanceof DOMElement && $mr->localName === 'mr') {
                    $cols = [];
                    foreach ($mr->childNodes as $eNode) {
                        if ($eNode instanceof DOMElement && $eNode->localName === 'e') {
                            $cols[] = $this->convertOmmlContainer($eNode);
                        }
                    }
                    $rows[] = implode(' & ', $cols);
                }
            }

            return '\begin{matrix} '.implode(' \\\\ ', $rows).' \end{matrix}';
        }

        if ($local === 'eqArr') {
            $rows = [];
            foreach ($node->childNodes as $eNode) {
                if ($eNode instanceof DOMElement && $eNode->localName === 'e') {
                    $rows[] = $this->convertOmmlContainer($eNode);
                }
            }

            return '\begin{aligned} '.implode(' \\\\ ', $rows).' \end{aligned}';
        }

        return $this->convertOmmlContainer($node);
    }

    protected function convertOmmlContainer(DOMElement $node): string
    {
        $out = '';
        foreach ($node->childNodes as $child) {
            if ($child instanceof DOMElement) {
                $local = $child->localName;
                if (str_ends_with($local, 'Pr')) {
                    continue;
                }
                $out .= $this->convertOmmlNode($child);
            }
        }

        return $out;
    }

    protected function convertOmmlChild(DOMElement $parent, string $childLocalName): string
    {
        foreach ($parent->childNodes as $child) {
            if ($child instanceof DOMElement && $child->localName === $childLocalName) {
                return $this->convertOmmlContainer($child);
            }
        }

        return '';
    }

    protected function findOmmlPrVal(DOMElement $parent, string $prName, string $tagName): string
    {
        foreach ($parent->childNodes as $child) {
            if ($child instanceof DOMElement && $child->localName === $prName) {
                foreach ($child->childNodes as $item) {
                    if ($item instanceof DOMElement && $item->localName === $tagName) {
                        return $item->getAttributeNS(self::M_NS, 'val') ?: $item->getAttribute('m:val');
                    }
                }
            }
        }

        return '';
    }

    protected function normalizeMathSymbols(string $text): string
    {
        return strtr($text, [
            '×' => ' \times ',
            '⋅' => ' \cdot ',
            '÷' => ' \div ',
            '≤' => ' \le ',
            '≥' => ' \ge ',
            '≠' => ' \ne ',
            '≈' => ' \approx ',
            '±' => ' \pm ',
            '∞' => ' \infty ',
            '→' => ' \to ',
            '⇒' => ' \Rightarrow ',
            '↔' => ' \leftrightarrow ',
            '°' => '^\circ',
            'α' => ' \alpha ',
            'β' => ' \beta ',
            'γ' => ' \gamma ',
            'θ' => ' \theta ',
            'λ' => ' \lambda ',
            'μ' => ' \mu ',
            'π' => ' \pi ',
            'σ' => ' \sigma ',
            'Δ' => ' \Delta ',
            'Ω' => ' \Omega ',
        ]);
    }

    /**
     * Urai file relasi `word/_rels/document.xml.rels` untuk memetakan ID relasi ke file media.
     *
     * @return array<string, string>
     */
    protected function parseRelationships(string $relsXml): array
    {
        if (trim($relsXml) === '') {
            return [];
        }

        $dom = new DOMDocument('1.0', 'UTF-8');
        $prev = libxml_use_internal_errors(true);
        $ok = $dom->loadXML($relsXml);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        if (! $ok) {
            return [];
        }

        $map = [];
        foreach ($dom->getElementsByTagName('Relationship') as $rel) {
            if (! $rel instanceof DOMElement) {
                continue;
            }
            $id = $rel->getAttribute('Id');
            $target = str_replace('\\', '/', $rel->getAttribute('Target'));
            if ($id === '' || $target === '') {
                continue;
            }
            if (str_starts_with($target, '/')) {
                $resolved = ltrim($target, '/');
            } else {
                $resolved = 'word/'.ltrim($target, './');
                while (str_contains($resolved, '../')) {
                    $resolved = preg_replace('/[^\/]+\/\.\.\//', '', $resolved, 1) ?? $resolved;
                }
            }
            $map[$id] = $resolved;
        }

        return $map;
    }

    /**
     * Urai format daftar otomatis Word (word/numbering.xml) agar daftar A. B. C. D. atau 1. 2. 3. tetap terbaca.
     *
     * @return array<string, array<int, string>>
     */
    protected function parseNumberingFormats(string $numberingXml): array
    {
        if (trim($numberingXml) === '') {
            return [];
        }

        $dom = new DOMDocument('1.0', 'UTF-8');
        $prev = libxml_use_internal_errors(true);
        $ok = $dom->loadXML($numberingXml);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);
        if (! $ok) {
            return [];
        }

        $abstractMap = [];
        foreach ($dom->getElementsByTagName('abstractNum') as $abs) {
            if (! $abs instanceof DOMElement) {
                continue;
            }
            $absId = $abs->getAttributeNS(self::W_NS, 'abstractNumId') ?: $abs->getAttribute('w:abstractNumId');
            foreach ($abs->getElementsByTagName('lvl') as $lvl) {
                if (! $lvl instanceof DOMElement) {
                    continue;
                }
                $ilvl = (int) ($lvl->getAttributeNS(self::W_NS, 'ilvl') ?: $lvl->getAttribute('w:ilvl'));
                foreach ($lvl->getElementsByTagName('numFmt') as $fmt) {
                    if ($fmt instanceof DOMElement) {
                        $val = $fmt->getAttributeNS(self::W_NS, 'val') ?: $fmt->getAttribute('w:val');
                        if ($absId !== '' && $val !== '') {
                            $abstractMap[$absId][$ilvl] = $val;
                        }
                    }
                }
            }
        }

        $numMap = [];
        foreach ($dom->getElementsByTagName('num') as $num) {
            if (! $num instanceof DOMElement) {
                continue;
            }
            $numId = $num->getAttributeNS(self::W_NS, 'numId') ?: $num->getAttribute('w:numId');
            foreach ($num->getElementsByTagName('abstractNumId') as $absRef) {
                if ($absRef instanceof DOMElement) {
                    $absId = $absRef->getAttributeNS(self::W_NS, 'val') ?: $absRef->getAttribute('w:val');
                    if ($numId !== '' && isset($abstractMap[$absId])) {
                        $numMap[$numId] = $abstractMap[$absId];
                    }
                }
            }
        }

        return $numMap;
    }

    /**
     * Sisipkan awalan huruf/nomor otomatis Word (<w:numPr>) jika paragraf memakai daftar otomatis.
     *
     * @param  array<string, array<int, string>>  $numberingFormats
     * @param  array<string, int>  $numCounters
     */
    protected function applyWordAutoNumbering(DOMElement $p, string $line, array $numberingFormats, array &$numCounters): string
    {
        if ($line === '' || preg_match('/^(?:[A-Ea-e][\.\)]|\d+[\.\)]|S\d+[\.\)]|===|TIPE:|STIMULUS:|PERTANYAAN:|KUNCI:|JAWABAN_GURU:|PEMBAHASAN:)/iu', $line)) {
            return $line;
        }

        $numId = '';
        $ilvl = 0;
        foreach ($p->childNodes as $child) {
            if ($child instanceof DOMElement && $child->localName === 'pPr') {
                foreach ($child->childNodes as $pPrChild) {
                    if ($pPrChild instanceof DOMElement && $pPrChild->localName === 'numPr') {
                        foreach ($pPrChild->childNodes as $nChild) {
                            if (! $nChild instanceof DOMElement) {
                                continue;
                            }
                            if ($nChild->localName === 'numId') {
                                $numId = $nChild->getAttributeNS(self::W_NS, 'val') ?: $nChild->getAttribute('w:val');
                            } elseif ($nChild->localName === 'ilvl') {
                                $ilvl = (int) ($nChild->getAttributeNS(self::W_NS, 'val') ?: $nChild->getAttribute('w:val'));
                            }
                        }
                    }
                }
            }
        }

        if ($numId === '' || ! isset($numberingFormats[$numId][$ilvl])) {
            return $line;
        }

        $fmt = $numberingFormats[$numId][$ilvl];
        $counterKey = "{$numId}:{$ilvl}";
        $numCounters[$counterKey] = ($numCounters[$counterKey] ?? 0) + 1;
        $seq = $numCounters[$counterKey];

        if ($fmt === 'upperLetter' || $fmt === 'lowerLetter') {
            if ($seq >= 1 && $seq <= 5) {
                return chr(64 + $seq).'. '.$line;
            }
        } elseif ($fmt === 'decimal') {
            return $seq.'. '.$line;
        }

        return $line;
    }

    protected function normalizeQuestionType(string $raw): string
    {
        $clean = strtoupper(trim($raw));
        $clean = str_replace(['-', ' '], '_', $clean);

        return match (true) {
            in_array($clean, ['PG', 'PILIHAN_GANDA', 'MULTIPLE_CHOICE', 'MC'], true) => 'multiple_choice',
            in_array($clean, ['PGK', 'PILIHAN_GANDA_KOMPLEKS', 'KOMPLEKS', 'COMPLEX_MULTIPLE_CHOICE'], true) => 'complex_multiple_choice',
            in_array($clean, ['BS', 'BENAR_SALAH', 'TRUE_FALSE', 'KATEGORI'], true) => 'true_false',
            in_array($clean, ['MENJODOHKAN', 'MATCHING', 'JODOH', 'PASANGAN'], true) => 'matching',
            in_array($clean, ['ISIAN', 'ISIAN_SINGKAT', 'SHORT_ANSWER', 'JAWABAN_SINGKAT'], true) => 'short_answer',
            in_array($clean, ['ESAI', 'ESSAY', 'URAIAN'], true) => 'essay',
            default => 'multiple_choice',
        };
    }

    protected function detectImageExtension(string $binary): ?string
    {
        if (str_starts_with($binary, "\x89PNG\r\n\x1a\n")) {
            return 'png';
        }
        if (str_starts_with($binary, "\xFF\xD8\xFF")) {
            return 'jpg';
        }
        if (str_starts_with($binary, 'GIF8')) {
            return 'gif';
        }
        if (strlen($binary) >= 12 && substr($binary, 0, 4) === 'RIFF' && substr($binary, 8, 4) === 'WEBP') {
            return 'webp';
        }

        return null;
    }

    protected function makeWordParagraphXml(string $text, bool $bold = false, string $color = '1E293B', int $sizeHalfPt = 22, bool $rtl = false): string
    {
        $escaped = htmlspecialchars($text, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $boldXml = $bold ? '<w:b/>' : '';
        $rtlXml = $rtl ? '<w:rtl/>' : '';
        $rPr = "<w:rPr><w:rFonts w:ascii=\"Calibri\" w:hAnsi=\"Calibri\" w:cs=\"Amiri\"/>{$boldXml}{$rtlXml}<w:color w:val=\"{$color}\"/><w:sz w:val=\"{$sizeHalfPt}\"/><w:szCs w:val=\"".($sizeHalfPt + 4).'"/></w:rPr>';
        $pPr = $rtl ? '<w:pPr><w:bidi/></w:pPr>' : '';

        return "<w:p>{$pPr}<w:r>{$rPr}<w:t xml:space=\"preserve\">{$escaped}</w:t></w:r></w:p>";
    }

    protected function createSampleDiagramPng(): string
    {
        if (function_exists('imagecreatetruecolor')) {
            $img = imagecreatetruecolor(440, 220);
            $white = imagecolorallocate($img, 248, 250, 252);
            $navy = imagecolorallocate($img, 29, 79, 145);
            $slate = imagecolorallocate($img, 100, 116, 139);
            $emerald = imagecolorallocate($img, 16, 185, 129);
            imagefill($img, 0, 0, $white);
            imagerectangle($img, 4, 4, 435, 215, $navy);
            imageline($img, 50, 180, 390, 180, $slate);
            imageline($img, 50, 35, 50, 180, $slate);
            imageline($img, 50, 180, 360, 55, $emerald);
            imagestring($img, 4, 65, 18, 'GRAFIK KECEPATAN BENDA (v vs t)', $navy);
            imagestring($img, 3, 210, 120, 'v = 5 m/s | m = 4 kg', $emerald);
            ob_start();
            imagepng($img);
            $png = (string) ob_get_clean();
            imagedestroy($img);
            if ($png !== '') {
                return $png;
            }
        }

        // Minimal fallback 1x1 PNG
        return (string) base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
    }
}
