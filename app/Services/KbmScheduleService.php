<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\CourseClass;
use App\Models\KurnasLearningGoal;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\Teacher;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

class KbmScheduleService
{
    /**
     * Daftar Definisi Guru & Kode Resmi Jadwal Pelajaran SMAN 1 Lengkong 2026/2027
     */
    public static function getTeacherMap(): array
    {
        return [
            '1' => [
                'name' => 'Pian Sopian, S.Pd., MM.Pd.',
                'subject' => 'Kepala Sekolah',
                'nip' => '19800913 200801 1 005',
                'gender' => 'L',
            ],
            '2' => [
                'name' => 'Eti Nurhayati, M.Pd.',
                'subject' => 'Bahasa Indonesia',
                'gender' => 'P',
            ],
            '3a' => [
                'name' => 'Undang Mulyana, S.Pd.I, M.Pd.',
                'subject' => 'Pendidikan Jasmani, Olahraga, dan Kesehatan',
                'gender' => 'L',
            ],
            '3b' => [
                'name' => 'Undang Mulyana, S.Pd.I, M.Pd.',
                'subject' => 'Pendidikan Agama Islam dan Budi Pekerti',
                'gender' => 'L',
            ],
            '4a' => [
                'name' => 'Ida Marttin Maolidah, SP. M.Pd.',
                'subject' => 'Fisika',
                'gender' => 'P',
            ],
            '4b' => [
                'name' => 'Ida Marttin Maolidah, SP. M.Pd.',
                'subject' => 'Bahasa dan Sastra Sunda',
                'gender' => 'P',
            ],
            '5' => [
                'name' => 'Winda Dwi Atyani, S.Pd., M.Pd.',
                'subject' => 'Sejarah',
                'gender' => 'P',
            ],
            '6' => [
                'name' => 'Anne Listiyani, S.Si., M.Pd.',
                'subject' => 'Biologi',
                'nip' => '19800417 201001 2 014',
                'gender' => 'P',
            ],
            '7a' => [
                'name' => 'Duduh Aliansah, S.T., S.Pd.',
                'subject' => 'Matematika',
                'gender' => 'L',
            ],
            '7b' => [
                'name' => 'Duduh Aliansah, S.T., S.Pd.',
                'subject' => 'Prakarya dan Kewirausahaan (PKWU)',
                'gender' => 'L',
            ],
            '8a' => [
                'name' => 'Nani Widyaningsih, S.H.',
                'subject' => 'Bahasa Indonesia',
                'gender' => 'P',
            ],
            '8b' => [
                'name' => 'Nani Widyaningsih, S.H.',
                'subject' => 'Pendidikan Pancasila',
                'gender' => 'P',
            ],
            '9a' => [
                'name' => 'Eni Rahayu, S.Pd.',
                'subject' => 'Ekonomi',
                'gender' => 'P',
            ],
            '9b' => [
                'name' => 'Eni Rahayu, S.Pd.',
                'subject' => 'Geografi',
                'gender' => 'P',
            ],
            '10a' => [
                'name' => 'Tri Lestari, S.Pd.',
                'subject' => 'Ekonomi',
                'gender' => 'P',
            ],
            '10b' => [
                'name' => 'Tri Lestari, S.Pd.',
                'subject' => 'Prakarya dan Kewirausahaan (PKWU)',
                'gender' => 'P',
            ],
            '11' => [
                'name' => 'Ai Kartini, S.Pd.',
                'subject' => 'Kimia',
                'gender' => 'P',
            ],
            '12a' => [
                'name' => 'Vamil Setiawati, S.Pd.Bio',
                'subject' => 'Biologi',
                'gender' => 'P',
            ],
            '12b' => [
                'name' => 'Vamil Setiawati, S.Pd.Bio',
                'subject' => 'Pendidikan Agama Islam dan Budi Pekerti',
                'gender' => 'P',
            ],
            '13a' => [
                'name' => 'Danti Sudianti, S.Pd.',
                'subject' => 'Sosiologi',
                'gender' => 'P',
            ],
            '13b' => [
                'name' => 'Danti Sudianti, S.Pd.',
                'subject' => 'Pendidikan Agama Islam dan Budi Pekerti',
                'gender' => 'P',
            ],
            '13c' => [
                'name' => 'Danti Sudianti, S.Pd.',
                'subject' => 'Bahasa dan Sastra Sunda',
                'gender' => 'P',
            ],
            '14a' => [
                'name' => 'Rani Ramayanti, S.Pd.',
                'subject' => 'Bahasa Inggris',
                'gender' => 'P',
            ],
            '14b' => [
                'name' => 'Rani Ramayanti, S.Pd.',
                'subject' => 'Prakarya dan Kewirausahaan (PKWU)',
                'gender' => 'P',
            ],
            '15a' => [
                'name' => 'Ata Sri Mulyanti, S.Pd.',
                'subject' => 'Matematika',
                'gender' => 'P',
            ],
            '15b' => [
                'name' => 'Ata Sri Mulyanti, S.Pd.',
                'subject' => 'Bahasa dan Sastra Sunda',
                'gender' => 'P',
            ],
            '16a' => [
                'name' => 'Melisa Irvianti, S.Pd.',
                'subject' => 'Matematika',
                'gender' => 'P',
            ],
            '16b' => [
                'name' => 'Melisa Irvianti, S.Pd.',
                'subject' => 'Seni Budaya',
                'gender' => 'P',
            ],
            '17a' => [
                'name' => 'Burhanudin Yusuf, S.Kom.',
                'subject' => 'Informatika',
                'gender' => 'L',
            ],
            '17b' => [
                'name' => 'Burhanudin Yusuf, S.Kom.',
                'subject' => 'Prakarya dan Kewirausahaan (PKWU)',
                'gender' => 'L',
            ],
            '18a' => [
                'name' => 'Rahmat Hidayat, S.Kom.',
                'subject' => 'Informatika',
                'gender' => 'L',
            ],
            '18b' => [
                'name' => 'Rahmat Hidayat, S.Kom.',
                'subject' => 'Prakarya dan Kewirausahaan (PKWU)',
                'gender' => 'L',
            ],
            '19a' => [
                'name' => 'Fajar Wahid Kurniawan, S.Pd.',
                'subject' => 'Seni Budaya',
                'gender' => 'L',
            ],
            '19b' => [
                'name' => 'Fajar Wahid Kurniawan, S.Pd.',
                'subject' => 'Bahasa dan Sastra Sunda',
                'gender' => 'L',
            ],
            '20a' => [
                'name' => 'Din Puji Abdu Jihad, S.Kom.',
                'subject' => 'Informatika',
                'gender' => 'L',
            ],
            '20b' => [
                'name' => 'Din Puji Abdu Jihad, S.Kom.',
                'subject' => 'Prakarya dan Kewirausahaan (PKWU)',
                'gender' => 'L',
            ],
            '21' => [
                'name' => 'Agus Setiawan, S.Pd.',
                'subject' => 'Pendidikan Pancasila',
                'gender' => 'L',
            ],
            '22a' => [
                'name' => 'Dery Nurmansyah, S.Pd.',
                'subject' => 'Pendidikan Jasmani, Olahraga, dan Kesehatan',
                'gender' => 'L',
            ],
            '22b' => [
                'name' => 'Dery Nurmansyah, S.Pd.',
                'subject' => 'Seni Budaya',
                'gender' => 'L',
            ],
            '23a' => [
                'name' => 'Bahrul Ulum, S.S.',
                'subject' => 'Bahasa Arab',
                'gender' => 'L',
            ],
            '23b' => [
                'name' => 'Bahrul Ulum, S.S.',
                'subject' => 'Pendidikan Agama Islam dan Budi Pekerti',
                'gender' => 'L',
            ],
            '24a' => [
                'name' => 'Restu, S.Pd.',
                'subject' => 'Matematika Tingkat Lanjut',
                'gender' => 'L',
            ],
            '24b' => [
                'name' => 'Restu, S.Pd.',
                'subject' => 'Bahasa dan Sastra Sunda',
                'gender' => 'L',
            ],
            '25a' => [
                'name' => 'Muhyidin Abdurrasyid, S.Pd.',
                'subject' => 'Bahasa Inggris',
                'gender' => 'L',
            ],
            '25b' => [
                'name' => 'Muhyidin Abdurrasyid, S.Pd.',
                'subject' => 'Pendidikan Agama Islam dan Budi Pekerti',
                'gender' => 'L',
            ],
            '26a' => [
                'name' => 'Neng Siti Irma Yulia, S.Pd.',
                'subject' => 'Sejarah',
                'gender' => 'P',
            ],
            '26b' => [
                'name' => 'Neng Siti Irma Yulia, S.Pd.',
                'subject' => 'Geografi',
                'gender' => 'P',
            ],
            '27a' => [
                'name' => 'Sujandi, S.Sos.',
                'subject' => 'Sosiologi',
                'gender' => 'L',
            ],
            '27b' => [
                'name' => 'Sujandi, S.Sos.',
                'subject' => 'Pendidikan Agama Islam dan Budi Pekerti',
                'gender' => 'L',
            ],
            '28a' => [
                'name' => 'Ilham Maulana, S.Pd.',
                'subject' => 'Kimia',
                'gender' => 'L',
            ],
            '28b' => [
                'name' => 'Ilham Maulana, S.Pd.',
                'subject' => 'Bahasa Indonesia',
                'gender' => 'L',
            ],
        ];
    }

