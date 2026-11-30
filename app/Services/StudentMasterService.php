<?php

namespace App\Services;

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
     * Synchronize 798 students with authoritative Dapodik data.
     *
     * @return array<string, int>
     */
    public static function syncDapodikStudents(): array
    {
        $authoritativeList = self::loadAuthoritativeStudents();
        if (empty($authoritativeList)) {
            return ['synced' => 0, 'failed' => 0];
        }

        /** @var Collection<string, SchoolClass> $classes */
        $classes = SchoolClass::all()->keyBy('name');

        $allStudents = Student::all();
        $dbByNisn = [];
        $dbByNik = [];
        $dbByName = [];

        foreach ($allStudents as $dbStudent) {
            $nisn = trim($dbStudent->nisn ?? '');
            $nik = trim($dbStudent->nik ?? '');
            $name = strtoupper(trim($dbStudent->name ?? ''));

            if ($nisn !== '') {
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
        $failedCount = 0;

        foreach ($authoritativeList as $row) {
            $nisn = trim($row['nisn'] ?? '');
            $nik = trim($row['nik'] ?? '');
            $name = strtoupper(trim($row['name'] ?? ''));
            $rombel = trim($row['rombel'] ?? '');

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
                $failedCount++;

                continue;
            }

            // Resolve SchoolClass and level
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

            if (! empty($row['nipd'])) {
                $student->nis = trim((string) $row['nipd']);
            }
            if ($nisn !== '') {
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
            $student->save();

            $syncedCount++;
        }

        return [
            'synced' => $syncedCount,
            'failed' => $failedCount,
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
            'failed' => $syncResult['failed'],
            'total_students_in_db' => Student::count(),
        ];
    }
}
