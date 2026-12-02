<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class StudentMasterService
{
    /**
     * Data file path for authoritative Dapodik students.
     */
    public const DATA_FILE = 'database/data/dapodik_798_students.json';

    /**
     * Load authoritative students list from JSON.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function loadAuthoritativeStudents(): array
    {
        $path = base_path(self::DATA_FILE);
        if (! file_exists($path)) {
            return [];
        }

        $json = file_get_contents($path);

        return json_decode($json, true) ?: [];
    }

    /**
     * Purge students from database that are not listed in authoritative Dapodik data.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function purgeUnlistedOrphanStudents(): array
    {
        $authoritativeList = self::loadAuthoritativeStudents();
        if (empty($authoritativeList)) {
            return [];
        }

        $allowedNisns = [];
        $allowedNiks = [];
        $allowedNames = [];

        foreach ($authoritativeList as $row) {
            $nisn = trim($row['nisn'] ?? '');
            $nik = trim($row['nik'] ?? '');
            $name = strtoupper(trim($row['name'] ?? ''));

            if ($nisn !== '') {
                $allowedNisns[$nisn] = true;
            }
            if ($nik !== '') {
                $allowedNiks[$nik] = true;
            }
            if ($name !== '') {
                $allowedNames[$name] = true;
            }
        }

        $allStudents = Student::all();
        $purged = [];

        foreach ($allStudents as $student) {
            $nisn = trim($student->nisn ?? '');
            $nik = trim($student->nik ?? '');
            $name = strtoupper(trim($student->name ?? ''));

            $isAllowed = false;
            if ($nisn !== '' && isset($allowedNisns[$nisn])) {
                $isAllowed = true;
            } elseif ($nik !== '' && isset($allowedNiks[$nik])) {
                $isAllowed = true;
            } elseif ($name !== '' && isset($allowedNames[$name])) {
                $isAllowed = true;
            }

            if (! $isAllowed) {
                $studentId = $student->id;
                $userId = $student->user_id;
                $studentName = $student->name;
                $studentNisn = $student->nisn;

                // Delete related records safely if any exist
                if (Schema::hasTable('extracurricular_student')) {
                    DB::table('extracurricular_student')->where('student_id', $studentId)->delete();
                }
                if (Schema::hasTable('attendances')) {
                    DB::table('attendances')->where('student_id', $studentId)->delete();
                }

                $student->delete();

                // If user account exists for this orphan student, remove it
                if ($userId) {
                    User::where('id', $userId)->delete();
                }

                $purged[] = [
                    'id' => $studentId,
                    'user_id' => $userId,
                    'name' => $studentName,
                    'nisn' => $studentNisn,
                ];

                Log::info("StudentMasterService: Purged unlisted student #{$studentId} - {$studentName}");
            }
        }

        return $purged;
    }

    /**
     * Pastikan Tahun Ajaran aktif dan seluruh 22 rombel resmi Dapodik tersedia.
     *
     * @return array{academic_year: ?AcademicYear, classes: Collection<string, SchoolClass>, created_classes: int}
     */
    public static function ensureAcademicYearAndOfficialClasses(): array
    {
        $academicYear = AcademicYear::where('is_active', true)->first()
            ?? AcademicYear::firstOrCreate(
                ['name' => '2026/2027'],
                [
                    'semester' => 'Ganjil',
                    'start_date' => '2026-07-24',
                    'end_date' => '2027-06-20',
                    'is_active' => true,
                ]
            );

        $rombels = [];
        foreach (self::loadAuthoritativeStudents() as $row) {
            $rombel = trim((string) ($row['rombel'] ?? ''));
            if ($rombel !== '') {
                $rombels[$rombel] = true;
            }
        }

        $rombelNames = array_keys($rombels);
        natsort($rombelNames);

        $createdClasses = 0;
        foreach ($rombelNames as $rombel) {
            if (SchoolClass::where('name', $rombel)->exists()) {
                continue;
            }

            if (str_starts_with($rombel, 'XII ')) {
                $grade = 'XII';
                $major = 'KURMER';
            } elseif (str_starts_with($rombel, 'XI ')) {
                $grade = 'XI';
                $major = 'KURMER';
            } else {
                $grade = 'X';
                $major = 'UMUM';
            }

            SchoolClass::create([
                'name' => $rombel,
                'grade' => $grade,
                'major' => $major,
                'academic_year_id' => $academicYear->id,
            ]);
            $createdClasses++;
        }

        return [
            'academic_year' => $academicYear,
            'classes' => SchoolClass::all()->keyBy('name'),
            'created_classes' => $createdClasses,
        ];
    }

    /**
     * Terapkan atribut resmi Dapodik ke record siswa.
     *
     * @param  array<string, mixed>  $row
     * @param  Collection<string, SchoolClass>  $classes
     */
    protected static function populateStudentFromDapodikRow(
        Student $student,
        array $row,
        Collection $classes,
        ?int $academicYearId = null
    ): void {
        $nisn = trim((string) ($row['nisn'] ?? ''));
        $nik = trim((string) ($row['nik'] ?? ''));
        $rombel = trim((string) ($row['rombel'] ?? ''));

        if ($rombel !== '' && isset($classes[$rombel])) {
            $schoolClass = $classes[$rombel];
            $student->class_id = $schoolClass->id;
            $student->current_rombel = $rombel;

            if (str_starts_with($rombel, 'XII ')) {
                $student->current_class_level = 'XII';
            } elseif (str_starts_with($rombel, 'XI ')) {
                $student->current_class_level = 'XI';
            } elseif (str_starts_with($rombel, 'X ')) {
                $student->current_class_level = 'X';
            }
        }

        if ($academicYearId && empty($student->academic_year_id)) {
            $student->academic_year_id = $academicYearId;
        }

        if (! empty($row['nipd'])) {
            $nipd = trim((string) $row['nipd']);
            if ($student->nis !== $nipd && ! Student::where('nis', $nipd)->where('id', '!=', $student->id ?? 0)->exists()) {
                $student->nis = $nipd;
            }
        }
        if ($nisn !== '' && $student->nisn !== $nisn && ! Student::where('nisn', $nisn)->where('id', '!=', $student->id ?? 0)->exists()) {
            $student->nisn = $nisn;
        }
        if ($nik !== '') {
            $student->nik = $nik;
        }
        if (! empty($row['gender'])) {
            $student->gender = strtoupper(trim((string) $row['gender']));
        }
        if (! empty($row['birth_place'])) {
            $student->birth_place = trim((string) $row['birth_place']);
        }
        if (! empty($row['birth_date'])) {
            $student->birth_date = trim((string) $row['birth_date']);
        }
        if (! empty($row['religion'])) {
            $student->religion = trim((string) $row['religion']);
        }
        if (! empty($row['address'])) {
            $student->address = trim((string) $row['address']);
        }

        $rt = trim((string) ($row['rt'] ?? ''));
        $rw = trim((string) ($row['rw'] ?? ''));
        if ($rt !== '' || $rw !== '') {
            $student->rt_rw = sprintf('%s/%s', $rt ?: '00', $rw ?: '00');
        }

        $student->status = 'aktif';
        $student->is_active = true;
    }

    /**
     * Synchronize 798 students with authoritative Dapodik data.
     *
     * @return array<string, int>
     */
    public static function syncDapodikStudents(bool $createMissing = false): array
    {
        $authoritativeList = self::loadAuthoritativeStudents();
        if (empty($authoritativeList)) {
            return ['synced' => 0, 'created' => 0, 'failed' => 0];
        }

        $academicYearId = AcademicYear::where('is_active', true)->value('id');

        /** @var Collection<string, SchoolClass> $classes */
        $classes = SchoolClass::all()->keyBy('name');

        $allStudents = Student::all();
        $dbByNisn = [];
        $dbByNik = [];
        $dbByName = [];
        $usedNis = [];
        $usedNisn = [];

        foreach ($allStudents as $dbStudent) {
            $nis = trim((string) ($dbStudent->nis ?? ''));
            $nisn = trim((string) ($dbStudent->nisn ?? ''));
            $nik = trim((string) ($dbStudent->nik ?? ''));
            $name = strtoupper(trim((string) ($dbStudent->name ?? '')));

            if ($nis !== '') {
                $usedNis[$nis] = true;
            }
            if ($nisn !== '') {
                $usedNisn[$nisn] = true;
                $dbByNisn[$nisn] = $dbStudent;
            }
            if ($nik !== '') {
                $dbByNik[$nik] = $dbStudent;
            }
            if ($name !== '') {
                $dbByName[$name] = $dbStudent;
            }
        }

        $syncedCount = 0;
        $createdCount = 0;
        $failedCount = 0;

        foreach ($authoritativeList as $index => $row) {
            $nisn = trim((string) ($row['nisn'] ?? ''));
            $nik = trim((string) ($row['nik'] ?? ''));
            $rawName = trim((string) ($row['name'] ?? ''));
            $name = strtoupper($rawName);

            /** @var Student|null $student */
            $student = null;
            if ($nisn !== '' && isset($dbByNisn[$nisn])) {
                $student = $dbByNisn[$nisn];
            } elseif ($nik !== '' && isset($dbByNik[$nik])) {
                $student = $dbByNik[$nik];
            } elseif ($name !== '' && isset($dbByName[$name])) {
                $student = $dbByName[$name];
            }

            if (! $student) {
                if (! $createMissing || $rawName === '') {
                    $failedCount++;

                    continue;
                }

                $candidateNis = trim((string) ($row['nipd'] ?? '')) ?: ($nisn ?: ('2026'.str_pad((string) ($index + 1), 5, '0', STR_PAD_LEFT)));
                if (isset($usedNis[$candidateNis])) {
                    $candidateNis = $candidateNis.'_'.($index + 1);
                }

                $candidateNisn = $nisn !== '' ? $nisn : ('0000'.str_pad((string) ($index + 1), 6, '0', STR_PAD_LEFT));
                if (isset($usedNisn[$candidateNisn])) {
                    $candidateNisn = $candidateNisn.'_'.($index + 1);
                }

                $student = new Student([
                    'nis' => $candidateNis,
                    'nisn' => $candidateNisn,
                    'name' => $rawName,
                    'gender' => strtoupper(trim((string) ($row['gender'] ?? 'L'))) ?: 'L',
                    'academic_year_id' => $academicYearId,
                ]);
                $usedNis[$candidateNis] = true;
                $usedNisn[$candidateNisn] = true;
                $createdCount++;
            }

            self::populateStudentFromDapodikRow($student, $row, $classes, $academicYearId);
            $student->save();

            $syncedCount++;
        }

        return [
            'synced' => $syncedCount,
            'created' => $createdCount,
            'failed' => $failedCount,
        ];
    }

    /**
     * Pulihkan 22 rombel resmi dan 798 siswa Dapodik apabila tabel masih kosong
     * (misalnya pasca reset database / migrate:fresh).
     *
     * @return array<string, mixed>
     */
    public static function bootstrapClassesAndStudentsIfEmpty(): array
    {
        $classBoot = self::ensureAcademicYearAndOfficialClasses();
        $syncResult = self::syncDapodikStudents(createMissing: true);

        if (class_exists(ExtracurricularSyncService::class)) {
            try {
                ExtracurricularSyncService::syncAll();
            } catch (\Throwable) {
                // Ignore if extracurricular tables are not ready
            }
        }

        return [
            'created_classes' => $classBoot['created_classes'],
            'total_classes' => SchoolClass::count(),
            'created_students' => $syncResult['created'],
            'synced_students' => $syncResult['synced'],
            'total_students' => Student::count(),
        ];
    }

    /**
     * Execute full sync: purge orphans then sync all 798 students.
     *
     * @return array<string, mixed>
     */
    public static function syncAll(): array
    {
        $purged = self::purgeUnlistedOrphanStudents();
        $syncResult = self::syncDapodikStudents();

        return [
            'purged' => $purged,
            'purged_count' => count($purged),
            'synced' => $syncResult['synced'],
            'created' => $syncResult['created'],
            'failed' => $syncResult['failed'],
            'total_students_in_db' => Student::count(),
        ];
    }
}