    /**
     * Normalisasi nama mata pelajaran ke standar resmi Permendikdasmen No. 13 Tahun 2025
     */
    public static function normalizeSubjectName(string $rawName): string
    {
        $clean = trim($rawName);
        $lower = strtolower($clean);

        if (str_contains($lower, 'b. indo') || str_contains($lower, 'bahasa indonesia') || $lower === 'ind') {
            return 'Bahasa Indonesia';
        }
        if (str_contains($lower, 'pabp') || str_contains($lower, 'agama') || str_contains($lower, 'pai')) {
            return 'Pendidikan Agama Islam dan Budi Pekerti';
        }
        if (str_contains($lower, 'pancasila') || str_contains($lower, 'ppkn') || str_contains($lower, 'pkn')) {
            return 'Pendidikan Pancasila';
        }
        if (str_contains($lower, 'pjok') || str_contains($lower, 'penjas') || str_contains($lower, 'olahraga')) {
            return 'Pendidikan Jasmani, Olahraga, dan Kesehatan';
        }
        if (str_contains($lower, 'sunda') || str_contains($lower, 'b. sunda') || str_contains($lower, 'mulok')) {
            return 'Bahasa dan Sastra Sunda';
        }
        if (str_contains($lower, 'mtl') || str_contains($lower, 'matematika lanjut') || str_contains($lower, 'matematika tingkat lanjut')) {
            return 'Matematika Tingkat Lanjut';
        }
        if (str_contains($lower, 'mtk') || str_contains($lower, 'matematika')) {
            return 'Matematika';
        }
        if (str_contains($lower, 'fisika')) {
            return 'Fisika';
        }
        if (str_contains($lower, 'kimia')) {
            return 'Kimia';
        }
        if (str_contains($lower, 'biologi')) {
            return 'Biologi';
        }
        if (str_contains($lower, 'sejarah')) {
            return 'Sejarah';
        }
        if (str_contains($lower, 'sosiologi')) {
            return 'Sosiologi';
        }
        if (str_contains($lower, 'ekonomi')) {
            return 'Ekonomi';
        }
        if (str_contains($lower, 'geografi')) {
            return 'Geografi';
        }
        if (str_contains($lower, 'inggris') || str_contains($lower, 'b. inggris') || str_contains($lower, 'ing')) {
            return 'Bahasa Inggris';
        }
        if (str_contains($lower, 'informatika') || str_contains($lower, 'tik') || str_contains($lower, 'komputer')) {
            return 'Informatika';
        }
        if (str_contains($lower, 'seni') || str_contains($lower, 'senbud') || str_contains($lower, 'seni budaya')) {
            return 'Seni Budaya';
        }
        if (str_contains($lower, 'prakarya') || str_contains($lower, 'pkwu')) {
            return 'Prakarya dan Kewirausahaan (PKWU)';
        }
        if (str_contains($lower, 'arab') || str_contains($lower, 'bahasa arab')) {
            return 'Bahasa Arab';
        }

        return $clean;
    }

