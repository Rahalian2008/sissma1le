<?php

namespace App\Services;

use App\Models\CourseClass;
use App\Models\KurnasCocurricularProject;
use App\Models\KurnasCocurricularScore;
use App\Models\KurnasCourseScore;
use App\Models\KurnasLearningGoal;
use App\Models\KurnasSetting;
use App\Models\SchoolClass;
use App\Models\SchoolIdentity;
use App\Models\Student;
use App\Models\Subject;
use App\Support\PurePhpZip;
use DOMDocument;
use DOMElement;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class KurnasScoreExcelService
{
    /**
     * Hasilkan binary file Excel (.xlsx) resmi yang siap pakai untuk halaman Nilai Guru.
     */
    public function generateScoreTemplateXlsx(
        CourseClass $courseClass,
        KurnasSetting $setting,
        Collection $students,
        Collection $learningGoals,
        Collection $existingScores
    ): string {
        $courseClass->loadMissing(['subject', 'schoolClass', 'teacher', 'academicYear']);

        $subjectName = (string) ($courseClass->subject->name ?? 'Mata Pelajaran');
        $className = (string) ($courseClass->schoolClass->name ?? 'Kelas');
        $teacherName = (string) ($courseClass->teacher->name ?? '-');
        $academicYearName = (string) ($courseClass->academicYear->name ?? $setting->academicYear?->name ?? '2025/2026');
        $semesterLabel = (string) $setting->semester === '2' ? '2 (Genap)' : '1 (Ganjil)';
        $kktp = (float) ($courseClass->kktp ?? $courseClass->subject->kkm ?? 75);
        $modeLabel = 'NILAI AKHIR RAPOR';

        $sharedStrings = [];
        $sharedStringIndex = [];

        $addString = function (string $value) use (&$sharedStrings, &$sharedStringIndex): int {
            $clean = $this->sanitizeXmlText($value);
            if (! array_key_exists($clean, $sharedStringIndex)) {
                $sharedStringIndex[$clean] = count($sharedStrings);
                $sharedStrings[] = $clean;
            }

            return $sharedStringIndex[$clean];
        };

        // Bangun baris Sheet 1 ("Nilai Guru")
        $sheet1Rows = [];

        // Row 1: Title Banner
        $sheet1Rows[1] = [
            ['col' => 1, 'style' => 1, 'type' => 's', 'val' => $addString("FORMAT IMPORT {$modeLabel} - RAPOR KURNAS (e-RAPOR SMA)")],
            ['col' => 2, 'style' => 1, 'type' => 'empty'],
            ['col' => 3, 'style' => 1, 'type' => 'empty'],
            ['col' => 4, 'style' => 1, 'type' => 'empty'],
            ['col' => 5, 'style' => 1, 'type' => 'empty'],
            ['col' => 6, 'style' => 1, 'type' => 'empty'],
        ];

        // Row 2: Metadata Baris 1
        $sheet1Rows[2] = [
            ['col' => 1, 'style' => 2, 'type' => 's', 'val' => $addString('Mata Pelajaran')],
            ['col' => 2, 'style' => 2, 'type' => 'empty'],
            ['col' => 3, 'style' => 3, 'type' => 's', 'val' => $addString(': '.$subjectName)],
            ['col' => 4, 'style' => 3, 'type' => 'empty'],
            ['col' => 5, 'style' => 2, 'type' => 's', 'val' => $addString('Kelas / Rombel')],
            ['col' => 6, 'style' => 3, 'type' => 's', 'val' => $addString(': '.$className)],
        ];

        // Row 3: Metadata Baris 2
        $sheet1Rows[3] = [
            ['col' => 1, 'style' => 2, 'type' => 's', 'val' => $addString('Guru Pengampu')],
            ['col' => 2, 'style' => 2, 'type' => 'empty'],
            ['col' => 3, 'style' => 3, 'type' => 's', 'val' => $addString(': '.$teacherName)],
            ['col' => 4, 'style' => 3, 'type' => 'empty'],
            ['col' => 5, 'style' => 2, 'type' => 's', 'val' => $addString('Tahun / Semester')],
            ['col' => 6, 'style' => 3, 'type' => 's', 'val' => $addString(": {$academicYearName} - Smt {$semesterLabel} (KKTP: {$kktp})")],
        ];

        // Row 4: Petunjuk Pengisian
        $sheet1Rows[4] = [
            ['col' => 1, 'style' => 4, 'type' => 's', 'val' => $addString('Petunjuk: Isi kolom NILAI_AKHIR_RAPOR (angka 0-100). DESKRIPSI_CAPAIAN boleh dikosongkan agar otomatis dilengkapi dari TP. Anda juga dapat langsung mengunggah file Excel yang sudah jadi.')],
            ['col' => 2, 'style' => 4, 'type' => 'empty'],
            ['col' => 3, 'style' => 4, 'type' => 'empty'],
            ['col' => 4, 'style' => 4, 'type' => 'empty'],
            ['col' => 5, 'style' => 4, 'type' => 'empty'],
            ['col' => 6, 'style' => 4, 'type' => 'empty'],
        ];

        // Row 6: Table Header
        $sheet1Rows[6] = [
            ['col' => 1, 'style' => 5, 'type' => 's', 'val' => $addString('NO')],
            ['col' => 2, 'style' => 5, 'type' => 's', 'val' => $addString('ID_SISWA')],
            ['col' => 3, 'style' => 5, 'type' => 's', 'val' => $addString('NISN')],
            ['col' => 4, 'style' => 5, 'type' => 's', 'val' => $addString('NAMA_SISWA')],
            ['col' => 5, 'style' => 5, 'type' => 's', 'val' => $addString('NILAI_AKHIR_RAPOR')],
            ['col' => 6, 'style' => 5, 'type' => 's', 'val' => $addString('DESKRIPSI_CAPAIAN')],
        ];

        // Row 7+: Data Siswa
        $rowIndex = 7;
        $no = 1;
        foreach ($students as $student) {
            $scoreRow = $existingScores->get($student->id);
            $isZebra = ($no % 2 === 0);
            $textCenterStyle = $isZebra ? 10 : 7;
            $textLeftStyle = $isZebra ? 9 : 6;
            $numStyle = $isZebra ? 11 : 8;

            $nisnText = (string) ($student->nisn ?: $student->nis ?: '');
            $scoreVal = $scoreRow?->score !== null ? (float) $scoreRow->score : null;
            $descVal = (string) ($scoreRow?->full_description ?? '');

            $rowCells = [
                ['col' => 1, 'style' => $textCenterStyle, 'type' => 'n', 'val' => $no],
                ['col' => 2, 'style' => $textCenterStyle, 'type' => 's', 'val' => $addString((string) $student->id)],
                ['col' => 3, 'style' => $textCenterStyle, 'type' => 's', 'val' => $addString($nisnText)],
                ['col' => 4, 'style' => $textLeftStyle, 'type' => 's', 'val' => $addString((string) $student->name)],
                $scoreVal !== null
                    ? ['col' => 5, 'style' => $numStyle, 'type' => 'n', 'val' => $scoreVal]
                    : ['col' => 5, 'style' => $numStyle, 'type' => 'empty'],
                $descVal !== ''
                    ? ['col' => 6, 'style' => $textLeftStyle, 'type' => 's', 'val' => $addString($descVal)]
                    : ['col' => 6, 'style' => $textLeftStyle, 'type' => 'empty'],
            ];

            $sheet1Rows[$rowIndex] = $rowCells;
            $rowIndex++;
            $no++;
        }

        // Bangun Sheet 2 ("Referensi TP")
        $sheet2Rows = [];
        $sheet2Rows[1] = [
            ['col' => 1, 'style' => 1, 'type' => 's', 'val' => $addString("REFERENSI TUJUAN PEMBELAJARAN (TP) - {$subjectName} ({$className})")],
            ['col' => 2, 'style' => 1, 'type' => 'empty'],
            ['col' => 3, 'style' => 1, 'type' => 'empty'],
            ['col' => 4, 'style' => 1, 'type' => 'empty'],
        ];
        $sheet2Rows[2] = [
            ['col' => 1, 'style' => 5, 'type' => 's', 'val' => $addString('KODE_TP')],
            ['col' => 2, 'style' => 5, 'type' => 's', 'val' => $addString('FASE')],
            ['col' => 3, 'style' => 5, 'type' => 's', 'val' => $addString('SEMESTER')],
            ['col' => 4, 'style' => 5, 'type' => 's', 'val' => $addString('DESKRIPSI_TUJUAN_PEMBELAJARAN')],
        ];
        $tpRowIdx = 3;
        if ($learningGoals->isEmpty()) {
            $sheet2Rows[3] = [
                ['col' => 1, 'style' => 7, 'type' => 's', 'val' => $addString('-')],
                ['col' => 2, 'style' => 7, 'type' => 's', 'val' => $addString('-')],
                ['col' => 3, 'style' => 7, 'type' => 's', 'val' => $addString((string) $setting->semester)],
                ['col' => 4, 'style' => 6, 'type' => 's', 'val' => $addString('Belum ada TP terdaftar pada semester ini.')],
            ];
        } else {
            foreach ($learningGoals as $goal) {
                $sheet2Rows[$tpRowIdx] = [
                    ['col' => 1, 'style' => 7, 'type' => 's', 'val' => $addString((string) $goal->code)],
                    ['col' => 2, 'style' => 7, 'type' => 's', 'val' => $addString((string) $goal->fase)],
                    ['col' => 3, 'style' => 7, 'type' => 's', 'val' => $addString((string) $goal->semester)],
                    ['col' => 4, 'style' => 6, 'type' => 's', 'val' => $addString((string) $goal->description)],
                ];
                $tpRowIdx++;
            }
        }

        return PurePhpZip::buildBinary([
            '[Content_Types].xml' => $this->buildContentTypesXml(),
            '_rels/.rels' => $this->buildRootRelsXml(),
            'xl/workbook.xml' => $this->buildWorkbookXml(),
            'xl/_rels/workbook.xml.rels' => $this->buildWorkbookRelsXml(),
            'xl/styles.xml' => $this->buildStylesXml(),
            'xl/sharedStrings.xml' => $this->buildSharedStringsXml($sharedStrings),
            'xl/worksheets/sheet1.xml' => $this->buildWorksheetXml(
                $sheet1Rows,
                [6, 11, 16, 34, 22, 60],
                ['A1:F1', 'A2:B2', 'C2:D2', 'A3:B3', 'C3:D3', 'A4:F4'],
                [1 => 28, 2 => 20, 3 => 20, 4 => 34, 6 => 24],
                true
            ),
            'xl/worksheets/sheet2.xml' => $this->buildWorksheetXml(
                $sheet2Rows,
                [14, 10, 12, 72],
                ['A1:D1'],
                [1 => 26, 2 => 22],
                false
            ),
        ]);
    }

    /**
     * Impor file Excel (.xlsx / .xls) nilai guru ke courseClass aktif.
     *
     * @return array{
     *   imported: int,
     *   updated_rapor: int,
     *   auto_described: int,
     *   skipped_unmatched: int,
     *   warnings: array<int, string>
     * }
     */
    public function importScoresFromFile(
        UploadedFile|string $file,
        CourseClass $courseClass,
        KurnasSetting $setting,
        bool $autoGenerateDescription = true
    ): array {
        $path = $file instanceof UploadedFile ? $file->getRealPath() : $file;
        $originalName = $file instanceof UploadedFile ? $file->getClientOriginalName() : basename($file);

        if (! $path || ! is_file($path)) {
            throw new RuntimeException('Berkas Excel yang diunggah tidak dapat ditemukan.');
        }

        $sheets = $this->parseSpreadsheetSheets($path, $originalName);
        if (empty($sheets)) {
            throw new RuntimeException('File Excel kosong atau tidak memiliki lembar kerja yang dapat dibaca.');
        }

        $parsedTable = $this->detectBestScoreTable($sheets);
        if ($parsedTable === null) {
            throw new RuntimeException('Kolom siswa dan nilai tidak ditemukan pada file Excel. Pastikan terdapat kolom Nama Siswa / NISN / ID_SISWA beserta kolom Nilai (misal: NILAI_AKHIR_RAPOR, Nilai Akhir, Nilai, atau Skor).');
        }

        $students = Student::where('class_id', $courseClass->class_id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        if ($students->isEmpty()) {
            throw new RuntimeException('Tidak ada siswa aktif yang terdaftar pada kelas rombel ini.');
        }

        $courseClass->loadMissing(['subject', 'schoolClass']);
        $grade = $courseClass->schoolClass->grade ?? 'X';
        $fase = ($grade === 'X') ? 'E' : 'F';
        $kktp = (float) ($courseClass->kktp ?? $courseClass->subject->kkm ?? 75);

        $learningGoals = KurnasLearningGoal::where('subject_id', $courseClass->subject_id)
            ->where('fase', $fase)
            ->where('semester', $setting->semester)
            ->orderBy('code')
            ->get();

        $studentLookup = $this->buildStudentLookup($students);
        $existingScores = KurnasCourseScore::where('course_class_id', $courseClass->id)
            ->where('semester', $setting->semester)
            ->get()
            ->keyBy('student_id');

        $tpByCode = $learningGoals->keyBy(fn (KurnasLearningGoal $tp): string => $this->normalizeIdentifier($tp->code));

        $colMap = $parsedTable['columns'];
        $rows = $parsedTable['rows'];

        $imported = 0;
        $updatedRapor = 0;
        $autoDescribed = 0;
        $skippedUnmatched = 0;
        $warnings = [];
        $matchedRecords = [];

        foreach ($rows as $offset => $row) {
            $excelRowNum = $parsedTable['headerRowIndex'] + 2 + $offset;

            $nonEmpty = array_filter($row, fn ($cell): bool => trim((string) $cell) !== '');
            if (empty($nonEmpty)) {
                continue;
            }

            $student = $this->matchStudentFromRow($row, $colMap, $studentLookup);
            if (! $student) {
                $candidateName = trim((string) ($colMap['nama'] !== null ? ($row[$colMap['nama']] ?? '') : ''));
                $candidateNisn = trim((string) ($colMap['nisn'] !== null ? ($row[$colMap['nisn']] ?? '') : ''));
                $hasNumericScore = $this->rowHasAnyNumericScore($row, $colMap);

                // Baris footer seperti "Mengetahui / Kepala Sekolah" diabaikan diam-diam; baris bertanda siswa dicatat.
                if ($hasNumericScore && ($candidateName !== '' || $candidateNisn !== '')) {
                    $skippedUnmatched++;
                    $label = $candidateName !== '' ? $candidateName : $candidateNisn;
                    if (count($warnings) < 5) {
                        $warnings[] = "Baris {$excelRowNum} ({$label}) tidak cocok dengan siswa di kelas {$courseClass->schoolClass?->name}.";
                    }
                }

                continue;
            }

            $rawFinal = $colMap['nilai_akhir'] !== null ? ($row[$colMap['nilai_akhir']] ?? '') : '';
            $rawGeneric = $colMap['nilai_umum'] !== null ? ($row[$colMap['nilai_umum']] ?? '') : '';

            $finalScore = $this->parseScoreValue($rawFinal);
            $genericScore = $this->parseScoreValue($rawGeneric);

            // Deteksi error angka diluar 0..100
            foreach ([$rawFinal => $finalScore, $rawGeneric => $genericScore] as $rawCheck => $parsedCheck) {
                if ($parsedCheck === false) {
                    if (count($warnings) < 5) {
                        $warnings[] = "Baris {$excelRowNum} ({$student->name}): Nilai '{$rawCheck}' harus antara 0 sampai 100.";
                    }
                }
            }

            if ($finalScore === false) {
                $finalScore = null;
            }
            if ($genericScore === false) {
                $genericScore = null;
            }

            if ($finalScore === null && $genericScore !== null) {
                $finalScore = $genericScore;
            }

            $rawDesc = $colMap['deskripsi'] !== null ? trim((string) ($row[$colMap['deskripsi']] ?? '')) : '';
            $descVal = ($rawDesc === '-' || strtolower($rawDesc) === 'n/a') ? '' : $rawDesc;

            $rawOptCodes = $colMap['tp_optimal'] !== null ? trim((string) ($row[$colMap['tp_optimal']] ?? '')) : '';
            $rawImpCodes = $colMap['tp_perlu_peningkatan'] !== null ? trim((string) ($row[$colMap['tp_perlu_peningkatan']] ?? '')) : '';

            // Jika baris siswa belum punya nilai & deskripsi sama sekali, lewati tanpa error
            if ($finalScore === null && $descVal === '' && $rawOptCodes === '' && $rawImpCodes === '') {
                continue;
            }

            $matchedRecords[] = [
                'student' => $student,
                'final_score' => $finalScore,
                'description' => $descVal,
                'opt_codes' => $rawOptCodes,
                'imp_codes' => $rawImpCodes,
            ];
        }

        if (empty($matchedRecords)) {
            $detail = ! empty($warnings) ? ' Detail: '.implode(' ', $warnings) : '';
            throw new RuntimeException('Tidak ada data nilai valid (angka 0-100) yang cocok dengan siswa kelas ini dalam file Excel tersebut.'.$detail);
        }

        DB::transaction(function () use (
            $matchedRecords,
            $existingScores,
            $courseClass,
            $setting,
            $learningGoals,
            $tpByCode,
            $kktp,
            $autoGenerateDescription,
            &$imported,
            &$updatedRapor,
            &$autoDescribed
        ) {
            foreach ($matchedRecords as $item) {
                /** @var Student $student */
                $student = $item['student'];
                /** @var KurnasCourseScore|null $existing */
                $existing = $existingScores->get($student->id);

                $finalScore = $item['final_score'];
                $descVal = $item['description'];

                $optimalIds = $existing?->optimal_tp_ids ?? [];
                $improvementIds = $existing?->improvement_tp_ids ?? [];
                $optimalDesc = $existing?->optimal_description;
                $improvementDesc = $existing?->improvement_description;

                if ($item['opt_codes'] !== '' || $item['imp_codes'] !== '') {
                    [$resolvedOptIds, $resolvedOptDesc] = $this->resolveTpCodes($item['opt_codes'], $tpByCode, 'optimal');
                    [$resolvedImpIds, $resolvedImpDesc] = $this->resolveTpCodes($item['imp_codes'], $tpByCode, 'improvement');
                    if (! empty($resolvedOptIds)) {
                        $optimalIds = $resolvedOptIds;
                        $optimalDesc = $resolvedOptDesc;
                    }
                    if (! empty($resolvedImpIds)) {
                        $improvementIds = $resolvedImpIds;
                        $improvementDesc = $resolvedImpDesc;
                    }
                    if ($descVal === '') {
                        $descVal = trim(implode(' ', array_filter([$optimalDesc, $improvementDesc])));
                    }
                } elseif ($descVal === '' && $autoGenerateDescription && $finalScore !== null && $learningGoals->isNotEmpty()) {
                    $existingDesc = trim((string) ($existing?->full_description ?? ''));
                    $hasExistingTp = ! empty($optimalIds) || ! empty($improvementIds);

                    if ($existingDesc === '' && ! $hasExistingTp) {
                        [$optimalIds, $improvementIds, $optimalDesc, $improvementDesc, $generatedDesc] = $this->autoBuildTpDescription(
                            $finalScore,
                            $kktp,
                            $learningGoals
                        );
                        $descVal = $generatedDesc;
                        if ($descVal !== '') {
                            $autoDescribed++;
                        }
                    }
                }

                $persistedScore = $finalScore !== null
                    ? $finalScore
                    : ($existing ? (float) $existing->score : 0.0);

                $persistedFullDesc = $descVal !== ''
                    ? $descVal
                    : ($existing?->full_description ?? '');

                KurnasCourseScore::updateOrCreate(
                    [
                        'course_class_id' => $courseClass->id,
                        'student_id' => $student->id,
                        'semester' => $setting->semester,
                    ],
                    [
                        'academic_year_id' => $setting->academic_year_id,
                        'score' => $persistedScore,
                        'optimal_tp_ids' => $optimalIds,
                        'improvement_tp_ids' => $improvementIds,
                        'optimal_description' => $optimalDesc,
                        'improvement_description' => $improvementDesc,
                        'full_description' => $persistedFullDesc,
                    ]
                );

                $imported++;
                if ($finalScore !== null) {
                    $updatedRapor++;
                }
            }
        });

        return [
            'imported' => $imported,
            'updated_rapor' => $updatedRapor,
            'auto_described' => $autoDescribed,
            'skipped_unmatched' => $skippedUnmatched,
            'warnings' => $warnings,
        ];
    }

    /**
     * Baca seluruh lembar kerja dari file .xlsx, .xls (XML / HTML / BIFF8), atau .csv/.tsv.
     *
     * @return array<int, array<int, array<int, string>>>
     */
    public function parseSpreadsheetSheets(string $filePath, string $originalFilename = ''): array
    {
        $handle = @fopen($filePath, 'rb');
        if (! $handle) {
            throw new RuntimeException('File tidak dapat dibuka.');
        }
        $magic = fread($handle, 16);
        fclose($handle);

        $magic = $magic === false ? '' : $magic;

        // 1. OOXML (.xlsx)
        if (str_starts_with($magic, "PK\x03\x04") || str_starts_with($magic, "PK\x05\x06")) {
            return $this->parseXlsxSheets($filePath);
        }

        // 2. Binary Excel 97-2003 (.xls OLE2 Compound Document)
        if (str_starts_with($magic, "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1")) {
            return $this->parseBinaryBiff8XlsSheets($filePath);
        }

        $content = file_get_contents($filePath);
        if ($content === false || trim($content) === '') {
            return [];
        }

        $trimmed = ltrim($content, "\xEF\xBB\xBF \t\r\n");
        $headLower = strtolower(substr($trimmed, 0, 1024));

        // 3. Excel 2003 XML Spreadsheet (.xls / .xml)
        if (str_contains($headLower, '<workbook') || str_contains($headLower, 'schemas-microsoft-com:office:spreadsheet')) {
            return $this->parseSpreadsheetMlSheets($trimmed);
        }

        // 4. HTML Table Excel Export (.xls — misal ekspor Buku Nilai LMS SIS-SMA1LE)
        if (str_contains($headLower, '<html') || str_contains($headLower, '<table') || str_contains($headLower, '<tr')) {
            return $this->parseHtmlTableSheets($content);
        }

        // 5. Fallback Delimited Text (.csv / .tsv) bila file teks/CSV masih diunggah
        $ext = strtolower(pathinfo($originalFilename ?: $filePath, PATHINFO_EXTENSION));
        if (in_array($ext, ['csv', 'txt', 'tsv', ''], true) || mb_check_encoding($trimmed, 'UTF-8')) {
            $rows = $this->parseDelimitedRows($trimmed);

            return empty($rows) ? [] : [$rows];
        }

        throw new RuntimeException('Format file Excel tidak dikenali. Gunakan file .xlsx atau .xls yang valid.');
    }

    /**
     * Ekstrak seluruh worksheet dari arsip OOXML .xlsx.
     *
     * @return array<int, array<int, array<int, string>>>
     */
    protected function parseXlsxSheets(string $filePath): array
    {
        $entries = PurePhpZip::readEntriesFromFile($filePath);
        $sharedStrings = $this->extractXlsxSharedStrings($entries);
        $sheetPaths = $this->resolveXlsxWorksheetPaths($entries);

        $sheets = [];
        foreach ($sheetPaths as $sheetPath) {
            $xmlRaw = $entries[$sheetPath] ?? null;
            if (! is_string($xmlRaw) || $xmlRaw === '') {
                continue;
            }
            $rows = $this->parseXlsxSheetXml($xmlRaw, $sharedStrings);
            if (! empty($rows)) {
                $sheets[] = $rows;
            }
        }

        return $sheets;
    }

    /**
     * @param  array<string, string>  $entries
     * @return array<int, string>
     */
    protected function extractXlsxSharedStrings(array $entries): array
    {
        $sharedXml = $entries['xl/sharedStrings.xml'] ?? null;
        if (! is_string($sharedXml) || $sharedXml === '') {
            return [];
        }

        $dom = new DOMDocument('1.0', 'UTF-8');
        $prev = libxml_use_internal_errors(true);
        $loaded = $dom->loadXML($sharedXml, LIBXML_NONET | LIBXML_NOCDATA);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        if (! $loaded) {
            return [];
        }

        $strings = [];
        foreach ($dom->getElementsByTagName('*') as $si) {
            if (! $si instanceof DOMElement || $si->localName !== 'si') {
                continue;
            }
            $text = '';
            foreach ($si->getElementsByTagName('*') as $tNode) {
                if ($tNode->localName === 't') {
                    $text .= $tNode->textContent;
                }
            }
            $strings[] = $text;
        }

        return $strings;
    }

    /**
     * Urutkan path worksheet berdasarkan workbook.xml & workbook.xml.rels.
     *
     * @return array<int, string>
     */
    /**
     * Urutkan path worksheet berdasarkan workbook.xml & workbook.xml.rels.
     *
     * @param  array<string, string>  $entries
     * @return array<int, string>
     */
    protected function resolveXlsxWorksheetPaths(array $entries): array
    {
        $paths = [];
        $workbookXml = $entries['xl/workbook.xml'] ?? null;
        $relsXml = $entries['xl/_rels/workbook.xml.rels'] ?? null;

        if (is_string($workbookXml) && is_string($relsXml)) {
            $wbDom = new DOMDocument('1.0', 'UTF-8');
            $relsDom = new DOMDocument('1.0', 'UTF-8');
            $prev = libxml_use_internal_errors(true);
            $wbLoaded = $wbDom->loadXML($workbookXml, LIBXML_NONET);
            $relsLoaded = $relsDom->loadXML($relsXml, LIBXML_NONET);
            libxml_clear_errors();
            libxml_use_internal_errors($prev);

            if ($wbLoaded && $relsLoaded) {
                $relMap = [];
                foreach ($relsDom->getElementsByTagName('*') as $rel) {
                    if ($rel->localName !== 'Relationship') {
                        continue;
                    }
                    $id = $rel->getAttribute('Id');
                    $target = ltrim($rel->getAttribute('Target'), '/');
                    if ($target !== '' && ! str_starts_with($target, 'xl/')) {
                        $target = 'xl/'.ltrim($target, '/');
                    }
                    if ($id !== '' && $target !== '') {
                        $relMap[$id] = $target;
                    }
                }

                foreach ($wbDom->getElementsByTagName('*') as $sheet) {
                    if ($sheet->localName !== 'sheet') {
                        continue;
                    }
                    $rId = $sheet->getAttributeNS('http://schemas.openxmlformats.org/officeDocument/2006/relationships', 'id')
                        ?: $sheet->getAttribute('r:id')
                        ?: $sheet->getAttribute('id');
                    if ($rId !== '' && isset($relMap[$rId])) {
                        $paths[] = $relMap[$rId];
                    }
                }
            }
        }

        if (empty($paths)) {
            foreach (array_keys($entries) as $name) {
                if (preg_match('#^xl/worksheets/sheet\d+\.xml$#i', $name)) {
                    $paths[] = $name;
                }
            }
            natsort($paths);
            $paths = array_values($paths);
        }

        return $paths;
    }

    /**
     * @param  array<int, string>  $sharedStrings
     * @return array<int, array<int, string>>
     */
    protected function parseXlsxSheetXml(string $sheetXml, array $sharedStrings): array
    {
        $dom = new DOMDocument('1.0', 'UTF-8');
        $prev = libxml_use_internal_errors(true);
        $loaded = $dom->loadXML($sheetXml, LIBXML_NONET | LIBXML_NOCDATA);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        if (! $loaded) {
            return [];
        }

        $rowsByNumber = [];
        $fallbackRowNum = 1;

        foreach ($dom->getElementsByTagName('*') as $row) {
            if ($row->localName !== 'row') {
                continue;
            }

            $rAttr = $row->getAttribute('r');
            $rowNum = $rAttr !== '' ? (int) $rAttr : $fallbackRowNum;
            $fallbackRowNum = $rowNum + 1;

            $rowCells = [];
            $nextColIdx = 0;

            foreach ($row->childNodes as $c) {
                if (! $c instanceof DOMElement || $c->localName !== 'c') {
                    continue;
                }

                $cellRef = $c->getAttribute('r');
                if ($cellRef !== '' && preg_match('/^([A-Z]+)\d+$/i', $cellRef, $m)) {
                    $colIdx = $this->colLettersToIndex(strtoupper($m[1]));
                } else {
                    $colIdx = $nextColIdx;
                }
                $nextColIdx = $colIdx + 1;

                $type = $c->getAttribute('t');
                $vText = null;
                $inlineText = '';

                foreach ($c->childNodes as $child) {
                    if (! $child instanceof DOMElement) {
                        continue;
                    }
                    if ($child->localName === 'v') {
                        $vText = $child->textContent;
                    } elseif ($child->localName === 'is') {
                        foreach ($child->getElementsByTagName('*') as $sub) {
                            if ($sub->localName === 't') {
                                $inlineText .= $sub->textContent;
                            }
                        }
                    }
                }

                $val = '';
                if ($type === 's' && $vText !== null) {
                    $val = $sharedStrings[(int) $vText] ?? '';
                } elseif ($type === 'inlineStr') {
                    $val = $inlineText;
                } elseif ($vText !== null) {
                    $val = $vText;
                }

                $rowCells[$colIdx] = trim($val);
            }

            if (! empty($rowCells)) {
                $maxCol = max(array_keys($rowCells));
                $denseRow = [];
                for ($col = 0; $col <= $maxCol; $col++) {
                    $denseRow[] = $rowCells[$col] ?? '';
                }
                $rowsByNumber[$rowNum] = $denseRow;
            }
        }

        if (empty($rowsByNumber)) {
            return [];
        }

        ksort($rowsByNumber);

        return array_values($rowsByNumber);
    }

    /**
     * Ekstrak worksheet dari Excel 2003 XML Spreadsheet (SpreadsheetML).
     *
     * @return array<int, array<int, array<int, string>>>
     */
    protected function parseSpreadsheetMlSheets(string $xmlContent): array
    {
        $dom = new DOMDocument('1.0', 'UTF-8');
        $prev = libxml_use_internal_errors(true);
        $loaded = $dom->loadXML($xmlContent, LIBXML_NONET | LIBXML_NOCDATA);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        if (! $loaded) {
            return [];
        }

        $ssNs = 'urn:schemas-microsoft-com:office:spreadsheet';
        $sheets = [];

        foreach ($dom->getElementsByTagName('*') as $ws) {
            if (! $ws instanceof DOMElement || $ws->localName !== 'Worksheet') {
                continue;
            }

            $rows = [];
            foreach ($ws->getElementsByTagName('*') as $r) {
                if (! $r instanceof DOMElement || $r->localName !== 'Row') {
                    continue;
                }

                $rowCells = [];
                $colIdx = 0;

                foreach ($r->childNodes as $cell) {
                    if (! $cell instanceof DOMElement || $cell->localName !== 'Cell') {
                        continue;
                    }

                    $idxAttr = $cell->getAttributeNS($ssNs, 'Index') ?: $cell->getAttribute('ss:Index') ?: $cell->getAttribute('Index');
                    if ($idxAttr !== '') {
                        $colIdx = max(0, ((int) $idxAttr) - 1);
                    }

                    $val = '';
                    foreach ($cell->childNodes as $sub) {
                        if ($sub instanceof DOMElement && $sub->localName === 'Data') {
                            $val = trim($sub->textContent);
                            break;
                        }
                    }

                    $rowCells[$colIdx] = $val;
                    $mergeAttr = $cell->getAttributeNS($ssNs, 'MergeAcross') ?: $cell->getAttribute('ss:MergeAcross') ?: $cell->getAttribute('MergeAcross');
                    $colIdx += 1 + max(0, (int) $mergeAttr);
                }

                if (! empty($rowCells)) {
                    $maxCol = max(array_keys($rowCells));
                    $denseRow = [];
                    for ($i = 0; $i <= $maxCol; $i++) {
                        $denseRow[] = $rowCells[$i] ?? '';
                    }
                    $rows[] = $denseRow;
                }
            }

            if (! empty($rows)) {
                $sheets[] = $rows;
            }
        }

        return $sheets;
    }

    /**
     * Ekstrak tabel HTML yang diekspor dengan ekstensi .xls (misal Buku Nilai LMS SIS-SMA1LE).
     *
     * @return array<int, array<int, array<int, string>>>
     */
    protected function parseHtmlTableSheets(string $html): array
    {
        $dom = new DOMDocument('1.0', 'UTF-8');
        $prev = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?>'.$html, LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        $sheets = [];
        $tables = $dom->getElementsByTagName('table');

        foreach ($tables as $table) {
            if (! $table instanceof DOMElement) {
                continue;
            }
            $rows = [];
            foreach ($table->getElementsByTagName('tr') as $tr) {
                $rowCells = [];
                foreach ($tr->childNodes as $child) {
                    if (! $child instanceof DOMElement) {
                        continue;
                    }
                    $tag = strtolower($child->tagName);
                    if ($tag !== 'td' && $tag !== 'th') {
                        continue;
                    }
                    $text = trim((string) preg_replace('/\s+/u', ' ', str_replace("\xC2\xA0", ' ', $child->textContent)));
                    $colspan = max(1, (int) ($child->getAttribute('colspan') ?: 1));
                    $rowCells[] = $text;
                    for ($c = 1; $c < $colspan; $c++) {
                        $rowCells[] = '';
                    }
                }
                if (! empty(array_filter($rowCells, fn ($v): bool => $v !== ''))) {
                    $rows[] = $rowCells;
                }
            }
            if (! empty($rows)) {
                $sheets[] = $rows;
            }
        }

        return $sheets;
    }

    /**
     * Ekstrak worksheet dari Excel 97-2003 biner (BIFF8 OLE2) secara langsung tanpa dependensi luar.
     *
     * @return array<int, array<int, array<int, string>>>
     */
    protected function parseBinaryBiff8XlsSheets(string $filePath): array
    {
        $data = file_get_contents($filePath);
        if ($data === false || strlen($data) < 512) {
            throw new RuntimeException('File Excel (.xls) tidak valid atau terlalu pendek.');
        }

        $stream = $this->extractOle2WorkbookStream($data);
        if ($stream === null || strlen($stream) < 8) {
            throw new RuntimeException('Stream Workbook pada file Excel (.xls) biner tidak ditemukan. Silakan simpan ulang di Excel sebagai "Excel Workbook (.xlsx)" lalu unggah kembali.');
        }

        $len = strlen($stream);
        $pos = 0;
        $sharedStrings = [];
        $sheets = [];
        $currentRows = [];
        $inSheet = false;
        $bofDepth = 0;
        $lastFormulaCell = null;

        while ($pos + 4 <= $len) {
            $recType = unpack('v', substr($stream, $pos, 2))[1];
            $recLen = unpack('v', substr($stream, $pos + 2, 2))[1];
            $recData = substr($stream, $pos + 4, $recLen);
            $pos += 4 + $recLen;

            // FILEPASS (terenkripsi password)
            if ($recType === 0x002F) {
                throw new RuntimeException('File Excel (.xls) terproteksi password/terenkripsi. Silakan hilangkan password atau simpan sebagai .xlsx terlebih dahulu.');
            }

            // BOF (0x0809)
            if ($recType === 0x0809 && strlen($recData) >= 4) {
                $bofDepth++;
                $substreamType = unpack('v', substr($recData, 2, 2))[1];
                if ($substreamType === 0x0010 && $bofDepth === 1) {
                    $inSheet = true;
                    $currentRows = [];
                }

                continue;
            }

            // EOF (0x000A)
            if ($recType === 0x000A) {
                if ($inSheet && $bofDepth === 1) {
                    $normalized = $this->normalizeSparseRowsMap($currentRows);
                    if (! empty($normalized)) {
                        $sheets[] = $normalized;
                    }
                    $inSheet = false;
                }
                $bofDepth = max(0, $bofDepth - 1);

                continue;
            }

            // SST (0x00FC) + trailing CONTINUE (0x003C)
            if ($recType === 0x00FC && ! $inSheet) {
                $sstChunks = [$recData];
                while ($pos + 4 <= $len) {
                    $nextType = unpack('v', substr($stream, $pos, 2))[1];
                    if ($nextType !== 0x003C) {
                        break;
                    }
                    $nextLen = unpack('v', substr($stream, $pos + 2, 2))[1];
                    $sstChunks[] = substr($stream, $pos + 4, $nextLen);
                    $pos += 4 + $nextLen;
                }
                $sharedStrings = $this->parseBiff8SstChunks($sstChunks);

                continue;
            }

            if (! $inSheet || $bofDepth !== 1) {
                continue;
            }

            // STRING cached result immediately following FORMULA (0x0207)
            if ($recType === 0x0207 && $lastFormulaCell !== null) {
                $strVal = $this->readBiff8StringWithLength($recData, 0, true);
                $currentRows[$lastFormulaCell[0]][$lastFormulaCell[1]] = trim($strVal);
                $lastFormulaCell = null;

                continue;
            }

            $lastFormulaCell = null;

            // LABELSST (0x00FD)
            if ($recType === 0x00FD && strlen($recData) >= 10) {
                $u = unpack('vr/vc/vx/Vsst', substr($recData, 0, 10));
                $currentRows[$u['r']][$u['c']] = trim($sharedStrings[$u['sst']] ?? '');
            } elseif (($recType === 0x0204 || $recType === 0x00D6) && strlen($recData) >= 9) {
                // LABEL (0x0204) / RSTRING (0x00D6)
                $u = unpack('vr/vc/vx', substr($recData, 0, 6));
                $val = $this->readBiff8StringWithLength($recData, 6, true);
                $currentRows[$u['r']][$u['c']] = trim($val);
            } elseif ($recType === 0x0203 && strlen($recData) >= 14) {
                // NUMBER (0x0203)
                $u = unpack('vr/vc/vx', substr($recData, 0, 6));
                $val = unpack('d', substr($recData, 6, 8))[1];
                $currentRows[$u['r']][$u['c']] = $this->formatFloatString($val);
            } elseif ($recType === 0x027E && strlen($recData) >= 10) {
                // RK (0x027E)
                $u = unpack('vr/vc/vx/Vrk', substr($recData, 0, 10));
                $currentRows[$u['r']][$u['c']] = $this->formatFloatString($this->decodeBiff8Rk($u['rk']));
            } elseif ($recType === 0x00BD && strlen($recData) >= 12) {
                // MULRK (0x00BD)
                $row = unpack('v', substr($recData, 0, 2))[1];
                $colFirst = unpack('v', substr($recData, 2, 2))[1];
                $colLast = unpack('v', substr($recData, -2))[1];
                $offset = 4;
                for ($c = $colFirst; $c <= $colLast && $offset + 6 <= strlen($recData) - 2; $c++, $offset += 6) {
                    $rkVal = unpack('V', substr($recData, $offset + 2, 4))[1];
                    $currentRows[$row][$c] = $this->formatFloatString($this->decodeBiff8Rk($rkVal));
                }
            } elseif ($recType === 0x0006 && strlen($recData) >= 20) {
                // FORMULA (0x0006)
                $u = unpack('vr/vc/vx', substr($recData, 0, 6));
                $resBytes = substr($recData, 6, 8);
                $marker = unpack('v', substr($resBytes, 6, 2))[1];
                if ($marker === 0xFFFF) {
                    $kind = ord($resBytes[0]);
                    if ($kind === 0x00) {
                        $lastFormulaCell = [$u['r'], $u['c']];
                    }
                } else {
                    $val = unpack('d', $resBytes)[1];
                    $currentRows[$u['r']][$u['c']] = $this->formatFloatString($val);
                }
            }
        }

        if (empty($sheets)) {
            throw new RuntimeException('Tidak ada worksheet yang dapat dibaca pada file Excel (.xls). Silakan simpan ulang sebagai Excel Workbook (.xlsx) dan unggah kembali.');
        }

        return $sheets;
    }

    protected function extractOle2WorkbookStream(string $data): ?string
    {
        $sectorShift = unpack('v', substr($data, 0x1E, 2))[1];
        $sectorSize = 1 << max(9, min(12, $sectorShift));
        $miniSectorShift = unpack('v', substr($data, 0x20, 2))[1];
        $miniSectorSize = 1 << max(6, $miniSectorShift);

        $firstDirSector = unpack('V', substr($data, 0x30, 4))[1];
        $miniCutoff = unpack('V', substr($data, 0x38, 4))[1];
        $firstMiniFatSector = unpack('V', substr($data, 0x3C, 4))[1];
        $firstDifatSector = unpack('V', substr($data, 0x44, 4))[1];
        $difatCount = unpack('V', substr($data, 0x48, 4))[1];

        $readSector = fn (int $sec): string => ($sec >= 0 && ($sec + 1) * $sectorSize + $sectorSize <= strlen($data))
            ? substr($data, ($sec + 1) * $sectorSize, $sectorSize)
            : '';

        // Bangun FAT sectors dari header DIFAT (hingga 109 entri pertama + DIFAT chain)
        $fatSectors = [];
        for ($i = 0; $i < 109; $i++) {
            $sec = unpack('V', substr($data, 0x4C + ($i * 4), 4))[1];
            if ($sec === 0xFFFFFFFF) {
                break;
            }
            $fatSectors[] = $sec;
        }
        $difatSec = $firstDifatSector;
        $steps = 0;
        while ($difatSec < 0xFFFFFFFA && $steps < $difatCount + 5) {
            $block = $readSector($difatSec);
            if ($block === '') {
                break;
            }
            $entriesPerDifat = intdiv($sectorSize, 4) - 1;
            for ($i = 0; $i < $entriesPerDifat; $i++) {
                $sec = unpack('V', substr($block, $i * 4, 4))[1];
                if ($sec !== 0xFFFFFFFF) {
                    $fatSectors[] = $sec;
                }
            }
            $difatSec = unpack('V', substr($block, $sectorSize - 4, 4))[1];
            $steps++;
        }

        $fat = [];
        foreach ($fatSectors as $sec) {
            $block = $readSector($sec);
            if ($block === '') {
                continue;
            }
            $count = intdiv(strlen($block), 4);
            for ($i = 0; $i < $count; $i++) {
                $fat[] = unpack('V', substr($block, $i * 4, 4))[1];
            }
        }

        $readChain = function (int $startSec, int $targetLen = PHP_INT_MAX) use ($fat, $readSector): string {
            $out = '';
            $sec = $startSec;
            $guard = 0;
            while ($sec < 0xFFFFFFFA && isset($fat[$sec]) && $guard < 50000) {
                $out .= $readSector($sec);
                if (strlen($out) >= $targetLen) {
                    return substr($out, 0, $targetLen);
                }
                $sec = $fat[$sec];
                $guard++;
            }

            return $targetLen < PHP_INT_MAX ? substr($out, 0, $targetLen) : $out;
        };

        $dirStream = $readChain($firstDirSector);
        $entryCount = intdiv(strlen($dirStream), 128);
        $rootEntry = null;
        $workbookEntry = null;

        for ($i = 0; $i < $entryCount; $i++) {
            $entry = substr($dirStream, $i * 128, 128);
            $nameLen = unpack('v', substr($entry, 0x40, 2))[1];
            $type = ord($entry[0x42]);
            $startSec = unpack('V', substr($entry, 0x74, 4))[1];
            $size = unpack('V', substr($entry, 0x78, 4))[1];

            $rawName = substr($entry, 0, max(0, min(64, $nameLen - 2)));
            $name = strtoupper(trim(@mb_convert_encoding($rawName, 'UTF-8', 'UTF-16LE') ?: ''));

            if ($type === 5) {
                $rootEntry = ['start' => $startSec, 'size' => $size];
            } elseif ($type === 2 && ($name === 'WORKBOOK' || $name === 'BOOK')) {
                $workbookEntry = ['start' => $startSec, 'size' => $size];
            }
        }

        if (! $workbookEntry) {
            return null;
        }

        if ($workbookEntry['size'] >= $miniCutoff || ! $rootEntry || $firstMiniFatSector >= 0xFFFFFFFA) {
            return $readChain($workbookEntry['start'], $workbookEntry['size']);
        }

        // MiniFAT stream lookup untuk file kecil (< 4 KB)
        $miniContainer = $readChain($rootEntry['start'], $rootEntry['size']);
        $miniFatStream = $readChain($firstMiniFatSector);
        $miniFatCount = intdiv(strlen($miniFatStream), 4);
        $miniFat = [];
        for ($i = 0; $i < $miniFatCount; $i++) {
            $miniFat[] = unpack('V', substr($miniFatStream, $i * 4, 4))[1];
        }

        $out = '';
        $msec = $workbookEntry['start'];
        $guard = 0;
        while ($msec < 0xFFFFFFFA && isset($miniFat[$msec]) && $guard < 50000) {
            $out .= substr($miniContainer, $msec * $miniSectorSize, $miniSectorSize);
            if (strlen($out) >= $workbookEntry['size']) {
                return substr($out, 0, $workbookEntry['size']);
            }
            $msec = $miniFat[$msec];
            $guard++;
        }

        return substr($out, 0, $workbookEntry['size']);
    }

    /**
     * @param  array<int, string>  $chunks
     * @return array<int, string>
     */
    protected function parseBiff8SstChunks(array $chunks): array
    {
        if (empty($chunks) || strlen($chunks[0]) < 8) {
            return [];
        }

        $uniqueCount = unpack('V', substr($chunks[0], 4, 4))[1];
        $chunkIdx = 0;
        $offset = 8;

        $readBytes = function (int $len) use (&$chunks, &$chunkIdx, &$offset): string {
            $result = '';
            while ($len > 0 && isset($chunks[$chunkIdx])) {
                $avail = strlen($chunks[$chunkIdx]) - $offset;
                if ($avail <= 0) {
                    $chunkIdx++;
                    $offset = 0;

                    continue;
                }
                $take = min($len, $avail);
                $result .= substr($chunks[$chunkIdx], $offset, $take);
                $offset += $take;
                $len -= $take;
            }

            return $result;
        };

        $strings = [];
        for ($i = 0; $i < $uniqueCount && isset($chunks[$chunkIdx]); $i++) {
            $hdr = $readBytes(3);
            if (strlen($hdr) < 3) {
                break;
            }
            $charCount = unpack('v', substr($hdr, 0, 2))[1];
            $flags = ord($hdr[2]);
            $isUtf16 = ($flags & 0x01) !== 0;
            $hasExt = ($flags & 0x04) !== 0;
            $hasRich = ($flags & 0x08) !== 0;

            $runCount = 0;
            if ($hasRich) {
                $rc = $readBytes(2);
                $runCount = strlen($rc) === 2 ? unpack('v', $rc)[1] : 0;
            }
            $extSize = 0;
            if ($hasExt) {
                $es = $readBytes(4);
                $extSize = strlen($es) === 4 ? unpack('V', $es)[1] : 0;
            }

            $text = '';
            $remaining = $charCount;
            while ($remaining > 0 && isset($chunks[$chunkIdx])) {
                $avail = strlen($chunks[$chunkIdx]) - $offset;
                if ($avail <= 0) {
                    $chunkIdx++;
                    $offset = 0;
                    if (isset($chunks[$chunkIdx]) && $offset < strlen($chunks[$chunkIdx])) {
                        $isUtf16 = (ord($chunks[$chunkIdx][0]) & 0x01) !== 0;
                        $offset = 1;
                        $avail = strlen($chunks[$chunkIdx]) - 1;
                    } else {
                        break;
                    }
                }
                $charBytes = $isUtf16 ? 2 : 1;
                $canChars = intdiv($avail, $charBytes);
                if ($canChars <= 0) {
                    $chunkIdx++;
                    $offset = 0;

                    continue;
                }
                $takeChars = min($remaining, $canChars);
                $slice = substr($chunks[$chunkIdx], $offset, $takeChars * $charBytes);
                $offset += $takeChars * $charBytes;
                $remaining -= $takeChars;
                $text .= $isUtf16
                    ? (string) @mb_convert_encoding($slice, 'UTF-8', 'UTF-16LE')
                    : (string) @mb_convert_encoding($slice, 'UTF-8', 'Windows-1252');
            }

            if ($runCount > 0) {
                $readBytes($runCount * 4);
            }
            if ($extSize > 0) {
                $readBytes($extSize);
            }

            $strings[] = $text;
        }

        return $strings;
    }

    protected function readBiff8StringWithLength(string $recData, int $offset, bool $twoByteLen): string
    {
        $lenBytes = $twoByteLen ? 2 : 1;
        if (strlen($recData) < $offset + $lenBytes + 1) {
            return '';
        }
        $charCount = $twoByteLen
            ? unpack('v', substr($recData, $offset, 2))[1]
            : ord($recData[$offset]);
        $flags = ord($recData[$offset + $lenBytes]);
        $isUtf16 = ($flags & 0x01) !== 0;
        $strOffset = $offset + $lenBytes + 1;
        $byteLen = $charCount * ($isUtf16 ? 2 : 1);
        $slice = substr($recData, $strOffset, $byteLen);

        return $isUtf16
            ? (string) @mb_convert_encoding($slice, 'UTF-8', 'UTF-16LE')
            : (string) @mb_convert_encoding($slice, 'UTF-8', 'Windows-1252');
    }

    protected function decodeBiff8Rk(int $rk): float
    {
        $isInt = ($rk & 0x02) !== 0;
        $div100 = ($rk & 0x01) !== 0;

        if ($isInt) {
            $signed = ($rk >> 2);
            if ($rk & 0x80000000) {
                $signed -= (1 << 30);
            }
            $value = (float) $signed;
        } else {
            $high = pack('V', $rk & 0xFFFFFFFC);
            $doubleBytes = "\x00\x00\x00\x00".$high;
            $value = unpack('d', $doubleBytes)[1];
        }

        return $div100 ? ($value / 100.0) : $value;
    }

    protected function formatFloatString(float $val): string
    {
        $rounded = round($val, 2);

        return (string) $rounded;
    }

    /**
     * @param  array<int, array<int, string>>  $sparseRows
     * @return array<int, array<int, string>>
     */
    protected function normalizeSparseRowsMap(array $sparseRows): array
    {
        if (empty($sparseRows)) {
            return [];
        }
        ksort($sparseRows);
        $rows = [];
        foreach ($sparseRows as $cols) {
            if (empty($cols)) {
                continue;
            }
            $maxCol = max(array_keys($cols));
            $dense = [];
            for ($c = 0; $c <= $maxCol; $c++) {
                $dense[] = $cols[$c] ?? '';
            }
            $rows[] = $dense;
        }

        return $rows;
    }

    /**
     * @return array<int, array<int, string>>
     */
    protected function parseDelimitedRows(string $content): array
    {
        $normalized = str_replace(["\r\n", "\r"], "\n", trim($content));
        if ($normalized === '') {
            return [];
        }
        $lines = explode("\n", $normalized);
        $first = $lines[0];
        $semicolons = substr_count($first, ';');
        $commas = substr_count($first, ',');
        $tabs = substr_count($first, "\t");

        $delimiter = ',';
        if ($semicolons > $commas && $semicolons >= $tabs) {
            $delimiter = ';';
        } elseif ($tabs > $commas && $tabs > $semicolons) {
            $delimiter = "\t";
        }

        $rows = [];
        foreach ($lines as $line) {
            if (trim($line) === '') {
                continue;
            }
            $rows[] = array_map(fn ($v): string => trim((string) $v), str_getcsv($line, $delimiter));
        }

        return $rows;
    }

    /**
     * Pilih worksheet terbaik yang berisi header kolom siswa + nilai.
     *
     * @param  array<int, array<int, array<int, string>>>  $sheets
     * @return array{
     *   headerRowIndex: int,
     *   columns: array<string, int|null>,
     *   rows: array<int, array<int, string>>
     * }|null
     */
    protected function detectBestScoreTable(array $sheets): ?array
    {
        $bestMatch = null;
        $bestScore = -1;

        foreach ($sheets as $sheetRows) {
            $limit = min(30, count($sheetRows));
            for ($r = 0; $r < $limit; $r++) {
                $candidate = $this->analyzeHeaderRow($sheetRows[$r]);
                if ($candidate === null) {
                    continue;
                }

                if ($candidate['score'] > $bestScore) {
                    $bestScore = $candidate['score'];
                    $bestMatch = [
                        'headerRowIndex' => $r,
                        'columns' => $candidate['columns'],
                        'rows' => array_slice($sheetRows, $r + 1),
                    ];
                }
            }
        }

        return $bestMatch;
    }

    /**
     * Identifikasi kolom-kolom tabel nilai dari satu baris header kandidat.
     *
     * @param  array<int, string>  $row
     * @return array{score: int, columns: array<string, int|null>}|null
     */
    protected function analyzeHeaderRow(array $row): ?array
    {
        $columns = [
            'id_siswa' => null,
            'nisn' => null,
            'nis' => null,
            'nama' => null,
            'nilai_akhir' => null,
            'nilai_umum' => null,
            'deskripsi' => null,
            'tp_optimal' => null,
            'tp_perlu_peningkatan' => null,
        ];

        $headerTokens = [];
        foreach ($row as $idx => $cell) {
            $headerTokens[$idx] = $this->normalizeHeader($cell);
        }

        $score = 0;

        foreach ($headerTokens as $idx => $token) {
            if ($token === '') {
                continue;
            }

            if ($columns['id_siswa'] === null && in_array($token, ['id_siswa', 'student_id'], true)) {
                $columns['id_siswa'] = $idx;
                $score += 3;

                continue;
            }

            if ($columns['nisn'] === null && in_array($token, ['nisn', 'nis_nisn'], true)) {
                $columns['nisn'] = $idx;
                $score += 3;

                continue;
            }

            if ($columns['nis'] === null && in_array($token, ['nis', 'nipd', 'no_induk', 'nomor_induk'], true)) {
                $columns['nis'] = $idx;
                $score += 2;

                continue;
            }

            if ($columns['nama'] === null && in_array($token, ['nama_siswa', 'nama_lengkap_siswa', 'nama_lengkap', 'nama_peserta_didik', 'peserta_didik', 'nama', 'student_name'], true)) {
                $columns['nama'] = $idx;
                $score += 3;

                continue;
            }

            if ($columns['nilai_akhir'] === null && in_array($token, ['nilai_akhir_rapor', 'nilai_akhir', 'nilai_rapor', 'final_score', 'na', 'nilai_angka', 'nilai_pengetahuan'], true)) {
                $columns['nilai_akhir'] = $idx;
                $score += 4;

                continue;
            }

            if ($columns['deskripsi'] === null && in_array($token, ['deskripsi_capaian', 'deskripsi_capaian_rapor', 'deskripsi', 'capaian_kompetensi', 'deskripsi_kompetensi', 'capaian', 'keterangan', 'catatan', 'catatan_feedback_guru', 'full_description'], true)) {
                $columns['deskripsi'] = $idx;
                $score += 2;

                continue;
            }

            if ($columns['tp_optimal'] === null && in_array($token, ['tp_optimal', 'kode_tp_optimal', 'capaian_tertinggi', 'tp_tercapai'], true)) {
                $columns['tp_optimal'] = $idx;
                $score += 1;

                continue;
            }

            if ($columns['tp_perlu_peningkatan'] === null && in_array($token, ['tp_perlu_peningkatan', 'kode_tp_perlu_bimbingan', 'tp_perlu_bimbingan', 'perlu_peningkatan'], true)) {
                $columns['tp_perlu_peningkatan'] = $idx;
                $score += 1;

                continue;
            }
        }

        // Cek alias longgar (mis. "Skor (Maks 100)" dari ekspor LMS atau kolom "Nilai" / "ID")
        foreach ($headerTokens as $idx => $token) {
            if ($token === '') {
                continue;
            }
            if ($columns['id_siswa'] === null && $token === 'id') {
                $columns['id_siswa'] = $idx;
                $score += 1;
            }
            if ($columns['nilai_umum'] === null && (
                in_array($token, ['nilai', 'skor', 'score', 'nilai_total', 'rerata_nilai'], true)
                || str_starts_with($token, 'skor_')
                || (str_starts_with($token, 'nilai_') && ! in_array($token, ['nilai_huruf', 'predikat'], true) && $idx !== $columns['nilai_akhir'])
            )) {
                $columns['nilai_umum'] = $idx;
                $score += 2;
            }
        }

        $hasStudentCol = $columns['id_siswa'] !== null || $columns['nisn'] !== null || $columns['nis'] !== null || $columns['nama'] !== null;
        $hasScoreCol = $columns['nilai_akhir'] !== null || $columns['nilai_umum'] !== null;

        if (! $hasStudentCol || ! $hasScoreCol) {
            return null;
        }

        return ['score' => $score, 'columns' => $columns];
    }

    /**
     * @return array{
     *   by_id: array<string, Student>,
     *   by_nisn: array<string, Student>,
     *   by_nisn_unpadded: array<string, Student>,
     *   by_nis: array<string, Student>,
     *   by_name: array<string, Student>
     * }
     */
    protected function buildStudentLookup(Collection $students): array
    {
        $byId = [];
        $byNisn = [];
        $unpaddedCounts = [];
        $byNisnUnpadded = [];
        $byNis = [];
        $byName = [];

        foreach ($students as $student) {
            $byId[(string) $student->id] = $student;

            $nisn = $this->normalizeIdentifier((string) ($student->nisn ?? ''));
            if ($nisn !== '') {
                $byNisn[$nisn] = $student;
                $unpadded = ltrim($nisn, '0');
                if ($unpadded !== '') {
                    $unpaddedCounts[$unpadded] = ($unpaddedCounts[$unpadded] ?? 0) + 1;
                    $byNisnUnpadded[$unpadded] = $student;
                }
            }

            $nis = $this->normalizeIdentifier((string) ($student->nis ?? ''));
            if ($nis !== '') {
                $byNis[$nis] = $student;
            }

            $normName = $this->normalizeName((string) $student->name);
            if ($normName !== '') {
                $byName[$normName] = $student;
            }
        }

        // Hanya gunakan match NISN tanpa nol di depan bila unik dalam kelas tsb
        foreach ($unpaddedCounts as $key => $count) {
            if ($count > 1) {
                unset($byNisnUnpadded[$key]);
            }
        }

        return [
            'by_id' => $byId,
            'by_nisn' => $byNisn,
            'by_nisn_unpadded' => $byNisnUnpadded,
            'by_nis' => $byNis,
            'by_name' => $byName,
        ];
    }

    /**
     * @param  array<int, string>  $row
     * @param  array<string, int|null>  $colMap
     * @param  array<string, array<string, Student>>  $lookup
     */
    protected function matchStudentFromRow(array $row, array $colMap, array $lookup): ?Student
    {
        if ($colMap['id_siswa'] !== null) {
            $rawId = trim((string) ($row[$colMap['id_siswa']] ?? ''));
            if ($rawId !== '' && ctype_digit($rawId) && isset($lookup['by_id'][$rawId])) {
                return $lookup['by_id'][$rawId];
            }
        }

        if ($colMap['nisn'] !== null) {
            $rawNisnCell = trim((string) ($row[$colMap['nisn']] ?? ''));
            foreach (preg_split('/[\s\/|,]+/', $rawNisnCell) ?: [] as $part) {
                $norm = $this->normalizeIdentifier((string) $part);
                if ($norm === '') {
                    continue;
                }
                if (isset($lookup['by_nisn'][$norm])) {
                    return $lookup['by_nisn'][$norm];
                }
                $unpadded = ltrim($norm, '0');
                if ($unpadded !== '' && isset($lookup['by_nisn_unpadded'][$unpadded])) {
                    return $lookup['by_nisn_unpadded'][$unpadded];
                }
                if (isset($lookup['by_nis'][$norm])) {
                    return $lookup['by_nis'][$norm];
                }
            }
        }

        if ($colMap['nis'] !== null) {
            $normNis = $this->normalizeIdentifier((string) ($row[$colMap['nis']] ?? ''));
            if ($normNis !== '') {
                if (isset($lookup['by_nis'][$normNis])) {
                    return $lookup['by_nis'][$normNis];
                }
                if (isset($lookup['by_nisn'][$normNis])) {
                    return $lookup['by_nisn'][$normNis];
                }
            }
        }

        if ($colMap['nama'] !== null) {
            $normName = $this->normalizeName((string) ($row[$colMap['nama']] ?? ''));
            if ($normName !== '' && isset($lookup['by_name'][$normName])) {
                return $lookup['by_name'][$normName];
            }
        }

        return null;
    }

    /**
     * @param  array<int, string>  $row
     * @param  array<string, int|null>  $colMap
     */
    protected function rowHasAnyNumericScore(array $row, array $colMap): bool
    {
        foreach (['nilai_akhir', 'nilai_umum'] as $key) {
            if ($colMap[$key] !== null) {
                $parsed = $this->parseScoreValue($row[$colMap[$key]] ?? '');
                if ($parsed !== null && $parsed !== false) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Mengembalikan float (valid 0..100), null (kosong/placeholder), atau false (di luar rentang 0..100).
     */
    protected function parseScoreValue(mixed $raw): float|false|null
    {
        $val = trim((string) $raw);
        if ($val === '' || $val === '-' || strtolower($val) === 'n/a' || strtolower($val) === 'belum dinilai') {
            return null;
        }

        // Tangani pemisah desimal koma Indonesia (mis. "87,5")
        if (str_contains($val, ',') && ! str_contains($val, '.')) {
            $val = str_replace(',', '.', $val);
        } elseif (str_contains($val, ',') && str_contains($val, '.')) {
            $val = str_replace(',', '', $val);
        }

        if (! is_numeric($val)) {
            return null;
        }

        $num = (float) $val;
        if ($num < 0 || $num > 100) {
            return false;
        }

        return round($num, 2);
    }

    /**
     * @return array{0: array<int, int>, 1: ?string}
     */
    protected function resolveTpCodes(string $rawCodes, Collection $tpByCode, string $kind): array
    {
        if ($rawCodes === '' || $tpByCode->isEmpty()) {
            return [[], null];
        }

        $parts = array_filter(array_map('trim', preg_split('/[,;|]+/', $rawCodes) ?: []));
        $ids = [];
        $descs = [];

        foreach ($parts as $code) {
            $goal = $tpByCode->get($this->normalizeIdentifier($code));
            if ($goal instanceof KurnasLearningGoal) {
                $ids[] = $goal->id;
                $descs[] = $goal->description;
            }
        }

        if (empty($ids)) {
            return [[], null];
        }

        $prefix = $kind === 'optimal'
            ? 'Mencapai Kompetensi dengan sangat baik dalam hal '
            : 'Perlu peningkatan dalam hal ';

        return [array_values(array_unique($ids)), $prefix.implode(', ', array_unique($descs)).'.'];
    }

    /**
     * @return array{0: array<int, int>, 1: array<int, int>, 2: ?string, 3: ?string, 4: string}
     */
    protected function autoBuildTpDescription(float $score, float $kktp, Collection $learningGoals): array
    {
        $optimalIds = [];
        $improvementIds = [];

        /** @var KurnasLearningGoal|null $first */
        $first = $learningGoals->get(0);
        /** @var KurnasLearningGoal|null $second */
        $second = $learningGoals->get(1);
        /** @var KurnasLearningGoal|null $last */
        $last = $learningGoals->last();

        if ($score >= $kktp) {
            if ($first) {
                $optimalIds[] = $first->id;
            }
            if ($second && $score >= 82) {
                $optimalIds[] = $second->id;
            }
        } else {
            if ($first) {
                $optimalIds[] = $first->id;
            }
            if ($last && (! $first || $last->id !== $first->id || $learningGoals->count() === 1)) {
                $improvementIds[] = $last->id;
            }
        }

        $optDescs = $learningGoals->whereIn('id', $optimalIds)->pluck('description')->all();
        $impDescs = $learningGoals->whereIn('id', $improvementIds)->pluck('description')->all();

        $optText = ! empty($optDescs) ? 'Mencapai Kompetensi dengan sangat baik dalam hal '.implode(', ', $optDescs).'.' : null;
        $impText = ! empty($impDescs) ? 'Perlu peningkatan dalam hal '.implode(', ', $impDescs).'.' : null;
        $fullDesc = trim(implode(' ', array_filter([$optText, $impText])));

        return [$optimalIds, $improvementIds, $optText, $impText, $fullDesc];
    }

    protected function normalizeHeader(string $header): string
    {
        $clean = strtolower(trim($header));
        $clean = preg_replace('/[^a-z0-9]+/', '_', $clean) ?? '';

        return trim($clean, '_');
    }

    protected function normalizeIdentifier(string $val): string
    {
        return strtolower(preg_replace('/\s+/', '', trim($val)) ?? '');
    }

    protected function normalizeName(string $name): string
    {
        $lower = strtolower(trim($name));
        $cleaned = preg_replace('/[^a-z0-9\s]+/', ' ', $lower) ?? '';
        $collapsed = preg_replace('/\s+/', ' ', $cleaned) ?? '';

        return trim($collapsed);
    }

    protected function colLettersToIndex(string $letters): int
    {
        $index = 0;
        $len = strlen($letters);
        for ($i = 0; $i < $len; $i++) {
            $index = ($index * 26) + (ord($letters[$i]) - ord('A') + 1);
        }

        return max(0, $index - 1);
    }

    protected function colIndexToLetters(int $oneBasedIndex): string
    {
        $letters = '';
        $n = $oneBasedIndex;
        while ($n > 0) {
            $rem = ($n - 1) % 26;
            $letters = chr(65 + $rem).$letters;
            $n = intdiv($n - 1, 26);
        }

        return $letters;
    }

    protected function sanitizeXmlText(string $value): string
    {
        return preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $value) ?? '';
    }

    protected function xmlEscape(string $value): string
    {
        return htmlspecialchars($this->sanitizeXmlText($value), ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    protected function buildContentTypesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'."\n"
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .'<Override PartName="/xl/sharedStrings.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sharedStrings+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet2.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'</Types>';
    }

    protected function buildRootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'."\n"
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>';
    }

    protected function buildWorkbookXml(string $sheet1Name = 'Nilai Guru', string $sheet2Name = 'Referensi TP'): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'."\n"
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets>'
            .'<sheet name="'.$this->xmlEscape($sheet1Name).'" sheetId="1" r:id="rId1"/>'
            .'<sheet name="'.$this->xmlEscape($sheet2Name).'" sheetId="2" r:id="rId2"/>'
            .'</sheets>'
            .'</workbook>';
    }

    protected function buildWorkbookRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'."\n"
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet2.xml"/>'
            .'<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            .'<Relationship Id="rId4" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/sharedStrings" Target="sharedStrings.xml"/>'
            .'</Relationships>';
    }

    protected function buildStylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'."\n"
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<fonts count="6">'
            .'<font><sz val="10"/><color rgb="FF0F172A"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="12"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="10"/><color rgb="FF1E1B4B"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            .'<font><i/><sz val="9"/><color rgb="FF78350F"/><name val="Calibri"/></font>'
            .'<font><sz val="10"/><color rgb="FF0F172A"/><name val="Calibri"/></font>'
            .'</fonts>'
            .'<fills count="7">'
            .'<fill><patternFill patternType="none"/></fill>'
            .'<fill><patternFill patternType="gray125"/></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FF312E81"/></patternFill></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FF4338CA"/></patternFill></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFFEF3C7"/></patternFill></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFEEF2FF"/></patternFill></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFF8FAFC"/></patternFill></fill>'
            .'</fills>'
            .'<borders count="3">'
            .'<border><left/><right/><top/><bottom/><diagonal/></border>'
            .'<border>'
            .'<left style="thin"><color rgb="FFCBD5E1"/></left>'
            .'<right style="thin"><color rgb="FFCBD5E1"/></right>'
            .'<top style="thin"><color rgb="FFCBD5E1"/></top>'
            .'<bottom style="thin"><color rgb="FFCBD5E1"/></bottom>'
            .'<diagonal/>'
            .'</border>'
            .'<border>'
            .'<left style="thin"><color rgb="FF312E81"/></left>'
            .'<right style="thin"><color rgb="FF312E81"/></right>'
            .'<top style="thin"><color rgb="FF312E81"/></top>'
            .'<bottom style="thin"><color rgb="FF312E81"/></bottom>'
            .'<diagonal/>'
            .'</border>'
            .'</borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="12">'
            // 0: default
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            // 1: title banner
            .'<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            // 2: meta label
            .'<xf numFmtId="0" fontId="2" fillId="5" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            // 3: meta value
            .'<xf numFmtId="0" fontId="5" fillId="5" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            // 4: instruction bar
            .'<xf numFmtId="0" fontId="4" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>'
            // 5: table header
            .'<xf numFmtId="0" fontId="3" fillId="3" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            // 6: data text left (even=white)
            .'<xf numFmtId="49" fontId="5" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>'
            // 7: data text center @ format (white)
            .'<xf numFmtId="49" fontId="5" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            // 8: data numeric center (white)
            .'<xf numFmtId="0" fontId="5" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            // 9: data text left zebra
            .'<xf numFmtId="49" fontId="5" fillId="6" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>'
            // 10: data text center @ format zebra
            .'<xf numFmtId="49" fontId="5" fillId="6" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            // 11: data numeric center zebra
            .'<xf numFmtId="0" fontId="5" fillId="6" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            .'</cellXfs>'
            .'<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            .'</styleSheet>';
    }

    /**
     * @param  array<int, string>  $strings
     */
    protected function buildSharedStringsXml(array $strings): string
    {
        $count = count($strings);
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'."\n"
            .'<sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" count="'.$count.'" uniqueCount="'.$count.'">';

        foreach ($strings as $str) {
            $xml .= '<si><t xml:space="preserve">'.$this->xmlEscape($str).'</t></si>';
        }

        return $xml.'</sst>';
    }

    /**
     * @param  array<int, array<int, array<string, mixed>>>  $rows
     * @param  array<int, int|float>  $colWidths
     * @param  array<int, string>  $mergeRanges
     * @param  array<int, int>  $rowHeights
     */
    protected function buildWorksheetXml(
        array $rows,
        array $colWidths,
        array $mergeRanges = [],
        array $rowHeights = [],
        bool|int $freezeHeaderPane = false
    ): string {
        ksort($rows);
        $maxRow = ! empty($rows) ? max(array_keys($rows)) : 1;
        $maxColLetters = $this->colIndexToLetters(count($colWidths));

        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'."\n"
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<dimension ref="A1:'.$maxColLetters.$maxRow.'"/>'
            .'<sheetViews><sheetView workbookViewId="0">';

        $splitRow = $freezeHeaderPane === true ? 6 : max(0, (int) $freezeHeaderPane);
        if ($splitRow > 0) {
            $xml .= '<pane ySplit="'.$splitRow.'" topLeftCell="A'.($splitRow + 1).'" activePane="bottomLeft" state="frozen"/>';
        }

        $xml .= '</sheetView></sheetViews>'
            .'<sheetFormatPr defaultRowHeight="18"/>'
            .'<cols>';

        foreach ($colWidths as $idx => $width) {
            $c = $idx + 1;
            $xml .= '<col min="'.$c.'" max="'.$c.'" width="'.$width.'" customWidth="1"/>';
        }

        $xml .= '</cols><sheetData>';

        foreach ($rows as $rNum => $cells) {
            $htAttr = isset($rowHeights[$rNum]) ? ' ht="'.$rowHeights[$rNum].'" customHeight="1"' : '';
            $xml .= '<row r="'.$rNum.'"'.$htAttr.'>';
            foreach ($cells as $cell) {
                $ref = $this->colIndexToLetters((int) $cell['col']).$rNum;
                $style = (int) $cell['style'];
                $type = (string) $cell['type'];

                if ($type === 'empty') {
                    $xml .= '<c r="'.$ref.'" s="'.$style.'"/>';
                } elseif ($type === 's') {
                    $xml .= '<c r="'.$ref.'" s="'.$style.'" t="s"><v>'.(int) $cell['val'].'</v></c>';
                } else {
                    $xml .= '<c r="'.$ref.'" s="'.$style.'"><v>'.(float) $cell['val'].'</v></c>';
                }
            }
            $xml .= '</row>';
        }

        $xml .= '</sheetData>';

        if (! empty($mergeRanges)) {
            $xml .= '<mergeCells count="'.count($mergeRanges).'">';
            foreach ($mergeRanges as $range) {
                $xml .= '<mergeCell ref="'.$range.'"/>';
            }
            $xml .= '</mergeCells>';
        }

        return $xml.'</worksheet>';
    }

    /**
     * Hasilkan template Excel (.xlsx) impor Tujuan Pembelajaran (TP) standar e-Rapor SMA.
     */
    public function generateLearningGoalTemplateXlsx(
        Subject $subject,
        string $fase,
        string $grade,
        string $semester,
        Collection $existingGoals
    ): string {
        $sharedStrings = [];
        $sharedIndex = [];
        $addStr = function (string $val) use (&$sharedStrings, &$sharedIndex): int {
            $clean = $this->sanitizeXmlText($val);
            if (! isset($sharedIndex[$clean])) {
                $sharedIndex[$clean] = count($sharedStrings);
                $sharedStrings[] = $clean;
            }

            return $sharedIndex[$clean];
        };

        $sheet1Rows = [];
        $sheet1Rows[1] = [
            ['col' => 1, 'style' => 1, 'type' => 's', 'val' => $addStr("TEMPLATE IMPOR TUJUAN PEMBELAJARAN (TP) - {$subject->name}")],
            ['col' => 2, 'style' => 1, 'type' => 'empty', 'val' => null],
            ['col' => 3, 'style' => 1, 'type' => 'empty', 'val' => null],
            ['col' => 4, 'style' => 1, 'type' => 'empty', 'val' => null],
            ['col' => 5, 'style' => 1, 'type' => 'empty', 'val' => null],
        ];
        $sheet1Rows[2] = [
            ['col' => 1, 'style' => 4, 'type' => 's', 'val' => $addStr('Isi Kode TP (misal: TP.1), Fase (E/F), Tingkat (X/XI/XII), Semester (1/2), dan Deskripsi Kompetensi (diawali huruf kecil sesuai e-Rapor).')],
            ['col' => 2, 'style' => 4, 'type' => 'empty', 'val' => null],
            ['col' => 3, 'style' => 4, 'type' => 'empty', 'val' => null],
            ['col' => 4, 'style' => 4, 'type' => 'empty', 'val' => null],
            ['col' => 5, 'style' => 4, 'type' => 'empty', 'val' => null],
        ];
        $sheet1Rows[3] = [
            ['col' => 1, 'style' => 5, 'type' => 's', 'val' => $addStr('KODE TP')],
            ['col' => 2, 'style' => 5, 'type' => 's', 'val' => $addStr('FASE')],
            ['col' => 3, 'style' => 5, 'type' => 's', 'val' => $addStr('TINGKAT')],
            ['col' => 4, 'style' => 5, 'type' => 's', 'val' => $addStr('SEMESTER')],
            ['col' => 5, 'style' => 5, 'type' => 's', 'val' => $addStr('DESKRIPSI TUJUAN PEMBELAJARAN')],
        ];

        $rowNum = 4;
        if ($existingGoals->isEmpty()) {
            for ($i = 1; $i <= 3; $i++) {
                $z = $rowNum % 2 === 1;
                $sheet1Rows[$rowNum] = [
                    ['col' => 1, 'style' => $z ? 10 : 7, 'type' => 's', 'val' => $addStr("TP.{$i}")],
                    ['col' => 2, 'style' => $z ? 10 : 7, 'type' => 's', 'val' => $addStr($fase)],
                    ['col' => 3, 'style' => $z ? 10 : 7, 'type' => 's', 'val' => $addStr($grade)],
                    ['col' => 4, 'style' => $z ? 10 : 7, 'type' => 's', 'val' => $addStr($semester)],
                    ['col' => 5, 'style' => $z ? 9 : 6, 'type' => 's', 'val' => $addStr('')],
                ];
                $rowNum++;
            }
        } else {
            foreach ($existingGoals as $goal) {
                $z = $rowNum % 2 === 1;
                $sheet1Rows[$rowNum] = [
                    ['col' => 1, 'style' => $z ? 10 : 7, 'type' => 's', 'val' => $addStr((string) $goal->code)],
                    ['col' => 2, 'style' => $z ? 10 : 7, 'type' => 's', 'val' => $addStr((string) $goal->fase)],
                    ['col' => 3, 'style' => $z ? 10 : 7, 'type' => 's', 'val' => $addStr((string) $goal->grade)],
                    ['col' => 4, 'style' => $z ? 10 : 7, 'type' => 's', 'val' => $addStr((string) $goal->semester)],
                    ['col' => 5, 'style' => $z ? 9 : 6, 'type' => 's', 'val' => $addStr((string) $goal->description)],
                ];
                $rowNum++;
            }
        }

        $sheet2Rows = [
            1 => [
                ['col' => 1, 'style' => 2, 'type' => 's', 'val' => $addStr('Mata Pelajaran')],
                ['col' => 2, 'style' => 3, 'type' => 's', 'val' => $addStr($subject->name)],
            ],
            2 => [
                ['col' => 1, 'style' => 2, 'type' => 's', 'val' => $addStr('Contoh Pengisian')],
                ['col' => 2, 'style' => 3, 'type' => 's', 'val' => $addStr('menganalisis teks laporan hasil observasi secara kritis dan objektif')],
            ],
        ];

        return PurePhpZip::buildBinary([
            '[Content_Types].xml' => $this->buildContentTypesXml(),
            '_rels/.rels' => $this->buildRootRelsXml(),
            'xl/workbook.xml' => $this->buildWorkbookXml('Template TP', 'Panduan'),
            'xl/_rels/workbook.xml.rels' => $this->buildWorkbookRelsXml(),
            'xl/styles.xml' => $this->buildStylesXml(),
            'xl/sharedStrings.xml' => $this->buildSharedStringsXml($sharedStrings),
            'xl/worksheets/sheet1.xml' => $this->buildWorksheetXml($sheet1Rows, [14, 10, 12, 12, 76], ['A1:E1', 'A2:E2'], [1 => 26, 2 => 28], false),
            'xl/worksheets/sheet2.xml' => $this->buildWorksheetXml($sheet2Rows, [24, 70], [], [], false),
        ]);
    }

    /**
     * Impor Tujuan Pembelajaran dari Excel/CSV ke database.
     *
     * @return array{imported: int, updated: int, skipped: int}
     */
    public function importLearningGoalsFromFile(
        UploadedFile $file,
        int $subjectId,
        ?int $teacherId,
        string $defaultFase,
        string $defaultGrade,
        string $defaultSemester
    ): array {
        $sheets = $this->parseSpreadsheetSheets($file->getRealPath(), (string) $file->getClientOriginalName());
        $imported = 0;
        $updated = 0;
        $skipped = 0;

        foreach ($sheets as $rows) {
            foreach ($rows as $row) {
                $col0 = trim((string) ($row[0] ?? ''));
                $norm0 = $this->normalizeHeader($col0);
                if ($col0 === '' || str_contains($norm0, 'template') || str_contains($norm0, 'kode_tp') || str_contains($norm0, 'isi_kode')) {
                    continue;
                }

                // Dukungan format 5 kolom (Kode, Fase, Tingkat, Sem, Deskripsi) atau 2 kolom (Kode, Deskripsi)
                if (count($row) >= 5) {
                    $code = strtoupper($col0);
                    $fase = in_array(strtoupper(trim((string) ($row[1] ?? ''))), ['E', 'F'], true)
                        ? strtoupper(trim((string) $row[1]))
                        : $defaultFase;
                    $grade = trim((string) ($row[2] ?? '')) ?: $defaultGrade;
                    $semester = trim((string) ($row[3] ?? '')) ?: $defaultSemester;
                    $description = trim((string) ($row[4] ?? ''));
                } else {
                    $code = strtoupper($col0);
                    $fase = $defaultFase;
                    $grade = $defaultGrade;
                    $semester = $defaultSemester;
                    $description = trim((string) ($row[1] ?? ''));
                }

                if ($description === '' || mb_strlen($description) < 3) {
                    $skipped++;

                    continue;
                }

                $desc = lcfirst(ltrim($description));
                $existing = KurnasLearningGoal::where('subject_id', $subjectId)
                    ->where('fase', $fase)
                    ->where('grade', $grade)
                    ->where('semester', $semester)
                    ->where('code', $code)
                    ->first();

                if ($existing) {
                    $existing->update([
                        'description' => $desc,
                        'teacher_id' => $existing->teacher_id ?? $teacherId,
                        'is_active' => true,
                    ]);
                    $updated++;
                } else {
                    KurnasLearningGoal::create([
                        'subject_id' => $subjectId,
                        'teacher_id' => $teacherId,
                        'fase' => $fase,
                        'grade' => $grade,
                        'semester' => $semester,
                        'code' => $code,
                        'description' => $desc,
                        'is_active' => true,
                    ]);
                    $imported++;
                }
            }
            if ($imported > 0 || $updated > 0) {
                break;
            }
        }

        return compact('imported', 'updated', 'skipped');
    }

    /**
     * Hasilkan template Excel (.xlsx) nilai & catatan Kokurikuler resmi e-Rapor SMA v2025.1.
     */
    public function generateCocurricularTemplateXlsx(
        KurnasCocurricularProject $project,
        KurnasSetting $setting,
        Collection $students,
        Collection $existingScores
    ): string {
        $sharedStrings = [];
        $sharedIndex = [];
        $addStr = function (string $val) use (&$sharedStrings, &$sharedIndex): int {
            $clean = $this->sanitizeXmlText($val);
            if (! isset($sharedIndex[$clean])) {
                $sharedIndex[$clean] = count($sharedStrings);
                $sharedStrings[] = $clean;
            }

            return $sharedIndex[$clean];
        };

        $dims = array_values($project->target_dimensions ?? []);
        $is2025 = $setting->usesKokurikuler2025();
        $totalCols = 4 + count($dims) + 1;
        $lastColLetter = $this->colIndexToLetters($totalCols);

        $row1 = [['col' => 1, 'style' => 1, 'type' => 's', 'val' => $addStr("TEMPLATE NILAI KOKURIKULER - {$project->title}")]];
        $row2 = [['col' => 1, 'style' => 4, 'type' => 's', 'val' => $addStr($is2025
            ? 'Isi kolom dimensi dengan: 1 / Berkembang, 2 / Cakap, atau 3 / Mahir.'
            : 'Isi kolom dimensi dengan: MB, SB, BSH, atau SAB.')]];
        for ($c = 2; $c <= $totalCols; $c++) {
            $row1[] = ['col' => $c, 'style' => 1, 'type' => 'empty', 'val' => null];
            $row2[] = ['col' => $c, 'style' => 4, 'type' => 'empty', 'val' => null];
        }

        $row3 = [
            ['col' => 1, 'style' => 5, 'type' => 's', 'val' => $addStr('NO')],
            ['col' => 2, 'style' => 5, 'type' => 's', 'val' => $addStr('NISN')],
            ['col' => 3, 'style' => 5, 'type' => 's', 'val' => $addStr('NIS')],
            ['col' => 4, 'style' => 5, 'type' => 's', 'val' => $addStr('NAMA SISWA')],
        ];
        $colIdx = 5;
        $widths = [6, 15, 13, 32];
        foreach ($dims as $dim) {
            $row3[] = ['col' => $colIdx, 'style' => 5, 'type' => 's', 'val' => $addStr($dim)];
            $widths[] = 20;
            $colIdx++;
        }
        $row3[] = ['col' => $colIdx, 'style' => 5, 'type' => 's', 'val' => $addStr('DESKRIPSI KOKURIKULER')];
        $widths[] = 56;

        $sheet1Rows = [1 => $row1, 2 => $row2, 3 => $row3];
        $rNum = 4;
        foreach ($students->values() as $idx => $student) {
            $z = $rNum % 2 === 1;
            $sc = $existingScores->get($student->id);
            $cells = [
                ['col' => 1, 'style' => $z ? 11 : 8, 'type' => 'n', 'val' => $idx + 1],
                ['col' => 2, 'style' => $z ? 10 : 7, 'type' => 's', 'val' => $addStr((string) ($student->nisn ?? ''))],
                ['col' => 3, 'style' => $z ? 10 : 7, 'type' => 's', 'val' => $addStr((string) ($student->nis ?? ''))],
                ['col' => 4, 'style' => $z ? 9 : 6, 'type' => 's', 'val' => $addStr((string) $student->name)],
            ];
            $cNum = 5;
            foreach ($dims as $dim) {
                $rawPred = $sc?->dimension_scores[$dim] ?? ($is2025 ? 'Cakap' : 'BSH');
                $cells[] = [
                    'col' => $cNum,
                    'style' => $z ? 10 : 7,
                    'type' => 's',
                    'val' => $addStr(KurnasCocurricularProject::normalizePredicate((string) $rawPred, $is2025)),
                ];
                $cNum++;
            }
            $cells[] = [
                'col' => $cNum,
                'style' => $z ? 9 : 6,
                'type' => 's',
                'val' => $addStr((string) ($sc?->generated_description ?: $sc?->process_notes ?: '')),
            ];
            $sheet1Rows[$rNum] = $cells;
            $rNum++;
        }

        $sheet2Rows = [
            1 => [
                ['col' => 1, 'style' => 2, 'type' => 's', 'val' => $addStr('Kegiatan Kokurikuler')],
                ['col' => 2, 'style' => 3, 'type' => 's', 'val' => $addStr((string) $project->title)],
            ],
            2 => [
                ['col' => 1, 'style' => 2, 'type' => 's', 'val' => $addStr('Kode Predikat Resmi 2025')],
                ['col' => 2, 'style' => 3, 'type' => 's', 'val' => $addStr('1 = Berkembang, 2 = Cakap, 3 = Mahir')],
            ],
        ];

        return PurePhpZip::buildBinary([
            '[Content_Types].xml' => $this->buildContentTypesXml(),
            '_rels/.rels' => $this->buildRootRelsXml(),
            'xl/workbook.xml' => $this->buildWorkbookXml('Nilai Kokurikuler', 'Referensi Dimensi'),
            'xl/_rels/workbook.xml.rels' => $this->buildWorkbookRelsXml(),
            'xl/styles.xml' => $this->buildStylesXml(),
            'xl/sharedStrings.xml' => $this->buildSharedStringsXml($sharedStrings),
            'xl/worksheets/sheet1.xml' => $this->buildWorksheetXml($sheet1Rows, $widths, ["A1:{$lastColLetter}1", "A2:{$lastColLetter}2"], [1 => 26, 2 => 24, 3 => 28], false),
            'xl/worksheets/sheet2.xml' => $this->buildWorksheetXml($sheet2Rows, [28, 60], [], [], false),
        ]);
    }

    /**
     * Impor nilai Kokurikuler dari Excel/CSV.
     *
     * @return array{imported: int, skipped: int}
     */
    public function importCocurricularScoresFromFile(
        UploadedFile $file,
        KurnasCocurricularProject $project,
        KurnasSetting $setting,
        Collection $students
    ): array {
        $sheets = $this->parseSpreadsheetSheets($file->getRealPath(), (string) $file->getClientOriginalName());
        $lookup = $this->buildStudentLookup($students);
        $dims = array_values($project->target_dimensions ?? []);
        $is2025 = $setting->usesKokurikuler2025();

        $imported = 0;
        $skipped = 0;

        foreach ($sheets as $rows) {
            $headerIdx = null;
            $colMap = ['nisn' => null, 'nis' => null, 'nama' => null, 'desc' => null, 'dims' => []];

            foreach ($rows as $rIdx => $row) {
                $normRow = array_map(fn ($v) => $this->normalizeHeader((string) $v), $row);
                $hasNisOrName = in_array('nama_siswa', $normRow, true) || in_array('nama', $normRow, true) || in_array('nisn', $normRow, true);
                if (! $hasNisOrName) {
                    continue;
                }

                $headerIdx = $rIdx;
                foreach ($normRow as $cIdx => $norm) {
                    if ($norm === 'nisn') {
                        $colMap['nisn'] = $cIdx;
                    } elseif ($norm === 'nis') {
                        $colMap['nis'] = $cIdx;
                    } elseif ($norm === 'nama_siswa' || $norm === 'nama') {
                        $colMap['nama'] = $cIdx;
                    } elseif (str_contains($norm, 'deskripsi') || str_contains($norm, 'catatan')) {
                        $colMap['desc'] = $cIdx;
                    } else {
                        foreach ($dims as $dim) {
                            if ($this->normalizeHeader($dim) === $norm || str_contains($this->normalizeHeader($dim), $norm)) {
                                $colMap['dims'][$dim] = $cIdx;
                            }
                        }
                    }
                }
                break;
            }

            if ($headerIdx === null) {
                continue;
            }

            foreach ($rows as $rIdx => $row) {
                if ($rIdx <= $headerIdx) {
                    continue;
                }
                $student = $this->matchStudentFromRow($row, $colMap, $lookup);
                if (! $student) {
                    if (trim(implode('', $row)) !== '') {
                        $skipped++;
                    }

                    continue;
                }

                $dimScores = [];
                foreach ($dims as $dimIdx => $dim) {
                    $cIdx = $colMap['dims'][$dim] ?? (4 + $dimIdx);
                    $raw = trim((string) ($row[$cIdx] ?? ''));
                    if ($raw !== '') {
                        $dimScores[$dim] = KurnasCocurricularProject::normalizePredicate($raw, $is2025);
                    }
                }

                $desc = $colMap['desc'] !== null ? trim((string) ($row[$colMap['desc']] ?? '')) : '';

                $score = KurnasCocurricularScore::updateOrCreate(
                    [
                        'project_id' => $project->id,
                        'student_id' => $student->id,
                    ],
                    [
                        'dimension_scores' => $dimScores,
                        'process_notes' => $desc !== '' ? $desc : null,
                        'generated_description' => $desc !== '' ? $desc : null,
                    ]
                );

                if ($desc === '' && ! empty($dimScores)) {
                    $autoText = $score->buildAutoNarrative($project);
                    if ($autoText !== '') {
                        $score->update(['generated_description' => $autoText, 'process_notes' => $autoText]);
                    }
                }

                $imported++;
            }

            if ($imported > 0) {
                break;
            }
        }

        return compact('imported', 'skipped');
    }

    /**
     * Hasilkan file Excel (.xlsx) Leger Nilai Kelas untuk 1 semester aktif.
     *
     * @param  array<int, int|string>  $ranks
     */
    public function generateLegerSemesterXlsx(
        SchoolClass $schoolClass,
        KurnasSetting $setting,
        Collection $students,
        Collection $courseClasses,
        Collection $shortNames,
        Collection $scoresByStudent,
        Collection $homerooms,
        array $ranks,
        ?SchoolIdentity $identity = null
    ): string {
        $sharedStrings = [];
        $sharedIndex = [];

        $schoolClass->loadMissing(['homeroomTeacher']);
        $setting->loadMissing(['academicYear']);

        $schoolName = (string) ($identity?->school_name ?: 'SMA NEGERI 1 LENGKONG');
        $yearName = (string) ($setting->academicYear?->name ?? '2025/2026');
        $semesterLabel = (string) $setting->semester === '2' ? '2 (Genap)' : '1 (Ganjil)';
        $homeroomName = (string) ($schoolClass->homeroomTeacher?->name ?? '-');

        $headers = ['NO', 'NIS', 'NISN', 'NAMA PESERTA DIDIK'];
        $colWidths = [6, 14, 15, 34];
        foreach ($courseClasses as $cc) {
            $short = trim((string) ($shortNames->get($cc->subject_id) ?: ($cc->subject?->code ?: $cc->subject?->name ?: 'MAPEL')));
            $headers[] = $short;
            $colWidths[] = max(10, min(18, mb_strlen($short) + 4));
        }

        $tailHeaders = ['JUMLAH', 'RATA-RATA', 'RANK', 'S', 'I', 'A', 'STATUS'];
        $tailWidths = [10, 12, 8, 6, 6, 6, 18];
        $headers = array_merge($headers, $tailHeaders);
        $colWidths = array_merge($colWidths, $tailWidths);

        $totalCols = count($headers);
        $lastColLetter = $this->colIndexToLetters($totalCols);

        $rows = [];
        $rows[1] = [
            ['col' => 1, 'style' => 1, 'type' => 's', 'val' => $this->registerSharedString('LEGER NILAI HASIL BELAJAR - '.strtoupper((string) $schoolClass->name), $sharedStrings, $sharedIndex)],
        ];
        $rows[2] = [
            ['col' => 1, 'style' => 4, 'type' => 's', 'val' => $this->registerSharedString("{$schoolName} • Tahun Pelajaran {$yearName} • Semester {$semesterLabel} • Wali Kelas: {$homeroomName}", $sharedStrings, $sharedIndex)],
        ];
        for ($c = 2; $c <= $totalCols; $c++) {
            $rows[1][] = ['col' => $c, 'style' => 1, 'type' => 'empty', 'val' => null];
            $rows[2][] = ['col' => $c, 'style' => 4, 'type' => 'empty', 'val' => null];
        }

        $rows[4] = [];
        foreach ($headers as $idx => $hLabel) {
            $rows[4][] = [
                'col' => $idx + 1,
                'style' => 5,
                'type' => 's',
                'val' => $this->registerSharedString($hLabel, $sharedStrings, $sharedIndex),
            ];
        }

        $subjectTotals = [];
        $subjectCounts = [];
        $overallAvgSum = 0.0;
        $overallAvgCount = 0;

        $rowNum = 5;
        if ($students->isEmpty()) {
            $rows[$rowNum] = [
                ['col' => 1, 'style' => 7, 'type' => 's', 'val' => $this->registerSharedString('Belum ada peserta didik aktif di kelas ini.', $sharedStrings, $sharedIndex)],
            ];
            for ($c = 2; $c <= $totalCols; $c++) {
                $rows[$rowNum][] = ['col' => $c, 'style' => 7, 'type' => 'empty', 'val' => null];
            }
            $rowNum++;
        } else {
            foreach ($students->values() as $index => $st) {
                $z = $rowNum % 2 === 1;
                $stScores = $scoresByStudent->get($st->id, collect())->keyBy('course_class_id');
                $hr = $homerooms->get($st->id);

                $cells = [
                    ['col' => 1, 'style' => $z ? 11 : 8, 'type' => 'n', 'val' => $index + 1],
                    ['col' => 2, 'style' => $z ? 10 : 7, 'type' => 's', 'val' => $this->registerSharedString((string) ($st->nis ?: '-'), $sharedStrings, $sharedIndex)],
                    ['col' => 3, 'style' => $z ? 10 : 7, 'type' => 's', 'val' => $this->registerSharedString((string) ($st->nisn ?: '-'), $sharedStrings, $sharedIndex)],
                    ['col' => 4, 'style' => $z ? 9 : 6, 'type' => 's', 'val' => $this->registerSharedString((string) $st->name, $sharedStrings, $sharedIndex)],
                ];

                $colCursor = 5;
                $total = 0.0;
                $count = 0;
                foreach ($courseClasses as $cc) {
                    $val = $stScores->get($cc->id)?->score;
                    if ($val !== null) {
                        $rounded = round((float) $val, 2);
                        $total += $rounded;
                        $count++;
                        $subjectTotals[$cc->id] = ($subjectTotals[$cc->id] ?? 0.0) + $rounded;
                        $subjectCounts[$cc->id] = ($subjectCounts[$cc->id] ?? 0) + 1;
                        $cells[] = ['col' => $colCursor, 'style' => $z ? 11 : 8, 'type' => 'n', 'val' => $rounded];
                    } else {
                        $cells[] = ['col' => $colCursor, 'style' => $z ? 10 : 7, 'type' => 's', 'val' => $this->registerSharedString('-', $sharedStrings, $sharedIndex)];
                    }
                    $colCursor++;
                }

                $avg = $count > 0 ? round($total / $count, 2) : 0.0;
                if ($count > 0) {
                    $overallAvgSum += $avg;
                    $overallAvgCount++;
                }
                $rankVal = $ranks[$st->id] ?? '-';

                $cells[] = ['col' => $colCursor++, 'style' => $z ? 11 : 8, 'type' => 'n', 'val' => $count > 0 ? round($total, 2) : 0];
                $cells[] = ['col' => $colCursor++, 'style' => $z ? 11 : 8, 'type' => 'n', 'val' => $avg];
                if (is_int($rankVal) || is_float($rankVal)) {
                    $cells[] = ['col' => $colCursor++, 'style' => $z ? 11 : 8, 'type' => 'n', 'val' => $rankVal];
                } else {
                    $cells[] = ['col' => $colCursor++, 'style' => $z ? 10 : 7, 'type' => 's', 'val' => $this->registerSharedString((string) $rankVal, $sharedStrings, $sharedIndex)];
                }
                $cells[] = ['col' => $colCursor++, 'style' => $z ? 11 : 8, 'type' => 'n', 'val' => (int) ($hr?->sick ?? 0)];
                $cells[] = ['col' => $colCursor++, 'style' => $z ? 11 : 8, 'type' => 'n', 'val' => (int) ($hr?->permission ?? 0)];
                $cells[] = ['col' => $colCursor++, 'style' => $z ? 11 : 8, 'type' => 'n', 'val' => (int) ($hr?->absent ?? 0)];
                $cells[] = ['col' => $colCursor, 'style' => $z ? 10 : 7, 'type' => 's', 'val' => $this->registerSharedString((string) ($hr?->status_promotion ?: '-'), $sharedStrings, $sharedIndex)];

                $rows[$rowNum] = $cells;
                $rowNum++;
            }

            // Baris Rata-Rata Kelas
            $sumCells = [
                ['col' => 1, 'style' => 2, 'type' => 's', 'val' => $this->registerSharedString('RATA-RATA KELAS', $sharedStrings, $sharedIndex)],
                ['col' => 2, 'style' => 2, 'type' => 'empty', 'val' => null],
                ['col' => 3, 'style' => 2, 'type' => 'empty', 'val' => null],
                ['col' => 4, 'style' => 2, 'type' => 'empty', 'val' => null],
            ];
            $colCursor = 5;
            foreach ($courseClasses as $cc) {
                $cCnt = $subjectCounts[$cc->id] ?? 0;
                if ($cCnt > 0) {
                    $sumCells[] = ['col' => $colCursor, 'style' => 2, 'type' => 'n', 'val' => round(($subjectTotals[$cc->id] ?? 0.0) / $cCnt, 2)];
                } else {
                    $sumCells[] = ['col' => $colCursor, 'style' => 2, 'type' => 's', 'val' => $this->registerSharedString('-', $sharedStrings, $sharedIndex)];
                }
                $colCursor++;
            }
            $sumCells[] = ['col' => $colCursor++, 'style' => 2, 'type' => 's', 'val' => $this->registerSharedString('-', $sharedStrings, $sharedIndex)];
            $sumCells[] = ['col' => $colCursor++, 'style' => 2, 'type' => 'n', 'val' => $overallAvgCount > 0 ? round($overallAvgSum / $overallAvgCount, 2) : 0];
            while ($colCursor <= $totalCols) {
                $sumCells[] = ['col' => $colCursor++, 'style' => 2, 'type' => 'empty', 'val' => null];
            }
            $rows[$rowNum] = $sumCells;
        }

        $mergeRanges = ["A1:{$lastColLetter}1", "A2:{$lastColLetter}2"];
        if ($students->isEmpty()) {
            $mergeRanges[] = "A5:{$lastColLetter}5";
        } else {
            $mergeRanges[] = "A{$rowNum}:D{$rowNum}";
        }

        $sheet1Xml = $this->buildWorksheetXml($rows, $colWidths, $mergeRanges, [1 => 28, 2 => 20, 3 => 10, 4 => 26], 4);

        // Sheet 2: Referensi Mapel (Singkatan -> Nama Lengkap & Guru Pengampu)
        $sheet2Rows = [
            1 => [
                ['col' => 1, 'style' => 5, 'type' => 's', 'val' => $this->registerSharedString('KODE / SINGKATAN', $sharedStrings, $sharedIndex)],
                ['col' => 2, 'style' => 5, 'type' => 's', 'val' => $this->registerSharedString('NAMA MATA PELAJARAN', $sharedStrings, $sharedIndex)],
                ['col' => 3, 'style' => 5, 'type' => 's', 'val' => $this->registerSharedString('GURU PENGAMPU', $sharedStrings, $sharedIndex)],
                ['col' => 4, 'style' => 5, 'type' => 's', 'val' => $this->registerSharedString('KKTP', $sharedStrings, $sharedIndex)],
            ],
        ];
        $s2Row = 2;
        foreach ($courseClasses as $cc) {
            $z = $s2Row % 2 === 1;
            $short = trim((string) ($shortNames->get($cc->subject_id) ?: ($cc->subject?->code ?: $cc->subject?->name ?: 'MAPEL')));
            $sheet2Rows[$s2Row] = [
                ['col' => 1, 'style' => $z ? 10 : 7, 'type' => 's', 'val' => $this->registerSharedString($short, $sharedStrings, $sharedIndex)],
                ['col' => 2, 'style' => $z ? 9 : 6, 'type' => 's', 'val' => $this->registerSharedString((string) ($cc->subject?->name ?? '-'), $sharedStrings, $sharedIndex)],
                ['col' => 3, 'style' => $z ? 9 : 6, 'type' => 's', 'val' => $this->registerSharedString((string) ($cc->teacher?->name ?? '-'), $sharedStrings, $sharedIndex)],
                ['col' => 4, 'style' => $z ? 11 : 8, 'type' => 'n', 'val' => (float) ($cc->kktp ?? $cc->subject?->kkm ?? 75)],
            ];
            $s2Row++;
        }
        $sheet2Xml = $this->buildWorksheetXml($sheet2Rows, [20, 40, 34, 10], [], [1 => 24], 1);

        return $this->packageTwoSheetXlsx('Leger Semester', $sheet1Xml, 'Daftar Mata Pelajaran', $sheet2Xml, $sharedStrings);
    }

    /**
     * Hasilkan file Excel (.xlsx) Leger Nilai Semua Semester per kelas.
     *
     * @param  Collection<int, array{year_id: int, year_name: string, semester: string, key: string}>  $periods
     * @param  array<int, array<int, array<string, float|int|string|null>>>  $scoreIndex
     */
    public function generateLegerAllSemestersXlsx(
        SchoolClass $schoolClass,
        Collection $students,
        Collection $subjectGroups,
        Collection $periods,
        array $scoreIndex,
        ?SchoolIdentity $identity = null
    ): string {
        $sharedStrings = [];
        $sharedIndex = [];

        $schoolClass->loadMissing(['homeroomTeacher', 'academicYear']);
        $schoolName = (string) ($identity?->school_name ?: 'SMA NEGERI 1 LENGKONG');
        $homeroomName = (string) ($schoolClass->homeroomTeacher?->name ?? '-');

        $fixedCols = [
            ['label' => 'NO', 'width' => 6],
            ['label' => 'NIS', 'width' => 14],
            ['label' => 'NISN', 'width' => 15],
            ['label' => 'NAMA PESERTA DIDIK', 'width' => 34],
        ];

        $periodCount = max(1, $periods->count());
        $totalSubjectCols = $subjectGroups->count() * $periodCount;
        $totalCols = count($fixedCols) + $totalSubjectCols + 1;
        $lastColLetter = $this->colIndexToLetters($totalCols);

        $colWidths = array_column($fixedCols, 'width');
        $rows = [];
        $rows[1] = [
            ['col' => 1, 'style' => 1, 'type' => 's', 'val' => $this->registerSharedString('LEGER NILAI SEMUA SEMESTER - '.strtoupper((string) $schoolClass->name), $sharedStrings, $sharedIndex)],
        ];
        $rows[2] = [
            ['col' => 1, 'style' => 4, 'type' => 's', 'val' => $this->registerSharedString("{$schoolName} • Rekap Lintas Semester ({$periodCount} Periode) • Wali Kelas: {$homeroomName}", $sharedStrings, $sharedIndex)],
        ];
        for ($c = 2; $c <= $totalCols; $c++) {
            $rows[1][] = ['col' => $c, 'style' => 1, 'type' => 'empty', 'val' => null];
            $rows[2][] = ['col' => $c, 'style' => 4, 'type' => 'empty', 'val' => null];
        }

        $mergeRanges = ["A1:{$lastColLetter}1", "A2:{$lastColLetter}2"];
        $rows[4] = [];
        $rows[5] = [];

        foreach ($fixedCols as $idx => $fc) {
            $colNo = $idx + 1;
            $colLetter = $this->colIndexToLetters($colNo);
            $rows[4][] = ['col' => $colNo, 'style' => 5, 'type' => 's', 'val' => $this->registerSharedString($fc['label'], $sharedStrings, $sharedIndex)];
            $rows[5][] = ['col' => $colNo, 'style' => 5, 'type' => 'empty', 'val' => null];
            $mergeRanges[] = "{$colLetter}4:{$colLetter}5";
        }

        $colCursor = count($fixedCols) + 1;
        $slotKeys = [];
        foreach ($subjectGroups as $sg) {
            $short = trim((string) ($sg->short_name ?: ($sg->subject?->code ?: $sg->display_name)));
            $startCol = $colCursor;
            foreach ($periods as $pIdx => $p) {
                $semTag = $p['semester'] === '2' ? 'Gnp' : 'Gjl';
                $pLabel = "{$p['year_name']} {$semTag}";
                if ($pIdx === 0) {
                    $rows[4][] = ['col' => $colCursor, 'style' => 5, 'type' => 's', 'val' => $this->registerSharedString($short, $sharedStrings, $sharedIndex)];
                } else {
                    $rows[4][] = ['col' => $colCursor, 'style' => 5, 'type' => 'empty', 'val' => null];
                }
                $rows[5][] = ['col' => $colCursor, 'style' => 5, 'type' => 's', 'val' => $this->registerSharedString($pLabel, $sharedStrings, $sharedIndex)];
                $colWidths[] = max(12, min(18, mb_strlen($pLabel) + 3));
                $slotKeys[] = ['subject_id' => $sg->subject_id, 'period_key' => $p['key'], 'col' => $colCursor];
                $colCursor++;
            }
            $endCol = $colCursor - 1;
            if ($endCol > $startCol) {
                $mergeRanges[] = $this->colIndexToLetters($startCol).'4:'.$this->colIndexToLetters($endCol).'4';
            }
        }

        // Kolom terakhir: Rata-Rata Kumulatif
        $rows[4][] = ['col' => $colCursor, 'style' => 5, 'type' => 's', 'val' => $this->registerSharedString('RATA-RATA KUMULATIF', $sharedStrings, $sharedIndex)];
        $rows[5][] = ['col' => $colCursor, 'style' => 5, 'type' => 'empty', 'val' => null];
        $mergeRanges[] = "{$lastColLetter}4:{$lastColLetter}5";
        $colWidths[] = 18;

        $colTotals = [];
        $colCounts = [];
        $cumulativeSum = 0.0;
        $cumulativeCount = 0;

        $rowNum = 6;
        if ($students->isEmpty()) {
            $rows[$rowNum] = [
                ['col' => 1, 'style' => 7, 'type' => 's', 'val' => $this->registerSharedString('Belum ada peserta didik aktif di kelas ini.', $sharedStrings, $sharedIndex)],
            ];
            for ($c = 2; $c <= $totalCols; $c++) {
                $rows[$rowNum][] = ['col' => $c, 'style' => 7, 'type' => 'empty', 'val' => null];
            }
            $mergeRanges[] = "A{$rowNum}:{$lastColLetter}{$rowNum}";
        } else {
            foreach ($students->values() as $index => $st) {
                $z = $rowNum % 2 === 1;
                $cells = [
                    ['col' => 1, 'style' => $z ? 11 : 8, 'type' => 'n', 'val' => $index + 1],
                    ['col' => 2, 'style' => $z ? 10 : 7, 'type' => 's', 'val' => $this->registerSharedString((string) ($st->nis ?: '-'), $sharedStrings, $sharedIndex)],
                    ['col' => 3, 'style' => $z ? 10 : 7, 'type' => 's', 'val' => $this->registerSharedString((string) ($st->nisn ?: '-'), $sharedStrings, $sharedIndex)],
                    ['col' => 4, 'style' => $z ? 9 : 6, 'type' => 's', 'val' => $this->registerSharedString((string) $st->name, $sharedStrings, $sharedIndex)],
                ];

                $total = 0.0;
                $count = 0;
                foreach ($slotKeys as $slot) {
                    $val = $scoreIndex[$st->id][$slot['subject_id']][$slot['period_key']] ?? null;
                    if ($val !== null) {
                        $num = round((float) $val, 2);
                        $total += $num;
                        $count++;
                        $colTotals[$slot['col']] = ($colTotals[$slot['col']] ?? 0.0) + $num;
                        $colCounts[$slot['col']] = ($colCounts[$slot['col']] ?? 0) + 1;
                        $cells[] = ['col' => $slot['col'], 'style' => $z ? 11 : 8, 'type' => 'n', 'val' => $num];
                    } else {
                        $cells[] = ['col' => $slot['col'], 'style' => $z ? 10 : 7, 'type' => 's', 'val' => $this->registerSharedString('-', $sharedStrings, $sharedIndex)];
                    }
                }

                $avg = $count > 0 ? round($total / $count, 2) : 0.0;
                if ($count > 0) {
                    $cumulativeSum += $avg;
                    $cumulativeCount++;
                }
                $cells[] = ['col' => $totalCols, 'style' => $z ? 11 : 8, 'type' => 'n', 'val' => $avg];

                $rows[$rowNum] = $cells;
                $rowNum++;
            }

            // Baris Rata-Rata Kelas per periode & mapel
            $sumCells = [
                ['col' => 1, 'style' => 2, 'type' => 's', 'val' => $this->registerSharedString('RATA-RATA KELAS', $sharedStrings, $sharedIndex)],
                ['col' => 2, 'style' => 2, 'type' => 'empty', 'val' => null],
                ['col' => 3, 'style' => 2, 'type' => 'empty', 'val' => null],
                ['col' => 4, 'style' => 2, 'type' => 'empty', 'val' => null],
            ];
            foreach ($slotKeys as $slot) {
                $cnt = $colCounts[$slot['col']] ?? 0;
                if ($cnt > 0) {
                    $sumCells[] = ['col' => $slot['col'], 'style' => 2, 'type' => 'n', 'val' => round(($colTotals[$slot['col']] ?? 0.0) / $cnt, 2)];
                } else {
                    $sumCells[] = ['col' => $slot['col'], 'style' => 2, 'type' => 's', 'val' => $this->registerSharedString('-', $sharedStrings, $sharedIndex)];
                }
            }
            $sumCells[] = ['col' => $totalCols, 'style' => 2, 'type' => 'n', 'val' => $cumulativeCount > 0 ? round($cumulativeSum / $cumulativeCount, 2) : 0];
            $rows[$rowNum] = $sumCells;
            $mergeRanges[] = "A{$rowNum}:D{$rowNum}";
        }

        $sheet1Xml = $this->buildWorksheetXml($rows, $colWidths, $mergeRanges, [1 => 28, 2 => 20, 3 => 10, 4 => 24, 5 => 22], 5);

        // Sheet 2: Daftar Mapel & Periode
        $sheet2Rows = [
            1 => [
                ['col' => 1, 'style' => 5, 'type' => 's', 'val' => $this->registerSharedString('KODE / SINGKATAN', $sharedStrings, $sharedIndex)],
                ['col' => 2, 'style' => 5, 'type' => 's', 'val' => $this->registerSharedString('MATA PELAJARAN', $sharedStrings, $sharedIndex)],
                ['col' => 3, 'style' => 5, 'type' => 's', 'val' => $this->registerSharedString('KELOMPOK', $sharedStrings, $sharedIndex)],
            ],
        ];
        $s2Row = 2;
        foreach ($subjectGroups as $sg) {
            $z = $s2Row % 2 === 1;
            $short = trim((string) ($sg->short_name ?: ($sg->subject?->code ?: $sg->display_name)));
            $sheet2Rows[$s2Row] = [
                ['col' => 1, 'style' => $z ? 10 : 7, 'type' => 's', 'val' => $this->registerSharedString($short, $sharedStrings, $sharedIndex)],
                ['col' => 2, 'style' => $z ? 9 : 6, 'type' => 's', 'val' => $this->registerSharedString((string) ($sg->display_name ?: $sg->subject?->name ?: '-'), $sharedStrings, $sharedIndex)],
                ['col' => 3, 'style' => $z ? 10 : 7, 'type' => 's', 'val' => $this->registerSharedString((string) ($sg->group_name ?: '-'), $sharedStrings, $sharedIndex)],
            ];
            $s2Row++;
        }
        $sheet2Xml = $this->buildWorksheetXml($sheet2Rows, [20, 42, 28], [], [1 => 24], 1);

        return $this->packageTwoSheetXlsx('Leger Semua Semester', $sheet1Xml, 'Daftar Mapel & Periode', $sheet2Xml, $sharedStrings);
    }

    /**
     * Hasilkan file Excel (.xlsx) Laporan Nilai Jadi per kelas untuk akun Guru Mapel / Admin Kurikulum.
     */
    public function generateCourseScoreReportXlsx(
        CourseClass $courseClass,
        KurnasSetting $setting,
        Collection $students,
        Collection $learningGoals,
        Collection $existingScores,
        ?SchoolIdentity $identity = null
    ): string {
        $courseClass->loadMissing(['subject', 'schoolClass.homeroomTeacher', 'teacher', 'academicYear']);

        $schoolName = (string) ($identity?->school_name ?: 'SMA NEGERI 1 LENGKONG');
        $city = (string) ($identity?->city ?: 'Lengkong');
        $subjectName = (string) ($courseClass->subject->name ?? 'Mata Pelajaran');
        $className = (string) ($courseClass->schoolClass->name ?? 'Kelas');
        $teacherName = (string) ($courseClass->teacher->name ?? '-');
        $teacherNip = (string) ($courseClass->teacher->nip ?: '-');
        $academicYearName = (string) ($courseClass->academicYear->name ?? $setting->academicYear?->name ?? '2025/2026');
        $semesterLabel = (string) $setting->semester === '2' ? '2 (Genap)' : '1 (Ganjil)';
        $kktp = (float) ($courseClass->kktp ?? $courseClass->subject->kkm ?? 75);

        $scoredValues = [];
        $passedCount = 0;
        foreach ($students as $st) {
            $sc = $existingScores->get($st->id);
            if ($sc && $sc->score !== null) {
                $num = round((float) $sc->score, 2);
                $scoredValues[] = $num;
                if ($num >= $kktp) {
                    $passedCount++;
                }
            }
        }
        $gradedCount = count($scoredValues);
        $avgClass = $gradedCount > 0 ? round(array_sum($scoredValues) / $gradedCount, 2) : 0.0;
        $maxScore = $gradedCount > 0 ? max($scoredValues) : null;
        $minScore = $gradedCount > 0 ? min($scoredValues) : null;
        $passRate = $gradedCount > 0 ? round(($passedCount / $gradedCount) * 100, 1) : 0.0;

        $sharedStrings = [];
        $sharedIndex = [];
        $totalCols = 8;

        $rows = [];
        $rows[1] = [['col' => 1, 'style' => 1, 'type' => 's', 'val' => $this->registerSharedString(strtoupper($schoolName), $sharedStrings, $sharedIndex)]];
        $rows[2] = [['col' => 1, 'style' => 1, 'type' => 's', 'val' => $this->registerSharedString('DAFTAR NILAI AKHIR HASIL BELAJAR PESERTA DIDIK', $sharedStrings, $sharedIndex)]];
        for ($c = 2; $c <= $totalCols; $c++) {
            $rows[1][] = ['col' => $c, 'style' => 1, 'type' => 'empty', 'val' => null];
            $rows[2][] = ['col' => $c, 'style' => 1, 'type' => 'empty', 'val' => null];
        }

        $metaPairs = [
            3 => ['Mata Pelajaran', $subjectName, 'Kelas / Rombel', $className],
            4 => ['Guru Pengampu', $teacherName, 'Tahun / Semester', "{$academicYearName} • Sem {$semesterLabel}"],
            5 => ['KKTP Mapel', (string) $kktp, 'Rekap Ketuntasan', "{$gradedCount}/{$students->count()} Dinilai • {$passedCount} Tuntas ({$passRate}%)"],
        ];
        foreach ($metaPairs as $rIdx => [$l1, $v1, $l2, $v2]) {
            $rows[$rIdx] = [
                ['col' => 1, 'style' => 2, 'type' => 's', 'val' => $this->registerSharedString($l1, $sharedStrings, $sharedIndex)],
                ['col' => 2, 'style' => 3, 'type' => 's', 'val' => $this->registerSharedString($v1, $sharedStrings, $sharedIndex)],
                ['col' => 3, 'style' => 3, 'type' => 'empty', 'val' => null],
                ['col' => 4, 'style' => 3, 'type' => 'empty', 'val' => null],
                ['col' => 5, 'style' => 2, 'type' => 's', 'val' => $this->registerSharedString($l2, $sharedStrings, $sharedIndex)],
                ['col' => 6, 'style' => 3, 'type' => 's', 'val' => $this->registerSharedString($v2, $sharedStrings, $sharedIndex)],
                ['col' => 7, 'style' => 3, 'type' => 'empty', 'val' => null],
                ['col' => 8, 'style' => 3, 'type' => 'empty', 'val' => null],
            ];
        }

        $rows[6] = [['col' => 1, 'style' => 4, 'type' => 's', 'val' => $this->registerSharedString("Ketentuan: Peserta didik dengan Nilai Akhir >= {$kktp} dinyatakan Tuntas KKTP; Nilai < {$kktp} dinyatakan Perlu Bimbingan.", $sharedStrings, $sharedIndex)]];
        for ($c = 2; $c <= $totalCols; $c++) {
            $rows[6][] = ['col' => $c, 'style' => 4, 'type' => 'empty', 'val' => null];
        }

        $headers = ['NO', 'NIS', 'NISN', 'NAMA PESERTA DIDIK', 'L/P', 'NILAI AKHIR', 'STATUS KKTP', 'DESKRIPSI CAPAIAN KOMPETENSI'];
        $rows[7] = [];
        foreach ($headers as $idx => $hLabel) {
            $rows[7][] = ['col' => $idx + 1, 'style' => 5, 'type' => 's', 'val' => $this->registerSharedString($hLabel, $sharedStrings, $sharedIndex)];
        }

        $mergeRanges = [
            'A1:H1', 'A2:H2',
            'B3:D3', 'F3:H3',
            'B4:D4', 'F4:H4',
            'B5:D5', 'F5:H5',
            'A6:H6',
        ];
        $rowHeights = [1 => 26, 2 => 24, 3 => 20, 4 => 20, 5 => 20, 6 => 22, 7 => 26];

        $rowNum = 8;
        if ($students->isEmpty()) {
            $rows[$rowNum] = [
                ['col' => 1, 'style' => 7, 'type' => 's', 'val' => $this->registerSharedString('Belum ada peserta didik aktif pada kelas ini.', $sharedStrings, $sharedIndex)],
            ];
            for ($c = 2; $c <= $totalCols; $c++) {
                $rows[$rowNum][] = ['col' => $c, 'style' => 7, 'type' => 'empty', 'val' => null];
            }
            $mergeRanges[] = "A{$rowNum}:H{$rowNum}";
            $rowNum++;
        } else {
            foreach ($students->values() as $index => $st) {
                $z = $rowNum % 2 === 1;
                $sc = $existingScores->get($st->id);
                $scoreVal = $sc?->score;
                $statusText = 'Belum Diinput';
                if ($scoreVal !== null) {
                    $statusText = ((float) $scoreVal >= $kktp) ? 'Tuntas KKTP' : 'Perlu Bimbingan';
                }

                $descText = trim((string) ($sc?->full_description ?? ''));
                if ($descText === '') {
                    $descText = trim(implode(' ', array_filter([
                        $sc?->optimal_description,
                        $sc?->improvement_description,
                    ])));
                }
                if ($descText === '') {
                    $descText = '-';
                }

                $genderRaw = strtoupper(trim((string) ($st->gender ?? '')));
                $gender = str_starts_with($genderRaw, 'P') ? 'P' : (str_starts_with($genderRaw, 'L') ? 'L' : '-');

                $cells = [
                    ['col' => 1, 'style' => $z ? 11 : 8, 'type' => 'n', 'val' => $index + 1],
                    ['col' => 2, 'style' => $z ? 10 : 7, 'type' => 's', 'val' => $this->registerSharedString((string) ($st->nis ?: '-'), $sharedStrings, $sharedIndex)],
                    ['col' => 3, 'style' => $z ? 10 : 7, 'type' => 's', 'val' => $this->registerSharedString((string) ($st->nisn ?: '-'), $sharedStrings, $sharedIndex)],
                    ['col' => 4, 'style' => $z ? 9 : 6, 'type' => 's', 'val' => $this->registerSharedString((string) $st->name, $sharedStrings, $sharedIndex)],
                    ['col' => 5, 'style' => $z ? 10 : 7, 'type' => 's', 'val' => $this->registerSharedString($gender, $sharedStrings, $sharedIndex)],
                ];

                if ($scoreVal !== null) {
                    $cells[] = ['col' => 6, 'style' => $z ? 11 : 8, 'type' => 'n', 'val' => round((float) $scoreVal, 2)];
                } else {
                    $cells[] = ['col' => 6, 'style' => $z ? 10 : 7, 'type' => 's', 'val' => $this->registerSharedString('-', $sharedStrings, $sharedIndex)];
                }

                $cells[] = ['col' => 7, 'style' => $z ? 10 : 7, 'type' => 's', 'val' => $this->registerSharedString($statusText, $sharedStrings, $sharedIndex)];
                $cells[] = ['col' => 8, 'style' => $z ? 9 : 6, 'type' => 's', 'val' => $this->registerSharedString($descText, $sharedStrings, $sharedIndex)];

                $lineEstimate = max(1, (int) ceil(mb_strlen($descText) / 64));
                $rowHeights[$rowNum] = max(24, min(90, $lineEstimate * 16 + 8));
                $rows[$rowNum] = $cells;
                $rowNum++;
            }
        }

        // Statistik Kelas
        $statRows = [
            ['RATA-RATA NILAI KELAS', $gradedCount > 0 ? $avgClass : '-', ''],
            ['NILAI TERTINGGI', $maxScore !== null ? $maxScore : '-', ''],
            ['NILAI TERENDAH', $minScore !== null ? $minScore : '-', ''],
            ['KETUNTASAN KKTP', "{$passedCount} / {$students->count()} Siswa", $gradedCount > 0 ? "{$passRate}% dari {$gradedCount} siswa dinilai" : 'Belum ada nilai'],
        ];
        foreach ($statRows as [$sLabel, $sVal, $sNote]) {
            $statCells = [
                ['col' => 1, 'style' => 2, 'type' => 's', 'val' => $this->registerSharedString($sLabel, $sharedStrings, $sharedIndex)],
                ['col' => 2, 'style' => 2, 'type' => 'empty', 'val' => null],
                ['col' => 3, 'style' => 2, 'type' => 'empty', 'val' => null],
                ['col' => 4, 'style' => 2, 'type' => 'empty', 'val' => null],
                ['col' => 5, 'style' => 2, 'type' => 'empty', 'val' => null],
                is_numeric($sVal)
                    ? ['col' => 6, 'style' => 2, 'type' => 'n', 'val' => (float) $sVal]
                    : ['col' => 6, 'style' => 2, 'type' => 's', 'val' => $this->registerSharedString((string) $sVal, $sharedStrings, $sharedIndex)],
                ['col' => 7, 'style' => 3, 'type' => 's', 'val' => $this->registerSharedString($sNote, $sharedStrings, $sharedIndex)],
                ['col' => 8, 'style' => 3, 'type' => 'empty', 'val' => null],
            ];
            $rows[$rowNum] = $statCells;
            $mergeRanges[] = "A{$rowNum}:E{$rowNum}";
            $mergeRanges[] = "G{$rowNum}:H{$rowNum}";
            $rowHeights[$rowNum] = 20;
            $rowNum++;
        }

        // Blok Tanda Tangan Guru Mapel
        $sigStart = $rowNum + 1;
        $todayLabel = now()->translatedFormat('d F Y');
        $rows[$sigStart] = [
            ['col' => 7, 'style' => 3, 'type' => 's', 'val' => $this->registerSharedString("{$city}, {$todayLabel}", $sharedStrings, $sharedIndex)],
            ['col' => 8, 'style' => 3, 'type' => 'empty', 'val' => null],
        ];
        $rows[$sigStart + 1] = [
            ['col' => 7, 'style' => 3, 'type' => 's', 'val' => $this->registerSharedString('Guru Mata Pelajaran,', $sharedStrings, $sharedIndex)],
            ['col' => 8, 'style' => 3, 'type' => 'empty', 'val' => null],
        ];
        $rows[$sigStart + 4] = [
            ['col' => 7, 'style' => 2, 'type' => 's', 'val' => $this->registerSharedString($teacherName, $sharedStrings, $sharedIndex)],
            ['col' => 8, 'style' => 2, 'type' => 'empty', 'val' => null],
        ];
        $rows[$sigStart + 5] = [
            ['col' => 7, 'style' => 3, 'type' => 's', 'val' => $this->registerSharedString('NIP. '.$teacherNip, $sharedStrings, $sharedIndex)],
            ['col' => 8, 'style' => 3, 'type' => 'empty', 'val' => null],
        ];
        $mergeRanges[] = "G{$sigStart}:H{$sigStart}";
        $mergeRanges[] = 'G'.($sigStart + 1).':H'.($sigStart + 1);
        $mergeRanges[] = 'G'.($sigStart + 4).':H'.($sigStart + 4);
        $mergeRanges[] = 'G'.($sigStart + 5).':H'.($sigStart + 5);

        $sheet1Xml = $this->buildWorksheetXml($rows, [6, 14, 15, 32, 7, 13, 18, 68], $mergeRanges, $rowHeights, 7);

        // Sheet 2: Referensi Tujuan Pembelajaran (TP)
        $sheet2Rows = [
            1 => [
                ['col' => 1, 'style' => 5, 'type' => 's', 'val' => $this->registerSharedString('KODE TP', $sharedStrings, $sharedIndex)],
                ['col' => 2, 'style' => 5, 'type' => 's', 'val' => $this->registerSharedString('FASE', $sharedStrings, $sharedIndex)],
                ['col' => 3, 'style' => 5, 'type' => 's', 'val' => $this->registerSharedString('TINGKAT', $sharedStrings, $sharedIndex)],
                ['col' => 4, 'style' => 5, 'type' => 's', 'val' => $this->registerSharedString('SEMESTER', $sharedStrings, $sharedIndex)],
                ['col' => 5, 'style' => 5, 'type' => 's', 'val' => $this->registerSharedString('DESKRIPSI TUJUAN PEMBELAJARAN', $sharedStrings, $sharedIndex)],
            ],
        ];
        $s2Row = 2;
        if ($learningGoals->isEmpty()) {
            $sheet2Rows[2] = [
                ['col' => 1, 'style' => 7, 'type' => 's', 'val' => $this->registerSharedString('-', $sharedStrings, $sharedIndex)],
                ['col' => 2, 'style' => 7, 'type' => 's', 'val' => $this->registerSharedString('-', $sharedStrings, $sharedIndex)],
                ['col' => 3, 'style' => 7, 'type' => 's', 'val' => $this->registerSharedString('-', $sharedStrings, $sharedIndex)],
                ['col' => 4, 'style' => 7, 'type' => 's', 'val' => $this->registerSharedString((string) $setting->semester, $sharedStrings, $sharedIndex)],
                ['col' => 5, 'style' => 6, 'type' => 's', 'val' => $this->registerSharedString('Belum ada Tujuan Pembelajaran terdaftar pada semester ini.', $sharedStrings, $sharedIndex)],
            ];
        } else {
            foreach ($learningGoals as $tp) {
                $z = $s2Row % 2 === 1;
                $sheet2Rows[$s2Row] = [
                    ['col' => 1, 'style' => $z ? 10 : 7, 'type' => 's', 'val' => $this->registerSharedString((string) $tp->code, $sharedStrings, $sharedIndex)],
                    ['col' => 2, 'style' => $z ? 10 : 7, 'type' => 's', 'val' => $this->registerSharedString((string) ($tp->fase ?? '-'), $sharedStrings, $sharedIndex)],
                    ['col' => 3, 'style' => $z ? 10 : 7, 'type' => 's', 'val' => $this->registerSharedString((string) ($tp->grade ?? '-'), $sharedStrings, $sharedIndex)],
                    ['col' => 4, 'style' => $z ? 10 : 7, 'type' => 's', 'val' => $this->registerSharedString((string) ($tp->semester ?? $setting->semester), $sharedStrings, $sharedIndex)],
                    ['col' => 5, 'style' => $z ? 9 : 6, 'type' => 's', 'val' => $this->registerSharedString((string) $tp->description, $sharedStrings, $sharedIndex)],
                ];
                $s2Row++;
            }
        }
        $sheet2Xml = $this->buildWorksheetXml($sheet2Rows, [14, 10, 12, 12, 76], [], [1 => 24], 1);

        return $this->packageTwoSheetXlsx('Rekap Nilai Kelas', $sheet1Xml, 'Referensi TP', $sheet2Xml, $sharedStrings);
    }

    /**
     * @param  array<int, string>  $sharedStrings
     * @param  array<string, int>  $sharedIndex
     */
    protected function registerSharedString(string $val, array &$sharedStrings, array &$sharedIndex): int
    {
        $clean = $this->sanitizeXmlText($val);
        if (! isset($sharedIndex[$clean])) {
            $sharedIndex[$clean] = count($sharedStrings);
            $sharedStrings[] = $clean;
        }

        return $sharedIndex[$clean];
    }

    protected function sanitizeSheetName(string $name, string $fallback = 'Sheet1'): string
    {
        $clean = trim((string) preg_replace('/[\\\\\/\?\*\[\]:]/', '', $name));
        if ($clean === '') {
            $clean = $fallback;
        }

        return mb_substr($clean, 0, 31);
    }

    /**
     * @param  array<int, string>  $sharedStrings
     */
    protected function packageTwoSheetXlsx(
        string $sheet1Name,
        string $sheet1Xml,
        string $sheet2Name,
        string $sheet2Xml,
        array $sharedStrings
    ): string {
        return PurePhpZip::buildBinary([
            '[Content_Types].xml' => $this->buildContentTypesXml(),
            '_rels/.rels' => $this->buildRootRelsXml(),
            'xl/workbook.xml' => $this->buildWorkbookXml(
                $this->sanitizeSheetName($sheet1Name, 'Sheet1'),
                $this->sanitizeSheetName($sheet2Name, 'Referensi')
            ),
            'xl/_rels/workbook.xml.rels' => $this->buildWorkbookRelsXml(),
            'xl/styles.xml' => $this->buildStylesXml(),
            'xl/sharedStrings.xml' => $this->buildSharedStringsXml($sharedStrings),
            'xl/worksheets/sheet1.xml' => $sheet1Xml,
            'xl/worksheets/sheet2.xml' => $sheet2Xml,
        ]);
    }
}
