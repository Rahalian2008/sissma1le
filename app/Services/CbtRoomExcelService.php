<?php

namespace App\Services;

use App\Models\CbtRoom;
use App\Models\Teacher;
use App\Support\PurePhpZip;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class CbtRoomExcelService extends CbtScoreExcelService
{
    /**
     * Hasilkan file template Microsoft Excel (.xlsx) untuk impor massal Master Ruang Ujian CBT.
     *
     * @param  Collection<int, CbtRoom>  $existingRooms
     * @param  Collection<int, Teacher>  $proctors
     */
    public function generateRoomImportTemplateXlsx(Collection $existingRooms, Collection $proctors): string
    {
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

        // =====================================================================
        // SHEET 1: TEMPLATE RUANG CBT (8 KOLOM, SIAP EDIT 22+ RUANG SEKALIGUS)
        // =====================================================================
        $s1Cols = 8;
        $s1Rows = [];
        $s1Rows[1] = $this->makeBannerRow(
            $s1Cols,
            1,
            $addStr('TEMPLATE IMPOR MASSAL MASTER RUANG UJIAN CBT (MICROSOFT EXCEL .XLSX)')
        );
        $s1Rows[2] = $this->makeBannerRow(
            $s1Cols,
            4,
            $addStr('PETUNJUK: Isi atau ubah data mulai baris ke-4. Kolom "Nama Ruang *" wajib diisi. Anda dapat langsung membuat 22 ruang atau menambah baris sebanyak kebutuhan. Nama Pengawas dapat disalin dari Sheet "Referensi Pengawas".')
        );
        $s1Rows[3] = $this->makeHeaderRow([
            'No',
            'Nama Ruang *',
            'Kode Ruang',
            'Lokasi / Gedung',
            'Kapasitas',
            'Nama Pengawas Ruang',
            'Catatan Ruang',
            'Status',
        ], $addStr);

        $existingByOrder = $existingRooms->values();
        $proctorList = $proctors->values();
        $rowCount = max(22, $existingByOrder->count());

        $rIdx = 4;
        for ($i = 0; $i < $rowCount; $i++) {
            /** @var CbtRoom|null $existing */
            $existing = $existingByOrder->get($i);
            $num = $i + 1;
            $numPad = sprintf('%02d', $num);

            if ($existing) {
                $roomName = $existing->name;
                $roomCode = (string) ($existing->code ?? ('R'.$numPad));
                $location = (string) ($existing->location ?? '');
                $capacity = (int) ($existing->capacity ?: 36);
                $proctorName = (string) ($existing->proctor_name ?? '');
                $notes = (string) ($existing->notes ?? '');
                $statusLabel = $existing->is_active ? 'AKTIF' : 'NONAKTIF';
            } else {
                $roomName = "Ruang {$numPad}";
                $roomCode = "R{$numPad}";
                $location = '';
                $capacity = 36;
                $proctorName = '';
                $notes = 'Siap digunakan ujian CBT';
                $statusLabel = 'AKTIF';
            }

            $zebra = $i % 2 === 1;
            $textLeftStyle = $zebra ? 9 : 6;
            $textCenterStyle = $zebra ? 10 : 7;
            $intStyle = $zebra ? 11 : 8;
            $statusStyle = $statusLabel === 'AKTIF' ? 14 : 15;

            $s1Rows[$rIdx] = [
                ['col' => 1, 'style' => $intStyle, 'type' => 'n', 'val' => $num],
                ['col' => 2, 'style' => $textLeftStyle, 'type' => 's', 'val' => $addStr($roomName)],
                ['col' => 3, 'style' => $textCenterStyle, 'type' => 's', 'val' => $addStr($roomCode)],
                ['col' => 4, 'style' => $textLeftStyle, 'type' => 's', 'val' => $addStr($location)],
                ['col' => 5, 'style' => $intStyle, 'type' => 'n', 'val' => $capacity],
                ['col' => 6, 'style' => $textLeftStyle, 'type' => 's', 'val' => $addStr($proctorName)],
                ['col' => 7, 'style' => $textLeftStyle, 'type' => 's', 'val' => $addStr($notes)],
                ['col' => 8, 'style' => $statusStyle, 'type' => 's', 'val' => $addStr($statusLabel)],
            ];
            $rIdx++;
        }

        $s1Widths = [6, 22, 14, 26, 12, 32, 28, 14];
        $s1Merges = ['A1:H1', 'A2:H2'];

        // =====================================================================
        // SHEET 2: REFERENSI PENGAWAS (DAFTAR GURU AKTIF)
        // =====================================================================
        $s2Cols = 3;
        $s2Rows = [];
        $s2Rows[1] = $this->makeBannerRow(
            $s2Cols,
            1,
            $addStr('DAFTAR REFERENSI NAMA GURU PENGAWAS UJIAN CBT')
        );
        $s2Rows[2] = $this->makeHeaderRow([
            'No',
            'Nama Lengkap Guru / Pengawas',
            'NIP / NUPTK',
        ], $addStr);

        if ($proctorList->isEmpty()) {
            $s2Rows[3] = [
                ['col' => 1, 'style' => 8, 'type' => 'n', 'val' => 1],
                ['col' => 2, 'style' => 6, 'type' => 's', 'val' => $addStr('Belum ada data guru aktif — silakan isi manual di Sheet 1')],
                ['col' => 3, 'style' => 7, 'type' => 's', 'val' => $addStr('-')],
            ];
        } else {
            foreach ($proctorList as $idx => $teacher) {
                $zebra = $idx % 2 === 1;
                $s2Rows[$idx + 3] = [
                    ['col' => 1, 'style' => $zebra ? 11 : 8, 'type' => 'n', 'val' => $idx + 1],
                    ['col' => 2, 'style' => $zebra ? 9 : 6, 'type' => 's', 'val' => $addStr((string) $teacher->name)],
                    ['col' => 3, 'style' => $zebra ? 10 : 7, 'type' => 's', 'val' => $addStr((string) ($teacher->nip ?: '-'))],
                ];
            }
        }

        $s2Widths = [6, 40, 26];
        $s2Merges = ['A1:C1'];

        $sheets = ['Template Ruang CBT', 'Referensi Pengawas'];

        return PurePhpZip::buildBinary([
            '[Content_Types].xml' => $this->buildContentTypesXml(count($sheets)),
            '_rels/.rels' => $this->buildRootRelsXml(),
            'xl/workbook.xml' => $this->buildWorkbookXml($sheets),
            'xl/_rels/workbook.xml.rels' => $this->buildWorkbookRelsXml(count($sheets)),
            'xl/styles.xml' => $this->buildStylesXml(),
            'xl/sharedStrings.xml' => $this->buildSharedStringsXml($sharedStrings),
            'xl/worksheets/sheet1.xml' => $this->buildWorksheetXml($s1Rows, $s1Widths, $s1Merges, [1 => 28, 2 => 34, 3 => 24], 3),
            'xl/worksheets/sheet2.xml' => $this->buildWorksheetXml($s2Rows, $s2Widths, $s2Merges, [1 => 26, 2 => 22], 2),
        ]);
    }

    /**
     * Parse file Excel (.xlsx/.xls/.csv) lalu buat atau perbarui Master Ruang Ujian secara massal.
     *
     * @return array{
     *     created: int,
     *     updated: int,
     *     skipped: int,
     *     deleted: int,
     *     total: int,
     *     errors: array<int, string>
     * }
     */
    public function parseAndImportRooms(
        string $filePath,
        string $originalFilename,
        KurnasScoreExcelService $excelReader,
        bool $replaceExisting = false
    ): array {
        $sheets = $excelReader->parseSpreadsheetSheets($filePath, $originalFilename);
        if (empty($sheets) || empty($sheets[0])) {
            throw new RuntimeException('File Excel kosong atau tidak memiliki data ruang yang dapat dibaca.');
        }

        $rows = $sheets[0];
        $detected = $this->detectRoomColumnsAndHeaderRow($rows);
        $startIdx = $detected['start_row_index'];
        $colMap = $detected['col_map'];

        $teacherNamesByLower = Schema::hasTable('teachers')
            ? Teacher::query()->where('is_active', true)->pluck('name')->mapWithKeys(
                fn (string $n): array => [mb_strtolower(trim($n)) => trim($n)]
            )->all()
            : [];

        $preparedRows = [];
        $skipped = 0;
        $errors = [];

        for ($i = $startIdx; $i < count($rows); $i++) {
            $row = $rows[$i];
            if (! is_array($row)) {
                continue;
            }

            $joined = trim(implode('', array_map(fn ($v): string => trim((string) $v), $row)));
            if ($joined === '') {
                continue;
            }

            $rawName = $this->cellString($row, $colMap['name'] ?? null);
            $rawCode = $this->cellString($row, $colMap['code'] ?? null);
            $rawLocation = $this->cellString($row, $colMap['location'] ?? null);
            $rawCapacity = $this->cellString($row, $colMap['capacity'] ?? null);
            $rawProctor = $this->cellString($row, $colMap['proctor_name'] ?? null);
            $rawNotes = $this->cellString($row, $colMap['notes'] ?? null);
            $rawStatus = $this->cellString($row, $colMap['status'] ?? null);

            $lowerName = mb_strtolower($rawName);
            if (
                $rawName === ''
                || str_starts_with($lowerName, 'template impor')
                || str_starts_with($lowerName, 'petunjuk:')
                || in_array($lowerName, ['nama ruang', 'nama ruang *', 'room name', 'ruang'], true)
            ) {
                $skipped++;

                continue;
            }

            $name = mb_substr($rawName, 0, 80);
            $code = $rawCode !== '' ? mb_substr(strtoupper(preg_replace('/\s+/', '', $rawCode) ?? $rawCode), 0, 30) : null;
            $location = $rawLocation !== '' ? mb_substr($rawLocation, 0, 120) : null;
            $capacity = is_numeric($rawCapacity) ? max(1, min(200, (int) round((float) $rawCapacity))) : 36;

            $proctorName = null;
            if ($rawProctor !== '') {
                $proctorClean = mb_substr($rawProctor, 0, 120);
                $proctorName = $teacherNamesByLower[mb_strtolower($proctorClean)] ?? $proctorClean;
            }

            $notes = $rawNotes !== '' ? mb_substr($rawNotes, 0, 500) : null;

            $isActive = true;
            if ($rawStatus !== '') {
                $stUpper = strtoupper($rawStatus);
                if (in_array($stUpper, ['NONAKTIF', 'NON-AKTIF', 'TIDAK AKTIF', 'INACTIVE', '0', 'NO', 'TIDAK'], true)) {
                    $isActive = false;
                }
            }

            $preparedRows[] = [
                'row_num' => $i + 1,
                'name' => $name,
                'code' => $code,
                'location' => $location,
                'capacity' => $capacity,
                'proctor_name' => $proctorName,
                'notes' => $notes,
                'is_active' => $isActive,
            ];
        }

        $created = 0;
        $updated = 0;
        $deleted = 0;

        if (! empty($preparedRows)) {
            DB::transaction(function () use ($preparedRows, $replaceExisting, &$created, &$updated, &$skipped, &$deleted, &$errors): void {
                if ($replaceExisting) {
                    $deleted = CbtRoom::count();
                    if (Schema::hasTable('cbt_room_students')) {
                        DB::table('cbt_room_students')->delete();
                    }
                    CbtRoom::query()->delete();
                }

                $nextSortOrder = (int) (CbtRoom::max('sort_order') ?? 0) + 1;

                foreach ($preparedRows as $item) {
                    $existingRoom = null;
                    if ($item['code'] !== null) {
                        $existingRoom = CbtRoom::query()->where('code', $item['code'])->first();
                    }
                    if (! $existingRoom) {
                        $existingRoom = CbtRoom::query()
                            ->whereRaw('LOWER(name) = ?', [mb_strtolower($item['name'])])
                            ->first();
                    }

                    if ($item['code'] !== null && $existingRoom) {
                        $codeOwner = CbtRoom::query()->where('code', $item['code'])->where('id', '!=', $existingRoom->id)->first();
                        if ($codeOwner) {
                            $errors[] = "Baris {$item['row_num']} ({$item['name']}): Kode ruang '{$item['code']}' sudah digunakan oleh '{$codeOwner->name}'.";
                            $skipped++;

                            continue;
                        }
                    }

                    if ($existingRoom) {
                        $existingRoom->update([
                            'name' => $item['name'],
                            'code' => $item['code'] !== null ? $item['code'] : $existingRoom->code,
                            'location' => $item['location'],
                            'capacity' => $item['capacity'],
                            'proctor_name' => $item['proctor_name'],
                            'notes' => $item['notes'] !== null ? $item['notes'] : $existingRoom->notes,
                            'is_active' => $item['is_active'],
                        ]);
                        $updated++;
                    } else {
                        CbtRoom::create([
                            'name' => $item['name'],
                            'code' => $item['code'],
                            'location' => $item['location'],
                            'capacity' => $item['capacity'],
                            'proctor_name' => $item['proctor_name'],
                            'notes' => $item['notes'],
                            'sort_order' => $nextSortOrder++,
                            'is_active' => $item['is_active'],
                        ]);
                        $created++;
                    }
                }
            });
        }

        return [
            'created' => $created,
            'updated' => $updated,
            'skipped' => $skipped,
            'deleted' => $deleted,
            'total' => $created + $updated,
            'errors' => $errors,
        ];
    }

    /**
     * Deteksi baris header dan indeks kolom secara fleksibel (mendukung template resmi maupun tabel Excel sederhana).
     *
     * @param  array<int, array<int, string>>  $rows
     * @return array{start_row_index: int, col_map: array<string, int>}
     */
    protected function detectRoomColumnsAndHeaderRow(array $rows): array
    {
        $maxScan = min(15, count($rows));
        $bestMatch = null;
        $bestScore = 0;

        for ($r = 0; $r < $maxScan; $r++) {
            $row = $rows[$r] ?? [];
            if (! is_array($row)) {
                continue;
            }

            $nonEmptyCells = array_filter($row, fn ($c): bool => trim((string) $c) !== '');
            if (empty($nonEmptyCells)) {
                continue;
            }

            $colMap = [];
            foreach ($row as $colIdx => $cell) {
                $rawCell = trim((string) $cell);
                if ($rawCell === '' || mb_strlen($rawCell) > 45) {
                    continue;
                }

                $norm = trim((string) preg_replace('/[*:\(\)]+/', ' ', mb_strtolower($rawCell)));
                $norm = trim((string) preg_replace('/\s+/', ' ', $norm));

                if ($norm === '' || str_starts_with($norm, 'petunjuk') || str_starts_with($norm, 'template ')) {
                    continue;
                }

                if (str_contains($norm, 'nama ruang') || $norm === 'ruang' || $norm === 'room name' || $norm === 'name') {
                    $colMap['name'] = (int) $colIdx;
                } elseif (str_contains($norm, 'kode')) {
                    $colMap['code'] = (int) $colIdx;
                } elseif (str_contains($norm, 'lokasi') || str_contains($norm, 'gedung') || $norm === 'location') {
                    $colMap['location'] = (int) $colIdx;
                } elseif (str_contains($norm, 'kapasitas') || $norm === 'kap' || $norm === 'capacity' || str_contains($norm, 'kuota')) {
                    $colMap['capacity'] = (int) $colIdx;
                } elseif (str_contains($norm, 'pengawas') || str_contains($norm, 'proktor') || str_contains($norm, 'proctor')) {
                    $colMap['proctor_name'] = (int) $colIdx;
                } elseif (str_contains($norm, 'catatan') || str_contains($norm, 'keterangan') || $norm === 'notes') {
                    $colMap['notes'] = (int) $colIdx;
                } elseif (str_contains($norm, 'status') || $norm === 'aktif' || $norm === 'is_active') {
                    $colMap['status'] = (int) $colIdx;
                }
            }

            $score = count($colMap);
            if (isset($colMap['name']) && $score > $bestScore) {
                $bestScore = $score;
                $bestMatch = [
                    'start_row_index' => $r + 1,
                    'col_map' => $colMap,
                ];
            }
        }

        if ($bestMatch !== null) {
            return $bestMatch;
        }

        // Fallback apabila guru langsung mengisi daftar tanpa baris header
        $firstNonEmpty = $rows[0] ?? [];
        $looksNumericFirstCol = isset($firstNonEmpty[0]) && is_numeric(trim((string) $firstNonEmpty[0]));

        if ($looksNumericFirstCol) {
            return [
                'start_row_index' => 0,
                'col_map' => [
                    'name' => 1,
                    'code' => 2,
                    'location' => 3,
                    'capacity' => 4,
                    'proctor_name' => 5,
                    'notes' => 6,
                    'status' => 7,
                ],
            ];
        }

        return [
            'start_row_index' => 0,
            'col_map' => [
                'name' => 0,
                'code' => 1,
                'location' => 2,
                'capacity' => 3,
                'proctor_name' => 4,
                'notes' => 5,
                'status' => 6,
            ],
        ];
    }

    /**
     * @param  array<int, string>  $row
     */
    protected function cellString(array $row, ?int $index): string
    {
        if ($index === null || ! array_key_exists($index, $row)) {
            return '';
        }

        return trim((string) $row[$index]);
    }
}