    /**
     * Helper resolusi kode guru (misal kode '3' ke '3a', '4' ke '4a', '18' ke '18a')
     */
    public static function resolveTeacherCode(string $rawCode): string
    {
        $code = trim($rawCode);
        $map = self::getTeacherMap();

        if (isset($map[$code])) {
            return $code;
        }

        if (isset($map[$code.'a'])) {
            return $code.'a';
        }

        return $code;
    }

    /**
     * Sinkronkan Jadwal Pelajaran Resmi SMAN 1 Lengkong 2026/2027 ke Master Data, LMS, dan Rapor Kurnas
     */
    public static function syncOfficialSchedule(?AcademicYear $academicYear = null, bool $resetFirst = false): array
    {
        $ay = $academicYear ?: (AcademicYear::where('is_active', true)->first() ?: AcademicYear::first());
        $ayId = $ay?->id;

        // 0. Jika diminta reset bersih, hapus semua mapping pembelajaran lama
        if ($resetFirst) {
            if ($ayId) {
                CourseClass::where('academic_year_id', $ayId)->orWhereNull('academic_year_id')->delete();
            } else {
                CourseClass::query()->delete();
            }
        }

        // 1. Pastikan seluruh guru terdaftar
        $teacherMap = self::getTeacherMap();
        $teacherModels = [];

        foreach ($teacherMap as $code => $tInfo) {
            $t = Teacher::where('name', 'like', '%'.explode(',', $tInfo['name'])[0].'%')->first();
            if (! $t) {
                $t = Teacher::create([
                    'name' => $tInfo['name'],
                    'nip' => $tInfo['nip'] ?? null,
                    'gender' => $tInfo['gender'] ?? 'L',
                    'is_active' => true,
                ]);
            }
            $teacherModels[$code] = $t;
        }

        // 2. Pastikan seluruh mata pelajaran resmi terdaftar
        Subject::seedPermendikdasmenSubjects();

        // 3. Pastikan rombel kelas terdaftar lengkap (Fase E: X-1 s/d X-7; Fase F: XI-1 s/d XI-8; XII-1 s/d XII-7)
        $classDefinitions = [
            'X' => [
                'count' => 7,
                'aliases' => ['X-1' => 'X Merdeka 1', 'X-2' => 'X Merdeka 2', 'X-3' => 'X Merdeka 3', 'X-4' => 'X Merdeka 4', 'X-5' => 'X Merdeka 5', 'X-6' => 'X Merdeka 6', 'X-7' => 'X Merdeka 7'],
            ],
            'XI' => [
                'count' => 8,
                'aliases' => ['XI-1' => 'XI Merdeka 1', 'XI-2' => 'XI Merdeka 2', 'XI-3' => 'XI Merdeka 3', 'XI-4' => 'XI Merdeka 4', 'XI-5' => 'XI Merdeka 5', 'XI-6' => 'XI Merdeka 6', 'XI-7' => 'XI Merdeka 7', 'XI-8' => 'XI Merdeka 8'],
            ],
            'XII' => [
                'count' => 7,
                'aliases' => ['XII-1' => 'XII Merdeka 1', 'XII-2' => 'XII Merdeka 2', 'XII-3' => 'XII Merdeka 3', 'XII-4' => 'XII Merdeka 4', 'XII-5' => 'XII Merdeka 5', 'XII-6' => 'XII Merdeka 6', 'XII-7' => 'XII Merdeka 7'],
            ],
        ];

        $classModels = [];
        foreach ($classDefinitions as $grade => $cfg) {
            for ($i = 1; $i <= $cfg['count']; $i++) {
                $shortName = "{$grade}-{$i}";
                $longName = "{$grade} Merdeka {$i}";

                $cls = SchoolClass::where('name', $longName)
                    ->orWhere('name', $shortName)
                    ->first();

                if (! $cls) {
                    $cls = SchoolClass::create([
                        'name' => $longName,
                        'grade' => $grade,
                        'major' => ($grade === 'X') ? 'Umum' : 'Pilihan',
                        'academic_year_id' => $ayId,
                    ]);
                }

                $classModels["{$grade}_{$i}"] = $cls;
            }
        }

        // 4. Pemetaan Pengampu KBM per Jenjang Kelas berdasarkan Dokumen Jadwal Resmi
        // Format: [grade, classIndex, teacherCode, subjectName, day, startTime, endTime]
        $scheduleEntries = self::getOfficialTimetableEntries();

        $createdCount = 0;
        $updatedCount = 0;

        foreach ($scheduleEntries as $entry) {
            $grade = $entry['grade'];
            $classIdx = $entry['class_idx'];
            $code = $entry['code'];
            $day = $entry['day'] ?? 'Senin';
            $startTime = $entry['start'] ?? '07:15';
            $endTime = $entry['end'] ?? '08:45';

            $cls = $classModels["{$grade}_{$classIdx}"] ?? null;
            $resolvedCode = self::resolveTeacherCode($code);
            $teacher = $teacherModels[$resolvedCode] ?? ($teacherModels[$code] ?? null);
            $tInfo = $teacherMap[$resolvedCode] ?? ($teacherMap[$code] ?? null);

            if (! $cls || ! $teacher || ! $tInfo) {
                continue;
            }

            $subjectName = self::normalizeSubjectName($tInfo['subject']);
            $subject = Subject::where('name', $subjectName)
                ->orWhere('name', 'like', "%{$subjectName}%")
                ->first();

            if (! $subject) {
                $subject = Subject::create([
                    'name' => $subjectName,
                    'code' => strtoupper(substr(Str::slug($subjectName), 0, 8)),
                    'group' => ($grade === 'X') ? 'Mata Pelajaran Wajib' : 'Mata Pelajaran Pilihan',
                    'kkm' => 75,
                    'is_active' => true,
                ]);
            }

            $courseClass = CourseClass::where([
                'class_id' => $cls->id,
                'subject_id' => $subject->id,
                'academic_year_id' => $ayId,
            ])->first();

            if (! $courseClass) {
                CourseClass::create([
                    'class_id' => $cls->id,
                    'subject_id' => $subject->id,
                    'teacher_id' => $teacher->id,
                    'academic_year_id' => $ayId,
                    'day_of_week' => $day,
                    'start_time' => $startTime,
                    'end_time' => $endTime,
                    'is_active' => true,
                    'kktp' => 75,
                ]);
                $createdCount++;
            } else {
                $courseClass->update([
                    'teacher_id' => $teacher->id,
                    'day_of_week' => $day,
                    'start_time' => $startTime,
                    'end_time' => $endTime,
                    'is_active' => true,
                ]);
                $updatedCount++;
            }

            // Pastikan TP Standar ter-generate
            self::generateDefaultLearningGoals($subject->id, $cls->grade, '1', $teacher->id);
        }

        return [
            'created' => $createdCount,
            'updated' => $updatedCount,
            'total_classes' => count($classModels),
            'total_teachers' => count($teacherModels),
        ];
    }

