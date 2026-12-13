<?php

namespace App\Services;

use App\Models\CourseClass;
use App\Models\CurriculumTimetable;
use App\Models\CurriculumTimetableAllocation;
use App\Models\CurriculumTimetableEntry;
use App\Models\CurriculumTimetablePeriod;
use App\Models\LmsSubjectAttendance;
use App\Models\SchoolBell;
use App\Models\SchoolSetting;
use App\Models\Subject;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class CurriculumTimetableService
{
    /**
     * Buat paket struktur jam pelajaran harian sesuai preset resmi atau standar Permendikdasmen 13/2025.
     */
    public function seedPresetPeriods(CurriculumTimetable $timetable, string $presetKey = 'sman1_47jp'): int
    {
        $rows = match ($presetKey) {
            'permendikdasmen_45jp' => $this->buildPermendikdasmen45JpPreset(),
            default => $this->buildSman1Lengkong47JpPreset(),
        };

        DB::transaction(function () use ($timetable, $rows, $presetKey): void {
            $timetable->entries()->delete();
            $timetable->periods()->delete();

            foreach ($rows as $row) {
                $timetable->periods()->create($row);
            }

            $timetable->update(['preset_key' => $presetKey]);
        });

        return count($rows);
    }

    /**
     * Rekomendasi beban JP mingguan resmi SMA berdasarkan Permendikdasmen No. 13 Tahun 2025.
     */
    public static function recommendedWeeklyJp(Subject $subject, string $grade = 'X'): int
    {
        $name = strtolower(trim($subject->name));
        $gradeUpper = strtoupper(trim($grade));
        $isPhaseE = in_array($gradeUpper, ['X', '10'], true);

        if (str_contains($name, 'agama')) {
            return 2;
        }
        if (str_contains($name, 'pancasila')) {
            return 2;
        }
        if (str_contains($name, 'bahasa indonesia tingkat lanjut')) {
            return 5;
        }
        if (str_contains($name, 'bahasa indonesia')) {
            return 3;
        }
        if (str_contains($name, 'matematika tingkat lanjut') || str_contains($name, 'matematika lanjut')) {
            return 5;
        }
        if (str_contains($name, 'matematika')) {
            return 3;
        }
        if (str_contains($name, 'bahasa inggris tingkat lanjut')) {
            return 5;
        }
        if (str_contains($name, 'bahasa inggris')) {
            return 3;
        }
        if (str_contains($name, 'pjok') || str_contains($name, 'jasmani')) {
            return 2;
        }
        if (str_contains($name, 'sejarah')) {
            return 2;
        }
        if (str_contains($name, 'seni')) {
            return 2;
        }
        if (str_contains($name, 'sunda') || str_contains($name, 'plh') || str_contains($name, 'muatan lokal')) {
            return 2;
        }
        if (str_contains($name, 'prakarya') || str_contains($name, 'pkwu')) {
            return 2;
        }
        if (str_contains($name, 'informatika')) {
            return $isPhaseE ? 2 : 5;
        }

        // Mapel IPA/IPS/Pilihan: 2 JP per rumpun di Fase E (X), atau 5 JP Pilihan di Fase F (XI/XII)
        return $isPhaseE ? 2 : 5;
    }

    /**
     * Tarik daftar pengampu mapel-rombel dari CourseClass Master Data menjadi alokasi jadwal (tanpa duplikasi).
     *
     * @return array{created: int, updated: int}
     */
    public function syncAllocationsFromCourseClasses(CurriculumTimetable $timetable, bool $useStandardJp = true): array
    {
        $courses = CourseClass::with(['subject', 'schoolClass'])
            ->where('academic_year_id', $timetable->academic_year_id)
            ->where('is_active', true)
            ->whereNotNull('teacher_id')
            ->get();

        $created = 0;
        $updated = 0;

        DB::transaction(function () use ($timetable, $courses, $useStandardJp, &$created, &$updated): void {
            foreach ($courses as $course) {
                if (! $course->schoolClass || ! $course->subject || ! $course->teacher_id) {
                    continue;
                }

                $jp = $useStandardJp
                    ? self::recommendedWeeklyJp($course->subject, (string) $course->schoolClass->grade)
                    : 2;
                $maxPerDay = $jp >= 3 ? min(3, $jp) : $jp;
                if ($jp === 4) {
                    $maxPerDay = 2;
                } elseif ($jp === 5) {
                    $maxPerDay = 3;
                }

                $existing = CurriculumTimetableAllocation::where([
                    'timetable_id' => $timetable->id,
                    'school_class_id' => $course->class_id,
                    'subject_id' => $course->subject_id,
                    'teacher_id' => $course->teacher_id,
                ])->first();

                if ($existing) {
                    $existing->update(['course_class_id' => $course->id]);
                    $updated++;
                } else {
                    CurriculumTimetableAllocation::create([
                        'timetable_id' => $timetable->id,
                        'school_class_id' => $course->class_id,
                        'subject_id' => $course->subject_id,
                        'teacher_id' => $course->teacher_id,
                        'course_class_id' => $course->id,
                        'weekly_jp' => $jp,
                        'max_jp_per_day' => $maxPerDay,
                        'requires_contiguous' => true,
                        'priority' => $jp >= 4 ? 50 : ($jp === 3 ? 80 : 100),
                    ]);
                    $created++;
                }
            }
        });

        return compact('created', 'updated');
    }

    /**
     * Salin alokasi beban jam mengajar guru dari versi jadwal kurikulum lain (tanpa menimba dari LMS).
     */
    public function copyAllocationsFromTimetable(CurriculumTimetable $target, CurriculumTimetable $source): int
    {
        $sourceAllocations = $source->allocations()->get();
        $copied = 0;

        DB::transaction(function () use ($target, $sourceAllocations, &$copied): void {
            foreach ($sourceAllocations as $alloc) {
                CurriculumTimetableAllocation::updateOrCreate(
                    [
                        'timetable_id' => $target->id,
                        'school_class_id' => $alloc->school_class_id,
                        'subject_id' => $alloc->subject_id,
                        'teacher_id' => $alloc->teacher_id,
                    ],
                    [
                        'room_id' => $alloc->room_id,
                        'weekly_jp' => $alloc->weekly_jp,
                        'max_jp_per_day' => $alloc->max_jp_per_day,
                        'block_pattern' => $alloc->block_pattern,
                        'blocked_slots' => $alloc->blocked_slots,
                        'preferred_days' => $alloc->preferred_days,
                        'requires_contiguous' => $alloc->requires_contiguous,
                        'priority' => $alloc->priority,
                    ]
                );
                $copied++;
            }
        });

        return $copied;
    }

    /**
     * Mesin Penjadwalan Anti-Bentrok Otomatis (Constraint Satisfaction + MRV + Single-Swap Local Repair).
     * Menjamin 0 bentrok Guru, 0 bentrok Kelas, 0 bentrok Ruangan, & mematuhi blokir/istirahat.
     *
     * @return array{
     *   placed_jp: int,
     *   target_jp: int,
     *   locked_jp: int,
     *   unplaced_blocks: array<int, array<string, mixed>>,
     *   conflicts_count: int
     * }
     */
    public function generateTimetable(CurriculumTimetable $timetable, bool $preserveLocked = true): array
    {
        $periods = $timetable->periods()
            ->orderBy('day')
            ->orderBy('sort_order')
            ->get();

        $kbmSlotsByDay = $this->buildDayContiguousKbmMap($periods);
        $allocations = $timetable->allocations()
            ->with(['schoolClass', 'subject', 'teacher', 'room'])
            ->get();

        $summary = [
            'placed_jp' => 0,
            'target_jp' => (int) $allocations->sum('weekly_jp'),
            'locked_jp' => 0,
            'unplaced_blocks' => [],
            'conflicts_count' => 0,
        ];

        if ($allocations->isEmpty() || empty($kbmSlotsByDay)) {
            $timetable->update([
                'last_generated_at' => now(),
                'generation_summary' => $summary,
            ]);

            return $summary;
        }

        DB::transaction(function () use ($timetable, $allocations, $kbmSlotsByDay, $preserveLocked, &$summary): void {
            if ($preserveLocked) {
                $timetable->entries()->where('is_locked', false)->delete();
            } else {
                $timetable->entries()->delete();
            }

            $lockedEntries = $preserveLocked
                ? $timetable->entries()->where('is_locked', true)->get()
                : collect();

            $classOccupied = [];
            $teacherOccupied = [];
            $teacherTimes = [];
            $roomOccupied = [];
            $allocLockedJp = [];
            $allocDaysUsed = [];
            $teacherDailyLoad = [];
            $slotEntriesByClass = [];
            $virtualEntries = [];

            foreach ($lockedEntries as $le) {
                $day = (string) $le->day;
                $pNum = (int) $le->period_number;
                $cId = (int) $le->school_class_id;
                $tId = (int) $le->teacher_id;
                $rId = $le->room_id ? (int) $le->room_id : null;

                $classOccupied[$cId][$day][$pNum] = true;
                $teacherOccupied[$tId][$day][$pNum] = true;
                $teacherTimes[$tId][$day][] = [$this->toMin($le->start_time), $this->toMin($le->end_time)];
                if ($rId) {
                    $roomOccupied[$rId][$day][$pNum] = true;
                }
                if ($le->allocation_id) {
                    $allocLockedJp[$le->allocation_id] = ($allocLockedJp[$le->allocation_id] ?? 0) + 1;
                    $allocDaysUsed[$le->allocation_id][$day] = ($allocDaysUsed[$le->allocation_id][$day] ?? 0) + 1;
                }
                $teacherDailyLoad[$tId][$day] = ($teacherDailyLoad[$tId][$day] ?? 0) + 1;
                $summary['locked_jp']++;
            }

            // Hitung kepadatan beban guru & kelas untuk pengurutan MRV (Minimum Remaining Values)
            $teacherTotalLoad = [];
            foreach ($allocations as $a) {
                $teacherTotalLoad[$a->teacher_id] = ($teacherTotalLoad[$a->teacher_id] ?? 0) + (int) $a->weekly_jp;
            }

            // Pecah setiap alokasi menjadi blok pertemuan yang tersisa
            $tasks = [];
            foreach ($allocations as $alloc) {
                $alreadyLocked = $allocLockedJp[$alloc->id] ?? 0;
                $remainingJp = max(0, (int) $alloc->weekly_jp - $alreadyLocked);
                if ($remainingJp === 0) {
                    continue;
                }

                $pattern = $alloc->resolvedBlockPattern();
                $adjustedBlocks = [];
                $leftToDeduct = $alreadyLocked;
                foreach ($pattern as $len) {
                    if ($leftToDeduct >= $len) {
                        $leftToDeduct -= $len;

                        continue;
                    }
                    $adjustedBlocks[] = $len - $leftToDeduct;
                    $leftToDeduct = 0;
                }

                foreach ($adjustedBlocks as $bIdx => $len) {
                    $blockedCount = is_array($alloc->blocked_slots) ? count($alloc->blocked_slots) : 0;
                    $tasks[] = [
                        'allocation' => $alloc,
                        'jp' => $len,
                        'teacher_load' => $teacherTotalLoad[$alloc->teacher_id] ?? 0,
                        'blocked_count' => $blockedCount,
                        'has_room' => $alloc->room_id !== null ? 1 : 0,
                        'priority' => (int) ($alloc->priority ?: 100),
                        'block_key' => $alloc->id.'-'.$bIdx.'-'.Str::random(4),
                    ];
                }
            }

            // Urutkan MRV: blok terpanjang + beban guru terpadat + paling banyak pembatasan
            usort($tasks, function (array $a, array $b): int {
                return [$b['jp'], $b['teacher_load'], $b['has_room'], $b['blocked_count'], $a['priority']]
                    <=> [$a['jp'], $a['teacher_load'], $a['has_room'], $a['blocked_count'], $b['priority']];
            });

            $placeVirtual = function (array $task, string $day, array $periodChunk) use (
                &$classOccupied,
                &$teacherOccupied,
                &$teacherTimes,
                &$roomOccupied,
                &$allocDaysUsed,
                &$teacherDailyLoad,
                &$slotEntriesByClass,
                &$virtualEntries
            ): string {
                /** @var CurriculumTimetableAllocation $alloc */
                $alloc = $task['allocation'];
                $cId = (int) $alloc->school_class_id;
                $tId = (int) $alloc->teacher_id;
                $rId = $alloc->room_id ? (int) $alloc->room_id : null;
                $groupCode = $task['block_key'];

                $virtualEntries[$groupCode] = [
                    'task' => $task,
                    'day' => $day,
                    'periods' => $periodChunk,
                ];

                foreach ($periodChunk as $p) {
                    $pNum = (int) $p['period_number'];
                    $classOccupied[$cId][$day][$pNum] = $groupCode;
                    $teacherOccupied[$tId][$day][$pNum] = $groupCode;
                    $teacherTimes[$tId][$day][$groupCode.'_'.$pNum] = [$p['start_min'], $p['end_min']];
                    if ($rId) {
                        $roomOccupied[$rId][$day][$pNum] = $groupCode;
                    }
                    $slotEntriesByClass[$cId][$day][$pNum] = $groupCode;
                    $allocDaysUsed[$alloc->id][$day] = ($allocDaysUsed[$alloc->id][$day] ?? 0) + 1;
                    $teacherDailyLoad[$tId][$day] = ($teacherDailyLoad[$tId][$day] ?? 0) + 1;
                }

                return $groupCode;
            };

            $removeVirtual = function (string $groupCode) use (
                &$classOccupied,
                &$teacherOccupied,
                &$teacherTimes,
                &$roomOccupied,
                &$allocDaysUsed,
                &$teacherDailyLoad,
                &$slotEntriesByClass,
                &$virtualEntries
            ): array {
                $removed = $virtualEntries[$groupCode];
                unset($virtualEntries[$groupCode]);
                /** @var CurriculumTimetableAllocation $alloc */
                $alloc = $removed['task']['allocation'];
                $day = $removed['day'];
                $cId = (int) $alloc->school_class_id;
                $tId = (int) $alloc->teacher_id;
                $rId = $alloc->room_id ? (int) $alloc->room_id : null;

                foreach ($removed['periods'] as $p) {
                    $pNum = (int) $p['period_number'];
                    unset(
                        $classOccupied[$cId][$day][$pNum],
                        $teacherOccupied[$tId][$day][$pNum],
                        $teacherTimes[$tId][$day][$groupCode.'_'.$pNum],
                        $slotEntriesByClass[$cId][$day][$pNum]
                    );
                    if ($rId) {
                        unset($roomOccupied[$rId][$day][$pNum]);
                    }
                    $allocDaysUsed[$alloc->id][$day] = max(0, ($allocDaysUsed[$alloc->id][$day] ?? 1) - 1);
                    $teacherDailyLoad[$tId][$day] = max(0, ($teacherDailyLoad[$tId][$day] ?? 1) - 1);
                }

                return $removed;
            };

            $findBestChunk = function (array $task, bool $strictContiguous = true, bool $enforceMaxPerDay = true) use (
                $kbmSlotsByDay,
                &$classOccupied,
                &$teacherOccupied,
                &$teacherTimes,
                &$roomOccupied,
                &$allocDaysUsed,
                &$teacherDailyLoad
            ): ?array {
                /** @var CurriculumTimetableAllocation $alloc */
                $alloc = $task['allocation'];
                $len = (int) $task['jp'];
                $cId = (int) $alloc->school_class_id;
                $tId = (int) $alloc->teacher_id;
                $rId = $alloc->room_id ? (int) $alloc->room_id : null;
                $preferredDays = is_array($alloc->preferred_days) ? $alloc->preferred_days : [];
                $blockedSet = array_flip(is_array($alloc->blocked_slots) ? $alloc->blocked_slots : []);
                $maxDayJp = max(1, (int) ($alloc->max_jp_per_day ?: $len));

                $best = null;
                $bestScore = PHP_INT_MIN;

                foreach ($kbmSlotsByDay as $day => $dayData) {
                    if (isset($blockedSet["{$day}:*"])) {
                        continue;
                    }

                    $alreadyToday = $allocDaysUsed[$alloc->id][$day] ?? 0;
                    if ($enforceMaxPerDay && ($alreadyToday + $len) > $maxDayJp) {
                        continue;
                    }

                    $segments = $strictContiguous && $alloc->requires_contiguous
                        ? $dayData['contiguous_segments']
                        : [$dayData['all_slots']];

                    foreach ($segments as $segment) {
                        $count = count($segment);
                        if ($count < $len) {
                            continue;
                        }

                        for ($i = 0; $i <= ($count - $len); $i++) {
                            $chunk = array_slice($segment, $i, $len);
                            $valid = true;

                            foreach ($chunk as $p) {
                                $pNum = (int) $p['period_number'];
                                if ($alloc->isSlotBlocked((string) $day, $pNum, (string) $p['start_time'], (string) $p['end_time'])) {
                                    $valid = false;
                                    break;
                                }
                                if (isset($classOccupied[$cId][$day][$pNum]) || isset($teacherOccupied[$tId][$day][$pNum])) {
                                    $valid = false;
                                    break;
                                }
                                if ($rId && isset($roomOccupied[$rId][$day][$pNum])) {
                                    $valid = false;
                                    break;
                                }
                                if ($this->hasTeacherTimeOverlap($teacherTimes[$tId][$day] ?? [], $p['start_min'], $p['end_min'])) {
                                    $valid = false;
                                    break;
                                }
                            }

                            if (! $valid) {
                                continue;
                            }

                            $score = 1000;
                            if ($alreadyToday === 0) {
                                $score += 400; // Prioritaskan sebaran di hari yang berbeda
                            }
                            if (in_array($day, $preferredDays, true)) {
                                $score += 180;
                            }
                            // Minimalkan lubang (gap) di tengah jadwal kelas & dorong ke jam awal pagi
                            $firstPeriodNum = (int) $chunk[0]['period_number'];
                            $score -= ($firstPeriodNum * 12);
                            $score -= (($teacherDailyLoad[$tId][$day] ?? 0) * 18);

                            // Jika periode sebelumnya sudah terisi, hindari celah kosong di kelas
                            if ($firstPeriodNum === 1 || isset($classOccupied[$cId][$day][$firstPeriodNum - 1])) {
                                $score += 65;
                            }

                            if ($score > $bestScore) {
                                $bestScore = $score;
                                $best = ['day' => $day, 'periods' => $chunk];
                            }
                        }
                    }
                }

                return $best;
            };

            // Pass 1 & 2: Penempatan langsung & single-swap repair bila terhalang 1 blok tidak terkunci
            $unplaced = [];
            foreach ($tasks as $task) {
                $candidate = $findBestChunk($task, true, true)
                    ?? $findBestChunk($task, false, true);

                if ($candidate !== null) {
                    $placeVirtual($task, $candidate['day'], $candidate['periods']);

                    continue;
                }

                // Single-move repair: coba geser 1 blok lain milik kelas/guru ini yang menghalangi
                $placedViaRepair = false;
                /** @var CurriculumTimetableAllocation $alloc */
                $alloc = $task['allocation'];
                $cId = (int) $alloc->school_class_id;
                $tId = (int) $alloc->teacher_id;
                $rId = $alloc->room_id ? (int) $alloc->room_id : null;
                $len = (int) $task['jp'];

                foreach ($kbmSlotsByDay as $day => $dayData) {
                    if ($alloc->isSlotBlocked((string) $day, 0)) {
                        continue;
                    }
                    $maxDayJpRepair = max(1, (int) ($alloc->max_jp_per_day ?: $len));
                    if ((($allocDaysUsed[$alloc->id][$day] ?? 0) + $len) > $maxDayJpRepair) {
                        continue;
                    }

                    foreach ($dayData['contiguous_segments'] as $segment) {
                        for ($i = 0; $i <= (count($segment) - $len); $i++) {
                            $chunk = array_slice($segment, $i, $len);
                            $blockerGroups = [];
                            $blockedByLockedOrTime = false;

                            foreach ($chunk as $p) {
                                $pNum = (int) $p['period_number'];
                                if (
                                    $alloc->isSlotBlocked((string) $day, $pNum, (string) $p['start_time'], (string) $p['end_time'])
                                    || $this->hasTeacherTimeOverlap($teacherTimes[$tId][$day] ?? [], $p['start_min'], $p['end_min'])
                                ) {
                                    $blockedByLockedOrTime = true;
                                    break;
                                }
                                foreach ([$classOccupied[$cId][$day][$pNum] ?? null, $teacherOccupied[$tId][$day][$pNum] ?? null, $rId ? ($roomOccupied[$rId][$day][$pNum] ?? null) : null] as $occ) {
                                    if ($occ === true) {
                                        $blockedByLockedOrTime = true;
                                        break 2;
                                    }
                                    if (is_string($occ)) {
                                        $blockerGroups[$occ] = true;
                                    }
                                }
                            }

                            if ($blockedByLockedOrTime || count($blockerGroups) !== 1) {
                                continue;
                            }

                            $blockerCode = array_key_first($blockerGroups);
                            if (! isset($virtualEntries[$blockerCode])) {
                                continue;
                            }

                            $backup = $removeVirtual($blockerCode);
                            $relocatedForBlocker = $findBestChunk($backup['task'], true, true)
                                ?? $findBestChunk($backup['task'], false, false);

                            if ($relocatedForBlocker !== null) {
                                $placeVirtual($backup['task'], $relocatedForBlocker['day'], $relocatedForBlocker['periods']);
                                $retrySelf = $findBestChunk($task, true, false) ?? $findBestChunk($task, false, false);
                                if ($retrySelf !== null) {
                                    $placeVirtual($task, $retrySelf['day'], $retrySelf['periods']);
                                    $placedViaRepair = true;
                                    break 3;
                                }
                                // Rollback bila relokasi masih menghalangi
                                $removeVirtual($backup['task']['block_key']);
                            }
                            $placeVirtual($backup['task'], $backup['day'], $backup['periods']);
                        }
                    }
                }

                if (! $placedViaRepair) {
                    $fallback = $findBestChunk($task, false, false);
                    if ($fallback !== null) {
                        $placeVirtual($task, $fallback['day'], $fallback['periods']);
                    } else {
                        $unplaced[] = [
                            'school_class_id' => $alloc->school_class_id,
                            'class_name' => $alloc->schoolClass?->name ?? '-',
                            'subject_name' => $alloc->subject?->name ?? '-',
                            'teacher_name' => $alloc->teacher?->name ?? '-',
                            'jp' => $len,
                            'reason' => 'Seluruh slot jam kelas atau guru sudah terisi penuh / terbentur blokir.',
                        ];
                    }
                }
            }

            // Simpan seluruh entri virtual terverifikasi ke database
            $now = now();
            $insertRows = [];
            foreach ($virtualEntries as $groupCode => $item) {
                /** @var CurriculumTimetableAllocation $alloc */
                $alloc = $item['task']['allocation'];
                foreach ($item['periods'] as $p) {
                    $insertRows[] = [
                        'timetable_id' => $timetable->id,
                        'allocation_id' => $alloc->id,
                        'period_id' => $p['id'],
                        'school_class_id' => $alloc->school_class_id,
                        'subject_id' => $alloc->subject_id,
                        'teacher_id' => $alloc->teacher_id,
                        'room_id' => $alloc->room_id,
                        'day' => $item['day'],
                        'period_number' => $p['period_number'],
                        'start_time' => $p['start_time'],
                        'end_time' => $p['end_time'],
                        'block_group' => $groupCode,
                        'is_locked' => false,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }

            foreach (array_chunk($insertRows, 250) as $chunk) {
                CurriculumTimetableEntry::insert($chunk);
            }

            $summary['placed_jp'] = $summary['locked_jp'] + count($insertRows);
            $summary['unplaced_blocks'] = $unplaced;
        });

        $audit = $this->auditConflicts($timetable);
        $summary['conflicts_count'] = $audit['total_conflicts'];

        $timetable->update([
            'last_generated_at' => now(),
            'generation_summary' => $summary,
        ]);

        return $summary;
    }

    /**
     * Audit menyeluruh seluruh sel jadwal terhadap potensi bentrok guru, kelas, maupun ruangan.
     *
     * @return array{total_conflicts: int, teacher_conflicts: array<int, string>, class_conflicts: array<int, string>, room_conflicts: array<int, string>}
     */
    public function auditConflicts(CurriculumTimetable $timetable): array
    {
        $entries = $timetable->entries()
            ->with(['schoolClass', 'teacher', 'subject', 'room'])
            ->orderBy('day')
            ->orderBy('start_time')
            ->get();

        $teacherSlots = [];
        $classSlots = [];
        $roomSlots = [];

        $teacherConflicts = [];
        $classConflicts = [];
        $roomConflicts = [];

        foreach ($entries as $entry) {
            $day = $entry->day;
            $pNum = (int) $entry->period_number;

            $tKey = "{$entry->teacher_id}|{$day}|{$pNum}";
            if (isset($teacherSlots[$tKey])) {
                $other = $teacherSlots[$tKey];
                $teacherConflicts[] = "{$entry->teacher?->name} ({$day} Jam {$pNum}: {$other->schoolClass?->name} vs {$entry->schoolClass?->name})";
            }
            $teacherSlots[$tKey] = $entry;

            $cKey = "{$entry->school_class_id}|{$day}|{$pNum}";
            if (isset($classSlots[$cKey])) {
                $other = $classSlots[$cKey];
                $classConflicts[] = "{$entry->schoolClass?->name} ({$day} Jam {$pNum}: {$other->subject?->name} vs {$entry->subject?->name})";
            }
            $classSlots[$cKey] = $entry;

            if ($entry->room_id) {
                $rKey = "{$entry->room_id}|{$day}|{$pNum}";
                if (isset($roomSlots[$rKey])) {
                    $other = $roomSlots[$rKey];
                    $roomConflicts[] = "{$entry->room?->name} ({$day} Jam {$pNum}: {$other->schoolClass?->name} vs {$entry->schoolClass?->name})";
                }
                $roomSlots[$rKey] = $entry;
            }
        }

        return [
            'total_conflicts' => count($teacherConflicts) + count($classConflicts) + count($roomConflicts),
            'teacher_conflicts' => $teacherConflicts,
            'class_conflicts' => $classConflicts,
            'room_conflicts' => $roomConflicts,
        ];
    }

    /**
     * Cek bentrok sebelum penempatan atau pemindahan slot manual.
     *
     * @return array<int, string>
     */
    public function detectConflictsForPlacement(
        CurriculumTimetable $timetable,
        CurriculumTimetablePeriod $period,
        int $schoolClassId,
        int $teacherId,
        ?int $roomId = null,
        ?int $ignoreEntryId = null,
        ?int $subjectId = null
    ): array {
        $errors = [];

        if (! $period->is_kbm_slot || $period->period_number === null) {
            $errors[] = "Slot '{$period->label}' pada hari {$period->day} bertipe Non-KBM (Istirahat/Upacara/Blokir).";

            return $errors;
        }

        $baseQuery = CurriculumTimetableEntry::with(['schoolClass', 'subject', 'teacher', 'room'])
            ->where('timetable_id', $timetable->id)
            ->where('day', $period->day);

        if ($ignoreEntryId) {
            $baseQuery->where('id', '!=', $ignoreEntryId);
        }

        $classClash = (clone $baseQuery)
            ->where('school_class_id', $schoolClassId)
            ->where('period_number', $period->period_number)
            ->first();
        if ($classClash) {
            $errors[] = "Bentrok Kelas: {$classClash->schoolClass?->name} sudah diisi {$classClash->subject?->name} pada {$period->day} Jam Ke-{$period->period_number}.";
        }

        $startMin = $this->toMin($period->start_time);
        $endMin = $this->toMin($period->end_time);

        $teacherEntriesToday = (clone $baseQuery)
            ->where('teacher_id', $teacherId)
            ->get();

        foreach ($teacherEntriesToday as $te) {
            $samePeriod = (int) $te->period_number === (int) $period->period_number;
            $timeOverlap = $startMin < $this->toMin($te->end_time) && $endMin > $this->toMin($te->start_time);
            if ($samePeriod || $timeOverlap) {
                $errors[] = "Bentrok Guru: {$te->teacher?->name} sedang mengajar {$te->schoolClass?->name} ({$te->subject?->name}) pada {$te->day} {$te->start_time}-{$te->end_time}.";
                break;
            }
        }

        if ($roomId) {
            $roomClash = (clone $baseQuery)
                ->where('room_id', $roomId)
                ->where('period_number', $period->period_number)
                ->first();
            if ($roomClash) {
                $errors[] = "Bentrok Ruangan: {$roomClash->room?->name} sedang dipakai kelas {$roomClash->schoolClass?->name} pada {$period->day} Jam Ke-{$period->period_number}.";
            }
        }

        $allocQuery = CurriculumTimetableAllocation::with('teacher')
            ->where('timetable_id', $timetable->id)
            ->where('school_class_id', $schoolClassId)
            ->where('teacher_id', $teacherId);
        if ($subjectId) {
            $allocQuery->where('subject_id', $subjectId);
        }
        $allocRule = $allocQuery->first();
        if ($allocRule && $allocRule->isSlotBlocked($period->day, (int) $period->period_number, (string) $period->start_time, (string) $period->end_time)) {
            $errors[] = "Guru Berhalangan: {$allocRule->teacher?->name} memiliki pembatasan waktu berhalangan pada {$period->day} Jam Ke-{$period->period_number} ({$period->start_time}-{$period->end_time}).";
        }

        return $errors;
    }

    /**
     * Pindahkan atau tukar aman 1 entri jadwal (menolak setiap bentuk bentrok).
     *
     * @return array{ok: bool, swapped: bool, message: string}
     */
    public function moveOrSwapEntry(
        CurriculumTimetableEntry $entry,
        CurriculumTimetablePeriod $targetPeriod,
        bool $allowSwap = true
    ): array {
        $entry->loadMissing(['timetable', 'schoolClass', 'subject', 'teacher']);
        $timetable = $entry->timetable;

        if (! $targetPeriod->is_kbm_slot || $targetPeriod->period_number === null) {
            return ['ok' => false, 'swapped' => false, 'message' => 'Slot tujuan bukan Jam Pelajaran (KBM).'];
        }

        $occupant = CurriculumTimetableEntry::where('timetable_id', $timetable->id)
            ->where('school_class_id', $entry->school_class_id)
            ->where('day', $targetPeriod->day)
            ->where('period_number', $targetPeriod->period_number)
            ->where('id', '!=', $entry->id)
            ->first();

        if (! $occupant) {
            $conflicts = $this->detectConflictsForPlacement(
                $timetable,
                $targetPeriod,
                $entry->school_class_id,
                $entry->teacher_id,
                $entry->room_id,
                $entry->id,
                $entry->subject_id
            );

            if (! empty($conflicts)) {
                return ['ok' => false, 'swapped' => false, 'message' => implode(' ', $conflicts)];
            }

            $entry->update([
                'period_id' => $targetPeriod->id,
                'day' => $targetPeriod->day,
                'period_number' => $targetPeriod->period_number,
                'start_time' => $targetPeriod->start_time,
                'end_time' => $targetPeriod->end_time,
            ]);

            return ['ok' => true, 'swapped' => false, 'message' => 'Jadwal berhasil dipindahkan tanpa bentrok.'];
        }

        if (! $allowSwap) {
            return ['ok' => false, 'swapped' => false, 'message' => 'Slot tujuan sudah terisi dan mode tukar tidak diaktifkan.'];
        }

        $sourcePeriod = $entry->period;
        if (! $sourcePeriod) {
            return ['ok' => false, 'swapped' => false, 'message' => 'Slot asal tidak valid untuk pertukaran.'];
        }

        $conflictsA = $this->detectConflictsForPlacement(
            $timetable,
            $targetPeriod,
            $entry->school_class_id,
            $entry->teacher_id,
            $entry->room_id,
            $occupant->id,
            $entry->subject_id
        );
        // Abaikan bentrok milik sel $entry / $occupant pada kelas yang sama saat bertukar tempat
        $conflictsA = array_values(array_filter($conflictsA, fn (string $m): bool => ! str_contains($m, 'Bentrok Kelas:')));
        if (! empty($conflictsA)) {
            return ['ok' => false, 'swapped' => false, 'message' => implode(' ', $conflictsA)];
        }

        $conflictsB = $this->detectConflictsForPlacement(
            $timetable,
            $sourcePeriod,
            $occupant->school_class_id,
            $occupant->teacher_id,
            $occupant->room_id,
            $entry->id,
            $occupant->subject_id
        );
        $conflictsB = array_values(array_filter($conflictsB, fn (string $m): bool => ! str_contains($m, 'Bentrok Kelas:')));
        if (! empty($conflictsB)) {
            return ['ok' => false, 'swapped' => false, 'message' => implode(' ', $conflictsB)];
        }
        // Cek apakah guru A mengajar di targetPeriod di kelas lain
        $teacherAConflict = CurriculumTimetableEntry::where('timetable_id', $timetable->id)
            ->where('teacher_id', $entry->teacher_id)
            ->where('day', $targetPeriod->day)
            ->where('period_number', $targetPeriod->period_number)
            ->whereNotIn('id', [$entry->id, $occupant->id])
            ->exists();
        if ($teacherAConflict) {
            return ['ok' => false, 'swapped' => false, 'message' => "Tukar gagal: {$entry->teacher?->name} juga mengajar kelas lain pada {$targetPeriod->day} Jam Ke-{$targetPeriod->period_number}."];
        }

        $teacherBConflict = CurriculumTimetableEntry::where('timetable_id', $timetable->id)
            ->where('teacher_id', $occupant->teacher_id)
            ->where('day', $sourcePeriod->day)
            ->where('period_number', $sourcePeriod->period_number)
            ->whereNotIn('id', [$entry->id, $occupant->id])
            ->exists();
        if ($teacherBConflict) {
            return ['ok' => false, 'swapped' => false, 'message' => "Tukar gagal: {$occupant->teacher?->name} juga mengajar kelas lain pada {$sourcePeriod->day} Jam Ke-{$sourcePeriod->period_number}."];
        }

        DB::transaction(function () use ($entry, $occupant, $sourcePeriod, $targetPeriod): void {
            // Lepas sementara ke nomor sementara agar unique key SQL aman saat swap 2 baris
            $tempPeriod = 99000 + $entry->id;
            $entry->update(['period_number' => $tempPeriod]);

            $occupant->update([
                'period_id' => $sourcePeriod->id,
                'day' => $sourcePeriod->day,
                'period_number' => $sourcePeriod->period_number,
                'start_time' => $sourcePeriod->start_time,
                'end_time' => $sourcePeriod->end_time,
            ]);

            $entry->update([
                'period_id' => $targetPeriod->id,
                'day' => $targetPeriod->day,
                'period_number' => $targetPeriod->period_number,
                'start_time' => $targetPeriod->start_time,
                'end_time' => $targetPeriod->end_time,
            ]);
        });

        return ['ok' => true, 'swapped' => true, 'message' => 'Dua sesi pelajaran berhasil ditukar dengan aman (0 bentrok).'];
    }

    /**
     * Publikasikan jadwal sebagai aktif lalu sinkronkan otomatis ke LMS (CourseClass) & Bel Sekolah (SchoolBell).
     *
     * @return array{lms_synced: int, bells_synced: int}
     */
    public function publishAndSyncAll(CurriculumTimetable $timetable, bool $syncLms = true, bool $syncBells = true): array
    {
        DB::transaction(function () use ($timetable): void {
            CurriculumTimetable::query()
                ->where('id', '!=', $timetable->id)
                ->update(['is_active' => false]);

            $timetable->update([
                'is_active' => true,
                'status' => 'published',
                'published_at' => now(),
            ]);
        });

        $lmsSynced = $syncLms ? $this->syncToLms($timetable) : 0;
        $bellsSynced = $syncBells ? $this->syncToSchoolBells($timetable) : 0;

        return [
            'lms_synced' => $lmsSynced,
            'bells_synced' => $bellsSynced,
        ];
    }

    /**
     * Sinkronkan entri jadwal pembelajaran ke seluruh CourseClass LMS dan sesi presensi otomatis.
     */
    public function syncToLms(CurriculumTimetable $timetable): int
    {
        $entries = $timetable->entries()
            ->orderBy('school_class_id')
            ->orderBy('subject_id')
            ->orderBy('day')
            ->orderBy('period_number')
            ->get();

        $dayIndex = array_flip(CurriculumTimetablePeriod::DAYS_ORDER);
        $groupedByCourse = $entries->groupBy(fn ($e): string => "{$e->school_class_id}|{$e->subject_id}");
        $synced = 0;

        DB::transaction(function () use ($groupedByCourse, $timetable, $dayIndex, &$synced): void {
            foreach ($groupedByCourse as $group) {
                $first = $group->first();
                if (! $first) {
                    continue;
                }

                // Gabungkan jam berurutan di hari yang sama menjadi 1 rentang waktu sesi mengajar
                $byDay = $group->groupBy('day')->sortBy(fn ($items, $d): int => $dayIndex[$d] ?? 99);
                $schedules = [];
                foreach ($byDay as $day => $dayEntries) {
                    $sorted = $dayEntries->sortBy('period_number')->values();
                    $blockStart = null;
                    $blockEnd = null;
                    $prevPeriod = null;

                    foreach ($sorted as $item) {
                        $pNum = (int) $item->period_number;
                        if ($blockStart === null) {
                            $blockStart = $item->start_time;
                            $blockEnd = $item->end_time;
                            $prevPeriod = $pNum;
                        } elseif ($pNum === $prevPeriod + 1 && $item->start_time === $blockEnd) {
                            $blockEnd = $item->end_time;
                            $prevPeriod = $pNum;
                        } else {
                            $schedules[] = ['day' => $day, 'start_time' => $blockStart, 'end_time' => $blockEnd];
                            $blockStart = $item->start_time;
                            $blockEnd = $item->end_time;
                            $prevPeriod = $pNum;
                        }
                    }

                    if ($blockStart !== null) {
                        $schedules[] = ['day' => $day, 'start_time' => $blockStart, 'end_time' => $blockEnd];
                    }
                }

                if (empty($schedules)) {
                    continue;
                }

                $primaryDay = implode(', ', array_values(array_unique(array_column($schedules, 'day'))));
                $primaryStart = $schedules[0]['start_time'];
                $primaryEnd = $schedules[0]['end_time'];

                $courseClass = CourseClass::updateOrCreate(
                    [
                        'subject_id' => $first->subject_id,
                        'class_id' => $first->school_class_id,
                        'academic_year_id' => $timetable->academic_year_id,
                    ],
                    [
                        'teacher_id' => $first->teacher_id,
                        'source_timetable_id' => $timetable->id,
                        'day_of_week' => $primaryDay,
                        'start_time' => $primaryStart,
                        'end_time' => $primaryEnd,
                        'schedules' => $schedules,
                        'is_active' => true,
                    ]
                );

                CurriculumTimetableAllocation::where('timetable_id', $timetable->id)
                    ->where('school_class_id', $first->school_class_id)
                    ->where('subject_id', $first->subject_id)
                    ->update(['course_class_id' => $courseClass->id]);

                LmsSubjectAttendance::where('course_class_id', $courseClass->id)
                    ->where('is_recurring', true)
                    ->where(function ($q): void {
                        $q->where('schedule_type', 'auto')->orWhereNull('schedule_type');
                    })
                    ->update([
                        'start_time' => $primaryStart,
                        'end_time' => $primaryEnd,
                        'recurring_days' => array_values(array_unique(array_column($schedules, 'day'))),
                        'recurring_schedules' => $schedules,
                    ]);

                $synced++;
            }
        });

        return $synced;
    }

    /**
     * Sinkronkan struktur waktu jam pelajaran & istirahat ke tabel SchoolBell (Bel Sekolah Digital).
     */
    public function syncToSchoolBells(CurriculumTimetable $timetable, bool $replaceAll = true): int
    {
        $periods = $timetable->periods()->orderBy('sort_order')->get();
        if ($periods->isEmpty()) {
            throw new RuntimeException('Struktur jam pelajaran belum diisi pada jadwal ini.');
        }

        // Kelompokkan slot dengan waktu, tipe, suara, & judul dasar sama ke 1 entri bel multi-hari (Senin-Kamis / Selasa-Kamis / Jumat)
        $grouped = [];
        foreach ($periods as $p) {
            $sig = implode('|', [
                $p->start_time,
                $p->slot_type,
                $p->period_number ?? 0,
                $p->sound_type,
                implode(',', $p->surah_numbers ?? []),
                implode(',', $p->anthem_ids ?? []),
                $p->bell_title ?: $p->label,
            ]);

            if (! isset($grouped[$sig])) {
                $grouped[$sig] = [
                    'period' => $p,
                    'days' => [],
                ];
            }
            $grouped[$sig]['days'][] = $p->day;
        }

        $synced = 0;

        DB::transaction(function () use ($grouped, $timetable, $replaceAll, &$synced): void {
            if ($replaceAll) {
                SchoolBell::query()->delete();
            } else {
                SchoolBell::whereNotNull('source_timetable_id')->delete();
            }

            // Kumpulkan jam pulang terakhir per hari (end_time paling akhir dari slot hari itu)
            $endTimesByDay = [];
            foreach ($timetable->periods as $p) {
                if (! isset($endTimesByDay[$p->day]) || $p->end_time > $endTimesByDay[$p->day]) {
                    $endTimesByDay[$p->day] = $p->end_time;
                }
            }

            $order = 1;
            foreach ($grouped as $item) {
                /** @var CurriculumTimetablePeriod $p */
                $p = $item['period'];
                $days = array_values(array_unique($item['days']));
                $dayTag = count($days) === 1 ? $days[0] : (implode(', ', $days));

                $title = $p->bell_title ?: match ($p->slot_type) {
                    'lesson' => ($p->period_number === 1 ? "Bel Masuk Jam Ke-1 ({$dayTag})" : "Bel Ganti Jam Ke-{$p->period_number} ({$dayTag})"),
                    'break' => "Bel Istirahat ({$dayTag})",
                    'ishoma' => "Bel Istirahat & Shalat Dzuhur ({$dayTag})",
                    'friday_prayer' => "Bel Istirahat & Shalat Jumat ({$dayTag})",
                    default => "{$p->label} ({$dayTag})",
                };

                $voice = $p->voice_text ?: match ($p->slot_type) {
                    'lesson' => $p->period_number === 1
                        ? 'Perhatian, saatnya jam pelajaran pertama dimulai. Selamat belajar.'
                        : "Saatnya pergantian jam pelajaran ke-{$p->period_number}.",
                    'break' => 'Perhatian, saatnya istirahat. Selamat beristirahat.',
                    'ishoma' => 'Saatnya istirahat siang dan persiapan Shalat Dzuhur berjamaah di masjid sekolah.',
                    'friday_prayer' => 'Saatnya istirahat dan persiapan ibadah Shalat Jumat berjamaah.',
                    'extracurricular' => 'Kegiatan KBM selesai, saatnya memulai kegiatan ekstrakurikuler.',
                    default => "Perhatian, memasuki jadwal {$p->label}.",
                };

                SchoolBell::create([
                    'title' => $title,
                    'time' => $p->start_time,
                    'days' => $days,
                    'sound_type' => $p->sound_type ?: 'chime',
                    'surah_numbers' => $p->surah_numbers,
                    'anthem_ids' => $p->anthem_ids,
                    'volume' => $p->sound_type === 'chime' ? 100 : 85,
                    'duration_seconds' => $p->bell_duration_seconds ?: ($p->sound_type === 'chime' ? 15 : 900),
                    'description' => "{$p->label} ({$p->start_time} - {$p->end_time} WIB) [Sinkron Jadwal Kurikulum]",
                    'voice_text' => $voice,
                    'is_active' => true,
                    'order' => $order++,
                    'source_timetable_id' => $timetable->id,
                ]);
                $synced++;
            }

            // Tambahkan otomatis bel kepulangan untuk setiap waktu selesai terkelompok
            $dismissalByTime = [];
            foreach ($endTimesByDay as $day => $time) {
                $dismissalByTime[$time][] = $day;
            }
            foreach ($dismissalByTime as $time => $days) {
                $dayTag = implode(', ', $days);
                SchoolBell::create([
                    'title' => "Bel Pulang Sekolah ({$dayTag})",
                    'time' => $time,
                    'days' => $days,
                    'sound_type' => 'chime',
                    'volume' => 95,
                    'duration_seconds' => 20,
                    'description' => "Kepulangan KBM {$dayTag} ({$time} WIB) [Sinkron Jadwal Kurikulum]",
                    'voice_text' => 'Kegiatan belajar mengajar hari ini telah selesai. Selamat pulang dan berhati-hati di jalan.',
                    'is_active' => true,
                    'order' => $order++,
                    'source_timetable_id' => $timetable->id,
                ]);
                $synced++;
            }

            SchoolSetting::set('school_bells_initialized', '1', 'school_bell', 'Status sinkronisasi bel sekolah dari jadwal kurikulum');
        });

        return $synced;
    }

    /**
     * Ambil rekomendasi jadwal resmi untuk formulir LMS berdasarkan Jadwal Pembelajaran aktif.
     *
     * @return array<string, mixed>|null
     */
    public function getRecommendedLmsSchedule(int $subjectId, int $schoolClassId): ?array
    {
        $active = CurriculumTimetable::activePublished();
        if (! $active) {
            return null;
        }

        $entries = CurriculumTimetableEntry::with('teacher')
            ->where('timetable_id', $active->id)
            ->where('subject_id', $subjectId)
            ->where('school_class_id', $schoolClassId)
            ->orderBy('day')
            ->orderBy('period_number')
            ->get();

        if ($entries->isEmpty()) {
            return null;
        }

        $dayOrder = array_flip(CurriculumTimetablePeriod::DAYS_ORDER);
        $byDay = $entries->groupBy('day')->sortBy(fn ($g, $d): int => $dayOrder[$d] ?? 99);
        $schedules = [];

        foreach ($byDay as $day => $items) {
            $sorted = $items->sortBy('period_number')->values();
            $start = null;
            $end = null;
            $prevP = null;

            foreach ($sorted as $it) {
                $p = (int) $it->period_number;
                if ($start === null) {
                    $start = $it->start_time;
                    $end = $it->end_time;
                    $prevP = $p;
                } elseif ($p === $prevP + 1 && $it->start_time === $end) {
                    $end = $it->end_time;
                    $prevP = $p;
                } else {
                    $schedules[] = ['day' => $day, 'start_time' => $start, 'end_time' => $end];
                    $start = $it->start_time;
                    $end = $it->end_time;
                    $prevP = $p;
                }
            }
            if ($start !== null) {
                $schedules[] = ['day' => $day, 'start_time' => $start, 'end_time' => $end];
            }
        }

        return [
            'timetable_id' => $active->id,
            'timetable_name' => $active->name,
            'teacher_id' => $entries->first()->teacher_id,
            'teacher_name' => $entries->first()->teacher?->name,
            'total_jp' => $entries->count(),
            'schedules' => $schedules,
        ];
    }

    /**
     * @param  Collection<int, CurriculumTimetablePeriod>  $periods
     * @return array<string, array{all_slots: array<int, array<string, mixed>>, contiguous_segments: array<int, array<int, array<string, mixed>>>}>
     */
    protected function buildDayContiguousKbmMap(Collection $periods): array
    {
        $dayOrder = array_flip(CurriculumTimetablePeriod::DAYS_ORDER);
        $byDay = $periods->groupBy('day')->sortBy(fn ($g, $d): int => $dayOrder[$d] ?? 99);
        $result = [];

        foreach ($byDay as $day => $dayPeriods) {
            $sorted = $dayPeriods->sortBy('sort_order')->values();
            $segments = [];
            $currentSeg = [];
            $allKbm = [];

            foreach ($sorted as $p) {
                if ($p->is_kbm_slot && $p->period_number !== null) {
                    $slot = [
                        'id' => $p->id,
                        'period_number' => (int) $p->period_number,
                        'start_time' => $p->start_time,
                        'end_time' => $p->end_time,
                        'start_min' => $this->toMin($p->start_time),
                        'end_min' => $this->toMin($p->end_time),
                    ];
                    $currentSeg[] = $slot;
                    $allKbm[] = $slot;
                } else {
                    if (! empty($currentSeg)) {
                        $segments[] = $currentSeg;
                        $currentSeg = [];
                    }
                }
            }

            if (! empty($currentSeg)) {
                $segments[] = $currentSeg;
            }

            if (! empty($allKbm)) {
                $result[(string) $day] = [
                    'all_slots' => $allKbm,
                    'contiguous_segments' => $segments,
                ];
            }
        }

        return $result;
    }

    /**
     * @param  array<string|int, array{0: int, 1: int}>  $intervals
     */
    protected function hasTeacherTimeOverlap(array $intervals, int $startMin, int $endMin): bool
    {
        foreach ($intervals as $pair) {
            if ($startMin < $pair[1] && $endMin > $pair[0]) {
                return true;
            }
        }

        return false;
    }

    protected function toMin(string $hhmm): int
    {
        if (! preg_match('/^(\d{1,2}):(\d{2})/', trim($hhmm), $m)) {
            return 0;
        }

        return ((int) $m[1] * 60) + (int) $m[2];
    }

    /**
     * Preset SMAN 1 Lengkong (47 JP/minggu + Pembiasaan + Upacara + Ishoma + Ekskul Jumat).
     *
     * @return array<int, array<string, mixed>>
     */
    protected function buildSman1Lengkong47JpPreset(): array
    {
        $rows = [];
        $pushDay = function (string $day, array $items) use (&$rows): void {
            $jpCounter = 0;
            foreach ($items as $idx => $it) {
                $isKbm = ($it['type'] === 'lesson');
                if ($isKbm) {
                    $jpCounter++;
                }
                $rows[] = [
                    'day' => $day,
                    'period_number' => $isKbm ? $jpCounter : null,
                    'sort_order' => $idx + 1,
                    'slot_type' => $it['type'],
                    'label' => $isKbm ? "Jam Ke-{$jpCounter}" : $it['label'],
                    'start_time' => $it['start'],
                    'end_time' => $it['end'],
                    'is_kbm_slot' => $isKbm,
                    'bell_title' => $it['bell_title'] ?? null,
                    'sound_type' => $it['sound_type'] ?? 'chime',
                    'voice_text' => $it['voice_text'] ?? null,
                    'surah_numbers' => $it['surah_numbers'] ?? null,
                    'anthem_ids' => $it['anthem_ids'] ?? null,
                    'bell_duration_seconds' => $it['duration'] ?? 15,
                ];
            }
        };

        $pushDay('Senin', [
            ['type' => 'habit', 'label' => 'Murottal Menyambut Siswa', 'start' => '06:05', 'end' => '06:30', 'bell_title' => 'Murottal Menyambut Siswa Pagi (Senin - Jumat)', 'sound_type' => 'murottal', 'surah_numbers' => [55, 1, 114], 'duration' => 1500],
            ['type' => 'ceremony', 'label' => 'Upacara Bendera', 'start' => '06:30', 'end' => '07:15', 'bell_title' => 'Bel Upacara Bendera Hari Senin', 'sound_type' => 'song', 'anthem_ids' => ['indonesia-raya', 'mengheningkan-cipta', 'pancasila'], 'duration' => 900],
            ['type' => 'lesson', 'start' => '07:15', 'end' => '08:00', 'bell_title' => 'Bel Masuk KBM Jam Ke-1 (Senin)'],
            ['type' => 'lesson', 'start' => '08:00', 'end' => '08:45'],
            ['type' => 'lesson', 'start' => '08:45', 'end' => '09:30'],
            ['type' => 'break', 'label' => 'Istirahat Ke-1', 'start' => '09:30', 'end' => '09:45', 'bell_title' => 'Bel Istirahat Ke-1 (Senin) + Lagu Nasional', 'sound_type' => 'song', 'anthem_ids' => ['indonesia-raya', 'bagimu-negeri'], 'duration' => 900],
            ['type' => 'lesson', 'start' => '09:45', 'end' => '10:30'],
            ['type' => 'lesson', 'start' => '10:30', 'end' => '11:15'],
            ['type' => 'lesson', 'start' => '11:15', 'end' => '12:00'],
            ['type' => 'ishoma', 'label' => 'Ishoma Dzuhur', 'start' => '12:00', 'end' => '12:45', 'bell_title' => 'Bel Istirahat Ke-2 & Shalat Dzuhur (Senin) + Murottal', 'sound_type' => 'murottal', 'surah_numbers' => [48, 49], 'duration' => 900],
            ['type' => 'lesson', 'start' => '12:45', 'end' => '13:30'],
            ['type' => 'lesson', 'start' => '13:30', 'end' => '14:15'],
            ['type' => 'lesson', 'start' => '14:15', 'end' => '15:00'],
        ]);

        foreach (['Selasa', 'Rabu', 'Kamis'] as $midDay) {
            $habitLabel = $midDay === 'Kamis' ? 'Shalat Dhuha Bersama' : 'Pembinaan Wali Kelas & Hafalan Qur\'an';
            $pushDay($midDay, [
                ['type' => 'habit', 'label' => $habitLabel, 'start' => '06:30', 'end' => '07:20'],
                ['type' => 'lesson', 'start' => '07:20', 'end' => '08:00'],
                ['type' => 'lesson', 'start' => '08:00', 'end' => '08:40'],
                ['type' => 'lesson', 'start' => '08:40', 'end' => '09:20'],
                ['type' => 'lesson', 'start' => '09:20', 'end' => '10:00'],
                ['type' => 'break', 'label' => 'Istirahat Ke-1', 'start' => '10:00', 'end' => '10:15', 'sound_type' => 'song', 'anthem_ids' => ['berkibarlah-benderaku', 'garuda-pancasila'], 'duration' => 900],
                ['type' => 'lesson', 'start' => '10:15', 'end' => '10:55'],
                ['type' => 'lesson', 'start' => '10:55', 'end' => '11:35'],
                ['type' => 'lesson', 'start' => '11:35', 'end' => '12:15'],
                ['type' => 'ishoma', 'label' => 'Ishoma Dzuhur', 'start' => '12:15', 'end' => '12:55', 'sound_type' => 'murottal', 'surah_numbers' => [50, 44], 'duration' => 900],
                ['type' => 'lesson', 'start' => '12:55', 'end' => '13:40'],
                ['type' => 'lesson', 'start' => '13:40', 'end' => '14:20'],
                ['type' => 'lesson', 'start' => '14:20', 'end' => '15:00'],
            ]);
        }

        $pushDay('Jumat', [
            ['type' => 'habit', 'label' => 'Shalat Dhuha & Tadarus Jumat', 'start' => '06:30', 'end' => '07:15'],
            ['type' => 'lesson', 'start' => '07:15', 'end' => '07:55'],
            ['type' => 'lesson', 'start' => '07:55', 'end' => '08:35'],
            ['type' => 'break', 'label' => 'Istirahat Ke-1', 'start' => '08:35', 'end' => '08:50', 'sound_type' => 'song', 'anthem_ids' => ['indonesia-pusaka', 'tanah-airku'], 'duration' => 900],
            ['type' => 'lesson', 'start' => '08:50', 'end' => '09:30'],
            ['type' => 'lesson', 'start' => '09:30', 'end' => '10:10'],
            ['type' => 'lesson', 'start' => '10:10', 'end' => '10:50'],
            ['type' => 'lesson', 'start' => '10:50', 'end' => '11:30'],
            ['type' => 'friday_prayer', 'label' => 'Istirahat & Shalat Jumat', 'start' => '11:30', 'end' => '12:40', 'sound_type' => 'murottal', 'surah_numbers' => [18], 'duration' => 900],
            ['type' => 'lesson', 'start' => '12:40', 'end' => '13:20'],
            ['type' => 'lesson', 'start' => '13:20', 'end' => '14:00'],
            ['type' => 'extracurricular', 'label' => 'Kegiatan Ekstrakurikuler', 'start' => '14:00', 'end' => '15:00', 'bell_title' => 'Bel Mulai Kegiatan Ekstrakurikuler (Jumat)'],
        ]);

        return $rows;
    }

    /**
     * Preset Standar Nasional Kurikulum Merdeka 45 JP/minggu (5 Hari Kerja @ 45 Menit).
     *
     * @return array<int, array<string, mixed>>
     */
    protected function buildPermendikdasmen45JpPreset(): array
    {
        $rows = [];
        $pushDay = function (string $day, array $items) use (&$rows): void {
            $jpCounter = 0;
            foreach ($items as $idx => $it) {
                $isKbm = ($it['type'] === 'lesson');
                if ($isKbm) {
                    $jpCounter++;
                }
                $rows[] = [
                    'day' => $day,
                    'period_number' => $isKbm ? $jpCounter : null,
                    'sort_order' => $idx + 1,
                    'slot_type' => $it['type'],
                    'label' => $isKbm ? "Jam Ke-{$jpCounter}" : $it['label'],
                    'start_time' => $it['start'],
                    'end_time' => $it['end'],
                    'is_kbm_slot' => $isKbm,
                    'sound_type' => $it['sound_type'] ?? 'chime',
                    'bell_duration_seconds' => $it['duration'] ?? 15,
                ];
            }
        };

        $pushDay('Senin', [
            ['type' => 'ceremony', 'label' => 'Upacara Bendera', 'start' => '06:45', 'end' => '07:30'],
            ['type' => 'lesson', 'start' => '07:30', 'end' => '08:15'],
            ['type' => 'lesson', 'start' => '08:15', 'end' => '09:00'],
            ['type' => 'lesson', 'start' => '09:00', 'end' => '09:45'],
            ['type' => 'break', 'label' => 'Istirahat 1', 'start' => '09:45', 'end' => '10:05'],
            ['type' => 'lesson', 'start' => '10:05', 'end' => '10:50'],
            ['type' => 'lesson', 'start' => '10:50', 'end' => '11:35'],
            ['type' => 'lesson', 'start' => '11:35', 'end' => '12:20'],
            ['type' => 'ishoma', 'label' => 'Ishoma Dzuhur', 'start' => '12:20', 'end' => '13:00'],
            ['type' => 'lesson', 'start' => '13:00', 'end' => '13:45'],
            ['type' => 'lesson', 'start' => '13:45', 'end' => '14:30'],
            ['type' => 'lesson', 'start' => '14:30', 'end' => '15:15'],
        ]);

        foreach (['Selasa', 'Rabu', 'Kamis'] as $d) {
            $pushDay($d, [
                ['type' => 'lesson', 'start' => '07:00', 'end' => '07:45'],
                ['type' => 'lesson', 'start' => '07:45', 'end' => '08:30'],
                ['type' => 'lesson', 'start' => '08:30', 'end' => '09:15'],
                ['type' => 'lesson', 'start' => '09:15', 'end' => '10:00'],
                ['type' => 'break', 'label' => 'Istirahat 1', 'start' => '10:00', 'end' => '10:20'],
                ['type' => 'lesson', 'start' => '10:20', 'end' => '11:05'],
                ['type' => 'lesson', 'start' => '11:05', 'end' => '11:50'],
                ['type' => 'lesson', 'start' => '11:50', 'end' => '12:35'],
                ['type' => 'ishoma', 'label' => 'Ishoma Dzuhur', 'start' => '12:35', 'end' => '13:15'],
                ['type' => 'lesson', 'start' => '13:15', 'end' => '14:00'],
                ['type' => 'lesson', 'start' => '14:00', 'end' => '14:45'],
                ['type' => 'lesson', 'start' => '14:45', 'end' => '15:30'],
            ]);
        }

        $pushDay('Jumat', [
            ['type' => 'habit', 'label' => 'Pembinaan Karakter / Dhuha', 'start' => '06:30', 'end' => '07:15'],
            ['type' => 'lesson', 'start' => '07:15', 'end' => '07:55'],
            ['type' => 'lesson', 'start' => '07:55', 'end' => '08:35'],
            ['type' => 'break', 'label' => 'Istirahat 1', 'start' => '08:35', 'end' => '08:55'],
            ['type' => 'lesson', 'start' => '08:55', 'end' => '09:35'],
            ['type' => 'lesson', 'start' => '09:35', 'end' => '10:15'],
            ['type' => 'lesson', 'start' => '10:15', 'end' => '10:55'],
            ['type' => 'lesson', 'start' => '10:55', 'end' => '11:35'],
            ['type' => 'friday_prayer', 'label' => 'Shalat Jumat', 'start' => '11:35', 'end' => '12:45'],
        ]);

        return $rows;
    }
}
