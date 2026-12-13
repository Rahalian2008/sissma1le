<?php

namespace App\Services;

use App\Models\CbtExam;
use App\Models\SchoolClass;
use App\Support\PurePhpZip;
use Illuminate\Support\Collection;

class CbtScoreExcelService
{
    /**
     * Hasilkan file Excel (.xlsx) resmi berisi 3 sheet: Rekap Nilai Ujian, Rekap Per Kelas, dan Analisis Butir Soal.
     */
    public function generateExamResultsXlsx(
        CbtExam $exam,
        Collection $sessions,
        ?SchoolClass $filterClass = null,
        ?string $filterRoom = null
    ): string {
        $exam->loadMissing(['subject', 'teacher.user', 'classes', 'questions']);

        $sharedStrings = [];
        $sharedStringIndex = [];
        $addStr = function (string $value) use (&$sharedStrings, &$sharedStringIndex): int {
            $clean = $this->sanitizeXmlText($value);
            if (! array_key_exists($clean, $sharedStringIndex)) {
                $sharedStringIndex[$clean] = count($sharedStrings);
                $sharedStrings[] = $clean;
            }

            return $sharedStringIndex[$clean];
        };

        $subjectName = (string) ($exam->subject?->name ?? 'Umum');
        $teacherName = (string) ($exam->teacher?->name ?? '-');
        $kkm = (float) ($exam->pass_percentage ?? 75.0);
        $totalQuestions = $exam->questions->count();
        $scopeParts = [];
        if ($filterClass) {
            $scopeParts[] = 'Kelas '.$filterClass->name;
        } else {
            $classNames = $exam->classes->pluck('name')->implode(', ');
            $scopeParts[] = $classNames !== '' ? 'Kelas: '.$classNames : 'Semua Kelas';
        }
        if ($filterRoom !== null && $filterRoom !== '') {
            $scopeParts[] = 'Ruang: '.$filterRoom;
        }
        $scopeLabel = implode(' | ', $scopeParts);

        $submittedSessions = $sessions->where('status', 'submitted');
        $submittedCount = $submittedSessions->count();
        $avgGrade = $submittedCount > 0 ? round((float) $submittedSessions->avg('final_grade'), 2) : 0.0;
        $maxGrade = $submittedCount > 0 ? round((float) $submittedSessions->max('final_grade'), 2) : 0.0;
        $minGrade = $submittedCount > 0 ? round((float) $submittedSessions->min('final_grade'), 2) : 0.0;
        $passCount = $submittedSessions->filter(fn ($s) => (float) $s->final_grade >= $kkm)->count();
        $passPercent = $submittedCount > 0 ? round(($passCount / $submittedCount) * 100, 1) : 0.0;

        // =========================================================================
        // SHEET 1: REKAP NILAI UJIAN (18 KOLOM)
        // =========================================================================
        $s1Cols = 18;
        $s1Rows = [];
        $s1Rows[1] = $this->makeBannerRow($s1Cols, 1, $addStr("REKAP HASIL & ANALISIS NILAI CBT - {$exam->title}"));

        $s1Rows[2] = [
            ['col' => 1, 'style' => 2, 'type' => 's', 'val' => $addStr('Mata Pelajaran')],
            ['col' => 2, 'style' => 2, 'type' => 'empty'],
            ['col' => 3, 'style' => 3, 'type' => 's', 'val' => $addStr(': '.$subjectName.' ('.$exam->type_label.')')],
            ['col' => 4, 'style' => 3, 'type' => 'empty'],
            ['col' => 5, 'style' => 3, 'type' => 'empty'],
            ['col' => 6, 'style' => 2, 'type' => 's', 'val' => $addStr('Guru Pengampu')],
            ['col' => 7, 'style' => 3, 'type' => 's', 'val' => $addStr(': '.$teacherName)],
            ['col' => 8, 'style' => 3, 'type' => 'empty'],
            ['col' => 9, 'style' => 2, 'type' => 's', 'val' => $addStr('KKM / KKTP')],
            ['col' => 10, 'style' => 3, 'type' => 's', 'val' => $addStr(': '.number_format($kkm, 1))],
            ['col' => 11, 'style' => 2, 'type' => 's', 'val' => $addStr('Jumlah Soal')],
            ['col' => 12, 'style' => 3, 'type' => 's', 'val' => $addStr(": {$totalQuestions} Butir")],
            ['col' => 13, 'style' => 2, 'type' => 's', 'val' => $addStr('Cakupan')],
            ['col' => 14, 'style' => 3, 'type' => 's', 'val' => $addStr(': '.$scopeLabel)],
            ['col' => 15, 'style' => 3, 'type' => 'empty'],
            ['col' => 16, 'style' => 3, 'type' => 'empty'],
            ['col' => 17, 'style' => 3, 'type' => 'empty'],
            ['col' => 18, 'style' => 3, 'type' => 'empty'],
        ];

        $s1Rows[3] = $this->makeBannerRow(
            $s1Cols,
            4,
            $addStr("Ringkasan: Total Peserta={$sessions->count()} | Selesai={$submittedCount} | Rata-rata={$avgGrade} | Tertinggi={$maxGrade} | Terendah={$minGrade} | Tuntas KKM={$passCount} ({$passPercent}%) | Diunduh: ".now()->format('d/m/Y H:i'))
        );

        $headers1 = [
            'NO', 'PERINGKAT', 'NIS', 'NISN', 'NAMA LENGKAP SISWA', 'KELAS / ROMBEL',
            'RUANG UJIAN', 'STATUS SESI', 'VALIDASI HADIR', 'WAKTU TTD HADIR',
            'PELANGGARAN', 'SOAL TERJAWAB', 'BENAR (OBJ)', 'SALAH (OBJ)',
            'SKOR MENTAH', 'NILAI AKHIR (0-100)', 'PREDIKAT', 'KETERANGAN KKM',
        ];
        $s1Rows[5] = $this->makeHeaderRow($headers1, $addStr);

        $rowNum = 6;
        $no = 1;
        $rank = 1;
        $firstDataRow = 6;

        if ($sessions->isEmpty()) {
            $s1Rows[$rowNum] = $this->makeBannerRow($s1Cols, 7, $addStr('Belum ada data peserta / sesi ujian pada filter yang dipilih.'));
            $lastDataRow = $rowNum;
        } else {
            foreach ($sessions->values() as $session) {
                $student = $session->student;
                $zebra = ($no % 2 === 0);
                $textLeft = $zebra ? 9 : 6;
                $textCenter = $zebra ? 10 : 7;
                $numCenter = $zebra ? 11 : 8;
                $scoreStyle = $zebra ? 13 : 12;

                $isSubmitted = $session->status === 'submitted';
                $finalGrade = round((float) ($session->final_grade ?? 0), 2);
                $isPassed = $isSubmitted && $finalGrade >= $kkm;

                if (! $isSubmitted) {
                    $statusLabel = match (true) {
                        (bool) $session->is_blocked => 'Terblokir',
                        $session->status === 'in_progress' => 'Sedang Mengerjakan',
                        $session->status === 'timed_out' => 'Waktu Habis',
                        default => 'Belum Mulai',
                    };
                    $rankVal = '-';
                    $predicate = '-';
                    $kkmStatus = 'BELUM SELESAI';
                    $kkmStyle = $textCenter;
                    $finalScoreStyle = $scoreStyle;
                } else {
                    $statusLabel = 'Selesai';
                    $rankVal = (string) ($rank++);
                    $predicate = match (true) {
                        $finalGrade >= 90 => 'A',
                        $finalGrade >= 80 => 'B',
                        $finalGrade >= $kkm => 'C',
                        default => 'D',
                    };
                    $kkmStatus = $isPassed ? 'TUNTAS' : 'REMEDIAL';
                    $kkmStyle = $isPassed ? 14 : 15;
                    $finalScoreStyle = $isPassed ? 14 : 15;
                }

                $attendanceValidated = (bool) ($session->attendance_validated ?? false)
                    || in_array($session->status, ['in_progress', 'submitted', 'blocked', 'timed_out'], true);
                $hasDrawnSig = ! empty($session->attendance_signature_data);
                $attendanceText = $attendanceValidated
                    ? ($hasDrawnSig ? 'TERVALIDASI (TTD)' : 'HADIR (SISTEM)')
                    : 'BELUM HADIR';
                $signedAtText = $session->attendance_signed_at?->format('d/m/Y H:i')
                    ?? ($session->started_at?->format('d/m/Y H:i') ?? '-');

                $answeredCount = $session->answers->whereNotNull('answer')->count();
                $totalCorrect = (int) ($session->total_correct ?? 0);
                $totalIncorrect = (int) ($session->total_incorrect ?? 0);
                $rawScore = round((float) ($session->total_score ?? 0), 2);

                $s1Rows[$rowNum] = [
                    ['col' => 1, 'style' => $numCenter, 'type' => 'n', 'val' => $no],
                    ['col' => 2, 'style' => $textCenter, 'type' => 's', 'val' => $addStr($rankVal)],
                    ['col' => 3, 'style' => $textCenter, 'type' => 's', 'val' => $addStr((string) ($student?->nis ?? '-'))],
                    ['col' => 4, 'style' => $textCenter, 'type' => 's', 'val' => $addStr((string) ($student?->nisn ?? '-'))],
                    ['col' => 5, 'style' => $textLeft, 'type' => 's', 'val' => $addStr((string) ($student?->name ?? 'Siswa #'.$session->student_id))],
                    ['col' => 6, 'style' => $textCenter, 'type' => 's', 'val' => $addStr((string) ($student?->schoolClass?->name ?? '-'))],
                    ['col' => 7, 'style' => $textCenter, 'type' => 's', 'val' => $addStr((string) ($session->room_name ?: 'Ruang 01'))],
                    ['col' => 8, 'style' => $textCenter, 'type' => 's', 'val' => $addStr($statusLabel)],
                    ['col' => 9, 'style' => $textCenter, 'type' => 's', 'val' => $addStr($attendanceText)],
                    ['col' => 10, 'style' => $textCenter, 'type' => 's', 'val' => $addStr($signedAtText)],
                    ['col' => 11, 'style' => $numCenter, 'type' => 'n', 'val' => (int) ($session->violation_count ?? 0)],
                    ['col' => 12, 'style' => $numCenter, 'type' => 'n', 'val' => $answeredCount],
                    ['col' => 13, 'style' => $numCenter, 'type' => 'n', 'val' => $totalCorrect],
                    ['col' => 14, 'style' => $numCenter, 'type' => 'n', 'val' => $totalIncorrect],
                    ['col' => 15, 'style' => $scoreStyle, 'type' => 'n', 'val' => $rawScore],
                    ['col' => 16, 'style' => $finalScoreStyle, 'type' => 'n', 'val' => $finalGrade],
                    ['col' => 17, 'style' => $textCenter, 'type' => 's', 'val' => $addStr($predicate)],
                    ['col' => 18, 'style' => $kkmStyle, 'type' => 's', 'val' => $addStr($kkmStatus)],
                ];

                $rowNum++;
                $no++;
            }

            $lastDataRow = $rowNum - 1;
            // Summary Statistics Rows using native Excel formulas
            $s1Rows[$rowNum] = $this->makeSummaryFormulaRow($s1Cols, $addStr, 'RATA-RATA NILAI AKHIR', "AVERAGE(P{$firstDataRow}:P{$lastDataRow})");
            $rowNum++;
            $s1Rows[$rowNum] = $this->makeSummaryFormulaRow($s1Cols, $addStr, 'NILAI TERTINGGI', "MAX(P{$firstDataRow}:P{$lastDataRow})");
            $rowNum++;
            $s1Rows[$rowNum] = $this->makeSummaryFormulaRow($s1Cols, $addStr, 'NILAI TERENDAH', "MIN(P{$firstDataRow}:P{$lastDataRow})");
        }

        $s1Widths = [6, 11, 14, 15, 32, 16, 15, 18, 19, 18, 12, 14, 12, 12, 14, 18, 11, 18];
        $s1Merges = [
            'A1:R1', 'C2:E2', 'G2:H2', 'N2:R2', 'A3:R3',
        ];
        if ($sessions->isEmpty()) {
            $s1Merges[] = 'A6:R6';
        } else {
            $summaryStart = $lastDataRow + 1;
            $s1Merges[] = "A{$summaryStart}:O{$summaryStart}";
            $s1Merges[] = 'A'.($summaryStart + 1).':O'.($summaryStart + 1);
            $s1Merges[] = 'A'.($summaryStart + 2).':O'.($summaryStart + 2);
        }

        // =========================================================================
        // SHEET 2: REKAP PER KELAS / ROMBEL
        // =========================================================================
        $s2Cols = 11;
        $s2Rows = [];
        $s2Rows[1] = $this->makeBannerRow($s2Cols, 1, $addStr("REKAP KETUNTASAN PER KELAS / ROMBEL - {$exam->title}"));
        $s2Rows[2] = $this->makeBannerRow($s2Cols, 4, $addStr("Mata Pelajaran: {$subjectName} | KKM: ".number_format($kkm, 1)));
        $s2Rows[4] = $this->makeHeaderRow([
            'NO', 'KELAS / ROMBEL', 'TERDAFTAR', 'HADIR / TTD', 'SELESAI UJIAN',
            'RATA-RATA', 'TERTINGGI', 'TERENDAH', 'TUNTAS KKM', 'REMEDIAL', '% TUNTAS',
        ], $addStr);

        $groupedByClass = $sessions->groupBy(fn ($s) => $s->student?->schoolClass?->name ?? 'Tanpa Kelas');
        $cRow = 5;
        $cNo = 1;
        foreach ($groupedByClass as $cName => $cSessions) {
            $zebra = ($cNo % 2 === 0);
            $tCenter = $zebra ? 10 : 7;
            $tLeft = $zebra ? 9 : 6;
            $nCenter = $zebra ? 11 : 8;
            $fNum = $zebra ? 13 : 12;

            $cSub = $cSessions->where('status', 'submitted');
            $cSubCount = $cSub->count();
            $cAttended = $cSessions->filter(fn ($s) => (bool) ($s->attendance_validated ?? false) || in_array($s->status, ['in_progress', 'submitted', 'blocked', 'timed_out'], true))->count();
            $cAvg = $cSubCount > 0 ? round((float) $cSub->avg('final_grade'), 2) : 0.0;
            $cMax = $cSubCount > 0 ? round((float) $cSub->max('final_grade'), 2) : 0.0;
            $cMin = $cSubCount > 0 ? round((float) $cSub->min('final_grade'), 2) : 0.0;
            $cPass = $cSub->filter(fn ($s) => (float) $s->final_grade >= $kkm)->count();
            $cRem = max(0, $cSubCount - $cPass);
            $cPct = $cSubCount > 0 ? round(($cPass / $cSubCount) * 100, 1) : 0.0;

            $s2Rows[$cRow] = [
                ['col' => 1, 'style' => $nCenter, 'type' => 'n', 'val' => $cNo],
                ['col' => 2, 'style' => $tLeft, 'type' => 's', 'val' => $addStr((string) $cName)],
                ['col' => 3, 'style' => $nCenter, 'type' => 'n', 'val' => $cSessions->count()],
                ['col' => 4, 'style' => $nCenter, 'type' => 'n', 'val' => $cAttended],
                ['col' => 5, 'style' => $nCenter, 'type' => 'n', 'val' => $cSubCount],
                ['col' => 6, 'style' => $fNum, 'type' => 'n', 'val' => $cAvg],
                ['col' => 7, 'style' => $fNum, 'type' => 'n', 'val' => $cMax],
                ['col' => 8, 'style' => $fNum, 'type' => 'n', 'val' => $cMin],
                ['col' => 9, 'style' => $nCenter, 'type' => 'n', 'val' => $cPass],
                ['col' => 10, 'style' => $nCenter, 'type' => 'n', 'val' => $cRem],
                ['col' => 11, 'style' => $fNum, 'type' => 'n', 'val' => $cPct],
            ];
            $cRow++;
            $cNo++;
        }
        $s2Widths = [6, 22, 13, 14, 15, 13, 13, 13, 13, 12, 12];
        $s2Merges = ['A1:K1', 'A2:K2'];

        // =========================================================================
        // SHEET 3: ANALISIS BUTIR SOAL
        // =========================================================================
        $s3Cols = 9;
        $s3Rows = [];
        $s3Rows[1] = $this->makeBannerRow($s3Cols, 1, $addStr("ANALISIS BUTIR SOAL - {$exam->title} ({$subjectName})"));
        $s3Rows[3] = $this->makeHeaderRow([
            'NO SOAL', 'TIPE SOAL', 'LEVEL KOGNITIF', 'KESUKARAN',
            'BOBOT', 'SISWA MENJAWAB', 'BENAR', 'SALAH / BELUM', '% KETERCAPAIAN',
        ], $addStr);

        $allAnswersByQuestion = $sessions->flatMap->answers->groupBy('cbt_exam_question_id');
        $qRow = 4;
        foreach ($exam->questions->values() as $qIdx => $question) {
            $zebra = (($qIdx + 1) % 2 === 0);
            $tCenter = $zebra ? 10 : 7;
            $nCenter = $zebra ? 11 : 8;
            $fNum = $zebra ? 13 : 12;

            $qAnswers = $allAnswersByQuestion->get($question->id, collect())->filter(fn ($a) => $a->answer !== null);
            $answeredTotal = $qAnswers->count();
            $correctTotal = $qAnswers->where('is_correct', true)->count();
            $wrongTotal = max(0, $answeredTotal - $correctTotal);
            $pct = $answeredTotal > 0 ? round(($correctTotal / $answeredTotal) * 100, 1) : 0.0;

            $s3Rows[$qRow] = [
                ['col' => 1, 'style' => $nCenter, 'type' => 'n', 'val' => (int) $question->question_number],
                ['col' => 2, 'style' => $tCenter, 'type' => 's', 'val' => $addStr((string) $question->question_type)],
                ['col' => 3, 'style' => $tCenter, 'type' => 's', 'val' => $addStr((string) ($question->cognitive_level ?? 'L2'))],
                ['col' => 4, 'style' => $tCenter, 'type' => 's', 'val' => $addStr((string) ($question->difficulty_level ?? 'sedang'))],
                ['col' => 5, 'style' => $fNum, 'type' => 'n', 'val' => round((float) ($question->score_weight ?? 1), 2)],
                ['col' => 6, 'style' => $nCenter, 'type' => 'n', 'val' => $answeredTotal],
                ['col' => 7, 'style' => $nCenter, 'type' => 'n', 'val' => $correctTotal],
                ['col' => 8, 'style' => $nCenter, 'type' => 'n', 'val' => $wrongTotal],
                ['col' => 9, 'style' => $fNum, 'type' => 'n', 'val' => $pct],
            ];
            $qRow++;
        }
        $s3Widths = [11, 24, 16, 15, 11, 18, 12, 17, 17];
        $s3Merges = ['A1:I1'];

        $sheets = ['Rekap Nilai Ujian', 'Rekap Per Kelas', 'Analisis Butir Soal'];

        return PurePhpZip::buildBinary([
            '[Content_Types].xml' => $this->buildContentTypesXml(count($sheets)),
            '_rels/.rels' => $this->buildRootRelsXml(),
            'xl/workbook.xml' => $this->buildWorkbookXml($sheets),
            'xl/_rels/workbook.xml.rels' => $this->buildWorkbookRelsXml(count($sheets)),
            'xl/styles.xml' => $this->buildStylesXml(),
            'xl/sharedStrings.xml' => $this->buildSharedStringsXml($sharedStrings),
            'xl/worksheets/sheet1.xml' => $this->buildWorksheetXml($s1Rows, $s1Widths, $s1Merges, [1 => 28, 3 => 22, 5 => 26], 5),
            'xl/worksheets/sheet2.xml' => $this->buildWorksheetXml($s2Rows, $s2Widths, $s2Merges, [1 => 26, 2 => 22, 4 => 24], 4),
            'xl/worksheets/sheet3.xml' => $this->buildWorksheetXml($s3Rows, $s3Widths, $s3Merges, [1 => 26, 3 => 24], 3),
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function makeBannerRow(int $colCount, int $style, int $sharedStringIdx): array
    {
        $row = [['col' => 1, 'style' => $style, 'type' => 's', 'val' => $sharedStringIdx]];
        for ($c = 2; $c <= $colCount; $c++) {
            $row[] = ['col' => $c, 'style' => $style, 'type' => 'empty'];
        }

        return $row;
    }

    /**
     * @param  array<int, string>  $labels
     * @return array<int, array<string, mixed>>
     */
    protected function makeHeaderRow(array $labels, callable $addStr): array
    {
        $row = [];
        foreach (array_values($labels) as $idx => $label) {
            $row[] = ['col' => $idx + 1, 'style' => 5, 'type' => 's', 'val' => $addStr($label)];
        }

        return $row;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function makeSummaryFormulaRow(int $colCount, callable $addStr, string $label, string $formula): array
    {
        $row = [['col' => 1, 'style' => 2, 'type' => 's', 'val' => $addStr($label)]];
        for ($c = 2; $c <= 15; $c++) {
            $row[] = ['col' => $c, 'style' => 2, 'type' => 'empty'];
        }
        $row[] = ['col' => 16, 'style' => 12, 'type' => 'f', 'val' => $formula];
        for ($c = 17; $c <= $colCount; $c++) {
            $row[] = ['col' => $c, 'style' => 2, 'type' => 'empty'];
        }

        return $row;
    }

    protected function buildContentTypesXml(int $sheetCount): string
    {
        $overrides = '';
        for ($i = 1; $i <= $sheetCount; $i++) {
            $overrides .= '<Override PartName="/xl/worksheets/sheet'.$i.'.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'."\n"
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .'<Override PartName="/xl/sharedStrings.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sharedStrings+xml"/>'
            .$overrides
            .'</Types>';
    }

    protected function buildRootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'."\n"
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>';
    }

    /**
     * @param  array<int, string>  $sheetNames
     */
    protected function buildWorkbookXml(array $sheetNames): string
    {
        $sheetsXml = '';
        foreach (array_values($sheetNames) as $idx => $name) {
            $num = $idx + 1;
            $safeName = mb_substr(str_replace([':', '\\', '/', '?', '*', '[', ']'], '-', $name), 0, 31);
            $sheetsXml .= '<sheet name="'.$this->xmlEscape($safeName).'" sheetId="'.$num.'" r:id="rId'.$num.'"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'."\n"
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<bookViews><workbookView xWindow="0" yWindow="0" windowWidth="24000" windowHeight="12000"/></bookViews>'
            .'<sheets>'.$sheetsXml.'</sheets>'
            .'<calcPr calcId="191029"/>'
            .'</workbook>';
    }

    protected function buildWorkbookRelsXml(int $sheetCount): string
    {
        $rels = '';
        for ($i = 1; $i <= $sheetCount; $i++) {
            $rels .= '<Relationship Id="rId'.$i.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet'.$i.'.xml"/>';
        }
        $styleId = $sheetCount + 1;
        $strId = $sheetCount + 2;
        $rels .= '<Relationship Id="rId'.$styleId.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';
        $rels .= '<Relationship Id="rId'.$strId.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/sharedStrings" Target="sharedStrings.xml"/>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'."\n"
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .$rels
            .'</Relationships>';
    }

    protected function buildStylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'."\n"
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<fonts count="8">'
            .'<font><sz val="10"/><color rgb="FF0F172A"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="12"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="10"/><color rgb="FF1E1B4B"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            .'<font><i/><sz val="9"/><color rgb="FF78350F"/><name val="Calibri"/></font>'
            .'<font><sz val="10"/><color rgb="FF0F172A"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="10"/><color rgb="FF065F46"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="10"/><color rgb="FF9F1239"/><name val="Calibri"/></font>'
            .'</fonts>'
            .'<fills count="9">'
            .'<fill><patternFill patternType="none"/></fill>'
            .'<fill><patternFill patternType="gray125"/></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FF1E3A8A"/></patternFill></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FF1D4ED8"/></patternFill></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFFEF3C7"/></patternFill></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFEEF2FF"/></patternFill></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFF8FAFC"/></patternFill></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFD1FAE5"/></patternFill></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFFFE4E6"/></patternFill></fill>'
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
            .'<left style="thin"><color rgb="FF1E3A8A"/></left>'
            .'<right style="thin"><color rgb="FF1E3A8A"/></right>'
            .'<top style="thin"><color rgb="FF1E3A8A"/></top>'
            .'<bottom style="thin"><color rgb="FF1E3A8A"/></bottom>'
            .'<diagonal/>'
            .'</border>'
            .'</borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="16">'
            // 0-11 match standard layout + 12/13 decimals + 14 green pass + 15 rose fail
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            .'<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            .'<xf numFmtId="0" fontId="2" fillId="5" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            .'<xf numFmtId="0" fontId="5" fillId="5" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            .'<xf numFmtId="0" fontId="4" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>'
            .'<xf numFmtId="0" fontId="3" fillId="3" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            .'<xf numFmtId="49" fontId="5" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>'
            .'<xf numFmtId="49" fontId="5" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            .'<xf numFmtId="0" fontId="5" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            .'<xf numFmtId="49" fontId="5" fillId="6" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>'
            .'<xf numFmtId="49" fontId="5" fillId="6" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            .'<xf numFmtId="0" fontId="5" fillId="6" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            .'<xf numFmtId="2" fontId="5" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            .'<xf numFmtId="2" fontId="5" fillId="6" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            .'<xf numFmtId="2" fontId="6" fillId="7" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            .'<xf numFmtId="2" fontId="7" fillId="8" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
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
        int $freezeHeaderRow = 0
    ): string {
        ksort($rows);
        $maxRow = ! empty($rows) ? max(array_keys($rows)) : 1;
        $maxColLetters = $this->colIndexToLetters(count($colWidths));

        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'."\n"
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<dimension ref="A1:'.$maxColLetters.$maxRow.'"/>'
            .'<sheetViews><sheetView workbookViewId="0">';

        if ($freezeHeaderRow > 0) {
            $topCellRow = $freezeHeaderRow + 1;
            $xml .= '<pane ySplit="'.$freezeHeaderRow.'" topLeftCell="A'.$topCellRow.'" activePane="bottomLeft" state="frozen"/>';
        }

        $xml .= '</sheetView></sheetViews>'
            .'<sheetFormatPr defaultRowHeight="19"/>'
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
                } elseif ($type === 'f') {
                    $xml .= '<c r="'.$ref.'" s="'.$style.'"><f>'.$this->xmlEscape((string) $cell['val']).'</f></c>';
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

    protected function colIndexToLetters(int $index): string
    {
        $letters = '';
        while ($index > 0) {
            $mod = ($index - 1) % 26;
            $letters = chr(65 + $mod).$letters;
            $index = (int) (($index - 1) / 26);
        }

        return $letters !== '' ? $letters : 'A';
    }

    protected function sanitizeXmlText(string $text): string
    {
        return (string) preg_replace('/[^\x{0009}\x{000A}\x{000D}\x{0020}-\x{D7FF}\x{E000}-\x{FFFD}]+/u', '', $text);
    }

    protected function xmlEscape(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