    /**
     * Matriks Jadwal KBM Resmi SMAN 1 Lengkong berdasarkan Dokumen Terlampir
     */
    public static function getOfficialTimetableEntries(): array
    {
        $entries = [];

        // SENIN:
        // Kelas 10 (1-7):
        $seninK10 = [
            1 => ['5', '11', '26b', '10a', '27a', '22a', '25a'],
            2 => ['5', '11', '26b', '10a', '27a', '22a', '25a'],
            3 => ['5', '11', '26b', '10a', '27a', '22a', '25a'],
            4 => ['11', '5', '12a', '25a', '10a', '26b', '22a'],
            5 => ['26b', '5', '12a', '25a', '10a', '7b', '22a'],
            6 => ['26b', '4a', '12a', '23b', '10a', '7b', '22a'],
            7 => ['4a', '26b', '5', '27a', '22a', '25a', '10a'],
            8 => ['4a', '26b', '5', '27a', '22a', '25a', '10a'],
            9 => ['4a', '26b', '5', '27a', '22a', '25a', '10a'],
        ];

        // Kelas 11 (1-8):
        $seninK11 = [
            1 => ['28a', '6', '23a', '17b', '16b', '12b', '20a', '15a'],
            2 => ['28a', '6', '23a', '17b', '16b', '12b', '20a', '15a'],
            3 => ['28a', '6', '23a', '16b', '19b', '12b', '20a', '8a'],
            4 => ['6', '23a', '15a', '16b', '19b', '20a', '24a', '8a'],
            5 => ['6', '23a', '28a', '15a', '17b', '20a', '24a', '8a'],
            6 => ['6', '8a', '28a', '15a', '17b', '20a', '24a', '16b'],
            7 => ['23a', '28a', '12b', '8a', '20a', '24a', '15a', '16b'],
            8 => ['23a', '28a', '12b', '8a', '20a', '24a', '15a', '19b'],
            9 => ['23a', '28a', '12b', '8a', '20a', '24a', '15a', '19b'],
        ];

        // Kelas 12 (1-7):
        $seninK12 = [
            1 => ['4a', '14a', '24a', '18a', '13a', '2', '3a'],
            2 => ['4a', '14a', '24a', '18a', '13a', '2', '3a'],
            3 => ['4a', '14a', '24a', '18a', '21', '9a', '3a'],
            4 => ['13a', '4a', '27a', '3a', '14a', '18a', '9a'],
            5 => ['13a', '2', '27a', '3a', '14a', '18a', '19a'],
            6 => ['13a', '2', '27a', '3a', '14a', '18a', '19a'],
            7 => ['14a', '13a', '3a', '9a', '19a', '11', '18a'],
            8 => ['2', '21', '3a', '7a', '6', '11', '18a'],
            9 => ['2', '21', '3a', '7a', '6', '11', '18a'],
        ];

        foreach ($seninK10 as $period => $row) {
            foreach ($row as $colIdx => $code) {
                $entries[] = ['grade' => 'X', 'class_idx' => $colIdx + 1, 'code' => $code, 'day' => 'Senin', 'period' => $period];
            }
        }
        foreach ($seninK11 as $period => $row) {
            foreach ($row as $colIdx => $code) {
                $entries[] = ['grade' => 'XI', 'class_idx' => $colIdx + 1, 'code' => $code, 'day' => 'Senin', 'period' => $period];
            }
        }
        foreach ($seninK12 as $period => $row) {
            foreach ($row as $colIdx => $code) {
                $entries[] = ['grade' => 'XII', 'class_idx' => $colIdx + 1, 'code' => $code, 'day' => 'Senin', 'period' => $period];
            }
        }

        // SELASA K10, K11, K12
        $selasaK10 = [
            1 => ['10a', '8b', '13c', '22a', '16a', '2', '17a'],
            2 => ['10a', '8b', '13c', '22a', '16a', '2', '17a'],
            3 => ['10a', '13b', '14b', '22a', '7b', '17a', '16a'],
            4 => ['27a', '13b', '14b', '4a', '7b', '17a', '16a'],
            5 => ['27a', '10a', '22a', '4a', '11', '12a', '28a'],
            6 => ['27a', '10a', '22a', '25a', '11', '12a', '28a'],
            7 => ['8b', '10a', '22a', '7b', '11', '12a', '28a'],
            8 => ['8b', '22a', '10a', '7b', '12a', '11', '9b'],
            9 => ['28b', '22a', '10a', '13c', '12a', '11', '9b'],
            10 => ['28b', '22a', '10a', '13c', '12a', '11', '9b'],
        ];

        $selasaK11 = [
            1 => ['28a', '26a', '23a', '25a', '12a', '19b', '20a', '15a'],
            2 => ['28a', '26a', '23a', '25a', '12a', '19b', '20a', '15a'],
            3 => ['23a', '21', '28a', '25a', '26a', '20a', '15a', '8a'],
            4 => ['23a', '15a', '28a', '8a', '26a', '20a', '21', '25b'],
            5 => ['20a', '23a', '17b', '26a', '8a', '16b', '9a', '25b'],
            6 => ['20a', '17b', '6', '19b', '21', '16b', '9a', '26b'],
            7 => ['20a', '17b', '6', '19b', '21', '15a', '9a', '26b'],
            8 => ['25a', '20a', '17b', '21', '14a', '15a', '16b', '26a'],
            9 => ['25a', '20a', '15a', '6', '23a', '26a', '16b', '24a'],
            10 => ['25a', '20a', '15a', '6', '23a', '26a', '17b', '24a'],
        ];

        $selasaK12 = [
            1 => ['4a', '3a', '7a', '21', '6', '5', '18a'],
            2 => ['4a', '3a', '7a', '21', '6', '5', '18a'],
            3 => ['5', '3a', '24a', '18a', '11', '6', '9a'],
            4 => ['5', '2', '24a', '18a', '11', '6', '9a'],
            5 => ['7a', '2', '5', '24a', '3a', '14a', '13a'],
            6 => ['7a', '4a', '5', '24a', '3a', '14a', '13a'],
            7 => ['2', '4a', '27a', '24a', '3a', '14a', '13a'],
            8 => ['2', '4a', '27a', '13a', '18a', '3a', '6'],
            9 => ['14a', '7a', '2', '19a', '18a', '3a', '21'],
            10 => ['14a', '7a', '2', '19a', '18a', '3a', '21'],
        ];

        foreach ($selasaK10 as $period => $row) {
            foreach ($row as $colIdx => $code) {
                $entries[] = ['grade' => 'X', 'class_idx' => $colIdx + 1, 'code' => $code, 'day' => 'Selasa', 'period' => $period];
            }
        }
        foreach ($selasaK11 as $period => $row) {
            foreach ($row as $colIdx => $code) {
                $entries[] = ['grade' => 'XI', 'class_idx' => $colIdx + 1, 'code' => $code, 'day' => 'Selasa', 'period' => $period];
            }
        }
        foreach ($selasaK12 as $period => $row) {
            foreach ($row as $colIdx => $code) {
                $entries[] = ['grade' => 'XII', 'class_idx' => $colIdx + 1, 'code' => $code, 'day' => 'Selasa', 'period' => $period];
            }
        }

        // RABU K10, K11, K12
        $rabuK10 = [
            1 => ['22a', '16a', '28b', '5', '4a', '23b', '12a'],
            2 => ['22a', '16a', '28b', '5', '4a', '23b', '12a'],
            3 => ['22a', '18b', '16a', '5', '4a', '23b', '12a'],
            4 => ['10b', '18b', '16a', '11', '23b', '2', '4a'],
            5 => ['10b', '12a', '4a', '11', '23b', '2', '13a'],
            6 => ['16a', '12a', '4a', '11', '23b', '26b', '13a'],
            7 => ['16a', '12a', '4a', '21', '2', '26b', '13a'],
            8 => ['12a', '27b', '11', '21', '2', '4a', '16a'],
            9 => ['12a', '4a', '11', '17a', '16a', '10a', '2'],
            10 => ['12a', '4a', '11', '17a', '16a', '10a', '2'],
        ];

        $rabuK11 = [
            1 => ['17b', '24b', '26a', '6', '10a', '27a', '8a', '3a'],
            2 => ['17b', '24b', '26a', '6', '10a', '27a', '8a', '3a'],
            3 => ['8a', '20a', '28a', '6', '15a', '27a', '13a', '3a'],
            4 => ['8a', '20a', '6', '12b', '15a', '21', '9a', '25b'],
            5 => ['22a', '25a', '20a', '21', '8a', '15a', '9a', '28a'],
            6 => ['22a', '25a', '20a', '10a', '8a', '15a', '21', '28a'],
            7 => ['22a', '23a', '20a', '10a', '8a', '14a', '25b', '28a'],
            8 => ['15a', '22a', '25a', '20a', '23a', '14a', '3a', '26b'],
            9 => ['15a', '22a', '25a', '20a', '23a', '24a', '3a', '26b'],
            10 => ['15a', '22a', '25a', '20a', '23a', '24a', '3a', '26b'],
        ];

        $rabuK12 = [
            1 => ['7a', '9a', '2', '13a', '20b', '21', '11'],
            2 => ['19a', '9a', '2', '13a', '20b', '21', '11'],
            3 => ['19a', '9a', '17b', '14a', '21', '7a', '11'],
            4 => ['3a', '19b', '17b', '27a', '13a', '7a', '14a'],
            5 => ['3a', '19b', '18a', '27a', '7a', '6', '14a'],
            6 => ['3a', '17b', '18a', '27a', '9a', '6', '14a'],
            7 => ['17b', '5', '19b', '24a', '9a', '6', '7b'],
            8 => ['17b', '18a', '19b', '24a', '9a', '13a', '7b'],
            9 => ['21', '18a', '14a', '5', '19b', '13a', '9a'],
            10 => ['21', '18a', '14a', '5', '19b', '13a', '9a'],
        ];

        foreach ($rabuK10 as $period => $row) {
            foreach ($row as $colIdx => $code) {
                $entries[] = ['grade' => 'X', 'class_idx' => $colIdx + 1, 'code' => $code, 'day' => 'Rabu', 'period' => $period];
            }
        }
        foreach ($rabuK11 as $period => $row) {
            foreach ($row as $colIdx => $code) {
                $entries[] = ['grade' => 'XI', 'class_idx' => $colIdx + 1, 'code' => $code, 'day' => 'Rabu', 'period' => $period];
            }
        }
        foreach ($rabuK12 as $period => $row) {
            foreach ($row as $colIdx => $code) {
                $entries[] = ['grade' => 'XII', 'class_idx' => $colIdx + 1, 'code' => $code, 'day' => 'Rabu', 'period' => $period];
            }
        }

        // KAMIS K10, K11, K12
        $kamisK10 = [
            1 => ['16a', '28b', '8b', '12a', '25a', '4a', '5'],
            2 => ['16a', '28b', '8b', '12a', '25a', '4a', '5'],
            3 => ['17a', '16a', '28b', '12a', '25a', '27a', '5'],
            4 => ['17a', '16a', '28b', '26b', '5', '21', '15b'],
            5 => ['25a', '27a', '23b', '26b', '5', '21', '15b'],
            6 => ['25a', '27a', '23b', '26b', '5', '16a', '7b'],
            7 => ['25a', '27a', '23b', '28b', '2', '16a', '7b'],
            8 => ['26b', '25a', '27a', '28b', '2', '5', '23b'],
            9 => ['11', '25a', '27a', '16a', '17a', '5', '23b'],
            10 => ['11', '25a', '27a', '16a', '17a', '5', '23b'],
        ];

        $kamisK11 = [
            1 => ['21', '6', '15a', '20a', '10a', '3a', '26a', '14a'],
            2 => ['21', '6', '22a', '20a', '15a', '3a', '26a', '14a'],
            3 => ['6', '21', '22a', '23a', '20a', '3a', '8a', '14a'],
            4 => ['6', '3b', '22a', '23a', '20a', '27a', '8a', '24a'],
            5 => ['20a', '28a', '8a', '22a', '3a', '10a', '17b', '24a'],
            6 => ['20a', '28a', '8a', '22a', '3a', '10a', '13a', '24a'],
            7 => ['15a', '8a', '21', '22a', '3a', '10a', '13a', '4a'],
            8 => ['3b', '15a', '21', '10a', '12a', '14a', '13a', '4a'],
            9 => ['26a', '15a', '4b', '10a', '12a', '8a', '19b', '28a'],
            10 => ['26a', '15a', '4b', '10a', '12a', '8a', '19b', '28a'],
        ];

        $kamisK12 = [
            1 => ['24a', '9a', '19a', '27a', '11', '7a', '2'],
            2 => ['24a', '9a', '19a', '27a', '11', '7a', '2'],
            3 => ['24a', '18a', '13a', '9a', '2', '19a', '7a'],
            4 => ['11', '18a', '13a', '9a', '2', '19a', '7a'],
            5 => ['11', '4a', '7a', '14a', '18a', '2', '19b'],
            6 => ['11', '17b', '9a', '14a', '18a', '2', '19b'],
            7 => ['19b', '5', '9a', '17b', '6', '18a', '11'],
            8 => ['19b', '24a', '9a', '17b', '7a', '18a', '11'],
            9 => ['18a', '24a', '21', '2', '7a', '9a', '6'],
            10 => ['18a', '24a', '21', '2', '7a', '9a', '6'],
        ];

        foreach ($kamisK10 as $period => $row) {
            foreach ($row as $colIdx => $code) {
                $entries[] = ['grade' => 'X', 'class_idx' => $colIdx + 1, 'code' => $code, 'day' => 'Kamis', 'period' => $period];
            }
        }
        foreach ($kamisK11 as $period => $row) {
            foreach ($row as $colIdx => $code) {
                $entries[] = ['grade' => 'XI', 'class_idx' => $colIdx + 1, 'code' => $code, 'day' => 'Kamis', 'period' => $period];
            }
        }
        foreach ($kamisK12 as $period => $row) {
            foreach ($row as $colIdx => $code) {
                $entries[] = ['grade' => 'XII', 'class_idx' => $colIdx + 1, 'code' => $code, 'day' => 'Kamis', 'period' => $period];
            }
        }

        // JUMAT K10, K11, K12
        $jumatK10 = [
            1 => ['28b', '17a', '16a', '23b', '15b', '27a', '21'],
            2 => ['28b', '17a', '16a', '23b', '15b', '27a', '21'],
            3 => ['27b', '28b', '17a', '16a', '21', '10a', '2'],
            4 => ['27b', '28b', '17a', '16a', '21', '15b', '2'],
            5 => ['27b', '5', '25a', '4a', '26b', '15b', '16a'],
            6 => ['13c', '27b', '25a', '28b', '26b', '16a', '4a'],
            7 => ['13c', '27b', '25a', '28b', '26b', '16a', '4a'],
        ];

        $jumatK11 = [
            1 => ['8a', '22b', '6', '12b', '14a', '10a', '24a', '4a'],
            2 => ['8a', '22b', '6', '12b', '14a', '10a', '24a', '4a'],
            3 => ['24b', '3b', '20a', '26a', '12b', '8a', '25b', '4a'],
            4 => ['24b', '3b', '20a', '23a', '12b', '8a', '25b', '26a'],
            5 => ['3b', '8a', '22b', '23a', '12b', '17b', '13a', '21'],
            6 => ['3b', '8a', '22b', '23a', '15a', '17b', '14a', '21'],
            7 => ['22b', '23a', '8a', '15a', '10a', '21', '14a', '17b'],
            8 => ['22b', '25a', '8a', '15a', '10a', '27a', '14a', '17b'],
        ];

        $jumatK12 = [
            1 => ['11', '13a', '9a', '7a', '2', '19b', '5'],
            2 => ['11', '13a', '9a', '7a', '2', '19b', '5'],
            3 => ['18a', '19a', '13a', '9a', '5', '11', '7a'],
            4 => ['18a', '19a', '14a', '9a', '5', '11', '7a'],
            5 => ['18a', '24a', '7a', '2', '11', '9a', '6'],
            6 => ['7a', '24a', '18a', '2', '19a', '9a', '6'],
            7 => ['24a', '7a', '18a', '19b', '9a', '20b', '2'],
            8 => ['24a', '7a', '18a', '19b', '9a', '20b', '2'],
        ];

        foreach ($jumatK10 as $period => $row) {
            foreach ($row as $colIdx => $code) {
                $entries[] = ['grade' => 'X', 'class_idx' => $colIdx + 1, 'code' => $code, 'day' => 'Jumat', 'period' => $period];
            }
        }
        foreach ($jumatK11 as $period => $row) {
            foreach ($row as $colIdx => $code) {
                $entries[] = ['grade' => 'XI', 'class_idx' => $colIdx + 1, 'code' => $code, 'day' => 'Jumat', 'period' => $period];
            }
        }
        foreach ($jumatK12 as $period => $row) {
            foreach ($row as $colIdx => $code) {
                $entries[] = ['grade' => 'XII', 'class_idx' => $colIdx + 1, 'code' => $code, 'day' => 'Jumat', 'period' => $period];
            }
        }

        return $entries;
    }

    /**
     * Import Jadwal KBM dari file yang diupload (CSV / Excel / TXT)
     */
    public static function importFromUploadedFile(UploadedFile $file, int $academicYearId, string $semester): array
    {
        $path = $file->getRealPath();
        $handle = fopen($path, 'r');
        if (! $handle) {
            throw new \Exception('Tidak dapat membaca berkas yang diunggah.');
        }

        $header = null;
        $importedCount = 0;
        $teacherMap = self::getTeacherMap();

        while (($row = fgetcsv($handle, 2000, ',')) !== false) {
            if (! $header) {
                $header = array_map(fn ($h) => strtolower(trim($h)), $row);

                continue;
            }

            $data = array_combine($header, array_pad($row, count($header), ''));
            if (! $data) {
                continue;
            }

            $className = $data['kelas'] ?? ($data['rombel'] ?? ($data['class'] ?? ''));
            $subjectRaw = $data['mata_pelajaran'] ?? ($data['mapel'] ?? ($data['subject'] ?? ''));
            $teacherRaw = $data['guru'] ?? ($data['nama_guru'] ?? ($data['teacher'] ?? ''));
            $day = $data['hari'] ?? ($data['day'] ?? 'Senin');
            $start = $data['jam_mulai'] ?? ($data['start_time'] ?? '07:15');
            $end = $data['jam_selesai'] ?? ($data['end_time'] ?? '08:45');

            if (empty($className) || (empty($subjectRaw) && empty($teacherRaw))) {
                continue;
            }

            // Cari atau buat Kelas
            $cls = SchoolClass::where('name', $className)->first();
            if (! $cls) {
                $grade = str_contains(strtoupper($className), 'XII') ? 'XII' : (str_contains(strtoupper($className), 'XI') ? 'XI' : 'X');
                $cls = SchoolClass::create([
                    'name' => $className,
                    'grade' => $grade,
                    'academic_year_id' => $academicYearId,
                ]);
            }

            // Normalisasi Mapel
            $subjectName = self::normalizeSubjectName($subjectRaw ?: 'Umum');
            $subject = Subject::where('name', $subjectName)->first();
            if (! $subject) {
                $subject = Subject::create([
                    'name' => $subjectName,
                    'code' => strtoupper(substr(Str::slug($subjectName), 0, 8)),
                    'group' => 'Mata Pelajaran',
                    'kkm' => 75,
                    'is_active' => true,
                ]);
            }

            // Cari Guru
            $teacher = null;
            if ($teacherRaw) {
                $teacher = Teacher::where('name', 'like', "%{$teacherRaw}%")->first();
                if (! $teacher) {
                    $teacher = Teacher::create([
                        'name' => $teacherRaw,
                        'gender' => 'L',
                        'is_active' => true,
                    ]);
                }
            }

            CourseClass::updateOrCreate(
                [
                    'class_id' => $cls->id,
                    'subject_id' => $subject->id,
                    'academic_year_id' => $academicYearId,
                ],
                [
                    'teacher_id' => $teacher?->id,
                    'day_of_week' => $day,
                    'start_time' => $start,
                    'end_time' => $end,
                    'is_active' => true,
                ]
            );

            $importedCount++;
        }

        fclose($handle);

        return ['imported' => $importedCount];
    }

    /**
     * Generate 4 Tujuan Pembelajaran (TP) Standar Kurikulum Nasional untuk Mapel tertentu
     */
    public static function generateDefaultLearningGoals(int $subjectId, string $grade = 'X', string $semester = '1', ?int $teacherId = null): int
    {
        $subject = Subject::find($subjectId);
        if (! $subject) {
            return 0;
        }

        $fase = in_array(strtoupper($grade), ['XI', 'XII']) ? 'F' : 'E';
        $subName = $subject->name;

        $defaultGoals = [
            [
                'code' => 'TP 1',
                'description' => "memahami dan menganalisis konsep dasar materi {$subName} secara mendalam sesuai capaian pembelajaran",
            ],
            [
                'code' => 'TP 2',
                'description' => "menerapkan prinsip serta menyelesaikan permasalahan kontekstual dalam ruang lingkup materi {$subName}",
            ],
            [
                'code' => 'TP 3',
                'description' => "mengevaluasi dan merefleksikan hasil penelaahan materi {$subName} secara kritis, mandiri, dan kolaboratif",
            ],
            [
                'code' => 'TP 4',
                'description' => "mengomunikasikan ide, gagasan kreatif, dan solusi inovatif berbasis materi {$subName} secara terstruktur",
            ],
        ];

        $created = 0;
        foreach ($defaultGoals as $dg) {
            KurnasLearningGoal::firstOrCreate(
                [
                    'subject_id' => $subjectId,
                    'fase' => $fase,
                    'grade' => $grade,
                    'semester' => $semester,
                    'code' => $dg['code'],
                ],
                [
                    'teacher_id' => $teacherId,
                    'description' => $dg['description'],
                    'is_active' => true,
                ]
            );
            $created++;
        }

        return $created;
    }
}
